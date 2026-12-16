<?php
/**
 * Block editor registration.
 *
 * @package Cokama\Timetables
 */

namespace Cokama\Timetables\Frontend;

use Cokama\Timetables\Storage\Timetables;
use Cokama\Timetables\Support\Config;

/**
 * Register the "Cokama Timetable" block. It renders on the server through the
 * same renderer as the shortcode, so there is no saved markup to keep in step.
 */
final class Block {

	/**
	 * Renderer.
	 *
	 * @var Renderer
	 */
	private $renderer;

	/**
	 * Timetables.
	 *
	 * @var Timetables
	 */
	private $timetables;

	/**
	 * Build the block.
	 *
	 * @param Renderer   $renderer   Renderer.
	 * @param Timetables $timetables Timetables.
	 */
	public function __construct( Renderer $renderer, Timetables $timetables ) {
		$this->renderer   = $renderer;
		$this->timetables = $timetables;
	}

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'init', array( $this, 'register' ) );
	}

	/**
	 * Register the block and its editor script.
	 *
	 * @return void
	 */
	public function register() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		wp_register_script(
			'cokama-tt-block',
			COKAMA_TT_URL . 'block/index.js',
			array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-i18n' ),
			COKAMA_TT_VERSION,
			true
		);

		wp_set_script_translations( 'cokama-tt-block', 'cokama-timetables', COKAMA_TT_DIR . 'languages' );

		wp_localize_script(
			'cokama-tt-block',
			'cokamaTtBlock',
			array(
				'timetables' => $this->choices(),
				'themes'     => $this->theme_choices(),
			)
		);

		register_block_type(
			'cokama/timetable',
			array(
				'api_version'     => '2',
				'editor_script'   => 'cokama-tt-block',
				'attributes'      => array(
					'timetable' => array(
						'type'    => 'number',
						'default' => 0,
					),
					'view'      => array(
						'type'    => 'string',
						'default' => '',
					),
					'day'       => array(
						'type'    => 'string',
						'default' => '',
					),
					'level'     => array(
						'type'    => 'string',
						'default' => '',
					),
					'room'      => array(
						'type'    => 'string',
						'default' => '',
					),
					'screen'    => array(
						'type'    => 'string',
						'default' => '',
					),
					'filters'   => array(
						'type'    => 'boolean',
						'default' => true,
					),
					'today'     => array(
						'type'    => 'boolean',
						'default' => true,
					),
					'theme'     => array(
						'type'    => 'string',
						'default' => '',
					),
				),
				'render_callback' => array( $this, 'render' ),
			)
		);
	}

	/**
	 * Render callback.
	 *
	 * @param array<string,mixed> $attributes Block attributes.
	 * @return string
	 */
	public function render( $attributes ) {
		$id = isset( $attributes['timetable'] ) ? (int) $attributes['timetable'] : 0;
		if ( $id <= 0 ) {
			return '';
		}

		return $this->renderer->render(
			$id,
			array(
				'view'    => isset( $attributes['view'] ) ? (string) $attributes['view'] : '',
				'day'     => isset( $attributes['day'] ) ? (string) $attributes['day'] : '',
				'level'   => isset( $attributes['level'] ) ? (string) $attributes['level'] : '',
				'room'    => isset( $attributes['room'] ) ? (string) $attributes['room'] : '',
				'screen'  => isset( $attributes['screen'] ) ? (string) $attributes['screen'] : '',
				'filters' => isset( $attributes['filters'] ) ? ( $attributes['filters'] ? '1' : '0' ) : '',
				'today'   => isset( $attributes['today'] ) ? ( $attributes['today'] ? '1' : '0' ) : '',
				'theme'   => isset( $attributes['theme'] ) ? (string) $attributes['theme'] : '',
			)
		);
	}

	/**
	 * Theme choices for the editor.
	 *
	 * @return array<int,array<string,string>>
	 */
	private function theme_choices() {
		$out = array();
		foreach ( Config::themes() as $id => $theme ) {
			$out[] = array(
				'value' => (string) $id,
				'label' => (string) $theme['label'],
			);
		}

		return $out;
	}

	/**
	 * Timetable choices for the editor.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public function choices() {
		$choices = array();
		foreach ( $this->timetables->all() as $post ) {
			$choices[] = array(
				'value' => (int) $post->ID,
				'label' => get_the_title( $post ),
			);
		}

		return $choices;
	}
}
