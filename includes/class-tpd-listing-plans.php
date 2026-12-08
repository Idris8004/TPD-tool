<?php
/**
 * Supplier Listing Plans.
 *
 * Supplier user accounts have no plan. Each brand listing (supplier_listing post) has its own
 * plan (basic / standard / premium) and, when paid, an expiry date:
 *  - TARC admins set a listing's plan in Super Admin Hub > Supplier Listings, at no charge,
 *    with an expiry date (default 1 year).
 *  - Listing owners can buy or renew a plan for one listing through the normal checkout
 *    (item_type 'listing_plan', item_id '<plan>:<listing_id>').
 *  - A daily job sends a reminder 7 days before expiry and moves expired listings back to Basic.
 *
 * Listing meta:
 *  _tpd_listing_tier          basic | standard | premium (tpd_user_tier is kept in step for older readers)
 *  _tpd_listing_expires       Y-m-d, empty for Basic
 *  _tpd_listing_plan_source   admin | checkout | migrated
 *  _tpd_listing_billing       Month | Year | Admin
 *  _tpd_listing_reminder_sent the expiry date a reminder was already sent for
 *
 * @package TPD_Tool
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TPD_Tool_Listing_Plans {

	const TIERS          = array( 'basic', 'standard', 'premium' );
	const ITEM_TYPE      = 'listing_plan';
	const MIGRATION_FLAG = 'tpd_listing_plans_migrated';
	const REMIND_DAYS    = 7;

	public static function init() {
		add_action( 'wp_ajax_tpd_admin_set_listing_plan', array( __CLASS__, 'ajax_admin_set_plan' ) );
		add_action( 'tpd_daily_plan_expiration_check', array( __CLASS__, 'cron_check_expirations' ) );
		add_action( 'init', array( __CLASS__, 'maybe_migrate' ), 20 );
	}

	/* ------------------------------------------------------------------ */
	/* Reading and writing a listing's plan                                */
	/* ------------------------------------------------------------------ */

	public static function normalize_tier( $tier ) {
		$tier = sanitize_key( (string) $tier );
		if ( 'free' === $tier ) {
			return 'basic';
		}
		if ( 'paid' === $tier ) {
			return 'standard';
		}
		return in_array( $tier, self::TIERS, true ) ? $tier : 'basic';
	}

	/** Stored tier, without expiry handling. */
	public static function stored_tier( $listing_id ) {
		$tier = (string) get_post_meta( $listing_id, '_tpd_listing_tier', true );
		if ( '' === $tier ) {
			$tier = (string) get_post_meta( $listing_id, 'tpd_user_tier', true );
		}
		return self::normalize_tier( $tier );
	}

	/** Expiry as Y-m-d, or '' when the plan doesn't expire. */
	public static function expires( $listing_id ) {
		$date = (string) get_post_meta( $listing_id, '_tpd_listing_expires', true );
		return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ? $date : '';
	}

	/** End of the expiry day (UTC), or 0. */
	public static function expires_ts( $listing_id ) {
		$date = self::expires( $listing_id );
		return $date ? (int) strtotime( $date . ' 23:59:59 UTC' ) : 0;
	}

	/**
	 * Set a listing's plan.
	 *
	 * @param int         $listing_id Listing ID.
	 * @param string      $tier       basic | standard | premium.
	 * @param string|null $expires    Y-m-d; null keeps the current date, or 1 year from today if there is none.
	 * @param string      $source     admin | checkout | migrated.
	 * @param string      $billing    Month | Year | Admin.
	 * @return array { tier, expires }
	 */
	public static function set_plan( $listing_id, $tier, $expires = null, $source = 'admin', $billing = 'Admin' ) {
		$tier = self::normalize_tier( $tier );

		if ( 'basic' === $tier ) {
			$expires = '';
			delete_post_meta( $listing_id, '_tpd_listing_billing' );
			delete_post_meta( $listing_id, '_tpd_listing_plan_source' );
		} else {
			if ( null === $expires ) {
				$expires = self::expires( $listing_id );
				if ( '' === $expires || self::expires_ts( $listing_id ) < time() ) {
					$expires = gmdate( 'Y-m-d', strtotime( '+1 year' ) );
				}
			}
			update_post_meta( $listing_id, '_tpd_listing_plan_source', sanitize_key( $source ) );
			update_post_meta( $listing_id, '_tpd_listing_billing', sanitize_text_field( $billing ) );
		}

		update_post_meta( $listing_id, '_tpd_listing_tier', $tier );
		update_post_meta( $listing_id, 'tpd_user_tier', $tier );
		if ( $expires ) {
			update_post_meta( $listing_id, '_tpd_listing_expires', $expires );
		} else {
			delete_post_meta( $listing_id, '_tpd_listing_expires' );
		}
		delete_post_meta( $listing_id, '_tpd_listing_reminder_sent' );

		return array(
			'tier'    => $tier,
			'expires' => $expires,
		);
	}

	/** Validate an admin-entered date; returns Y-m-d or ''. */
	public static function clean_date( $date ) {
		$date = sanitize_text_field( (string) $date );
		if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m ) || ! checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ) {
			return '';
		}
		return $date;
	}

	/**
	 * IDs of the listings a user owns: the assigned user (set on create and on approved claims),
	 * or the author when no user is assigned. Team members made Listing Admin don't count.
	 */
	public static function owned_listing_ids( $user_id ) {
		$user_id = (int) $user_id;
		if ( ! $user_id ) {
			return array();
		}
		$base       = array(
			'post_type'      => 'supplier_listing',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		);
		$assigned   = get_posts( $base + array( 'meta_key' => 'tpd_assigned_user', 'meta_value' => $user_id ) );
		$unassigned = get_posts( $base + array(
			'author'     => $user_id,
			'meta_query' => array(
				'relation' => 'OR',
				array( 'key' => 'tpd_assigned_user', 'compare' => 'NOT EXISTS' ),
				array( 'key' => 'tpd_assigned_user', 'value' => array( '', '0' ), 'compare' => 'IN' ),
			),
		) );
		return array_values( array_unique( array_map( 'intval', array_merge( $assigned, $unassigned ) ) ) );
	}

	/** The user who gets emails about a listing's plan. */
	public static function owner_id( $listing_id ) {
		$uid = (int) get_post_meta( $listing_id, 'tpd_assigned_user', true );
		return $uid ? $uid : (int) get_post_field( 'post_author', $listing_id );
	}

	/** Count of a user's owned listings per tier, for the Supplier Users table. */
	public static function owned_summary( $user_id ) {
		$counts = array_fill_keys( self::TIERS, 0 );
		foreach ( self::owned_listing_ids( $user_id ) as $id ) {
			$counts[ TPD_Tool_Tiers::get_listing_tier( $id ) ]++;
		}
		return $counts;
	}

	/* ------------------------------------------------------------------ */
	/* Admin: Super Admin Hub > Supplier Listings                          */
	/* ------------------------------------------------------------------ */

	public static function ajax_admin_set_plan() {
		check_ajax_referer( 'tpd_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ) );
		}
		$listing_id = isset( $_POST['listing_id'] ) ? absint( $_POST['listing_id'] ) : 0;
		if ( ! $listing_id || 'supplier_listing' !== get_post_type( $listing_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid listing.', 'tpd-tool' ) ) );
		}
		$tier    = self::normalize_tier( isset( $_POST['tier'] ) ? wp_unslash( $_POST['tier'] ) : 'basic' );
		$raw     = isset( $_POST['expires'] ) ? wp_unslash( $_POST['expires'] ) : '';
		$expires = null;
		if ( 'basic' !== $tier && '' !== trim( (string) $raw ) ) {
			$expires = self::clean_date( $raw );
			if ( '' === $expires ) {
				wp_send_json_error( array( 'message' => __( 'Please enter a valid expiry date.', 'tpd-tool' ) ) );
			}
			if ( strtotime( $expires . ' 23:59:59 UTC' ) < time() ) {
				wp_send_json_error( array( 'message' => __( 'The expiry date must be today or later.', 'tpd-tool' ) ) );
			}
		}
		$res = self::set_plan( $listing_id, $tier, $expires, 'admin', 'Admin' );
		wp_send_json_success( array(
			'listing_id' => $listing_id,
			'tier'       => $res['tier'],
			'expires'    => $res['expires'],
			'label'      => self::plan_name( $res['tier'] ),
		) );
	}

	public static function plan_name( $tier ) {
		$plan = class_exists( 'TPD_Tool_Settings' ) ? TPD_Tool_Settings::get_plan( $tier ) : array();
		return ! empty( $plan['name'] ) ? $plan['name'] : ucfirst( $tier );
	}

	/* ------------------------------------------------------------------ */
	/* Checkout: item_type 'listing_plan', item_id '<plan>:<listing_id>'   */
	/* ------------------------------------------------------------------ */

	public static function parse_item_id( $item_id ) {
		$parts = explode( ':', (string) $item_id );
		if ( 2 !== count( $parts ) ) {
			return array( '', 0 );
		}
		return array( sanitize_key( $parts[0] ), absint( $parts[1] ) );
	}

	/**
	 * Resolve a listing plan purchase for TPD_Tool_Financial::resolve_item().
	 *
	 * @return array|WP_Error
	 */
	public static function resolve_checkout_item( $user_id, $item_id, $billing_cycle, $currency ) {
		list( $slug, $listing_id ) = self::parse_item_id( $item_id );
		if ( ! $listing_id || 'supplier_listing' !== get_post_type( $listing_id ) ) {
			return new WP_Error( 'invalid_listing', __( 'That listing was not found.', 'tpd-tool' ) );
		}
		if ( ! class_exists( 'TPD_Tool_Profile_Editor' ) || ! TPD_Tool_Profile_Editor::is_user_listing_admin( $listing_id, $user_id ) ) {
			return new WP_Error( 'not_listing_admin', __( 'Only a Listing Admin can upgrade this listing.', 'tpd-tool' ) );
		}
		if ( 'basic' === $slug || ! in_array( $slug, self::TIERS, true ) ) {
			return new WP_Error( 'invalid_plan', __( 'Please choose Standard or Premium.', 'tpd-tool' ) );
		}
		$plan = TPD_Tool_Settings::get_plan( $slug );
		if ( empty( $plan ) || empty( $plan['name'] ) ) {
			return new WP_Error( 'invalid_plan', __( 'Selected plan does not exist.', 'tpd-tool' ) );
		}
		$current = TPD_Tool_Tiers::get_listing_tier( $listing_id );
		if ( array_search( $slug, self::TIERS, true ) < array_search( $current, self::TIERS, true ) ) {
			return new WP_Error( 'downgrade', __( 'This listing already has a higher plan. Contact TARC to change it.', 'tpd-tool' ) );
		}

		$is_yearly     = ( false !== strpos( strtolower( (string) $billing_cycle ), 'year' ) || false !== strpos( strtolower( (string) $billing_cycle ), 'annual' ) );
		$price         = $is_yearly ? (float) ( $plan['yearly_price'] ?? 0 ) : (float) ( $plan['monthly_price'] ?? 0 );
		$cycle_display = $is_yearly ? __( 'Annual', 'tpd-tool' ) : __( 'Monthly', 'tpd-tool' );
		$title         = html_entity_decode( get_the_title( $listing_id ), ENT_QUOTES, 'UTF-8' );

		return array(
			'item_type'     => self::ITEM_TYPE,
			'item_id'       => $slug . ':' . $listing_id,
			'item_title'    => sprintf( '%s (%s) — %s', $plan['name'], $cycle_display, $title ),
			'billing_cycle' => $is_yearly ? 'year' : 'month',
			'amount'        => round( max( 0.0, $price ), 2 ),
			'currency'      => $currency,
			/* translators: 1: listing name, 2: billing cycle */
			'description'   => sprintf( __( 'Listing plan for %1$s — %2$s Billing', 'tpd-tool' ), $title, $cycle_display ),
			'extra'         => array(
				'plan_name'  => $plan['name'],
				'listing_id' => $listing_id,
			),
		);
	}

	/**
	 * Fulfill a paid listing plan: set the tier and extend the expiry by the billing period.
	 * Renewing the same plan before it ends adds to the current end date.
	 *
	 * @return array { ok, message }
	 */
	public static function fulfill( $tx ) {
		list( $slug, $listing_id ) = self::parse_item_id( $tx->item_id );
		if ( ! $listing_id || 'supplier_listing' !== get_post_type( $listing_id ) || ! in_array( $slug, self::TIERS, true ) ) {
			return array( 'ok' => false, 'message' => __( 'Listing plan could not be applied.', 'tpd-tool' ) );
		}
		$is_yearly = ( 'year' === $tx->billing_cycle );
		$current   = TPD_Tool_Tiers::get_listing_tier( $listing_id );
		$cur_ts    = self::expires_ts( $listing_id );
		$base_ts   = ( $current === $slug && $cur_ts > time() ) ? $cur_ts : time();
		$expires   = gmdate( 'Y-m-d', strtotime( $is_yearly ? '+1 year' : '+1 month', $base_ts ) );

		self::set_plan( $listing_id, $slug, $expires, 'checkout', $is_yearly ? 'Year' : 'Month' );

		if ( class_exists( 'TPD_Tool_Settings' ) ) {
			self::log_subscription( (int) $tx->user_id, $listing_id, $slug, $is_yearly ? 'Year' : 'Month', (float) $tx->amount, $expires, ucfirst( (string) $tx->gateway ) );
		}

		return array(
			'ok'      => true,
			/* translators: 1: listing name, 2: plan name */
			'message' => sprintf( __( '%1$s is now on the %2$s!', 'tpd-tool' ), html_entity_decode( get_the_title( $listing_id ), ENT_QUOTES, 'UTF-8' ), self::plan_name( $slug ) ),
		);
	}

	/** Add a row to the Subscriptions list shown in Plans & Payments. */
	private static function log_subscription( $user_id, $listing_id, $slug, $billing, $amount, $expires, $gateway ) {
		$user     = get_userdata( $user_id );
		$payments = TPD_Tool_Settings::get_payment_settings();
		$symbol   = isset( $payments['currency_symbol'] ) ? $payments['currency_symbol'] : '$';
		$subs     = (array) get_option( TPD_Tool_Settings::OPT_SUBSCRIPTIONS, array() );
		array_unshift( $subs, array(
			'id'           => uniqid( 'sub_' ),
			'user_id'      => $user_id,
			'user_name'    => ( $user ? $user->display_name : 'User #' . $user_id ) . ' — ' . html_entity_decode( get_the_title( $listing_id ), ENT_QUOTES, 'UTF-8' ),
			'plan_slug'    => $slug,
			'plan_name'    => self::plan_name( $slug ),
			'billing_type' => $billing,
			'amount'       => $symbol . number_format( $amount, 2 ),
			'date'         => gmdate( 'Y-m-d' ),
			'expiry'       => $expires,
			'gateway'      => $amount > 0 ? $gateway : 'Free',
			'listing_id'   => $listing_id,
		) );
		update_option( TPD_Tool_Settings::OPT_SUBSCRIPTIONS, array_slice( $subs, 0, 100 ) );
	}

	/* ------------------------------------------------------------------ */
	/* Expiry                                                              */
	/* ------------------------------------------------------------------ */

	/** Move an expired listing back to Basic and tell its owner. Returns true if it expired. */
	public static function maybe_expire( $listing_id ) {
		$tier = self::stored_tier( $listing_id );
		$ts   = self::expires_ts( $listing_id );
		if ( 'basic' === $tier || ! $ts || time() <= $ts ) {
			return false;
		}
		$expired_on = self::expires( $listing_id );
		self::set_plan( $listing_id, 'basic' );

		$owner = get_userdata( self::owner_id( $listing_id ) );
		if ( $owner && $owner->user_email ) {
			$title   = html_entity_decode( get_the_title( $listing_id ), ENT_QUOTES, 'UTF-8' );
			/* translators: 1: listing name, 2: plan name */
			$subject = sprintf( __( 'Your %1$s listing plan (%2$s) has expired', 'tpd-tool' ), $title, self::plan_name( $tier ) );
			$message = sprintf(
				"Dear %s,\n\nThe %s plan for your listing \"%s\" expired on %s, and the listing has moved to the Basic plan.\n\nYou can renew it anytime from your Supplier Portal:\n%s\n\nThank you,\nTravel Partner Directory Team",
				$owner->display_name ? $owner->display_name : 'Partner',
				self::plan_name( $tier ),
				$title,
				gmdate( 'F j, Y', $ts ),
				home_url( '/supplier-dashboard/' )
			);
			wp_mail( $owner->user_email, $subject, $message, array( 'Content-Type: text/plain; charset=UTF-8' ) );
		}
		do_action( 'tpd_listing_plan_expired', $listing_id, $tier, $expired_on );
		return true;
	}

	/** Daily: expire listings past their date, remind owners 7 days before. */
	public static function cron_check_expirations() {
		$ids = get_posts( array(
			'post_type'      => 'supplier_listing',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'meta_query'     => array(
				array( 'key' => '_tpd_listing_expires', 'compare' => 'EXISTS' ),
				array( 'key' => '_tpd_listing_tier', 'value' => array( 'standard', 'premium' ), 'compare' => 'IN' ),
			),
		) );
		$now = time();
		foreach ( $ids as $listing_id ) {
			if ( self::maybe_expire( $listing_id ) ) {
				continue;
			}
			$ts      = self::expires_ts( $listing_id );
			$expires = self::expires( $listing_id );
			if ( ! $ts || ( $ts - $now ) > self::REMIND_DAYS * DAY_IN_SECONDS ) {
				continue;
			}
			if ( get_post_meta( $listing_id, '_tpd_listing_reminder_sent', true ) === $expires ) {
				continue;
			}
			update_post_meta( $listing_id, '_tpd_listing_reminder_sent', $expires );
			$owner = get_userdata( self::owner_id( $listing_id ) );
			if ( ! $owner || ! $owner->user_email ) {
				continue;
			}
			$tier      = self::stored_tier( $listing_id );
			$title     = html_entity_decode( get_the_title( $listing_id ), ENT_QUOTES, 'UTF-8' );
			$days_left = max( 1, (int) ceil( ( $ts - $now ) / DAY_IN_SECONDS ) );
			/* translators: 1: listing name, 2: number of days */
			$subject = sprintf( __( 'Your %1$s listing plan expires in %2$d days', 'tpd-tool' ), $title, $days_left );
			$message = sprintf(
				"Dear %s,\n\nThis is a friendly reminder that the %s plan for your listing \"%s\" expires in %d days (on %s). After that the listing moves to the Basic plan.\n\nTo keep your listing's features, renew it from your Supplier Portal:\n%s\n\nThank you,\nTravel Partner Directory Team",
				$owner->display_name ? $owner->display_name : 'Partner',
				self::plan_name( $tier ),
				$title,
				$days_left,
				gmdate( 'F j, Y', $ts ),
				home_url( '/supplier-dashboard/' )
			);
			wp_mail( $owner->user_email, $subject, $message, array( 'Content-Type: text/plain; charset=UTF-8' ) );
		}
	}

	/* ------------------------------------------------------------------ */
	/* One-time migration from user plans to listing plans                  */
	/* ------------------------------------------------------------------ */

	public static function maybe_migrate() {
		if ( get_option( self::MIGRATION_FLAG ) ) {
			return;
		}
		update_option( self::MIGRATION_FLAG, gmdate( 'c' ), false );
		self::migrate();
	}

	/**
	 * Copy each supplier-only user's paid plan (and expiry) to every listing they own,
	 * unless the listing already has a higher plan. Users who are also advisors keep their
	 * plan as an advisor plan and their listings are left alone.
	 *
	 * @return array List of [ user_id, listing_id, tier, expires ] that were changed.
	 */
	public static function migrate() {
		$changed = array();
		$users   = get_users( array(
			'role'   => 'supplier',
			'fields' => array( 'ID' ),
		) );
		foreach ( $users as $u ) {
			$uid = (int) $u->ID;
			if ( TPD_Tool_Roles::is_advisor( $uid ) || user_can( $uid, 'manage_options' ) ) {
				continue;
			}
			$tier = TPD_Tool_Tiers::get_user_tier( $uid );
			if ( 'basic' === $tier ) {
				continue;
			}
			$exp = (string) get_user_meta( $uid, 'plan_expires_at', true );
			if ( '' === $exp ) {
				$exp = (string) get_user_meta( $uid, 'tpd_plan_expiry_date', true );
			}
			$exp = self::clean_date( $exp );
			if ( $exp && strtotime( $exp . ' 23:59:59 UTC' ) < time() ) {
				continue;
			}
			foreach ( self::owned_listing_ids( $uid ) as $listing_id ) {
				$cur = self::stored_tier( $listing_id );
				if ( array_search( $cur, self::TIERS, true ) >= array_search( $tier, self::TIERS, true ) ) {
					continue;
				}
				$res       = self::set_plan( $listing_id, $tier, $exp ? $exp : null, 'migrated', 'Admin' );
				$changed[] = array( $uid, $listing_id, $res['tier'], $res['expires'] );
			}
		}
		return $changed;
	}
}

TPD_Tool_Listing_Plans::init();
