<?php
/**
 * Plugin bootstrap.
 *
 * @package Cokama\Timetables
 */

namespace Cokama\Timetables;

use Cokama\Timetables\Admin\Admin;
use Cokama\Timetables\Cli\Demo;
use Cokama\Timetables\Elementor\Elementor;
use Cokama\Timetables\Frontend\Assets;
use Cokama\Timetables\Frontend\Block;
use Cokama\Timetables\Frontend\Renderer;
use Cokama\Timetables\Storage\Activities;
use Cokama\Timetables\Storage\Timetables;
use Cokama\Timetables\Support\Config;
use Cokama\Timetables\Vendor\Cokama\Import\Support\Strings;
use Cokama\Timetables\Vendor\Cokama\Core\Core;

/**
 * Wires the plugin together once WordPress is loaded.
 */
final class Plugin {

	/**
	 * Singleton.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Shared core.
	 *
	 * @var Core|null
	 */
	private $core = null;

	/**
	 * Timetables.
	 *
	 * @var Timetables|null
	 */
	private $timetables = null;

	/**
	 * Renderer.
	 *
	 * @var Renderer|null
	 */
	private $renderer = null;

	/**
	 * Hook callback.
	 *
	 * @return void
	 */
	public static function boot() {
		self::instance();
	}

	/**
	 * Boot once.
	 *
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->start();
		}

		return self::$instance;
	}

	/**
	 * Hook everything.
	 *
	 * @return void
	 */
	private function start() {
		Strings::set_text_domain( 'cokama-timetables' );

		$this->core = Core::boot(
			array(
				'plugin_file' => COKAMA_TT_FILE,
				'slug'        => COKAMA_TT_SLUG,
				'prefix'      => 'cokama_tt',
				'name'        => __( 'Cokama Timetables', 'cokama-timetables' ),
				'version'     => COKAMA_TT_VERSION,
				'text_domain' => 'cokama-timetables',
				'capability'  => Config::capability(),
				'description' => __( 'Class and activity timetables with real days, times and repeat rules.', 'cokama-timetables' ),
				'tagline'     => __( 'What is on, day by day.', 'cokama-timetables' ),
				'wporg_url'   => 'https://wordpress.org/plugins/cokama-timetables/',
				'icon'        => 'dashicons-calendar-alt',
			)
		);

		$this->timetables = new Timetables();
		$this->renderer   = new Renderer( $this->timetables );

		$this->timetables->register_post_type();

		$assets = new Assets();
		$assets->register();

		$block = new Block( $this->renderer, $this->timetables );
		$block->hooks();

		$elementor = new Elementor();
		$elementor->hooks();

		add_shortcode( 'cokama_timetable', array( $this->renderer, 'shortcode' ) );

		if ( is_admin() ) {
			$admin = new Admin( $this->core, $this->timetables );
			$admin->hooks();
		}

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			$demo = new Demo( $this->timetables );
			$demo->register();
		}
	}

	/**
	 * Shared core.
	 *
	 * @return Core|null
	 */
	public function core() {
		return $this->core;
	}

	/**
	 * Activation: create the activities table.
	 *
	 * @return void
	 */
	public static function activate() {
		Activities::install();
		( new Timetables() )->register_post_type();
		flush_rewrite_rules();
	}

	/**
	 * Deactivation.
	 *
	 * @return void
	 */
	public static function deactivate() {
		flush_rewrite_rules();
	}
}
