<?php
/**
 * The Cokama Timetable Elementor widget.
 *
 * @package Cokama\Timetables
 */

namespace Cokama\Timetables\Elementor;

use Cokama\Timetables\Frontend\Assets;
use Cokama\Timetables\Frontend\Renderer;
use Cokama\Timetables\Storage\Timetables;
use Cokama\Timetables\Support\Config;

/**
 * Display-only widget. Per-page overrides mirror the shortcode attributes.
 */
final class Widget extends \Elementor\Widget_Base {

	/**
	 * Timetables.
	 *
	 * @var Timetables
	 */
	private $timetables;

	/**
	 * Renderer.
	 *
	 * @var Renderer
	 */
	private $renderer;

	/**
	 * Build the widget.
	 *
	 * @param array<string,mixed>      $data Widget data.
	 * @param array<string,mixed>|null $args Widget args.
	 */
	public function __construct( $data = array(), $args = null ) {
		$this->timetables = new Timetables();
		$this->renderer   = new Renderer( $this->timetables );
		parent::__construct( $data, $args );
	}

	/**
	 * Widget name.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'cokama-timetable';
	}

	/**
	 * Widget title.
	 *
	 * @return string
	 */
	public function get_title() {
		return __( 'Cokama Timetable', 'cokama-timetables' );
	}

	/**
	 * Widget icon.
	 *
	 * @return string
	 */
	public function get_icon() {
		return 'eicon-table';
	}

	/**
	 * Category.
	 *
	 * @return array<int,string>
	 */
	public function get_categories() {
		return array( 'cokama' );
	}

	/**
	 * Search words.
	 *
	 * @return array<int,string>
	 */
	public function get_keywords() {
		return array( 'timetable', 'schedule', 'classes', 'cokama', 'activities' );
	}

	/**
	 * Styles used.
	 *
	 * @return array<int,string>
	 */
	public function get_style_depends() {
		return array( Assets::STYLE );
	}

	/**
	 * Scripts used.
	 *
	 * @return array<int,string>
	 */
	public function get_script_depends() {
		return array( Assets::SCRIPT );
	}

	/**
	 * Controls.
	 *
	 * @return void
	 */
	protected function register_controls() {
		$options = array( 0 => __( 'Choose a timetable', 'cokama-timetables' ) );
		foreach ( $this->timetables->all() as $post ) {
			$options[ (int) $post->ID ] = (string) $post->post_title;
		}

		$this->start_controls_section(
			'cokama_tt_timetable',
			array( 'label' => __( 'Timetable', 'cokama-timetables' ) )
		);

		$this->add_control(
			'cokama_tt_id',
			array(
				'label'   => __( 'Cokama timetable', 'cokama-timetables' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'options' => $options,
				'default' => 0,
			)
		);

		$this->add_control(
			'cokama_tt_links',
			array(
				'type'            => \Elementor\Controls_Manager::RAW_HTML,
				'raw'             => sprintf(
					'<p><a href="%1$s" target="_blank" rel="noopener">%2$s</a> &middot; <a href="%3$s" target="_blank" rel="noopener">%4$s</a></p>',
					esc_url( admin_url( 'admin.php?page=' . COKAMA_TT_SLUG . '&action=new' ) ),
					esc_html__( 'Add a timetable', 'cokama-timetables' ),
					esc_url( admin_url( 'admin.php?page=' . COKAMA_TT_SLUG ) ),
					esc_html__( 'Manage timetables', 'cokama-timetables' )
				),
				'content_classes' => 'elementor-descriptor',
			)
		);

		$this->add_control(
			'cokama_tt_view',
			array(
				'label'   => __( 'View', 'cokama-timetables' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'options' => array( '' => __( 'Use the timetable setting', 'cokama-timetables' ) ) + Config::views(),
				'default' => '',
			)
		);

		$themes = array( '' => __( 'Use the timetable setting', 'cokama-timetables' ) );
		foreach ( Config::themes() as $theme_id => $theme ) {
			$themes[ (string) $theme_id ] = (string) $theme['label'];
		}
		$this->add_control(
			'cokama_tt_theme',
			array(
				'label'   => __( 'Theme', 'cokama-timetables' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'options' => $themes,
				'default' => '',
			)
		);

		$this->add_control(
			'cokama_tt_day',
			array(
				'label'       => __( 'Start on a day', 'cokama-timetables' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'placeholder' => __( 'today or 2026-12-17', 'cokama-timetables' ),
				'description' => __( 'Optional. A date, "today", or a weekday number 1 to 7.', 'cokama-timetables' ),
			)
		);

		$this->add_control(
			'cokama_tt_level',
			array(
				'label'       => __( 'Start on a level', 'cokama-timetables' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'placeholder' => __( 'beginners', 'cokama-timetables' ),
			)
		);

		foreach ( array(
			'filters' => __( 'Filter chips', 'cokama-timetables' ),
			'today'   => __( 'Today button', 'cokama-timetables' ),
		) as $key => $label ) {
			$this->add_control(
				'cokama_tt_' . $key,
				array(
					'label'   => $label,
					'type'    => \Elementor\Controls_Manager::SELECT,
					'options' => array(
						''  => __( 'Use the timetable setting', 'cokama-timetables' ),
						'1' => __( 'On', 'cokama-timetables' ),
						'0' => __( 'Off', 'cokama-timetables' ),
					),
					'default' => '',
				)
			);
		}

		$this->end_controls_section();

		/**
		 * Filter hook for a Pro add-on's extra controls.
		 *
		 * @param Widget $widget This widget.
		 */
		do_action( 'cokama_tt_elementor_controls', $this );
	}

	/**
	 * Output.
	 *
	 * @return void
	 */
	protected function render() {
		$settings = $this->get_settings_for_display();
		$id       = isset( $settings['cokama_tt_id'] ) ? (int) $settings['cokama_tt_id'] : 0;

		if ( $id <= 0 ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<p class="cokama-tt__notice">' . esc_html__( 'Choose a Cokama timetable in the widget settings.', 'cokama-timetables' ) . '</p>';
			}

			return;
		}

		$overrides = array(
			'view'    => isset( $settings['cokama_tt_view'] ) ? (string) $settings['cokama_tt_view'] : '',
			'theme'   => isset( $settings['cokama_tt_theme'] ) ? (string) $settings['cokama_tt_theme'] : '',
			'day'     => isset( $settings['cokama_tt_day'] ) ? (string) $settings['cokama_tt_day'] : '',
			'level'   => isset( $settings['cokama_tt_level'] ) ? (string) $settings['cokama_tt_level'] : '',
			'room'    => isset( $settings['cokama_tt_room'] ) ? (string) $settings['cokama_tt_room'] : '',
			'screen'  => isset( $settings['cokama_tt_screen'] ) ? (string) $settings['cokama_tt_screen'] : '',
			'filters' => isset( $settings['cokama_tt_filters'] ) ? (string) $settings['cokama_tt_filters'] : '',
			'today'   => isset( $settings['cokama_tt_today'] ) ? (string) $settings['cokama_tt_today'] : '',
		);

		/**
		 * Filter the per-placement overrides passed to the renderer.
		 *
		 * @param array<string,mixed> $overrides Overrides.
		 * @param array<string,mixed> $settings  Widget settings.
		 */
		$overrides = (array) apply_filters( 'cokama_tt_elementor_overrides', $overrides, $settings );

		echo wp_kses(
			$this->renderer->render( $id, $overrides ),
			Renderer::allowed_html()
		);
	}
}
