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
				'filters' => '',
				'today'   => '',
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
				'filters' => $atts['filters'],
				'today'   => $atts['today'],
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
		);

		$html  = '<div class="' . esc_attr( implode( ' ', $classes ) ) . '" id="cokama-tt-' . esc_attr( (string) $id ) . '"';
		$html .= ' style="--cokama-tt-accent:' . esc_attr( $settings['accent'] ) . '"';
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
			$html .= $this->filters( $rows, $day_filter, $level_filter, (bool) $settings['today_button'] );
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
	 * @return string
	 */
	private function filters( array $rows, $day_filter, $level_filter, $today ) {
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

		$html  = '<section class="cokama-tt__day" data-day="' . esc_attr( (string) $row['day'] ) . '" data-date="' . esc_attr( $row['date'] ) . '" id="cokama-tt-' . esc_attr( (string) $id ) . '-day-' . esc_attr( $row['date'] ) . '">';
		$html .= '<h3 class="cokama-tt__date">' . esc_html( $row['label'] ) . '</h3>';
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

		$html  = '<li class="cokama-tt__session" data-level="' . esc_attr( sanitize_title( $level ) ) . '" data-start="' . esc_attr( $item['start'] ) . '" data-end="' . esc_attr( $item['end'] ) . '" data-is-today="' . ( $is_today ? '1' : '0' ) . '">';
		$html .= '<span class="cokama-tt__now" hidden>' . esc_html__( 'Happening now', 'cokama-timetables' ) . '</span>';
		$html .= '<p class="cokama-tt__time"><time datetime="' . esc_attr( (string) $date . 'T' . $item['start'] ) . '">' . esc_html( Schedule::time_label( $item['start'] ) ) . '</time> &ndash; <time datetime="' . esc_attr( (string) $date . 'T' . $item['end'] ) . '">' . esc_html( Schedule::time_label( $item['end'] ) ) . '</time>';
		if ( '' !== $duration ) {
			$html .= ' <span class="cokama-tt__duration">' . esc_html( $duration ) . '</span>';
		}
		$html .= '</p>';

		$html .= '<div class="cokama-tt__body">';
		$html .= '<h4 class="cokama-tt__name">' . esc_html( $name ) . '</h4>';

		if ( $settings['show_level'] && '' !== $level ) {
			$html .= '<span class="cokama-tt__level">' . esc_html( $level ) . '</span>';
		}

		if ( $settings['show_leader'] && '' !== (string) $activity['leader'] ) {
			$html .= '<p class="cokama-tt__leader">' . esc_html( $activity['leader'] ) . '</p>';
		}

		$contact = '';
		if ( $settings['show_phone'] && '' !== (string) $activity['phone'] ) {
			$contact .= '<a class="cokama-tt__tel" href="tel:' . esc_attr( $this->tel( (string) $activity['phone'] ) ) . '">' . esc_html( $activity['phone'] ) . '</a>';
		}
		if ( $settings['show_email'] && '' !== (string) $activity['email'] ) {
			$contact .= '<a class="cokama-tt__mail" href="mailto:' . esc_attr( (string) $activity['email'] ) . '">' . esc_html__( 'Email', 'cokama-timetables' ) . '</a>';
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
