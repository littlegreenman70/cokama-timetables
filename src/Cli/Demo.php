<?php
/**
 * WP-CLI demo importer.
 *
 * @package Cokama\Timetables
 */

namespace Cokama\Timetables\Cli;

use Cokama\Timetables\Schedule\Schedule;
use Cokama\Timetables\Storage\Activities;
use Cokama\Timetables\Storage\Timetables;

/**
 * Creates the Newtownpark demo timetable from the bundled fixture.
 */
final class Demo {

	/**
	 * Timetables.
	 *
	 * @var Timetables
	 */
	private $timetables;

	/**
	 * Build the command.
	 *
	 * @param Timetables $timetables Timetables.
	 */
	public function __construct( Timetables $timetables ) {
		$this->timetables = $timetables;
	}

	/**
	 * Register the command.
	 *
	 * @return void
	 */
	public function register() {
		\WP_CLI::add_command(
			'cokama-tt demo',
			function ( $args, $assoc ) {
				$this->demo( $assoc );
			},
			array(
				'shortdesc' => __( 'Create the Newtownpark Pastoral Centre demo timetable.', 'cokama-timetables' ),
				'synopsis'  => array(
					array(
						'type'        => 'assoc',
						'name'        => 'title',
						'optional'    => true,
						'description' => __( 'Timetable title. Defaults to the fixture name.', 'cokama-timetables' ),
					),
				),
			)
		);
	}

	/**
	 * Run the import.
	 *
	 * @param array<string,mixed> $assoc Associative arguments.
	 * @return void
	 */
	private function demo( array $assoc ) {
		$file = COKAMA_TT_DIR . 'templates/newtownpark-classes.json';
		if ( ! is_readable( $file ) ) {
			\WP_CLI::error( sprintf( /* translators: %s: fixture file path. */ __( 'The demo fixture is missing: %s', 'cokama-timetables' ), $file ) );
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading the demo fixture bundled with this plugin from disk.
		$raw  = file_get_contents( $file );
		$data = json_decode( (string) $raw, true );
		if ( ! is_array( $data ) || empty( $data['activities'] ) || ! is_array( $data['activities'] ) ) {
			\WP_CLI::error( __( 'The demo fixture could not be read.', 'cokama-timetables' ) );
		}

		$title = ! empty( $assoc['title'] ) ? (string) $assoc['title'] : (string) $data['name'];
		$venue = isset( $data['venue'] ) ? (string) $data['venue'] : '';

		$timetable = $this->timetables->find_by_title( $title );
		if ( null === $timetable ) {
			$id = $this->timetables->create( $title, $venue, array() );
			if ( ! $id ) {
				\WP_CLI::error( __( 'Could not create the timetable.', 'cokama-timetables' ) );
			}
			\WP_CLI::log( sprintf( /* translators: 1: timetable id, 2: timetable title. */ __( 'Created timetable #%1$d %2$s', 'cokama-timetables' ), $id, $title ) );
		} else {
			$id = (int) $timetable->ID;
			\WP_CLI::log( sprintf( /* translators: 1: timetable id, 2: timetable title. */ __( 'Using existing timetable #%1$d %2$s', 'cokama-timetables' ), $id, $title ) );
		}

		$existing = Activities::for_timetable( (int) $id );
		if ( ! empty( $existing ) ) {
			\WP_CLI::warning( sprintf( /* translators: %d: number of activities. */ _n( 'That timetable already has %d activity, so nothing was imported.', 'That timetable already has %d activities, so nothing was imported.', count( $existing ), 'cokama-timetables' ), count( $existing ) ) );
			\WP_CLI::success( sprintf( /* translators: %s: shortcode. */ __( 'Shortcode: %s', 'cokama-timetables' ), '[cokama_timetable id="' . (int) $id . '"]' ) );
			return;
		}

		$added   = 0;
		$skipped = 0;

		foreach ( $data['activities'] as $activity ) {
			$clean = Schedule::sanitise_all( isset( $activity['sessions'] ) && is_array( $activity['sessions'] ) ? $activity['sessions'] : array() );
			if ( empty( $clean ) ) {
				++$skipped;
				continue;
			}

			$saved = Activities::save(
				(int) $id,
				array(
					'name'        => isset( $activity['name'] ) ? (string) $activity['name'] : '',
					'leader'      => isset( $activity['leader'] ) ? (string) $activity['leader'] : '',
					'phone'       => isset( $activity['phone'] ) ? (string) $activity['phone'] : '',
					'email'       => isset( $activity['email'] ) ? (string) $activity['email'] : '',
					'level'       => isset( $activity['level'] ) ? (string) $activity['level'] : '',
					'category'    => isset( $activity['category'] ) ? (string) $activity['category'] : '',
					'description' => isset( $activity['description'] ) ? (string) $activity['description'] : '',
					'sessions'    => $clean,
				),
				0
			);

			if ( $saved ) {
				++$added;
			} else {
				++$skipped;
			}
		}

		if ( $skipped > 0 ) {
			\WP_CLI::log( sprintf( /* translators: 1: imported count, 2: skipped count. */ _n( 'Imported %1$d activity, skipped %2$d.', 'Imported %1$d activities, skipped %2$d.', $added, 'cokama-timetables' ), $added, $skipped ) );
		} else {
			\WP_CLI::log( sprintf( /* translators: %d: imported activity count. */ _n( 'Imported %1$d activity.', 'Imported %1$d activities.', $added, 'cokama-timetables' ), $added ) );
		}
		\WP_CLI::success( sprintf( /* translators: %s: shortcode. */ __( 'Shortcode: %s', 'cokama-timetables' ), '[cokama_timetable id="' . (int) $id . '"]' ) );
	}
}
