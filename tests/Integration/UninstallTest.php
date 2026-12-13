<?php
/**
 * Uninstall tests.
 *
 * @package Cokama\Timetables\Tests\Integration
 */

namespace Cokama\Timetables\Tests\Integration;

use Cokama\Timetables\Storage\Activities;
use Cokama\Timetables\Support\Config;

/**
 * Data is kept by default and removed only when the box was ticked.
 */
final class UninstallTest extends PluginTestCase {

	/**
	 * The option starts off, so nothing is removed.
	 *
	 * @return void
	 */
	public function test_data_is_kept_by_default() {
		update_option( Config::OPTION, array( 'remove_on_uninstall' => false ), false );

		$timetable = $this->make_timetable( 'Keep me' );
		$activity  = $this->make_activity( $timetable );

		$this->run_uninstall();

		$this->assertTrue( $this->table_exists(), 'settings=' . wp_json_encode( get_option( Config::OPTION ) ) . ' table=' . Activities::table() );
		$this->assertFalse( (bool) get_option( Config::OPTION )['remove_on_uninstall'] );
		$this->assertNotNull( $this->timetables->get( $timetable ) );
		$this->assertNotNull( Activities::get( $activity ) );
		$this->assertFalse( (bool) ( Config::all()['remove_on_uninstall'] ?? false ) );
	}

	/**
	 * With the box ticked, the table, options and timetables go.
	 *
	 * @return void
	 */
	public function test_data_is_removed_when_ticked() {
		$timetable = $this->make_timetable( 'Remove me' );
		$this->make_activity( $timetable );

		update_option(
			Config::OPTION,
			array(
				'remove_on_uninstall' => true,
			),
			false
		);
		update_option( 'cokama_tt_extra_option', 'x', false );

		$this->run_uninstall();

		$this->assertFalse( $this->table_exists() );
		wp_cache_delete( 'cokama_tt_extra_option', 'options' );

		$this->assertFalse( get_option( Config::OPTION ) );
		$this->assertFalse( get_option( 'cokama_tt_extra_option' ) );
		$this->assertNull( get_post( $timetable ) );

		// Leave the shared test database as the rest of the suite expects it.
		Activities::install();
	}

	/**
	 * Run the real uninstall file, exactly as WordPress would.
	 *
	 * @return void
	 */
	private function run_uninstall() {
		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			define( 'WP_UNINSTALL_PLUGIN', 'cokama-timetables/cokama-timetables.php' );
		}

		include dirname( __DIR__, 2 ) . '/uninstall.php';
	}

	/**
	 * Does the activities table exist?
	 *
	 * @return bool
	 */
	private function table_exists() {
		global $wpdb;

		$table = Activities::table();
		$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) );

		return $found === $table;
	}
}
