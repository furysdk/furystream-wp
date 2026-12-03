<?php
/**
 * Read-only API client.
 *
 * @package FuryStream
 */

defined( 'ABSPATH' ) || exit;

class Furystream_API {

	/**
	 * GET a path under the API base.
	 *
	 * @param string               $path  Path starting with /.
	 * @param array<string,scalar> $query Query args.
	 * @return array<string,mixed>|WP_Error Decoded JSON.
	 */
	public static function get( $path, array $query = array() ) {
		$key = furystream_get_key();
		if ( '' === $key ) {
			return new WP_Error( 'furystream_no_key', __( 'No API key is set.', 'furystream' ) );
		}
		$url = FURYSTREAM_API_BASE . $path;
		if ( $query ) {
			$url = add_query_arg( array_map( 'rawurlencode', array_map( 'strval', $query ) ), $url );
		}
		$res = wp_safe_remote_get(
			$url,
			array(
				'timeout'     => 10,
				'redirection' => 0,
				'user-agent'  => 'FuryStream-WP/' . FURYSTREAM_VERSION,
				'headers'     => array(
					'Authorization' => 'Bearer ' . $key,
					'Accept'        => 'application/json',
				),
			)
		);
		if ( is_wp_error( $res ) ) {
			return new WP_Error( 'furystream_network', __( 'Could not reach FuryStream. Try again later.', 'furystream' ) );
		}
		$code = (int) wp_remote_retrieve_response_code( $res );
		$body = json_decode( wp_remote_retrieve_body( $res ), true );
		if ( $code < 200 || $code > 299 ) {
			return new WP_Error( 'furystream_http_' . $code, furystream_problem_message( $body, $code ), array( 'status' => $code ) );
		}
		if ( ! is_array( $body ) ) {
			return new WP_Error( 'furystream_bad_json', __( 'FuryStream sent an unreadable answer.', 'furystream' ) );
		}
		return $body;
	}

	/**
	 * @param array<string,scalar> $query Query args.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function files( array $query = array() ) {
		return self::get( '/files', $query );
	}

	/**
	 * One file with its description (the list does not carry it).
	 *
	 * @param string $id File id.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function file( $id ) {
		return self::get( '/files/' . rawurlencode( $id ) );
	}

	/**
	 * @return array<string,mixed>|WP_Error
	 */
	public static function me() {
		return self::get( '/me' );
	}

	/**
	 * @param string $from YYYY-MM-DD.
	 * @param string $to   YYYY-MM-DD.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function stats_summary( $from, $to ) {
		return self::get(
			'/stats/summary',
			array(
				'from' => $from,
				'to'   => $to,
			)
		);
	}

	/**
	 * @return array<string,mixed>|WP_Error
	 */
	public static function balance() {
		return self::get( '/earnings/balance' );
	}
}
