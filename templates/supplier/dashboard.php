<?php
/**
 * Supplier Portal - Supplier Dashboard
 * Dynamically connected to WP User Meta, supplier_listing CPT, ACF Field Groups,
 * and Super Admin Settings.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

TPD_Tool_Roles::enforce_portal_access( 'supplier' );
$current_user_id = get_current_user_id();

$user       = get_userdata( $current_user_id );
$user_tier  = tpd_get_user_tier( $current_user_id );
$plan_info  = class_exists( 'TPD_Tool_Settings' ) ? TPD_Tool_Settings::get_plan( $user_tier ) : array( 'name' => ucfirst( $user_tier ) );
$first_name = ( $user && $user->first_name ) ? $user->first_name : ( $user ? $user->display_name : 'Partner' );
$last_name  = ( $user && $user->last_name ) ? $user->last_name : '';
$full_name  = ( $user && $user->display_name ) ? $user->display_name : trim( $first_name . ' ' . $last_name );
$country    = (string) get_user_meta( $current_user_id, 'tpd_country_of_residence', true );

// All supplier_listing CPT posts owned by or assigned to this supplier
$my_listings = get_posts( array(
	'post_type'      => 'supplier_listing',
	'post_status'    => array( 'publish', 'pending', 'draft', 'private' ),
	'posts_per_page' => -1,
	'meta_query'     => array(
		'relation' => 'OR',
		array(
			'key'   => 'tpd_assigned_user',
			'value' => $current_user_id,
		),
		array(
			'key'   => 'post_author',
			'value' => $current_user_id,
		),
	),
) );
if ( empty( $my_listings ) ) {
	$my_listings = get_posts( array(
		'post_type'      => 'supplier_listing',
		'post_status'    => array( 'publish', 'pending', 'draft', 'private' ),
		'posts_per_page' => -1,
		'author'         => $current_user_id,
	) );
}

// Include any listings where the supplier is a team member or listing admin
$all_pub_listings = get_posts( array(
	'post_type'      => 'supplier_listing',
	'post_status'    => array( 'publish', 'pending', 'draft', 'private' ),
	'posts_per_page' => -1,
) );
$seen_lids = wp_list_pluck( $my_listings, 'ID' );
foreach ( $all_pub_listings as $cand_l ) {
	if ( ! in_array( $cand_l->ID, $seen_lids, true ) && class_exists( 'TPD_Tool_Profile_Editor' ) && TPD_Tool_Profile_Editor::can_user_access_listing( $cand_l->ID, $current_user_id ) ) {
		$my_listings[] = $cand_l;
		$seen_lids[]   = $cand_l->ID;
	}
}

$req_listing_id   = isset( $_GET['listing_id'] ) ? absint( $_GET['listing_id'] ) : 0;
$supplier_post_id = ! empty( $my_listings ) ? $my_listings[0]->ID : 0;
if ( $req_listing_id > 0 && in_array( $req_listing_id, $seen_lids, true ) ) {
	$supplier_post_id = $req_listing_id;
}
$is_listing_admin = $supplier_post_id && class_exists( 'TPD_Tool_Profile_Editor' ) ? TPD_Tool_Profile_Editor::is_user_listing_admin( $supplier_post_id, $current_user_id ) : true;
$listing_limits   = class_exists( 'TPD_Tool_Tiers' ) ? TPD_Tool_Tiers::get_supplier_listing_limits( $supplier_post_id, $current_user_id ) : array(
	'tier'                   => 'basic',
	'extra_contact_slots'    => 0,
	'custom_banner'          => false,
	'max_galleries'          => 0,
	'max_photos_per_gallery' => 0,
	'main_video'             => false,
	'max_tab_videos'         => 0,
	'max_pdfs'               => 0,
	'social_packs'           => false,
	'social_packs_public'    => false,
	'max_news'               => 0,
	'max_events'             => 0,
	'team_members'           => false,
	'max_associations'       => 0,
	'max_conferences'        => 0,
	'max_promotions'         => 0,
	'max_blogs'              => 0,
	'faqs'                   => false,
);
$listing_tier     = $listing_limits['tier'] ?? 'basic';
$is_supplier_enhanced = ( 'basic' !== $listing_tier );

// Pull real metadata from User & Active supplier_listing CPT
$company_name   = $supplier_post_id ? get_the_title( $supplier_post_id ) : __( 'No Active Listing', 'tpd-tool' );
$position_title = get_user_meta( $current_user_id, 'tpd_position_title', true ) ?: __( 'Supplier Partner', 'tpd-tool' );
$rep_phone      = get_user_meta( $current_user_id, 'tpd_phone', true ) ?: ( $supplier_post_id ? get_post_meta( $supplier_post_id, 'tpd_primary_rep_phone', true ) : '' );
$headshot_url   = get_user_meta( $current_user_id, 'tpd_headshot_url', true ) ?: ( $supplier_post_id ? get_post_meta( $supplier_post_id, 'tpd_rep_headshot_url', true ) : '' );
$avatar_src     = $headshot_url ?: 'https://ui-avatars.com/api/?name=' . rawurlencode( $full_name ) . '&background=236a7f&color=fff&size=128';
$rep_bio        = $user ? $user->description : get_user_meta( $current_user_id, 'tpd_bio', true );
$rep_add_phone  = get_user_meta( $current_user_id, 'tpd_additional_phone', true );
$rep_linkedin   = get_user_meta( $current_user_id, 'tpd_social_linkedin', true );
$rep_twitter    = get_user_meta( $current_user_id, 'tpd_social_twitter', true );
$rep_website    = get_user_meta( $current_user_id, 'tpd_website', true );

// Listing Showcase fields
$tagline                = $supplier_post_id ? get_post_meta( $supplier_post_id, 'tpd_tagline', true ) : '';
$booking_url            = $supplier_post_id ? get_post_meta( $supplier_post_id, 'tpd_booking_portal_url', true ) : '';
$education_training_url = $supplier_post_id ? get_post_meta( $supplier_post_id, 'tpd_education_training_url', true ) : '';
$additional_website     = $supplier_post_id ? get_post_meta( $supplier_post_id, 'tpd_additional_website', true ) : '';
$additional_phone_1     = $supplier_post_id ? get_post_meta( $supplier_post_id, 'tpd_additional_phone_1', true ) : '';
$additional_phone_2     = $supplier_post_id ? get_post_meta( $supplier_post_id, 'tpd_additional_phone_2', true ) : '';
$extra_contacts         = $supplier_post_id ? get_post_meta( $supplier_post_id, '_tpd_extra_contacts', true ) : array();
$extra_contacts         = is_array( $extra_contacts ) ? $extra_contacts : array();
$headquarters           = ( $supplier_post_id ? get_post_meta( $supplier_post_id, 'tpd_headquarters', true ) : '' ) ?: $country;
$rewards                = ( $supplier_post_id ? get_post_meta( $supplier_post_id, 'tpd_agent_rewards', true ) : '' ) ?: 'Yes';
$rewards_desc           = $supplier_post_id ? get_post_meta( $supplier_post_id, 'tpd_agent_rewards_desc', true ) : '';
$ustoa                  = ( $supplier_post_id ? get_post_meta( $supplier_post_id, 'tpd_member_ustoa', true ) : '' ) ?: 'No';
$asta                   = ( $supplier_post_id ? get_post_meta( $supplier_post_id, 'tpd_member_asta', true ) : '' ) ?: 'No';
$clia                   = ( $supplier_post_id ? get_post_meta( $supplier_post_id, 'tpd_member_clia', true ) : '' ) ?: 'No';
$associations           = $supplier_post_id ? get_post_meta( $supplier_post_id, 'tpd_associations', true ) : '';
$logo_url               = ( $supplier_post_id ? get_post_meta( $supplier_post_id, 'tpd_logo_url', true ) : '' ) ?: get_user_meta( $current_user_id, 'tpd_logo_url', true );
$banner_url             = ( $supplier_post_id ? get_post_meta( $supplier_post_id, 'tpd_banner_url', true ) : '' ) ?: 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=1600&auto=format&fit=crop&q=80';
$gallery_images         = class_exists( 'TPD_Tool_Profile_Editor' ) ? TPD_Tool_Profile_Editor::get_user_gallery( $current_user_id, $supplier_post_id ) : array();
$photo_galleries        = $supplier_post_id ? get_post_meta( $supplier_post_id, '_tpd_photo_galleries', true ) : array();
$photo_galleries        = is_array( $photo_galleries ) ? $photo_galleries : array();
if ( empty( $photo_galleries ) && ! empty( $gallery_images ) ) {
	$photo_galleries = array( array( 'title' => 'Featured Gallery', 'photos' => $gallery_images ) );
}
$video_url              = $supplier_post_id ? get_post_meta( $supplier_post_id, 'tpd_main_video_url', true ) : '';
$promo_title            = $supplier_post_id ? get_post_meta( $supplier_post_id, 'tpd_promo_title', true ) : '';
$promo_desc             = $supplier_post_id ? get_post_meta( $supplier_post_id, 'tpd_promo_desc', true ) : '';
$description            = $supplier_post_id ? get_post_field( 'post_content', $supplier_post_id ) : '';
$public_url             = $supplier_post_id ? get_permalink( $supplier_post_id ) : home_url( '/suppliers/' );

// Social Media Links
$social_facebook  = $supplier_post_id ? get_post_meta( $supplier_post_id, 'tpd_social_facebook', true ) : '';
$social_twitter   = $supplier_post_id ? get_post_meta( $supplier_post_id, 'tpd_social_twitter', true ) : '';
$social_youtube   = $supplier_post_id ? get_post_meta( $supplier_post_id, 'tpd_social_youtube', true ) : '';
$social_instagram = $supplier_post_id ? get_post_meta( $supplier_post_id, 'tpd_social_instagram', true ) : '';
$social_tiktok    = $supplier_post_id ? get_post_meta( $supplier_post_id, 'tpd_social_tiktok', true ) : '';
$social_linkedin  = $supplier_post_id ? get_post_meta( $supplier_post_id, 'tpd_social_linkedin', true ) : '';

// Taxonomies (Destinations, Styles, Supplier Types)
$selected_destinations = $supplier_post_id ? wp_get_object_terms( $supplier_post_id, 'travel_destination', array( 'fields' => 'names' ) ) : array();
if ( is_wp_error( $selected_destinations ) || ! is_array( $selected_destinations ) ) {
	$selected_destinations = array();
}
$selected_styles = $supplier_post_id ? wp_get_object_terms( $supplier_post_id, 'travel_style', array( 'fields' => 'names' ) ) : array();
if ( is_wp_error( $selected_styles ) || ! is_array( $selected_styles ) ) {
	$selected_styles = array();
}
$selected_style  = ! empty( $selected_styles ) ? $selected_styles[0] : '';

$selected_stypes = $supplier_post_id ? wp_get_object_terms( $supplier_post_id, 'supplier_type', array( 'fields' => 'names' ) ) : array();
if ( is_wp_error( $selected_stypes ) || ! is_array( $selected_stypes ) ) {
	$selected_stypes = array();
}
$selected_stype  = ! empty( $selected_stypes ) ? $selected_stypes[0] : ( $supplier_post_id ? get_post_meta( $supplier_post_id, 'tpd_supplier_type', true ) : '' );

// Master Curated Lists (82 Styles, 30 Supplier Types, Grouped Destinations)
$dest_groups              = class_exists( 'TPD_Tool_Settings' ) ? TPD_Tool_Settings::get_destinations_grouped() : array();
$available_styles         = class_exists( 'TPD_Tool_Settings' ) ? TPD_Tool_Settings::get_travel_styles_list() : array();
$available_supplier_types = class_exists( 'TPD_Tool_Settings' ) ? TPD_Tool_Settings::get_supplier_types_list() : array();

// 8-Section Manage Your Content Meta
$conferences           = $supplier_post_id ? get_post_meta( $supplier_post_id, '_tpd_supplier_conferences', true ) : array();
$conferences           = is_array( $conferences ) ? $conferences : array();
$associations_list     = $supplier_post_id ? get_post_meta( $supplier_post_id, '_tpd_supplier_associations', true ) : array();
$associations_list     = is_array( $associations_list ) ? $associations_list : array();
$resources             = $supplier_post_id ? get_post_meta( $supplier_post_id, '_tpd_supplier_resources', true ) : array();
$resources             = is_array( $resources ) ? $resources : array();
$social_packs          = $supplier_post_id ? get_post_meta( $supplier_post_id, '_tpd_social_packs', true ) : array();
$social_packs          = is_array( $social_packs ) ? $social_packs : array();
$supplier_news         = $supplier_post_id ? get_post_meta( $supplier_post_id, '_tpd_supplier_news', true ) : array();
$supplier_news         = is_array( $supplier_news ) ? $supplier_news : array();
$supplier_events       = $supplier_post_id ? get_post_meta( $supplier_post_id, '_tpd_supplier_events', true ) : array();
$supplier_events       = is_array( $supplier_events ) ? $supplier_events : array();
$supplier_promotions   = $supplier_post_id ? get_post_meta( $supplier_post_id, '_tpd_supplier_promotions', true ) : array();
$supplier_promotions   = is_array( $supplier_promotions ) ? $supplier_promotions : array();
$supplier_blogs        = $supplier_post_id ? get_post_meta( $supplier_post_id, '_tpd_supplier_blogs', true ) : array();
$supplier_blogs        = is_array( $supplier_blogs ) ? $supplier_blogs : array();
$supplier_faqs         = $supplier_post_id ? get_post_meta( $supplier_post_id, '_tpd_supplier_faqs', true ) : array();
$supplier_faqs         = is_array( $supplier_faqs ) ? $supplier_faqs : array();
$supplier_videos       = $supplier_post_id ? get_post_meta( $supplier_post_id, '_tpd_supplier_videos', true ) : array();
$supplier_videos       = is_array( $supplier_videos ) ? $supplier_videos : array();
$supplier_reviews      = $supplier_post_id ? get_post_meta( $supplier_post_id, 'tpd_supplier_reviews', true ) : array();
$supplier_reviews      = is_array( $supplier_reviews ) ? $supplier_reviews : array();

// Virtual Office Team Members + Registered Supplier Users for Team Assignment
$team_members = $supplier_post_id ? get_post_meta( $supplier_post_id, '_tpd_team_members', true ) : array();
$team_members = is_array( $team_members ) ? $team_members : array();
// Only accounts connected to this listing (approved join request / accepted invite) can be picked.
$supp_connected_users = $supplier_post_id ? TPD_Tool_Team_Connections::connected_users( $supplier_post_id ) : array();
$all_supplier_users   = array();
$tc_admin_ids         = $supplier_post_id ? array_map( 'intval', (array) get_post_meta( $supplier_post_id, '_tpd_listing_admins', true ) ) : array();
$tc_is_team_admin     = function ( $uid ) use ( $supplier_post_id, $tc_admin_ids ) {
	return $uid > 0 && ( in_array( (int) $uid, $tc_admin_ids, true ) || TPD_Tool_Profile_Editor::is_listing_owner( $supplier_post_id, $uid ) );
};
$tc_team_uids         = array_map( function ( $tm ) {
	return is_array( $tm ) && ! empty( $tm['user_id'] ) ? (int) $tm['user_id'] : 0;
}, $team_members );
foreach ( $supp_connected_users as $su_c ) {
	if ( ! in_array( (int) $su_c->ID, $tc_team_uids, true ) ) {
		$all_supplier_users[] = $su_c;
	}
}

$metrics       = TPD_Tool_Analytics::get_supplier_metrics( $supplier_post_id, $current_user_id );
$recent_convos = TPD_Tool_Chat::get_recent_conversations( $current_user_id );
$all_plans     = class_exists( 'TPD_Tool_Settings' ) ? TPD_Tool_Settings::get_plans( 'supplier' ) : array();
$form_cfg      = class_exists( 'TPD_Tool_Settings' ) ? TPD_Tool_Settings::get_form_config() : array();
$countries     = ! empty( $form_cfg['countries'] ) ? $form_cfg['countries'] : array( 'United States', 'Canada', 'United Kingdom', 'Australia', 'Germany', 'France', 'Italy', 'Spain', 'Other' );
$faqs          = class_exists( 'TPD_Tool_Settings' ) ? TPD_Tool_Settings::get_faqs() : array();

// All directory listings for Claim a Listing search
$all_directory_listings = get_posts( array(
	'post_type'      => 'supplier_listing',
	'posts_per_page' => 30,
	'post_status'    => 'publish',
) );
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?php esc_html_e( 'Supplier Portal | Travel Partner Directory by TARC', 'tpd-tool' ); ?></title>
	<?php wp_head(); ?>
</head>
<body class="tpd-app-body tpd-theme-dark-sidebar">

<div class="tpd-portal-shell">
	<!-- 1. LEFT SIDEBAR -->
	<aside class="tpd-portal-sidebar">
		<div class="tpd-sidebar-brand">
			<div class="tpd-sb-logo-icon"><i class="fa-solid fa-compass"></i></div>
			<div class="tpd-sb-logo-copy">
				<span class="tpd-sb-title">TRAVEL PARTNER</span>
				<span class="tpd-sb-subtitle">DIRECTORY</span>
				<span class="tpd-sb-by">BY TARC</span>
			</div>
		</div>

		<nav class="tpd-sb-menu">
			<ul class="tpd-sb-nav-list">
				<li class="tpd-nav-item active">
					<a href="#tpd-supp-overview" class="tpd-tab-link" data-view="supp-overview">
						<i class="fa-solid fa-house"></i>
						<span><?php esc_html_e( 'User Dashboard', 'tpd-tool' ); ?></span>
					</a>
				</li>
				<li class="tpd-nav-item">
					<a href="#tpd-supp-listings" class="tpd-tab-link" data-view="supp-listings">
						<i class="fa-solid fa-building-flag"></i>
						<span><?php esc_html_e( 'My Partner Listings', 'tpd-tool' ); ?></span>
					</a>
				</li>
				<li class="tpd-nav-item">
					<a href="#tpd-supp-chat" class="tpd-tab-link" data-view="supp-chat">
						<i class="fa-regular fa-comments"></i>
						<span><?php esc_html_e( 'Chat & Messages', 'tpd-tool' ); ?></span>
					</a>
				</li>
				<li class="tpd-nav-item">
					<a href="#tpd-supp-meetings" class="tpd-tab-link" data-view="supp-meetings">
						<i class="fa-regular fa-calendar-check"></i>
						<span><?php esc_html_e( 'Meeting Requests', 'tpd-tool' ); ?></span>
					</a>
				</li>
				<li class="tpd-nav-item">
					<a href="#tpd-supp-resources" class="tpd-tab-link" data-view="supp-resources">
						<i class="fa-solid fa-graduation-cap"></i>
						<span><?php esc_html_e( 'Resources & Academy', 'tpd-tool' ); ?></span>
					</a>
				</li>
				<li class="tpd-nav-item">
					<a href="#tpd-supp-settings" class="tpd-tab-link" data-view="supp-settings">
						<i class="fa-regular fa-id-card"></i>
						<span><?php esc_html_e( 'Profile Settings', 'tpd-tool' ); ?></span>
					</a>
				</li>
				<li class="tpd-nav-item">
					<a href="#tpd-supp-partnership" class="tpd-tab-link" data-view="supp-partnership">
						<i class="fa-solid fa-handshake"></i>
						<span><?php esc_html_e( 'TARC Partnership Page', 'tpd-tool' ); ?></span>
					</a>
				</li>
				<li class="tpd-nav-item">
					<a href="#tpd-supp-help" class="tpd-tab-link" data-view="supp-help">
						<i class="fa-regular fa-circle-question"></i>
						<span><?php esc_html_e( 'Help & Support', 'tpd-tool' ); ?></span>
					</a>
				</li>
			</ul>

			<!-- Dynamic Left Navigation Sidebar Square Ads (Directly Under Help & Support) -->
			<?php
			$left_sidebar_ads = TPD_Tool_Settings::get_left_sidebar_ads();
			if ( ! empty( $left_sidebar_ads ) ) :
			?>
				<div class="tpd-sb-ads-container">
					<?php foreach ( $left_sidebar_ads as $lad ) :
						if ( empty( $lad['image_url'] ) || ( isset( $lad['status'] ) && 'inactive' === $lad['status'] ) ) {
							continue;
						}
						$lad_link   = ! empty( $lad['link_url'] ) ? $lad['link_url'] : '#';
						$lad_target = ( ! empty( $lad['target'] ) && '_blank' === $lad['target'] ) || ( strpos( $lad_link, 'http' ) === 0 ) ? '_blank' : '_self';
						$lad_alt    = ! empty( $lad['alt_text'] ) ? $lad['alt_text'] : 'Partner Sponsor';
					?>
						<div class="tpd-sb-ad-card">
							<a href="<?php echo esc_url( $lad_link ); ?>" target="<?php echo esc_attr( $lad_target ); ?>" rel="noopener noreferrer" title="<?php echo esc_attr( $lad_alt ); ?>">
								<img src="<?php echo esc_url( $lad['image_url'] ); ?>" alt="<?php echo esc_attr( $lad_alt ); ?>" class="tpd-sb-ad-img">
							</a>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</nav>

		<div class="tpd-sb-bottom-actions">
			<a href="<?php echo esc_url( $public_url ); ?>" target="_blank" class="tpd-btn tpd-btn-outline-white tpd-btn-sm tpd-btn-block mb-2" style="text-decoration:none; text-align:center;">
				<i class="fa-solid fa-arrow-up-right-from-square"></i> <?php esc_html_e( 'View My Public Listing', 'tpd-tool' ); ?>
			</a>
			<a href="<?php echo esc_url( home_url( '/supplier-profile/?user_id=' . $current_user_id ) ); ?>" target="_blank" class="tpd-btn tpd-btn-teal tpd-btn-sm tpd-btn-block mb-3" style="text-decoration:none; text-align:center;">
				<i class="fa-solid fa-user-tie"></i> <?php esc_html_e( 'View Public Rep Profile', 'tpd-tool' ); ?>
			</a>
			<div class="tpd-sb-help-prompt tpd-tab-link" data-view="supp-help" style="cursor:pointer;">
				<i class="fa-regular fa-circle-question"></i>
				<div>
					<strong><?php esc_html_e( 'Need Help?', 'tpd-tool' ); ?></strong>
					<span><?php esc_html_e( 'Contact the TARC Team', 'tpd-tool' ); ?></span>
				</div>
			</div>
		</div>
	</aside>

	<!-- 2. MAIN WORKSPACE -->
	<div class="tpd-portal-body">
		<!-- Top Navigation Header -->
		<header class="tpd-portal-topbar">
			<div class="tpd-portal-title-area">
				<h2><?php esc_html_e( 'Supplier Portal', 'tpd-tool' ); ?></h2>
			</div>

			<div class="tpd-topbar-actions">
				<?php if ( current_user_can( 'manage_options' ) ) : ?>
					<a href="<?php echo esc_url( home_url( '/tpd-admin/' ) ); ?>" class="tpd-btn tpd-btn-xs tpd-btn-outline" style="text-decoration:none;">
						<i class="fa-solid fa-shield-halved text-gold"></i> <?php esc_html_e( 'Super Admin Hub', 'tpd-tool' ); ?>
					</a>
				<?php endif; ?>

				<?php if ( TPD_Tool_Roles::is_dual_role( $current_user_id ) || current_user_can( 'manage_options' ) ) : ?>
					<a href="<?php echo esc_url( home_url( '/advisor-dashboard/' ) ); ?>" class="tpd-btn tpd-btn-xs tpd-btn-outline" style="text-decoration:none; border-color:#236a7f; color:#236a7f; font-weight:700;">
						<i class="fa-solid fa-repeat"></i> <?php esc_html_e( 'Switch to Advisor Portal', 'tpd-tool' ); ?>
					</a>
				<?php endif; ?>

				<!-- Company Pill (Real Company Name) -->
				<div class="tpd-company-pill-dropdown tpd-tab-link" data-view="supp-listings" style="cursor:pointer;">
					<i class="fa-solid fa-crown text-gold"></i>
					<span class="tpd-company-name"><?php echo esc_html( $company_name ); ?></span>
				</div>

				<!-- User Profile Pill -->
				<div class="tpd-user-pill-dropdown tpd-tab-link" data-view="supp-settings" style="cursor:pointer;">
					<img src="<?php echo esc_url( $avatar_src ); ?>" alt="<?php echo esc_attr( $full_name ); ?>" class="tpd-user-avatar-sm">
					<div class="tpd-user-pill-info">
						<span class="tpd-user-name"><?php echo esc_html( $full_name ); ?></span>
						<span class="tpd-user-role-label"><span class="tpd-user-pos-label"><?php echo esc_html( $position_title ); ?></span></span>
					</div>
				</div>

				<a href="<?php echo esc_url( wp_logout_url( home_url( '/supplier-login/' ) ) ); ?>" class="tpd-top-icon-btn" title="<?php esc_attr_e( 'Log Out', 'tpd-tool' ); ?>" style="text-decoration:none; color:#6b7280;">
					<i class="fa-solid fa-right-from-bracket"></i>
				</a>
			</div>
		</header>

		<main class="tpd-workspace-content">
			<?php if ( isset( $_GET['cross_role_notice'] ) && 'advisor' === $_GET['cross_role_notice'] && ! TPD_Tool_Roles::is_advisor( $current_user_id ) ) : ?>
				<div style="background:#e8f0f3; border:1.5px solid #236a7f; border-radius:12px; padding:16px 22px; margin-bottom:22px; display:flex; align-items:center; justify-content:space-between; gap:16px; flex-wrap:wrap;">
					<div style="display:flex; align-items:center; gap:12px;">
						<i class="fa-solid fa-user-tie" style="font-size:22px; color:#236a7f;"></i>
						<div>
							<strong style="color:#1e5d6f; font-size:14.5px; display:block;"><?php esc_html_e( 'Your email is currently registered as a Supplier Partner only.', 'tpd-tool' ); ?></strong>
							<span style="color:#4b5563; font-size:13px;"><?php esc_html_e( 'Would you like to also register as a Travel Advisor with the same email and access both dashboards?', 'tpd-tool' ); ?></span>
						</div>
					</div>
					<a href="<?php echo esc_url( home_url( '/advisor-registration/?cross_role=1' ) ); ?>" class="tpd-btn tpd-btn-sm tpd-btn-primary" style="text-decoration:none; background:#236a7f; border-color:#236a7f;">
						<i class="fa-solid fa-plus-circle"></i> <?php esc_html_e( 'Continue as Travel Advisor Also', 'tpd-tool' ); ?>
					</a>
				</div>
			<?php endif; ?>
			<!-- VIEW 1: OVERVIEW -->
			<div id="tpd-supp-overview" class="tpd-tab-panel active">
				<!-- Welcome Banner (Real Company Name & Banner) -->
				<div class="tpd-hero-welcome-card tpd-supplier-hero-card" style="background-image: linear-gradient(90deg, rgba(21, 65, 79, 0.9) 0%, rgba(21, 65, 79, 0.4) 60%, rgba(21, 65, 79, 0.1) 100%), url('<?php echo esc_url( $banner_url ); ?>');">
					<div class="tpd-shc-badge-card">
						<i class="fa-solid fa-crown text-gold fa-2x"></i>
						<h3 class="tpd-company-name"><?php echo esc_html( $company_name ); ?></h3>
						<small><?php echo esc_html( strtoupper( $tagline ?: 'VERIFIED SUPPLIER PARTNER' ) ); ?></small>
					</div>

					<div class="tpd-shc-text">
						<h1>Welcome back, <span><?php echo esc_html( $first_name ); ?>!</span></h1>
						<p><?php esc_html_e( 'Manage your brand presence, connect with travel advisors, and grow your trade partnerships.', 'tpd-tool' ); ?></p>
					</div>

					<div class="tpd-shc-actions">
						<a href="<?php echo esc_url( $public_url ); ?>" target="_blank" class="tpd-btn tpd-btn-sm tpd-btn-outline-white" style="text-decoration:none;">
							<i class="fa-solid fa-arrow-up-right-from-square"></i> <?php esc_html_e( 'View Public Listing', 'tpd-tool' ); ?>
						</a>
					</div>
				</div>

				<!-- 4 Metric Stat Cards -->
				<div class="tpd-metrics-row-4" style="display:grid; grid-template-columns: repeat(4, 1fr); gap:16px; margin:24px 0;">
					<div class="tpd-metric-widget-mini">
						<div class="tpd-mwm-top">
							<i class="fa-solid fa-users text-blue"></i>
							<span class="tpd-mwm-value"><?php echo esc_html( $metrics['views']['value'] ); ?></span>
						</div>
						<span class="tpd-mwm-label"><?php echo esc_html( $metrics['views']['label'] ); ?></span>
						<span class="tpd-mwm-trend text-green"><i class="fa-solid fa-arrow-up"></i> <?php echo esc_html( $metrics['views']['trend'] . ' ' . $metrics['views']['sub'] ); ?></span>
					</div>

					<div class="tpd-metric-widget-mini">
						<div class="tpd-mwm-top">
							<i class="fa-solid fa-comments text-cyan"></i>
							<span class="tpd-mwm-value"><?php echo esc_html( $metrics['conversations']['value'] ); ?></span>
						</div>
						<span class="tpd-mwm-label"><?php esc_html_e( 'Active Conversations', 'tpd-tool' ); ?></span>
						<span class="tpd-mwm-trend text-green"><i class="fa-solid fa-arrow-up"></i> <?php echo esc_html( $metrics['conversations']['trend'] ); ?></span>
					</div>

					<div class="tpd-metric-widget-mini">
						<div class="tpd-mwm-top">
							<i class="fa-regular fa-calendar-check text-purple"></i>
							<span class="tpd-mwm-value"><?php echo esc_html( $metrics['meetings']['value'] ); ?></span>
						</div>
						<span class="tpd-mwm-label"><?php echo esc_html( $metrics['meetings']['label'] ); ?></span>
						<span class="tpd-mwm-trend text-green"><i class="fa-solid fa-arrow-up"></i> <?php echo esc_html( $metrics['meetings']['trend'] ); ?></span>
					</div>

					<div class="tpd-metric-widget-mini">
						<div class="tpd-mwm-top">
							<i class="fa-solid fa-star text-gold"></i>
							<span class="tpd-mwm-value"><?php echo esc_html( $metrics['saves']['value'] ); ?></span>
						</div>
						<span class="tpd-mwm-label"><?php echo esc_html( $metrics['saves']['label'] ); ?></span>
						<span class="tpd-mwm-trend text-green"><i class="fa-solid fa-arrow-up"></i> <?php echo esc_html( $metrics['saves']['trend'] ); ?></span>
					</div>
				</div>

				<!-- 3-Column Layout -->
				<div class="tpd-supplier-dashboard-grid-3">
					<!-- COLUMN 1: Virtual Office & Manage Content -->
					<div class="tpd-sd-col">
						<div class="tpd-card-box tpd-virtual-office-card">
							<div class="tpd-box-header-clean">
								<div>
									<h4><?php esc_html_e( 'VIRTUAL OFFICE', 'tpd-tool' ); ?></h4>
									<span class="tpd-online-badge-text"><i class="fa-solid fa-circle text-green"></i> <?php echo count( $team_members ); ?> Team Member<?php echo count( $team_members ) > 1 ? 's' : ''; ?> Online</span>
								</div>
								<?php if ( $is_listing_admin ) : ?>
									<a href="#tpd-supp-listings" class="tpd-clean-link tpd-tab-link" data-view="supp-listings" data-subtab="set-team"><?php esc_html_e( 'Manage Team', 'tpd-tool' ); ?></a>
								<?php endif; ?>
							</div>

							<div class="tpd-vo-members-list">
								<?php foreach ( $team_members as $tm ) :
									$tm_avatar = ! empty( $tm['photo_url'] ) ? $tm['photo_url'] : 'https://ui-avatars.com/api/?name=' . rawurlencode( $tm['name'] ) . '&background=236a7f&color=fff&size=96';
								?>
									<div class="tpd-vo-member-row">
										<img src="<?php echo esc_url( $tm_avatar ); ?>" alt="<?php echo esc_attr( $tm['name'] ); ?>" class="tpd-vom-avatar">
										<div class="tpd-vom-info">
											<strong><?php echo esc_html( $tm['name'] ); ?></strong>
											<span class="tpd-vom-role"><?php echo esc_html( ! empty( $tm['title'] ) ? $tm['title'] : 'Trade Representative' ); ?></span>
											<?php if ( ! empty( $tm['email'] ) ) : ?>
												<span class="tpd-vom-spec"><?php echo esc_html( $tm['email'] ); ?></span>
											<?php endif; ?>
										</div>
									</div>
								<?php endforeach; ?>
							</div>
						</div>

						<!-- Manage Your Content Tiles (8 Exact Sections) -->
						<?php if ( ! $is_listing_admin ) : ?>
						<div class="tpd-card-box tpd-manage-content-card" id="tpd-team-member-note">
							<h4><?php esc_html_e( 'YOUR ROLE: TEAM MEMBER', 'tpd-tool' ); ?></h4>
							<p style="margin:0 0 12px; font-size:13px; color:#4b5563; line-height:1.6;"><?php esc_html_e( 'You are listed on this listing and can chat with advisors through it. Editing the listing, managing the team and upgrading the plan are done by its Listing Admins.', 'tpd-tool' ); ?></p>
							<a href="#tpd-supp-chat" class="tpd-btn tpd-btn-sm tpd-tab-link" data-view="supp-chat" style="background:#236a7f; color:#fff; text-decoration:none;"><i class="fa-solid fa-comments"></i> <?php esc_html_e( 'Open Chat & Messages', 'tpd-tool' ); ?></a>
						</div>
						<?php else : ?>
						<div class="tpd-card-box tpd-manage-content-card">
							<h4><?php esc_html_e( 'MANAGE YOUR CONTENT', 'tpd-tool' ); ?></h4>
							<div class="tpd-myc-grid-8">
								<a href="#tpd-supp-listings" class="tpd-myc-tile tpd-tab-link" data-view="supp-listings" data-subtab="set-basic">
									<i class="fa-regular fa-file-lines"></i>
									<strong>Basic Information</strong>
									<p>Company bio, contact slots & logo.</p>
								</a>
								<a href="#tpd-supp-listings" class="tpd-myc-tile tpd-tab-link" data-view="supp-listings" data-subtab="set-media">
									<i class="fa-regular fa-images"></i>
									<strong>Images & Media</strong>
									<p>Galleries (up to 3) & showcase videos.</p>
								</a>
								<a href="#tpd-supp-listings" class="tpd-myc-tile tpd-tab-link" data-view="supp-listings" data-subtab="set-resources">
									<i class="fa-regular fa-folder-open"></i>
									<strong>Advisor Resources</strong>
									<p>PDFs (5–20) & Social Media Packs.</p>
								</a>
								<a href="#tpd-supp-listings" class="tpd-myc-tile tpd-tab-link" data-view="supp-listings" data-subtab="set-news-events">
									<i class="fa-regular fa-newspaper"></i>
									<strong>News & Events</strong>
									<p>Brand press release & upcoming events.</p>
								</a>
								<a href="#tpd-supp-listings" class="tpd-myc-tile tpd-tab-link" data-view="supp-listings" data-subtab="set-team">
									<i class="fa-solid fa-users"></i>
									<strong>Team Members</strong>
									<p>Virtual Office reps & Admin roles.</p>
								</a>
								<a href="#tpd-supp-listings" class="tpd-myc-tile tpd-tab-link" data-view="supp-listings" data-subtab="set-associations">
									<i class="fa-solid fa-award"></i>
									<strong>Associations & Events</strong>
									<p>Consortia & dated trade conferences.</p>
								</a>
								<a href="#tpd-supp-listings" class="tpd-myc-tile tpd-tab-link" data-view="supp-listings" data-subtab="set-promotions">
									<i class="fa-solid fa-tags"></i>
									<strong>Promotions & Offers</strong>
									<p>Up to 3 active commission offers.</p>
								</a>
								<a href="#tpd-supp-listings" class="tpd-myc-tile tpd-tab-link" data-view="supp-listings" data-subtab="set-blogs-faqs">
									<i class="fa-solid fa-circle-question"></i>
									<strong>Blogs, FAQs & Reviews</strong>
									<p>Articles, advisor FAQs & review replies.</p>
								</a>
							</div>
						</div>
						<?php endif; ?>
					</div>

					<!-- COLUMN 2: Recent Conversations -->
					<div class="tpd-sd-col">
						<div class="tpd-card-box tpd-recent-convos-card">
							<div class="tpd-box-header-clean">
								<h4><?php esc_html_e( 'RECENT CONVERSATIONS', 'tpd-tool' ); ?></h4>
								<a href="#tpd-supp-chat" class="tpd-clean-link tpd-tab-link" data-view="supp-chat"><?php esc_html_e( 'View All', 'tpd-tool' ); ?></a>
							</div>

							<div class="tpd-rc-list">
								<?php foreach ( $recent_convos as $rc ) : ?>
									<div class="tpd-rc-item tpd-open-chat-btn" data-recipient-id="<?php echo esc_attr( $rc['rep_id'] ); ?>" data-recipient-name="<?php echo esc_attr( $rc['name'] ); ?>">
										<img src="<?php echo esc_url( $rc['avatar'] ); ?>" alt="<?php echo esc_attr( $rc['name'] ); ?>" class="tpd-rc-avatar">
										<div class="tpd-rc-body">
											<div class="tpd-rc-head">
												<strong><?php echo esc_html( $rc['name'] ); ?></strong>
												<span class="tpd-rc-time"><?php echo esc_html( $rc['time'] ); ?></span>
											</div>
											<span class="tpd-rc-agency"><?php echo esc_html( $rc['agency'] ); ?></span>
											<p class="tpd-rc-snippet"><?php echo esc_html( $rc['snippet'] ); ?></p>
										</div>
									</div>
								<?php endforeach; ?>
							</div>
						</div>
					</div>

					<!-- COLUMN 3: Profile Status -->
					<div class="tpd-sd-col">
						<div class="tpd-card-box tpd-profile-status-card">
							<div class="tpd-box-header-clean">
								<h4><?php esc_html_e( 'YOUR LISTING STATUS', 'tpd-tool' ); ?></h4>
								<span class="tpd-badge-live"><i class="fa-solid fa-circle"></i> Live & Visible</span>
							</div>
							<p class="tpd-ps-desc"><?php printf( esc_html__( 'Your company listing (%s) is active and connected to WP Admin.', 'tpd-tool' ), esc_html( $company_name ) ); ?></p>

							<ul class="tpd-checklist-items">
								<li class="checked"><i class="fa-solid fa-circle-check"></i> Company Name & Representative Linked</li>
								<li class="checked"><i class="fa-solid fa-circle-check"></i> Virtual Office Team Active</li>
								<li class="checked"><i class="fa-solid fa-circle-check"></i> Directory Profile Published</li>
							</ul>

							<div class="tpd-ps-footer-thumb">
								<img src="<?php echo esc_url( $banner_url ); ?>" alt="Preview">
								<?php if ( $is_listing_admin ) : ?>
									<a href="#tpd-supp-listings" class="tpd-link-arrow tpd-tab-link" data-view="supp-listings"><?php esc_html_e( 'Edit My Listing', 'tpd-tool' ); ?> &rarr;</a>
								<?php endif; ?>
							</div>
						</div>
					</div>
				</div>

				<!-- Dynamic Bottom Banner Ads (Overview Workspace Footer) -->
				<?php
				$bottom_strip_ads = TPD_Tool_Settings::get_bottom_strip_ads();
				if ( ! empty( $bottom_strip_ads ) ) :
				?>
					<div class="tpd-overview-bottom-ads-strip" style="margin-top:28px;">
						<div class="tpd-bottom-ads-grid" style="display:grid; grid-template-columns: repeat(<?php echo min( count( $bottom_strip_ads ), 4 ); ?>, 1fr); gap:16px;">
							<?php foreach ( $bottom_strip_ads as $b_ad ) :
								if ( empty( $b_ad['image_url'] ) || ( isset( $b_ad['status'] ) && 'inactive' === $b_ad['status'] ) ) {
									continue;
								}
								$b_link   = ! empty( $b_ad['link_url'] ) ? $b_ad['link_url'] : '#';
								$b_target = ( ! empty( $b_ad['target'] ) && '_blank' === $b_ad['target'] ) || ( strpos( $b_link, 'http' ) === 0 ) ? '_blank' : '_self';
								$b_alt    = ! empty( $b_ad['alt_text'] ) ? $b_ad['alt_text'] : 'Partner Offer';
							?>
								<div class="tpd-bottom-ad-card" style="border-radius:12px; overflow:hidden; border:1px solid #e7e3db; box-shadow:0 2px 8px rgba(0,0,0,0.04); transition:all 0.2s ease; background:#fff;">
									<a href="<?php echo esc_url( $b_link ); ?>" target="<?php echo esc_attr( $b_target ); ?>" rel="noopener noreferrer" title="<?php echo esc_attr( $b_alt ); ?>" style="display:block; width:100%; height:100%;">
										<img src="<?php echo esc_url( $b_ad['image_url'] ); ?>" alt="<?php echo esc_attr( $b_alt ); ?>" style="width:100%; height:140px; object-fit:cover; display:block;">
									</a>
								</div>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endif; ?>
			</div>

			<!-- VIEW 2: MY PARTNER LISTINGS (Create Basic Listing + Claim + Admin-Only 8-Section Content Manager) -->
			<div id="tpd-supp-listings" class="tpd-tab-panel">
				<!-- Top Action Header -->
				<div class="tpd-card-box mb-4" style="background:#1e5d6f; color:#ffffff; padding:24px 30px; border-radius:14px;">
					<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px;">
						<div>
							<h3 style="margin:0 0 6px; font-size:20px; font-weight:800; color:#ffffff;"><i class="fa-solid fa-building-flag text-gold"></i> <?php esc_html_e( 'My Partner Listings & Content Hub', 'tpd-tool' ); ?></h3>
							<p style="margin:0; font-size:13.5px; color:#d6d1c7;"><?php esc_html_e( 'Create a new Basic listing, claim your existing brand listing, or select a listing you Admin to Manage Your Content.', 'tpd-tool' ); ?></p>
						</div>
						<div style="display:flex; gap:10px; flex-wrap:wrap;">
							<button type="button" class="tpd-btn tpd-btn-sm tpd-btn-primary" id="tpd-btn-create-new-listing" style="background:#236a7f; border-color:#236a7f;">
								<i class="fa-solid fa-plus"></i> <?php esc_html_e( 'Create New Basic Listing', 'tpd-tool' ); ?>
							</button>
							<button type="button" class="tpd-btn tpd-btn-sm tpd-btn-outline-white" id="tpd-btn-toggle-claim-box">
								<i class="fa-solid fa-hand-holding-hand"></i> <?php esc_html_e( 'Claim Existing Listing', 'tpd-tool' ); ?>
							</button>
						</div>
					</div>
				</div>

				<!-- Create New Basic Listing Drawer -->
				<div id="tpd-supp-create-basic-section" class="tpd-card-box mb-4" style="display:none; border:2px solid #236a7f; background:#e8f0f3;">
					<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
						<div>
							<h4 style="margin:0; color:#1e5d6f;"><i class="fa-solid fa-plus-circle text-teal"></i> <?php esc_html_e( 'Create New Basic Listing', 'tpd-tool' ); ?></h4>
							<p style="margin:3px 0 0; font-size:12.5px; color:#4b5563;"><?php esc_html_e( 'Every new listing starts on the Free Basic tier. You will automatically become the Listing Admin.', 'tpd-tool' ); ?></p>
						</div>
						<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-outline" onclick="jQuery('#tpd-supp-create-basic-section').slideUp();"><?php esc_html_e( 'Close', 'tpd-tool' ); ?></button>
					</div>
					<form id="tpd-create-basic-listing-form">
						<input type="hidden" name="action" value="tpd_create_basic_supplier_listing">
						<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'tpd_nonce' ) ); ?>">
						<div class="tpd-form-grid-2">
							<div class="tpd-form-group mb-2">
								<label><?php esc_html_e( 'Company / Brand Name *', 'tpd-tool' ); ?></label>
								<input type="text" name="company_name" required placeholder="<?php esc_attr_e( 'e.g. Emerald Cruises', 'tpd-tool' ); ?>" class="tpd-input">
							</div>
							<div class="tpd-form-group mb-2">
								<label><?php esc_html_e( 'Supplier Type *', 'tpd-tool' ); ?></label>
								<select name="supplier_type" class="tpd-select">
									<option value=""><?php esc_html_e( 'Select Supplier Type', 'tpd-tool' ); ?></option>
									<?php foreach ( $available_supplier_types as $st_opt ) : ?>
										<option value="<?php echo esc_attr( $st_opt ); ?>"><?php echo esc_html( $st_opt ); ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							<div class="tpd-form-group mb-2">
								<label><?php esc_html_e( 'Primary Brand Phone', 'tpd-tool' ); ?></label>
								<input type="tel" name="phone" placeholder="+1 (800) 555-0199" class="tpd-input">
							</div>
							<div class="tpd-form-group mb-2">
								<label><?php esc_html_e( 'Headquarters / Country', 'tpd-tool' ); ?></label>
								<select name="country" class="tpd-select">
									<?php foreach ( $countries as $c_opt ) : ?>
										<option value="<?php echo esc_attr( $c_opt ); ?>" <?php selected( $country ?: 'United States', $c_opt ); ?>><?php echo esc_html( $c_opt ); ?></option>
									<?php endforeach; ?>
								</select>
							</div>
						</div>
						<div class="tpd-form-group mb-2">
							<label><?php esc_html_e( 'Tagline / Value Proposition', 'tpd-tool' ); ?></label>
							<input type="text" name="tagline" placeholder="<?php esc_attr_e( 'Short tagline shown on directory search cards', 'tpd-tool' ); ?>" class="tpd-input">
						</div>
						<div class="tpd-form-group mb-3">
							<label><?php esc_html_e( 'Brand Description', 'tpd-tool' ); ?></label>
							<textarea name="description" rows="3" class="tpd-textarea" placeholder="<?php esc_attr_e( 'Overview of your brand, ships/properties, and advisor support...', 'tpd-tool' ); ?>"></textarea>
						</div>
						<div id="tpd-create-basic-status" class="tpd-reg-status" style="display:none; margin-bottom:12px;"></div>
						<button type="submit" class="tpd-btn tpd-btn-primary" style="background:#236a7f; border-color:#236a7f;">
							<i class="fa-solid fa-check"></i> <?php esc_html_e( 'Create Basic Listing', 'tpd-tool' ); ?>
						</button>
					</form>
				</div>

				<!-- Section 0: MY DIRECTORY LISTINGS TABLE -->
				<div class="tpd-card-box mb-4" id="tpd-supp-my-listings-overview">
					<div class="tpd-ss-header mb-3" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
						<div>
							<h4 style="margin:0; font-size:16px; font-weight:800; color:#111827;"><i class="fa-solid fa-list-check text-blue"></i> <?php esc_html_e( 'Manage Existing Listings', 'tpd-tool' ); ?></h4>
							<p style="margin:2px 0 0; font-size:12.5px; color:#6b7280;"><?php esc_html_e( 'Listing Admins can open Manage Your Content; Team Members can assist with chats & meetings.', 'tpd-tool' ); ?></p>
						</div>
					</div>

					<?php if ( ! empty( $my_listings ) ) : ?>
						<div style="overflow-x:auto;">
							<table class="tpd-inquiries-table" style="width:100%; min-width:650px;">
								<thead>
									<tr>
										<th><?php esc_html_e( 'Showcase / Brand', 'tpd-tool' ); ?></th>
										<th><?php esc_html_e( 'Tier & Your Role', 'tpd-tool' ); ?></th>
										<th><?php esc_html_e( 'Status', 'tpd-tool' ); ?></th>
										<th><?php esc_html_e( 'Engagement', 'tpd-tool' ); ?></th>
										<th style="text-align:right;"><?php esc_html_e( 'Actions', 'tpd-tool' ); ?></th>
									</tr>
								</thead>
								<tbody id="tpd-supp-listings-tbody">
									<?php foreach ( $my_listings as $ml ) :
										$ml_logo    = get_post_meta( $ml->ID, 'tpd_logo_url', true ) ?: '';
										$ml_views   = (int) get_post_meta( $ml->ID, 'tpd_listing_views', true );
										$ml_saves   = (int) get_post_meta( $ml->ID, 'tpd_listing_saves', true );
										$ml_status  = get_post_status( $ml->ID );
										$ml_tier    = class_exists( 'TPD_Tool_Tiers' ) ? TPD_Tool_Tiers::get_listing_tier( $ml->ID ) : 'basic';
										$ml_is_adm  = class_exists( 'TPD_Tool_Profile_Editor' ) ? TPD_Tool_Profile_Editor::is_user_listing_admin( $ml->ID, $current_user_id ) : true;
										$is_active_editing = ( $ml->ID === $supplier_post_id );
									?>
										<tr id="tpd-listing-row-<?php echo esc_attr( $ml->ID ); ?>" style="<?php echo $is_active_editing ? 'background:#eef4f6;' : ''; ?>">
											<td>
												<div style="display:flex; align-items:center; gap:12px;">
													<?php if ( $ml_logo ) : ?>
														<img src="<?php echo esc_url( $ml_logo ); ?>" alt="<?php echo esc_attr( $ml->post_title ); ?>" style="width:40px; height:40px; object-fit:contain; border-radius:6px; border:1px solid #e7e3db; background:#fff; padding:2px;">
													<?php else : ?>
														<div style="width:40px; height:40px; border-radius:6px; background:#eeece4; display:flex; align-items:center; justify-content:center; color:#9ca3af; font-size:16px;"><i class="fa-solid fa-building"></i></div>
													<?php endif; ?>
													<div>
														<strong style="font-size:14px; color:#111827; display:block;"><?php echo esc_html( $ml->post_title ); ?></strong>
														<span style="font-size:11.5px; color:#6b7280;">ID #<?php echo esc_html( $ml->ID ); ?> · <?php echo esc_html( get_post_meta( $ml->ID, 'tpd_headquarters', true ) ?: 'Global' ); ?></span>
													</div>
												</div>
											</td>
											<td>
												<span class="tpd-badge tpd-badge-blue" style="text-transform:uppercase; font-size:10.5px;"><?php echo esc_html( $ml_tier ); ?></span>
												<span class="tpd-badge <?php echo $ml_is_adm ? 'tpd-badge-green' : 'tpd-badge-amber'; ?>" style="font-size:10.5px; margin-left:4px;">
													<?php echo $ml_is_adm ? esc_html__( 'Admin', 'tpd-tool' ) : esc_html__( 'Team Rep', 'tpd-tool' ); ?>
												</span>
												<?php $ml_exp = TPD_Tool_Listing_Plans::expires( $ml->ID ); ?>
												<?php if ( 'basic' !== $ml_tier && $ml_exp ) : ?>
													<div style="font-size:11px; color:#6b7280; margin-top:4px;"><?php echo esc_html( sprintf( /* translators: %s: date */ __( 'Until %s', 'tpd-tool' ), date_i18n( 'M j, Y', strtotime( $ml_exp ) ) ) ); ?></div>
												<?php endif; ?>
												<?php if ( $ml_is_adm ) : ?>
													<button type="button" class="tpd-btn-listing-plan" data-id="<?php echo esc_attr( $ml->ID ); ?>" style="display:block; margin-top:4px; background:none; border:none; padding:0; color:#236a7f; font-size:11.5px; font-weight:700; cursor:pointer;">
														<i class="fa-solid fa-crown"></i> <?php echo 'premium' === $ml_tier ? esc_html__( 'Renew plan', 'tpd-tool' ) : esc_html__( 'Upgrade', 'tpd-tool' ); ?>
													</button>
												<?php endif; ?>
											</td>
											<td>
												<?php if ( 'publish' === $ml_status ) : ?>
													<span style="background:#dcfce7; color:#15803d; font-size:11px; font-weight:700; padding:3px 8px; border-radius:4px; text-transform:uppercase;"><i class="fa-solid fa-circle-check"></i> Published</span>
												<?php elseif ( 'pending' === $ml_status ) : ?>
													<span style="background:#f6e3d6; color:#9a5b3a; font-size:11px; font-weight:700; padding:3px 8px; border-radius:4px; text-transform:uppercase;"><i class="fa-solid fa-clock"></i> Pending</span>
												<?php else : ?>
													<span style="background:#eeece4; color:#6b7280; font-size:11px; font-weight:700; padding:3px 8px; border-radius:4px; text-transform:uppercase;">Draft</span>
												<?php endif; ?>
											</td>
											<td>
												<span style="font-size:12px; color:#4b5563;">
													<i class="fa-regular fa-eye text-blue"></i> <?php echo esc_html( $ml_views ); ?> ·
													<i class="fa-regular fa-bookmark text-gold"></i> <?php echo esc_html( $ml_saves ); ?>
												</span>
											</td>
											<td style="text-align:right;">
												<div style="display:inline-flex; gap:6px; align-items:center;">
													<a href="<?php echo esc_url( get_permalink( $ml->ID ) ); ?>" target="_blank" class="tpd-btn tpd-btn-xs tpd-btn-outline" style="text-decoration:none;"><i class="fa-solid fa-eye"></i> View</a>
													<?php if ( $ml_is_adm ) : ?>
														<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-darkblue tpd-btn-load-listing-edit" data-id="<?php echo esc_attr( $ml->ID ); ?>" data-title="<?php echo esc_attr( $ml->post_title ); ?>" style="background:#236a7f;">
															<i class="fa-solid fa-pen-to-square"></i> <?php esc_html_e( 'Manage Content', 'tpd-tool' ); ?>
														</button>
														<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-danger tpd-btn-delete-listing" data-id="<?php echo esc_attr( $ml->ID ); ?>" data-title="<?php echo esc_attr( $ml->post_title ); ?>" style="background:#dc2626; color:#fff; border:none; padding:4px 8px; border-radius:4px; cursor:pointer;"><i class="fa-regular fa-trash-can"></i></button>
													<?php else : ?>
														<span style="font-size:11px; color:#6b7280;"><i class="fa-solid fa-lock"></i> Admin Only</span>
													<?php endif; ?>
												</div>
											</td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						</div>
					<?php else : ?>
						<div class="tpd-empty-state-box" style="text-align:center; padding:36px 20px; background:#f3f4ee; border:1px dashed #d6d1c7; border-radius:10px;">
							<i class="fa-solid fa-building-circle-check" style="font-size:36px; color:#9ca3af; margin-bottom:12px; display:block;"></i>
							<h4 style="margin:0 0 6px; font-size:16px; font-weight:700; color:#2d3748;"><?php esc_html_e( 'No Partner Listings Yet', 'tpd-tool' ); ?></h4>
							<p style="margin:0 0 16px; font-size:13px; color:#6b7280;"><?php esc_html_e( 'Click "Create New Basic Listing" or "Claim Existing Listing" above to manage a partner profile.', 'tpd-tool' ); ?></p>
							<button type="button" class="tpd-btn tpd-btn-sm tpd-btn-primary" id="tpd-btn-create-first-listing" style="background:#236a7f; border-color:#236a7f;">
								<i class="fa-solid fa-plus"></i> <?php esc_html_e( 'Create New Basic Listing', 'tpd-tool' ); ?>
							</button>
						</div>
					<?php endif; ?>
				</div>

				<!-- Join a listing team: request to join, answer invites -->
				<?php $tc_mine = TPD_Tool_Team_Connections::for_user( $current_user_id ); ?>
				<div class="tpd-card-box mb-4" id="tpd-join-team-card">
					<h4 style="margin:0 0 4px; font-size:16px; font-weight:800; color:#111827;"><i class="fa-solid fa-people-arrows text-blue"></i> <?php esc_html_e( 'Join a Listing Team', 'tpd-tool' ); ?></h4>
					<p style="margin:0 0 12px; font-size:13px; color:#6b7280;"><?php esc_html_e( 'Work for a brand that already has a listing? Find it and ask to join its team. Its Listing Admin approves your request, then the listing appears above.', 'tpd-tool' ); ?></p>

					<div id="tpd-tc-mine">
						<?php foreach ( $tc_mine as $tc ) :
							if ( 'connected' === $tc['status'] ) { continue; }
						?>
							<div class="tpd-tc-row" style="display:flex; justify-content:space-between; align-items:center; gap:10px; border:1px solid <?php echo 'invited' === $tc['status'] ? '#97bcc7' : '#e7e3db'; ?>; border-radius:8px; padding:8px 12px; margin-bottom:8px; background:<?php echo 'invited' === $tc['status'] ? '#eef4f6' : '#fff'; ?>;">
								<span style="font-size:13px;">
									<strong><?php echo esc_html( $tc['title'] ); ?></strong> ·
									<?php echo 'invited' === $tc['status'] ? esc_html__( 'You are invited to join this team', 'tpd-tool' ) : esc_html__( 'Request waiting for approval', 'tpd-tool' ); ?>
								</span>
								<span style="display:flex; gap:6px;">
									<?php if ( 'invited' === $tc['status'] ) : ?>
										<button type="button" class="tpd-btn tpd-btn-xs tpd-tc-respond-invite" data-listing-id="<?php echo esc_attr( $tc['listing_id'] ); ?>" data-accept="1" style="background:#236a7f; color:#fff;"><?php esc_html_e( 'Accept', 'tpd-tool' ); ?></button>
										<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-outline tpd-tc-respond-invite" data-listing-id="<?php echo esc_attr( $tc['listing_id'] ); ?>" data-accept="0"><?php esc_html_e( 'Decline', 'tpd-tool' ); ?></button>
									<?php else : ?>
										<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-outline tpd-tc-cancel-request" data-listing-id="<?php echo esc_attr( $tc['listing_id'] ); ?>"><?php esc_html_e( 'Cancel request', 'tpd-tool' ); ?></button>
									<?php endif; ?>
								</span>
							</div>
						<?php endforeach; ?>
					</div>

					<input type="text" id="tpd-tc-search" class="tpd-input" style="max-width:420px;" placeholder="<?php esc_attr_e( 'Search listings by brand name...', 'tpd-tool' ); ?>" autocomplete="off">
					<div id="tpd-tc-results" style="margin-top:8px;"></div>
					<div id="tpd-tc-join-status" style="margin-top:6px; font-size:12.5px; font-weight:600;"></div>
				</div>

				<!-- Section A: CLAIM A LISTING -->
				<div id="tpd-supp-claim-section" class="tpd-card-box mb-4" style="display:none; border:2px dashed #64a2ad; background:#eef4f6;">
					<div class="tpd-ss-header mb-3">
						<div>
							<h4 style="margin:0; color:#1e5d6f;"><i class="fa-solid fa-magnifying-glass"></i> <?php esc_html_e( 'Claim an Existing Directory Listing', 'tpd-tool' ); ?></h4>
							<p style="margin:4px 0 0; font-size:13px; color:#64a2ad;"><?php esc_html_e( 'Search for your brand in the directory and submit a verification request to the Super Admin.', 'tpd-tool' ); ?></p>
						</div>
						<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-outline" onclick="jQuery('#tpd-supp-claim-section').slideUp(); jQuery('#tpd-supp-manage-section').slideDown();">Close</button>
					</div>

					<div style="margin-bottom:16px;">
						<input type="text" placeholder="<?php esc_attr_e( 'Search directory by brand name...', 'tpd-tool' ); ?>" class="tpd-input" id="tpd-claim-search-input">
					</div>

					<table class="tpd-inquiries-table">
						<thead>
							<tr>
								<th>Brand / Company</th>
								<th>Tagline / Category</th>
								<th>Location</th>
								<th>Action</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $all_directory_listings as $dl ) : ?>
								<tr>
									<td><strong><?php echo esc_html( $dl->post_title ); ?></strong></td>
									<td><?php echo esc_html( get_post_meta( $dl->ID, 'tpd_tagline', true ) ?: 'Supplier Partner' ); ?></td>
									<td><?php echo esc_html( get_post_meta( $dl->ID, 'tpd_headquarters', true ) ?: 'Global' ); ?></td>
									<td>
										<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-darkblue tpd-btn-claim-modal" data-id="<?php echo esc_attr( $dl->ID ); ?>" data-title="<?php echo esc_attr( $dl->post_title ); ?>">
											<?php esc_html_e( 'Claim Listing', 'tpd-tool' ); ?>
										</button>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>

				<!-- Section B: MANAGE YOUR CONTENT (Admin-Only + 8 Sections) -->
				<div id="tpd-supp-manage-section" style="<?php echo $supplier_post_id ? '' : 'display:none;'; ?>">
					<?php if ( $supplier_post_id && ! $is_listing_admin ) : ?>
						<div id="tpd-listing-admin-lock-banner" class="tpd-card-box mb-4" style="background:#fbf3ed; border:1.5px solid #c98a62; padding:26px; text-align:center;">
							<i class="fa-solid fa-shield-halved" style="font-size:32px; color:#b8754c; margin-bottom:10px;"></i>
							<h3 style="margin:0 0 8px; color:#8a4f31;"><?php esc_html_e( 'Manage Your Content — Listing Admin Only', 'tpd-tool' ); ?></h3>
							<p style="margin:0; font-size:13.5px; color:#7a4429; max-width:600px; margin-left:auto; margin-right:auto;">
								<?php esc_html_e( 'You are assigned as a Virtual Office representative on this listing. Only designated Listing Admins can edit brand content, team members, resources, and promotions.', 'tpd-tool' ); ?>
							</p>
						</div>
					<?php else : ?>
					<div class="tpd-card-box">
						<div class="tpd-ss-header mb-4">
							<div>
								<h3 style="margin:0;" id="tpd-listing-editor-heading"><i class="fa-solid fa-sliders"></i> <?php printf( esc_html__( 'Manage Your Content (%s)', 'tpd-tool' ), esc_html( $company_name ) ); ?></h3>
								<span class="text-muted" id="tpd-listing-editor-tier-meta" style="font-size:13px;">
									<?php printf( esc_html__( 'Listing Tier: %s · Status: Admin Access', 'tpd-tool' ), '<strong>' . esc_html( ucfirst( $listing_tier ) ) . '</strong>' ); ?>
								</span>
							</div>
							<div>
								<a href="<?php echo esc_url( $public_url ); ?>" target="_blank" class="tpd-btn tpd-btn-sm tpd-btn-outline" id="tpd-listing-editor-live-link" style="text-decoration:none;">
									<i class="fa-solid fa-eye"></i> <?php esc_html_e( 'View Live Showcase', 'tpd-tool' ); ?> &rarr;
								</a>
							</div>
						</div>

						<!-- Exact 8 Content Management Tabs -->
						<div class="tpd-editor-tabs-bar" style="display:flex; gap:6px; border-bottom:2px solid #e7e3db; margin-bottom:24px; overflow-x:auto; white-space:nowrap;">
							<button type="button" class="tpd-tab-btn active" data-target="set-basic" style="padding:10px 14px; border:none; background:none; font-weight:700; color:#1e5d6f; border-bottom:3px solid #236a7f; cursor:pointer;"><i class="fa-solid fa-info-circle"></i> <?php esc_html_e( 'Basic Information & Logo', 'tpd-tool' ); ?></button>
							<button type="button" class="tpd-tab-btn" data-target="set-media" style="padding:10px 14px; border:none; background:none; font-weight:600; color:#6b7280; cursor:pointer;"><i class="fa-solid fa-images"></i> <?php esc_html_e( 'Images & Media', 'tpd-tool' ); ?><?php if ( 'basic' === $listing_tier ) : ?> <i class="fa-solid fa-lock text-gold" style="font-size:11px;"></i><?php endif; ?></button>
							<button type="button" class="tpd-tab-btn" data-target="set-resources" style="padding:10px 14px; border:none; background:none; font-weight:600; color:#6b7280; cursor:pointer;"><i class="fa-solid fa-folder-open"></i> <?php esc_html_e( 'Advisor Resources', 'tpd-tool' ); ?><?php if ( 'basic' === $listing_tier ) : ?> <i class="fa-solid fa-lock text-gold" style="font-size:11px;"></i><?php endif; ?></button>
							<button type="button" class="tpd-tab-btn" data-target="set-news-events" style="padding:10px 14px; border:none; background:none; font-weight:600; color:#6b7280; cursor:pointer;"><i class="fa-regular fa-newspaper"></i> <?php esc_html_e( 'News & Events', 'tpd-tool' ); ?><?php if ( 'basic' === $listing_tier ) : ?> <i class="fa-solid fa-lock text-gold" style="font-size:11px;"></i><?php endif; ?></button>
							<button type="button" class="tpd-tab-btn" data-target="set-team" style="padding:10px 14px; border:none; background:none; font-weight:600; color:#6b7280; cursor:pointer;"><i class="fa-solid fa-users"></i> <?php esc_html_e( 'Team Members', 'tpd-tool' ); ?><?php if ( 'basic' === $listing_tier ) : ?> <i class="fa-solid fa-lock text-gold" style="font-size:11px;"></i><?php endif; ?></button>
							<button type="button" class="tpd-tab-btn" data-target="set-associations" style="padding:10px 14px; border:none; background:none; font-weight:600; color:#6b7280; cursor:pointer;"><i class="fa-solid fa-award"></i> <?php esc_html_e( 'Associations & Conferences', 'tpd-tool' ); ?><?php if ( 'basic' === $listing_tier ) : ?> <i class="fa-solid fa-lock text-gold" style="font-size:11px;"></i><?php endif; ?></button>
							<button type="button" class="tpd-tab-btn" data-target="set-promotions" style="padding:10px 14px; border:none; background:none; font-weight:600; color:#6b7280; cursor:pointer;"><i class="fa-solid fa-tags"></i> <?php esc_html_e( 'Promotions & Offers', 'tpd-tool' ); ?><?php if ( 'basic' === $listing_tier ) : ?> <i class="fa-solid fa-lock text-gold" style="font-size:11px;"></i><?php endif; ?></button>
							<button type="button" class="tpd-tab-btn" data-target="set-blogs-faqs" style="padding:10px 14px; border:none; background:none; font-weight:600; color:#6b7280; cursor:pointer;"><i class="fa-solid fa-circle-question"></i> <?php esc_html_e( 'Blogs & FAQs', 'tpd-tool' ); ?><?php if ( 'basic' === $listing_tier ) : ?> <i class="fa-solid fa-lock text-gold" style="font-size:11px;"></i><?php endif; ?></button>
						</div>

						<form id="tpd-supplier-listing-editor-form" method="post" enctype="multipart/form-data">
							<input type="hidden" name="action" value="tpd_save_supplier_listing">
							<input type="hidden" name="listing_id" value="<?php echo esc_attr( $supplier_post_id ); ?>">
							<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'tpd_nonce' ) ); ?>">

							<!-- SECTION 1: BASIC INFORMATION & LOGO (All Plans + 0/5/10 Free-Flow Contact Slots) -->
							<div id="set-basic" class="tpd-editor-panel active">
								<div class="tpd-form-grid-2">
									<div class="tpd-form-group">
										<label><?php esc_html_e( 'Brand / Company Title *', 'tpd-tool' ); ?></label>
										<input type="text" name="company_name" value="<?php echo esc_attr( $company_name ); ?>" class="tpd-input">
									</div>
									<div class="tpd-form-group">
										<label><?php esc_html_e( 'Tagline / Value Proposition', 'tpd-tool' ); ?></label>
										<input type="text" name="tagline" value="<?php echo esc_attr( $tagline ); ?>" placeholder="<?php esc_attr_e( 'e.g. Boutique River & Ocean Voyages', 'tpd-tool' ); ?>" class="tpd-input">
									</div>
								</div>

								<div class="tpd-form-group mt-3">
									<label><?php esc_html_e( 'Description *', 'tpd-tool' ); ?></label>
									<textarea name="description" rows="4" class="tpd-textarea" placeholder="<?php esc_attr_e( 'Describe your brand history, fleet, destinations, advisor commission model, and support...', 'tpd-tool' ); ?>"><?php echo esc_textarea( $description ); ?></textarea>
								</div>

								<div class="tpd-form-grid-2 mt-3">
									<div class="tpd-form-group">
										<label><?php esc_html_e( 'Primary Phone Number', 'tpd-tool' ); ?></label>
										<input type="tel" name="phone" value="<?php echo esc_attr( $rep_phone ); ?>" class="tpd-input">
									</div>
									<div class="tpd-form-group">
										<label><?php esc_html_e( 'Advisor Portal Link', 'tpd-tool' ); ?></label>
										<input type="url" name="booking_url" value="<?php echo esc_attr( $booking_url ); ?>" class="tpd-input">
									</div>
									<div class="tpd-form-group">
										<label><?php esc_html_e( 'Education & Training Website', 'tpd-tool' ); ?></label>
										<input type="url" name="education_training_url" value="<?php echo esc_attr( $education_training_url ); ?>" class="tpd-input">
									</div>
									<div class="tpd-form-group">
										<label><?php esc_html_e( 'Additional Website', 'tpd-tool' ); ?></label>
										<input type="url" name="additional_website" value="<?php echo esc_attr( $additional_website ); ?>" class="tpd-input">
									</div>
									<div class="tpd-form-group">
										<label><?php esc_html_e( 'Headquarters Location', 'tpd-tool' ); ?></label>
										<input type="text" name="headquarters" value="<?php echo esc_attr( $headquarters ); ?>" class="tpd-input">
									</div>
									<div class="tpd-form-group">
										<label><?php esc_html_e( 'Country', 'tpd-tool' ); ?></label>
										<select name="country" class="tpd-select">
											<?php foreach ( $countries as $c_opt ) : ?>
												<option value="<?php echo esc_attr( $c_opt ); ?>" <?php selected( $country ?: 'United States', $c_opt ); ?>><?php echo esc_html( $c_opt ); ?></option>
											<?php endforeach; ?>
										</select>
									</div>
								</div>

								<!-- Free-Flow Custom Contact Slots (Basic: 0, Standard: 5, Premium: 10) -->
								<?php $max_slots = (int) ( $listing_limits['extra_contact_slots'] ?? 0 ); ?>
								<div class="tpd-card-box mt-4" style="background:#f3f4ee; border:1px solid #e7e3db; border-radius:12px; padding:16px;">
									<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:10px;">
										<div>
											<h4 style="margin:0; font-size:14.5px; font-weight:800;"><?php esc_html_e( 'Additional Free-Flow Contact Info Slots', 'tpd-tool' ); ?></h4>
											<span style="font-size:12px; color:#6b7280;"><?php printf( esc_html__( 'Display Label + Contact Detail (Standard: 5 slots, Premium: 10 slots — Current limit: %d)', 'tpd-tool' ), $max_slots ); ?></span>
										</div>
										<?php if ( $max_slots > 0 ) : ?>
											<button type="button" id="tpd-add-extra-contact-btn" class="tpd-btn tpd-btn-xs tpd-btn-primary" data-max="<?php echo $max_slots; ?>"><i class="fa-solid fa-plus"></i> <?php esc_html_e( 'Add Contact Slot', 'tpd-tool' ); ?></button>
										<?php endif; ?>
									</div>
									<?php if ( $max_slots <= 0 ) : ?>
										<p style="margin:0; font-size:12.5px; color:#8a4f31;"><i class="fa-solid fa-lock"></i> <?php esc_html_e( 'Upgrade listing to Standard (5 slots) or Premium (10 slots) to add custom labeled phones, regional desks, and specialty links.', 'tpd-tool' ); ?></p>
									<?php else : ?>
										<input type="hidden" name="extra_contacts_json" id="tpd-extra-contacts-json" value="<?php echo esc_attr( wp_json_encode( $extra_contacts ) ); ?>">
										<div id="tpd-extra-contacts-list" style="display:flex; flex-direction:column; gap:8px;">
											<?php foreach ( $extra_contacts as $sl ) : ?>
												<div class="tpd-extra-contact-row" style="display:flex; gap:8px; align-items:center;">
													<input type="text" class="tpd-input tpd-input-sm tpd-ec-label" value="<?php echo esc_attr( $sl['label'] ?? '' ); ?>" placeholder="<?php esc_attr_e( 'Display Label (e.g. Groups Desk)', 'tpd-tool' ); ?>" style="flex:1;">
													<input type="text" class="tpd-input tpd-input-sm tpd-ec-detail" value="<?php echo esc_attr( $sl['detail'] ?? '' ); ?>" placeholder="<?php esc_attr_e( 'Contact Detail (Phone / Email / URL)', 'tpd-tool' ); ?>" style="flex:1.4;">
													<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-outline tpd-remove-repeater-row" style="color:#dc2626;">✕</button>
												</div>
											<?php endforeach; ?>
										</div>
									<?php endif; ?>
								</div>

								<!-- Supplier Types (30), Travel Styles (82), Grouped Destinations -->
								<div class="tpd-form-grid-2 mt-4">
									<div class="tpd-form-group">
										<label><?php esc_html_e( 'Supplier Type(s) (30 Categories)', 'tpd-tool' ); ?></label>
										<select name="supplier_type" class="tpd-select" id="tpd-supp-type-select">
											<option value=""><?php esc_html_e( 'Select Supplier Type', 'tpd-tool' ); ?></option>
											<?php foreach ( $available_supplier_types as $stype_item ) : ?>
												<option value="<?php echo esc_attr( $stype_item ); ?>" <?php selected( $selected_stype, $stype_item ); ?>><?php echo esc_html( $stype_item ); ?></option>
											<?php endforeach; ?>
										</select>
									</div>
									<div class="tpd-form-group">
										<label><?php esc_html_e( 'Primary Travel Style', 'tpd-tool' ); ?></label>
										<select name="travel_styles[]" class="tpd-select" id="tpd-supp-style-select">
											<option value=""><?php esc_html_e( 'Select Travel Style', 'tpd-tool' ); ?></option>
											<?php foreach ( $available_styles as $st ) : ?>
												<option value="<?php echo esc_attr( $st ); ?>" <?php selected( $selected_style, $st ); ?>><?php echo esc_html( $st ); ?></option>
											<?php endforeach; ?>
										</select>
									</div>
								</div>

								<div class="tpd-form-group mt-3">
									<label><?php esc_html_e( 'Destinations Served', 'tpd-tool' ); ?></label>
									<div class="tpd-destinations-pill-container" id="tpd-destinations-pill-container" style="min-height:44px; padding:6px 10px; border:1px solid #d6d1c7; border-radius:8px; background:#ffffff; display:flex; flex-wrap:wrap; gap:6px; align-items:center;">
										<?php foreach ( $selected_destinations as $dest_name ) : ?>
											<span class="tpd-dest-pill" style="display:inline-flex; align-items:center; gap:6px; background:#236a7f; color:#ffffff; font-size:12px; font-weight:700; padding:4px 10px; border-radius:6px;">
												<span><?php echo esc_html( $dest_name ); ?></span>
												<button type="button" class="tpd-remove-dest-pill" data-dest="<?php echo esc_attr( $dest_name ); ?>" style="background:none; border:none; color:#ffffff; font-size:11px; cursor:pointer; padding:0; line-height:1;">&times;</button>
												<input type="hidden" name="destinations[]" value="<?php echo esc_attr( $dest_name ); ?>">
											</span>
										<?php endforeach; ?>
										<input type="text" id="tpd-add-dest-input" list="tpd-supp-dest-datalist" placeholder="<?php esc_attr_e( '+ Type country/region & press Enter...', 'tpd-tool' ); ?>" style="border:none; outline:none; font-size:12.5px; padding:4px 6px; flex:1; min-width:140px; color:#2d3748;">
										<datalist id="tpd-supp-dest-datalist">
											<?php foreach ( $dest_groups as $grp_lbl => $grp_countries ) : foreach ( $grp_countries as $gc ) : ?>
												<option value="<?php echo esc_attr( $gc ); ?>"><?php echo esc_html( $grp_lbl . ' — ' . $gc ); ?></option>
											<?php endforeach; endforeach; ?>
										</datalist>
									</div>
								</div>

								<!-- Social Media Links -->
								<div class="tpd-social-links-section mt-4" style="background:#f3f4ee; border:1px solid #e7e3db; border-radius:12px; padding:18px;">
									<h4 style="margin:0 0 12px; font-size:14.5px; font-weight:800; color:#111827;"><?php esc_html_e( 'Social Media Channels', 'tpd-tool' ); ?></h4>
									<div class="tpd-form-grid-2">
										<div class="tpd-form-group"><label>Facebook</label><input type="url" name="social_facebook" value="<?php echo esc_attr( $social_facebook ); ?>" class="tpd-input tpd-input-sm"></div>
										<div class="tpd-form-group"><label>Twitter / X</label><input type="url" name="social_twitter" value="<?php echo esc_attr( $social_twitter ); ?>" class="tpd-input tpd-input-sm"></div>
										<div class="tpd-form-group"><label>YouTube</label><input type="url" name="social_youtube" value="<?php echo esc_attr( $social_youtube ); ?>" class="tpd-input tpd-input-sm"></div>
										<div class="tpd-form-group"><label>Instagram</label><input type="url" name="social_instagram" value="<?php echo esc_attr( $social_instagram ); ?>" class="tpd-input tpd-input-sm"></div>
										<div class="tpd-form-group"><label>TikTok</label><input type="url" name="social_tiktok" value="<?php echo esc_attr( $social_tiktok ); ?>" class="tpd-input tpd-input-sm"></div>
										<div class="tpd-form-group"><label>LinkedIn</label><input type="url" name="social_linkedin" value="<?php echo esc_attr( $social_linkedin ); ?>" class="tpd-input tpd-input-sm"></div>
									</div>
								</div>

								<!-- Logo & Header Banner -->
								<div class="tpd-form-grid-2 mt-4">
									<div class="tpd-card-box" style="background:#f3f4ee; border:1px solid #e7e3db; border-radius:12px; padding:16px;">
										<label style="font-weight:700; display:block; margin-bottom:6px;"><?php esc_html_e( 'Company Brand Logo', 'tpd-tool' ); ?></label>
										<div style="display:flex; align-items:center; gap:14px;">
											<div style="width:130px; height:68px; border:1.5px dashed #d6d1c7; border-radius:8px; background:#fff; display:flex; align-items:center; justify-content:center; overflow:hidden; padding:4px;">
												<img id="tpd-supp-logo-preview" src="<?php echo esc_url( $logo_url ); ?>" style="max-width:100%; max-height:100%; object-fit:contain; <?php echo empty( $logo_url ) ? 'display:none;' : ''; ?>">
												<div id="tpd-supp-logo-placeholder" style="<?php echo ! empty( $logo_url ) ? 'display:none;' : ''; ?> color:#9ca3af; font-size:11px;"><?php esc_html_e( 'No logo', 'tpd-tool' ); ?></div>
											</div>
											<div>
												<input type="hidden" name="logo_url" id="tpd_supp_logo_url" value="<?php echo esc_attr( $logo_url ); ?>">
												<input type="file" id="tpd-file-supp-logo" accept="image/*" style="display:none;">
												<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-primary" onclick="document.getElementById('tpd-file-supp-logo').click();"><?php esc_html_e( 'Upload Logo', 'tpd-tool' ); ?></button>
												<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-outline" id="tpd-supp-remove-logo-btn" style="<?php echo empty( $logo_url ) ? 'display:none;' : ''; ?>"><?php esc_html_e( 'Remove', 'tpd-tool' ); ?></button>
											</div>
										</div>
									</div>

									<div class="tpd-card-box" style="background:#f3f4ee; border:1px solid #e7e3db; border-radius:12px; padding:16px;">
										<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
											<label style="margin:0; font-weight:700;"><?php esc_html_e( 'Custom Banner Photo', 'tpd-tool' ); ?></label>
											<?php if ( empty( $listing_limits['custom_banner'] ) ) : ?>
												<span class="tpd-badge tpd-badge-amber"><i class="fa-solid fa-lock"></i> Std/Prem</span>
											<?php endif; ?>
										</div>
										<div style="width:100%; height:68px; border-radius:8px; overflow:hidden; border:1px solid #d6d1c7; margin-bottom:8px; background:#fff;">
											<img id="tpd-supp-banner-preview" src="<?php echo esc_url( $banner_url ); ?>" style="width:100%; height:100%; object-fit:cover;">
										</div>
										<input type="hidden" name="banner_url" id="tpd_supp_banner_url" value="<?php echo esc_attr( $banner_url ); ?>">
										<input type="file" id="tpd-file-supp-banner" accept="image/*" style="display:none;">
										<?php if ( ! empty( $listing_limits['custom_banner'] ) ) : ?>
											<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-outline" onclick="document.getElementById('tpd-file-supp-banner').click();"><?php esc_html_e( 'Upload Banner', 'tpd-tool' ); ?></button>
										<?php else : ?>
											<span style="font-size:11.5px; color:#8a4f31;"><?php esc_html_e( 'Custom banner unlocked on Standard & Premium.', 'tpd-tool' ); ?></span>
										<?php endif; ?>
									</div>
								</div>

								<?php if ( class_exists( 'TPD_Tool_CPT' ) ) { TPD_Tool_CPT::render_dynamic_fields_html( 'supplier_listing', $supplier_post_id, $current_user_id, 'dashboard' ); } ?>
							</div>

							<!-- SECTION 2: IMAGES & MEDIA (Std: 1 gallery x 20 + Main Video; Prem: 3 galleries x 20 + Main Video + 10 tab videos) -->
							<div id="set-media" class="tpd-editor-panel" style="display:none;">
								<?php if ( ! $is_supplier_enhanced ) : ?>
									<?php echo TPD_Tool_Tiers::render_enhanced_tab_locked( __( 'Images & Media Showcase', 'tpd-tool' ), __( 'Unlock photo galleries (1 on Standard, 3 on Premium — up to 20 photos each), main featured video, and video library.', 'tpd-tool' ), 'fa-images' ); ?>
								<?php else : ?>
									<?php
									$max_gals = (int) ( $listing_limits['max_galleries'] ?? 1 );
									$max_vids = (int) ( $listing_limits['max_tab_videos'] ?? 0 );
									?>
									<div class="tpd-card-box mb-4" style="background:#f3f4ee; border:1px solid #e7e3db; border-radius:12px; padding:18px;">
										<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
											<div>
												<h4 style="margin:0; font-size:15px; font-weight:800;"><?php esc_html_e( 'Photo Galleries', 'tpd-tool' ); ?></h4>
												<span style="font-size:12px; color:#6b7280;"><?php printf( esc_html__( 'Max %d galleries x 20 photos each (%s tier)', 'tpd-tool' ), $max_gals, ucfirst( $listing_tier ) ); ?></span>
											</div>
											<button type="button" id="tpd-add-photo-gallery-btn" class="tpd-btn tpd-btn-xs tpd-btn-primary" data-max="<?php echo $max_gals; ?>"><i class="fa-solid fa-plus"></i> <?php esc_html_e( 'Add Gallery', 'tpd-tool' ); ?></button>
										</div>
										<input type="hidden" name="photo_galleries_json" id="tpd-photo-galleries-json" value="<?php echo esc_attr( wp_json_encode( $photo_galleries ) ); ?>">
										<div id="tpd-photo-galleries-list" style="display:flex; flex-direction:column; gap:12px;">
											<?php foreach ( $photo_galleries as $pg ) : $pg_photos = ! empty( $pg['photos'] ) && is_array( $pg['photos'] ) ? $pg['photos'] : array(); ?>
												<div class="tpd-pg-row" style="border:1px solid #d6d1c7; border-radius:8px; padding:12px; background:#fff;">
													<input type="text" class="tpd-input tpd-input-sm tpd-pg-title" value="<?php echo esc_attr( $pg['title'] ?? 'Gallery' ); ?>" placeholder="<?php esc_attr_e( 'Gallery Title (e.g. Ship Cabins)', 'tpd-tool' ); ?>" style="margin-bottom:6px;">
													<input type="text" class="tpd-input tpd-input-sm tpd-pg-photos" value="<?php echo esc_attr( implode( ', ', $pg_photos ) ); ?>" placeholder="<?php esc_attr_e( 'Comma-separated image URLs or upload below', 'tpd-tool' ); ?>">
													<div style="display:flex; gap:8px; align-items:center; margin-top:6px;">
														<input type="file" class="tpd-pg-upload-input" accept="image/*" style="font-size:12px;">
														<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-outline tpd-remove-repeater-row" style="color:#dc2626; margin-left:auto;"><?php esc_html_e( 'Remove Gallery', 'tpd-tool' ); ?></button>
													</div>
												</div>
											<?php endforeach; ?>
										</div>
									</div>

									<!-- Main Showcase Video -->
									<div class="tpd-card-box mb-4" style="background:#f3f4ee; border:1px solid #e7e3db; border-radius:12px; padding:18px;">
										<h4 style="margin:0 0 4px; font-size:15px; font-weight:800;"><i class="fa-solid fa-circle-play text-red"></i> <?php esc_html_e( 'Main Showcase Video URL', 'tpd-tool' ); ?></h4>
										<input type="url" name="video_url" value="<?php echo esc_attr( $video_url ); ?>" placeholder="https://www.youtube.com/watch?v=..." class="tpd-input mt-2">
									</div>

									<!-- Videos Library Tab (Premium: up to 10) -->
									<div class="tpd-card-box" style="background:#ffffff; border:1px solid #e7e3db; border-radius:12px; padding:18px;">
										<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
											<div>
												<h4 style="margin:0; font-size:15px; font-weight:800;"><i class="fa-solid fa-film text-purple"></i> <?php esc_html_e( 'Additional Video Library', 'tpd-tool' ); ?></h4>
												<span style="font-size:12px; color:#6b7280;"><?php echo $max_vids > 0 ? sprintf( esc_html__( 'Up to %d videos on Premium', 'tpd-tool' ), $max_vids ) : esc_html__( 'Multi-video library unlocked on Premium plan', 'tpd-tool' ); ?></span>
											</div>
											<?php if ( $max_vids > 0 ) : ?>
												<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-primary" id="tpd-btn-add-video" data-max="<?php echo $max_vids; ?>"><i class="fa-solid fa-plus"></i> <?php esc_html_e( 'Add Video', 'tpd-tool' ); ?></button>
											<?php endif; ?>
										</div>
										<?php if ( $max_vids > 0 ) : ?>
											<div id="tpd-videos-container" style="display:flex; flex-direction:column; gap:10px;">
												<?php foreach ( $supplier_videos as $vid ) : ?>
													<div class="tpd-repeater-row tpd-vid-row" style="background:#f3f4ee; border:1px solid #e7e3db; border-radius:8px; padding:10px; display:grid; grid-template-columns: 2fr 3fr 2fr auto; gap:8px;">
														<input type="text" class="tpd-input tpd-input-sm vid-title" placeholder="Title" value="<?php echo esc_attr( $vid['title'] ?? '' ); ?>">
														<input type="url" class="tpd-input tpd-input-sm vid-url" placeholder="Video URL" value="<?php echo esc_attr( $vid['video_url'] ?? '' ); ?>">
														<input type="text" class="tpd-input tpd-input-sm vid-desc" placeholder="Note" value="<?php echo esc_attr( $vid['description'] ?? '' ); ?>">
														<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-danger tpd-remove-repeater-row" style="background:#fee2e2; color:#dc2626; border:none; padding:6px 10px;">✕</button>
													</div>
												<?php endforeach; ?>
											</div>
											<input type="hidden" name="videos_json" id="tpd-videos-json" value="<?php echo esc_attr( wp_json_encode( $supplier_videos ) ); ?>">
										<?php endif; ?>
									</div>
								<?php endif; ?>
							</div>

							<!-- SECTION 3: ADVISOR RESOURCES (PDFs 5/20 + Social Media Packs) -->
							<div id="set-resources" class="tpd-editor-panel" style="display:none;">
								<?php if ( ! $is_supplier_enhanced ) : ?>
									<?php echo TPD_Tool_Tiers::render_enhanced_tab_locked( __( 'Advisor Resources & Social Media Packs', 'tpd-tool' ), __( 'Upload downloadable sales guides & PDFs (5 Standard / 20 Premium) and submit ready-to-share Social Media Packs.', 'tpd-tool' ), 'fa-folder-open' ); ?>
								<?php else : ?>
									<?php $max_pdfs = (int) ( $listing_limits['max_pdfs'] ?? 5 ); ?>
									<div class="tpd-card-box mb-4" style="background:#f3f4ee; border:1px solid #e7e3db; border-radius:12px; padding:18px;">
										<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
											<div>
												<h4 style="margin:0 0 4px; font-size:15px; font-weight:800;"><i class="fa-solid fa-file-pdf text-red"></i> <?php esc_html_e( 'Advisor PDFs & Collateral Library', 'tpd-tool' ); ?></h4>
												<p style="margin:0; font-size:12.5px; color:#6b7280;"><?php printf( esc_html__( 'Max %d PDF brochures/guides on your %s listing.', 'tpd-tool' ), $max_pdfs, ucfirst( $listing_tier ) ); ?></p>
											</div>
											<div style="display:flex; gap:8px;">
												<input type="file" id="tpd-file-supp-resource-upload" accept=".pdf,.doc,.docx" style="display:none;">
												<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-outline" onclick="document.getElementById('tpd-file-supp-resource-upload').click();"><i class="fa-solid fa-cloud-arrow-up"></i> <?php esc_html_e( 'Upload PDF', 'tpd-tool' ); ?></button>
												<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-primary" id="tpd-btn-add-resource" data-max="<?php echo $max_pdfs; ?>"><i class="fa-solid fa-plus"></i> <?php esc_html_e( 'Add Resource', 'tpd-tool' ); ?></button>
											</div>
										</div>
										<div id="tpd-resources-container" style="display:flex; flex-direction:column; gap:10px; margin-top:12px;">
											<?php foreach ( $resources as $res ) : ?>
												<div class="tpd-repeater-row tpd-res-row" style="background:#fff; border:1px solid #e7e3db; border-radius:8px; padding:10px; display:grid; grid-template-columns: 2fr 1.4fr 2fr 2fr auto; gap:8px;">
													<input type="text" class="tpd-input tpd-input-sm res-title" placeholder="Title" value="<?php echo esc_attr( $res['title'] ?? '' ); ?>">
													<select class="tpd-select tpd-input-sm res-category">
														<?php foreach ( array( 'Brochure', 'Sales Guide', 'Deck Plan', 'Commission Sheet', 'Advisor Flyer', 'Webinar PDF' ) as $rcat ) : ?>
															<option value="<?php echo esc_attr( $rcat ); ?>" <?php selected( $res['category'] ?? '', $rcat ); ?>><?php echo esc_html( $rcat ); ?></option>
														<?php endforeach; ?>
													</select>
													<input type="url" class="tpd-input tpd-input-sm res-url" placeholder="File URL" value="<?php echo esc_attr( $res['file_url'] ?? '' ); ?>">
													<input type="text" class="tpd-input tpd-input-sm res-desc" placeholder="Note" value="<?php echo esc_attr( $res['description'] ?? '' ); ?>">
													<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-danger tpd-remove-repeater-row" style="background:#fee2e2; color:#dc2626; border:none;">✕</button>
												</div>
											<?php endforeach; ?>
										</div>
										<input type="hidden" name="resources_json" id="tpd-resources-json" value="<?php echo esc_attr( wp_json_encode( $resources ) ); ?>">
									</div>

									<!-- Social Media Packs Box (Submitted via dedicated AJAX without nested form) -->
									<div class="tpd-card-box" id="tpd-social-pack-wrap" style="background:#e8f0f3; border:1px solid #97bcc7; border-radius:12px; padding:18px;">
										<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
											<h4 style="margin:0; font-size:15px; font-weight:800; color:#1e5d6f;"><i class="fa-solid fa-share-nodes text-teal"></i> <?php esc_html_e( 'Submit a Social Media Pack', 'tpd-tool' ); ?></h4>
											<span class="tpd-badge tpd-badge-blue">
												<?php echo ! empty( $listing_limits['social_packs_public'] ) ? esc_html__( 'Public & Advisor Placement (Premium)', 'tpd-tool' ) : esc_html__( 'Sent to TARC for Newsletters (Standard)', 'tpd-tool' ); ?>
											</span>
										</div>
										<div class="tpd-form-grid-2">
											<input type="text" id="tpd-sp-title" class="tpd-input" placeholder="<?php esc_attr_e( 'Campaign / Social Pack Title *', 'tpd-tool' ); ?>">
											<input type="url" id="tpd-sp-url" class="tpd-input" placeholder="<?php esc_attr_e( 'Downloadable Zip / Media URL (optional)', 'tpd-tool' ); ?>">
										</div>
										<textarea id="tpd-sp-caption" rows="2" class="tpd-textarea mt-2" placeholder="<?php esc_attr_e( 'Suggested social caption & hashtags...', 'tpd-tool' ); ?>"></textarea>
										<div style="display:flex; justify-content:space-between; align-items:center; margin-top:10px;">
											<span id="tpd-sp-status" style="font-size:12.5px; font-weight:600;"></span>
											<button type="button" id="tpd-btn-send-social-pack" class="tpd-btn tpd-btn-sm" style="background:#236a7f; color:#fff;"><i class="fa-solid fa-paper-plane"></i> <?php esc_html_e( 'Submit Social Pack', 'tpd-tool' ); ?></button>
										</div>
									</div>
								<?php endif; ?>
							</div>

							<!-- SECTION 4: NEWS & EVENTS (News: 1 Std/Prem | Events: 5 Prem Only) -->
							<div id="set-news-events" class="tpd-editor-panel" style="display:none;">
								<?php if ( ! $is_supplier_enhanced ) : ?>
									<?php echo TPD_Tool_Tiers::render_enhanced_tab_locked( __( 'News & Upcoming Events', 'tpd-tool' ), __( 'Publish brand news updates (Standard & Premium) and up to 5 trade events/webinars (Premium).', 'tpd-tool' ), 'fa-newspaper' ); ?>
								<?php else : ?>
									<?php
									$max_news   = (int) ( $listing_limits['max_news'] ?? 1 );
									$max_events = (int) ( $listing_limits['max_events'] ?? 0 );
									?>
									<div class="tpd-card-box mb-4" style="background:#f3f4ee; border:1px solid #e7e3db; border-radius:12px; padding:18px;">
										<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
											<h4 style="margin:0; font-size:15px; font-weight:800;"><i class="fa-regular fa-newspaper text-blue"></i> <?php printf( esc_html__( 'Brand News (Max %d)', 'tpd-tool' ), $max_news ); ?></h4>
											<button type="button" id="tpd-add-supp-news-btn" class="tpd-btn tpd-btn-xs tpd-btn-primary" data-max="<?php echo $max_news; ?>"><i class="fa-solid fa-plus"></i> <?php esc_html_e( 'Add News', 'tpd-tool' ); ?></button>
										</div>
										<input type="hidden" name="news_json" id="tpd-supp-news-json" value="<?php echo esc_attr( wp_json_encode( $supplier_news ) ); ?>">
										<div id="tpd-supp-news-list" style="display:flex; flex-direction:column; gap:10px;">
											<?php foreach ( $supplier_news as $nw ) : ?>
												<div class="tpd-supp-news-row" style="background:#fff; border:1px solid #e7e3db; border-radius:8px; padding:12px;">
													<div class="tpd-form-grid-2">
														<input type="text" class="tpd-input tpd-input-sm tpd-sn-title" value="<?php echo esc_attr( $nw['title'] ?? '' ); ?>" placeholder="<?php esc_attr_e( 'Headline *', 'tpd-tool' ); ?>">
														<input type="date" class="tpd-input tpd-input-sm tpd-sn-date" value="<?php echo esc_attr( $nw['date'] ?? '' ); ?>">
													</div>
													<input type="url" class="tpd-input tpd-input-sm tpd-sn-url mt-2" value="<?php echo esc_attr( $nw['url'] ?? '' ); ?>" placeholder="<?php esc_attr_e( 'External Press Release URL (optional)', 'tpd-tool' ); ?>">
													<textarea class="tpd-textarea tpd-sn-summary mt-2" rows="2" placeholder="<?php esc_attr_e( 'News summary...', 'tpd-tool' ); ?>"><?php echo esc_textarea( $nw['summary'] ?? '' ); ?></textarea>
													<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-outline tpd-remove-repeater-row mt-2" style="color:#dc2626;"><?php esc_html_e( 'Remove', 'tpd-tool' ); ?></button>
												</div>
											<?php endforeach; ?>
										</div>
									</div>

									<div class="tpd-card-box" style="background:#ffffff; border:1px solid #e7e3db; border-radius:12px; padding:18px;">
										<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
											<h4 style="margin:0; font-size:15px; font-weight:800;"><i class="fa-regular fa-calendar-days text-purple"></i> <?php echo $max_events > 0 ? sprintf( esc_html__( 'Supplier Events & Webinars (Max %d)', 'tpd-tool' ), $max_events ) : esc_html__( 'Supplier Events (Premium Plan)', 'tpd-tool' ); ?></h4>
											<?php if ( $max_events > 0 ) : ?>
												<button type="button" id="tpd-add-supp-event-btn" class="tpd-btn tpd-btn-xs tpd-btn-primary" data-max="<?php echo $max_events; ?>"><i class="fa-solid fa-plus"></i> <?php esc_html_e( 'Add Event', 'tpd-tool' ); ?></button>
											<?php endif; ?>
										</div>
										<?php if ( $max_events <= 0 ) : ?>
											<p style="margin:0; font-size:12.5px; color:#8a4f31;"><i class="fa-solid fa-lock"></i> <?php esc_html_e( 'Publishing up to 5 trade webinars & FAM events is unlocked on the Premium listing plan.', 'tpd-tool' ); ?></p>
										<?php else : ?>
											<input type="hidden" name="events_json" id="tpd-supp-events-json" value="<?php echo esc_attr( wp_json_encode( $supplier_events ) ); ?>">
											<div id="tpd-supp-events-list" style="display:flex; flex-direction:column; gap:10px;">
												<?php foreach ( $supplier_events as $ev ) : ?>
													<div class="tpd-supp-event-row" style="background:#f3f4ee; border:1px solid #e7e3db; border-radius:8px; padding:12px;">
														<div style="display:grid; grid-template-columns:2fr 1fr 1fr; gap:8px;">
															<input type="text" class="tpd-input tpd-input-sm tpd-se-title" value="<?php echo esc_attr( $ev['title'] ?? '' ); ?>" placeholder="<?php esc_attr_e( 'Event Title *', 'tpd-tool' ); ?>">
															<input type="date" class="tpd-input tpd-input-sm tpd-se-start" value="<?php echo esc_attr( $ev['start_date'] ?? '' ); ?>">
															<input type="date" class="tpd-input tpd-input-sm tpd-se-end" value="<?php echo esc_attr( $ev['end_date'] ?? '' ); ?>">
														</div>
														<div class="tpd-form-grid-2 mt-2">
															<input type="text" class="tpd-input tpd-input-sm tpd-se-location" value="<?php echo esc_attr( $ev['location'] ?? '' ); ?>" placeholder="<?php esc_attr_e( 'Location or Virtual Webinar', 'tpd-tool' ); ?>">
															<input type="url" class="tpd-input tpd-input-sm tpd-se-url" value="<?php echo esc_attr( $ev['url'] ?? '' ); ?>" placeholder="<?php esc_attr_e( 'Registration URL', 'tpd-tool' ); ?>">
														</div>
														<textarea class="tpd-textarea tpd-se-desc mt-2" rows="2" placeholder="<?php esc_attr_e( 'Event description...', 'tpd-tool' ); ?>"><?php echo esc_textarea( $ev['description'] ?? '' ); ?></textarea>
														<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-outline tpd-remove-repeater-row mt-2" style="color:#dc2626;"><?php esc_html_e( 'Remove', 'tpd-tool' ); ?></button>
													</div>
												<?php endforeach; ?>
											</div>
										<?php endif; ?>
									</div>
								<?php endif; ?>
							</div>

							<!-- SECTION 5: TEAM MEMBERS (Standard & Premium: Admin adds WP users, Title & <=30 char description) -->
							<div id="set-team" class="tpd-editor-panel" style="display:none;">
								<?php if ( $is_listing_admin && $supplier_post_id ) :
									$tc_requests  = TPD_Tool_Team_Connections::entries_with_status( $supplier_post_id, 'requested' );
									$tc_invites   = TPD_Tool_Team_Connections::entries_with_status( $supplier_post_id, 'invited' );
								?>
									<div class="tpd-card-box mb-4" id="tpd-team-connections" data-listing-id="<?php echo esc_attr( $supplier_post_id ); ?>" style="border:1px solid #e7e3db; border-radius:12px; padding:18px; background:#fff;">
										<h4 style="margin:0 0 4px; font-size:15px; font-weight:800;"><i class="fa-solid fa-link text-blue"></i> <?php esc_html_e( 'Connect Supplier Accounts', 'tpd-tool' ); ?></h4>
										<p style="margin:0 0 14px; font-size:12.5px; color:#6b7280;"><?php esc_html_e( 'People connect to this listing by asking to join (from their Supplier Portal) or by accepting your email invite. Only connected accounts can be added as linked Team Members and get access to this listing.', 'tpd-tool' ); ?></p>

										<?php if ( $tc_requests ) : ?>
											<div style="margin-bottom:14px;">
												<strong style="font-size:13px;"><?php esc_html_e( 'Requests to join', 'tpd-tool' ); ?></strong>
												<?php foreach ( $tc_requests as $tc ) :
													$tc_u = get_userdata( (int) $tc['user_id'] );
													if ( ! $tc_u ) { continue; }
													$tc_co = (string) get_user_meta( $tc_u->ID, 'tpd_company_name', true );
												?>
													<div class="tpd-tc-row" style="display:flex; justify-content:space-between; align-items:center; gap:10px; border:1px solid #e7e3db; border-radius:8px; padding:8px 12px; margin-top:6px; background:#fbf3ed;">
														<span style="font-size:13px;"><strong><?php echo esc_html( $tc_u->display_name ); ?></strong> · <?php echo esc_html( $tc_u->user_email ); ?><?php echo $tc_co ? ' · ' . esc_html( $tc_co ) : ''; ?></span>
														<span style="display:flex; gap:6px;">
															<button type="button" class="tpd-btn tpd-btn-xs tpd-tc-respond-request" data-user-id="<?php echo esc_attr( $tc_u->ID ); ?>" data-approve="1" style="background:#236a7f; color:#fff;"><?php esc_html_e( 'Approve', 'tpd-tool' ); ?></button>
															<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-outline tpd-tc-respond-request" data-user-id="<?php echo esc_attr( $tc_u->ID ); ?>" data-approve="0"><?php esc_html_e( 'Decline', 'tpd-tool' ); ?></button>
														</span>
													</div>
												<?php endforeach; ?>
											</div>
										<?php endif; ?>

										<div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
											<input type="email" id="tpd-tc-invite-email" class="tpd-input" style="max-width:340px;" placeholder="<?php esc_attr_e( 'colleague@company.com', 'tpd-tool' ); ?>">
											<button type="button" id="tpd-tc-invite-btn" class="tpd-btn tpd-btn-sm" style="background:#236a7f; color:#fff;"><i class="fa-solid fa-paper-plane"></i> <?php esc_html_e( 'Invite by Email', 'tpd-tool' ); ?></button>
										</div>
										<div id="tpd-tc-status" style="margin-top:8px; font-size:12.5px; font-weight:600;"></div>

										<?php if ( $tc_invites ) : ?>
											<div style="margin-top:12px;">
												<strong style="font-size:13px;"><?php esc_html_e( 'Invites waiting', 'tpd-tool' ); ?></strong>
												<?php foreach ( $tc_invites as $tc ) : ?>
													<div class="tpd-tc-row" style="display:flex; justify-content:space-between; align-items:center; gap:10px; border:1px dashed #d6d1c7; border-radius:8px; padding:6px 12px; margin-top:6px;">
														<span style="font-size:13px;"><?php echo esc_html( $tc['email'] ); ?> <span style="color:#6b7280;">· <?php echo $tc['user_id'] ? esc_html__( 'has an account', 'tpd-tool' ) : esc_html__( 'needs to register', 'tpd-tool' ); ?></span></span>
														<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-outline tpd-tc-cancel-invite" data-key="<?php echo esc_attr( $tc['key'] ); ?>"><?php esc_html_e( 'Cancel', 'tpd-tool' ); ?></button>
													</div>
												<?php endforeach; ?>
											</div>
										<?php endif; ?>

										<?php
										$tc_waiting = array();
										foreach ( $supp_connected_users as $tc_u ) {
											if ( ! in_array( (int) $tc_u->ID, $tc_team_uids, true ) ) {
												$tc_waiting[] = $tc_u;
											}
										}
										?>
										<?php if ( $tc_waiting ) : ?>
											<div style="margin-top:12px;">
												<strong style="font-size:13px;"><?php esc_html_e( 'Connected, not on the team yet', 'tpd-tool' ); ?></strong>
												<?php foreach ( $tc_waiting as $tc_u ) : ?>
													<div class="tpd-tc-row" style="display:flex; justify-content:space-between; align-items:center; gap:10px; border:1px solid #e7e3db; border-radius:8px; padding:6px 12px; margin-top:6px;">
														<span style="font-size:13px;"><strong><?php echo esc_html( $tc_u->display_name ); ?></strong> · <?php echo esc_html( $tc_u->user_email ); ?></span>
														<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-outline tpd-tc-disconnect" data-user-id="<?php echo esc_attr( $tc_u->ID ); ?>" style="color:#dc2626;"><?php esc_html_e( 'Disconnect', 'tpd-tool' ); ?></button>
													</div>
												<?php endforeach; ?>
											</div>
										<?php endif; ?>
									</div>
								<?php endif; ?>
								<?php if ( empty( $listing_limits['team_members'] ) ) : ?>
									<?php echo TPD_Tool_Tiers::render_enhanced_tab_locked( __( 'Team Members (Virtual Office)', 'tpd-tool' ), __( 'Assign additional Supplier representatives to your listing with per-listing Titles and 30-character role notes.', 'tpd-tool' ), 'fa-users' ); ?>
								<?php else : ?>
									<div class="tpd-card-box mb-4" id="tpd-team-member-creator" style="background:#f3f4ee; border:1px solid #e7e3db; border-radius:12px; padding:18px;">
										<h4 style="margin:0 0 10px; font-size:15px; font-weight:800;"><i class="fa-solid fa-user-plus text-blue"></i> <?php esc_html_e( 'Assign Supplier Team Member to This Listing', 'tpd-tool' ); ?></h4>
										<div class="tpd-form-grid-2">
											<div class="tpd-form-group">
												<label><?php esc_html_e( 'Connected Supplier Account (Optional)', 'tpd-tool' ); ?></label>
												<select id="tpd-tm-user-id" class="tpd-select">
													<option value="0"><?php esc_html_e( '-- Custom / Unlinked Representative (display only) --', 'tpd-tool' ); ?></option>
													<?php foreach ( $all_supplier_users as $su ) : ?>
														<option value="<?php echo (int) $su->ID; ?>" data-name="<?php echo esc_attr( $su->display_name ); ?>" data-email="<?php echo esc_attr( $su->user_email ); ?>">
															<?php echo esc_html( $su->display_name . ' (' . $su->user_email . ')' ); ?>
														</option>
													<?php endforeach; ?>
												</select>
											</div>
											<div class="tpd-form-group">
												<label><?php esc_html_e( 'Representative Name *', 'tpd-tool' ); ?></label>
												<input type="text" id="tpd-tm-name" class="tpd-input" placeholder="<?php esc_attr_e( 'e.g. Sarah Jenkins', 'tpd-tool' ); ?>">
											</div>
											<div class="tpd-form-group">
												<label><?php esc_html_e( 'Per-Listing Title *', 'tpd-tool' ); ?></label>
												<input type="text" id="tpd-tm-title" class="tpd-input" placeholder="<?php esc_attr_e( 'e.g. Regional BDM — East Coast', 'tpd-tool' ); ?>">
											</div>
											<div class="tpd-form-group">
												<label><?php esc_html_e( 'Short Description (Max 30 chars)', 'tpd-tool' ); ?></label>
												<input type="text" id="tpd-tm-desc" maxlength="30" class="tpd-input" placeholder="<?php esc_attr_e( 'e.g. Northeast & Florida Groups', 'tpd-tool' ); ?>">
											</div>
											<div class="tpd-form-group">
												<label><?php esc_html_e( 'Email', 'tpd-tool' ); ?></label>
												<input type="email" id="tpd-tm-email" class="tpd-input">
											</div>
											<div class="tpd-form-group">
												<label><?php esc_html_e( 'Phone', 'tpd-tool' ); ?></label>
												<input type="tel" id="tpd-tm-phone" class="tpd-input">
											</div>
										</div>
										<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-top:12px;">
											<label style="font-size:12.5px; font-weight:700; display:flex; align-items:center; gap:6px;">
												<input type="checkbox" id="tpd-tm-is-admin" value="1"> <?php esc_html_e( 'Grant Listing Admin permissions (edit the listing, manage the team and admin rights, upgrade the plan)', 'tpd-tool' ); ?>
											</label>
											<button type="button" id="tpd-btn-add-team-member" class="tpd-btn tpd-btn-sm" style="background:#236a7f; color:#fff;"><i class="fa-solid fa-plus"></i> <?php esc_html_e( 'Add Team Member', 'tpd-tool' ); ?></button>
										</div>
										<div id="tpd-tm-status" style="margin-top:8px; font-size:12.5px; font-weight:600;"></div>
									</div>

									<div id="tpd-supp-team-list" style="display:flex; flex-direction:column; gap:8px;">
										<?php foreach ( $team_members as $tm_idx => $tm ) :
											$tm_uid    = (int) ( $tm['user_id'] ?? 0 );
											$tm_admin  = $tc_is_team_admin( $tm_uid );
											$tm_owner  = $tm_uid && TPD_Tool_Profile_Editor::is_listing_owner( $supplier_post_id, $tm_uid );
										?>
											<div class="tpd-team-card-row" style="display:flex; justify-content:space-between; align-items:center; border:1px solid #e7e3db; border-radius:8px; padding:10px 14px; background:#fff;">
												<div>
													<strong><?php echo esc_html( $tm['name'] ?? '' ); ?></strong>
													<?php if ( $tm_owner ) : ?>
														<span class="tpd-badge tpd-badge-green" style="font-size:10px; margin-left:6px;"><?php esc_html_e( 'OWNER · ADMIN', 'tpd-tool' ); ?></span>
													<?php elseif ( $tm_admin ) : ?>
														<span class="tpd-badge tpd-badge-green" style="font-size:10px; margin-left:6px;"><?php esc_html_e( 'ADMIN', 'tpd-tool' ); ?></span>
													<?php elseif ( $tm_uid ) : ?>
														<span class="tpd-badge tpd-badge-amber" style="font-size:10px; margin-left:6px;"><?php esc_html_e( 'TEAM MEMBER', 'tpd-tool' ); ?></span>
													<?php else : ?>
														<span class="tpd-badge" style="font-size:10px; margin-left:6px; background:#eeece4; color:#6b7280;"><?php esc_html_e( 'DISPLAY ONLY · NO ACCOUNT', 'tpd-tool' ); ?></span>
													<?php endif; ?>
													<div style="font-size:12.5px; color:#4b5563;">
														<?php echo esc_html( $tm['title'] ?? '' ); ?>
														<?php if ( ! empty( $tm['description'] ) ) : ?> · <em><?php echo esc_html( $tm['description'] ); ?></em><?php endif; ?>
														<?php if ( ! empty( $tm['email'] ) ) : ?> · <?php echo esc_html( $tm['email'] ); ?><?php endif; ?>
													</div>
												</div>
												<div style="display:flex; gap:6px; flex-shrink:0;">
													<?php if ( $tm_uid && ! $tm_owner && $tm_uid !== (int) $current_user_id ) : ?>
														<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-outline tpd-btn-set-listing-admin" data-user-id="<?php echo esc_attr( $tm_uid ); ?>" data-make="<?php echo $tm_admin ? '0' : '1'; ?>"><?php echo $tm_admin ? esc_html__( 'Remove Admin', 'tpd-tool' ) : esc_html__( 'Make Admin', 'tpd-tool' ); ?></button>
													<?php endif; ?>
													<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-outline tpd-btn-remove-team-member" data-index="<?php echo (int) $tm_idx; ?>" style="color:#dc2626;"><?php esc_html_e( 'Remove', 'tpd-tool' ); ?></button>
												</div>
											</div>
										<?php endforeach; ?>
									</div>
								<?php endif; ?>
							</div>

							<!-- SECTION 6: ASSOCIATIONS & CONFERENCES (Max 3 Std, Max 8 Prem) -->
							<div id="set-associations" class="tpd-editor-panel" style="display:none;">
								<?php if ( ! $is_supplier_enhanced ) : ?>
									<?php echo TPD_Tool_Tiers::render_enhanced_tab_locked( __( 'Associations & Conferences Showcase', 'tpd-tool' ), __( 'Display your industry associations & upcoming trade conferences (3 Standard / 8 Premium).', 'tpd-tool' ), 'fa-award' ); ?>
								<?php else : ?>
									<?php
									$max_assoc = (int) ( $listing_limits['max_associations'] ?? 3 );
									$max_conf  = (int) ( $listing_limits['max_conferences'] ?? 3 );
									?>
									<div class="tpd-card-box mb-4" style="background:#f3f4ee; border:1px solid #e7e3db; border-radius:12px; padding:18px;">
										<h4 style="margin:0 0 12px; font-size:15px; font-weight:800;"><i class="fa-solid fa-certificate text-blue"></i> <?php esc_html_e( 'Industry Association Memberships', 'tpd-tool' ); ?></h4>
										<div class="tpd-form-grid-3">
											<div class="tpd-form-group"><label>USTOA</label><select name="ustoa" class="tpd-select"><option value="Yes" <?php selected( $ustoa, 'Yes' ); ?>>Yes</option><option value="No" <?php selected( $ustoa, 'No' ); ?>>No</option></select></div>
											<div class="tpd-form-group"><label>ASTA</label><select name="asta" class="tpd-select"><option value="Yes" <?php selected( $asta, 'Yes' ); ?>>Yes</option><option value="No" <?php selected( $asta, 'No' ); ?>>No</option></select></div>
											<div class="tpd-form-group"><label>CLIA</label><select name="clia" class="tpd-select"><option value="Yes" <?php selected( $clia, 'Yes' ); ?>>Yes</option><option value="No" <?php selected( $clia, 'No' ); ?>>No</option></select></div>
										</div>
										<div class="tpd-form-group mt-3">
											<label><?php esc_html_e( 'Other Affiliations (Comma-Separated)', 'tpd-tool' ); ?></label>
											<input type="text" name="associations" value="<?php echo esc_attr( $associations ); ?>" class="tpd-input">
										</div>
										<div style="display:flex; justify-content:space-between; align-items:center; margin:14px 0 8px;">
											<strong style="font-size:13px;"><?php printf( esc_html__( 'Named Associations (Max %d)', 'tpd-tool' ), $max_assoc ); ?></strong>
											<button type="button" id="tpd-add-supp-assoc-btn" class="tpd-btn tpd-btn-xs tpd-btn-outline" data-max="<?php echo $max_assoc; ?>"><i class="fa-solid fa-plus"></i> <?php esc_html_e( 'Add Association', 'tpd-tool' ); ?></button>
										</div>
										<input type="hidden" name="associations_json" id="tpd-supp-assoc-json" value="<?php echo esc_attr( wp_json_encode( $associations_list ) ); ?>">
										<div id="tpd-supp-assoc-list" style="display:flex; flex-direction:column; gap:8px;">
											<?php foreach ( $associations_list as $as ) : ?>
												<div class="tpd-supp-assoc-row" style="display:flex; gap:8px;">
													<input type="text" class="tpd-input tpd-input-sm tpd-sa-name" value="<?php echo esc_attr( $as['name'] ?? '' ); ?>" placeholder="<?php esc_attr_e( 'Association Name', 'tpd-tool' ); ?>" style="flex:1;">
													<input type="url" class="tpd-input tpd-input-sm tpd-sa-url" value="<?php echo esc_attr( $as['url'] ?? '' ); ?>" placeholder="https://..." style="flex:1.2;">
													<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-outline tpd-remove-repeater-row" style="color:#dc2626;">✕</button>
												</div>
											<?php endforeach; ?>
										</div>
									</div>

									<!-- Conferences with Start & End Dates -->
									<div class="tpd-card-box" style="background:#ffffff; border:1px solid #e7e3db; border-radius:12px; padding:18px;">
										<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
											<h4 style="margin:0; font-size:15px; font-weight:800;"><i class="fa-solid fa-calendar-days text-purple"></i> <?php printf( esc_html__( 'Upcoming Conferences (Max %d — Dated)', 'tpd-tool' ), $max_conf ); ?></h4>
											<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-primary" id="tpd-btn-add-conference" data-max="<?php echo $max_conf; ?>"><i class="fa-solid fa-plus"></i> <?php esc_html_e( 'Add Conference', 'tpd-tool' ); ?></button>
										</div>
										<div id="tpd-conferences-container" style="display:flex; flex-direction:column; gap:10px;">
											<?php foreach ( $conferences as $conf ) : $c_name = $conf['title'] ?? ( $conf['name'] ?? '' ); ?>
												<div class="tpd-repeater-row tpd-conf-row" style="background:#f3f4ee; border:1px solid #e7e3db; border-radius:8px; padding:12px; display:flex; flex-direction:column; gap:8px;">
													<div style="display:grid; grid-template-columns:2fr 1fr 1fr auto; gap:8px; align-items:center;">
														<input type="text" class="tpd-input tpd-input-sm conf-name" placeholder="Conference Title *" value="<?php echo esc_attr( $c_name ); ?>">
														<input type="date" class="tpd-input tpd-input-sm conf-start-date" value="<?php echo esc_attr( $conf['start_date'] ?? '' ); ?>">
														<input type="date" class="tpd-input tpd-input-sm conf-end-date" value="<?php echo esc_attr( $conf['end_date'] ?? '' ); ?>">
														<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-danger tpd-remove-repeater-row" style="background:#fee2e2; color:#dc2626; border:none;">✕</button>
													</div>
													<div style="display:grid; grid-template-columns:1.4fr 1.4fr 1.4fr; gap:8px;">
														<input type="text" class="tpd-input tpd-input-sm conf-location" placeholder="Location / Booth" value="<?php echo esc_attr( $conf['location'] ?? '' ); ?>">
														<div style="display:flex; gap:4px;"><input type="url" class="tpd-input tpd-input-sm conf-file-url" placeholder="Flyer URL" value="<?php echo esc_attr( $conf['file_url'] ?? '' ); ?>"><button type="button" class="tpd-btn tpd-btn-xs tpd-btn-outline tpd-btn-upload-conf-file"><i class="fa-solid fa-file-arrow-up"></i></button></div>
														<input type="url" class="tpd-input tpd-input-sm conf-url" placeholder="Registration URL" value="<?php echo esc_attr( $conf['url'] ?? '' ); ?>">
													</div>
												</div>
											<?php endforeach; ?>
										</div>
										<input type="file" id="tpd-file-conf-single-upload" accept=".pdf,.doc,.docx,.jpg,.png" style="display:none;">
										<input type="hidden" name="conferences_json" id="tpd-conferences-json" value="<?php echo esc_attr( wp_json_encode( $conferences ) ); ?>">
									</div>
								<?php endif; ?>
							</div>

							<!-- SECTION 7: PROMOTIONS & OFFERS (Max 3 active offers on Std & Prem with dates) -->
							<div id="set-promotions" class="tpd-editor-panel" style="display:none;">
								<?php if ( ! $is_supplier_enhanced ) : ?>
									<?php echo TPD_Tool_Tiers::render_enhanced_tab_locked( __( 'Promotions & Advisor Incentives', 'tpd-tool' ), __( 'Highlight up to 3 active advisor commissions, FAM discounts, and booking offers with start/end dates.', 'tpd-tool' ), 'fa-tags' ); ?>
								<?php else : ?>
									<?php $max_promos = (int) ( $listing_limits['max_promotions'] ?? 3 ); ?>
									<div class="tpd-card-box mb-4" style="background:#f3f4ee; border:1px solid #e7e3db; border-radius:12px; padding:18px;">
										<h4 style="margin:0 0 10px; font-size:15px; font-weight:800;"><i class="fa-solid fa-gift text-gold"></i> <?php esc_html_e( 'Advisor Commission & Rewards Summary', 'tpd-tool' ); ?></h4>
										<div class="tpd-form-grid-2">
											<div class="tpd-form-group">
												<label><?php esc_html_e( 'Active Agent Rewards Program?', 'tpd-tool' ); ?></label>
												<select name="rewards" class="tpd-select"><option value="Yes" <?php selected( $rewards, 'Yes' ); ?>>Yes</option><option value="No" <?php selected( $rewards, 'No' ); ?>>No</option></select>
											</div>
											<div class="tpd-form-group">
												<label><?php esc_html_e( 'Primary Featured Offer Headline', 'tpd-tool' ); ?></label>
												<input type="text" name="promo_title" value="<?php echo esc_attr( $promo_title ); ?>" class="tpd-input">
											</div>
										</div>
										<textarea name="promo_desc" rows="2" class="tpd-textarea mt-2" placeholder="<?php esc_attr_e( 'Booking codes, payout rules & details...', 'tpd-tool' ); ?>"><?php echo esc_textarea( $promo_desc ); ?></textarea>
									</div>

									<div class="tpd-card-box" style="background:#ffffff; border:1px solid #e7e3db; border-radius:12px; padding:18px;">
										<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
											<h4 style="margin:0; font-size:15px; font-weight:800;"><?php printf( esc_html__( 'Dated Promotions & Offers (Max %d)', 'tpd-tool' ), $max_promos ); ?></h4>
											<button type="button" id="tpd-add-supp-promo-btn" class="tpd-btn tpd-btn-xs tpd-btn-primary" data-max="<?php echo $max_promos; ?>"><i class="fa-solid fa-plus"></i> <?php esc_html_e( 'Add Promotion', 'tpd-tool' ); ?></button>
										</div>
										<input type="hidden" name="promotions_json" id="tpd-supp-promotions-json" value="<?php echo esc_attr( wp_json_encode( $supplier_promotions ) ); ?>">
										<div id="tpd-supp-promotions-list" style="display:flex; flex-direction:column; gap:10px;">
											<?php foreach ( $supplier_promotions as $pr ) : ?>
												<div class="tpd-supp-promo-row" style="background:#f3f4ee; border:1px solid #e7e3db; border-radius:8px; padding:12px;">
													<div style="display:grid; grid-template-columns:2fr 1fr 1fr; gap:8px;">
														<input type="text" class="tpd-input tpd-input-sm tpd-sp-title-inp" value="<?php echo esc_attr( $pr['title'] ?? '' ); ?>" placeholder="Offer Title *">
														<input type="date" class="tpd-input tpd-input-sm tpd-sp-start" value="<?php echo esc_attr( $pr['start_date'] ?? '' ); ?>">
														<input type="date" class="tpd-input tpd-input-sm tpd-sp-end" value="<?php echo esc_attr( $pr['end_date'] ?? '' ); ?>">
													</div>
													<textarea class="tpd-textarea tpd-sp-details mt-2" rows="2" placeholder="Offer details..."><?php echo esc_textarea( $pr['details'] ?? '' ); ?></textarea>
													<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-outline tpd-remove-repeater-row mt-2" style="color:#dc2626;">Remove</button>
												</div>
											<?php endforeach; ?>
										</div>
									</div>
								<?php endif; ?>
							</div>

							<!-- SECTION 8: BLOGS, FAQS & REVIEWS (Blogs: 1 Std, 2 Prem; FAQs: Std/Prem; Reviews: Reply Std/Prem) -->
							<div id="set-blogs-faqs" class="tpd-editor-panel" style="display:none;">
								<?php if ( ! $is_supplier_enhanced ) : ?>
									<?php echo TPD_Tool_Tiers::render_enhanced_tab_locked( __( 'Blogs, FAQs & Reviews', 'tpd-tool' ), __( 'Publish editorial supplier articles (1 Standard / 2 Premium), advisor FAQs, and reply to advisor reviews.', 'tpd-tool' ), 'fa-circle-question' ); ?>
								<?php else : ?>
									<?php $max_s_blogs = (int) ( $listing_limits['max_blogs'] ?? 1 ); ?>
									<div class="tpd-card-box mb-4" style="background:#f3f4ee; border:1px solid #e7e3db; border-radius:12px; padding:18px;">
										<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
											<h4 style="margin:0; font-size:15px; font-weight:800;"><i class="fa-solid fa-pen-nib text-teal"></i> <?php printf( esc_html__( 'Supplier Blogs (Max %d)', 'tpd-tool' ), $max_s_blogs ); ?></h4>
											<button type="button" id="tpd-add-supp-blog-btn" class="tpd-btn tpd-btn-xs tpd-btn-primary" data-max="<?php echo $max_s_blogs; ?>"><i class="fa-solid fa-plus"></i> <?php esc_html_e( 'Add Blog Article', 'tpd-tool' ); ?></button>
										</div>
										<input type="hidden" name="blogs_json" id="tpd-supp-blogs-json" value="<?php echo esc_attr( wp_json_encode( $supplier_blogs ) ); ?>">
										<div id="tpd-supp-blogs-list" style="display:flex; flex-direction:column; gap:10px;">
											<?php foreach ( $supplier_blogs as $bl ) : ?>
												<div class="tpd-supp-blog-row" style="background:#fff; border:1px solid #e7e3db; border-radius:8px; padding:12px;">
													<input type="text" class="tpd-input tpd-input-sm tpd-sb-title-inp" value="<?php echo esc_attr( $bl['title'] ?? '' ); ?>" placeholder="Article Headline *" style="margin-bottom:6px;">
													<textarea class="tpd-textarea tpd-sb-content" rows="3" placeholder="Article body..."><?php echo esc_textarea( $bl['content'] ?? '' ); ?></textarea>
													<input type="url" class="tpd-input tpd-input-sm tpd-sb-img mt-2" value="<?php echo esc_attr( $bl['image_url'] ?? '' ); ?>" placeholder="Featured Image URL (optional)">
													<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-outline tpd-remove-repeater-row mt-2" style="color:#dc2626;">Remove</button>
												</div>
											<?php endforeach; ?>
										</div>
									</div>

									<div class="tpd-card-box mb-4" style="background:#ffffff; border:1px solid #e7e3db; border-radius:12px; padding:18px;">
										<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
											<h4 style="margin:0; font-size:15px; font-weight:800;"><i class="fa-solid fa-circle-question text-blue"></i> <?php esc_html_e( 'Advisor FAQs', 'tpd-tool' ); ?></h4>
											<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-primary" id="tpd-btn-add-faq"><i class="fa-solid fa-plus"></i> <?php esc_html_e( 'Add FAQ', 'tpd-tool' ); ?></button>
										</div>
										<div id="tpd-faqs-container" style="display:flex; flex-direction:column; gap:10px;">
											<?php foreach ( $supplier_faqs as $f_item ) : ?>
												<div class="tpd-repeater-row tpd-faq-row" style="background:#f3f4ee; border:1px solid #e7e3db; border-radius:8px; padding:12px;">
													<input type="text" class="tpd-input tpd-input-sm faq-question mb-2" placeholder="Question" value="<?php echo esc_attr( $f_item['question'] ?? '' ); ?>">
													<textarea class="tpd-textarea faq-answer" rows="2" placeholder="Answer"><?php echo esc_textarea( $f_item['answer'] ?? '' ); ?></textarea>
													<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-outline tpd-remove-repeater-row mt-2" style="color:#dc2626;">Remove</button>
												</div>
											<?php endforeach; ?>
										</div>
										<input type="hidden" name="faqs_json" id="tpd-faqs-json" value="<?php echo esc_attr( wp_json_encode( $supplier_faqs ) ); ?>">
									</div>

									<div class="tpd-card-box" style="background:#f3f4ee; border:1px solid #e7e3db; border-radius:12px; padding:18px;">
										<h4 style="margin:0 0 8px; font-size:15px; font-weight:800;"><i class="fa-regular fa-star text-gold"></i> <?php esc_html_e( 'Advisor Reviews & Responses', 'tpd-tool' ); ?></h4>
										<?php if ( empty( $supplier_reviews ) ) : ?>
											<p style="margin:0; font-size:12.5px; color:#6b7280;"><?php esc_html_e( 'No advisor reviews posted for this listing yet.', 'tpd-tool' ); ?></p>
										<?php else : ?>
											<div style="display:flex; flex-direction:column; gap:10px;">
												<?php foreach ( $supplier_reviews as $r_id => $rev ) : ?>
													<div style="background:#fff; border:1px solid #e7e3db; border-radius:8px; padding:12px;">
														<strong><?php echo esc_html( $rev['author'] ?? 'Travel Advisor' ); ?></strong>
														<p style="margin:4px 0 8px; font-size:13px;"><?php echo esc_html( $rev['comment'] ?? '' ); ?></p>
														<div style="display:flex; gap:8px;">
															<input type="text" class="tpd-input tpd-input-sm tpd-supp-rev-note" placeholder="<?php esc_attr_e( 'Write a partner response...', 'tpd-tool' ); ?>" style="flex:1;">
															<button type="button" class="tpd-btn tpd-btn-xs tpd-supp-rev-reply-btn" data-review-id="<?php echo esc_attr( $rev['id'] ?? $r_id ); ?>" style="background:#236a7f; color:#fff;"><?php esc_html_e( 'Reply', 'tpd-tool' ); ?></button>
														</div>
													</div>
												<?php endforeach; ?>
											</div>
										<?php endif; ?>
									</div>
								<?php endif; ?>
							</div>

							<div id="tpd-supplier-listing-status" class="tpd-reg-status" style="display:none; margin-top:20px;"></div>

							<div class="mt-4" style="text-align:right; border-top:1px solid #e7e3db; padding-top:18px;">
								<button type="submit" class="tpd-btn tpd-btn-darkblue" id="tpd-save-supplier-listing-btn" style="padding:12px 30px;">
									<i class="fa-solid fa-floppy-disk"></i> <?php esc_html_e( 'Save Manage Your Content', 'tpd-tool' ); ?>
								</button>
							</div>
						</form>
					</div>
					<?php endif; ?>
				</div>
			</div>

			<!-- VIEW 3: CHAT & MESSAGES -->
			<div id="tpd-supp-chat" class="tpd-tab-panel">
				<?php include TPD_TOOL_DIR . 'templates/shared/chat-box.php'; ?>
			</div>

			<!-- VIEW 4: MEETING REQUESTS -->
			<div id="tpd-supp-meetings" class="tpd-tab-panel">
				<div class="tpd-card-box mb-4" style="background:linear-gradient(135deg, #1e5d6f 0%, #15414f 100%); color:#ffffff; padding:26px 30px; border-radius:14px;">
					<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px;">
						<div>
							<h3 style="margin:0 0 6px; font-size:20px; font-weight:800; color:#ffffff;"><i class="fa-regular fa-calendar-check text-gold"></i> <?php esc_html_e( 'Advisor Discovery Call & 1-on-1 Meeting Requests', 'tpd-tool' ); ?></h3>
							<p style="margin:0; font-size:13.5px; color:#d6d1c7;"><?php esc_html_e( 'Manage 1-on-1 consultation requests from verified Travel Advisors and configure your Virtual Office Hours.', 'tpd-tool' ); ?></p>
						</div>
						<span style="background:rgba(16,185,129,0.2); border:1px solid #34d399; color:#6ee7b7; padding:6px 14px; border-radius:999px; font-size:12.5px; font-weight:700;">
							<i class="fa-solid fa-circle"></i> <?php esc_html_e( 'Virtual Office Hours Active', 'tpd-tool' ); ?>
						</span>
					</div>
				</div>

				<!-- Virtual Office Hours & Calendar Settings -->
				<div class="tpd-card-box mb-4">
					<h4 style="margin:0 0 6px; font-size:16px; color:#1e5d6f;"><i class="fa-solid fa-clock text-blue"></i> <?php esc_html_e( 'Virtual Office Hours & Booking Calendar Link', 'tpd-tool' ); ?></h4>
					<p class="text-muted" style="margin:0 0 16px; font-size:13px;"><?php esc_html_e( 'Set your preferred weekly availability and Calendly/Teams/Zoom booking link for instant advisor consultations.', 'tpd-tool' ); ?></p>
					<div class="tpd-form-grid-3">
						<div class="tpd-form-group">
							<label><?php esc_html_e( 'Weekly Office Hours Window', 'tpd-tool' ); ?></label>
							<input type="text" class="tpd-input" value="Mon – Fri · 9:00 AM – 5:00 PM EST" placeholder="e.g. Mon - Fri, 9am - 5pm EST">
						</div>
						<div class="tpd-form-group">
							<label><?php esc_html_e( 'Direct Calendar / Zoom Booking URL', 'tpd-tool' ); ?></label>
							<input type="url" class="tpd-input" value="<?php echo esc_attr( $booking_url ?: 'https://calendly.com/' . sanitize_title( $company_name ) ); ?>" placeholder="https://calendly.com/your-brand">
						</div>
						<div class="tpd-form-group" style="display:flex; align-items:flex-end;">
							<button type="button" class="tpd-btn tpd-btn-darkblue tpd-btn-save-office-hours" style="width:100%;">
								<i class="fa-solid fa-floppy-disk"></i> <?php esc_html_e( 'Save Office Hours', 'tpd-tool' ); ?>
							</button>
						</div>
					</div>
				</div>

				<!-- Incoming Advisor Meeting Requests Table -->
				<div class="tpd-card-box">
					<div class="tpd-ss-header mb-3">
						<div>
							<h4 style="margin:0; font-size:16px; color:#1e5d6f;"><i class="fa-solid fa-user-clock text-purple"></i> <?php esc_html_e( 'Incoming Advisor Consultation Requests', 'tpd-tool' ); ?></h4>
							<p class="text-muted" style="margin:4px 0 0; font-size:13px;"><?php esc_html_e( 'Review requested discovery calls, group booking inquiries, and product training sessions.', 'tpd-tool' ); ?></p>
						</div>
					</div>

					<table class="tpd-inquiries-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Travel Advisor', 'tpd-tool' ); ?></th>
								<th><?php esc_html_e( 'Host Agency', 'tpd-tool' ); ?></th>
								<th><?php esc_html_e( 'Preferred Date & Time', 'tpd-tool' ); ?></th>
								<th><?php esc_html_e( 'Discussion Topic', 'tpd-tool' ); ?></th>
								<th><?php esc_html_e( 'Status', 'tpd-tool' ); ?></th>
								<th><?php esc_html_e( 'Actions', 'tpd-tool' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<tr>
								<td><strong>Sarah Jenkins, CTA</strong></td>
								<td>Virtuoso Luxury Travel</td>
								<td>Thu, Oct 24 · 2:00 PM EST</td>
								<td>2026 Family Group Charter & Commission Tiers</td>
								<td>
									<span class="tpd-meeting-status-badge" style="background:#f6e3d6; color:#9a5b3a; padding:4px 10px; border-radius:999px; font-size:11.5px; font-weight:700;">
										<i class="fa-solid fa-clock"></i> Pending Confirmation
									</span>
								</td>
								<td style="display:flex; gap:8px; flex-wrap:wrap;">
									<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-primary tpd-btn-confirm-meeting" data-advisor="Sarah Jenkins">
										<i class="fa-solid fa-calendar-check"></i> <?php esc_html_e( 'Confirm Call', 'tpd-tool' ); ?>
									</button>
									<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-outline tpd-open-chat-btn" data-recipient-id="2" data-recipient-name="Sarah Jenkins">
										<i class="fa-regular fa-comment-dots"></i> <?php esc_html_e( 'Message', 'tpd-tool' ); ?>
									</button>
								</td>
							</tr>
							<tr>
								<td><strong>Michael Vance, CTC</strong></td>
								<td>Signature Travel Network</td>
								<td>Fri, Oct 25 · 11:30 AM EST</td>
								<td>VIP Client Amenities & Fam Trip Eligibility</td>
								<td>
									<span class="tpd-meeting-status-badge" style="background:#f6e3d6; color:#9a5b3a; padding:4px 10px; border-radius:999px; font-size:11.5px; font-weight:700;">
										<i class="fa-solid fa-clock"></i> Pending Confirmation
									</span>
								</td>
								<td style="display:flex; gap:8px; flex-wrap:wrap;">
									<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-primary tpd-btn-confirm-meeting" data-advisor="Michael Vance">
										<i class="fa-solid fa-calendar-check"></i> <?php esc_html_e( 'Confirm Call', 'tpd-tool' ); ?>
									</button>
									<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-outline tpd-open-chat-btn" data-recipient-id="3" data-recipient-name="Michael Vance">
										<i class="fa-regular fa-comment-dots"></i> <?php esc_html_e( 'Message', 'tpd-tool' ); ?>
									</button>
								</td>
							</tr>
							<tr>
								<td><strong>Elena Rostova</strong></td>
								<td>Bespoke Horizons Agency</td>
								<td>Tue, Oct 29 · 3:00 PM EST</td>
								<td>1-on-1 Brand Showcase & Brochure Review</td>
								<td>
									<span class="tpd-meeting-status-badge" style="background:#dcfce7; color:#166534; padding:4px 10px; border-radius:999px; font-size:11.5px; font-weight:700;">
										<i class="fa-solid fa-circle-check"></i> Confirmed
									</span>
								</td>
								<td style="display:flex; gap:8px; flex-wrap:wrap;">
									<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-outline tpd-open-chat-btn" data-recipient-id="4" data-recipient-name="Elena Rostova">
										<i class="fa-regular fa-comment-dots"></i> <?php esc_html_e( 'Message', 'tpd-tool' ); ?>
									</button>
								</td>
							</tr>
						</tbody>
					</table>
				</div>
			</div>

			<!-- VIEW 5: PROFILE & PLAN SETTINGS (Edit Representative Details, Upgrade Plan, Password Security, Delete Account) -->
			<div id="tpd-supp-settings" class="tpd-tab-panel">
				<div class="tpd-card-box mb-4">
					<div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px; margin-bottom:12px;">
						<div>
							<h3 style="margin:0;"><i class="fa-solid fa-user-gear"></i> <?php esc_html_e( 'Representative Profile Details', 'tpd-tool' ); ?></h3>
							<p class="text-muted" style="margin:4px 0 0;"><?php esc_html_e( 'Update your personal representative details, position/title, bio, and contact channels for travel advisors.', 'tpd-tool' ); ?></p>
						</div>
						<div style="display:flex; gap:8px;">
							<a href="<?php echo esc_url( home_url( '/supplier-profile/?user_id=' . $current_user_id ) ); ?>" target="_blank" class="tpd-btn tpd-btn-teal tpd-btn-xs" style="text-decoration:none;">
								<i class="fa-solid fa-arrow-up-right-from-square"></i> <?php esc_html_e( 'Preview Public Profile', 'tpd-tool' ); ?>
							</a>
							<a href="<?php echo esc_url( home_url( '/supplier-account-info/' ) ); ?>" target="_blank" class="tpd-btn tpd-btn-outline tpd-btn-xs" style="text-decoration:none;">
								<i class="fa-solid fa-id-card"></i> <?php esc_html_e( 'Account Info Page', 'tpd-tool' ); ?>
							</a>
						</div>
					</div>

					<form id="tpd-supplier-rep-profile-form" class="mt-3">
						<input type="hidden" name="action" value="tpd_save_supplier_rep_profile">
						<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'tpd_nonce' ) ); ?>">

						<!-- Representative Avatar Upload -->
						<div style="display:flex; align-items:center; gap:16px; margin-bottom:20px; padding-bottom:18px; border-bottom:1px solid #e7e3db;">
							<div style="position:relative; width:72px; height:72px;">
								<img id="tpd-supp-rep-avatar-preview" src="<?php echo esc_url( $avatar_src ); ?>" style="width:72px; height:72px; border-radius:50%; object-fit:cover; border:2px solid #e7e3db;" alt="Representative Avatar">
								<button type="button" onclick="document.getElementById('tpd-file-supp-headshot').click();" title="<?php esc_attr_e( 'Upload Representative Photo', 'tpd-tool' ); ?>" style="position:absolute; bottom:0; right:0; width:26px; height:26px; border-radius:50%; background:#236a7f; color:#fff; border:2px solid #fff; display:flex; align-items:center; justify-content:center; cursor:pointer; font-size:11px;">
									<i class="fa-solid fa-camera"></i>
								</button>
								<input type="hidden" name="headshot_url" id="tpd_supp_rep_headshot_url" value="<?php echo esc_attr( $headshot_url ); ?>">
								<input type="file" id="tpd-file-supp-headshot" accept="image/*" style="display:none;">
							</div>
							<div>
								<h4 style="margin:0 0 4px; font-size:15px; font-weight:700; color:#111827;"><?php esc_html_e( 'Representative Headshot Photo', 'tpd-tool' ); ?></h4>
								<p style="margin:0; font-size:12.5px; color:#6b7280;"><?php esc_html_e( 'Upload your professional headshot for travel advisors to recognise you in the directory & chat.', 'tpd-tool' ); ?></p>
								<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-outline" onclick="document.getElementById('tpd-file-supp-headshot').click();" style="margin-top:6px;">
									<i class="fa-solid fa-cloud-arrow-up"></i> <?php esc_html_e( 'Upload Headshot', 'tpd-tool' ); ?>
								</button>
							</div>
						</div>

						<div class="tpd-form-grid-2">
							<div class="tpd-form-group">
								<label><?php esc_html_e( 'First Name *', 'tpd-tool' ); ?></label>
								<input type="text" name="first_name" required value="<?php echo esc_attr( $user ? $user->first_name : '' ); ?>" class="tpd-input">
							</div>
							<div class="tpd-form-group">
								<label><?php esc_html_e( 'Last Name *', 'tpd-tool' ); ?></label>
								<input type="text" name="last_name" required value="<?php echo esc_attr( $user ? $user->last_name : '' ); ?>" class="tpd-input">
							</div>
						</div>

						<div class="tpd-form-grid-4" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap:14px; margin-bottom:14px;">
							<div class="tpd-form-group">
								<label><?php esc_html_e( 'Direct Phone Number *', 'tpd-tool' ); ?></label>
								<input type="tel" name="phone" required value="<?php echo esc_attr( $rep_phone ); ?>" class="tpd-input">
							</div>
							<div class="tpd-form-group">
								<label><?php esc_html_e( 'Additional Desk Phone', 'tpd-tool' ); ?></label>
								<input type="tel" name="additional_phone" value="<?php echo esc_attr( $rep_add_phone ); ?>" class="tpd-input">
							</div>
							<div class="tpd-form-group">
								<label><?php esc_html_e( 'Email Address *', 'tpd-tool' ); ?></label>
								<input type="email" name="email" required value="<?php echo esc_attr( $user ? $user->user_email : '' ); ?>" class="tpd-input">
							</div>
							<div class="tpd-form-group">
								<label><?php esc_html_e( 'Country *', 'tpd-tool' ); ?></label>
								<select name="country" class="tpd-select">
									<?php foreach ( $countries as $c_opt ) : ?>
										<option value="<?php echo esc_attr( $c_opt ); ?>" <?php selected( $country, $c_opt ); ?>><?php echo esc_html( $c_opt ); ?></option>
									<?php endforeach; ?>
								</select>
							</div>
						</div>

						<div class="tpd-form-group" style="margin-bottom:14px;">
							<label><?php esc_html_e( 'About the Representative (Bio)', 'tpd-tool' ); ?></label>
							<textarea name="bio" rows="3" class="tpd-textarea" placeholder="<?php esc_attr_e( 'Describe your role and how you support travel advisors...', 'tpd-tool' ); ?>"><?php echo esc_textarea( $rep_bio ); ?></textarea>
						</div>

						<div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap:14px; margin-bottom:14px;">
							<div class="tpd-form-group">
								<label><i class="fa-brands fa-linkedin text-linkedin"></i> <?php esc_html_e( 'LinkedIn URL', 'tpd-tool' ); ?></label>
								<input type="url" name="linkedin" value="<?php echo esc_attr( $rep_linkedin ); ?>" class="tpd-input" placeholder="https://linkedin.com/in/username">
							</div>
							<div class="tpd-form-group">
								<label><i class="fa-brands fa-x-twitter"></i> <?php esc_html_e( 'Twitter / X URL', 'tpd-tool' ); ?></label>
								<input type="url" name="twitter" value="<?php echo esc_attr( $rep_twitter ); ?>" class="tpd-input" placeholder="https://x.com/handle">
							</div>
							<div class="tpd-form-group">
								<label><i class="fa-solid fa-link"></i> <?php esc_html_e( 'Company Website', 'tpd-tool' ); ?></label>
								<input type="url" name="website" value="<?php echo esc_attr( $rep_website ); ?>" class="tpd-input" placeholder="https://company.com">
							</div>
						</div>

						<button type="submit" class="tpd-btn tpd-btn-darkblue mt-2">
							<i class="fa-solid fa-floppy-disk"></i> <?php esc_html_e( 'Save Representative Profile', 'tpd-tool' ); ?>
						</button>
					</form>
				</div>

				<!-- Listing Plans Card: plans belong to each brand listing, not to the supplier account -->
				<?php
				$lp_listings = array();
				foreach ( (array) $my_listings as $lp_l ) {
					if ( class_exists( 'TPD_Tool_Profile_Editor' ) && TPD_Tool_Profile_Editor::is_user_listing_admin( $lp_l->ID, $current_user_id ) ) {
						$lp_listings[] = $lp_l;
					}
				}
				$lp_paid_plans = array();
				foreach ( $all_plans as $p_slug => $p_info ) {
					if ( 'basic' !== $p_slug && in_array( $p_slug, TPD_Tool_Listing_Plans::TIERS, true ) ) {
						$lp_paid_plans[ $p_slug ] = $p_info;
					}
				}
				?>
				<div class="tpd-card-box mb-4" id="tpd-listing-plans-card">
					<h3><i class="fa-solid fa-crown text-gold"></i> <?php esc_html_e( 'Listing Plans & Billing', 'tpd-tool' ); ?></h3>
					<p class="text-muted" style="margin:4px 0 12px; font-size:13px;">
						<?php esc_html_e( 'Your supplier account is free. Each brand listing has its own plan, so you can upgrade one listing to Premium and keep the others on Basic. Plans renew manually: we email you 7 days before a plan ends.', 'tpd-tool' ); ?>
					</p>
					<?php if ( empty( $lp_listings ) ) : ?>
						<div style="padding:14px 16px; background:#f3f4ee; border:1px dashed #d6d1c7; border-radius:10px; font-size:13px; color:#4b5563;">
							<?php esc_html_e( 'Create or claim a listing first (My Partner Listings). Only Listing Admins can upgrade a listing.', 'tpd-tool' ); ?>
						</div>
					<?php else : ?>
						<form id="tpd-listing-plan-form" class="mt-3">
							<div class="tpd-form-group" style="max-width:420px;">
								<label><?php esc_html_e( 'Listing', 'tpd-tool' ); ?></label>
								<select name="listing_id" class="tpd-select">
									<?php foreach ( $lp_listings as $lp_l ) :
										$lp_tier = TPD_Tool_Tiers::get_listing_tier( $lp_l->ID );
										$lp_exp  = TPD_Tool_Listing_Plans::expires( $lp_l->ID );
									?>
										<option value="<?php echo esc_attr( $lp_l->ID ); ?>" data-tier="<?php echo esc_attr( $lp_tier ); ?>" data-expires="<?php echo esc_attr( $lp_exp ? date_i18n( 'M j, Y', strtotime( $lp_exp ) ) : '' ); ?>" <?php selected( $lp_l->ID, $supplier_post_id ); ?>>
											<?php echo esc_html( $lp_l->post_title . ' — ' . ucfirst( $lp_tier ) ); ?>
										</option>
									<?php endforeach; ?>
								</select>
								<div class="tpd-lp-current" style="font-size:12.5px; color:#4b5563; margin-top:6px;"></div>
							</div>
							<div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap:14px; margin:14px 0 16px;">
								<?php foreach ( $lp_paid_plans as $p_slug => $p_info ) :
									$m_price = (float) $p_info['monthly_price'];
									$y_price = (float) $p_info['yearly_price'];
								?>
									<label class="tpd-tier-option" data-tier="<?php echo esc_attr( $p_slug ); ?>" data-monthly="<?php echo esc_attr( $m_price ); ?>" data-yearly="<?php echo esc_attr( $y_price ); ?>" data-name="<?php echo esc_attr( $p_info['name'] ); ?>" style="border:2px solid #e7e3db; border-radius:12px; padding:16px; cursor:pointer; background:#fff;">
										<input type="radio" name="plan_slug" value="<?php echo esc_attr( $p_slug ); ?>">
										<div>
											<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
												<span class="tpd-to-tag"><?php echo esc_html( $p_info['badge'] ); ?></span>
												<span class="tpd-lp-badge" style="font-size:11px; font-weight:700; padding:2px 8px; border-radius:6px;"></span>
											</div>
											<h4 style="margin:4px 0;"><?php echo esc_html( $p_info['name'] ); ?></h4>
											<strong><?php echo esc_html( '$' . number_format( $m_price, 2 ) . '/mo ($' . number_format( $y_price, 0 ) . '/yr)' ); ?></strong>
										</div>
									</label>
								<?php endforeach; ?>
							</div>
							<div style="display:flex; gap:12px; align-items:center; flex-wrap:wrap;">
								<select name="billing_type" class="tpd-select" style="max-width:200px;">
									<option value="Month"><?php esc_html_e( 'Monthly (1 month)', 'tpd-tool' ); ?></option>
									<option value="Year"><?php esc_html_e( 'Annual (1 year)', 'tpd-tool' ); ?></option>
								</select>
								<select name="gateway" class="tpd-select" style="max-width:220px;">
									<option value="Stripe"><?php esc_html_e( 'Credit Card (Stripe)', 'tpd-tool' ); ?></option>
									<option value="PayPal"><?php esc_html_e( 'PayPal Checkout', 'tpd-tool' ); ?></option>
								</select>
								<button type="submit" class="tpd-btn tpd-btn-darkblue" id="tpd-btn-listing-plan" disabled style="opacity:0.75; cursor:not-allowed;">
									<i class="fa-solid fa-crown"></i> <?php esc_html_e( 'Choose a plan', 'tpd-tool' ); ?>
								</button>
							</div>
						</form>
					<?php endif; ?>
				</div>

				<!-- Password & Account Security -->
				<div class="tpd-card-box mb-4">
					<h3><i class="fa-solid fa-lock text-blue"></i> <?php esc_html_e( 'Password & Account Security', 'tpd-tool' ); ?></h3>
					<p class="text-muted" style="margin:4px 0 16px; font-size:13px;"><?php esc_html_e( 'To change your password, please confirm your current password for security verification.', 'tpd-tool' ); ?></p>
					<form id="tpd-user-password-form" class="mt-3">
						<input type="hidden" name="action" value="tpd_user_update_account_security">
						<input type="hidden" name="portal_scope" value="supplier">
						<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'tpd_nonce' ) ); ?>">
						<div class="tpd-form-grid-3">
							<div class="tpd-form-group">
								<label><?php esc_html_e( 'Current Password *', 'tpd-tool' ); ?></label>
								<input type="password" name="current_password" required placeholder="<?php esc_attr_e( 'Enter current password', 'tpd-tool' ); ?>" class="tpd-input" autocomplete="current-password">
							</div>
							<div class="tpd-form-group">
								<label><?php esc_html_e( 'New Password *', 'tpd-tool' ); ?></label>
								<input type="password" name="new_password" required minlength="8" placeholder="<?php esc_attr_e( 'Minimum 8 characters', 'tpd-tool' ); ?>" class="tpd-input" autocomplete="new-password">
							</div>
							<div class="tpd-form-group">
								<label><?php esc_html_e( 'Confirm New Password *', 'tpd-tool' ); ?></label>
								<input type="password" name="confirm_password" required minlength="8" placeholder="<?php esc_attr_e( 'Confirm new password', 'tpd-tool' ); ?>" class="tpd-input" autocomplete="new-password">
							</div>
						</div>
						<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-top:16px;">
							<button type="submit" class="tpd-btn tpd-btn-darkblue">
								<i class="fa-solid fa-key"></i> <?php esc_html_e( 'Update Password', 'tpd-tool' ); ?>
							</button>
							<span style="font-size:12.5px; color:#6b7280;">
								<i class="fa-regular fa-circle-question"></i> <?php esc_html_e( 'Forgot your current password?', 'tpd-tool' ); ?>
								<a href="<?php echo esc_url( wp_login_url() ); ?>" target="_blank" style="color:#236a7f; text-decoration:underline; font-weight:600; margin-left:4px;"><?php esc_html_e( 'Reset via email recovery', 'tpd-tool' ); ?></a>
							</span>
						</div>
					</form>
				</div>

				<!-- Self-Service Account Deletion (Password + Confirmation Required) -->
				<div class="tpd-card-box" style="border:1px solid #fecaca; background:#fef2f2;">
					<h3 style="color:#991b1b; margin:0 0 8px;"><i class="fa-solid fa-triangle-exclamation"></i> <?php esc_html_e( 'Delete Supplier Account', 'tpd-tool' ); ?></h3>
					<p style="color:#7f1d1d; font-size:13px; margin:0 0 14px;">
						<?php esc_html_e( 'Permanently delete your Supplier user account and owned listings. This action cannot be undone.', 'tpd-tool' ); ?>
					</p>
					<form id="tpd-delete-own-account-form" style="max-width:440px;">
						<input type="hidden" name="action" value="tpd_delete_own_account">
						<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'tpd_nonce' ) ); ?>">
						<div class="tpd-form-group mb-2">
							<label style="font-size:12.5px; color:#7f1d1d; font-weight:700;"><?php esc_html_e( 'Current Password *', 'tpd-tool' ); ?></label>
							<input type="password" name="current_password" required placeholder="<?php esc_attr_e( 'Enter current password to confirm', 'tpd-tool' ); ?>" class="tpd-input" autocomplete="current-password">
						</div>
						<label style="display:flex; align-items:flex-start; gap:8px; font-size:12.5px; color:#7f1d1d; font-weight:600; margin-bottom:12px; cursor:pointer;">
							<input type="checkbox" name="confirm_delete" value="1" required style="margin-top:2px;">
							<span><?php esc_html_e( 'I understand this permanently deletes my Supplier account.', 'tpd-tool' ); ?></span>
						</label>
						<div id="tpd-delete-account-status" class="tpd-reg-status" style="display:none; margin-bottom:10px;"></div>
						<button type="submit" class="tpd-btn tpd-btn-sm" style="background:#dc2626; color:#fff; border:none; padding:10px 18px; border-radius:8px; font-weight:700; cursor:pointer;">
							<i class="fa-solid fa-trash-can"></i> <?php esc_html_e( 'Permanently Delete My Account', 'tpd-tool' ); ?>
						</button>
					</form>
				</div>
			</div>

			<!-- VIEW 6: TARC PARTNERSHIP -->
			<div id="tpd-supp-partnership" class="tpd-tab-panel">
				<div class="tpd-card-box mb-4" style="background:linear-gradient(135deg, #1e5d6f 0%, #111827 60%, #15414f 100%); color:#ffffff; padding:30px; border-radius:14px;">
					<span style="background:rgba(240, 209, 189,0.2); border:1px solid #c98a62; color:#f0d1bd; padding:4px 12px; border-radius:999px; font-size:11.5px; font-weight:800; letter-spacing:0.06em;">
						<i class="fa-solid fa-star"></i> <?php esc_html_e( 'TARC TRADE MARKETING & CO-OP PROGRAMS', 'tpd-tool' ); ?>
					</span>
					<h3 style="margin:12px 0 8px; font-size:24px; font-weight:800; color:#ffffff;"><?php esc_html_e( 'Amplify Your Brand Across the TARC Advisor Network', 'tpd-tool' ); ?></h3>
					<p style="margin:0; font-size:14px; color:#d6d1c7; max-width:740px; line-height:1.55;">
						<?php esc_html_e( 'Put your brand, vessels, properties, and commission incentives directly in front of high-producing Travel Advisors through featured directory placements, live webinars, and newsletter takeovers.', 'tpd-tool' ); ?>
					</p>
				</div>

				<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(290px, 1fr)); gap:20px;">
					<!-- Package 1 -->
					<div class="tpd-card-box" style="display:flex; flex-direction:column; justify-content:space-between; border-top:4px solid #236a7f;">
						<div>
							<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
								<span style="background:#eef4f6; color:#1e5d6f; font-size:11.5px; font-weight:700; padding:4px 10px; border-radius:6px;">DIRECTORY SPOTLIGHT</span>
								<strong style="color:#1e5d6f; font-size:16px;">$295 / mo</strong>
							</div>
							<h4 style="margin:0 0 8px; font-size:17px; color:#1e5d6f;"><?php esc_html_e( 'Featured Partner Directory Placement', 'tpd-tool' ); ?></h4>
							<p style="font-size:13px; color:#4b5563; line-height:1.5; margin:0 0 14px;">
								<?php esc_html_e( 'Pin your Supplier Showcase to the top of Advisor search results with a Gold Verified Partner badge and priority Virtual Office visibility.', 'tpd-tool' ); ?>
							</p>
							<ul style="list-style:none; padding:0; margin:0 0 18px; font-size:12.5px; color:#2d3748; display:flex; flex-direction:column; gap:6px;">
								<li><i class="fa-solid fa-check text-green"></i> Top-row placement in Advisor Directory Search</li>
								<li><i class="fa-solid fa-check text-green"></i> Featured card on Advisor Portal Home Dashboard</li>
								<li><i class="fa-solid fa-check text-green"></i> Monthly impression & click-through analytics</li>
							</ul>
						</div>
						<button type="button" class="tpd-btn tpd-btn-darkblue tpd-btn-block tpd-btn-request-partnership" data-package="Featured Partner Directory Placement">
							<i class="fa-solid fa-paper-plane"></i> <?php esc_html_e( 'Request Spotlight Slot', 'tpd-tool' ); ?>
						</button>
					</div>

					<!-- Package 2 -->
					<div class="tpd-card-box" style="display:flex; flex-direction:column; justify-content:space-between; border-top:4px solid #236a7f;">
						<div>
							<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
								<span style="background:#e8f0f3; color:#1e5d6f; font-size:11.5px; font-weight:700; padding:4px 10px; border-radius:6px;">LIVE EDUCATION</span>
								<strong style="color:#1e5d6f; font-size:16px;">$450 / session</strong>
							</div>
							<h4 style="margin:0 0 8px; font-size:17px; color:#1e5d6f;"><?php esc_html_e( 'Dedicated Advisor Masterclass Webinar', 'tpd-tool' ); ?></h4>
							<p style="font-size:13px; color:#4b5563; line-height:1.5; margin:0 0 14px;">
								<?php esc_html_e( 'Host a 45-minute live interactive training webinar with TARC Travel Advisors, including full registration list and on-demand replay hosting.', 'tpd-tool' ); ?>
							</p>
							<ul style="list-style:none; padding:0; margin:0 0 18px; font-size:12.5px; color:#2d3748; display:flex; flex-direction:column; gap:6px;">
								<li><i class="fa-solid fa-check text-green"></i> Dedicated email invitation to all TARC Advisors</li>
								<li><i class="fa-solid fa-check text-green"></i> Featured on Advisor Upcoming Events calendar</li>
								<li><i class="fa-solid fa-check text-green"></i> Full attendee lead report & recording archive</li>
							</ul>
						</div>
						<button type="button" class="tpd-btn tpd-btn-darkblue tpd-btn-block tpd-btn-request-partnership" data-package="Dedicated Advisor Masterclass Webinar">
							<i class="fa-solid fa-paper-plane"></i> <?php esc_html_e( 'Book Webinar Date', 'tpd-tool' ); ?>
						</button>
					</div>

					<!-- Package 3 -->
					<div class="tpd-card-box" style="display:flex; flex-direction:column; justify-content:space-between; border-top:4px solid #c98a62;">
						<div>
							<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
								<span style="background:#f6e3d6; color:#9a5b3a; font-size:11.5px; font-weight:700; padding:4px 10px; border-radius:6px;">EMAIL MARKETING</span>
								<strong style="color:#1e5d6f; font-size:16px;">$350 / issue</strong>
							</div>
							<h4 style="margin:0 0 8px; font-size:17px; color:#1e5d6f;"><?php esc_html_e( 'TARC Advisor Newsletter Takeover', 'tpd-tool' ); ?></h4>
							<p style="font-size:13px; color:#4b5563; line-height:1.5; margin:0 0 14px;">
								<?php esc_html_e( 'Showcase your latest advisor booking incentives, FAM trips, or new itinerary launches in the weekly TARC Advisor Dispatch.', 'tpd-tool' ); ?>
							</p>
							<ul style="list-style:none; padding:0; margin:0 0 18px; font-size:12.5px; color:#2d3748; display:flex; flex-direction:column; gap:6px;">
								<li><i class="fa-solid fa-check text-green"></i> Hero banner + 200-word editorial spotlight</li>
								<li><i class="fa-solid fa-check text-green"></i> Direct link to your booking portal & brochure PDF</li>
								<li><i class="fa-solid fa-check text-green"></i> Synchronized post in TARC News feed</li>
							</ul>
						</div>
						<button type="button" class="tpd-btn tpd-btn-darkblue tpd-btn-block tpd-btn-request-partnership" data-package="TARC Advisor Newsletter Takeover">
							<i class="fa-solid fa-paper-plane"></i> <?php esc_html_e( 'Reserve Newsletter Issue', 'tpd-tool' ); ?>
						</button>
					</div>
				</div>
			</div>

			<!-- VIEW 7: HELP & SUPPORT -->
			<div id="tpd-supp-help" class="tpd-tab-panel">
				<div class="tpd-form-grid-2" style="align-items:start; gap:24px;">
					<!-- Left Column: FAQs -->
					<div class="tpd-card-box">
						<h3 style="margin:0 0 8px;"><i class="fa-regular fa-circle-question text-blue"></i> <?php esc_html_e( 'Supplier Partner FAQs', 'tpd-tool' ); ?></h3>
						<p class="text-muted" style="margin:0 0 18px; font-size:13px;"><?php esc_html_e( 'Answers to common questions about managing your Supplier Showcase, Virtual Office team, and Advisor leads.', 'tpd-tool' ); ?></p>
						<div style="display:flex; flex-direction:column; gap:14px;">
							<?php foreach ( $faqs as $faq ) : ?>
								<div style="border:1px solid #e7e3db; border-radius:10px; padding:16px; background:#f3f4ee;">
									<h4 style="margin:0 0 6px; font-size:14.5px; color:#1e5d6f;"><i class="fa-solid fa-circle-info" style="color:#236a7f; margin-right:6px;"></i><?php echo esc_html( $faq['q'] ); ?></h4>
									<p style="margin:0; font-size:13px; color:#4b5563; line-height:1.55;"><?php echo esc_html( $faq['a'] ); ?></p>
								</div>
							<?php endforeach; ?>
						</div>
					</div>

					<!-- Right Column: Direct Partner Support Form -->
					<div class="tpd-card-box">
						<h3 style="margin:0 0 8px;"><i class="fa-solid fa-headset text-gold"></i> <?php esc_html_e( 'Contact TARC Partner Success Team', 'tpd-tool' ); ?></h3>
						<p class="text-muted" style="margin:0 0 18px; font-size:13px;">
							<?php esc_html_e( 'Need assistance with your brand showcase, custom fields, billing tier, or claiming an existing listing? Send a priority message to our Partner Concierge.', 'tpd-tool' ); ?>
						</p>

						<form id="tpd-supplier-support-ticket-form">
							<div class="tpd-form-group mb-3">
								<label><?php esc_html_e( 'Subject / Inquiry Category *', 'tpd-tool' ); ?></label>
								<select class="tpd-select" required>
									<option value="Showcase & Listing Assistance"><?php esc_html_e( 'Showcase & Listing Optimization', 'tpd-tool' ); ?></option>
									<option value="Claiming an Existing Brand Listing"><?php esc_html_e( 'Claiming an Existing Brand Listing', 'tpd-tool' ); ?></option>
									<option value="Membership Plan & Billing"><?php esc_html_e( 'Membership Plan & Billing', 'tpd-tool' ); ?></option>
									<option value="Co-Op Marketing & Webinars"><?php esc_html_e( 'Co-Op Marketing & Webinars', 'tpd-tool' ); ?></option>
									<option value="Technical Support"><?php esc_html_e( 'Technical Support', 'tpd-tool' ); ?></option>
								</select>
							</div>
							<div class="tpd-form-group mb-3">
								<label><?php esc_html_e( 'How can our team help you? *', 'tpd-tool' ); ?></label>
								<textarea rows="5" class="tpd-textarea" required placeholder="<?php esc_attr_e( 'Describe your question or request...', 'tpd-tool' ); ?>"></textarea>
							</div>
							<button type="submit" class="tpd-btn tpd-btn-darkblue tpd-btn-block">
								<i class="fa-solid fa-paper-plane"></i> <?php esc_html_e( 'Submit Priority Partner Request', 'tpd-tool' ); ?>
							</button>
						</form>

						<div style="margin-top:20px; padding-top:16px; border-top:1px solid #e7e3db; display:flex; justify-content:space-between; font-size:12.5px; color:#6b7280;">
							<span><i class="fa-regular fa-envelope"></i> partners@travelpartnerdirectory.com</span>
							<span><i class="fa-regular fa-clock"></i> Mon–Fri · 9am–6pm EST</span>
						</div>
					</div>
				</div>
			</div>

			<!-- VIEW 8: RESOURCES & ACADEMY -->
			<div id="tpd-supp-resources" class="tpd-tab-panel">
				<?php include TPD_TOOL_DIR . 'templates/shared/resources-hub.php'; ?>
			</div>
		</main>
	</div>
