<?php
/**
 * German translation proof for the timetable renderer and admin screen.
 *
 * @package Cokama\Timetables\Tests\Integration
 */

namespace Cokama\Timetables\Tests\Integration;

use Cokama\Timetables\Admin\Admin;
use Cokama\Timetables\Frontend\Renderer;
use Cokama\Timetables\Storage\Timetables;
use Cokama\Timetables\Vendor\Cokama\Core\Core;

/**
 * Loads the shipped de_DE catalog and checks real front-end and admin output.
 */
final class TranslationTest extends PluginTestCase {

	/**
	 * Switch to German and load the bundled catalog.
	 *
	 * @return void
	 */
	public function setUp(): void {
		parent::setUp();
		switch_to_locale( 'de_DE' );
		$this->assertTrue( load_textdomain( 'cokama-timetables', dirname( __DIR__, 2 ) . '/languages/cokama-timetables-de_DE.mo' ) );
	}

	/**
	 * Restore the locale and unload the catalog.
	 *
	 * @return void
	 */
	public function tearDown(): void {
		unload_textdomain( 'cokama-timetables' );
		restore_previous_locale();
		parent::tearDown();
	}

	/**
	 * The shortcode output uses German day controls.
	 *
	 * @return void
	 */
	public function test_renderer_uses_german_today_label() {
		$timetable = $this->make_timetable();
		$this->make_activity( $timetable, 'Yoga' );

		$html = ( new Renderer( new Timetables() ) )->render( $timetable );

		$this->assertStringContainsString( 'Heute', $html );
		$this->assertStringNotContainsString( '>Today<', $html );
	}

	/**
	 * The timetable admin list uses the German action label.
	 *
	 * @return void
	 */
	public function test_admin_screen_renders_german_actions() {
		$core = Core::boot(
			array(
				'plugin_file' => COKAMA_TT_FILE,
				'slug'        => COKAMA_TT_SLUG,
				'prefix'      => 'cokama_tt',
				'name'        => 'Cokama Timetables',
				'version'     => COKAMA_TT_VERSION,
				'text_domain' => 'cokama-timetables',
			)
		);
		$admin = new Admin( $core, new Timetables() );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$_GET = array();

		ob_start();
		$admin->render();
		$html = (string) ob_get_clean();

		$this->assertStringContainsString( 'Stundenplan hinzufügen', $html );
		$this->assertStringContainsString( 'Einstellungen', $html );
		$this->assertStringNotContainsString( '>Add timetable<', $html );
	}
}
