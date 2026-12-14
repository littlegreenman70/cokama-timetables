<?php
/**
 * Public API, hooks and engine reader tests.
 *
 * @package Cokama\Timetables\Tests\Integration
 */

namespace Cokama\Timetables\Tests\Integration;

use Cokama\Timetables\Api;
use Cokama\Timetables\Schedule\Schedule;

/**
 * The supported add-on surface stays stable.
 */
final class ApiTest extends PluginTestCase {

	/**
	 * Version and capability match the plugin.
	 *
	 * @return void
	 */
	public function test_version_and_capability() {
		$this->assertSame( COKAMA_TT_VERSION, Api::version() );
		$this->assertSame( 'edit_pages', Api::capability() );
	}

	/**
	 * Timetable and activity helpers round-trip through the API.
	 *
	 * @return void
	 */
	public function test_timetable_and_activity_access() {
		$id    = Api::create_timetable( 'API timetable', 'Main hall', array() );
		$today = (int) current_time( 'N' );
		$aid   = Api::save_activity(
			(int) $id,
			array(
				'name'     => 'API class',
				'sessions' => array(
					array(
						'days'   => array( $today ),
						'repeat' => Schedule::WEEKLY,
						'start'  => '10:00',
						'end'    => '11:00',
					),
				),
			)
		);

		$this->assertIsInt( $id );
		$this->assertIsInt( $aid );
		$this->assertNotNull( Api::timetable( (int) $id ) );
		$this->assertSame( 'Main hall', Api::venue( (int) $id ) );
		$this->assertCount( 1, Api::activities( (int) $id ) );
		$this->assertSame( 'API class', Api::activity( (int) $aid )['name'] );
	}

	/**
	 * Activities can be filtered and sessions can carry extra attributes.
	 *
	 * @return void
	 */
	public function test_activity_and_session_hooks() {
		$timetable = $this->make_timetable();
		$this->make_activity( $timetable, 'Yoga' );

		$only = static function ( $activities ) {
			return array_slice( (array) $activities, 0, 1 );
		};
		add_filter( 'cokama_tt_activities', $only );
		$attrs = static function ( $attrs ) {
			$attrs['data-room'] = 'main-hall';

			return $attrs;
		};
		add_filter( 'cokama_tt_session_attrs', $attrs );

		$html = Api::render( $timetable );

		$this->assertStringContainsString( 'Yoga', $html );
		$this->assertStringContainsString( 'data-room="main-hall"', $html );

		remove_filter( 'cokama_tt_activities', $only );
		remove_filter( 'cokama_tt_session_attrs', $attrs );
	}

	/**
	 * The shortcode accepts room and screen attributes even when free ignores them.
	 *
	 * @return void
	 */
	public function test_shortcode_accepts_room_and_screen() {
		$timetable = $this->make_timetable();
		$this->make_activity( $timetable, 'Yoga' );

		$html = do_shortcode( '[cokama_timetable id="' . $timetable . '" room="main-hall" screen="1"]' );

		$this->assertStringContainsString( 'Yoga', $html );
	}

	/**
	 * The engine reader turns a CSV file into plain rows.
	 *
	 * @return void
	 */
	public function test_read_rows_reads_csv() {
		$file = (string) tempnam( sys_get_temp_dir(), 'cokama-tt' );
		file_put_contents( $file, "Name,Day\nYoga,Monday\nPilates,Wednesday\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Test fixture.

		$rows = Api::read_rows( $file, 'sample.csv' );
		unlink( $file );

		$this->assertSame( array( array( 'Name', 'Day' ), array( 'Yoga', 'Monday' ), array( 'Pilates', 'Wednesday' ) ), $rows );
	}
}
