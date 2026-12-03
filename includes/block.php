<?php
/**
 * Gutenberg block furystream/video (no build step) and the picker REST route.
 *
 * @package FuryStream
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'furystream_register_block' );
add_action( 'rest_api_init', 'furystream_register_rest' );

function furystream_register_block() {
	wp_register_script(
		'furystream-block',
		FURYSTREAM_URL . 'assets/block.js',
		array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-api-fetch', 'wp-i18n' ),
		FURYSTREAM_VERSION,
		true
	);
	register_block_type(
		'furystream/video',
		array(
			'api_version'     => 2,
			'title'           => 'FuryStream',
			'category'        => 'embed',
			'editor_script'   => 'furystream-block',
			'attributes'      => array(
				'fileId' => array(
					'type'    => 'string',
					'default' => '',
				),
				'width'  => array(
					'type'    => 'string',
					'default' => '100%',
				),
				'ratio'  => array(
					'type'    => 'string',
					'default' => '16/9',
				),
				'mode'   => array(
					'type'    => 'string',
					'default' => 'iframe',
				),
			),
			'render_callback' => 'furystream_render_block',
		)
	);
}

/**
 * Pass only a yes/no flag to the editor, never the key.
 */
add_action(
	'enqueue_block_editor_assets',
	static function () {
		wp_add_inline_script(
			'furystream-block',
			'window.furystreamBlock = ' . wp_json_encode( array( 'hasKey' => furystream_has_key() && current_user_can( 'edit_posts' ) ) ) . ';',
			'before'
		);
	}
);

/**
 * @param array<string,mixed> $attrs Block attributes.
 * @return string
 */
function furystream_render_block( $attrs ) {
	$id = isset( $attrs['fileId'] ) ? (string) $attrs['fileId'] : '';
	return furystream_embed_html(
		$id,
		isset( $attrs['mode'] ) && 'tag' === $attrs['mode'] ? 'tag' : 'iframe',
		isset( $attrs['width'] ) ? $attrs['width'] : '100%',
		isset( $attrs['ratio'] ) ? $attrs['ratio'] : '16/9'
	);
}

function furystream_register_rest() {
	register_rest_route(
		'furystream/v1',
		'/files',
		array(
			'methods'             => 'GET',
			'callback'            => 'furystream_rest_files',
			'permission_callback' => static function () {
				return current_user_can( 'edit_posts' );
			},
			'args'                => array(
				'q'      => array(
					'type'              => 'string',
					'default'           => '',
					'sanitize_callback' => 'sanitize_text_field',
				),
				'cursor' => array(
					'type'              => 'string',
					'default'           => '',
					'sanitize_callback' => 'sanitize_text_field',
				),
			),
		)
	);
}

/**
 * @param WP_REST_Request $request Request.
 * @return WP_REST_Response|WP_Error
 */
function furystream_rest_files( $request ) {
	if ( ! furystream_has_key() ) {
		return new WP_Error( 'furystream_no_key', __( 'No API key is set.', 'furystream' ), array( 'status' => 400 ) );
	}
	$query = array(
		'status' => 'ready',
		'sort'   => '-created_at',
		'limit'  => 24,
	);
	if ( '' !== $request['q'] ) {
		$query['q'] = $request['q'];
	}
	if ( '' !== $request['cursor'] ) {
		$query['cursor'] = $request['cursor'];
	}
	$res = Furystream_API::files( $query );
	if ( is_wp_error( $res ) ) {
		return new WP_Error( $res->get_error_code(), $res->get_error_message(), array( 'status' => 502 ) );
	}
	$items = array();
	foreach ( isset( $res['data'] ) && is_array( $res['data'] ) ? $res['data'] : array() as $f ) {
		if ( ! is_array( $f ) || ! isset( $f['file_id'] ) || ! furystream_is_valid_id( $f['file_id'] ) ) {
			continue;
		}
		$thumb   = isset( $f['thumbnail_url'] ) && is_string( $f['thumbnail_url'] ) ? esc_url_raw( $f['thumbnail_url'], array( 'https' ) ) : '';
		$items[] = array(
			'file_id'       => $f['file_id'],
			'title'         => isset( $f['title'] ) && is_scalar( $f['title'] ) ? sanitize_text_field( (string) $f['title'] ) : $f['file_id'],
			'thumbnail_url' => $thumb,
		);
	}
	return rest_ensure_response(
		array(
			'data'        => $items,
			'next_cursor' => isset( $res['next_cursor'] ) && is_string( $res['next_cursor'] ) ? $res['next_cursor'] : '',
		)
	);
}
