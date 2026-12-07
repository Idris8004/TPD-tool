<?php
/**
 * Native LMS affiliate program, modelled on Thinkific's affiliates.
 *
 * Rules:
 * - A super admin chooses who is an affiliate. Each affiliate has a code and
 *   earns the program's default rate (25%) unless they have their own percent
 *   or flat amount.
 * - A visit with ?ref=CODE is remembered for the program's tracking days (30):
 *   on the member's account when they're logged in, otherwise in a cookie (which
 *   a cookie-consent plugin may hold back until the visitor accepts cookies).
 *   The first affiliate wins: a later link doesn't replace or extend it.
 * - A student is linked to an affiliate for good when they register with the
 *   cookie, or, if they aren't linked yet, when they buy a course with the
 *   cookie or with a coupon that belongs to an affiliate. The cookie wins over
 *   the coupon. Nobody is linked to themselves.
 * - The affiliate earns once per referred student: on that student's first paid
 *   course purchase after they were linked, worked out on the price paid (after
 *   any coupon). Free enrollments, excluded courses and inactive affiliates earn
 *   nothing.
 * - Commissions go Pending → Approved → Paid. Payment happens outside TPD; the
 *   admin records it here. A refunded or failed order voids its commission
 *   unless it was already paid, in which case it is flagged for the admin.
 * - The whole program is off until an admin turns it on in LMS Studio.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TPD_LMS_Affiliates {

	const COOKIE          = 'tpd_lms_ref';
	const DEFAULT_RATE    = 25;
	const DEFAULT_COOKIE  = 30;
	const DEFAULT_HOLD    = 30;
	const STATUSES        = array( 'pending', 'approved', 'paid', 'void' );

	public static function init() {
		add_action( 'init', array( __CLASS__, 'track_visit' ), 5 );
		add_action( 'user_register', array( __CLASS__, 'on_user_register' ), 20 );
		add_action( 'tpd_transaction_status_changed', array( __CLASS__, 'on_tx_status' ), 10, 2 );
		add_action( 'wp_ajax_tpd_lms_affiliate_csv', array( __CLASS__, 'export_csv' ) );
	}

	/* ------------------------------------------------------------------ */
	/* Settings                                                            */
	/* ------------------------------------------------------------------ */

	public static function settings() {
		$s = (array) get_option( TPD_LMS_Native::OPT_SETTINGS, array() );
		$a = isset( $s['affiliates'] ) && is_array( $s['affiliates'] ) ? $s['affiliates'] : array();
		return array(
			'enabled'     => ! empty( $a['enabled'] ),
			'rate'        => isset( $a['rate'] ) ? (float) $a['rate'] : (float) self::DEFAULT_RATE,
			'cookie_days' => isset( $a['cookie_days'] ) ? max( 1, (int) $a['cookie_days'] ) : self::DEFAULT_COOKIE,
			'hold_days'   => isset( $a['hold_days'] ) ? max( 0, (int) $a['hold_days'] ) : self::DEFAULT_HOLD,
			'excluded'    => isset( $a['excluded'] ) ? array_values( array_map( 'intval', (array) $a['excluded'] ) ) : array(),
		);
	}

	public static function is_enabled() {
		return self::settings()['enabled'];
	}

	/**
	 * @return array|WP_Error The saved settings.
	 */
	public static function save_settings( array $p ) {
		$rate = round( (float) ( isset( $p['rate'] ) ? $p['rate'] : self::DEFAULT_RATE ), 2 );
		if ( $rate <= 0 || $rate > 100 ) {
			return new WP_Error( 'bad_rate', __( 'The default commission must be between 1 and 100%.', 'tpd-tool' ) );
		}
		$cookie = absint( isset( $p['cookie_days'] ) ? $p['cookie_days'] : self::DEFAULT_COOKIE );
		if ( $cookie < 1 || $cookie > 365 ) {
			return new WP_Error( 'bad_cookie', __( 'Link tracking must last between 1 and 365 days.', 'tpd-tool' ) );
		}
		$hold     = min( 365, absint( isset( $p['hold_days'] ) ? $p['hold_days'] : self::DEFAULT_HOLD ) );
		$excluded = array();
		foreach ( (array) ( isset( $p['excluded'] ) ? $p['excluded'] : array() ) as $cid ) {
			if ( absint( $cid ) && TPD_LMS_Store::get_course( absint( $cid ) ) ) {
				$excluded[] = absint( $cid );
			}
		}
		$s               = (array) get_option( TPD_LMS_Native::OPT_SETTINGS, array() );
		$s['affiliates'] = array(
			'enabled'     => ! empty( $p['enabled'] ) && '0' !== (string) $p['enabled'] ? 1 : 0,
			'rate'        => $rate,
			'cookie_days' => $cookie,
			'hold_days'   => $hold,
			'excluded'    => array_values( array_unique( $excluded ) ),
		);
		update_option( TPD_LMS_Native::OPT_SETTINGS, $s, false );
		return self::settings();
	}

	/* ------------------------------------------------------------------ */
	/* Affiliates                                                          */
	/* ------------------------------------------------------------------ */

	public static function normalize_code( $code ) {
		return strtoupper( substr( preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $code ), 0, 40 ) );
	}

	public static function find_by_code( $code ) {
		global $wpdb;
		$code = self::normalize_code( $code );
		if ( '' === $code ) {
			return null;
		}
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . TPD_LMS_Schema::t( 'affiliates' ) . ' WHERE code = %s', $code ) );
	}

	public static function find_by_user( $user_id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . TPD_LMS_Schema::t( 'affiliates' ) . ' WHERE user_id = %d', absint( $user_id ) ) );
	}

	public static function all() {
		global $wpdb;
		return $wpdb->get_results( 'SELECT * FROM ' . TPD_LMS_Schema::t( 'affiliates' ) . ' ORDER BY created_at DESC, id DESC' );
	}

	/** The affiliate's commission rule: their own, or the program default. */
	public static function rule_for( $affiliate ) {
		if ( $affiliate && $affiliate->commission_type && null !== $affiliate->commission_value ) {
			return array( 'type' => 'fixed' === $affiliate->commission_type ? 'fixed' : 'percent', 'value' => (float) $affiliate->commission_value, 'custom' => true );
		}
		return array( 'type' => 'percent', 'value' => self::settings()['rate'], 'custom' => false );
	}

	public static function rule_label( array $rule ) {
		if ( 'fixed' === $rule['type'] ) {
			return '$' . number_format( $rule['value'], 2 ) . ' per sale';
		}
		return rtrim( rtrim( number_format( $rule['value'], 2, '.', '' ), '0' ), '.' ) . '%';
	}

	public static function commission_for( $affiliate, $sale_amount ) {
		$sale = max( 0.0, (float) $sale_amount );
		$rule = self::rule_for( $affiliate );
		$amt  = 'fixed' === $rule['type'] ? $rule['value'] : $sale * $rule['value'] / 100;
		return round( min( $sale, max( 0.0, $amt ) ), 2 );
	}

	public static function link_for( $affiliate ) {
		return add_query_arg( 'ref', rawurlencode( $affiliate->code ), home_url( '/advisor-registration/' ) );
	}

	/**
	 * Make a user an affiliate. $p: user (email, username or id), code?, commission_type?, commission_value?
	 *
	 * @return int|WP_Error Affiliate id.
	 */
	public static function create( array $p ) {
		$who  = trim( (string) ( isset( $p['user'] ) ? $p['user'] : '' ) );
		$user = is_numeric( $who ) ? get_user_by( 'id', (int) $who ) : ( is_email( $who ) ? get_user_by( 'email', $who ) : get_user_by( 'login', $who ) );
		if ( ! $user ) {
			return new WP_Error( 'user_missing', __( 'No account matches that email or username.', 'tpd-tool' ) );
		}
		if ( self::find_by_user( $user->ID ) ) {
			return new WP_Error( 'already_affiliate', __( 'That person is already an affiliate.', 'tpd-tool' ) );
		}
		$code = self::normalize_code( isset( $p['code'] ) && '' !== trim( (string) $p['code'] ) ? $p['code'] : $user->user_login );
		if ( strlen( $code ) < 3 ) {
			$code = 'TARC' . $user->ID;
		}
		$member_code = class_exists( 'TPD_LMS_Referrals' ) ? TPD_LMS_Referrals::find_code( $code ) : null;
		if ( self::find_by_code( $code ) || TPD_LMS_Coupons::find_by_code( $code ) || ( $member_code && (int) $member_code->user_id !== (int) $user->ID ) ) {
			if ( isset( $p['code'] ) && '' !== trim( (string) $p['code'] ) ) {
				return new WP_Error( 'code_taken', __( 'That code is already used by another affiliate or a coupon. Pick another.', 'tpd-tool' ) );
			}
			$code = substr( $code, 0, 34 ) . $user->ID;
		}
		$rule = self::clean_rule( $p );
		if ( is_wp_error( $rule ) ) {
			return $rule;
		}
		$id = TPD_LMS_Store::insert( 'affiliates', array(
			'user_id'          => $user->ID,
			'code'             => $code,
			'commission_type'  => $rule['type'],
			'commission_value' => $rule['value'],
			'active'           => 1,
		) );
		return $id ? $id : new WP_Error( 'db_error', __( 'The affiliate could not be saved. Try again.', 'tpd-tool' ) );
	}

	/** Change an affiliate's own commission. Blank value = use the program default. */
	public static function update_rule( $affiliate_id, array $p ) {
		$aff = TPD_LMS_Store::find( 'affiliates', $affiliate_id );
		if ( ! $aff ) {
			return new WP_Error( 'affiliate_missing', __( 'That affiliate no longer exists.', 'tpd-tool' ) );
		}
		$rule = self::clean_rule( $p );
		if ( is_wp_error( $rule ) ) {
			return $rule;
		}
		TPD_LMS_Store::update( 'affiliates', $aff->id, array( 'commission_type' => $rule['type'], 'commission_value' => $rule['value'] ) );
		return true;
	}

	/** @return array( type|null, value|null )|WP_Error */
	private static function clean_rule( array $p ) {
		$raw = isset( $p['commission_value'] ) ? trim( (string) $p['commission_value'] ) : '';
		if ( '' === $raw ) {
			return array( 'type' => null, 'value' => null );
		}
		$type  = isset( $p['commission_type'] ) && 'fixed' === $p['commission_type'] ? 'fixed' : 'percent';
		$value = round( (float) $raw, 2 );
		if ( $value <= 0 || ( 'percent' === $type && $value > 100 ) ) {
			return new WP_Error( 'bad_rate', 'percent' === $type ? __( 'The commission must be between 1 and 100%.', 'tpd-tool' ) : __( 'The commission must be more than $0.', 'tpd-tool' ) );
		}
		return array( 'type' => $type, 'value' => $value );
	}

	/* ------------------------------------------------------------------ */
	/* Link tracking and referrals                                         */
	/* ------------------------------------------------------------------ */

	/**
	 * Which code to save for a visit: the new one, unless a valid one is already saved (first wins).
	 *
	 * @return string|null Code to save, or null to leave the cookie alone.
	 */
	public static function code_to_store( $visit_code, $saved_code ) {
		if ( null !== self::code_owner( $saved_code ) ) {
			return null;
		}
		$new = self::code_owner( $visit_code );
		return $new ? $new['code'] : null;
	}

	/**
	 * Who a tracking code belongs to: an active affiliate (while the affiliate program
	 * is on) or a member's referral code (while the referral program is on).
	 *
	 * @return array|null array( kind => affiliate|member, code, user_id, affiliate? ) or null.
	 */
	public static function code_owner( $code ) {
		if ( self::is_enabled() ) {
			$aff = self::find_by_code( $code );
			if ( $aff && (int) $aff->active ) {
				return array( 'kind' => 'affiliate', 'code' => $aff->code, 'user_id' => (int) $aff->user_id, 'affiliate' => $aff );
			}
		}
		if ( class_exists( 'TPD_LMS_Referrals' ) && TPD_LMS_Referrals::is_enabled() ) {
			$member = TPD_LMS_Referrals::find_code( $code );
			if ( $member ) {
				return array( 'kind' => 'member', 'code' => $member->code, 'user_id' => (int) $member->user_id );
			}
		}
		return null;
	}

	/** Whether $user_id is already linked to an affiliate or a referring member (first link wins). */
	public static function is_linked( $user_id ) {
		return (bool) self::referral_for( $user_id ) || ( class_exists( 'TPD_LMS_Referrals' ) && TPD_LMS_Referrals::link_for( $user_id ) );
	}

	/**
	 * On every page load with ?ref=CODE: remember who referred the visitor (first one wins).
	 * Codes are affiliate codes or members' referral codes.
	 * Logged-in members: saved on their account, so it works whatever their cookie
	 * consent. Guests: saved in a cookie, which consent plugins (CookieAdmin) may
	 * hold back until the visitor accepts cookies.
	 */
	public static function track_visit() {
		$referrals_on = class_exists( 'TPD_LMS_Referrals' ) && TPD_LMS_Referrals::is_enabled();
		if ( ( ! self::is_enabled() && ! $referrals_on ) || empty( $_GET['ref'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$visit = sanitize_text_field( wp_unslash( $_GET['ref'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		$uid   = get_current_user_id();

		if ( $uid ) {
			if ( self::is_linked( $uid ) ) {
				return; // Already linked for good.
			}
			$code  = self::code_to_store( $visit, self::account_code( $uid ) );
			$owner = null !== $code ? self::code_owner( $code ) : null;
			if ( ! $owner || $owner['user_id'] === $uid ) {
				return; // Nothing new, or someone clicking their own link.
			}
			update_user_meta( $uid, 'tpd_lms_ref', array( 'code' => $owner['code'], 'at' => time() ) );
			self::count_click( $owner );
			return;
		}

		if ( headers_sent() ) {
			return;
		}
		$saved = isset( $_COOKIE[ self::COOKIE ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ self::COOKIE ] ) ) : '';
		$code  = self::code_to_store( $visit, $saved );
		if ( null === $code ) {
			return;
		}
		$owner = self::code_owner( $code );
		setcookie( self::COOKIE, $code, array(
			'expires'  => time() + DAY_IN_SECONDS * self::settings()['cookie_days'],
			'path'     => COOKIEPATH ? COOKIEPATH : '/',
			'domain'   => COOKIE_DOMAIN,
			'secure'   => is_ssl(),
			'httponly' => true,
			'samesite' => 'Lax',
		) );
		$_COOKIE[ self::COOKIE ] = $code;
		if ( $owner ) {
			self::count_click( $owner );
		}
	}

	/** Count a click for an affiliate (object) or a code owner (from code_owner()). */
	private static function count_click( $owner ) {
		global $wpdb;
		if ( is_array( $owner ) && 'member' === $owner['kind'] ) {
			$wpdb->query( $wpdb->prepare( 'UPDATE ' . TPD_LMS_Schema::t( 'referral_codes' ) . ' SET clicks = clicks + 1 WHERE code = %s', $owner['code'] ) );
			return;
		}
		$aff = is_array( $owner ) ? $owner['affiliate'] : $owner;
		$wpdb->query( $wpdb->prepare( 'UPDATE ' . TPD_LMS_Schema::t( 'affiliates' ) . ' SET clicks = clicks + 1 WHERE id = %d', $aff->id ) );
	}

	/** The code saved in this visitor's cookie, if any. */
	public static function cookie_code() {
		return isset( $_COOKIE[ self::COOKIE ] ) ? self::normalize_code( sanitize_text_field( wp_unslash( $_COOKIE[ self::COOKIE ] ) ) ) : '';
	}

	/** The code a logged-in member's click saved on their account, while still within the tracking days. */
	public static function account_code( $user_id ) {
		$saved = get_user_meta( absint( $user_id ), 'tpd_lms_ref', true );
		if ( ! is_array( $saved ) || empty( $saved['code'] ) || empty( $saved['at'] ) ) {
			return '';
		}
		if ( (int) $saved['at'] + DAY_IN_SECONDS * self::settings()['cookie_days'] < time() ) {
			return '';
		}
		return self::normalize_code( $saved['code'] );
	}

	public static function on_user_register( $user_id ) {
		if ( self::is_enabled() && '' !== self::cookie_code() ) {
			self::link_student( $user_id, self::cookie_code(), 'link' );
		}
	}

	public static function referral_for( $user_id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . TPD_LMS_Schema::t( 'affiliate_referrals' ) . ' WHERE user_id = %d', absint( $user_id ) ) );
	}

	/**
	 * Link a student to the affiliate with $code, unless they're already linked.
	 *
	 * @return object|null The student's referral (existing or new).
	 */
	public static function link_student( $user_id, $code, $source = 'link' ) {
		$user_id  = absint( $user_id );
		$existing = self::referral_for( $user_id );
		if ( $existing || ! $user_id ) {
			return $existing;
		}
		if ( class_exists( 'TPD_LMS_Referrals' ) && TPD_LMS_Referrals::link_for( $user_id ) ) {
			return null; // Already referred by a member: the first link wins.
		}
		$aff = is_object( $code ) ? $code : self::find_by_code( $code );
		if ( ! $aff || ! (int) $aff->active || (int) $aff->user_id === $user_id ) {
			return null;
		}
		$id = TPD_LMS_Store::insert( 'affiliate_referrals', array(
			'affiliate_id' => (int) $aff->id,
			'user_id'      => $user_id,
			'source'       => 'coupon' === $source ? 'coupon' : 'link',
		) );
		return self::referral_for( $user_id ); // Also covers a link made at the same moment by another request.
	}

	/**
	 * Checkout data to remember on the transaction (called while the buyer is on the site).
	 * The earlier of the account's saved click and the cookie isn't known, so the
	 * account (set while logged in) is used first, then the cookie.
	 */
	public static function checkout_extra( $coupon = null, $user_id = 0 ) {
		if ( ! self::is_enabled() ) {
			return array();
		}
		$extra = array();
		$code  = $user_id ? self::account_code( $user_id ) : '';
		if ( '' === $code ) {
			$code = self::cookie_code();
		}
		if ( '' !== $code ) {
			$extra['ref_code'] = $code;
		}
		if ( $coupon && ! empty( $coupon->affiliate_id ) ) {
			$extra['coupon_affiliate_id'] = (int) $coupon->affiliate_id;
		}
		return $extra;
	}

	/* ------------------------------------------------------------------ */
	/* Commissions                                                         */
	/* ------------------------------------------------------------------ */

	/**
	 * A course was paid for and the buyer enrolled. Link the buyer if needed and
	 * record the commission for their first paid purchase. Safe to call twice.
	 *
	 * @return int|null Commission id, or null when none is due.
	 */
	public static function on_paid_order( $tx, $course ) {
		if ( ! self::is_enabled() || ! $tx || ! $course ) {
			return null;
		}
		$meta  = ! empty( $tx->meta_json ) ? json_decode( (string) $tx->meta_json, true ) : array();
		$extra = isset( $meta['extra'] ) && is_array( $meta['extra'] ) ? $meta['extra'] : array();
		$buyer = (int) $tx->user_id;

		$referral = self::referral_for( $buyer );
		if ( ! $referral && ! empty( $extra['ref_code'] ) ) {
			$referral = self::link_student( $buyer, $extra['ref_code'], 'link' );
		}
		if ( ! $referral && ! empty( $extra['coupon_affiliate_id'] ) ) {
			$aff      = TPD_LMS_Store::find( 'affiliates', (int) $extra['coupon_affiliate_id'] );
			$referral = $aff ? self::link_student( $buyer, $aff, 'coupon' ) : null;
		}
		if ( ! $referral ) {
			return null;
		}

		global $wpdb;
		$t = TPD_LMS_Schema::t( 'affiliate_commissions' );
		if ( $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $t WHERE referral_id = %d OR tx_id = %d LIMIT 1", $referral->id, (int) $tx->id ) ) ) {
			return null; // Only the first paid purchase earns.
		}
		$sale = round( (float) $tx->amount, 2 );
		if ( $sale <= 0 || in_array( (int) $course->id, self::settings()['excluded'], true ) ) {
			return null;
		}
		$aff = TPD_LMS_Store::find( 'affiliates', $referral->affiliate_id );
		if ( ! $aff || ! (int) $aff->active || (int) $aff->user_id === $buyer ) {
			return null;
		}
		$amount = self::commission_for( $aff, $sale );
		if ( $amount <= 0 ) {
			return null;
		}
		$id = TPD_LMS_Store::insert( 'affiliate_commissions', array(
			'affiliate_id' => (int) $aff->id,
			'referral_id'  => (int) $referral->id,
			'student_id'   => $buyer,
			'tx_id'        => (int) $tx->id,
			'course_id'    => (int) $course->id,
			'sale_amount'  => $sale,
			'amount'       => $amount,
			'status'       => 'pending',
		) );
		return $id ? $id : null;
	}

	/** A TPD payment changed status (admin hub). Refunds and failures void the commission. */
	public static function on_tx_status( $tx, $status ) {
		if ( ! $tx || ! in_array( $status, array( 'refunded', 'failed' ), true ) ) {
			return;
		}
		global $wpdb;
		$c = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . TPD_LMS_Schema::t( 'affiliate_commissions' ) . ' WHERE tx_id = %d', (int) $tx->id ) );
		if ( ! $c || 'void' === $c->status ) {
			return;
		}
		if ( 'paid' === $c->status ) {
			TPD_LMS_Store::update( 'affiliate_commissions', $c->id, array( 'note' => substr( 'Order ' . $status . ' after this commission was paid. ' . (string) $c->note, 0, 255 ) ) );
			return;
		}
		TPD_LMS_Store::update( 'affiliate_commissions', $c->id, array( 'status' => 'void', 'note' => 'Order ' . $status . '.' ) );
	}

	/**
	 * Move a commission along: approve (from pending), pay (from pending/approved), void (unless paid), reopen (void → pending).
	 *
	 * @return true|WP_Error
	 */
	public static function set_status( $commission_id, $to, $note = '' ) {
		$c = TPD_LMS_Store::find( 'affiliate_commissions', $commission_id );
		if ( ! $c ) {
			return new WP_Error( 'commission_missing', __( 'That commission no longer exists.', 'tpd-tool' ) );
		}
		$allowed = array(
			'approved' => array( 'pending' ),
			'paid'     => array( 'pending', 'approved' ),
			'void'     => array( 'pending', 'approved' ),
			'pending'  => array( 'void' ),
		);
		if ( ! isset( $allowed[ $to ] ) || ! in_array( $c->status, $allowed[ $to ], true ) ) {
			return new WP_Error( 'bad_status', __( 'That change isn’t allowed for this commission.', 'tpd-tool' ) );
		}
		$data = array( 'status' => $to );
		if ( 'approved' === $to || ( 'paid' === $to && ! $c->approved_at ) ) {
			$data['approved_at'] = TPD_LMS_Native::now();
		}
		if ( 'paid' === $to ) {
			$data['paid_at'] = TPD_LMS_Native::now();
		}
		$note = sanitize_text_field( (string) $note );
		if ( '' !== $note ) {
			$data['note'] = substr( $note, 0, 255 );
		}
		TPD_LMS_Store::update( 'affiliate_commissions', $c->id, $data );
		return true;
	}

	/** Approve every pending commission older than the hold period. @return int How many. */
	public static function approve_due() {
		global $wpdb;
		$cutoff = TPD_LMS_Native::now( -DAY_IN_SECONDS * self::settings()['hold_days'] );
		$ids    = $wpdb->get_col( $wpdb->prepare( 'SELECT id FROM ' . TPD_LMS_Schema::t( 'affiliate_commissions' ) . " WHERE status = 'pending' AND created_at <= %s", $cutoff ) );
		foreach ( $ids as $id ) {
			self::set_status( (int) $id, 'approved' );
		}
		return count( $ids );
	}

	/**
	 * Commissions, newest first, with names filled in.
	 */
	public static function commissions( $status = '', $affiliate_id = 0 ) {
		global $wpdb;
		$where = array( '1=1' );
		$args  = array();
		if ( in_array( $status, self::STATUSES, true ) ) {
			$where[] = 'status = %s';
			$args[]  = $status;
		}
		if ( $affiliate_id ) {
			$where[] = 'affiliate_id = %d';
			$args[]  = absint( $affiliate_id );
		}
		$sql  = 'SELECT * FROM ' . TPD_LMS_Schema::t( 'affiliate_commissions' ) . ' WHERE ' . implode( ' AND ', $where ) . ' ORDER BY created_at DESC, id DESC LIMIT 500';
		$rows = $args ? $wpdb->get_results( $wpdb->prepare( $sql, $args ) ) : $wpdb->get_results( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL
		$hold = self::settings()['hold_days'];
		$out  = array();
		foreach ( $rows as $c ) {
			$aff     = TPD_LMS_Store::find( 'affiliates', $c->affiliate_id );
			$aff_u   = $aff ? get_userdata( $aff->user_id ) : null;
			$student = get_userdata( $c->student_id );
			$course  = TPD_LMS_Store::get_course( $c->course_id );
			$out[]   = array(
				'id'           => (int) $c->id,
				'affiliate_id' => (int) $c->affiliate_id,
				'affiliate'    => $aff_u ? $aff_u->display_name : __( '(removed affiliate)', 'tpd-tool' ),
				'student'      => $student ? $student->display_name : __( '(deleted account)', 'tpd-tool' ),
				'student_short'=> self::short_name( $student ),
				'course'       => $course ? $course->title : __( '(deleted course)', 'tpd-tool' ),
				'sale_amount'  => (float) $c->sale_amount,
				'amount'       => (float) $c->amount,
				'status'       => $c->status,
				'note'         => (string) $c->note,
				'tx_id'        => (int) $c->tx_id,
				'created_at'   => $c->created_at,
				'due_at'       => gmdate( 'Y-m-d H:i:s', strtotime( $c->created_at . ' UTC' ) + DAY_IN_SECONDS * $hold ),
				'paid_at'      => $c->paid_at,
			);
		}
		return $out;
	}

	/** "Jane D." — what an affiliate sees about the students they referred. */
	public static function short_name( $user ) {
		if ( ! $user ) {
			return __( 'Student', 'tpd-tool' );
		}
		$first = trim( (string) $user->first_name );
		$last  = trim( (string) $user->last_name );
		if ( '' === $first ) {
			$parts = preg_split( '/\s+/', trim( (string) $user->display_name ) );
			$first = $parts ? $parts[0] : __( 'Student', 'tpd-tool' );
			$last  = count( $parts ) > 1 ? end( $parts ) : '';
		}
		return $first . ( '' !== $last ? ' ' . mb_substr( $last, 0, 1 ) . '.' : '' );
	}

	/** Totals for one affiliate: referred students and commission sums by status. */
	public static function stats( $affiliate ) {
		global $wpdb;
		$out = array(
			'clicks'   => (int) $affiliate->clicks,
			'students' => (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . TPD_LMS_Schema::t( 'affiliate_referrals' ) . ' WHERE affiliate_id = %d', $affiliate->id ) ),
			'sales'    => 0,
			'pending'  => 0.0,
			'approved' => 0.0,
			'paid'     => 0.0,
		);
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT status, COUNT(*) n, COALESCE(SUM(amount),0) total FROM ' . TPD_LMS_Schema::t( 'affiliate_commissions' ) . ' WHERE affiliate_id = %d GROUP BY status', $affiliate->id ) );
		foreach ( $rows as $r ) {
			if ( 'void' !== $r->status ) {
				$out['sales'] += (int) $r->n;
			}
			if ( isset( $out[ $r->status ] ) ) {
				$out[ $r->status ] = round( (float) $r->total, 2 );
			}
		}
		return $out;
	}

	/** Who referred a student, for admin reports. */
	public static function referred_by_name( $user_id ) {
		$ref = self::referral_for( $user_id );
		if ( ! $ref ) {
			return '';
		}
		$aff = TPD_LMS_Store::find( 'affiliates', $ref->affiliate_id );
		$u   = $aff ? get_userdata( $aff->user_id ) : null;
		return $u ? $u->display_name : '';
	}

	/* ------------------------------------------------------------------ */
	/* Admin data and CSV                                                  */
	/* ------------------------------------------------------------------ */

	/** Everything the LMS Studio Affiliates screen shows. */
	public static function admin_payload( $status = '' ) {
		$s       = self::settings();
		$courses = array();
		foreach ( TPD_LMS_Store::list_courses( 'all' ) as $c ) {
			$courses[] = array( 'id' => (int) $c->id, 'title' => $c->title, 'excluded' => in_array( (int) $c->id, $s['excluded'], true ) );
		}
		$affs = array();
		foreach ( self::all() as $a ) {
			$u      = get_userdata( $a->user_id );
			$rule   = self::rule_for( $a );
			$affs[] = array(
				'id'      => (int) $a->id,
				'name'    => $u ? $u->display_name : __( '(deleted account)', 'tpd-tool' ),
				'email'   => $u ? $u->user_email : '',
				'code'    => $a->code,
				'link'    => self::link_for( $a ),
				'rule'    => self::rule_label( $rule ),
				'custom'  => $rule['custom'],
				'type'    => $rule['type'],
				'value'   => $rule['value'],
				'active'  => (bool) $a->active,
				'stats'   => self::stats( $a ),
			);
		}
		return array(
			'settings'    => $s,
			'courses'     => $courses,
			'affiliates'  => $affs,
			'commissions' => self::commissions( $status ),
			'filter'      => in_array( $status, self::STATUSES, true ) ? $status : '',
			'csv_url'     => wp_nonce_url( admin_url( 'admin-ajax.php?action=tpd_lms_affiliate_csv' ), 'tpd_lms_affiliate_csv' ),
		);
	}

	public static function export_csv() {
		if ( ! current_user_can( 'manage_options' ) || ! check_ajax_referer( 'tpd_lms_affiliate_csv', '_wpnonce', false ) ) {
			wp_die( esc_html__( 'Only super admins can export commissions.', 'tpd-tool' ), 403 );
		}
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="affiliate-commissions-' . gmdate( 'Y-m-d' ) . '.csv"' );
		$out = fopen( 'php://output', 'w' );
		fputcsv( $out, array( 'Date (UTC)', 'Affiliate', 'Affiliate email', 'Student', 'Course', 'Sale', 'Commission', 'Status', 'Paid (UTC)', 'Note', 'TPD transaction' ) );
		foreach ( self::commissions() as $c ) {
			$aff = TPD_LMS_Store::find( 'affiliates', $c['affiliate_id'] );
			$u   = $aff ? get_userdata( $aff->user_id ) : null;
			fputcsv( $out, array_map( array( __CLASS__, 'csv_cell' ), array( $c['created_at'], $c['affiliate'], $u ? $u->user_email : '', $c['student'], $c['course'], number_format( $c['sale_amount'], 2, '.', '' ), number_format( $c['amount'], 2, '.', '' ), $c['status'], (string) $c['paid_at'], $c['note'], $c['tx_id'] ) ) );
		}
		fclose( $out );
		exit;
	}

	/** Stop spreadsheet formula injection in exported cells. */
	public static function csv_cell( $v ) {
		$v = (string) $v;
		return ( '' !== $v && in_array( $v[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ) ? "'" . $v : $v;
	}
}
