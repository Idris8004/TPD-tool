<?php
/**
 * Unified TPD Checkout Modal Partial
 * Handles Membership Plans, LMS Training Courses, and TPD Sales Toolkits/Resources
 * across Test/Sandbox Mode, Stripe Checkout, and PayPal Orders v2.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pay_settings = class_exists( 'TPD_Tool_Settings' ) ? TPD_Tool_Settings::get_payment_settings() : array();
$pay_mode     = ( isset( $pay_settings['mode'] ) && 'live' === $pay_settings['mode'] ) ? 'live' : 'test';
$pay_symbol   = ! empty( $pay_settings['currency_symbol'] ) ? $pay_settings['currency_symbol'] : '$';
$stripe_ready = ! empty( $pay_settings['stripe_enabled'] ) && ! empty( $pay_settings['stripe_secret_key'] );
$paypal_ready = ! empty( $pay_settings['paypal_enabled'] ) && ! empty( $pay_settings['paypal_client_id'] ) && ! empty( $pay_settings['paypal_secret'] );
?>

<div id="tpd-checkout-modal" style="display:none; position:fixed; inset:0; background:rgba(21, 65, 79,0.68); z-index:999999; align-items:center; justify-content:center; padding:20px;">
	<div style="background:#ffffff; border-radius:16px; width:100%; max-width:500px; box-shadow:0 24px 60px rgba(0,0,0,0.3); overflow:hidden; font-family:'Open Sans', system-ui, sans-serif;">
		<!-- Header -->
		<div style="background:linear-gradient(135deg, #1e5d6f 0%, #1e5d6f 100%); color:#ffffff; padding:20px 24px; display:flex; justify-content:space-between; align-items:center;">
			<div>
				<span style="font-size:10.5px; font-weight:800; letter-spacing:0.08em; color:#f0d1bd; text-transform:uppercase;">
					<i class="fa-solid fa-shield-check"></i> <?php echo 'test' === $pay_mode ? esc_html__( 'SANDBOX TEST CHECKOUT', 'tpd-tool' ) : esc_html__( 'SECURE TPD CHECKOUT', 'tpd-tool' ); ?>
				</span>
				<h3 style="margin:4px 0 0; font-size:18px; font-weight:800; color:#ffffff;"><?php esc_html_e( 'Complete Your Order', 'tpd-tool' ); ?></h3>
			</div>
			<button type="button" id="tpd-close-checkout-modal" style="background:rgba(255,255,255,0.12); border:none; color:#ffffff; width:32px; height:32px; border-radius:8px; font-size:18px; cursor:pointer;">&times;</button>
		</div>

		<!-- Body -->
		<div style="padding:24px;">
			<div id="tpd-checkout-loading" style="text-align:center; padding:26px 0; display:none;">
				<i class="fa-solid fa-spinner fa-spin" style="font-size:28px; color:#236a7f;"></i>
				<p style="margin:10px 0 0; font-size:13.5px; color:#6b7280;"><?php esc_html_e( 'Verifying live pricing...', 'tpd-tool' ); ?></p>
			</div>

			<div id="tpd-checkout-content">
				<!-- Item Summary Card -->
				<div style="background:#f3f4ee; border:1px solid #e7e3db; border-radius:12px; padding:16px 18px; margin-bottom:18px;">
					<div style="display:flex; justify-content:space-between; align-items:flex-start; gap:12px;">
						<div>
							<span id="tpd-co-item-badge" style="display:inline-block; background:#e8f0f3; color:#236a7f; font-size:10.5px; font-weight:800; padding:2px 8px; border-radius:5px; text-transform:uppercase; margin-bottom:6px;">ITEM</span>
							<h4 id="tpd-co-item-title" style="margin:0 0 4px; font-size:16px; font-weight:800; color:#111827;">—</h4>
							<p id="tpd-co-item-desc" style="margin:0; font-size:12.5px; color:#6b7280; line-height:1.4;">—</p>
						</div>
						<div style="text-align:right; flex-shrink:0;">
							<span style="display:block; font-size:11px; color:#6b7280; font-weight:600;"><?php esc_html_e( 'Total', 'tpd-tool' ); ?></span>
							<strong id="tpd-co-item-price" data-symbol="<?php echo esc_attr( $pay_symbol ); ?>" style="font-size:22px; font-weight:800; color:#1e5d6f;">$0.00</strong>
						</div>
					</div>
				</div>

				<!-- Gateway Options (Hidden when price == 0) -->
				<div id="tpd-co-gateways-wrap" style="margin-bottom:20px;">
					<label style="display:block; font-size:12.5px; font-weight:700; color:#2d3748; margin-bottom:10px;"><?php esc_html_e( 'Select Payment Method:', 'tpd-tool' ); ?></label>
					<div style="display:flex; flex-direction:column; gap:10px;">
						<?php if ( $stripe_ready ) : ?>
							<label data-tpd-gateway-row="stripe" style="display:flex; align-items:center; gap:10px; padding:12px 14px; border:1.5px solid #e7e3db; background:#ffffff; border-radius:10px; cursor:pointer;">
								<input type="radio" name="tpd_co_gateway" value="stripe" checked>
								<i class="fa-brands fa-stripe" style="color:#635bff; font-size:22px;"></i>
								<div style="flex:1;">
									<strong style="font-size:13.5px; color:#111827; display:block;"><?php esc_html_e( 'Credit / Debit Card (Stripe Checkout)', 'tpd-tool' ); ?></strong>
									<span style="font-size:11.5px; color:#6b7280;"><?php esc_html_e( 'Encrypted payment page with automatic return.', 'tpd-tool' ); ?></span>
								</div>
							</label>
						<?php endif; ?>

						<?php if ( $paypal_ready ) : ?>
							<label data-tpd-gateway-row="paypal" style="display:flex; align-items:center; gap:10px; padding:12px 14px; border:1.5px solid #e7e3db; background:#ffffff; border-radius:10px; cursor:pointer;">
								<input type="radio" name="tpd_co_gateway" value="paypal" <?php checked( ! $stripe_ready ); ?>>
								<i class="fa-brands fa-paypal" style="color:#003087; font-size:20px;"></i>
								<div style="flex:1;">
									<strong style="font-size:13.5px; color:#111827; display:block;"><?php esc_html_e( 'PayPal Express Checkout', 'tpd-tool' ); ?></strong>
									<span style="font-size:11.5px; color:#6b7280;"><?php esc_html_e( 'Pay securely via your PayPal balance or linked bank.', 'tpd-tool' ); ?></span>
								</div>
							</label>
						<?php endif; ?>

						<?php if ( ! $stripe_ready && ! $paypal_ready ) : ?>
							<div style="padding:14px; border:1px solid #f0d1bd; background:#fbf3ed; border-radius:8px; font-size:12.5px; color:#8a4f31;">
								<i class="fa-solid fa-circle-exclamation"></i> <?php esc_html_e( 'Online payment gateways are currently being configured by administrators. Please check back shortly.', 'tpd-tool' ); ?>
							</div>
						<?php endif; ?>
					</div>
				</div>

				<div id="tpd-co-status-msg" style="display:none; padding:12px 14px; border-radius:8px; font-size:13px; margin-bottom:14px;"></div>

				<input type="hidden" id="tpd_co_item_type" value="">
				<input type="hidden" id="tpd_co_item_id" value="">
				<input type="hidden" id="tpd_co_billing_cycle" value="once">
				<input type="hidden" id="tpd_co_return_url" value="">

				<div style="display:flex; gap:10px; justify-content:flex-end;">
					<button type="button" id="tpd-co-cancel-btn" class="tpd-btn tpd-btn-sm tpd-btn-outline"><?php esc_html_e( 'Cancel', 'tpd-tool' ); ?></button>
					<button type="button" id="tpd-co-submit-btn" class="tpd-btn tpd-btn-sm tpd-btn-darkblue" style="background:#236a7f; border-color:#236a7f; padding:10px 22px;">
						<i class="fa-solid fa-lock"></i> <?php esc_html_e( 'Confirm & Pay', 'tpd-tool' ); ?>
					</button>
				</div>
			</div>

			<!-- Success Post-Purchase View -->
			<div id="tpd-checkout-success" style="display:none; text-align:center; padding:12px 0;">
				<div style="width:56px; height:56px; border-radius:50%; background:#dcfce7; color:#16a34a; display:inline-flex; align-items:center; justify-content:center; font-size:26px; margin-bottom:12px;">
					<i class="fa-solid fa-check"></i>
				</div>
				<h4 style="margin:0 0 6px; font-size:18px; font-weight:800; color:#111827;"><?php esc_html_e( 'Order Confirmed!', 'tpd-tool' ); ?></h4>
				<p id="tpd-co-success-text" style="margin:0 0 18px; font-size:13.5px; color:#4b5563; line-height:1.5;"></p>
				<div style="display:flex; gap:10px; justify-content:center; flex-wrap:wrap;">
					<button type="button" id="tpd-co-done-btn" class="tpd-btn tpd-btn-sm tpd-btn-outline"><?php esc_html_e( 'Done', 'tpd-tool' ); ?></button>
				</div>
			</div>

			<!-- Cancelled Registration Payment Notice -->
			<div id="tpd-checkout-reg-cancel-notice" style="display:none; text-align:center; padding:8px 0;">
				<div style="width:56px; height:56px; border-radius:50%; background:#fbf3ed; color:#d97706; border:1px solid #f0d1bd; display:inline-flex; align-items:center; justify-content:center; font-size:24px; margin-bottom:12px;">
					<i class="fa-solid fa-circle-info"></i>
				</div>
				<h4 style="margin:0 0 8px; font-size:18px; font-weight:800; color:#1e5d6f;"><?php esc_html_e( 'Downgraded to Basic Plan', 'tpd-tool' ); ?></h4>
				<p style="margin:0 0 18px; font-size:13.5px; color:#4b5563; line-height:1.55;">
					<?php esc_html_e( 'Because payment details were cancelled before completing checkout, your account has been downgraded to our free Basic Plan until payment details are provided. You can upgrade anytime from Plans & Settings in your dashboard.', 'tpd-tool' ); ?>
				</p>
				<div style="display:flex; gap:10px; justify-content:center; flex-wrap:wrap;">
					<button type="button" id="tpd-co-cancel-retry-btn" class="tpd-btn tpd-btn-sm tpd-btn-outline"><?php esc_html_e( 'Complete Payment', 'tpd-tool' ); ?></button>
					<button type="button" id="tpd-co-cancel-continue-btn" class="tpd-btn tpd-btn-sm tpd-btn-darkblue" style="background:#236a7f; border-color:#236a7f;"><?php esc_html_e( 'Continue on Basic Plan', 'tpd-tool' ); ?></button>
				</div>
			</div>
		</div>
	</div>
</div>
