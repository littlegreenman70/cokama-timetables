<?php
/**
 * Activity storage tests.
 *
 * @package Cokama\Timetables\Tests\Integration
 */

namespace Cokama\Timetables\Tests\Integration;

use Cokama\Timetables\Schedule\Schedule;
use Cokama\Timetables\Storage\Activities;

/**
 * Save, read, reorder, duplicate, delete and ownership.
 */
final class ActivitiesTest extends PluginTestCase {

	/**
	 * A saved activity round-trips every field and both sessions.
	 *
	 * @return void
	 */
	public function test_save_and_read_round_trip() {
		$timetable = $this->make_timetable();
		$id        = Activities::save(
			$timetable,
			array(
				'name'        => 'Zumba Dance',
				'leader'      => 'Justyna',
				'phone'       => '086 227 9193',
				'email'       => 'justyna@example.test',
				'level'       => 'All welcome',
				'category'    => 'Fitness',
				'description' => '<p>Fun and energetic.</p>',
				'sessions'    => array(
					array(
						'days'   => array( 1 ),
						'repeat' => Schedule::WEEKLY,
						'start'  => '09:15',
						'end'    => '10:15',
					),
					array(
						'days'   => array( 5 ),
						'repeat' => Schedule::WEEKLY,
						'start'  => '09:15',
						'end'    => '10:15',
					),
				),
			)
		);

		$this->assertIsInt( $id );

		$activity = Activities::get( (int) $id );

		$this->assertNotNull( $activity );
		$this->assertSame( 'Zumba Dance', $activity['name'] );
		$this->assertSame( 'Justyna', $activity['leader'] );
		$this->assertSame( '086 227 9193', $activity['phone'] );
		$this->assertSame( 'justyna@example.test', $activity['email'] );
		$this->assertSame( 'Fitness', $activity['category'] );
		$this->assertSame( 2, count( $activity['sessions'] ) );
		$this->assertSame( '09:15', $activity['sessions'][0]['start'] );
		$this->assertSame( '10:15', $activity['sessions'][1]['end'] );
	}

	/**
	 * An activity with no name or no valid session is rejected.
	 *
	 * @return void
	 */
	public function test_save_rejects_invalid_input() {
		$timetable = $this->make_timetable();

		$this->assertFalse(
			Activities::save(
				$timetable,
				array(
					'name'     => '',
					'sessions' => array( array( 'days' => array( 1 ), 'start' => '10:00', 'end' => '11:00' ) ),
				)
			)
		);

		$this->assertFalse(
			Activities::save(
				$timetable,
				array(
					'name'     => 'No time',
					'sessions' => array( array( 'days' => array( 1 ), 'start' => '10:00', 'end' => '09:00' ) ),
				)
			)
		);
	}

	/**
	 * An activity cannot be moved to another timetable through the id.
	 *
	 * @return void
	 */
	public function test_update_refuses_a_foreign_activity() {
		$first  = $this->make_timetable( 'First' );
		$second = $this->make_timetable( 'Second' );
		$id     = $this->make_activity( $first );

		$saved = Activities::save(
			$second,
			array(
				'name'     => 'Hijacked',
				'sessions' => array( array( 'days' => array( 1 ), 'start' => '10:00', 'end' => '11:00' ) ),
			),
			$id
		);

		$this->assertFalse( $saved );
		$this->assertSame( 'Yoga', Activities::get( $id )['name'] );
	}

	/**
	 * The list is ordered by sort, and reorder rewrites that order.
	 *
	 * @return void
	 */
	public function test_order_and_reorder() {
		$timetable = $this->make_timetable();
		$a         = $this->make_activity( $timetable, 'Alpha' );
		$b         = $this->make_activity( $timetable, 'Bravo' );
		$c         = $this->make_activity( $timetable, 'Charlie' );

		$this->assertSame( array( $a, $b, $c ), array_column( Activities::for_timetable( $timetable ), 'id' ) );

		Activities::reorder( $timetable, array( $c, $a, $b ) );

		$this->assertSame( array( $c, $a, $b ), array_column( Activities::for_timetable( $timetable ), 'id' ) );
	}

	/**
	 * Reorder ignores ids from another timetable.
	 *
	 * @return void
	 */
	public function test_reorder_ignores_foreign_ids() {
		$first  = $this->make_timetable( 'First' );
		$second = $this->make_timetable( 'Second' );
		$own    = $this->make_activity( $first, 'Own' );
		$other  = $this->make_activity( $second, 'Other' );

		Activities::reorder( $first, array( $other, $own ) );

		$this->assertSame( 0, Activities::get( $other )['sort'] );
		$this->assertSame( 1, Activities::get( $own )['sort'] );
	}

	/**
	 * Duplicate copies the fields and sessions with a new id.
	 *
	 * @return void
	 */
	public function test_duplicate() {
		$timetable = $this->make_timetable();
		$id        = $this->make_activity( $timetable );
		$copy      = Activities::duplicate( $id );

		$this->assertIsInt( $copy );
		$this->assertNotSame( $id, $copy );

		$original = Activities::get( $id );
		$duplicated = Activities::get( (int) $copy );

		$this->assertSame( 'Yoga (copy)', $duplicated['name'] );
		$this->assertSame( $original['sessions'], $duplicated['sessions'] );
		$this->assertCount( 2, Activities::for_timetable( $timetable ) );
	}

	/**
	 * Delete removes only the one row, and delete_for_timetable clears one
	 * timetable.
	 *
	 * @return void
	 */
	public function test_delete() {
		$first  = $this->make_timetable( 'First' );
		$second = $this->make_timetable( 'Second' );
		$a      = $this->make_activity( $first, 'A' );
		$b      = $this->make_activity( $first, 'B' );
		$c      = $this->make_activity( $second, 'C' );

		Activities::delete( $b );

		$this->assertNull( Activities::get( $b ) );
		$this->assertNotNull( Activities::get( $a ) );

		Activities::delete_for_timetable( $first );

		$this->assertNull( Activities::get( $a ) );
		$this->assertNotNull( Activities::get( $c ) );
	}
}
