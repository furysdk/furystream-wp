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
define( 'FURYSTREAM_TRANSIENT_UPDATE', 'furystream_update_info' );
define( 'FURYSTREAM_TRANSIENT_LOCK', 'furystream_autopost_lock' );
define( 'FURYSTREAM_GITHUB_REPO', 'furysdk/furystream-wp' );
