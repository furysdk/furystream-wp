<?php
/**
 * Plain PHP tests for the pure functions. Run: php tests/run.php
 */

define( 'ABSPATH', __DIR__ . '/' );
require __DIR__ . '/../includes/constants.php';
require __DIR__ . '/../includes/helpers.php';

$fails = 0;
$count = 0;

function check( $name, $actual, $expected ) {
	global $fails, $count;
	++$count;
	if ( $actual === $expected ) {
		echo "ok   $name\n";
		return;
	}
	++$fails;
	echo "FAIL $name\n  expected: " . var_export( $expected, true ) . "\n  actual:   " . var_export( $actual, true ) . "\n";
}

// Id validation.
check( 'id valid 12', furystream_is_valid_id( 'aB3dE5gH7jK9' ), true );
check( 'id valid 12', furystream_is_valid_id( 'abcDEF123456' ), true );
check( 'id too long 13', furystream_is_valid_id( str_repeat( 'a', 13 ) ), false );
check( 'id too short', furystream_is_valid_id( 'abcde' ), false );
check( 'id too long', furystream_is_valid_id( str_repeat( 'a', 33 ) ), false );
check( 'id has dash', furystream_is_valid_id( 'abc-def12' ), false );
check( 'id has quote', furystream_is_valid_id( 'abcdef123456"><x' ), false );
check( 'id trailing newline', furystream_is_valid_id( "abcdef123456\n" ), false );
check( 'id not string', furystream_is_valid_id( 123456789 ), false );
check( 'id empty', furystream_is_valid_id( '' ), false );

// Embed builders.
check(
	'iframe exact',
	furystream_iframe_html( 'aB3dE5gH7jK9' ),
	'<iframe src="https://furystream.com/embed/player?file=aB3dE5gH7jK9" allow="autoplay; fullscreen; picture-in-picture; encrypted-media" allowfullscreen loading="lazy" referrerpolicy="origin" style="border:0;width:100%;aspect-ratio:16/9;display:block;max-width:100%;background:#000 url(data:image/svg+xml,%3Csvg%20xmlns=%27http://www.w3.org/2000/svg%27%20viewBox=%270%200%2050%2050%27%3E%3Ccircle%20cx=%2725%27%20cy=%2725%27%20r=%2720%27%20fill=%27none%27%20stroke=%27%23fff%27%20stroke-opacity=%27.25%27%20stroke-width=%274%27/%3E%3Cpath%20d=%27M25%205a20%2020%200%200%201%2020%2020%27%20fill=%27none%27%20stroke=%27%23fff%27%20stroke-width=%274%27%20stroke-linecap=%27round%27%3E%3CanimateTransform%20attributeName=%27transform%27%20type=%27rotate%27%20from=%270%2025%2025%27%20to=%27360%2025%2025%27%20dur=%27.8s%27%20repeatCount=%27indefinite%27/%3E%3C/path%3E%3C/svg%3E) center/44px no-repeat"></iframe>'
);
check( 'iframe invalid id empty', furystream_iframe_html( 'x"onload=1' ), '' );
check( 'iframe width px', strpos( furystream_iframe_html( 'abcdef123456', '640' ), 'width:640px;' ) !== false, true );
check( 'iframe bad width falls back', strpos( furystream_iframe_html( 'abcdef123456', '1px;x:y' ), 'width:100%;' ) !== false, true );
check( 'iframe ratio 4:3', strpos( furystream_iframe_html( 'abcdef123456', '100%', '4:3' ), 'aspect-ratio:4/3' ) !== false, true );
check( 'iframe bad ratio', strpos( furystream_iframe_html( 'abcdef123456', '100%', '0/0' ), 'aspect-ratio:16/9' ) !== false, true );
check( 'iframe ratio injection', strpos( furystream_iframe_html( 'abcdef123456', '100%', '16/9;x:y' ), 'x:y' ), false );
check(
	'tag exact',
	furystream_tag_html( 'aB3dE5gH7jK9' ),
	'<fury-player file="aB3dE5gH7jK9"></fury-player>'
);
check( 'tag invalid', furystream_tag_html( '<b>' ), '' );
check( 'mode tag', furystream_embed_html( 'abcdef123456', 'tag' ), furystream_tag_html( 'abcdef123456' ) );
check( 'mode default iframe', furystream_embed_html( 'abcdef123456', 'nonsense' ), furystream_iframe_html( 'abcdef123456' ) );

