<?php
/**
 * Occurrence engine tests.
 *
 * @package Cokama\Timetables\Tests\Unit
 */

namespace Cokama\Timetables\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Cokama\Timetables\Schedule\Schedule;
use PHPUnit\Framework\TestCase;

/**
 * Repeat rules, DST, term dates and labels.
 */
final class ScheduleTest extends TestCase {

	/**
	 * Brain Monkey.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();

		Functions\when( '__' )->returnArg( 1 );
		Functions\when( 'sanitize_key' )->alias(
			static function ( $value ) {
				return strtolower( preg_replace( '/[^a-z0-9_\-]/i', '', (string) $value ) );
			}
		);
		Functions\when( 'apply_filters' )->returnArg( 2 );
		Functions\when( 'get_option' )->justReturn( 'H:i' );
		Functions\when( 'wp_timezone' )->justReturn( new \DateTimeZone( 'Europe/Dublin' ) );
		Functions\when( 'date_i18n' )->alias(
			static function ( $format, $stamp ) {
				return gmdate( (string) $format, (int) $stamp );
			}
		);
	}

	/**
	 * Tear down.
	 *
	 * @return void
	 */
	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	/**
	 * A weekly session runs on every chosen weekday.
	 *
	 * @return void
	 */
	public function test_weekly_dates() {
		$session = Schedule::sanitise(
			array(
				'days'   => array( 1, 3 ),
				'repeat' => 'weekly',
				'start'  => '10:00',
				'end'    => '11:30',
			)
		);

		$this->assertNotNull( $session );
		$this->assertSame(
			array( '2026-01-05', '2026-01-07', '2026-01-12', '2026-01-14' ),
			Schedule::dates( $session, '2026-01-05', '2026-01-14' )
		);
	}

	/**
	 * Fortnightly parity is measured from the anchor in days.
	 *
	 * @return void
	 */
	public function test_fortnightly_anchor() {
		$session = Schedule::sanitise(
			array(
				'days'   => array( 2 ),
				'repeat' => 'fortnight',
				'start'  => '09:00',
				'end'    => '10:00',
				'anchor' => '2026-01-06',
			)
		);

		$this->assertNotNull( $session );
		$this->assertSame(
			array( '2026-01-06', '2026-01-20', '2026-02-03' ),
			Schedule::dates( $session, '2026-01-01', '2026-02-10' )
		);
	}

	/**
	 * Fortnightly sessions before the anchor never run.
	 *
	 * @return void
	 */
	public function test_fortnightly_ignores_earlier_dates() {
		$session = Schedule::sanitise(
			array(
				'days'   => array( 2 ),
				'repeat' => 'fortnight',
				'start'  => '09:00',
				'end'    => '10:00',
				'anchor' => '2026-02-03',
			)
		);

		$this->assertNotNull( $session );
		$this->assertSame( array(), Schedule::dates( $session, '2026-01-01', '2026-02-02' ) );
	}

	/**
	 * The 1st, 4th and last weekday of the month.
	 *
	 * September 2026 has five Wednesdays: 2, 9, 16, 23, 30.
	 *
	 * @return void
	 */
	public function test_monthly_nth_and_last_weekday() {
		$first = Schedule::sanitise(
			array(
				'days'   => array( 3 ),
				'repeat' => 'monthly_nth',
				'nth'    => '1',
				'start'  => '19:00',
				'end'    => '20:00',
			)
		);
		$last = Schedule::sanitise(
			array(
				'days'   => array( 3 ),
				'repeat' => 'monthly_nth',
				'nth'    => 'last',
				'start'  => '19:00',
				'end'    => '20:00',
			)
		);
		$fourth = Schedule::sanitise(
			array(
				'days'   => array( 3 ),
				'repeat' => 'monthly_nth',
				'nth'    => 4,
				'start'  => '19:00',
				'end'    => '20:00',
			)
		);

		$this->assertNotNull( $first );
		$this->assertNotNull( $last );
		$this->assertNotNull( $fourth );

		$this->assertSame( array( '2026-09-02' ), Schedule::dates( $first, '2026-09-01', '2026-09-30' ) );
		$this->assertSame( array( '2026-09-23' ), Schedule::dates( $fourth, '2026-09-01', '2026-09-30' ) );
		$this->assertSame( array( '2026-09-30' ), Schedule::dates( $last, '2026-09-01', '2026-09-30' ) );
	}

