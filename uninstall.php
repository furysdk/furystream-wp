<?php
/**
 * Remove everything the plugin stored.
 *
 * @package FuryStream
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Clean one site.
 */
function furystream_uninstall_site() {
	foreach ( array( 'furystream_settings', 'furystream_api_key', 'furystream_autopost_state', 'furystream_known_ids' ) as $opt ) {
		delete_option( $opt );
	}
	foreach ( array( 'furystream_widget', 'furystream_update_info', 'furystream_autopost_lock' ) as $t ) {
		delete_transient( $t );
	}
	wp_clear_scheduled_hook( 'furystream_autopost_event' );
}

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids' ) ) as $blog_id ) {
		switch_to_blog( $blog_id );
		furystream_uninstall_site();
		restore_current_blog();
	}
} else {
	furystream_uninstall_site();
}
