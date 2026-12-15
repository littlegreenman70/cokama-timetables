<?php
/**
 * Plugin Name:       Cokama Timetables
 * Plugin URI:        https://cokama.com/plugins/cokama-timetables/
 * Description:       Build class and activity timetables with days, repeat rules and times, then show them grouped by day.
 * Version:           1.2.22
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            iWorks Ireland
 * Author URI:        https://cokama.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       cokama-timetables
 * Domain Path:       /languages
 *
 * @package Cokama\Timetables
 */

defined( 'ABSPATH' ) || exit;

define( 'COKAMA_TT_VERSION', '1.2.22' );
define( 'COKAMA_TT_FILE', __FILE__ );
define( 'COKAMA_TT_DIR', plugin_dir_path( __FILE__ ) );
define( 'COKAMA_TT_URL', plugin_dir_url( __FILE__ ) );
define( 'COKAMA_TT_SLUG', 'cokama-timetables' );
define( 'COKAMA_TT_PREFIX', 'cokama_tt_' );

$cokama_tt_autoload = COKAMA_TT_DIR . 'vendor-prefixed/autoload.php';
if ( is_readable( $cokama_tt_autoload ) ) {
	require_once $cokama_tt_autoload;
	require_once COKAMA_TT_DIR . 'src/Support/Autoload.php';
	Cokama\Timetables\Support\Autoload::register();
} else {
	require_once COKAMA_TT_DIR . 'vendor/autoload.php';
}

register_activation_hook( __FILE__, array( 'Cokama\\Timetables\\Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Cokama\\Timetables\\Plugin', 'deactivate' ) );

add_action( 'init', array( 'Cokama\\Timetables\\Plugin', 'boot' ), -1 );
