<?php
/**
 * Auto-post new videos with WP-Cron.
 *
 * @package FuryStream
 */

defined( 'ABSPATH' ) || exit;

define( 'FURYSTREAM_SCAN_PAGES', 10 );
define( 'FURYSTREAM_KNOWN_MAX', 5000 );

add_filter(
	'cron_schedules',
	static function ( $schedules ) {
		$schedules[ FURYSTREAM_CRON_SCHEDULE ] = array(
			'interval' => 900,
			'display'  => __( 'Every 15 minutes (FuryStream)', 'furystream' ),
		);
		return $schedules;
	}
);
add_action( FURYSTREAM_CRON_HOOK, 'furystream_cron_run' );
add_action( 'init', 'furystream_sync_schedule' );

/**
 * Keep the cron event in line with the on/off setting.
 */
function furystream_sync_schedule() {
	$settings = furystream_get_settings();
	$next     = wp_next_scheduled( FURYSTREAM_CRON_HOOK );
	if ( ! empty( $settings['autopost_enabled'] ) && furystream_has_key() ) {
		if ( ! $next ) {
			wp_schedule_event( time() + 60, FURYSTREAM_CRON_SCHEDULE, FURYSTREAM_CRON_HOOK );
		}
	} elseif ( $next ) {
		wp_clear_scheduled_hook( FURYSTREAM_CRON_HOOK );
	}
}

function furystream_cron_run() {
	$settings = furystream_get_settings();
	if ( empty( $settings['autopost_enabled'] ) ) {
		return;
	}
	furystream_autopost_run();
}

/**
 * Run one auto-post pass and store the outcome.
 *
 * @return array<string,mixed>|WP_Error {created:int, recorded:int}
 */
function furystream_autopost_run() {
	if ( ! furystream_has_key() ) {
		return new WP_Error( 'furystream_no_key', __( 'No API key is set.', 'furystream' ) );
	}
	if ( get_transient( FURYSTREAM_TRANSIENT_LOCK ) ) {
		return new WP_Error( 'furystream_busy', __( 'Another run is in progress.', 'furystream' ) );
	}
	set_transient( FURYSTREAM_TRANSIENT_LOCK, 1, 5 * MINUTE_IN_SECONDS );
	$result = furystream_autopost_execute( furystream_get_settings() );
	delete_transient( FURYSTREAM_TRANSIENT_LOCK );

	$state = get_option( FURYSTREAM_OPT_STATE, array() );
	$state = is_array( $state ) ? $state : array();
	$state['last_run'] = time();
	if ( is_wp_error( $result ) ) {
		$state['last_message'] = $result->get_error_message();
		$state['last_ok']      = false;
	} else {
		$state['initialized'] = true;
		$state['last_ok']     = true;
		/* translators: 1: posts created, 2: videos recorded as already known */
		$state['last_message'] = sprintf( __( 'Created %1$d post(s), recorded %2$d existing video(s).', 'furystream' ), $result['created'], $result['recorded'] );
	}
	update_option( FURYSTREAM_OPT_STATE, $state, false );
	return $result;
}

/**
 * @param array<string,mixed> $settings Settings.
 * @return array<string,int>|WP_Error
 */
