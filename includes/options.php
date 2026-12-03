<?php
/**
 * Option access.
 *
 * @package FuryStream
 */

defined( 'ABSPATH' ) || exit;

/**
 * @return array<string,mixed>
 */
function furystream_default_settings() {
	return array(
		'autopost_enabled'         => 0,
		'autopost_import_existing' => 0,
		'category'                 => 0,
		'author'                   => 0,
		'post_status'              => 'draft',
		'max_per_run'              => 5,
		'template'                 => "{embed}\n\n<p>{description}</p>",
	);
}

/**
 * @return array<string,mixed>
 */
function furystream_get_settings() {
	$saved = get_option( FURYSTREAM_OPT_SETTINGS, array() );
	return array_merge( furystream_default_settings(), is_array( $saved ) ? $saved : array() );
}

/**
 * @return string The stored key or ''. Server side use only.
 */
function furystream_get_key() {
	$key = get_option( FURYSTREAM_OPT_KEY, '' );
	return is_string( $key ) ? $key : '';
}

/**
 * @return bool
 */
function furystream_has_key() {
	return '' !== furystream_get_key();
}
