<?php
/**
 * Activities table.
 *
 * Activities live in their own table, not as child posts: they are rows in a
 * timetable, saved and reordered together, and a custom table keeps that
 * ordering simple and one query fast.
 *
 * @package Cokama\Timetables
 */

namespace Cokama\Timetables\Storage;

use Cokama\Timetables\Schedule\Schedule;

/**
 * Create, read, write and delete activity rows.
 */
final class Activities {

	/**
	 * Schema version option.
	 */
	const VERSION_OPTION = 'cokama_tt_table_version';

	/**
	 * Current schema version.
	 */
	const VERSION = '1.0.0';

	/**
	 * Table name.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;

		return $wpdb->prefix . 'cokama_tt_activities';
	}

	/**
	 * Create or upgrade the table.
	 *
	 * @return void
	 */
	public static function install() {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table   = self::table();
		$collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			timetable_id bigint(20) unsigned NOT NULL DEFAULT 0,
			name varchar(190) NOT NULL DEFAULT '',
			leader varchar(190) NOT NULL DEFAULT '',
			phone varchar(60) NOT NULL DEFAULT '',
			email varchar(190) NOT NULL DEFAULT '',
			level varchar(60) NOT NULL DEFAULT '',
			category varchar(60) NOT NULL DEFAULT '',
			description text NULL,
			sessions longtext NULL,
			sort int(11) NOT NULL DEFAULT 0,
			updated datetime NOT NULL DEFAULT '1970-01-01 00:00:00',
			PRIMARY KEY  (id),
			KEY timetable_id (timetable_id),
			KEY timetable_sort (timetable_id,sort)
		) {$collate};";

