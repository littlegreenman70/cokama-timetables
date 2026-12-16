<?php
/**
 * Front-end assets.
 *
 * Nothing is enqueued until a timetable actually renders, so pages without one
 * stay untouched.
 *
 * @package Cokama\Timetables
 */

namespace Cokama\Timetables\Frontend;

/**
 * Register and enqueue the timetable style and script.
 */
final class Assets {

	/**
	 * Handles.
	 */
	const STYLE  = 'cokama-tt-frontend';
	const SCRIPT = 'cokama-tt-frontend';

	/**
	 * Register the assets early.
	 *
	 * @return void
	 */
	public function register() {
		wp_register_style( self::STYLE, COKAMA_TT_URL . 'assets/css/frontend.css', array(), COKAMA_TT_VERSION );
		wp_register_script( self::SCRIPT, COKAMA_TT_URL . 'assets/js/frontend.js', array(), COKAMA_TT_VERSION, true );
	}

	/**
	 * Enqueue when something renders.
	 *
	 * @return void
	 */
	public static function enqueue() {
		wp_enqueue_style( self::STYLE );
		wp_enqueue_script( self::SCRIPT );

		if ( ! wp_script_is( self::SCRIPT, 'done' ) ) {
			wp_localize_script(
				self::SCRIPT,
				'cokamaTt',
				array(
					'now'  => current_time( 'H:i' ),
					'i18n' => array(
						'today' => __( 'Today', 'cokama-timetables' ),
						'now'   => __( 'Happening now', 'cokama-timetables' ),
					),
				)
			);
		}
	}
}
