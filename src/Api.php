<?php
/**
 * Public PHP API for add-ons.
 *
 * @package Cokama\Timetables
 */

namespace Cokama\Timetables;

use Cokama\Timetables\Frontend\Renderer;
use Cokama\Timetables\Schedule\Schedule;
use Cokama\Timetables\Storage\Activities;
use Cokama\Timetables\Storage\Timetables;
use Cokama\Timetables\Support\Config;
use Cokama\Timetables\Vendor\Cokama\Import\Model\ReadOptions;
use Cokama\Timetables\Vendor\Cokama\Import\Model\Source;
use Cokama\Timetables\Vendor\Cokama\Import\Reader\ReaderFactory;
use Cokama\Timetables\Vendor\Cokama\Import\Theme\Theme;

defined( 'ABSPATH' ) || exit;

/**
 * The supported surface a Pro add-on may use.
 *
 * Everything here is stable for the 1.x line. Add-ons should not reach into
 * other classes: if a method is missing, it belongs here.
 */
final class Api {

	/**
	 * Post type that stores a timetable.
	 */
	const POST_TYPE = Config::POST_TYPE;

	/**
	 * Plugin version.
	 *
	 * @return string
	 */
	public static function version() {
		return defined( 'COKAMA_TT_VERSION' ) ? (string) COKAMA_TT_VERSION : '';
	}

	/**
	 * Capability needed to manage timetables.
	 *
	 * @return string
	 */
	public static function capability() {
		return Config::capability();
	}

	/**
	 * Whether the current user may manage timetables.
	 *
	 * @return bool
	 */
	public static function can_manage() {
		return current_user_can( self::capability() );
	}

	/**
	 * Timetables, newest first or by chosen status.
	 *
	 * @param string $status Post status.
	 * @return array<int,\WP_Post>
	 */
	public static function timetables( $status = 'publish' ) {
		return ( new Timetables() )->all( (string) $status );
	}

	/**
	 * One timetable post, or null.
	 *
	 * @param int $id Timetable id.
	 * @return \WP_Post|null
	 */
	public static function timetable( $id ) {
		return ( new Timetables() )->get( (int) $id );
	}

	/**
	 * Venue line for a timetable.
	 *
	 * @param int $id Timetable id.
	 * @return string
	 */
	public static function venue( $id ) {
		return ( new Timetables() )->venue( (int) $id );
	}

	/**
	 * Stored display settings for a timetable.
	 *
	 * @param int $id Timetable id.
	 * @return array<string,mixed>
	 */
	public static function settings( $id ) {
		return ( new Timetables() )->settings( (int) $id );
	}

	/**
	 * Clean per-timetable display settings.
	 *
	 * @param array<string,mixed> $raw Raw settings.
	 * @return array<string,mixed>
	 */
	public static function sanitise_settings( array $raw ) {
		return Timetables::sanitise_settings( $raw );
	}

	/**
	 * Create a timetable.
	 *
	 * @param string              $name     Name.
	 * @param string              $venue    Venue.
	 * @param array<string,mixed> $settings Settings.
	 * @return int|false
	 */
	public static function create_timetable( $name, $venue = '', array $settings = array() ) {
		return ( new Timetables() )->create( (string) $name, (string) $venue, $settings );
	}

	/**
	 * Update a timetable.
	 *
	 * @param int                 $id       Timetable id.
	 * @param string              $name     Name.
	 * @param string              $venue    Venue.
	 * @param array<string,mixed> $settings Settings.
	 * @return bool
	 */
	public static function update_timetable( $id, $name, $venue, array $settings ) {
		return ( new Timetables() )->update( (int) $id, (string) $name, (string) $venue, $settings );
	}

	/**
	 * Delete a timetable and its activities.
	 *
	 * @param int $id Timetable id.
	 * @return void
	 */
	public static function delete_timetable( $id ) {
		( new Timetables() )->delete( (int) $id );
	}

