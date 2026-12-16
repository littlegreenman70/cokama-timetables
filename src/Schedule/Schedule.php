<?php
/**
 * Recurrence engine.
 *
 * One place works out which dates a session falls on, so the admin preview,
 * the front end, the "Today" button and the "Happening now" highlight all
 * agree. Times are wall-clock times in the site's timezone; dates are plain
 * calendar dates, so a daylight-saving change never moves a class.
 *
 * @package Cokama\Timetables
 */

namespace Cokama\Timetables\Schedule;

use Cokama\Timetables\Support\Config;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Repeat rules, occurrence dates and plain-English labels.
 */
final class Schedule {

	/**
	 * Repeat rule keys.
	 */
	const WEEKLY    = 'weekly';
	const FORTNIGHT = 'fortnight';
	const MONTHLY   = 'monthly_nth';
	const WEEKDAYS  = 'weekdays';
	const ONCE      = 'once';

	/**
	 * Repeat rules with plain-English labels.
	 *
	 * @return array<string,string>
	 */
	public static function repeats() {
		return array(
			self::WEEKLY    => __( 'Every week', 'cokama-timetables' ),
			self::FORTNIGHT => __( 'Every 2nd week', 'cokama-timetables' ),
			self::MONTHLY   => __( 'A weekday of the month', 'cokama-timetables' ),
			self::WEEKDAYS  => __( 'Monday to Friday', 'cokama-timetables' ),
			self::ONCE      => __( 'One date only', 'cokama-timetables' ),
		);
	}

	/**
	 * Empty session.
	 *
	 * @return array<string,mixed>
	 */
	public static function blank() {
		return array(
			'days'   => array(),
			'repeat' => self::WEEKLY,
			'start'  => '10:00',
			'end'    => '11:00',
			'anchor' => '',
			'nth'    => 1,
			'date'   => '',
			'from'   => '',
			'to'     => '',
		);
	}

	/**
	 * Sanitise one session. Returns null when it cannot be used.
	 *
	 * @param array<string,mixed> $raw Raw session.
	 * @return array<string,mixed>|null
	 */
	public static function sanitise( array $raw ) {
		$repeat = isset( $raw['repeat'] ) ? sanitize_key( (string) $raw['repeat'] ) : self::WEEKLY;
		if ( ! array_key_exists( $repeat, self::repeats() ) ) {
			$repeat = self::WEEKLY;
		}

		$days = array();
		$in   = isset( $raw['days'] ) && is_array( $raw['days'] ) ? $raw['days'] : array();
		foreach ( $in as $day ) {
			$day = (int) $day;
			if ( $day >= 1 && $day <= 7 ) {
				$days[ $day ] = $day;
			}
		}
		$days = array_values( $days );
		sort( $days );

		if ( self::WEEKDAYS === $repeat ) {
			$days = array( 1, 2, 3, 4, 5 );
		}

		$start = self::time( isset( $raw['start'] ) ? (string) $raw['start'] : '' );
		$end   = self::time( isset( $raw['end'] ) ? (string) $raw['end'] : '' );
		if ( '' === $start || '' === $end ) {
			return null;
		}
		if ( self::minutes( $end ) <= self::minutes( $start ) ) {
			return null;
		}

		$session           = self::blank();
		$session['repeat'] = $repeat;
		$session['start']  = $start;
		$session['end']    = $end;
		$session['from']   = self::date( isset( $raw['from'] ) ? (string) $raw['from'] : '' );
		$session['to']     = self::date( isset( $raw['to'] ) ? (string) $raw['to'] : '' );

		if ( '' !== $session['from'] && '' !== $session['to'] && $session['to'] < $session['from'] ) {
			return null;
		}

		if ( self::MONTHLY === $repeat ) {
			if ( empty( $days ) ) {
				return null;
			}
			$days           = array( (int) $days[0] );
			$nth            = isset( $raw['nth'] ) ? $raw['nth'] : 1;
			$session['nth'] = 'last' === $nth ? 'last' : min( 4, max( 1, (int) $nth ) );
		}

		if ( self::FORTNIGHT === $repeat ) {
			$anchor = self::date( isset( $raw['anchor'] ) ? (string) $raw['anchor'] : '' );
			if ( '' === $anchor || empty( $days ) ) {
				return null;
			}
			$session['anchor'] = $anchor;
		}

		if ( self::ONCE === $repeat ) {
			$date = self::date( isset( $raw['date'] ) ? (string) $raw['date'] : '' );
			if ( '' === $date ) {
				return null;
			}
			$session['date'] = $date;
			$days            = array( (int) ( new DateTimeImmutable( $date . ' 12:00:00', Config::timezone() ) )->format( 'N' ) );
		}

		if ( empty( $days ) ) {
			return null;
		}

		$session['days'] = $days;

		return $session;
	}