function furystream_autopost_execute( array $settings ) {
	$state       = get_option( FURYSTREAM_OPT_STATE, array() );
	$initialized = is_array( $state ) && ! empty( $state['initialized'] );
	$known       = get_option( FURYSTREAM_OPT_KNOWN, array() );
	$known       = is_array( $known ) ? array_values( $known ) : array();
	$known_set   = array_flip( $known );
	$baseline    = ! $initialized && empty( $settings['autopost_import_existing'] );
	$max         = max( 1, min( 20, (int) $settings['max_per_run'] ) );

	$candidates = array(); // file_id => row, newest first.
	$cursor     = '';
	for ( $page = 0; $page < FURYSTREAM_SCAN_PAGES; $page++ ) {
		$query = array(
			'status' => 'ready',
			'sort'   => '-created_at',
			'limit'  => 100,
		);
		if ( '' !== $cursor ) {
			$query['cursor'] = $cursor;
		}
		$res = Furystream_API::files( $query );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$fresh = 0;
		foreach ( isset( $res['data'] ) && is_array( $res['data'] ) ? $res['data'] : array() as $row ) {
			if ( ! is_array( $row ) || ! isset( $row['file_id'] ) || ! furystream_is_valid_id( $row['file_id'] ) ) {
				continue;
			}
			if ( isset( $known_set[ $row['file_id'] ] ) || isset( $candidates[ $row['file_id'] ] ) ) {
				continue;
			}
			$candidates[ $row['file_id'] ] = $row;
			++$fresh;
		}
		$cursor = isset( $res['next_cursor'] ) && is_string( $res['next_cursor'] ) ? $res['next_cursor'] : '';
		if ( '' === $cursor || ( ! $baseline && 0 === $fresh ) ) {
			break;
		}
	}

	if ( $baseline ) {
		furystream_save_known( array_merge( $known, array_keys( $candidates ) ) );
		return array(
			'created'  => 0,
			'recorded' => count( $candidates ),
		);
	}

	$created = 0;
	// Oldest first, so the newest video gets the latest post date.
	foreach ( array_reverse( $candidates, true ) as $id => $row ) {
		if ( $created >= $max ) {
			break;
		}
		if ( furystream_post_exists( $id ) || furystream_create_post( $row, $settings ) ) {
			$known[] = $id;
			++$created;
		}
	}
	furystream_save_known( $known );
	return array(
		'created'  => $created,
		'recorded' => 0,
	);
}

/**
 * @param array<int,string> $ids Ids.
 */
function furystream_save_known( array $ids ) {
	$ids = array_values( array_unique( $ids ) );
	if ( count( $ids ) > FURYSTREAM_KNOWN_MAX ) {
		$ids = array_slice( $ids, -FURYSTREAM_KNOWN_MAX );
	}
	update_option( FURYSTREAM_OPT_KNOWN, $ids, false );
}

/**
 * @param string $id File id.
 * @return bool
 */
function furystream_post_exists( $id ) {
	$found = get_posts(
		array(
			'post_type'        => 'post',
			'post_status'      => 'any',
			'meta_key'         => '_fs_file_id', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'       => $id, // phpcs:ignore WordPress.DB.SlowDBQuery
			'numberposts'      => 1,
			'fields'           => 'ids',
			'suppress_filters' => true,
		)
	);
	return ! empty( $found );
}

/**
 * @param array<string,mixed> $row      API row.
 * @param array<string,mixed> $settings Settings.
 * @return bool True when the post was created.
 */
function furystream_create_post( array $row, array $settings ) {
	$id     = (string) $row['file_id'];
	if ( ! isset( $row['description'] ) ) {
		// The list has no description; the detail call does.
		$detail = Furystream_API::file( $id );
		if ( ! is_wp_error( $detail ) && is_array( $detail ) && isset( $detail['description'] ) ) {
			$row['description'] = $detail['description'];
		}
	}
	$vars   = furystream_template_vars( $row );
	$title  = isset( $row['title'] ) && is_scalar( $row['title'] ) ? sanitize_text_field( (string) $row['title'] ) : '';
	$author = (int) $settings['author'];
	if ( $author < 1 || ! get_userdata( $author ) ) {
		$admins = get_users(
			array(
				'role'   => 'administrator',
				'number' => 1,
				'fields' => 'ID',
			)
		);
		$author = $admins ? (int) $admins[0] : 0;
	}
	$args = array(
		'post_type'    => 'post',
		'post_title'   => '' !== $title ? $title : $id,
		'post_content' => furystream_render_template( (string) $settings['template'], $vars ),
		'post_status'  => 'publish' === $settings['post_status'] ? 'publish' : 'draft',
		'post_author'  => $author,
		'meta_input'   => array( '_fs_file_id' => $id ),
	);
	if ( (int) $settings['category'] > 0 && term_exists( (int) $settings['category'], 'category' ) ) {
		$args['post_category'] = array( (int) $settings['category'] );
	}
	$post_id = wp_insert_post( wp_slash( $args ), true );
	return ! is_wp_error( $post_id ) && $post_id > 0;
}