	/**
	 * Activities for one timetable, in display order.
	 *
	 * @param int $timetable_id Timetable id.
	 * @return array<int,array<string,mixed>>
	 */
	public static function activities( $timetable_id ) {
		return Activities::for_timetable( (int) $timetable_id );
	}

	/**
	 * One activity.
	 *
	 * @param int $id Activity id.
	 * @return array<string,mixed>|null
	 */
	public static function activity( $id ) {
		return Activities::get( (int) $id );
	}

	/**
	 * Create or update an activity.
	 *
	 * @param int                 $timetable_id Timetable id.
	 * @param array<string,mixed> $data         Fields.
	 * @param int                 $id           Existing activity id, 0 for new.
	 * @return int|false
	 */
	public static function save_activity( $timetable_id, array $data, $id = 0 ) {
		return Activities::save( (int) $timetable_id, $data, (int) $id );
	}

	/**
	 * Delete an activity.
	 *
	 * @param int $id Activity id.
	 * @return void
	 */
	public static function delete_activity( $id ) {
		Activities::delete( (int) $id );
	}

	/**
	 * Render a timetable through the public renderer.
	 *
	 * @param int                 $id        Timetable id.
	 * @param array<string,mixed> $overrides Per-placement overrides.
	 * @return string
	 */
	public static function render( $id, array $overrides = array() ) {
		$renderer = new Renderer( new Timetables() );

		return (string) $renderer->render( (int) $id, $overrides );
	}

	/**
	 * Themes offered in the picker.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public static function themes() {
		return Config::themes();
	}

	/**
	 * A valid theme id.
	 *
	 * @param string $theme Theme id.
	 * @return string
	 */
	public static function theme_id( $theme ) {
		return Config::theme_id( (string) $theme );
	}

	/**
	 * Theme tokens for a theme and accent.
	 *
	 * @param string $theme  Theme id.
	 * @param string $accent Accent colour.
	 * @return array<string,string>
	 */
	public static function theme_tokens( $theme, $accent = '' ) {
		return Theme::tokens( Config::theme_id( (string) $theme ), (string) $accent );
	}

	/**
	 * Inline CSS custom properties for a theme and accent.
	 *
	 * @param string $theme  Theme id.
	 * @param string $accent Accent colour.
	 * @param string $prefix Custom property prefix.
	 * @return string
	 */
	public static function theme_css( $theme, $accent = '', $prefix = '--cokama-tt' ) {
		return Theme::css( Config::theme_id( (string) $theme ), (string) $accent, (string) $prefix );
	}

	/**
	 * Plain-English contrast warning for a theme and accent.
	 *
	 * @param string $theme  Theme id.
	 * @param string $accent Accent colour.
	 * @return string
	 */
	public static function theme_warning( $theme, $accent ) {
		return Theme::warning( Config::theme_id( (string) $theme ), (string) $accent );
	}

	/**
	 * Whether two colours pass AA contrast.
	 *
	 * @param string $a Colour.
	 * @param string $b Colour.
	 * @return bool
	 */
	public static function contrast_passes( $a, $b ) {
		return Theme::contrast( (string) $a, (string) $b ) >= Theme::AA;
	}

	/**
	 * Contrast ratio between two colours.
	 *
	 * @param string $a Colour.
	 * @param string $b Colour.
	 * @return float
	 */
	public static function contrast_ratio( $a, $b ) {
		return (float) Theme::contrast( (string) $a, (string) $b );
	}

	/**
	 * White or black text that is readable on a background.
	 *
	 * @param string $background Background colour.
	 * @return string
	 */
	public static function readable_on( $background ) {
		return (string) Theme::readable_on( (string) $background );
	}

	/**
	 * Default accent colour for a theme.
	 *
	 * @return string
	 */
	public static function theme_accent() {
		return (string) Theme::theme_accent( '#2271b1' );
	}

	/**
	 * Site timezone.
	 *
	 * @return \DateTimeZone
	 */
	public static function timezone() {
		return Config::timezone();
	}

