<?php
/**
 * "Refer a friend" card in Resources & Tools → My Resources (native LMS only).
 * Shown to every member while the referral program is on, except active affiliates
 * (they share their affiliate link instead, which pays cash).
 * Included from templates/shared/resources-hub.php with $uid set.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'TPD_LMS_Referrals' ) || ! TPD_LMS_Referrals::is_enabled() || ! $uid ) {
	return;
}
$tpd_aff_self = TPD_LMS_Affiliates::is_enabled() ? TPD_LMS_Affiliates::find_by_user( $uid ) : null;
if ( $tpd_aff_self && (int) $tpd_aff_self->active ) {
	return;
}
$tpd_ref = TPD_LMS_Referrals::member_summary( $uid );
if ( '' === $tpd_ref['link'] ) {
	return;
}
$tpd_ref_reward = '$' . number_format( $tpd_ref['settings']['reward'], 2 );
$tpd_ref_states = array(
	'pending' => __( 'Pending', 'tpd-tool' ),
	'usable'  => __( 'Usable', 'tpd-tool' ),
	'void'    => __( 'Void', 'tpd-tool' ),
);
$tpd_ref_kinds = array(
	'referral' => __( 'Friend’s first purchase', 'tpd-tool' ),
	'spend'    => __( 'Used at checkout', 'tpd-tool' ),
	'adjust'   => __( 'From TARC', 'tpd-tool' ),
);
?>
		<div class="tpd-card-box mb-4 tpd-lms-aff-card tpd-lms-ref-card">
			<h3 style="margin:0 0 4px; font-size:17px;"><i class="fa-solid fa-user-group text-blue"></i> <?php echo esc_html( sprintf( /* translators: %s: credit like $20.00 */ __( 'Refer a friend, get %s credit', 'tpd-tool' ), $tpd_ref_reward ) ); ?></h3>
			<p style="margin:0 0 14px; font-size:12.5px; color:#64748b;">
				<?php
				echo esc_html( sprintf(
					/* translators: 1: credit amount, 2: days */
					__( 'Share your link. When a friend you refer makes their first purchase (a course or a membership), you get %1$s in credit, usable %2$d days later. Your credit comes off your next course or membership automatically. Friends can still use any promo code.', 'tpd-tool' ),
					$tpd_ref_reward,
					$tpd_ref['settings']['wait_days']
				) );
				?>
			</p>
			<div class="tpd-lms-aff-link">
				<input type="text" readonly value="<?php echo esc_attr( $tpd_ref['link'] ); ?>" aria-label="<?php esc_attr_e( 'Your referral link', 'tpd-tool' ); ?>" onclick="this.select();">
				<button type="button" class="tpd-btn tpd-btn-sm tpd-btn-darkblue" data-aff-copy="<?php echo esc_attr( $tpd_ref['link'] ); ?>"><i class="fa-regular fa-copy"></i> <?php esc_html_e( 'Copy link', 'tpd-tool' ); ?></button>
			</div>
			<p style="margin:6px 0 16px; font-size:12px; color:#64748b;"><?php echo esc_html( sprintf( /* translators: %s: referral code */ __( 'Your code is %1$s. You can add ?ref=%1$s to any link to this site.', 'tpd-tool' ), $tpd_ref['code'] ) ); ?></p>

			<div class="tpd-lms-aff-stats">
				<div><strong><?php echo esc_html( number_format_i18n( $tpd_ref['clicks'] ) ); ?></strong><span><?php esc_html_e( 'Clicks', 'tpd-tool' ); ?></span></div>
				<div><strong><?php echo esc_html( number_format_i18n( $tpd_ref['friends'] ) ); ?></strong><span><?php esc_html_e( 'Friends referred', 'tpd-tool' ); ?></span></div>
				<div><strong>$<?php echo esc_html( number_format( $tpd_ref['pending'], 2 ) ); ?></strong><span><?php esc_html_e( 'Pending credit', 'tpd-tool' ); ?></span></div>
				<div><strong>$<?php echo esc_html( number_format( $tpd_ref['balance'], 2 ) ); ?></strong><span><?php esc_html_e( 'Credit to spend', 'tpd-tool' ); ?></span></div>
			</div>

			<?php if ( $tpd_ref['history'] ) : ?>
				<div class="tpd-lms-table-wrap" style="margin-top:14px;">
					<table class="tpd-lms-table">
						<thead><tr><th><?php esc_html_e( 'Date', 'tpd-tool' ); ?></th><th><?php esc_html_e( 'What', 'tpd-tool' ); ?></th><th><?php esc_html_e( 'Credit', 'tpd-tool' ); ?></th><th><?php esc_html_e( 'Status', 'tpd-tool' ); ?></th></tr></thead>
						<tbody>
							<?php foreach ( $tpd_ref['history'] as $r ) : ?>
								<tr>
									<td><?php echo esc_html( wp_date( get_option( 'date_format' ), strtotime( $r['created_at'] . ' UTC' ) ) ); ?></td>
									<td><?php echo esc_html( isset( $tpd_ref_kinds[ $r['kind'] ] ) ? $tpd_ref_kinds[ $r['kind'] ] : $r['kind'] ); ?></td>
									<td><?php echo esc_html( ( $r['amount'] < 0 ? '−$' : '+$' ) . number_format( abs( $r['amount'] ), 2 ) ); ?></td>
									<td>
										<span class="tpd-lms-badge <?php echo 'usable' === $r['state'] ? 'is-published' : ( 'void' === $r['state'] ? 'is-error' : 'is-draft' ); ?>"><?php echo esc_html( $tpd_ref_states[ $r['state'] ] ); ?></span>
										<?php if ( 'pending' === $r['state'] ) : ?>
											<div style="font-size:11.5px; color:#64748b;"><?php echo esc_html( sprintf( /* translators: %s: date */ __( 'Usable from %s', 'tpd-tool' ), wp_date( get_option( 'date_format' ), strtotime( $r['available_at'] . ' UTC' ) ) ) ); ?></div>
										<?php endif; ?>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php else : ?>
				<p style="margin:14px 0 0; font-size:13px; color:#64748b;"><?php esc_html_e( 'No credit yet. It shows here as soon as a friend you referred makes their first purchase.', 'tpd-tool' ); ?></p>
			<?php endif; ?>
		</div>
