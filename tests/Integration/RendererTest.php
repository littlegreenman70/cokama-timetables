<?php
/**
 * Renderer, shortcode and block tests.
 *
 * @package Cokama\Timetables\Tests\Integration
 */

namespace Cokama\Timetables\Tests\Integration;

use Cokama\Timetables\Frontend\Block;
use Cokama\Timetables\Frontend\Renderer;
use Cokama\Timetables\Storage\Activities;
use Cokama\Timetables\Storage\Timetables;

/**
 * Markup, escaping, overrides, shortcode and block.
 */
final class RendererTest extends PluginTestCase {

	/**
	 * Renderer.
	 *
	 * @var Renderer
	 */
	private $renderer;

	/**
	 * Build the renderer.
	 *
	 * @return void
	 */
	public function setUp(): void {
		parent::setUp();
		$this->renderer = new Renderer( new Timetables() );
	}

	/**
	 * The default render groups today's session under a day heading, with a
	 * time element, duration, level, leader, contact links and More info.
	 *
	 * @return void
	 */
	public function test_render_contains_the_expected_markup() {
		$timetable = $this->make_timetable( 'Classes', 'Main hall' );
		$this->make_activity( $timetable, 'Yoga' );

		$html = $this->renderer->render( $timetable );

		$this->assertStringContainsString( 'class="cokama-tt cokama-tt--list"', $html );
		$this->assertStringContainsString( 'cokama-tt__venue', $html );
		$this->assertStringContainsString( 'Main hall', $html );
		$this->assertStringContainsString( 'cokama-tt__date', $html );
		$this->assertStringContainsString( 'Today', $html );
		$this->assertStringContainsString( '<h4 class="cokama-tt__name">Yoga</h4>', $html );
		$this->assertStringContainsString( '<time datetime=', $html );
		$this->assertStringContainsString( '1 hr 15 min', $html );
		$this->assertStringContainsString( 'All welcome', $html );
		$this->assertStringContainsString( 'Mary', $html );
		$this->assertStringContainsString( 'href="tel:012806064"', $html );
		$this->assertStringContainsString( 'href="mailto:mary@example.test"', $html );
		$this->assertStringContainsString( '<details class="cokama-tt__more">', $html );
		$this->assertStringContainsString( 'Bring a mat.', $html );
		$this->assertStringContainsString( 'data-cokama-filter="day"', $html );
		$this->assertStringContainsString( 'data-cokama-today', $html );
	}

	/**
	 * A name that reached the database with markup is escaped on output.
	 *
	 * @return void
	 */
	public function test_name_is_escaped() {
		global $wpdb;

		$timetable = $this->make_timetable();
		$id        = $this->make_activity( $timetable, 'Yoga' );

		$wpdb->update( Activities::table(), array( 'name' => '<script>alert(1)</script>' ), array( 'id' => $id ) );

		$html = $this->renderer->render( $timetable );

		$this->assertStringNotContainsString( '<script>', $html );
		$this->assertStringContainsString( '&lt;script&gt;alert(1)&lt;/script&gt;', $html );
	}

	/**
	 * Empty fields are left out.
	 *
	 * @return void
	 */
	public function test_empty_fields_are_hidden() {
		$timetable = $this->make_timetable();
		$this->make_activity(
			$timetable,
			'Plain',
			array(
				'leader'      => '',
				'phone'       => '',
				'email'       => '',
				'level'       => '',
				'description' => '',
			)
		);

		$html = $this->renderer->render( $timetable );

		$this->assertStringNotContainsString( 'cokama-tt__leader', $html );
		$this->assertStringNotContainsString( 'cokama-tt__contact', $html );
		$this->assertStringNotContainsString( 'cokama-tt__level', $html );
		$this->assertStringNotContainsString( 'cokama-tt__more', $html );
	}

	/**
	 * Per-placement overrides win for this render only.
	 *
	 * @return void
	 */
	public function test_overrides() {
		$timetable = $this->make_timetable();
		$this->make_activity( $timetable, 'Chess' );

		$cards = $this->renderer->render( $timetable, array( 'view' => 'cards' ) );
		$this->assertStringContainsString( 'cokama-tt--cards', $cards );

		$plain = $this->renderer->render(
			$timetable,
			array(
				'filters' => '0',
				'today'   => '0',
			)
		);
		$this->assertStringNotContainsString( 'data-cokama-filter', $plain );
		$this->assertStringNotContainsString( 'data-cokama-today', $plain );

		$stored = $this->timetables->settings( $timetable );
		$this->assertSame( 'list', $stored['view'] );
		$this->assertTrue( $stored['filters'] );
	}

	/**
	 * The shortcode reads its attributes and passes them through.
	 *
	 * @return void
	 */
	public function test_shortcode() {
		$timetable = $this->make_timetable();
		$this->make_activity( $timetable, 'Shortcode class' );

		$html = do_shortcode( '[cokama_timetable id="' . $timetable . '" filters="0" today="0"]' );

		$this->assertStringContainsString( 'Shortcode class', $html );
		$this->assertStringNotContainsString( 'data-cokama-filter', $html );
		$this->assertStringNotContainsString( 'data-cokama-today', $html );
		$this->assertSame( '', do_shortcode( '[cokama_timetable id="0"]' ) );
		$this->assertSame( '', do_shortcode( '[cokama_timetable id="999999"]' ) );
	}

	/**
	 * The block renders through the same renderer and no block is registered
	 * without the editor.
	 *
	 * @return void
	 */
	public function test_block_render() {
		$timetable = $this->make_timetable();
		$this->make_activity( $timetable, 'Block class' );

		$block = new Block( $this->renderer, $this->timetables );

		$html = $block->render(
			array(
				'timetable' => $timetable,
				'view'      => 'cards',
				'filters'   => true,
				'today'     => false,
			)
		);

		$this->assertStringContainsString( 'Block class', $html );
		$this->assertStringContainsString( 'cokama-tt--cards', $html );
		$this->assertStringNotContainsString( 'data-cokama-today', $html );

		$this->assertSame( '', $block->render( array( 'timetable' => 0 ) ) );
	}

	/**
	 * A timetable with nothing in the next seven days says so.
	 *
	 * @return void
	 */
	public function test_empty_timetable() {
		$timetable = $this->make_timetable();

		$html = $this->renderer->render( $timetable );

		$this->assertStringContainsString( 'cokama-tt--empty', $html );
		$this->assertStringContainsString( 'Nothing is scheduled', $html );
	}

	/**
	 * Level and day filters are reflected in the initial state.
	 *
	 * @return void
	 */
	public function test_initial_filters() {
		$timetable = $this->make_timetable();
		$this->make_activity( $timetable, 'Yoga' );

		$today = current_time( 'Y-m-d' );

		$html = $this->renderer->render(
			$timetable,
			array(
				'day'   => $today,
				'level' => 'all-welcome',
			)
		);

		$this->assertStringContainsString( 'data-day="' . $today . '"', $html );
		$this->assertStringContainsString( 'data-level="all-welcome"', $html );
	}
}
