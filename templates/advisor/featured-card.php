<?php
/**
 * Featured Travel Pro Card Template (Vertical Showcase Card with Hover Reveal: Email / Call / Inquire)
 * Used by [tpd_featured_advisors], [tpd_advisor_card card_style="featured"],
 * and TPD_Elementor_Featured_Advisors / TPD_Elementor_Advisor_Archive_Card.
 *
 * Expects optional $tpd_adv_card_args array.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$cargs         = isset( $tpd_adv_card_args ) && is_array( $tpd_adv_card_args ) ? $tpd_adv_card_args : array();
$card_post_id  = ! empty( $cargs['post_id'] ) ? absint( $cargs['post_id'] ) : get_the_ID();
$location_mode = ! empty( $cargs['location_mode'] ) ? sanitize_key( $cargs['location_mode'] ) : 'city_country';
$profile_base  = ! empty( $cargs['profile_base_url'] ) ? trim( (string) $cargs['profile_base_url'] ) : '';
$excerpt_words = isset( $cargs['excerpt_words'] ) ? max( 8, absint( $cargs['excerpt_words'] ) ) : 16;
$accent_color  = ! empty( $cargs['accent_color'] ) ? sanitize_hex_color( $cargs['accent_color'] ) : '#00808d';
$accent_color  = $accent_color ?: '#00808d';
$gold_color    = ! empty( $cargs['gold_color'] ) ? sanitize_hex_color( $cargs['gold_color'] ) : '#d4a017';
$gold_color    = $gold_color ?: '#d4a017';

$adv_post = $card_post_id ? get_post( $card_post_id ) : null;
if ( ! $adv_post || 'travel_advisor' !== $adv_post->post_type ) {
	return;
}

$adv_uid  = (int) get_post_meta( $card_post_id, 'tpd_assigned_user', true ) ?: (int) $adv_post->post_author;
$adv_user = $adv_uid ? get_userdata( $adv_uid ) : null;

$get_meta = function( $post_key, $user_key = '' ) use ( $card_post_id, $adv_uid ) {
	$uk = $user_key ?: $post_key;
	$v  = get_post_meta( $card_post_id, $post_key, true );
	if ( ( '' === $v || null === $v ) && $adv_uid ) {
		$v = get_user_meta( $adv_uid, $uk, true );
	}
	return ( '' !== $v && null !== $v ) ? (string) $v : '';
};

$full_name = '';
if ( $adv_user ) {
	$fn = trim( (string) $adv_user->first_name );
	$ln = trim( (string) $adv_user->last_name );
	$full_name = trim( $fn . ' ' . $ln ) ?: $adv_user->display_name;
}
$full_name   = $full_name ?: $adv_post->post_title;
$agency_name = $get_meta( 'tpd_agency_name' );
$role_title  = $get_meta( 'tpd_business_structure' );
$adv_email   = $adv_user ? (string) $adv_user->user_email : '';
$adv_phone   = $get_meta( 'tpd_phone' );
$tel_href    = $adv_phone ? 'tel:' . preg_replace( '/[^0-9\+]/', '', $adv_phone ) : '';
$mail_href   = $adv_email ? 'mailto:' . sanitize_email( $adv_email ) : '';

// Country & Privacy-Safe Public Location
$country_val = $get_meta( 'tpd_country' );
$loc_val     = $get_meta( 'tpd_location' );
$ag_addr_val = $get_meta( 'tpd_agency_address' );
$public_loc  = '';
if ( 'agency_address' === $location_mode && '' !== $ag_addr_val ) {
	$public_loc = $ag_addr_val;
} elseif ( 'country_only' !== $location_mode && '' !== $loc_val && ! preg_match( '/^\s*\d+/', $loc_val ) ) {
	$public_loc = $loc_val;
} elseif ( 'country_only' !== $location_mode && '' !== $ag_addr_val && ! preg_match( '/^\s*\d+/', $ag_addr_val ) ) {
	$public_loc = $ag_addr_val;
} elseif ( '' !== $country_val ) {
	$public_loc = $country_val;
}

// Media (Cover Banner + Avatar Headshot/Logo)
$headshot_url = $get_meta( 'tpd_headshot_url' );
$logo_url     = $get_meta( 'tpd_logo_url' );
$avatar_url   = $headshot_url ?: $logo_url;
$is_logo_only = ( ! $headshot_url && '' !== $logo_url );
$banner_url   = $get_meta( 'tpd_banner_url' );
if ( '' === $banner_url ) {
	$banner_url = 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=900&auto=format&fit=crop&q=80';
}

// Profile Permalink
$profile_url = get_permalink( $card_post_id );
if ( '' !== $profile_base ) {
	$profile_url = add_query_arg( 'advisor_id', $card_post_id, esc_url_raw( $profile_base ) );
}

// Specialties & Accolades Pills (Max 3 concise pills)
$style_terms = wp_get_object_terms( $card_post_id, 'travel_style', array( 'fields' => 'names' ) );
$dest_terms  = wp_get_object_terms( $card_post_id, 'travel_destination', array( 'fields' => 'names' ) );
$style_terms = is_wp_error( $style_terms ) ? array() : array_map( function( $n ) { return wp_specialchars_decode( $n, ENT_QUOTES ); }, (array) $style_terms );
$dest_terms  = is_wp_error( $dest_terms ) ? array() : array_map( function( $n ) { return wp_specialchars_decode( $n, ENT_QUOTES ); }, (array) $dest_terms );
$accolades   = array_filter( array_map( 'trim', explode( ',', $get_meta( 'tpd_accolades' ) ) ) );

$pill_items = array();
foreach ( array_merge( $style_terms, $dest_terms, $accolades ) as $item ) {
	if ( '' !== $item && ! in_array( $item, $pill_items, true ) ) {
		$pill_items[] = $item;
	}
	if ( count( $pill_items ) >= 3 ) {
		break;
	}
}

// Bio Excerpt
$raw_bio     = wp_strip_all_tags( (string) $adv_post->post_content );
$bio_trimmed = $raw_bio ? wp_trim_words( $raw_bio, $excerpt_words, '...' ) : '';

// Reviews Summary
$reviews       = get_post_meta( $card_post_id, 'tpd_advisor_reviews', true );
$reviews       = is_array( $reviews ) ? $reviews : array();
$reviews_count = count( $reviews );
$avg_rating    = 0;
if ( $reviews_count > 0 ) {
	$rsum = 0;
	foreach ( $reviews as $rv ) {
		$rsum += max( 1, min( 5, (int) ( $rv['rating'] ?? 5 ) ) );
	}
	$avg_rating = round( $rsum / $reviews_count, 1 );
}

// Tier Check
$adv_tier    = ( $adv_uid && function_exists( 'tpd_get_user_tier' ) ) ? tpd_get_user_tier( $adv_uid ) : 'basic';
$is_verified = ( 'premium' === $adv_tier || 'standard' === $adv_tier );

static $tpd_fc_assets_printed = false;
if ( ! $tpd_fc_assets_printed ) :
	$tpd_fc_assets_printed = true;
	$fc_nonce = wp_create_nonce( 'tpd_nonce' );
	$fc_ajax  = admin_url( 'admin-ajax.php' );
	?>
	<style>
		.tpd-fc-card, .tpd-fc-card *, .tpd-fc-modal, .tpd-fc-modal * { box-sizing: border-box; }
		.tpd-fc-card {
			--tpd-fc-accent: <?php echo esc_attr( $accent_color ); ?>;
			--tpd-fc-gold: <?php echo esc_attr( $gold_color ); ?>;
			position: relative;
			display: flex;
			flex-direction: column;
			justify-content: space-between;
			background: #ffffff;
			border-radius: 16px;
			border: 1px solid #e6ecf0;
			box-shadow: 0 6px 24px rgba(15, 23, 42, 0.06);
			overflow: hidden;
			min-height: 410px;
			font-family: 'Poppins', 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
			transition: transform 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease;
		}
		.tpd-fc-card:hover {
			transform: translateY(-4px);
			box-shadow: 0 16px 36px rgba(15, 23, 42, 0.14);
			border-color: rgba(0, 128, 141, 0.35);
		}
		.tpd-fc-stage {
			position: relative;
			flex: 1;
			display: flex;
			flex-direction: column;
			align-items: center;
			text-align: center;
			padding-bottom: 18px;
		}
		.tpd-fc-cover {
			position: relative;
			width: 100%;
			height: 128px;
			background-size: cover;
			background-position: center;
			background-color: #cbd5e1;
			z-index: 1;
		}
		.tpd-fc-cover::after {
			content: "";
			position: absolute;
			inset: 0;
			background: linear-gradient(180deg, rgba(15, 23, 42, 0.14) 0%, rgba(15, 23, 42, 0.32) 100%);
		}
		.tpd-fc-hover-bg {
			position: absolute;
			inset: 0;
			background-size: cover;
			background-position: center;
			opacity: 0;
			transition: opacity 0.28s ease;
			z-index: 3;
			pointer-events: none;
		}
		.tpd-fc-hover-bg::after {
			content: "";
			position: absolute;
			inset: 0;
			background: linear-gradient(180deg, rgba(15, 38, 46, 0.45) 0%, rgba(12, 34, 42, 0.82) 100%);
			backdrop-filter: blur(2.5px);
			-webkit-backdrop-filter: blur(2.5px);
		}
		.tpd-fc-card:hover .tpd-fc-hover-bg,
		.tpd-fc-card:focus-within .tpd-fc-hover-bg {
			opacity: 1;
		}
		.tpd-fc-avatar-wrap {
			position: relative;
			margin-top: -54px;
			width: 100px;
			height: 100px;
			border-radius: 50%;
			border: 4px solid #ffffff;
			background: #f1f5f9;
			box-shadow: 0 6px 18px rgba(15, 23, 42, 0.16);
			z-index: 4;
			flex-shrink: 0;
			display: flex;
			align-items: center;
			justify-content: center;
		}
		.tpd-fc-avatar-img {
			width: 100%;
			height: 100%;
			border-radius: 50%;
			object-fit: cover;
			display: block;
		}
		.tpd-fc-avatar-wrap.is-logo {
			background: #ffffff;
			padding: 10px;
		}
		.tpd-fc-avatar-wrap.is-logo .tpd-fc-avatar-img {
			object-fit: contain;
		}
		.tpd-fc-avatar-empty {
			color: #94a3b8;
			font-size: 36px;
		}
		.tpd-fc-verified {
			position: absolute;
			bottom: 2px;
			right: 2px;
			width: 24px;
			height: 24px;
			border-radius: 50%;
			background: var(--tpd-fc-accent);
			color: #ffffff;
			border: 2px solid #ffffff;
			display: inline-flex;
			align-items: center;
			justify-content: center;
			font-size: 11px;
			box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2);
		}
		.tpd-fc-content {
			position: relative;
			z-index: 2;
			width: 100%;
			padding: 12px 18px 0;
			transition: opacity 0.2s ease, transform 0.2s ease;
		}
		.tpd-fc-card:hover .tpd-fc-content,
		.tpd-fc-card:focus-within .tpd-fc-content {
			opacity: 0;
			transform: translateY(6px);
			pointer-events: none;
		}
		.tpd-fc-name {
			margin: 0 0 3px;
			font-size: 19px;
			font-weight: 700;
			color: #0f172a;
			line-height: 1.25;
		}
		.tpd-fc-name a {
			color: inherit;
			text-decoration: none;
		}
		.tpd-fc-subtitle {
			margin: 0 0 6px;
			font-size: 13px;
			color: #475569;
			font-weight: 500;
			line-height: 1.35;
		}
		.tpd-fc-subtitle strong {
			color: #1e293b;
			font-weight: 600;
		}
		.tpd-fc-loc {
			margin: 0 0 10px;
			font-size: 12.5px;
			color: #64748b;
			display: inline-flex;
			align-items: center;
			justify-content: center;
			gap: 5px;
		}
		.tpd-fc-loc i {
			color: var(--tpd-fc-accent);
		}
		.tpd-fc-bio {
			margin: 0 0 12px;
			font-size: 12.5px;
			color: #475569;
			line-height: 1.5;
			display: -webkit-box;
			-webkit-line-clamp: 2;
			-webkit-box-orient: vertical;
			overflow: hidden;
		}
		.tpd-fc-pills {
			display: flex;
			flex-wrap: wrap;
			justify-content: center;
			gap: 6px;
		}
		.tpd-fc-pill {
			display: inline-block;
			padding: 4px 10px;
			border-radius: 6px;
			border: 1px solid rgba(212, 160, 23, 0.45);
			background: #fffdf6;
			color: #334155;
			font-size: 11px;
			font-weight: 600;
			letter-spacing: 0.02em;
			line-height: 1.25;
		}
		.tpd-fc-hover-actions {
			position: absolute;
			top: 186px;
			left: 20px;
			right: 20px;
			bottom: 16px;
			z-index: 4;
			display: flex;
			flex-direction: column;
			justify-content: center;
			gap: 10px;
			opacity: 0;
			transform: translateY(10px);
			pointer-events: none;
			transition: opacity 0.24s ease, transform 0.24s ease;
		}
		.tpd-fc-card:hover .tpd-fc-hover-actions,
		.tpd-fc-card:focus-within .tpd-fc-hover-actions {
			opacity: 1;
			transform: translateY(0);
			pointer-events: auto;
		}
		.tpd-fc-action-btn {
			display: flex;
			align-items: center;
			justify-content: center;
			gap: 8px;
			width: 100%;
			padding: 10px 14px;
			border-radius: 8px;
			background: rgba(255, 255, 255, 0.96);
			border: 1.5px solid var(--tpd-fc-gold);
			color: #0f172a;
			font-family: inherit;
			font-size: 12.5px;
			font-weight: 700;
			letter-spacing: 0.07em;
			text-transform: uppercase;
			text-decoration: none;
			cursor: pointer;
			box-shadow: 0 4px 12px rgba(0, 0, 0, 0.16);
			transition: background-color 0.16s ease, color 0.16s ease, border-color 0.16s ease, transform 0.15s ease;
		}
		.tpd-fc-action-btn i {
			color: var(--tpd-fc-accent);
			font-size: 13px;
			transition: color 0.16s ease;
		}
		.tpd-fc-action-btn:hover {
			background: var(--tpd-fc-accent);
			border-color: var(--tpd-fc-accent);
			color: #ffffff;
			transform: translateY(-1px);
		}
		.tpd-fc-action-btn:hover i {
			color: #ffffff;
		}
		.tpd-fc-action-btn.is-inquire {
			background: var(--tpd-fc-accent);
			border-color: var(--tpd-fc-accent);
			color: #ffffff;
		}
		.tpd-fc-action-btn.is-inquire i {
			color: #ffffff;
		}
		.tpd-fc-action-btn.is-inquire:hover {
			background: #006670;
			border-color: #006670;
		}
		.tpd-fc-footer {
			position: relative;
			z-index: 5;
			display: flex;
			align-items: center;
			justify-content: space-between;
			gap: 10px;
			padding: 12px 18px;
			background: #ffffff;
			border-top: 1px solid #f1f5f9;
			font-size: 13px;
		}
		.tpd-fc-review-btn {
			background: none;
			border: none;
			padding: 0;
			font-family: inherit;
			font-size: 12.5px;
			font-weight: 600;
			color: #1e293b;
			cursor: pointer;
			display: inline-flex;
			align-items: center;
			gap: 5px;
		}
		.tpd-fc-review-btn:hover { color: var(--tpd-fc-accent); }
		.tpd-fc-star { color: #f5b916; }
		.tpd-fc-visit-link {
			display: inline-flex;
			align-items: center;
			gap: 5px;
			color: var(--tpd-fc-accent);
			font-weight: 700;
			font-size: 13px;
			text-decoration: none;
		}
		.tpd-fc-visit-link:hover {
			text-decoration: underline;
		}
		/* Modals */
		.tpd-fc-modal {
			display: none;
			position: fixed;
			inset: 0;
			z-index: 99999;
			background: rgba(15, 23, 42, 0.58);
			align-items: center;
			justify-content: center;
			padding: 20px;
		}
		.tpd-fc-modal.is-open { display: flex; }
		.tpd-fc-modal-box {
			position: relative;
			width: 100%;
			max-width: 470px;
			background: #ffffff;
			border-radius: 12px;
			padding: 24px 26px;
			box-shadow: 0 24px 48px rgba(0, 0, 0, 0.24);
			font-family: 'Poppins', 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
		}
		.tpd-fc-modal-close {
			position: absolute;
			top: 12px;
			right: 14px;
			background: none;
			border: none;
			font-size: 22px;
			color: #94a3b8;
			cursor: pointer;
		}
		.tpd-fc-input, .tpd-fc-textarea, .tpd-fc-select {
			width: 100%;
			padding: 10px 12px;
			border: 1px solid #cbd5e1;
			border-radius: 6px;
			font-size: 13px;
			font-family: inherit;
			margin-bottom: 10px;
		}
		.tpd-fc-submit {
			width: 100%;
			padding: 11px 16px;
			border: none;
			border-radius: 6px;
			background: #00808d;
			color: #ffffff;
			font-size: 12.5px;
			font-weight: 700;
			letter-spacing: 0.06em;
			text-transform: uppercase;
			cursor: pointer;
		}
		.tpd-fc-status {
			display: none;
			padding: 8px 12px;
			border-radius: 6px;
			font-size: 12px;
			margin-bottom: 10px;
		}
		.tpd-fc-status.is-ok { display: block; background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
		.tpd-fc-status.is-err { display: block; background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
	</style>

	<div id="tpd-fc-inquiry-modal" class="tpd-fc-modal" role="dialog" aria-modal="true" data-ajax-url="<?php echo esc_url( $fc_ajax ); ?>" data-nonce="<?php echo esc_attr( $fc_nonce ); ?>">
		<div class="tpd-fc-modal-box">
			<button type="button" class="tpd-fc-modal-close" aria-label="<?php esc_attr_e( 'Close', 'tpd-tool' ); ?>">&times;</button>
			<h3 style="margin:0 0 4px; font-size:17px; font-weight:700; color:#1e293b;" data-fc-inq-title><?php esc_html_e( 'Inquire with Advisor', 'tpd-tool' ); ?></h3>
			<p style="margin:0 0 14px; font-size:12.5px; color:#64748b;"><?php esc_html_e( 'Share your travel plans and receive a personalized response.', 'tpd-tool' ); ?></p>
			<form id="tpd-fc-inquiry-form">
				<input type="hidden" name="advisor_id" id="tpd-fc-inq-advisor-id" value="">
				<input type="text" name="traveler_name" required placeholder="<?php esc_attr_e( 'Your Name *', 'tpd-tool' ); ?>" class="tpd-fc-input">
				<input type="email" name="traveler_email" required placeholder="<?php esc_attr_e( 'Email Address *', 'tpd-tool' ); ?>" class="tpd-fc-input">
				<input type="text" name="destination" required placeholder="<?php esc_attr_e( 'Destination(s) of Interest *', 'tpd-tool' ); ?>" class="tpd-fc-input">
				<input type="text" name="travel_dates" placeholder="<?php esc_attr_e( 'Estimated Travel Dates', 'tpd-tool' ); ?>" class="tpd-fc-input">
				<textarea name="message" rows="3" required placeholder="<?php esc_attr_e( 'Tell us about your ideal trip... *', 'tpd-tool' ); ?>" class="tpd-fc-textarea"></textarea>
				<div class="tpd-fc-status" id="tpd-fc-inq-status"></div>
				<button type="submit" class="tpd-fc-submit"><?php esc_html_e( 'Send Inquiry', 'tpd-tool' ); ?></button>
			</form>
		</div>
	</div>

	<div id="tpd-fc-review-modal" class="tpd-fc-modal" role="dialog" aria-modal="true" data-ajax-url="<?php echo esc_url( $fc_ajax ); ?>" data-nonce="<?php echo esc_attr( $fc_nonce ); ?>">
		<div class="tpd-fc-modal-box">
			<button type="button" class="tpd-fc-modal-close" aria-label="<?php esc_attr_e( 'Close', 'tpd-tool' ); ?>">&times;</button>
			<h3 style="margin:0 0 4px; font-size:17px; font-weight:700; color:#1e293b;" data-fc-rev-title><?php esc_html_e( 'Write a Client Review', 'tpd-tool' ); ?></h3>
			<p style="margin:0 0 14px; font-size:12.5px; color:#64748b;"><?php esc_html_e( 'Share your experience working with this travel specialist.', 'tpd-tool' ); ?></p>
			<form id="tpd-fc-review-form">
				<input type="hidden" name="advisor_post_id" id="tpd-fc-rev-post-id" value="">
				<input type="text" name="reviewer_name" required placeholder="<?php esc_attr_e( 'Your Name *', 'tpd-tool' ); ?>" class="tpd-fc-input">
				<input type="text" name="trip_info" placeholder="<?php esc_attr_e( 'Trip Details (e.g., Europe River Cruise)', 'tpd-tool' ); ?>" class="tpd-fc-input">
				<select name="rating" class="tpd-fc-select">
					<option value="5">★★★★★ (5/5)</option>
					<option value="4">★★★★☆ (4/5)</option>
					<option value="3">★★★☆☆ (3/5)</option>
					<option value="2">★★☆☆☆ (2/5)</option>
					<option value="1">★☆☆☆☆ (1/5)</option>
				</select>
				<textarea name="comment" rows="3" required placeholder="<?php esc_attr_e( 'Write your review... *', 'tpd-tool' ); ?>" class="tpd-fc-textarea"></textarea>
				<div class="tpd-fc-status" id="tpd-fc-rev-status"></div>
				<button type="submit" class="tpd-fc-submit"><?php esc_html_e( 'Submit Review', 'tpd-tool' ); ?></button>
			</form>
		</div>
	</div>

	<script>
	(function() {
		if (window.tpdFcCardInit) return;
		window.tpdFcCardInit = true;

		var inqModal = document.getElementById('tpd-fc-inquiry-modal');
		var revModal = document.getElementById('tpd-fc-review-modal');

		document.addEventListener('click', function(e) {
			var inqBtn = e.target.closest('.tpd-fc-open-inquire');
			if (inqBtn && inqModal) {
				e.preventDefault();
				document.getElementById('tpd-fc-inq-advisor-id').value = inqBtn.getAttribute('data-advisor-target') || '';
				var t = inqModal.querySelector('[data-fc-inq-title]');
				if (t) t.textContent = 'Inquire with ' + (inqBtn.getAttribute('data-advisor-name') || 'Advisor');
				var st = document.getElementById('tpd-fc-inq-status');
				if (st) { st.className = 'tpd-fc-status'; st.textContent = ''; }
				inqModal.classList.add('is-open');
				return;
			}

			var revBtn = e.target.closest('.tpd-fc-open-review');
			if (revBtn && revModal) {
				e.preventDefault();
				document.getElementById('tpd-fc-rev-post-id').value = revBtn.getAttribute('data-advisor-post') || '';
				var rt = revModal.querySelector('[data-fc-rev-title]');
				if (rt) rt.textContent = 'Review ' + (revBtn.getAttribute('data-advisor-name') || 'Advisor');
				var rst = document.getElementById('tpd-fc-rev-status');
				if (rst) { rst.className = 'tpd-fc-status'; rst.textContent = ''; }
				revModal.classList.add('is-open');
				return;
			}

			if (e.target.classList.contains('tpd-fc-modal') || e.target.classList.contains('tpd-fc-modal-close')) {
				if (inqModal) inqModal.classList.remove('is-open');
				if (revModal) revModal.classList.remove('is-open');
			}
		});

		var inqForm = document.getElementById('tpd-fc-inquiry-form');
		if (inqForm && inqModal) {
			inqForm.addEventListener('submit', function(e) {
				e.preventDefault();
				var st  = document.getElementById('tpd-fc-inq-status');
				var btn = inqForm.querySelector('button[type="submit"]');
				btn.disabled = true;
				var fd = new FormData(inqForm);
				fd.append('action', 'tpd_submit_client_inquiry');
				fd.append('nonce', inqModal.getAttribute('data-nonce'));
				fetch(inqModal.getAttribute('data-ajax-url'), { method: 'POST', body: fd })
					.then(function(r) { return r.json(); })
					.then(function(res) {
						btn.disabled = false;
						if (res && res.success) {
							st.className = 'tpd-fc-status is-ok';
							st.textContent = (res.data && res.data.message) || 'Inquiry sent successfully!';
							inqForm.reset();
						} else {
							st.className = 'tpd-fc-status is-err';
							st.textContent = (res && res.data && res.data.message) || 'Could not send inquiry.';
						}
					})
					.catch(function() {
						btn.disabled = false;
						st.className = 'tpd-fc-status is-err';
						st.textContent = 'Connection error. Please try again.';
					});
			});
		}

		var revForm = document.getElementById('tpd-fc-review-form');
		if (revForm && revModal) {
			revForm.addEventListener('submit', function(e) {
				e.preventDefault();
				var st  = document.getElementById('tpd-fc-rev-status');
				var btn = revForm.querySelector('button[type="submit"]');
				btn.disabled = true;
				var fd = new FormData(revForm);
				fd.append('action', 'tpd_submit_advisor_review');
				fd.append('nonce', revModal.getAttribute('data-nonce'));
				fetch(revModal.getAttribute('data-ajax-url'), { method: 'POST', body: fd })
					.then(function(r) { return r.json(); })
					.then(function(res) {
						btn.disabled = false;
						if (res && res.success) {
							st.className = 'tpd-fc-status is-ok';
							st.textContent = (res.data && res.data.message) || 'Review posted! Refreshing...';
							revForm.reset();
						} else {
							st.className = 'tpd-fc-status is-err';
							st.textContent = (res && res.data && res.data.message) || 'Could not submit review.';
						}
					})
					.catch(function() {
						btn.disabled = false;
						st.className = 'tpd-fc-status is-err';
						st.textContent = 'Connection error. Please try again.';
					});
			});
		}
	})();
	</script>
<?php endif; ?>

<article class="tpd-fc-card"
         style="--tpd-fc-accent: <?php echo esc_attr( $accent_color ); ?>; --tpd-fc-gold: <?php echo esc_attr( $gold_color ); ?>;"
         data-post-id="<?php echo esc_attr( $card_post_id ); ?>">

	<div class="tpd-fc-stage">
		<div class="tpd-fc-cover" style="background-image: url('<?php echo esc_url( $banner_url ); ?>');"></div>
		<div class="tpd-fc-hover-bg" style="background-image: url('<?php echo esc_url( $banner_url ); ?>');"></div>

		<div class="tpd-fc-avatar-wrap <?php echo $is_logo_only ? 'is-logo' : ''; ?>">
			<?php if ( $avatar_url ) : ?>
				<img src="<?php echo esc_url( $avatar_url ); ?>" alt="<?php echo esc_attr( $full_name ); ?>" class="tpd-fc-avatar-img">
			<?php else : ?>
				<i class="fa-regular fa-user tpd-fc-avatar-empty" aria-hidden="true"></i>
			<?php endif; ?>
			<?php if ( $is_verified ) : ?>
				<span class="tpd-fc-verified" title="<?php esc_attr_e( 'Verified Travel Pro', 'tpd-tool' ); ?>">
					<i class="fa-solid fa-check" aria-hidden="true"></i>
				</span>
			<?php endif; ?>
		</div>

		<div class="tpd-fc-content">
			<h3 class="tpd-fc-name">
				<a href="<?php echo esc_url( $profile_url ); ?>"><?php echo esc_html( $full_name ); ?></a>
			</h3>

			<?php if ( $role_title || $agency_name ) : ?>
				<p class="tpd-fc-subtitle">
					<?php if ( $role_title && $agency_name ) : ?>
						<?php echo esc_html( $role_title ); ?> &bull; <strong><?php echo esc_html( $agency_name ); ?></strong>
					<?php else : ?>
						<strong><?php echo esc_html( $agency_name ?: $role_title ); ?></strong>
					<?php endif; ?>
				</p>
			<?php endif; ?>

			<?php if ( '' !== $public_loc ) : ?>
				<p class="tpd-fc-loc">
					<i class="fa-solid fa-location-dot" aria-hidden="true"></i>
					<span><?php echo esc_html( $public_loc ); ?></span>
				</p>
			<?php endif; ?>

			<?php if ( '' !== $bio_trimmed ) : ?>
				<p class="tpd-fc-bio"><?php echo esc_html( $bio_trimmed ); ?></p>
			<?php endif; ?>

			<?php if ( ! empty( $pill_items ) ) : ?>
				<div class="tpd-fc-pills">
					<?php foreach ( $pill_items as $pill ) : ?>
						<span class="tpd-fc-pill"><?php echo esc_html( strtoupper( $pill ) ); ?></span>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>

		<div class="tpd-fc-hover-actions">
			<?php if ( '' !== $mail_href ) : ?>
				<a href="<?php echo esc_url( $mail_href ); ?>" class="tpd-fc-action-btn">
					<i class="fa-regular fa-envelope" aria-hidden="true"></i>
					<span><?php esc_html_e( 'Email', 'tpd-tool' ); ?></span>
				</a>
			<?php endif; ?>

			<?php if ( '' !== $tel_href ) : ?>
				<a href="<?php echo esc_url( $tel_href ); ?>" class="tpd-fc-action-btn">
					<i class="fa-solid fa-phone" aria-hidden="true"></i>
					<span><?php esc_html_e( 'Call', 'tpd-tool' ); ?></span>
				</a>
			<?php endif; ?>

			<button type="button"
			        class="tpd-fc-action-btn is-inquire tpd-fc-open-inquire"
			        data-advisor-target="<?php echo esc_attr( $adv_uid ?: $card_post_id ); ?>"
			        data-advisor-name="<?php echo esc_attr( $full_name ); ?>">
				<i class="fa-regular fa-paper-plane" aria-hidden="true"></i>
				<span><?php esc_html_e( 'Inquire', 'tpd-tool' ); ?></span>
			</button>
		</div>
	</div>

	<div class="tpd-fc-footer">
		<button type="button"
		        class="tpd-fc-review-btn tpd-fc-open-review"
		        data-advisor-post="<?php echo esc_attr( $card_post_id ); ?>"
		        data-advisor-name="<?php echo esc_attr( $full_name ); ?>">
			<?php if ( $reviews_count > 0 ) : ?>
				<i class="fa-solid fa-star tpd-fc-star" aria-hidden="true"></i>
				<span><?php echo esc_html( number_format( $avg_rating, 1 ) . ' (' . $reviews_count . ')' ); ?></span>
			<?php else : ?>
				<span><?php esc_html_e( 'No review', 'tpd-tool' ); ?></span>
				<i class="fa-solid fa-star tpd-fc-star" aria-hidden="true"></i>
			<?php endif; ?>
		</button>

		<a href="<?php echo esc_url( $profile_url ); ?>" class="tpd-fc-visit-link">
			<span><?php esc_html_e( 'Visit Profile', 'tpd-tool' ); ?></span>
			<i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
		</a>
	</div>
</article>
<?php
