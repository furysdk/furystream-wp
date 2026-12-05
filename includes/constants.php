<?php
/**
 * The one place for fixed values.
 *
 * @package FuryStream
 */

defined( 'ABSPATH' ) || exit;

define( 'FURYSTREAM_API_BASE', 'https://api.furystream.com/api/v1' );
define( 'FURYSTREAM_EMBED_BASE', 'https://furystream.com' );

define( 'FURYSTREAM_OPT_SETTINGS', 'furystream_settings' );
define( 'FURYSTREAM_OPT_KEY', 'furystream_api_key' );
define( 'FURYSTREAM_OPT_STATE', 'furystream_autopost_state' );
define( 'FURYSTREAM_OPT_KNOWN', 'furystream_known_ids' );
define( 'FURYSTREAM_CRON_HOOK', 'furystream_autopost_event' );
define( 'FURYSTREAM_CRON_SCHEDULE', 'furystream_15min' );
define( 'FURYSTREAM_TRANSIENT_WIDGET', 'furystream_widget' );
define( 'FURYSTREAM_TRANSIENT_LOCK', 'furystream_autopost_lock' );

/** Responsive block plus a spinner that shows until the player page paints. */
define( 'FURYSTREAM_IFRAME_FILL', 'display:block;max-width:100%;background:#000 url(data:image/svg+xml,%3Csvg%20xmlns=%27http://www.w3.org/2000/svg%27%20viewBox=%270%200%2050%2050%27%3E%3Ccircle%20cx=%2725%27%20cy=%2725%27%20r=%2720%27%20fill=%27none%27%20stroke=%27%23fff%27%20stroke-opacity=%27.25%27%20stroke-width=%274%27/%3E%3Cpath%20d=%27M25%205a20%2020%200%200%201%2020%2020%27%20fill=%27none%27%20stroke=%27%23fff%27%20stroke-width=%274%27%20stroke-linecap=%27round%27%3E%3CanimateTransform%20attributeName=%27transform%27%20type=%27rotate%27%20from=%270%2025%2025%27%20to=%27360%2025%2025%27%20dur=%27.8s%27%20repeatCount=%27indefinite%27/%3E%3C/path%3E%3C/svg%3E) center/44px no-repeat' );