	/**
	 * Sanitise a list of sessions.
	 *
	 * @param array<mixed> $raw Raw list.
	 * @return array<int,array<string,mixed>>
	 */
	public static function sanitise_all( $raw ) {
		$sessions = array();
		if ( ! is_array( $raw ) ) {
			return $sessions;
		}

		foreach ( $raw as $one ) {
			if ( ! is_array( $one ) ) {
				continue;
			}
			$session = self::sanitise( $one );
			if ( null !== $session ) {
				$sessions[] = $session;
			}
		}

		return $sessions;
	}

	/**
	 * Occurrence dates for a session between two dates, inclusive.
	 *
	 * @param array<string,mixed> $session Sanitised session.
	 * @param string              $from    First date, Y-m-d.
	 * @param string              $to      Last date, Y-m-d.
	 * @return array<int,string> Dates, Y-m-d.
	 */
	public static function dates( array $session, $from, $to ) {
		$tz    = Config::timezone();
		$start = self::date( (string) $from );
		$end   = self::date( (string) $to );
		if ( '' === $start || '' === $end || $end < $start ) {
			return array();
		}

		$cursor = new DateTimeImmutable( $start . ' 12:00:00', $tz );
		$last   = new DateTimeImmutable( $end . ' 12:00:00', $tz );
		$dates  = array();
		$guard  = 0;

		while ( $cursor <= $last && $guard < 3700 ) {
			++$guard;
			if ( self::occurs_on( $session, $cursor ) ) {
				$dates[] = $cursor->format( 'Y-m-d' );
			}
			$cursor = $cursor->modify( '+1 day' );
		}

		return $dates;
	}

	/**
	 * The next date a session happens on, on or after a date.
	 *
	 * @param array<string,mixed> $session Sanitised session.
	 * @param string              $after   Date to start from, Y-m-d.
	 * @return string|null Y-m-d, or null when the session has ended.
	 */
	public static function next_date( array $session, $after ) {
		$tz    = Config::timezone();
		$start = self::date( (string) $after );
		if ( '' === $start ) {
			return null;
		}

		if ( ! empty( $session['from'] ) && $session['from'] > $start ) {
			$start = $session['from'];
		}

		$cursor = new DateTimeImmutable( $start . ' 12:00:00', $tz );
		for ( $i = 0; $i < 800; $i++ ) {
			if ( self::occurs_on( $session, $cursor ) ) {
				return $cursor->format( 'Y-m-d' );
			}
			$cursor = $cursor->modify( '+1 day' );
			if ( ! empty( $session['to'] ) && $cursor->format( 'Y-m-d' ) > $session['to'] ) {
				return null;
			}
		}

		return null;
	}

	/**
	 * Does the session happen on this date?
	 *
	 * @param array<string,mixed> $session Sanitised session.
	 * @param DateTimeImmutable   $date    Date at noon.
	 * @return bool
	 */
	public static function occurs_on( array $session, DateTimeImmutable $date ) {
		$ymd = $date->format( 'Y-m-d' );
		if ( ! empty( $session['from'] ) && $ymd < $session['from'] ) {
			return false;
		}
		if ( ! empty( $session['to'] ) && $ymd > $session['to'] ) {
			return false;
		}

		$weekday = (int) $date->format( 'N' );
		if ( ! in_array( $weekday, array_map( 'intval', (array) $session['days'] ), true ) ) {
			return false;
		}

		switch ( $session['repeat'] ) {
			case self::ONCE:
				return isset( $session['date'] ) && $session['date'] === $ymd;
			case self::FORTNIGHT:
				return self::on_fortnight( $session, $date );
			case self::MONTHLY:
				return self::on_nth_weekday( $session, $date );
			case self::WEEKDAYS:
			case self::WEEKLY:
			default:
				return true;
		}
	}

