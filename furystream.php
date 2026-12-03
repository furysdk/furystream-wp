<?php
/**
 * Plugin Name:       FuryStream
 * Plugin URI:        https://github.com/furysdk/furystream-wp
 * Description:       Embed FuryStream videos with a shortcode or block, and optionally auto-post new videos and see your stats. No API key needed for embedding.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Anežka Křenková
 * Author URI:        mailto:support@furystream.com
 * License:           MIT
 * License URI:       https://opensource.org/licenses/MIT
 * Text Domain:       furystream
 *
 * @package FuryStream
 */

defined( 'ABSPATH' ) || exit;

define( 'FURYSTREAM_VERSION', '1.0.0' );
define( 'FURYSTREAM_FILE', __FILE__ );
define( 'FURYSTREAM_DIR', plugin_dir_path( __FILE__ ) );
define( 'FURYSTREAM_URL', plugin_dir_url( __FILE__ ) );

require_once FURYSTREAM_DIR . 'includes/constants.php';
require_once FURYSTREAM_DIR . 'includes/helpers.php';
require_once FURYSTREAM_DIR . 'includes/options.php';
require_once FURYSTREAM_DIR . 'includes/class-furystream-api.php';
require_once FURYSTREAM_DIR . 'includes/shortcode.php';
require_once FURYSTREAM_DIR . 'includes/block.php';
require_once FURYSTREAM_DIR . 'includes/autopost.php';
require_once FURYSTREAM_DIR . 'includes/widget.php';
require_once FURYSTREAM_DIR . 'includes/updater.php';
require_once FURYSTREAM_DIR . 'includes/admin.php';

register_activation_hook( __FILE__, 'furystream_activate' );
register_deactivation_hook( __FILE__, 'furystream_deactivate' );

/**
 * Activation: store defaults without overwriting existing values.
 */
function furystream_activate() {
	add_option( FURYSTREAM_OPT_SETTINGS, furystream_default_settings(), '', 'no' );
}

/**
 * Deactivation: stop the schedule.
 */
function furystream_deactivate() {
	wp_clear_scheduled_hook( FURYSTREAM_CRON_HOOK );
}
