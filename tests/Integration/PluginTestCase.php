<?php
/**
 * Shared helpers for integration tests.
 *
 * @package Cokama\Timetables\Tests\Integration
 */

namespace Cokama\Timetables\Tests\Integration;

use Cokama\Timetables\Schedule\Schedule;
use Cokama\Timetables\Storage\Activities;
use Cokama\Timetables\Storage\Timetables;
use WP_UnitTestCase;

/**
 * Installs the activities table and builds fixtures.
 */
abstract class PluginTestCase extends WP_UnitTestCase {

	/**
	 * Timetables repository.
	 *
	 * @var Timetables
	 */
	protected $timetables;

	/**
	 * Install the table.
	 *
	 * @return void
	 */
	public function setUp(): void {
		parent::setUp();
		Activities::install();
		$this->timetables = new Timetables();
	}

	/**
	 * Make a timetable.
	 *
	 * @param string $name  Name.
	 * @param string $venue Venue.
	 * @return int
	 */
	protected function make_timetable( $name = 'Community classes', $venue = 'Main hall' ) {
		$id = $this->timetables->create( $name, $venue, array() );
		$this->assertIsInt( $id );

		return (int) $id;
	}

	/**
	 * Make a weekly activity on today's weekday.
	 *
	 * @param int                 $timetable_id Timetable id.
	 * @param string              $name         Name.
	 * @param array<string,mixed> $overrides    Field overrides.
	 * @return int
	 */
	protected function make_activity( $timetable_id, $name = 'Yoga', array $overrides = array() ) {
		$today = (int) current_time( 'N' );
		$id    = Activities::save(
			$timetable_id,
			array_merge(
				array(
					'name'        => $name,
					'leader'      => 'Mary',
					'phone'       => '01 280 6064',
					'email'       => 'mary@example.test',
					'level'       => 'All welcome',
					'category'    => 'Fitness',
					'description' => 'Bring a mat.',
					'sessions'    => array(
						array(
							'days'   => array( $today ),
							'repeat' => Schedule::WEEKLY,
							'start'  => '10:00',
							'end'    => '11:15',
						),
					),
				),
				$overrides
			)
		);

		$this->assertIsInt( $id );
		$this->assertGreaterThan( 0, $id );

		return (int) $id;
	}
}
