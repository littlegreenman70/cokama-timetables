<?php
/**
 * Timetables: one custom post per timetable.
 *
 * The post gives a title, an editor-free admin row, revisions and trashed
 * states for free. Its meta carries the venue and the display settings. The
 * activities themselves live in a custom table (see Activities).
 *
 * @package Cokama\Timetables
 */

namespace Cokama\Timetables\Storage;

use Cokama\Timetables\Support\Config;

/**
 * Register and read timetable posts.
 */
final class Timetables {

	/**
	 * Register the post type.
	 *
	 * @return void
	 */
	public function register_post_type() {
		register_post_type(
			Config::POST_TYPE,
			array(
				'labels'              => array(
					'name'          => __( 'Timetables', 'cokama-timetables' ),
					'singular_name' => __( 'Timetable', 'cokama-timetables' ),
				),
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => false,
				'show_in_menu'        => false,
				'show_in_rest'        => false,
				'supports'            => array( 'title' ),
				'capability_type'     => 'page',
				'map_meta_cap'        => true,
				'rewrite'             => false,
				'query_var'           => false,
				'delete_with_user'    => false,
			)
		);
	}

	/**
	 * All timetables, newest first.
	 *
	 * @param string $status Post status.
	 * @return array<int,\WP_Post>
	 */
	public function all( $status = 'publish' ) {
		$posts = get_posts(
			array(
				'post_type'        => Config::POST_TYPE,
				'post_status'      => $status,
				'posts_per_page'   => 100,
				'orderby'          => 'title',
				'order'            => 'ASC',
				'suppress_filters' => false,
			)
		);

		return is_array( $posts ) ? $posts : array();
	}

	/**
	 * One timetable, or null.
	 *
	 * @param int $id Post id.
	 * @return \WP_Post|null
	 */
	public function get( $id ) {
		$post = get_post( (int) $id );
		if ( ! $post instanceof \WP_Post || Config::POST_TYPE !== $post->post_type ) {
			return null;
		}
		if ( 'trash' === $post->post_status ) {
			return null;
		}

		return $post;
	}

	/**
	 * Find a timetable by its exact title.
	 *
	 * @param string $title Title.
	 * @return \WP_Post|null
	 */
	public function find_by_title( $title ) {
		$posts = get_posts(
			array(
				'post_type'        => Config::POST_TYPE,
				'post_status'      => 'publish',
				'title'            => sanitize_text_field( (string) $title ),
				'posts_per_page'   => 1,
				'suppress_filters' => false,
			)
		);

		return ! empty( $posts ) && $posts[0] instanceof \WP_Post ? $posts[0] : null;
	}

	/**
	 * Create a timetable.
	 *
	 * @param string              $name     Name.
	 * @param string              $venue    Venue.
	 * @param array<string,mixed> $settings Display settings.
	 * @return int|false Post id or false.
	 */
	public function create( $name, $venue = '', array $settings = array() ) {
		$name = sanitize_text_field( (string) $name );
		if ( '' === $name ) {
			return false;
		}

		$id = wp_insert_post(
			array(
				'post_type'   => Config::POST_TYPE,
				'post_status' => 'publish',
				'post_title'  => $name,
			),
			true
		);

		if ( is_wp_error( $id ) || ! $id ) {
			return false;
		}

		$this->save_meta( (int) $id, $venue, $settings );

		return (int) $id;
	}

	/**
	 * Update the title, venue and settings.
	 *
	 * @param int                 $id       Post id.
	 * @param string              $name     Name.
	 * @param string              $venue    Venue.
	 * @param array<string,mixed> $settings Display settings.
	 * @return bool
	 */
	public function update( $id, $name, $venue, array $settings ) {
		$id = (int) $id;
		if ( $id <= 0 || null === $this->get( $id ) ) {
			return false;
		}

		$name = sanitize_text_field( (string) $name );
		if ( '' === $name ) {
			return false;
		}

		wp_update_post(
			array(
				'ID'         => $id,
				'post_title' => $name,
			)
		);

		$this->save_meta( $id, $venue, $settings );

		return true;
	}

	/**
	 * Save the venue and display settings.
	 *
	 * @param int                 $id       Post id.
	 * @param string              $venue    Venue.
	 * @param array<string,mixed> $settings Settings.
	 * @return void
	 */
	private function save_meta( $id, $venue, array $settings ) {
		update_post_meta( $id, Config::META_VENUE, sanitize_text_field( (string) $venue ) );
		update_post_meta( $id, Config::META_SETTINGS, self::sanitise_settings( $settings ) );
	}

	/**
	 * Delete a timetable and its activities.
	 *
	 * @param int $id Post id.
	 * @return void
	 */
	public function delete( $id ) {
		Activities::delete_for_timetable( (int) $id );
		wp_delete_post( (int) $id, true );
	}

	/**
	 * Venue line.
	 *
	 * @param int $id Post id.
	 * @return string
	 */
	public function venue( $id ) {
		return (string) get_post_meta( (int) $id, Config::META_VENUE, true );
	}

	/**
	 * Display settings with defaults filled in.
	 *
	 * @param int $id Post id.
	 * @return array<string,mixed>
	 */
	public function settings( $id ) {
		$stored = get_post_meta( (int) $id, Config::META_SETTINGS, true );

		return self::sanitise_settings( is_array( $stored ) ? $stored : array() );
	}

	/**
	 * Sanitise display settings.
	 *
	 * @param array<string,mixed> $raw Raw settings.
	 * @return array<string,mixed>
	 */
	public static function sanitise_settings( array $raw ) {
		$defaults = Config::timetable_defaults();
		$accent   = Config::hex( isset( $raw['accent'] ) ? (string) $raw['accent'] : '', (string) $defaults['accent'] );
		$view     = isset( $raw['view'] ) && array_key_exists( (string) $raw['view'], Config::views() ) ? (string) $raw['view'] : 'list';
		$theme    = Config::theme_id( isset( $raw['theme'] ) ? (string) $raw['theme'] : 'clean' );

		return array(
			'theme'        => $theme,
			'view'         => $view,
			'filters'      => array_key_exists( 'filters', $raw ) ? ! empty( $raw['filters'] ) : $defaults['filters'],
			'today_button' => array_key_exists( 'today_button', $raw ) ? ! empty( $raw['today_button'] ) : $defaults['today_button'],
			'happening'    => array_key_exists( 'happening', $raw ) ? ! empty( $raw['happening'] ) : $defaults['happening'],
			'show_leader'  => array_key_exists( 'show_leader', $raw ) ? ! empty( $raw['show_leader'] ) : $defaults['show_leader'],
			'show_phone'   => array_key_exists( 'show_phone', $raw ) ? ! empty( $raw['show_phone'] ) : $defaults['show_phone'],
			'show_email'   => array_key_exists( 'show_email', $raw ) ? ! empty( $raw['show_email'] ) : $defaults['show_email'],
			'show_level'   => array_key_exists( 'show_level', $raw ) ? ! empty( $raw['show_level'] ) : $defaults['show_level'],
			'show_repeat'  => array_key_exists( 'show_repeat', $raw ) ? ! empty( $raw['show_repeat'] ) : $defaults['show_repeat'],
			'show_venue'   => array_key_exists( 'show_venue', $raw ) ? ! empty( $raw['show_venue'] ) : $defaults['show_venue'],
			'accent'       => $accent,
		);
	}
}