</div>

<!-- Self-Contained Tab & Sub-Tab Fallback Controller (immune to stale browser JS caches) -->
<script>
(function() {
	function activateSupplierTab(rawView, subTabId) {
		if (!rawView) return;
		var clean = String(rawView).replace(/^#/, '');
		var stripped = clean.replace(/^(tpd-view-|tpd-supp-|tpd-|supp-|view-)/, '');
		var candidates = [
			clean,
			'tpd-' + clean,
			'tpd-supp-' + stripped,
			'tpd-view-' + stripped,
			'tpd-supp-' + clean
		];
		var targetEl = null;
		for (var i = 0; i < candidates.length; i++) {
			var el = document.getElementById(candidates[i]);
			if (el && el.classList.contains('tpd-tab-panel')) {
				targetEl = el;
				break;
			}
		}
		if (!targetEl) return;

		// Hide all tab panels and show targetEl
		var panels = document.querySelectorAll('.tpd-tab-panel');
		for (var j = 0; j < panels.length; j++) {
			panels[j].classList.remove('active');
			panels[j].style.display = 'none';
		}
		targetEl.classList.add('active');
		targetEl.style.display = 'block';

		// Update active sidebar item
		var navItems = document.querySelectorAll('.tpd-sb-nav-list .tpd-nav-item');
		for (var k = 0; k < navItems.length; k++) {
			navItems[k].classList.remove('active');
		}
		var resolvedId = targetEl.getAttribute('id');
		var navLink = document.querySelector(
			'.tpd-sb-nav-list .tpd-tab-link[href="#' + resolvedId + '"], ' +
			'.tpd-sb-nav-list .tpd-tab-link[data-view="' + clean + '"], ' +
			'.tpd-sb-nav-list .tpd-tab-link[data-view="supp-' + stripped + '"]'
		);
		if (navLink) {
			var parentLi = navLink.closest('.tpd-nav-item');
			if (parentLi) parentLi.classList.add('active');
		}

		if (subTabId) {
			var subBtn = document.querySelector('.tpd-tab-btn[data-target="' + subTabId + '"]');
			if (subBtn) subBtn.click();
		}
	}

	document.addEventListener('click', function(e) {
		var link = e.target.closest('.tpd-tab-link');
		if (link) {
			var view = link.getAttribute('data-view') || link.getAttribute('href');
			var subtab = link.getAttribute('data-subtab') || '';
			if (view) {
				e.preventDefault();
				activateSupplierTab(view, subtab);
			}
		}
	});
})();
</script>

<?php include TPD_TOOL_DIR . 'templates/shared/checkout-modal.php'; ?>

<?php wp_footer(); ?>
</body>
</html>

