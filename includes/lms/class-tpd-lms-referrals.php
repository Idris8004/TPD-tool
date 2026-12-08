<?php
/**
 * Member referral program: every member can refer friends and earns store credit.
 *
 * Rules:
 * - Every member gets a referral code automatically (made from their username).
 *   Links use the same ?ref=CODE tracking as affiliates (TPD_LMS_Affiliates::track_visit):
 *   remembered for the tracking days, first link wins, saved on the account for
 *   logged-in members and in a cookie for guests.
 * - A friend is linked to the referring member when they register with the code, or
 *   at their first purchase if they aren't linked yet. A friend linked to an
 *   affiliate is never also linked to a member, and nobody refers themselves.
 * - The referrer earns credit (default $20) once per friend: on the friend's first
 *   paid purchase of a course or membership plan. Money must change hands
 *   (amount > 0), and the friend must not have paid for anything before. Promo
 *   codes don't matter: the friend can use any coupon and the referrer still earns.
 * - Earned credit is pending for the wait days (default 14), then usable. A refund
 *   or failed payment voids pending credit; credit already usable stays, flagged.
 * - Credit is store credit, never cash. It comes off the price automatically at the
 *   member's checkout (courses and memberships), leaving at least $0.50 to charge
 *   (Stripe's minimum) unless it covers the whole price, which makes the purchase
 *   free. It is taken from the balance when the payment is fulfilled.
 * - The whole program is off until an admin turns it on in LMS Studio.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TPD_LMS_Referrals {

	const DEFAULT_REWARD = 20;
	const DEFAULT_WAIT   = 14;
	const MIN_CHARGE     = 0.50;
	const ITEM_TYPES     = array( 'lms_course', 'plan', 'listing_plan' );

	public static function init() {
		add_action( 'user_register', array( __CLASS__, 'on_user_register' ), 21 );
		add_filter( 'tpd_checkout_item', array( __CLASS__, 'filter_checkout_item' ), 10, 3 );
		add_action( 'tpd_transaction_fulfilled', array( __CLASS__, 'on_fulfilled' ), 10, 1 );
		add_action( 'tpd_transaction_status_changed', array( __CLASS__, 'on_tx_status' ), 10, 2 );
	}

	/* ------------------------------------------------------------------ */
	/* Settings                                                            */
	/* ------------------------------------------------------------------ */

	public static function settings() {
		$s = (array) get_option( TPD_LMS_Native::OPT_SETTINGS, array() );
		$r = isset( $s['referrals'] ) && is_array( $s['referrals'] ) ? $s['referrals'] : array();
		return array(
			'enabled'   => ! empty( $r['enabled'] ),
			'reward'    => isset( $r['reward'] ) ? (float) $r['reward'] : (float) self::DEFAULT_REWARD,
			'wait_days' => isset( $r['wait_days'] ) ? max( 0, (int) $r['wait_days'] ) : self::DEFAULT_WAIT,
		);
	}

	public static function is_enabled() {
		return self::settings()['enabled'];
	}

	/** @return array|WP_Error */
	public static function save_settings( array $p ) {
		$reward = round( (float) ( isset( $p['reward'] ) ? $p['reward'] : self::DEFAULT_REWARD ), 2 );
		if ( $reward <= 0 || $reward > 10000 ) {
			return new WP_Error( 'bad_reward', __( 'The credit per referral must be more than $0.', 'tpd-tool' ) );
		}
		$wait = min( 365, absint( isset( $p['wait_days'] ) ? $p['wait_days'] : self::DEFAULT_WAIT ) );
		$s    = (array) get_option( TPD_LMS_Native::OPT_SETTINGS, array() );

		$s['referrals'] = array(
			'enabled'   => ! empty( $p['enabled'] ) && '0' !== (string) $p['enabled'] ? 1 : 0,
			'reward'    => $reward,
			'wait_days' => $wait,
		);
		update_option( TPD_LMS_Native::OPT_SETTINGS, $s, false );
		return self::settings();
	}

	/* ------------------------------------------------------------------ */
	/* Members' codes                                                      */
	/* ------------------------------------------------------------------ */

	public static function find_code( $code ) {
		global $wpdb;
		$code = TPD_LMS_Affiliates::normalize_code( $code );
		if ( '' === $code ) {
			return null;
		}
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . TPD_LMS_Schema::t( 'referral_codes' ) . ' WHERE code = %s', $code ) );
	}

	/** The member's referral code row, created the first time it's needed. */
	public static function code_for( $user_id ) {
		global $wpdb;
		$user_id = absint( $user_id );
		$row     = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . TPD_LMS_Schema::t( 'referral_codes' ) . ' WHERE user_id = %d', $user_id ) );
		if ( $row ) {
			return $row;
		}
		$user = get_userdata( $user_id );
		if ( ! $user ) {
			return null;
		}
		$base = TPD_LMS_Affiliates::normalize_code( $user->user_login );
		if ( strlen( $base ) < 3 ) {
			$base = 'TARC' . $user_id;
		}
		$code = $base;
		if ( ! self::code_free( $code, $user_id ) ) {
			$code = substr( $base, 0, 34 ) . $user_id;
		}
		if ( ! self::code_free( $code, $user_id ) ) {
			$code = 'REF' . $user_id . strtoupper( wp_generate_password( 4, false, false ) );
		}
		TPD_LMS_Store::insert( 'referral_codes', array( 'user_id' => $user_id, 'code' => $code ) );
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . TPD_LMS_Schema::t( 'referral_codes' ) . ' WHERE user_id = %d', $user_id ) );
	}

	/** A code no one else uses as a referral code, affiliate code or coupon. */
	private static function code_free( $code, $user_id ) {
		$member = self::find_code( $code );
		$aff    = TPD_LMS_Affiliates::find_by_code( $code );
		return ! TPD_LMS_Coupons::find_by_code( $code )
			&& ( ! $member || (int) $member->user_id === (int) $user_id )
			&& ( ! $aff || (int) $aff->user_id === (int) $user_id );
	}

	public static function link_url( $code_row ) {
		return add_query_arg( 'ref', rawurlencode( $code_row->code ), home_url( '/advisor-registration/' ) );
	}

	/* ------------------------------------------------------------------ */
	/* Links between friends and referrers                                 */
	/* ------------------------------------------------------------------ */

	public static function link_for( $user_id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . TPD_LMS_Schema::t( 'referral_links' ) . ' WHERE user_id = %d', absint( $user_id ) ) );
	}

	/**
	 * Link a friend to the member who owns $code, unless the friend is already linked
	 * (to a member or an affiliate) or the code is their own.
	 *
	 * @return object|null The friend's member link (existing or new).
	 */
	public static function link_friend( $friend_id, $code ) {
		$friend_id = absint( $friend_id );
		$existing  = self::link_for( $friend_id );
		if ( $existing || ! $friend_id || TPD_LMS_Affiliates::referral_for( $friend_id ) ) {
			return $existing;
		}
		$row = self::find_code( $code );
		if ( ! $row || (int) $row->user_id === $friend_id || ! get_userdata( (int) $row->user_id ) ) {
			return null;
		}
		TPD_LMS_Store::insert( 'referral_links', array( 'user_id' => $friend_id, 'referrer_id' => (int) $row->user_id, 'code' => $row->code ) );
		return self::link_for( $friend_id );
	}

	public static function on_user_register( $user_id ) {
		if ( self::is_enabled() && '' !== TPD_LMS_Affiliates::cookie_code() ) {
			self::link_friend( $user_id, TPD_LMS_Affiliates::cookie_code() );
		}
	}

	/* ------------------------------------------------------------------ */
	/* Credit                                                              */
	/* ------------------------------------------------------------------ */

	/** Usable credit: everything not void whose wait is over. Never below zero. */
	public static function balance( $user_id ) {
		global $wpdb;
		$sum = (float) $wpdb->get_var( $wpdb->prepare(
			'SELECT COALESCE(SUM(amount),0) FROM ' . TPD_LMS_Schema::t( 'credit_ledger' ) . " WHERE user_id = %d AND status <> 'void' AND available_at <= %s",
			absint( $user_id ),
			TPD_LMS_Native::now()
		) );
		return round( max( 0.0, $sum ), 2 );
	}

	/** Earned credit still in its wait period. */
	public static function pending( $user_id ) {
		global $wpdb;
		return round( (float) $wpdb->get_var( $wpdb->prepare(
			'SELECT COALESCE(SUM(amount),0) FROM ' . TPD_LMS_Schema::t( 'credit_ledger' ) . " WHERE user_id = %d AND status <> 'void' AND available_at > %s AND amount > 0",
			absint( $user_id ),
			TPD_LMS_Native::now()
		) ), 2 );
	}

	/** How much credit to use on a price: all of it if it covers the price, else leave Stripe's minimum. */
	public static function credit_to_use( $balance, $price ) {
		$balance = round( max( 0.0, (float) $balance ), 2 );
		$price   = round( max( 0.0, (float) $price ), 2 );
		if ( $balance <= 0 || $price <= 0 ) {
			return 0.0;
		}
		if ( $balance >= $price ) {
			return $price;
		}
		return round( max( 0.0, min( $balance, $price - self::MIN_CHARGE ) ), 2 );
	}

	/**
	 * Admin: add or remove credit by hand. Positive adds usable credit now; negative removes it.
	 *
	 * @return int|WP_Error Ledger id.
	 */
	public static function adjust( $who, $amount, $note ) {
		$who    = trim( (string) $who );
		$user   = is_numeric( $who ) ? get_user_by( 'id', (int) $who ) : ( is_email( $who ) ? get_user_by( 'email', $who ) : get_user_by( 'login', $who ) );
		$amount = round( (float) $amount, 2 );
		if ( ! $user ) {
			return new WP_Error( 'user_missing', __( 'No account matches that email or username.', 'tpd-tool' ) );
		}
		if ( 0.0 === $amount ) {
			return new WP_Error( 'bad_amount', __( 'Enter an amount, e.g. 20 to add or -20 to remove.', 'tpd-tool' ) );
		}
		if ( $amount < 0 && -$amount > self::balance( $user->ID ) ) {
			return new WP_Error( 'too_much', __( 'That’s more than the member’s usable credit.', 'tpd-tool' ) );
		}
		$id = TPD_LMS_Store::insert( 'credit_ledger', array(
			'user_id'      => (int) $user->ID,
			'amount'       => $amount,
			'kind'         => 'adjust',
			'status'       => 'ok',
			'available_at' => TPD_LMS_Native::now(),
			'note'         => substr( sanitize_text_field( (string) $note ), 0, 255 ),
			'created_by'   => get_current_user_id(),
		) );
		return $id ? $id : new WP_Error( 'db_error', __( 'The credit could not be saved. Try again.', 'tpd-tool' ) );
	}

	/* ------------------------------------------------------------------ */
	/* Checkout and fulfilment hooks                                       */
	/* ------------------------------------------------------------------ */

	/**
	 * TPD checkout (preview and start): remember the referral code and take the
	 * member's credit off the price.
	 */
	public static function filter_checkout_item( $item, $user_id, $context = 'checkout' ) {
		if ( ! self::is_enabled() || ! is_array( $item ) || ! in_array( $item['item_type'], self::ITEM_TYPES, true ) ) {
			return $item;
		}
		$extra = isset( $item['extra'] ) && is_array( $item['extra'] ) ? $item['extra'] : array();
		if ( empty( $extra['ref_code'] ) ) {
			$code = TPD_LMS_Affiliates::account_code( $user_id );
			if ( '' === $code ) {
				$code = TPD_LMS_Affiliates::cookie_code();
			}
			if ( '' !== $code ) {
				$extra['ref_code'] = $code;
			}
		}
		$use = self::credit_to_use( self::balance( $user_id ), $item['amount'] );
		if ( $use > 0 ) {
			if ( ! isset( $item['list_amount'] ) ) {
				$item['list_amount'] = $item['amount'];
			}
			$item['amount']       = round( $item['amount'] - $use, 2 );
			$extra['credit_used'] = $use;
			/* translators: %s: amount like $20.00 */
			$item['credit_note']  = sprintf( __( 'Referral credit: −%s', 'tpd-tool' ), '$' . number_format( $use, 2 ) );
			$item['description']  = trim( (string) $item['description'] . ' · ' . $item['credit_note'] );
		}
		$item['extra'] = $extra;
		return $item;
	}

	/** A TPD payment was fulfilled (once per transaction). */
	public static function on_fulfilled( $tx ) {
		if ( ! $tx || ! in_array( $tx->item_type, self::ITEM_TYPES, true ) ) {
			return;
		}
		$meta  = ! empty( $tx->meta_json ) ? json_decode( (string) $tx->meta_json, true ) : array();
		$extra = isset( $meta['extra'] ) && is_array( $meta['extra'] ) ? $meta['extra'] : array();
		self::spend_credit( $tx, $extra );
		if ( self::is_enabled() ) {
			self::reward_referrer( $tx, $extra );
		}
	}

	/** Take the credit used at checkout off the buyer's balance (never more than they have). */
	private static function spend_credit( $tx, array $extra ) {
		global $wpdb;
		$used = isset( $extra['credit_used'] ) ? round( (float) $extra['credit_used'], 2 ) : 0.0;
		if ( $used <= 0 ) {
			return;
		}
		$t = TPD_LMS_Schema::t( 'credit_ledger' );
		if ( $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $t WHERE kind = 'spend' AND tx_id = %d", (int) $tx->id ) ) ) {
			return;
		}
		$take = min( $used, self::balance( (int) $tx->user_id ) );
		if ( $take <= 0 ) {
			return;
		}
		TPD_LMS_Store::insert( 'credit_ledger', array(
			'user_id'      => (int) $tx->user_id,
			'amount'       => -$take,
			'kind'         => 'spend',
			'status'       => 'ok',
			'available_at' => TPD_LMS_Native::now(),
			'tx_id'        => (int) $tx->id,
			'note'         => substr( (string) $tx->item_title, 0, 255 ),
		) );
	}

	/**
	 * The friend paid: link them if needed and give the referrer credit for the
	 * friend's first paid purchase.
	 *
	 * @return int|null Ledger id of the reward, or null.
	 */
	public static function reward_referrer( $tx, array $extra = array() ) {
		global $wpdb;
		$friend = (int) $tx->user_id;
		if ( round( (float) $tx->amount, 2 ) <= 0 ) {
			return null; // Nothing paid (free, coupon or credit covered it): no reward yet.
		}
		$link = self::link_for( $friend );
		if ( ! $link && ! empty( $extra['ref_code'] ) ) {
			$link = self::link_friend( $friend, $extra['ref_code'] );
		}
		if ( ! $link ) {
			return null;
		}
		$t = TPD_LMS_Schema::t( 'credit_ledger' );
		if ( $wpdb->get_var( $wpdb->prepare( "SELECT id FROM $t WHERE link_id = %d", (int) $link->id ) ) ) {
			return null; // Already rewarded for this friend.
		}
		if ( self::paid_before( $friend, (int) $tx->id ) ) {
			return null; // Not the friend's first paid purchase.
		}
		$s  = self::settings();
		$id = TPD_LMS_Store::insert( 'credit_ledger', array(
			'user_id'      => (int) $link->referrer_id,
			'amount'       => $s['reward'],
			'kind'         => 'referral',
			'status'       => 'ok',
			'available_at' => TPD_LMS_Native::now( DAY_IN_SECONDS * $s['wait_days'] ),
			'tx_id'        => (int) $tx->id,
			'link_id'      => (int) $link->id,
			/* translators: %s: what the friend bought */
			'note'         => substr( sprintf( __( 'Friend’s first purchase: %s', 'tpd-tool' ), (string) $tx->item_title ), 0, 255 ),
		) );
		return $id ? $id : null;
	}

	/** Whether the user paid money for anything before this transaction. */
	private static function paid_before( $user_id, $tx_id ) {
		global $wpdb;
		if ( ! class_exists( 'TPD_Tool_Financial' ) ) {
			return false;
		}
		return (bool) $wpdb->get_var( $wpdb->prepare(
			'SELECT id FROM ' . TPD_Tool_Financial::table_name() . " WHERE user_id = %d AND id <> %d AND id < %d AND status = 'paid' AND amount > 0 LIMIT 1",
			$user_id,
			$tx_id,
			$tx_id
		) );
	}

	/** Refunds and failed payments: void pending referral credit and give spent credit back. */
	public static function on_tx_status( $tx, $status ) {
		global $wpdb;
		if ( ! $tx || ! in_array( $status, array( 'refunded', 'failed' ), true ) ) {
			return;
		}
		$t    = TPD_LMS_Schema::t( 'credit_ledger' );
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $t WHERE tx_id = %d AND status <> 'void'", (int) $tx->id ) );
		foreach ( $rows as $r ) {
			if ( 'spend' === $r->kind ) {
				TPD_LMS_Store::update( 'credit_ledger', $r->id, array( 'status' => 'void', 'note' => substr( 'Order ' . $status . ': credit returned. ' . $r->note, 0, 255 ) ) );
			} elseif ( 'referral' === $r->kind ) {
				if ( strtotime( $r->available_at . ' UTC' ) > time() ) {
					TPD_LMS_Store::update( 'credit_ledger', $r->id, array( 'status' => 'void', 'note' => substr( 'Friend’s order ' . $status . '. ' . $r->note, 0, 255 ) ) );
				} else {
					TPD_LMS_Store::update( 'credit_ledger', $r->id, array( 'note' => substr( 'Friend’s order ' . $status . ' after the credit became usable. ' . $r->note, 0, 255 ) ) );
				}
			}
		}
	}

	/* ------------------------------------------------------------------ */
	/* Screens                                                             */
	/* ------------------------------------------------------------------ */

	/** What a member's "Refer a friend" card shows. */
	public static function member_summary( $user_id ) {
		global $wpdb;
		$code = self::code_for( $user_id );
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . TPD_LMS_Schema::t( 'credit_ledger' ) . ' WHERE user_id = %d ORDER BY created_at DESC, id DESC LIMIT 10', absint( $user_id ) ) );
		return array(
			'code'     => $code ? $code->code : '',
			'link'     => $code ? self::link_url( $code ) : '',
			'clicks'   => $code ? (int) $code->clicks : 0,
			'friends'  => (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM ' . TPD_LMS_Schema::t( 'referral_links' ) . ' WHERE referrer_id = %d', absint( $user_id ) ) ),
			'balance'  => self::balance( $user_id ),
			'pending'  => self::pending( $user_id ),
			'history'  => array_map( array( __CLASS__, 'ledger_row' ), $rows ),
			'settings' => self::settings(),
		);
	}

	public static function ledger_row( $r ) {
		$u = get_userdata( (int) $r->user_id );
		return array(
			'id'           => (int) $r->id,
			'user'         => $u ? $u->display_name : __( '(deleted account)', 'tpd-tool' ),
			'email'        => $u ? $u->user_email : '',
			'amount'       => round( (float) $r->amount, 2 ),
			'kind'         => $r->kind,
			'state'        => 'void' === $r->status ? 'void' : ( strtotime( $r->available_at . ' UTC' ) > time() ? 'pending' : 'usable' ),
			'available_at' => $r->available_at,
			'note'         => (string) $r->note,
			'created_at'   => $r->created_at,
		);
	}

	/** Everything the LMS Studio Referrals screen shows. */
	public static function admin_payload() {
		global $wpdb;
		$links = $wpdb->get_results( 'SELECT * FROM ' . TPD_LMS_Schema::t( 'referral_links' ) . ' ORDER BY created_at DESC, id DESC LIMIT 300' );
		$out   = array();
		foreach ( $links as $l ) {
			$friend   = get_userdata( (int) $l->user_id );
			$referrer = get_userdata( (int) $l->referrer_id );
			$reward   = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . TPD_LMS_Schema::t( 'credit_ledger' ) . ' WHERE link_id = %d', $l->id ) );
			$out[]    = array(
				'created_at' => $l->created_at,
				'referrer'   => $referrer ? $referrer->display_name : __( '(deleted account)', 'tpd-tool' ),
				'friend'     => $friend ? $friend->display_name : __( '(deleted account)', 'tpd-tool' ),
				'reward'     => $reward ? self::ledger_row( $reward ) : null,
			);
		}
		$balances = array();
		foreach ( $wpdb->get_col( 'SELECT DISTINCT user_id FROM ' . TPD_LMS_Schema::t( 'credit_ledger' ) . ' LIMIT 500' ) as $uid ) {
			$u          = get_userdata( (int) $uid );
			$balances[] = array(
				'user'    => $u ? $u->display_name : __( '(deleted account)', 'tpd-tool' ),
				'email'   => $u ? $u->user_email : '',
				'balance' => self::balance( (int) $uid ),
				'pending' => self::pending( (int) $uid ),
			);
		}
		usort( $balances, function ( $a, $b ) {
			return ( $b['balance'] + $b['pending'] ) <=> ( $a['balance'] + $a['pending'] );
		} );
		$recent = $wpdb->get_results( 'SELECT * FROM ' . TPD_LMS_Schema::t( 'credit_ledger' ) . ' ORDER BY created_at DESC, id DESC LIMIT 100' );
		return array(
			'settings' => self::settings(),
			'tracking' => TPD_LMS_Affiliates::settings()['cookie_days'],
			'links'    => $out,
			'balances' => $balances,
			'ledger'   => array_map( array( __CLASS__, 'ledger_row' ), $recent ),
		);
	}
}
