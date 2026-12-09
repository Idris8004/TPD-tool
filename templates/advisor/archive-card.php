<?php
/**
 * Single Travel Advisor Archive Card Template (Pixel-Matched to Archive Card Spec)
 * Used by [tpd_advisor_card], TPD_Elementor_Advisor_Archive_Card (Elementor Loop Grid),
 * and inside [tpd_advisor_directory] / TPD_Elementor_Advisor_Directory.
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
$excerpt_words = isset( $cargs['excerpt_words'] ) ? max( 8, absint( $cargs['excerpt_words'] ) ) : 24;
$show_socials  = ! isset( $cargs['show_socials'] ) || 'no' !== $cargs['show_socials'];
$accent_color  = ! empty( $cargs['accent_color'] ) ? sanitize_hex_color( $cargs['accent_color'] ) : '#00808d';
$accent_color  = $accent_color ?: '#00808d';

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
$adv_email   = $adv_user ? (string) $adv_user->user_email : '';
$adv_phone   = $get_meta( 'tpd_phone' );
$tel_href    = $adv_phone ? 'tel:' . preg_replace( '/[^0-9\+]/', '', $adv_phone ) : '';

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

// Headshot / Logo Thumbnail
$headshot_url = $get_meta( 'tpd_headshot_url' );
$logo_url     = $get_meta( 'tpd_logo_url' );
$thumb_url    = $headshot_url ?: $logo_url;
$is_logo_only = ( ! $headshot_url && '' !== $logo_url );

// Profile Permalink (optional custom Elementor profile URL base)
$profile_url = get_permalink( $card_post_id );
if ( '' !== $profile_base ) {
	$profile_url = add_query_arg( 'advisor_id', $card_post_id, esc_url_raw( $profile_base ) );
}

// Taxonomies & Suppliers
$dest_term_objs    = wp_get_object_terms( $card_post_id, 'travel_destination' );
$style_term_objs   = wp_get_object_terms( $card_post_id, 'travel_style' );
$country_term_objs = wp_get_object_terms( $card_post_id, 'advisor_country' );
$dest_term_objs    = is_wp_error( $dest_term_objs ) ? array() : (array) $dest_term_objs;
$style_term_objs   = is_wp_error( $style_term_objs ) ? array() : (array) $style_term_objs;
$country_term_objs = is_wp_error( $country_term_objs ) ? array() : (array) $country_term_objs;

$dest_terms       = array_map( function( $t ) { return wp_specialchars_decode( $t->name, ENT_QUOTES ); }, $dest_term_objs );
$style_terms      = array_map( function( $t ) { return wp_specialchars_decode( $t->name, ENT_QUOTES ); }, $style_term_objs );
$dest_filter_str  = implode( ', ', array_merge( $dest_terms, wp_list_pluck( $dest_term_objs, 'slug' ) ) );
$style_filter_str = implode( ', ', array_merge( $style_terms, wp_list_pluck( $style_term_objs, 'slug' ) ) );
$country_filter   = trim( implode( ', ', array_filter( array_merge( array( $country_val ), wp_list_pluck( $country_term_objs, 'name' ), wp_list_pluck( $country_term_objs, 'slug' ) ) ) ) );
$pref_supps       = $get_meta( 'tpd_preferred_suppliers' );

// Excerpt
$raw_bio     = wp_strip_all_tags( (string) $adv_post->post_content );
$bio_trimmed = $raw_bio ? wp_trim_words( $raw_bio, $excerpt_words, '' ) : '';

// Socials
$socials = array(
	'facebook'  => array( 'url' => $get_meta( 'tpd_social_facebook' ),  'icon' => 'fa-brands fa-facebook-f',  'label' => 'Facebook' ),
	'youtube'   => array( 'url' => $get_meta( 'tpd_social_youtube' ),   'icon' => 'fa-brands fa-youtube',     'label' => 'YouTube' ),
	'instagram' => array( 'url' => $get_meta( 'tpd_social_instagram' ), 'icon' => 'fa-brands fa-instagram',   'label' => 'Instagram' ),
	'linkedin'  => array( 'url' => $get_meta( 'tpd_social_linkedin' ),  'icon' => 'fa-brands fa-linkedin-in', 'label' => 'LinkedIn' ),
);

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

$adv_tier    = ( $adv_uid && function_exists( 'tpd_get_user_tier' ) ) ? tpd_get_user_tier( $adv_uid ) : 'basic';
$tier_weight = array( 'premium' => 3, 'standard' => 2, 'basic' => 1 );
$t_weight    = $tier_weight[ $adv_tier ] ?? 1;

static $tpd_adv_card_assets_printed = false;
if ( ! $tpd_adv_card_assets_printed ) :
	$tpd_adv_card_assets_printed = true;
	$shared_nonce = wp_create_nonce( 'tpd_nonce' );
	$shared_ajax  = admin_url( 'admin-ajax.php' );
	?>
	<style>
		.tpd-ac-card, .tpd-ac-card *, .tpd-ac-modal, .tpd-ac-modal * { box-sizing: border-box; }
		.tpd-ac-card {
			--tpd-ac-accent: <?php echo esc_attr( $accent_color ); ?>;
			display: flex;
			align-items: flex-start;
			gap: 24px;
			padding: 24px 0;
			border-bottom: 1px solid #e5e7eb;
			background: #ffffff;
			font-family: 'Poppins', 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
		}
		.tpd-ac-left {
			width: 170px;
			flex-shrink: 0;
			display: flex;
			flex-direction: column;
			align-items: center;
		}
		.tpd-ac-thumb {
			width: 170px;
			height: 170px;
			border-radius: 14px;
			overflow: hidden;
			background: #f3f4f6;
			display: flex;
			align-items: center;
			justify-content: center;
			box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
		}
		.tpd-ac-thumb img {
			width: 100%;
			height: 100%;
			object-fit: cover;
			display: block;
		}
		.tpd-ac-thumb.is-logo {
			background: #ffffff;
			border: 1px solid #eef2f6;
			padding: 12px;
		}
		.tpd-ac-thumb.is-logo img {
			object-fit: contain;
		}
		.tpd-ac-thumb-empty {
			color: #cbd5e1;
			font-size: 46px;
		}
		.tpd-ac-review-cta {
			margin-top: 8px;
			background: none;
			border: none;
			padding: 0;
			color: var(--tpd-ac-accent);
			font-size: 11.5px;
			font-weight: 500;
			cursor: pointer;
			text-align: center;
			line-height: 1.3;
		}
		.tpd-ac-review-cta:hover { text-decoration: underline; }
		.tpd-ac-stars-inline {
			color: #fbbf24;
			font-size: 11px;
			margin-right: 4px;
		}
		.tpd-ac-body {
			flex: 1;
			min-width: 0;
		}
		.tpd-ac-head {
			display: flex;
			justify-content: space-between;
			align-items: flex-start;
			gap: 12px;
		}
		.tpd-ac-name {
			margin: 0;
			font-size: 22px;
			font-weight: 700;
			line-height: 1.25;
		}
		.tpd-ac-name a {
			color: var(--tpd-ac-accent);
			text-decoration: none;
		}
		.tpd-ac-name a:hover { text-decoration: underline; }
		.tpd-ac-agency {
			margin: 2px 0 0;
			font-size: 14.5px;
			font-weight: 600;
			color: #1f2937;
		}
		.tpd-ac-loc {
			margin: 3px 0 0;
			font-size: 12.5px;
			color: #4b5563;
			display: flex;
			align-items: center;
			gap: 6px;
		}
		.tpd-ac-loc i { color: var(--tpd-ac-accent); font-size: 12px; }
		.tpd-ac-socials {
			display: flex;
			align-items: center;
			gap: 6px;
			flex-shrink: 0;
		}
		.tpd-ac-soc-btn {
			width: 24px;
			height: 24px;
			border-radius: 50%;
			background: #f1f5f9;
			color: #475569;
			display: inline-flex;
			align-items: center;
			justify-content: center;
			font-size: 10px;
			text-decoration: none;
			transition: background-color 0.15s ease, color 0.15s ease;
		}
		.tpd-ac-soc-btn:hover {
			background: var(--tpd-ac-accent);
			color: #ffffff;
		}
		.tpd-ac-specs-grid {
			display: grid;
			grid-template-columns: repeat(2, minmax(0, 1fr));
			gap: 18px;
			margin: 12px 0 10px;
		}
		.tpd-ac-spec-item {
			display: flex;
			align-items: flex-start;
			gap: 9px;
			min-width: 0;
		}
		.tpd-ac-spec-icon {
			color: var(--tpd-ac-accent);
			width: 20px;
			height: 20px;
			flex-shrink: 0;
			margin-top: 2px;
		}
		.tpd-ac-spec-lbl {
			display: block;
			font-size: 11px;
			font-weight: 700;
			color: #6b7280;
			margin-bottom: 1px;
		}
		.tpd-ac-spec-val {
			display: block;
			font-size: 11.5px;
			color: #6b7280;
			line-height: 1.45;
		}
		.tpd-ac-excerpt {
			margin: 0 0 14px;
			font-size: 12px;
			color: #4b5563;
			line-height: 1.6;
		}
		.tpd-ac-readmore {
			color: var(--tpd-ac-accent);
			font-weight: 700;
			text-decoration: none;
		}
		.tpd-ac-readmore:hover { text-decoration: underline; }
		.tpd-ac-actions {
			display: grid;
			grid-template-columns: repeat(4, minmax(0, 1fr));
			gap: 12px;
		}
		.tpd-ac-btn {
			display: inline-flex;
			align-items: center;
			justify-content: center;
			padding: 8px 10px;
			border: 1px solid var(--tpd-ac-accent);
			border-radius: 4px;
			background: #ffffff;
			color: #111827;
			font-size: 11px;
			font-weight: 600;
			letter-spacing: 0.05em;
			text-transform: uppercase;
			text-decoration: none;
			cursor: pointer;
			transition: background-color 0.15s ease, color 0.15s ease;
		}
		.tpd-ac-btn:hover {
			background: var(--tpd-ac-accent);
			color: #ffffff;
		}

		/* Shared Modals */
		.tpd-ac-modal {
			position: fixed;
			inset: 0;
			z-index: 99999;
			display: none;
			align-items: center;
			justify-content: center;
			padding: 16px;
			background: rgba(1, 50, 67, 0.58);
			backdrop-filter: blur(3px);
			font-family: 'Poppins', 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
		}
		.tpd-ac-modal.is-open { display: flex; }
		.tpd-ac-modal-box {
			background: #ffffff;
			border-radius: 10px;
			max-width: 470px;
			width: 100%;
			padding: 24px;
			box-shadow: 0 20px 50px rgba(0, 0, 0, 0.25);
			position: relative;
		}
		.tpd-ac-modal-close {
			position: absolute;
			top: 12px;
			right: 14px;
			background: none;
			border: none;
			font-size: 20px;
			color: #94a3b8;
			cursor: pointer;
		}
		.tpd-ac-input, .tpd-ac-textarea, .tpd-ac-select {
			width: 100%;
			padding: 9px 12px;
			border: 1px solid #cbd5e1;
			border-radius: 5px;
			font-size: 12.5px;
			font-family: inherit;
			margin-bottom: 10px;
		}
		.tpd-ac-submit {
			width: 100%;
			padding: 10px 16px;
			border: none;
			border-radius: 5px;
			background: #00808d;
			color: #ffffff;
			font-size: 11.5px;
			font-weight: 700;
			letter-spacing: 0.06em;
			text-transform: uppercase;
			cursor: pointer;
		}
		.tpd-ac-status {
			display: none;
			padding: 8px 12px;
			border-radius: 5px;
			font-size: 12px;
			margin-bottom: 10px;
		}
		.tpd-ac-status.is-ok { display: block; background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
		.tpd-ac-status.is-err { display: block; background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }

		@media (max-width: 720px) {
			.tpd-ac-card { flex-direction: column; }
			.tpd-ac-left { width: 100%; align-items: flex-start; }
			.tpd-ac-specs-grid { grid-template-columns: 1fr; gap: 10px; }
			.tpd-ac-actions { grid-template-columns: repeat(2, minmax(0, 1fr)); }
		}
	</style>

	<!-- Shared Archive Card Inquiry Modal -->
	<div id="tpd-ac-inquiry-modal" class="tpd-ac-modal" role="dialog" aria-modal="true" data-ajax-url="<?php echo esc_url( $shared_ajax ); ?>" data-nonce="<?php echo esc_attr( $shared_nonce ); ?>">
		<div class="tpd-ac-modal-box">
			<button type="button" class="tpd-ac-modal-close" aria-label="<?php esc_attr_e( 'Close', 'tpd-tool' ); ?>">&times;</button>
			<h3 style="margin:0 0 4px; font-size:17px; font-weight:700; color:#1e293b;" data-ac-inq-title><?php esc_html_e( 'Inquire with Advisor', 'tpd-tool' ); ?></h3>
			<p style="margin:0 0 14px; font-size:12px; color:#64748b;"><?php esc_html_e( 'Share your travel plans and receive a personalized response.', 'tpd-tool' ); ?></p>
			<form id="tpd-ac-inquiry-form">
				<input type="hidden" name="advisor_id" id="tpd-ac-inq-advisor-id" value="">
				<input type="text" name="traveler_name" required placeholder="<?php esc_attr_e( 'Your Name *', 'tpd-tool' ); ?>" class="tpd-ac-input">
				<input type="email" name="traveler_email" required placeholder="<?php esc_attr_e( 'Email Address *', 'tpd-tool' ); ?>" class="tpd-ac-input">
				<input type="text" name="destination" required placeholder="<?php esc_attr_e( 'Destination(s) of Interest *', 'tpd-tool' ); ?>" class="tpd-ac-input">
				<input type="text" name="travel_dates" placeholder="<?php esc_attr_e( 'Estimated Travel Dates', 'tpd-tool' ); ?>" class="tpd-ac-input">
				<textarea name="message" rows="3" required placeholder="<?php esc_attr_e( 'Tell us about your ideal trip... *', 'tpd-tool' ); ?>" class="tpd-ac-textarea"></textarea>
				<div class="tpd-ac-status" id="tpd-ac-inq-status"></div>
				<button type="submit" class="tpd-ac-submit"><?php esc_html_e( 'Send Inquiry', 'tpd-tool' ); ?></button>
			</form>
		</div>
	</div>

	<!-- Shared Archive Card Review Modal -->
	<div id="tpd-ac-review-modal" class="tpd-ac-modal" role="dialog" aria-modal="true" data-ajax-url="<?php echo esc_url( $shared_ajax ); ?>" data-nonce="<?php echo esc_attr( $shared_nonce ); ?>">
		<div class="tpd-ac-modal-box">
			<button type="button" class="tpd-ac-modal-close" aria-label="<?php esc_attr_e( 'Close', 'tpd-tool' ); ?>">&times;</button>
			<h3 style="margin:0 0 4px; font-size:17px; font-weight:700; color:#1e293b;" data-ac-rev-title><?php esc_html_e( 'Write a Client Review', 'tpd-tool' ); ?></h3>
			<p style="margin:0 0 14px; font-size:12px; color:#64748b;"><?php esc_html_e( 'Share your experience working with this travel specialist.', 'tpd-tool' ); ?></p>
			<form id="tpd-ac-review-form">
				<input type="hidden" name="advisor_post_id" id="tpd-ac-rev-post-id" value="">
				<input type="text" name="reviewer_name" required placeholder="<?php esc_attr_e( 'Your Name *', 'tpd-tool' ); ?>" class="tpd-ac-input">
				<input type="text" name="trip_info" placeholder="<?php esc_attr_e( 'Destination / Trip Year', 'tpd-tool' ); ?>" class="tpd-ac-input">
				<select name="rating" class="tpd-ac-select">
					<option value="5">★★★★★ (5/5)</option>
					<option value="4">★★★★☆ (4/5)</option>
					<option value="3">★★★☆☆ (3/5)</option>
					<option value="2">★★☆☆☆ (2/5)</option>
					<option value="1">★☆☆☆☆ (1/5)</option>
				</select>
				<textarea name="comment" rows="3" required placeholder="<?php esc_attr_e( 'Write your review... *', 'tpd-tool' ); ?>" class="tpd-ac-textarea"></textarea>
				<div class="tpd-ac-status" id="tpd-ac-rev-status"></div>
				<button type="submit" class="tpd-ac-submit"><?php esc_html_e( 'Submit Review', 'tpd-tool' ); ?></button>
			</form>
		</div>
	</div>

	<script>
	(function() {
		if (window.tpdAcCardInit) return;
		window.tpdAcCardInit = true;

		var inqModal = document.getElementById('tpd-ac-inquiry-modal');
		var revModal = document.getElementById('tpd-ac-review-modal');

		document.addEventListener('click', function(e) {
			var inqBtn = e.target.closest('.tpd-ac-open-inquire');
			if (inqBtn && inqModal) {
				e.preventDefault();
				document.getElementById('tpd-ac-inq-advisor-id').value = inqBtn.getAttribute('data-advisor-target') || '';
				var t = inqModal.querySelector('[data-ac-inq-title]');
				if (t) t.textContent = 'Inquire with ' + (inqBtn.getAttribute('data-advisor-name') || 'Advisor');
				var st = document.getElementById('tpd-ac-inq-status');
				if (st) { st.className = 'tpd-ac-status'; st.textContent = ''; }
				inqModal.classList.add('is-open');
				return;
			}

			var revBtn = e.target.closest('.tpd-ac-open-review');
			if (revBtn && revModal) {
				e.preventDefault();
				document.getElementById('tpd-ac-rev-post-id').value = revBtn.getAttribute('data-advisor-post') || '';
				var rt = revModal.querySelector('[data-ac-rev-title]');
				if (rt) rt.textContent = 'Review ' + (revBtn.getAttribute('data-advisor-name') || 'Advisor');
				var rst = document.getElementById('tpd-ac-rev-status');
				if (rst) { rst.className = 'tpd-ac-status'; rst.textContent = ''; }
				revModal.classList.add('is-open');
				return;
			}

			if (e.target.classList.contains('tpd-ac-modal') || e.target.classList.contains('tpd-ac-modal-close')) {
				if (inqModal) inqModal.classList.remove('is-open');
				if (revModal) revModal.classList.remove('is-open');
			}
		});

		var inqForm = document.getElementById('tpd-ac-inquiry-form');
		if (inqForm && inqModal) {
			inqForm.addEventListener('submit', function(e) {
				e.preventDefault();
				var st = document.getElementById('tpd-ac-inq-status');
				var btn = inqForm.querySelector('.tpd-ac-submit');
				var fd = new FormData(inqForm);
				fd.append('action', 'tpd_submit_client_inquiry');
				fd.append('nonce', inqModal.getAttribute('data-nonce'));
				btn.disabled = true;
				fetch(inqModal.getAttribute('data-ajax-url'), { method: 'POST', body: fd, credentials: 'same-origin' })
					.then(function(r) { return r.json(); })
					.then(function(res) {
						btn.disabled = false;
						if (res && res.success) {
							st.className = 'tpd-ac-status is-ok';
							st.textContent = (res.data && res.data.message) || 'Inquiry sent!';
							inqForm.reset();
						} else {
							st.className = 'tpd-ac-status is-err';
							st.textContent = (res && res.data && res.data.message) || 'Could not send inquiry.';
						}
					})
					.catch(function() {
						btn.disabled = false;
						st.className = 'tpd-ac-status is-err';
						st.textContent = 'Connection error. Please try again.';
					});
			});
		}

		var revForm = document.getElementById('tpd-ac-review-form');
		if (revForm && revModal) {
			revForm.addEventListener('submit', function(e) {
				e.preventDefault();
				var postId = document.getElementById('tpd-ac-rev-post-id').value;
				var st = document.getElementById('tpd-ac-rev-status');
				var btn = revForm.querySelector('.tpd-ac-submit');
				var fd = new FormData(revForm);
				fd.append('action', 'tpd_submit_advisor_review');
				fd.append('nonce', revModal.getAttribute('data-nonce'));
				btn.disabled = true;
				fetch(revModal.getAttribute('data-ajax-url'), { method: 'POST', body: fd, credentials: 'same-origin' })
					.then(function(r) { return r.json(); })
					.then(function(res) {
						btn.disabled = false;
						if (res && res.success) {
							st.className = 'tpd-ac-status is-ok';
							st.textContent = (res.data && res.data.message) || 'Review submitted!';
							var cardBtn = document.querySelector('.tpd-ac-open-review[data-advisor-post="' + postId + '"]');
							if (cardBtn && res.data && res.data.summary_label) {
								cardBtn.innerHTML = '<span class="tpd-ac-stars-inline">★★★★★</span>' + res.data.summary_label;
							}
							var cardEl = document.querySelector('.tpd-ac-card[data-post-id="' + postId + '"]');
							if (cardEl && res.data && res.data.avg_rating) {
								cardEl.setAttribute('data-rating', res.data.avg_rating);
								cardEl.setAttribute('data-reviews', res.data.reviews_count);
							}
							revForm.reset();
						} else {
							st.className = 'tpd-ac-status is-err';
							st.textContent = (res && res.data && res.data.message) || 'Could not submit review.';
						}
					})
					.catch(function() {
						btn.disabled = false;
						st.className = 'tpd-ac-status is-err';
						st.textContent = 'Connection error. Please try again.';
					});
			});
		}
	})();
	</script>
<?php endif; ?>

<article class="tpd-ac-card"
         style="--tpd-ac-accent: <?php echo esc_attr( $accent_color ); ?>;"
         data-post-id="<?php echo esc_attr( $card_post_id ); ?>"
         data-name="<?php echo esc_attr( strtolower( $full_name ) ); ?>"
         data-country="<?php echo esc_attr( strtolower( $country_filter ) ); ?>"
         data-loc="<?php echo esc_attr( strtolower( trim( $public_loc . ' ' . $loc_val . ' ' . $ag_addr_val . ' ' . $country_filter ) ) ); ?>"
         data-dest="<?php echo esc_attr( strtolower( $dest_filter_str ) ); ?>"
         data-style="<?php echo esc_attr( strtolower( $style_filter_str ) ); ?>"
         data-supp="<?php echo esc_attr( strtolower( $pref_supps ) ); ?>"
         data-rating="<?php echo esc_attr( $avg_rating ); ?>"
         data-reviews="<?php echo esc_attr( $reviews_count ); ?>"
         data-tier="<?php echo esc_attr( $t_weight ); ?>"
         data-date="<?php echo esc_attr( strtotime( $adv_post->post_date ) ); ?>">

	<div class="tpd-ac-left">
		<a href="<?php echo esc_url( $profile_url ); ?>" class="tpd-ac-thumb <?php echo $is_logo_only ? 'is-logo' : ''; ?>">
			<?php if ( $thumb_url ) : ?>
				<img src="<?php echo esc_url( $thumb_url ); ?>" alt="<?php echo esc_attr( $full_name ); ?>">
			<?php else : ?>
				<i class="fa-regular fa-image tpd-ac-thumb-empty" aria-hidden="true"></i>
			<?php endif; ?>
		</a>
		<button type="button"
		        class="tpd-ac-review-cta tpd-ac-open-review"
		        data-advisor-post="<?php echo esc_attr( $card_post_id ); ?>"
		        data-advisor-name="<?php echo esc_attr( $full_name ); ?>">
			<?php if ( $reviews_count > 0 ) : ?>
				<span class="tpd-ac-stars-inline"><?php echo str_repeat( '★', max( 1, min( 5, (int) round( $avg_rating ) ) ) ); ?></span><?php printf( esc_html__( '%1$s (%2$d)', 'tpd-tool' ), esc_html( number_format( $avg_rating, 1 ) ), $reviews_count ); ?>
			<?php else : ?>
				<?php esc_html_e( 'Be the first to leave a review', 'tpd-tool' ); ?>
			<?php endif; ?>
		</button>
	</div>

	<div class="tpd-ac-body">
		<div class="tpd-ac-head">
			<div>
				<h3 class="tpd-ac-name">
					<a href="<?php echo esc_url( $profile_url ); ?>"><?php echo esc_html( $full_name ); ?></a>
				</h3>
				<?php if ( $agency_name ) : ?>
					<p class="tpd-ac-agency"><?php echo esc_html( $agency_name ); ?></p>
				<?php endif; ?>
				<?php if ( $public_loc ) : ?>
					<p class="tpd-ac-loc">
						<i class="fa-solid fa-location-dot" aria-hidden="true"></i>
						<span><?php echo esc_html( $public_loc ); ?></span>
					</p>
				<?php endif; ?>
			</div>

			<?php if ( $show_socials ) :
				$has_any_soc = false;
				foreach ( $socials as $sc ) {
					if ( ! empty( $sc['url'] ) ) {
						$has_any_soc = true;
						break;
					}
				}
				if ( $has_any_soc ) :
			?>
				<div class="tpd-ac-socials">
					<?php foreach ( $socials as $sc ) :
						if ( empty( $sc['url'] ) ) {
							continue;
						}
					?>
						<a href="<?php echo esc_url( $sc['url'] ); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo esc_attr( $sc['label'] ); ?>" class="tpd-ac-soc-btn">
							<i class="<?php echo esc_attr( $sc['icon'] ); ?>"></i>
						</a>
					<?php endforeach; ?>
				</div>
			<?php endif; endif; ?>
		</div>

		<div class="tpd-ac-specs-grid">
			<div class="tpd-ac-spec-item">
				<svg class="tpd-ac-spec-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
					<polygon points="3 6 9 3 15 6 21 3 21 18 15 21 9 18 3 21"></polygon>
					<line x1="9" y1="3" x2="9" y2="18"></line>
					<line x1="15" y1="6" x2="15" y2="21"></line>
				</svg>
				<div>
					<span class="tpd-ac-spec-lbl"><?php esc_html_e( 'Travel Destinations:', 'tpd-tool' ); ?></span>
					<span class="tpd-ac-spec-val"><?php echo ! empty( $dest_terms ) ? esc_html( implode( ', ', $dest_terms ) ) : esc_html__( 'Worldwide', 'tpd-tool' ); ?></span>
				</div>
			</div>

			<div class="tpd-ac-spec-item">
				<svg class="tpd-ac-spec-icon" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
					<path d="M6.5 3.5l3.5 6H3l3.5-6zM17.5 3.5a3 3 0 110 6 3 3 0 010-6zM4 13.5h5v5H4v-5zm10.5 2.5L18 12.5l3.5 3.5-3.5 3.5-3.5-3.5z"></path>
				</svg>
				<div>
					<span class="tpd-ac-spec-lbl"><?php esc_html_e( 'Travel Styles:', 'tpd-tool' ); ?></span>
					<span class="tpd-ac-spec-val"><?php echo ! empty( $style_terms ) ? esc_html( implode( ', ', $style_terms ) ) : esc_html__( 'Custom Travel', 'tpd-tool' ); ?></span>
				</div>
			</div>
		</div>

		<?php if ( $bio_trimmed ) : ?>
			<p class="tpd-ac-excerpt">
				<?php echo esc_html( $bio_trimmed ); ?> ...
				<a href="<?php echo esc_url( $profile_url ); ?>" class="tpd-ac-readmore"><?php esc_html_e( 'Read More', 'tpd-tool' ); ?></a>
			</p>
		<?php endif; ?>

		<div class="tpd-ac-actions">
			<?php if ( $adv_email ) : ?>
				<a href="mailto:<?php echo esc_attr( $adv_email ); ?>" class="tpd-ac-btn"><?php esc_html_e( 'Email', 'tpd-tool' ); ?></a>
			<?php else : ?>
				<button type="button" class="tpd-ac-btn tpd-ac-open-inquire" data-advisor-target="<?php echo esc_attr( $adv_uid ?: $card_post_id ); ?>" data-advisor-name="<?php echo esc_attr( $full_name ); ?>"><?php esc_html_e( 'Email', 'tpd-tool' ); ?></button>
			<?php endif; ?>

			<?php if ( $tel_href ) : ?>
				<a href="<?php echo esc_attr( $tel_href ); ?>" class="tpd-ac-btn"><?php esc_html_e( 'Call', 'tpd-tool' ); ?></a>
			<?php else : ?>
				<button type="button" class="tpd-ac-btn tpd-ac-open-inquire" data-advisor-target="<?php echo esc_attr( $adv_uid ?: $card_post_id ); ?>" data-advisor-name="<?php echo esc_attr( $full_name ); ?>"><?php esc_html_e( 'Call', 'tpd-tool' ); ?></button>
			<?php endif; ?>

			<button type="button" class="tpd-ac-btn tpd-ac-open-inquire" data-advisor-target="<?php echo esc_attr( $adv_uid ?: $card_post_id ); ?>" data-advisor-name="<?php echo esc_attr( $full_name ); ?>"><?php esc_html_e( 'Inquire', 'tpd-tool' ); ?></button>

			<a href="<?php echo esc_url( $profile_url ); ?>" class="tpd-ac-btn"><?php esc_html_e( 'Profile', 'tpd-tool' ); ?></a>
		</div>
	</div>
</article>
