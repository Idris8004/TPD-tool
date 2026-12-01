<?php
/**
 * "My Affiliate Link" card in Resources & Tools → My Resources (native LMS only).
 * Shown to members a super admin made an affiliate, while the program is on.
 * Included from templates/shared/resources-hub.php with $uid set.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'TPD_LMS_Affiliates' ) || ! TPD_LMS_Affiliates::is_enabled() ) {
	return;
}
$tpd_aff = TPD_LMS_Affiliates::find_by_user( $uid );
if ( ! $tpd_aff || ! (int) $tpd_aff->active ) {
	return;
}
$tpd_aff_stats = TPD_LMS_Affiliates::stats( $tpd_aff );
$tpd_aff_rule  = TPD_LMS_Affiliates::rule_for( $tpd_aff );
$tpd_aff_link  = TPD_LMS_Affiliates::link_for( $tpd_aff );
$tpd_aff_rows  = array_slice( TPD_LMS_Affiliates::commissions( '', $tpd_aff->id ), 0, 10 );
$tpd_aff_set   = TPD_LMS_Affiliates::settings();
$tpd_aff_names = array(
	'pending'  => __( 'Pending', 'tpd-tool' ),
	'approved' => __( 'Approved', 'tpd-tool' ),
	'paid'     => __( 'Paid', 'tpd-tool' ),
	'void'     => __( 'Void', 'tpd-tool' ),
);
?>
		<div class="tpd-card-box mb-4 tpd-lms-aff-card">
			<h3 style="margin:0 0 4px; font-size:17px;"><i class="fa-solid fa-handshake text-blue"></i> <?php esc_html_e( 'My Affiliate Link', 'tpd-tool' ); ?></h3>
			<p style="margin:0 0 14px; font-size:12.5px; color:#64748b;">
				<?php
				echo esc_html( sprintf(
					/* translators: 1: commission like "25%" or "$50.00 per sale", 2: number of days */
					__( 'Share this link. You earn %1$s on the first course each new student buys. A click counts for %2$d days, and the first affiliate’s link wins.', 'tpd-tool' ),
					TPD_LMS_Affiliates::rule_label( $tpd_aff_rule ),
					$tpd_aff_set['cookie_days']
				) );
				?>
			</p>
			<div class="tpd-lms-aff-link">
				<input type="text" readonly value="<?php echo esc_attr( $tpd_aff_link ); ?>" aria-label="<?php esc_attr_e( 'Your affiliate link', 'tpd-tool' ); ?>" onclick="this.select();">
				<button type="button" class="tpd-btn tpd-btn-sm tpd-btn-darkblue" data-aff-copy="<?php echo esc_attr( $tpd_aff_link ); ?>"><i class="fa-regular fa-copy"></i> <?php esc_html_e( 'Copy link', 'tpd-tool' ); ?></button>
			</div>
			<p style="margin:6px 0 16px; font-size:12px; color:#64748b;"><?php echo esc_html( sprintf( /* translators: %s: referral code */ __( 'Your code is %s. You can add ?ref=%s to any link to this site.', 'tpd-tool' ), $tpd_aff->code, $tpd_aff->code ) ); ?></p>

			<div class="tpd-lms-aff-stats">
				<div><strong><?php echo esc_html( number_format_i18n( $tpd_aff_stats['clicks'] ) ); ?></strong><span><?php esc_html_e( 'Clicks', 'tpd-tool' ); ?></span></div>
				<div><strong><?php echo esc_html( number_format_i18n( $tpd_aff_stats['students'] ) ); ?></strong><span><?php esc_html_e( 'Students referred', 'tpd-tool' ); ?></span></div>
				<div><strong><?php echo esc_html( number_format_i18n( $tpd_aff_stats['sales'] ) ); ?></strong><span><?php esc_html_e( 'Sales', 'tpd-tool' ); ?></span></div>
				<div><strong>$<?php echo esc_html( number_format( $tpd_aff_stats['pending'] + $tpd_aff_stats['approved'], 2 ) ); ?></strong><span><?php esc_html_e( 'Waiting to be paid', 'tpd-tool' ); ?></span></div>
				<div><strong>$<?php echo esc_html( number_format( $tpd_aff_stats['paid'], 2 ) ); ?></strong><span><?php esc_html_e( 'Paid to you', 'tpd-tool' ); ?></span></div>
			</div>

			<?php if ( $tpd_aff_rows ) : ?>
				<div class="tpd-lms-table-wrap" style="margin-top:14px;">
					<table class="tpd-lms-table">
						<thead><tr><th><?php esc_html_e( 'Date', 'tpd-tool' ); ?></th><th><?php esc_html_e( 'Student', 'tpd-tool' ); ?></th><th><?php esc_html_e( 'Course', 'tpd-tool' ); ?></th><th><?php esc_html_e( 'Commission', 'tpd-tool' ); ?></th><th><?php esc_html_e( 'Status', 'tpd-tool' ); ?></th></tr></thead>
						<tbody>
							<?php foreach ( $tpd_aff_rows as $r ) : ?>
								<tr>
									<td><?php echo esc_html( wp_date( get_option( 'date_format' ), strtotime( $r['created_at'] . ' UTC' ) ) ); ?></td>
									<td><?php echo esc_html( $r['student_short'] ); ?></td>
									<td><?php echo esc_html( $r['course'] ); ?></td>
									<td>$<?php echo esc_html( number_format( $r['amount'], 2 ) ); ?></td>
									<td><span class="tpd-lms-badge <?php echo 'paid' === $r['status'] ? 'is-published' : ( 'void' === $r['status'] ? 'is-error' : 'is-draft' ); ?>"><?php echo esc_html( $tpd_aff_names[ $r['status'] ] ); ?></span></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php else : ?>
				<p style="margin:14px 0 0; font-size:13px; color:#64748b;"><?php esc_html_e( 'No commissions yet. They show here as soon as a student you referred buys a course.', 'tpd-tool' ); ?></p>
			<?php endif; ?>
			<p style="margin:12px 0 0; font-size:12px; color:#64748b;"><?php esc_html_e( 'TARC pays approved commissions directly. New commissions stay pending for a while in case of refunds.', 'tpd-tool' ); ?></p>
		</div>
