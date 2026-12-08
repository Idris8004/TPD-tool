<?php
/**
 * Registration & Authentication Engine for TPD Tool
 * Handles multi-step Travel Advisor (Pro User) and Supplier registration workflows,
 * Smart Cross-Role Email Detection & Dual-Portal Account Activation (Same or Separate Credentials),
 * Enterprise Password Hashing (wp_hash_password / wp_check_password), Brute-Force Rate Limiting,
 * Strict Role-Isolated Login, and Paired CPT Creation (travel_advisor & supplier_listing).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TPD_Tool_Registration {

	const MAX_LOGIN_ATTEMPTS = 5;
	const LOCKOUT_SECONDS    = 900; // 15 minutes

	public static function init() {
		add_action( 'wp_ajax_tpd_register_advisor', array( __CLASS__, 'ajax_register_advisor' ) );
		add_action( 'wp_ajax_nopriv_tpd_register_advisor', array( __CLASS__, 'ajax_register_advisor' ) );

		add_action( 'wp_ajax_tpd_register_supplier', array( __CLASS__, 'ajax_register_supplier' ) );
		add_action( 'wp_ajax_nopriv_tpd_register_supplier', array( __CLASS__, 'ajax_register_supplier' ) );

		add_action( 'wp_ajax_tpd_check_registration_email', array( __CLASS__, 'ajax_check_registration_email' ) );
		add_action( 'wp_ajax_nopriv_tpd_check_registration_email', array( __CLASS__, 'ajax_check_registration_email' ) );

		add_action( 'wp_ajax_tpd_check_username', array( __CLASS__, 'ajax_check_username' ) );
		add_action( 'wp_ajax_nopriv_tpd_check_username', array( __CLASS__, 'ajax_check_username' ) );

		add_action( 'wp_ajax_tpd_check_profile_handle', array( __CLASS__, 'ajax_check_profile_handle' ) );
		add_action( 'wp_ajax_nopriv_tpd_check_profile_handle', array( __CLASS__, 'ajax_check_profile_handle' ) );

		add_action( 'wp_ajax_tpd_address_autocomplete', array( __CLASS__, 'ajax_address_autocomplete' ) );
		add_action( 'wp_ajax_nopriv_tpd_address_autocomplete', array( __CLASS__, 'ajax_address_autocomplete' ) );

		add_action( 'wp_ajax_tpd_address_resolve', array( __CLASS__, 'ajax_address_resolve' ) );
		add_action( 'wp_ajax_nopriv_tpd_address_resolve', array( __CLASS__, 'ajax_address_resolve' ) );

		add_action( 'wp_ajax_tpd_user_login', array( __CLASS__, 'ajax_user_login' ) );
		add_action( 'wp_ajax_nopriv_tpd_user_login', array( __CLASS__, 'ajax_user_login' ) );

		add_action( 'wp_ajax_tpd_forgot_password', array( __CLASS__, 'ajax_forgot_password' ) );
		add_action( 'wp_ajax_nopriv_tpd_forgot_password', array( __CLASS__, 'ajax_forgot_password' ) );

		add_shortcode( 'tpd_advisor_registration', array( __CLASS__, 'render_advisor_registration' ) );
		add_shortcode( 'tpd_supplier_registration', array( __CLASS__, 'render_supplier_registration' ) );
	}

	/**
	 * Helper: Check if a secondary portal username is already taken by another user
	 */
	public static function is_portal_username_taken( $username, $exclude_user_id = 0 ) {
		$existing = get_user_by( 'login', $username );
		if ( $existing && (int) $existing->ID !== (int) $exclude_user_id ) {
			return true;
		}

		$meta_users = get_users( array(
			'meta_query' => array(
				'relation' => 'OR',
				array(
					'key'   => 'tpd_advisor_username',
					'value' => $username,
				),
				array(
					'key'   => 'tpd_supplier_username',
					'value' => $username,
				),
			),
			'fields' => 'ID',
		) );

		foreach ( $meta_users as $uid ) {
			if ( (int) $uid !== (int) $exclude_user_id ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Helper: Verify a user's existing password (checks both WP primary hash and portal-specific hashes)
	 */
	public static function verify_existing_user_password( $user, $plain_password ) {
		if ( ! $user || '' === $plain_password ) {
			return false;
		}
		if ( wp_check_password( $plain_password, $user->user_pass, $user->ID ) ) {
			return true;
		}
		$adv_hash = get_user_meta( $user->ID, 'tpd_advisor_password_hash', true );
		if ( ! empty( $adv_hash ) && wp_check_password( $plain_password, $adv_hash, $user->ID ) ) {
			return true;
		}
		$supp_hash = get_user_meta( $user->ID, 'tpd_supplier_password_hash', true );
		if ( ! empty( $supp_hash ) && wp_check_password( $plain_password, $supp_hash, $user->ID ) ) {
			return true;
		}
		return false;
	}

	/**
	 * Log the new member in and return a tpd_nonce valid for that logged-in session.
	 *
	 * The nonce on the sign-up page was made for a logged-out visitor, so the checkout
	 * pop-up that follows registration would be refused with it. A nonce is tied to the
	 * login cookie, which the browser only sends on the NEXT request, so copy the new
	 * cookie into this request before creating the nonce.
	 */
	private static function log_in_with_fresh_nonce( $user_id ) {
		$capture = static function ( $logged_in_cookie ) {
			$_COOKIE[ LOGGED_IN_COOKIE ] = $logged_in_cookie;
		};
		add_action( 'set_logged_in_cookie', $capture );
		wp_set_auth_cookie( $user_id, true, is_ssl() );
		remove_action( 'set_logged_in_cookie', $capture );
		return wp_create_nonce( 'tpd_nonce' );
	}

	/**
	 * Validate Password Strength per Client Spec:
	 * At least 8 characters, 1 number, 1 uppercase, 1 lowercase.
	 */
	public static function validate_password_strength( $password ) {
		$pwd = (string) $password;
		if ( strlen( $pwd ) < 8 ) {
			return __( 'Password must be at least 8 characters long.', 'tpd-tool' );
		}
		if ( ! preg_match( '/[A-Z]/', $pwd ) || ! preg_match( '/[a-z]/', $pwd ) || ! preg_match( '/[0-9]/', $pwd ) ) {
			return __( 'Password must include at least 1 uppercase letter, 1 lowercase letter, and 1 number.', 'tpd-tool' );
		}
		return true;
	}

	/**
	 * Generate a stateless signed math CAPTCHA challenge for registration forms.
	 */
	public static function generate_captcha_challenge() {
		$a      = wp_rand( 2, 12 );
		$b      = wp_rand( 2, 12 );
		$sum    = $a + $b;
		$exp    = time() + 3600;
		$nonce  = wp_generate_password( 10, false, false );
		$sig    = hash_hmac( 'sha256', $sum . '|' . $exp . '|' . $nonce, wp_salt( 'nonce' ) );
		return array(
			'question' => sprintf( __( 'Human Verification: What is %1$d + %2$d?', 'tpd-tool' ), $a, $b ),
			'token'    => base64_encode( $exp . '|' . $nonce . '|' . $sig ),
		);
	}

	/**
	 * Verify stateless CAPTCHA token + answer (or Cloudflare Turnstile if configured).
	 */
	public static function verify_captcha_submission() {
		$cfg = class_exists( 'TPD_Tool_Settings' ) ? TPD_Tool_Settings::get_form_config() : array();
		if ( ! empty( $cfg['turnstile_site_key'] ) && ! empty( $cfg['turnstile_secret_key'] ) && isset( $_POST['cf-turnstile-response'] ) ) {
			$resp = wp_remote_post( 'https://challenges.cloudflare.com/turnstile/v0/siteverify', array(
				'timeout' => 8,
				'body'    => array(
					'secret'   => $cfg['turnstile_secret_key'],
					'response' => sanitize_text_field( wp_unslash( $_POST['cf-turnstile-response'] ) ),
				),
			) );
			if ( is_wp_error( $resp ) ) {
				return false;
			}
			$body = json_decode( wp_remote_retrieve_body( $resp ), true );
			return ! empty( $body['success'] );
		}

		$token  = isset( $_POST['tpd_captcha_token'] ) ? sanitize_text_field( wp_unslash( $_POST['tpd_captcha_token'] ) ) : '';
		$answer = isset( $_POST['tpd_captcha_answer'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['tpd_captcha_answer'] ) ) ) : '';
		if ( '' === $token || '' === $answer || ! is_numeric( $answer ) ) {
			return false;
		}
		$decoded = base64_decode( $token, true );
		if ( false === $decoded || substr_count( $decoded, '|' ) !== 2 ) {
			return false;
		}
		list( $exp, $nonce, $sig ) = explode( '|', $decoded, 3 );
		if ( (int) $exp < time() ) {
			return false;
		}
		$expected = hash_hmac( 'sha256', ( (int) $answer ) . '|' . $exp . '|' . $nonce, wp_salt( 'nonce' ) );
		return hash_equals( $expected, $sig );
	}

	/**
	 * Helper: Validate strict email format (___@___.__)
	 */
	public static function is_strict_email( $email ) {
		$email = trim( (string) $email );
		if ( '' === $email || ! is_email( $email ) ) {
			return false;
		}
		return (bool) preg_match( '/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/', $email );
	}

	/**
	 * Helper: Check if a Profile Handle is already claimed by another advisor
	 */
	public static function is_profile_handle_taken( $handle, $exclude_user_id = 0 ) {
		$handle_clean = sanitize_text_field( trim( (string) $handle ) );
		$slug         = sanitize_title( $handle_clean );
		if ( '' === $handle_clean || '' === $slug ) {
			return false;
		}

		$meta_users = get_users( array(
			'meta_query' => array(
				array(
					'key'     => 'tpd_profile_handle',
					'value'   => array( $handle_clean, $slug ),
					'compare' => 'IN',
				),
			),
			'fields' => 'ID',
		) );
		foreach ( $meta_users as $uid ) {
			if ( (int) $uid !== (int) $exclude_user_id ) {
				return true;
			}
		}

		$posts = get_posts( array(
			'post_type'      => 'travel_advisor',
			'post_status'    => array( 'publish', 'pending', 'draft', 'private' ),
			'name'           => $slug,
			'posts_per_page' => 5,
			'fields'         => 'ids',
		) );
		foreach ( $posts as $pid ) {
			$assigned = (int) get_post_meta( $pid, 'tpd_assigned_user', true ) ?: (int) get_post_field( 'post_author', $pid );
			if ( $assigned !== (int) $exclude_user_id ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * AJAX Handler: Instant Profile Handle Availability Check
	 */
	public static function ajax_check_profile_handle() {
		check_ajax_referer( 'tpd_nonce', 'nonce' );
		$raw_handle = isset( $_POST['profile_handle'] ) ? sanitize_text_field( wp_unslash( $_POST['profile_handle'] ) ) : '';
		$handle     = sanitize_user( $raw_handle );
		if ( '' === $handle || strlen( $handle ) < 3 || ! preg_match( '/^[a-zA-Z0-9._-]+$/', $raw_handle ) ) {
			wp_send_json_success( array(
				'available' => false,
				'message'   => __( 'Profile Handle must be at least 3 characters (letters, numbers, hyphens, underscores, or periods).', 'tpd-tool' ),
			) );
		}
		$exclude_uid = is_user_logged_in() ? get_current_user_id() : 0;
		$taken       = self::is_profile_handle_taken( $raw_handle, $exclude_uid );
		wp_send_json_success( array(
			'available' => ! $taken,
			'message'   => $taken
				? __( 'This Profile Handle is already taken. Please choose another.', 'tpd-tool' )
				: __( 'Profile Handle is available.', 'tpd-tool' ),
		) );
	}

	/**
	 * AJAX Handler: Free Zero-Key Address Autocomplete Proxy (ArcGIS World Geocoder + OpenStreetMap Nominatim Fallback)
	 */
	public static function ajax_address_autocomplete() {
		check_ajax_referer( 'tpd_nonce', 'nonce' );

		$query = isset( $_POST['q'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['q'] ) ) ) : '';
		if ( strlen( $query ) < 3 || strlen( $query ) > 160 ) {
			wp_send_json_success( array( 'suggestions' => array() ) );
		}

		$cache_key = 'tpd_addr_ac_' . md5( strtolower( $query ) );
		$cached    = get_transient( $cache_key );
		if ( is_array( $cached ) ) {
			wp_send_json_success( array( 'suggestions' => $cached ) );
		}

		$suggestions = array();

		// 1. Primary: ArcGIS World Geocoder suggest endpoint (fast, no API key required for suggestions)
		$arcgis_url = add_query_arg( array(
			'f'              => 'json',
			'maxSuggestions' => 6,
			'text'           => $query,
		), 'https://geocode.arcgis.com/arcgis/rest/services/World/GeocodeServer/suggest' );

		$res = wp_remote_get( $arcgis_url, array(
			'timeout' => 6,
			'headers' => array(
				'Accept'     => 'application/json',
				'User-Agent' => 'TravelPartnerDirectory/' . ( defined( 'TPD_TOOL_VERSION' ) ? TPD_TOOL_VERSION : '2.20' ),
			),
		) );

		if ( ! is_wp_error( $res ) && 200 === (int) wp_remote_retrieve_response_code( $res ) ) {
			$data = json_decode( wp_remote_retrieve_body( $res ), true );
			if ( ! empty( $data['suggestions'] ) && is_array( $data['suggestions'] ) ) {
				foreach ( $data['suggestions'] as $sg ) {
					if ( ! empty( $sg['text'] ) && ! empty( $sg['magicKey'] ) ) {
						$suggestions[] = array(
							'source'    => 'arcgis',
							'label'     => sanitize_text_field( $sg['text'] ),
							'magic_key' => sanitize_text_field( $sg['magicKey'] ),
						);
					}
				}
			}
		}

		// 2. Fallback: OpenStreetMap Nominatim (when ArcGIS returns none or errors)
		if ( empty( $suggestions ) ) {
			$nom_url = add_query_arg( array(
				'format'         => 'jsonv2',
				'addressdetails' => 1,
				'limit'          => 6,
				'q'              => $query,
			), 'https://nominatim.openstreetmap.org/search' );

			$nom_res = wp_remote_get( $nom_url, array(
				'timeout' => 6,
				'headers' => array(
					'Accept'          => 'application/json',
					'Accept-Language' => 'en',
					'User-Agent'      => 'TravelPartnerDirectory/' . ( defined( 'TPD_TOOL_VERSION' ) ? TPD_TOOL_VERSION : '2.20' ) . ' (' . home_url() . ')',
				),
			) );

			if ( ! is_wp_error( $nom_res ) && 200 === (int) wp_remote_retrieve_response_code( $nom_res ) ) {
				$nom_data = json_decode( wp_remote_retrieve_body( $nom_res ), true );
				if ( is_array( $nom_data ) ) {
					foreach ( $nom_data as $item ) {
						$addr   = isset( $item['address'] ) && is_array( $item['address'] ) ? $item['address'] : array();
						$hnum   = isset( $addr['house_number'] ) ? trim( (string) $addr['house_number'] ) : '';
						$road   = isset( $addr['road'] ) ? trim( (string) $addr['road'] ) : '';
						$street = trim( ( $hnum ? $hnum . ' ' : '' ) . $road );
						if ( '' === $street && ! empty( $item['name'] ) ) {
							$street = sanitize_text_field( $item['name'] );
						}
						$city    = $addr['city'] ?? ( $addr['town'] ?? ( $addr['village'] ?? ( $addr['county'] ?? '' ) ) );
						$state   = $addr['state'] ?? '';
						$country = $addr['country'] ?? '';
						$label   = isset( $item['display_name'] ) ? sanitize_text_field( $item['display_name'] ) : trim( implode( ', ', array_filter( array( $street, $city, $state, $country ) ) ) );

						if ( '' !== $label ) {
							$suggestions[] = array(
								'source'  => 'nominatim',
								'label'   => $label,
								'street'  => sanitize_text_field( $street ),
								'city'    => sanitize_text_field( $city ),
								'state'   => sanitize_text_field( $state ),
								'country' => sanitize_text_field( $country ),
							);
						}
					}
				}
			}
		}

		if ( ! empty( $suggestions ) ) {
			set_transient( $cache_key, $suggestions, 10 * MINUTE_IN_SECONDS );
		}

		wp_send_json_success( array( 'suggestions' => $suggestions ) );
	}

	/**
	 * AJAX Handler: Resolve selected ArcGIS autocomplete magicKey into structured Street, City, State, Country
	 */
	public static function ajax_address_resolve() {
		check_ajax_referer( 'tpd_nonce', 'nonce' );

		$magic_key = isset( $_POST['magic_key'] ) ? sanitize_text_field( wp_unslash( $_POST['magic_key'] ) ) : '';
		$text      = isset( $_POST['text'] ) ? sanitize_text_field( wp_unslash( $_POST['text'] ) ) : '';

		if ( '' === $magic_key && '' === $text ) {
			wp_send_json_error( array( 'message' => __( 'Missing address selection.', 'tpd-tool' ) ) );
		}

		$query_args = array(
			'f'            => 'json',
			'outFields'    => 'StAddr,City,Region,Country,CntryName',
			'maxLocations' => 1,
		);
		if ( '' !== $magic_key ) {
			$query_args['magicKey'] = $magic_key;
		} else {
			$query_args['SingleLine'] = $text;
		}

		$url = add_query_arg( $query_args, 'https://geocode.arcgis.com/arcgis/rest/services/World/GeocodeServer/findAddressCandidates' );
		$res = wp_remote_get( $url, array(
			'timeout' => 6,
			'headers' => array(
				'Accept'     => 'application/json',
				'User-Agent' => 'TravelPartnerDirectory/' . ( defined( 'TPD_TOOL_VERSION' ) ? TPD_TOOL_VERSION : '2.20' ),
			),
		) );

		if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
			wp_send_json_error( array( 'message' => __( 'Could not resolve address details.', 'tpd-tool' ) ) );
		}

		$data = json_decode( wp_remote_retrieve_body( $res ), true );
		$cand = ! empty( $data['candidates'][0] ) ? $data['candidates'][0] : array();
		$attr = isset( $cand['attributes'] ) && is_array( $cand['attributes'] ) ? $cand['attributes'] : array();

		$street  = ! empty( $attr['StAddr'] ) ? sanitize_text_field( $attr['StAddr'] ) : ( ! empty( $cand['address'] ) ? sanitize_text_field( $cand['address'] ) : $text );
		$city    = ! empty( $attr['City'] ) ? sanitize_text_field( $attr['City'] ) : '';
		$state   = ! empty( $attr['Region'] ) ? sanitize_text_field( $attr['Region'] ) : '';
		$country = ! empty( $attr['CntryName'] ) ? sanitize_text_field( $attr['CntryName'] ) : ( ! empty( $attr['Country'] ) ? sanitize_text_field( $attr['Country'] ) : '' );

		wp_send_json_success( array(
			'street'  => $street,
			'city'    => $city,
			'state'   => $state,
			'country' => $country,
		) );
	}

	/**
	 * AJAX Handler: Instant Username Availability Check
	 */
	public static function ajax_check_username() {
		check_ajax_referer( 'tpd_nonce', 'nonce' );
		$username = isset( $_POST['username'] ) ? sanitize_user( wp_unslash( $_POST['username'] ) ) : '';
		if ( '' === $username || strlen( $username ) < 3 ) {
			wp_send_json_success( array(
				'available' => false,
				'message'   => __( 'Username must be at least 3 characters.', 'tpd-tool' ),
			) );
		}
		$exclude_uid = is_user_logged_in() ? get_current_user_id() : 0;
		$taken       = self::is_portal_username_taken( $username, $exclude_uid );
		wp_send_json_success( array(
			'available' => ! $taken,
			'message'   => $taken
				? __( 'This username is already taken. Please choose another.', 'tpd-tool' )
				: __( 'Username is available.', 'tpd-tool' ),
		) );
	}

	/**
	 * AJAX Handler: Check Email on Step 1 of Registration for Same-Role vs Cross-Role Detection
	 */
	public static function ajax_check_registration_email() {
		check_ajax_referer( 'tpd_nonce', 'nonce' );

		$email       = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$target_role = isset( $_POST['target_role'] ) ? sanitize_key( wp_unslash( $_POST['target_role'] ) ) : 'travel_advisor';

		if ( ! self::is_strict_email( $email ) ) {
			wp_send_json_error( array( 'message' => __( 'Please enter a valid email address (example@domain.com).', 'tpd-tool' ) ) );
		}

		$user = get_user_by( 'email', $email );
		if ( ! $user ) {
			wp_send_json_success( array(
				'status' => 'available',
			) );
		}

		$is_adv  = TPD_Tool_Roles::is_advisor( $user->ID );
		$is_supp = TPD_Tool_Roles::is_supplier( $user->ID );

		// 1. Already registered in the SAME role
		if ( ( 'travel_advisor' === $target_role && $is_adv ) || ( 'supplier' === $target_role && $is_supp ) ) {
			$role_label = ( 'supplier' === $target_role ) ? __( 'Supplier Partner', 'tpd-tool' ) : __( 'Travel Advisor', 'tpd-tool' );
			$login_url  = ( 'supplier' === $target_role ) ? home_url( '/supplier-login/' ) : home_url( '/advisor-login/' );

			wp_send_json_success( array(
				'status'    => 'same_role_exists',
				'login_url' => $login_url,
				'message'   => sprintf(
					/* translators: %s: Role label */
					__( 'This email is already registered as a %s. Please log in to your dashboard instead.', 'tpd-tool' ),
					$role_label
				),
			) );
		}

		// 2. Registered in the OPPOSITE role — Offer Cross-Role Dual Portal Upgrade!
		$existing_role_label = $is_supp ? __( 'Supplier Partner', 'tpd-tool' ) : __( 'Travel Advisor', 'tpd-tool' );
		$target_role_label   = ( 'supplier' === $target_role ) ? __( 'Supplier Partner', 'tpd-tool' ) : __( 'Travel Advisor', 'tpd-tool' );
		$logged_in_same_user = ( is_user_logged_in() && (int) get_current_user_id() === (int) $user->ID );

		wp_send_json_success( array(
			'status'              => 'cross_role_available',
			'existing_role_label' => $existing_role_label,
			'target_role_label'   => $target_role_label,
			'existing_username'   => $logged_in_same_user ? $user->user_login : '',
			'first_name'          => $logged_in_same_user ? $user->first_name : '',
			'last_name'           => $logged_in_same_user ? $user->last_name : '',
			'phone'               => $logged_in_same_user ? get_user_meta( $user->ID, 'tpd_phone', true ) : '',
			'country'             => $logged_in_same_user ? ( get_user_meta( $user->ID, 'tpd_country', true ) ?: get_user_meta( $user->ID, 'tpd_country_of_residence', true ) ) : '',
			'logged_in_same_user' => $logged_in_same_user,
			'message'             => sprintf(
				/* translators: 1: Existing role, 2: Target role */
				__( 'Your email is already registered as a %1$s. Do you want to continue as a %2$s also? Complete the required information below to access both dashboards.', 'tpd-tool' ),
				$existing_role_label,
				$target_role_label
			),
		) );
	}

	/**
	 * AJAX Handler: Register Travel Advisor (Pro User)
	 * Supports New Account Creation AND Cross-Role Activation for existing Supplier Users.
	 */
	public static function ajax_register_advisor() {
		check_ajax_referer( 'tpd_nonce', 'nonce' );

		// 1. Sanitize Account & Personal Details
		$first_name          = isset( $_POST['first_name'] ) ? sanitize_text_field( wp_unslash( $_POST['first_name'] ) ) : '';
		$last_name           = isset( $_POST['last_name'] ) ? sanitize_text_field( wp_unslash( $_POST['last_name'] ) ) : '';
		$email               = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$username            = isset( $_POST['username'] ) ? sanitize_user( wp_unslash( $_POST['username'] ) ) : '';
		$password            = isset( $_POST['password'] ) ? (string) wp_unslash( $_POST['password'] ) : '';
		$confirm_password    = isset( $_POST['confirm_password'] ) ? (string) wp_unslash( $_POST['confirm_password'] ) : $password;
		$tier                = isset( $_POST['tier'] ) ? sanitize_key( wp_unslash( $_POST['tier'] ) ) : 'basic';
		$billing_cycle       = isset( $_POST['billing_cycle'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_cycle'] ) ) : 'Month';
		$payment_gateway     = isset( $_POST['payment_gateway'] ) ? sanitize_text_field( wp_unslash( $_POST['payment_gateway'] ) ) : 'Stripe';
		$confirm_cross_role  = ! empty( $_POST['confirm_cross_role'] );
		$credential_mode     = isset( $_POST['credential_mode'] ) ? sanitize_key( wp_unslash( $_POST['credential_mode'] ) ) : 'same';
		$existing_acct_pwd   = isset( $_POST['existing_account_password'] ) ? (string) wp_unslash( $_POST['existing_account_password'] ) : '';

		if ( empty( $first_name ) || empty( $last_name ) || empty( $email ) ) {
			wp_send_json_error( array( 'message' => __( 'First name, last name, and email address are required.', 'tpd-tool' ) ) );
		}

		if ( ! self::is_strict_email( $email ) ) {
			wp_send_json_error( array( 'message' => __( 'Please enter a valid email address (example@domain.com).', 'tpd-tool' ) ) );
		}

		$existing_user = get_user_by( 'email', $email );
		$is_cross_role = false;

		if ( $existing_user ) {
			// Check if already a Travel Advisor
			if ( TPD_Tool_Roles::is_advisor( $existing_user->ID ) ) {
				wp_send_json_error( array(
					'message'   => __( 'Your email is already registered as a Travel Advisor. Please log in to your Advisor Dashboard.', 'tpd-tool' ),
					'login_url' => home_url( '/advisor-login/' ),
				) );
			}

			// Existing Supplier signing up for Travel Advisor Portal
			if ( ! $confirm_cross_role ) {
				$is_owner = ( is_user_logged_in() && (int) get_current_user_id() === (int) $existing_user->ID );
				wp_send_json_error( array(
					'cross_role_prompt'   => true,
					'existing_role_label' => __( 'Supplier Partner', 'tpd-tool' ),
					'target_role_label'   => __( 'Travel Advisor', 'tpd-tool' ),
					'existing_username'   => $is_owner ? $existing_user->user_login : '',
					'message'             => __( 'Your email is already registered as a Supplier Partner. Confirm below to also register as a Travel Advisor and choose whether to use the same or separate login credentials.', 'tpd-tool' ),
				) );
			}

			$is_cross_role = true;
			$user_id       = $existing_user->ID;

			// Security Verification: Ensure caller owns the existing account
			$logged_in_as_owner = ( is_user_logged_in() && (int) get_current_user_id() === (int) $user_id );
			if ( ! $logged_in_as_owner ) {
				$pwd_to_verify = ! empty( $existing_acct_pwd ) ? $existing_acct_pwd : $password;
				if ( empty( $pwd_to_verify ) || ! self::verify_existing_user_password( $existing_user, $pwd_to_verify ) ) {
					wp_send_json_error( array(
						'message' => __( 'Security verification failed: Please enter your correct existing Supplier password to link and activate your Travel Advisor dashboard.', 'tpd-tool' ),
					) );
				}
			}

		// Handle Same vs Separate Credentials for Advisor Portal
			if ( 'separate' === $credential_mode ) {
				$pwd_check = self::validate_password_strength( $password );
				if ( true !== $pwd_check ) {
					wp_send_json_error( array( 'message' => $pwd_check ) );
				}
				if ( $password !== $confirm_password ) {
					wp_send_json_error( array( 'message' => __( 'Advisor Portal passwords do not match.', 'tpd-tool' ) ) );
				}
				if ( ! empty( $username ) && self::is_portal_username_taken( $username, $user_id ) ) {
					wp_send_json_error( array( 'message' => __( 'This Advisor username is already taken by another account. Please choose another.', 'tpd-tool' ) ) );
				}

				// Securely hash the separate Advisor password with wp_hash_password()
				update_user_meta( $user_id, 'tpd_advisor_password_hash', wp_hash_password( $password ) );
				if ( ! empty( $username ) ) {
					update_user_meta( $user_id, 'tpd_advisor_username', $username );
				}
			} else {
				// Use same username & password across both dashboards
				delete_user_meta( $user_id, 'tpd_advisor_password_hash' );
				if ( ! empty( $username ) && $username !== $existing_user->user_login && ! self::is_portal_username_taken( $username, $user_id ) ) {
					update_user_meta( $user_id, 'tpd_advisor_username', $username );
				}
			}

			// Grant Travel Advisor role while keeping existing Supplier role!
			$existing_user->add_role( 'travel_advisor' );
		} else {
			// Web form validations (CAPTCHA + Terms & Privacy)
			if ( ! empty( $_POST['tpd_form_submitted'] ) ) {
				if ( empty( $_POST['accept_terms'] ) ) {
					wp_send_json_error( array( 'message' => __( 'You must agree to the Terms & Conditions and Privacy Policy to continue.', 'tpd-tool' ) ) );
				}
				if ( ! self::verify_captcha_submission() ) {
					wp_send_json_error( array( 'message' => __( 'CAPTCHA verification failed. Please complete the human verification challenge.', 'tpd-tool' ) ) );
				}
			}

			// Brand-New User Registration
			if ( empty( $password ) ) {
				wp_send_json_error( array( 'message' => __( 'Password is required.', 'tpd-tool' ) ) );
			}
			$pwd_check = self::validate_password_strength( $password );
			if ( true !== $pwd_check ) {
				wp_send_json_error( array( 'message' => $pwd_check ) );
			}
			if ( $password !== $confirm_password ) {
				wp_send_json_error( array( 'message' => __( 'Passwords do not match. Please verify your password confirmation.', 'tpd-tool' ) ) );
			}

			if ( empty( $username ) ) {
				$username = sanitize_user( current( explode( '@', $email ) ) );
				if ( self::is_portal_username_taken( $username ) ) {
					$username .= '_' . wp_rand( 100, 999 );
				}
			} elseif ( self::is_portal_username_taken( $username ) ) {
				wp_send_json_error( array( 'message' => __( 'This username is already taken. Please choose another.', 'tpd-tool' ) ) );
			}

			// Create WordPress User (hashes password via wp_hash_password internally)
			$user_id = wp_create_user( $username, $password, $email );
			if ( is_wp_error( $user_id ) ) {
				wp_send_json_error( array( 'message' => $user_id->get_error_message() ) );
			}

			$display_name = trim( $first_name . ' ' . $last_name );
			wp_update_user( array(
				'ID'           => $user_id,
				'first_name'   => $first_name,
				'last_name'    => $last_name,
				'display_name' => $display_name ?: $username,
				'role'         => 'travel_advisor',
			) );
		}

		$display_name = trim( $first_name . ' ' . $last_name );

		// 2. Sanitize Agency & Credential Details
		$phone_code          = isset( $_POST['phone_country_code'] ) ? sanitize_text_field( wp_unslash( $_POST['phone_country_code'] ) ) : '';
		$raw_phone           = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
		$phone_digits        = preg_replace( '/\D+/', '', $raw_phone );
		$phone               = trim( ( $phone_code ? $phone_code . ' ' : '' ) . ( $phone_digits ?: $raw_phone ) );
		$profile_handle      = isset( $_POST['profile_handle'] ) ? sanitize_text_field( wp_unslash( $_POST['profile_handle'] ) ) : ( $username ?: $display_name );
		$country             = isset( $_POST['country'] ) ? sanitize_text_field( wp_unslash( $_POST['country'] ) ) : 'United States';
		$location            = isset( $_POST['location'] ) ? sanitize_text_field( wp_unslash( $_POST['location'] ) ) : $country;
		$advisor_city        = isset( $_POST['advisor_city'] ) ? sanitize_text_field( wp_unslash( $_POST['advisor_city'] ) ) : '';
		$advisor_state       = isset( $_POST['advisor_state'] ) ? sanitize_text_field( wp_unslash( $_POST['advisor_state'] ) ) : '';
		$agency_name         = isset( $_POST['agency_name'] ) ? sanitize_text_field( wp_unslash( $_POST['agency_name'] ) ) : '';
		$agency_address      = isset( $_POST['agency_address'] ) ? sanitize_text_field( wp_unslash( $_POST['agency_address'] ) ) : '';
		$agency_city         = isset( $_POST['agency_city'] ) ? sanitize_text_field( wp_unslash( $_POST['agency_city'] ) ) : '';
		$agency_state        = isset( $_POST['agency_state'] ) ? sanitize_text_field( wp_unslash( $_POST['agency_state'] ) ) : '';

		$business_structure  = isset( $_POST['business_structure'] ) ? sanitize_text_field( wp_unslash( $_POST['business_structure'] ) ) : '';
		$role_other          = isset( $_POST['role_other'] ) ? sanitize_text_field( wp_unslash( $_POST['role_other'] ) ) : '';
		if ( 'Other' === $business_structure && '' !== $role_other ) {
			$business_structure = $role_other;
		}

		$agency_structure       = isset( $_POST['agency_structure'] ) ? sanitize_text_field( wp_unslash( $_POST['agency_structure'] ) ) : '';
		$agency_structure_other = isset( $_POST['agency_structure_other'] ) ? sanitize_text_field( wp_unslash( $_POST['agency_structure_other'] ) ) : '';
		if ( 'Other' === $agency_structure && '' !== $agency_structure_other ) {
			$agency_structure = $agency_structure_other;
		}

		$years_experience    = isset( $_POST['years_experience'] ) ? sanitize_text_field( wp_unslash( $_POST['years_experience'] ) ) : '';
		$clients_per_year    = isset( $_POST['clients_per_year'] ) ? sanitize_text_field( wp_unslash( $_POST['clients_per_year'] ) ) : '';
		$agency_advisors_cnt = isset( $_POST['agency_advisors_count'] ) ? sanitize_text_field( wp_unslash( $_POST['agency_advisors_count'] ) ) : '';
		$sales_volume        = isset( $_POST['sales_volume'] ) ? sanitize_text_field( wp_unslash( $_POST['sales_volume'] ) ) : '';
		$agency_sales_volume = isset( $_POST['agency_sales_volume'] ) ? sanitize_text_field( wp_unslash( $_POST['agency_sales_volume'] ) ) : '';

		$has_consortia   = ! empty( $_POST['has_consortia'] ) ? 'yes' : 'no';
		$consortia       = isset( $_POST['consortia'] ) ? sanitize_text_field( wp_unslash( $_POST['consortia'] ) ) : '';
		$consortia_other = isset( $_POST['consortia_other'] ) ? sanitize_text_field( wp_unslash( $_POST['consortia_other'] ) ) : '';
		if ( 'Other' === $consortia && '' !== $consortia_other ) {
			$consortia = $consortia_other;
		}
		if ( isset( $_POST['has_consortia'] ) && 'no' === $has_consortia ) {
			$consortia = '';
		}

		$has_host          = ! empty( $_POST['has_host'] ) ? 'yes' : ( '' !== (string) ( $_POST['host_agency'] ?? '' ) ? 'yes' : 'no' );
		$host_agency       = isset( $_POST['host_agency'] ) ? sanitize_text_field( wp_unslash( $_POST['host_agency'] ) ) : '';
		$host_agency_other = isset( $_POST['host_agency_other'] ) ? sanitize_text_field( wp_unslash( $_POST['host_agency_other'] ) ) : '';
		if ( 'Other' === $host_agency && '' !== $host_agency_other ) {
			$host_agency = $host_agency_other;
		}
		if ( isset( $_POST['has_host'] ) && 'no' === $has_host ) {
			$host_agency = '';
		}

		$has_franchise   = ! empty( $_POST['has_franchise'] ) ? 'yes' : 'no';
		$franchise       = isset( $_POST['franchise'] ) ? sanitize_text_field( wp_unslash( $_POST['franchise'] ) ) : '';
		$franchise_other = isset( $_POST['franchise_other'] ) ? sanitize_text_field( wp_unslash( $_POST['franchise_other'] ) ) : '';
		if ( 'Other' === $franchise && '' !== $franchise_other ) {
			$franchise = $franchise_other;
		}
		if ( isset( $_POST['has_franchise'] ) && 'no' === $has_franchise ) {
			$franchise = '';
		}

		// Accreditations
		$clia_num = ! empty( $_POST['has_clia'] ) && isset( $_POST['clia_num'] ) ? sanitize_text_field( wp_unslash( $_POST['clia_num'] ) ) : ( isset( $_POST['clia_num'] ) ? sanitize_text_field( wp_unslash( $_POST['clia_num'] ) ) : '' );
		$iata_num = ! empty( $_POST['has_iata'] ) && isset( $_POST['iata_num'] ) ? sanitize_text_field( wp_unslash( $_POST['iata_num'] ) ) : ( isset( $_POST['iata_num'] ) ? sanitize_text_field( wp_unslash( $_POST['iata_num'] ) ) : '' );
		$arc_num  = ! empty( $_POST['has_arc'] )  && isset( $_POST['arc_num'] )  ? sanitize_text_field( wp_unslash( $_POST['arc_num'] ) )  : ( isset( $_POST['arc_num'] ) ? sanitize_text_field( wp_unslash( $_POST['arc_num'] ) ) : '' );
		$true_num = ! empty( $_POST['has_true'] ) && isset( $_POST['true_num'] ) ? sanitize_text_field( wp_unslash( $_POST['true_num'] ) ) : ( isset( $_POST['true_num'] ) ? sanitize_text_field( wp_unslash( $_POST['true_num'] ) ) : '' );

		// Enforce client spec required accreditation & agency fields on web registration submissions
		if ( ! empty( $_POST['tpd_form_submitted'] ) ) {
			if ( empty( $raw_phone ) || preg_match( '/[^0-9]/', $raw_phone ) ) {
				wp_send_json_error( array( 'message' => __( 'Phone number must contain numbers only (no letters or symbols).', 'tpd-tool' ) ) );
			}
			if ( self::is_profile_handle_taken( $profile_handle, $user_id ) ) {
				wp_send_json_error( array( 'message' => __( 'This Profile Handle is already taken. Please choose another.', 'tpd-tool' ) ) );
			}
			if ( empty( $raw_phone ) || empty( $profile_handle ) || empty( $location ) || empty( $agency_name ) || empty( $agency_address ) || empty( $business_structure ) || empty( $agency_structure ) || empty( $agency_advisors_cnt ) || empty( $sales_volume ) || empty( $agency_sales_volume ) ) {
				wp_send_json_error( array( 'message' => __( 'Please fill out all required (*) Personal, Location, and Agency fields.', 'tpd-tool' ) ) );
			}
			if ( empty( $clia_num ) && empty( $iata_num ) && empty( $arc_num ) && empty( $true_num ) ) {
				wp_send_json_error( array( 'message' => __( 'Please select at least one Industry Accreditation Type (CLIA, IATA, ARC, or TRUE) and enter its number.', 'tpd-tool' ) ) );
			}
		}

		// Save User Meta (100% synced for CSV export, Admin Hub, and Dashboard)
		update_user_meta( $user_id, 'tpd_account_status', 'active' );
		update_user_meta( $user_id, 'tpd_profile_handle', $profile_handle );
		update_user_meta( $user_id, 'tpd_country', $country );
		if ( $phone_code ) {
			update_user_meta( $user_id, 'tpd_phone_country_code', $phone_code );
		}
		if ( $phone ) {
			update_user_meta( $user_id, 'tpd_phone', $phone );
		}
		update_user_meta( $user_id, 'tpd_location', $location );
		if ( '' !== $advisor_city ) {
			update_user_meta( $user_id, 'tpd_advisor_city', $advisor_city );
		}
		if ( '' !== $advisor_state ) {
			update_user_meta( $user_id, 'tpd_advisor_state', $advisor_state );
		}
		update_user_meta( $user_id, 'tpd_agency_name', $agency_name );
		update_user_meta( $user_id, 'tpd_agency_address', $agency_address );
		if ( '' !== $agency_city ) {
			update_user_meta( $user_id, 'tpd_agency_city', $agency_city );
		}
		if ( '' !== $agency_state ) {
			update_user_meta( $user_id, 'tpd_agency_state', $agency_state );
		}
		update_user_meta( $user_id, 'tpd_business_structure', $business_structure );
		update_user_meta( $user_id, 'tpd_agency_structure', $agency_structure );
		update_user_meta( $user_id, 'tpd_years_experience', $years_experience );
		update_user_meta( $user_id, 'tpd_clients_per_year', $clients_per_year );
		update_user_meta( $user_id, 'tpd_agency_advisors_count', $agency_advisors_cnt );
		update_user_meta( $user_id, 'tpd_personal_sales_volume', $sales_volume );
		update_user_meta( $user_id, 'tpd_agency_sales_volume', $agency_sales_volume );
		update_user_meta( $user_id, 'tpd_has_consortia', $has_consortia );
		update_user_meta( $user_id, 'tpd_consortia', $consortia );
		update_user_meta( $user_id, 'tpd_has_host', $has_host );
		update_user_meta( $user_id, 'tpd_host_agency', $host_agency );
		update_user_meta( $user_id, 'tpd_has_franchise', $has_franchise );
		update_user_meta( $user_id, 'tpd_franchise', $franchise );
		update_user_meta( $user_id, 'tpd_clia_num', $clia_num );
		update_user_meta( $user_id, 'tpd_iata_num', $iata_num );
		update_user_meta( $user_id, 'tpd_arc_num', $arc_num );
		update_user_meta( $user_id, 'tpd_true_num', $true_num );
		if ( ! empty( $_POST['accept_terms'] ) ) {
			update_user_meta( $user_id, 'tpd_terms_accepted_at', current_time( 'mysql' ) );
		}

		// Determine if a paid plan was requested
		$is_yearly        = ( stripos( $billing_cycle, 'year' ) !== false || stripos( $billing_cycle, 'annual' ) !== false );
		$cycle_normalized = $is_yearly ? 'year' : 'month';
		$is_paid_plan     = false;

		if ( ! empty( $tier ) && 'basic' !== $tier && 'free' !== $tier ) {
			$plan_info = class_exists( 'TPD_Tool_Settings' ) ? TPD_Tool_Settings::get_plan( $tier ) : array();
			$m_price   = isset( $plan_info['monthly_price'] ) ? (float) $plan_info['monthly_price'] : 0.0;
			$y_price   = isset( $plan_info['yearly_price'] ) ? (float) $plan_info['yearly_price'] : ( isset( $plan_info['annual_price'] ) ? (float) $plan_info['annual_price'] : 0.0 );
			$price     = $is_yearly ? $y_price : $m_price;
			if ( $price > 0.0 ) {
				$is_paid_plan = true;
			}
		}

		// Security: All new accounts strictly initialize on the Free (basic) tier at registration time.
		// Paid tiers require verified checkout and are granted exclusively via TPD_Tool_Financial::fulfill_transaction().
		if ( $is_cross_role ) {
			// Adding a second portal must not touch the plan this member already holds (or its expiry).
			$final_tier = TPD_Tool_Tiers::get_user_tier( $user_id );
			if ( $tier === $final_tier ) {
				$is_paid_plan = false; // Already on the requested plan: nothing to pay.
			}
		} else {
			$final_tier = TPD_Tool_Tiers::set_user_tier( $user_id, 'basic' );
		}

		// 4. Create Paired CPT Record (travel_advisor)
		$post_id = wp_insert_post( array(
			'post_type'    => 'travel_advisor',
			'post_title'   => $display_name ?: $username,
			'post_name'    => sanitize_title( $profile_handle ?: $display_name ),
			'post_content' => '',
			'post_status'  => 'publish',
			'post_author'  => $user_id,
		) );

		if ( ! is_wp_error( $post_id ) ) {
			update_post_meta( $post_id, 'tpd_assigned_user', $user_id );
			update_post_meta( $post_id, 'tpd_profile_handle', $profile_handle );
			update_post_meta( $post_id, 'tpd_country', $country );
			update_post_meta( $post_id, 'tpd_agency_name', $agency_name );
			update_post_meta( $post_id, 'tpd_agency_address', $agency_address );
			if ( '' !== $advisor_city ) {
				update_post_meta( $post_id, 'tpd_advisor_city', $advisor_city );
			}
			if ( '' !== $advisor_state ) {
				update_post_meta( $post_id, 'tpd_advisor_state', $advisor_state );
			}
			if ( '' !== $agency_city ) {
				update_post_meta( $post_id, 'tpd_agency_city', $agency_city );
			}
			if ( '' !== $agency_state ) {
				update_post_meta( $post_id, 'tpd_agency_state', $agency_state );
			}
			update_post_meta( $post_id, 'tpd_business_structure', $business_structure );
			update_post_meta( $post_id, 'tpd_agency_structure', $agency_structure );
			update_post_meta( $post_id, 'tpd_years_experience', $years_experience );
			update_post_meta( $post_id, 'tpd_clients_per_year', $clients_per_year );
			update_post_meta( $post_id, 'tpd_agency_advisors_count', $agency_advisors_cnt );
			update_post_meta( $post_id, 'tpd_personal_sales_volume', $sales_volume );
			update_post_meta( $post_id, 'tpd_agency_sales_volume', $agency_sales_volume );
			update_post_meta( $post_id, 'tpd_has_consortia', $has_consortia );
			update_post_meta( $post_id, 'tpd_consortia', $consortia );
			update_post_meta( $post_id, 'tpd_has_host', $has_host );
			update_post_meta( $post_id, 'tpd_host_agency', $host_agency );
			update_post_meta( $post_id, 'tpd_has_franchise', $has_franchise );
			update_post_meta( $post_id, 'tpd_franchise', $franchise );
			update_post_meta( $post_id, 'tpd_phone', $phone );
			update_post_meta( $post_id, 'tpd_location', $location );
			update_post_meta( $post_id, 'tpd_user_tier', $final_tier );
			update_post_meta( $post_id, 'tpd_clia_number', $clia_num );
			update_post_meta( $post_id, 'tpd_iata_number', $iata_num );
			update_post_meta( $post_id, 'tpd_arc_number', $arc_num );
			update_post_meta( $post_id, 'tpd_true_number', $true_num );

			if ( class_exists( 'TPD_Tool_CPT' ) ) {
				TPD_Tool_CPT::save_dynamic_fields_submission( 'travel_advisor', $post_id, $user_id );
			}
		}

		// 5. Automatically Authenticate the User
		wp_set_current_user( $user_id );
		$fresh_nonce = self::log_in_with_fresh_nonce( $user_id );

		// 6. Send Welcome Email
		$subject = __( 'Welcome to Travel Partner Directory by TARC!', 'tpd-tool' );
		$message = sprintf(
			"Dear %s,\n\nWelcome to Travel Partner Directory! Your Travel Advisor account (%s) is now active.\n\nAccess your Advisor Dashboard here:\n%s\n\nThank you for partnering with TARC!\nTravel Partner Directory Team",
			$first_name,
			strtoupper( $final_tier ),
			home_url( '/advisor-dashboard/' )
		);
		wp_mail( $email, $subject, $message );

		if ( $is_paid_plan ) {
			wp_send_json_success( array(
				'message'          => __( 'Account created! Please confirm payment to activate your selected membership tier.', 'tpd-tool' ),
				'redirect_url'     => home_url( '/advisor-dashboard/' ),
				'requires_payment' => true,
				'nonce'            => $fresh_nonce,
				'payment_item'     => array(
					'item_type'     => 'plan',
					'item_id'       => $tier,
					'billing_cycle' => $cycle_normalized,
					'gateway'       => 'stripe',
				),
			) );
		} else {
			wp_send_json_success( array(
				'message'      => $is_cross_role
					? __( 'Dual-Portal Activated! Your Travel Advisor & Supplier dashboards are now both enabled. Opening Advisor Dashboard...', 'tpd-tool' )
					: __( 'Registration complete! Opening your Advisor Dashboard...', 'tpd-tool' ),
				'redirect_url' => home_url( '/advisor-dashboard/' ),
			) );
		}
	}

	/**
	 * AJAX Handler: Register Supplier Partner
	 * Supports New Account Creation AND Cross-Role Activation for existing Travel Advisor Users.
	 */
	public static function ajax_register_supplier() {
		check_ajax_referer( 'tpd_nonce', 'nonce' );

		$first_name         = isset( $_POST['first_name'] ) ? sanitize_text_field( wp_unslash( $_POST['first_name'] ) ) : ( isset( $_POST['rep_first_name'] ) ? sanitize_text_field( wp_unslash( $_POST['rep_first_name'] ) ) : '' );
		$last_name          = isset( $_POST['last_name'] ) ? sanitize_text_field( wp_unslash( $_POST['last_name'] ) ) : ( isset( $_POST['rep_last_name'] ) ? sanitize_text_field( wp_unslash( $_POST['rep_last_name'] ) ) : '' );
		$email              = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$username           = isset( $_POST['username'] ) ? sanitize_user( wp_unslash( $_POST['username'] ) ) : '';
		$phone_code         = isset( $_POST['phone_country_code'] ) ? sanitize_text_field( wp_unslash( $_POST['phone_country_code'] ) ) : '';
		$raw_phone          = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
		$phone              = trim( ( $phone_code ? $phone_code . ' ' : '' ) . $raw_phone );
		$position_title     = isset( $_POST['position_title'] ) ? sanitize_text_field( wp_unslash( $_POST['position_title'] ) ) : '';
		$company_name       = isset( $_POST['company_name'] ) ? sanitize_text_field( wp_unslash( $_POST['company_name'] ) ) : '';
		$country            = isset( $_POST['country'] ) ? sanitize_text_field( wp_unslash( $_POST['country'] ) ) : ( isset( $_POST['country_of_residence'] ) ? sanitize_text_field( wp_unslash( $_POST['country_of_residence'] ) ) : '' );
		$password           = isset( $_POST['password'] ) ? (string) wp_unslash( $_POST['password'] ) : '';
		$confirm_password   = isset( $_POST['confirm_password'] ) ? (string) wp_unslash( $_POST['confirm_password'] ) : $password;
		$tier               = isset( $_POST['tier'] ) ? sanitize_key( wp_unslash( $_POST['tier'] ) ) : 'basic';
		$billing_cycle      = isset( $_POST['billing_cycle'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_cycle'] ) ) : 'Month';
		$confirm_cross_role = ! empty( $_POST['confirm_cross_role'] );
		$credential_mode    = isset( $_POST['credential_mode'] ) ? sanitize_key( wp_unslash( $_POST['credential_mode'] ) ) : 'same';
		$existing_acct_pwd  = isset( $_POST['existing_account_password'] ) ? (string) wp_unslash( $_POST['existing_account_password'] ) : '';

		if ( empty( $first_name ) || empty( $last_name ) || empty( $email ) || empty( $raw_phone ) || empty( $country ) ) {
			wp_send_json_error( array( 'message' => __( 'Please fill in all required (*) fields: First Name, Last Name, Phone Number, Email Address, and Country of Residence.', 'tpd-tool' ) ) );
		}

		if ( ! self::is_strict_email( $email ) ) {
			wp_send_json_error( array( 'message' => __( 'Please enter a valid email address (example@domain.com).', 'tpd-tool' ) ) );
		}

		if ( ! empty( $_POST['tpd_form_submitted'] ) && preg_match( '/[^0-9]/', $raw_phone ) ) {
			wp_send_json_error( array( 'message' => __( 'Phone number must contain numbers only (no letters or symbols).', 'tpd-tool' ) ) );
		}

		$existing_user = get_user_by( 'email', $email );
		$is_cross_role = false;

		if ( $existing_user ) {
			// Check if already a Supplier
			if ( TPD_Tool_Roles::is_supplier( $existing_user->ID ) ) {
				wp_send_json_error( array(
					'message'   => __( 'Your email is already registered as a Supplier Partner. Please log in to your Supplier Dashboard.', 'tpd-tool' ),
					'login_url' => home_url( '/supplier-login/' ),
				) );
			}

			// Existing Travel Advisor signing up for Supplier Portal
			if ( ! $confirm_cross_role ) {
				$is_owner = ( is_user_logged_in() && (int) get_current_user_id() === (int) $existing_user->ID );
				wp_send_json_error( array(
					'cross_role_prompt'   => true,
					'existing_role_label' => __( 'Travel Advisor', 'tpd-tool' ),
					'target_role_label'   => __( 'Supplier Partner', 'tpd-tool' ),
					'existing_username'   => $is_owner ? $existing_user->user_login : '',
					'message'             => __( 'Your email is already registered as a Travel Advisor. Confirm below to also register as a Supplier Partner and choose whether to use the same or separate login credentials.', 'tpd-tool' ),
				) );
			}

			$is_cross_role = true;
			$user_id       = $existing_user->ID;

			// Security Verification: Ensure caller owns the existing account
			$logged_in_as_owner = ( is_user_logged_in() && (int) get_current_user_id() === (int) $user_id );
			if ( ! $logged_in_as_owner ) {
				$pwd_to_verify = ! empty( $existing_acct_pwd ) ? $existing_acct_pwd : $password;
				if ( empty( $pwd_to_verify ) || ! self::verify_existing_user_password( $existing_user, $pwd_to_verify ) ) {
					wp_send_json_error( array(
						'message' => __( 'Security verification failed: Please enter your correct existing Travel Advisor password to link and activate your Supplier Partner dashboard.', 'tpd-tool' ),
					) );
				}
			}

			// Handle Same vs Separate Credentials for Supplier Portal
			if ( 'separate' === $credential_mode ) {
				$pwd_check = self::validate_password_strength( $password );
				if ( true !== $pwd_check ) {
					wp_send_json_error( array( 'message' => $pwd_check ) );
				}
				if ( $password !== $confirm_password ) {
					wp_send_json_error( array( 'message' => __( 'Supplier Portal passwords do not match.', 'tpd-tool' ) ) );
				}
				if ( ! empty( $username ) && self::is_portal_username_taken( $username, $user_id ) ) {
					wp_send_json_error( array( 'message' => __( 'This Supplier username is already taken by another account. Please choose another.', 'tpd-tool' ) ) );
				}

				// Securely hash the separate Supplier password with wp_hash_password()
				update_user_meta( $user_id, 'tpd_supplier_password_hash', wp_hash_password( $password ) );
				if ( ! empty( $username ) ) {
					update_user_meta( $user_id, 'tpd_supplier_username', $username );
				}
			} else {
				// Use same username & password across both dashboards
				delete_user_meta( $user_id, 'tpd_supplier_password_hash' );
				if ( ! empty( $username ) && $username !== $existing_user->user_login && ! self::is_portal_username_taken( $username, $user_id ) ) {
					update_user_meta( $user_id, 'tpd_supplier_username', $username );
				}
			}

			// Grant Supplier role while keeping existing Travel Advisor role!
			$existing_user->add_role( 'supplier' );
		} else {
			if ( ! empty( $_POST['tpd_form_submitted'] ) ) {
				if ( empty( $_POST['accept_terms'] ) ) {
					wp_send_json_error( array( 'message' => __( 'You must agree to the Terms & Conditions and Privacy Policy to continue.', 'tpd-tool' ) ) );
				}
				if ( ! self::verify_captcha_submission() ) {
					wp_send_json_error( array( 'message' => __( 'CAPTCHA verification failed. Please complete the human verification challenge.', 'tpd-tool' ) ) );
				}
			}

			// Brand-New Supplier User Registration
			if ( empty( $password ) ) {
				wp_send_json_error( array( 'message' => __( 'Password is required.', 'tpd-tool' ) ) );
			}
			$pwd_check = self::validate_password_strength( $password );
			if ( true !== $pwd_check ) {
				wp_send_json_error( array( 'message' => $pwd_check ) );
			}
			if ( $password !== $confirm_password ) {
				wp_send_json_error( array( 'message' => __( 'Passwords do not match. Please check your password confirmation.', 'tpd-tool' ) ) );
			}

			if ( empty( $username ) ) {
				$username = sanitize_user( current( explode( '@', $email ) ) );
				if ( self::is_portal_username_taken( $username ) ) {
					$username .= '_' . wp_rand( 100, 999 );
				}
			} elseif ( self::is_portal_username_taken( $username ) ) {
				wp_send_json_error( array( 'message' => __( 'This username is already taken. Please choose another.', 'tpd-tool' ) ) );
			}

			$user_id = wp_create_user( $username, $password, $email );
			if ( is_wp_error( $user_id ) ) {
				wp_send_json_error( array( 'message' => $user_id->get_error_message() ) );
			}

			$display_name = trim( $first_name . ' ' . $last_name );
			wp_update_user( array(
				'ID'           => $user_id,
				'first_name'   => $first_name,
				'last_name'    => $last_name,
				'display_name' => $display_name ?: $username,
				'role'         => 'supplier',
			) );
		}

		$display_name = trim( $first_name . ' ' . $last_name );

		update_user_meta( $user_id, 'tpd_account_status', 'active' );
		if ( $phone_code ) {
			update_user_meta( $user_id, 'tpd_phone_country_code', $phone_code );
		}
		update_user_meta( $user_id, 'tpd_phone', $phone );
		if ( '' !== $position_title ) {
			update_user_meta( $user_id, 'tpd_position_title', $position_title );
		}
		if ( '' !== $company_name ) {
			update_user_meta( $user_id, 'tpd_company_name', $company_name );
		}
		update_user_meta( $user_id, 'tpd_country_of_residence', $country );
		if ( ! empty( $_POST['accept_terms'] ) ) {
			update_user_meta( $user_id, 'tpd_terms_accepted_at', current_time( 'mysql' ) );
		}

		// Suppliers register at user level automatically approved on Basic;
		// Standard/Premium listings are created & manually upgraded via TARC Team / Admin.
		if ( $is_cross_role ) {
			$final_tier = TPD_Tool_Tiers::get_user_tier( $user_id );
		} else {
			$final_tier = TPD_Tool_Tiers::set_user_tier( $user_id, 'basic' );
		}

		// Authenticate User
		wp_set_current_user( $user_id );
		$fresh_nonce = self::log_in_with_fresh_nonce( $user_id );

		wp_send_json_success( array(
			'message'      => $is_cross_role
				? __( 'Dual-Portal Activated! Your Supplier Partner & Travel Advisor dashboards are now both enabled. Opening Supplier Dashboard...', 'tpd-tool' )
				: __( 'Supplier account created! Opening your Supplier Dashboard where you can create or claim company listings...', 'tpd-tool' ),
			'user_id'      => (int) $user_id,
			'redirect_url' => home_url( '/supplier-dashboard/' ),
			'nonce'        => $fresh_nonce,
		) );
	}

	/**
	 * AJAX Handler: Dedicated Frontend Login (Advisor & Supplier)
	 * Enforces:
	 * - Brute-Force Rate Limiting (5 attempts / 15 mins)
	 * - Primary & Secondary Portal-Specific Username/Password Verification (wp_check_password)
	 * - Strict Role Isolation (Advisor Login requires travel_advisor; Supplier Login requires supplier)
	 * - Active Account Status Verification
	 */
	public static function ajax_user_login() {
		check_ajax_referer( 'tpd_nonce', 'nonce' );

		$login_input = isset( $_POST['username'] ) ? sanitize_text_field( wp_unslash( $_POST['username'] ) ) : '';
		$password    = isset( $_POST['password'] ) ? (string) wp_unslash( $_POST['password'] ) : '';
		$remember    = ! empty( $_POST['remember'] );
		$portal_type = isset( $_POST['portal_type'] ) ? sanitize_key( wp_unslash( $_POST['portal_type'] ) ) : 'unified';

		if ( empty( $login_input ) || empty( $password ) ) {
			wp_send_json_error( array( 'message' => __( 'Please enter both your username/email and password.', 'tpd-tool' ) ) );
		}

		// 1. Brute-Force Rate Limit Check
		$client_ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0.0.0.0';
		$rate_key     = 'tpd_login_lock_' . md5( $client_ip . '|' . strtolower( $login_input ) );
		$failed_count = (int) get_transient( $rate_key );

		if ( $failed_count >= self::MAX_LOGIN_ATTEMPTS ) {
			wp_send_json_error( array(
				'message' => __( 'Too many failed login attempts. For your security, please wait 15 minutes before trying again.', 'tpd-tool' ),
			) );
		}

		// 2. Resolve User by Email, WP Username, or Portal-Specific Alias (Unified Pro + Supplier)
		$user = null;
		if ( is_email( $login_input ) ) {
			$user = get_user_by( 'email', $login_input );
		}

		if ( ! $user ) {
			$user = get_user_by( 'login', $login_input );
		}

		if ( ! $user && 'admin' !== $portal_type ) {
			$matched_users = get_users( array(
				'meta_query' => array(
					'relation' => 'OR',
					array(
						'key'   => 'tpd_advisor_username',
						'value' => $login_input,
					),
					array(
						'key'   => 'tpd_supplier_username',
						'value' => $login_input,
					),
				),
				'number'     => 1,
			) );
			if ( ! empty( $matched_users ) ) {
				$user = $matched_users[0];
			}
		}

		if ( ! $user ) {
			set_transient( $rate_key, $failed_count + 1, self::LOCKOUT_SECONDS );
			wp_send_json_error( array( 'message' => __( 'Invalid username or password', 'tpd-tool' ) ) );
		}

		// 3. Verify Password using WordPress Cryptographic Hash Check (wp_check_password)
		if ( 'admin' === $portal_type ) {
			$password_valid = wp_check_password( $password, $user->user_pass, $user->ID );
		} else {
			$password_valid = self::verify_existing_user_password( $user, $password );
		}

		if ( ! $password_valid ) {
			set_transient( $rate_key, $failed_count + 1, self::LOCKOUT_SECONDS );
			wp_send_json_error( array( 'message' => __( 'Invalid username or password', 'tpd-tool' ) ) );
		}

		// 4. Verify Account Status (Active vs Suspended/Inactive)
		if ( ! TPD_Tool_Roles::is_account_active( $user->ID ) ) {
			wp_logout();
			wp_send_json_error( array(
				'message' => __( 'Your account is currently inactive or suspended. Please contact support.', 'tpd-tool' ),
			) );
		}

		// 5. Enforce Super Admin Segregation vs Unified Pro/Supplier Routing
		$is_admin = TPD_Tool_Roles::is_admin( $user->ID );
		$is_adv   = TPD_Tool_Roles::is_advisor( $user->ID );
		$is_supp  = TPD_Tool_Roles::is_supplier( $user->ID );

		if ( 'admin' === $portal_type ) {
			if ( ! $is_admin ) {
				wp_send_json_error( array(
					'message' => __( 'Access denied: Super Administrator privileges are required to log in here.', 'tpd-tool' ),
				) );
			}
		} elseif ( ! $is_adv && ! $is_supp ) {
			if ( $is_admin ) {
				wp_send_json_error( array(
					'message'      => __( 'Administrator accounts must sign in via the dedicated Super Admin Portal at /admin-login/.', 'tpd-tool' ),
					'redirect_url' => home_url( '/admin-login/' ),
				) );
			}
			wp_send_json_error( array(
				'message' => __( 'Access denied: A Travel Advisor or Supplier Partner account is required to sign in.', 'tpd-tool' ),
			) );
		}

		// 6. Clear Rate Limit & Establish Secure Authenticated Session
		delete_transient( $rate_key );
		wp_clear_auth_cookie();
		wp_set_current_user( $user->ID );
		wp_set_auth_cookie( $user->ID, $remember, is_ssl() );

		$requested_redirect = ! empty( $_POST['redirect_to'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['redirect_to'] ) ), '' ) : '';

		if ( 'admin' === $portal_type ) {
			$redirect_url = $requested_redirect ?: home_url( '/tpd-admin/' );
		} elseif ( ! empty( $requested_redirect ) ) {
			$redirect_url = $requested_redirect;
		} elseif ( $is_adv && $is_supp ) {
			$redirect_url = ( 'supplier' === $portal_type ) ? home_url( '/supplier-dashboard/' ) : home_url( '/advisor-dashboard/' );
		} elseif ( $is_supp && ! $is_adv ) {
			$redirect_url = home_url( '/supplier-dashboard/' );
		} elseif ( $is_adv ) {
			$redirect_url = home_url( '/advisor-dashboard/' );
		} else {
			$redirect_url = home_url( '/tpd-admin/' );
		}

		wp_send_json_success( array(
			'message'      => __( 'Login successful! Redirecting to your dashboard...', 'tpd-tool' ),
			'redirect_url' => $redirect_url,
		) );
	}

	/**
	 * AJAX Handler: Inline Forgot Password Request (Rate-limited, non-enumerating)
	 */
	public static function ajax_forgot_password() {
		check_ajax_referer( 'tpd_nonce', 'nonce' );

		$user_login = isset( $_POST['user_login'] ) ? sanitize_text_field( wp_unslash( $_POST['user_login'] ) ) : '';
		if ( empty( $user_login ) ) {
			wp_send_json_error( array( 'message' => __( 'Please enter your username or email address.', 'tpd-tool' ) ) );
		}

		$client_ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0.0.0.0';
		$rate_key  = 'tpd_pwd_reset_' . md5( $client_ip );
		$attempts  = (int) get_transient( $rate_key );
		if ( $attempts >= self::MAX_LOGIN_ATTEMPTS ) {
			wp_send_json_error( array( 'message' => __( 'Too many password reset requests. Please wait 15 minutes before trying again.', 'tpd-tool' ) ) );
		}
		set_transient( $rate_key, $attempts + 1, self::LOCKOUT_SECONDS );

		retrieve_password( $user_login );

		// Always return the same response so callers cannot enumerate valid usernames or email addresses.
		wp_send_json_success( array(
			'message' => __( 'If an account matches that username or email, a password reset link has been sent.', 'tpd-tool' ),
		) );
	}

	/**
	 * Shortcode: [tpd_advisor_registration]
	 */
	public static function render_advisor_registration() {
		ob_start();
		$template = TPD_TOOL_DIR . 'templates/registration/advisor-registration.php';
		if ( file_exists( $template ) ) {
			include $template;
		}
		return ob_get_clean();
	}

	/**
	 * Shortcode: [tpd_supplier_registration]
	 */
	public static function render_supplier_registration() {
		ob_start();
		$template = TPD_TOOL_DIR . 'templates/registration/supplier-registration.php';
		if ( file_exists( $template ) ) {
			include $template;
		}
		return ob_get_clean();
	}
}

TPD_Tool_Registration::init();
