<?php
/**
 * PHPStan bootstrap: the plugin's constants and the prefixed engine autoloader.
 *
 * @package Cokama\Timetables
 */

defined( 'ABSPATH' ) || define( 'ABSPATH', __DIR__ . '/wordpress-stub/' );
define( 'COKAMA_TT_VERSION', '1.2.22' );
define( 'COKAMA_TT_FILE', dirname( __DIR__ ) . '/cokama-timetables.php' );
define( 'COKAMA_TT_DIR', dirname( __DIR__ ) . '/' );
define( 'COKAMA_TT_URL', 'https://example.test/wp-content/plugins/cokama-timetables/' );
define( 'COKAMA_TT_SLUG', 'cokama-timetables' );
define( 'COKAMA_TT_PREFIX', 'cokama_tt_' );

require_once dirname( __DIR__ ) . '/vendor-prefixed/autoload.php';
require_once dirname( __DIR__ ) . '/src/Support/Autoload.php';

\Cokama\Timetables\Support\Autoload::register();
