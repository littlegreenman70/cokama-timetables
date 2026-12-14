<?php
/**
 * Front-end rendering: the shortcode, the block and the Elementor widget all
 * come through here, so there is one set of markup and one set of rules.
 *
 * @package Cokama\Timetables
 */

namespace Cokama\Timetables\Frontend;

use Cokama\Timetables\Schedule\Schedule;
use Cokama\Timetables\Storage\Activities;
use Cokama\Timetables\Storage\Timetables;
use Cokama\Timetables\Support\Config;
use Cokama\Timetables\Vendor\Cokama\Import\Theme\Theme;

/**
 * Render one timetable.
 */
final class Renderer {

	/**
	 * Timetable repository.
	 *
	 * @var Timetables
	 */
	private $timetables;

	/**
	 * Days shown from today.
	 */
	const WINDOW = 7;

	/**
	 * Build the renderer.
	 *
	 * @param Timetables $timetables Timetable repository.
	 */
	public function __construct( Timetables $timetables ) {
		$this->timetables = $timetables;
	}

	/**
	 * Shortcode callback.
	 *
	 * @param array<string,mixed> $atts Shortcode attributes.
	 * @return string
	 */
	public function shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'id'      => 0,
				'view'    => '',
				'day'     => '',
				'level'   => '',
				'room'    => '',
				'screen'  => '',
				'filters' => '',
				'today'   => '',
				'theme'   => '',
			),
			$atts,
			'cokama_timetable'
		);

		$id = (int) $atts['id'];
		if ( $id <= 0 ) {
			return '';
		}

		return $this->render(
			$id,
			array(
				'view'    => $atts['view'],
				'day'     => $atts['day'],
				'level'   => $atts['level'],
				'room'    => $atts['room'],
				'screen'  => $atts['screen'],
				'filters' => $atts['filters'],
				'today'   => $atts['today'],
				'theme'   => $atts['theme'],
			)
		);
	}

	/**
	 * Render one timetable.
	 *
	 * @param int                 $id        Timetable id.
	 * @param array<string,mixed> $overrides Per-placement overrides.
	 * @return string
	 */
	public function render( $id, array $overrides = array() ) {
		$id = (int) $id;
		if ( null === $this->timetables->get( $id ) ) {
			return '';
		}

		$settings = $this->settings( $id, $overrides );
		$activity = Activities::for_timetable( $id );

		/**
		 * Filter the activities shown for one timetable placement.
		 *
		 * The free plugin leaves the list unchanged. A Pro add-on uses this to
		 * narrow the timetable to one room or category before rendering.
		 *
		 * @param array<int,array<string,mixed>> $activity Activities.
		 * @param int                            $id       Timetable id.
		 * @param array<string,mixed>            $settings Display settings.
		 */
		$activity = apply_filters( 'cokama_tt_activities', $activity, $id, $settings );
		$activity = is_array( $activity ) ? $activity : array();
		$rows     = $this->rows( $activity );

		/**
		 * Take over rendering for an added view, such as a Pro week grid.
		 *
		 * Return an HTML string to replace the default list or cards markup.
		 *
		 * @param string              $html     Empty by default.
		 * @param int                 $id       Timetable id.
		 * @param array<string,mixed> $settings Display settings.
		 * @param array<int,mixed>    $rows     Rows for the next seven days.
		 * @param array<int,mixed>    $activity Activities.
		 */
		$custom = apply_filters( 'cokama_tt_render', '', $id, $settings, $rows, $activity );
		if ( is_string( $custom ) && '' !== $custom ) {
			return $custom;
		}

		if ( empty( $rows ) ) {
			$message = '<div class="cokama-tt cokama-tt--empty"><p class="cokama-tt__empty">' . esc_html__( 'Nothing is scheduled in the next seven days.', 'cokama-timetables' ) . '</p></div>';
			if ( current_user_can( Config::capability() ) ) {
				$message .= $this->admin_hint( $id );
			}

			return $message;
		}

		Assets::enqueue();

		$is_admin = is_admin();

		$day_filter   = isset( $overrides['day'] ) ? $this->day_value( (string) $overrides['day'] ) : '';
		$level_filter = isset( $overrides['level'] ) ? sanitize_title( (string) $overrides['level'] ) : '';

		$classes = array(
			'cokama-tt',
			'cokama-tt--' . $settings['view'],
			'cokama-tt--theme-' . Theme::resolve( (string) $settings['theme'] ),
		);

		$html  = '<div class="' . esc_attr( implode( ' ', $classes ) ) . '" id="cokama-tt-' . esc_attr( (string) $id ) . '"';
		$html .= ' style="' . esc_attr( Theme::css( (string) $settings['theme'], (string) $settings['accent'], '--cokama-tt' ) ) . '"';
		$html .= ' data-timetable="' . esc_attr( (string) $id ) . '"';
		$html .= ' data-day="' . esc_attr( $day_filter ) . '"';
		$html .= ' data-level="' . esc_attr( $level_filter ) . '"';
		$html .= ' data-happening="' . ( $settings['happening'] ? '1' : '0' ) . '"';
		$html .= '>';

		$venue = $this->timetables->venue( $id );
		if ( $settings['show_venue'] && '' !== $venue && ! $is_admin ) {
			$html .= '<p class="cokama-tt__venue">' . esc_html( $venue ) . '</p>';
		}

		if ( $settings['filters'] ) {
			$html .= $this->filters( $rows, $day_filter, $level_filter, (bool) $settings['today_button'], $settings );
		} elseif ( $settings['today_button'] ) {
			$html .= '<div class="cokama-tt__bar"><button type="button" class="cokama-tt__today" data-cokama-today>' . esc_html__( 'Today', 'cokama-timetables' ) . '</button></div>';
		}

		$html .= '<div class="cokama-tt__days">';
		foreach ( $rows as $row ) {
			$html .= $this->day_block( $id, $row, $settings );
		}
		$html .= '</div>';

		$html .= '<p class="cokama-tt__no-match" hidden>' . esc_html__( 'No sessions match those filters.', 'cokama-timetables' ) . '</p>';
		$html .= '</div>';

		if ( $is_admin && current_user_can( Config::capability() ) ) {
			$html .= $this->admin_hint( $id );
		}

		return $html;
	}

	/**
	 * Settings for this placement.
	 *
	 * @param int                 $id        Timetable id.
	 * @param array<string,mixed> $overrides Overrides.
	 * @return array<string,mixed>
	 */
	private function settings( $id, array $overrides ) {
		$settings = $this->timetables->settings( $id );

		if ( isset( $overrides['view'] ) && array_key_exists( (string) $overrides['view'], Config::views() ) ) {
			$settings['view'] = (string) $overrides['view'];
		}
		if ( isset( $overrides['filters'] ) && '' !== (string) $overrides['filters'] ) {
			$settings['filters'] = $this->truthy( (string) $overrides['filters'] );
		}
		if ( isset( $overrides['today'] ) && '' !== (string) $overrides['today'] ) {
			$settings['today_button'] = $this->truthy( (string) $overrides['today'] );
		}
		if ( isset( $overrides['theme'] ) && Theme::is_theme( (string) $overrides['theme'] ) ) {
			$settings['theme'] = (string) $overrides['theme'];
		}
		if ( isset( $overrides['room'] ) && '' !== (string) $overrides['room'] ) {
			$settings['room'] = sanitize_title( (string) $overrides['room'] );
		}
		if ( isset( $overrides['screen'] ) && '' !== (string) $overrides['screen'] ) {
			$settings['screen'] = $this->truthy( (string) $overrides['screen'] );
		}

		return $settings;
	}

	/**
	 * Build one row per date in the window.
	 *
	 * @param array<int,array<string,mixed>> $activities Activities.
	 * @return array<int,array<string,mixed>>
	 */
	private function rows( array $activities ) {
		$tz    = Config::timezone();
		$today = current_time( 'Y-m-d' );
		$start = new \DateTimeImmutable( $today . ' 12:00:00', $tz );
		$rows  = array();

		for ( $i = 0; $i < self::WINDOW; $i++ ) {
			$date = $start->modify( '+' . $i . ' day' );
			$ymd  = $date->format( 'Y-m-d' );
			$list = array();

			foreach ( $activities as $activity ) {
				foreach ( $activity['sessions'] as $session ) {
					if ( ! Schedule::occurs_on( $session, $date ) ) {
						continue;
					}

					$next = null;
					if ( in_array( $session['repeat'], array( Schedule::FORTNIGHT, Schedule::MONTHLY ), true ) ) {
						$next = Schedule::next_date( $session, $ymd );
					}

					$list[] = array(
						'activity' => $activity,
						'session'  => $session,
						'start'    => $session['start'],
						'end'      => $session['end'],
						'date'     => $ymd,
						'repeat'   => Schedule::label( $session, $next ),
					);
				}
			}

			if ( empty( $list ) ) {
				continue;
			}

			usort(
				$list,
				static function ( $a, $b ) {
					if ( $a['start'] === $b['start'] ) {
						return strcasecmp( $a['activity']['name'], $b['activity']['name'] );
					}

					return strcmp( $a['start'], $b['start'] );
				}
			);

			$rows[] = array(
				'date'  => $ymd,
				'day'   => (int) $date->format( 'N' ),
				'label' => $date->format( 'Y-m-d' ) === $today
					/* translators: %s: date. */
					? sprintf( __( 'Today, %s', 'cokama-timetables' ), Schedule::date_label( $ymd, 'l j F' ) )
					: Schedule::date_label( $ymd, 'l j F' ),
				'items' => $list,
			);
		}

		return $rows;
	}

	/**
	 * Filter chips.
	 *
	 * @param array<int,array<string,mixed>> $rows         Rows.
	 * @param string                         $day_filter   Initial day.
	 * @param string                         $level_filter Initial level.
	 * @param bool                           $today        Show the Today button.
	 * @param array<string,mixed>            $settings     Display settings.
	 * @return string
	 */
	private function filters( array $rows, $day_filter, $level_filter, $today, array $settings = array() ) {
		$levels = array();
		foreach ( $rows as $row ) {
			foreach ( $row['items'] as $item ) {
				$level = (string) $item['activity']['level'];
				if ( '' !== $level ) {
					$levels[ sanitize_title( $level ) ] = $level;
				}
			}
		}

		$html  = '<div class="cokama-tt__bar">';
		$html .= '<div class="cokama-tt__chips" role="group" aria-label="' . esc_attr__( 'Filter by day', 'cokama-timetables' ) . '" data-cokama-filter="day">';
		$html .= '<button type="button" class="cokama-tt__chip' . ( '' === $day_filter ? ' is-active' : '' ) . '" data-value="" aria-pressed="' . ( '' === $day_filter ? 'true' : 'false' ) . '">' . esc_html__( 'All days', 'cokama-timetables' ) . '</button>';

		foreach ( $rows as $row ) {
			$is_active = $day_filter === $row['date'] || $day_filter === (string) $row['day'];
			$html     .= '<button type="button" class="cokama-tt__chip' . ( $is_active ? ' is-active' : '' ) . '" data-value="' . esc_attr( $row['date'] ) . '" data-day="' . esc_attr( (string) $row['day'] ) . '" aria-pressed="' . ( $is_active ? 'true' : 'false' ) . '">' . esc_html( Schedule::date_label( $row['date'], 'D j M' ) ) . '</button>';
		}
		$html .= '</div>';

		if ( ! empty( $levels ) ) {
			$html .= '<div class="cokama-tt__chips" role="group" aria-label="' . esc_attr__( 'Filter by level', 'cokama-timetables' ) . '" data-cokama-filter="level">';
			$html .= '<button type="button" class="cokama-tt__chip' . ( '' === $level_filter ? ' is-active' : '' ) . '" data-value="" aria-pressed="' . ( '' === $level_filter ? 'true' : 'false' ) . '">' . esc_html__( 'All levels', 'cokama-timetables' ) . '</button>';
			foreach ( $levels as $slug => $label ) {
				$is_active = $level_filter === $slug;
				$html     .= '<button type="button" class="cokama-tt__chip' . ( $is_active ? ' is-active' : '' ) . '" data-value="' . esc_attr( $slug ) . '" aria-pressed="' . ( $is_active ? 'true' : 'false' ) . '">' . esc_html( $label ) . '</button>';
			}
			$html .= '</div>';
		}

		/**
		 * Add extra filter chip groups, for example room chips from a Pro add-on.
		 *
		 * Return markup for one or more `.cokama-tt__chips` groups. Each group
		 * needs a `data-cokama-filter` name that matches an attribute placed on
		 * each session through `cokama_tt_session_attrs`.
		 *
		 * @param string                         $extra    Extra HTML, empty by default.
		 * @param array<int,array<string,mixed>> $rows     Rows.
		 * @param array<string,mixed>            $settings Display settings.
		 */
		$extra = apply_filters( 'cokama_tt_filter_chips', '', $rows, $settings );
		if ( is_string( $extra ) && '' !== $extra ) {
			$html .= $extra;
		}

		if ( $today ) {
			$html .= '<button type="button" class="cokama-tt__today" data-cokama-today>' . esc_html__( 'Today', 'cokama-timetables' ) . '</button>';
		}
		$html .= '</div>';

		return $html;
	}

	/**
	 * One day heading and its sessions.
	 *
	 * @param int                 $id       Timetable id.
	 * @param array<string,mixed> $row      Row.
	 * @param array<string,mixed> $settings Settings.
	 * @return string
	 */
	private function day_block( $id, array $row, array $settings ) {
		$is_today = current_time( 'Y-m-d' ) === $row['date'];

		$html  = '<section class="cokama-tt__day' . ( $is_today ? ' is-today' : '' ) . '" data-day="' . esc_attr( (string) $row['day'] ) . '" data-date="' . esc_attr( $row['date'] ) . '" id="cokama-tt-' . esc_attr( (string) $id ) . '-day-' . esc_attr( $row['date'] ) . '">';
		$html .= '<h3 class="cokama-tt__date"><span class="cokama-tt__date-text">' . esc_html( $this->day_label( $row, $is_today ) ) . '</span>';
		if ( $is_today ) {
			$html .= '<span class="cokama-tt__today-badge">' . esc_html__( 'Today', 'cokama-timetables' ) . '</span>';
		}
		$html .= '</h3>';
		$html .= '<ol class="cokama-tt__list">';

		foreach ( $row['items'] as $item ) {
			$html .= $this->session( $item, $settings, $is_today, $row['date'] );
		}

		$html .= '</ol></section>';

		return $html;
	}

	/**
	 * One session row or card.
	 *
	 * @param array<string,mixed> $item     Item.
	 * @param array<string,mixed> $settings Settings.
	 * @param bool                $is_today Today.
	 * @param string              $date     The row's date, Y-m-d.
	 * @return string
	 */
	private function session( array $item, array $settings, $is_today, $date ) {
		$activity = $item['activity'];
		$level    = (string) $activity['level'];
		$name     = '' !== (string) $activity['name'] ? (string) $activity['name'] : __( 'Untitled activity', 'cokama-timetables' );
		$duration = Schedule::duration( $item['start'], $item['end'] );

		/**
		 * Extra attributes for one session row or card.
		 *
		 * Return an associative array of attribute name to value, for example
		 * `array( 'data-room' => 'main-hall' )`. Values are escaped here.
		 *
		 * @param array<string,string> $attrs    Attributes, empty by default.
		 * @param array<string,mixed>  $item     Session item.
		 * @param array<string,mixed>  $settings Settings.
		 */
		$extra_attrs = apply_filters( 'cokama_tt_session_attrs', array(), $item, $settings );
		$attrs_html  = '';
		if ( is_array( $extra_attrs ) ) {
			foreach ( $extra_attrs as $attr_name => $attr_value ) {
				$attr_name = preg_replace( '/[^a-zA-Z0-9_\-:]/', '', (string) $attr_name );
				if ( '' === $attr_name || '' === (string) $attr_value ) {
					continue;
				}
				$attrs_html .= ' ' . $attr_name . '="' . esc_attr( (string) $attr_value ) . '"';
			}
		}

		$html  = '<li class="cokama-tt__session" data-level="' . esc_attr( sanitize_title( $level ) ) . '" data-start="' . esc_attr( $item['start'] ) . '" data-end="' . esc_attr( $item['end'] ) . '" data-is-today="' . ( $is_today ? '1' : '0' ) . '"' . $attrs_html . '>';
		$html .= '<div class="cokama-tt__now-row" hidden><span class="cokama-tt__now" hidden>' . esc_html__( 'Happening now', 'cokama-timetables' ) . '</span></div>';
		$html .= '<p class="cokama-tt__time">';
		$html .= '<span class="cokama-tt__span"><time class="cokama-tt__start" datetime="' . esc_attr( (string) $date . 'T' . $item['start'] ) . '">' . esc_html( Schedule::time_label( $item['start'] ) ) . '</time>';
		$html .= '<span class="cokama-tt__to" aria-hidden="true">&ndash;</span>';
		$html .= '<time class="cokama-tt__end" datetime="' . esc_attr( (string) $date . 'T' . $item['end'] ) . '">' . esc_html( Schedule::time_label( $item['end'] ) ) . '</time></span>';
		if ( '' !== $duration ) {
			$html .= '<span class="cokama-tt__duration">' . esc_html( $duration ) . '</span>';
		}
		$html .= '</p>';

		$html .= '<div class="cokama-tt__body">';
		$html .= '<h4 class="cokama-tt__name">' . esc_html( $name ) . '</h4>';

		if ( $settings['show_level'] && '' !== $level ) {
			$html .= '<span class="cokama-tt__level ' . esc_attr( self::level_class( $level ) ) . '">' . esc_html( $level ) . '</span>';
		}

		if ( $settings['show_leader'] && '' !== (string) $activity['leader'] ) {
			$html .= '<p class="cokama-tt__leader">' . esc_html( $activity['leader'] ) . '</p>';
		}

		$contact = '';
		if ( $settings['show_phone'] && '' !== (string) $activity['phone'] ) {
			$contact .= '<a class="cokama-tt__tel" href="tel:' . esc_attr( $this->tel( (string) $activity['phone'] ) ) . '">' . self::icon( 'phone' ) . '<span>' . esc_html( $activity['phone'] ) . '</span></a>';
		}
		if ( $settings['show_email'] && '' !== (string) $activity['email'] ) {
			$contact .= '<a class="cokama-tt__mail" href="mailto:' . esc_attr( (string) $activity['email'] ) . '">' . self::icon( 'mail' ) . '<span>' . esc_html__( 'Email', 'cokama-timetables' ) . '</span></a>';
		}
		if ( '' !== $contact ) {
			$html .= '<p class="cokama-tt__contact">' . $contact . '</p>';
		}

		if ( $settings['show_repeat'] && ! in_array( $item['session']['repeat'], array( Schedule::WEEKLY, Schedule::WEEKDAYS ), true ) ) {
			$html .= '<p class="cokama-tt__repeat">' . esc_html( $item['repeat'] ) . '</p>';
		}

		if ( '' !== (string) $activity['description'] ) {
			$html .= '<details class="cokama-tt__more"><summary>' . esc_html__( 'More info', 'cokama-timetables' ) . '</summary><div class="cokama-tt__description">' . wp_kses_post( wpautop( (string) $activity['description'] ) ) . '</div></details>';
		}

		$html .= '</div>';

		/**
		 * Filter the extra markup inside one session.
		 *
		 * @param string              $extra    Extra HTML, empty by default.
		 * @param array<string,mixed> $item     Session item.
		 * @param array<string,mixed> $settings Settings.
		 */
		$html .= (string) apply_filters( 'cokama_tt_session_extra', '', $item, $settings );
		$html .= '</li>';

		return $html;
	}

	/**
	 * tel: value: digits and a leading plus only.
	 *
	 * @param string $phone Phone.
	 * @return string
	 */
	private function tel( $phone ) {
		$plus  = 0 === strpos( trim( $phone ), '+' ) ? '+' : '';
		$clean = preg_replace( '/[^0-9]/', '', $phone );

		return $plus . (string) $clean;
	}

	/**
	 * Small edit link for people who can manage timetables.
	 *
	 * @param int $id Timetable id.
	 * @return string
	 */
	private function admin_hint( $id ) {
		return '<p class="cokama-tt__edit"><a href="' . esc_url( admin_url( 'admin.php?page=' . COKAMA_TT_SLUG . '&action=edit&timetable=' . (int) $id ) ) . '">' . esc_html__( 'Edit this timetable', 'cokama-timetables' ) . '</a></p>';
	}

	/**
	 * Parse a day override: a date, a weekday number, or "today".
	 *
	 * @param string $value Value.
	 * @return string Y-m-d, a weekday number 1-7, or an empty string.
	 */
	private function day_value( $value ) {
		$value = trim( $value );
		if ( '' === $value ) {
			return '';
		}
		if ( 'today' === strtolower( $value ) ) {
			return (string) current_time( 'Y-m-d' );
		}
		if ( preg_match( '/^[1-7]$/', $value ) ) {
			return $value;
		}

		$names = array(
			'monday'    => '1',
			'tuesday'   => '2',
			'wednesday' => '3',
			'thursday'  => '4',
			'friday'    => '5',
			'saturday'  => '6',
			'sunday'    => '7',
		);
		$key   = strtolower( $value );
		if ( isset( $names[ $key ] ) ) {
			return $names[ $key ];
		}

		return Schedule::date( $value );
	}

	/**
	 * Day label with the "Today" prefix removed when the heading carries a badge.
	 *
	 * @param array<string,mixed> $row      Row.
	 * @param bool                $is_today Today.
	 * @return string
	 */
	private function day_label( array $row, $is_today ) {
		$label = (string) $row['label'];
		if ( ! $is_today ) {
			return $label;
		}

		$prefix = __( 'Today, ', 'cokama-timetables' );
		if ( 0 === strpos( $label, $prefix ) ) {
			return substr( $label, strlen( $prefix ) );
		}

		return $label;
	}

	/**
	 * Soft colour class for a level badge.
	 *
	 * Fixed colours for the common levels, and a stable colour for anything
	 * else so a site's own levels still get their own badge. Six pastel
	 * backgrounds with dark text, all above AA.
	 *
	 * @param string $level Level text.
	 * @return string
	 */
	public static function level_class( $level ) {
		$slug  = sanitize_title( (string) $level );
		$fixed = array(
			'all-welcome'  => 'c0',
			'all-levels'   => 'c0',
			'beginners'    => 'c1',
			'beginner'     => 'c1',
			'intermediate' => 'c2',
			'improvers'    => 'c2',
			'advanced'     => 'c3',
			'children'     => 'c4',
			'family'       => 'c4',
			'seniors'      => 'c5',
		);
		$sum   = 0;
		foreach ( str_split( $slug ) as $character ) {
			$sum += ord( $character );
		}
		$colour = isset( $fixed[ $slug ] ) ? $fixed[ $slug ] : 'c' . ( $sum % 6 );

		/**
		 * Filter the badge colour class for a level.
		 *
		 * @param string $colour Class suffix, c0 to c5.
		 * @param string $level  Level text.
		 */
		if ( function_exists( 'apply_filters' ) ) {
			$colour = (string) apply_filters( 'cokama_tt_level_colour', $colour, (string) $level );
		}

		return preg_match( '/^c[0-5]$/', $colour ) ? 'cokama-tt__level--' . $colour : 'cokama-tt__level--c0';
	}

	/**
	 * Inline SVG icon.
	 *
	 * Decorative only: the visible text beside it is what a screen reader
	 * reads, so the icon is hidden from the accessibility tree.
	 *
	 * @param string $name phone or mail.
	 * @return string
	 */
	public static function icon( $name ) {
		if ( 'phone' === $name ) {
			return '<svg class="cokama-tt__icon" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><path fill="currentColor" d="M6.6 10.8c1.4 2.8 3.8 5.1 6.6 6.6l2.2-2.2c.3-.3.7-.4 1-.2 1.1.4 2.3.6 3.5.6.6 0 1 .4 1 1V20c0 .6-.4 1-1 1C10.6 21 3 13.4 3 4c0-.6.4-1 1-1h3.5c.6 0 1 .4 1 1 0 1.2.2 2.4.6 3.5.1.4 0 .8-.2 1l-2.3 2.3z"/></svg>';
		}

		return '<svg class="cokama-tt__icon" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><path fill="currentColor" d="M20 4H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2zm0 4-8 5-8-5V6l8 5 8-5z"/></svg>';
	}

	/**
	 * Tags and attributes this renderer emits, for wp_kses() when the markup
	 * has to be echoed by another integration (Elementor, widgets).
	 *
	 * @return array<string,array<string,bool>>
	 */
	public static function allowed_html() {
		$global = array(
			'class'              => true,
			'id'                 => true,
			'style'              => true,
			'hidden'             => true,
			'aria-label'         => true,
			'aria-pressed'       => true,
			'data-timetable'     => true,
			'data-day'           => true,
			'data-level'         => true,
			'data-date'          => true,
			'data-start'         => true,
			'data-end'           => true,
			'data-is-today'      => true,
			'data-happening'     => true,
			'data-value'         => true,
			'data-cokama-filter' => true,
			'data-cokama-today'  => true,
		);

		$tags = array(
			'div'     => $global + array( 'role' => true ),
			'section' => $global,
			'p'       => $global,
			'span'    => $global,
			'ol'      => $global,
			'li'      => $global,
			'h3'      => $global,
			'h4'      => $global,
			'button'  => $global + array( 'type' => true ),
			'time'    => $global + array( 'datetime' => true ),
			'details' => $global + array( 'open' => true ),
			'summary' => $global,
			'a'       => $global + array(
				'href'   => true,
				'target' => true,
				'rel'    => true,
			),
			'em'      => array(),
			'strong'  => array(),
			'br'      => array(),
			'ul'      => $global,
			'svg'     => array(
				'class'       => true,
				'viewbox'     => true,
				'width'       => true,
				'height'      => true,
				'aria-hidden' => true,
				'focusable'   => true,
				'role'        => true,
			),
			'path'    => array(
				'fill' => true,
				'd'    => true,
			),
		);

		/**
		 * Filter the allowed markup for echoed timetable output.
		 *
		 * @param array<string,array<string,bool>> $tags Allowed tags.
		 */
		return (array) apply_filters( 'cokama_tt_allowed_html', $tags );
	}

	/**
	 * Boolean from a shortcode attribute.
	 *
	 * @param string $value Value.
	 * @return bool
	 */
	private function truthy( $value ) {
		return in_array( strtolower( trim( $value ) ), array( '1', 'yes', 'true', 'on' ), true );
	}
}
