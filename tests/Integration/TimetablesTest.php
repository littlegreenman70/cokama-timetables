<?php
/**
 * Timetable repository tests.
 *
 * @package Cokama\Timetables\Tests\Integration
 */

namespace Cokama\Timetables\Tests\Integration;

use Cokama\Timetables\Storage\Activities;
use Cokama\Timetables\Storage\Timetables;
use Cokama\Timetables\Support\Config;

/**
 * Create, read, update, delete and settings.
 */
final class TimetablesTest extends PluginTestCase {

	/**
	 * Create stores the title, venue and default settings.
	 *
	 * @return void
	 */
	public function test_create_and_read() {
		$id = $this->timetables->create( 'Community classes', 'Main hall', array() );

		$this->assertIsInt( $id );

		$post = $this->timetables->get( (int) $id );

		$this->assertNotNull( $post );
		$this->assertSame( 'Community classes', $post->post_title );
		$this->assertSame( 'Main hall', $this->timetables->venue( (int) $id ) );

		$settings = $this->timetables->settings( (int) $id );
		$this->assertSame( Config::timetable_defaults(), $settings );
	}

	/**
	 * A name made only of spaces is refused.
	 *
	 * @return void
	 */
	public function test_create_needs_a_name() {
		$this->assertFalse( $this->timetables->create( '   ', 'Hall', array() ) );
	}

	/**
	 * Update changes the title, venue and settings.
	 *
	 * @return void
	 */
	public function test_update() {
		$id = (int) $this->timetables->create( 'Old', 'Hall', array() );

		$this->assertTrue(
			$this->timetables->update(
				$id,
				'New',
				'Room 2',
				array(
					'view'         => 'cards',
					'filters'      => false,
					'accent'       => '#abc',
					'today_button' => false,
				)
			)
		);

		$this->assertSame( 'New', get_the_title( $id ) );
		$this->assertSame( 'Room 2', $this->timetables->venue( $id ) );

		$settings = $this->timetables->settings( $id );
		$this->assertSame( 'cards', $settings['view'] );
		$this->assertFalse( $settings['filters'] );
		$this->assertSame( '#aabbcc', $settings['accent'] );
		$this->assertFalse( $settings['today_button'] );
	}

	/**
	 * Settings fall back per key and reject unknown views and colours.
	 *
	 * @return void
	 */
	public function test_sanitise_settings() {
		$this->assertSame( Config::timetable_defaults(), Timetables::sanitise_settings( array() ) );

		$settings = Timetables::sanitise_settings(
			array(
				'view'   => 'grid',
				'accent' => 'not-a-colour',
			)
		);

		$this->assertSame( 'list', $settings['view'] );
		$this->assertMatchesRegularExpression( '/^#[0-9a-f]{6}$/', $settings['accent'] );
		$this->assertTrue( $settings['show_venue'] );
	}

	/**
	 * Find by exact title.
	 *
	 * @return void
	 */
	public function test_find_by_title() {
		$id = (int) $this->timetables->create( 'Spring 2026', 'Hall', array() );

		$found = $this->timetables->find_by_title( 'Spring 2026' );

		$this->assertNotNull( $found );
		$this->assertSame( $id, (int) $found->ID );
		$this->assertNull( $this->timetables->find_by_title( 'Nothing here' ) );
	}

	/**
	 * Delete removes the post and its activities.
	 *
	 * @return void
	 */
	public function test_delete() {
		$id       = (int) $this->timetables->create( 'Delete me', 'Hall', array() );
		$activity = $this->make_activity( $id );

		$this->timetables->delete( $id );

		$this->assertNull( $this->timetables->get( $id ) );
		$this->assertNull( Activities::get( $activity ) );
	}

	/**
	 * Only the timetable post type is read, not any page with the same id.
	 *
	 * @return void
	 */
	public function test_get_ignores_other_post_types() {
		$page = self::factory()->post->create( array( 'post_type' => 'page' ) );

		$this->assertNull( $this->timetables->get( $page ) );
	}

	/**
	 * Trashed timetables are not returned.
	 *
	 * @return void
	 */
	public function test_trashed_is_hidden() {
		$id = (int) $this->timetables->create( 'Trash me', 'Hall', array() );
		wp_trash_post( $id );

		$this->assertNull( $this->timetables->get( $id ) );
	}
}
