<?php
/**
 * Supplier Partner Split-Screen Multi-Step Registration Template
 * Matches Travel Partner Directory split-screen vertical stepper design with exact required fields:
 * First Name *, Last Name *, Phone Number *, Email Address *, Username *,
 * Position/Title, Supplier/Company Name *, Country *, Password *, Confirm Password *
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$form_cfg      = class_exists( 'TPD_Tool_Settings' ) ? TPD_Tool_Settings::get_form_config() : array();
$plans         = class_exists( 'TPD_Tool_Settings' ) ? TPD_Tool_Settings::get_plans( 'supplier' ) : array();
$countries     = ! empty( $form_cfg['countries'] ) ? $form_cfg['countries'] : array( 'United States', 'Canada', 'United Kingdom', 'Australia', 'Germany', 'France', 'Italy', 'Spain', 'Switzerland', 'Other' );
$phone_codes   = class_exists( 'TPD_Tool_Settings' ) ? TPD_Tool_Settings::get_phone_country_codes() : array( '+1' => 'US / Canada (+1)' );
$terms_url        = ! empty( $form_cfg['terms_url'] ) ? $form_cfg['terms_url'] : home_url( '/terms-and-conditions/' );
$privacy_url      = ! empty( $form_cfg['privacy_url'] ) ? $form_cfg['privacy_url'] : home_url( '/privacy-policy/' );
$how_to_guide_url = ! empty( $form_cfg['how_to_guide_pdf_url'] ) ? $form_cfg['how_to_guide_pdf_url'] : home_url( '/supplier-dashboard/#supp-help' );
$how_to_is_pdf    = ! empty( $form_cfg['how_to_guide_pdf_url'] );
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
		<title><?php esc_html_e( 'Supplier Partner Registration | Travel Partner Directory', 'tpd-tool' ); ?></title>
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
	.tpd-f-group > label {
		font-size: 13.5px;
		font-weight: 600;
		color: #236a7f;
		margin-bottom: 5px;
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
		margin-top: 22px;
		padding-top: 14px;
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
		margin-top: 22px;
		padding: 13px 20px;
		text-align: center;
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
	@media (max-width: 900px) {
		.tpd-split-auth-shell { flex-direction: column; }
		.tpd-split-aside { width: 100%; padding: 32px 20px; }
		.tpd-v-stepper { flex-direction: row; max-width: 100%; justify-content: center; gap: 20px; }
		.tpd-v-step { padding-bottom: 0; }
		.tpd-v-step::after { display: none; }
		.tpd-f-row-2 { grid-template-columns: 1fr; gap: 18px; }
		.tpd-split-card { padding: 28px 22px; }
	}
</style>

<?php
$logged_in_uid = get_current_user_id();
if ( is_user_logged_in() && TPD_Tool_Roles::is_supplier( $logged_in_uid ) && ! isset( $_GET['preview_form'] ) ) {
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
					<p style="color:#6b7280; font-size:14px; margin-bottom:24px;"><?php esc_html_e( 'Your Supplier Partner account is active. Open your Supplier Portal or preview the Supplier registration form.', 'tpd-tool' ); ?></p>
					<div style="display:flex; gap:14px; justify-content:center; flex-wrap:wrap;">
						<a href="<?php echo esc_url( home_url( '/supplier-dashboard/' ) ); ?>" class="tpd-btn-teal-solid" style="width:auto; text-decoration:none; padding:12px 28px;">
							<?php esc_html_e( 'Open Supplier Portal', 'tpd-tool' ); ?>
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

// Pre-fill if logged in as a Travel Advisor activating a Supplier Partner profile
$is_logged_in_advisor = ( is_user_logged_in() && TPD_Tool_Roles::is_advisor( $logged_in_uid ) && ! TPD_Tool_Roles::is_supplier( $logged_in_uid ) );
$prefill_user         = $is_logged_in_advisor ? get_userdata( $logged_in_uid ) : null;
$prefill_fname        = $prefill_user ? $prefill_user->first_name : '';
$prefill_lname        = $prefill_user ? $prefill_user->last_name : '';
$prefill_email        = $prefill_user ? $prefill_user->user_email : ( isset( $_GET['cross_role_email'] ) ? sanitize_email( wp_unslash( $_GET['cross_role_email'] ) ) : '' );
$prefill_phone        = $prefill_user ? get_user_meta( $logged_in_uid, 'tpd_phone', true ) : '';
$prefill_username     = $prefill_user ? $prefill_user->user_login : '';
?>

<div class="tpd-split-auth-shell">
	<!-- Left Dark Teal Sidebar with Vertical Stepper -->
	<aside class="tpd-split-aside">
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="tpd-split-brand">
			<div class="tpd-split-brand-pin"><i class="fa-solid fa-location-dot"></i></div>
			<h1>Travel Partner</h1>
			<span>DIRECTORY</span>
		</a>

		<div class="tpd-v-stepper" id="tpd-supplier-stepper">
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
					<strong><?php esc_html_e( 'Supplier Registration', 'tpd-tool' ); ?></strong>
				</div>
			</div>
		</div>
	</aside>

	<!-- Right Form Workspace -->
	<main class="tpd-split-main">
		<div class="tpd-split-card-wrap">
			<div class="tpd-split-card tpd-reg-card">
				<form id="tpd-supplier-registration-form" class="tpd-reg-form" method="post" novalidate>
					<input type="hidden" name="action" value="tpd_register_supplier">
					<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'tpd_nonce' ) ); ?>">
					<input type="hidden" name="tpd_form_submitted" value="1">
					<input type="hidden" name="confirm_cross_role" id="tpd_supp_confirm_cross_role" value="<?php echo $is_logged_in_advisor ? '1' : '0'; ?>">

					<!-- Cross-Role Detection Prompt Banner -->
					<div id="tpd-supp-cross-role-banner" style="<?php echo $is_logged_in_advisor ? 'display:block;' : 'display:none;'; ?> background:#e8f0f3; border:1.5px solid #236a7f; border-radius:10px; padding:16px 20px; margin-bottom:22px;">
						<div style="display:flex; align-items:flex-start; gap:12px;">
							<i class="fa-solid fa-layer-group" style="color:#236a7f; font-size:20px; margin-top:2px;"></i>
							<div style="flex:1;">
								<strong id="tpd-supp-cr-title" style="color:#1e5d6f; font-size:14px; display:block; margin-bottom:4px;">
									<?php esc_html_e( 'Your email is already registered as a Travel Advisor!', 'tpd-tool' ); ?>
								</strong>
								<p id="tpd-supp-cr-desc" style="color:#2d3748; font-size:13px; margin:0 0 10px; line-height:1.45;">
									<?php esc_html_e( 'Do you want to continue and also register as a Supplier Partner? Complete your Supplier company details below and you will be able to log into both dashboards (using the same or a separate username & password).', 'tpd-tool' ); ?>
								</p>
								<div id="tpd-supp-cr-actions" style="<?php echo $is_logged_in_advisor ? 'display:none;' : 'display:flex;'; ?> gap:10px; flex-wrap:wrap;">
									<button type="button" id="tpd-supp-cr-accept-btn" style="background:#236a7f; color:#fff; border:none; padding:8px 16px; border-radius:5px; font-size:12.5px; font-weight:700; cursor:pointer;">
										<i class="fa-solid fa-check"></i> <?php esc_html_e( 'Yes, Continue as Supplier Partner Also', 'tpd-tool' ); ?>
									</button>
									<a href="<?php echo esc_url( home_url( '/advisor-login/' ) ); ?>" style="background:#fff; color:#236a7f; border:1px solid #236a7f; padding:7px 14px; border-radius:5px; font-size:12.5px; font-weight:700; text-decoration:none;">
										<?php esc_html_e( 'Go to Advisor Login', 'tpd-tool' ); ?>
									</a>
								</div>
							</div>
						</div>
					</div>

					<!-- Same-Role Duplicate Email Alert Banner -->
					<div id="tpd-supp-same-role-alert" style="display:none; background:#fef2f2; border:1.5px solid #ef4444; border-radius:10px; padding:14px 18px; margin-bottom:20px; color:#991b1b; font-size:13.5px; font-weight:600;">
						<span id="tpd-supp-same-role-msg"></span>
						<a href="<?php echo esc_url( home_url( '/supplier-login/' ) ); ?>" style="margin-left:10px; color:#236a7f; text-decoration:underline; font-weight:700;"><?php esc_html_e( 'Log In Here', 'tpd-tool' ); ?></a>
					</div>

					<!-- STEP 1: SUPPLIER REPRESENTATIVE USER ACCOUNT INFO (No Company/Title at Registration) -->
					<div class="tpd-step-pane tpd-wizard-pane active" data-step="1" data-step-pane="1">
						<p class="tpd-pane-kicker"><?php esc_html_e( 'Supplier Registration', 'tpd-tool' ); ?></p>
						<h3 class="tpd-pane-heading"><?php esc_html_e( 'Tell Us About Yourself', 'tpd-tool' ); ?></h3>
						<p style="font-size:12.5px; color:#6b7280; margin:-14px 0 20px;">
							<?php esc_html_e( 'Create your personal Supplier Representative account first. Once signed in, you can create free Basic company listings or claim existing brand showcases from your dashboard.', 'tpd-tool' ); ?>
						</p>

						<div class="tpd-f-row-2">
							<div class="tpd-f-group">
								<label><?php esc_html_e( 'First Name *', 'tpd-tool' ); ?></label>
								<input type="text" name="first_name" id="tpd_supp_first_name" required value="<?php echo esc_attr( $prefill_fname ); ?>" placeholder="<?php esc_attr_e( 'Enter First Name', 'tpd-tool' ); ?>" class="tpd-line-input">
							</div>
							<div class="tpd-f-group">
								<label><?php esc_html_e( 'Last Name *', 'tpd-tool' ); ?></label>
								<input type="text" name="last_name" id="tpd_supp_last_name" required value="<?php echo esc_attr( $prefill_lname ); ?>" placeholder="<?php esc_attr_e( 'Enter Last Name', 'tpd-tool' ); ?>" class="tpd-line-input">
							</div>
						</div>

						<div class="tpd-f-row-2">
							<div class="tpd-f-group">
								<label><?php esc_html_e( 'Primary Contact Phone Number *', 'tpd-tool' ); ?></label>
								<div style="display:flex; gap:10px; align-items:flex-end;">
									<select name="phone_country_code" class="tpd-line-select" style="width:94px; flex-shrink:0;" aria-label="<?php esc_attr_e( 'Phone Country Code', 'tpd-tool' ); ?>">
										<?php foreach ( $phone_codes as $dial => $dial_lbl ) : ?>
											<option value="<?php echo esc_attr( $dial ); ?>" <?php selected( $dial, '+1' ); ?>><?php echo esc_html( $dial . ' ' . preg_replace( '/\s*\([^)]*\)/', '', $dial_lbl ) ); ?></option>
										<?php endforeach; ?>
									</select>
									<input type="tel" name="phone" id="tpd_supp_phone" required inputmode="numeric" pattern="[0-9]*" value="<?php echo esc_attr( preg_replace( '/\D+/', '', (string) $prefill_phone ) ); ?>" placeholder="<?php esc_attr_e( 'Numbers only (e.g. 5551234567)', 'tpd-tool' ); ?>" class="tpd-line-input" style="flex:1;">
								</div>
								<small id="tpd-supp-phone-status" style="display:none; font-size:11.5px; margin-top:4px; font-weight:600; color:#dc2626;"></small>
							</div>
							<div class="tpd-f-group">
								<label><?php esc_html_e( 'Primary Email Address *', 'tpd-tool' ); ?></label>
								<input type="email" name="email" id="tpd_supp_email" required value="<?php echo esc_attr( $prefill_email ); ?>" placeholder="<?php esc_attr_e( 'name@domain.com', 'tpd-tool' ); ?>" class="tpd-line-input">
								<small id="tpd-supp-email-status" style="display:none; font-size:11.5px; margin-top:4px; font-weight:600; color:#dc2626;"></small>
							</div>
						</div>

						<div class="tpd-f-row-2">
							<div class="tpd-f-group">
								<label><?php esc_html_e( 'Country of Residence *', 'tpd-tool' ); ?></label>
								<select name="country" class="tpd-line-select" required>
									<option value=""><?php esc_html_e( 'Select Country', 'tpd-tool' ); ?></option>
									<?php foreach ( $countries as $c_name ) : ?>
										<option value="<?php echo esc_attr( $c_name ); ?>" <?php selected( $c_name, 'United States' ); ?>><?php echo esc_html( $c_name ); ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							<div class="tpd-f-group">
								<label><?php esc_html_e( 'Username *', 'tpd-tool' ); ?></label>
								<input type="text" name="username" id="tpd_supp_username" required value="<?php echo esc_attr( $prefill_username ); ?>" placeholder="<?php esc_attr_e( 'Example: SupplierPartner1', 'tpd-tool' ); ?>" class="tpd-line-input">
								<small id="tpd-supp-username-status" style="display:none; font-size:11.5px; margin-top:4px; font-weight:600;"></small>
							</div>
						</div>

						<div style="margin-top:28px;">
							<button type="button" class="tpd-btn-teal-outline tpd-wizard-next-btn" data-next="2">
								<?php esc_html_e( 'NEXT STEP', 'tpd-tool' ); ?> <i class="fa-solid fa-caret-right"></i>
							</button>
						</div>
					</div>

					<!-- STEP 2: PASSWORD, CAPTCHA & LEGAL -->
					<div class="tpd-step-pane tpd-wizard-pane" data-step="2" data-step-pane="2">
						<h3 class="tpd-pane-heading"><?php esc_html_e( 'Account Security & Verification', 'tpd-tool' ); ?></h3>

						<!-- Dual-Portal Credential Mode Selector -->
						<div id="tpd-supp-dual-cred-box" style="<?php echo $is_logged_in_advisor ? 'display:block;' : 'display:none;'; ?> background:#f3f4ee; border:1.5px solid #d6d1c7; border-radius:10px; padding:18px; margin-bottom:22px;">
							<strong style="display:block; font-size:13.5px; color:#1e5d6f; margin-bottom:10px;">
								<i class="fa-solid fa-key" style="color:#236a7f;"></i> <?php esc_html_e( 'Dual-Dashboard Login Preference', 'tpd-tool' ); ?>
							</strong>
							<label style="display:flex; align-items:center; gap:8px; font-size:13px; color:#2d3748; margin-bottom:8px; cursor:pointer;">
								<input type="radio" name="credential_mode" value="same" checked class="tpd-supp-cred-mode-radio">
								<span><?php esc_html_e( 'Use the SAME Username & Password as my Travel Advisor account for both dashboards', 'tpd-tool' ); ?></span>
							</label>
							<label style="display:flex; align-items:center; gap:8px; font-size:13px; color:#2d3748; cursor:pointer;">
								<input type="radio" name="credential_mode" value="separate" class="tpd-supp-cred-mode-radio">
								<span><?php esc_html_e( 'Create a DIFFERENT Username & Password specifically for my Supplier Dashboard', 'tpd-tool' ); ?></span>
							</label>

							<?php if ( ! $is_logged_in_advisor ) : ?>
								<div id="tpd-supp-verify-existing-pwd-wrap" style="margin-top:14px; padding-top:12px; border-top:1px dashed #d6d1c7;">
									<label style="font-size:12.5px; font-weight:700; color:#236a7f; display:block; margin-bottom:4px;">
										<?php esc_html_e( 'Verify Your Current Travel Advisor Password * (Required to link accounts)', 'tpd-tool' ); ?>
									</label>
									<input type="password" name="existing_account_password" id="tpd_supp_existing_pwd" placeholder="<?php esc_attr_e( 'Enter your existing Travel Advisor password', 'tpd-tool' ); ?>" class="tpd-line-input">
								</div>
							<?php endif; ?>
						</div>

						<div class="tpd-f-row-2" id="tpd-supp-new-pwd-row" style="<?php echo $is_logged_in_advisor ? 'display:none;' : ''; ?>">
							<div class="tpd-f-group">
								<label id="tpd-supp-pwd-label"><?php esc_html_e( 'Password *', 'tpd-tool' ); ?></label>
								<div style="position:relative;">
									<input type="password" name="password" id="tpd_supplier_password" <?php echo $is_logged_in_advisor ? '' : 'required'; ?> placeholder="<?php esc_attr_e( 'Enter Password', 'tpd-tool' ); ?>" class="tpd-line-input" style="padding-right:34px;">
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
									<input type="password" name="confirm_password" id="tpd_supplier_confirm_password" <?php echo $is_logged_in_advisor ? '' : 'required'; ?> placeholder="<?php esc_attr_e( 'Confirm Password', 'tpd-tool' ); ?>" class="tpd-line-input" style="padding-right:34px;">
									<button type="button" class="tpd-pwd-toggle-btn" style="position:absolute; right:4px; top:50%; transform:translateY(-50%); background:none; border:none; cursor:pointer; color:#6b7280;" title="<?php esc_attr_e( 'Show / Hide Password', 'tpd-tool' ); ?>" aria-label="<?php esc_attr_e( 'Show or hide password', 'tpd-tool' ); ?>">
										<i class="fa-solid fa-eye"></i>
									</button>
								</div>
							</div>
						</div>

						<!-- Automatic Approval & Listing Creation Notice -->
						<div style="background:#e8f0f3; border:1px solid #97bcc7; border-radius:10px; padding:14px 16px; margin:16px 0; font-size:12.5px; color:#111827; line-height:1.5;">
							<strong style="color:#236a7f; display:block; margin-bottom:4px;"><i class="fa-solid fa-circle-check"></i> <?php esc_html_e( 'Instant Supplier Account Activation', 'tpd-tool' ); ?></strong>
							<?php esc_html_e( 'Supplier Partner accounts are automatically approved. Create Basic partner listings for free (or claim existing listings) inside your dashboard. Contact our team to upgrade any listing to Standard or Premium.', 'tpd-tool' ); ?>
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
										wp_kses_post( __( 'I agree to the %1$s and %2$s *', 'tpd-tool' ) ),
										'<a href="' . esc_url( $terms_url ) . '" target="_blank" style="color:#236a7f; font-weight:700; text-decoration:underline;">' . esc_html__( 'Terms & Conditions', 'tpd-tool' ) . '</a>',
										'<a href="' . esc_url( $privacy_url ) . '" target="_blank" style="color:#236a7f; font-weight:700; text-decoration:underline;">' . esc_html__( 'Privacy Policy', 'tpd-tool' ) . '</a>'
									);
									?>
								</span>
							</label>
						</div>

						<div style="display:flex; gap:14px; margin-top:26px;">
							<button type="button" class="tpd-btn-teal-outline tpd-wizard-prev-btn" data-prev="1" style="flex:1;">
								<i class="fa-solid fa-caret-left"></i> <?php esc_html_e( 'PREVIOUS', 'tpd-tool' ); ?>
							</button>
							<button type="submit" class="tpd-btn-teal-solid" id="tpd-supplier-reg-btn" style="flex:2;">
								<?php esc_html_e( 'COMPLETE REGISTRATION', 'tpd-tool' ); ?> <i class="fa-solid fa-caret-right"></i>
							</button>
						</div>
					</div>

					<div class="tpd-reg-status" style="display:none;"></div>
				</form>

				<!-- Footer Links inside Card -->
				<div class="tpd-card-Support-links">
					<span><?php esc_html_e( 'Already Registered ?', 'tpd-tool' ); ?> <a href="<?php echo esc_url( home_url( '/supplier-login/' ) ); ?>"><?php esc_html_e( 'Login', 'tpd-tool' ); ?></a></span>
					<a href="mailto:support@travelpartnerdirectory.com"><?php esc_html_e( 'Contact Support', 'tpd-tool' ); ?></a>
					<a href="<?php echo esc_url( $how_to_guide_url ); ?>"<?php echo $how_to_is_pdf ? ' target="_blank" rel="noopener"' : ''; ?>><?php esc_html_e( 'How to Guide', 'tpd-tool' ); ?></a>
				</div>
			</div>

			<!-- Bottom Switcher Bar -->
			<a href="<?php echo esc_url( home_url( '/advisor-registration/' ) ); ?>" class="tpd-bottom-switch-bar">
				<?php esc_html_e( 'LOOKING FOR TRAVEL ADVISOR REGISTRATION? CLICK HERE', 'tpd-tool' ); ?>
			</a>
		</div>
	</main>
</div>

<script>
(function() {
	var ajaxUrl = '<?php echo esc_js( admin_url( 'admin-ajax.php' ) ); ?>';
	var nonce = '<?php echo esc_js( wp_create_nonce( 'tpd_nonce' ) ); ?>';

	function activateCrossRoleSupplierMode(data) {
		document.getElementById('tpd_supp_confirm_cross_role').value = '1';
		var banner = document.getElementById('tpd-supp-cross-role-banner');
		if (banner) banner.style.display = 'block';
		var dualCredBox = document.getElementById('tpd-supp-dual-cred-box');
		if (dualCredBox) dualCredBox.style.display = 'block';

		if (data) {
			var fn = document.getElementById('tpd_supp_first_name');
			var ln = document.getElementById('tpd_supp_last_name');
			var ph = document.getElementById('tpd_supp_phone');
			var un = document.getElementById('tpd_supp_username');
			if (fn && !fn.value && data.first_name) fn.value = data.first_name;
			if (ln && !ln.value && data.last_name) ln.value = data.last_name;
			if (ph && !ph.value && data.phone) ph.value = data.phone;
			if (un && !un.value && data.existing_username) un.value = data.existing_username;
		}
		updateSupplierCredentialFields();
	}

	function updateSupplierCredentialFields() {
		var isCrossRole = document.getElementById('tpd_supp_confirm_cross_role').value === '1';
		var checkedRadio = document.querySelector('input.tpd-supp-cred-mode-radio:checked');
		var mode = checkedRadio ? checkedRadio.value : 'same';
		var pwdRow = document.getElementById('tpd-supp-new-pwd-row');
		var pwdInp = document.getElementById('tpd_supplier_password');
		var cnfInp = document.getElementById('tpd_supplier_confirm_password');
		var pwdLbl = document.getElementById('tpd-supp-pwd-label');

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
			if (pwdLbl) pwdLbl.textContent = 'New Separate Supplier Password *';
			if (pwdInp) pwdInp.required = true;
			if (cnfInp) cnfInp.required = true;
		}
	}

	document.querySelectorAll('.tpd-supp-cred-mode-radio').forEach(function(r) {
		r.addEventListener('change', updateSupplierCredentialFields);
	});

	var acceptBtn = document.getElementById('tpd-supp-cr-accept-btn');
	if (acceptBtn) {
		acceptBtn.addEventListener('click', function() {
			document.getElementById('tpd-supp-cr-actions').style.display = 'none';
			activateCrossRoleSupplierMode();
		});
	}

	function checkSupplierEmail(email, callback) {
		if (!email || email.indexOf('@') === -1) {
			if (callback) callback('available');
			return;
		}
		var fd = new FormData();
		fd.append('action', 'tpd_check_registration_email');
		fd.append('email', email);
		fd.append('target_role', 'supplier');
		fd.append('nonce', nonce);

		fetch(ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
			.then(function(r) { return r.json(); })
			.then(function(res) {
				var sameAlert = document.getElementById('tpd-supp-same-role-alert');
				var crossBanner = document.getElementById('tpd-supp-cross-role-banner');
				if (res.success && res.data) {
					if (res.data.status === 'same_role_exists') {
						if (crossBanner) crossBanner.style.display = 'none';
						if (sameAlert) {
							document.getElementById('tpd-supp-same-role-msg').textContent = res.data.message;
							sameAlert.style.display = 'block';
						}
						if (callback) callback('same_role_exists');
					} else if (res.data.status === 'cross_role_available') {
						if (sameAlert) sameAlert.style.display = 'none';
						activateCrossRoleSupplierMode(res.data);
						if (callback) callback('cross_role_available');
					} else {
						if (sameAlert) sameAlert.style.display = 'none';
						if (crossBanner) crossBanner.style.display = 'none';
						document.getElementById('tpd_supp_confirm_cross_role').value = '0';
						var dualCredBox = document.getElementById('tpd-supp-dual-cred-box');
						if (dualCredBox) dualCredBox.style.display = 'none';
						updateSupplierCredentialFields();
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

	var suppPhoneInp = document.getElementById('tpd_supp_phone');
	var suppPhoneStat = document.getElementById('tpd-supp-phone-status');
	if (suppPhoneInp) {
		suppPhoneInp.addEventListener('input', function() {
			var cleaned = suppPhoneInp.value.replace(/\D+/g, '');
			if (suppPhoneInp.value !== cleaned) {
				suppPhoneInp.value = cleaned;
				if (suppPhoneStat) {
					suppPhoneStat.textContent = '<?php echo esc_js( __( 'Numbers only (no letters or symbols).', 'tpd-tool' ) ); ?>';
					suppPhoneStat.style.display = 'block';
				}
			} else if (suppPhoneStat && cleaned.length > 0) {
				suppPhoneStat.style.display = 'none';
			}
		});
	}

	function isStrictSuppEmail(val) {
		return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(String(val || '').trim());
	}

	var suppEmailStat = document.getElementById('tpd-supp-email-status');
	var emailInp = document.getElementById('tpd_supp_email');
	if (emailInp) {
		emailInp.addEventListener('blur', function() {
			var em = emailInp.value.trim();
			if (em && !isStrictSuppEmail(em)) {
				if (suppEmailStat) {
					suppEmailStat.textContent = '<?php echo esc_js( __( 'Please enter a valid email address (name@domain.com).', 'tpd-tool' ) ); ?>';
					suppEmailStat.style.display = 'block';
				}
				emailInp.style.borderBottomColor = '#dc2626';
				return;
			}
			if (suppEmailStat) suppEmailStat.style.display = 'none';
			checkSupplierEmail(em);
		});
		if (emailInp.value.trim() && isStrictSuppEmail(emailInp.value.trim())) {
			checkSupplierEmail(emailInp.value.trim());
		}
	}

	function switchSupplierStep(targetStep) {
		var form = document.getElementById('tpd-supplier-registration-form');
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
		var steps = document.querySelectorAll('#tpd-supplier-stepper .tpd-v-step');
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

	function showSuppStepError(pane, msg) {
		if (!pane) return;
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
		box.innerHTML = '<i class="fa-solid fa-circle-exclamation" style="margin-right:6px;"></i>' + msg;
		box.classList.add('visible');
	}

	function clearSuppStepError(pane) {
		if (!pane) return;
		var box = pane.querySelector('.tpd-step-error-msg');
		if (box) {
			box.classList.remove('visible');
			box.textContent = '';
		}
	}

	document.addEventListener('click', function(e) {
		var nextBtn = e.target.closest('#tpd-supplier-registration-form .tpd-wizard-next-btn');
		if (nextBtn) {
			e.preventDefault();
			e.stopImmediatePropagation();
			var currentPane = nextBtn.closest('.tpd-step-pane');
			clearSuppStepError(currentPane);
			var nextStep = parseInt(nextBtn.getAttribute('data-next'), 10);
			var requiredFields = currentPane.querySelectorAll('input[required], select[required], textarea[required]');
			var valid = true;
			var firstBad = null;
			var missingNames = [];
			requiredFields.forEach(function(inp) {
				if (inp.offsetParent === null) return;
				if (!inp.value || !inp.value.trim()) {
					valid = false;
					inp.style.borderBottomColor = '#dc2626';
					if (!firstBad) firstBad = inp;
					var grp = inp.closest('.tpd-f-group');
					var lbl = grp ? grp.querySelector('label') : null;
					var lblTxt = lbl ? lbl.textContent.replace(/\s*\*\s*$/, '').trim() : (inp.name || 'Required field');
					if (lblTxt && missingNames.indexOf(lblTxt) === -1) missingNames.push(lblTxt);
				} else {
					inp.style.borderBottomColor = '#2d3748';
				}
			});
			if (!valid) {
				showSuppStepError(currentPane, '<?php echo esc_js( __( 'Please complete the required field(s): ', 'tpd-tool' ) ); ?>' + missingNames.join(', '));
				if (firstBad) {
					firstBad.scrollIntoView({ behavior: 'smooth', block: 'center' });
					setTimeout(function() { firstBad.focus(); }, 120);
				}
				return;
			}

			if (nextStep === 2) {
				if (suppPhoneInp && !/^[0-9]+$/.test(suppPhoneInp.value.trim())) {
					suppPhoneInp.value = suppPhoneInp.value.replace(/\D+/g, '');
					if (!suppPhoneInp.value.trim()) {
						if (suppPhoneStat) {
							suppPhoneStat.textContent = '<?php echo esc_js( __( 'Please enter a valid numeric phone number.', 'tpd-tool' ) ); ?>';
							suppPhoneStat.style.display = 'block';
						}
						showSuppStepError(currentPane, '<?php echo esc_js( __( 'Please enter a valid numeric phone number.', 'tpd-tool' ) ); ?>');
						suppPhoneInp.scrollIntoView({ behavior: 'smooth', block: 'center' });
						suppPhoneInp.focus();
						return;
					}
				}
				if (emailInp && !isStrictSuppEmail(emailInp.value.trim())) {
					if (suppEmailStat) {
						suppEmailStat.textContent = '<?php echo esc_js( __( 'Please enter a valid email address (name@domain.com).', 'tpd-tool' ) ); ?>';
						suppEmailStat.style.display = 'block';
					}
					emailInp.style.borderBottomColor = '#dc2626';
					showSuppStepError(currentPane, '<?php echo esc_js( __( 'Please enter a valid email address (name@domain.com).', 'tpd-tool' ) ); ?>');
					emailInp.scrollIntoView({ behavior: 'smooth', block: 'center' });
					emailInp.focus();
					return;
				}
				if (window.tpdSuppUsernameTaken) {
					var unEl = document.getElementById('tpd_supp_username');
					showSuppStepError(currentPane, '<?php echo esc_js( __( 'This Username is already taken. Please choose another.', 'tpd-tool' ) ); ?>');
					if (unEl) { unEl.scrollIntoView({ behavior: 'smooth', block: 'center' }); unEl.focus(); }
					return;
				}
				if (emailInp) {
					checkSupplierEmail(emailInp.value.trim(), function(status) {
						if (status !== 'same_role_exists') {
							switchSupplierStep(nextStep);
						} else {
							showSuppStepError(currentPane, '<?php echo esc_js( __( 'This email is already registered as a Supplier Partner. Please log in instead.', 'tpd-tool' ) ); ?>');
						}
					});
					return;
				}
			}

			switchSupplierStep(nextStep);
			return;
		}

		var prevBtn = e.target.closest('#tpd-supplier-registration-form .tpd-wizard-prev-btn');
		if (prevBtn) {
			e.preventDefault();
			e.stopImmediatePropagation();
			var prevStep = parseInt(prevBtn.getAttribute('data-prev'), 10);
			switchSupplierStep(prevStep);
		}
	}, true);

	window.tpdSuppUsernameTaken = false;
	var suppUserInp = document.getElementById('tpd_supp_username');
	var suppUserStat = document.getElementById('tpd-supp-username-status');
	if (suppUserInp && suppUserStat) {
		suppUserInp.addEventListener('blur', function() {
			var val = suppUserInp.value.trim();
			if (!val) {
				suppUserStat.style.display = 'none';
				window.tpdSuppUsernameTaken = false;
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
						suppUserStat.style.display = 'block';
						suppUserStat.textContent = res.data.message;
						window.tpdSuppUsernameTaken = !res.data.available;
						suppUserStat.style.color = res.data.available ? '#15803d' : '#dc2626';
						suppUserInp.style.borderBottomColor = res.data.available ? '#2d3748' : '#dc2626';
					}
				});
		});
	}
})();
</script>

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
