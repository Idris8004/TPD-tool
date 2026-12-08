<?php
/**
 * Travel Advisor (Pro User) Split-Screen Multi-Step Registration Template
 * Matches Travel Partner Directory split-screen vertical stepper design.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$form_cfg      = class_exists( 'TPD_Tool_Settings' ) ? TPD_Tool_Settings::get_form_config() : array();
$plans         = class_exists( 'TPD_Tool_Settings' ) ? TPD_Tool_Settings::get_plans( 'advisor' ) : array();
$payments      = class_exists( 'TPD_Tool_Settings' ) ? TPD_Tool_Settings::get_payment_settings() : array();
$steps_mode    = isset( $form_cfg['advisor_steps'] ) && 2 === (int) $form_cfg['advisor_steps'] ? 2 : 3;
$currency_sym  = isset( $payments['currency_symbol'] ) ? $payments['currency_symbol'] : '$';
$countries     = ! empty( $form_cfg['countries'] ) ? $form_cfg['countries'] : array( 'United States', 'Canada', 'United Kingdom', 'Australia', 'Germany', 'France', 'Italy', 'Spain', 'Mexico', 'Other' );
$phone_codes   = class_exists( 'TPD_Tool_Settings' ) ? TPD_Tool_Settings::get_phone_country_codes() : array( '+1' => 'US / Canada (+1)' );
$roles_opts    = ! empty( $form_cfg['advisor_roles'] ) ? $form_cfg['advisor_roles'] : array( 'Agency Owner', 'Travel Advisor - Independent Contractor', 'Travel Advisor - Employee', 'Agency Manager/Leader', 'Other' );
$struct_opts   = ! empty( $form_cfg['agency_structures'] ) ? $form_cfg['agency_structures'] : array( 'Independent Agency (no host)', 'Host Agency', 'Agency Under a Host', 'Franchise', 'Other' );
$pers_sales    = ! empty( $form_cfg['personal_sales_options'] ) ? $form_cfg['personal_sales_options'] : array( '$0-$250,000', '$250,000-$500,000', '$500,000-$750,000', '$750,000-$1M', '$1M-$1.5M', '$1.5M-$2M', '$2M-$5M', '$5M-$10M', '$10M+' );
$ag_sales      = ! empty( $form_cfg['agency_sales_options'] ) ? $form_cfg['agency_sales_options'] : array( '$0-$250,000', '$250,000-$500,000', '$500,000-$1M', '$1M-$3M', '$3M-$5M', '$5M-$10M', '$10M-$15M', '$15M-$20M', '$20M+' );
$consort_opts  = ! empty( $form_cfg['consortia_options'] ) ? (array) $form_cfg['consortia_options'] : TPD_Tool_Settings::get_default_consortia_options();
$host_opts     = ! empty( $form_cfg['host_agency_options'] ) ? (array) $form_cfg['host_agency_options'] : TPD_Tool_Settings::get_default_host_agency_options();
$franch_opts   = ! empty( $form_cfg['franchise_options'] ) ? (array) $form_cfg['franchise_options'] : TPD_Tool_Settings::get_default_franchise_options();
foreach ( array( 'roles_opts', 'struct_opts', 'consort_opts', 'host_opts', 'franch_opts' ) as $opt_var ) {
	if ( ! in_array( 'Other', $$opt_var, true ) ) {
		${$opt_var}[] = 'Other';
	}
}
$terms_url        = ! empty( $form_cfg['terms_url'] ) ? $form_cfg['terms_url'] : home_url( '/terms-and-conditions/' );
$privacy_url      = ! empty( $form_cfg['privacy_url'] ) ? $form_cfg['privacy_url'] : home_url( '/privacy-policy/' );
$how_to_guide_url = ! empty( $form_cfg['how_to_guide_pdf_url'] ) ? $form_cfg['how_to_guide_pdf_url'] : home_url( '/advisor-dashboard/#help' );
$how_to_is_pdf    = ! empty( $form_cfg['how_to_guide_pdf_url'] );
$gplaces_key   = ! empty( $form_cfg['google_places_api_key'] ) ? $form_cfg['google_places_api_key'] : '';
$turnstile_key = ! empty( $form_cfg['turnstile_site_key'] ) && ! empty( $form_cfg['turnstile_secret_key'] ) ? $form_cfg['turnstile_site_key'] : '';
$captcha_ch    = TPD_Tool_Registration::generate_captcha_challenge();

$is_standalone = ! did_action( 'wp_head' );
if ( $is_standalone ) {
	?>
	<!DOCTYPE html>
	<html <?php language_attributes(); ?>>
	<head>
		<meta charset="<?php bloginfo( 'charset' ); ?>">
		<meta name="viewport" content="width=device-width, initial-scale=1.0">
		<title><?php esc_html_e( 'Travel Advisor Registration | Travel Partner Directory', 'tpd-tool' ); ?></title>
		<?php wp_head(); ?>
	</head>
	<body class="tpd-reg-standalone-body" style="margin:0; padding:0; background:#ffffff; font-family:'Open Sans', system-ui, -apple-system, sans-serif;">
	<?php
}
?>
<style>
	.tpd-split-auth-shell {
		display: flex;
		min-height: 100vh;
		width: 100%;
		background: #ffffff;
		font-family: 'Open Sans', system-ui, -apple-system, sans-serif;
		color: #2d3748;
	}
	/* Left Dark Teal Sidebar */
	.tpd-split-aside {
		width: 360px;
		min-width: 320px;
		background: #1e5d6f;
		color: #ffffff;
		padding: 64px 44px;
		display: flex;
		flex-direction: column;
		align-items: center;
		box-sizing: border-box;
	}
	.tpd-split-brand {
		text-align: center;
		margin-bottom: 64px;
		text-decoration: none;
		color: #ffffff;
	}
	.tpd-split-brand-pin {
		width: 48px;
		height: 48px;
		border-radius: 50%;
		border: 2.5px solid #ffffff;
		display: inline-flex;
		align-items: center;
		justify-content: center;
		font-size: 20px;
		margin-bottom: 10px;
		color: #ffffff;
	}
	.tpd-split-brand h1 {
		margin: 0;
		font-size: 19px;
		font-weight: 800;
		letter-spacing: 0.4px;
		color: #ffffff;
	}
	.tpd-split-brand span {
		display: block;
		font-size: 10px;
		letter-spacing: 2.5px;
		text-transform: uppercase;
		color: #9ca3af;
		margin-top: 3px;
	}
	/* Vertical Stepper */
	.tpd-v-stepper {
		width: 100%;
		max-width: 240px;
		display: flex;
		flex-direction: column;
		gap: 0;
	}
	.tpd-v-step {
		display: flex;
		align-items: flex-start;
		gap: 16px;
		position: relative;
		padding-bottom: 42px;
		cursor: pointer;
	}
	.tpd-v-step:last-child {
		padding-bottom: 0;
	}
	.tpd-v-step:not(:last-child)::after {
		content: '';
		position: absolute;
		left: 19px;
		top: 42px;
		bottom: 4px;
		border-left: 1.5px dashed rgba(255, 255, 255, 0.35);
	}
	.tpd-v-box {
		width: 40px;
		height: 40px;
		border-radius: 6px;
		border: 1.5px dashed rgba(255, 255, 255, 0.4);
		background: rgba(255, 255, 255, 0.08);
		color: rgba(255, 255, 255, 0.75);
		font-weight: 700;
		font-size: 14px;
		display: flex;
		align-items: center;
		justify-content: center;
		flex-shrink: 0;
		transition: all 0.25s ease;
	}
	.tpd-v-step.active .tpd-v-box {
		background: #ffffff;
		color: #1e5d6f;
		border: 1.5px solid #ffffff;
		box-shadow: 0 6px 18px rgba(0, 0, 0, 0.22);
	}
	.tpd-v-step.done .tpd-v-box {
		background: #236a7f;
		color: #ffffff;
		border: 1.5px solid #236a7f;
	}
	.tpd-v-meta {
		display: flex;
		flex-direction: column;
		padding-top: 2px;
	}
	.tpd-v-meta small {
		font-size: 11.5px;
		color: rgba(255, 255, 255, 0.7);
		font-weight: 500;
	}
	.tpd-v-meta strong {
		font-size: 13.5px;
		color: #ffffff;
		font-weight: 600;
		margin-top: 2px;
	}
	/* Right Main Area */
	.tpd-split-main {
		flex: 1;
		display: flex;
		flex-direction: column;
		align-items: center;
		justify-content: flex-start;
		padding: 48px 32px 56px;
		background: #f3f4ee;
		box-sizing: border-box;
	}
	.tpd-split-card-wrap {
		width: 100%;
		max-width: 700px;
	}
	.tpd-split-card {
		background: #ffffff;
		border-radius: 14px;
		padding: 38px 46px;
		box-shadow: 0 12px 36px rgba(30, 93, 111, 0.08);
		border: 1px solid #e7e3db;
	}
	.tpd-pane-kicker {
		font-size: 12px;
		font-weight: 700;
		letter-spacing: 0.06em;
		text-transform: uppercase;
		color: #236a7f;
		margin: 0 0 6px;
	}
	.tpd-pane-heading {
		font-size: 18px;
		font-weight: 700;
		color: #1e5d6f;
		margin: 0 0 24px;
	}
	.tpd-step-pane {
		display: none;
	}
	.tpd-step-pane.active {
		display: block;
		animation: tpdStepFade 0.25s ease;
	}
	@keyframes tpdStepFade {
		from { opacity: 0; transform: translateY(6px); }
		to { opacity: 1; transform: translateY(0); }
	}
	.tpd-f-row-2 {
		display: grid;
		grid-template-columns: 1fr 1fr;
		gap: 26px;
		align-items: start;
		margin-bottom: 20px;
	}
	.tpd-f-group {
		display: flex;
		flex-direction: column;
		margin-bottom: 20px;
	}
	.tpd-f-row-2 .tpd-f-group {
		margin-bottom: 0;
	}
	.tpd-f-group > label,
	.tpd-f-label {
		font-size: 13.5px;
		font-weight: 600;
		color: #236a7f;
		margin-bottom: 5px;
		display: block;
	}
	form.tpd-reg-form input.tpd-line-input,
	form.tpd-reg-form select.tpd-line-select {
		border: none !important;
		border-bottom: 1.5px solid #d6d1c7 !important;
		border-radius: 0 !important;
		padding: 9px 2px !important;
		font-size: 14px !important;
		line-height: 1.4 !important;
		color: #111827 !important;
		background: transparent !important;
		width: 100%;
		height: auto !important;
		min-height: 40px;
		outline: none !important;
		box-shadow: none !important;
		transition: border-color 0.2s;
		box-sizing: border-box;
	}
	form.tpd-reg-form input.tpd-line-input::placeholder {
		color: #9ca3af;
		opacity: 1;
	}
	form.tpd-reg-form input.tpd-line-input:focus,
	form.tpd-reg-form select.tpd-line-select:focus {
		border-bottom-color: #236a7f !important;
	}
	/* Horizontal Checkbox + Control Rows (matches classic Step 2 layout) */
	.tpd-check-select-list {
		display: flex;
		flex-direction: column;
		gap: 12px;
		margin: 18px 0 22px;
	}
	.tpd-check-select-row {
		display: grid;
		grid-template-columns: minmax(175px, 0.44fr) 1fr;
		gap: 18px;
		align-items: start;
		min-height: 44px;
		padding: 4px 0;
	}
	.tpd-check-select-left {
		display: flex;
		align-items: center;
		gap: 11px;
		min-height: 40px;
		font-size: 13.5px;
		font-weight: 600;
		color: #1e5d6f;
		cursor: pointer;
		margin: 0 !important;
		user-select: none;
	}
	.tpd-check-select-left input[type="checkbox"],
	input.tpd-teal-checkbox {
		appearance: none;
		-webkit-appearance: none;
		width: 18px !important;
		height: 18px !important;
		min-width: 18px;
		border: 1.5px solid #9ca3af !important;
		border-radius: 4px !important;
		background: #ffffff !important;
		cursor: pointer;
		position: relative;
		margin: 0 !important;
		transition: all 0.15s ease;
		flex-shrink: 0;
	}
	.tpd-check-select-left input[type="checkbox"]:checked,
	input.tpd-teal-checkbox:checked {
		background: #236a7f !important;
		border-color: #236a7f !important;
	}
	.tpd-check-select-left input[type="checkbox"]:checked::after,
	input.tpd-teal-checkbox:checked::after {
		content: '';
		position: absolute;
		left: 5px;
		top: 2px;
		width: 4px;
		height: 9px;
		border: solid #ffffff;
		border-width: 0 2px 2px 0;
		transform: rotate(45deg);
	}
	.tpd-check-select-right {
		min-height: 40px;
		display: flex;
		flex-direction: column;
		justify-content: center;
	}
	.tpd-check-placeholder-hint {
		font-size: 12.5px;
		color: #9ca3af;
		padding: 9px 2px;
		border-bottom: 1px dashed #e7e3db;
	}
	.tpd-btn-teal-outline {
		display: inline-flex;
		align-items: center;
		justify-content: center;
		gap: 10px;
		width: 100%;
		padding: 13px 24px;
		background: #ffffff;
		color: #236a7f;
		border: 1.5px solid #236a7f;
		border-radius: 5px;
		font-size: 13px;
		font-weight: 700;
		letter-spacing: 0.8px;
		text-transform: uppercase;
		cursor: pointer;
		transition: all 0.2s;
	}
	.tpd-btn-teal-outline:hover {
		background: #236a7f;
		color: #ffffff;
	}
	.tpd-btn-teal-solid {
		display: inline-flex;
		align-items: center;
		justify-content: center;
		gap: 10px;
		width: 100%;
		padding: 14px 24px;
		background: #1e5d6f;
		color: #ffffff;
		border: 1.5px solid #1e5d6f;
		border-radius: 5px;
		font-size: 13px;
		font-weight: 700;
		letter-spacing: 0.8px;
		text-transform: uppercase;
		cursor: pointer;
		transition: all 0.2s;
	}
	.tpd-btn-teal-solid:hover {
		background: #236a7f;
		border-color: #236a7f;
	}
	.tpd-card-Support-links {
		display: flex;
		justify-content: space-between;
		align-items: center;
		flex-wrap: wrap;
		gap: 10px;
		margin-top: 22px;
		padding-top: 14px;
		border-top: 1px solid #eeece4;
		font-size: 13px;
		color: #1e5d6f;
		font-weight: 600;
	}
	.tpd-card-Support-links a {
		color: #236a7f;
		text-decoration: none;
		font-weight: 700;
	}
	.tpd-bottom-switch-bar {
		display: block;
		width: 100%;
		margin-top: 20px;
		padding: 13px 20px;
		text-align: center;
		background: #ffffff;
		border: 1.5px solid #236a7f;
		border-radius: 5px;
		color: #236a7f;
		font-size: 12.5px;
		font-weight: 700;
		letter-spacing: 0.6px;
		text-transform: uppercase;
		text-decoration: none;
		box-sizing: border-box;
		transition: all 0.2s;
	}
	.tpd-bottom-switch-bar:hover {
		background: #e8f0f3;
	}
	.tpd-plan-cards-row {
		display: grid;
		grid-template-columns: repeat(auto-fit, minmax(185px, 1fr));
		gap: 14px;
		margin: 14px 0 20px;
	}
	.tpd-plan-card-option {
		border: 2px solid #e7e3db;
		border-radius: 10px;
		padding: 16px;
		cursor: pointer;
		transition: all 0.2s;
		background: #ffffff;
		display: block;
	}
	.tpd-plan-card-option.selected,
	.tpd-plan-card-option:has(input:checked) {
		border-color: #236a7f;
		background: #e8f0f3;
	}
	.tpd-reg-status {
		margin-top: 16px;
		padding: 12px 16px;
		border-radius: 8px;
		font-size: 13.5px;
		font-weight: 600;
	}
	.tpd-reg-status.error {
		background: #fef2f2;
		color: #991b1b;
		border: 1px solid #fecaca;
	}
	.tpd-reg-status.success {
		background: #f0fdf4;
		color: #166534;
		border: 1px solid #bbf7d0;
	}
	.tpd-step-error-msg {
		display: none;
		margin-top: 14px;
		padding: 11px 14px;
		border-radius: 8px;
		background: #fef2f2;
		border: 1px solid #fecaca;
		color: #991b1b;
		font-size: 13px;
		font-weight: 600;
		line-height: 1.45;
	}
	.tpd-step-error-msg.visible {
		display: block;
	}
	.tpd-addr-ac-wrap {
		position: relative;
	}
	.tpd-addr-ac-menu {
		position: absolute;
		left: 0;
		right: 0;
		top: 100%;
		z-index: 9999;
		background: #ffffff;
		border: 1px solid #d6d1c7;
		border-radius: 8px;
		box-shadow: 0 10px 28px rgba(30, 93, 111, 0.14);
		margin-top: 4px;
		max-height: 240px;
		overflow-y: auto;
		display: none;
	}
	.tpd-addr-ac-item {
		display: flex;
		align-items: flex-start;
		gap: 8px;
		padding: 9px 12px;
		font-size: 12.5px;
		color: #1f2937;
		cursor: pointer;
		border-bottom: 1px solid #f1f5f9;
		line-height: 1.35;
	}
	.tpd-addr-ac-item:last-child { border-bottom: none; }
	.tpd-addr-ac-item:hover { background: #e8f0f3; color: #1e5d6f; }
	@media (max-width: 900px) {
		.tpd-split-auth-shell { flex-direction: column; }
		.tpd-split-aside { width: 100%; padding: 32px 20px; }
		.tpd-v-stepper { flex-direction: row; max-width: 100%; justify-content: center; gap: 20px; }
		.tpd-v-step { padding-bottom: 0; }
		.tpd-v-step::after { display: none; }
		.tpd-f-row-2 { grid-template-columns: 1fr; gap: 18px; }
		.tpd-check-select-row { grid-template-columns: 1fr; gap: 6px; }
		.tpd-split-card { padding: 28px 22px; }
	}
</style>

<?php
$logged_in_uid = get_current_user_id();
if ( is_user_logged_in() && TPD_Tool_Roles::is_advisor( $logged_in_uid ) && ! isset( $_GET['preview_form'] ) ) {
	$current_user = wp_get_current_user();
	?>
	<div class="tpd-split-auth-shell">
		<aside class="tpd-split-aside">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="tpd-split-brand">
				<div class="tpd-split-brand-pin"><i class="fa-solid fa-location-dot"></i></div>
				<h1>Travel Partner</h1>
				<span>DIRECTORY</span>
			</a>
		</aside>
		<main class="tpd-split-main">
			<div class="tpd-split-card-wrap">
				<div class="tpd-split-card" style="text-align:center;">
					<i class="fa-solid fa-circle-check" style="font-size:44px; color:#236a7f; margin-bottom:14px;"></i>
					<h3 style="margin:0 0 8px; color:#1e5d6f;"><?php printf( esc_html__( 'Welcome, %s', 'tpd-tool' ), esc_html( $current_user->display_name ) ); ?></h3>
					<p style="color:#6b7280; font-size:14px; margin-bottom:24px;"><?php esc_html_e( 'Your Travel Advisor account is active. Continue to your Advisor Dashboard or preview the registration steps.', 'tpd-tool' ); ?></p>
					<div style="display:flex; gap:14px; justify-content:center; flex-wrap:wrap;">
						<a href="<?php echo esc_url( home_url( '/advisor-dashboard/' ) ); ?>" class="tpd-btn-teal-solid" style="width:auto; text-decoration:none; padding:12px 28px;">
							<?php esc_html_e( 'Open Advisor Dashboard', 'tpd-tool' ); ?>
						</a>
						<a href="<?php echo esc_url( add_query_arg( 'preview_form', '1' ) ); ?>" class="tpd-btn-teal-outline" style="width:auto; text-decoration:none; padding:12px 28px;">
							<?php esc_html_e( 'Preview Registration Form', 'tpd-tool' ); ?>
						</a>
					</div>
				</div>
			</div>
		</main>
	</div>
	<?php
	if ( $is_standalone ) {
		wp_footer();
		echo '</body></html>';
	}
	return;
}

// Pre-fill if logged in as a Supplier Partner activating a Travel Advisor profile
$is_logged_in_supplier = ( is_user_logged_in() && TPD_Tool_Roles::is_supplier( $logged_in_uid ) && ! TPD_Tool_Roles::is_advisor( $logged_in_uid ) );
$prefill_user          = $is_logged_in_supplier ? get_userdata( $logged_in_uid ) : null;
$prefill_fname         = $prefill_user ? $prefill_user->first_name : '';
$prefill_lname         = $prefill_user ? $prefill_user->last_name : '';
$prefill_email         = $prefill_user ? $prefill_user->user_email : ( isset( $_GET['cross_role_email'] ) ? sanitize_email( wp_unslash( $_GET['cross_role_email'] ) ) : '' );
$prefill_phone         = $prefill_user ? get_user_meta( $logged_in_uid, 'tpd_phone', true ) : '';
$prefill_username      = $prefill_user ? $prefill_user->user_login : '';
?>

<div class="tpd-split-auth-shell">
	<!-- Left Dark Teal Sidebar with Vertical Stepper -->
	<aside class="tpd-split-aside">
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="tpd-split-brand">
			<div class="tpd-split-brand-pin"><i class="fa-solid fa-location-dot"></i></div>
			<h1>Travel Partner</h1>
			<span>DIRECTORY</span>
		</a>

		<div class="tpd-v-stepper" id="tpd-advisor-stepper">
			<div class="tpd-v-step tpd-w-step active" data-step="1">
				<div class="tpd-v-box">1</div>
				<div class="tpd-v-meta">
					<small><?php esc_html_e( 'Step 1', 'tpd-tool' ); ?></small>
					<strong><?php esc_html_e( 'Tell Us About Yourself', 'tpd-tool' ); ?></strong>
				</div>
			</div>

			<div class="tpd-v-step tpd-w-step" data-step="2">
				<div class="tpd-v-box">2</div>
				<div class="tpd-v-meta">
					<small><?php esc_html_e( 'Step 2', 'tpd-tool' ); ?></small>
					<strong><?php esc_html_e( 'Advisor Registration', 'tpd-tool' ); ?></strong>
				</div>
			</div>

			<?php if ( 3 === $steps_mode ) : ?>
			<div class="tpd-v-step tpd-w-step" data-step="3">
				<div class="tpd-v-box">3</div>
				<div class="tpd-v-meta">
					<small><?php esc_html_e( 'Step 3', 'tpd-tool' ); ?></small>
					<strong><?php esc_html_e( 'One Final Step', 'tpd-tool' ); ?></strong>
				</div>
			</div>
			<?php endif; ?>
		</div>
	</aside>

	<!-- Right Form Content -->
	<main class="tpd-split-main">
		<div class="tpd-split-card-wrap">
			<div class="tpd-split-card tpd-reg-card">
				<form id="tpd-advisor-registration-form" class="tpd-reg-form" method="post" novalidate>
					<input type="hidden" name="action" value="tpd_register_advisor">
					<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'tpd_nonce' ) ); ?>">
					<input type="hidden" name="tpd_form_submitted" value="1">
					<input type="hidden" name="confirm_cross_role" id="tpd_adv_confirm_cross_role" value="<?php echo $is_logged_in_supplier ? '1' : '0'; ?>">

					<!-- Cross-Role Detection Prompt Banner -->
					<div id="tpd-adv-cross-role-banner" style="<?php echo $is_logged_in_supplier ? 'display:block;' : 'display:none;'; ?> background:#e8f0f3; border:1.5px solid #236a7f; border-radius:10px; padding:16px 20px; margin-bottom:22px;">
						<div style="display:flex; align-items:flex-start; gap:12px;">
							<i class="fa-solid fa-layer-group" style="color:#236a7f; font-size:20px; margin-top:2px;"></i>
							<div style="flex:1;">
								<strong id="tpd-adv-cr-title" style="color:#1e5d6f; font-size:14px; display:block; margin-bottom:4px;">
									<?php esc_html_e( 'Your email is already registered as a Supplier Partner!', 'tpd-tool' ); ?>
								</strong>
								<p id="tpd-adv-cr-desc" style="color:#2d3748; font-size:13px; margin:0 0 10px; line-height:1.45;">
									<?php esc_html_e( 'Do you want to continue and also register as a Travel Advisor? Complete your Advisor information below and you will be able to log into both dashboards (using the same or a separate username & password).', 'tpd-tool' ); ?>
								</p>
								<div id="tpd-adv-cr-actions" style="<?php echo $is_logged_in_supplier ? 'display:none;' : 'display:flex;'; ?> gap:10px; flex-wrap:wrap;">
									<button type="button" id="tpd-adv-cr-accept-btn" style="background:#236a7f; color:#fff; border:none; padding:8px 16px; border-radius:5px; font-size:12.5px; font-weight:700; cursor:pointer;">
										<i class="fa-solid fa-check"></i> <?php esc_html_e( 'Yes, Continue as Travel Advisor Also', 'tpd-tool' ); ?>
									</button>
									<a href="<?php echo esc_url( home_url( '/supplier-login/' ) ); ?>" style="background:#fff; color:#236a7f; border:1px solid #236a7f; padding:7px 14px; border-radius:5px; font-size:12.5px; font-weight:700; text-decoration:none;">
										<?php esc_html_e( 'Go to Supplier Login', 'tpd-tool' ); ?>
									</a>
								</div>
							</div>
						</div>
					</div>

					<!-- Same-Role Duplicate Email Alert Banner -->
					<div id="tpd-adv-same-role-alert" style="display:none; background:#fef2f2; border:1.5px solid #ef4444; border-radius:10px; padding:14px 18px; margin-bottom:20px; color:#991b1b; font-size:13.5px; font-weight:600;">
						<span id="tpd-adv-same-role-msg"></span>
						<a href="<?php echo esc_url( home_url( '/advisor-login/' ) ); ?>" style="margin-left:10px; color:#236a7f; text-decoration:underline; font-weight:700;"><?php esc_html_e( 'Log In Here', 'tpd-tool' ); ?></a>
					</div>

					<!-- STEP 1: TELL US ABOUT YOURSELF -->
					<div class="tpd-step-pane tpd-wizard-pane active" data-step="1" data-step-pane="1">
						<p class="tpd-pane-kicker"><?php esc_html_e( 'Advisor Registration', 'tpd-tool' ); ?></p>
						<h3 class="tpd-pane-heading"><?php esc_html_e( 'Tell Us About Yourself', 'tpd-tool' ); ?></h3>

						<div class="tpd-f-row-2">
							<div class="tpd-f-group">
								<label><?php esc_html_e( 'First Name *', 'tpd-tool' ); ?></label>
								<input type="text" name="first_name" id="tpd_adv_first_name" required value="<?php echo esc_attr( $prefill_fname ); ?>" placeholder="<?php esc_attr_e( 'Enter First Name', 'tpd-tool' ); ?>" class="tpd-line-input">
							</div>
							<div class="tpd-f-group">
								<label><?php esc_html_e( 'Last Name *', 'tpd-tool' ); ?></label>
								<input type="text" name="last_name" id="tpd_adv_last_name" required value="<?php echo esc_attr( $prefill_lname ); ?>" placeholder="<?php esc_attr_e( 'Enter Last Name', 'tpd-tool' ); ?>" class="tpd-line-input">
							</div>
						</div>

						<div class="tpd-f-row-2">
							<div class="tpd-f-group">
								<label><?php esc_html_e( 'Phone Number *', 'tpd-tool' ); ?></label>
								<div style="display:flex; gap:10px; align-items:flex-end;">
									<select name="phone_country_code" class="tpd-line-select" style="width:94px; flex-shrink:0;" aria-label="<?php esc_attr_e( 'Phone Country Code', 'tpd-tool' ); ?>">
										<?php foreach ( $phone_codes as $dial => $dial_lbl ) : ?>
											<option value="<?php echo esc_attr( $dial ); ?>" <?php selected( $dial, '+1' ); ?>><?php echo esc_html( $dial . ' ' . preg_replace( '/\s*\([^)]*\)/', '', $dial_lbl ) ); ?></option>
										<?php endforeach; ?>
									</select>
									<input type="tel" name="phone" id="tpd_adv_phone" required inputmode="numeric" pattern="[0-9]*" value="<?php echo esc_attr( preg_replace( '/\D+/', '', (string) $prefill_phone ) ); ?>" placeholder="<?php esc_attr_e( 'Numbers only (e.g. 5551234567)', 'tpd-tool' ); ?>" class="tpd-line-input" style="flex:1;">
								</div>
								<small id="tpd-adv-phone-status" style="display:none; font-size:11.5px; margin-top:4px; font-weight:600; color:#dc2626;"></small>
							</div>
							<div class="tpd-f-group">
								<label><?php esc_html_e( 'Email Address *', 'tpd-tool' ); ?></label>
								<input type="email" name="email" id="tpd_adv_email" required value="<?php echo esc_attr( $prefill_email ); ?>" placeholder="<?php esc_attr_e( 'name@domain.com', 'tpd-tool' ); ?>" class="tpd-line-input">
								<small id="tpd-adv-email-status" style="display:none; font-size:11.5px; margin-top:4px; font-weight:600; color:#dc2626;"></small>
							</div>
						</div>

						<div class="tpd-f-row-2">
							<div class="tpd-f-group">
								<label><?php esc_html_e( 'Profile Handle *', 'tpd-tool' ); ?></label>
								<input type="text" name="profile_handle" id="tpd_adv_handle" required value="<?php echo esc_attr( $prefill_username ); ?>" placeholder="<?php esc_attr_e( 'Example: JaneDoe1', 'tpd-tool' ); ?>" class="tpd-line-input">
								<small id="tpd-adv-handle-status" style="display:none; font-size:11.5px; margin-top:4px; font-weight:600;"></small>
							</div>
							<div class="tpd-f-group">
								<label><?php esc_html_e( 'Username *', 'tpd-tool' ); ?></label>
								<input type="text" name="username" id="tpd_adv_username" required value="<?php echo esc_attr( $prefill_username ); ?>" placeholder="<?php esc_attr_e( 'Example: TravelPro123', 'tpd-tool' ); ?>" class="tpd-line-input">
								<small id="tpd-adv-username-status" style="display:none; font-size:11.5px; margin-top:4px; font-weight:600;"></small>
							</div>
						</div>

						<div class="tpd-f-group">
							<label><?php esc_html_e( 'Advisor Location *', 'tpd-tool' ); ?></label>
							<div class="tpd-addr-ac-wrap">
								<input type="text" name="location" id="tpd_advisor_location_input" required placeholder="<?php esc_attr_e( 'Start typing address... (you can edit or add Suite / Apt #)', 'tpd-tool' ); ?>" class="tpd-line-input" autocomplete="off">
								<div class="tpd-addr-ac-menu" id="tpd-adv-loc-menu" role="listbox"></div>
							</div>
							<div class="tpd-f-row-2" style="margin-top:12px; margin-bottom:0;">
								<div class="tpd-f-group">
									<label style="font-size:12px;"><?php esc_html_e( 'City *', 'tpd-tool' ); ?></label>
									<input type="text" name="advisor_city" id="tpd_adv_city" required placeholder="<?php esc_attr_e( 'Enter City', 'tpd-tool' ); ?>" class="tpd-line-input" autocomplete="address-level2">
								</div>
								<div class="tpd-f-group">
									<label style="font-size:12px;"><?php esc_html_e( 'State / Province *', 'tpd-tool' ); ?></label>
									<input type="text" name="advisor_state" id="tpd_adv_state" required placeholder="<?php esc_attr_e( 'Enter State / Province', 'tpd-tool' ); ?>" class="tpd-line-input" autocomplete="address-level1">
								</div>
							</div>
							<small style="color:#6b7280; font-size:11.5px; margin-top:6px;">
								<i class="fa-solid fa-location-dot" style="color:#236a7f;"></i> <?php esc_html_e( 'Note: for location services only, will not be displayed.', 'tpd-tool' ); ?>
							</small>
						</div>

						<div style="margin-top:28px;">
							<button type="button" class="tpd-btn-teal-outline tpd-wizard-next-btn" data-next="2">
								<?php esc_html_e( 'NEXT STEP', 'tpd-tool' ); ?> <i class="fa-solid fa-caret-right"></i>
							</button>
						</div>
					</div>

					<!-- STEP 2: ADVISOR REGISTRATION (Classic Single-Column + Horizontal Checkbox/Dropdown Layout) -->
					<div class="tpd-step-pane tpd-wizard-pane" data-step="2" data-step-pane="2">
						<p class="tpd-pane-kicker"><?php esc_html_e( 'Advisor Registration', 'tpd-tool' ); ?></p>

						<div class="tpd-f-group">
							<label><?php esc_html_e( 'Agency Name *', 'tpd-tool' ); ?></label>
							<input type="text" name="agency_name" required placeholder="<?php esc_attr_e( 'Enter Agency Name', 'tpd-tool' ); ?>" class="tpd-line-input">
						</div>

						<div class="tpd-f-group">
							<label><?php esc_html_e( 'Advisor Country *', 'tpd-tool' ); ?></label>
							<select name="country" class="tpd-line-select" required>
								<option value=""><?php esc_html_e( 'Select Country', 'tpd-tool' ); ?></option>
								<?php foreach ( $countries as $c_name ) : ?>
									<option value="<?php echo esc_attr( $c_name ); ?>"><?php echo esc_html( $c_name ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>

						<div class="tpd-f-group">
							<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
								<label style="margin-bottom:0;"><?php esc_html_e( 'Agency Address *', 'tpd-tool' ); ?></label>
								<button type="button" id="tpd-btn-same-address" style="background:#e8f0f3; color:#236a7f; border:1px solid #97bcc7; border-radius:6px; padding:4px 10px; font-size:11.5px; font-weight:700; cursor:pointer;">
									<i class="fa-solid fa-copy"></i> <?php esc_html_e( 'Same address as advisor', 'tpd-tool' ); ?>
								</button>
							</div>
							<div class="tpd-addr-ac-wrap" style="margin-top:4px;">
								<input type="text" name="agency_address" id="tpd_agency_address_input" required placeholder="<?php esc_attr_e( 'Start typing agency address... (you can edit or add Suite / Apt #)', 'tpd-tool' ); ?>" class="tpd-line-input" autocomplete="off">
								<div class="tpd-addr-ac-menu" id="tpd-agency-loc-menu" role="listbox"></div>
							</div>
							<div class="tpd-f-row-2" style="margin-top:12px; margin-bottom:0;">
								<div class="tpd-f-group">
									<label style="font-size:12px;"><?php esc_html_e( 'Agency City *', 'tpd-tool' ); ?></label>
									<input type="text" name="agency_city" id="tpd_agency_city" required placeholder="<?php esc_attr_e( 'Enter Agency City', 'tpd-tool' ); ?>" class="tpd-line-input" autocomplete="address-level2">
								</div>
								<div class="tpd-f-group">
									<label style="font-size:12px;"><?php esc_html_e( 'Agency State / Province *', 'tpd-tool' ); ?></label>
									<input type="text" name="agency_state" id="tpd_agency_state" required placeholder="<?php esc_attr_e( 'Enter Agency State / Province', 'tpd-tool' ); ?>" class="tpd-line-input" autocomplete="address-level1">
								</div>
							</div>
						</div>

						<div class="tpd-f-group">
							<label><?php esc_html_e( 'When did you become a travel advisor?', 'tpd-tool' ); ?></label>
							<select name="years_experience" class="tpd-line-select">
								<option value=""><?php esc_html_e( 'Select Year', 'tpd-tool' ); ?></option>
								<?php for ( $yr = (int) gmdate( 'Y' ); $yr >= 1975; $yr-- ) : ?>
									<option value="<?php echo esc_attr( $yr ); ?>"><?php echo esc_html( $yr ); ?></option>
								<?php endfor; ?>
							</select>
						</div>

						<div class="tpd-f-group">
							<label><?php esc_html_e( 'Select your role in the agency *', 'tpd-tool' ); ?></label>
							<select name="business_structure" id="tpd_adv_role_select" class="tpd-line-select" required>
								<option value=""><?php esc_html_e( 'Select Your Role', 'tpd-tool' ); ?></option>
								<?php foreach ( $roles_opts as $ro ) : ?>
									<option value="<?php echo esc_attr( $ro ); ?>"><?php echo esc_html( $ro ); ?></option>
								<?php endforeach; ?>
							</select>
							<input type="text" name="role_other" id="tpd_adv_role_other" placeholder="<?php esc_attr_e( 'Please enter your role *', 'tpd-tool' ); ?>" class="tpd-line-input" style="display:none; margin-top:8px;">
						</div>

						<div class="tpd-f-group">
							<label><?php esc_html_e( 'Select your agency structure *', 'tpd-tool' ); ?></label>
							<select name="agency_structure" id="tpd_adv_structure_select" class="tpd-line-select" required>
								<option value=""><?php esc_html_e( 'Select Agency Structure', 'tpd-tool' ); ?></option>
								<?php foreach ( $struct_opts as $so ) : ?>
									<option value="<?php echo esc_attr( $so ); ?>"><?php echo esc_html( $so ); ?></option>
								<?php endforeach; ?>
							</select>
							<input type="text" name="agency_structure_other" id="tpd_adv_structure_other" placeholder="<?php esc_attr_e( 'Please enter your agency structure *', 'tpd-tool' ); ?>" class="tpd-line-input" style="display:none; margin-top:8px;">
						</div>

						<div class="tpd-f-row-2">
							<div class="tpd-f-group">
								<label><?php esc_html_e( 'How many advisors are part of your agency? *', 'tpd-tool' ); ?></label>
								<select name="agency_advisors_count" class="tpd-line-select" required>
									<option value=""><?php esc_html_e( 'Select Agency Size', 'tpd-tool' ); ?></option>
									<?php foreach ( array( 'Just me', '2-5', '6-9', '10-24', '25-50', '50-99', '100+' ) as $ac ) : ?>
										<option value="<?php echo esc_attr( $ac ); ?>"><?php echo esc_html( $ac ); ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							<div class="tpd-f-group">
								<label><?php esc_html_e( 'How many clients do you book per year?', 'tpd-tool' ); ?></label>
								<select name="clients_per_year" class="tpd-line-select">
									<option value=""><?php esc_html_e( 'Select Client Count', 'tpd-tool' ); ?></option>
									<option value="1-50">1-50</option>
									<option value="51-100">51-100</option>
									<option value="101-250">101-250</option>
									<option value="250+">250+</option>
								</select>
							</div>
						</div>

						<div class="tpd-f-group">
							<label><?php esc_html_e( 'What is your PERSONAL estimated annual sales volume for this year? *', 'tpd-tool' ); ?></label>
							<select name="sales_volume" class="tpd-line-select" required>
								<option value=""><?php esc_html_e( 'Select Personal Sales Volume', 'tpd-tool' ); ?></option>
								<?php foreach ( $pers_sales as $ps ) : ?>
									<option value="<?php echo esc_attr( $ps ); ?>"><?php echo esc_html( $ps ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>

						<div class="tpd-f-group">
							<label><?php esc_html_e( 'What is your AGENCY estimated annual sales volume for this year? *', 'tpd-tool' ); ?></label>
							<select name="agency_sales_volume" class="tpd-line-select" required>
								<option value=""><?php esc_html_e( 'Select Agency Sales Volume', 'tpd-tool' ); ?></option>
								<?php foreach ( $ag_sales as $as ) : ?>
									<option value="<?php echo esc_attr( $as ); ?>"><?php echo esc_html( $as ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>

						<!-- Horizontal Checkbox + Control List (Matches Old Screenshot Layout) -->
						<div class="tpd-check-select-list">
							<!-- Consortia -->
							<div class="tpd-check-select-row">
								<label class="tpd-check-select-left">
									<input type="checkbox" name="has_consortia" value="1" class="tpd-teal-checkbox tpd-toggle-affiliation" data-target="tpd-wrap-consortia">
									<span><?php esc_html_e( 'Consortia', 'tpd-tool' ); ?></span>
								</label>
								<div class="tpd-check-select-right">
									<div id="tpd-wrap-consortia" style="display:none;">
										<select name="consortia" class="tpd-line-select tpd-other-toggle-select" data-other-input="tpd_adv_consortia_other">
											<option value=""><?php esc_html_e( 'Select Consortia', 'tpd-tool' ); ?></option>
											<?php foreach ( $consort_opts as $co ) : ?>
												<option value="<?php echo esc_attr( $co ); ?>"><?php echo esc_html( $co ); ?></option>
											<?php endforeach; ?>
										</select>
										<input type="text" name="consortia_other" id="tpd_adv_consortia_other" placeholder="<?php esc_attr_e( 'Please enter your consortia', 'tpd-tool' ); ?>" class="tpd-line-input" style="display:none; margin-top:8px;">
									</div>
								</div>
							</div>

							<!-- Host Agency -->
							<div class="tpd-check-select-row">
								<label class="tpd-check-select-left">
									<input type="checkbox" name="has_host" value="1" class="tpd-teal-checkbox tpd-toggle-affiliation" data-target="tpd-wrap-host">
									<span><?php esc_html_e( 'Host Agency', 'tpd-tool' ); ?></span>
								</label>
								<div class="tpd-check-select-right">
									<div id="tpd-wrap-host" style="display:none;">
										<select name="host_agency" class="tpd-line-select tpd-other-toggle-select" data-other-input="tpd_adv_host_other">
											<option value=""><?php esc_html_e( 'Select Host Agency', 'tpd-tool' ); ?></option>
											<?php foreach ( $host_opts as $ho ) : ?>
												<option value="<?php echo esc_attr( $ho ); ?>"><?php echo esc_html( $ho ); ?></option>
											<?php endforeach; ?>
										</select>
										<input type="text" name="host_agency_other" id="tpd_adv_host_other" placeholder="<?php esc_attr_e( 'Please enter your host agency', 'tpd-tool' ); ?>" class="tpd-line-input" style="display:none; margin-top:8px;">
									</div>
								</div>
							</div>

							<!-- Franchise -->
							<div class="tpd-check-select-row">
								<label class="tpd-check-select-left">
									<input type="checkbox" name="has_franchise" value="1" class="tpd-teal-checkbox tpd-toggle-affiliation" data-target="tpd-wrap-franchise">
									<span><?php esc_html_e( 'Franchise', 'tpd-tool' ); ?></span>
								</label>
								<div class="tpd-check-select-right">
									<div id="tpd-wrap-franchise" style="display:none;">
										<select name="franchise" class="tpd-line-select tpd-other-toggle-select" data-other-input="tpd_adv_franchise_other">
											<option value=""><?php esc_html_e( 'Select Franchise', 'tpd-tool' ); ?></option>
											<?php foreach ( $franch_opts as $fo ) : ?>
												<option value="<?php echo esc_attr( $fo ); ?>"><?php echo esc_html( $fo ); ?></option>
											<?php endforeach; ?>
										</select>
										<input type="text" name="franchise_other" id="tpd_adv_franchise_other" placeholder="<?php esc_attr_e( 'Please enter your franchise', 'tpd-tool' ); ?>" class="tpd-line-input" style="display:none; margin-top:8px;">
									</div>
								</div>
							</div>

							<!-- Industry Accreditation Rows (ARC#, CLIA#, IATA, TRUE) -->
							<div id="tpd-accreditation-group">
								<p class="tpd-f-label" style="margin:6px 0 8px;">
									<?php esc_html_e( 'Industry Accreditation Type *', 'tpd-tool' ); ?>
									<small style="color:#6b7280; font-weight:500;">(<?php esc_html_e( 'Check all that apply & add number', 'tpd-tool' ); ?>)</small>
								</p>
								<?php
								$accr_items = array(
									array( 'chk' => 'has_arc',  'inp' => 'arc_num',  'label' => 'ARC#' ),
									array( 'chk' => 'has_clia', 'inp' => 'clia_num', 'label' => 'CLIA#' ),
									array( 'chk' => 'has_iata', 'inp' => 'iata_num', 'label' => 'IATA' ),
									array( 'chk' => 'has_true', 'inp' => 'true_num', 'label' => 'TRUE' ),
								);
								foreach ( $accr_items as $ai ) :
								?>
									<div class="tpd-check-select-row">
										<label class="tpd-check-select-left">
											<input type="checkbox" name="<?php echo esc_attr( $ai['chk'] ); ?>" value="1" class="tpd-teal-checkbox tpd-accr-chk" data-target="<?php echo esc_attr( 'tpd_' . $ai['inp'] ); ?>">
											<span><?php echo esc_html( $ai['label'] ); ?></span>
										</label>
										<div class="tpd-check-select-right">
											<input type="text" name="<?php echo esc_attr( $ai['inp'] ); ?>" id="<?php echo esc_attr( 'tpd_' . $ai['inp'] ); ?>" placeholder="<?php esc_attr_e( 'Add Number', 'tpd-tool' ); ?>" class="tpd-line-input" style="display:none;">
										</div>
									</div>
								<?php endforeach; ?>
							</div>
						</div>

						<?php
						if ( class_exists( 'TPD_Tool_CPT' ) ) {
							TPD_Tool_CPT::render_dynamic_fields_html( 'travel_advisor', 0, 0, 'registration' );
						}
						?>

						<?php if ( 2 === $steps_mode ) : ?>
							<div class="tpd-f-row-2" style="margin-top:18px;">
								<div class="tpd-f-group">
									<label><?php esc_html_e( 'Password *', 'tpd-tool' ); ?></label>
									<div style="position:relative;">
										<input type="password" name="password" <?php echo $is_logged_in_supplier ? '' : 'required'; ?> placeholder="<?php esc_attr_e( 'Enter Password', 'tpd-tool' ); ?>" class="tpd-line-input" style="padding-right:34px;">
										<button type="button" class="tpd-pwd-toggle-btn" style="position:absolute; right:4px; top:50%; transform:translateY(-50%); background:none; border:none; cursor:pointer; color:#6b7280;" aria-label="<?php esc_attr_e( 'Show or hide password', 'tpd-tool' ); ?>"><i class="fa-solid fa-eye"></i></button>
									</div>
									<small style="color:#6b7280; font-size:11px; margin-top:4px; display:block;"><?php esc_html_e( 'Minimum 8 characters, 1 uppercase, 1 lowercase, 1 number.', 'tpd-tool' ); ?></small>
								</div>
								<div class="tpd-f-group">
									<label><?php esc_html_e( 'Confirm Password *', 'tpd-tool' ); ?></label>
									<div style="position:relative;">
										<input type="password" name="confirm_password" <?php echo $is_logged_in_supplier ? '' : 'required'; ?> placeholder="<?php esc_attr_e( 'Confirm Password', 'tpd-tool' ); ?>" class="tpd-line-input" style="padding-right:34px;">
										<button type="button" class="tpd-pwd-toggle-btn" style="position:absolute; right:4px; top:50%; transform:translateY(-50%); background:none; border:none; cursor:pointer; color:#6b7280;" aria-label="<?php esc_attr_e( 'Show or hide password', 'tpd-tool' ); ?>"><i class="fa-solid fa-eye"></i></button>
									</div>
								</div>
							</div>
							<input type="hidden" name="tier" value="basic">
							<input type="hidden" name="payment_gateway" value="Stripe">
							<input type="hidden" name="billing_cycle" value="Month">
							<div style="display:flex; gap:14px; margin-top:26px;">
								<button type="button" class="tpd-btn-teal-outline tpd-wizard-prev-btn" data-prev="1" style="flex:1;">
									<i class="fa-solid fa-caret-left"></i> <?php esc_html_e( 'PREVIOUS STEP', 'tpd-tool' ); ?>
								</button>
								<button type="submit" class="tpd-btn-teal-solid" style="flex:1.4;">
									<?php esc_html_e( 'COMPLETE REGISTRATION', 'tpd-tool' ); ?> <i class="fa-solid fa-check"></i>
								</button>
							</div>
						<?php else : ?>
							<div style="display:flex; gap:14px; margin-top:26px;">
								<button type="button" class="tpd-btn-teal-outline tpd-wizard-prev-btn" data-prev="1" style="flex:1;">
									<i class="fa-solid fa-caret-left"></i> <?php esc_html_e( 'PREVIOUS STEP', 'tpd-tool' ); ?>
								</button>
								<button type="button" class="tpd-btn-teal-outline tpd-wizard-next-btn" data-next="3" style="flex:1;">
									<?php esc_html_e( 'NEXT STEP', 'tpd-tool' ); ?> <i class="fa-solid fa-caret-right"></i>
								</button>
							</div>
						<?php endif; ?>
					</div>

					<!-- STEP 3: ONE FINAL STEP (Password, Plan, CAPTCHA & Legal) -->
					<?php if ( 3 === $steps_mode ) : ?>
					<div class="tpd-step-pane tpd-wizard-pane" data-step="3" data-step-pane="3">
						<p class="tpd-pane-kicker"><?php esc_html_e( 'One Final Step', 'tpd-tool' ); ?></p>
						<h3 class="tpd-pane-heading"><?php esc_html_e( 'Account Creation & Membership Plan', 'tpd-tool' ); ?></h3>

						<!-- Dual-Portal Credential Mode Selector -->
						<div id="tpd-adv-dual-cred-box" style="<?php echo $is_logged_in_supplier ? 'display:block;' : 'display:none;'; ?> background:#f3f4ee; border:1.5px solid #d6d1c7; border-radius:10px; padding:18px; margin-bottom:22px;">
							<strong style="display:block; font-size:13.5px; color:#1e5d6f; margin-bottom:10px;">
								<i class="fa-solid fa-key" style="color:#236a7f;"></i> <?php esc_html_e( 'Dual-Dashboard Login Preference', 'tpd-tool' ); ?>
							</strong>
							<label style="display:flex; align-items:center; gap:8px; font-size:13px; color:#2d3748; margin-bottom:8px; cursor:pointer;">
								<input type="radio" name="credential_mode" value="same" checked class="tpd-adv-cred-mode-radio">
								<span><?php esc_html_e( 'Use the SAME Username & Password as my Supplier account for both dashboards', 'tpd-tool' ); ?></span>
							</label>
							<label style="display:flex; align-items:center; gap:8px; font-size:13px; color:#2d3748; cursor:pointer;">
								<input type="radio" name="credential_mode" value="separate" class="tpd-adv-cred-mode-radio">
								<span><?php esc_html_e( 'Create a DIFFERENT Username & Password specifically for my Advisor Dashboard', 'tpd-tool' ); ?></span>
							</label>

							<?php if ( ! $is_logged_in_supplier ) : ?>
								<div id="tpd-adv-verify-existing-pwd-wrap" style="margin-top:14px; padding-top:12px; border-top:1px dashed #d6d1c7;">
									<label style="font-size:12.5px; font-weight:700; color:#236a7f; display:block; margin-bottom:4px;">
										<?php esc_html_e( 'Verify Your Current Supplier Password * (Required to link accounts)', 'tpd-tool' ); ?>
									</label>
									<input type="password" name="existing_account_password" id="tpd_adv_existing_pwd" placeholder="<?php esc_attr_e( 'Enter your existing Supplier password', 'tpd-tool' ); ?>" class="tpd-line-input">
								</div>
							<?php endif; ?>
						</div>

						<div class="tpd-f-row-2" id="tpd-adv-new-pwd-row" style="<?php echo $is_logged_in_supplier ? 'display:none;' : ''; ?>">
							<div class="tpd-f-group">
								<label id="tpd-adv-pwd-label"><?php esc_html_e( 'Password *', 'tpd-tool' ); ?></label>
								<div style="position:relative;">
									<input type="password" name="password" id="tpd_advisor_password" <?php echo $is_logged_in_supplier ? '' : 'required'; ?> placeholder="<?php esc_attr_e( 'Enter Password', 'tpd-tool' ); ?>" class="tpd-line-input" style="padding-right:34px;">
									<button type="button" class="tpd-pwd-toggle-btn" style="position:absolute; right:4px; top:50%; transform:translateY(-50%); background:none; border:none; cursor:pointer; color:#6b7280;" title="<?php esc_attr_e( 'Show / Hide Password', 'tpd-tool' ); ?>" aria-label="<?php esc_attr_e( 'Show or hide password', 'tpd-tool' ); ?>">
										<i class="fa-solid fa-eye"></i>
									</button>
								</div>
								<small style="color:#6b7280; font-size:11px; margin-top:4px; display:block;">
									<?php esc_html_e( 'Minimum 8 characters, 1 uppercase, 1 lowercase, 1 number.', 'tpd-tool' ); ?>
								</small>
							</div>
							<div class="tpd-f-group">
								<label><?php esc_html_e( 'Confirm Password *', 'tpd-tool' ); ?></label>
								<div style="position:relative;">
									<input type="password" name="confirm_password" id="tpd_advisor_confirm_password" <?php echo $is_logged_in_supplier ? '' : 'required'; ?> placeholder="<?php esc_attr_e( 'Confirm Password', 'tpd-tool' ); ?>" class="tpd-line-input" style="padding-right:34px;">
									<button type="button" class="tpd-pwd-toggle-btn" style="position:absolute; right:4px; top:50%; transform:translateY(-50%); background:none; border:none; cursor:pointer; color:#6b7280;" title="<?php esc_attr_e( 'Show / Hide Password', 'tpd-tool' ); ?>" aria-label="<?php esc_attr_e( 'Show or hide password', 'tpd-tool' ); ?>">
										<i class="fa-solid fa-eye"></i>
									</button>
								</div>
							</div>
						</div>

						<!-- Choose Your Advisor Membership Plan * (MONTHLY / ANNUALLY switcher, Stripe-only) -->
						<div class="tpd-f-group" style="margin-top:16px;">
							<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:10px;">
								<label style="margin-bottom:0;"><?php esc_html_e( 'Choose Your Advisor Membership Plan *', 'tpd-tool' ); ?></label>
								<div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
									<span id="tpd-adv-annual-save-badge" style="display:inline-flex; align-items:center; gap:5px; font-size:11.5px; font-weight:700; padding:4px 10px; border-radius:999px; background:#eeece4; color:#4b5563; border:1px solid #d6d1c7; transition:all 0.25s ease;">
										<i class="fa-solid fa-bolt"></i> <?php esc_html_e( 'Save 25% on Annual Plan', 'tpd-tool' ); ?>
									</span>
									<div class="tpd-billing-switch" style="display:inline-flex; background:#eeece4; border-radius:8px; padding:3px; border:1px solid #d6d1c7;">
										<button type="button" class="tpd-billing-cycle-btn active" data-cycle="Month" style="border:none; background:#236a7f; color:#fff; font-size:11.5px; font-weight:700; padding:5px 12px; border-radius:6px; cursor:pointer;">
											<?php esc_html_e( 'Monthly', 'tpd-tool' ); ?>
										</button>
										<button type="button" class="tpd-billing-cycle-btn" data-cycle="Year" style="border:none; background:transparent; color:#4b5563; font-size:11.5px; font-weight:700; padding:5px 12px; border-radius:6px; cursor:pointer;">
											<?php esc_html_e( 'Annually', 'tpd-tool' ); ?>
										</button>
									</div>
								</div>
							</div>
							<input type="hidden" name="payment_gateway" value="Stripe">
							<input type="hidden" name="billing_cycle" id="tpd_adv_billing_cycle_select" value="Month">
							<div class="tpd-plan-cards-row">
								<?php
								$first_plan = true;
								foreach ( $plans as $p_slug => $p_info ) :
									$m_price     = isset( $p_info['monthly_price'] ) ? (float) $p_info['monthly_price'] : 0;
									$y_price     = isset( $p_info['yearly_price'] ) ? (float) $p_info['yearly_price'] : ( isset( $p_info['annual_price'] ) ? (float) $p_info['annual_price'] : 0 );
									$y_equiv_mo  = $y_price > 0 ? round( $y_price / 12, 2 ) : 0;
									$features    = isset( $p_info['features_list'] ) ? (array) $p_info['features_list'] : ( isset( $p_info['features'] ) ? (array) $p_info['features'] : array() );
									$m_label     = $m_price <= 0 ? __( 'Free', 'tpd-tool' ) : $currency_sym . number_format( $m_price, 2 ) . '/' . __( 'month', 'tpd-tool' );
									$y_label     = $y_equiv_mo <= 0 ? __( 'Free', 'tpd-tool' ) : $currency_sym . number_format( $y_equiv_mo, 2 ) . '/' . __( 'month', 'tpd-tool' );
									$m_sub_label = $m_price <= 0 ? __( 'Free Forever', 'tpd-tool' ) : __( 'Paid Monthly', 'tpd-tool' );
									$y_sub_label = $y_equiv_mo <= 0 ? __( 'Free Forever', 'tpd-tool' ) : __( 'Paid Annually', 'tpd-tool' );
								?>
									<label class="tpd-plan-card-option <?php echo $first_plan ? 'selected' : ''; ?>">
										<input type="radio" name="tier" class="tpd-plan-radio" value="<?php echo esc_attr( $p_slug ); ?>" data-monthly="<?php echo esc_attr( $m_price ); ?>" data-yearly="<?php echo esc_attr( $y_price ); ?>" <?php checked( $first_plan ); ?> style="margin-right:6px;">
										<strong style="font-size:14.5px; color:#1e5d6f;"><?php echo esc_html( $p_info['name'] ); ?></strong>
										<div class="tpd-plan-price-display" data-monthly-label="<?php echo esc_attr( $m_label ); ?>" data-yearly-label="<?php echo esc_attr( $y_label ); ?>" style="font-size:17px; font-weight:800; color:#236a7f; margin:6px 0 2px;">
											<?php echo esc_html( $m_label ); ?>
										</div>
										<div class="tpd-plan-billing-sub" data-monthly-sub="<?php echo esc_attr( $m_sub_label ); ?>" data-yearly-sub="<?php echo esc_attr( $y_sub_label ); ?>" style="font-size:11px; font-weight:700; color:#6b7280; margin-bottom:8px;">
											<?php echo esc_html( $m_sub_label ); ?>
										</div>
										<ul style="list-style:none; padding:0; margin:6px 0 0; font-size:11.5px; color:#4b5563;">
											<?php foreach ( $features as $f_line ) : ?>
												<li style="margin-bottom:4px; line-height:1.35;"><i class="fa-solid fa-check" style="color:#236a7f; margin-right:4px;"></i><?php echo esc_html( $f_line ); ?></li>
											<?php endforeach; ?>
										</ul>
									</label>
								<?php
									$first_plan = false;
								endforeach;
								?>
							</div>
						</div>

						<!-- CAPTCHA -->
						<div class="tpd-f-group" style="background:#f3f4ee; border:1px solid #e7e3db; border-radius:10px; padding:14px 16px; margin-bottom:16px;">
							<?php if ( ! empty( $turnstile_key ) ) : ?>
								<div class="cf-turnstile" data-sitekey="<?php echo esc_attr( $turnstile_key ); ?>"></div>
								<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
							<?php else : ?>
								<label style="margin-bottom:4px;"><i class="fa-solid fa-shield-halved" style="color:#236a7f;"></i> <?php echo esc_html( $captcha_ch['question'] ); ?> *</label>
								<input type="hidden" name="tpd_captcha_token" value="<?php echo esc_attr( $captcha_ch['token'] ); ?>">
								<input type="text" name="tpd_captcha_answer" required inputmode="numeric" placeholder="<?php esc_attr_e( 'Enter numeric answer', 'tpd-tool' ); ?>" class="tpd-line-input" style="max-width:220px;">
							<?php endif; ?>
						</div>

						<!-- Agree to Terms & Conditions and Privacy Policy -->
						<div class="tpd-f-group" style="margin-bottom:18px;">
							<label style="display:flex; align-items:flex-start; gap:10px; font-size:13px; color:#2d3748; font-weight:500; cursor:pointer;">
								<input type="checkbox" name="accept_terms" value="1" required style="margin-top:3px;">
								<span>
									<?php
									printf(
										/* translators: 1: Terms link, 2: Privacy link */
										wp_kses_post( __( 'I agree to the %1$s and %2$s *', 'tpd-tool' ) ),
										'<a href="' . esc_url( $terms_url ) . '" target="_blank" style="color:#236a7f; font-weight:700; text-decoration:underline;">' . esc_html__( 'Terms & Conditions', 'tpd-tool' ) . '</a>',
										'<a href="' . esc_url( $privacy_url ) . '" target="_blank" style="color:#236a7f; font-weight:700; text-decoration:underline;">' . esc_html__( 'Privacy Policy', 'tpd-tool' ) . '</a>'
									);
									?>
								</span>
							</label>
						</div>

						<div style="display:flex; gap:14px; margin-top:24px;">
							<button type="button" class="tpd-btn-teal-outline tpd-wizard-prev-btn" data-prev="2" style="flex:1;">
								<i class="fa-solid fa-caret-left"></i> <?php esc_html_e( 'PREVIOUS STEP', 'tpd-tool' ); ?>
							</button>
							<button type="submit" class="tpd-btn-teal-solid" id="tpd-advisor-reg-btn" style="flex:1.4;">
								<?php esc_html_e( 'COMPLETE REGISTRATION', 'tpd-tool' ); ?> <i class="fa-solid fa-caret-right"></i>
							</button>
						</div>
					</div>
					<?php endif; ?>

					<div class="tpd-reg-status" style="display:none;"></div>
				</form>

				<!-- Footer Links inside Card -->
				<div class="tpd-card-Support-links">
					<span><?php esc_html_e( 'Already Registered ?', 'tpd-tool' ); ?> <a href="<?php echo esc_url( home_url( '/advisor-login/' ) ); ?>"><?php esc_html_e( 'Login', 'tpd-tool' ); ?></a></span>
					<a href="mailto:support@travelpartnerdirectory.com"><?php esc_html_e( 'Contact Support', 'tpd-tool' ); ?></a>
					<a href="<?php echo esc_url( $how_to_guide_url ); ?>"<?php echo $how_to_is_pdf ? ' target="_blank" rel="noopener"' : ''; ?>><?php esc_html_e( 'How to Guide', 'tpd-tool' ); ?></a>
				</div>
			</div>

			<!-- Bottom Switcher Bar -->
			<a href="<?php echo esc_url( home_url( '/supplier-registration/' ) ); ?>" class="tpd-bottom-switch-bar">
				<?php esc_html_e( 'LOOKING FOR SUPPLIER REGISTRATION? CLICK HERE', 'tpd-tool' ); ?>
			</a>
		</div>
	</main>
</div>

<script>
(function() {
	var ajaxUrl = '<?php echo esc_js( admin_url( 'admin-ajax.php' ) ); ?>';
	var nonce = '<?php echo esc_js( wp_create_nonce( 'tpd_nonce' ) ); ?>';
	var sameRoleBlocked = false;

	function activateCrossRoleAdvisorMode(data) {
		document.getElementById('tpd_adv_confirm_cross_role').value = '1';
		var banner = document.getElementById('tpd-adv-cross-role-banner');
		if (banner) banner.style.display = 'block';
		var dualCredBox = document.getElementById('tpd-adv-dual-cred-box');
		if (dualCredBox) dualCredBox.style.display = 'block';

		if (data) {
			var fn = document.getElementById('tpd_adv_first_name');
			var ln = document.getElementById('tpd_adv_last_name');
			var ph = document.getElementById('tpd_adv_phone');
			var un = document.getElementById('tpd_adv_username');
			var hd = document.getElementById('tpd_adv_handle');
			if (fn && !fn.value && data.first_name) fn.value = data.first_name;
			if (ln && !ln.value && data.last_name) ln.value = data.last_name;
			if (ph && !ph.value && data.phone) ph.value = data.phone;
			if (un && !un.value && data.existing_username) un.value = data.existing_username;
			if (hd && !hd.value && data.existing_username) hd.value = data.existing_username;
		}
		updateAdvisorCredentialFields();
	}

	function updateAdvisorCredentialFields() {
		var isCrossRole = document.getElementById('tpd_adv_confirm_cross_role').value === '1';
		var checkedRadio = document.querySelector('input.tpd-adv-cred-mode-radio:checked');
		var mode = checkedRadio ? checkedRadio.value : 'same';
		var pwdRow = document.getElementById('tpd-adv-new-pwd-row');
		var pwdInp = document.getElementById('tpd_advisor_password');
		var cnfInp = document.getElementById('tpd_advisor_confirm_password');
		var pwdLbl = document.getElementById('tpd-adv-pwd-label');

		if (!isCrossRole) {
			if (pwdRow) pwdRow.style.display = '';
			if (pwdInp) pwdInp.required = true;
			if (cnfInp) cnfInp.required = true;
			return;
		}

		if (mode === 'same') {
			if (pwdRow) pwdRow.style.display = 'none';
			if (pwdInp) { pwdInp.required = false; pwdInp.value = ''; }
			if (cnfInp) { cnfInp.required = false; cnfInp.value = ''; }
		} else {
			if (pwdRow) pwdRow.style.display = '';
			if (pwdLbl) pwdLbl.textContent = 'New Separate Advisor Password *';
			if (pwdInp) pwdInp.required = true;
			if (cnfInp) cnfInp.required = true;
		}
	}

	document.querySelectorAll('.tpd-adv-cred-mode-radio').forEach(function(r) {
		r.addEventListener('change', updateAdvisorCredentialFields);
	});

	var acceptBtn = document.getElementById('tpd-adv-cr-accept-btn');
	if (acceptBtn) {
		acceptBtn.addEventListener('click', function() {
			document.getElementById('tpd-adv-cr-actions').style.display = 'none';
			activateCrossRoleAdvisorMode();
		});
	}

	function checkAdvisorEmail(email, callback) {
		if (!email || email.indexOf('@') === -1) {
			if (callback) callback('available');
			return;
		}
		var fd = new FormData();
		fd.append('action', 'tpd_check_registration_email');
		fd.append('email', email);
		fd.append('target_role', 'travel_advisor');
		fd.append('nonce', nonce);

		fetch(ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
			.then(function(r) { return r.json(); })
			.then(function(res) {
				var sameAlert = document.getElementById('tpd-adv-same-role-alert');
				var crossBanner = document.getElementById('tpd-adv-cross-role-banner');
				if (res.success && res.data) {
					if (res.data.status === 'same_role_exists') {
						sameRoleBlocked = true;
						if (crossBanner) crossBanner.style.display = 'none';
						if (sameAlert) {
							document.getElementById('tpd-adv-same-role-msg').textContent = res.data.message;
							sameAlert.style.display = 'block';
						}
						if (callback) callback('same_role_exists');
					} else if (res.data.status === 'cross_role_available') {
						sameRoleBlocked = false;
						if (sameAlert) sameAlert.style.display = 'none';
						activateCrossRoleAdvisorMode(res.data);
						if (callback) callback('cross_role_available');
					} else {
						sameRoleBlocked = false;
						if (sameAlert) sameAlert.style.display = 'none';
						if (crossBanner) crossBanner.style.display = 'none';
						document.getElementById('tpd_adv_confirm_cross_role').value = '0';
						var dualCredBox = document.getElementById('tpd-adv-dual-cred-box');
						if (dualCredBox) dualCredBox.style.display = 'none';
						updateAdvisorCredentialFields();
						if (callback) callback('available');
					}
				} else if (callback) {
					callback('available');
				}
			})
			.catch(function() {
				if (callback) callback('available');
			});
	}

	// Digits-only Phone Input Enforcement
	var advPhoneInp = document.getElementById('tpd_adv_phone');
	var advPhoneStat = document.getElementById('tpd-adv-phone-status');
	if (advPhoneInp) {
		advPhoneInp.addEventListener('input', function() {
			var cleaned = advPhoneInp.value.replace(/\D+/g, '');
			if (advPhoneInp.value !== cleaned) {
				advPhoneInp.value = cleaned;
				if (advPhoneStat) {
					advPhoneStat.textContent = '<?php echo esc_js( __( 'Numbers only (no letters or symbols).', 'tpd-tool' ) ); ?>';
					advPhoneStat.style.display = 'block';
				}
			} else if (advPhoneStat && cleaned.length > 0) {
				advPhoneStat.style.display = 'none';
			}
		});
	}

	function isStrictEmail(val) {
		return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(String(val || '').trim());
	}

	var advEmailStat = document.getElementById('tpd-adv-email-status');
	var emailInp = document.getElementById('tpd_adv_email');
	if (emailInp) {
		emailInp.addEventListener('blur', function() {
			var em = emailInp.value.trim();
			if (em && !isStrictEmail(em)) {
				if (advEmailStat) {
					advEmailStat.textContent = '<?php echo esc_js( __( 'Please enter a valid email address (name@domain.com).', 'tpd-tool' ) ); ?>';
					advEmailStat.style.display = 'block';
				}
				emailInp.style.borderBottomColor = '#dc2626';
				return;
			}
			if (advEmailStat) advEmailStat.style.display = 'none';
			checkAdvisorEmail(em);
		});
		if (emailInp.value.trim() && isStrictEmail(emailInp.value.trim())) {
			checkAdvisorEmail(emailInp.value.trim());
		}
	}

	function switchAdvisorStep(targetStep) {
		var form = document.getElementById('tpd-advisor-registration-form');
		if (!form) return;
		var panes = form.querySelectorAll('.tpd-step-pane');
		panes.forEach(function(p) {
			var s = parseInt(p.getAttribute('data-step') || p.getAttribute('data-step-pane'), 10);
			if (s === targetStep) {
				p.classList.add('active');
			} else {
				p.classList.remove('active');
			}
		});
		var steps = document.querySelectorAll('#tpd-advisor-stepper .tpd-v-step');
		steps.forEach(function(st) {
			var s = parseInt(st.getAttribute('data-step'), 10);
			st.classList.remove('active', 'done');
			if (s < targetStep) st.classList.add('done');
			else if (s === targetStep) st.classList.add('active');
		});
		var card = form.closest('.tpd-split-card');
		if (card) {
			card.scrollIntoView({ behavior: 'smooth', block: 'start' });
		}
	}

	function getStepErrorBox(pane) {
		if (!pane) return null;
		var box = pane.querySelector('.tpd-step-error-msg');
		if (!box) {
			box = document.createElement('div');
			box.className = 'tpd-step-error-msg';
			var actions = pane.querySelector('.tpd-wizard-next-btn');
			var actionsRow = actions ? actions.parentElement : null;
			if (actionsRow && actionsRow.parentNode) {
				actionsRow.parentNode.insertBefore(box, actionsRow);
			} else {
				pane.appendChild(box);
			}
		}
		return box;
	}

	function showStepError(pane, msg) {
		var box = getStepErrorBox(pane);
		if (!box) return;
		box.innerHTML = '<i class="fa-solid fa-circle-exclamation" style="margin-right:6px;"></i>' + msg;
		box.classList.add('visible');
	}

	function clearStepError(pane) {
		if (!pane) return;
		var box = pane.querySelector('.tpd-step-error-msg');
		if (box) {
			box.classList.remove('visible');
			box.textContent = '';
		}
	}

	function getFieldLabelText(inp) {
		var grp = inp.closest('.tpd-f-group');
		var lbl = grp ? grp.querySelector('label') : null;
		if (!lbl) {
			var row = inp.closest('.tpd-check-select-row');
			lbl = row ? row.querySelector('.tpd-check-select-left span') : null;
		}
		var text = lbl ? lbl.textContent : (inp.getAttribute('placeholder') || inp.name || 'Required field');
		return text.replace(/\s*\*\s*$/, '').trim();
	}

	document.addEventListener('click', function(e) {
		var nextBtn = e.target.closest('#tpd-advisor-registration-form .tpd-wizard-next-btn');
		if (nextBtn) {
			e.preventDefault();
			e.stopImmediatePropagation();
			var currentPane = nextBtn.closest('.tpd-step-pane');
			clearStepError(currentPane);
			var nextStep = parseInt(nextBtn.getAttribute('data-next'), 10);
			var requiredFields = currentPane.querySelectorAll('input[required], select[required], textarea[required]');
			var valid = true;
			var firstBad = null;
			var missingNames = [];
			requiredFields.forEach(function(inp) {
				if (inp.offsetParent === null) {
					return;
				}
				if (!inp.value || !inp.value.trim()) {
					valid = false;
					inp.style.borderBottomColor = '#dc2626';
					if (!firstBad) firstBad = inp;
					var lblTxt = getFieldLabelText(inp);
					if (lblTxt && missingNames.indexOf(lblTxt) === -1) {
						missingNames.push(lblTxt);
					}
				} else {
					inp.style.borderBottomColor = '#2d3748';
				}
			});
			if (!valid) {
				var msgText = missingNames.length
					? '<?php echo esc_js( __( 'Please complete the required field(s): ', 'tpd-tool' ) ); ?>' + missingNames.join(', ')
					: '<?php echo esc_js( __( 'Please complete all required (*) fields before continuing.', 'tpd-tool' ) ); ?>';
				showStepError(currentPane, msgText);
				if (firstBad) {
					firstBad.scrollIntoView({ behavior: 'smooth', block: 'center' });
					setTimeout(function() { firstBad.focus(); }, 120);
				}
				return;
			}

			if (nextStep === 2) {
				if (advPhoneInp && !/^[0-9]+$/.test(advPhoneInp.value.trim())) {
					advPhoneInp.value = advPhoneInp.value.replace(/\D+/g, '');
					if (!advPhoneInp.value.trim()) {
						if (advPhoneStat) {
							advPhoneStat.textContent = '<?php echo esc_js( __( 'Please enter a valid numeric phone number.', 'tpd-tool' ) ); ?>';
							advPhoneStat.style.display = 'block';
						}
						showStepError(currentPane, '<?php echo esc_js( __( 'Please enter a valid numeric phone number.', 'tpd-tool' ) ); ?>');
						advPhoneInp.scrollIntoView({ behavior: 'smooth', block: 'center' });
						advPhoneInp.focus();
						return;
					}
				}
				if (emailInp && !isStrictEmail(emailInp.value.trim())) {
					if (advEmailStat) {
						advEmailStat.textContent = '<?php echo esc_js( __( 'Please enter a valid email address (name@domain.com).', 'tpd-tool' ) ); ?>';
						advEmailStat.style.display = 'block';
					}
					emailInp.style.borderBottomColor = '#dc2626';
					showStepError(currentPane, '<?php echo esc_js( __( 'Please enter a valid email address (name@domain.com).', 'tpd-tool' ) ); ?>');
					emailInp.scrollIntoView({ behavior: 'smooth', block: 'center' });
					emailInp.focus();
					return;
				}
				if (window.tpdAdvHandleTaken) {
					var hdEl = document.getElementById('tpd_adv_handle');
					showStepError(currentPane, '<?php echo esc_js( __( 'This Profile Handle is already taken. Please choose another.', 'tpd-tool' ) ); ?>');
					if (hdEl) { hdEl.scrollIntoView({ behavior: 'smooth', block: 'center' }); hdEl.focus(); }
					return;
				}
				if (window.tpdAdvUsernameTaken) {
					var unEl = document.getElementById('tpd_adv_username');
					showStepError(currentPane, '<?php echo esc_js( __( 'This Username is already taken. Please choose another.', 'tpd-tool' ) ); ?>');
					if (unEl) { unEl.scrollIntoView({ behavior: 'smooth', block: 'center' }); unEl.focus(); }
					return;
				}
				if (emailInp) {
					checkAdvisorEmail(emailInp.value.trim(), function(status) {
						if (status !== 'same_role_exists') {
							switchAdvisorStep(nextStep);
						} else {
							showStepError(currentPane, '<?php echo esc_js( __( 'This email is already registered as a Travel Advisor. Please log in instead.', 'tpd-tool' ) ); ?>');
						}
					});
					return;
				}
			}

			if (nextStep === 3) {
				var anyAccr = false;
				document.querySelectorAll('.tpd-accr-chk').forEach(function(chk) {
					if (chk.checked) {
						var inpId = chk.getAttribute('data-target');
						var inp = document.getElementById(inpId);
						if (inp && inp.value.trim()) {
							anyAccr = true;
						}
					}
				});
				if (!anyAccr) {
					var accrMsg = '<?php echo esc_js( __( 'Please check at least one Industry Accreditation Type (ARC#, CLIA#, IATA, or TRUE) and add your number.', 'tpd-tool' ) ); ?>';
					showStepError(currentPane, accrMsg);
					var ag = document.getElementById('tpd-accreditation-group');
					if (ag) ag.scrollIntoView({ behavior: 'smooth', block: 'center' });
					return;
				}
			}

			switchAdvisorStep(nextStep);
			return;
		}

		var prevBtn = e.target.closest('#tpd-advisor-registration-form .tpd-wizard-prev-btn');
		if (prevBtn) {
			e.preventDefault();
			e.stopImmediatePropagation();
			var prevStep = parseInt(prevBtn.getAttribute('data-prev'), 10);
			switchAdvisorStep(prevStep);
		}
	}, true);

	// Instant Profile Handle Availability Check
	window.tpdAdvHandleTaken = false;
	var advHandleInp = document.getElementById('tpd_adv_handle');
	var advHandleStat = document.getElementById('tpd-adv-handle-status');
	if (advHandleInp && advHandleStat) {
		advHandleInp.addEventListener('blur', function() {
			var val = advHandleInp.value.trim();
			if (!val) {
				advHandleStat.style.display = 'none';
				window.tpdAdvHandleTaken = false;
				return;
			}
			var fd = new FormData();
			fd.append('action', 'tpd_check_profile_handle');
			fd.append('profile_handle', val);
			fd.append('nonce', nonce);
			fetch(ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
				.then(function(r) { return r.json(); })
				.then(function(res) {
					if (res.success && res.data) {
						advHandleStat.style.display = 'block';
						advHandleStat.textContent = res.data.message;
						window.tpdAdvHandleTaken = !res.data.available;
						advHandleStat.style.color = res.data.available ? '#15803d' : '#dc2626';
						advHandleInp.style.borderBottomColor = res.data.available ? '#2d3748' : '#dc2626';
					}
				});
		});
	}

	// Instant Username Availability Check
	window.tpdAdvUsernameTaken = false;
	var advUserInp = document.getElementById('tpd_adv_username');
	var advUserStat = document.getElementById('tpd-adv-username-status');
	if (advUserInp && advUserStat) {
		advUserInp.addEventListener('blur', function() {
			var val = advUserInp.value.trim();
			if (!val) {
				advUserStat.style.display = 'none';
				window.tpdAdvUsernameTaken = false;
				return;
			}
			var fd = new FormData();
			fd.append('action', 'tpd_check_username');
			fd.append('username', val);
			fd.append('nonce', nonce);
			fetch(ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
				.then(function(r) { return r.json(); })
				.then(function(res) {
					if (res.success && res.data) {
						advUserStat.style.display = 'block';
						advUserStat.textContent = res.data.message;
						window.tpdAdvUsernameTaken = !res.data.available;
						advUserStat.style.color = res.data.available ? '#15803d' : '#dc2626';
						advUserInp.style.borderBottomColor = res.data.available ? '#2d3748' : '#dc2626';
					}
				});
		});
	}

	// Same address as advisor button
	var sameAddrBtn = document.getElementById('tpd-btn-same-address');
	if (sameAddrBtn) {
		sameAddrBtn.addEventListener('click', function() {
			var src = document.getElementById('tpd_advisor_location_input');
			var dst = document.getElementById('tpd_agency_address_input');
			var srcCity = document.getElementById('tpd_adv_city');
			var dstCity = document.getElementById('tpd_agency_city');
			var srcState = document.getElementById('tpd_adv_state');
			var dstState = document.getElementById('tpd_agency_state');
			if (src && dst && src.value.trim()) {
				dst.value = src.value.trim();
				dst.style.borderBottomColor = '#236a7f';
				if (srcCity && dstCity) dstCity.value = srcCity.value.trim();
				if (srcState && dstState) dstState.value = srcState.value.trim();
			} else if (src) {
				src.focus();
			}
		});
	}

	// Role & Agency Structure "Other (fill in)" toggles
	function bindOtherToggle(selectId, inputId) {
		var sel = document.getElementById(selectId);
		var inp = document.getElementById(inputId);
		if (!sel || !inp) return;
		sel.addEventListener('change', function() {
			if (sel.value === 'Other') {
				inp.style.display = 'block';
				inp.required = true;
			} else {
				inp.style.display = 'none';
				inp.required = false;
				inp.value = '';
			}
		});
	}
	bindOtherToggle('tpd_adv_role_select', 'tpd_adv_role_other');
	bindOtherToggle('tpd_adv_structure_select', 'tpd_adv_structure_other');

	// Consortia, Host, Franchise checkbox -> dropdown + Other free-text
	document.querySelectorAll('.tpd-toggle-affiliation').forEach(function(chk) {
		function syncBox() {
			var box = document.getElementById(chk.getAttribute('data-target'));
			if (!box) return;
			box.style.display = chk.checked ? 'block' : 'none';
			var sel = box.querySelector('select');
			if (!chk.checked && sel) {
				sel.value = '';
				var otherEl = document.getElementById(sel.getAttribute('data-other-input'));
				if (otherEl) {
					otherEl.style.display = 'none';
					otherEl.value = '';
					otherEl.required = false;
				}
			}
		}
		chk.addEventListener('change', syncBox);
		syncBox();
	});
	document.querySelectorAll('.tpd-other-toggle-select').forEach(function(sel) {
		sel.addEventListener('change', function() {
			var otherEl = document.getElementById(sel.getAttribute('data-other-input'));
			if (!otherEl) return;
			var isOther = (sel.value === 'Other');
			otherEl.style.display = isOther ? 'block' : 'none';
			otherEl.required = isOther;
			if (!isOther) otherEl.value = '';
			else otherEl.focus();
		});
	});

	// Accreditation checkboxes -> Add Number text input
	document.querySelectorAll('.tpd-accr-chk').forEach(function(chk) {
		function syncAccr() {
			var inp = document.getElementById(chk.getAttribute('data-target'));
			if (!inp) return;
			inp.style.display = chk.checked ? 'block' : 'none';
			inp.required = chk.checked;
			if (!chk.checked) inp.value = '';
		}
		chk.addEventListener('change', function() {
			syncAccr();
			if (chk.checked) {
				var inp = document.getElementById(chk.getAttribute('data-target'));
				if (inp) inp.focus();
			}
		});
		syncAccr();
	});

	// Monthly / Annually billing toggle on Plan Cards
	document.querySelectorAll('.tpd-billing-cycle-btn').forEach(function(btn) {
		btn.addEventListener('click', function() {
			var cycle = btn.getAttribute('data-cycle');
			var isAnnual = (cycle === 'Year');
			document.querySelectorAll('.tpd-billing-cycle-btn').forEach(function(b) {
				var active = (b === btn);
				b.classList.toggle('active', active);
				b.style.background = active ? '#236a7f' : 'transparent';
				b.style.color = active ? '#fff' : '#4b5563';
			});
			document.querySelectorAll('.tpd-plan-price-display').forEach(function(el) {
				el.textContent = isAnnual ? el.getAttribute('data-yearly-label') : el.getAttribute('data-monthly-label');
			});
			document.querySelectorAll('.tpd-plan-billing-sub').forEach(function(el) {
				el.textContent = isAnnual ? el.getAttribute('data-yearly-sub') : el.getAttribute('data-monthly-sub');
			});
			var saveBadge = document.getElementById('tpd-adv-annual-save-badge');
			if (saveBadge) {
				if (isAnnual) {
					saveBadge.style.background = '#dcfce7';
					saveBadge.style.color = '#166534';
					saveBadge.style.borderColor = '#16a34a';
					saveBadge.style.boxShadow = '0 0 12px rgba(22, 163, 74, 0.35)';
				} else {
					saveBadge.style.background = '#eeece4';
					saveBadge.style.color = '#4b5563';
					saveBadge.style.borderColor = '#d6d1c7';
					saveBadge.style.boxShadow = 'none';
				}
			}
			var cycleSel = document.getElementById('tpd_adv_billing_cycle_select');
			if (cycleSel) cycleSel.value = cycle;
		});
	});
})();
</script>
<?php if ( ! empty( $gplaces_key ) ) : ?>
<script>
window.tpdInitAdvisorPlaces = function() {
	if (typeof google === 'undefined' || !google.maps || !google.maps.places) return;
	function bindPlacesAutocomplete(inputId, cityId, stateId) {
		var inp = document.getElementById(inputId);
		if (!inp) return;
		var ac = new google.maps.places.Autocomplete(inp, { types: ['address'] });
		ac.addListener('place_changed', function() {
			var place = ac.getPlace();
			if (!place || !place.address_components) return;
			var streetNum = '', route = '', city = '', state = '', country = '';
			place.address_components.forEach(function(comp) {
				if (comp.types.indexOf('street_number') !== -1) streetNum = comp.long_name;
				if (comp.types.indexOf('route') !== -1) route = comp.long_name;
				if (comp.types.indexOf('locality') !== -1 || comp.types.indexOf('postal_town') !== -1) city = comp.long_name;
				if (!city && comp.types.indexOf('sublocality_level_1') !== -1) city = comp.long_name;
				if (comp.types.indexOf('administrative_area_level_1') !== -1) state = comp.long_name;
				if (comp.types.indexOf('country') !== -1) country = comp.long_name;
			});
			var streetLine = (streetNum ? streetNum + ' ' : '') + route;
			if (streetLine.trim()) inp.value = streetLine.trim();
			var cityEl = document.getElementById(cityId);
			var stateEl = document.getElementById(stateId);
			if (cityEl && city) cityEl.value = city;
			if (stateEl && state) stateEl.value = state;
			if (country && inputId === 'tpd_advisor_location_input') {
				var cSel = document.querySelector('#tpd-advisor-registration-form select[name="country"]');
				if (cSel) {
					Array.prototype.some.call(cSel.options, function(opt) {
						if (opt.value.toLowerCase() === country.toLowerCase()) {
							cSel.value = opt.value;
							return true;
						}
						return false;
					});
				}
			}
		});
	}
	bindPlacesAutocomplete('tpd_advisor_location_input', 'tpd_adv_city', 'tpd_adv_state');
	bindPlacesAutocomplete('tpd_agency_address_input', 'tpd_agency_city', 'tpd_agency_state');
};
</script>
<script src="https://maps.googleapis.com/maps/api/js?key=<?php echo esc_attr( $gplaces_key ); ?>&libraries=places&callback=tpdInitAdvisorPlaces" async defer></script>
<?php else : ?>
<script>
(function() {
	var ajaxUrl = '<?php echo esc_js( admin_url( 'admin-ajax.php' ) ); ?>';
	var nonce   = '<?php echo esc_js( wp_create_nonce( 'tpd_nonce' ) ); ?>';

	function bindFreeAddressSearch(inputId, menuId, cityId, stateId) {
		var inp = document.getElementById(inputId);
		var menu = document.getElementById(menuId);
		if (!inp || !menu) return;
		var timer = null;
		var reqSeq = 0;
		var activeCtrl = null;

		function hideMenu() {
			menu.style.display = 'none';
			menu.innerHTML = '';
		}

		function showStatusMsg(text) {
			menu.innerHTML = '';
			var div = document.createElement('div');
			div.style.padding = '9px 12px';
			div.style.fontSize = '12px';
			div.style.color = '#6b7280';
			div.textContent = text;
			menu.appendChild(div);
			menu.style.display = 'block';
		}

		function applyResolved(res) {
			if (!res) return;
			if (res.street) inp.value = res.street;
			inp.style.borderBottomColor = '#236a7f';
			var cityEl = document.getElementById(cityId);
			var stateEl = document.getElementById(stateId);
			if (cityEl && res.city) cityEl.value = res.city;
			if (stateEl && res.state) stateEl.value = res.state;
			if (res.country && inputId === 'tpd_advisor_location_input') {
				var cSel = document.querySelector('#tpd-advisor-registration-form select[name="country"]');
				if (cSel) {
					var target = String(res.country).toLowerCase();
					if (target === 'united states of america' || target === 'usa') target = 'united states';
					Array.prototype.some.call(cSel.options, function(opt) {
						if (opt.value.toLowerCase() === target) {
							cSel.value = opt.value;
							return true;
						}
						return false;
					});
				}
			}
		}

		inp.addEventListener('input', function() {
			clearTimeout(timer);
			if (activeCtrl && typeof activeCtrl.abort === 'function') {
				activeCtrl.abort();
				activeCtrl = null;
			}
			var q = inp.value.trim();
			if (q.length < 3) {
				hideMenu();
				return;
			}
			timer = setTimeout(function() {
				var mySeq = ++reqSeq;
				showStatusMsg('<?php echo esc_js( __( 'Searching addresses...', 'tpd-tool' ) ); ?>');

				var fd = new FormData();
				fd.append('action', 'tpd_address_autocomplete');
				fd.append('q', q);
				fd.append('nonce', nonce);

				activeCtrl = (typeof AbortController !== 'undefined') ? new AbortController() : null;
				var fetchOpts = { method: 'POST', body: fd, credentials: 'same-origin' };
				if (activeCtrl) fetchOpts.signal = activeCtrl.signal;

				fetch(ajaxUrl, fetchOpts)
					.then(function(r) { return r.json(); })
					.then(function(resp) {
						if (mySeq !== reqSeq) return;
						var list = (resp && resp.success && resp.data && Array.isArray(resp.data.suggestions)) ? resp.data.suggestions : [];
						if (!list.length) {
							hideMenu();
							return;
						}
						menu.innerHTML = '';
						list.forEach(function(sg) {
							var item = document.createElement('div');
							item.className = 'tpd-addr-ac-item';
							item.setAttribute('role', 'option');
							var ic = document.createElement('i');
							ic.className = 'fa-solid fa-location-dot';
							ic.style.color = '#236a7f';
							ic.style.marginTop = '2px';
							var txt = document.createElement('span');
							txt.textContent = sg.label;
							item.appendChild(ic);
							item.appendChild(txt);

							item.addEventListener('mousedown', function(ev) {
								ev.preventDefault();
								hideMenu();
								if (sg.source === 'arcgis' && sg.magic_key) {
									inp.value = sg.label.split(',')[0].trim();
									var rfd = new FormData();
									rfd.append('action', 'tpd_address_resolve');
									rfd.append('magic_key', sg.magic_key);
									rfd.append('text', sg.label);
									rfd.append('nonce', nonce);
									fetch(ajaxUrl, { method: 'POST', body: rfd, credentials: 'same-origin' })
										.then(function(r) { return r.json(); })
										.then(function(rjson) {
											if (rjson && rjson.success && rjson.data) {
												applyResolved(rjson.data);
											}
										});
								} else {
									applyResolved(sg);
								}
							});
							menu.appendChild(item);
						});
						menu.style.display = menu.children.length ? 'block' : 'none';
					})
					.catch(function(err) {
						if (err && err.name === 'AbortError') return;
						hideMenu();
					});
			}, 380);
		});

		document.addEventListener('click', function(ev) {
			if (ev.target !== inp && !menu.contains(ev.target)) {
				hideMenu();
			}
		});
	}

	bindFreeAddressSearch('tpd_advisor_location_input', 'tpd-adv-loc-menu', 'tpd_adv_city', 'tpd_adv_state');
	bindFreeAddressSearch('tpd_agency_address_input', 'tpd-agency-loc-menu', 'tpd_agency_city', 'tpd_agency_state');
})();
</script>
<?php endif; ?>

<?php include TPD_TOOL_DIR . 'templates/shared/checkout-modal.php'; ?>

<?php
if ( $is_standalone ) {
	wp_footer();
	?>
	</body>
	</html>
	<?php
}
?>
