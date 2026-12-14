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
use Cokama\Timetables\Vendor\Cokama\Import\Theme\Theme;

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

		$this->assertStringContainsString( 'class="cokama-tt cokama-tt--list cokama-tt--theme-clean"', $html );
		$this->assertStringContainsString( 'cokama-tt__venue', $html );
		$this->assertStringContainsString( 'Main hall', $html );
		$this->assertStringContainsString( 'cokama-tt__date', $html );
		$this->assertStringContainsString( 'cokama-tt__today-badge">Today</span>', $html );
		$this->assertStringContainsString( '--cokama-tt-accent:#2271b1;', $html );
		$this->assertStringContainsString( 'cokama-tt__start', $html );
		$this->assertStringContainsString( 'cokama-tt__level--c0', $html );
		$this->assertStringContainsString( '<svg class="cokama-tt__icon"', $html );
		$this->assertStringContainsString( '<h4 class="cokama-tt__name">Yoga</h4>', $html );
		$this->assertStringContainsString( '<time class="cokama-tt__start" datetime=', $html );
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
	 * Every family theme renders, with its own class and tokens.
	 *
	 * @return void
	 */
	public function test_every_theme_renders() {
		$timetable = $this->make_timetable();
		$this->make_activity( $timetable, 'Yoga' );

		foreach ( array( 'clean', 'minimal', 'striped', 'bold', 'dark', 'soft' ) as $theme ) {
			$html = $this->renderer->render( $timetable, array( 'theme' => $theme ) );
			$this->assertStringContainsString( 'cokama-tt--theme-' . $theme, $html, $theme );
			$this->assertStringContainsString( '--cokama-tt-radius:', $html, $theme );
		}

		$dark = $this->renderer->render( $timetable, array( 'theme' => 'dark' ) );
		$this->assertStringContainsString( '--cokama-tt-bg:#14181d;', $dark );
		$this->assertStringContainsString( '--cokama-tt-text:#f2f4f7;', $dark );
	}

	/**
	 * A per-placement theme override does not change the saved theme.
	 *
	 * @return void
	 */
	public function test_theme_override_is_not_saved() {
		$timetable = $this->make_timetable();
		$this->make_activity( $timetable, 'Chess' );

		$this->renderer->render( $timetable, array( 'theme' => 'bold' ) );

		$stored = $this->timetables->settings( $timetable );
		$this->assertSame( 'clean', $stored['theme'] );
	}

	/**
	 * An unknown theme falls back to clean.
	 *
	 * @return void
	 */
	public function test_unknown_theme_falls_back_to_clean() {
		$timetable = $this->make_timetable();
		$this->make_activity( $timetable, 'Chess' );

		$html = $this->renderer->render( $timetable, array( 'theme' => 'neon' ) );

		$this->assertStringContainsString( 'cokama-tt--theme-clean', $html );
	}

	/**
	 * The shortcode accepts a theme attribute.
	 *
	 * @return void
	 */
	public function test_shortcode_theme_attribute() {
		$timetable = $this->make_timetable();
		$this->make_activity( $timetable, 'Chess' );

		$html = do_shortcode( '[cokama_timetable id="' . $timetable . '" theme="dark"]' );

		$this->assertStringContainsString( 'cokama-tt--theme-dark', $html );
	}

	/**
	 * Level badges use the fixed family colours.
	 *
	 * @return void
	 */
	public function test_level_badge_colours() {
		$this->assertSame( 'cokama-tt__level--c0', Renderer::level_class( 'All welcome' ) );
		$this->assertSame( 'cokama-tt__level--c1', Renderer::level_class( 'Beginners' ) );
		$this->assertSame( 'cokama-tt__level--c2', Renderer::level_class( 'Intermediate' ) );
		$this->assertSame( 'cokama-tt__level--c3', Renderer::level_class( 'Advanced' ) );
		$this->assertMatchesRegularExpression( '/^cokama-tt__level--c[0-5]$/', Renderer::level_class( 'Mixed ability' ) );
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
	 * Heading, buttons and badges pass AA for every theme and accent; Bold's
	 * day heading uses accent-text on its accent band.
	 *
	 * @return void
	 */
	public function test_theme_text_buttons_and_badges_pass_aa() {
		$css = (string) file_get_contents( dirname( __DIR__, 2 ) . '/assets/css/frontend.css' );
		$this->assertStringContainsString( '.cokama-tt--theme-bold .cokama-tt__date-text', $css );
		$this->assertMatchesRegularExpression( '/\.cokama-tt--theme-bold \.cokama-tt__date-text\s*\{[^}]*color:\s*var\(--cokama-tt-accent-text\)/s', $css );
		$this->assertStringContainsString( 'color: var(--cokama-tt-accent-ink, var(--cokama-tt-accent));', $css );
		$fixed = array(
			array( '#17456e', '#e7f1fb' ),
			array( '#14532d', '#e6f4ea' ),
			array( '#6b3d00', '#fdf1dc' ),
			array( '#7c1d1d', '#fdeaea' ),
			array( '#3f2a75', '#f1ecfb' ),
			array( '#0f4a48', '#e3f5f4' ),
		);
		foreach ( array( 'clean', 'minimal', 'striped', 'bold', 'dark', 'soft' ) as $id ) {
			foreach ( array( Theme::DEFAULT_ACCENT, '#ffe066' ) as $accent ) {
				$tokens  = Theme::tokens( $id, $accent );
				$page    = 'transparent' === $tokens['bg'] ? '#ffffff' : $tokens['bg'];
				$surface = 'transparent' === $tokens['surface'] ? $page : $tokens['surface'];
				$header  = 'transparent' === $tokens['header-bg'] ? $page : $tokens['header-bg'];
				$button  = 'transparent' === $tokens['button-bg'] ? $surface : $tokens['button-bg'];
				$badge   = 'transparent' === $tokens['badge-bg'] ? $surface : $tokens['badge-bg'];
				$pairs   = array(
					'body'        => array( $tokens['text'], $surface ),
					'muted'       => array( $tokens['muted'], $surface ),
					'heading'     => array( 'bold' === $id ? $tokens['accent-text'] : ( isset( $tokens['heading'] ) ? $tokens['heading'] : $tokens['text'] ), $header ),
					'badge'       => array( $tokens['badge-text'], $badge ),
					'contact'     => array( $tokens['accent-ink'], $button ),
					'active chip' => array( $tokens['accent-text'], $tokens['accent'] ),
				);
				foreach ( $pairs as $label => $pair ) {
					$ratio = Theme::contrast( $pair[0], $pair[1] );
					$this->assertGreaterThanOrEqual( Theme::AA, $ratio, $id . ' ' . $accent . ' ' . $label . ' = ' . round( $ratio, 2 ) );
				}
			}
		}
		foreach ( $fixed as $pair ) {
			$this->assertGreaterThanOrEqual( Theme::AA, Theme::contrast( $pair[0], $pair[1] ), $pair[0] . ' on ' . $pair[1] );
		}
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
