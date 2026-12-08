<?php
/**
 * Travel Partner Directory by TARC - Advisor Dashboard
 * Dynamically connected to WP User Meta, travel_advisor CPT, supplier_listing CPT,
 * ACF Field Groups, and Super Admin Settings.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

TPD_Tool_Roles::enforce_portal_access( 'advisor' );
$current_user_id = get_current_user_id();

$user       = get_userdata( $current_user_id );
$user_tier  = tpd_get_user_tier( $current_user_id );
$plan_info  = class_exists( 'TPD_Tool_Settings' ) ? TPD_Tool_Settings::get_plan( $user_tier ) : array( 'name' => ucfirst( $user_tier ), 'max_specialties' => 5 );
$first_name = ( $user && $user->first_name ) ? $user->first_name : ( $user ? $user->display_name : 'Advisor' );
$last_name  = ( $user && $user->last_name ) ? $user->last_name : '';
$full_name  = ( $user && $user->display_name ) ? $user->display_name : trim( $first_name . ' ' . $last_name );

// Paired travel_advisor CPT post ID
$advisor_post_id = 0;
$query_adv = get_posts( array(
	'post_type'      => 'travel_advisor',
	'posts_per_page' => 1,
	'post_status'    => array( 'publish', 'draft' ),
	'meta_key'       => 'tpd_assigned_user',
	'meta_value'     => $current_user_id,
	'fields'         => 'ids',
) );
if ( empty( $query_adv ) ) {
	$query_adv = get_posts( array(
		'post_type'      => 'travel_advisor',
		'posts_per_page' => 1,
		'post_status'    => array( 'publish', 'draft' ),
		'author'         => $current_user_id,
		'fields'         => 'ids',
	) );
	if ( ! empty( $query_adv ) ) {
		update_post_meta( (int) $query_adv[0], 'tpd_assigned_user', $current_user_id );
	}
}
if ( ! empty( $query_adv ) ) {
	$advisor_post_id = (int) $query_adv[0];
}

// Pull real profile & agency metadata (checking both post_meta and user_meta)
$agency_name    = ( $advisor_post_id ? get_post_meta( $advisor_post_id, 'tpd_agency_name', true ) : '' ) ?: get_user_meta( $current_user_id, 'tpd_agency_name', true );
$agency_address = ( $advisor_post_id ? get_post_meta( $advisor_post_id, 'tpd_agency_address', true ) : '' ) ?: get_user_meta( $current_user_id, 'tpd_agency_address', true );
$phone          = ( $advisor_post_id ? get_post_meta( $advisor_post_id, 'tpd_phone', true ) : '' ) ?: get_user_meta( $current_user_id, 'tpd_phone', true );
$location       = ( $advisor_post_id ? get_post_meta( $advisor_post_id, 'tpd_location', true ) : '' ) ?: get_user_meta( $current_user_id, 'tpd_location', true );
$website        = ( $advisor_post_id ? get_post_meta( $advisor_post_id, 'tpd_website', true ) : '' ) ?: get_user_meta( $current_user_id, 'tpd_website', true );
$consortia      = ( $advisor_post_id ? get_post_meta( $advisor_post_id, 'tpd_consortia', true ) : '' ) ?: get_user_meta( $current_user_id, 'tpd_consortia', true );
$host_agency    = ( $advisor_post_id ? get_post_meta( $advisor_post_id, 'tpd_host_agency', true ) : '' ) ?: get_user_meta( $current_user_id, 'tpd_host_agency', true );
$clia_num       = ( $advisor_post_id ? get_post_meta( $advisor_post_id, 'tpd_clia_number', true ) : '' ) ?: get_user_meta( $current_user_id, 'tpd_clia_num', true );
$iata_num       = ( $advisor_post_id ? get_post_meta( $advisor_post_id, 'tpd_iata_number', true ) : '' ) ?: get_user_meta( $current_user_id, 'tpd_iata_num', true );
$arc_num        = ( $advisor_post_id ? get_post_meta( $advisor_post_id, 'tpd_arc_number', true ) : '' ) ?: get_user_meta( $current_user_id, 'tpd_arc_num', true );
$true_num       = ( $advisor_post_id ? get_post_meta( $advisor_post_id, 'tpd_true_number', true ) : '' ) ?: get_user_meta( $current_user_id, 'tpd_true_num', true );
$headshot_url   = get_user_meta( $current_user_id, 'tpd_headshot_url', true ) ?: ( $advisor_post_id ? get_post_meta( $advisor_post_id, 'tpd_headshot_url', true ) : '' );
$logo_url       = get_user_meta( $current_user_id, 'tpd_logo_url', true ) ?: ( $advisor_post_id ? get_post_meta( $advisor_post_id, 'tpd_logo_url', true ) : '' );
$banner_url     = get_user_meta( $current_user_id, 'tpd_banner_url', true ) ?: ( $advisor_post_id ? get_post_meta( $advisor_post_id, 'tpd_banner_url', true ) : '' );
$bio_content    = $advisor_post_id ? get_post_field( 'post_content', $advisor_post_id ) : '';
$gallery_images = class_exists( 'TPD_Tool_Profile_Editor' ) ? TPD_Tool_Profile_Editor::get_user_gallery( $current_user_id, $advisor_post_id ) : array();

$avatar_src = $headshot_url ?: 'https://ui-avatars.com/api/?name=' . rawurlencode( $full_name ) . '&background=236a7f&color=fff&size=128';

$metrics            = TPD_Tool_Analytics::get_advisor_metrics( $advisor_post_id, $current_user_id );
$saved_supplier_ids = TPD_Tool_Favorites::get_saved_supplier_ids( $current_user_id );
$events             = TPD_Tool_Events::get_upcoming_events( 4 );
$ads_cfg            = class_exists( 'TPD_Tool_Settings' ) ? TPD_Tool_Settings::get_ad_banners() : array();
$all_plans          = class_exists( 'TPD_Tool_Settings' ) ? TPD_Tool_Settings::get_plans( 'advisor' ) : array();
$faqs               = class_exists( 'TPD_Tool_Settings' ) ? TPD_Tool_Settings::get_faqs() : array();
$form_cfg           = class_exists( 'TPD_Tool_Settings' ) ? TPD_Tool_Settings::get_form_config() : array();

// Fetch Real Supplier Listings from CPT
$supplier_posts = get_posts( array(
	'post_type'      => 'supplier_listing',
	'posts_per_page' => -1,
	'post_status'    => 'publish',
	'orderby'        => 'title',
	'order'          => 'ASC',
) );

// Fetch Real News / Blogs from supplier_blog CPT
$news_posts = get_posts( array(
	'post_type'      => 'supplier_blog',
	'posts_per_page' => 6,
	'post_status'    => 'publish',
) );
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?php esc_html_e( 'Advisor Dashboard | Travel Partner Directory by TARC', 'tpd-tool' ); ?></title>
	<?php wp_head(); ?>
</head>
<body class="tpd-app-body tpd-theme-dark-sidebar">

<div class="tpd-portal-shell">
	<!-- 1. LEFT SIDEBAR (Dark Navy #1e5d6f) -->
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
					<a href="#tpd-view-overview" class="tpd-tab-link" data-view="overview">
						<i class="fa-solid fa-house"></i>
						<span><?php esc_html_e( 'Dashboard', 'tpd-tool' ); ?></span>
					</a>
				</li>
				<li class="tpd-nav-item">
					<a href="#tpd-view-profile" class="tpd-tab-link" data-view="profile">
						<i class="fa-regular fa-id-card"></i>
						<span><?php esc_html_e( 'My Profile', 'tpd-tool' ); ?></span>
					</a>
				</li>
				<li class="tpd-nav-item">
					<a href="#tpd-view-suppliers" class="tpd-tab-link" data-view="suppliers">
						<i class="fa-solid fa-magnifying-glass"></i>
						<span><?php esc_html_e( 'Search Suppliers', 'tpd-tool' ); ?></span>
					</a>
				</li>
				<li class="tpd-nav-item">
					<a href="#tpd-view-saved" class="tpd-tab-link" data-view="saved">
						<i class="fa-regular fa-bookmark"></i>
						<span><?php esc_html_e( 'Saved Suppliers', 'tpd-tool' ); ?></span>
					</a>
				</li>
				<li class="tpd-nav-item">
					<a href="#tpd-view-inquiries" class="tpd-tab-link" data-view="inquiries">
						<i class="fa-solid fa-inbox"></i>
						<span><?php esc_html_e( 'Client Inquiries', 'tpd-tool' ); ?></span>
					</a>
				</li>
				<li class="tpd-nav-item">
					<a href="#tpd-view-conversations" class="tpd-tab-link" data-view="conversations">
						<i class="fa-regular fa-comments"></i>
						<span><?php esc_html_e( 'Chat & Messages', 'tpd-tool' ); ?></span>
					</a>
				</li>
				<li class="tpd-nav-item">
					<a href="#tpd-view-meetings" class="tpd-tab-link" data-view="meetings">
						<i class="fa-regular fa-calendar"></i>
						<span><?php esc_html_e( 'Meeting Requests', 'tpd-tool' ); ?></span>
					</a>
				</li>
				<li class="tpd-nav-item">
					<a href="#tpd-view-resources" class="tpd-tab-link" data-view="resources">
						<i class="fa-solid fa-book-open"></i>
						<span><?php esc_html_e( 'Resources & Tools', 'tpd-tool' ); ?></span>
					</a>
				</li>
				<li class="tpd-nav-item">
					<a href="#tpd-view-expo" class="tpd-tab-link" data-view="expo">
						<i class="fa-solid fa-globe"></i>
						<span><?php esc_html_e( 'TARC Expo', 'tpd-tool' ); ?></span>
						<small class="tpd-badge-tag" style="background:#f6e3d6; color:#9a5b3a; font-size:9.5px; padding:2px 6px; border-radius:4px; margin-left:auto;">Soon</small>
					</a>
				</li>
				<li class="tpd-nav-item">
					<a href="#tpd-view-comparison" class="tpd-tab-link" data-view="comparison">
						<i class="fa-solid fa-ship"></i>
						<span><?php esc_html_e( 'Cruise Comparison', 'tpd-tool' ); ?></span>
						<small class="tpd-badge-tag" style="background:#f6e3d6; color:#9a5b3a; font-size:9.5px; padding:2px 6px; border-radius:4px; margin-left:auto;">Soon</small>
					</a>
				</li>
				<li class="tpd-nav-item">
					<a href="#tpd-view-connect" class="tpd-tab-link" data-view="connect">
						<i class="fa-solid fa-users-rays"></i>
						<span><?php esc_html_e( 'The TARC Connect', 'tpd-tool' ); ?></span>
						<small class="tpd-badge-tag" style="background:#f6e3d6; color:#9a5b3a; font-size:9.5px; padding:2px 6px; border-radius:4px; margin-left:auto;">Soon</small>
					</a>
				</li>
				<li class="tpd-nav-item">
					<a href="#tpd-view-events" class="tpd-tab-link" data-view="events">
						<i class="fa-regular fa-calendar-check"></i>
						<span><?php esc_html_e( 'Events & Webinars', 'tpd-tool' ); ?></span>
					</a>
				</li>
				<li class="tpd-nav-item">
					<a href="#tpd-view-news" class="tpd-tab-link" data-view="news">
						<i class="fa-solid fa-bullhorn"></i>
						<span><?php esc_html_e( 'TARC News', 'tpd-tool' ); ?></span>
					</a>
				</li>
				<li class="tpd-nav-item">
					<a href="#tpd-view-settings" class="tpd-tab-link" data-view="settings">
						<i class="fa-solid fa-crown"></i>
						<span><?php esc_html_e( 'Plans & Settings', 'tpd-tool' ); ?></span>
					</a>
				</li>
				<li class="tpd-nav-item">
					<a href="#tpd-view-help" class="tpd-tab-link" data-view="help">
						<i class="fa-regular fa-circle-question"></i>
						<span><?php esc_html_e( 'Help & Support', 'tpd-tool' ); ?></span>
					</a>
				</li>
			</ul>

			<!-- Dynamic Left Navigation Tall Ad (Directly Under Help & Support) -->
			<?php
			$left_sidebar_ads = TPD_Tool_Settings::get_left_sidebar_ads();
			$active_tall_ad   = null;
			foreach ( (array) $left_sidebar_ads as $lad ) {
				if ( ! empty( $lad['image_url'] ) && ( ! isset( $lad['status'] ) || 'inactive' !== $lad['status'] ) ) {
					$active_tall_ad = $lad;
					break;
				}
			}
			if ( $active_tall_ad ) :
				$lad_link   = ! empty( $active_tall_ad['link_url'] ) ? $active_tall_ad['link_url'] : '#tpd-view-suppliers';
				$lad_target = ( ! empty( $active_tall_ad['target'] ) && '_blank' === $active_tall_ad['target'] ) || ( strpos( $lad_link, 'http' ) === 0 ) ? '_blank' : '_self';
				$lad_alt    = ! empty( $active_tall_ad['alt_text'] ) ? $active_tall_ad['alt_text'] : 'Partner Sponsor';
			?>
				<div class="tpd-sb-ads-container">
					<div class="tpd-sb-ad-card is-tall">
						<a href="<?php echo esc_url( $lad_link ); ?>" target="<?php echo esc_attr( $lad_target ); ?>" rel="noopener noreferrer" title="<?php echo esc_attr( $lad_alt ); ?>">
							<img src="<?php echo esc_url( $active_tall_ad['image_url'] ); ?>" alt="<?php echo esc_attr( $lad_alt ); ?>" class="tpd-sb-ad-img">
						</a>
					</div>
				</div>
			<?php endif; ?>
		</nav>

		<div class="tpd-sb-footer-card" style="background-image: url('https://images.unsplash.com/photo-1533105079780-92b9be482077?w=400&auto=format&fit=crop&q=80');">
			<div class="tpd-sbfc-overlay">
				<p class="tpd-sbfc-quote"><em>Stronger Partnerships.<br>More Bookings.</em></p>
			</div>
		</div>
	</aside>

	<!-- 2. MAIN CONTENT AREA -->
	<div class="tpd-portal-body">
		<!-- Top Navigation Header -->
		<header class="tpd-portal-topbar">
			<!-- TARC News Ticker (Replaces old search bar) -->
			<div class="tpd-topbar-news-ticker" style="display:flex; align-items:center; gap:10px; background:#eeece4; padding:6px 14px; border-radius:999px; max-width:440px; overflow:hidden;">
				<span class="tpd-news-ticker-badge" style="background:#1e5d6f; color:#c98a62; font-size:10px; font-weight:800; padding:3px 8px; border-radius:999px; letter-spacing:0.06em; flex-shrink:0;">
					<i class="fa-solid fa-bullhorn"></i> <?php esc_html_e( 'TARC NEWS', 'tpd-tool' ); ?>
				</span>
				<a href="#tpd-view-news" class="tpd-news-ticker-link tpd-tab-link" data-view="news" style="font-size:12.5px; font-weight:600; color:#2d3748; text-decoration:none; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
					<?php echo ! empty( $news_posts ) ? esc_html( wp_trim_words( $news_posts[0]->post_title, 9 ) ) : esc_html__( 'New Luxury River & Ocean Partner Portals Now Live on TPD', 'tpd-tool' ); ?> &rarr;
				</a>
			</div>

			<!-- Top Menu Quick Navigation Buttons -->
			<div class="tpd-topbar-nav-shortcuts" style="display:flex; align-items:center; gap:8px;">
				<a href="#tpd-view-resources" class="tpd-btn tpd-btn-xs tpd-btn-outline tpd-tab-link" data-view="resources" style="text-decoration:none; font-weight:700;">
					<i class="fa-solid fa-book-open text-blue"></i> <?php esc_html_e( 'Resource Center', 'tpd-tool' ); ?>
				</a>
				<a href="#tpd-view-suppliers" class="tpd-btn tpd-btn-xs tpd-btn-outline tpd-tab-link" data-view="suppliers" style="text-decoration:none; font-weight:700;">
					<i class="fa-solid fa-building-circle-check text-blue"></i> <?php esc_html_e( 'Pro Directory', 'tpd-tool' ); ?>
				</a>
				<a href="#tpd-view-news" class="tpd-btn tpd-btn-xs tpd-btn-outline tpd-tab-link" data-view="news" style="text-decoration:none; font-weight:700;">
					<i class="fa-solid fa-newspaper text-gold"></i> <?php esc_html_e( 'Partner Blogs', 'tpd-tool' ); ?>
				</a>
			</div>

			<div class="tpd-topbar-actions">
				<?php if ( current_user_can( 'manage_options' ) ) : ?>
					<a href="<?php echo esc_url( home_url( '/tpd-admin/' ) ); ?>" class="tpd-btn tpd-btn-xs tpd-btn-outline" style="text-decoration:none;">
						<i class="fa-solid fa-shield-halved text-gold"></i> <?php esc_html_e( 'Super Admin Hub', 'tpd-tool' ); ?>
					</a>
				<?php endif; ?>

				<?php if ( TPD_Tool_Roles::is_dual_role( $current_user_id ) || current_user_can( 'manage_options' ) ) : ?>
					<a href="<?php echo esc_url( home_url( '/supplier-dashboard/' ) ); ?>" class="tpd-btn tpd-btn-xs tpd-btn-outline" style="text-decoration:none; border-color:#236a7f; color:#236a7f; font-weight:700;">
						<i class="fa-solid fa-repeat"></i> <?php esc_html_e( 'Switch to Supplier Portal', 'tpd-tool' ); ?>
					</a>
				<?php endif; ?>

				<!-- User Profile Pill -->
				<div class="tpd-user-pill-dropdown tpd-tab-link" data-view="profile" style="cursor:pointer;">
					<img src="<?php echo esc_url( $avatar_src ); ?>" alt="<?php echo esc_attr( $full_name ); ?>" class="tpd-user-avatar-sm">
					<div class="tpd-user-pill-info">
						<span class="tpd-user-name"><?php echo esc_html( $full_name ); ?></span>
						<span class="tpd-user-role-label">
							<?php echo esc_html( $agency_name ?: __( 'Travel Advisor', 'tpd-tool' ) ); ?> · <strong class="tpd-tier-tag"><?php echo esc_html( strtoupper( $user_tier ) ); ?></strong>
						</span>
					</div>
				</div>

				<a href="<?php echo esc_url( wp_logout_url( home_url( '/advisor-login/' ) ) ); ?>" class="tpd-top-icon-btn" title="<?php esc_attr_e( 'Log Out', 'tpd-tool' ); ?>" style="text-decoration:none; color:#6b7280;">
					<i class="fa-solid fa-right-from-bracket"></i>
				</a>
			</div>
		</header>

		<!-- Workspace / Main View Area -->
		<main class="tpd-workspace-content">
			<?php if ( isset( $_GET['cross_role_notice'] ) && 'supplier' === $_GET['cross_role_notice'] && ! TPD_Tool_Roles::is_supplier( $current_user_id ) ) : ?>
				<div style="background:#e8f0f3; border:1.5px solid #236a7f; border-radius:12px; padding:16px 22px; margin-bottom:22px; display:flex; align-items:center; justify-content:space-between; gap:16px; flex-wrap:wrap;">
					<div style="display:flex; align-items:center; gap:12px;">
						<i class="fa-solid fa-building-user" style="font-size:22px; color:#236a7f;"></i>
						<div>
							<strong style="color:#1e5d6f; font-size:14.5px; display:block;"><?php esc_html_e( 'Your email is currently registered as a Travel Advisor only.', 'tpd-tool' ); ?></strong>
							<span style="color:#4b5563; font-size:13px;"><?php esc_html_e( 'Would you like to also register as a Supplier Partner with the same email and access both dashboards?', 'tpd-tool' ); ?></span>
						</div>
					</div>
					<a href="<?php echo esc_url( home_url( '/supplier-registration/?cross_role=1' ) ); ?>" class="tpd-btn tpd-btn-sm tpd-btn-primary" style="text-decoration:none; background:#236a7f; border-color:#236a7f;">
						<i class="fa-solid fa-plus-circle"></i> <?php esc_html_e( 'Continue as Supplier Partner Also', 'tpd-tool' ); ?>
					</a>
				</div>
			<?php endif; ?>
			<!-- VIEW 1: OVERVIEW -->
			<div id="tpd-view-overview" class="tpd-tab-panel active">
				<!-- Dynamic Welcome Banner -->
				<?php
				$hero_bg    = ! empty( $ads_cfg['welcome_bg'] ) ? $ads_cfg['welcome_bg'] : 'https://images.unsplash.com/photo-1516483638261-f4dbaf036963?w=1600&auto=format&fit=crop&q=80';
				$hero_sub   = ! empty( $ads_cfg['welcome_title'] ) ? $ads_cfg['welcome_title'] : 'Find the right suppliers. Get the answers you need. Help your clients travel better.';
				$hero_quote = ! empty( $ads_cfg['welcome_quote'] ) ? $ads_cfg['welcome_quote'] : 'Same clients. Bigger possibilities.';
				?>
				<div class="tpd-hero-welcome-card" style="background-image: linear-gradient(90deg, rgba(21, 65, 79, 0.85) 0%, rgba(21, 65, 79, 0.45) 50%, rgba(21, 65, 79, 0.15) 100%), url('<?php echo esc_url( $hero_bg ); ?>');">
					<div class="tpd-hwc-content">
						<h1 class="tpd-hwc-title">Welcome back, <span><?php echo esc_html( $first_name ); ?>!</span></h1>
						<p class="tpd-hwc-subtitle"><?php echo esc_html( $hero_sub ); ?></p>
					</div>
					<div class="tpd-hwc-quote-wrap">
						<span class="tpd-hwc-quote">"<?php echo esc_html( $hero_quote ); ?>"</span>
					</div>
				</div>

				<!-- 3 Analytics Metric Cards -->
				<?php
				$render_trend = function( $m ) {
					$dir = isset( $m['direction'] ) ? $m['direction'] : 'up';
					if ( 'down' === $dir ) {
						$cls  = 'text-red';
						$icon = 'fa-arrow-down';
					} elseif ( 'flat' === $dir ) {
						$cls  = 'text-muted';
						$icon = 'fa-minus';
					} else {
						$cls  = 'text-green';
						$icon = 'fa-arrow-up';
					}
					return '<span class="tpd-mw-trend ' . esc_attr( $cls ) . '"><i class="fa-solid ' . esc_attr( $icon ) . '"></i> ' . esc_html( $m['trend'] . ' ' . $m['sub'] ) . '</span>';
				};
				?>
				<div class="tpd-metrics-row-3" style="margin-top:20px;">
					<div class="tpd-metric-widget">
						<div class="tpd-mw-icon tpd-mw-blue"><i class="fa-solid fa-eye"></i></div>
						<div class="tpd-mw-body">
							<div class="tpd-mw-val-line">
								<span class="tpd-mw-value"><?php echo esc_html( $metrics['profile_views']['value'] ); ?></span>
								<div class="tpd-mw-sparkline"><i class="fa-solid fa-chart-simple"></i></div>
							</div>
							<span class="tpd-mw-label"><?php echo esc_html( $metrics['profile_views']['label'] ); ?></span>
							<?php echo $render_trend( $metrics['profile_views'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</div>
					</div>

					<div class="tpd-metric-widget">
						<div class="tpd-mw-icon tpd-mw-navy"><i class="fa-solid fa-users"></i></div>
						<div class="tpd-mw-body">
							<span class="tpd-mw-value"><?php echo esc_html( $metrics['client_inquiries']['value'] ); ?></span>
							<span class="tpd-mw-label"><?php echo esc_html( $metrics['client_inquiries']['label'] ); ?></span>
							<?php echo $render_trend( $metrics['client_inquiries'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</div>
					</div>

					<div class="tpd-metric-widget">
						<div class="tpd-mw-icon tpd-mw-cyan"><i class="fa-solid fa-comment-dots"></i></div>
						<div class="tpd-mw-body">
							<span class="tpd-mw-value"><?php echo esc_html( $metrics['messages']['value'] ); ?></span>
							<span class="tpd-mw-label"><?php esc_html_e( 'Supplier Messages', 'tpd-tool' ); ?></span>
							<?php echo $render_trend( $metrics['messages'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</div>
					</div>
				</div>

				<!-- Square Ad Spaces Directly Beneath Analytics -->
				<?php
				$bottom_strip_ads = TPD_Tool_Settings::get_bottom_strip_ads();
				$active_square_ads = array_values( array_filter( (array) $bottom_strip_ads, function( $b_ad ) {
					return ! empty( $b_ad['image_url'] ) && ( ! isset( $b_ad['status'] ) || 'inactive' !== $b_ad['status'] );
				} ) );
				if ( ! empty( $active_square_ads ) ) :
				?>
					<div class="tpd-analytics-square-ads">
						<div class="tpd-square-ads-grid">
							<?php foreach ( array_slice( $active_square_ads, 0, 4 ) as $b_ad ) :
								$b_link   = ! empty( $b_ad['link_url'] ) ? $b_ad['link_url'] : '#tpd-view-suppliers';
								$b_target = ( ! empty( $b_ad['target'] ) && '_blank' === $b_ad['target'] ) || ( strpos( $b_link, 'http' ) === 0 ) ? '_blank' : '_self';
								$b_alt    = ! empty( $b_ad['alt_text'] ) ? $b_ad['alt_text'] : 'Partner Offer';
							?>
								<div class="tpd-square-ad-card">
									<a href="<?php echo esc_url( $b_link ); ?>" target="<?php echo esc_attr( $b_target ); ?>" rel="noopener noreferrer" title="<?php echo esc_attr( $b_alt ); ?>" style="display:block; width:100%; height:100%;">
										<img src="<?php echo esc_url( $b_ad['image_url'] ); ?>" alt="<?php echo esc_attr( $b_alt ); ?>">
									</a>
								</div>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endif; ?>

				<!-- Two Column Body -->
				<div class="tpd-dashboard-columns">
					<div class="tpd-dash-col-main">
						<!-- "Find Your Next Supplier" Search with 3 Filter Dropdowns -->
						<div class="tpd-card-box tpd-supplier-search-box">
							<div class="tpd-ss-header">
								<h3><?php esc_html_e( 'Find Your Next Supplier', 'tpd-tool' ); ?></h3>
								<a href="#tpd-view-suppliers" class="tpd-link-arrow tpd-tab-link" data-view="suppliers"><?php esc_html_e( 'Browse Full Directory', 'tpd-tool' ); ?> &rarr;</a>
							</div>
							<p class="tpd-ss-desc"><?php esc_html_e( 'Search our supplier directory and connect directly with partner representatives.', 'tpd-tool' ); ?></p>

							<div class="tpd-ss-search-form" style="display:flex; flex-direction:column; gap:12px; margin-top:14px;">
								<div class="tpd-ss-search-bar">
									<div class="tpd-ss-input-wrap">
										<i class="fa-solid fa-magnifying-glass"></i>
										<input type="text" placeholder="<?php esc_attr_e( 'Search suppliers, keywords, destinations, or brands...', 'tpd-tool' ); ?>" id="tpd-live-supplier-search">
									</div>
									<button type="button" class="tpd-btn tpd-btn-darkblue" id="tpd-btn-search-suppliers">
										<i class="fa-solid fa-magnifying-glass"></i> <?php esc_html_e( 'Search Suppliers', 'tpd-tool' ); ?>
									</button>
								</div>

								<!-- 3 Quick Filter Dropdowns -->
								<div class="tpd-overview-filters-grid" style="display:grid; grid-template-columns: repeat(3, 1fr); gap:12px;">
									<select id="tpd-filter-overview-dest" class="tpd-input" style="font-size:12.5px; padding:8px 12px; background:#f3f4ee; border:1px solid #d6d1c7; border-radius:8px;">
										<option value=""><?php esc_html_e( 'All Destinations', 'tpd-tool' ); ?></option>
										<option value="Caribbean"><?php esc_html_e( 'Caribbean', 'tpd-tool' ); ?></option>
										<option value="Europe"><?php esc_html_e( 'Europe', 'tpd-tool' ); ?></option>
										<option value="North America"><?php esc_html_e( 'North America', 'tpd-tool' ); ?></option>
										<option value="Central & South America"><?php esc_html_e( 'Central & South America', 'tpd-tool' ); ?></option>
										<option value="Asia & Pacific"><?php esc_html_e( 'Asia & Pacific', 'tpd-tool' ); ?></option>
										<option value="Africa & Middle East"><?php esc_html_e( 'Africa & Middle East', 'tpd-tool' ); ?></option>
										<option value="Polar"><?php esc_html_e( 'Polar / Arctic & Antarctica', 'tpd-tool' ); ?></option>
									</select>

									<select id="tpd-filter-overview-style" class="tpd-input" style="font-size:12.5px; padding:8px 12px; background:#f3f4ee; border:1px solid #d6d1c7; border-radius:8px;">
										<option value=""><?php esc_html_e( 'All Travel Styles', 'tpd-tool' ); ?></option>
										<option value="Luxury"><?php esc_html_e( 'Luxury Travel', 'tpd-tool' ); ?></option>
										<option value="All-Inclusive"><?php esc_html_e( 'All-Inclusive', 'tpd-tool' ); ?></option>
										<option value="Ocean Cruise"><?php esc_html_e( 'Ocean Cruise', 'tpd-tool' ); ?></option>
										<option value="River Cruise"><?php esc_html_e( 'River Cruise', 'tpd-tool' ); ?></option>
										<option value="Adventure"><?php esc_html_e( 'Adventure / Safari', 'tpd-tool' ); ?></option>
										<option value="Guided"><?php esc_html_e( 'Guided / Escorted Tours', 'tpd-tool' ); ?></option>
										<option value="Wellness"><?php esc_html_e( 'Wellness & Spa', 'tpd-tool' ); ?></option>
										<option value="Family"><?php esc_html_e( 'Family / Multigenerational', 'tpd-tool' ); ?></option>
									</select>

									<select id="tpd-filter-overview-type" class="tpd-input" style="font-size:12.5px; padding:8px 12px; background:#f3f4ee; border:1px solid #d6d1c7; border-radius:8px;">
										<option value=""><?php esc_html_e( 'All Supplier Types', 'tpd-tool' ); ?></option>
										<option value="Cruise"><?php esc_html_e( 'Cruise Line', 'tpd-tool' ); ?></option>
										<option value="Tour"><?php esc_html_e( 'Tour Operator / Wholesaler', 'tpd-tool' ); ?></option>
										<option value="Resort"><?php esc_html_e( 'All-Inclusive Resort / Hotel', 'tpd-tool' ); ?></option>
										<option value="DMC"><?php esc_html_e( 'Destination Management Company (DMC)', 'tpd-tool' ); ?></option>
										<option value="Rail"><?php esc_html_e( 'Rail Journey', 'tpd-tool' ); ?></option>
										<option value="Villa"><?php esc_html_e( 'Villa / Private Rental', 'tpd-tool' ); ?></option>
									</select>
								</div>
							</div>
						</div>

						<!-- Dynamic Supplier Spotlight Section (1 photo, title, category, paragraph text) -->
						<?php
						$spotlight_posts = get_posts( array(
							'post_type'      => 'supplier_listing',
							'posts_per_page' => 1,
							'post_status'    => 'publish',
							'meta_query'     => array(
								'relation' => 'OR',
								array( 'key' => 'tpd_spotlight', 'value' => 'yes' ),
								array( 'key' => 'tpd_featured_supplier', 'value' => 'yes' ),
							),
						) );
						$spotlight = ! empty( $spotlight_posts ) ? $spotlight_posts[0] : ( ! empty( $supplier_posts ) ? $supplier_posts[0] : null );
						if ( $spotlight ) :
							$spot_img      = get_post_meta( $spotlight->ID, 'tpd_banner_url', true ) ?: 'https://images.unsplash.com/photo-1544620347-c4fd4a3d5957?w=1000&auto=format&fit=crop&q=80';
							$spot_category = get_post_meta( $spotlight->ID, 'tpd_supplier_category', true ) ?: get_post_meta( $spotlight->ID, 'tpd_tagline', true ) ?: 'Preferred Cruise Line Partner';
							$spot_desc     = get_post_meta( $spotlight->ID, 'tpd_description', true ) ?: wp_strip_all_tags( $spotlight->post_content );
							if ( empty( $spot_desc ) ) {
								$spot_desc = 'Discover exceptional trade programs, dedicated sales representative support, and industry-leading advisor commission incentives with ' . $spotlight->post_title . '.';
							}
							$spot_owner    = (int) get_post_meta( $spotlight->ID, 'tpd_assigned_user', true ) ?: 1;
						?>
							<div class="tpd-supplier-spotlight-card mb-4" style="background:#ffffff; border:1px solid #e7e3db; border-radius:14px; overflow:hidden; box-shadow:0 4px 14px rgba(0,0,0,0.04); margin-bottom:24px;">
								<div class="tpd-spotlight-inner" style="display:grid; grid-template-columns: 320px 1fr; gap:0;">
									<div class="tpd-spotlight-media" style="background-image: url('<?php echo esc_url( $spot_img ); ?>'); background-size:cover; background-position:center; min-height:220px; position:relative;">
										<span style="position:absolute; top:14px; left:14px; background:#236a7f; color:#ffffff; font-size:10.5px; font-weight:800; text-transform:uppercase; letter-spacing:0.8px; padding:4px 10px; border-radius:6px; box-shadow:0 2px 6px rgba(0,0,0,0.2);">
											<i class="fa-solid fa-star"></i> <?php esc_html_e( 'Supplier Spotlight', 'tpd-tool' ); ?>
										</span>
									</div>
									<div class="tpd-spotlight-content" style="padding:22px 26px; display:flex; flex-direction:column; justify-content:center;">
										<div style="display:flex; align-items:center; gap:8px; margin-bottom:6px;">
											<span style="font-size:12px; font-weight:700; color:#236a7f; text-transform:uppercase; letter-spacing:0.5px;"><?php echo esc_html( $spot_category ); ?></span>
										</div>
										<h3 style="margin:0 0 10px; font-size:20px; font-weight:800; color:#1e5d6f;"><?php echo esc_html( $spotlight->post_title ); ?></h3>
										<p style="margin:0 0 16px; font-size:13.5px; line-height:1.55; color:#4b5563;">
											<?php echo esc_html( wp_trim_words( $spot_desc, 38 ) ); ?>
										</p>
										<div style="display:flex; gap:12px; align-items:center; flex-wrap:wrap;">
											<a href="<?php echo esc_url( get_permalink( $spotlight->ID ) ); ?>" target="_blank" class="tpd-btn tpd-btn-sm" style="background:#236a7f; color:#fff; text-decoration:none; padding:8px 16px; border-radius:6px; font-weight:700; font-size:13px;">
												<?php esc_html_e( 'Explore Spotlight', 'tpd-tool' ); ?> &rarr;
											</a>
											<button type="button" class="tpd-btn tpd-btn-sm tpd-open-chat-btn" data-recipient-id="<?php echo esc_attr( $spot_owner ); ?>" data-recipient-name="<?php echo esc_attr( $spotlight->post_title ); ?>" style="background:#eeece4; color:#1e5d6f; border:1px solid #d6d1c7; padding:8px 16px; border-radius:6px; font-weight:700; font-size:13px; cursor:pointer;">
												<i class="fa-regular fa-comment-dots"></i> <?php esc_html_e( 'Connect with Rep', 'tpd-tool' ); ?>
											</button>
										</div>
									</div>
								</div>
							</div>
						<?php endif; ?>

						<!-- Dynamic Featured Suppliers Grid (Selected via Super Admin Panel, Reps Online badge removed) -->
						<div class="tpd-featured-suppliers-section">
							<div class="tpd-fss-header">
								<h3><?php esc_html_e( 'Featured Suppliers', 'tpd-tool' ); ?></h3>
								<a href="#tpd-view-suppliers" class="tpd-link-arrow tpd-tab-link" data-view="suppliers"><?php esc_html_e( 'View All Suppliers', 'tpd-tool' ); ?> &rarr;</a>
							</div>

							<div class="tpd-featured-suppliers-grid">
								<?php
								$featured_suppliers = get_posts( array(
									'post_type'      => 'supplier_listing',
									'posts_per_page' => 4,
									'post_status'    => 'publish',
									'meta_key'       => 'tpd_featured_supplier',
									'meta_value'     => 'yes',
								) );
								if ( empty( $featured_suppliers ) ) {
									$featured_suppliers = array_slice( $supplier_posts, 0, 4 );
								}
								foreach ( $featured_suppliers as $sp ) :
									$sp_banner = get_post_meta( $sp->ID, 'tpd_banner_url', true ) ?: 'https://images.unsplash.com/photo-1544620347-c4fd4a3d5957?w=500&auto=format&fit=crop&q=80';
									$sp_cat    = get_post_meta( $sp->ID, 'tpd_tagline', true ) ?: get_post_meta( $sp->ID, 'tpd_supplier_category', true ) ?: 'Preferred Supplier Partner';
									$sp_owner  = (int) get_post_meta( $sp->ID, 'tpd_assigned_user', true ) ?: 1;
								?>
									<div class="tpd-supp-showcase-card tpd-supplier-profile-card">
										<div class="tpd-ssc-thumb" style="background-image: url('<?php echo esc_url( $sp_banner ); ?>');"></div>
										<div class="tpd-ssc-body">
											<div class="tpd-ssc-logo-row">
												<span class="tpd-brand-title"><i class="fa-solid fa-building-circle-check text-blue"></i> <?php echo esc_html( $sp->post_title ); ?></span>
											</div>
											<span class="tpd-ssc-category"><?php echo esc_html( wp_trim_words( $sp_cat, 5 ) ); ?></span>
											<div class="tpd-ssc-actions" style="margin-top:auto;">
												<a href="<?php echo esc_url( get_permalink( $sp->ID ) ); ?>" target="_blank" class="tpd-btn tpd-btn-sm tpd-btn-outline" style="text-decoration:none; text-align:center;"><?php esc_html_e( 'View Profile', 'tpd-tool' ); ?></a>
												<button type="button" class="tpd-btn tpd-btn-sm tpd-btn-darkblue tpd-open-chat-btn" data-recipient-id="<?php echo esc_attr( $sp_owner ); ?>" data-recipient-name="<?php echo esc_attr( $sp->post_title ); ?>">
													<i class="fa-solid fa-comment"></i> <?php esc_html_e( 'Chat Now', 'tpd-tool' ); ?>
												</button>
											</div>
										</div>
									</div>
								<?php endforeach; ?>
							</div>
						</div>

						<!-- Dynamic TARC News Row (Pulled from supplier_blog CPT) -->
						<div class="tpd-news-section-card">
							<div class="tpd-fss-header">
								<h3><?php esc_html_e( 'TARC News & Partner Updates', 'tpd-tool' ); ?></h3>
								<a href="#tpd-view-news" class="tpd-link-arrow tpd-tab-link" data-view="news"><?php esc_html_e( 'View All News', 'tpd-tool' ); ?> &rarr;</a>
							</div>

							<div class="tpd-news-cards-grid">
								<?php if ( ! empty( $news_posts ) ) : ?>
									<?php foreach ( array_slice( $news_posts, 0, 3 ) as $np ) : ?>
										<article class="tpd-news-mini-card">
											<div class="tpd-nmc-thumb" style="background-image: url('https://images.unsplash.com/photo-1516483638261-f4dbaf036963?w=400&auto=format&fit=crop&q=80');">
												<span class="tpd-news-date"><?php echo esc_html( strtoupper( get_the_date( 'M j, Y', $np->ID ) ) ); ?></span>
											</div>
											<div class="tpd-nmc-body">
												<h4><?php echo esc_html( $np->post_title ); ?></h4>
												<p><?php echo esc_html( wp_trim_words( wp_strip_all_tags( $np->post_content ), 18 ) ); ?></p>
											</div>
										</article>
									<?php endforeach; ?>
								<?php else : ?>
									<p class="text-muted"><?php esc_html_e( 'No partner news articles published yet.', 'tpd-tool' ); ?></p>
								<?php endif; ?>
							</div>
						</div>
					</div>

					<!-- SIDEBAR COLUMN -->
					<aside class="tpd-dash-col-side">
						<!-- 1. Quick Supplier Search (replaces Quick Actions) -->
						<div class="tpd-card-box tpd-quick-actions-box">
							<div class="tpd-box-header-clean">
								<h4><i class="fa-solid fa-compass" style="color:#236a7f;"></i> <?php esc_html_e( 'Quick Supplier Search', 'tpd-tool' ); ?></h4>
							</div>

							<div class="tpd-quick-actions-grid-6">
								<a href="#tpd-view-suppliers" class="tpd-qa-tile tpd-quick-cat-btn" data-category="Cruise – Ocean">
									<i class="fa-solid fa-ship"></i>
									<span><?php esc_html_e( 'Ocean Cruises', 'tpd-tool' ); ?></span>
								</a>
								<a href="#tpd-view-suppliers" class="tpd-qa-tile tpd-quick-cat-btn" data-category="Cruise – River">
									<i class="fa-solid fa-water"></i>
									<span><?php esc_html_e( 'River Cruises', 'tpd-tool' ); ?></span>
								</a>
								<a href="#tpd-view-suppliers" class="tpd-qa-tile tpd-quick-cat-btn" data-category="Custom Land">
									<i class="fa-solid fa-earth-americas"></i>
									<span><?php esc_html_e( 'Tour Operators', 'tpd-tool' ); ?></span>
								</a>
								<a href="#tpd-view-suppliers" class="tpd-qa-tile tpd-quick-cat-btn" data-category="Hotel / Resort">
									<i class="fa-solid fa-umbrella-beach"></i>
									<span><?php esc_html_e( 'All-Inclusives', 'tpd-tool' ); ?></span>
								</a>
								<a href="#tpd-view-suppliers" class="tpd-qa-tile tpd-quick-cat-btn" data-category="Escorted Land">
									<i class="fa-solid fa-bus"></i>
									<span><?php esc_html_e( 'Escorted Tours', 'tpd-tool' ); ?></span>
								</a>
								<a href="#tpd-view-suppliers" class="tpd-qa-tile tpd-quick-cat-btn" data-category="Cruise – Expedition">
									<i class="fa-solid fa-binoculars"></i>
									<span><?php esc_html_e( 'Expedition/Safaris', 'tpd-tool' ); ?></span>
								</a>
							</div>
						</div>

						<!-- 2. Listing Status Widget (under Quick Supplier Search, auto-hides when 100% complete) -->
						<?php
						$ls_status      = class_exists( 'TPD_Tool_Profile_Editor' )
							? TPD_Tool_Profile_Editor::get_advisor_listing_status( $current_user_id, $advisor_post_id )
							: array( 'items' => array(), 'percent' => 0 );
						$ls_items       = isset( $ls_status['items'] ) ? (array) $ls_status['items'] : array();
						$ls_percent     = isset( $ls_status['percent'] ) ? (int) $ls_status['percent'] : 0;
						?>
						<div class="tpd-card-box tpd-listing-status-card" id="tpd-listing-status-widget" style="background:#ffffff; border:1px solid #e7e3db; border-radius:12px; padding:18px; margin-bottom:20px; <?php echo $ls_percent >= 100 ? 'display:none;' : ''; ?>">
							<div class="tpd-box-header-clean" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
								<h4 style="margin:0; font-size:14px; font-weight:800; color:#1e5d6f;"><?php esc_html_e( 'Listing Status', 'tpd-tool' ); ?></h4>
								<span id="tpd-listing-status-pct" style="font-size:12px; font-weight:800; color:#236a7f; background:#e8f0f3; padding:2px 8px; border-radius:12px;">
									<?php echo esc_html( $ls_percent ); ?>% <?php esc_html_e( 'Complete', 'tpd-tool' ); ?>
								</span>
							</div>
							<div style="width:100%; height:8px; background:#e7e3db; border-radius:4px; overflow:hidden; margin-bottom:12px;">
								<div id="tpd-listing-status-bar" style="width:<?php echo esc_attr( $ls_percent ); ?>%; height:100%; background:linear-gradient(90deg, #236a7f, #236a7f); border-radius:4px; transition:width 0.3s ease;"></div>
							</div>
							<p style="font-size:12px; color:#6b7280; margin:0 0 10px;">
								<?php esc_html_e( 'Complete your profile to unlock verified advisor status and maximize traveler trip inquiries.', 'tpd-tool' ); ?>
							</p>
							<ul id="tpd-listing-status-list" style="list-style:none; padding:0; margin:0; display:flex; flex-direction:column; gap:8px;">
								<?php foreach ( $ls_items as $itm ) : ?>
									<li style="display:flex; align-items:center; gap:8px; font-size:12px; color:<?php echo $itm['done'] ? '#10b981' : '#6b7280'; ?>;">
										<i class="fa-solid <?php echo $itm['done'] ? 'fa-circle-check text-green' : 'fa-circle-notch text-muted'; ?>" style="font-size:13px;"></i>
										<span style="<?php echo $itm['done'] ? 'text-decoration:line-through; opacity:0.75;' : 'font-weight:600; color:#2d3748;'; ?>">
											<?php echo esc_html( $itm['label'] ); ?>
										</span>
										<?php if ( ! $itm['done'] ) : ?>
											<a href="#tpd-view-profile" class="tpd-tab-link" data-view="profile" style="margin-left:auto; font-size:11px; font-weight:700; color:#236a7f; text-decoration:none;"><?php esc_html_e( 'Fill &rarr;', 'tpd-tool' ); ?></a>
										<?php endif; ?>
									</li>
								<?php endforeach; ?>
							</ul>
						</div>

						<!-- 3. Saved Suppliers (under Listing Status) -->
						<div class="tpd-card-box tpd-saved-suppliers-card">
							<div class="tpd-box-header-clean">
								<h4><?php esc_html_e( 'Saved Suppliers', 'tpd-tool' ); ?></h4>
								<a href="#tpd-view-saved" class="tpd-clean-link tpd-tab-link" data-view="saved"><?php esc_html_e( 'View All', 'tpd-tool' ); ?> &rarr;</a>
							</div>

							<div class="tpd-saved-suppliers-list" id="tpd-overview-saved-list">
								<?php echo TPD_Tool_Favorites::render_overview_saved_list( $current_user_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</div>
						</div>

						<!-- 4. Upcoming Events & Webinars (under Saved Suppliers) -->
						<div class="tpd-card-box tpd-events-widget-card">
							<div class="tpd-box-header-clean">
								<h4><?php esc_html_e( 'Upcoming Events & Webinars', 'tpd-tool' ); ?></h4>
								<a href="#tpd-view-events" class="tpd-clean-link tpd-tab-link" data-view="events"><?php esc_html_e( 'View All', 'tpd-tool' ); ?> &rarr;</a>
							</div>

							<div class="tpd-events-stack">
								<?php if ( empty( $events ) ) : ?>
									<p class="text-muted" style="font-size:12.5px; margin:8px 0; text-align:center;">
										<?php esc_html_e( 'No upcoming events or webinars scheduled yet.', 'tpd-tool' ); ?>
									</p>
								<?php else : ?>
								<?php
								$adv_reg_events = array_map( 'absint', (array) get_user_meta( $current_user_id, '_tpd_registered_events', true ) );
								foreach ( $events as $ev ) :
									$ev_ext = ! empty( $ev['external_url'] ) ? $ev['external_url'] : '';
									$ev_reg = in_array( (int) $ev['id'], $adv_reg_events, true );
								?>
									<div class="tpd-event-stack-row">
										<div class="tpd-esr-date">
											<span class="tpd-esr-m"><?php echo esc_html( $ev['month'] ); ?></span>
											<span class="tpd-esr-d"><?php echo esc_html( $ev['day'] ); ?></span>
										</div>
										<div class="tpd-esr-details">
											<h5><?php echo esc_html( $ev['title'] ); ?></h5>
											<span class="tpd-esr-series"><?php echo esc_html( $ev['series'] ); ?></span>
											<span class="tpd-esr-time"><?php echo esc_html( $ev['time'] ); ?></span>
										</div>
										<?php if ( $ev_ext ) : ?>
											<a href="<?php echo esc_url( $ev_ext ); ?>" target="_blank" rel="noopener noreferrer" class="tpd-btn tpd-btn-xs <?php echo $ev_reg ? 'tpd-btn-primary registered' : 'tpd-btn-outline'; ?> tpd-reg-event-btn" data-event-id="<?php echo esc_attr( $ev['id'] ); ?>" data-ext-url="<?php echo esc_url( $ev_ext ); ?>" style="text-decoration:none;">
												<?php echo $ev_reg ? esc_html__( 'Registered', 'tpd-tool' ) : esc_html__( 'Register', 'tpd-tool' ); ?>
											</a>
										<?php else : ?>
											<button type="button" class="tpd-btn tpd-btn-xs <?php echo $ev_reg ? 'tpd-btn-primary registered' : 'tpd-btn-outline'; ?> tpd-reg-event-btn" data-event-id="<?php echo esc_attr( $ev['id'] ); ?>" data-ext-url="">
												<?php echo $ev_reg ? esc_html__( 'Registered', 'tpd-tool' ) : esc_html__( 'Register', 'tpd-tool' ); ?>
											</button>
										<?php endif; ?>
									</div>
								<?php endforeach; ?>
								<?php endif; ?>
							</div>
						</div>

					</aside>
				</div>
			</div>

			<!-- VIEW 2: ACCOUNT INFO & PROFILE EDITOR (Matches Travel Partner Directory Account Info Design) -->
			<div id="tpd-view-profile" class="tpd-tab-panel">
				<?php
				$adv_limits       = class_exists( 'TPD_Tool_Tiers' ) ? TPD_Tool_Tiers::get_advisor_limits( $current_user_id ) : array(
					'tier'                 => 'basic',
					'max_specialties'      => 5,
					'adjectives'           => false,
					'featured_banners'     => false,
					'tab_certifications'   => false,
					'tab_promotions'       => false,
					'tab_blogs'            => false,
					'max_blogs'            => 0,
					'max_photos_per_blog'  => 0,
					'tab_highlights'       => false,
					'max_highlight_videos' => 0,
					'max_highlight_albums' => 0,
					'max_photos_per_album' => 0,
					'tab_faqs'             => false,
					'tab_group_pages'      => false,
					'tab_custom_links'     => false,
					'reviews_mode'         => 'readonly',
					'max_disputes_year'    => 0,
					'tab_additional'       => false,
				);
				$adv_tier_label   = ucfirst( (string) ( $adv_limits['tier'] ?? $user_tier ) );
				$max_specs        = (int) ( $adv_limits['max_specialties'] ?? 5 );

				$profile_handle   = get_user_meta( $current_user_id, 'tpd_profile_handle', true ) ?: ( $user ? $user->user_login : 'advisor' );
				$public_prof_url  = $advisor_post_id ? get_permalink( $advisor_post_id ) : home_url( '/advisor-profile/' . sanitize_title( $profile_handle ) . '/' );
				$phone_code       = get_user_meta( $current_user_id, 'tpd_phone_country_code', true ) ?: '+1';
				$has_consortia    = get_user_meta( $current_user_id, 'tpd_has_consortia', true ) ?: ( $consortia ? 'yes' : 'no' );
				$has_host         = get_user_meta( $current_user_id, 'tpd_has_host', true ) ?: ( $host_agency ? 'yes' : 'no' );
				$has_franchise    = get_user_meta( $current_user_id, 'tpd_has_franchise', true ) ?: 'no';
				$franchise_val    = get_user_meta( $current_user_id, 'tpd_franchise', true ) ?: '';
				$list_consortia   = get_user_meta( $current_user_id, 'tpd_list_consortia', true ) ?: 'yes';
				$list_host        = get_user_meta( $current_user_id, 'tpd_list_host', true ) ?: 'yes';
				$list_franchise   = get_user_meta( $current_user_id, 'tpd_list_franchise', true ) ?: 'yes';

				$bus_struct       = get_user_meta( $current_user_id, 'tpd_business_structure', true ) ?: 'Travel Advisor - Independent Contractor';
				$agency_struct    = get_user_meta( $current_user_id, 'tpd_agency_structure', true ) ?: 'Independent Agency (no host)';
				$agency_adv_cnt   = get_user_meta( $current_user_id, 'tpd_agency_advisors_count', true ) ?: 'Just me';
				if ( '1' === $agency_adv_cnt ) {
					$agency_adv_cnt = 'Just me';
				}
				$agency_sales_vol = get_user_meta( $current_user_id, 'tpd_agency_sales_volume', true ) ?: '$0-$250,000';

				$consult_fee      = get_user_meta( $current_user_id, 'tpd_consultation_fee', true ) ?: 'yes';
				$year_started     = get_user_meta( $current_user_id, 'tpd_years_experience', true ) ?: '2018';
				$group_spec       = get_user_meta( $current_user_id, 'tpd_group_travel_spec', true ) ?: 'Group travel (10+ rooms or 20+ people)';
				$clients_per_yr   = get_user_meta( $current_user_id, 'tpd_clients_per_year', true ) ?: '1-50';
				$clients_per_yr   = str_replace( ' to ', '-', $clients_per_yr );
				$prev_gross_sales = get_user_meta( $current_user_id, 'tpd_personal_sales_volume', true ) ?: '$0-$250,000';
				$goal_gross_sales = get_user_meta( $current_user_id, 'tpd_sales_volume_goal', true ) ?: '$250,000-$500,000';
				$pref_suppliers   = get_user_meta( $current_user_id, 'tpd_preferred_suppliers', true ) ?: '';
				$travel_types_str = get_user_meta( $current_user_id, 'tpd_travel_types', true ) ?: '';
				$airports_str     = get_user_meta( $current_user_id, 'tpd_home_airports', true ) ?: '';
				$adv_country      = get_user_meta( $current_user_id, 'tpd_country', true ) ?: 'United States';
				$about_me_title   = get_user_meta( $current_user_id, 'tpd_about_me_title', true ) ?: '';
				$review_desc      = get_user_meta( $current_user_id, 'tpd_review_description', true ) ?: '';
				$adjectives_val   = get_user_meta( $current_user_id, 'tpd_adjectives', true ) ?: '';
				$accolades_text   = get_user_meta( $current_user_id, 'tpd_accolades', true ) ?: '';
				$portfolio_text   = get_user_meta( $current_user_id, 'tpd_portfolio_highlights', true ) ?: '';

				$fb_url           = get_user_meta( $current_user_id, 'tpd_social_facebook', true ) ?: '';
				$tw_url           = get_user_meta( $current_user_id, 'tpd_social_twitter', true ) ?: '';
				$yt_url           = get_user_meta( $current_user_id, 'tpd_social_youtube', true ) ?: '';
				$ig_url           = get_user_meta( $current_user_id, 'tpd_social_instagram', true ) ?: '';
				$tt_url           = get_user_meta( $current_user_id, 'tpd_social_tiktok', true ) ?: '';
				$li_url           = get_user_meta( $current_user_id, 'tpd_social_linkedin', true ) ?: '';

				// Extended CPT meta for 12 tabs
				$cert_notes       = $advisor_post_id ? (string) get_post_meta( $advisor_post_id, 'tpd_certifications_notes', true ) : '';
				$conf_attended    = $advisor_post_id ? (string) get_post_meta( $advisor_post_id, 'tpd_conferences_attended', true ) : '';
				$memberships_list = $advisor_post_id ? (string) get_post_meta( $advisor_post_id, 'tpd_memberships_list', true ) : '';
				$adv_promotions   = $advisor_post_id ? get_post_meta( $advisor_post_id, 'tpd_advisor_promotions', true ) : array();
				$adv_blogs        = $advisor_post_id ? get_post_meta( $advisor_post_id, 'tpd_advisor_blogs', true ) : array();
				$hl_videos        = $advisor_post_id ? get_post_meta( $advisor_post_id, 'tpd_highlight_videos', true ) : array();
				$hl_albums        = $advisor_post_id ? get_post_meta( $advisor_post_id, 'tpd_highlight_albums', true ) : array();
				$adv_faqs         = $advisor_post_id ? get_post_meta( $advisor_post_id, 'tpd_advisor_faqs', true ) : array();
				$group_pages      = $advisor_post_id ? get_post_meta( $advisor_post_id, 'tpd_group_pages', true ) : array();
				$custom_links     = $advisor_post_id ? get_post_meta( $advisor_post_id, 'tpd_custom_links', true ) : array();
				$adv_reviews      = $advisor_post_id ? get_post_meta( $advisor_post_id, 'tpd_advisor_reviews', true ) : array();

				$adv_promotions = is_array( $adv_promotions ) ? $adv_promotions : array();
				$adv_blogs      = is_array( $adv_blogs ) ? $adv_blogs : array();
				$hl_videos      = is_array( $hl_videos ) ? $hl_videos : array();
				$hl_albums      = is_array( $hl_albums ) ? $hl_albums : array();
				$adv_faqs       = is_array( $adv_faqs ) ? $adv_faqs : array();
				$group_pages    = is_array( $group_pages ) ? $group_pages : array();
				$custom_links   = is_array( $custom_links ) ? $custom_links : array();
				$adv_reviews    = is_array( $adv_reviews ) ? $adv_reviews : array();

				$saved_dests  = $advisor_post_id ? wp_get_object_terms( $advisor_post_id, 'travel_destination', array( 'fields' => 'names' ) ) : array();
				$saved_styles = $advisor_post_id ? wp_get_object_terms( $advisor_post_id, 'travel_style', array( 'fields' => 'names' ) ) : array();
				if ( is_wp_error( $saved_dests ) ) $saved_dests = array();
				if ( is_wp_error( $saved_styles ) ) $saved_styles = array();

				$phone_codes             = class_exists( 'TPD_Tool_Settings' ) ? TPD_Tool_Settings::get_phone_country_codes() : array( '+1' => 'US / CA (+1)' );
				$consortia_opts          = class_exists( 'TPD_Tool_Settings' ) ? TPD_Tool_Settings::get_default_consortia_options() : array( 'Virtuoso', 'Other' );
				$host_opts               = ! empty( $form_cfg['host_agency_options'] ) ? (array) $form_cfg['host_agency_options'] : TPD_Tool_Settings::get_default_host_agency_options();
				$franch_opts             = ! empty( $form_cfg['franchise_options'] ) ? (array) $form_cfg['franchise_options'] : TPD_Tool_Settings::get_default_franchise_options();
				$dest_groups             = class_exists( 'TPD_Tool_Settings' ) ? TPD_Tool_Settings::get_destinations_grouped() : array();
				$all_styles_list         = class_exists( 'TPD_Tool_Settings' ) ? TPD_Tool_Settings::get_travel_styles_list() : array();
				$supp_types_list         = class_exists( 'TPD_Tool_Settings' ) ? TPD_Tool_Settings::get_supplier_types_list() : array();
				$personal_sales_brackets = ! empty( $form_cfg['personal_sales_options'] ) && is_array( $form_cfg['personal_sales_options'] )
					? $form_cfg['personal_sales_options']
					: array( '$0-$250,000', '$250,000-$500,000', '$500,000-$750,000', '$750,000-$1M', '$1M-$1.5M', '$1.5M-$2M', '$2M-$5M', '$5M-$10M', '$10M+' );
				$agency_sales_brackets   = ! empty( $form_cfg['agency_sales_options'] ) && is_array( $form_cfg['agency_sales_options'] )
					? $form_cfg['agency_sales_options']
					: array( '$0-$250,000', '$250,000-$500,000', '$500,000-$1M', '$1M-$3M', '$3M-$5M', '$5M-$10M', '$10M-$15M', '$15M-$20M', '$20M+' );
				$role_presets            = array_values( array_diff(
					! empty( $form_cfg['advisor_roles'] ) && is_array( $form_cfg['advisor_roles'] ) ? $form_cfg['advisor_roles'] : array( 'Agency Owner', 'Travel Advisor - Independent Contractor', 'Travel Advisor - Employee', 'Agency Manager/Leader' ),
					array( 'Other' )
				) );
				$ag_presets              = array_values( array_diff(
					! empty( $form_cfg['agency_structures'] ) && is_array( $form_cfg['agency_structures'] ) ? $form_cfg['agency_structures'] : array( 'Independent Agency (no host)', 'Host Agency', 'Hosted Agency', 'Franchise' ),
					array( 'Other' )
				) );
				$advisors_cnt_opts       = array( 'Just me', '2-5', '6-9', '10-24', '25-50', '50-99', '100+' );
				$clients_opts            = array( '1-50', '51-100', '101-250', '250+' );

				$preset_banners = array(
					'https://images.unsplash.com/photo-1509316975850-ff9c5deb0cd9?w=1200&auto=format&fit=crop&q=80',
					'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=1200&auto=format&fit=crop&q=80',
					'https://images.unsplash.com/photo-1531366936337-7c912a4589a7?w=1200&auto=format&fit=crop&q=80',
					'https://images.unsplash.com/photo-1516483638261-f4dbaf036963?w=1200&auto=format&fit=crop&q=80',
					'https://images.unsplash.com/photo-1506744038136-46273834b3fb?w=1200&auto=format&fit=crop&q=80',
					'https://images.unsplash.com/photo-1500530855697-b586d89ba3ee?w=1200&auto=format&fit=crop&q=80',
					'https://images.unsplash.com/photo-1540202404-a2f29016b523?w=1200&auto=format&fit=crop&q=80',
					'https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?w=1200&auto=format&fit=crop&q=80',
				);

				$profile_tabs_12 = array(
					'account-info'   => array( 'label' => __( 'Account Info', 'tpd-tool' ), 'locked' => false, 'req_tier' => '' ),
					'my-listing'     => array( 'label' => __( 'My Listing', 'tpd-tool' ), 'locked' => false, 'req_tier' => '' ),
					'social-profiles'=> array( 'label' => __( 'Social Profiles', 'tpd-tool' ), 'locked' => false, 'req_tier' => '' ),
					'certifications' => array( 'label' => __( 'Certifications & Affiliations', 'tpd-tool' ), 'locked' => empty( $adv_limits['tab_certifications'] ), 'req_tier' => 'Standard+' ),
					'promotions'     => array( 'label' => __( 'Current Promotions', 'tpd-tool' ), 'locked' => empty( $adv_limits['tab_promotions'] ), 'req_tier' => 'Standard+' ),
					'blogs'          => array( 'label' => __( 'Travel Journal (Blogs)', 'tpd-tool' ), 'locked' => empty( $adv_limits['tab_blogs'] ), 'req_tier' => 'Standard+' ),
					'highlights'     => array( 'label' => __( 'Travel Highlights', 'tpd-tool' ), 'locked' => empty( $adv_limits['tab_highlights'] ), 'req_tier' => 'Standard+' ),
					'faqs'           => array( 'label' => __( 'FAQs', 'tpd-tool' ), 'locked' => empty( $adv_limits['tab_faqs'] ), 'req_tier' => 'Standard+' ),
					'group-pages'    => array( 'label' => __( 'Group Pages', 'tpd-tool' ), 'locked' => empty( $adv_limits['tab_group_pages'] ), 'req_tier' => 'Premium' ),
					'custom-links'   => array( 'label' => __( 'Custom Links', 'tpd-tool' ), 'locked' => empty( $adv_limits['tab_custom_links'] ), 'req_tier' => 'Premium' ),
					'reviews'        => array( 'label' => __( 'Reviews', 'tpd-tool' ), 'locked' => false, 'req_tier' => '' ),
					'additional'     => array( 'label' => __( 'Additional', 'tpd-tool' ), 'locked' => empty( $adv_limits['tab_additional'] ), 'req_tier' => 'Premium' ),
				);
				?>
				<div class="tpd-card-box" style="padding:28px 34px;">
					<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:16px;">
						<h2 style="margin:0; font-size:21px; font-weight:800; color:#236a7f;"><?php esc_html_e( 'My Profile', 'tpd-tool' ); ?></h2>
						<span style="font-size:12px; font-weight:700; padding:4px 12px; border-radius:99px; background:#e8f0f3; color:#236a7f;">
							<?php printf( esc_html__( '%s Plan — %d Specialties Limit', 'tpd-tool' ), esc_html( $adv_tier_label ), (int) $max_specs ); ?>
						</span>
					</div>

					<!-- Exact 12 Profile Sub-Tabs -->
					<div class="tpd-acct-subtabs" style="display:flex; gap:14px; border-bottom:1.5px solid #e7e3db; padding-bottom:10px; margin-bottom:22px; overflow-x:auto; white-space:nowrap;">
						<?php $t_idx = 0; foreach ( $profile_tabs_12 as $sec_key => $tab_meta ) : $is_first = ( 0 === $t_idx++ ); ?>
							<a href="#tpd-acct-sec-<?php echo esc_attr( $sec_key ); ?>"
							   class="tpd-acct-nav-item <?php echo $is_first ? 'active' : ''; ?>"
							   data-sec="<?php echo esc_attr( $sec_key ); ?>"
							   style="font-size:12.5px; font-weight:<?php echo $is_first ? '700' : '600'; ?>; color:<?php echo $is_first ? '#236a7f' : ( $tab_meta['locked'] ? '#9ca3af' : '#4b5563' ); ?>; text-decoration:none; border-bottom:2.5px solid <?php echo $is_first ? '#236a7f' : 'transparent'; ?>; padding-bottom:8px; display:inline-flex; align-items:center; gap:5px;">
								<?php if ( $tab_meta['locked'] ) : ?>
									<i class="fa-solid fa-lock" style="font-size:10px; color:#c98a62;"></i>
								<?php endif; ?>
								<?php echo esc_html( $tab_meta['label'] ); ?>
							</a>
						<?php endforeach; ?>
					</div>

					<form id="tpd-advisor-profile-editor-form" method="post" enctype="multipart/form-data">
						<input type="hidden" name="action" value="tpd_save_advisor_profile">
						<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'tpd_nonce' ) ); ?>">
						<input type="hidden" name="has_consortia_present" value="1">
						<input type="hidden" name="has_host_present" value="1">
						<input type="hidden" name="has_franchise_present" value="1">
						<input type="hidden" name="my_listing_flags_present" value="1">

						<!-- Top Identity Header Bar -->
						<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px; padding-bottom:20px; margin-bottom:24px; border-bottom:1px solid #e7e3db;">
							<div style="display:flex; align-items:center; gap:16px;">
								<div style="position:relative; width:76px; height:76px;">
									<img id="tpd-preview-headshot" src="<?php echo esc_url( $avatar_src ); ?>" style="width:76px; height:76px; border-radius:50%; object-fit:cover; border:2px solid #e7e3db;">
									<button type="button" onclick="document.getElementById('tpd-file-headshot').click();" title="<?php esc_attr_e( 'Upload Profile Photo', 'tpd-tool' ); ?>" style="position:absolute; bottom:0; right:0; width:26px; height:26px; border-radius:50%; background:#236a7f; color:#fff; border:2px solid #fff; display:flex; align-items:center; justify-content:center; cursor:pointer; font-size:11px;">
										<i class="fa-solid fa-camera"></i>
									</button>
									<input type="hidden" name="headshot_url" id="tpd_headshot_url" value="<?php echo esc_attr( $headshot_url ); ?>">
									<input type="file" id="tpd-file-headshot" accept="image/*" style="display:none;">
								</div>
								<div>
									<h3 class="tpd-user-name" style="margin:0; font-size:18px; font-weight:800; color:#236a7f;"><?php echo esc_html( $full_name ); ?></h3>
									<span style="font-size:12.5px; color:#236a7f; font-weight:600;">@<?php echo esc_html( $profile_handle ); ?></span>
									<div style="display:flex; gap:16px; flex-wrap:wrap; margin-top:4px; font-size:12.5px; color:#4b5563;">
										<span><i class="fa-regular fa-envelope" style="color:#236a7f;"></i> <?php echo esc_html( $user ? $user->user_email : '' ); ?></span>
										<?php if ( $phone ) : ?>
											<span><i class="fa-solid fa-phone" style="color:#236a7f;"></i> <?php echo esc_html( $phone ); ?></span>
										<?php endif; ?>
									</div>
								</div>
							</div>

							<div style="display:flex; gap:10px; align-items:center;">
								<button type="submit" class="tpd-btn" style="background:#236a7f; color:#ffffff; border:none; padding:9px 20px; border-radius:6px; font-weight:700; font-size:13px; cursor:pointer;">
									<?php esc_html_e( 'Save Profile', 'tpd-tool' ); ?>
								</button>
								<a href="<?php echo esc_url( $public_prof_url ); ?>" target="_blank" class="tpd-btn" style="background:#1e5d6f; color:#ffffff; text-decoration:none; padding:9px 16px; border-radius:6px; font-weight:700; font-size:13px;">
									<i class="fa-solid fa-arrow-up-right-from-square"></i> <?php esc_html_e( 'View Public Profile', 'tpd-tool' ); ?>
								</a>
							</div>
						</div>

						<!-- TAB 1: ACCOUNT INFO -->
						<div id="tpd-acct-sec-account-info" class="tpd-acct-section" data-sec-pane="account-info">
							<h4 style="margin:0 0 14px; font-size:15.5px; font-weight:800; color:#111827;"><?php esc_html_e( '1. Account & Practice Information', 'tpd-tool' ); ?></h4>

							<div class="tpd-form-grid-2">
								<div class="tpd-form-group mb-3">
									<label><?php esc_html_e( 'First Name *', 'tpd-tool' ); ?></label>
									<input type="text" name="first_name" value="<?php echo esc_attr( $user ? $user->first_name : '' ); ?>" class="tpd-input" style="background:#eeece4;">
								</div>
								<div class="tpd-form-group mb-3">
									<label><?php esc_html_e( 'Last Name *', 'tpd-tool' ); ?></label>
									<input type="text" name="last_name" value="<?php echo esc_attr( $user ? $user->last_name : '' ); ?>" class="tpd-input" style="background:#eeece4;">
								</div>
							</div>

							<div class="tpd-form-grid-2">
								<div class="tpd-form-group mb-3">
									<label><?php esc_html_e( 'Phone Number *', 'tpd-tool' ); ?></label>
									<div style="display:flex; gap:8px;">
										<select name="phone_country_code" class="tpd-select" style="max-width:140px; background:#eeece4;">
											<?php foreach ( $phone_codes as $c_code => $c_lbl ) : ?>
												<option value="<?php echo esc_attr( $c_code ); ?>" <?php selected( $phone_code, $c_code ); ?>><?php echo esc_html( $c_lbl ); ?></option>
											<?php endforeach; ?>
										</select>
										<input type="tel" name="phone" value="<?php echo esc_attr( $phone ); ?>" class="tpd-input" style="background:#eeece4;">
									</div>
								</div>
								<div class="tpd-form-group mb-3">
									<label><?php esc_html_e( 'Email Address *', 'tpd-tool' ); ?></label>
									<input type="email" name="email" value="<?php echo esc_attr( $user ? $user->user_email : '' ); ?>" class="tpd-input" style="background:#eeece4;">
								</div>
							</div>

							<div class="tpd-form-grid-2">
								<div class="tpd-form-group mb-3">
									<label><?php esc_html_e( 'Profile Handle *', 'tpd-tool' ); ?></label>
									<input type="text" name="profile_handle" id="tpd-profile-handle-input" value="<?php echo esc_attr( $profile_handle ); ?>" class="tpd-input" style="background:#eeece4;">
								</div>
								<div class="tpd-form-group mb-3">
									<label><?php esc_html_e( 'Public Profile URL', 'tpd-tool' ); ?></label>
									<input type="text" id="tpd-advisor-url-preview" readonly value="<?php echo esc_attr( $public_prof_url ); ?>" class="tpd-input" style="background:#e7e3db; color:#4b5563;">
								</div>
							</div>

							<div class="tpd-form-grid-2">
								<div class="tpd-form-group mb-3">
									<label><?php esc_html_e( 'Advisor Location *', 'tpd-tool' ); ?></label>
									<input type="text" name="location" id="tpd-dash-advisor-location" value="<?php echo esc_attr( $location ); ?>" placeholder="<?php esc_attr_e( 'Enter full address', 'tpd-tool' ); ?>" class="tpd-input tpd-places-autocomplete" style="background:#eeece4;">
									<small style="display:block; margin-top:4px; color:#6b7280; font-size:11.5px;"><?php esc_html_e( 'Note: for location services only, will not be displayed.', 'tpd-tool' ); ?></small>
								</div>
								<div class="tpd-form-group mb-3">
									<label><?php esc_html_e( 'Country of Residence *', 'tpd-tool' ); ?></label>
									<select name="country" class="tpd-select" style="background:#eeece4;">
										<?php
										$country_opts = ! empty( $form_cfg['countries'] ) && is_array( $form_cfg['countries'] ) ? $form_cfg['countries'] : array( 'United States', 'Canada', 'United Kingdom', 'Australia', 'Mexico', 'Germany', 'France', 'Italy', 'Spain', 'Other' );
										foreach ( $country_opts as $c_opt ) :
										?>
											<option value="<?php echo esc_attr( $c_opt ); ?>" <?php selected( $adv_country, $c_opt ); ?>><?php echo esc_html( $c_opt ); ?></option>
										<?php endforeach; ?>
									</select>
								</div>
							</div>

							<div class="tpd-form-grid-2">
								<div class="tpd-form-group mb-3">
									<label><?php esc_html_e( 'Agency Name *', 'tpd-tool' ); ?></label>
									<input type="text" name="agency_name" value="<?php echo esc_attr( $agency_name ); ?>" class="tpd-input" style="background:#eeece4;">
								</div>
								<div class="tpd-form-group mb-3">
									<div style="display:flex; justify-content:space-between; align-items:center;">
										<label style="margin:0;"><?php esc_html_e( 'Agency Address *', 'tpd-tool' ); ?></label>
										<button type="button" id="tpd-dash-copy-advisor-addr" class="tpd-btn tpd-btn-sm tpd-btn-outline" style="padding:2px 8px; font-size:11px;"><?php esc_html_e( 'Same address as advisor', 'tpd-tool' ); ?></button>
									</div>
									<input type="text" name="agency_address" id="tpd-dash-agency-address" value="<?php echo esc_attr( $agency_address ?: $location ); ?>" placeholder="<?php esc_attr_e( 'Enter agency address', 'tpd-tool' ); ?>" class="tpd-input tpd-places-autocomplete" style="background:#eeece4; margin-top:4px;">
								</div>
							</div>

							<div class="tpd-form-grid-2">
								<div class="tpd-form-group mb-3">
									<label><?php esc_html_e( 'Business Website URL', 'tpd-tool' ); ?></label>
									<input type="url" name="website" value="<?php echo esc_attr( $website ); ?>" placeholder="https://www.yourtravelagency.com" class="tpd-input" style="background:#eeece4;">
								</div>
								<div class="tpd-form-group mb-3">
									<label><?php esc_html_e( 'Home Airports', 'tpd-tool' ); ?></label>
									<input type="text" name="home_airports" value="<?php echo esc_attr( $airports_str ); ?>" placeholder="<?php esc_attr_e( 'e.g. JFK, MIA, LAX, YYZ', 'tpd-tool' ); ?>" class="tpd-input" style="background:#eeece4;">
								</div>
							</div>

							<div class="tpd-form-grid-2">
								<div class="tpd-form-group mb-3">
									<label><?php esc_html_e( 'Your Role *', 'tpd-tool' ); ?></label>
									<?php $is_role_other = $bus_struct && ! in_array( $bus_struct, $role_presets, true ); ?>
									<select name="business_structure" id="tpd-dash-role-select" class="tpd-select" style="background:#eeece4;">
										<?php foreach ( $role_presets as $rp ) : ?>
											<option value="<?php echo esc_attr( $rp ); ?>" <?php selected( $bus_struct, $rp ); ?>><?php echo esc_html( $rp ); ?></option>
										<?php endforeach; ?>
										<option value="Other" <?php selected( $is_role_other, true ); ?>><?php esc_html_e( 'Other', 'tpd-tool' ); ?></option>
									</select>
									<input type="text" name="role_other" id="tpd-dash-role-other" value="<?php echo esc_attr( $is_role_other ? $bus_struct : '' ); ?>" placeholder="<?php esc_attr_e( 'Specify Role', 'tpd-tool' ); ?>" class="tpd-input" style="margin-top:6px; <?php echo $is_role_other ? '' : 'display:none;'; ?>">
								</div>
								<div class="tpd-form-group mb-3">
									<label><?php esc_html_e( 'Agency Structure *', 'tpd-tool' ); ?></label>
									<?php $is_ag_other = $agency_struct && ! in_array( $agency_struct, $ag_presets, true ); ?>
									<select name="agency_structure" id="tpd-dash-agstruct-select" class="tpd-select" style="background:#eeece4;">
										<?php foreach ( $ag_presets as $ap ) : ?>
											<option value="<?php echo esc_attr( $ap ); ?>" <?php selected( $agency_struct, $ap ); ?>><?php echo esc_html( $ap ); ?></option>
										<?php endforeach; ?>
										<option value="Other" <?php selected( $is_ag_other, true ); ?>><?php esc_html_e( 'Other', 'tpd-tool' ); ?></option>
									</select>
									<input type="text" name="agency_structure_other" id="tpd-dash-agstruct-other" value="<?php echo esc_attr( $is_ag_other ? $agency_struct : '' ); ?>" placeholder="<?php esc_attr_e( 'Specify Agency Structure', 'tpd-tool' ); ?>" class="tpd-input" style="margin-top:6px; <?php echo $is_ag_other ? '' : 'display:none;'; ?>">
								</div>
							</div>

							<div class="tpd-form-grid-2">
								<div class="tpd-form-group mb-3">
									<label><?php esc_html_e( 'How many advisors are part of your agency? *', 'tpd-tool' ); ?></label>
									<select name="agency_advisors_count" class="tpd-select" style="background:#eeece4;">
										<?php foreach ( $advisors_cnt_opts as $acnt ) : ?>
											<option value="<?php echo esc_attr( $acnt ); ?>" <?php selected( $agency_adv_cnt, $acnt ); ?>><?php echo esc_html( $acnt ); ?></option>
										<?php endforeach; ?>
									</select>
								</div>
								<div class="tpd-form-group mb-3">
									<label><?php esc_html_e( 'What year did you begin in the travel industry?', 'tpd-tool' ); ?></label>
									<select name="years_experience" class="tpd-select" style="background:#eeece4;">
										<?php for ( $yr = (int) gmdate( 'Y' ); $yr >= 1965; $yr-- ) : ?>
											<option value="<?php echo esc_attr( $yr ); ?>" <?php selected( (string) $year_started, (string) $yr ); ?>><?php echo esc_html( $yr ); ?></option>
										<?php endfor; ?>
									</select>
								</div>
							</div>

							<div class="tpd-form-grid-2">
								<div class="tpd-form-group mb-3">
									<label><?php esc_html_e( 'What is your PERSONAL estimated annual sales volume for this year? *', 'tpd-tool' ); ?> <small style="color:#6b7280;"><?php esc_html_e( '(not listed on profile)', 'tpd-tool' ); ?></small></label>
									<select name="sales_volume" class="tpd-select" style="background:#eeece4;">
										<?php foreach ( $personal_sales_brackets as $sb ) : ?>
											<option value="<?php echo esc_attr( $sb ); ?>" <?php selected( $prev_gross_sales, $sb ); ?>><?php echo esc_html( $sb ); ?></option>
										<?php endforeach; ?>
									</select>
								</div>
								<div class="tpd-form-group mb-3">
									<label><?php esc_html_e( 'What is your AGENCY estimated annual sales volume for this year? *', 'tpd-tool' ); ?></label>
									<select name="agency_sales_volume" class="tpd-select" style="background:#eeece4;">
										<?php foreach ( $agency_sales_brackets as $sb ) : ?>
											<option value="<?php echo esc_attr( $sb ); ?>" <?php selected( $agency_sales_vol, $sb ); ?>><?php echo esc_html( $sb ); ?></option>
										<?php endforeach; ?>
									</select>
								</div>
							</div>

							<div class="tpd-form-grid-2">
								<div class="tpd-form-group mb-3">
									<label><?php esc_html_e( 'Annual Sales Volume Goal', 'tpd-tool' ); ?></label>
									<select name="sales_volume_goal" class="tpd-select" style="background:#eeece4;">
										<?php foreach ( $personal_sales_brackets as $sb ) : ?>
											<option value="<?php echo esc_attr( $sb ); ?>" <?php selected( $goal_gross_sales, $sb ); ?>><?php echo esc_html( $sb ); ?></option>
										<?php endforeach; ?>
									</select>
								</div>
								<div class="tpd-form-group mb-3">
									<label><?php esc_html_e( 'How many clients do you book per year?', 'tpd-tool' ); ?> <small style="color:#6b7280;"><?php esc_html_e( '(not listed on profile)', 'tpd-tool' ); ?></small></label>
									<select name="clients_per_year" class="tpd-select" style="background:#eeece4;">
										<?php foreach ( $clients_opts as $cpy ) : ?>
											<option value="<?php echo esc_attr( $cpy ); ?>" <?php selected( $clients_per_yr, $cpy ); ?>><?php echo esc_html( $cpy ); ?></option>
										<?php endforeach; ?>
									</select>
								</div>
							</div>

							<div class="tpd-form-group mb-3">
								<label><?php esc_html_e( 'Group Travel Specialization', 'tpd-tool' ); ?></label>
								<select name="group_travel_spec" class="tpd-select" style="background:#eeece4;">
									<?php foreach ( array( 'Group travel (10+ rooms or 20+ people)', 'Small group & multi-generational travel (5-9 rooms)', 'Individual / FIT custom travel only', 'Corporate & incentive groups' ) as $go ) : ?>
										<option value="<?php echo esc_attr( $go ); ?>" <?php selected( $group_spec, $go ); ?>><?php echo esc_html( $go ); ?></option>
									<?php endforeach; ?>
								</select>
							</div>

							<hr style="border-color:#e7e3db; margin:18px 0;">
							<h5 style="margin:0 0 12px; font-size:14px; font-weight:800; color:#111827;"><?php esc_html_e( 'Industry Affiliations & Accreditations', 'tpd-tool' ); ?></h5>

							<!-- Consortia, Host Agency, Franchise -->
							<div class="tpd-form-group mb-3" style="padding:14px; background:#f3f4ee; border-radius:8px; border:1px solid #e7e3db;">
								<div style="margin-bottom:12px;">
									<label style="display:flex; align-items:center; gap:8px; font-weight:700; cursor:pointer;">
										<input type="checkbox" name="has_consortia" id="tpd-dash-has-consortia" value="1" <?php checked( $has_consortia, 'yes' ); ?>>
										<?php esc_html_e( 'Affiliated with a Consortia', 'tpd-tool' ); ?>
									</label>
									<?php $is_cons_other = $consortia && ! in_array( $consortia, $consortia_opts, true ); ?>
									<div id="tpd-dash-consortia-wrap" style="margin-top:8px; <?php echo ( 'yes' === $has_consortia ) ? '' : 'display:none;'; ?>">
										<select name="consortia" id="tpd-dash-consortia-select" class="tpd-select">
											<option value=""><?php esc_html_e( '-- Select Consortia --', 'tpd-tool' ); ?></option>
											<?php foreach ( $consortia_opts as $co ) : ?>
												<option value="<?php echo esc_attr( $co ); ?>" <?php selected( $is_cons_other ? 'Other' : $consortia, $co ); ?>><?php echo esc_html( $co ); ?></option>
											<?php endforeach; ?>
										</select>
										<input type="text" name="consortia_other" id="tpd-dash-consortia-other" value="<?php echo esc_attr( $is_cons_other ? $consortia : '' ); ?>" placeholder="<?php esc_attr_e( 'Enter your Consortia name', 'tpd-tool' ); ?>" class="tpd-input" style="margin-top:6px; <?php echo $is_cons_other ? '' : 'display:none;'; ?>">
									</div>
								</div>

								<div style="margin-bottom:12px;">
									<label style="display:flex; align-items:center; gap:8px; font-weight:700; cursor:pointer;">
										<input type="checkbox" name="has_host" id="tpd-dash-has-host" value="1" <?php checked( $has_host, 'yes' ); ?>>
										<?php esc_html_e( 'Affiliated with a Host Agency', 'tpd-tool' ); ?>
									</label>
									<?php $is_host_other = $host_agency && ! in_array( $host_agency, $host_opts, true ); ?>
									<div id="tpd-dash-host-wrap" style="margin-top:8px; <?php echo ( 'yes' === $has_host ) ? '' : 'display:none;'; ?>">
										<select name="host_agency" id="tpd-dash-host-select" class="tpd-select">
											<option value=""><?php esc_html_e( '-- Select Host Agency --', 'tpd-tool' ); ?></option>
											<?php foreach ( $host_opts as $ho ) : ?>
												<option value="<?php echo esc_attr( $ho ); ?>" <?php selected( $is_host_other ? 'Other' : $host_agency, $ho ); ?>><?php echo esc_html( $ho ); ?></option>
											<?php endforeach; ?>
										</select>
										<input type="text" name="host_agency_other" id="tpd-dash-host-other" value="<?php echo esc_attr( $is_host_other ? $host_agency : '' ); ?>" placeholder="<?php esc_attr_e( 'Enter your Host Agency name', 'tpd-tool' ); ?>" class="tpd-input" style="margin-top:6px; <?php echo $is_host_other ? '' : 'display:none;'; ?>">
									</div>
								</div>

								<div>
									<label style="display:flex; align-items:center; gap:8px; font-weight:700; cursor:pointer;">
										<input type="checkbox" name="has_franchise" id="tpd-dash-has-franchise" value="1" <?php checked( $has_franchise, 'yes' ); ?>>
										<?php esc_html_e( 'Part of a Franchise', 'tpd-tool' ); ?>
									</label>
									<?php $is_fran_other = $franchise_val && ! in_array( $franchise_val, $franch_opts, true ); ?>
									<div id="tpd-dash-franchise-wrap" style="margin-top:8px; <?php echo ( 'yes' === $has_franchise ) ? '' : 'display:none;'; ?>">
										<select name="franchise" id="tpd-dash-franchise-select" class="tpd-select">
											<option value=""><?php esc_html_e( '-- Select Franchise --', 'tpd-tool' ); ?></option>
											<?php foreach ( $franch_opts as $fo ) : ?>
												<option value="<?php echo esc_attr( $fo ); ?>" <?php selected( $is_fran_other ? 'Other' : $franchise_val, $fo ); ?>><?php echo esc_html( $fo ); ?></option>
											<?php endforeach; ?>
										</select>
										<input type="text" name="franchise_other" id="tpd-dash-franchise-other" value="<?php echo esc_attr( $is_fran_other ? $franchise_val : '' ); ?>" placeholder="<?php esc_attr_e( 'Enter your Franchise name', 'tpd-tool' ); ?>" class="tpd-input" style="margin-top:6px; <?php echo $is_fran_other ? '' : 'display:none;'; ?>">
									</div>
								</div>
							</div>

							<div class="tpd-form-group mb-3">
								<label style="font-weight:700;"><?php esc_html_e( 'Industry Accreditation Type (Check all that apply) *', 'tpd-tool' ); ?></label>
								<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:10px; margin-top:8px;">
									<?php
									$acc_fields = array(
										'clia' => array( 'label' => __( 'CLIA #', 'tpd-tool' ), 'name' => 'clia_number', 'val' => $clia_num ),
										'iata' => array( 'label' => __( 'IATA #', 'tpd-tool' ), 'name' => 'iata_number', 'val' => $iata_num ),
										'arc'  => array( 'label' => __( 'ARC #', 'tpd-tool' ),  'name' => 'arc_number',  'val' => $arc_num ),
										'true' => array( 'label' => __( 'TRUE #', 'tpd-tool' ), 'name' => 'true_number', 'val' => $true_num ),
									);
									foreach ( $acc_fields as $ak => $acfg ) :
										$is_acc_checked = ( '' !== trim( (string) $acfg['val'] ) );
									?>
										<div style="border:1px solid #e7e3db; border-radius:8px; padding:10px 12px; background:#f3f4ee;">
											<input type="hidden" name="acc_<?php echo esc_attr( $ak ); ?>_present" value="1">
											<label style="display:flex; align-items:center; gap:8px; font-weight:700; font-size:13px; color:#111827; margin-bottom:6px; cursor:pointer;">
												<input type="checkbox" class="tpd-acc-toggle-cb" name="acc_<?php echo esc_attr( $ak ); ?>_checked" value="1" data-target="#tpd-acc-input-<?php echo esc_attr( $ak ); ?>" <?php checked( $is_acc_checked ); ?>>
												<span><?php echo esc_html( $acfg['label'] ); ?></span>
											</label>
											<input type="text" id="tpd-acc-input-<?php echo esc_attr( $ak ); ?>" name="<?php echo esc_attr( $acfg['name'] ); ?>" value="<?php echo esc_attr( $acfg['val'] ); ?>" placeholder="<?php echo esc_attr( sprintf( __( 'Enter %s', 'tpd-tool' ), $acfg['label'] ) ); ?>" class="tpd-input" style="background:#ffffff; <?php echo $is_acc_checked ? '' : 'display:none;'; ?>">
										</div>
									<?php endforeach; ?>
								</div>
							</div>
						</div>

						<!-- TAB 2: MY LISTING -->
						<div id="tpd-acct-sec-my-listing" class="tpd-acct-section" data-sec-pane="my-listing" style="display:none;">
							<h4 style="margin:0 0 14px; font-size:15.5px; font-weight:800; color:#111827;"><?php esc_html_e( '2. Public Directory Listing & Specialties', 'tpd-tool' ); ?></h4>

							<!-- Logo / Profile Picture Upload Card inside Tab 2 -->
							<div class="tpd-logo-upload-card" style="background:#ffffff; border:1px solid #e7e3db; border-radius:12px; padding:18px; margin-bottom:18px;">
								<label style="display:block; font-size:14px; font-weight:700; color:#111827; margin-bottom:10px;"><?php esc_html_e( 'Logo / Profile Picture Upload', 'tpd-tool' ); ?></label>
								<div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap:16px;">
									<div style="display:flex; align-items:center; gap:14px; background:#f3f4ee; border:1px solid #e7e3db; border-radius:10px; padding:12px;">
										<img id="tpd-tab2-preview-headshot" src="<?php echo esc_url( $avatar_src ); ?>" style="width:64px; height:64px; border-radius:50%; object-fit:cover; border:2px solid #d6d1c7;" alt="Profile Picture">
										<div>
											<strong style="display:block; font-size:13px; color:#111827; margin-bottom:4px;"><?php esc_html_e( 'Profile Picture / Headshot', 'tpd-tool' ); ?></strong>
											<button type="button" class="tpd-btn tpd-btn-sm" onclick="document.getElementById('tpd-file-headshot').click();" style="background:#236a7f; color:#fff; border:none; padding:6px 12px; border-radius:6px; font-weight:700; font-size:12px; cursor:pointer;"><i class="fa-solid fa-camera"></i> <?php esc_html_e( 'Upload Photo', 'tpd-tool' ); ?></button>
										</div>
									</div>
									<div style="display:flex; align-items:center; gap:14px; background:#f3f4ee; border:1px solid #e7e3db; border-radius:10px; padding:12px;">
										<div class="tpd-logo-preview-box" style="width:110px; height:64px; border:1.5px dashed #d6d1c7; border-radius:8px; background:#fff; display:flex; align-items:center; justify-content:center; overflow:hidden; padding:4px;">
											<img id="tpd-preview-logo" src="<?php echo esc_url( $logo_url ); ?>" style="max-width:100%; max-height:100%; object-fit:contain; <?php echo empty( $logo_url ) ? 'display:none;' : ''; ?>" alt="Agency Logo">
											<div id="tpd-logo-placeholder" style="text-align:center; color:#9ca3af; <?php echo ! empty( $logo_url ) ? 'display:none;' : ''; ?>">
												<i class="fa-regular fa-image" style="font-size:18px; display:block;"></i>
												<span style="font-size:10px;"><?php esc_html_e( 'No logo', 'tpd-tool' ); ?></span>
											</div>
										</div>
										<div>
											<strong style="display:block; font-size:13px; color:#111827; margin-bottom:4px;"><?php esc_html_e( 'Agency Brand Logo', 'tpd-tool' ); ?></strong>
											<input type="hidden" name="logo_url" id="tpd_logo_url" value="<?php echo esc_attr( $logo_url ); ?>">
											<input type="file" id="tpd-file-logo" accept="image/*" style="display:none;">
											<div style="display:flex; gap:6px; flex-wrap:wrap;">
												<button type="button" class="tpd-btn tpd-btn-sm" onclick="document.getElementById('tpd-file-logo').click();" style="background:#236a7f; color:#fff; border:none; padding:6px 12px; border-radius:6px; font-weight:700; font-size:12px; cursor:pointer;"><i class="fa-solid fa-cloud-arrow-up"></i> <?php esc_html_e( 'Upload Logo', 'tpd-tool' ); ?></button>
												<button type="button" class="tpd-btn tpd-btn-sm tpd-btn-outline" id="tpd-remove-logo-btn" style="padding:6px 10px; border-radius:6px; font-size:12px; <?php echo empty( $logo_url ) ? 'display:none;' : ''; ?>"><?php esc_html_e( 'Remove', 'tpd-tool' ); ?></button>
											</div>
										</div>
									</div>
								</div>
							</div>

							<!-- Public Visibility Yes/No Checkboxes (Consortia, Host Agency, Franchise) -->
							<div style="background:#f3f4ee; border:1px solid #e7e3db; border-radius:10px; padding:16px 18px; margin-bottom:18px;">
								<strong style="display:block; font-size:13.5px; color:#111827; margin-bottom:12px;"><?php esc_html_e( 'Public Affiliation Listing Preferences', 'tpd-tool' ); ?></strong>
								<div style="display:flex; flex-direction:column; gap:10px;">
									<?php
									$yn_affiliations = array(
										array(
											'name'  => 'list_consortia',
											'label' => __( 'Do you want to list your Consortia affiliation?', 'tpd-tool' ),
											'val'   => $list_consortia,
										),
										array(
											'name'  => 'list_host',
											'label' => __( 'Do you want to list your Host Agency affiliation?', 'tpd-tool' ),
											'val'   => $list_host,
										),
										array(
											'name'  => 'list_franchise',
											'label' => __( 'Do you want to list your Franchise affiliation?', 'tpd-tool' ),
											'val'   => $list_franchise,
										),
									);
									foreach ( $yn_affiliations as $yn_row ) :
										$is_yes = ( 'yes' === $yn_row['val'] );
									?>
										<div class="tpd-yn-group" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; background:#fff; border:1px solid #e7e3db; border-radius:8px; padding:10px 14px;">
											<span style="font-size:13px; font-weight:600; color:#2d3748;"><?php echo esc_html( $yn_row['label'] ); ?></span>
											<div style="display:flex; align-items:center; gap:14px;">
												<label style="display:inline-flex; align-items:center; gap:6px; font-size:13px; font-weight:700; color:#1e5d6f; cursor:pointer;">
													<input type="checkbox" class="tpd-yn-checkbox" name="<?php echo esc_attr( $yn_row['name'] ); ?>" value="yes" <?php checked( $is_yes ); ?>>
													<span><?php esc_html_e( 'Yes', 'tpd-tool' ); ?></span>
												</label>
												<label style="display:inline-flex; align-items:center; gap:6px; font-size:13px; font-weight:700; color:#6b7280; cursor:pointer;">
													<input type="checkbox" class="tpd-yn-checkbox" name="<?php echo esc_attr( $yn_row['name'] ); ?>" value="no" <?php checked( ! $is_yes ); ?>>
													<span><?php esc_html_e( 'No', 'tpd-tool' ); ?></span>
												</label>
											</div>
										</div>
									<?php endforeach; ?>
								</div>
								<div style="display:flex; gap:18px; align-items:center; margin-top:12px; padding-top:12px; border-top:1px solid #e7e3db;">
									<span style="font-size:12.5px; font-weight:700; color:#2d3748;"><?php esc_html_e( 'Consultation Fee:', 'tpd-tool' ); ?></span>
									<label style="display:flex; align-items:center; gap:6px; font-size:13px;"><input type="radio" name="consultation_fee" value="yes" <?php checked( $consult_fee, 'yes' ); ?>> <?php esc_html_e( 'Yes (consultation fee)', 'tpd-tool' ); ?></label>
									<label style="display:flex; align-items:center; gap:6px; font-size:13px;"><input type="radio" name="consultation_fee" value="no" <?php checked( $consult_fee, 'no' ); ?>> <?php esc_html_e( 'No (free first)', 'tpd-tool' ); ?></label>
								</div>
							</div>

							<div class="tpd-form-group mb-3">
								<label><?php esc_html_e( 'About Me Title', 'tpd-tool' ); ?></label>
								<input type="text" name="about_me_title" value="<?php echo esc_attr( $about_me_title ); ?>" placeholder="<?php esc_attr_e( 'e.g. Luxury Ocean & European River Cruise Specialist', 'tpd-tool' ); ?>" class="tpd-input" style="background:#eeece4;">
							</div>

							<div class="tpd-form-group mb-3">
								<label><?php esc_html_e( 'About Me Content *', 'tpd-tool' ); ?></label>
								<textarea name="bio" rows="5" class="tpd-textarea" placeholder="<?php esc_attr_e( 'Tell clients and supplier partners about your advisory expertise and travel philosophy...', 'tpd-tool' ); ?>"><?php echo esc_textarea( $bio_content ); ?></textarea>
							</div>

							<div class="tpd-form-group mb-3">
								<label><?php esc_html_e( 'Review Description (Shown above client reviews)', 'tpd-tool' ); ?></label>
								<textarea name="review_description" rows="2" class="tpd-textarea" placeholder="<?php esc_attr_e( 'Invite your travelers to share how you planned their trip...', 'tpd-tool' ); ?>"><?php echo esc_textarea( $review_desc ); ?></textarea>
							</div>

							<div class="tpd-form-group mb-3" style="<?php echo empty( $adv_limits['adjectives'] ) ? 'background:#f3f4ee; border:1px solid #e7e3db; border-radius:8px; padding:12px;' : ''; ?>">
								<label>
									<?php esc_html_e( 'Adjectives', 'tpd-tool' ); ?>
									<?php if ( empty( $adv_limits['adjectives'] ) ) : ?>
										<span class="tpd-badge tpd-badge-amber"><i class="fa-solid fa-lock"></i> Standard / Premium Only</span>
									<?php endif; ?>
								</label>
								<?php if ( ! empty( $adv_limits['adjectives'] ) ) : ?>
									<input type="text" name="adjectives" value="<?php echo esc_attr( $adjectives_val ); ?>" placeholder="<?php esc_attr_e( 'e.g. Detail-Oriented, Bespoke, Passionate', 'tpd-tool' ); ?>" class="tpd-input" style="background:#eeece4;">
								<?php else : ?>
									<input type="text" disabled value="<?php echo esc_attr( $adjectives_val ); ?>" placeholder="<?php esc_attr_e( '3 descriptive adjectives (locked on Basic — upgrade to Standard or Premium)', 'tpd-tool' ); ?>" class="tpd-input" style="background:#e7e3db; color:#9ca3af; cursor:not-allowed; border-color:#d6d1c7;">
									<p style="margin:6px 0 0; font-size:12px; color:#6b7280;"><?php esc_html_e( 'Upgrade to Standard or Premium to highlight 3 signature adjectives on your listing.', 'tpd-tool' ); ?> <a href="#" onclick="tpdSwitchAdvisorView('settings'); return false;" style="color:#236a7f; font-weight:700;"><?php esc_html_e( 'Upgrade Plan →', 'tpd-tool' ); ?></a></p>
								<?php endif; ?>
							</div>

							<!-- Specialties with Server & JS Cap (Basic: 5, Standard/Premium: 10) -->
							<div id="tpd-adv-specialties-wrap" data-max-specialties="<?php echo esc_attr( $max_specs ); ?>" style="border-top:1px solid #e7e3db; padding-top:18px; margin-top:18px;">
								<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px; flex-wrap:wrap; gap:8px;">
									<h5 style="margin:0; font-size:14.5px; font-weight:800; color:#111827;"><?php esc_html_e( 'Destination & Style Specialties', 'tpd-tool' ); ?></h5>
									<span style="font-size:12px; font-weight:700; color:#236a7f;"><?php printf( esc_html__( 'Max %d per category on %s plan', 'tpd-tool' ), (int) $max_specs, esc_html( $adv_tier_label ) ); ?></span>
								</div>

								<div class="tpd-form-group mb-3">
									<label><?php esc_html_e( 'Destinations', 'tpd-tool' ); ?> (<span id="tpd-dest-selected-cnt"><?php echo count( $saved_dests ); ?></span>/<?php echo (int) $max_specs; ?>)</label>
									<div style="max-height:280px; overflow-y:auto; border:1px solid #d6d1c7; border-radius:8px; padding:12px; background:#f3f4ee;">
										<?php foreach ( $dest_groups as $region_lbl => $region_countries ) : ?>
											<div style="margin-bottom:12px;">
												<strong style="display:block; font-size:12px; text-transform:uppercase; letter-spacing:0.04em; color:#236a7f; margin-bottom:6px; border-bottom:1px solid #e7e3db; padding-bottom:3px;"><?php echo esc_html( $region_lbl ); ?></strong>
												<div class="tpd-checkbox-grid" style="display:grid; grid-template-columns:repeat(auto-fill, minmax(185px, 1fr)); gap:6px;">
													<?php foreach ( $region_countries as $dc ) : ?>
														<label class="tpd-pill-checkbox" style="font-size:12px;">
															<input type="checkbox" class="tpd-adv-dest-cb" name="destinations[]" value="<?php echo esc_attr( $dc ); ?>" <?php checked( in_array( $dc, $saved_dests, true ) ); ?>>
															<span><?php echo esc_html( $dc ); ?></span>
														</label>
													<?php endforeach; ?>
												</div>
											</div>
										<?php endforeach; ?>
									</div>
								</div>

								<div class="tpd-form-group mb-3">
									<label><?php esc_html_e( 'Travel Styles', 'tpd-tool' ); ?> (<span id="tpd-style-selected-cnt"><?php echo count( $saved_styles ); ?></span>/<?php echo (int) $max_specs; ?>)</label>
									<div style="max-height:260px; overflow-y:auto; border:1px solid #d6d1c7; border-radius:8px; padding:12px; background:#f3f4ee;">
										<div class="tpd-checkbox-grid" style="display:grid; grid-template-columns:repeat(auto-fill, minmax(190px, 1fr)); gap:6px;">
											<?php foreach ( $all_styles_list as $sc ) : ?>
												<label class="tpd-pill-checkbox" style="font-size:12px;">
													<input type="checkbox" class="tpd-adv-style-cb" name="travel_styles[]" value="<?php echo esc_attr( $sc ); ?>" <?php checked( in_array( $sc, $saved_styles, true ) ); ?>>
													<span><?php echo esc_html( $sc ); ?></span>
												</label>
											<?php endforeach; ?>
										</div>
									</div>
								</div>

								<?php
								$saved_pref_arr = array_values( array_filter( array_map( 'trim', explode( ',', (string) $pref_suppliers ) ) ) );
								$saved_pref_lc  = array_map( 'strtolower', $saved_pref_arr );
								?>
								<div class="tpd-form-group mb-3">
									<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:6px;">
										<label style="margin:0;"><?php esc_html_e( 'Travel Specialties > Suppliers', 'tpd-tool' ); ?> (<span id="tpd-supp-selected-cnt"><?php echo count( $saved_pref_arr ); ?></span>/<?php echo (int) $max_specs; ?>)</label>
										<input type="text" id="tpd-adv-supp-picker-search" placeholder="<?php esc_attr_e( 'Filter directory suppliers...', 'tpd-tool' ); ?>" class="tpd-input" style="width:210px; padding:5px 10px; font-size:12px;">
									</div>
									<?php if ( ! empty( $supplier_posts ) ) : ?>
										<div id="tpd-adv-supp-picker-list" style="max-height:175px; overflow-y:auto; border:1px solid #d6d1c7; border-radius:8px; padding:10px 12px; background:#f3f4ee; margin-bottom:8px;">
											<div class="tpd-checkbox-grid" style="display:grid; grid-template-columns:repeat(auto-fill, minmax(195px, 1fr)); gap:6px;">
												<?php foreach ( $supplier_posts as $sp_opt ) :
													$sp_name = $sp_opt->post_title;
													$is_picked = in_array( strtolower( $sp_name ), $saved_pref_lc, true );
												?>
													<label class="tpd-pill-checkbox tpd-adv-supp-opt" data-name="<?php echo esc_attr( strtolower( $sp_name ) ); ?>" style="font-size:12px;">
														<input type="checkbox" class="tpd-adv-supp-cb" value="<?php echo esc_attr( $sp_name ); ?>" <?php checked( $is_picked ); ?>>
														<span><?php echo esc_html( $sp_name ); ?></span>
													</label>
												<?php endforeach; ?>
											</div>
										</div>
									<?php endif; ?>
									<input type="text" name="preferred_suppliers" id="tpd-adv-pref-suppliers-input" value="<?php echo esc_attr( $pref_suppliers ); ?>" placeholder="<?php printf( esc_attr__( 'Selected or custom suppliers (max %d comma-separated)', 'tpd-tool' ), (int) $max_specs ); ?>" class="tpd-input" style="background:#eeece4;">
								</div>

								<div class="tpd-form-group mb-3">
									<label><?php esc_html_e( 'Types of Travel', 'tpd-tool' ); ?></label>
									<input type="text" name="travel_types" value="<?php echo esc_attr( $travel_types_str ); ?>" placeholder="<?php esc_attr_e( 'e.g. FIT, Groups, Cruise, Safari', 'tpd-tool' ); ?>" class="tpd-input" style="background:#eeece4;">
								</div>
							</div>

							<!-- Branding: Banner Images (Preset Options + Featured Banner for Standard/Premium) -->
							<div style="border-top:1px solid #e7e3db; padding-top:18px; margin-top:14px;">
								<div class="tpd-banner-upload-card" style="background:#ffffff; border:1px solid #e7e3db; border-radius:12px; padding:18px;">
									<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
										<label style="margin:0; font-size:14px; font-weight:700; color:#111827;"><?php esc_html_e( 'Banner Images (Choose preset or featured banner)', 'tpd-tool' ); ?></label>
										<?php if ( empty( $adv_limits['featured_banners'] ) ) : ?>
											<span class="tpd-badge tpd-badge-amber"><i class="fa-solid fa-lock"></i> Featured Banner: Standard / Premium</span>
										<?php endif; ?>
									</div>
									<div style="border:1.5px dashed #d6d1c7; border-radius:10px; padding:14px; text-align:center; background:#f3f4ee; margin-bottom:14px;">
										<img id="tpd-preview-banner" src="<?php echo esc_url( $banner_url ?: $preset_banners[0] ); ?>" style="max-height:140px; width:100%; object-fit:cover; border-radius:8px; margin-bottom:10px;">
										<input type="hidden" name="banner_url" id="tpd_banner_url" value="<?php echo esc_attr( $banner_url ?: $preset_banners[0] ); ?>">
										<input type="file" id="tpd-file-banner" accept="image/*" style="display:none;">
										<?php if ( ! empty( $adv_limits['featured_banners'] ) ) : ?>
											<button type="button" class="tpd-btn tpd-btn-sm" onclick="document.getElementById('tpd-file-banner').click();" style="background:#236a7f; color:#fff; border:none; padding:8px 18px; border-radius:6px; font-weight:700; font-size:13px; cursor:pointer;"><i class="fa-solid fa-panorama"></i> <?php esc_html_e( 'Upload Featured Banner', 'tpd-tool' ); ?></button>
										<?php else : ?>
											<p style="margin:0; font-size:12px; color:#6b7280;"><?php esc_html_e( 'Choose one from the options provided below, or upgrade to Standard/Premium for custom featured banners.', 'tpd-tool' ); ?></p>
										<?php endif; ?>
									</div>
									<div style="display:grid; grid-template-columns: repeat(auto-fill, minmax(120px, 1fr)); gap:10px;">
										<?php foreach ( $preset_banners as $idx => $pb_url ) : ?>
											<label class="tpd-preset-banner-tile" style="position:relative; cursor:pointer; border-radius:8px; overflow:hidden; height:74px; border:2px solid <?php echo ( $banner_url === $pb_url ) ? '#236a7f' : 'transparent'; ?>;">
												<input type="radio" name="preset_banner_choice" value="<?php echo esc_url( $pb_url ); ?>" class="tpd-preset-banner-radio" <?php checked( $banner_url, $pb_url ); ?> style="position:absolute; top:5px; left:5px; z-index:2;">
												<img src="<?php echo esc_url( $pb_url ); ?>" alt="Banner <?php echo esc_attr( $idx + 1 ); ?>" style="width:100%; height:100%; object-fit:cover;">
											</label>
										<?php endforeach; ?>
									</div>
								</div>
							</div>
						</div>

						<!-- TAB 3: SOCIAL PROFILES -->
						<div id="tpd-acct-sec-social-profiles" class="tpd-acct-section" data-sec-pane="social-profiles" style="display:none;">
							<h4 style="margin:0 0 14px; font-size:15.5px; font-weight:800; color:#111827;"><?php esc_html_e( '3. Social Media Profile Links', 'tpd-tool' ); ?></h4>
							<div class="tpd-form-grid-2">
								<div class="tpd-form-group mb-3"><label><?php esc_html_e( 'Facebook', 'tpd-tool' ); ?></label><input type="url" name="social_facebook" value="<?php echo esc_attr( $fb_url ); ?>" placeholder="https://facebook.com/..." class="tpd-input" style="background:#eeece4;"></div>
								<div class="tpd-form-group mb-3"><label><?php esc_html_e( 'Twitter / X', 'tpd-tool' ); ?></label><input type="url" name="social_twitter" value="<?php echo esc_attr( $tw_url ); ?>" placeholder="https://x.com/..." class="tpd-input" style="background:#eeece4;"></div>
								<div class="tpd-form-group mb-3"><label><?php esc_html_e( 'YouTube', 'tpd-tool' ); ?></label><input type="url" name="social_youtube" value="<?php echo esc_attr( $yt_url ); ?>" placeholder="https://youtube.com/..." class="tpd-input" style="background:#eeece4;"></div>
								<div class="tpd-form-group mb-3"><label><?php esc_html_e( 'Instagram', 'tpd-tool' ); ?></label><input type="url" name="social_instagram" value="<?php echo esc_attr( $ig_url ); ?>" placeholder="https://instagram.com/..." class="tpd-input" style="background:#eeece4;"></div>
								<div class="tpd-form-group mb-3"><label><?php esc_html_e( 'TikTok', 'tpd-tool' ); ?></label><input type="url" name="social_tiktok" value="<?php echo esc_attr( $tt_url ); ?>" placeholder="https://tiktok.com/@..." class="tpd-input" style="background:#eeece4;"></div>
								<div class="tpd-form-group mb-3"><label><?php esc_html_e( 'LinkedIn', 'tpd-tool' ); ?></label><input type="url" name="social_linkedin" value="<?php echo esc_attr( $li_url ); ?>" placeholder="https://linkedin.com/in/..." class="tpd-input" style="background:#eeece4;"></div>
							</div>
						</div>

						<!-- TAB 4: CERTIFICATIONS & AFFILIATIONS (Standard+) -->
						<div id="tpd-acct-sec-certifications" class="tpd-acct-section" data-sec-pane="certifications" style="display:none;">
							<h4 style="margin:0 0 12px; font-size:15.5px; font-weight:800; color:#111827;"><?php esc_html_e( '4. Certifications, Conferences, Memberships & Accolades', 'tpd-tool' ); ?></h4>
							<?php if ( empty( $adv_limits['tab_certifications'] ) ) : ?>
								<div style="background:#fbf3ed; border:1px solid #f0d1bd; border-radius:10px; padding:20px; text-align:center;">
									<i class="fa-solid fa-lock" style="font-size:26px; color:#b8754c; margin-bottom:8px;"></i>
									<h5 style="margin:0 0 6px;"><?php esc_html_e( 'Standard & Premium Feature', 'tpd-tool' ); ?></h5>
									<p style="margin:0 0 12px; font-size:13px; color:#7a4429;"><?php esc_html_e( 'Showcase your specialist certifications, conferences attended, memberships, and awards on Standard or Premium.', 'tpd-tool' ); ?></p>
									<button type="button" class="tpd-btn tpd-btn-sm" onclick="tpdSwitchAdvisorView('settings');" style="background:#236a7f; color:#fff;"><?php esc_html_e( 'Upgrade Plan', 'tpd-tool' ); ?></button>
								</div>
							<?php else : ?>
								<div class="tpd-form-group mb-3"><label><?php esc_html_e( 'Specialist Certifications', 'tpd-tool' ); ?></label><textarea name="certifications_notes" rows="3" class="tpd-textarea" placeholder="<?php esc_attr_e( 'e.g. CTA, CTC, VTA, Destination Specialist certificates...', 'tpd-tool' ); ?>"><?php echo esc_textarea( $cert_notes ); ?></textarea></div>
								<div class="tpd-form-group mb-3"><label><?php esc_html_e( 'Industry Conferences Attended', 'tpd-tool' ); ?></label><textarea name="conferences_attended" rows="3" class="tpd-textarea" placeholder="<?php esc_attr_e( 'e.g. Virtuoso Travel Week, ASTA Global Convention...', 'tpd-tool' ); ?>"><?php echo esc_textarea( $conf_attended ); ?></textarea></div>
								<div class="tpd-form-group mb-3"><label><?php esc_html_e( 'Memberships & Associations', 'tpd-tool' ); ?></label><textarea name="memberships_list" rows="2" class="tpd-textarea" placeholder="<?php esc_attr_e( 'e.g. ASTA, CLIA Premier, IATAN...', 'tpd-tool' ); ?>"><?php echo esc_textarea( $memberships_list ); ?></textarea></div>
								<div class="tpd-form-group mb-3"><label><?php esc_html_e( 'Accolades & Industry Recognition', 'tpd-tool' ); ?></label><input type="text" name="accolades" value="<?php echo esc_attr( $accolades_text ); ?>" class="tpd-input" style="background:#eeece4;"></div>
								<div class="tpd-form-group mb-3"><label><?php esc_html_e( 'Portfolio & Signature Trip Highlights', 'tpd-tool' ); ?></label><textarea name="portfolio_highlights" rows="3" class="tpd-textarea"><?php echo esc_textarea( $portfolio_text ); ?></textarea></div>
							<?php endif; ?>
						</div>

						<!-- TAB 5: CURRENT PROMOTIONS (Standard+) -->
						<div id="tpd-acct-sec-promotions" class="tpd-acct-section" data-sec-pane="promotions" style="display:none;">
							<h4 style="margin:0 0 12px; font-size:15.5px; font-weight:800; color:#111827;"><?php esc_html_e( '5. Current Promotions', 'tpd-tool' ); ?></h4>
							<?php if ( empty( $adv_limits['tab_promotions'] ) ) : ?>
								<div style="background:#fbf3ed; border:1px solid #f0d1bd; border-radius:10px; padding:20px; text-align:center;">
									<i class="fa-solid fa-lock" style="font-size:26px; color:#b8754c; margin-bottom:8px;"></i>
									<h5 style="margin:0 0 6px;"><?php esc_html_e( 'Standard & Premium Feature', 'tpd-tool' ); ?></h5>
									<p style="margin:0 0 12px; font-size:13px; color:#7a4429;"><?php esc_html_e( 'Publish exclusive agency promotions and booking incentives on Standard or Premium.', 'tpd-tool' ); ?></p>
									<button type="button" class="tpd-btn tpd-btn-sm" onclick="tpdSwitchAdvisorView('settings');" style="background:#236a7f; color:#fff;"><?php esc_html_e( 'Upgrade Plan', 'tpd-tool' ); ?></button>
								</div>
							<?php else : ?>
								<input type="hidden" name="advisor_promotions_json" id="tpd-advisor-promotions-json" value="<?php echo esc_attr( wp_json_encode( $adv_promotions ) ); ?>">
								<div id="tpd-adv-promo-list" style="display:flex; flex-direction:column; gap:12px; margin-bottom:12px;">
									<?php foreach ( $adv_promotions as $pr ) : ?>
										<div class="tpd-adv-promo-row" style="border:1px solid #e7e3db; border-radius:8px; padding:12px; background:#f3f4ee;">
											<div class="tpd-form-grid-2">
												<input type="text" class="tpd-input tpd-adv-promo-title" value="<?php echo esc_attr( $pr['title'] ?? '' ); ?>" placeholder="<?php esc_attr_e( 'Promotion Title', 'tpd-tool' ); ?>">
												<input type="text" class="tpd-input tpd-adv-promo-dates" value="<?php echo esc_attr( $pr['dates'] ?? '' ); ?>" placeholder="<?php esc_attr_e( 'Offer Dates (e.g. Valid through Dec 31)', 'tpd-tool' ); ?>">
											</div>
											<textarea class="tpd-textarea tpd-adv-promo-details" rows="2" style="margin-top:8px;" placeholder="<?php esc_attr_e( 'Offer details...', 'tpd-tool' ); ?>"><?php echo esc_textarea( $pr['details'] ?? '' ); ?></textarea>
											<button type="button" class="tpd-btn tpd-btn-sm tpd-btn-outline tpd-remove-repeater-row" style="margin-top:6px; color:#dc2626;"><?php esc_html_e( 'Remove', 'tpd-tool' ); ?></button>
										</div>
									<?php endforeach; ?>
								</div>
								<button type="button" id="tpd-add-adv-promo-btn" class="tpd-btn tpd-btn-sm" style="background:#236a7f; color:#fff;"><i class="fa-solid fa-plus"></i> <?php esc_html_e( 'Add Promotion', 'tpd-tool' ); ?></button>
							<?php endif; ?>
						</div>

						<!-- TAB 6: TRAVEL JOURNAL (BLOGS) (Standard: 5 x 1 photo, Premium: 20 x 10 photos) -->
						<div id="tpd-acct-sec-blogs" class="tpd-acct-section" data-sec-pane="blogs" style="display:none;">
							<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
								<h4 style="margin:0; font-size:15.5px; font-weight:800; color:#111827;"><?php esc_html_e( '6. Travel Journal (Blogs)', 'tpd-tool' ); ?></h4>
								<?php if ( ! empty( $adv_limits['tab_blogs'] ) ) : ?>
									<span class="tpd-badge tpd-badge-blue"><?php printf( esc_html__( 'Max %d blogs (%d photos/blog)', 'tpd-tool' ), (int) $adv_limits['max_blogs'], (int) $adv_limits['max_photos_per_blog'] ); ?></span>
								<?php endif; ?>
							</div>
							<?php if ( empty( $adv_limits['tab_blogs'] ) ) : ?>
								<div style="background:#fbf3ed; border:1px solid #f0d1bd; border-radius:10px; padding:20px; text-align:center;">
									<i class="fa-solid fa-lock" style="font-size:26px; color:#b8754c; margin-bottom:8px;"></i>
									<h5 style="margin:0 0 6px;"><?php esc_html_e( 'Standard & Premium Feature', 'tpd-tool' ); ?></h5>
									<p style="margin:0 0 12px; font-size:13px; color:#7a4429;"><?php esc_html_e( 'Write travel stories & destination guides (5 blogs on Standard, 20 blogs on Premium).', 'tpd-tool' ); ?></p>
									<button type="button" class="tpd-btn tpd-btn-sm" onclick="tpdSwitchAdvisorView('settings');" style="background:#236a7f; color:#fff;"><?php esc_html_e( 'Upgrade Plan', 'tpd-tool' ); ?></button>
								</div>
							<?php else : ?>
								<input type="hidden" name="advisor_blogs_json" id="tpd-advisor-blogs-json" value="<?php echo esc_attr( wp_json_encode( $adv_blogs ) ); ?>">
								<div id="tpd-adv-blog-list" data-max-blogs="<?php echo (int) $adv_limits['max_blogs']; ?>" data-max-photos="<?php echo (int) $adv_limits['max_photos_per_blog']; ?>" style="display:flex; flex-direction:column; gap:14px; margin-bottom:12px;">
									<?php foreach ( $adv_blogs as $bl ) : $b_photos = ! empty( $bl['photos'] ) && is_array( $bl['photos'] ) ? $bl['photos'] : array(); ?>
										<div class="tpd-adv-blog-row" style="border:1px solid #e7e3db; border-radius:8px; padding:14px; background:#f3f4ee;">
											<input type="text" class="tpd-input tpd-adv-blog-title" value="<?php echo esc_attr( $bl['title'] ?? '' ); ?>" placeholder="<?php esc_attr_e( 'Blog Post Title', 'tpd-tool' ); ?>" style="margin-bottom:8px;">
											<textarea class="tpd-textarea tpd-adv-blog-content" rows="3" placeholder="<?php esc_attr_e( 'Article content...', 'tpd-tool' ); ?>"><?php echo esc_textarea( $bl['content'] ?? '' ); ?></textarea>
											<input type="text" class="tpd-input tpd-adv-blog-photos" value="<?php echo esc_attr( implode( ', ', $b_photos ) ); ?>" placeholder="<?php esc_attr_e( 'Photo URLs (comma-separated) or upload below', 'tpd-tool' ); ?>" style="margin-top:8px;">
											<div style="display:flex; gap:10px; align-items:center; margin-top:8px;">
												<input type="file" class="tpd-adv-blog-photo-upload" accept="image/*" style="font-size:12px;">
												<button type="button" class="tpd-btn tpd-btn-sm tpd-btn-outline tpd-remove-repeater-row" style="color:#dc2626; margin-left:auto;"><?php esc_html_e( 'Remove Post', 'tpd-tool' ); ?></button>
											</div>
										</div>
									<?php endforeach; ?>
								</div>
								<button type="button" id="tpd-add-adv-blog-btn" class="tpd-btn tpd-btn-sm" style="background:#236a7f; color:#fff;"><i class="fa-solid fa-plus"></i> <?php esc_html_e( 'Add Travel Journal Entry', 'tpd-tool' ); ?></button>
							<?php endif; ?>
						</div>

						<!-- TAB 7: TRAVEL HIGHLIGHTS (Standard: 1 vid, 5 albums x 10 photos; Premium: 5 vids, 10 albums x 20 photos) -->
						<div id="tpd-acct-sec-highlights" class="tpd-acct-section" data-sec-pane="highlights" style="display:none;">
							<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; flex-wrap:wrap; gap:8px;">
								<h4 style="margin:0; font-size:15.5px; font-weight:800; color:#111827;"><?php esc_html_e( '7. Travel Highlights (Videos & Photo Albums)', 'tpd-tool' ); ?></h4>
								<?php if ( ! empty( $adv_limits['tab_highlights'] ) ) : ?>
									<span class="tpd-badge tpd-badge-blue"><?php printf( esc_html__( 'Max %d Videos | %d Albums (%d photos/album)', 'tpd-tool' ), (int) $adv_limits['max_highlight_videos'], (int) $adv_limits['max_highlight_albums'], (int) $adv_limits['max_photos_per_album'] ); ?></span>
								<?php endif; ?>
							</div>
							<?php if ( empty( $adv_limits['tab_highlights'] ) ) : ?>
								<div style="background:#fbf3ed; border:1px solid #f0d1bd; border-radius:10px; padding:20px; text-align:center;">
									<i class="fa-solid fa-lock" style="font-size:26px; color:#b8754c; margin-bottom:8px;"></i>
									<h5 style="margin:0 0 6px;"><?php esc_html_e( 'Standard & Premium Feature', 'tpd-tool' ); ?></h5>
									<p style="margin:0 0 12px; font-size:13px; color:#7a4429;"><?php esc_html_e( 'Add Travel Highlight Videos and Photo Albums to showcase trips on Standard or Premium.', 'tpd-tool' ); ?></p>
									<button type="button" class="tpd-btn tpd-btn-sm" onclick="tpdSwitchAdvisorView('settings');" style="background:#236a7f; color:#fff;"><?php esc_html_e( 'Upgrade Plan', 'tpd-tool' ); ?></button>
								</div>
							<?php else : ?>
								<input type="hidden" name="highlight_videos_json" id="tpd-adv-hl-videos-json" value="<?php echo esc_attr( wp_json_encode( $hl_videos ) ); ?>">
								<input type="hidden" name="highlight_albums_json" id="tpd-adv-hl-albums-json" value="<?php echo esc_attr( wp_json_encode( $hl_albums ) ); ?>">

								<h5 style="margin:0 0 8px; font-size:14px; font-weight:700;"><?php esc_html_e( 'Highlight Videos', 'tpd-tool' ); ?></h5>
								<div id="tpd-adv-hl-video-list" data-max-videos="<?php echo (int) $adv_limits['max_highlight_videos']; ?>" style="display:flex; flex-direction:column; gap:8px; margin-bottom:10px;">
									<?php foreach ( $hl_videos as $hv ) : ?>
										<div class="tpd-adv-hl-video-row" style="display:flex; gap:8px; align-items:center;">
											<input type="text" class="tpd-input tpd-hl-vid-title" value="<?php echo esc_attr( $hv['title'] ?? '' ); ?>" placeholder="<?php esc_attr_e( 'Video Title', 'tpd-tool' ); ?>" style="flex:1;">
											<input type="url" class="tpd-input tpd-hl-vid-url" value="<?php echo esc_attr( $hv['url'] ?? '' ); ?>" placeholder="<?php esc_attr_e( 'YouTube / Vimeo URL', 'tpd-tool' ); ?>" style="flex:1.4;">
											<button type="button" class="tpd-btn tpd-btn-sm tpd-btn-outline tpd-remove-repeater-row" style="color:#dc2626;">✕</button>
										</div>
									<?php endforeach; ?>
								</div>
								<button type="button" id="tpd-add-hl-video-btn" class="tpd-btn tpd-btn-sm tpd-btn-outline mb-3"><i class="fa-solid fa-video"></i> <?php esc_html_e( 'Add Highlight Video', 'tpd-tool' ); ?></button>

								<h5 style="margin:14px 0 8px; font-size:14px; font-weight:700;"><?php esc_html_e( 'Photo Albums', 'tpd-tool' ); ?></h5>
								<div id="tpd-adv-hl-album-list" data-max-albums="<?php echo (int) $adv_limits['max_highlight_albums']; ?>" data-max-photos="<?php echo (int) $adv_limits['max_photos_per_album']; ?>" style="display:flex; flex-direction:column; gap:10px; margin-bottom:10px;">
									<?php foreach ( $hl_albums as $ha ) : $al_photos = ! empty( $ha['photos'] ) && is_array( $ha['photos'] ) ? $ha['photos'] : array(); ?>
										<div class="tpd-adv-hl-album-row" style="border:1px solid #e7e3db; border-radius:8px; padding:12px; background:#f3f4ee;">
											<input type="text" class="tpd-input tpd-hl-album-title" value="<?php echo esc_attr( $ha['title'] ?? '' ); ?>" placeholder="<?php esc_attr_e( 'Album Title (e.g. Amalfi Coast FAM)', 'tpd-tool' ); ?>" style="margin-bottom:6px;">
											<input type="text" class="tpd-input tpd-hl-album-photos" value="<?php echo esc_attr( implode( ', ', $al_photos ) ); ?>" placeholder="<?php esc_attr_e( 'Image URLs (comma-separated) or upload below', 'tpd-tool' ); ?>">
											<div style="display:flex; gap:10px; align-items:center; margin-top:6px;">
												<input type="file" class="tpd-adv-album-photo-upload" accept="image/*" style="font-size:12px;">
												<button type="button" class="tpd-btn tpd-btn-sm tpd-btn-outline tpd-remove-repeater-row" style="color:#dc2626; margin-left:auto;"><?php esc_html_e( 'Remove Album', 'tpd-tool' ); ?></button>
											</div>
										</div>
									<?php endforeach; ?>
								</div>
								<button type="button" id="tpd-add-hl-album-btn" class="tpd-btn tpd-btn-sm tpd-btn-outline mb-3"><i class="fa-solid fa-images"></i> <?php esc_html_e( 'Add Photo Album', 'tpd-tool' ); ?></button>

								<hr style="border-color:#e7e3db; margin:16px 0;">
								<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
									<h5 style="margin:0; font-size:14px; font-weight:700;"><?php esc_html_e( 'Quick Profile Showcase Gallery', 'tpd-tool' ); ?></h5>
									<div>
										<input type="file" id="tpd-file-advisor-gallery" accept="image/*" multiple style="display:none;">
										<button type="button" class="tpd-btn tpd-btn-sm" onclick="document.getElementById('tpd-file-advisor-gallery').click();" style="background:#236a7f; color:#fff;"><i class="fa-solid fa-cloud-arrow-up"></i> <?php esc_html_e( '+ Upload Gallery Photos', 'tpd-tool' ); ?></button>
									</div>
								</div>
								<div id="tpd-advisor-gallery-empty" style="text-align:center; padding:20px; background:#f3f4ee; border:1.5px dashed #d6d1c7; border-radius:10px; <?php echo ! empty( $gallery_images ) ? 'display:none;' : ''; ?>">
									<span style="font-size:12.5px; color:#6b7280;"><?php esc_html_e( 'No showcase gallery photos uploaded yet.', 'tpd-tool' ); ?></span>
								</div>
								<div id="tpd-advisor-gallery-grid" class="tpd-gallery-grid" style="display:grid; grid-template-columns: repeat(auto-fill, minmax(120px, 1fr)); gap:10px;">
									<?php foreach ( $gallery_images as $g_url ) : ?>
										<div class="tpd-gallery-item" data-url="<?php echo esc_url( $g_url ); ?>">
											<img src="<?php echo esc_url( $g_url ); ?>" class="tpd-gallery-thumb" alt="Gallery Photo">
											<input type="hidden" name="gallery_images[]" value="<?php echo esc_url( $g_url ); ?>">
											<button type="button" class="tpd-gallery-remove-btn tpd-remove-gallery-item-btn" title="<?php esc_attr_e( 'Remove photo', 'tpd-tool' ); ?>"><i class="fa-solid fa-xmark"></i></button>
										</div>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>
						</div>

						<!-- TAB 8: FAQs (Standard+) -->
						<div id="tpd-acct-sec-faqs" class="tpd-acct-section" data-sec-pane="faqs" style="display:none;">
							<h4 style="margin:0 0 12px; font-size:15.5px; font-weight:800; color:#111827;"><?php esc_html_e( '8. Frequently Asked Questions', 'tpd-tool' ); ?></h4>
							<?php if ( empty( $adv_limits['tab_faqs'] ) ) : ?>
								<div style="background:#fbf3ed; border:1px solid #f0d1bd; border-radius:10px; padding:20px; text-align:center;">
									<i class="fa-solid fa-lock" style="font-size:26px; color:#b8754c; margin-bottom:8px;"></i>
									<h5 style="margin:0 0 6px;"><?php esc_html_e( 'Standard & Premium Feature', 'tpd-tool' ); ?></h5>
									<p style="margin:0 0 12px; font-size:13px; color:#7a4429;"><?php esc_html_e( 'Add custom FAQs for prospective travelers on Standard or Premium.', 'tpd-tool' ); ?></p>
									<button type="button" class="tpd-btn tpd-btn-sm" onclick="tpdSwitchAdvisorView('settings');" style="background:#236a7f; color:#fff;"><?php esc_html_e( 'Upgrade Plan', 'tpd-tool' ); ?></button>
								</div>
							<?php else : ?>
								<input type="hidden" name="advisor_faqs_json" id="tpd-adv-faqs-json" value="<?php echo esc_attr( wp_json_encode( $adv_faqs ) ); ?>">
								<div id="tpd-adv-faq-list" style="display:flex; flex-direction:column; gap:10px; margin-bottom:12px;">
									<?php foreach ( $adv_faqs as $fq ) : ?>
										<div class="tpd-adv-faq-row" style="border:1px solid #e7e3db; border-radius:8px; padding:12px; background:#f3f4ee;">
											<input type="text" class="tpd-input tpd-adv-faq-q" value="<?php echo esc_attr( $fq['question'] ?? '' ); ?>" placeholder="<?php esc_attr_e( 'Question', 'tpd-tool' ); ?>" style="margin-bottom:6px;">
											<textarea class="tpd-textarea tpd-adv-faq-a" rows="2" placeholder="<?php esc_attr_e( 'Answer', 'tpd-tool' ); ?>"><?php echo esc_textarea( $fq['answer'] ?? '' ); ?></textarea>
											<button type="button" class="tpd-btn tpd-btn-sm tpd-btn-outline tpd-remove-repeater-row" style="margin-top:6px; color:#dc2626;"><?php esc_html_e( 'Remove', 'tpd-tool' ); ?></button>
										</div>
									<?php endforeach; ?>
								</div>
								<button type="button" id="tpd-add-adv-faq-btn" class="tpd-btn tpd-btn-sm" style="background:#236a7f; color:#fff;"><i class="fa-solid fa-plus"></i> <?php esc_html_e( 'Add FAQ', 'tpd-tool' ); ?></button>
							<?php endif; ?>
						</div>

						<!-- TAB 9: GROUP PAGES (Premium Only) -->
						<div id="tpd-acct-sec-group-pages" class="tpd-acct-section" data-sec-pane="group-pages" style="display:none;">
							<h4 style="margin:0 0 12px; font-size:15.5px; font-weight:800; color:#111827;"><?php esc_html_e( '9. Dedicated Hosted Group Pages', 'tpd-tool' ); ?></h4>
							<?php if ( empty( $adv_limits['tab_group_pages'] ) ) : ?>
								<div style="background:#f5f3ff; border:1px solid #ddd6fe; border-radius:10px; padding:20px; text-align:center;">
									<i class="fa-solid fa-crown" style="font-size:26px; color:#7c3aed; margin-bottom:8px;"></i>
									<h5 style="margin:0 0 6px;"><?php esc_html_e( 'Premium Plan Feature', 'tpd-tool' ); ?></h5>
									<p style="margin:0 0 12px; font-size:13px; color:#5b21b6;"><?php esc_html_e( 'Create hosted group trip landing pages with built-in inquiry forms on the Premium plan.', 'tpd-tool' ); ?></p>
									<button type="button" class="tpd-btn tpd-btn-sm" onclick="tpdSwitchAdvisorView('settings');" style="background:#7c3aed; color:#fff;"><?php esc_html_e( 'Upgrade to Premium', 'tpd-tool' ); ?></button>
								</div>
							<?php else : ?>
								<input type="hidden" name="group_pages_json" id="tpd-adv-group-pages-json" value="<?php echo esc_attr( wp_json_encode( $group_pages ) ); ?>">
								<div id="tpd-adv-group-list" style="display:flex; flex-direction:column; gap:12px; margin-bottom:12px;">
									<?php foreach ( $group_pages as $gp ) : ?>
										<div class="tpd-adv-group-row" style="border:1px solid #e7e3db; border-radius:8px; padding:12px; background:#f3f4ee;">
											<div class="tpd-form-grid-2">
												<input type="text" class="tpd-input tpd-gp-title" value="<?php echo esc_attr( $gp['title'] ?? '' ); ?>" placeholder="<?php esc_attr_e( 'Group Trip Title', 'tpd-tool' ); ?>">
												<input type="text" class="tpd-input tpd-gp-dest" value="<?php echo esc_attr( $gp['destination'] ?? '' ); ?>" placeholder="<?php esc_attr_e( 'Destination', 'tpd-tool' ); ?>">
											</div>
											<input type="text" class="tpd-input tpd-gp-dates" value="<?php echo esc_attr( $gp['dates'] ?? '' ); ?>" placeholder="<?php esc_attr_e( 'Departure / Return Dates', 'tpd-tool' ); ?>" style="margin-top:8px;">
											<textarea class="tpd-textarea tpd-gp-summary" rows="2" style="margin-top:8px;" placeholder="<?php esc_attr_e( 'Itinerary summary & inclusions...', 'tpd-tool' ); ?>"><?php echo esc_textarea( $gp['summary'] ?? '' ); ?></textarea>
											<div style="display:flex; justify-content:space-between; align-items:center; margin-top:8px;">
												<label style="font-size:12.5px; font-weight:600;"><input type="checkbox" class="tpd-gp-inquiry" <?php checked( ! empty( $gp['inquiry_form'] ) ); ?>> <?php esc_html_e( 'Include Group Inquiry Form', 'tpd-tool' ); ?></label>
												<button type="button" class="tpd-btn tpd-btn-sm tpd-btn-outline tpd-remove-repeater-row" style="color:#dc2626;"><?php esc_html_e( 'Remove', 'tpd-tool' ); ?></button>
											</div>
										</div>
									<?php endforeach; ?>
								</div>
								<button type="button" id="tpd-add-adv-group-btn" class="tpd-btn tpd-btn-sm" style="background:#236a7f; color:#fff;"><i class="fa-solid fa-plus"></i> <?php esc_html_e( 'Add Group Page', 'tpd-tool' ); ?></button>
							<?php endif; ?>
						</div>

						<!-- TAB 10: CUSTOM LINKS (Premium Only) -->
						<div id="tpd-acct-sec-custom-links" class="tpd-acct-section" data-sec-pane="custom-links" style="display:none;">
							<h4 style="margin:0 0 12px; font-size:15.5px; font-weight:800; color:#111827;"><?php esc_html_e( '10. Custom Links', 'tpd-tool' ); ?></h4>
							<?php if ( empty( $adv_limits['tab_custom_links'] ) ) : ?>
								<div style="background:#f5f3ff; border:1px solid #ddd6fe; border-radius:10px; padding:20px; text-align:center;">
									<i class="fa-solid fa-crown" style="font-size:26px; color:#7c3aed; margin-bottom:8px;"></i>
									<h5 style="margin:0 0 6px;"><?php esc_html_e( 'Premium Plan Feature', 'tpd-tool' ); ?></h5>
									<p style="margin:0 0 12px; font-size:13px; color:#5b21b6;"><?php esc_html_e( 'Add custom booking calendars, newsletter signups, and external URLs on Premium.', 'tpd-tool' ); ?></p>
									<button type="button" class="tpd-btn tpd-btn-sm" onclick="tpdSwitchAdvisorView('settings');" style="background:#7c3aed; color:#fff;"><?php esc_html_e( 'Upgrade to Premium', 'tpd-tool' ); ?></button>
								</div>
							<?php else : ?>
								<input type="hidden" name="custom_links_json" id="tpd-adv-custom-links-json" value="<?php echo esc_attr( wp_json_encode( $custom_links ) ); ?>">
								<div id="tpd-adv-links-list" style="display:flex; flex-direction:column; gap:8px; margin-bottom:12px;">
									<?php foreach ( $custom_links as $cl ) : ?>
										<div class="tpd-adv-link-row" style="display:flex; gap:8px; align-items:center;">
											<input type="text" class="tpd-input tpd-cl-label" value="<?php echo esc_attr( $cl['label'] ?? '' ); ?>" placeholder="<?php esc_attr_e( 'Button Label (e.g. Book a Consultation)', 'tpd-tool' ); ?>" style="flex:1;">
											<input type="url" class="tpd-input tpd-cl-url" value="<?php echo esc_attr( $cl['url'] ?? '' ); ?>" placeholder="https://..." style="flex:1.4;">
											<button type="button" class="tpd-btn tpd-btn-sm tpd-btn-outline tpd-remove-repeater-row" style="color:#dc2626;">✕</button>
										</div>
									<?php endforeach; ?>
								</div>
								<button type="button" id="tpd-add-adv-link-btn" class="tpd-btn tpd-btn-sm" style="background:#236a7f; color:#fff;"><i class="fa-solid fa-plus"></i> <?php esc_html_e( 'Add Custom Link', 'tpd-tool' ); ?></button>
							<?php endif; ?>
						</div>

						<!-- TAB 11: REVIEWS (Basic Read-Only | Standard Engage | Premium Annual Dispute max 5/yr) -->
						<div id="tpd-acct-sec-reviews" class="tpd-acct-section" data-sec-pane="reviews" style="display:none;">
							<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; flex-wrap:wrap; gap:8px;">
								<h4 style="margin:0; font-size:15.5px; font-weight:800; color:#111827;"><?php esc_html_e( '11. Client Reviews & Responses', 'tpd-tool' ); ?></h4>
								<?php
								$rev_mode    = $adv_limits['reviews_mode'] ?? 'readonly';
								$used_disp   = (int) get_user_meta( $current_user_id, 'tpd_disputes_used_' . gmdate( 'Y' ), true );
								$max_disp    = (int) ( $adv_limits['max_disputes_year'] ?? 0 );
								?>
								<span class="tpd-badge <?php echo 'readonly' === $rev_mode ? 'tpd-badge-amber' : 'tpd-badge-green'; ?>">
									<?php
									if ( 'dispute' === $rev_mode ) {
										printf( esc_html__( 'Engage + Dispute (%d/%d disputes left this year)', 'tpd-tool' ), max( 0, $max_disp - $used_disp ), $max_disp );
									} elseif ( 'engage' === $rev_mode ) {
										esc_html_e( 'Reply Enabled (Standard/Premium)', 'tpd-tool' );
									} else {
										esc_html_e( 'Read-Only on Basic Plan', 'tpd-tool' );
									}
									?>
								</span>
							</div>
							<?php if ( empty( $adv_reviews ) ) : ?>
								<div style="padding:24px; text-align:center; background:#f3f4ee; border:1px dashed #d6d1c7; border-radius:10px; color:#6b7280;">
									<i class="fa-regular fa-star" style="font-size:28px; margin-bottom:8px; display:block;"></i>
									<?php esc_html_e( 'No client reviews have been submitted for your profile yet.', 'tpd-tool' ); ?>
								</div>
							<?php else : ?>
								<div style="display:flex; flex-direction:column; gap:12px;">
									<?php foreach ( $adv_reviews as $r_id => $rev ) : ?>
										<div style="border:1px solid #e7e3db; border-radius:8px; padding:14px; background:#ffffff;">
											<div style="display:flex; justify-content:space-between; margin-bottom:6px;">
												<strong><?php echo esc_html( $rev['author'] ?? 'Verified Traveler' ); ?></strong>
												<span style="color:#c98a62;"><?php echo str_repeat( '★', max( 1, min( 5, (int) ( $rev['rating'] ?? 5 ) ) ) ); ?></span>
											</div>
											<p style="margin:0 0 8px; font-size:13px; color:#2d3748;"><?php echo esc_html( $rev['comment'] ?? '' ); ?></p>
											<?php if ( ! empty( $rev['reply'] ) ) : ?>
												<div style="background:#f0fdf4; border-left:3px solid #16a34a; padding:8px 12px; font-size:12.5px; margin-bottom:8px;">
													<strong><?php esc_html_e( 'Your Reply:', 'tpd-tool' ); ?></strong> <?php echo esc_html( $rev['reply'] ); ?>
												</div>
											<?php endif; ?>
											<?php if ( 'readonly' !== $rev_mode ) : ?>
												<div style="display:flex; gap:8px; flex-wrap:wrap; margin-top:8px;">
													<input type="text" class="tpd-input tpd-rev-note-input" placeholder="<?php esc_attr_e( 'Write your response or dispute explanation...', 'tpd-tool' ); ?>" style="flex:1; min-width:200px;">
													<button type="button" class="tpd-btn tpd-btn-sm tpd-adv-rev-act-btn" data-op="reply" data-review-id="<?php echo esc_attr( $rev['id'] ?? $r_id ); ?>" style="background:#236a7f; color:#fff;"><?php esc_html_e( 'Reply', 'tpd-tool' ); ?></button>
													<?php if ( 'dispute' === $rev_mode ) : ?>
														<button type="button" class="tpd-btn tpd-btn-sm tpd-btn-outline tpd-adv-rev-act-btn" data-op="dispute" data-review-id="<?php echo esc_attr( $rev['id'] ?? $r_id ); ?>" style="color:#b91c1c; border-color:#fca5a5;"><?php esc_html_e( 'Dispute', 'tpd-tool' ); ?></button>
													<?php endif; ?>
												</div>
											<?php endif; ?>
										</div>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>
						</div>

						<!-- TAB 12: ADDITIONAL (Premium Only - 7 Add-Ons) -->
						<div id="tpd-acct-sec-additional" class="tpd-acct-section" data-sec-pane="additional" style="display:none;">
							<h4 style="margin:0 0 12px; font-size:15.5px; font-weight:800; color:#111827;"><?php esc_html_e( '12. Additional Premium Narrative Sections', 'tpd-tool' ); ?></h4>
							<?php if ( empty( $adv_limits['tab_additional'] ) ) : ?>
								<div style="background:#f5f3ff; border:1px solid #ddd6fe; border-radius:10px; padding:20px; text-align:center;">
									<i class="fa-solid fa-crown" style="font-size:26px; color:#7c3aed; margin-bottom:8px;"></i>
									<h5 style="margin:0 0 6px;"><?php esc_html_e( 'Premium Plan Feature', 'tpd-tool' ); ?></h5>
									<p style="margin:0 0 12px; font-size:13px; color:#5b21b6;"><?php esc_html_e( 'Unlock Recent & Upcoming Trips, Expertise Map Notes, Travel Tips, and Ideal Traveler profiles on Premium.', 'tpd-tool' ); ?></p>
									<button type="button" class="tpd-btn tpd-btn-sm" onclick="tpdSwitchAdvisorView('settings');" style="background:#7c3aed; color:#fff;"><?php esc_html_e( 'Upgrade to Premium', 'tpd-tool' ); ?></button>
								</div>
							<?php else : ?>
								<?php
								$addon_fields_ui = array(
									'recent_trips_taken'        => array( 'label' => __( 'Recent Trips Taken', 'tpd-tool' ), 'meta' => 'tpd_recent_trips_taken' ),
									'upcoming_trips'            => array( 'label' => __( 'Upcoming Trips', 'tpd-tool' ), 'meta' => 'tpd_upcoming_trips' ),
									'travel_styles_notes'       => array( 'label' => __( 'Travel Styles Deep-Dive', 'tpd-tool' ), 'meta' => 'tpd_travel_styles_notes' ),
									'recent_trips_planned'      => array( 'label' => __( 'Recent Trips Planned for Clients', 'tpd-tool' ), 'meta' => 'tpd_recent_trips_planned' ),
									'destination_expertise_map' => array( 'label' => __( 'Destination Expertise & Interactive Map Notes', 'tpd-tool' ), 'meta' => 'tpd_destination_expertise_map' ),
									'travel_tips'               => array( 'label' => __( 'Pro Travel Tips for Clients', 'tpd-tool' ), 'meta' => 'tpd_travel_tips' ),
									'ideal_traveler'            => array( 'label' => __( 'Who Is Your Ideal Traveler?', 'tpd-tool' ), 'meta' => 'tpd_ideal_traveler' ),
								);
								foreach ( $addon_fields_ui as $f_name => $f_cfg ) :
									$f_val = $advisor_post_id ? (string) get_post_meta( $advisor_post_id, $f_cfg['meta'], true ) : '';
								?>
									<div class="tpd-form-group mb-3">
										<label><?php echo esc_html( $f_cfg['label'] ); ?></label>
										<textarea name="<?php echo esc_attr( $f_name ); ?>" rows="3" class="tpd-textarea"><?php echo esc_textarea( $f_val ); ?></textarea>
									</div>
								<?php endforeach; ?>
							<?php endif; ?>
						</div>

						<!-- Dynamic ACF Field Groups & Admin Custom Fields Bridge -->
						<?php
						if ( class_exists( 'TPD_Tool_CPT' ) ) {
							TPD_Tool_CPT::render_dynamic_fields_html( 'travel_advisor', $advisor_post_id, $current_user_id, 'dashboard' );
						}
						?>

						<div id="tpd-advisor-profile-status" class="tpd-reg-status" style="display:none; margin-top:16px;"></div>

						<div class="mt-4" style="text-align:right; border-top:1px solid #e7e3db; padding-top:18px;">
							<button type="submit" class="tpd-btn" id="tpd-save-advisor-profile-btn" style="background:#236a7f; color:#ffffff; border:none; padding:12px 32px; border-radius:6px; font-weight:700; cursor:pointer;">
								<i class="fa-solid fa-floppy-disk"></i> <?php esc_html_e( 'Submit & Save Profile', 'tpd-tool' ); ?>
							</button>
						</div>
					</form>
				</div>
			</div>

			<!-- VIEW 3: SEARCH SUPPLIERS DIRECTORY -->
			<div id="tpd-view-suppliers" class="tpd-tab-panel">
				<div class="tpd-card-box">
					<div class="tpd-ss-header mb-3" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
						<div>
							<h3 style="margin:0;"><i class="fa-solid fa-magnifying-glass text-blue"></i> <?php esc_html_e( 'Supplier Partner Directory', 'tpd-tool' ); ?></h3>
							<span class="text-muted" id="tpd-dir-count-label" style="font-size:12.5px;"><?php printf( esc_html__( '%d Active Partner Brands · Sorted: Preferred (Premium) → Partner (Standard) → Basic', 'tpd-tool' ), count( $supplier_posts ) ); ?></span>
						</div>
						<div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap; font-size:11.5px; font-weight:700;">
							<span style="display:inline-flex; align-items:center; gap:5px; color:#9a5b3a;"><span style="width:10px; height:10px; border-radius:3px; border:2px solid #c98a62; display:inline-block;"></span> <?php esc_html_e( 'Preferred (Premium)', 'tpd-tool' ); ?></span>
							<span style="display:inline-flex; align-items:center; gap:5px; color:#236a7f;"><span style="width:10px; height:10px; border-radius:3px; border:2px solid #236a7f; display:inline-block;"></span> <?php esc_html_e( 'Partner (Standard)', 'tpd-tool' ); ?></span>
							<span style="display:inline-flex; align-items:center; gap:5px; color:#475569;"><span style="width:10px; height:10px; border-radius:3px; border:2px solid #cbd5e1; display:inline-block;"></span> <?php esc_html_e( 'Basic', 'tpd-tool' ); ?></span>
						</div>
					</div>

					<!-- Enhanced Search & Multi-Facet Filter Bar -->
					<div class="tpd-directory-filter-card">
						<div class="tpd-directory-filter-grid">
							<div class="tpd-ss-input-wrap" style="background:#fff; border:1px solid #d6d1c7; border-radius:8px;">
								<i class="fa-solid fa-magnifying-glass"></i>
								<input type="text" placeholder="<?php esc_attr_e( 'Search partner brand, destination, or keywords...', 'tpd-tool' ); ?>" id="tpd-directory-keyword-input">
							</div>
							<select id="tpd-directory-cat-select" class="tpd-input" style="padding:9px 12px; background:#fff; border:1px solid #d6d1c7; border-radius:8px; font-size:13px;">
								<option value=""><?php esc_html_e( 'All Supplier Types', 'tpd-tool' ); ?></option>
								<?php
								$dir_categories = class_exists( 'TPD_Tool_Settings' ) ? TPD_Tool_Settings::get_supplier_types_list() : array();
								foreach ( $dir_categories as $dcat ) :
								?>
									<option value="<?php echo esc_attr( $dcat ); ?>"><?php echo esc_html( $dcat ); ?></option>
								<?php endforeach; ?>
							</select>
							<select id="tpd-directory-dest-select" class="tpd-input" style="padding:9px 12px; background:#fff; border:1px solid #d6d1c7; border-radius:8px; font-size:13px;">
								<option value=""><?php esc_html_e( 'All Destinations', 'tpd-tool' ); ?></option>
								<option value="Caribbean"><?php esc_html_e( 'Caribbean', 'tpd-tool' ); ?></option>
								<option value="Europe"><?php esc_html_e( 'Europe', 'tpd-tool' ); ?></option>
								<option value="North America"><?php esc_html_e( 'North America', 'tpd-tool' ); ?></option>
								<option value="Central & South America"><?php esc_html_e( 'Central & South America', 'tpd-tool' ); ?></option>
								<option value="Asia & Pacific"><?php esc_html_e( 'Asia & Pacific', 'tpd-tool' ); ?></option>
								<option value="Africa & Middle East"><?php esc_html_e( 'Africa & Middle East', 'tpd-tool' ); ?></option>
								<option value="Polar"><?php esc_html_e( 'Polar / Arctic & Antarctica', 'tpd-tool' ); ?></option>
							</select>
							<select id="tpd-directory-style-select" class="tpd-input" style="padding:9px 12px; background:#fff; border:1px solid #d6d1c7; border-radius:8px; font-size:13px;">
								<option value=""><?php esc_html_e( 'All Travel Styles', 'tpd-tool' ); ?></option>
								<?php
								$dir_styles = class_exists( 'TPD_Tool_Settings' ) ? TPD_Tool_Settings::get_travel_styles_list() : array();
								foreach ( $dir_styles as $dsty ) :
								?>
									<option value="<?php echo esc_attr( $dsty ); ?>"><?php echo esc_html( $dsty ); ?></option>
								<?php endforeach; ?>
							</select>
							<select id="tpd-directory-tier-select" class="tpd-input" style="padding:9px 12px; background:#fff; border:1px solid #d6d1c7; border-radius:8px; font-size:13px;">
								<option value=""><?php esc_html_e( 'All Tiers', 'tpd-tool' ); ?></option>
								<option value="premium"><?php esc_html_e( 'Preferred (Premium)', 'tpd-tool' ); ?></option>
								<option value="standard"><?php esc_html_e( 'Partner (Standard)', 'tpd-tool' ); ?></option>
								<option value="basic"><?php esc_html_e( 'Basic', 'tpd-tool' ); ?></option>
							</select>
							<button type="button" id="tpd-reset-dir-filters" class="tpd-btn tpd-btn-sm tpd-btn-outline" style="border-radius:8px; font-size:12.5px; padding:9px 14px; background:#fff; white-space:nowrap;">
								<i class="fa-solid fa-rotate-left"></i> <?php esc_html_e( 'Reset', 'tpd-tool' ); ?>
							</button>
						</div>
					</div>

					<!-- Directory Grid (Sorted: Premium first, Standard second, Basic third; outlined by tier color) -->
					<?php
					$sorted_suppliers = $supplier_posts;
					usort( $sorted_suppliers, function( $a, $b ) {
						$tier_weights = array( 'premium' => 3, 'standard' => 2, 'basic' => 1 );
						$a_tier       = TPD_Tool_Tiers::get_listing_tier( $a->ID );
						$b_tier       = TPD_Tool_Tiers::get_listing_tier( $b->ID );
						$a_w          = isset( $tier_weights[ $a_tier ] ) ? $tier_weights[ $a_tier ] : 1;
						$b_w          = isset( $tier_weights[ $b_tier ] ) ? $tier_weights[ $b_tier ] : 1;
						if ( $a_w === $b_w ) {
							return strcmp( $a->post_title, $b->post_title );
						}
						return ( $a_w > $b_w ) ? -1 : 1;
					} );
					?>
					<div class="tpd-featured-suppliers-grid" id="tpd-directory-results-grid">
						<?php foreach ( $sorted_suppliers as $sp ) :
							$sp_banner = get_post_meta( $sp->ID, 'tpd_banner_url', true ) ?: 'https://images.unsplash.com/photo-1544620347-c4fd4a3d5957?w=500&auto=format&fit=crop&q=80';
							$sp_cat    = get_post_meta( $sp->ID, 'tpd_tagline', true ) ?: get_post_meta( $sp->ID, 'tpd_supplier_category', true ) ?: 'Verified Supplier Partner';
							$sp_types  = wp_get_object_terms( $sp->ID, 'supplier_type', array( 'fields' => 'names' ) );
							$sp_dests  = wp_get_object_terms( $sp->ID, 'travel_destination', array( 'fields' => 'names' ) );
							$sp_styles = wp_get_object_terms( $sp->ID, 'travel_style', array( 'fields' => 'names' ) );
							$sp_type_s = ( ! is_wp_error( $sp_types ) && ! empty( $sp_types ) ) ? implode( ', ', $sp_types ) : $sp_cat;
							$sp_dest_s = ( ! is_wp_error( $sp_dests ) && ! empty( $sp_dests ) ) ? implode( ', ', $sp_dests ) : '';
							$sp_sty_s  = ( ! is_wp_error( $sp_styles ) && ! empty( $sp_styles ) ) ? implode( ', ', $sp_styles ) : '';
							$sp_tier   = TPD_Tool_Tiers::get_listing_tier( $sp->ID );
							if ( ! in_array( $sp_tier, array( 'premium', 'standard', 'basic' ), true ) ) {
								$sp_tier = 'basic';
							}
							$tier_cls  = 'tpd-tier-card-' . sanitize_html_class( $sp_tier );
							$is_saved  = in_array( $sp->ID, $saved_supplier_ids, true );
						?>
							<div class="tpd-supp-showcase-card tpd-supplier-profile-card <?php echo esc_attr( $tier_cls ); ?>" data-tier="<?php echo esc_attr( $sp_tier ); ?>" data-title="<?php echo esc_attr( strtolower( $sp->post_title ) ); ?>" data-cat="<?php echo esc_attr( strtolower( $sp_type_s . ' ' . $sp_cat ) ); ?>" data-dest="<?php echo esc_attr( strtolower( $sp_dest_s ) ); ?>" data-style="<?php echo esc_attr( strtolower( $sp_sty_s ) ); ?>" style="border-radius:10px; overflow:hidden;">
								<div class="tpd-ssc-thumb" style="height:125px; background-image: url('<?php echo esc_url( $sp_banner ); ?>'); display:flex; justify-content:space-between; align-items:flex-start; padding:10px;">
									<?php if ( 'premium' === $sp_tier ) : ?>
										<span style="background:#c98a62; color:#fff; font-size:9.5px; font-weight:800; padding:3px 8px; border-radius:4px; text-transform:uppercase;"><i class="fa-solid fa-crown"></i> PREFERRED</span>
									<?php elseif ( 'standard' === $sp_tier ) : ?>
										<span style="background:#236a7f; color:#fff; font-size:9.5px; font-weight:800; padding:3px 8px; border-radius:4px; text-transform:uppercase;">PARTNER</span>
									<?php else : ?>
										<span style="background:#64748b; color:#fff; font-size:9.5px; font-weight:800; padding:3px 8px; border-radius:4px; text-transform:uppercase;">BASIC</span>
									<?php endif; ?>
									<button type="button" class="tpd-btn tpd-btn-xs tpd-toggle-favorite-btn <?php echo $is_saved ? 'active saved text-gold' : ''; ?>" data-supplier-id="<?php echo esc_attr( $sp->ID ); ?>" style="background:rgba(255,255,255,0.95); border:none; border-radius:6px; padding:4px 8px; cursor:pointer;" title="<?php esc_attr_e( 'Save Supplier', 'tpd-tool' ); ?>">
										<i class="<?php echo $is_saved ? 'fa-solid' : 'fa-regular'; ?> fa-bookmark"></i>
									</button>
								</div>
								<div class="tpd-ssc-body" style="padding:14px;">
									<span class="tpd-brand-title" style="font-size:14px; font-weight:800;"><?php echo esc_html( $sp->post_title ); ?></span>
									<span class="tpd-ssc-category" style="font-size:12px; color:#6b7280; margin-top:2px;"><?php echo esc_html( wp_trim_words( $sp_cat, 4 ) ); ?></span>
									<div class="tpd-ssc-actions" style="margin-top:14px;">
										<a href="<?php echo esc_url( get_permalink( $sp->ID ) ); ?>" target="_blank" class="tpd-btn tpd-btn-sm tpd-btn-outline" style="text-decoration:none; text-align:center; width:100%; border-radius:6px; font-size:12px; font-weight:700;">
											<?php esc_html_e( 'View Supplier Profile', 'tpd-tool' ); ?> &rarr;
										</a>
									</div>
								</div>
							</div>
						<?php endforeach; ?>
					</div>
					<div id="tpd-dir-empty-state" style="display:none; text-align:center; padding:36px 20px; background:#f7f8f4; border:1.5px dashed #d6d1c7; border-radius:12px; margin-top:12px;">
						<i class="fa-solid fa-magnifying-glass" style="font-size:26px; color:#9ca3af; margin-bottom:8px;"></i>
						<h4 style="margin:0 0 6px; color:#1e5d6f;"><?php esc_html_e( 'No Matching Suppliers Found', 'tpd-tool' ); ?></h4>
						<p style="margin:0; font-size:13px; color:#6b7280;"><?php esc_html_e( 'Try clearing or adjusting your filters to view more supplier partners.', 'tpd-tool' ); ?></p>
					</div>
				</div>
			</div>

			<!-- VIEW 4: SAVED SUPPLIERS -->
			<div id="tpd-view-saved" class="tpd-tab-panel">
				<div class="tpd-card-box">
					<div class="tpd-ss-header">
						<h3><i class="fa-regular fa-bookmark text-blue"></i> <?php esc_html_e( 'Your Saved Suppliers', 'tpd-tool' ); ?></h3>
					</div>
					<div id="tpd-saved-suppliers-container">
						<?php echo TPD_Tool_Favorites::render_saved_suppliers( $current_user_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</div>
				</div>
			</div>

			<!-- VIEW 5: CLIENT INQUIRIES & TRIP LEADS -->
			<div id="tpd-view-inquiries" class="tpd-tab-panel">
				<!-- Inquiries Welcome Banner -->
				<div class="tpd-card-box mb-4" style="background:linear-gradient(135deg, #1e5d6f 0%, #236a7f 100%); color:#ffffff; padding:22px 28px; border-radius:14px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px;">
					<div>
						<h3 style="margin:0 0 6px; font-size:18px; font-weight:800; color:#ffffff;"><i class="fa-solid fa-inbox text-gold"></i> <?php esc_html_e( 'Client Trip Inquiries & Traveler Leads', 'tpd-tool' ); ?></h3>
						<p style="margin:0; font-size:13px; color:#e8f0f3; max-width:620px; line-height:1.5;">
							<?php esc_html_e( 'Direct trip requests submitted by clients from your public advisor profile and directory listing. Respond to leads and schedule 1-on-1 consultations.', 'tpd-tool' ); ?>
						</p>
					</div>
					<div>
						<a href="<?php echo esc_url( $public_prof_url ); ?>" target="_blank" class="tpd-btn tpd-btn-sm tpd-btn-outline-white" style="text-decoration:none; font-weight:700;">
							<i class="fa-solid fa-arrow-up-right-from-square"></i> <?php esc_html_e( 'View Public Profile', 'tpd-tool' ); ?>
						</a>
					</div>
				</div>

				<div class="tpd-card-box">
					<div class="tpd-ss-header mb-3" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
						<div>
							<h3 style="margin:0;"><i class="fa-solid fa-inbox text-blue"></i> <?php esc_html_e( 'Client Trip Inquiries & Leads', 'tpd-tool' ); ?></h3>
							<p style="margin:4px 0 0; font-size:12.5px; color:#6b7280;"><?php esc_html_e( 'Inbound traveler trip requests submitted from your public profile and website forms.', 'tpd-tool' ); ?></p>
						</div>
					</div>

					<?php
					$inq_target_ids = array( (int) $current_user_id );
					if ( ! empty( $advisor_post_id ) ) {
						$inq_target_ids[] = (int) $advisor_post_id;
					}

					$inq_args = array(
						'post_type'      => 'tpd_inquiry',
						'posts_per_page' => 30,
						'post_status'    => array( 'publish', 'pending', 'private' ),
						'meta_query'     => array(
							array(
								'key'     => '_tpd_advisor_id',
								'value'   => $inq_target_ids,
								'compare' => 'IN',
							),
						),
					);
					$inquiries = get_posts( $inq_args );

					if ( ! empty( $inquiries ) ) :
					?>
						<div style="overflow-x:auto;">
							<table class="tpd-inquiries-table mt-3" style="width:100%; border-collapse:collapse;">
								<thead>
									<tr style="background:#f3f4ee; border-bottom:2px solid #e7e3db; text-align:left; font-size:12px; color:#4b5563;">
										<th style="padding:12px;"><?php esc_html_e( 'Traveler', 'tpd-tool' ); ?></th>
										<th style="padding:12px;"><?php esc_html_e( 'Contact Info', 'tpd-tool' ); ?></th>
										<th style="padding:12px;"><?php esc_html_e( 'Destination', 'tpd-tool' ); ?></th>
										<th style="padding:12px;"><?php esc_html_e( 'Dates & Guests', 'tpd-tool' ); ?></th>
										<th style="padding:12px;"><?php esc_html_e( 'Budget', 'tpd-tool' ); ?></th>
										<th style="padding:12px;"><?php esc_html_e( 'Status', 'tpd-tool' ); ?></th>
										<th style="padding:12px;"><?php esc_html_e( 'Date', 'tpd-tool' ); ?></th>
										<th style="padding:12px; text-align:right;"><?php esc_html_e( 'Actions', 'tpd-tool' ); ?></th>
									</tr>
								</thead>
								<tbody>
									<?php foreach ( $inquiries as $inq ) :
										$t_name   = get_post_meta( $inq->ID, '_tpd_traveler_name', true ) ?: $inq->post_title;
										$t_email  = get_post_meta( $inq->ID, '_tpd_traveler_email', true ) ?: '';
										$t_phone  = get_post_meta( $inq->ID, '_tpd_traveler_phone', true ) ?: '';
										$t_dest   = get_post_meta( $inq->ID, '_tpd_destination', true ) ?: 'Europe';
										$t_dates  = get_post_meta( $inq->ID, '_tpd_travel_dates', true ) ?: 'Flexible';
										$t_pax    = get_post_meta( $inq->ID, '_tpd_passengers', true ) ?: '2';
										$t_budget = get_post_meta( $inq->ID, '_tpd_budget', true ) ?: '$5,000 - $10,000';
										$t_status = get_post_meta( $inq->ID, '_tpd_status', true ) ?: 'New Lead';
										$t_notes  = $inq->post_content ?: __( 'No additional trip notes provided.', 'tpd-tool' );
									?>
										<tr style="border-bottom:1px solid #e7e3db; font-size:13px;">
											<td style="padding:14px 12px;">
												<strong style="color:#1e5d6f; display:block;"><?php echo esc_html( $t_name ); ?></strong>
											</td>
											<td style="padding:14px 12px;">
												<div style="font-size:12px; color:#4b5563;">
													<?php if ( $t_email ) : ?>
														<div><i class="fa-regular fa-envelope text-blue"></i> <?php echo esc_html( $t_email ); ?></div>
													<?php endif; ?>
													<?php if ( $t_phone ) : ?>
														<div style="margin-top:2px;"><i class="fa-solid fa-phone text-blue"></i> <?php echo esc_html( $t_phone ); ?></div>
													<?php endif; ?>
												</div>
											</td>
											<td style="padding:14px 12px;">
												<span style="font-weight:600; color:#111827;"><?php echo esc_html( $t_dest ); ?></span>
											</td>
											<td style="padding:14px 12px; font-size:12px; color:#4b5563;">
												<div><?php echo esc_html( $t_dates ); ?></div>
												<div style="font-size:11px; color:#6b7280;"><?php echo esc_html( $t_pax ); ?> <?php esc_html_e( 'Traveler(s)', 'tpd-tool' ); ?></div>
											</td>
											<td style="padding:14px 12px;">
												<span class="tpd-budget-badge" style="background:#e8f0f3; color:#236a7f; padding:3px 8px; border-radius:6px; font-weight:700; font-size:11.5px;"><?php echo esc_html( $t_budget ); ?></span>
											</td>
											<td style="padding:14px 12px;">
												<span style="background:#f6e3d6; color:#9a5b3a; padding:3px 8px; border-radius:6px; font-weight:800; font-size:11px; text-transform:uppercase;">
													<?php echo esc_html( $t_status ); ?>
												</span>
											</td>
											<td style="padding:14px 12px; font-size:12px; color:#6b7280;">
												<?php echo esc_html( get_the_date( 'M j, Y', $inq->ID ) ); ?>
											</td>
											<td style="padding:14px 12px; text-align:right;">
												<div style="display:flex; gap:6px; justify-content:flex-end;">
													<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-outline tpd-view-inquiry-btn" data-name="<?php echo esc_attr( $t_name ); ?>" data-email="<?php echo esc_attr( $t_email ); ?>" data-phone="<?php echo esc_attr( $t_phone ); ?>" data-dest="<?php echo esc_attr( $t_dest ); ?>" data-dates="<?php echo esc_attr( $t_dates ); ?>" data-pax="<?php echo esc_attr( $t_pax ); ?>" data-budget="<?php echo esc_attr( $t_budget ); ?>" data-notes="<?php echo esc_attr( $t_notes ); ?>">
														<i class="fa-solid fa-eye"></i> <?php esc_html_e( 'Details', 'tpd-tool' ); ?>
													</button>
													<?php if ( $t_email ) : ?>
														<a href="mailto:<?php echo esc_attr( $t_email ); ?>?subject=<?php echo esc_attr( rawurlencode( 'Your Trip Inquiry to ' . $t_dest ) ); ?>" class="tpd-btn tpd-btn-xs tpd-btn-primary" style="text-decoration:none; background:#236a7f; border-color:#236a7f;">
															<i class="fa-solid fa-reply"></i> <?php esc_html_e( 'Reply', 'tpd-tool' ); ?>
														</a>
													<?php endif; ?>
												</div>
											</td>
										</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						</div>
					<?php else : ?>
						<div style="text-align:center; padding:40px 20px; background:#f3f4ee; border-radius:10px; border:1px dashed #d6d1c7; margin-top:14px;">
							<i class="fa-regular fa-paper-plane" style="font-size:36px; color:#9ca3af; margin-bottom:12px;"></i>
							<h4 style="margin:0 0 6px; font-size:16px; color:#111827;"><?php esc_html_e( 'No Client Inquiries Received Yet', 'tpd-tool' ); ?></h4>
							<p style="margin:0 0 16px; font-size:13px; color:#6b7280;"><?php esc_html_e( 'When clients click "Inquire" on your public profile or fill out a trip form, their leads will appear here instantly.', 'tpd-tool' ); ?></p>
						</div>
					<?php endif; ?>
				</div>

				<!-- Lead Details Modal -->
				<div id="tpd-inquiry-details-modal" style="display:none; position:fixed; inset:0; background:rgba(21, 65, 79,0.6); z-index:99999; align-items:center; justify-content:center; padding:20px;">
					<div style="background:#ffffff; border-radius:14px; width:100%; max-width:540px; box-shadow:0 10px 30px rgba(0,0,0,0.2); overflow:hidden;">
						<div style="background:#1e5d6f; color:#fff; padding:18px 22px; display:flex; justify-content:space-between; align-items:center;">
							<h4 style="margin:0; font-size:16px; font-weight:800;" id="tpd-inq-modal-title"><?php esc_html_e( 'Trip Inquiry Details', 'tpd-tool' ); ?></h4>
							<button type="button" onclick="document.getElementById('tpd-inquiry-details-modal').style.display='none';" style="background:none; border:none; color:#fff; font-size:18px; cursor:pointer;">&times;</button>
						</div>
						<div style="padding:22px;" id="tpd-inq-modal-body">
							<!-- Populated via JS -->
						</div>
						<div style="background:#f3f4ee; padding:14px 22px; text-align:right; border-top:1px solid #e7e3db;">
							<button type="button" class="tpd-btn tpd-btn-sm tpd-btn-outline" onclick="document.getElementById('tpd-inquiry-details-modal').style.display='none';">
								<?php esc_html_e( 'Close', 'tpd-tool' ); ?>
							</button>
						</div>
					</div>
				</div>
			</div>

			<!-- VIEW 6: CHAT & MESSAGES -->
			<div id="tpd-view-conversations" class="tpd-tab-panel">
				<?php
				if ( tpd_can_user( 'advisor_chat', $current_user_id ) ) {
					include TPD_TOOL_DIR . 'templates/shared/chat-box.php';
				} else {
					echo TPD_Tool_Tiers::render_locked_card(
						__( 'Live Chat & Messaging is a Pro Feature', 'tpd-tool' ),
						__( 'Direct real-time chat with luxury cruise lines, tour operators, and resort BDMs is restricted to Paid / Pro Tier members.', 'tpd-tool' )
					);
				}
				?>
			</div>

			<!-- VIEW 7: MEETING REQUESTS -->
			<div id="tpd-view-meetings" class="tpd-tab-panel">
				<div class="tpd-card-box">
					<h3><i class="fa-regular fa-calendar"></i> <?php esc_html_e( '1-on-1 Supplier BDM Meeting Scheduler', 'tpd-tool' ); ?></h3>
					<p class="text-muted"><?php esc_html_e( 'Schedule virtual discovery calls and group contract consultations with supplier sales directors.', 'tpd-tool' ); ?></p>
					<div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap:16px; margin-top:18px;">
						<?php foreach ( array_slice( $supplier_posts, 0, 4 ) as $sp ) :
							$sp_owner = (int) get_post_meta( $sp->ID, 'tpd_assigned_user', true ) ?: (int) $sp->post_author;
							if ( ! $sp_owner ) {
								$sp_owner = 1;
							}
						?>
							<div style="border:1px solid #e7e3db; border-radius:12px; padding:18px; background:#f3f4ee;">
								<h4 style="margin:0 0 6px;"><?php echo esc_html( $sp->post_title ); ?></h4>
								<p style="font-size:12.5px; color:#6b7280; margin:0 0 14px;"><?php echo esc_html( get_post_meta( $sp->ID, 'tpd_tagline', true ) ?: 'Trade Partner Desk' ); ?></p>
								<button type="button" class="tpd-btn tpd-btn-xs tpd-btn-darkblue tpd-btn-request-meeting" data-supplier-id="<?php echo esc_attr( $sp->ID ); ?>" data-supplier-name="<?php echo esc_attr( $sp->post_title ); ?>" data-recipient-id="<?php echo esc_attr( $sp_owner ); ?>">
									<i class="fa-regular fa-calendar-check"></i> <?php esc_html_e( 'Request 15-Min Discovery Call', 'tpd-tool' ); ?>
								</button>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
			</div>

			<!-- VIEW 8: RESOURCES & TOOLS (My Resources & All Resources + LMS Academy) -->
			<div id="tpd-view-resources" class="tpd-tab-panel">
				<?php include TPD_TOOL_DIR . 'templates/shared/resources-hub.php'; ?>
			</div>

			<!-- VIEW 9: TARC EXPO -->
			<div id="tpd-view-expo" class="tpd-tab-panel">
				<div class="tpd-card-box text-center" style="padding:60px 30px;">
					<i class="fa-solid fa-globe" style="font-size:52px; color:#236a7f; margin-bottom:16px;"></i>
					<h2 style="font-size:24px; font-weight:800; color:#1e5d6f;"><?php esc_html_e( 'TARC Virtual Trade Expo', 'tpd-tool' ); ?></h2>
					<span style="background:#f6e3d6; color:#9a5b3a; font-size:12px; font-weight:800; padding:4px 14px; border-radius:999px; text-transform:uppercase;">Coming Soon</span>
					<p style="color:#6b7280; max-width:540px; margin:16px auto 0; line-height:1.5;">
						<?php esc_html_e( 'Explore live supplier booths, keynote sessions, and interactive trade showcases right from your TARC portal.', 'tpd-tool' ); ?>
					</p>
				</div>
			</div>

			<!-- VIEW 9 & 10: CRUISE COMPARISON & TARC CONNECT -->
			<div id="tpd-view-comparison" class="tpd-tab-panel">
				<div class="tpd-card-box text-center" style="padding:60px 30px;">
					<i class="fa-solid fa-ship" style="font-size:52px; color:#236a7f; margin-bottom:16px;"></i>
					<h2 style="font-size:24px; font-weight:800; color:#1e5d6f;"><?php esc_html_e( 'Cruise Comparison Engine', 'tpd-tool' ); ?></h2>
					<span style="background:#f6e3d6; color:#9a5b3a; font-size:12px; font-weight:800; padding:4px 14px; border-radius:999px; text-transform:uppercase;">Coming Soon</span>
					<p style="color:#6b7280; max-width:540px; margin:16px auto 0; line-height:1.5;">
						Compare river and ocean luxury cruise lines side-by-side, evaluating ship capacities, inclusions, and current promotions.
					</p>
				</div>
			</div>

			<div id="tpd-view-connect" class="tpd-tab-panel">
				<div class="tpd-card-box text-center" style="padding:60px 30px;">
					<i class="fa-solid fa-users-rays" style="font-size:52px; color:#8b5cf6; margin-bottom:16px;"></i>
					<h2 style="font-size:24px; font-weight:800; color:#1e5d6f;"><?php esc_html_e( 'The TARC Connect — Discovery Call Platform', 'tpd-tool' ); ?></h2>
					<span style="background:#f6e3d6; color:#9a5b3a; font-size:12px; font-weight:800; padding:4px 14px; border-radius:999px; text-transform:uppercase;">Coming Soon</span>
					<p style="color:#6b7280; max-width:540px; margin:16px auto 0; line-height:1.5;">
						Book 1-on-1 discovery consultations with verified supplier BDMs and sales directors.
					</p>
				</div>
			</div>

			<!-- VIEW 11: EVENTS & WEBINARS -->
			<div id="tpd-view-events" class="tpd-tab-panel">
				<div class="tpd-card-box">
					<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:10px;">
						<div>
							<h3 style="margin:0;"><i class="fa-regular fa-calendar-check" style="color:#236a7f;"></i> <?php esc_html_e( 'Events & Webinars', 'tpd-tool' ); ?></h3>
							<p class="text-muted" style="margin:4px 0 0;"><?php esc_html_e( 'Browse all upcoming, featured, and popular events & webinars, view the full calendar, and register directly.', 'tpd-tool' ); ?></p>
						</div>
					</div>
					<?php echo class_exists( 'TPD_Tool_Events' ) ? TPD_Tool_Events::render_events_hub( $current_user_id ) : do_shortcode( '[tpd_events_list]' ); ?>
				</div>
			</div>

			<!-- VIEW 12: TARC NEWS -->
			<div id="tpd-view-news" class="tpd-tab-panel">
				<div class="tpd-card-box">
					<h3><i class="fa-solid fa-bullhorn"></i> <?php esc_html_e( 'TARC News & Supplier Articles', 'tpd-tool' ); ?></h3>
					<div class="tpd-news-cards-grid mt-3">
						<?php foreach ( $news_posts as $np ) : ?>
							<article class="tpd-news-mini-card">
								<div class="tpd-nmc-thumb" style="background-image: url('https://images.unsplash.com/photo-1516483638261-f4dbaf036963?w=400&auto=format&fit=crop&q=80');">
									<span class="tpd-news-date"><?php echo esc_html( strtoupper( get_the_date( 'M j, Y', $np->ID ) ) ); ?></span>
								</div>
								<div class="tpd-nmc-body">
									<h4><?php echo esc_html( $np->post_title ); ?></h4>
									<p><?php echo esc_html( wp_trim_words( wp_strip_all_tags( $np->post_content ), 24 ) ); ?></p>
								</div>
							</article>
						<?php endforeach; ?>
					</div>
				</div>
			</div>

			<!-- VIEW 13: SETTINGS, PLAN UPGRADE & SELF-SERVICE ACCOUNT DELETION -->
			<div id="tpd-view-settings" class="tpd-tab-panel">
				<!-- Membership Plan Upgrade Card -->
				<div class="tpd-card-box mb-4">
					<div class="tpd-ss-header mb-3">
						<div>
							<h3><i class="fa-solid fa-crown text-gold"></i> <?php esc_html_e( 'Membership Plan & Billing', 'tpd-tool' ); ?></h3>
							<p class="text-muted" style="margin:4px 0 0;">
								<?php printf( esc_html__( 'Your current active plan: %s', 'tpd-tool' ), '<strong>' . esc_html( $plan_info['name'] ) . '</strong>' ); ?>
							</p>
						</div>
					</div>

					<form id="tpd-user-upgrade-plan-form" data-current-tier="<?php echo esc_attr( $user_tier ); ?>">
						<div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap:16px; margin-bottom:18px;">
							<?php foreach ( $all_plans as $p_slug => $p_info ) :
								$m_price = (float) $p_info['monthly_price'];
								$y_price = (float) $p_info['yearly_price'];
								$is_active = ( $user_tier === $p_slug );
							?>
								<label class="tpd-tier-option <?php echo $is_active ? 'tpd-tier-active' : ''; ?>" data-tier="<?php echo esc_attr( $p_slug ); ?>" data-monthly="<?php echo esc_attr( $m_price ); ?>" data-yearly="<?php echo esc_attr( $y_price ); ?>" data-name="<?php echo esc_attr( $p_info['name'] ); ?>" style="border:2px solid <?php echo $is_active ? '#236a7f' : '#e7e3db'; ?>; border-radius:12px; padding:18px; cursor:pointer; background:<?php echo $is_active ? '#f7f9fa' : '#fff'; ?>; position:relative;">
									<input type="radio" name="plan_slug" value="<?php echo esc_attr( $p_slug ); ?>" <?php checked( $is_active ); ?>>
									<div>
										<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
											<span class="tpd-to-tag"><?php echo esc_html( $p_info['badge'] ); ?></span>
											<?php if ( $is_active ) : ?>
												<span class="tpd-tier-badge" style="background:#ecfdf5; color:#059669; font-size:11px; font-weight:700; padding:2px 8px; border-radius:6px;">
													<i class="fa-solid fa-circle-check"></i> <?php esc_html_e( 'Current Plan', 'tpd-tool' ); ?>
												</span>
											<?php elseif ( $m_price > 0 ) : ?>
												<span class="tpd-tier-badge" style="background:#fef2f2; color:#b91c1c; font-size:11px; font-weight:700; padding:2px 8px; border-radius:6px;">
													<i class="fa-solid fa-lock"></i> <?php esc_html_e( 'Locked / Paid', 'tpd-tool' ); ?>
												</span>
											<?php else : ?>
												<span class="tpd-tier-badge" style="background:#eeece4; color:#4b5563; font-size:11px; font-weight:700; padding:2px 8px; border-radius:6px;">
													<?php esc_html_e( 'Free Tier', 'tpd-tool' ); ?>
												</span>
											<?php endif; ?>
										</div>
										<h4 style="margin:4px 0;"><?php echo esc_html( $p_info['name'] ); ?></h4>
										<strong style="font-size:18px; display:block; margin-bottom:8px;">
											<?php echo $m_price <= 0 ? 'Free' : '$' . number_format( $m_price, 2 ) . '/mo ($' . number_format( $y_price, 0 ) . '/yr)'; ?>
										</strong>
										<ul style="list-style:none; padding:0; margin:0; font-size:12px; color:#4b5563;">
											<?php foreach ( (array) $p_info['features_list'] as $fl ) : ?>
												<li style="margin-bottom:4px;"><i class="fa-solid fa-check text-green"></i> <?php echo esc_html( $fl ); ?></li>
											<?php endforeach; ?>
										</ul>
									</div>
								</label>
							<?php endforeach; ?>
						</div>

						<?php
						$adv_pay_cfg    = class_exists( 'TPD_Tool_Settings' ) ? TPD_Tool_Settings::get_payment_settings() : array();
						$paypal_enabled = ! empty( $adv_pay_cfg['paypal_enabled'] );
						?>
						<div style="display:flex; gap:14px; align-items:center; flex-wrap:wrap;">
							<select name="billing_type" class="tpd-select" style="max-width:200px;">
								<option value="Month"><?php esc_html_e( 'Monthly Billing', 'tpd-tool' ); ?></option>
								<option value="Year"><?php esc_html_e( 'Annual Billing', 'tpd-tool' ); ?></option>
							</select>
							<?php if ( $paypal_enabled ) : ?>
								<select name="gateway" class="tpd-select" style="max-width:220px;">
									<option value="Stripe"><?php esc_html_e( 'Credit Card (Stripe)', 'tpd-tool' ); ?></option>
									<option value="PayPal"><?php esc_html_e( 'PayPal Checkout', 'tpd-tool' ); ?></option>
								</select>
							<?php else : ?>
								<input type="hidden" name="gateway" value="Stripe">
							<?php endif; ?>
							<button type="submit" class="tpd-btn tpd-btn-darkblue" id="tpd-btn-upgrade-plan" disabled style="opacity:0.75; cursor:not-allowed;">
								<i class="fa-solid fa-circle-check"></i> <?php esc_html_e( 'Current Active Plan', 'tpd-tool' ); ?>
							</button>
						</div>
					</form>
				</div>

				<!-- Account Password Security -->
				<div class="tpd-card-box mb-4">
					<h3><i class="fa-solid fa-lock"></i> <?php esc_html_e( 'Update Password & Security', 'tpd-tool' ); ?></h3>
					<p class="text-muted" style="margin:4px 0 16px; font-size:13px;">
						<?php esc_html_e( 'To change your password, please confirm your current password for security verification.', 'tpd-tool' ); ?>
					</p>
					<form id="tpd-user-password-form" class="mt-3">
						<input type="hidden" name="action" value="tpd_user_update_account_security">
						<input type="hidden" name="portal_scope" value="advisor">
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

				<!-- Danger Zone: Delete Profile vs Delete Account -->
				<div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap:18px;">
					<!-- Delete Public Profile Only -->
					<div class="tpd-card-box" style="border:1px solid #f0d1bd; background:#fbf3ed;">
						<h3 style="color:#8a4f31; margin:0 0 8px;"><i class="fa-solid fa-id-badge"></i> <?php esc_html_e( 'Delete Public Directory Profile', 'tpd-tool' ); ?></h3>
						<p style="color:#7a4429; font-size:13px; margin:0 0 14px;">
							<?php esc_html_e( 'Remove your public Travel Advisor listing from the directory while keeping your TARC login account and supplier tools active.', 'tpd-tool' ); ?>
						</p>
						<form id="tpd-delete-own-profile-form" style="display:flex; flex-direction:column; gap:10px;">
							<input type="hidden" name="action" value="tpd_delete_own_profile">
							<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'tpd_nonce' ) ); ?>">
							<input type="password" name="password" required placeholder="<?php esc_attr_e( 'Enter current password to confirm *', 'tpd-tool' ); ?>" class="tpd-input" autocomplete="current-password">
							<label style="display:flex; align-items:center; gap:8px; font-size:12.5px; color:#7a4429; font-weight:600; cursor:pointer;">
								<input type="checkbox" name="confirm_delete" value="1" required>
								<?php esc_html_e( 'Yes, remove my public advisor profile', 'tpd-tool' ); ?>
							</label>
							<div id="tpd-delete-profile-status" class="tpd-reg-status" style="display:none;"></div>
							<button type="submit" class="tpd-btn tpd-btn-sm" id="tpd-btn-delete-own-profile" style="background:#b8754c; color:#fff; border:none; padding:10px 18px; border-radius:8px; font-weight:700; cursor:pointer;">
								<i class="fa-solid fa-user-slash"></i> <?php esc_html_e( 'Delete Profile', 'tpd-tool' ); ?>
							</button>
						</form>
					</div>

					<!-- Permanently Delete Account -->
					<div class="tpd-card-box" style="border:1px solid #fecaca; background:#fef2f2;">
						<h3 style="color:#991b1b; margin:0 0 8px;"><i class="fa-solid fa-triangle-exclamation"></i> <?php esc_html_e( 'Delete Account', 'tpd-tool' ); ?></h3>
						<p style="color:#7f1d1d; font-size:13px; margin:0 0 14px;">
							<?php esc_html_e( 'Permanently delete your entire user account, login credentials, and directory profile. This action cannot be undone.', 'tpd-tool' ); ?>
						</p>
						<form id="tpd-delete-own-account-form" style="display:flex; flex-direction:column; gap:10px;">
							<input type="hidden" name="action" value="tpd_delete_own_account">
							<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'tpd_nonce' ) ); ?>">
							<input type="password" name="password" required placeholder="<?php esc_attr_e( 'Enter current password to confirm *', 'tpd-tool' ); ?>" class="tpd-input" autocomplete="current-password">
							<label style="display:flex; align-items:center; gap:8px; font-size:12.5px; color:#7f1d1d; font-weight:600; cursor:pointer;">
								<input type="checkbox" name="confirm_delete" value="1" required>
								<?php esc_html_e( 'I understand this permanently deletes my account', 'tpd-tool' ); ?>
							</label>
							<div id="tpd-delete-account-status" class="tpd-reg-status" style="display:none;"></div>
							<button type="submit" class="tpd-btn tpd-btn-sm" id="tpd-btn-delete-own-account-submit" style="background:#dc2626; color:#fff; border:none; padding:10px 18px; border-radius:8px; font-weight:700; cursor:pointer;">
								<i class="fa-solid fa-trash-can"></i> <?php esc_html_e( 'Permanently Delete My Account', 'tpd-tool' ); ?>
							</button>
						</form>
					</div>
				</div>
			</div>

			<!-- VIEW 14: HELP & SUPPORT (Modeled after TARC Contact Us Page) -->
			<div id="tpd-view-help" class="tpd-tab-panel">
				<div class="tpd-card-box" style="margin-bottom:22px;">
					<div style="margin-bottom:18px;">
						<span style="display:inline-block; background:#e8f0f3; color:#236a7f; font-size:11px; font-weight:800; padding:4px 10px; border-radius:999px; letter-spacing:0.06em; text-transform:uppercase; margin-bottom:8px;"><?php esc_html_e( 'Help & Support', 'tpd-tool' ); ?></span>
						<h2 style="margin:0 0 8px; color:#1e5d6f; font-size:24px; font-weight:800;"><?php esc_html_e( 'Get in Touch', 'tpd-tool' ); ?></h2>
						<p style="margin:0; font-size:14px; color:#4b5563; max-width:760px; line-height:1.55;">
							<?php esc_html_e( "Have a question about our programs, resources, or partnerships? We're here to help! Fill out the contact form below or email us directly and a member of our team will be happy to assist.", 'tpd-tool' ); ?>
						</p>
					</div>

					<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(210px, 1fr)); gap:14px; margin-bottom:24px;">
						<div style="background:#f3f4ee; border:1px solid #e7e3db; border-radius:10px; padding:16px; display:flex; align-items:flex-start; gap:12px;">
							<div style="width:38px; height:38px; border-radius:8px; background:#e8f0f3; color:#236a7f; display:flex; align-items:center; justify-content:center; flex-shrink:0; font-size:16px;">
								<i class="fa-regular fa-clock"></i>
							</div>
							<div>
								<strong style="display:block; font-size:13.5px; color:#1e5d6f; margin-bottom:2px;"><?php esc_html_e( 'Response Time', 'tpd-tool' ); ?></strong>
								<span style="font-size:12.5px; color:#4b5563;"><?php esc_html_e( 'Within 24 hours on business days', 'tpd-tool' ); ?></span>
							</div>
						</div>
						<div style="background:#f3f4ee; border:1px solid #e7e3db; border-radius:10px; padding:16px; display:flex; align-items:flex-start; gap:12px;">
							<div style="width:38px; height:38px; border-radius:8px; background:#e8f0f3; color:#236a7f; display:flex; align-items:center; justify-content:center; flex-shrink:0; font-size:16px;">
								<i class="fa-solid fa-headset"></i>
							</div>
							<div>
								<strong style="display:block; font-size:13.5px; color:#1e5d6f; margin-bottom:2px;"><?php esc_html_e( 'Support Hours', 'tpd-tool' ); ?></strong>
								<span style="font-size:12.5px; color:#4b5563;"><?php esc_html_e( 'Mon-Fri, 9:00 AM - 6:00 PM EST', 'tpd-tool' ); ?></span>
							</div>
						</div>
						<div style="background:#f3f4ee; border:1px solid #e7e3db; border-radius:10px; padding:16px; display:flex; align-items:flex-start; gap:12px;">
							<div style="width:38px; height:38px; border-radius:8px; background:#f6e3d6; color:#9a5b3a; display:flex; align-items:center; justify-content:center; flex-shrink:0; font-size:16px;">
								<i class="fa-solid fa-users"></i>
							</div>
							<div>
								<strong style="display:block; font-size:13.5px; color:#1e5d6f; margin-bottom:2px;"><?php esc_html_e( 'Community Support', 'tpd-tool' ); ?></strong>
								<span style="font-size:12.5px; color:#4b5563;"><?php esc_html_e( '24/7 access to member forums', 'tpd-tool' ); ?></span>
							</div>
						</div>
					</div>

					<div style="background:#ffffff; border:1px solid #e7e3db; border-radius:12px; padding:22px;">
						<h3 style="margin:0 0 14px; font-size:18px; color:#1e5d6f;"><i class="fa-regular fa-paper-plane"></i> <?php esc_html_e( 'Send us a Message', 'tpd-tool' ); ?></h3>
						<form id="tpd-support-contact-form">
							<input type="hidden" name="action" value="tpd_submit_support_message">
							<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'tpd_nonce' ) ); ?>">
							<div class="tpd-form-grid-2" style="gap:14px; margin-bottom:14px;">
								<div class="tpd-form-group">
									<label><?php esc_html_e( 'First Name *', 'tpd-tool' ); ?></label>
									<input type="text" name="first_name" required value="<?php echo esc_attr( $first_name ); ?>" class="tpd-input">
								</div>
								<div class="tpd-form-group">
									<label><?php esc_html_e( 'Last Name *', 'tpd-tool' ); ?></label>
									<input type="text" name="last_name" required value="<?php echo esc_attr( $last_name ); ?>" class="tpd-input">
								</div>
							</div>
							<div class="tpd-form-grid-2" style="gap:14px; margin-bottom:14px;">
								<div class="tpd-form-group">
									<label><?php esc_html_e( 'Email Address *', 'tpd-tool' ); ?></label>
									<input type="email" name="email" required value="<?php echo esc_attr( $user ? $user->user_email : '' ); ?>" class="tpd-input">
								</div>
								<div class="tpd-form-group">
									<label><?php esc_html_e( 'Phone Number', 'tpd-tool' ); ?></label>
									<input type="tel" name="phone" value="<?php echo esc_attr( $phone ); ?>" class="tpd-input" placeholder="(555) 123-4567">
								</div>
							</div>
							<div class="tpd-form-group" style="margin-bottom:14px;">
								<label><?php esc_html_e( 'Subject *', 'tpd-tool' ); ?></label>
								<input type="text" name="subject" required class="tpd-input" placeholder="<?php esc_attr_e( 'How can we help you?', 'tpd-tool' ); ?>">
							</div>
							<div class="tpd-form-group" style="margin-bottom:14px;">
								<label><?php esc_html_e( 'Message *', 'tpd-tool' ); ?></label>
								<textarea name="message" rows="4" required class="tpd-textarea" placeholder="<?php esc_attr_e( 'Tell us about your question, listing, or partnership request...', 'tpd-tool' ); ?>"></textarea>
							</div>
							<label style="display:flex; align-items:center; gap:8px; font-size:13px; color:#4b5563; margin-bottom:16px; cursor:pointer;">
								<input type="checkbox" name="subscribe_newsletter" value="1">
								<?php esc_html_e( 'Subscribe to our newsletter for travel industry updates', 'tpd-tool' ); ?>
							</label>
							<div id="tpd-support-form-status" class="tpd-reg-status" style="display:none; margin-bottom:12px;"></div>
							<div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px;">
								<button type="submit" class="tpd-btn tpd-btn-darkblue" style="background:#236a7f; padding:10px 24px; font-weight:700;">
									<i class="fa-solid fa-paper-plane"></i> <?php esc_html_e( 'Send', 'tpd-tool' ); ?>
								</button>
								<span style="font-size:12.5px; color:#6b7280;">
									<?php esc_html_e( 'Or email us directly at:', 'tpd-tool' ); ?>
									<a href="mailto:admin@thetarc.com" style="color:#236a7f; font-weight:700; text-decoration:underline;">admin@thetarc.com</a>
								</span>
							</div>
						</form>
					</div>
				</div>

				<div class="tpd-card-box">
					<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
						<h3 style="margin:0;"><i class="fa-regular fa-circle-question text-blue"></i> <?php esc_html_e( 'Frequently Asked Questions', 'tpd-tool' ); ?></h3>
						<a href="https://traveladvisorresourcecenter.com/contact-us/" target="_blank" rel="noopener noreferrer" style="font-size:12.5px; font-weight:700; color:#236a7f; text-decoration:none;">
							<?php esc_html_e( 'Visit TARC Contact Page', 'tpd-tool' ); ?> &rarr;
						</a>
					</div>
					<p class="text-muted" style="margin:4px 0 0; font-size:13px;"><?php esc_html_e( 'Check our FAQ section for quick answers to common questions.', 'tpd-tool' ); ?></p>
					<div class="mt-3" style="display:flex; flex-direction:column; gap:12px;">
						<?php foreach ( $faqs as $faq ) : ?>
							<div style="border:1px solid #e7e3db; border-radius:10px; padding:16px; background:#f3f4ee;">
								<h4 style="margin:0 0 6px; font-size:14.5px; color:#1e5d6f;"><?php echo esc_html( $faq['q'] ); ?></h4>
								<p style="margin:0; font-size:13px; color:#4b5563; line-height:1.5;"><?php echo esc_html( $faq['a'] ); ?></p>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
			</div>

			<!-- VIEW 15: AD SPACE -->
			<div id="tpd-view-ads" class="tpd-tab-panel">
				<div class="tpd-card-box">
					<h3><i class="fa-solid fa-rectangle-ad"></i> <?php esc_html_e( 'Featured Partner Ad Placements', 'tpd-tool' ); ?></h3>
					<p class="text-muted"><?php esc_html_e( 'Sponsored campaigns and partner promotions managed by the Super Admin.', 'tpd-tool' ); ?></p>
					<div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap:20px; margin-top:20px;">
						<div class="tpd-card-box" style="border:1px solid #e7e3db; background:#f3f4ee; padding:20px;">
							<span class="tpd-badge-tag" style="background:#f6e3d6; color:#9a5b3a; font-size:11px; padding:3px 8px; border-radius:4px; font-weight:700;"><?php echo esc_html( ( $ads_cfg['ad_1_tag'] ?? $ads_cfg['left_ad_1_tag'] ?? '' ) ); ?></span>
							<h4 style="margin:10px 0 6px;"><?php echo esc_html( ( $ads_cfg['ad_1_title'] ?? $ads_cfg['left_ad_1_title'] ?? '' ) ); ?></h4>
							<p style="font-size:13px; color:#6b7280;"><?php echo esc_html( ( $ads_cfg['ad_1_subtitle'] ?? $ads_cfg['left_ad_1_subtitle'] ?? '' ) ); ?></p>
							<a href="#tpd-view-suppliers" class="tpd-tab-link tpd-btn tpd-btn-xs tpd-btn-darkblue" data-view="suppliers" style="text-decoration:none; display:inline-block;"><?php echo esc_html( ( $ads_cfg['ad_1_link_text'] ?? $ads_cfg['left_ad_1_link_text'] ?? '' ) ); ?></a>
						</div>

						<div class="tpd-card-box" style="border:1px solid #e7e3db; background:#f3f4ee; padding:20px;">
							<span class="tpd-badge-tag" style="background:#e8f0f3; color:#236a7f; font-size:11px; padding:3px 8px; border-radius:4px; font-weight:700;"><?php echo esc_html( ( $ads_cfg['ad_2_tag'] ?? $ads_cfg['left_ad_2_tag'] ?? '' ) ); ?></span>
							<h4 style="margin:10px 0 6px;"><?php echo esc_html( ( $ads_cfg['ad_2_title'] ?? $ads_cfg['left_ad_2_title'] ?? '' ) ); ?></h4>
							<p style="font-size:13px; color:#6b7280;"><?php echo esc_html( ( $ads_cfg['ad_2_subtitle'] ?? $ads_cfg['left_ad_2_subtitle'] ?? '' ) ); ?></p>
							<a href="#tpd-view-suppliers" class="tpd-tab-link tpd-btn tpd-btn-xs tpd-btn-darkblue" data-view="suppliers" style="text-decoration:none; display:inline-block;"><?php echo esc_html( ( $ads_cfg['ad_2_link_text'] ?? $ads_cfg['left_ad_2_link_text'] ?? '' ) ); ?></a>
						</div>
					</div>
				</div>
			</div>
		</main>
	</div>
</div>

<div id="tpd-chat-drawer-container" style="display:none;"></div>

<?php include TPD_TOOL_DIR . 'templates/shared/checkout-modal.php'; ?>

<?php wp_footer(); ?>
</body>
</html>
