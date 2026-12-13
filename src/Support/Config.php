<?php
/**
 * Plugin options and shared defaults.
 *
 * @package Cokama\Timetables
 */

namespace Cokama\Timetables\Support;

use Cokama\Timetables\Vendor\Cokama\Import\Theme\Theme;

/**
 * One option row holds every plugin setting.
 */
final class Config {

	/**
	 * Option name.
	 */
	const OPTION = 'cokama_tt_settings';

	/**
	 * Post type for a timetable.
	 */
	const POST_TYPE = 'cokama_timetable';

	/**
	 * Meta key for the venue line.
	 */
	const META_VENUE = '_cokama_tt_venue';

	/**
	 * Meta key for the display settings.
	 */
	const META_SETTINGS = '_cokama_tt_settings';

	/**
	 * Default settings.
	 *
	 * @return array<string,mixed>
	 */
	public static function defaults() {
		return array(
			'default_view'        => 'list',
			'default_theme'       => 'clean',
			'default_accent'      => '',
			'week_starts'         => 1,
			'remove_on_uninstall' => false,
		);
	}

	/**
	 * Default per-timetable display settings.
	 *
	 * @return array<string,mixed>
	 */
	public static function timetable_defaults() {
		$accent = self::hex( (string) self::get( 'default_accent', '' ), '' );

		return array(
			'theme'        => self::theme_id( (string) self::get( 'default_theme', 'clean' ) ),
			'view'         => 'list',
			'filters'      => true,
			'today_button' => true,
			'happening'    => true,
			'show_leader'  => true,
			'show_phone'   => true,
			'show_email'   => true,
			'show_level'   => true,
			'show_repeat'  => true,
			'show_venue'   => true,
			'accent'       => '' !== $accent ? $accent : self::theme_accent(),
		);
	}

	/**
	 * Themes offered in the picker.
	 *
	 * @return array<string,array<string,mixed>>
	 */
	public static function themes() {
		return Theme::themes();
	}

	/**
	 * A valid theme id.
	 *
	 * @param string $theme Theme id.
	 * @return string
	 */
	public static function theme_id( $theme ) {
		return Theme::resolve( $theme );
	}

	/**
	 * Plain-English contrast warning for a theme and accent.
	 *
	 * @param string $theme  Theme id.
	 * @param string $accent Accent colour.
	 * @return string
	 */
	public static function theme_warning( $theme, $accent ) {
		return Theme::warning( $theme, $accent );
	}

	/**
	 * Accent colour to start from: the site theme's primary colour.
	 *
	 * @return string
	 */
	public static function theme_accent() {
		return Theme::theme_accent( '#2271b1' );
	}

	/**
	 * Every saved setting merged over the defaults.
	 *
	 * @return array<string,mixed>
	 */
	public static function all() {
		$saved = get_option( self::OPTION, array() );
		$saved = is_array( $saved ) ? $saved : array();

		return array_merge( self::defaults(), $saved );
	}

	/**
	 * One setting.
	 *
	 * @param string $key      Setting key.
	 * @param mixed  $fallback Fallback when missing.
	 * @return mixed
	 */
	public static function get( $key, $fallback = null ) {
		$all = self::all();

		return array_key_exists( $key, $all ) ? $all[ $key ] : $fallback;
	}

	/**
	 * Save settings.
	 *
	 * @param array<string,mixed> $values Values to merge in.
	 * @return void
	 */
	public static function update( array $values ) {
		update_option( self::OPTION, array_merge( self::all(), $values ), false );
	}

	/**
	 * Capability needed to manage timetables.
	 *
	 * @return string
	 */
	public static function capability() {
		$capability = (string) apply_filters( 'cokama_tt_capability', 'edit_pages' );

		return '' === $capability ? 'manage_options' : $capability;
	}

	/**
	 * Views offered on the front end and in the admin preview.
	 *
	 * @return array<string,string>
	 */
	public static function views() {
		$views = array(
			'list'  => __( 'List, grouped by day', 'cokama-timetables' ),
			'cards' => __( 'Cards', 'cokama-timetables' ),
		);

		/**
		 * Filter the view choices. A Pro add-on can add a week grid here.
		 *
		 * @param array<string,string> $views View key to label.
		 */
		return (array) apply_filters( 'cokama_tt_views', $views );
	}

	/**
	 * Weekday numbers (ISO: 1 Monday, 7 Sunday) and translated names.
	 *
	 * @return array<int,string>
	 */
	public static function weekdays() {
		return array(
			1 => __( 'Monday', 'cokama-timetables' ),
			2 => __( 'Tuesday', 'cokama-timetables' ),
			3 => __( 'Wednesday', 'cokama-timetables' ),
			4 => __( 'Thursday', 'cokama-timetables' ),
			5 => __( 'Friday', 'cokama-timetables' ),
			6 => __( 'Saturday', 'cokama-timetables' ),
			7 => __( 'Sunday', 'cokama-timetables' ),
		);
	}

	/**
	 * Normalise a colour to #rrggbb, or the fallback.
	 *
	 * @param string $colour   Colour.
	 * @param string $fallback Fallback.
	 * @return string
	 */
	public static function hex( $colour, $fallback = '#2271b1' ) {
		$colour = strtolower( trim( (string) $colour ) );
		if ( preg_match( '/^#([0-9a-f]{3})$/', $colour, $matches ) ) {
			return '#' . $matches[1][0] . $matches[1][0] . $matches[1][1] . $matches[1][1] . $matches[1][2] . $matches[1][2];
		}
		if ( preg_match( '/^#([0-9a-f]{6})$/', $colour, $matches ) ) {
			return '#' . $matches[1];
		}

		return $fallback;
	}

	/**
	 * Site timezone, always available.
	 *
	 * @return \DateTimeZone
	 */
	public static function timezone() {
		if ( function_exists( 'wp_timezone' ) ) {
			return wp_timezone();
		}

		return new \DateTimeZone( 'UTC' );
	}
}
