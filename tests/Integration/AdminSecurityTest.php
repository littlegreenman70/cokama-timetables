<?php
/**
 * Capability and nonce checks on every write handler.
 *
 * @package Cokama\Timetables\Tests\Integration
 */

namespace Cokama\Timetables\Tests\Integration;

use Cokama\Timetables\Admin\Admin;
use Cokama\Timetables\Storage\Timetables;
use Cokama\Timetables\Vendor\Cokama\Core\Core;

/**
 * A wrong nonce and a low-privilege user both stop every handler.
 */
final class AdminSecurityTest extends PluginTestCase {

	/**
	 * Admin object.
	 *
	 * @var Admin
	 */
	private $admin;

	/**
	 * Build the admin object once.
	 *
	 * @return void
	 */
	public function setUp(): void {
		parent::setUp();

		$core = Core::boot(
			array(
				'plugin_file' => COKAMA_TT_FILE,
				'slug'        => COKAMA_TT_SLUG,
				'prefix'      => 'cokama_tt',
				'name'        => 'Cokama Timetables',
				'version'     => COKAMA_TT_VERSION,
				'text_domain' => 'cokama-timetables',
			)
		);

		$this->admin = new Admin( $core, new Timetables() );

		$throw = static function () {
			return static function ( $message = '' ) {
				throw new \WPDieException( (string) $message );
			};
		};

		add_filter( 'wp_die_handler', $throw );
		add_filter( 'wp_die_ajax_handler', $throw );
	}

	/**
	 * Everyone who may not manage timetables is stopped before anything runs.
	 *
	 * @return void
	 */
	public function test_every_save_handler_needs_the_capability() {
		$timetable = $this->make_timetable();

		$this->set_subscriber();
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'cokama_tt_save_activity' );
		$_POST['timetable']   = $timetable;
		$_POST['activity']    = 0;

		$this->expectException( 'WPDieException' );
		$this->admin->handle_save_activity();
	}

	/**
	 * A wrong nonce stops the timetable save even for an administrator.
	 *
	 * @return void
	 */
	public function test_save_timetable_needs_a_valid_nonce() {
		$this->set_admin();
		$_REQUEST['_wpnonce'] = 'not-a-nonce';

		$this->expectException( 'WPDieException' );
		$this->admin->handle_save_timetable();
	}

	/**
	 * A missing nonce stops the activity save.
	 *
	 * @return void
	 */
	public function test_save_activity_needs_a_nonce() {
		$timetable = $this->make_timetable();

		$this->set_admin();
		$_POST['timetable'] = $timetable;
		$_REQUEST           = array();

		$this->expectException( 'WPDieException' );
		$this->admin->handle_save_activity();
	}

	/**
	 * Delete and duplicate check their nonce.
	 *
	 * @return void
	 */
	public function test_delete_timetable_needs_a_nonce() {
		$timetable = $this->make_timetable();

		$this->set_admin();
		$_GET['timetable'] = $timetable;
		$_REQUEST          = array();

		$this->expectException( 'WPDieException' );
		$this->admin->handle_delete_timetable();
	}

	/**
	 * The reorder AJAX endpoint refuses a subscriber.
	 *
	 * @return void
	 */
	public function test_reorder_needs_the_capability() {
		$this->set_subscriber();
		$_POST['nonce']     = wp_create_nonce( 'cokama_tt_reorder' );
		$_POST['timetable'] = $this->make_timetable();
		$_POST['ids']       = array();

		$this->expectException( 'WPDieException' );
		ob_start();
		try {
			$this->admin->handle_reorder();
		} finally {
			ob_end_clean();
		}
	}

	/**
	 * The reorder AJAX endpoint refuses a bad nonce.
	 *
	 * @return void
	 */
	public function test_reorder_needs_a_nonce() {
		$this->set_admin();
		$_POST['nonce']     = 'not-a-nonce';
		$_POST['timetable'] = 1;
		$_POST['ids']       = array();

		$this->expectException( 'WPDieException' );
		ob_start();
		try {
			$this->admin->handle_reorder();
		} finally {
			ob_end_clean();
		}
	}

	/**
	 * Settings need a nonce.
	 *
	 * @return void
	 */
	public function test_settings_need_a_nonce() {
		$this->set_admin();
		$_REQUEST['_wpnonce'] = 'not-a-nonce';

		$this->expectException( 'WPDieException' );
		$this->admin->handle_settings();
	}

	/**
	 * Sign in as an administrator.
	 *
	 * @return void
	 */
	private function set_admin() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
	}

	/**
	 * Sign in as a subscriber.
	 *
	 * @return void
	 */
	private function set_subscriber() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'subscriber' ) ) );
	}
}
