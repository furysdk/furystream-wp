<?php
/**
 * Shortcodes: [fs id="..."] and the short form [fs:ID].
 *
 * @package FuryStream
 */

defined( 'ABSPATH' ) || exit;

// Priority 9 runs before do_shortcode (11), so the expanded form gets rendered.
add_filter( 'the_content', 'furystream_expand_short_form', 9 );
add_filter( 'widget_text_content', 'furystream_expand_short_form', 9 );
add_shortcode( 'fs', 'furystream_shortcode' );

/**
 * @param array<string,string>|string $atts Attributes.
 * @return string
 */
function furystream_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'id'    => '',
			'width' => '100%',
			'ratio' => '16/9',
			'mode'  => 'iframe',
		),
		$atts,
		'fs'
	);
	$html = furystream_embed_html( $atts['id'], 'tag' === $atts['mode'] ? 'tag' : 'iframe', $atts['width'], $atts['ratio'] );
	return '' === $html ? '<!-- furystream: invalid file id -->' : $html;
}
