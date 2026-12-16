<?php
/**
 * Plugin wiring tests.
 *
 * @package Cokama\Timetables\Tests\Integration
 */

namespace Cokama\Timetables\Tests\Integration;

use Cokama\Timetables\Storage\Timetables;
use Cokama\Timetables\Support\Config;
use WP_Block_Type_Registry;

/**
 * Post type, shortcode, block and the capability filter.
 */
final class PluginTest extends PluginTestCase {

	/**
	 * The private post type is registered.
	 *
	 * @return void
	 */
	public function test_post_type_is_registered() {
		$this->assertTrue( post_type_exists( Config::POST_TYPE ) );

		$object = get_post_type_object( Config::POST_TYPE );

		$this->assertNotNull( $object );
		$this->assertFalse( $object->public );
		$this->assertTrue( $object->show_ui === false );
	}

	/**
	 * The shortcode is registered.
	 *
	 * @return void
	 */
	public function test_shortcode_is_registered() {
		$this->assertTrue( shortcode_exists( 'cokama_timetable' ) );
	}

	/**
	 * The block is registered with server-side rendering.
	 *
	 * @return void
	 */
	public function test_block_is_registered() {
		$registry = WP_Block_Type_Registry::get_instance();

		$this->assertTrue( $registry->is_registered( 'cokama/timetable' ) );

		$block = $registry->get_registered( 'cokama/timetable' );

		$this->assertNotNull( $block );
		$this->assertTrue( $block->is_dynamic() );
		$this->assertArrayHasKey( 'timetable', $block->attributes );
	}

	/**
	 * The capability can be changed by a filter, and an empty value falls back.
	 *
	 * @return void
	 */
	public function test_capability_filter() {
		$this->assertSame( 'edit_pages', Config::capability() );

		add_filter(
			'cokama_tt_capability',
			static function () {
				return 'manage_options';
			}
		);

		$this->assertSame( 'manage_options', Config::capability() );

		add_filter(
			'cokama_tt_capability',
			static function () {
				return '';
			},
			20
		);

		$this->assertSame( 'manage_options', Config::capability() );
	}

	/**
	 * The session extra hook lets an add-on add markup.
	 *
	 * @return void
	 */
	public function test_session_extra_hook() {
		$timetable = $this->make_timetable();
		$this->make_activity( $timetable, 'Hook class' );

		add_filter(
			'cokama_tt_session_extra',
			static function () {
				return '<span class="pro-extra">Book</span>';
			}
		);

		$renderer = new \Cokama\Timetables\Frontend\Renderer( $this->timetables );
		$html     = $renderer->render( $timetable );

		$this->assertStringContainsString( '<span class="pro-extra">Book</span>', $html );
	}

	/**
	 * The session extra hook receives the occurrence date for calendar add-ons.
	 *
	 * @return void
	 */
	public function test_session_extra_receives_the_occurrence_date() {
		$timetable = $this->make_timetable();
		$this->make_activity( $timetable, 'Calendar class' );

		$received = '';
		add_filter(
			'cokama_tt_session_extra',
			static function ( $extra, $item ) use ( &$received ) {
				$received = isset( $item['date'] ) ? $item['date'] : '';
				return $extra;
			},
			10,
			3
		);

		$renderer = new \Cokama\Timetables\Frontend\Renderer( $this->timetables );
		$renderer->render( $timetable );

		$this->assertSame( current_time( 'Y-m-d' ), $received );
	}

	/**
	 * An add-on can add a view and take over rendering.
	 *
	 * @return void
	 */
	public function test_view_and_render_hooks() {
		add_filter(
			'cokama_tt_views',
			static function ( $views ) {
				$views['week'] = 'Week grid';
				return $views;
			}
		);

		$this->assertArrayHasKey( 'week', Config::views() );
		$this->assertSame( 'week', Timetables::sanitise_settings( array( 'view' => 'week' ) )['view'] );

		$timetable = $this->make_timetable();
		add_filter(
			'cokama_tt_render',
			static function () {
				return '<div class="pro-week">Week</div>';
			}
		);

		$renderer = new \Cokama\Timetables\Frontend\Renderer( $this->timetables );

		$this->assertStringContainsString( '<div class="pro-week">Week</div>', $renderer->render( $timetable, array( 'view' => 'week' ) ) );
	}
}