// Escaping.
check( 'escape', furystream_h( '<a href="x">\'&' ), '&lt;a href=&quot;x&quot;&gt;&#039;&amp;' );

// Template rendering.
$vars = furystream_template_vars(
	array(
		'file_id'       => 'abcdef123456',
		'title'         => 'A <b>"Title"</b>',
		'description'   => 'Line & more',
		'thumbnail_url' => 'https://img.example.com/t.jpg?a=1&b=2',
	)
);
check( 'vars title escaped', $vars['title'], 'A &lt;b&gt;&quot;Title&quot;&lt;/b&gt;' );
check( 'vars embed shortcode', $vars['embed'], '[fs id="abcdef123456"]' );
check( 'vars thumbnail', $vars['thumbnail'], '<img src="https://img.example.com/t.jpg?a=1&amp;b=2" alt="A &lt;b&gt;&quot;Title&quot;&lt;/b&gt;" loading="lazy" />' );
check( 'vars thumbnail non-https dropped', furystream_template_vars( array( 'file_id' => 'abcdef123456', 'thumbnail_url' => 'javascript:alert(1)' ) )['thumbnail'], '' );
check( 'vars bad id no embed', furystream_template_vars( array( 'file_id' => 'bad id' ) )['embed'], '' );
check( 'template tokens', furystream_render_template( '{title} | {description} | {embed}', $vars ), 'A &lt;b&gt;&quot;Title&quot;&lt;/b&gt; | Line &amp; more | [fs id="abcdef123456"]' );
check( 'template single pass', furystream_render_template( '{title}{description}', array( 'title' => '{description}', 'description' => 'D' ) ), '{description}D' );
check( 'template missing var', furystream_render_template( 'a{thumbnail}b', array() ), 'ab' );
check( 'template unknown token kept', furystream_render_template( '{nope}', array() ), '{nope}' );

// Short form parser.
check( 'short basic', furystream_expand_short_form( 'Hi [fs:aB3dE5gH7jK9] bye' ), 'Hi [fs id="aB3dE5gH7jK9"] bye' );
check( 'short two', furystream_expand_short_form( '[fs:abcdef123456][fs:ghijkl123456]' ), '[fs id="abcdef123456"][fs id="ghijkl123456"]' );
check( 'short too short', furystream_expand_short_form( '[fs:abc]' ), '[fs:abc]' );
check( 'short too long', furystream_expand_short_form( '[fs:' . str_repeat( 'a', 33 ) . ']' ), '[fs:' . str_repeat( 'a', 33 ) . ']' );
check( 'short injection', furystream_expand_short_form( '[fs:abcdef123456" mode="tag]' ), '[fs:abcdef123456" mode="tag]' );
check( 'short normal shortcode untouched', furystream_expand_short_form( '[fs id="abcdef123456"]' ), '[fs id="abcdef123456"]' );
check( 'short no marker', furystream_expand_short_form( 'plain' ), 'plain' );

// Problem documents and keys.
check( 'problem title+detail', furystream_problem_message( array( 'title' => 'Unauthorized', 'detail' => 'Bad key' ), 401 ), 'Unauthorized: Bad key' );
check( 'problem strips tags', furystream_problem_message( array( 'title' => '<b>Oops</b>' ), 500 ), 'Oops' );
check( 'problem fallback', furystream_problem_message( null, 502 ), 'HTTP 502' );
check( 'problem long cut', strlen( furystream_problem_message( array( 'title' => str_repeat( 'x', 500 ) ), 500 ) ), 200 );
check( 'key valid', furystream_is_valid_key( 'fsk_abcdef123456' ), true );
check( 'key wrong prefix', furystream_is_valid_key( 'abc_abcdef123456' ), false );
check( 'key with space', furystream_is_valid_key( 'fsk_abc def123456' ), false );
check( 'key mask hides', strpos( furystream_mask_key( 'fsk_secretsecret1234' ), 'secret' ), false );
check( 'key mask tail', substr( furystream_mask_key( 'fsk_secretsecret1234' ), -4 ), '1234' );
check( 'key mask empty', furystream_mask_key( '' ), '' );
check( 'tag clean v', furystream_clean_tag( 'v1.2.3' ), '1.2.3' );
check( 'tag clean bad', furystream_clean_tag( 'latest' ), '' );

echo "\n$count checks, $fails failed\n";
exit( $fails ? 1 : 0 );
