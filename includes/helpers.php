<?php
/**
 * Pure helper functions. They use no WordPress functions so they can be tested alone.
 *
 * @package FuryStream
 */

defined( 'ABSPATH' ) || exit;

/**
 * Escape a string for HTML text or attribute context.
 *
 * @param mixed $value Value.
 * @return string
 */
function furystream_h( $value ) {
	return htmlspecialchars( (string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' );
}

/**
 * Is this a valid file id (base62, 12 chars)?
 *
 * @param mixed $id Candidate.
 * @return bool
 */
function furystream_is_valid_id( $id ) {
	return is_string( $id ) && 1 === preg_match( '/^[A-Za-z0-9]{12}$/D', $id );
}

/**
 * Clean a CSS width. Accepts 100%, 640, 640px, 40em, 50vw. Falls back to 100%.
 *
 * @param mixed $width Width.
 * @return string
 */
function furystream_clean_width( $width ) {
	$width = trim( (string) $width );
	if ( preg_match( '/^\d{1,4}$/D', $width ) ) {
		return $width . 'px';
	}
	if ( preg_match( '/^\d{1,4}(\.\d{1,2})?(px|%|em|rem|vw)$/D', $width ) ) {
		return $width;
	}
	return '100%';
}

/**
 * Clean an aspect ratio such as 16/9. Falls back to 16/9.
 *
 * @param mixed $ratio Ratio.
 * @return string
 */
function furystream_clean_ratio( $ratio ) {
	if ( preg_match( '/^(\d{1,4})\s*[\/:]\s*(\d{1,4})$/D', trim( (string) $ratio ), $m ) && (int) $m[1] > 0 && (int) $m[2] > 0 ) {
		return (int) $m[1] . '/' . (int) $m[2];
	}
	return '16/9';
}

/**
 * Official iframe embed. Returns '' for an invalid id.
 *
 * @param string $id    File id.
 * @param string $width Width.
 * @param string $ratio Ratio.
 * @return string
 */
function furystream_iframe_html( $id, $width = '100%', $ratio = '16/9' ) {
	if ( ! furystream_is_valid_id( $id ) ) {
		return '';
	}
	$src   = FURYSTREAM_EMBED_BASE . '/embed/player?file=' . rawurlencode( $id );
	$style = 'border:0;width:' . furystream_clean_width( $width ) . ';aspect-ratio:' . furystream_clean_ratio( $ratio ) . ';' . FURYSTREAM_IFRAME_FILL;
	return '<iframe src="' . furystream_h( $src ) . '" allow="autoplay; fullscreen; picture-in-picture; encrypted-media" allowfullscreen loading="lazy" referrerpolicy="origin" style="' . furystream_h( $style ) . '"></iframe>';
}

/**
 * Official script tag embed. Returns '' for an invalid id.
 *
 * @param string $id File id.
 * @return string
 */
function furystream_tag_html( $id ) {
	if ( ! furystream_is_valid_id( $id ) ) {
		return '';
	}
	if ( function_exists( 'wp_enqueue_script' ) ) {
		wp_enqueue_script(
			'furystream-embed',
			FURYSTREAM_EMBED_BASE . '/player/embed.js',
			array(),
			null, // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- external script, versioned by its host.
			array(
				'strategy'  => 'async',
				'in_footer' => true,
			)
		);
	}
	return '<fury-player file="' . furystream_h( $id ) . '"></fury-player>';
}

/**
 * Embed in the requested mode (iframe or tag).
 *
 * @param string $id    File id.
 * @param string $mode  iframe|tag.
 * @param string $width Width (iframe only).
 * @param string $ratio Ratio (iframe only).
 * @return string
 */
function furystream_embed_html( $id, $mode = 'iframe', $width = '100%', $ratio = '16/9' ) {
	if ( 'tag' === $mode ) {
		return furystream_tag_html( $id );
	}
	return furystream_iframe_html( $id, $width, $ratio );
}

/**
 * Replace {title} {description} {embed} {thumbnail} in one pass.
 * Values must already be safe for the place they end up in.
 *
 * @param string               $template Template.
 * @param array<string,string> $vars     Map of token name to value.
 * @return string
 */
function furystream_render_template( $template, array $vars ) {
	$map = array();
	foreach ( array( 'title', 'description', 'embed', 'thumbnail' ) as $name ) {
		$map[ '{' . $name . '}' ] = isset( $vars[ $name ] ) ? (string) $vars[ $name ] : '';
	}
	return strtr( (string) $template, $map );
}

/**
 * Build the token values for one API file row. Title and description are
 * escaped, the embed is a shortcode (survives post sanitizing in cron),
 * the thumbnail is an escaped <img> or ''.
 *
 * @param array<string,mixed> $file API file row.
 * @return array<string,string>
 */
function furystream_template_vars( array $file ) {
	$id    = isset( $file['file_id'] ) ? (string) $file['file_id'] : '';
	$title = isset( $file['title'] ) && is_scalar( $file['title'] ) ? trim( (string) $file['title'] ) : '';
	$desc  = isset( $file['description'] ) && is_scalar( $file['description'] ) ? trim( (string) $file['description'] ) : '';
	$thumb = isset( $file['thumbnail_url'] ) && is_string( $file['thumbnail_url'] ) ? $file['thumbnail_url'] : '';

	$img = '';
	if ( 1 === preg_match( '#^https://[^\s"\'<>]+$#D', $thumb ) ) {
		$img = '<img src="' . furystream_h( $thumb ) . '" alt="' . furystream_h( $title ) . '" loading="lazy" />';
	}
	return array(
		'title'       => furystream_h( $title ),
		'description' => furystream_h( $desc ),
		'embed'       => furystream_is_valid_id( $id ) ? '[fs id="' . $id . '"]' : '',
		'thumbnail'   => $img,
	);
}

/**
 * Turn every [fs:FILEID] into [fs id="FILEID"]. Only valid ids are touched.
 *
 * @param string $content Post content.
 * @return string
 */
function furystream_expand_short_form( $content ) {
	$content = (string) $content;
	if ( false === strpos( $content, '[fs:' ) ) {
		return $content;
	}
	$out = preg_replace_callback(
		'/\[fs:([A-Za-z0-9]{12})\]/',
		static function ( $m ) {
			return '[fs id="' . $m[1] . '"]';
		},
		$content
	);
	return null === $out ? $content : $out;
}

/**
 * Message from a JSON problem document (or a generic fallback).
 *
 * @param mixed $body Decoded JSON body.
 * @param int   $code HTTP status.
 * @return string Plain text, no markup.
 */
function furystream_problem_message( $body, $code ) {
	$parts = array();
	if ( is_array( $body ) ) {
		foreach ( array( 'title', 'detail' ) as $k ) {
			if ( isset( $body[ $k ] ) && is_string( $body[ $k ] ) && '' !== trim( $body[ $k ] ) ) {
				$parts[] = trim( $body[ $k ] );
			}
		}
	}
	$text = $parts ? implode( ': ', $parts ) : 'HTTP ' . (int) $code;
	$text = trim( preg_replace( '/\s+/', ' ', ( function_exists( 'wp_strip_all_tags' ) ? wp_strip_all_tags( $text ) : preg_replace( '/<[^>]*>/', '', $text ) ) ) );
	return function_exists( 'mb_substr' ) ? mb_substr( $text, 0, 200 ) : substr( $text, 0, 200 );
}

/**
 * Show a key as fsk_••••abcd. Never returns the full key.
 *
 * @param string $key API key.
 * @return string
 */
function furystream_mask_key( $key ) {
	$key = (string) $key;
	if ( '' === $key ) {
		return '';
	}
	return 'fsk_' . "\u{2022}\u{2022}\u{2022}\u{2022}" . substr( $key, -4 );
}

/**
 * Does the string look like an API key?
 *
 * @param string $key Key.
 * @return bool
 */
function furystream_is_valid_key( $key ) {
	return 1 === preg_match( '/^fsk_[A-Za-z0-9_\-]{8,200}$/D', (string) $key );
}

/**
 * Compare a release tag like v1.2.0 with a version.
 *
 * @param string $tag Tag name.
 * @return string Clean version or ''.
 */
function furystream_clean_tag( $tag ) {
	$tag = ltrim( trim( (string) $tag ), 'vV' );
	return 1 === preg_match( '/^\d+\.\d+\.\d+$/D', $tag ) ? $tag : '';
}
