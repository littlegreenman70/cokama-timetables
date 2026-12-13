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
				'shortdesc' => 'Create the Newtownpark Pastoral Centre demo timetable.',
				'synopsis'  => array(
					array(
						'type'        => 'assoc',
						'name'        => 'title',
						'optional'    => true,
						'description' => 'Timetable title. Defaults to the fixture name.',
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
			\WP_CLI::error( 'The demo fixture is missing: ' . $file );
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Reading the demo fixture bundled with this plugin from disk.
		$raw  = file_get_contents( $file );
		$data = json_decode( (string) $raw, true );
		if ( ! is_array( $data ) || empty( $data['activities'] ) || ! is_array( $data['activities'] ) ) {
			\WP_CLI::error( 'The demo fixture could not be read.' );
		}

		$title = ! empty( $assoc['title'] ) ? (string) $assoc['title'] : (string) $data['name'];
		$venue = isset( $data['venue'] ) ? (string) $data['venue'] : '';

		$timetable = $this->timetables->find_by_title( $title );
		if ( null === $timetable ) {
			$id = $this->timetables->create( $title, $venue, array() );
			if ( ! $id ) {
				\WP_CLI::error( 'Could not create the timetable.' );
			}
			\WP_CLI::log( 'Created timetable #' . $id . ' ' . $title );
		} else {
			$id = (int) $timetable->ID;
			\WP_CLI::log( 'Using existing timetable #' . $id . ' ' . $title );
		}

		$existing = Activities::for_timetable( (int) $id );
		if ( ! empty( $existing ) ) {
			\WP_CLI::warning( 'That timetable already has ' . count( $existing ) . ' activities, so nothing was imported.' );
			\WP_CLI::success( 'Shortcode: [cokama_timetable id="' . (int) $id . '"]' );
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

		\WP_CLI::log( 'Imported ' . $added . ' activities' . ( $skipped > 0 ? ', skipped ' . $skipped : '' ) . '.' );
		\WP_CLI::success( 'Shortcode: [cokama_timetable id="' . (int) $id . '"]' );
	}
}
