<?php
/**
 * Public Travel Advisor Profile View (Full-Width Classic Layout — No Header / No Footer)
 * Used by [tpd_advisor_profile] shortcode and TPD_Elementor_Advisor_Profile Elementor widget.
 *
 * Expects optional $tpd_advisor_widget_args array when included from shortcode/widget.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$args = isset( $tpd_advisor_widget_args ) && is_array( $tpd_advisor_widget_args ) ? $tpd_advisor_widget_args : array();

$show_cover          = ! isset( $args['show_cover'] ) || 'no' !== $args['show_cover'];
$show_certifications = ! isset( $args['show_certifications'] ) || 'no' !== $args['show_certifications'];
$show_specialties    = ! isset( $args['show_specialties'] ) || 'no' !== $args['show_specialties'];
$show_reviews        = ! isset( $args['show_reviews'] ) || 'no' !== $args['show_reviews'];
$accent_color        = ! empty( $args['accent_color'] ) ? sanitize_hex_color( $args['accent_color'] ) : '#00808d';
$warm_band_bg        = ! empty( $args['warm_band_bg'] ) ? sanitize_hex_color( $args['warm_band_bg'] ) : '#edeae5';
$cover_bg            = ! empty( $args['cover_bg'] ) ? sanitize_hex_color( $args['cover_bg'] ) : '#b4b7b6';
$location_mode       = ! empty( $args['location_mode'] ) ? sanitize_key( $args['location_mode'] ) : 'city_country';

$accent_color = $accent_color ?: '#00808d';
$warm_band_bg = $warm_band_bg ?: '#edeae5';
$cover_bg     = $cover_bg ?: '#b4b7b6';

// Resolve target travel_advisor CPT post & linked user.
$advisor_post_id = ! empty( $args['post_id'] ) ? absint( $args['post_id'] ) : 0;
$advisor_user_id = ! empty( $args['user_id'] ) ? absint( $args['user_id'] ) : 0;

if ( ! $advisor_post_id && is_singular( 'travel_advisor' ) ) {
	$advisor_post_id = get_the_ID();
}
if ( ! $advisor_post_id && $advisor_user_id ) {
	$found = get_posts( array(
		'post_type'      => 'travel_advisor',
		'post_status'    => 'publish',
		'posts_per_page' => 1,
		'meta_key'       => 'tpd_assigned_user',
		'meta_value'     => $advisor_user_id,
		'fields'         => 'ids',
	) );
	if ( empty( $found ) ) {
		$found = get_posts( array(
			'post_type'      => 'travel_advisor',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'author'         => $advisor_user_id,
			'fields'         => 'ids',
		) );
	}
	if ( ! empty( $found ) ) {
		$advisor_post_id = (int) $found[0];
	}
}
if ( $advisor_post_id && class_exists( 'TPD_Tool_Analytics' ) ) {
	TPD_Tool_Analytics::record_profile_view( $advisor_post_id );
}
if ( $advisor_post_id && ! $advisor_user_id ) {
	$advisor_user_id = (int) get_post_meta( $advisor_post_id, 'tpd_assigned_user', true );
	if ( ! $advisor_user_id ) {
		$p_obj = get_post( $advisor_post_id );
		if ( $p_obj ) {
			$advisor_user_id = (int) $p_obj->post_author;
		}
	}
}

$advisor_post = $advisor_post_id ? get_post( $advisor_post_id ) : null;
$advisor_user = $advisor_user_id ? get_userdata( $advisor_user_id ) : null;

$get_field = function( $post_key, $user_key = '', $default = '' ) use ( $advisor_post_id, $advisor_user_id ) {
	$uk = $user_key ?: $post_key;
	$v  = $advisor_post_id ? get_post_meta( $advisor_post_id, $post_key, true ) : '';
	if ( '' === $v && $advisor_user_id ) {
		$v = get_user_meta( $advisor_user_id, $uk, true );
	}
	return ( '' !== $v && null !== $v ) ? $v : $default;
};

// Identity & Contact Data
$full_name = '';
if ( $advisor_user ) {
	$fn = trim( (string) $advisor_user->first_name );
	$ln = trim( (string) $advisor_user->last_name );
	$full_name = trim( $fn . ' ' . $ln );
	if ( '' === $full_name && $advisor_user->display_name && $advisor_user->display_name !== $advisor_user->user_login ) {
		$full_name = $advisor_user->display_name;
	}
}
if ( '' === $full_name && $advisor_post ) {
	$full_name = $advisor_post->post_title;
}
if ( '' === $full_name && $advisor_user && $advisor_user->display_name ) {
	$full_name = $advisor_user->display_name;
}
$full_name = $full_name ?: __( 'Travel Advisor', 'tpd-tool' );

$agency_name  = (string) $get_field( 'tpd_agency_name' );
$role_label   = (string) $get_field( 'tpd_business_structure' );
$subtitle     = '';
if ( $role_label && $agency_name ) {
	$subtitle = sprintf( '%s of %s', $role_label, $agency_name );
} elseif ( $agency_name ) {
	$subtitle = $agency_name;
} elseif ( $role_label ) {
	$subtitle = $role_label;
}

// Public location respects "tpd_location is not displayed" rule: show Country / non-street Agency City-State.
$country_val = (string) $get_field( 'tpd_country' );
$ag_addr_val = (string) $get_field( 'tpd_agency_address' );
$public_loc  = '';
if ( 'agency_address' === $location_mode && '' !== $ag_addr_val ) {
	$public_loc = $ag_addr_val;
} elseif ( 'country_only' !== $location_mode && '' !== $ag_addr_val && ! preg_match( '/^\s*\d+/', $ag_addr_val ) ) {
	$public_loc = $ag_addr_val;
} elseif ( '' !== $country_val ) {
	$public_loc = $country_val;
}

$adv_email = $advisor_user ? (string) $advisor_user->user_email : '';
$adv_phone = (string) $get_field( 'tpd_phone' );
$tel_href  = $adv_phone ? 'tel:' . preg_replace( '/[^0-9\+]/', '', $adv_phone ) : '';

$headshot_url = (string) $get_field( 'tpd_headshot_url' );
$avatar_src   = $headshot_url ?: 'https://ui-avatars.com/api/?name=' . rawurlencode( $full_name ) . '&background=013243&color=fff&size=256';
$banner_url   = (string) $get_field( 'tpd_banner_url' );

$about_title = (string) $get_field( 'tpd_about_me_title' ) ?: ( $role_label ?: __( 'Luxury Travel Advisor', 'tpd-tool' ) );
$bio_raw     = $advisor_post ? (string) $advisor_post->post_content : ( $advisor_user_id ? (string) get_user_meta( $advisor_user_id, 'tpd_bio', true ) : '' );

// Socials
$social_links = array(
	'facebook'  => array( 'url' => (string) $get_field( 'tpd_social_facebook' ),  'icon' => 'fa-brands fa-facebook-f',   'label' => 'Facebook' ),
	'instagram' => array( 'url' => (string) $get_field( 'tpd_social_instagram' ), 'icon' => 'fa-brands fa-instagram',    'label' => 'Instagram' ),
	'linkedin'  => array( 'url' => (string) $get_field( 'tpd_social_linkedin' ),  'icon' => 'fa-brands fa-linkedin-in',  'label' => 'LinkedIn' ),
	'twitter'   => array( 'url' => (string) $get_field( 'tpd_social_twitter' ),   'icon' => 'fa-brands fa-x-twitter',    'label' => 'X / Twitter' ),
	'youtube'   => array( 'url' => (string) $get_field( 'tpd_social_youtube' ),   'icon' => 'fa-brands fa-youtube',      'label' => 'YouTube' ),
	'tiktok'    => array( 'url' => (string) $get_field( 'tpd_social_tiktok' ),    'icon' => 'fa-brands fa-tiktok',       'label' => 'TikTok' ),
	'website'   => array( 'url' => (string) $get_field( 'tpd_website' ),          'icon' => 'fa-solid fa-globe',         'label' => 'Website' ),
);

// Certifications & Accreditations (Tier-gated notes + public industry accreditations)
$adv_limits = ( $advisor_user_id && class_exists( 'TPD_Tool_Tiers' ) ) ? TPD_Tool_Tiers::get_advisor_limits( $advisor_user_id ) : array( 'tab_certifications' => true );
$cert_cards = array();
if ( ! empty( $adv_limits['tab_certifications'] ) ) {
	$cert_notes = (string) $get_field( 'tpd_certifications_notes' );
	$accolades  = (string) $get_field( 'tpd_accolades' );
	foreach ( preg_split( '/[\r\n,;]+/', $cert_notes . "\n" . $accolades ) as $item ) {
		$item = trim( $item );
		if ( '' !== $item ) {
			$cert_cards[] = $item;
		}
	}
}
if ( (string) $get_field( 'tpd_clia_number', 'tpd_clia_num' ) ) {
	$cert_cards[] = __( 'CLIA Accredited', 'tpd-tool' );
}
if ( (string) $get_field( 'tpd_iata_number', 'tpd_iata_num' ) ) {
	$cert_cards[] = __( 'IATA Accredited', 'tpd-tool' );
}
if ( (string) $get_field( 'tpd_arc_number', 'tpd_arc_num' ) ) {
	$cert_cards[] = __( 'ARC Accredited', 'tpd-tool' );
}
if ( (string) $get_field( 'tpd_true_number', 'tpd_true_num' ) ) {
	$cert_cards[] = __( 'TRUE Accredited', 'tpd-tool' );
}
$cert_cards = array_values( array_unique( $cert_cards ) );

// Travel Specialties (Destinations, Styles, Suppliers)
$dest_terms  = $advisor_post_id ? wp_get_object_terms( $advisor_post_id, 'travel_destination', array( 'fields' => 'names' ) ) : array();
$style_terms = $advisor_post_id ? wp_get_object_terms( $advisor_post_id, 'travel_style', array( 'fields' => 'names' ) ) : array();
$dest_terms  = is_wp_error( $dest_terms ) ? array() : (array) $dest_terms;
$style_terms = is_wp_error( $style_terms ) ? array() : (array) $style_terms;

$pref_supp_raw = (string) $get_field( 'tpd_preferred_suppliers' );
$supp_items    = array_values( array_filter( array_map( 'trim', explode( ',', $pref_supp_raw ) ) ) );

// Public Affiliation Visibility (Yes/No from Tab 2)
if ( 'yes' === (string) $get_field( 'tpd_list_consortia' ) ) {
	$cons_val = (string) $get_field( 'tpd_consortia' );
	if ( $cons_val ) {
		$cert_cards[] = $cons_val;
	}
}
if ( 'yes' === (string) $get_field( 'tpd_list_host' ) ) {
	$host_val = (string) $get_field( 'tpd_host_agency' );
	if ( $host_val ) {
		$cert_cards[] = $host_val;
	}
}
if ( 'yes' === (string) $get_field( 'tpd_list_franchise' ) ) {
	$fran_val = (string) $get_field( 'tpd_franchise' );
	if ( $fran_val ) {
		$cert_cards[] = $fran_val;
	}
}
$cert_cards = array_values( array_unique( $cert_cards ) );

// Reviews & Showcase Image
$gallery_imgs   = ( $advisor_user_id && class_exists( 'TPD_Tool_Profile_Editor' ) ) ? TPD_Tool_Profile_Editor::get_user_gallery( $advisor_user_id, $advisor_post_id ) : array();
$showcase_img   = ! empty( $gallery_imgs ) ? $gallery_imgs[0] : ( $banner_url ?: 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=800&auto=format&fit=crop&q=80' );
$review_desc    = (string) $get_field( 'tpd_review_description' ) ?: __( "Reviews are the best compliment and the best way to support a small business.\nPlease leave one here!", 'tpd-tool' );
$reviews        = $advisor_post_id ? get_post_meta( $advisor_post_id, 'tpd_advisor_reviews', true ) : array();
$reviews        = is_array( $reviews ) ? $reviews : array();
$adv_replies    = $advisor_user_id ? (array) get_user_meta( $advisor_user_id, 'tpd_advisor_review_replies', true ) : array();
$reviews_count  = count( $reviews );
$avg_rating     = 0;
if ( $reviews_count > 0 ) {
	$sum = 0;
	foreach ( $reviews as $rv ) {
		$sum += max( 1, min( 5, (int) ( $rv['rating'] ?? 5 ) ) );
	}
	$avg_rating = round( $sum / $reviews_count, 1 );
}

$uid_attr                   = wp_unique_id( 'tpd-ap4-' );
$nonce_val                  = wp_create_nonce( 'tpd_nonce' );
$ajax_url                   = admin_url( 'admin-ajax.php' );
$tpd_is_standalone_template = ! did_action( 'get_header' ) && ! defined( 'TPD_EMBEDDED_PROFILE' );

if ( $tpd_is_standalone_template ) :
	?><!DOCTYPE html>
	<html <?php language_attributes(); ?>>
	<head>
		<meta charset="<?php bloginfo( 'charset' ); ?>">
		<meta name="viewport" content="width=device-width, initial-scale=1.0">
		<title><?php echo esc_html( $full_name ); ?> | <?php bloginfo( 'name' ); ?></title>
		<?php wp_head(); ?>
	</head>
	<body <?php body_class( 'tpd-standalone-advisor-profile' ); ?> style="margin:0; padding:0; background:#ffffff;">
	<?php wp_body_open(); ?>
<?php endif; ?>
<div id="<?php echo esc_attr( $uid_attr ); ?>"
     class="tpd-ap4-root"
     data-advisor-post="<?php echo esc_attr( $advisor_post_id ); ?>"
     data-advisor-user="<?php echo esc_attr( $advisor_user_id ); ?>"
     data-ajax-url="<?php echo esc_url( $ajax_url ); ?>"
     data-nonce="<?php echo esc_attr( $nonce_val ); ?>"
     style="--tpd-ap4-accent: <?php echo esc_attr( $accent_color ); ?>; --tpd-ap4-warm: <?php echo esc_attr( $warm_band_bg ); ?>; --tpd-ap4-cover: <?php echo esc_attr( $cover_bg ); ?>;">

	<style>
		.tpd-ap4-root, .tpd-ap4-root * { box-sizing: border-box; }
		.tpd-ap4-root {
			width: 100%;
			background: #ffffff;
			color: #1f2937;
			font-family: 'Poppins', 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
			line-height: 1.5;
		}
		.tpd-ap4-band { width: 100%; }
		.tpd-ap4-inner {
			width: 100%;
			max-width: 100%;
			margin: 0 auto;
			padding-left: clamp(20px, 6vw, 104px);
			padding-right: clamp(20px, 6vw, 104px);
		}
		.tpd-ap4-cover {
			position: relative;
			width: 100%;
			height: 245px;
			background-color: var(--tpd-ap4-cover);
			overflow: hidden;
		}
		.tpd-ap4-cover img {
			width: 100%;
			height: 100%;
			object-fit: cover;
			display: block;
		}
		.tpd-ap4-identity-band {
			background: #ffffff;
			padding-bottom: 52px;
		}
		.tpd-ap4-identity-row {
			display: flex;
			align-items: flex-start;
			gap: 28px;
		}
		.tpd-ap4-photo-col {
			display: flex;
			flex-direction: column;
			align-items: center;
			flex-shrink: 0;
			margin-top: -86px;
			position: relative;
			z-index: 20;
		}
		.tpd-ap4-photo-col.no-cover { margin-top: 24px; }
		.tpd-ap4-photo-frame {
			width: 172px;
			height: 172px;
			border-radius: 18px;
			background: #ffffff;
			padding: 5px;
			box-shadow: 0 6px 20px rgba(0, 0, 0, 0.12);
			overflow: hidden;
		}
		.tpd-ap4-photo-frame img {
			width: 100%;
			height: 100%;
			object-fit: cover;
			border-radius: 14px;
			display: block;
		}
		.tpd-ap4-outline-btn {
			display: inline-flex;
			align-items: center;
			justify-content: center;
			border: 1px solid var(--tpd-ap4-accent);
			background: #ffffff;
			color: #1f2937;
			border-radius: 4px;
			font-size: 10.5px;
			font-weight: 600;
			letter-spacing: 0.08em;
			text-transform: uppercase;
			text-decoration: none;
			cursor: pointer;
			transition: background-color 0.15s ease, color 0.15s ease;
		}
		.tpd-ap4-outline-btn:hover,
		.tpd-ap4-outline-btn.is-active {
			background: var(--tpd-ap4-accent);
			color: #ffffff;
		}
		.tpd-ap4-reviews-anchor {
			margin-top: 10px;
			padding: 6px 14px;
			font-size: 10px;
			font-weight: 700;
		}
		.tpd-ap4-meta-col {
			flex: 1;
			min-width: 0;
			padding-top: 20px;
		}
		.tpd-ap4-meta-head {
			display: flex;
			align-items: flex-start;
			justify-content: space-between;
			gap: 16px;
		}
		.tpd-ap4-name {
			margin: 0;
			font-size: 21px;
			font-weight: 700;
			color: #1e293b;
			line-height: 1.3;
		}
		.tpd-ap4-subtitle {
			margin: 2px 0 0;
			font-size: 13.5px;
			font-weight: 700;
			color: #1e293b;
		}
		.tpd-ap4-location {
			margin: 6px 0 0;
			font-size: 11.5px;
			color: #64748b;
			display: flex;
			align-items: center;
			gap: 6px;
		}
		.tpd-ap4-location i { color: var(--tpd-ap4-accent); }
		.tpd-ap4-socials {
			display: flex;
			align-items: center;
			gap: 8px;
			flex-wrap: wrap;
		}
		.tpd-ap4-social-circle {
			width: 26px;
			height: 26px;
			border-radius: 50%;
			background: #f1f5f9;
			color: #475569;
			display: inline-flex;
			align-items: center;
			justify-content: center;
			font-size: 11px;
			text-decoration: none;
			transition: background-color 0.15s ease, color 0.15s ease;
		}
		.tpd-ap4-social-circle:hover {
			background: var(--tpd-ap4-accent);
			color: #ffffff;
		}
		.tpd-ap4-cta-grid {
			display: grid;
			grid-template-columns: repeat(3, minmax(0, 1fr));
			gap: 14px;
			margin-top: 16px;
		}
		.tpd-ap4-cta-grid .tpd-ap4-outline-btn { padding: 8px 12px; width: 100%; }
		.tpd-ap4-bio-wrap { margin-top: 36px; }
		.tpd-ap4-bio-title {
			margin: 0 0 10px;
			font-size: 19px;
			font-weight: 700;
			color: #1e293b;
		}
		.tpd-ap4-bio-body {
			font-size: 12px;
			line-height: 1.75;
			color: #4b5563;
		}
		.tpd-ap4-bio-body p { margin: 0 0 12px; }
		.tpd-ap4-bio-body p:last-child { margin-bottom: 0; }

		/* Warm Bands */
		.tpd-ap4-warm-band {
			background: var(--tpd-ap4-warm);
			padding: 48px 0;
		}
		.tpd-ap4-section-heading {
			margin: 0 0 26px;
			text-align: center;
			font-size: 21px;
			font-weight: 700;
			color: #1e293b;
		}
		.tpd-ap4-cert-row {
			display: flex;
			flex-wrap: wrap;
			gap: 16px;
		}
		.tpd-ap4-cert-card {
			width: 146px;
			min-height: 148px;
			background: #ffffff;
			border: 1px solid #e5e2dc;
			border-radius: 5px;
			padding: 18px 12px;
			box-shadow: 0 1px 4px rgba(0, 0, 0, 0.04);
			display: flex;
			flex-direction: column;
			align-items: center;
			justify-content: center;
			text-align: center;
		}
		.tpd-ap4-cert-card svg {
			width: 40px;
			height: 40px;
			color: var(--tpd-ap4-accent);
			margin-bottom: 12px;
			flex-shrink: 0;
		}
		.tpd-ap4-cert-label {
			font-size: 11px;
			font-weight: 500;
			color: #475569;
			line-height: 1.35;
		}

		/* Specialties */
		.tpd-ap4-specs-band {
			background: #ffffff;
			padding: 48px 0;
		}
		.tpd-ap4-specs-btns {
			display: flex;
			flex-wrap: wrap;
			align-items: center;
			justify-content: center;
			gap: 14px;
		}
		.tpd-ap4-spec-btn {
			width: 154px;
			padding: 8px 14px;
			border: 1px solid var(--tpd-ap4-accent);
			border-radius: 4px;
			background: #ffffff;
			color: var(--tpd-ap4-accent);
			font-size: 11.5px;
			font-weight: 500;
			cursor: pointer;
			transition: background-color 0.15s ease, color 0.15s ease;
		}
		.tpd-ap4-spec-btn:hover,
		.tpd-ap4-spec-btn.is-active {
			background: var(--tpd-ap4-accent);
			color: #ffffff;
		}
		.tpd-ap4-spec-drawer {
			display: none;
			max-width: 900px;
			margin: 22px auto 0;
			background: #f8fafc;
			border: 1px solid #e2e8f0;
			border-radius: 6px;
			padding: 16px;
			text-align: center;
		}
		.tpd-ap4-spec-drawer.is-open { display: block; }
		.tpd-ap4-spec-pills {
			display: flex;
			flex-wrap: wrap;
			justify-content: center;
			gap: 8px;
		}
		.tpd-ap4-spec-pill {
			padding: 5px 12px;
			border-radius: 4px;
			background: #ffffff;
			border: 1px solid #e2e8f0;
			font-size: 11.5px;
			font-weight: 500;
			color: #334155;
		}

		/* Client Reviews */
		.tpd-ap4-reviews-grid {
			display: grid;
			grid-template-columns: 5fr 7fr;
			gap: 40px;
			align-items: start;
		}
		.tpd-ap4-showcase-wrap {
			position: relative;
			padding-left: 20px;
			padding-bottom: 20px;
		}
		.tpd-ap4-showcase-box {
			width: 100%;
			aspect-ratio: 4 / 3;
			border: 1px solid #cfccc6;
			background: var(--tpd-ap4-warm);
			overflow: hidden;
		}
		.tpd-ap4-showcase-box img {
			width: 100%;
			height: 100%;
			object-fit: cover;
			display: block;
		}
		.tpd-ap4-rating-badge {
			position: absolute;
			left: 0;
			bottom: 0;
			background: #ffffff;
			border-radius: 8px;
			box-shadow: 0 4px 14px rgba(0, 0, 0, 0.08);
			padding: 12px 20px;
			text-align: center;
		}
		.tpd-ap4-stars {
			display: flex;
			align-items: center;
			justify-content: center;
			gap: 2px;
			font-size: 14px;
			margin-bottom: 4px;
			color: #fbbf24;
		}
		.tpd-ap4-stars .is-empty { color: #d1d5db; }
		.tpd-ap4-rating-label {
			margin: 0;
			font-size: 10.5px;
			font-weight: 700;
			color: #1e293b;
		}
		.tpd-ap4-reviews-head {
			display: flex;
			align-items: center;
			justify-content: space-between;
			gap: 14px;
			margin-bottom: 10px;
		}
		.tpd-ap4-reviews-head h2 {
			margin: 0;
			font-size: 21px;
			font-weight: 700;
			color: #1e293b;
		}
		.tpd-ap4-reviews-head .tpd-ap4-outline-btn { padding: 8px 18px; }
		.tpd-ap4-reviews-intro {
			margin: 0 0 28px;
			font-size: 12px;
			line-height: 1.65;
			color: #334155;
		}
		.tpd-ap4-review-list { display: flex; flex-direction: column; gap: 12px; margin-bottom: 14px; }
		.tpd-ap4-review-card {
			background: #ffffff;
			border: 1px solid #e5e2dc;
			border-radius: 6px;
			padding: 14px 16px;
		}
		.tpd-ap4-review-card-top {
			display: flex;
			justify-content: space-between;
			align-items: center;
			gap: 10px;
			margin-bottom: 6px;
		}
		.tpd-ap4-review-author { font-size: 12.5px; font-weight: 700; color: #1e293b; }
		.tpd-ap4-review-text { margin: 0; font-size: 12px; color: #475569; line-height: 1.6; }
		.tpd-ap4-review-reply {
			margin-top: 8px;
			padding: 8px 12px;
			background: #f0fdfa;
			border-left: 3px solid var(--tpd-ap4-accent);
			font-size: 11.5px;
			color: #1e293b;
		}
		.tpd-ap4-first-review-btn {
			background: none;
			border: none;
			padding: 0;
			color: var(--tpd-ap4-accent);
			font-size: 11.5px;
			font-weight: 500;
			cursor: pointer;
		}
		.tpd-ap4-first-review-btn:hover { text-decoration: underline; }

		/* Modals */
		.tpd-ap4-modal {
			position: fixed;
			inset: 0;
			z-index: 99999;
			display: none;
			align-items: center;
			justify-content: center;
			padding: 16px;
			background: rgba(1, 50, 67, 0.58);
			backdrop-filter: blur(3px);
		}
		.tpd-ap4-modal.is-open { display: flex; }
		.tpd-ap4-modal-card {
			background: #ffffff;
			border-radius: 10px;
			max-width: 480px;
			width: 100%;
			padding: 24px;
			box-shadow: 0 20px 50px rgba(0, 0, 0, 0.25);
			position: relative;
		}
		.tpd-ap4-modal-close {
			position: absolute;
			top: 12px;
			right: 14px;
			background: none;
			border: none;
			font-size: 20px;
			color: #94a3b8;
			cursor: pointer;
		}
		.tpd-ap4-input, .tpd-ap4-textarea, .tpd-ap4-select {
			width: 100%;
			padding: 9px 12px;
			border: 1px solid #cbd5e1;
			border-radius: 5px;
			font-size: 12.5px;
			font-family: inherit;
			margin-bottom: 10px;
		}
		.tpd-ap4-submit-btn {
			width: 100%;
			padding: 10px 16px;
			border: none;
			border-radius: 5px;
			background: var(--tpd-ap4-accent);
			color: #ffffff;
			font-size: 11.5px;
			font-weight: 700;
			letter-spacing: 0.06em;
			text-transform: uppercase;
			cursor: pointer;
		}
		.tpd-ap4-status {
			display: none;
			margin-bottom: 10px;
			padding: 8px 12px;
			border-radius: 5px;
			font-size: 12px;
		}
		.tpd-ap4-status.is-ok { display: block; background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
		.tpd-ap4-status.is-err { display: block; background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }

		@media (max-width: 768px) {
			.tpd-ap4-identity-row { flex-direction: column; gap: 16px; }
			.tpd-ap4-photo-col { margin-top: -76px; }
			.tpd-ap4-meta-col { width: 100%; padding-top: 0; }
			.tpd-ap4-reviews-grid { grid-template-columns: 1fr; gap: 24px; }
		}
		@media (max-width: 520px) {
			.tpd-ap4-cta-grid { grid-template-columns: 1fr; }
		}
	</style>

	<?php if ( $show_cover ) : ?>
		<!-- 1. CLEAN COVER BANNER (No Header, No Profile Text Overlay) -->
		<div class="tpd-ap4-cover">
			<?php if ( $banner_url ) : ?>
				<img src="<?php echo esc_url( $banner_url ); ?>" alt="<?php echo esc_attr( $full_name ); ?>">
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<!-- 2. WHITE IDENTITY BAND & BIOGRAPHY -->
	<section class="tpd-ap4-band tpd-ap4-identity-band">
		<div class="tpd-ap4-inner">
			<div class="tpd-ap4-identity-row">
				<div class="tpd-ap4-photo-col <?php echo $show_cover ? '' : 'no-cover'; ?>">
					<div class="tpd-ap4-photo-frame">
						<img src="<?php echo esc_url( $avatar_src ); ?>" alt="<?php echo esc_attr( $full_name ); ?>">
					</div>
					<?php if ( $show_reviews ) : ?>
						<a href="#<?php echo esc_attr( $uid_attr . '-reviews' ); ?>" class="tpd-ap4-outline-btn tpd-ap4-reviews-anchor">
							<?php esc_html_e( 'Reviews', 'tpd-tool' ); ?>
						</a>
					<?php endif; ?>
				</div>

				<div class="tpd-ap4-meta-col">
					<div class="tpd-ap4-meta-head">
						<div>
							<h1 class="tpd-ap4-name"><?php echo esc_html( $full_name ); ?></h1>
							<?php if ( $subtitle ) : ?>
								<p class="tpd-ap4-subtitle"><?php echo esc_html( $subtitle ); ?></p>
							<?php endif; ?>
							<?php if ( $public_loc ) : ?>
								<p class="tpd-ap4-location">
									<i class="fa-solid fa-location-dot" aria-hidden="true"></i>
									<span><?php echo esc_html( $public_loc ); ?></span>
								</p>
							<?php endif; ?>
						</div>

						<div class="tpd-ap4-socials">
							<?php foreach ( $social_links as $sk => $sc ) :
								if ( empty( $sc['url'] ) ) {
									continue;
								}
							?>
								<a href="<?php echo esc_url( $sc['url'] ); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo esc_attr( $sc['label'] ); ?>" class="tpd-ap4-social-circle">
									<i class="<?php echo esc_attr( $sc['icon'] ); ?>"></i>
								</a>
							<?php endforeach; ?>
						</div>
					</div>

					<div class="tpd-ap4-cta-grid">
						<?php if ( $adv_email ) : ?>
							<a href="mailto:<?php echo esc_attr( $adv_email ); ?>" class="tpd-ap4-outline-btn"><?php esc_html_e( 'Email', 'tpd-tool' ); ?></a>
						<?php else : ?>
							<button type="button" class="tpd-ap4-outline-btn tpd-ap4-open-modal" data-modal="<?php echo esc_attr( $uid_attr . '-inquiry-modal' ); ?>"><?php esc_html_e( 'Email', 'tpd-tool' ); ?></button>
						<?php endif; ?>

						<?php if ( $tel_href ) : ?>
							<a href="<?php echo esc_attr( $tel_href ); ?>" class="tpd-ap4-outline-btn"><?php esc_html_e( 'Call', 'tpd-tool' ); ?></a>
						<?php else : ?>
							<button type="button" class="tpd-ap4-outline-btn tpd-ap4-open-modal" data-modal="<?php echo esc_attr( $uid_attr . '-inquiry-modal' ); ?>"><?php esc_html_e( 'Call', 'tpd-tool' ); ?></button>
						<?php endif; ?>

						<button type="button" class="tpd-ap4-outline-btn tpd-ap4-open-modal" data-modal="<?php echo esc_attr( $uid_attr . '-inquiry-modal' ); ?>"><?php esc_html_e( 'Inquire', 'tpd-tool' ); ?></button>
					</div>
				</div>
			</div>

			<div class="tpd-ap4-bio-wrap">
				<h2 class="tpd-ap4-bio-title"><?php echo esc_html( $about_title ); ?></h2>
				<div class="tpd-ap4-bio-body">
					<?php
					if ( '' !== trim( $bio_raw ) ) {
						echo wp_kses_post( wpautop( $bio_raw ) );
					} else {
						echo '<p>' . esc_html__( 'This travel advisor profile bio has not been added yet.', 'tpd-tool' ) . '</p>';
					}
					?>
				</div>
			</div>
		</div>
	</section>

	<?php if ( $show_certifications && ! empty( $cert_cards ) ) : ?>
		<!-- 3. CERTIFICATIONS AND ACCREDITATIONS -->
		<section class="tpd-ap4-band tpd-ap4-warm-band">
			<div class="tpd-ap4-inner">
				<h2 class="tpd-ap4-section-heading"><?php esc_html_e( 'Certifications and Accreditations', 'tpd-tool' ); ?></h2>
				<div class="tpd-ap4-cert-row">
					<?php foreach ( $cert_cards as $cert_label ) : ?>
						<div class="tpd-ap4-cert-card">
							<svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
								<path d="M24 6l3.2 2.4 3.9-.4 1.6 3.6 3.6 1.6-.4 3.9L38.3 20l-2.4 3.2.4 3.9-3.6 1.6-1.6 3.6-3.9-.4L24 34.3l-3.2-2.4-3.9.4-1.6-3.6-3.6-1.6.4-3.9L9.7 20l2.4-3.2-.4-3.9 3.6-1.6 1.6-3.6 3.9.4L24 6z"/>
								<circle cx="24" cy="20" r="7.5"/>
								<path d="M20.5 20.2l2.3 2.3 4.7-4.8"/>
								<path d="M18.5 32.5L16 42l8-3.2L32 42l-2.5-9.5"/>
							</svg>
							<span class="tpd-ap4-cert-label"><?php echo esc_html( $cert_label ); ?></span>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $show_specialties ) : ?>
		<!-- 4. MY TRAVEL SPECIALTIES -->
		<section class="tpd-ap4-band tpd-ap4-specs-band">
			<div class="tpd-ap4-inner">
				<h2 class="tpd-ap4-section-heading"><?php esc_html_e( 'My Travel Specialties', 'tpd-tool' ); ?></h2>
				<div class="tpd-ap4-specs-btns">
					<button type="button" class="tpd-ap4-spec-btn" data-spec="dest"><?php esc_html_e( 'Destinations', 'tpd-tool' ); ?></button>
					<button type="button" class="tpd-ap4-spec-btn" data-spec="styles"><?php esc_html_e( 'Styles', 'tpd-tool' ); ?></button>
					<button type="button" class="tpd-ap4-spec-btn" data-spec="suppliers"><?php esc_html_e( 'Suppliers', 'tpd-tool' ); ?></button>
				</div>

				<div class="tpd-ap4-spec-drawer" data-spec-panel="dest">
					<?php if ( ! empty( $dest_terms ) ) : ?>
						<div class="tpd-ap4-spec-pills">
							<?php foreach ( $dest_terms as $dt ) : ?>
								<span class="tpd-ap4-spec-pill"><?php echo esc_html( $dt ); ?></span>
							<?php endforeach; ?>
						</div>
					<?php else : ?>
						<span style="font-size:12px; color:#64748b;"><?php esc_html_e( 'No destination specialties listed yet.', 'tpd-tool' ); ?></span>
					<?php endif; ?>
				</div>

				<div class="tpd-ap4-spec-drawer" data-spec-panel="styles">
					<?php if ( ! empty( $style_terms ) ) : ?>
						<div class="tpd-ap4-spec-pills">
							<?php foreach ( $style_terms as $st ) : ?>
								<span class="tpd-ap4-spec-pill"><?php echo esc_html( $st ); ?></span>
							<?php endforeach; ?>
						</div>
					<?php else : ?>
						<span style="font-size:12px; color:#64748b;"><?php esc_html_e( 'No travel styles listed yet.', 'tpd-tool' ); ?></span>
					<?php endif; ?>
				</div>

				<div class="tpd-ap4-spec-drawer" data-spec-panel="suppliers">
					<?php if ( ! empty( $supp_items ) ) : ?>
						<div class="tpd-ap4-spec-pills">
							<?php foreach ( $supp_items as $sp ) : ?>
								<span class="tpd-ap4-spec-pill"><?php echo esc_html( $sp ); ?></span>
							<?php endforeach; ?>
						</div>
					<?php else : ?>
						<span style="font-size:12px; color:#64748b;"><?php esc_html_e( 'No preferred suppliers listed yet.', 'tpd-tool' ); ?></span>
					<?php endif; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $show_reviews ) : ?>
		<!-- 5. CLIENT REVIEWS -->
		<section id="<?php echo esc_attr( $uid_attr . '-reviews' ); ?>" class="tpd-ap4-band tpd-ap4-warm-band">
			<div class="tpd-ap4-inner">
				<div class="tpd-ap4-reviews-grid">
					<div class="tpd-ap4-showcase-wrap">
						<div class="tpd-ap4-showcase-box">
							<img src="<?php echo esc_url( $showcase_img ); ?>" alt="<?php echo esc_attr( $full_name ); ?>">
						</div>
						<div class="tpd-ap4-rating-badge">
							<div class="tpd-ap4-stars" data-summary-stars>
								<?php
								$filled = $reviews_count > 0 ? (int) round( $avg_rating ) : 0;
								for ( $i = 1; $i <= 5; $i++ ) :
									$cls = $i <= $filled ? 'fa-solid fa-star' : 'fa-regular fa-star is-empty';
								?>
									<i class="<?php echo esc_attr( $cls ); ?>"></i>
								<?php endfor; ?>
							</div>
							<p class="tpd-ap4-rating-label" data-summary-label>
								<?php
								if ( $reviews_count > 0 ) {
									printf( esc_html__( '%1$s (%2$d %3$s)', 'tpd-tool' ), esc_html( number_format( $avg_rating, 1 ) ), $reviews_count, _n( 'Review', 'Reviews', $reviews_count, 'tpd-tool' ) );
								} else {
									esc_html_e( 'No Reviews Yet', 'tpd-tool' );
								}
								?>
							</p>
						</div>
					</div>

					<div>
						<div class="tpd-ap4-reviews-head">
							<h2><?php esc_html_e( 'Client Reviews', 'tpd-tool' ); ?></h2>
							<button type="button" class="tpd-ap4-outline-btn tpd-ap4-open-modal" data-modal="<?php echo esc_attr( $uid_attr . '-review-modal' ); ?>">
								<?php esc_html_e( 'Write a Review', 'tpd-tool' ); ?>
							</button>
						</div>

						<p class="tpd-ap4-reviews-intro"><?php echo nl2br( esc_html( $review_desc ) ); ?></p>

						<div class="tpd-ap4-review-list" data-reviews-list>
							<?php foreach ( $reviews as $r_idx => $rev ) :
								$rid    = $rev['id'] ?? $r_idx;
								$stars  = max( 1, min( 5, (int) ( $rev['rating'] ?? 5 ) ) );
								$reply  = $rev['reply'] ?? ( $adv_replies[ $rid ]['reply'] ?? '' );
								$author = (string) ( $rev['author'] ?? __( 'Verified Traveler', 'tpd-tool' ) );
								$trip   = (string) ( $rev['trip'] ?? '' );
							?>
								<article class="tpd-ap4-review-card">
									<div class="tpd-ap4-review-card-top">
										<span class="tpd-ap4-review-author"><?php echo esc_html( $author . ( $trip ? ' — ' . $trip : '' ) ); ?></span>
										<span style="color:#fbbf24; font-size:11px;"><?php echo str_repeat( '★', $stars ); ?></span>
									</div>
									<p class="tpd-ap4-review-text"><?php echo esc_html( (string) ( $rev['comment'] ?? '' ) ); ?></p>
									<?php if ( $reply ) : ?>
										<div class="tpd-ap4-review-reply">
											<strong><?php esc_html_e( 'Advisor Response:', 'tpd-tool' ); ?></strong> <?php echo esc_html( $reply ); ?>
										</div>
									<?php endif; ?>
								</article>
							<?php endforeach; ?>
						</div>

						<?php if ( 0 === $reviews_count ) : ?>
							<button type="button" class="tpd-ap4-first-review-btn tpd-ap4-open-modal" data-modal="<?php echo esc_attr( $uid_attr . '-review-modal' ); ?>" data-first-review-cta>
								<?php esc_html_e( 'Be the first to leave a review', 'tpd-tool' ); ?>
							</button>
						<?php endif; ?>
					</div>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<!-- INQUIRY MODAL (Connected to tpd_submit_client_inquiry AJAX) -->
	<div id="<?php echo esc_attr( $uid_attr . '-inquiry-modal' ); ?>" class="tpd-ap4-modal" role="dialog" aria-modal="true">
		<div class="tpd-ap4-modal-card">
			<button type="button" class="tpd-ap4-modal-close" aria-label="<?php esc_attr_e( 'Close', 'tpd-tool' ); ?>">&times;</button>
			<h3 style="margin:0 0 4px; font-size:17px; font-weight:700; color:#1e293b;"><?php printf( esc_html__( 'Inquire with %s', 'tpd-tool' ), esc_html( $full_name ) ); ?></h3>
			<p style="margin:0 0 14px; font-size:12px; color:#64748b;"><?php esc_html_e( 'Share your travel details and receive a personalized response.', 'tpd-tool' ); ?></p>
			<form class="tpd-ap4-inquiry-form">
				<input type="text" name="traveler_name" required placeholder="<?php esc_attr_e( 'Your Name *', 'tpd-tool' ); ?>" class="tpd-ap4-input">
				<input type="email" name="traveler_email" required placeholder="<?php esc_attr_e( 'Email Address *', 'tpd-tool' ); ?>" class="tpd-ap4-input">
				<input type="text" name="destination" required placeholder="<?php esc_attr_e( 'Destination(s) of Interest *', 'tpd-tool' ); ?>" class="tpd-ap4-input">
				<input type="text" name="travel_dates" placeholder="<?php esc_attr_e( 'Estimated Travel Dates', 'tpd-tool' ); ?>" class="tpd-ap4-input">
				<textarea name="message" rows="3" required placeholder="<?php esc_attr_e( 'Tell us about your ideal trip... *', 'tpd-tool' ); ?>" class="tpd-ap4-textarea"></textarea>
				<div class="tpd-ap4-status" data-inq-status></div>
				<button type="submit" class="tpd-ap4-submit-btn"><?php esc_html_e( 'Send Inquiry', 'tpd-tool' ); ?></button>
			</form>
		</div>
	</div>

	<!-- REVIEW MODAL (Connected to tpd_submit_advisor_review AJAX) -->
	<div id="<?php echo esc_attr( $uid_attr . '-review-modal' ); ?>" class="tpd-ap4-modal" role="dialog" aria-modal="true">
		<div class="tpd-ap4-modal-card">
			<button type="button" class="tpd-ap4-modal-close" aria-label="<?php esc_attr_e( 'Close', 'tpd-tool' ); ?>">&times;</button>
			<h3 style="margin:0 0 4px; font-size:17px; font-weight:700; color:#1e293b;"><?php esc_html_e( 'Write a Client Review', 'tpd-tool' ); ?></h3>
			<p style="margin:0 0 14px; font-size:12px; color:#64748b;"><?php printf( esc_html__( 'Share your experience working with %s.', 'tpd-tool' ), esc_html( $full_name ) ); ?></p>
			<form class="tpd-ap4-review-form">
				<input type="text" name="reviewer_name" required placeholder="<?php esc_attr_e( 'Your Name *', 'tpd-tool' ); ?>" class="tpd-ap4-input">
				<input type="text" name="trip_info" placeholder="<?php esc_attr_e( 'Destination / Trip Year', 'tpd-tool' ); ?>" class="tpd-ap4-input">
				<select name="rating" class="tpd-ap4-select">
					<option value="5">★★★★★ (5/5)</option>
					<option value="4">★★★★☆ (4/5)</option>
					<option value="3">★★★☆☆ (3/5)</option>
					<option value="2">★★☆☆☆ (2/5)</option>
					<option value="1">★☆☆☆☆ (1/5)</option>
				</select>
				<textarea name="comment" rows="3" required placeholder="<?php esc_attr_e( 'Write your review... *', 'tpd-tool' ); ?>" class="tpd-ap4-textarea"></textarea>
				<div class="tpd-ap4-status" data-rev-status></div>
				<button type="submit" class="tpd-ap4-submit-btn"><?php esc_html_e( 'Submit Review', 'tpd-tool' ); ?></button>
			</form>
		</div>
	</div>

	<script>
	(function() {
		var root = document.getElementById('<?php echo esc_js( $uid_attr ); ?>');
		if (!root) return;

		var ajaxUrl = root.getAttribute('data-ajax-url');
		var nonce   = root.getAttribute('data-nonce');
		var postId  = root.getAttribute('data-advisor-post');
		var userId  = root.getAttribute('data-advisor-user');

		// Specialties buttons toggle
		root.querySelectorAll('.tpd-ap4-spec-btn').forEach(function(btn) {
			btn.addEventListener('click', function() {
				var key = btn.getAttribute('data-spec');
				var panel = root.querySelector('[data-spec-panel="' + key + '"]');
				var wasOpen = panel && panel.classList.contains('is-open');
				root.querySelectorAll('.tpd-ap4-spec-drawer').forEach(function(d) { d.classList.remove('is-open'); });
				root.querySelectorAll('.tpd-ap4-spec-btn').forEach(function(b) { b.classList.remove('is-active'); });
				if (panel && !wasOpen) {
					panel.classList.add('is-open');
					btn.classList.add('is-active');
				}
			});
		});

		// Modals
		root.querySelectorAll('.tpd-ap4-open-modal').forEach(function(btn) {
			btn.addEventListener('click', function() {
				var m = document.getElementById(btn.getAttribute('data-modal'));
				if (m) m.classList.add('is-open');
			});
		});
		root.querySelectorAll('.tpd-ap4-modal').forEach(function(modal) {
			modal.addEventListener('click', function(e) {
				if (e.target === modal || e.target.classList.contains('tpd-ap4-modal-close')) {
					modal.classList.remove('is-open');
				}
			});
		});

		// Inquiry AJAX Submit
		var inqForm = root.querySelector('.tpd-ap4-inquiry-form');
		if (inqForm) {
			inqForm.addEventListener('submit', function(e) {
				e.preventDefault();
				var st  = inqForm.querySelector('[data-inq-status]');
				var btn = inqForm.querySelector('.tpd-ap4-submit-btn');
				var fd  = new FormData(inqForm);
				fd.append('action', 'tpd_submit_client_inquiry');
				fd.append('nonce', nonce);
				fd.append('advisor_id', userId || postId);

				btn.disabled = true;
				st.className = 'tpd-ap4-status';
				fetch(ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
					.then(function(r) { return r.json(); })
					.then(function(res) {
						btn.disabled = false;
						if (res && res.success) {
							st.className = 'tpd-ap4-status is-ok';
							st.textContent = (res.data && res.data.message) || 'Inquiry sent!';
							inqForm.reset();
						} else {
							st.className = 'tpd-ap4-status is-err';
							st.textContent = (res && res.data && res.data.message) || 'Could not send inquiry.';
						}
					})
					.catch(function() {
						btn.disabled = false;
						st.className = 'tpd-ap4-status is-err';
						st.textContent = 'Connection error. Please try again.';
					});
			});
		}

		// Review AJAX Submit
		var revForm = root.querySelector('.tpd-ap4-review-form');
		if (revForm) {
			revForm.addEventListener('submit', function(e) {
				e.preventDefault();
				var st  = revForm.querySelector('[data-rev-status]');
				var btn = revForm.querySelector('.tpd-ap4-submit-btn');
				var fd  = new FormData(revForm);
				fd.append('action', 'tpd_submit_advisor_review');
				fd.append('nonce', nonce);
				fd.append('advisor_post_id', postId);

				btn.disabled = true;
				st.className = 'tpd-ap4-status';
				fetch(ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
					.then(function(r) { return r.json(); })
					.then(function(res) {
						btn.disabled = false;
						if (res && res.success && res.data && res.data.review) {
							var rv = res.data.review;
							var list = root.querySelector('[data-reviews-list]');
							if (list) {
								var card = document.createElement('article');
								card.className = 'tpd-ap4-review-card';
								var top = document.createElement('div');
								top.className = 'tpd-ap4-review-card-top';
								var auth = document.createElement('span');
								auth.className = 'tpd-ap4-review-author';
								auth.textContent = rv.author + (rv.trip ? ' — ' + rv.trip : '');
								var stars = document.createElement('span');
								stars.style.color = '#fbbf24';
								stars.style.fontSize = '11px';
								stars.textContent = '★'.repeat(Math.max(1, Math.min(5, parseInt(rv.rating || 5, 10))));
								top.appendChild(auth);
								top.appendChild(stars);
								var p = document.createElement('p');
								p.className = 'tpd-ap4-review-text';
								p.textContent = rv.comment;
								card.appendChild(top);
								card.appendChild(p);
								list.prepend(card);
							}
							var firstBtn = root.querySelector('[data-first-review-cta]');
							if (firstBtn) firstBtn.style.display = 'none';
							var sumLbl = root.querySelector('[data-summary-label]');
							if (sumLbl && res.data.summary_label) sumLbl.textContent = res.data.summary_label;
							var sumStars = root.querySelector('[data-summary-stars]');
							if (sumStars && res.data.avg_rating) {
								var filled = Math.round(parseFloat(res.data.avg_rating));
								sumStars.innerHTML = '';
								for (var i = 1; i <= 5; i++) {
									var ic = document.createElement('i');
									ic.className = i <= filled ? 'fa-solid fa-star' : 'fa-regular fa-star is-empty';
									sumStars.appendChild(ic);
								}
							}
							st.className = 'tpd-ap4-status is-ok';
							st.textContent = res.data.message || 'Review posted!';
							revForm.reset();
						} else {
							st.className = 'tpd-ap4-status is-err';
							st.textContent = (res && res.data && res.data.message) || 'Could not submit review.';
						}
					})
					.catch(function() {
						btn.disabled = false;
						st.className = 'tpd-ap4-status is-err';
						st.textContent = 'Connection error. Please try again.';
					});
			});
		}
	})();
	</script>
</div>
<?php
if ( ! empty( $tpd_is_standalone_template ) ) {
	wp_footer();
	echo '</body></html>';
}