	/**
	 * Fortnightly parity, counted in days from the anchor date.
	 *
	 * Day counting, not week numbers, keeps the answer right across a
	 * daylight-saving change.
	 *
	 * @param array<string,mixed> $session Sanitised session.
	 * @param DateTimeImmutable   $date    Date at noon.
	 * @return bool
	 */
	private static function on_fortnight( array $session, DateTimeImmutable $date ) {
		if ( empty( $session['anchor'] ) ) {
			return false;
		}

		$anchor = new DateTimeImmutable( $session['anchor'] . ' 12:00:00', Config::timezone() );
		if ( $date < $anchor ) {
			return false;
		}

		$diff = (int) $anchor->diff( $date )->days;

		return 0 === $diff % 14;
	}

	/**
	 * Is this the chosen weekday of the month (or the last one)?
	 *
	 * @param array<string,mixed> $session Sanitised session.
	 * @param DateTimeImmutable   $date    Date at noon.
	 * @return bool
	 */
	private static function on_nth_weekday( array $session, DateTimeImmutable $date ) {
		$day = (int) $date->format( 'j' );

		if ( 'last' === $session['nth'] ) {
			return $day + 7 > (int) $date->format( 't' );
		}

		$nth = (int) ceil( $day / 7 );

		return $nth === (int) $session['nth'];
	}

	/**
	 * Plain-English rule label.
	 *
	 * @param array<string,mixed> $session Sanitised session.
	 * @param string|null         $next    Next occurrence date, Y-m-d.
	 * @return string
	 */
	public static function label( array $session, $next = null ) {
		$names = Config::weekdays();
		$days  = array_map( 'intval', (array) $session['days'] );
		sort( $days );

		switch ( $session['repeat'] ) {
			case self::WEEKDAYS:
				$label = __( 'Monday to Friday', 'cokama-timetables' );
				break;
			case self::MONTHLY:
				$name  = isset( $names[ $days[0] ] ) ? $names[ $days[0] ] : '';
				$label = 'last' === $session['nth']
					/* translators: %s: weekday name. */
					? sprintf( __( 'Last %s of the month', 'cokama-timetables' ), $name )
					/* translators: 1: ordinal number, 2: weekday name. */
					: sprintf( __( '%1$s %2$s of the month', 'cokama-timetables' ), self::ordinal( (int) $session['nth'] ), $name );
				break;
			case self::ONCE:
				$label = sprintf(
					/* translators: 1: weekday name, 2: date. */
					__( '%1$s %2$s only', 'cokama-timetables' ),
					isset( $names[ $days[0] ] ) ? $names[ $days[0] ] : '',
					self::date_label( (string) $session['date'], 'j F Y' )
				);
				break;
			case self::FORTNIGHT:
				$label = sprintf(
					/* translators: %s: weekday list. */
					__( 'Every 2nd %s', 'cokama-timetables' ),
					self::day_list( $days, $names )
				);
				break;
			case self::WEEKLY:
			default:
				$label = sprintf(
					/* translators: %s: weekday list. */
					__( 'Every %s', 'cokama-timetables' ),
					self::day_list( $days, $names )
				);
				break;
		}

		if ( null !== $next && '' !== (string) $next && in_array( $session['repeat'], array( self::FORTNIGHT, self::MONTHLY ), true ) ) {
			$label .= ', ' . sprintf(
				/* translators: %s: short date. */
				__( 'next: %s', 'cokama-timetables' ),
				self::date_label( (string) $next, 'j M' )
			);
		}

		return $label;
	}

	/**
	 * "1 hr 15 min", "2 hr", "45 min".
	 *
	 * @param string $start HH:MM.
	 * @param string $end   HH:MM.
	 * @return string
	 */
	public static function duration( $start, $end ) {
		$minutes = self::minutes( $end ) - self::minutes( $start );
		if ( $minutes <= 0 ) {
			return '';
		}

		$hours = intdiv( $minutes, 60 );
		$rest  = $minutes % 60;
		$parts = array();

		if ( $hours > 0 ) {
			$parts[] = sprintf(
				/* translators: %d: number of hours. */
				__( '%d hr', 'cokama-timetables' ),
				$hours
			);
		}
		if ( $rest > 0 ) {
			$parts[] = sprintf(
				/* translators: %d: number of minutes. */
				__( '%d min', 'cokama-timetables' ),
				$rest
			);
		}

		return implode( ' ', $parts );
	}