	/**
	 * A month with four Wednesdays: the 4th is also the last.
	 *
	 * @return void
	 */
	public function test_month_without_a_fifth_weekday() {
		$fourth = Schedule::sanitise(
			array(
				'days'   => array( 3 ),
				'repeat' => 'monthly_nth',
				'nth'    => '4',
				'start'  => '19:00',
				'end'    => '20:00',
			)
		);
		$last = Schedule::sanitise(
			array(
				'days'   => array( 3 ),
				'repeat' => 'monthly_nth',
				'nth'    => 'last',
				'start'  => '19:00',
				'end'    => '20:00',
			)
		);

		$this->assertNotNull( $fourth );
		$this->assertNotNull( $last );
		$this->assertSame( array( '2026-12-23' ), Schedule::dates( $fourth, '2026-12-01', '2026-12-31' ) );
		$this->assertSame( array( '2026-12-30' ), Schedule::dates( $last, '2026-12-01', '2026-12-31' ) );
	}

	/**
	 * Monday to Friday ignores the day chips and runs five days a week.
	 *
	 * @return void
	 */
	public function test_weekdays_rule() {
		$session = Schedule::sanitise(
			array(
				'days'   => array( 6 ),
				'repeat' => 'weekdays',
				'start'  => '07:00',
				'end'    => '08:00',
			)
		);

		$this->assertNotNull( $session );
		$this->assertSame( array( 1, 2, 3, 4, 5 ), $session['days'] );
		$this->assertSame(
			array( '2026-01-05', '2026-01-06', '2026-01-07', '2026-01-08', '2026-01-09' ),
			Schedule::dates( $session, '2026-01-05', '2026-01-11' )
		);
	}

	/**
	 * A one-off session runs on its own date and nowhere else.
	 *
	 * @return void
	 */
	public function test_one_off_date() {
		$session = Schedule::sanitise(
			array(
				'days'   => array( 1 ),
				'repeat' => 'once',
				'date'   => '2026-03-14',
				'start'  => '12:00',
				'end'    => '13:00',
			)
		);

		$this->assertNotNull( $session );
		$this->assertSame( array( 6 ), $session['days'] );
		$this->assertSame( array( '2026-03-14' ), Schedule::dates( $session, '2026-03-01', '2026-03-31' ) );
	}

	/**
	 * Term dates bound the occurrences.
	 *
	 * @return void
	 */
	public function test_term_dates_bound_occurrences() {
		$session = Schedule::sanitise(
			array(
				'days'   => array( 4 ),
				'repeat' => 'weekly',
				'start'  => '18:00',
				'end'    => '19:00',
				'from'   => '2026-09-10',
				'to'     => '2026-09-24',
			)
		);

		$this->assertNotNull( $session );
		$this->assertSame(
			array( '2026-09-10', '2026-09-17', '2026-09-24' ),
			Schedule::dates( $session, '2026-09-01', '2026-10-01' )
		);
	}

	/**
	 * A weekly class keeps its wall-clock time across the spring and autumn
	 * daylight-saving changes in Europe/Dublin.
	 *
	 * @return void
	 */
	public function test_weekly_dates_across_dst_changes() {
		$session = Schedule::sanitise(
			array(
				'days'   => array( 1 ),
				'repeat' => 'weekly',
				'start'  => '10:00',
				'end'    => '11:00',
			)
		);

		$this->assertNotNull( $session );
		$this->assertSame(
			array( '2026-03-23', '2026-03-30', '2026-04-06' ),
			Schedule::dates( $session, '2026-03-23', '2026-04-06' )
		);
		$this->assertSame(
			array( '2026-10-19', '2026-10-26', '2026-11-02' ),
			Schedule::dates( $session, '2026-10-19', '2026-11-02' )
		);
	}

	/**
	 * A fortnightly class keeps its parity across a DST change too.
	 *
	 * @return void
	 */
	public function test_fortnightly_across_dst_change() {
		$session = Schedule::sanitise(
			array(
				'days'   => array( 7 ),
				'repeat' => 'fortnight',
				'start'  => '10:00',
				'end'    => '11:00',
				'anchor' => '2026-10-18',
			)
		);

		$this->assertNotNull( $session );
		$this->assertSame(
			array( '2026-10-18', '2026-11-01', '2026-11-15', '2026-11-29' ),
			Schedule::dates( $session, '2026-10-01', '2026-11-30' )
		);
	}

	/**
	 * Next date skips to the next occurrence and stops after the term.
	 *
	 * @return void
	 */
	public function test_next_date() {
		$session = Schedule::sanitise(
			array(
				'days'   => array( 2 ),
				'repeat' => 'fortnight',
				'start'  => '09:00',
				'end'    => '10:00',
				'anchor' => '2026-01-06',
				'to'     => '2026-02-03',
			)
		);

		$this->assertNotNull( $session );
		$this->assertSame( '2026-01-20', Schedule::next_date( $session, '2026-01-14' ) );
		$this->assertNull( Schedule::next_date( $session, '2026-02-04' ) );
	}