	/**
	 * Weekday names keyed by ISO day number.
	 *
	 * @return array<int,string>
	 */
	public static function weekdays() {
		return Config::weekdays();
	}

	/**
	 * Repeat rule labels.
	 *
	 * @return array<string,string>
	 */
	public static function repeats() {
		return Schedule::repeats();
	}

	/**
	 * Sanitise a list of sessions.
	 *
	 * @param array<mixed> $raw Raw sessions.
	 * @return array<int,array<string,mixed>>
	 */
	public static function sanitise_sessions( $raw ) {
		return Schedule::sanitise_all( is_array( $raw ) ? $raw : array() );
	}

	/**
	 * Does a session fall on a date?
	 *
	 * @param array<string,mixed> $session Session.
	 * @param \DateTimeImmutable  $date    Date at noon in the site timezone.
	 * @return bool
	 */
	public static function occurs_on( array $session, \DateTimeImmutable $date ) {
		return Schedule::occurs_on( $session, $date );
	}

	/**
	 * Occurrence dates for a session between two dates.
	 *
	 * @param array<string,mixed> $session Session.
	 * @param string              $from    First date, Y-m-d.
	 * @param string              $to      Last date, Y-m-d.
	 * @return array<int,string>
	 */
	public static function session_dates( array $session, $from, $to ) {
		return Schedule::dates( $session, (string) $from, (string) $to );
	}

	/**
	 * Plain-English repeat label.
	 *
	 * @param array<string,mixed> $session Session.
	 * @param string|null         $next    Next date, Y-m-d.
	 * @return string
	 */
	public static function session_label( array $session, $next = null ) {
		return Schedule::label( $session, $next );
	}

	/**
	 * Format a stored time.
	 *
	 * @param string $time HH:MM.
	 * @return string
	 */
	public static function time_label( $time ) {
		return Schedule::time_label( (string) $time );
	}

	/**
	 * Format a date.
	 *
	 * @param string $date   Y-m-d.
	 * @param string $format PHP date format.
	 * @return string
	 */
	public static function date_label( $date, $format = 'l j F Y' ) {
		return Schedule::date_label( (string) $date, (string) $format );
	}

	/**
	 * Validate a time or return an empty string.
	 *
	 * @param string $time Time.
	 * @return string
	 */
	public static function time( $time ) {
		return Schedule::time( (string) $time );
	}

	/**
	 * Validate a date or return an empty string.
	 *
	 * @param string $date Date.
	 * @return string
	 */
	public static function date( $date ) {
		return Schedule::date( (string) $date );
	}

	/**
	 * Read a CSV or spreadsheet file into plain rows using the bundled engine.
	 *
	 * @param string $path File path.
	 * @param string $name Optional original file name for type detection.
	 * @throws \Throwable When the engine cannot read the file.
	 * @return array<int,array<int,string>>
	 */
	public static function read_rows( $path, $name = '' ) {
		$path = (string) $path;
		$name = '' !== (string) $name ? (string) $name : basename( $path );
		$ext  = strtolower( (string) pathinfo( $name, PATHINFO_EXTENSION ) );
		if ( ! in_array( $ext, array( 'csv', 'xlsx', 'xls', 'ods' ), true ) ) {
			$ext = 'csv';
		}

		$source  = new Source(
			array(
				'id'   => 'timetables-import',
				'type' => $ext,
				'name' => $name,
				'path' => $path,
			)
		);
		$options = new ReadOptions( array( 'keep_styles' => false ) );
		$factory = new ReaderFactory();
		$table   = $factory->read( $source, $options );
		$rows    = array();

		foreach ( $table->rows() as $row ) {
			$cells = array();
			foreach ( (array) $row as $cell ) {
				if ( is_array( $cell ) ) {
					$cells[] = isset( $cell['v'] ) ? (string) $cell['v'] : '';
				} else {
					$cells[] = (string) $cell;
				}
			}
			$rows[] = $cells;
		}

		return $rows;
	}
}
