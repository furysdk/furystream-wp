<?php
/**
 * Dashboard widget: views (last 30 days) and balance.
 *
 * @package FuryStream
 */

defined( 'ABSPATH' ) || exit;

add_action( 'wp_dashboard_setup', 'furystream_register_widget' );

function furystream_register_widget() {
	if ( ! current_user_can( 'manage_options' ) || ! furystream_has_key() ) {
		return;
	}
	wp_add_dashboard_widget( 'furystream_widget', 'FuryStream', 'furystream_render_widget' );
}

/**
 * @return array<string,mixed>
 */
function furystream_widget_data() {
	$cached = get_transient( FURYSTREAM_TRANSIENT_WIDGET );
	if ( is_array( $cached ) ) {
		return $cached;
	}
	$data  = array(
		'views'   => null,
		'balance' => array(),
		'errors'  => array(),
	);
	$to    = gmdate( 'Y-m-d' );
	$from  = gmdate( 'Y-m-d', time() - 30 * DAY_IN_SECONDS );
	$stats = Furystream_API::stats_summary( $from, $to );
	if ( is_wp_error( $stats ) ) {
		$data['errors'][] = $stats->get_error_message();
	} elseif ( isset( $stats['totals']['views'] ) && is_numeric( $stats['totals']['views'] ) ) {
		$data['views'] = (int) $stats['totals']['views'];
	}
	$bal = Furystream_API::balance();
	if ( is_wp_error( $bal ) ) {
		$data['errors'][] = $bal->get_error_message();
	} else {
		$cur = isset( $bal['currency'] ) && is_string( $bal['currency'] ) ? strtoupper( substr( $bal['currency'], 0, 8 ) ) : '';
		foreach ( array(
			'available_micro' => 'available',
			'pending_micro'   => 'pending',
			'on_hold_micro'   => 'on_hold',
		) as $field => $label ) {
			if ( isset( $bal[ $field ] ) && is_numeric( $bal[ $field ] ) ) {
				// Amounts are micro units: 1 000 000 = 1.00.
				$data['balance'][ $label ] = trim( number_format_i18n( (float) $bal[ $field ] / 1000000, 2 ) . ' ' . $cur );
			}
		}
	}
	// Cache good results for 15 minutes, failures only briefly.
	set_transient( FURYSTREAM_TRANSIENT_WIDGET, $data, $data['errors'] ? MINUTE_IN_SECONDS : 15 * MINUTE_IN_SECONDS );
	return $data;
}

function furystream_render_widget() {
	$d = furystream_widget_data();
	foreach ( $d['errors'] as $msg ) {
		echo '<p style="color:#b32d2e">' . esc_html( $msg ) . '</p>';
	}
	echo '<ul>';
	if ( null !== $d['views'] ) {
		echo '<li><strong>' . esc_html__( 'Views, last 30 days:', 'furystream' ) . '</strong> ' . esc_html( number_format_i18n( $d['views'] ) ) . '</li>';
	}
	foreach ( $d['balance'] as $k => $v ) {
		echo '<li><strong>' . esc_html( ucfirst( str_replace( '_', ' ', $k ) ) ) . ':</strong> ' . esc_html( $v ) . '</li>';
	}
	echo '</ul>';
}