		dbDelta( $sql );
		update_option( self::VERSION_OPTION, self::VERSION, false );
	}

	/**
	 * Drop the table.
	 *
	 * @return void
	 */
	public static function drop() {
		global $wpdb;

		$table = self::table();
		$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.DirectDatabaseQuery.SchemaChange -- Dropping this plugin's own table.
		delete_option( self::VERSION_OPTION );
	}

	/**
	 * Activities for one timetable, in display order.
	 *
	 * @param int $timetable_id Timetable post id.
	 * @return array<int,array<string,mixed>>
	 */
	public static function for_timetable( $timetable_id ) {
		global $wpdb;

		$table = self::table();
		$rows  = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Reading this plugin's own table for one timetable.
			$wpdb->prepare( 'SELECT * FROM %i WHERE timetable_id = %d ORDER BY sort ASC, id ASC', $table, (int) $timetable_id ),
			ARRAY_A
		);

		return array_map( array( __CLASS__, 'hydrate' ), is_array( $rows ) ? $rows : array() );
	}

	/**
	 * One activity.
	 *
	 * @param int $id Activity id.
	 * @return array<string,mixed>|null
	 */
	public static function get( $id ) {
		global $wpdb;

		$table = self::table();
		$row   = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Reading one row of this plugin's own table.
			$wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', $table, (int) $id ),
			ARRAY_A
		);

		return is_array( $row ) ? self::hydrate( $row ) : null;
	}

	/**
	 * Turn a database row into a typed array.
	 *
	 * @param array<string,mixed> $row Row.
	 * @return array<string,mixed>
	 */
	private static function hydrate( array $row ) {
		$sessions = array();
		if ( ! empty( $row['sessions'] ) ) {
			$decoded = json_decode( (string) $row['sessions'], true );
			if ( is_array( $decoded ) ) {
				$sessions = Schedule::sanitise_all( $decoded );
			}
		}

		return array(
			'id'           => (int) $row['id'],
			'timetable_id' => (int) $row['timetable_id'],
			'name'         => (string) $row['name'],
			'leader'       => (string) $row['leader'],
			'phone'        => (string) $row['phone'],
			'email'        => (string) $row['email'],
			'level'        => (string) $row['level'],
			'category'     => (string) $row['category'],
			'description'  => (string) $row['description'],
			'sessions'     => $sessions,
			'sort'         => (int) $row['sort'],
			'updated'      => (string) $row['updated'],
		);
	}

	/**
	 * Insert or update one activity.
	 *
	 * @param int                 $timetable_id Timetable post id.
	 * @param array<string,mixed> $data         Fields.
	 * @param int                 $id           Existing activity id, 0 for new.
	 * @return int|false Activity id, or false when nothing valid was sent.
	 */
	public static function save( $timetable_id, array $data, $id = 0 ) {
		global $wpdb;

		$sessions = Schedule::sanitise_all( isset( $data['sessions'] ) ? $data['sessions'] : array() );
		if ( empty( $sessions ) ) {
			return false;
		}

		$name = self::text( isset( $data['name'] ) ? $data['name'] : '', 190 );
		if ( '' === $name ) {
			return false;
		}

		if ( $id > 0 ) {
			$existing = self::get( $id );
			if ( null === $existing || (int) $existing['timetable_id'] !== (int) $timetable_id ) {
				return false;
			}
		}

		$row = array(
			'timetable_id' => (int) $timetable_id,
			'name'         => $name,
			'leader'       => self::text( isset( $data['leader'] ) ? $data['leader'] : '', 190 ),
			'phone'        => self::text( isset( $data['phone'] ) ? $data['phone'] : '', 60 ),
			'email'        => sanitize_email( isset( $data['email'] ) ? (string) $data['email'] : '' ),
			'level'        => self::text( isset( $data['level'] ) ? $data['level'] : '', 60 ),
			'category'     => self::text( isset( $data['category'] ) ? $data['category'] : '', 60 ),
			'description'  => wp_kses_post( isset( $data['description'] ) ? (string) $data['description'] : '' ),
			'sessions'     => wp_json_encode( $sessions ),
			'updated'      => current_time( 'mysql', true ),
		);

		$table = self::table();

		if ( $id > 0 ) {
			$wpdb->update( $table, $row, array( 'id' => (int) $id ), array( '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Writing this plugin's own table.
			return (int) $id;
		}

		$row['sort'] = self::next_sort( $timetable_id );
		$wpdb->insert( $table, $row, array( '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Writing this plugin's own table.

		return (int) $wpdb->insert_id;
	}

	/**
	 * Duplicate an activity.
	 *
	 * @param int $id Activity id.
	 * @return int|false New id, or false.
	 */
	public static function duplicate( $id ) {
		$activity = self::get( $id );
		if ( null === $activity ) {
			return false;
		}

		$activity['name'] = sprintf(
			/* translators: %s: activity name. */
			__( '%s (copy)', 'cokama-timetables' ),
			$activity['name']
		);

		return self::save( $activity['timetable_id'], $activity );
	}

	/**
	 * Delete one activity.
	 *
	 * @param int $id Activity id.
	 * @return void
	 */
	public static function delete( $id ) {
		global $wpdb;

		$table = self::table();
		$wpdb->delete( $table, array( 'id' => (int) $id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Deleting a row from this plugin's own table.
	}

	/**
	 * Delete every activity for a timetable.
	 *
	 * @param int $timetable_id Timetable post id.
	 * @return void
	 */
	public static function delete_for_timetable( $timetable_id ) {
		global $wpdb;

		$table = self::table();
		$wpdb->delete( $table, array( 'timetable_id' => (int) $timetable_id ), array( '%d' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Deleting this plugin's own rows.
	}

	/**
	 * Save a new order.
	 *
	 * @param int            $timetable_id Timetable post id.
	 * @param array<int,int> $ids          Activity ids in display order.
	 * @return void
	 */
	public static function reorder( $timetable_id, array $ids ) {
		global $wpdb;

		$table = self::table();
		$sort  = 0;
		foreach ( $ids as $id ) {
			$id = (int) $id;
			if ( $id <= 0 ) {
				continue;
			}
			$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Reordering this plugin's own rows.
				$table,
				array( 'sort' => $sort ),
				array(
					'id'           => $id,
					'timetable_id' => (int) $timetable_id,
				),
				array( '%d' ),
				array( '%d', '%d' )
			);
			++$sort;
		}
	}

	/**
	 * Next sort value for a timetable.
	 *
	 * @param int $timetable_id Timetable post id.
	 * @return int
	 */
	private static function next_sort( $timetable_id ) {
		global $wpdb;

		$table = self::table();
		$max   = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Reading the next sort value from this plugin's own table.
			$wpdb->prepare( 'SELECT MAX(sort) FROM %i WHERE timetable_id = %d', $table, (int) $timetable_id )
		);

		return null === $max ? 0 : (int) $max + 1;
	}

	/**
	 * Trim and limit a text field.
	 *
	 * @param mixed $value  Value.
	 * @param int   $length Maximum length.
	 * @return string
	 */
	private static function text( $value, $length ) {
		$value = sanitize_text_field( (string) $value );
		if ( function_exists( 'mb_substr' ) ) {
			return mb_substr( $value, 0, $length );
		}

		return substr( $value, 0, $length );
	}
}
