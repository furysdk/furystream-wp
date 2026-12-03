<?php
/**
 * Update checker using GitHub Releases.
 *
 * @package FuryStream
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'pre_set_site_transient_update_plugins', 'furystream_check_update' );
add_filter( 'plugins_api', 'furystream_plugin_info', 10, 3 );

/**
 * Latest release info, cached. Failures cached for an hour.
 *
 * @return array<string,string>|null
 */
function furystream_latest_release() {
	$cached = get_transient( FURYSTREAM_TRANSIENT_UPDATE );
	if ( is_array( $cached ) ) {
		return $cached ? $cached : null;
	}
	$info = array();
	$res  = wp_safe_remote_get(
		'https://api.github.com/repos/' . FURYSTREAM_GITHUB_REPO . '/releases/latest',
		array(
			'timeout'    => 8,
			'user-agent' => 'FuryStream-WP/' . FURYSTREAM_VERSION,
			'headers'    => array( 'Accept' => 'application/vnd.github+json' ),
		)
	);
	if ( ! is_wp_error( $res ) && 200 === (int) wp_remote_retrieve_response_code( $res ) ) {
		$rel     = json_decode( wp_remote_retrieve_body( $res ), true );
		$version = is_array( $rel ) && isset( $rel['tag_name'] ) ? furystream_clean_tag( $rel['tag_name'] ) : '';
		$zip     = '';
		if ( '' !== $version && ! empty( $rel['assets'] ) && is_array( $rel['assets'] ) ) {
			foreach ( $rel['assets'] as $asset ) {
				if ( is_array( $asset ) && isset( $asset['name'], $asset['browser_download_url'] ) && 'furystream.zip' === $asset['name'] ) {
					$host = wp_parse_url( (string) $asset['browser_download_url'], PHP_URL_HOST );
					if ( 0 === strpos( (string) $asset['browser_download_url'], 'https://' ) && 'github.com' === $host ) {
						$zip = (string) $asset['browser_download_url'];
					}
				}
			}
		}
		if ( '' !== $version && '' !== $zip ) {
			$info = array(
				'version' => $version,
				'package' => $zip,
				'url'     => 'https://github.com/' . FURYSTREAM_GITHUB_REPO,
				'notes'   => isset( $rel['body'] ) && is_string( $rel['body'] ) ? $rel['body'] : '',
			);
		}
	}
	set_transient( FURYSTREAM_TRANSIENT_UPDATE, $info, $info ? 12 * HOUR_IN_SECONDS : HOUR_IN_SECONDS );
	return $info ? $info : null;
}

/**
 * @param object $transient Update transient.
 * @return object
 */
function furystream_check_update( $transient ) {
	if ( ! is_object( $transient ) || empty( $transient->checked ) ) {
		return $transient;
	}
	$release = furystream_latest_release();
	$base    = plugin_basename( FURYSTREAM_FILE );
	if ( $release && version_compare( $release['version'], FURYSTREAM_VERSION, '>' ) ) {
		$transient->response[ $base ] = (object) array(
			'id'          => 'github.com/' . FURYSTREAM_GITHUB_REPO,
			'slug'        => 'furystream',
			'plugin'      => $base,
			'new_version' => $release['version'],
			'url'         => $release['url'],
			'package'     => $release['package'],
		);
	}
	return $transient;
}

/**
 * @param false|object|array $result Result.
 * @param string             $action Action.
 * @param object             $args   Args.
 * @return false|object|array
 */
function furystream_plugin_info( $result, $action, $args ) {
	if ( 'plugin_information' !== $action || ! isset( $args->slug ) || 'furystream' !== $args->slug ) {
		return $result;
	}
	$release = furystream_latest_release();
	return (object) array(
		'name'          => 'FuryStream',
		'slug'          => 'furystream',
		'version'       => $release ? $release['version'] : FURYSTREAM_VERSION,
		'author'        => 'Anežka Křenková',
		'homepage'      => 'https://github.com/' . FURYSTREAM_GITHUB_REPO,
		'requires'      => '5.8',
		'requires_php'  => '7.4',
		'download_link' => $release ? $release['package'] : '',
		'sections'      => array(
			'description' => esc_html__( 'Embed FuryStream videos with a shortcode or block.', 'furystream' ),
			'changelog'   => $release ? wp_kses_post( wpautop( esc_html( $release['notes'] ) ) ) : '',
		),
	);
}