	/**
	 * Format a stored time with the site's time format.
	 *
	 * @param string $time HH:MM.
	 * @return string
	 */
	public static function time_label( $time ) {
		$time = self::time( $time );
		if ( '' === $time ) {
			return '';
		}

		$stamp = ( new DateTimeImmutable( '2000-01-01 ' . $time . ':00', Config::timezone() ) )->getTimestamp();
		if ( function_exists( 'date_i18n' ) ) {
			return (string) date_i18n( (string) get_option( 'time_format', 'H:i' ), (int) $stamp );
		}

		return gmdate( 'H:i', (int) $stamp );
	}

	/**
	 * Short date label in the site's language.
	 *
	 * @param string $date   Y-m-d.
	 * @param string $format Optional PHP date format.
	 * @return string
	 */
	public static function date_label( $date, $format = 'l j F Y' ) {
		$clean = self::date( $date );
		if ( '' === $clean ) {
			return (string) $date;
		}

		$stamp = ( new DateTimeImmutable( $clean . ' 12:00:00', Config::timezone() ) )->getTimestamp();
		if ( function_exists( 'date_i18n' ) ) {
			return (string) date_i18n( $format, $stamp );
		}

		return gmdate( $format, $stamp );
	}

	/**
	 * Ordinal for 1-4.
	 *
	 * @param int $number Number.
	 * @return string
	 */
	private static function ordinal( $number ) {
		$ordinals = array(
			1 => __( '1st', 'cokama-timetables' ),
			2 => __( '2nd', 'cokama-timetables' ),
			3 => __( '3rd', 'cokama-timetables' ),
			4 => __( '4th', 'cokama-timetables' ),
		);

		return isset( $ordinals[ $number ] ) ? $ordinals[ $number ] : (string) $number;
	}

	/**
	 * "Monday", "Monday and Thursday", "Monday, Wednesday and Friday".
	 *
	 * @param array<int,int>    $days  Weekday numbers.
	 * @param array<int,string> $names Weekday names.
	 * @return string
	 */
	private static function day_list( array $days, array $names ) {
		$labels = array();
		foreach ( $days as $day ) {
			if ( isset( $names[ $day ] ) ) {
				$labels[] = $names[ $day ];
			}
		}

		if ( empty( $labels ) ) {
			return '';
		}
		if ( 1 === count( $labels ) ) {
			return $labels[0];
		}

		$last = array_pop( $labels );

		return implode( ', ', $labels ) . ' ' . __( 'and', 'cokama-timetables' ) . ' ' . $last;
	}

	/**
	 * Validate a HH:MM time.
	 *
	 * @param string $time Time.
	 * @return string HH:MM or an empty string.
	 */
	public static function time( $time ) {
		if ( ! preg_match( '/^([01]?\d|2[0-3]):([0-5]\d)$/', trim( (string) $time ), $matches ) ) {
			return '';
		}

		return sprintf( '%02d:%s', (int) $matches[1], $matches[2] );
	}

	/**
	 * Validate a Y-m-d date.
	 *
	 * @param string $date Date.
	 * @return string Y-m-d or an empty string.
	 */
	public static function date( $date ) {
		$date = trim( (string) $date );
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
			return '';
		}
		$parsed = DateTimeImmutable::createFromFormat( '!Y-m-d', $date, new DateTimeZone( 'UTC' ) );

		return ( $parsed && $parsed->format( 'Y-m-d' ) === $date ) ? $date : '';
	}

	/**
	 * Minutes since midnight.
	 *
	 * @param string $time HH:MM.
	 * @return int
	 */
	private static function minutes( $time ) {
		$parts = explode( ':', self::time( $time ) );
		if ( 2 !== count( $parts ) ) {
			return 0;
		}

		return ( (int) $parts[0] * 60 ) + (int) $parts[1];
	}
}
