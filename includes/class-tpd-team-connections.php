<?php
/**
 * Listing Team Connections.
 *
 * A Supplier User has to be connected to a listing before a Listing Admin can pick them in the
 * Team Members dropdown, and before they get access to the listing (chats, meetings, My Partner
 * Listings). Two ways to connect:
 *  - Join request: the supplier searches a listing by name and asks to join; a Listing Admin
 *    approves or declines it in that listing's Team Members tab.
 *  - Email invite: a Listing Admin invites an email address. An existing supplier accepts it in
 *    their portal; someone without an account gets an email to register with that address first.
 *
 * Stored on the listing as post meta _tpd_team_connections: a list of
 *   { key, user_id (0 = invited email with no account yet), email, status (requested|invited|connected),
 *     via (request|invite), by (user who created it), created (GMT mysql) }
 *
 * @package TPD_Tool
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TPD_Tool_Team_Connections {

	const META                 = '_tpd_team_connections';
	const MAX_PENDING_REQUESTS = 10;
	const MAX_PENDING_INVITES  = 50;

	public static function init() {
		foreach ( array( 'search_listings', 'request_join', 'cancel_request', 'respond_invite', 'respond_request', 'invite', 'cancel_invite', 'disconnect' ) as $a ) {
			add_action( 'wp_ajax_tpd_team_' . $a, array( __CLASS__, 'ajax_' . $a ) );
		}
	}

	/* ------------------------------------------------------------------ */
	/* Data                                                                */
	/* ------------------------------------------------------------------ */

	public static function all( $listing_id ) {
		$list = get_post_meta( $listing_id, self::META, true );
		return is_array( $list ) ? array_values( $list ) : array();
	}

	private static function save( $listing_id, $list ) {
		update_post_meta( $listing_id, self::META, array_values( $list ) );
	}

	/** Index of the entry for this user (by user ID, or by email for invites sent before they had an account). */
	private static function index_for( $list, $user_id ) {
		$user  = get_userdata( $user_id );
		$email = $user ? strtolower( $user->user_email ) : '';
		foreach ( $list as $i => $e ) {
			if ( (int) $e['user_id'] === (int) $user_id ) {
				return $i;
			}
		}
		foreach ( $list as $i => $e ) {
			if ( 0 === (int) $e['user_id'] && $email && $email === $e['email'] ) {
				return $i;
			}
		}
		return -1;
	}

	public static function status_for( $listing_id, $user_id ) {
		$list = self::all( $listing_id );
		$i    = self::index_for( $list, $user_id );
		return $i >= 0 ? $list[ $i ]['status'] : '';
	}

	public static function is_connected( $listing_id, $user_id ) {
		return $user_id && 'connected' === self::status_for( $listing_id, $user_id );
	}

	/** Connected users, as WP_User objects, for the Team Members dropdown. */
	public static function connected_users( $listing_id ) {
		$out = array();
		foreach ( self::all( $listing_id ) as $e ) {
			if ( 'connected' === $e['status'] && $e['user_id'] ) {
				$u = get_userdata( (int) $e['user_id'] );
				if ( $u ) {
					$out[] = $u;
				}
			}
		}
		return $out;
	}

	public static function entries_with_status( $listing_id, $status ) {
		return array_values( array_filter( self::all( $listing_id ), function ( $e ) use ( $status ) {
			return $status === $e['status'];
		} ) );
	}

	/**
	 * Listings with a pending request from, or an invite to, this user.
	 *
	 * @return array of [ 'listing_id', 'title', 'status', 'created' ]
	 */
	public static function for_user( $user_id ) {
		$user = get_userdata( $user_id );
		if ( ! $user ) {
			return array();
		}
		$email = strtolower( $user->user_email );
		$ids   = get_posts( array(
			'post_type'      => 'supplier_listing',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'meta_query'     => array(
				'relation' => 'OR',
				array( 'key' => self::META, 'value' => '"user_id";i:' . (int) $user_id . ';', 'compare' => 'LIKE' ),
				array( 'key' => self::META, 'value' => '"' . $email . '"', 'compare' => 'LIKE' ),
			),
		) );
		$out = array();
		foreach ( $ids as $lid ) {
			$list = self::all( $lid );
			$i    = self::index_for( $list, $user_id );
			if ( $i < 0 ) {
				continue;
			}
			$out[] = array(
				'listing_id' => (int) $lid,
				'title'      => html_entity_decode( get_the_title( $lid ), ENT_QUOTES, 'UTF-8' ),
				'status'     => $list[ $i ]['status'],
				'created'    => $list[ $i ]['created'],
			);
		}
		return $out;
	}

	/**
	 * Listings a user works on without owning them: as a Listing Admin, or as a connected /
	 * linked Team Member. Pending requests and invites don't count.
	 *
	 * @return array of [ 'id', 'title', 'role' => 'admin'|'member', 'tier' ]
	 */
	public static function team_listings( $user_id ) {
		$user_id = (int) $user_id;
		if ( ! $user_id ) {
			return array();
		}
		$ids = get_posts( array(
			'post_type'      => 'supplier_listing',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'meta_query'     => array(
				'relation' => 'OR',
				array( 'key' => '_tpd_listing_admins', 'value' => 'i:' . $user_id . ';', 'compare' => 'LIKE' ),
				array( 'key' => self::META, 'value' => '"user_id";i:' . $user_id . ';', 'compare' => 'LIKE' ),
				array( 'key' => '_tpd_team_members', 'value' => '"user_id";i:' . $user_id . ';', 'compare' => 'LIKE' ),
			),
		) );
		$out = array();
		foreach ( $ids as $lid ) {
			if ( TPD_Tool_Listing_Plans::owner_id( $lid ) === $user_id ) {
				continue; // Owned listings are listed separately.
			}
			$admins = get_post_meta( $lid, '_tpd_listing_admins', true );
			$admins = is_array( $admins ) ? array_map( 'intval', $admins ) : array();
			if ( in_array( $user_id, $admins, true ) ) {
				$role = 'admin';
			} elseif ( TPD_Tool_Profile_Editor::can_user_access_listing( $lid, $user_id ) ) {
				$role = 'member';
			} else {
				continue; // LIKE false positive, or only a pending request / invite.
			}
			$out[] = array(
				'id'    => (int) $lid,
				'title' => html_entity_decode( get_the_title( $lid ), ENT_QUOTES, 'UTF-8' ),
				'role'  => $role,
				'tier'  => TPD_Tool_Tiers::get_listing_tier( $lid ),
			);
		}
		return $out;
	}

	/** Remove a user's connection (and any request/invite) from a listing. */
	public static function disconnect( $listing_id, $user_id ) {
		$list = self::all( $listing_id );
		$i    = self::index_for( $list, $user_id );
		if ( $i >= 0 ) {
			array_splice( $list, $i, 1 );
			self::save( $listing_id, $list );
		}
	}

	/* ------------------------------------------------------------------ */
	/* Helpers                                                             */
	/* ------------------------------------------------------------------ */

	private static function current_supplier() {
		check_ajax_referer( 'tpd_nonce', 'nonce' );
		$uid = get_current_user_id();
		if ( ! $uid || ! TPD_Tool_Roles::is_account_active( $uid ) ) {
			wp_send_json_error( array( 'message' => __( 'Please log in again.', 'tpd-tool' ) ) );
		}
		if ( ! TPD_Tool_Roles::is_supplier( $uid ) && ! TPD_Tool_Roles::is_admin( $uid ) ) {
			wp_send_json_error( array( 'message' => __( 'A Supplier Partner account is required.', 'tpd-tool' ) ) );
		}
		return $uid;
	}

	private static function listing_from_request() {
		$lid = isset( $_POST['listing_id'] ) ? absint( $_POST['listing_id'] ) : 0;
		if ( ! $lid || 'supplier_listing' !== get_post_type( $lid ) ) {
			wp_send_json_error( array( 'message' => __( 'Listing not found.', 'tpd-tool' ) ) );
		}
		return $lid;
	}

	private static function require_listing_admin( $lid, $uid ) {
		if ( ! TPD_Tool_Profile_Editor::is_user_listing_admin( $lid, $uid ) ) {
			wp_send_json_error( array( 'message' => __( 'Only a Listing Admin can do this.', 'tpd-tool' ) ) );
		}
	}

	/** Owner and Listing Admins of a listing (user IDs), for notifications. */
	private static function listing_admin_ids( $lid ) {
		$ids    = array( (int) get_post_meta( $lid, 'tpd_assigned_user', true ), (int) get_post_field( 'post_author', $lid ) );
		$admins = get_post_meta( $lid, '_tpd_listing_admins', true );
		if ( is_array( $admins ) ) {
			$ids = array_merge( $ids, array_map( 'intval', $admins ) );
		}
		return array_values( array_unique( array_filter( $ids, function ( $id ) {
			return $id > 0 && ! user_can( $id, 'manage_options' );
		} ) ) );
	}

	private static function mail( $to, $subject, $body ) {
		if ( $to ) {
			wp_mail( $to, $subject, $body . "\n\nThank you,\nTravel Partner Directory Team", array( 'Content-Type: text/plain; charset=UTF-8' ) );
		}
	}

	private static function title( $lid ) {
		return html_entity_decode( get_the_title( $lid ), ENT_QUOTES, 'UTF-8' );
	}

	private static function new_entry( $user_id, $email, $status, $via, $by ) {
		return array(
			'key'     => wp_generate_password( 12, false, false ),
			'user_id' => (int) $user_id,
			'email'   => strtolower( (string) $email ),
			'status'  => $status,
			'via'     => $via,
			'by'      => (int) $by,
			'created' => current_time( 'mysql', true ),
		);
	}

	/* ------------------------------------------------------------------ */
	/* Supplier side: find a listing, request to join, answer invites      */
	/* ------------------------------------------------------------------ */

	public static function ajax_search_listings() {
		$uid  = self::current_supplier();
		$term = isset( $_POST['term'] ) ? sanitize_text_field( wp_unslash( $_POST['term'] ) ) : '';
		if ( strlen( $term ) < 2 ) {
			wp_send_json_success( array( 'results' => array() ) );
		}
		$ids = get_posts( array(
			'post_type'      => 'supplier_listing',
			'post_status'    => 'publish',
			's'              => $term,
			'posts_per_page' => 10,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		) );
		$out = array();
		foreach ( $ids as $lid ) {
			$out[] = array(
				'id'       => (int) $lid,
				'title'    => self::title( $lid ),
				'location' => (string) ( get_post_meta( $lid, 'tpd_headquarters', true ) ?: 'Global' ),
				'state'    => TPD_Tool_Profile_Editor::is_user_listing_admin( $lid, $uid ) ? 'admin' : self::status_for( $lid, $uid ),
			);
		}
		wp_send_json_success( array( 'results' => $out ) );
	}

	public static function ajax_request_join() {
		$uid = self::current_supplier();
		$lid = self::listing_from_request();
		if ( 'publish' !== get_post_status( $lid ) ) {
			wp_send_json_error( array( 'message' => __( 'Listing not found.', 'tpd-tool' ) ) );
		}
		if ( TPD_Tool_Profile_Editor::is_user_listing_admin( $lid, $uid ) ) {
			wp_send_json_error( array( 'message' => __( 'You already manage this listing.', 'tpd-tool' ) ) );
		}
		$list = self::all( $lid );
		$i    = self::index_for( $list, $uid );
		if ( $i >= 0 ) {
			$msg = array(
				'connected' => __( 'You are already on this listing\'s team.', 'tpd-tool' ),
				'requested' => __( 'Your request is already waiting for approval.', 'tpd-tool' ),
				'invited'   => __( 'You have an invite for this listing. Accept it below.', 'tpd-tool' ),
			);
			wp_send_json_error( array( 'message' => $msg[ $list[ $i ]['status'] ] ?? __( 'Already connected.', 'tpd-tool' ) ) );
		}
		$pending = count( array_filter( self::for_user( $uid ), function ( $r ) {
			return 'requested' === $r['status'];
		} ) );
		if ( $pending >= self::MAX_PENDING_REQUESTS ) {
			wp_send_json_error( array( 'message' => __( 'You have too many requests waiting. Cancel one or wait for a reply.', 'tpd-tool' ) ) );
		}
		$user   = get_userdata( $uid );
		$list[] = self::new_entry( $uid, $user->user_email, 'requested', 'request', $uid );
		self::save( $lid, $list );

		$company = (string) get_user_meta( $uid, 'tpd_company_name', true );
		foreach ( self::listing_admin_ids( $lid ) as $aid ) {
			$a = get_userdata( $aid );
			if ( $a ) {
				self::mail(
					$a->user_email,
					/* translators: 1: person, 2: listing */
					sprintf( __( '%1$s asked to join the %2$s team', 'tpd-tool' ), $user->display_name, self::title( $lid ) ),
					sprintf(
						"Hi %s,\n\n%s (%s%s) asked to join the team for your listing \"%s\".\n\nApprove or decline the request in your Supplier Portal: My Partner Listings > Manage Content > Team Members.\n%s",
						$a->display_name,
						$user->display_name,
						$user->user_email,
						$company ? ', ' . $company : '',
						self::title( $lid ),
						home_url( '/supplier-dashboard/?listing_id=' . $lid )
					)
				);
			}
		}
		wp_send_json_success( array( 'message' => __( 'Request sent. The listing\'s admin will approve it.', 'tpd-tool' ), 'requests' => self::for_user( $uid ) ) );
	}

	public static function ajax_cancel_request() {
		$uid  = self::current_supplier();
		$lid  = self::listing_from_request();
		$list = self::all( $lid );
		$i    = self::index_for( $list, $uid );
		if ( $i < 0 || 'requested' !== $list[ $i ]['status'] ) {
			wp_send_json_error( array( 'message' => __( 'No request to cancel.', 'tpd-tool' ) ) );
		}
		array_splice( $list, $i, 1 );
		self::save( $lid, $list );
		wp_send_json_success( array( 'message' => __( 'Request cancelled.', 'tpd-tool' ), 'requests' => self::for_user( $uid ) ) );
	}

	public static function ajax_respond_invite() {
		$uid    = self::current_supplier();
		$lid    = self::listing_from_request();
		$accept = ! empty( $_POST['accept'] );
		$list   = self::all( $lid );
		$i      = self::index_for( $list, $uid );
		if ( $i < 0 || 'invited' !== $list[ $i ]['status'] ) {
			wp_send_json_error( array( 'message' => __( 'This invite is no longer available.', 'tpd-tool' ) ) );
		}
		$by = (int) $list[ $i ]['by'];
		if ( $accept ) {
			$list[ $i ]['status']  = 'connected';
			$list[ $i ]['user_id'] = $uid;
		} else {
			array_splice( $list, $i, 1 );
		}
		self::save( $lid, $list );

		$inviter = get_userdata( $by );
		$user    = get_userdata( $uid );
		if ( $inviter && $accept ) {
			self::mail(
				$inviter->user_email,
				/* translators: 1: person, 2: listing */
				sprintf( __( '%1$s joined the %2$s team', 'tpd-tool' ), $user->display_name, self::title( $lid ) ),
				sprintf( "Hi %s,\n\n%s accepted your invite and is now connected to \"%s\". You can add them as a Team Member in Manage Content > Team Members.\n%s", $inviter->display_name, $user->display_name, self::title( $lid ), home_url( '/supplier-dashboard/?listing_id=' . $lid ) )
			);
		}
		wp_send_json_success( array(
			'message'  => $accept ? __( 'You joined the team. The listing now appears in My Partner Listings.', 'tpd-tool' ) : __( 'Invite declined.', 'tpd-tool' ),
			'reload'   => $accept,
			'requests' => self::for_user( $uid ),
		) );
	}

	/* ------------------------------------------------------------------ */
	/* Listing Admin side: approve requests, invite by email, disconnect   */
	/* ------------------------------------------------------------------ */

	public static function ajax_respond_request() {
		$uid     = self::current_supplier();
		$lid     = self::listing_from_request();
		self::require_listing_admin( $lid, $uid );
		$who     = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
		$approve = ! empty( $_POST['approve'] );
		$list    = self::all( $lid );
		$i       = self::index_for( $list, $who );
		if ( ! $who || $i < 0 || 'requested' !== $list[ $i ]['status'] ) {
			wp_send_json_error( array( 'message' => __( 'This request is no longer available.', 'tpd-tool' ) ) );
		}
		if ( $approve ) {
			$list[ $i ]['status'] = 'connected';
		} else {
			array_splice( $list, $i, 1 );
		}
		self::save( $lid, $list );

		$req = get_userdata( $who );
		if ( $req ) {
			self::mail(
				$req->user_email,
				$approve
					/* translators: %s: listing */
					? sprintf( __( 'You joined the %s team', 'tpd-tool' ), self::title( $lid ) )
					/* translators: %s: listing */
					: sprintf( __( 'Your request to join %s', 'tpd-tool' ), self::title( $lid ) ),
				$approve
					? sprintf( "Hi %s,\n\nYour request to join \"%s\" was approved. The listing now appears in your Supplier Portal under My Partner Listings.\n%s", $req->display_name, self::title( $lid ), home_url( '/supplier-dashboard/' ) )
					: sprintf( "Hi %s,\n\nYour request to join \"%s\" was not approved. If you think this is a mistake, contact the listing's admin.", $req->display_name, self::title( $lid ) )
			);
		}
		wp_send_json_success( array( 'message' => $approve ? __( 'Request approved. You can now add them as a Team Member.', 'tpd-tool' ) : __( 'Request declined.', 'tpd-tool' ) ) );
	}

	public static function ajax_invite() {
		$uid   = self::current_supplier();
		$lid   = self::listing_from_request();
		self::require_listing_admin( $lid, $uid );
		$email = isset( $_POST['email'] ) ? strtolower( sanitize_email( wp_unslash( $_POST['email'] ) ) ) : '';
		if ( ! is_email( $email ) ) {
			wp_send_json_error( array( 'message' => __( 'Please enter a valid email address.', 'tpd-tool' ) ) );
		}
		$list = self::all( $lid );
		if ( count( self::entries_with_status( $lid, 'invited' ) ) >= self::MAX_PENDING_INVITES ) {
			wp_send_json_error( array( 'message' => __( 'Too many invites are waiting. Cancel some first.', 'tpd-tool' ) ) );
		}
		$me      = get_userdata( $uid );
		$invitee = get_user_by( 'email', $email );
		$title   = self::title( $lid );

		if ( $invitee ) {
			if ( ! TPD_Tool_Roles::is_supplier( $invitee->ID ) ) {
				wp_send_json_error( array( 'message' => __( 'That email belongs to an account that is not a Supplier Partner.', 'tpd-tool' ) ) );
			}
			if ( TPD_Tool_Profile_Editor::is_user_listing_admin( $lid, $invitee->ID ) ) {
				wp_send_json_error( array( 'message' => __( 'That person already manages this listing.', 'tpd-tool' ) ) );
			}
			$i = self::index_for( $list, $invitee->ID );
			if ( $i >= 0 ) {
				if ( 'requested' === $list[ $i ]['status'] ) {
					// They already asked to join: an invite from an admin counts as approval.
					$list[ $i ]['status'] = 'connected';
					self::save( $lid, $list );
					wp_send_json_success( array( 'message' => __( 'They had already asked to join, so they are now connected.', 'tpd-tool' ) ) );
				}
				wp_send_json_error( array( 'message' => 'connected' === $list[ $i ]['status'] ? __( 'Already connected to this listing.', 'tpd-tool' ) : __( 'An invite is already waiting for them.', 'tpd-tool' ) ) );
			}
			$list[] = self::new_entry( $invitee->ID, $email, 'invited', 'invite', $uid );
			self::save( $lid, $list );
			self::mail(
				$email,
				/* translators: 1: inviter, 2: listing */
				sprintf( __( '%1$s invited you to the %2$s team', 'tpd-tool' ), $me->display_name, $title ),
				sprintf( "Hi %s,\n\n%s invited you to join the team for \"%s\" on the Travel Partner Directory.\n\nLog in to your Supplier Portal to accept: My Partner Listings > Team invitations.\n%s", $invitee->display_name, $me->display_name, $title, home_url( '/supplier-dashboard/' ) )
			);
			wp_send_json_success( array( 'message' => __( 'Invite sent. They can accept it in their Supplier Portal.', 'tpd-tool' ) ) );
		}

		foreach ( $list as $e ) {
			if ( $e['email'] === $email ) {
				wp_send_json_error( array( 'message' => __( 'An invite is already waiting for that email.', 'tpd-tool' ) ) );
			}
		}
		$list[] = self::new_entry( 0, $email, 'invited', 'invite', $uid );
		self::save( $lid, $list );
		self::mail(
			$email,
			/* translators: 1: inviter, 2: listing */
			sprintf( __( '%1$s invited you to the %2$s team', 'tpd-tool' ), $me->display_name, $title ),
			sprintf( "Hello,\n\n%s invited you to join the team for \"%s\" on the Travel Partner Directory.\n\nCreate your free Supplier Partner account with this email address (%s), then accept the invite in your Supplier Portal under My Partner Listings:\n%s", $me->display_name, $title, $email, home_url( '/supplier-registration/' ) )
		);
		wp_send_json_success( array( 'message' => __( 'No account uses that email yet, so we emailed them a link to register. The invite waits for them.', 'tpd-tool' ) ) );
	}

	public static function ajax_cancel_invite() {
		$uid  = self::current_supplier();
		$lid  = self::listing_from_request();
		self::require_listing_admin( $lid, $uid );
		$key  = isset( $_POST['key'] ) ? sanitize_text_field( wp_unslash( $_POST['key'] ) ) : '';
		$list = self::all( $lid );
		foreach ( $list as $i => $e ) {
			if ( $e['key'] === $key && 'invited' === $e['status'] ) {
				array_splice( $list, $i, 1 );
				self::save( $lid, $list );
				wp_send_json_success( array( 'message' => __( 'Invite cancelled.', 'tpd-tool' ) ) );
			}
		}
		wp_send_json_error( array( 'message' => __( 'Invite not found.', 'tpd-tool' ) ) );
	}

	/** Listing Admin removes a connected person who isn't (or is no longer) a Team Member. */
	public static function ajax_disconnect() {
		$uid = self::current_supplier();
		$lid = self::listing_from_request();
		self::require_listing_admin( $lid, $uid );
		$who = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
		if ( ! $who || ! self::is_connected( $lid, $who ) ) {
			wp_send_json_error( array( 'message' => __( 'Not connected.', 'tpd-tool' ) ) );
		}
		self::disconnect( $lid, $who );
		wp_send_json_success( array( 'message' => __( 'Disconnected from this listing.', 'tpd-tool' ) ) );
	}
}

TPD_Tool_Team_Connections::init();
