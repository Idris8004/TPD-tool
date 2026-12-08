<?php
/**
 * Events & Webinars Manager for TPD Tool
 * Supports vendor training series, live conferences, trade summits, featured & popular events,
 * monthly interactive calendar, single event details, Add-to-Calendar (.ics/Google), and registration.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TPD_Tool_Events {

	public static function init() {
		add_action( 'wp_ajax_tpd_register_event', array( __CLASS__, 'ajax_register_event' ) );
		add_filter( 'the_content', array( __CLASS__, 'filter_single_event_content' ) );
	}

	public static function ajax_register_event() {
		check_ajax_referer( 'tpd_nonce', 'nonce' );

		$user_id = get_current_user_id();
		if ( ! $user_id || ! TPD_Tool_Roles::is_account_active( $user_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Please log in to register for events.', 'tpd-tool' ) ) );
		}

		$event_id = isset( $_POST['event_id'] ) ? absint( $_POST['event_id'] ) : 0;
		$event    = $event_id ? get_post( $event_id ) : null;
		if ( ! $event || 'tpd_event' !== $event->post_type || 'publish' !== $event->post_status ) {
			wp_send_json_error( array( 'message' => __( 'Event not found.', 'tpd-tool' ) ) );
		}

		$registered = array_map( 'absint', (array) get_user_meta( $user_id, '_tpd_registered_events', true ) );
		$count      = absint( get_post_meta( $event_id, '_tpd_event_registrations', true ) );
		if ( ! in_array( $event_id, $registered, true ) ) {
			$registered[] = $event_id;
			update_user_meta( $user_id, '_tpd_registered_events', array_values( array_unique( array_filter( $registered ) ) ) );
			++$count;
			update_post_meta( $event_id, '_tpd_event_registrations', $count );
		}

		wp_send_json_success( array(
			'message'       => __( 'You are registered for this event!', 'tpd-tool' ),
			'registered'    => true,
			'registrations' => $count,
		) );
	}

	/**
	 * Helper to format date strings into m-d-Y format (e.g. 10-28-2026)
	 */
	public static function format_event_date( $raw_date, $fallback = '' ) {
		if ( empty( $raw_date ) ) {
			return $fallback ?: gmdate( 'm-d-Y' );
		}
		if ( preg_match( '/^\d{2}-\d{2}-\d{4}$/', trim( $raw_date ) ) ) {
			return trim( $raw_date );
		}
		$ts = strtotime( $raw_date );
		if ( $ts ) {
			return gmdate( 'm-d-Y', $ts );
		}
		return trim( $raw_date );
	}

	/**
	 * Normalize date string to YYYY-MM-DD for calendar plotting and Google Calendar links.
	 */
	public static function to_iso_date( $raw_date, $fallback = '' ) {
		if ( empty( $raw_date ) ) {
			return $fallback ?: gmdate( 'Y-m-d' );
		}
		$trimmed = trim( $raw_date );
		if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $trimmed ) ) {
			return $trimmed;
		}
		if ( preg_match( '/^(\d{2})-(\d{2})-(\d{4})$/', $trimmed, $m ) ) {
			return $m[3] . '-' . $m[1] . '-' . $m[2];
		}
		$ts = strtotime( $trimmed );
		return $ts ? gmdate( 'Y-m-d', $ts ) : ( $fallback ?: gmdate( 'Y-m-d' ) );
	}

	/**
	 * Retrieve Upcoming Events from tpd_event CPT.
	 * Pass $limit = -1 or 0 to retrieve all published events.
	 */
	public static function get_upcoming_events( $limit = 4 ) {
		$query_limit = ( (int) $limit <= 0 ) ? -1 : (int) $limit;
		$posts       = get_posts( array(
			'post_type'      => 'tpd_event',
			'post_status'    => 'publish',
			'posts_per_page' => $query_limit,
			'orderby'        => 'date',
			'order'          => 'ASC',
		) );

		$events = array();

		if ( ! empty( $posts ) ) {
			foreach ( $posts as $p ) {
				$start_raw = get_post_meta( $p->ID, '_tpd_event_start_date', true ) ?: get_post_meta( $p->ID, '_tpd_event_date', true );
				$end_raw   = get_post_meta( $p->ID, '_tpd_event_end_date', true ) ?: $start_raw;
				$location  = get_post_meta( $p->ID, '_tpd_event_location', true ) ?: get_post_meta( $p->ID, '_tpd_event_city', true ) ?: 'Virtual';
				$image_url = get_post_meta( $p->ID, '_tpd_event_image', true ) ?: get_the_post_thumbnail_url( $p->ID, 'large' );
				if ( empty( $image_url ) ) {
					$image_url = 'https://images.unsplash.com/photo-1540575467063-178a50c2df87?w=800&auto=format&fit=crop&q=80';
				}
				$desc         = get_post_meta( $p->ID, '_tpd_event_desc', true ) ?: ( $p->post_excerpt ?: wp_trim_words( wp_strip_all_tags( $p->post_content ), 18 ) );
				$full_details = trim( wp_strip_all_tags( (string) $p->post_content ) ) ?: $desc;
				$ext_url      = get_post_meta( $p->ID, '_tpd_event_url', true );
				$permalink    = get_permalink( $p->ID );
				$event_url    = ( $ext_url && '#' !== $ext_url ) ? $ext_url : $permalink;

				$start_iso = self::to_iso_date( $start_raw );
				$end_iso   = self::to_iso_date( $end_raw, $start_iso );

				$month = get_post_meta( $p->ID, '_tpd_event_month', true );
				$day   = get_post_meta( $p->ID, '_tpd_event_day', true );
				if ( empty( $month ) && $start_iso ) {
					$month = strtoupper( gmdate( 'M', strtotime( $start_iso ) ) );
				}
				if ( empty( $day ) && $start_iso ) {
					$day = gmdate( 'd', strtotime( $start_iso ) );
				}

				$series        = get_post_meta( $p->ID, '_tpd_event_series', true ) ?: 'Trade Event';
				$time          = get_post_meta( $p->ID, '_tpd_event_time', true ) ?: 'All Day';
				$featured      = ( 'yes' === get_post_meta( $p->ID, '_tpd_event_featured', true ) );
				$registrations = absint( get_post_meta( $p->ID, '_tpd_event_registrations', true ) );

				$events[] = array(
					'id'            => $p->ID,
					'title'         => $p->post_title,
					'image_url'     => $image_url,
					'start_date'    => self::format_event_date( $start_iso ),
					'end_date'      => self::format_event_date( $end_iso ),
					'start_iso'     => $start_iso,
					'end_iso'       => $end_iso,
					'description'   => $desc,
					'details'       => $full_details,
					'location'      => $location,
					'event_url'     => $event_url,
					'external_url'  => ( $ext_url && '#' !== $ext_url ) ? $ext_url : '',
					'permalink'     => $permalink,
					'month'         => $month ?: 'OCT',
					'day'           => $day ?: '28',
					'series'        => $series,
					'time'          => $time,
					'featured'      => $featured,
					'registrations' => $registrations,
				);
			}
		}

		usort( $events, function( $a, $b ) {
			return strcmp( $a['start_iso'], $b['start_iso'] );
		} );

		if ( (int) $limit > 0 ) {
			return array_slice( $events, 0, (int) $limit );
		}
		return $events;
	}

	/**
	 * Build Google Calendar add-event URL for an event array.
	 */
	public static function get_google_calendar_url( $ev ) {
		$s_ymd = str_replace( '-', '', $ev['start_iso'] );
		$e_ts  = strtotime( $ev['end_iso'] . ' +1 day' );
		$e_ymd = $e_ts ? gmdate( 'Ymd', $e_ts ) : $s_ymd;
		return add_query_arg(
			array(
				'action'   => 'TEMPLATE',
				'text'     => $ev['title'],
				'dates'    => $s_ymd . '/' . $e_ymd,
				'location' => $ev['location'],
				'details'  => $ev['details'] . ( ! empty( $ev['event_url'] ) ? "\n\nMore info: " . $ev['event_url'] : '' ),
			),
			'https://calendar.google.com/calendar/render'
		);
	}

	/**
	 * Render a single Event card with modal trigger data attributes.
	 */
	public static function render_event_card( $ev, $registered_ids = array(), $button_text = '', $badge_label = '' ) {
		$btn_label     = $button_text ?: __( 'View Event', 'tpd-tool' );
		$is_registered = in_array( (int) $ev['id'], array_map( 'absint', (array) $registered_ids ), true );
		$gcal_url      = self::get_google_calendar_url( $ev );
		ob_start();
		?>
		<div class="tpd-event-card" data-event-id="<?php echo esc_attr( $ev['id'] ); ?>" data-search="<?php echo esc_attr( strtolower( $ev['title'] . ' ' . $ev['location'] . ' ' . $ev['series'] . ' ' . $ev['description'] ) ); ?>">
			<div class="tpd-event-card-media" style="background-image: url('<?php echo esc_url( $ev['image_url'] ); ?>');">
				<div class="tpd-event-card-gradient"></div>
				<?php if ( $badge_label ) : ?>
					<span style="position:absolute; top:10px; left:10px; z-index:2; background:#236a7f; color:#fff; font-size:10px; font-weight:800; padding:3px 8px; border-radius:4px; text-transform:uppercase;"><?php echo esc_html( $badge_label ); ?></span>
				<?php elseif ( ! empty( $ev['featured'] ) ) : ?>
					<span style="position:absolute; top:10px; left:10px; z-index:2; background:#c98a62; color:#fff; font-size:10px; font-weight:800; padding:3px 8px; border-radius:4px; text-transform:uppercase;"><i class="fa-solid fa-star"></i> <?php esc_html_e( 'Featured', 'tpd-tool' ); ?></span>
				<?php endif; ?>
				<?php if ( $is_registered ) : ?>
					<span style="position:absolute; top:10px; right:10px; z-index:2; background:#059669; color:#fff; font-size:10px; font-weight:800; padding:3px 8px; border-radius:4px;"><i class="fa-solid fa-check"></i> <?php esc_html_e( 'Registered', 'tpd-tool' ); ?></span>
				<?php endif; ?>
				<h3 class="tpd-event-card-title"><?php echo esc_html( $ev['title'] ); ?></h3>
			</div>

			<div class="tpd-event-card-body">
				<div class="tpd-event-date-row">
					<span class="tpd-event-date-label"><?php esc_html_e( 'Start Date', 'tpd-tool' ); ?></span>
					<span class="tpd-event-date-val"><?php echo esc_html( $ev['start_date'] ); ?></span>
				</div>

				<div class="tpd-event-date-row">
					<span class="tpd-event-date-label"><?php esc_html_e( 'End Date', 'tpd-tool' ); ?></span>
					<span class="tpd-event-date-val"><?php echo esc_html( $ev['end_date'] ); ?></span>
				</div>

				<p class="tpd-event-card-desc"><?php echo esc_html( $ev['description'] ); ?></p>

				<div class="tpd-event-card-footer">
					<div class="tpd-event-location">
						<i class="fa-solid fa-location-dot"></i>
						<span><?php echo esc_html( $ev['location'] ); ?></span>
					</div>

					<a href="<?php echo esc_url( $ev['permalink'] ); ?>"
					   class="tpd-event-btn-view"
					   data-open-modal="1"
					   data-event-id="<?php echo esc_attr( $ev['id'] ); ?>"
					   data-title="<?php echo esc_attr( $ev['title'] ); ?>"
					   data-start="<?php echo esc_attr( $ev['start_date'] ); ?>"
					   data-end="<?php echo esc_attr( $ev['end_date'] ); ?>"
					   data-start-iso="<?php echo esc_attr( $ev['start_iso'] ); ?>"
					   data-end-iso="<?php echo esc_attr( $ev['end_iso'] ); ?>"
					   data-time="<?php echo esc_attr( $ev['time'] ); ?>"
					   data-series="<?php echo esc_attr( $ev['series'] ); ?>"
					   data-loc="<?php echo esc_attr( $ev['location'] ); ?>"
					   data-desc="<?php echo esc_attr( $ev['details'] ); ?>"
					   data-img="<?php echo esc_url( $ev['image_url'] ); ?>"
					   data-link="<?php echo esc_url( $ev['external_url'] ?: $ev['permalink'] ); ?>"
					   data-permalink="<?php echo esc_url( $ev['permalink'] ); ?>"
					   data-gcal="<?php echo esc_url( $gcal_url ); ?>"
					   data-registered="<?php echo $is_registered ? '1' : '0'; ?>">
						<?php echo esc_html( $btn_label ); ?>
					</a>
				</div>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Render 4-Column Upcoming Events Card Model Grid (compact shortcode & overview widget)
	 */
	public static function render_events_grid( $args = array() ) {
		$defaults = array(
			'title'       => __( 'Upcoming Events & Webinars', 'tpd-tool' ),
			'show_title'  => true,
			'limit'       => 4,
			'columns'     => 4,
			'button_text' => __( 'View Event', 'tpd-tool' ),
			'extra_class' => '',
			'mode'        => 'grid',
		);
		$r = wp_parse_args( $args, $defaults );

		if ( 'hub' === $r['mode'] ) {
			return self::render_events_hub( get_current_user_id() );
		}

		$limit          = (int) $r['limit'] ?: 4;
		$columns        = min( 4, max( 1, (int) $r['columns'] ) );
		$events         = self::get_upcoming_events( $limit );
		$uid            = get_current_user_id();
		$registered_ids = $uid ? (array) get_user_meta( $uid, '_tpd_registered_events', true ) : array();

		ob_start();
		?>
		<div class="tpd-upcoming-events-container <?php echo esc_attr( $r['extra_class'] ); ?>">
			<?php if ( ! empty( $r['show_title'] ) && ! empty( $r['title'] ) ) : ?>
				<h2 class="tpd-events-heading"><?php echo esc_html( $r['title'] ); ?></h2>
			<?php endif; ?>

			<?php if ( empty( $events ) ) : ?>
				<div class="tpd-empty-state-box" style="text-align:center; padding:40px 24px; background:#ffffff; border:1.5px dashed #d6d1c7; border-radius:14px;">
					<i class="fa-regular fa-calendar-days" style="font-size:32px; color:#9ca3af; margin-bottom:10px; display:block;"></i>
					<h4 style="margin:0 0 6px; font-size:16px; font-weight:700; color:#111827;"><?php esc_html_e( 'No Upcoming Events Scheduled', 'tpd-tool' ); ?></h4>
					<p style="margin:0; font-size:13px; color:#6b7280;"><?php esc_html_e( 'New partner webinars, trade conferences, and live summits will appear here once published.', 'tpd-tool' ); ?></p>
				</div>
			<?php else : ?>
				<div class="tpd-events-grid" style="grid-template-columns: repeat(<?php echo (int) $columns; ?>, 1fr);">
					<?php foreach ( $events as $ev ) : ?>
						<?php echo self::render_event_card( $ev, $registered_ids, $r['button_text'] ); ?>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Render Full Advisor Events Hub:
	 * - Upcoming Events, Featured Events, Popular Events, Full Interactive Monthly Calendar
	 * - Click any event to inspect Date, Time, Location, Add to Calendar, Register button & Full Details
	 */
	public static function render_events_hub( $user_id = 0 ) {
		$all_events     = self::get_upcoming_events( -1 );
		$registered_ids = $user_id ? array_map( 'absint', (array) get_user_meta( $user_id, '_tpd_registered_events', true ) ) : array();

		$featured_events = array_values( array_filter( $all_events, function( $ev ) {
			return ! empty( $ev['featured'] );
		} ) );
		if ( empty( $featured_events ) && ! empty( $all_events ) ) {
			$featured_events = array_slice( $all_events, 0, min( 2, count( $all_events ) ) );
		}

		$popular_events = $all_events;
		usort( $popular_events, function( $a, $b ) {
			if ( $a['registrations'] === $b['registrations'] ) {
				return strcmp( $a['start_iso'], $b['start_iso'] );
			}
			return ( $a['registrations'] > $b['registrations'] ) ? -1 : 1;
		} );
		$popular_events = array_slice( $popular_events, 0, 4 );

		$cal_payload = array();
		foreach ( $all_events as $ev ) {
			$cal_payload[] = array(
				'id'         => (int) $ev['id'],
				'title'      => $ev['title'],
				'start'      => $ev['start_date'],
				'end'        => $ev['end_date'],
				'start_iso'  => $ev['start_iso'],
				'end_iso'    => $ev['end_iso'],
				'time'       => $ev['time'],
				'series'     => $ev['series'],
				'loc'        => $ev['location'],
				'desc'       => $ev['details'],
				'img'        => $ev['image_url'],
				'link'       => $ev['external_url'] ?: $ev['permalink'],
				'permalink'  => $ev['permalink'],
				'gcal'       => self::get_google_calendar_url( $ev ),
				'registered' => in_array( (int) $ev['id'], $registered_ids, true ) ? 1 : 0,
				'featured'   => ! empty( $ev['featured'] ) ? 1 : 0,
			);
		}

		ob_start();
		?>
		<div class="tpd-events-hub" id="tpd-events-hub-root" data-events="<?php echo esc_attr( wp_json_encode( $cal_payload ) ); ?>">
			<!-- Hub Mode Tabs & Filter -->
			<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:20px; border-bottom:1.5px solid #e7e3db; padding-bottom:12px;">
				<div class="tpd-events-mode-tabs" style="display:flex; gap:8px; flex-wrap:wrap;">
					<button type="button" class="tpd-btn tpd-btn-sm tpd-events-mode-btn active" data-ev-mode="all" style="background:#236a7f; color:#fff; border:none; padding:7px 14px; border-radius:99px; font-weight:700; font-size:12.5px; cursor:pointer;">
						<i class="fa-solid fa-layer-group"></i> <?php esc_html_e( 'All Upcoming', 'tpd-tool' ); ?> (<?php echo count( $all_events ); ?>)
					</button>
					<button type="button" class="tpd-btn tpd-btn-sm tpd-events-mode-btn" data-ev-mode="featured" style="background:#eeece4; color:#2d3748; border:1px solid #d6d1c7; padding:7px 14px; border-radius:99px; font-weight:700; font-size:12.5px; cursor:pointer;">
						<i class="fa-solid fa-star text-gold"></i> <?php esc_html_e( 'Featured Events', 'tpd-tool' ); ?> (<?php echo count( $featured_events ); ?>)
					</button>
					<button type="button" class="tpd-btn tpd-btn-sm tpd-events-mode-btn" data-ev-mode="popular" style="background:#eeece4; color:#2d3748; border:1px solid #d6d1c7; padding:7px 14px; border-radius:99px; font-weight:700; font-size:12.5px; cursor:pointer;">
						<i class="fa-solid fa-fire" style="color:#b8754c;"></i> <?php esc_html_e( 'Popular Events', 'tpd-tool' ); ?>
					</button>
					<button type="button" class="tpd-btn tpd-btn-sm tpd-events-mode-btn" data-ev-mode="calendar" style="background:#eeece4; color:#2d3748; border:1px solid #d6d1c7; padding:7px 14px; border-radius:99px; font-weight:700; font-size:12.5px; cursor:pointer;">
						<i class="fa-regular fa-calendar"></i> <?php esc_html_e( 'Events Calendar', 'tpd-tool' ); ?>
					</button>
				</div>

				<div class="tpd-ss-input-wrap" style="min-width:220px; background:#f3f4ee; border:1px solid #d6d1c7; border-radius:8px;">
					<i class="fa-solid fa-magnifying-glass"></i>
					<input type="text" id="tpd-events-hub-search" placeholder="<?php esc_attr_e( 'Filter events or cities...', 'tpd-tool' ); ?>">
				</div>
			</div>

			<?php if ( empty( $all_events ) ) : ?>
				<div class="tpd-empty-state-box" style="text-align:center; padding:44px 24px; background:#ffffff; border:1.5px dashed #d6d1c7; border-radius:14px;">
					<i class="fa-regular fa-calendar-days" style="font-size:32px; color:#9ca3af; margin-bottom:10px; display:block;"></i>
					<h4 style="margin:0 0 6px; font-size:16px; font-weight:700; color:#111827;"><?php esc_html_e( 'No Upcoming Events Scheduled', 'tpd-tool' ); ?></h4>
					<p style="margin:0; font-size:13px; color:#6b7280;"><?php esc_html_e( 'New trade conferences, partner webinars, and summits published by Admin will appear here.', 'tpd-tool' ); ?></p>
				</div>
			<?php else : ?>
				<!-- SECTION: FEATURED EVENTS -->
				<div class="tpd-ev-hub-section" data-ev-section="featured" style="margin-bottom:26px;">
					<h4 style="margin:0 0 12px; font-size:15px; font-weight:800; color:#1e5d6f; display:flex; align-items:center; gap:8px;">
						<i class="fa-solid fa-star" style="color:#c98a62;"></i> <?php esc_html_e( 'Featured Events', 'tpd-tool' ); ?>
					</h4>
					<div class="tpd-events-grid" style="grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));">
						<?php foreach ( $featured_events as $ev ) : ?>
							<?php echo self::render_event_card( $ev, $registered_ids, __( 'View Event', 'tpd-tool' ), __( 'Featured', 'tpd-tool' ) ); ?>
						<?php endforeach; ?>
					</div>
				</div>

				<!-- SECTION: POPULAR EVENTS -->
				<div class="tpd-ev-hub-section" data-ev-section="popular" style="margin-bottom:26px;">
					<h4 style="margin:0 0 12px; font-size:15px; font-weight:800; color:#1e5d6f; display:flex; align-items:center; gap:8px;">
						<i class="fa-solid fa-fire" style="color:#b8754c;"></i> <?php esc_html_e( 'Popular Events', 'tpd-tool' ); ?>
					</h4>
					<div class="tpd-events-grid" style="grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));">
						<?php foreach ( $popular_events as $ev ) : ?>
							<?php
							$pop_badge = $ev['registrations'] > 0
								? sprintf( __( '%d Attending', 'tpd-tool' ), (int) $ev['registrations'] )
								: __( 'Popular', 'tpd-tool' );
							echo self::render_event_card( $ev, $registered_ids, __( 'View Event', 'tpd-tool' ), $pop_badge );
							?>
						<?php endforeach; ?>
					</div>
				</div>

				<!-- SECTION: ALL UPCOMING EVENTS & WEBINARS -->
				<div class="tpd-ev-hub-section" data-ev-section="all" style="margin-bottom:20px;">
					<h4 style="margin:0 0 12px; font-size:15px; font-weight:800; color:#1e5d6f; display:flex; align-items:center; gap:8px;">
						<i class="fa-regular fa-calendar-check" style="color:#236a7f;"></i> <?php esc_html_e( 'All Upcoming Events & Webinars', 'tpd-tool' ); ?>
					</h4>
					<div class="tpd-events-grid" style="grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));">
						<?php foreach ( $all_events as $ev ) : ?>
							<?php echo self::render_event_card( $ev, $registered_ids, __( 'View Event', 'tpd-tool' ) ); ?>
						<?php endforeach; ?>
					</div>
				</div>

				<!-- SECTION: INTERACTIVE MONTHLY EVENTS CALENDAR -->
				<div class="tpd-ev-hub-section" data-ev-section="calendar" style="display:none;">
					<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:14px; background:#f3f4ee; padding:12px 16px; border-radius:10px; border:1px solid #e7e3db;">
						<div style="display:flex; gap:8px; align-items:center;">
							<button type="button" id="tpd-cal-prev-month" class="tpd-btn tpd-btn-sm tpd-btn-outline" style="padding:5px 10px;"><i class="fa-solid fa-chevron-left"></i></button>
							<strong id="tpd-cal-month-title" style="min-width:160px; text-align:center; font-size:15px; color:#1e5d6f;"></strong>
							<button type="button" id="tpd-cal-next-month" class="tpd-btn tpd-btn-sm tpd-btn-outline" style="padding:5px 10px;"><i class="fa-solid fa-chevron-right"></i></button>
						</div>
						<button type="button" id="tpd-cal-today-btn" class="tpd-btn tpd-btn-sm" style="background:#236a7f; color:#fff; border:none; padding:6px 12px; border-radius:6px; font-weight:700;"><?php esc_html_e( 'Today / Next Event', 'tpd-tool' ); ?></button>
					</div>
					<div id="tpd-events-calendar-grid" style="display:grid; grid-template-columns:repeat(7, minmax(0, 1fr)); border:1px solid #d6d1c7; border-radius:10px; overflow:hidden; background:#fff;"></div>
				</div>
			<?php endif; ?>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Single tpd_event Permalink Enhancer:
	 * Displays Date, Time, Location, Add to Calendar (.ics + Google Calendar), Register Button & Full Details.
	 */
	public static function filter_single_event_content( $content ) {
		if ( ! is_singular( 'tpd_event' ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}

		$pid       = get_the_ID();
		$start_raw = get_post_meta( $pid, '_tpd_event_start_date', true ) ?: get_post_meta( $pid, '_tpd_event_date', true );
		$end_raw   = get_post_meta( $pid, '_tpd_event_end_date', true ) ?: $start_raw;
		$start_iso = self::to_iso_date( $start_raw );
		$end_iso   = self::to_iso_date( $end_raw, $start_iso );
		$location  = get_post_meta( $pid, '_tpd_event_location', true ) ?: 'Virtual';
		$time      = get_post_meta( $pid, '_tpd_event_time', true ) ?: 'All Day';
		$series    = get_post_meta( $pid, '_tpd_event_series', true ) ?: 'Trade Event';
		$ext_url   = get_post_meta( $pid, '_tpd_event_url', true );
		$uid       = get_current_user_id();
		$is_reg    = $uid ? in_array( (int) $pid, array_map( 'absint', (array) get_user_meta( $uid, '_tpd_registered_events', true ) ), true ) : false;

		$ev_data = array(
			'id'        => $pid,
			'title'     => get_the_title( $pid ),
			'start_iso' => $start_iso,
			'end_iso'   => $end_iso,
			'location'  => $location,
			'details'   => wp_strip_all_tags( (string) $content ),
			'event_url' => ( $ext_url && '#' !== $ext_url ) ? $ext_url : get_permalink( $pid ),
		);
		$gcal_url = self::get_google_calendar_url( $ev_data );

		ob_start();
		?>
		<div class="tpd-single-event-meta-card" style="background:#f3f4ee; border:1px solid #d6d1c7; border-radius:14px; padding:22px; margin-bottom:22px;">
			<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:14px;">
				<span style="background:#e8f0f3; color:#236a7f; font-size:12px; font-weight:700; padding:4px 10px; border-radius:99px;"><?php echo esc_html( $series ); ?></span>
				<?php if ( $is_reg ) : ?>
					<span style="background:#dcfce7; color:#15803d; font-size:12px; font-weight:700; padding:4px 10px; border-radius:99px;"><i class="fa-solid fa-check"></i> <?php esc_html_e( 'Registered', 'tpd-tool' ); ?></span>
				<?php endif; ?>
			</div>
			<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:14px; margin-bottom:18px;">
				<div><small style="display:block; color:#6b7280; font-weight:700;"><?php esc_html_e( 'DATE', 'tpd-tool' ); ?></small><strong><?php echo esc_html( self::format_event_date( $start_iso ) . ( $end_iso !== $start_iso ? ' – ' . self::format_event_date( $end_iso ) : '' ) ); ?></strong></div>
				<div><small style="display:block; color:#6b7280; font-weight:700;"><?php esc_html_e( 'TIME', 'tpd-tool' ); ?></small><strong><?php echo esc_html( $time ); ?></strong></div>
				<div><small style="display:block; color:#6b7280; font-weight:700;"><?php esc_html_e( 'LOCATION', 'tpd-tool' ); ?></small><strong><?php echo esc_html( $location ); ?></strong></div>
			</div>
			<div style="display:flex; flex-wrap:wrap; gap:10px; align-items:center;">
				<?php if ( $uid ) : ?>
					<button type="button" class="tpd-btn tpd-btn-primary tpd-single-event-register-btn" data-event-id="<?php echo esc_attr( $pid ); ?>" data-ext-url="<?php echo esc_url( $ext_url && '#' !== $ext_url ? $ext_url : '' ); ?>" style="background:#236a7f; color:#fff; border:none; padding:10px 20px; border-radius:8px; font-weight:700; cursor:pointer;">
						<i class="fa-solid fa-ticket"></i> <?php echo $is_reg ? esc_html__( 'Registered', 'tpd-tool' ) : esc_html__( 'Register Now', 'tpd-tool' ); ?>
					</button>
				<?php elseif ( $ext_url && '#' !== $ext_url ) : ?>
					<a href="<?php echo esc_url( $ext_url ); ?>" target="_blank" rel="noopener noreferrer" class="tpd-btn tpd-btn-primary" style="background:#236a7f; color:#fff; padding:10px 20px; border-radius:8px; font-weight:700; text-decoration:none;"><i class="fa-solid fa-ticket"></i> <?php esc_html_e( 'Register Now', 'tpd-tool' ); ?></a>
				<?php endif; ?>
				<a href="<?php echo esc_url( $gcal_url ); ?>" target="_blank" rel="noopener noreferrer" class="tpd-btn tpd-btn-outline" style="border:1px solid #236a7f; color:#236a7f; background:#fff; padding:9px 16px; border-radius:8px; font-weight:700; text-decoration:none;">
					<i class="fa-regular fa-calendar-plus"></i> <?php esc_html_e( 'Add to Google Calendar', 'tpd-tool' ); ?>
				</a>
				<button type="button" class="tpd-btn tpd-btn-outline tpd-download-ics-btn" data-title="<?php echo esc_attr( $ev_data['title'] ); ?>" data-start-iso="<?php echo esc_attr( $start_iso ); ?>" data-end-iso="<?php echo esc_attr( $end_iso ); ?>" data-loc="<?php echo esc_attr( $location ); ?>" data-desc="<?php echo esc_attr( $ev_data['details'] ); ?>" style="border:1px solid #d6d1c7; background:#fff; color:#111827; padding:9px 16px; border-radius:8px; font-weight:700; cursor:pointer;">
					<i class="fa-solid fa-download"></i> <?php esc_html_e( 'Download .ICS', 'tpd-tool' ); ?>
				</button>
			</div>
		</div>
		<?php
		$meta_card = ob_get_clean();
		return $meta_card . $content;
	}
}

TPD_Tool_Events::init();
