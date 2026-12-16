<?php
/**
 * Admin screens under Cokama Tools > Timetables.
 *
 * @package Cokama\Timetables
 */

namespace Cokama\Timetables\Admin;

use Cokama\Timetables\Frontend\Renderer;
use Cokama\Timetables\Schedule\Schedule;
use Cokama\Timetables\Storage\Activities;
use Cokama\Timetables\Storage\Timetables;
use Cokama\Timetables\Support\Config;
use Cokama\Timetables\Vendor\Cokama\Core\Core;
use Cokama\Timetables\Vendor\Cokama\Import\Theme\Theme;

/**
 * Menu, list, editor, settings and their save handlers.
 */
final class Admin {

	/**
	 * Shared core.
	 *
	 * @var Core
	 */
	private $core;

	/**
	 * Timetables.
	 *
	 * @var Timetables
	 */
	private $timetables;

	/**
	 * Build the admin.
	 *
	 * @param Core       $core       Shared core.
	 * @param Timetables $timetables Timetables.
	 */
	public function __construct( Core $core, Timetables $timetables ) {
		$this->core       = $core;
		$this->timetables = $timetables;
	}

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'admin_menu', array( $this, 'menu' ), 9 );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'admin_post_cokama_tt_save_timetable', array( $this, 'handle_save_timetable' ) );
		add_action( 'admin_post_cokama_tt_save_activity', array( $this, 'handle_save_activity' ) );
		add_action( 'admin_post_cokama_tt_delete_activity', array( $this, 'handle_delete_activity' ) );
		add_action( 'admin_post_cokama_tt_duplicate_activity', array( $this, 'handle_duplicate_activity' ) );
		add_action( 'admin_post_cokama_tt_delete_timetable', array( $this, 'handle_delete_timetable' ) );
		add_action( 'admin_post_cokama_tt_settings', array( $this, 'handle_settings' ) );
		add_action( 'wp_ajax_cokama_tt_reorder', array( $this, 'handle_reorder' ) );
		add_action( 'wp_ajax_cokama_tt_dismiss_pro', array( $this, 'handle_dismiss_pro' ) );
	}

	/**
	 * Add the submenu under Cokama Tools.
	 *
	 * @return void
	 */
	public function menu() {
		$this->core->menu()->add_submenu(
			__( 'Cokama Timetables', 'cokama-timetables' ),
			__( 'Timetables', 'cokama-timetables' ),
			COKAMA_TT_SLUG,
			array( $this, 'render' )
		);
	}

	/**
	 * Screen assets.
	 *
	 * @param string $hook Current screen hook.
	 * @return void
	 */
	public function assets( $hook ) {
		if ( ! $this->core->is_our_screen( $hook ) ) {
			return;
		}

		wp_enqueue_style( 'cokama-tt-admin', COKAMA_TT_URL . 'assets/css/admin.css', array(), COKAMA_TT_VERSION );
		wp_enqueue_script( 'cokama-tt-admin', COKAMA_TT_URL . 'assets/js/admin.js', array( 'wp-i18n' ), COKAMA_TT_VERSION, true );
		wp_set_script_translations( 'cokama-tt-admin', 'cokama-timetables', COKAMA_TT_DIR . 'languages' );
		wp_localize_script(
			'cokama-tt-admin',
			'cokamaTtAdmin',
			array(
				'ajax'   => esc_url_raw( admin_url( 'admin-ajax.php' ) ),
				'nonce'  => wp_create_nonce( 'cokama_tt_reorder' ),
				'themes' => $this->theme_tokens(),
				'i18n'   => array(
					'saved'   => __( 'Order saved.', 'cokama-timetables' ),
					'failed'  => __( 'That did not save. Reload and try again.', 'cokama-timetables' ),
					'copied'  => __( 'Copied', 'cokama-timetables' ),
					'copy'    => __( 'Copy', 'cokama-timetables' ),
					'nothing' => __( 'Add a name and a time to see the preview.', 'cokama-timetables' ),
					'confirm' => __( 'Delete this? This cannot be undone.', 'cokama-timetables' ),
				),
			)
		);
	}

	/**
	 * Localised theme tokens for the live preview.
	 *
	 * @return array<string,array<string,string>>
	 */
	private function theme_tokens() {
		$out = array();
		foreach ( Config::themes() as $id => $theme ) {
			$tokens = array();
			foreach ( Theme::tokens( (string) $id, (string) Theme::DEFAULT_ACCENT ) as $key => $value ) {
				$tokens[ '--cokama-tt-' . $key ] = (string) $value;
			}
			$out[ (string) $id ] = $tokens;
		}

		return $out;
	}

	/**
	 * Route the screen.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! current_user_can( Config::capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to manage timetables.', 'cokama-timetables' ) );
		}

		$action = sanitize_key( $this->query( 'action' ) );

		switch ( $action ) {
			case 'new':
				$this->render_editor( 0 );
				break;
			case 'edit':
				$id = $this->query_id( 'timetable' );
				$this->render_editor( $id );
				break;
			case 'settings':
				$this->render_settings();
				break;
			case 'import':
				/**
				 * Render an add-on import screen in place of the timetable list.
				 *
				 * The add-on is responsible for its own capability and nonce checks.
				 */
				do_action( 'cokama_tt_import_screen' );
				break;
			default:
				$this->render_list();
				break;
		}
	}

	/**
	 * The timetables list.
	 *
	 * @return void
	 */
	private function render_list() {
		$timetables = $this->timetables->all();

		echo '<div class="wrap cokama-tt-wrap">';
		echo '<h1 class="wp-heading-inline">' . esc_html__( 'Timetables', 'cokama-timetables' ) . '</h1> ';
		echo '<a class="page-title-action" href="' . esc_url( $this->url( 'new' ) ) . '">' . esc_html__( 'Add timetable', 'cokama-timetables' ) . '</a> ';
		echo '<a class="page-title-action" href="' . esc_url( $this->url( 'settings' ) ) . '">' . esc_html__( 'Settings', 'cokama-timetables' ) . '</a>';
		/**
		 * Add extra action buttons beside Add timetable and Settings.
		 */
		do_action( 'cokama_tt_list_actions' );
		$this->notice();
		$this->admin_notices_hook();

		if ( empty( $timetables ) ) {
			echo '<div class="cokama-tt-empty">';
			echo '<h2>' . esc_html__( 'No timetables yet', 'cokama-timetables' ) . '</h2>';
			echo '<p>' . esc_html__( 'A timetable is a list of classes or activities, grouped by day. Start with the name and the venue, then add the activities.', 'cokama-timetables' ) . '</p>';
			echo '<p><a class="button button-primary button-hero" href="' . esc_url( $this->url( 'new' ) ) . '">' . esc_html__( 'Add your first timetable', 'cokama-timetables' ) . '</a></p>';
			echo '</div>';
		} else {
			echo '<table class="widefat striped cokama-tt-table">';
			echo '<thead><tr>';
			echo '<th scope="col">' . esc_html__( 'Timetable', 'cokama-timetables' ) . '</th>';
			echo '<th scope="col">' . esc_html__( 'Venue', 'cokama-timetables' ) . '</th>';
			echo '<th scope="col">' . esc_html__( 'Activities', 'cokama-timetables' ) . '</th>';
			echo '<th scope="col">' . esc_html__( 'Shortcode', 'cokama-timetables' ) . '</th>';
			echo '<th scope="col">' . esc_html__( 'Actions', 'cokama-timetables' ) . '</th>';
			echo '</tr></thead><tbody>';

			foreach ( $timetables as $post ) {
				$id        = (int) $post->ID;
				$count     = count( Activities::for_timetable( $id ) );
				$shortcode = '[cokama_timetable id="' . $id . '"]';
				$edit      = $this->url( 'edit', $id );
				$delete    = wp_nonce_url( admin_url( 'admin-post.php?action=cokama_tt_delete_timetable&timetable=' . $id ), 'cokama_tt_delete_timetable_' . $id );

				echo '<tr>';
				echo '<td><strong><a class="row-title" href="' . esc_url( $edit ) . '">' . esc_html( get_the_title( $post ) ) . '</a></strong></td>';
				echo '<td>' . esc_html( $this->timetables->venue( $id ) ) . '</td>';
				echo '<td>' . esc_html( (string) $count ) . '</td>';
				echo '<td><div class="cokama-tt-shortcode"><code>' . esc_html( $shortcode ) . '</code> <button type="button" class="button button-small cokama-tt-copy" data-copy="' . esc_attr( $shortcode ) . '">' . esc_html__( 'Copy', 'cokama-timetables' ) . '</button></div></td>';
				echo '<td><a href="' . esc_url( $edit ) . '">' . esc_html__( 'Edit', 'cokama-timetables' ) . '</a> | <a class="submitdelete cokama-tt-confirm" data-confirm="' . esc_attr__( 'Delete this timetable and all its activities?', 'cokama-timetables' ) . '" href="' . esc_url( $delete ) . '">' . esc_html__( 'Delete', 'cokama-timetables' ) . '</a></td>';
				echo '</tr>';
			}

			echo '</tbody></table>';
		}

		$this->pro_link();
		echo '</div>';
	}

	/**
	 * Add/edit a timetable and manage its activities.
	 *
	 * @param int $id Timetable id, 0 for new.
	 * @return void
	 */
	private function render_editor( $id ) {
		$id   = (int) $id;
		$post = $id > 0 ? $this->timetables->get( $id ) : null;
		if ( $id > 0 && null === $post ) {
			echo '<div class="wrap cokama-tt-wrap"><p>' . esc_html__( 'That timetable could not be found.', 'cokama-timetables' ) . '</p></div>';
			return;
		}

		$settings = null !== $post ? $this->timetables->settings( $id ) : Config::timetable_defaults();
		$warning  = Config::theme_warning( (string) $settings['theme'], (string) $settings['accent'] );
		$venue    = null !== $post ? $this->timetables->venue( $id ) : '';
		$editing  = $this->query_id( 'activity' );
		$activity = $editing > 0 ? Activities::get( $editing ) : null;
		if ( null !== $activity && (int) $activity['timetable_id'] !== $id ) {
			$activity = null;
			$editing  = 0;
		}
		$activities = $id > 0 ? Activities::for_timetable( $id ) : array();

		echo '<div class="wrap cokama-tt-wrap">';
		echo '<h1 class="wp-heading-inline">' . esc_html( null !== $post ? get_the_title( $post ) : __( "What's on?", 'cokama-timetables' ) ) . '</h1> ';
		echo '<a class="page-title-action" href="' . esc_url( $this->url() ) . '">' . esc_html__( 'All timetables', 'cokama-timetables' ) . '</a>';
		$this->notice();
		$this->admin_notices_hook();

		// 1. Name, venue and display settings.
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="cokama-tt-form cokama-tt-details">';
		wp_nonce_field( 'cokama_tt_save_timetable' );
		echo '<input type="hidden" name="action" value="cokama_tt_save_timetable" />';
		echo '<input type="hidden" name="timetable" value="' . esc_attr( (string) $id ) . '" />';
		echo '<h2>' . esc_html__( 'Name and venue', 'cokama-timetables' ) . '</h2>';
		echo '<p><label for="cokama-tt-name">' . esc_html__( 'Timetable name', 'cokama-timetables' ) . '</label><br />';
		echo '<input type="text" id="cokama-tt-name" name="name" class="regular-text" required value="' . esc_attr( null !== $post ? get_the_title( $post ) : '' ) . '" placeholder="' . esc_attr__( 'Community classes', 'cokama-timetables' ) . '" /></p>';
		echo '<p><label for="cokama-tt-venue">' . esc_html__( 'Venue or room', 'cokama-timetables' ) . '</label><br />';
		echo '<input type="text" id="cokama-tt-venue" name="venue" class="regular-text" value="' . esc_attr( $venue ) . '" placeholder="' . esc_attr__( 'Main hall', 'cokama-timetables' ) . '" /></p>';

		echo '<details class="cokama-tt-settings"' . ( null === $post ? '' : '' ) . '>';
		echo '<summary>' . esc_html__( 'Display settings', 'cokama-timetables' ) . '</summary>';
		echo '<div class="cokama-tt-settings__grid">';

		echo '<p><label for="cokama-tt-view">' . esc_html__( 'Default view', 'cokama-timetables' ) . '</label><br />';
		echo '<select id="cokama-tt-view" name="settings[view]">';
		foreach ( Config::views() as $value => $label ) {
			echo '<option value="' . esc_attr( $value ) . '"' . selected( $settings['view'], $value, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select></p>';

		echo '<fieldset class="cokama-tt-themes"><legend>' . esc_html__( 'Theme', 'cokama-timetables' ) . '</legend><div class="cokama-tt-themes__grid">';
		foreach ( Config::themes() as $theme_id => $theme ) {
			echo '<label class="cokama-tt-theme"><input type="radio" name="settings[theme]" value="' . esc_attr( (string) $theme_id ) . '"' . checked( $settings['theme'], (string) $theme_id, false ) . ' /> ';
			echo '<span class="cokama-tt-theme__card" aria-hidden="true"><span class="cokama-tt-theme__dot" style="background:' . esc_attr( (string) $theme['dot'] ) . '"></span></span> ';
			echo '<span class="cokama-tt-theme__label">' . esc_html( (string) $theme['label'] ) . '</span></label>';
		}
		echo '</div></fieldset>';

		echo '<p><label for="cokama-tt-accent">' . esc_html__( 'Accent colour', 'cokama-timetables' ) . '</label><br />';
		echo '<input type="color" id="cokama-tt-accent" name="settings[accent]" value="' . esc_attr( (string) $settings['accent'] ) . '" /></p>';
		echo '<p class="cokama-tt-contrast" data-cokama-contrast' . ( '' === $warning ? ' hidden' : '' ) . '>' . esc_html( $warning ) . '</p>';

		foreach ( array(
			'filters'      => __( 'Show the filter chips', 'cokama-timetables' ),
			'today_button' => __( 'Show the Today button', 'cokama-timetables' ),
			'happening'    => __( 'Highlight what is happening now', 'cokama-timetables' ),
			'show_leader'  => __( 'Show the leader', 'cokama-timetables' ),
			'show_phone'   => __( 'Show the phone link', 'cokama-timetables' ),
			'show_email'   => __( 'Show the email link', 'cokama-timetables' ),
			'show_level'   => __( 'Show the level badge', 'cokama-timetables' ),
			'show_repeat'  => __( 'Show the repeat rule', 'cokama-timetables' ),
			'show_venue'   => __( 'Show the venue line', 'cokama-timetables' ),
		) as $key => $label ) {
			echo '<p class="cokama-tt-check"><label><input type="checkbox" name="settings[' . esc_attr( $key ) . ']" value="1"' . checked( ! empty( $settings[ $key ] ), true, false ) . ' /> ' . esc_html( $label ) . '</label></p>';
		}

		echo '</div>';
		echo '</details>';

		echo '<p><button type="submit" class="button button-primary">' . esc_html( $id > 0 ? __( 'Save timetable', 'cokama-timetables' ) : __( 'Create timetable', 'cokama-timetables' ) ) . '</button>';
		if ( $id > 0 ) {
			echo ' <span class="cokama-tt-muted">' . sprintf(
				/* translators: %s: shortcode. */
				esc_html__( 'Paste %s into a page, a block or the Elementor widget.', 'cokama-timetables' ),
				'<code>[cokama_timetable id="' . (int) $id . '"]</code>'
			) . '</span>';
		}
		echo '</p>';
		echo '</form>';

		if ( $id <= 0 ) {
			echo '</div>';
			return;
		}

		// 2. Activities list.
		echo '<h2 id="cokama-tt-activities">' . esc_html__( 'Activities', 'cokama-timetables' ) . '</h2>';
		if ( empty( $activities ) ) {
			echo '<p class="cokama-tt-muted">' . esc_html__( 'No activities yet. Add the first one below.', 'cokama-timetables' ) . '</p>';
		} else {
			echo '<ol class="cokama-tt-activities" data-timetable="' . esc_attr( (string) $id ) . '">';
			foreach ( $activities as $one ) {
				echo wp_kses( $this->activity_row( $id, $one ), Renderer::allowed_html() );
			}
			echo '</ol>';
			echo '<p class="cokama-tt-muted">' . esc_html__( 'Drag a row by its handle to reorder. The order is used on the page within each day.', 'cokama-timetables' ) . '</p>';
		}

		// 3. Activity form + live preview.
		echo '<div class="cokama-tt-admin__cols">';
		echo '<div class="cokama-tt-admin__main">';
		$this->activity_form( $id, $activity );
		echo '</div>';

		echo '<aside class="cokama-tt-admin__side">';
		echo '<div class="cokama-tt-preview">';
		echo '<div class="cokama-tt-preview__head"><h2>' . esc_html__( 'Live preview', 'cokama-timetables' ) . '</h2>';
		echo '<div class="cokama-tt-preview__toggle" role="group" aria-label="' . esc_attr__( 'Preview size', 'cokama-timetables' ) . '">';
		echo '<button type="button" class="button is-active" data-preview="desktop" aria-pressed="true">' . esc_html__( 'Desktop', 'cokama-timetables' ) . '</button> ';
		echo '<button type="button" class="button" data-preview="phone" aria-pressed="false">' . esc_html__( 'Phone', 'cokama-timetables' ) . '</button>';
		echo '</div></div>';
		echo '<div class="cokama-tt-preview__frame is-desktop" id="cokama-tt-preview-frame">';
		echo '<p class="cokama-tt-muted" data-cokama-preview-empty>' . esc_html__( 'Add a name and a time to see the preview.', 'cokama-timetables' ) . '</p>';
		echo '<div data-cokama-preview-body></div>';
		echo '</div>';
		echo '</div>';

		echo '<div class="cokama-tt-serve">';
		echo '<h2>' . esc_html__( 'On the page', 'cokama-timetables' ) . '</h2>';
		$shortcode = '[cokama_timetable id="' . $id . '"]';
		echo '<p><code>' . esc_html( $shortcode ) . '</code> <button type="button" class="button button-small cokama-tt-copy" data-copy="' . esc_attr( $shortcode ) . '">' . esc_html__( 'Copy', 'cokama-timetables' ) . '</button></p>';
		echo '<p class="cokama-tt-muted">' . esc_html__( 'Or add the Cokama Timetable block or Elementor widget and pick this timetable.', 'cokama-timetables' ) . '</p>';
		echo '</div>';

		$this->pro_link();
		echo '</aside>';
		echo '</div>';

		echo '</div>';
	}

	/**
	 * One activity row in the list.
	 *
	 * @param int                 $timetable_id Timetable id.
	 * @param array<string,mixed> $activity     Activity.
	 * @return string
	 */
	private function activity_row( $timetable_id, array $activity ) {
		$id    = (int) $activity['id'];
		$days  = array();
		$times = array();
		$names = Config::weekdays();
		$first = null;

		foreach ( $activity['sessions'] as $session ) {
			if ( null === $first ) {
				$first = $session;
			}
			foreach ( $session['days'] as $day ) {
				$days[ (int) $day ] = isset( $names[ (int) $day ] ) ? $names[ (int) $day ] : '';
			}
			$times[] = Schedule::time_label( $session['start'] ) . ' to ' . Schedule::time_label( $session['end'] );
		}

		$days = array_filter( $days );
		ksort( $days );

		$repeat = null !== $first ? Schedule::label( $first ) : '';
		$edit   = $this->url( 'edit', $timetable_id ) . '&activity=' . $id;
		$delete = wp_nonce_url( admin_url( 'admin-post.php?action=cokama_tt_delete_activity&timetable=' . (int) $timetable_id . '&activity=' . $id ), 'cokama_tt_activity_' . $id );
		$dup    = wp_nonce_url( admin_url( 'admin-post.php?action=cokama_tt_duplicate_activity&timetable=' . (int) $timetable_id . '&activity=' . $id ), 'cokama_tt_activity_' . $id );

		$html  = '<li class="cokama-tt-activity" draggable="true" data-id="' . esc_attr( (string) $id ) . '">';
		$html .= '<span class="cokama-tt-activity__handle" aria-hidden="true" title="' . esc_attr__( 'Drag to reorder', 'cokama-timetables' ) . '">&#8942;&#8942;</span>';
		$html .= '<div class="cokama-tt-activity__main">';
		$html .= '<strong>' . esc_html( (string) $activity['name'] ) . '</strong>';
		if ( ! empty( $activity['level'] ) ) {
			$html .= ' <span class="cokama-tt-badge">' . esc_html( (string) $activity['level'] ) . '</span>';
		}
		$html .= '<span class="cokama-tt-activity__meta">' . esc_html( implode( ', ', $days ) ) . ' &middot; ' . esc_html( implode( ', ', $times ) ) . '</span>';
		if ( '' !== $repeat ) {
			$html .= '<span class="cokama-tt-activity__repeat">' . esc_html( $repeat ) . '</span>';
		}
		/**
		 * Extra meta line inside one activity row on the timetable edit screen.
		 *
		 * @param string              $extra        Extra HTML, empty by default.
		 * @param array<string,mixed> $activity     Activity.
		 * @param int                 $timetable_id Timetable id.
		 */
		$extra = apply_filters( 'cokama_tt_activity_row_extra', '', $activity, $timetable_id );
		if ( is_string( $extra ) && '' !== $extra ) {
			$html .= $extra;
		}
		$html .= '</div>';
		$html .= '<div class="cokama-tt-activity__actions">';
		$html .= '<a class="button button-small" href="' . esc_url( $edit ) . '">' . esc_html__( 'Edit', 'cokama-timetables' ) . '</a> ';
		$html .= '<a class="button button-small" href="' . esc_url( $dup ) . '">' . esc_html__( 'Duplicate', 'cokama-timetables' ) . '</a> ';
		$html .= '<a class="button button-small button-link-delete cokama-tt-confirm" data-confirm="' . esc_attr__( 'Delete this activity?', 'cokama-timetables' ) . '" href="' . esc_url( $delete ) . '">' . esc_html__( 'Delete', 'cokama-timetables' ) . '</a>';
		$html .= '</div>';
		$html .= '</li>';

		return $html;
	}

	/**
	 * The activity form, with one block per session and an "Add another
	 * session" button.
	 *
	 * @param int                      $timetable_id Timetable id.
	 * @param array<string,mixed>|null $activity     Activity being edited.
	 * @return void
	 */
	private function activity_form( $timetable_id, $activity ) {
		$id       = null !== $activity ? (int) $activity['id'] : 0;
		$sessions = null !== $activity && ! empty( $activity['sessions'] ) ? $activity['sessions'] : array( Schedule::blank() );
		$values   = null !== $activity ? $activity : array(
			'name'        => '',
			'leader'      => '',
			'phone'       => '',
			'email'       => '',
			'level'       => '',
			'category'    => '',
			'description' => '',
		);
		$cancel   = $this->url( 'edit', $timetable_id );

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="cokama-tt-form cokama-tt-activity-form" id="cokama-tt-activity-form">';
		wp_nonce_field( 'cokama_tt_save_activity' );
		echo '<input type="hidden" name="action" value="cokama_tt_save_activity" />';
		echo '<input type="hidden" name="timetable" value="' . esc_attr( (string) $timetable_id ) . '" />';
		echo '<input type="hidden" name="activity" value="' . esc_attr( (string) $id ) . '" />';

		echo '<h2>' . esc_html( $id > 0 ? __( 'Edit activity', 'cokama-timetables' ) : __( 'Add an activity', 'cokama-timetables' ) ) . '</h2>';
		echo '<p class="cokama-tt-muted">' . esc_html__( 'A name and at least one session with a start and end time are required.', 'cokama-timetables' ) . '</p>';

		echo '<p><label for="cokama-tt-activity-name">' . esc_html__( 'Activity name', 'cokama-timetables' ) . '</label><br />';
		echo '<input type="text" id="cokama-tt-activity-name" name="name" class="regular-text" required value="' . esc_attr( (string) $values['name'] ) . '" data-preview-name /></p>';

		echo '<div class="cokama-tt-sessions" data-sessions>';
		foreach ( $sessions as $index => $session ) {
			$this->session_fields( (int) $index, $session );
		}
		echo '</div>';

		echo '<p><button type="button" class="button" data-add-session>' . esc_html__( 'Add another session', 'cokama-timetables' ) . '</button></p>';

		echo '<h3>' . esc_html__( 'Contact and details', 'cokama-timetables' ) . '</h3>';
		echo '<div class="cokama-tt-times">';
		echo '<p><label for="cokama-tt-leader">' . esc_html__( 'Leader', 'cokama-timetables' ) . '</label><br />';
		echo '<input type="text" id="cokama-tt-leader" name="leader" value="' . esc_attr( (string) $values['leader'] ) . '" data-preview-leader /></p>';
		echo '<p><label for="cokama-tt-level">' . esc_html__( 'Level', 'cokama-timetables' ) . '</label><br />';
		echo '<input type="text" id="cokama-tt-level" name="level" value="' . esc_attr( (string) $values['level'] ) . '" placeholder="' . esc_attr__( 'All welcome', 'cokama-timetables' ) . '" data-preview-level /></p>';
		echo '</div>';
		echo '<div class="cokama-tt-times">';
		echo '<p><label for="cokama-tt-phone">' . esc_html__( 'Phone', 'cokama-timetables' ) . '</label><br />';
		echo '<input type="tel" id="cokama-tt-phone" name="phone" value="' . esc_attr( (string) $values['phone'] ) . '" data-preview-phone /></p>';
		echo '<p><label for="cokama-tt-email">' . esc_html__( 'Email', 'cokama-timetables' ) . '</label><br />';
		echo '<input type="email" id="cokama-tt-email" name="email" value="' . esc_attr( (string) $values['email'] ) . '" /></p>';
		echo '</div>';
		echo '<p><label for="cokama-tt-category">' . esc_html__( 'Category', 'cokama-timetables' ) . '</label><br />';
		echo '<input type="text" id="cokama-tt-category" name="category" value="' . esc_attr( (string) $values['category'] ) . '" /></p>';
		echo '<p><label for="cokama-tt-description">' . esc_html__( 'Description (behind More info)', 'cokama-timetables' ) . '</label><br />';
		echo '<textarea id="cokama-tt-description" name="description" rows="3" class="large-text" data-preview-description>' . esc_textarea( (string) $values['description'] ) . '</textarea></p>';

		/**
		 * Add fields to the activity form, such as a Pro room picker.
		 *
		 * @param int                      $timetable_id Timetable id.
		 * @param array<string,mixed>|null $activity     Activity being edited, or null for a new one.
		 */
		do_action( 'cokama_tt_activity_form_fields', $timetable_id, $activity );

		echo '<p class="cokama-tt-form-actions">';
		echo '<button type="submit" class="button button-primary">' . esc_html( $id > 0 ? __( 'Save activity', 'cokama-timetables' ) : __( 'Add activity', 'cokama-timetables' ) ) . '</button>';
		if ( $id > 0 ) {
			echo ' <a class="button" href="' . esc_url( $cancel ) . '">' . esc_html__( 'Cancel', 'cokama-timetables' ) . '</a>';
		}
		echo '</p>';

		echo '</form>';
	}

	/**
	 * One session block inside the activity form.
	 *
	 * @param int                 $index   Zero-based index.
	 * @param array<string,mixed> $session Session.
	 * @return void
	 */
	private function session_fields( $index, array $session ) {
		$name   = 'sessions[' . (int) $index . ']';
		$repeat = isset( $session['repeat'] ) ? (string) $session['repeat'] : Schedule::WEEKLY;
		$anchor = isset( $session['anchor'] ) ? (string) $session['anchor'] : '';
		$date   = isset( $session['date'] ) ? (string) $session['date'] : '';
		$nth    = isset( $session['nth'] ) ? (string) $session['nth'] : '1';
		$from   = isset( $session['from'] ) ? (string) $session['from'] : '';
		$to     = isset( $session['to'] ) ? (string) $session['to'] : '';
		$unique = 'cokama-tt-session-' . (int) $index;

		echo '<fieldset class="cokama-tt-session" data-session>';
		echo '<legend>' . esc_html__( 'Session', 'cokama-timetables' ) . ' <span class="cokama-tt-session__num">' . esc_html( (string) ( $index + 1 ) ) . '</span></legend>';

		echo '<div class="cokama-tt-fieldset"><span class="cokama-tt-label" id="' . esc_attr( $unique . '-days' ) . '">' . esc_html__( 'Days', 'cokama-timetables' ) . '</span>';
		echo '<fieldset class="cokama-tt-days" aria-labelledby="' . esc_attr( $unique . '-days' ) . '">';
		echo '<legend class="screen-reader-text">' . esc_html__( 'Days', 'cokama-timetables' ) . '</legend>';
		foreach ( Config::weekdays() as $number => $label ) {
			echo '<label class="cokama-tt-day"><input type="checkbox" name="' . esc_attr( $name . '[days][]' ) . '" value="' . esc_attr( (string) $number ) . '"' . ( in_array( (int) $number, array_map( 'intval', (array) $session['days'] ), true ) ? ' checked' : '' ) . ' /> <span>' . esc_html( $label ) . '</span></label>';
		}
		echo '</fieldset></div>';

		echo '<div class="cokama-tt-times">';
		echo '<p><label>' . esc_html__( 'Repeat', 'cokama-timetables' ) . '<br />';
		echo '<select name="' . esc_attr( $name . '[repeat]' ) . '" data-session-repeat>';
		foreach ( Schedule::repeats() as $value => $label ) {
			echo '<option value="' . esc_attr( $value ) . '"' . selected( $repeat, $value, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select></label></p>';
		echo '<p><label>' . esc_html__( 'Starts', 'cokama-timetables' ) . '<br />';
		echo '<input type="time" name="' . esc_attr( $name . '[start]' ) . '" step="300" required value="' . esc_attr( (string) $session['start'] ) . '" data-preview-start /></label></p>';
		echo '<p><label>' . esc_html__( 'Ends', 'cokama-timetables' ) . '<br />';
		echo '<input type="time" name="' . esc_attr( $name . '[end]' ) . '" step="300" required value="' . esc_attr( (string) $session['end'] ) . '" data-preview-end /></label></p>';
		echo '</div>';

		echo '<div class="cokama-tt-repeat-fields" data-repeat-for="fortnight">';
		echo '<p><label>' . esc_html__( 'A date in a week it runs', 'cokama-timetables' ) . '<br />';
		echo '<input type="date" name="' . esc_attr( $name . '[anchor]' ) . '" value="' . esc_attr( $anchor ) . '" /></label></p>';
		echo '<p class="description">' . esc_html__( 'It runs that week, then every second week after it.', 'cokama-timetables' ) . '</p>';
		echo '</div>';

		echo '<div class="cokama-tt-repeat-fields" data-repeat-for="monthly_nth">';
		echo '<p><label>' . esc_html__( 'Which one', 'cokama-timetables' ) . '<br />';
		echo '<select name="' . esc_attr( $name . '[nth]' ) . '">';
		foreach ( array(
			'1'    => __( '1st', 'cokama-timetables' ),
			'2'    => __( '2nd', 'cokama-timetables' ),
			'3'    => __( '3rd', 'cokama-timetables' ),
			'4'    => __( '4th', 'cokama-timetables' ),
			'last' => __( 'Last', 'cokama-timetables' ),
		) as $value => $label ) {
			echo '<option value="' . esc_attr( $value ) . '"' . selected( $nth, $value, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select> ' . esc_html__( 'weekday of the month', 'cokama-timetables' ) . '</label></p>';
		echo '</div>';

		echo '<div class="cokama-tt-repeat-fields" data-repeat-for="once">';
		echo '<p><label>' . esc_html__( 'The date', 'cokama-timetables' ) . '<br />';
		echo '<input type="date" name="' . esc_attr( $name . '[date]' ) . '" value="' . esc_attr( $date ) . '" /></label></p>';
		echo '</div>';

		echo '<div class="cokama-tt-times">';
		echo '<p><label>' . esc_html__( 'First date (optional)', 'cokama-timetables' ) . '<br />';
		echo '<input type="date" name="' . esc_attr( $name . '[from]' ) . '" value="' . esc_attr( $from ) . '" /></label></p>';
		echo '<p><label>' . esc_html__( 'Last date (optional)', 'cokama-timetables' ) . '<br />';
		echo '<input type="date" name="' . esc_attr( $name . '[to]' ) . '" value="' . esc_attr( $to ) . '" /></label></p>';
		echo '</div>';

		echo '<p><button type="button" class="button-link cokama-tt-remove-session" data-remove-session>' . esc_html__( 'Remove this session', 'cokama-timetables' ) . '</button></p>';
		echo '</fieldset>';
	}

	/**
	 * Settings screen.
	 *
	 * @return void
	 */
	private function render_settings() {
		echo '<div class="wrap cokama-tt-wrap">';
		echo '<h1>' . esc_html__( 'Timetable settings', 'cokama-timetables' ) . '</h1>';
		echo '<a class="page-title-action" href="' . esc_url( $this->url() ) . '">' . esc_html__( 'All timetables', 'cokama-timetables' ) . '</a>';
		$this->notice();
		$this->admin_notices_hook();

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="cokama-tt-form">';
		wp_nonce_field( 'cokama_tt_settings' );
		echo '<input type="hidden" name="action" value="cokama_tt_settings" />';

		echo '<p><label for="cokama-tt-default-view">' . esc_html__( 'Default view', 'cokama-timetables' ) . '</label><br />';
		echo '<select id="cokama-tt-default-view" name="default_view">';
		foreach ( Config::views() as $value => $label ) {
			echo '<option value="' . esc_attr( $value ) . '"' . selected( (string) Config::get( 'default_view', 'list' ), $value, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select></p>';

		echo '<fieldset class="cokama-tt-themes"><legend>' . esc_html__( 'Default theme for new timetables', 'cokama-timetables' ) . '</legend><div class="cokama-tt-themes__grid">';
		foreach ( Config::themes() as $theme_id => $theme ) {
			echo '<label class="cokama-tt-theme"><input type="radio" name="default_theme" value="' . esc_attr( (string) $theme_id ) . '"' . checked( (string) Config::get( 'default_theme', 'clean' ), (string) $theme_id, false ) . ' /> ';
			echo '<span class="cokama-tt-theme__card" aria-hidden="true"><span class="cokama-tt-theme__dot" style="background:' . esc_attr( (string) $theme['dot'] ) . '"></span></span> ';
			echo '<span class="cokama-tt-theme__label">' . esc_html( (string) $theme['label'] ) . '</span></label>';
		}
		echo '</div></fieldset>';

		echo '<p><label for="cokama-tt-week">' . esc_html__( 'Week starts on', 'cokama-timetables' ) . '</label><br />';
		echo '<select id="cokama-tt-week" name="week_starts">';
		foreach ( array(
			1 => __( 'Monday', 'cokama-timetables' ),
			7 => __( 'Sunday', 'cokama-timetables' ),
		) as $value => $label ) {
			echo '<option value="' . esc_attr( (string) $value ) . '"' . selected( (int) Config::get( 'week_starts', 1 ), $value, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select></p>';

		echo '<p class="cokama-tt-check"><label><input type="checkbox" name="remove_on_uninstall" value="1"' . checked( (bool) Config::get( 'remove_on_uninstall', false ), true, false ) . ' /> ' . esc_html__( 'Remove all timetable data when the plugin is uninstalled', 'cokama-timetables' ) . '</label></p>';
		echo '<p class="description">' . esc_html__( 'Leave this off to keep your timetables if you uninstall the plugin.', 'cokama-timetables' ) . '</p>';

		echo '<p><button type="submit" class="button button-primary">' . esc_html__( 'Save settings', 'cokama-timetables' ) . '</button></p>';
		echo '</form>';
		echo '</div>';
	}

	/**
	 * Save the timetable name, venue and settings.
	 *
	 * @return void
	 */
	public function handle_save_timetable() {
		$this->authorise();
		check_admin_referer( 'cokama_tt_save_timetable' );

		$id    = isset( $_POST['timetable'] ) ? (int) $_POST['timetable'] : 0;
		$name  = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['name'] ) ) : '';
		$venue = isset( $_POST['venue'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['venue'] ) ) : '';

		if ( '' === $name ) {
			$this->redirect( $id > 0 ? $this->url( 'edit', $id ) : $this->url( 'new' ), 'missing_name' );
		}

		$settings = array();
		if ( isset( $_POST['settings'] ) && is_array( $_POST['settings'] ) ) {
			$settings = $this->posted_settings( $this->posted_array( 'settings' ) );
		}

		if ( $id > 0 ) {
			$this->timetables->update( $id, $name, $venue, $settings );
			/** This action fires after a timetable is created or updated. */
			do_action( 'cokama_tt_timetable_saved', $id );
			$this->redirect( $this->url( 'edit', $id ), 'saved' );
		}

		$new = $this->timetables->create( $name, $venue, $settings );
		if ( ! $new ) {
			$this->redirect( $this->url( 'new' ), 'save_failed' );
		}

		/** This action fires after a timetable is created or updated. */
		do_action( 'cokama_tt_timetable_saved', (int) $new );
		$this->redirect( $this->url( 'edit', (int) $new ), 'saved' );
	}

	/**
	 * Save an activity.
	 *
	 * @return void
	 */
	public function handle_save_activity() {
		$this->authorise();
		check_admin_referer( 'cokama_tt_save_activity' );

		$timetable_id = isset( $_POST['timetable'] ) ? (int) $_POST['timetable'] : 0;
		$activity_id  = isset( $_POST['activity'] ) ? (int) $_POST['activity'] : 0;
		$back         = $this->url( 'edit', $timetable_id );

		if ( $timetable_id <= 0 || null === $this->timetables->get( $timetable_id ) ) {
			$this->redirect( $this->url(), 'missing_timetable' );
		}

		$name = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['name'] ) ) : '';
		if ( '' === $name ) {
			$this->redirect( $back, 'missing_name' );
		}

		$raw_sessions = $this->posted_array( 'sessions' );
		$sessions     = array();

		foreach ( $raw_sessions as $one ) {
			if ( ! is_array( $one ) ) {
				continue;
			}

			$days = isset( $one['days'] ) && is_array( $one['days'] ) ? array_map( 'intval', $one['days'] ) : array();
			$days = array_values( array_filter( $days ) );
			if ( empty( $days ) ) {
				$this->redirect( $back, 'missing_day' );
			}

			$start = isset( $one['start'] ) ? Schedule::time( sanitize_text_field( (string) $one['start'] ) ) : '';
			$end   = isset( $one['end'] ) ? Schedule::time( sanitize_text_field( (string) $one['end'] ) ) : '';
			if ( '' === $start || '' === $end ) {
				$this->redirect( $back, 'invalid_time' );
			}

			$sessions[] = array(
				'days'   => $days,
				'repeat' => isset( $one['repeat'] ) ? sanitize_key( (string) $one['repeat'] ) : '',
				'start'  => $start,
				'end'    => $end,
				'anchor' => isset( $one['anchor'] ) ? sanitize_text_field( (string) $one['anchor'] ) : '',
				'nth'    => isset( $one['nth'] ) ? sanitize_text_field( (string) $one['nth'] ) : '1',
				'date'   => isset( $one['date'] ) ? sanitize_text_field( (string) $one['date'] ) : '',
				'from'   => isset( $one['from'] ) ? sanitize_text_field( (string) $one['from'] ) : '',
				'to'     => isset( $one['to'] ) ? sanitize_text_field( (string) $one['to'] ) : '',
			);
		}

		$clean = Schedule::sanitise_all( $sessions );
		if ( empty( $clean ) ) {
			$this->redirect( $back, 'invalid_time' );
		}

		$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( (string) $_POST['email'] ) ) : '';
		$phone = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['phone'] ) ) : '';

		$data = array(
			'name'        => $name,
			'leader'      => isset( $_POST['leader'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['leader'] ) ) : '',
			'phone'       => $phone,
			'email'       => $email,
			'level'       => isset( $_POST['level'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['level'] ) ) : '',
			'category'    => isset( $_POST['category'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['category'] ) ) : '',
			'description' => isset( $_POST['description'] ) ? wp_kses_post( wp_unslash( (string) $_POST['description'] ) ) : '',
			'sessions'    => $clean,
		);

		$saved = Activities::save( $timetable_id, $data, $activity_id );
		if ( ! $saved ) {
			$this->redirect( $back, 'save_failed' );
		}

		/**
		 * Fires after an activity is saved.
		 *
		 * @param int $saved        Activity id.
		 * @param int $timetable_id Timetable id.
		 * @param int $activity_id  Existing activity id, or 0 for a new activity.
		 */
		do_action( 'cokama_tt_activity_saved', (int) $saved, $timetable_id, $activity_id );

		$warning = '';
		if ( '' !== $phone && ! preg_match( '/^[0-9 )(+.-]{6,}$/', $phone ) ) {
			$warning = 'phone_warning';
		} elseif ( '' !== $email && ! is_email( $email ) ) {
			$warning = 'email_warning';
		}

		$this->redirect( $back . '#cokama-tt-activities', '' !== $warning ? $warning : 'saved' );
	}

	/**
	 * Delete an activity.
	 *
	 * @return void
	 */
	public function handle_delete_activity() {
		$activity_id  = $this->query_id( 'activity' );
		$timetable_id = $this->query_id( 'timetable' );
		$this->authorise();
		check_admin_referer( 'cokama_tt_activity_' . $activity_id );

		$activity = Activities::get( $activity_id );
		if ( null !== $activity && (int) $activity['timetable_id'] === $timetable_id ) {
			Activities::delete( $activity_id );
			/**
			 * Fires after an activity is deleted.
			 *
			 * @param int $activity_id  Activity id.
			 * @param int $timetable_id Timetable id.
			 */
			do_action( 'cokama_tt_activity_deleted', $activity_id, $timetable_id );
		}

		$this->redirect( $this->url( 'edit', $timetable_id ), 'deleted' );
	}

	/**
	 * Duplicate an activity.
	 *
	 * @return void
	 */
	public function handle_duplicate_activity() {
		$activity_id  = $this->query_id( 'activity' );
		$timetable_id = $this->query_id( 'timetable' );
		$this->authorise();
		check_admin_referer( 'cokama_tt_activity_' . $activity_id );

		$activity = Activities::get( $activity_id );
		if ( null !== $activity && (int) $activity['timetable_id'] === $timetable_id ) {
			$new_id = Activities::duplicate( $activity_id );
			/**
			 * Fires after an activity is duplicated.
			 *
			 * @param int|false $new_id      New activity id, or false.
			 * @param int       $activity_id Source activity id.
			 * @param int       $timetable_id Timetable id.
			 */
			do_action( 'cokama_tt_activity_duplicated', $new_id, $activity_id, $timetable_id );
		}

		$this->redirect( $this->url( 'edit', $timetable_id ), 'duplicated' );
	}

	/**
	 * Delete a timetable.
	 *
	 * @return void
	 */
	public function handle_delete_timetable() {
		$id = $this->query_id( 'timetable' );
		$this->authorise();
		check_admin_referer( 'cokama_tt_delete_timetable_' . $id );

		if ( $id > 0 ) {
			$this->timetables->delete( $id );
			/**
			 * Fires after a timetable and its activities are deleted.
			 *
			 * @param int $id Timetable id.
			 */
			do_action( 'cokama_tt_timetable_deleted', $id );
		}

		$this->redirect( $this->url(), 'deleted' );
	}

	/**
	 * Save settings.
	 *
	 * @return void
	 */
	public function handle_settings() {
		$this->authorise();
		check_admin_referer( 'cokama_tt_settings' );

		$view  = isset( $_POST['default_view'] ) ? sanitize_key( wp_unslash( (string) $_POST['default_view'] ) ) : 'list';
		$week  = isset( $_POST['week_starts'] ) ? (int) $_POST['week_starts'] : 1;
		$theme = isset( $_POST['default_theme'] ) ? sanitize_key( wp_unslash( (string) $_POST['default_theme'] ) ) : 'clean';

		Config::update(
			array(
				'default_view'        => array_key_exists( $view, Config::views() ) ? $view : 'list',
				'default_theme'       => Config::theme_id( $theme ),
				'week_starts'         => 7 === $week ? 7 : 1,
				'remove_on_uninstall' => ! empty( $_POST['remove_on_uninstall'] ),
			)
		);

		$this->redirect( $this->url( 'settings' ), 'saved' );
	}

	/**
	 * Save a new order from the drag handle.
	 *
	 * @return void
	 */
	public function handle_reorder() {
		if ( ! current_user_can( Config::capability() ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to do that.', 'cokama-timetables' ) ), 403 );
		}

		check_ajax_referer( 'cokama_tt_reorder', 'nonce' );

		$timetable_id = isset( $_POST['timetable'] ) ? (int) $_POST['timetable'] : 0;
		$ids          = array_map( 'absint', $this->posted_array( 'ids' ) );

		if ( $timetable_id <= 0 || null === $this->timetables->get( $timetable_id ) ) {
			wp_send_json_error( array( 'message' => __( 'That timetable could not be found.', 'cokama-timetables' ) ), 404 );
		}

		Activities::reorder( $timetable_id, $ids );
		wp_send_json_success( array( 'message' => __( 'Order saved.', 'cokama-timetables' ) ) );
	}

	/**
	 * Hide the Pro line.
	 *
	 * @return void
	 */
	public function handle_dismiss_pro() {
		if ( ! current_user_can( Config::capability() ) ) {
			wp_send_json_error( array(), 403 );
		}

		check_ajax_referer( 'cokama_tt_dismiss_pro', 'nonce' );
		update_user_meta( get_current_user_id(), 'cokama_tt_pro_dismissed', 1 );
		wp_send_json_success();
	}

	/**
	 * Capability check for a write. Each handler follows this with its own
	 * check_admin_referer() call so the nonce check sits in the handler.
	 *
	 * @return void
	 */
	private function authorise() {
		if ( ! current_user_can( Config::capability() ) ) {
			wp_die( esc_html__( 'You do not have permission to manage timetables.', 'cokama-timetables' ), 403 );
		}
	}

	/**
	 * Read the display settings from the request.
	 *
	 * @param array<string,mixed> $raw Raw settings.
	 * @return array<string,mixed>
	 */
	private function posted_settings( array $raw ) {
		$clean = array();
		foreach ( array( 'view', 'accent', 'theme' ) as $key ) {
			$clean[ $key ] = isset( $raw[ $key ] ) ? sanitize_text_field( (string) $raw[ $key ] ) : '';
		}
		foreach ( array( 'filters', 'today_button', 'happening', 'show_leader', 'show_phone', 'show_email', 'show_level', 'show_repeat', 'show_venue' ) as $key ) {
			$clean[ $key ] = ! empty( $raw[ $key ] );
		}

		return Timetables::sanitise_settings( $clean );
	}

	/**
	 * A sanitised string from the query string.
	 *
	 * @param string $key Key.
	 * @return string
	 */
	private function query( $key ) {
		$value = filter_input( INPUT_GET, (string) $key, FILTER_DEFAULT );

		return is_string( $value ) ? sanitize_text_field( wp_unslash( $value ) ) : '';
	}

	/**
	 * A non-negative integer from the query string.
	 *
	 * @param string $key Key.
	 * @return int
	 */
	private function query_id( $key ) {
		$value = filter_input( INPUT_GET, (string) $key, FILTER_VALIDATE_INT );

		return false === $value ? 0 : max( 0, (int) $value );
	}

	/**
	 * An array from the POST body. Each caller sanitises every field it reads.
	 *
	 * @param string $key Key.
	 * @return array<mixed>
	 */
	private function posted_array( $key ) {
		$value = filter_input( INPUT_POST, (string) $key, FILTER_DEFAULT, FILTER_REQUIRE_ARRAY );

		return is_array( $value ) ? wp_unslash( $value ) : array();
	}

	/**
	 * Redirect back with a notice code.
	 *
	 * @param string $url  Destination.
	 * @param string $code Notice code.
	 * @return void
	 */
	private function redirect( $url, $code ) {
		$url = add_query_arg( 'cokama_tt_notice', $code, $url );
		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * Show a notice for the current request.
	 *
	 * @return void
	 */
	private function notice() {
		$code = sanitize_key( $this->query( 'cokama_tt_notice' ) );
		if ( '' === $code ) {
			return;
		}

		$messages = array(
			'saved'             => array( 'success', __( 'Saved.', 'cokama-timetables' ) ),
			'deleted'           => array( 'success', __( 'Deleted.', 'cokama-timetables' ) ),
			'duplicated'        => array( 'success', __( 'Duplicated.', 'cokama-timetables' ) ),
			'missing_name'      => array( 'error', __( 'Give the timetable or activity a name.', 'cokama-timetables' ) ),
			'missing_timetable' => array( 'error', __( 'That timetable could not be found.', 'cokama-timetables' ) ),
			'missing_day'       => array( 'error', __( 'Choose at least one day for each session.', 'cokama-timetables' ) ),
			'invalid_time'      => array( 'error', __( 'The end time must be after the start time.', 'cokama-timetables' ) ),
			'save_failed'       => array( 'error', __( 'That did not save. Check the fields and try again.', 'cokama-timetables' ) ),
			'phone_warning'     => array( 'warning', __( 'Saved. The phone number has unusual characters, so check it.', 'cokama-timetables' ) ),
			'email_warning'     => array( 'warning', __( 'Saved, but that email address did not look valid.', 'cokama-timetables' ) ),
		);

		if ( ! isset( $messages[ $code ] ) ) {
			return;
		}

		$role = 'error' === $messages[ $code ][0] ? 'alert' : 'status';

		echo '<div class="notice notice-' . esc_attr( $messages[ $code ][0] ) . ' is-dismissible" role="' . esc_attr( $role ) . '"><p>' . esc_html( $messages[ $code ][1] ) . '</p></div>';
	}

	/**
	 * Let add-ons print notices on the plugin's own screens.
	 *
	 * @return void
	 */
	private function admin_notices_hook() {
		/** This action fires inside the Timetables admin screens after the built-in notice. */
		do_action( 'cokama_tt_admin_notices' );
	}

	/**
	 * The one Pro line.
	 *
	 * @return void
	 */
	private function pro_link() {
		if ( get_user_meta( get_current_user_id(), 'cokama_tt_pro_dismissed', true ) ) {
			return;
		}

		echo '<p class="cokama-tt-pro">';
		echo '<a href="' . esc_url( 'https://cokama.com/plugins/cokama-timetables/?utm_source=wp-plugin&utm_medium=link&utm_campaign=tt-free' ) . '" target="_blank" rel="noopener noreferrer">';
		echo esc_html__( 'Want several rooms, a week grid and clash warnings? Cokama All Access: every Cokama Pro plugin, $10/year + VAT, 30-day money-back', 'cokama-timetables' );
		echo '</a> ';
		echo '<button type="button" class="button-link cokama-tt-dismiss-pro" data-nonce="' . esc_attr( wp_create_nonce( 'cokama_tt_dismiss_pro' ) ) . '">' . esc_html__( 'Dismiss', 'cokama-timetables' ) . '</button>';
		echo '</p>';
	}

	/**
	 * Admin URL for a screen.
	 *
	 * @param string $action Action.
	 * @param int    $id     Timetable id.
	 * @return string
	 */
	private function url( $action = '', $id = 0 ) {
		$url = admin_url( 'admin.php?page=' . COKAMA_TT_SLUG );
		if ( '' !== $action ) {
			$url = add_query_arg( 'action', $action, $url );
		}
		if ( $id > 0 ) {
			$url = add_query_arg( 'timetable', (int) $id, $url );
		}

		return $url;
	}
}