	/**
	 * Rejects a missing day, a bad time and an end before the start.
	 *
	 * @return void
	 */
	public function test_sanitise_rejections() {
		$this->assertNull( Schedule::sanitise( array( 'days' => array(), 'start' => '10:00', 'end' => '11:00' ) ) );
		$this->assertNull( Schedule::sanitise( array( 'days' => array( 1 ), 'start' => '10:00', 'end' => '10:00' ) ) );
		$this->assertNull( Schedule::sanitise( array( 'days' => array( 1 ), 'start' => '25:00', 'end' => '26:00' ) ) );
		$this->assertNull( Schedule::sanitise( array( 'days' => array( 1 ), 'repeat' => 'fortnight', 'start' => '10:00', 'end' => '11:00' ) ) );
		$this->assertNull( Schedule::sanitise( array( 'days' => array( 1 ), 'repeat' => 'once', 'start' => '10:00', 'end' => '11:00' ) ) );
	}

	/**
	 * Invalid dates are dropped, and a term that ends before it starts fails.
	 *
	 * @return void
	 */
	public function test_sanitise_dates() {
		$session = Schedule::sanitise(
			array(
				'days'   => array( 1 ),
				'start'  => '10:00',
				'end'    => '11:00',
				'from'   => '2026-2-30',
				'to'     => '2026-03-01',
			)
		);

		$this->assertNotNull( $session );
		$this->assertSame( '', $session['from'] );

		$this->assertNull(
			Schedule::sanitise(
				array(
					'days'   => array( 1 ),
					'start'  => '10:00',
					'end'    => '11:00',
					'from'   => '2026-03-10',
					'to'     => '2026-03-01',
				)
			)
		);
	}

	/**
	 * Times accept a single-digit hour and normalise to HH:MM.
	 *
	 * @return void
	 */
	public function test_time_normalisation() {
		$this->assertSame( '09:05', Schedule::time( '9:05' ) );
		$this->assertSame( '', Schedule::time( '9:5' ) );
		$this->assertSame( '', Schedule::time( '24:00' ) );
	}

	/**
	 * Plain-English labels for every rule.
	 *
	 * @return void
	 */
	public function test_labels() {
		$this->assertSame( 'Every Monday', Schedule::label( $this->session( array( 1 ), 'weekly' ) ) );
		$this->assertSame( 'Every 2nd Tuesday', Schedule::label( $this->session( array( 2 ), 'fortnight', array( 'anchor' => '2026-01-06' ) ) ) );
		$this->assertSame( '1st Wednesday of the month', Schedule::label( $this->session( array( 3 ), 'monthly_nth', array( 'nth' => '1' ) ) ) );
		$this->assertSame( 'Last Wednesday of the month', Schedule::label( $this->session( array( 3 ), 'monthly_nth', array( 'nth' => 'last' ) ) ) );
		$this->assertSame( 'Monday to Friday', Schedule::label( $this->session( array( 1 ), 'weekdays' ) ) );
		$this->assertSame( 'Saturday 14 March 2026 only', Schedule::label( $this->session( array( 6 ), 'once', array( 'date' => '2026-03-14' ) ) ) );
	}

	/**
	 * Fortnightly and monthly labels add the next date.
	 *
	 * @return void
	 */
	public function test_label_next_date() {
		$label = Schedule::label( $this->session( array( 2 ), 'fortnight', array( 'anchor' => '2026-01-06' ) ), '2026-01-20' );

		$this->assertSame( 'Every 2nd Tuesday, next: 20 Jan', $label );
	}

	/**
	 * Duration reads naturally.
	 *
	 * @return void
	 */
	public function test_duration() {
		$this->assertSame( '1 hr 15 min', Schedule::duration( '10:00', '11:15' ) );
		$this->assertSame( '2 hr', Schedule::duration( '10:00', '12:00' ) );
		$this->assertSame( '45 min', Schedule::duration( '10:00', '10:45' ) );
		$this->assertSame( '', Schedule::duration( '10:00', '10:00' ) );
	}

	/**
	 * Times are wall-clock times in the site's timezone, not offsets from UTC.
	 *
	 * @return void
	 */
	public function test_time_label_uses_the_site_timezone() {
		Functions\when( 'wp_timezone' )->justReturn( new \DateTimeZone( 'Europe/Athens' ) );
		Functions\when( 'date_i18n' )->alias(
			static function ( $format, $stamp ) {
				return gmdate( (string) $format, (int) $stamp + 7200 );
			}
		);

		$this->assertSame( '10:00', Schedule::time_label( '10:00' ) );
	}

	/**
	 * Sanitise a session for a label test.
	 *
	 * @param array<int,int>      $days  Days.
	 * @param string              $rule  Repeat rule.
	 * @param array<string,mixed> $extra Extra fields.
	 * @return array<string,mixed>
	 */
	private function session( array $days, $rule, array $extra = array() ) {
		$session = Schedule::sanitise(
			array_merge(
				array(
					'days'   => $days,
					'repeat' => $rule,
					'start'  => '10:00',
					'end'    => '11:00',
				),
				$extra
			)
		);

		$this->assertNotNull( $session );

		return $session;
	}
}
