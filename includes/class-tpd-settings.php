<?php
/**
 * Dynamic Platform Configuration, Membership Plans, Payments, Form Builder & Admin CRUD Engine
 * Makes all plans, registration fields, custom fields, payment gateways, and dashboard elements
 * 100% configurable by the Super Admin.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TPD_Tool_Settings {

	const OPT_PLANS         = 'tpd_membership_plans';
	const OPT_PAYMENTS      = 'tpd_payment_settings';
	const OPT_SUBSCRIPTIONS = 'tpd_plan_subscriptions';
	const OPT_FORM_CONFIG   = 'tpd_registration_form_config';
	const OPT_CUSTOM_FIELDS = 'tpd_custom_fields_config';
	const OPT_AD_BANNERS    = 'tpd_ad_banners_config';
	const OPT_FAQS          = 'tpd_platform_faqs';

	public static function init() {
		add_action( 'init', array( __CLASS__, 'ensure_defaults' ), 5 );
		add_action( 'init', array( __CLASS__, 'handle_csv_exports' ) );

		// Super Admin AJAX CRUD Handlers
		add_action( 'wp_ajax_tpd_admin_save_user', array( __CLASS__, 'ajax_admin_save_user' ) );
		add_action( 'wp_ajax_tpd_admin_get_user', array( __CLASS__, 'ajax_admin_get_user' ) );
		add_action( 'wp_ajax_tpd_admin_delete_user', array( __CLASS__, 'ajax_admin_delete_user' ) );
		add_action( 'wp_ajax_tpd_admin_toggle_user_status', array( __CLASS__, 'ajax_admin_toggle_user_status' ) );
		add_action( 'wp_ajax_tpd_admin_create_super_admin', array( __CLASS__, 'ajax_admin_create_super_admin' ) );
		add_action( 'wp_ajax_tpd_admin_update_admin_password', array( __CLASS__, 'ajax_admin_update_admin_password' ) );
		add_action( 'wp_ajax_tpd_admin_delete_super_admin', array( __CLASS__, 'ajax_admin_delete_super_admin' ) );

		// Plans & Payment AJAX Handlers
		add_action( 'wp_ajax_tpd_admin_save_plan', array( __CLASS__, 'ajax_admin_save_plan' ) );
		add_action( 'wp_ajax_tpd_admin_delete_plan', array( __CLASS__, 'ajax_admin_delete_plan' ) );
		add_action( 'wp_ajax_tpd_admin_save_payment_settings', array( __CLASS__, 'ajax_admin_save_payment_settings' ) );
		add_action( 'wp_ajax_tpd_admin_save_github_updater', array( 'TPD_Tool_Updater', 'ajax_save_github_updater_settings' ) );
		add_action( 'wp_ajax_tpd_admin_check_github_update', array( 'TPD_Tool_Updater', 'ajax_check_github_update_status' ) );

		// Form Config, Custom Fields, Ads & Content AJAX Handlers
		add_action( 'wp_ajax_tpd_admin_save_form_config', array( __CLASS__, 'ajax_admin_save_form_config' ) );
		add_action( 'wp_ajax_tpd_admin_save_custom_field', array( __CLASS__, 'ajax_admin_save_custom_field' ) );
		add_action( 'wp_ajax_tpd_admin_delete_custom_field', array( __CLASS__, 'ajax_admin_delete_custom_field' ) );
		add_action( 'wp_ajax_tpd_admin_save_ad_banners', array( __CLASS__, 'ajax_admin_save_ad_banners' ) );
		add_action( 'wp_ajax_tpd_admin_toggle_featured_listing', array( __CLASS__, 'ajax_admin_toggle_featured_listing' ) );
		add_action( 'wp_ajax_tpd_admin_quick_create_content', array( __CLASS__, 'ajax_admin_quick_create_content' ) );
		add_action( 'wp_ajax_tpd_admin_delete_post', array( __CLASS__, 'ajax_admin_delete_post' ) );

		// User Self-Service Actions (Upgrade Plan, Change Password, Delete Own Account / Profile)
		add_action( 'wp_ajax_tpd_user_upgrade_plan', array( __CLASS__, 'ajax_user_upgrade_plan' ) );
		add_action( 'wp_ajax_tpd_user_update_account_security', array( __CLASS__, 'ajax_user_update_account_security' ) );
		add_action( 'wp_ajax_tpd_update_user_password', array( __CLASS__, 'ajax_user_update_account_security' ) );
		add_action( 'wp_ajax_tpd_delete_own_account', array( __CLASS__, 'ajax_delete_own_account' ) );
		add_action( 'wp_ajax_tpd_user_delete_own_account', array( __CLASS__, 'ajax_delete_own_account' ) );
		add_action( 'wp_ajax_tpd_delete_own_profile', array( __CLASS__, 'ajax_delete_own_profile' ) );
	}

	/**
	 * Ensure Default Plans, Form Config, Payment Settings, Subscriptions & Ad Banners
	 */
	public static function ensure_defaults() {
		// 1. Default Membership Plans
		$plans = get_option( self::OPT_PLANS );
		$default_plans = array(
			'basic' => array(
				'slug'                  => 'basic',
				'name'                  => 'Basic Plan',
				'badge'                 => 'Free Access',
				'monthly_price'         => 0,
				'yearly_price'          => 0,
				'role'                  => 'all',
				'max_specialties'       => 5,
				'max_pdfs'              => 1,
				'featured'              => false,
				'spec_v2_pricing_25pct' => 1,
				'features_list'         => array(
					'Public Directory Profile (Up to 5 Travel Specialties)',
					'Verified Industry Accreditation Badges (CLIA, IATA, ARC, TRUE)',
					'TARC Interactive Advisor Dashboard & Resource Library',
					'Search Suppliers Directory & Saved Favorites',
					'Direct Chat & Messaging with Supplier Partners',
				),
			),
			'standard' => array(
				'slug'            => 'standard',
				'name'            => 'Standard Plan',
				'badge'           => 'Enhanced',
				'monthly_price'   => 9.99,
				'yearly_price'    => 89.88,
				'role'            => 'all',
				'max_specialties' => 5,
				'max_pdfs'        => 5,
				'featured'        => false,
				'features_list'   => array(
					'Everything in Basic Plan',
					'Client Reviews & Verified Star Rating Showcase',
					'Direct Client Trip Inquiries & Lead Management',
					'30-Day Comparative Profile & Inquiry Analytics',
					'Custom Profile Banner, Biography & Travel Highlights',
					'Up to 5 Active Current Promotions & Social Media Links',
					'Industry Conferences, Memberships & Up to 5 Resource PDFs',
				),
			),
			'premium' => array(
				'slug'            => 'premium',
				'name'            => 'Premium Plan',
				'badge'           => 'Recommended',
				'monthly_price'   => 19.99,
				'yearly_price'    => 179.88,
				'role'            => 'all',
				'max_specialties' => 10,
				'max_pdfs'        => 20,
				'featured'        => true,
				'features_list'   => array(
					'Everything in Standard Plan',
					'Up to 10 Travel Specialties & Multi-Photo Showcase Albums',
					'Priority Top-Tier Placement in Advisor Directory',
					'Up to 10 Active Current Promotions & 10 Group Trip Pages',
					'Unlimited Travel Journals & Portfolio Showcases',
					'Up to 20 Resource PDFs & Shareable Social Media Packs',
					'Featured Partner & Travel Adjectives Highlighting',
				),
			),
		);
		if ( empty( $plans ) || ! is_array( $plans ) ) {
			$plans = $default_plans;
			update_option( self::OPT_PLANS, $plans );
		} elseif ( empty( $plans['basic']['spec_v2_pricing_25pct'] ) ) {
			// Upgrade unmodified seeded defaults to 25% off annual pricing ($7.49/mo & $14.99/mo) and expanded inclusions.
			if ( isset( $plans['standard'] ) && abs( (float) ( $plans['standard']['yearly_price'] ?? 0 ) - 99.00 ) < 0.01 ) {
				$plans['standard']['yearly_price'] = 89.88;
			}
			if ( isset( $plans['premium'] ) && abs( (float) ( $plans['premium']['yearly_price'] ?? 0 ) - 179.00 ) < 0.01 ) {
				$plans['premium']['yearly_price'] = 179.88;
			}
			foreach ( array( 'basic', 'standard', 'premium' ) as $pslug ) {
				if ( isset( $plans[ $pslug ] ) && count( (array) ( $plans[ $pslug ]['features_list'] ?? array() ) ) <= 4 ) {
					$plans[ $pslug ]['features_list'] = $default_plans[ $pslug ]['features_list'];
				}
			}
			$plans['basic']['spec_v2_pricing_25pct'] = 1;
			update_option( self::OPT_PLANS, $plans );
		}

		// 2. Default Payment Settings
		$payments = get_option( self::OPT_PAYMENTS );
		if ( empty( $payments ) || ! is_array( $payments ) ) {
			$payments = array(
				'mode'                   => 'test',
				'currency'               => 'USD',
				'currency_symbol'        => '$',
				'stripe_enabled'         => 1,
				'stripe_publishable_key' => '',
				'stripe_secret_key'      => '',
				'paypal_enabled'         => 0, // Off until PayPal keys and a Webhook ID are entered.
				'paypal_client_id'       => '',
				'paypal_secret'          => '',
				'offline_enabled'        => 1,
			);
			update_option( self::OPT_PAYMENTS, $payments );
		}

		// 3. Default Form Configuration (Advisor & Supplier)
		$form_cfg = get_option( self::OPT_FORM_CONFIG );
		if ( empty( $form_cfg ) || ! is_array( $form_cfg ) || empty( $form_cfg['spec_v2_aligned'] ) ) {
			$existing_cfg = is_array( $form_cfg ) ? $form_cfg : array();
			$form_cfg = array_merge(
				array(
					'advisor_steps'         => 3,
					'supplier_steps'        => 2,
					'advisor_title'         => 'Join as a Verified Travel Advisor',
					'advisor_subtitle'      => 'Get discovered by high-intent travelers, connect directly with supplier BDMs, and grow your high-yield bookings.',
					'supplier_title'        => 'Create Your Supplier Partner Account',
					'supplier_subtitle'     => 'Register as a supplier representative to manage company listings, connect with advisors in the Virtual Office, and share trade resources.',
					'require_accreditation' => 0,
					'terms_url'             => home_url( '/terms-and-conditions/' ),
					'privacy_url'           => home_url( '/privacy-policy/' ),
					'how_to_guide_pdf_url'  => '',
					'google_places_api_key' => '',
					'turnstile_site_key'    => '',
					'turnstile_secret_key'  => '',
					'advisor_roles'         => array(
						'Agency Owner',
						'Travel Advisor - Independent Contractor',
						'Travel Advisor - Employee',
						'Agency Manager/Leader',
						'Other',
					),
					'agency_structures'     => array(
						'Independent Agency (no host)',
						'Host Agency',
						'Agency Under a Host',
						'Franchise',
						'Other',
					),
					'personal_sales_options' => array(
						'$0-$250,000',
						'$250,000-$500,000',
						'$500,000-$750,000',
						'$750,000-$1M',
						'$1M-$1.5M',
						'$1.5M-$2M',
						'$2M-$5M',
						'$5M-$10M',
						'$10M+',
					),
					'agency_sales_options'  => array(
						'$0-$250,000',
						'$250,000-$500,000',
						'$500,000-$1M',
						'$1M-$3M',
						'$3M-$5M',
						'$5M-$10M',
						'$10M-$15M',
						'$15M-$20M',
						'$20M+',
					),
					'countries'             => array(
						'United States',
						'Canada',
						'United Kingdom',
						'Australia',
						'New Zealand',
						'Germany',
						'France',
						'Italy',
						'Spain',
						'Switzerland',
						'Mexico',
						'United Arab Emirates',
						'Singapore',
						'Other',
					),
				),
				$existing_cfg
			);
			$form_cfg['consortia_options']   = self::get_default_consortia_options();
			$form_cfg['host_agency_options'] = self::get_default_host_agency_options();
			$form_cfg['franchise_options']   = self::get_default_franchise_options();
			$form_cfg['spec_v2_aligned']     = 1;
			update_option( self::OPT_FORM_CONFIG, $form_cfg );
		}

		// 3b. One-time update of the Host Agency and Franchise lists (Dec 2026). A list still on the old
		// shared default is replaced; a list an admin has already edited is left alone.
		if ( is_array( $form_cfg ) && empty( $form_cfg['host_franchise_lists_2026_12'] ) ) {
			$old_default = 'b4e13a66424c75c39562c5e7ba5ebad0';
			foreach ( array( 'host_agency_options' => self::get_default_host_agency_options(), 'franchise_options' => self::get_default_franchise_options() ) as $key => $list ) {
				if ( empty( $form_cfg[ $key ] ) || md5( serialize( array_values( (array) $form_cfg[ $key ] ) ) ) === $old_default ) {
					$form_cfg[ $key ] = $list;
				}
			}
			$form_cfg['host_franchise_lists_2026_12'] = 1;
			update_option( self::OPT_FORM_CONFIG, $form_cfg );
		}

		// 4. Default Ad Banners & Welcome Hero Config (4x Left Sidebar Ads + 4x Bottom Strip Ads)
		$ads = get_option( self::OPT_AD_BANNERS );
		if ( empty( $ads ) || ! is_array( $ads ) || ! isset( $ads['left_ad_1_title'] ) ) {
			$ads = array(
				'welcome_title'      => 'Find the right suppliers. Get the answers you need. Help your clients travel better.',
				'welcome_quote'      => 'Same clients. Bigger possibilities.',
				'welcome_bg'         => 'https://images.unsplash.com/photo-1516483638261-f4dbaf036963?w=1600&auto=format&fit=crop&q=80',

				// 4x Left Sidebar Square Ads
				'left_ad_1_tag'      => 'SPONSORED',
				'left_ad_1_title'    => 'Earn 18% Commission on 2026 Danube Charters',
				'left_ad_1_subtitle' => 'Exclusive trade incentive for certified advisors',
				'left_ad_1_image'    => 'https://images.unsplash.com/photo-1548574505-5e239809ee19?w=300&auto=format&fit=crop&q=80',
				'left_ad_1_link_text'=> 'View Cruise Details',
				'left_ad_1_link_url' => '#tpd-view-suppliers',

				'left_ad_2_tag'      => 'FEATURED',
				'left_ad_2_title'    => 'Preferred Luxury All-Inclusive Perks',
				'left_ad_2_subtitle' => '$150 resort credits & VIP airport transfers',
				'left_ad_2_image'    => 'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=300&auto=format&fit=crop&q=80',
				'left_ad_2_link_text'=> 'Access Partner Portal',
				'left_ad_2_link_url' => '#tpd-view-suppliers',

				'left_ad_3_tag'      => 'PARTNER SPOTLIGHT',
				'left_ad_3_title'    => '2026 Polar Expedition Fam Trips',
				'left_ad_3_subtitle' => 'Applications open for top-producing advisors',
				'left_ad_3_image'    => 'https://images.unsplash.com/photo-1517411032315-54ef2cb783bb?w=300&auto=format&fit=crop&q=80',
				'left_ad_3_link_text'=> 'Apply for Fam Trip',
				'left_ad_3_link_url' => '#tpd-view-suppliers',

				'left_ad_4_tag'      => 'EXCLUSIVE',
				'left_ad_4_title'    => 'Private European Villa Collections',
				'left_ad_4_subtitle' => 'Guaranteed 15% net commission & concierge',
				'left_ad_4_image'    => 'https://images.unsplash.com/photo-1512917774080-9991f1c4c750?w=300&auto=format&fit=crop&q=80',
				'left_ad_4_link_text'=> 'Explore Inventory',
				'left_ad_4_link_url' => '#tpd-view-suppliers',

				// 4x Bottom Strip Square Ads
				'bottom_ad_1_tag'      => 'CRUISE PARTNER',
				'bottom_ad_1_title'    => 'Luxury Yacht Charters 2026',
				'bottom_ad_1_subtitle' => 'Bonus commission on Mediterranean bookings',
				'bottom_ad_1_image'    => 'https://images.unsplash.com/photo-1544551763-46a013bb70d5?w=300&auto=format&fit=crop&q=80',
				'bottom_ad_1_link_text'=> 'View Fleet',
				'bottom_ad_1_link_url' => '#tpd-view-suppliers',

				'bottom_ad_2_tag'      => 'TOUR OPERATOR',
				'bottom_ad_2_title'    => 'Bespoke African Safaris',
				'bottom_ad_2_subtitle' => 'Full group protection & dedicated DMC team',
				'bottom_ad_2_image'    => 'https://images.unsplash.com/photo-1516426122078-c23e76319801?w=300&auto=format&fit=crop&q=80',
				'bottom_ad_2_link_text'=> 'Download Itineraries',
				'bottom_ad_2_link_url' => '#tpd-view-suppliers',

				'bottom_ad_3_tag'      => 'TRAIN & RAIL',
				'bottom_ad_3_title'    => 'Scenic Alpine Rail Journeys',
				'bottom_ad_3_subtitle' => 'Instant booking confirmation for advisors',
				'bottom_ad_3_image'    => 'https://images.unsplash.com/photo-1515238152791-8216bfdf89a7?w=300&auto=format&fit=crop&q=80',
				'bottom_ad_3_link_text'=> 'View Rail Routes',
				'bottom_ad_3_link_url' => '#tpd-view-suppliers',

				'bottom_ad_4_tag'      => 'RESORT COLLECTION',
				'bottom_ad_4_title'    => 'Boutique Island Hideaways',
				'bottom_ad_4_subtitle' => 'Upgraded amenities & late checkout for clients',
				'bottom_ad_4_image'    => 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=300&auto=format&fit=crop&q=80',
				'bottom_ad_4_link_text'=> 'Explore Properties',
				'bottom_ad_4_link_url' => '#tpd-view-suppliers',
			);
			update_option( self::OPT_AD_BANNERS, $ads );
		}

		// 5. Default Subscription Ledger History
		$subs = get_option( self::OPT_SUBSCRIPTIONS );
		if ( false === $subs ) {
			$subs = array();
			// Start empty. Real entries are added by record_subscription() when someone actually pays.
			// (This used to invent "Stripe" entries for existing users that never paid - T11.)
			update_option( self::OPT_SUBSCRIPTIONS, $subs );
		}

		// 6. Default Platform FAQs
		$faqs = get_option( self::OPT_FAQS );
		if ( empty( $faqs ) || ! is_array( $faqs ) ) {
			$faqs = array(
				array(
					'q' => 'How do I connect directly with a Supplier BDM?',
					'a' => 'Navigate to Search Suppliers or your Dashboard Featured Suppliers and click "Chat Now" to message online trade representatives in real time.',
				),
				array(
					'q' => 'How do I update my profile photo, agency logo, and custom fields?',
					'a' => 'Open Tab 2 (My Profile Listing / My Partner Listings) in your dashboard. All changes immediately sync with your public directory profile.',
				),
				array(
					'q' => 'How can I upgrade or change my membership plan?',
					'a' => 'Go to the Settings tab in your dashboard and select your preferred plan under Membership & Billing.',
				),
			);
			update_option( self::OPT_FAQS, $faqs );
		}
	}

	/**
	 * Get Membership Plans
	 */
	public static function get_plans( $role = 'all' ) {
		self::ensure_defaults();
		$plans = get_option( self::OPT_PLANS, array() );
		if ( 'all' === $role ) {
			return $plans;
		}
		$filtered = array();
		foreach ( $plans as $slug => $plan ) {
			$plan_role = isset( $plan['role'] ) ? $plan['role'] : 'all';
			if ( 'all' === $plan_role || $role === $plan_role ) {
				$filtered[ $slug ] = $plan;
			}
		}
		return $filtered;
	}

	/**
	 * Get Single Plan Info
	 */
	public static function get_plan( $slug ) {
		$plans = self::get_plans();
		if ( isset( $plans[ $slug ] ) ) {
			return $plans[ $slug ];
		}
		return isset( $plans['basic'] ) ? $plans['basic'] : array(
			'slug'          => $slug,
			'name'          => ucfirst( $slug ) . ' Plan',
			'monthly_price' => 0,
			'yearly_price'  => 0,
		);
	}

	/**
	 * Record a Plan Subscription / Upgrade Transaction
	 */
	public static function record_subscription( $user_id, $plan_slug, $billing_type = 'Month', $gateway = 'Stripe' ) {
		$user = get_userdata( $user_id );
		$plan = self::get_plan( $plan_slug );
		$payments = self::get_payment_settings();
		$symbol = isset( $payments['currency_symbol'] ) ? $payments['currency_symbol'] : '$';

		$is_yearly = ( stripos( $billing_type, 'year' ) !== false || stripos( $billing_type, 'annual' ) !== false );
		$price     = $is_yearly ? (float) $plan['yearly_price'] : (float) $plan['monthly_price'];
		$type_label = $is_yearly ? 'Year' : 'Month';

		// Free / basic plans do not expire
		if ( in_array( $plan_slug, array( 'basic', 'free' ), true ) || $price <= 0 ) {
			$expiry = 'Never';
			delete_user_meta( $user_id, 'plan_expires_at' );
			delete_user_meta( $user_id, 'tpd_plan_expires_at' );
			delete_user_meta( $user_id, 'tpd_plan_expiry_date' );
			delete_user_meta( $user_id, 'tpd_renewal_reminder_sent' );
			delete_user_meta( $user_id, 'tpd_plan_expired_notice_sent' );
		} else {
			// Extend from active future expiry date if present, otherwise calculate from current time
			$existing_expiry = get_user_meta( $user_id, 'plan_expires_at', true );
			if ( empty( $existing_expiry ) ) {
				$existing_expiry = get_user_meta( $user_id, 'tpd_plan_expiry_date', true );
			}
			$existing_ts = 0;
			if ( ! empty( $existing_expiry ) ) {
				$existing_ts = is_numeric( $existing_expiry ) ? (int) $existing_expiry : strtotime( $existing_expiry . ' 23:59:59 UTC' );
			}
			$now       = time();
			$base_ts   = ( $existing_ts && $existing_ts > $now ) ? $existing_ts : $now;
			$target_ts = $is_yearly ? strtotime( '+1 year', $base_ts ) : strtotime( '+1 month', $base_ts );
			$expiry    = gmdate( 'Y-m-d', $target_ts );

			update_user_meta( $user_id, 'plan_expires_at', $expiry );
			update_user_meta( $user_id, 'tpd_plan_expires_at', $expiry );
			update_user_meta( $user_id, 'tpd_plan_expiry_date', $expiry );
			// Clear reminder and expired notice flags for new billing period
			delete_user_meta( $user_id, 'tpd_renewal_reminder_sent' );
			delete_user_meta( $user_id, 'tpd_plan_expired_notice_sent' );
		}

		$subs = (array) get_option( self::OPT_SUBSCRIPTIONS, array() );
		array_unshift( $subs, array(
			'id'           => uniqid( 'sub_' ),
			'user_id'      => $user_id,
			'user_name'    => $user ? $user->display_name : 'User #' . $user_id,
			'plan_slug'    => $plan_slug,
			'plan_name'    => $plan['name'],
			'billing_type' => $type_label,
			'amount'       => $symbol . number_format( $price, 2 ),
			'date'         => gmdate( 'Y-m-d' ),
			'expiry'       => $expiry,
			'gateway'      => $price > 0 ? $gateway : 'Free',
		) );

		// Keep up to 100 recent records
		$subs = array_slice( $subs, 0, 100 );
		update_option( self::OPT_SUBSCRIPTIONS, $subs );

		update_user_meta( $user_id, 'tpd_plan_billing_type', $type_label );
		update_user_meta( $user_id, 'tpd_plan_amount', $symbol . number_format( $price, 2 ) );
		update_user_meta( $user_id, 'tpd_plan_start_date', gmdate( 'Y-m-d' ) );
	}

	public static function get_subscriptions( $limit = 10 ) {
		self::ensure_defaults();
		$subs = (array) get_option( self::OPT_SUBSCRIPTIONS, array() );
		return array_slice( $subs, 0, $limit );
	}

	public static function get_payment_settings() {
		self::ensure_defaults();
		return get_option( self::OPT_PAYMENTS, array() );
	}

	public static function get_form_config() {
		self::ensure_defaults();
		$cfg = get_option( self::OPT_FORM_CONFIG, array() );
		if ( ! is_array( $cfg ) ) {
			$cfg = array();
		}
		if ( ! empty( $cfg['agency_structures'] ) && is_array( $cfg['agency_structures'] ) ) {
			$cfg['agency_structures'] = array_map(
				function( $s ) {
					return ( 'Hosted Agency' === trim( (string) $s ) ) ? 'Agency Under a Host' : $s;
				},
				$cfg['agency_structures']
			);
		}
		if ( ! isset( $cfg['how_to_guide_pdf_url'] ) ) {
			$cfg['how_to_guide_pdf_url'] = '';
		}
		if ( empty( $cfg['franchise_options'] ) || ! is_array( $cfg['franchise_options'] ) ) {
			$cfg['franchise_options'] = self::get_default_franchise_options();
		}
		return $cfg;
	}

	/**
	 * Official Consortia Dropdown Options (13 options + Other)
	 */
	public static function get_default_consortia_options() {
		return array(
			'ABC Global Services',
			'BCD',
			'Ensemble Travel Group',
			'Hickory Global Partners',
			'Leisure Travel Alliance, Inc.',
			'MAST Travel Network',
			'NEST',
			'Signature Travel Network',
			'Travel Leaders Network',
			'TRAVELSAVERS',
			'Uniglobe Travel International',
			'Virtuoso',
			'WESTA',
			'Other',
		);
	}

	/**
	 * Official Host Agency Dropdown Options (57 hosts + Other)
	 */
	public static function get_default_host_agency_options() {
		return array(
			'1000 Mile Travel Group',
			'AAA Host Agency',
			'Altour',
			'Andavo Travel',
			'ATHome, Hosted by Atlas Travel',
			'Avenue Two Travel',
			'Avoya Travel Network',
			'Brownell Travel',
			'Cadence',
			'CCRA Travel',
			'Coastline Travel Advisors',
			'Connoisseur Travel',
			'Cornerstone Travel',
			'Cruise & Travel Experts',
			'Cruise Brothers',
			'Cruise.com',
			'Departure Lounge',
			'Direct Travel',
			"Dugan's Travels LLC",
			'Embark Beyond',
			'Envoyage',
			'Fora Travel',
			'Frosch International Travel',
			'Gifted Travel Network',
			'Global Travel Collection',
			'Incentive Connection Travel, Inc.',
			'Independent by Liberty Travel',
			'InteleTravel',
			'KHM Travel Group',
			'Largay Travel',
			'Leisure Travel Alliance Central',
			'Levarte Travel',
			'LuxRally Travel',
			'Montecito Village Travel',
			'NEST Plus',
			'Nexion Travel Group',
			'OASIS Travel Network',
			'Outside Agents',
			'OvationNetwork',
			'Pickles Travel Network',
			'Plaza Travel',
			'Sava Travel',
			'The Travel Agent Next Door',
			'The Travel Society',
			'Travel Agent Pro',
			'Travel Edge',
			'Travel Experts',
			'Travel Planners International',
			'Travel Quest Network',
			'Trevello Travel Group',
			'Travelmation',
			'TravelStore',
			'Travology',
			'Uniglobe Travel Center',
			'Valerie Wilson Travel',
			'WorldTravelService',
			'WorldVia Travel Network',
			'Other',
		);
	}

	/**
	 * Official Franchise Dropdown Options (7 franchises + Other)
	 */
	public static function get_default_franchise_options() {
		return array(
			'Cruise Planners',
			'Dream Vacations / CruiseOne',
			'Expedia Cruises',
			'Sheenco Travel',
			'Travel Leaders Network',
			'UNIGLOBE Travel',
			'Vacation Planners',
			'Other',
		);
	}

	/**
	 * Official Grouped Destinations List (Includes all 5 African Sub-Regions + Major World Regions)
	 */
	public static function get_destinations_grouped() {
		return array(
			'Eastern Africa' => array(
				'Burundi', 'Comoros', 'Djibouti', 'Eritrea', 'Ethiopia', 'Kenya',
				'Madagascar', 'Malawi', 'Mauritius', 'Mayotte', 'Mozambique',
				'Reunion', 'Rwanda', 'Seychelles', 'Somalia',
				'Tanzania, United Republic of', 'Uganda', 'Zambia', 'Zimbabwe',
			),
			'Central Africa' => array(
				'Angola', 'Cameroon', 'Central African Republic', 'Chad',
				'Congo (Brazzaville)', 'Congo, Democratic Republic of the',
				'Equatorial Guinea', 'Gabon', 'Sao Tome and Principe',
			),
			'Northern Africa' => array(
				'Algeria', 'Egypt', 'Libyan Arab Jamahiriya', 'Morroco',
				'South Sudan', 'Sudan', 'Tunisia', 'Western Sahara',
			),
			'Southern Africa' => array(
				'Botswana', 'Eswatini', 'Lesotho', 'Namibia', 'South Africa',
			),
			'Western Africa' => array(
				'Benin', 'Burkina Faso', 'Cape Verde', 'Gambia', 'Ghana',
				'Guinea', 'Guinea-Bissau', 'Ivory Coast', 'Liberia', 'Mali',
				'Mauritania', 'Niger', 'Nigeria', 'Saint Helena', 'Senegal',
				'Sierra Leone', 'Togo',
			),
			'Europe & Mediterranean' => array(
				'Western Europe', 'Mediterranean', 'Danube River', 'Italy', 'France',
				'Spain', 'Portugal', 'Greece', 'Switzerland', 'United Kingdom & Ireland',
				'Germany', 'Croatia', 'Iceland & Scandinavia', 'Central & Eastern Europe',
			),
			'Americas & Caribbean' => array(
				'United States', 'Alaska', 'Hawaii', 'Canada', 'Caribbean',
				'Mexico & Central America', 'South America', 'Galapagos',
			),
			'Asia, Pacific & Polar' => array(
				'Japan & Asia', 'Southeast Asia', 'India & Indian Subcontinent',
				'Middle East & Dubai', 'Australia & New Zealand', 'South Pacific',
				'Antarctica & Polar',
			),
		);
	}

	/**
	 * Flat Destinations List derived from grouped catalog
	 */
	public static function get_all_destinations_flat() {
		$out = array();
		foreach ( self::get_destinations_grouped() as $region => $places ) {
			$out[] = $region;
			foreach ( $places as $p ) {
				$out[] = $p;
			}
		}
		return array_values( array_unique( $out ) );
	}

	/**
	 * Official 30 Supplier Types List
	 */
	public static function get_supplier_types_list() {
		return array(
			'Air Consolidators',
			'Associations',
			'Car Rental',
			'Conferences / Events',
			'Consortia',
			'Cruise – Ocean',
			'Cruise – River',
			'Cruise – Expedition',
			'Custom Land',
			'Destination Management Company (DMC)',
			'Domestic Air',
			'Errors & Omissions Provider',
			'Escorted Land',
			'Franchise',
			'Host Agency',
			'Hotel / Resort',
			'International Airline',
			'Marketing / Branding',
			'News / Media',
			'Podcast',
			'Rail / Train',
			'Special Services / Miscellaneous',
			"Technology (CRM’s, Itinerary Builders, etc.)",
			'Theme Park',
			'Tour Operator',
			'Tourist Board / CVB',
			'Transfer Company',
			'Travel Attorney',
			'Travel Education Center',
			'Travel Protection / Travel Insurance',
		);
	}

	/**
	 * Official Travel Styles List
	 */
	public static function get_travel_styles_list() {
		return array(
			'Accessible',
			'Adults Only',
			'Adventure Travel',
			'Air Travel',
			'All Inclusive',
			'Architecture',
			'Arts & Culture',
			'Babymoons',
			'Bachelor Parties & Guys Getaways',
			'Bachelorette Parties & Girls Getaways',
			'Beach Vacations',
			'Bespoke Travel',
			'Business Travel',
			'Car Travel',
			'Casinos',
			'Castles & Cathedrals',
			'Christmas Markets',
			'Climbing & Hiking & Backpacking',
			'Couples & Romance',
			'Cruises',
			'Culinary & Foodie',
			'Cycling',
			'Destination Weddings',
			'Disney Vacations',
			'Dude Ranches',
			'Eco-Tourism',
			'Entertainment',
			'Escorted Tours',
			'Events',
			'Expedition Cruises',
			'Family Vacations',
			'Festivals',
			'Film & Broadcast',
			'Fishing & Hunting',
			'Food & Wine',
			'LGBT Gay & Lesbian',
			'Golf',
			'Groups',
			'Heritage',
			'Historical Tours',
			'Honeymoons',
			'LGBT Honeymoons & Destination Weddings',
			'Luxury',
			'Luxury Cruises',
			'Luxury Hotels',
			'Meetings & Incentives',
			'Military',
			'Motorcoach Tours',
			'Museums',
			'National Parks',
			'Nature',
			'Nightlife',
			'Ocean Cruises',
			'Outdoor Activities & Sports',
			'Overwater Bungalows',
			'Pet Vacations',
			'Rail & Train',
			'Religious',
			'Repositioning Cruises',
			'River Cruises',
			'Safari',
			'Sailing & Boating',
			'Scuba Diving',
			'Singles & Solo',
			'Ski & Winter',
			'Small Ship Cruises',
			'Spa & Fitness',
			'Special Needs',
			'Sports Travel',
			'Student Groups',
			'Sustainable Travel',
			'Theater & Music',
			'Theme Parks',
			'Transatlantic Cruises',
			'Universal Parks & Resort Vacations',
			'Vacation Rentals',
			'Villas',
			'Wellness',
			'World Cruises',
			'Yacht Charters',
		);
	}

	/**
	 * Standard International Phone Country Codes
	 */
	public static function get_phone_country_codes() {
		return array(
			'+1'   => 'US / Canada (+1)',
			'+44'  => 'United Kingdom (+44)',
			'+61'  => 'Australia (+61)',
			'+64'  => 'New Zealand (+64)',
			'+33'  => 'France (+33)',
			'+49'  => 'Germany (+49)',
			'+39'  => 'Italy (+39)',
			'+34'  => 'Spain (+34)',
			'+351' => 'Portugal (+351)',
			'+41'  => 'Switzerland (+41)',
			'+31'  => 'Netherlands (+31)',
			'+353' => 'Ireland (+353)',
			'+52'  => 'Mexico (+52)',
			'+55'  => 'Brazil (+55)',
			'+27'  => 'South Africa (+27)',
			'+254' => 'Kenya (+254)',
			'+20'  => 'Egypt (+20)',
			'+212' => 'Morocco (+212)',
			'+971' => 'UAE (+971)',
			'+65'  => 'Singapore (+65)',
			'+81'  => 'Japan (+81)',
			'+91'  => 'India (+91)',
			'+92'  => 'Pakistan (+92)',
		);
	}

	public static function get_custom_fields( $target = 'all' ) {
		$fields = (array) get_option( self::OPT_CUSTOM_FIELDS, array() );
		if ( 'all' === $target ) {
			return $fields;
		}
		$out = array();
		foreach ( $fields as $k => $f ) {
			if ( ! empty( $f['target'] ) && ( $f['target'] === $target || 'both' === $f['target'] ) ) {
				$out[ $k ] = $f;
			}
		}
		return $out;
	}

	public static function get_ad_banners() {
		self::ensure_defaults();
		return get_option( self::OPT_AD_BANNERS, array() );
	}

	/**
	 * Get Dynamic Left Sidebar Ads (Under Help & Support)
	 * Returns array of active or all ads for the portal sidebar
	 */
	public static function get_left_sidebar_ads() {
		$cfg = self::get_ad_banners();
		if ( ! empty( $cfg['left_sidebar_ads'] ) && is_array( $cfg['left_sidebar_ads'] ) ) {
			return $cfg['left_sidebar_ads'];
		}

		// Fallback / defaults based on TPD portal design
		$defaults = array(
			array(
				'id'        => 'left_1',
				'image_url' => ! empty( $cfg['left_ad_1_image'] ) ? $cfg['left_ad_1_image'] : 'https://images.unsplash.com/photo-1548574505-5e239809ee19?w=400&auto=format&fit=crop&q=80',
				'link_url'  => ! empty( $cfg['left_ad_1_link_url'] ) ? $cfg['left_ad_1_link_url'] : '#tpd-view-suppliers',
				'alt_text'  => 'Railbookers',
				'target'    => '_blank',
				'status'    => 'active',
			),
			array(
				'id'        => 'left_2',
				'image_url' => ! empty( $cfg['left_ad_2_image'] ) ? $cfg['left_ad_2_image'] : 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=400&auto=format&fit=crop&q=80',
				'link_url'  => ! empty( $cfg['left_ad_2_link_url'] ) ? $cfg['left_ad_2_link_url'] : '#tpd-view-suppliers',
				'alt_text'  => 'North & Leisure',
				'target'    => '_blank',
				'status'    => 'active',
			),
			array(
				'id'        => 'left_3',
				'image_url' => ! empty( $cfg['left_ad_3_image'] ) ? $cfg['left_ad_3_image'] : 'https://images.unsplash.com/photo-1512917774080-9991f1c4c750?w=400&auto=format&fit=crop&q=80',
				'link_url'  => ! empty( $cfg['left_ad_3_link_url'] ) ? $cfg['left_ad_3_link_url'] : '#tpd-view-suppliers',
				'alt_text'  => 'Titanium Tours',
				'target'    => '_blank',
				'status'    => 'active',
			),
			array(
				'id'        => 'left_4',
				'image_url' => ! empty( $cfg['left_ad_4_image'] ) ? $cfg['left_ad_4_image'] : 'https://images.unsplash.com/photo-1517411032315-54ef2cb783bb?w=400&auto=format&fit=crop&q=80',
				'link_url'  => ! empty( $cfg['left_ad_4_link_url'] ) ? $cfg['left_ad_4_link_url'] : '#tpd-view-suppliers',
				'alt_text'  => 'Arch RoamRight',
				'target'    => '_blank',
				'status'    => 'active',
			),
		);
		return $defaults;
	}

	/**
	 * Get Dynamic Bottom Strip Banner Ads (Overview Footer)
	 * Returns array of panoramic/horizontal ad banners
	 */
	public static function get_bottom_strip_ads() {
		$cfg = self::get_ad_banners();
		if ( ! empty( $cfg['bottom_strip_ads'] ) && is_array( $cfg['bottom_strip_ads'] ) ) {
			return $cfg['bottom_strip_ads'];
		}

		// Fallback / defaults based on TPD portal design
		$defaults = array(
			array(
				'id'        => 'bottom_1',
				'image_url' => ! empty( $cfg['bottom_ad_1_image'] ) ? $cfg['bottom_ad_1_image'] : 'https://images.unsplash.com/photo-1524492412937-b28074a5d7da?w=600&auto=format&fit=crop&q=80',
				'link_url'  => ! empty( $cfg['bottom_ad_1_link_url'] ) ? $cfg['bottom_ad_1_link_url'] : '#tpd-view-suppliers',
				'alt_text'  => 'Indian Vistas',
				'target'    => '_blank',
				'status'    => 'active',
			),
			array(
				'id'        => 'bottom_2',
				'image_url' => ! empty( $cfg['bottom_ad_2_image'] ) ? $cfg['bottom_ad_2_image'] : 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=600&auto=format&fit=crop&q=80',
				'link_url'  => ! empty( $cfg['bottom_ad_2_link_url'] ) ? $cfg['bottom_ad_2_link_url'] : '#tpd-view-suppliers',
				'alt_text'  => 'North & Leisure',
				'target'    => '_blank',
				'status'    => 'active',
			),
			array(
				'id'        => 'bottom_3',
				'image_url' => ! empty( $cfg['bottom_ad_3_image'] ) ? $cfg['bottom_ad_3_image'] : 'https://images.unsplash.com/photo-1544620347-c4fd4a3d5957?w=600&auto=format&fit=crop&q=80',
				'link_url'  => ! empty( $cfg['bottom_ad_3_link_url'] ) ? $cfg['bottom_ad_3_link_url'] : '#tpd-view-suppliers',
				'alt_text'  => 'Wanderlux Collection',
				'target'    => '_blank',
				'status'    => 'active',
			),
			array(
				'id'        => 'bottom_4',
				'image_url' => ! empty( $cfg['bottom_ad_4_image'] ) ? $cfg['bottom_ad_4_image'] : 'https://images.unsplash.com/photo-1566073771259-6a8506099945?w=600&auto=format&fit=crop&q=80',
				'link_url'  => ! empty( $cfg['bottom_ad_4_link_url'] ) ? $cfg['bottom_ad_4_link_url'] : '#tpd-view-suppliers',
				'alt_text'  => 'Hilton All-Inclusive',
				'target'    => '_blank',
				'status'    => 'active',
			),
		);
		return $defaults;
	}

	public static function get_faqs() {
		self::ensure_defaults();
		return get_option( self::OPT_FAQS, array() );
	}

	/**
	 * Neutralize CSV/Spreadsheet formula injection (=, +, -, @, tab, CR).
	 */
	public static function sanitize_csv_cell( $value ) {
		$str = (string) $value;
		if ( '' !== $str && in_array( $str[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ) {
			return "'" . $str;
		}
		return $str;
	}

	/**
	 * Export CSV for Advisors or Suppliers
	 */
	public static function handle_csv_exports() {
		if ( ! isset( $_GET['tpd_action'] ) || 'export_suppliers_csv' !== $_GET['tpd_action'] ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized access.', 'tpd-tool' ) );
		}
		check_admin_referer( 'tpd_export_suppliers', 'nonce' );

		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=tpd-suppliers-' . gmdate( 'Y-m-d' ) . '.csv' );
		header( 'Pragma: no-cache' );
		header( 'Expires: 0' );

		$output = fopen( 'php://output', 'w' );
		fputcsv( $output, array(
			'User ID',
			'Full Name',
			'Username',
			'Email',
			'Phone',
			'Position/Title',
			'Company Name',
			'Country',
			'Membership Plan',
			'Status',
			'Registered Date',
		) );

		$suppliers = get_users( array(
			'role'    => 'supplier',
			'orderby' => 'registered',
			'order'   => 'DESC',
		) );

		foreach ( $suppliers as $sup ) {
			$uid = $sup->ID;
			$status = get_user_meta( $uid, 'tpd_account_status', true ) ?: 'active';
			fputcsv( $output, array_map( array( __CLASS__, 'sanitize_csv_cell' ), array(
				$uid,
				$sup->display_name,
				$sup->user_login,
				$sup->user_email,
				get_user_meta( $uid, 'tpd_phone', true ) ?: 'N/A',
				get_user_meta( $uid, 'tpd_position_title', true ) ?: 'N/A',
				get_user_meta( $uid, 'tpd_company_name', true ) ?: 'N/A',
				get_user_meta( $uid, 'tpd_country_of_residence', true ) ?: 'N/A',
				strtoupper( TPD_Tool_Tiers::get_user_tier( $uid ) ),
				ucfirst( $status ),
				$sup->user_registered,
			) ) );
		}
		fclose( $output );
		exit;
	}

	/**
	 * AJAX: Admin Get Single User Details (for View & Edit Modals)
	 */
	public static function ajax_admin_get_user() {
		check_ajax_referer( 'tpd_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ) );
		}

		$user_id = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
		$user    = get_userdata( $user_id );
		if ( ! $user ) {
			wp_send_json_error( array( 'message' => 'User not found.' ) );
		}

		$role = in_array( 'supplier', (array) $user->roles, true ) ? 'supplier' : 'travel_advisor';
		$tier = TPD_Tool_Tiers::get_user_tier( $user_id );
		$status = get_user_meta( $user_id, 'tpd_account_status', true ) ?: 'active';

		// Find paired CPT post
		$cpt_type = ( 'supplier' === $role ) ? 'supplier_listing' : 'travel_advisor';
		$posts = get_posts( array(
			'post_type'      => $cpt_type,
			'posts_per_page' => 1,
			'meta_key'       => 'tpd_assigned_user',
			'meta_value'     => $user_id,
			'fields'         => 'ids',
		) );
		$post_id = ! empty( $posts ) ? $posts[0] : 0;

		$data = array(
			'user_id'             => $user_id,
			'post_id'             => $post_id,
			'role'                => $role,
			'first_name'          => $user->first_name,
			'last_name'           => $user->last_name,
			'display_name'        => $user->display_name,
			'username'            => $user->user_login,
			'email'               => $user->user_email,
			'tier'                => $tier,
			'status'              => $status,
			'registered'          => gmdate( 'd M Y', strtotime( $user->user_registered ) ),
			'phone'               => get_user_meta( $user_id, 'tpd_phone', true ) ?: ( $post_id ? get_post_meta( $post_id, 'tpd_phone', true ) : '' ),
			'location'            => get_user_meta( $user_id, 'tpd_location', true ) ?: ( $post_id ? get_post_meta( $post_id, 'tpd_location', true ) : '' ),
			'agency_name'         => get_user_meta( $user_id, 'tpd_agency_name', true ) ?: ( $post_id ? get_post_meta( $post_id, 'tpd_agency_name', true ) : '' ),
			'agency_address'      => get_user_meta( $user_id, 'tpd_agency_address', true ) ?: ( $post_id ? get_post_meta( $post_id, 'tpd_agency_address', true ) : '' ),
			'business_structure'  => get_user_meta( $user_id, 'tpd_business_structure', true ) ?: ( $post_id ? get_post_meta( $post_id, 'tpd_business_structure', true ) : '' ),
			'agency_structure'    => get_user_meta( $user_id, 'tpd_agency_structure', true ) ?: ( $post_id ? get_post_meta( $post_id, 'tpd_agency_structure', true ) : '' ),
			'consortia'           => get_user_meta( $user_id, 'tpd_consortia', true ) ?: ( $post_id ? get_post_meta( $post_id, 'tpd_consortia', true ) : '' ),
			'host_agency'         => get_user_meta( $user_id, 'tpd_host_agency', true ) ?: ( $post_id ? get_post_meta( $post_id, 'tpd_host_agency', true ) : '' ),
			'personal_sales'      => get_user_meta( $user_id, 'tpd_personal_sales_volume', true ) ?: ( $post_id ? get_post_meta( $post_id, 'tpd_personal_sales_volume', true ) : '' ),
			'agency_sales'        => get_user_meta( $user_id, 'tpd_agency_sales_volume', true ) ?: ( $post_id ? get_post_meta( $post_id, 'tpd_agency_sales_volume', true ) : '' ),
			'clia_num'            => get_user_meta( $user_id, 'tpd_clia_num', true ) ?: ( $post_id ? get_post_meta( $post_id, 'tpd_clia_number', true ) : '' ),
			'iata_num'            => get_user_meta( $user_id, 'tpd_iata_num', true ) ?: ( $post_id ? get_post_meta( $post_id, 'tpd_iata_number', true ) : '' ),
			'arc_num'             => get_user_meta( $user_id, 'tpd_arc_num', true ) ?: ( $post_id ? get_post_meta( $post_id, 'tpd_arc_number', true ) : '' ),
			'true_num'            => get_user_meta( $user_id, 'tpd_true_num', true ) ?: ( $post_id ? get_post_meta( $post_id, 'tpd_true_number', true ) : '' ),
			'company_name'        => get_user_meta( $user_id, 'tpd_company_name', true ) ?: ( $post_id ? get_the_title( $post_id ) : '' ),
			'position_title'      => get_user_meta( $user_id, 'tpd_position_title', true ) ?: ( $post_id ? get_post_meta( $post_id, 'tpd_position_title', true ) : '' ),
			'country'             => get_user_meta( $user_id, 'tpd_country_of_residence', true ) ?: ( $post_id ? get_post_meta( $post_id, 'tpd_country_of_residence', true ) : '' ),
		);

		if ( 'supplier' === $role && class_exists( 'TPD_Tool_Listing_Plans' ) ) {
			$listings = array();
			foreach ( TPD_Tool_Listing_Plans::owned_listing_ids( $user_id ) as $lid ) {
				$listings[] = array(
					'id'      => (int) $lid,
					'title'   => html_entity_decode( get_the_title( $lid ), ENT_QUOTES, 'UTF-8' ),
					'role'    => 'owner',
					'tier'    => TPD_Tool_Tiers::get_listing_tier( $lid ),
					'expires' => TPD_Tool_Listing_Plans::expires( $lid ),
				);
			}
			if ( class_exists( 'TPD_Tool_Team_Connections' ) ) {
				foreach ( TPD_Tool_Team_Connections::team_listings( $user_id ) as $tl ) {
					$tl['expires'] = TPD_Tool_Listing_Plans::expires( $tl['id'] );
					$listings[]    = $tl;
				}
			}
			$data['listings'] = $listings;
		}

		wp_send_json_success( $data );
	}

	/**
	 * AJAX: Admin Create or Update Advisor / Supplier User + Sync Paired CPT
	 */
	public static function ajax_admin_save_user() {
		check_ajax_referer( 'tpd_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ) );
		}

		$user_id        = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
		$role           = isset( $_POST['role'] ) && 'supplier' === $_POST['role'] ? 'supplier' : 'travel_advisor';
		$first_name     = isset( $_POST['first_name'] ) ? sanitize_text_field( wp_unslash( $_POST['first_name'] ) ) : '';
		$last_name      = isset( $_POST['last_name'] ) ? sanitize_text_field( wp_unslash( $_POST['last_name'] ) ) : '';
		$email          = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$username       = isset( $_POST['username'] ) ? sanitize_user( wp_unslash( $_POST['username'] ) ) : '';
		$password       = isset( $_POST['password'] ) ? $_POST['password'] : '';
		$tier           = isset( $_POST['tier'] ) ? sanitize_text_field( wp_unslash( $_POST['tier'] ) ) : 'basic';
		$status         = isset( $_POST['status'] ) ? sanitize_text_field( wp_unslash( $_POST['status'] ) ) : 'active';
		$phone          = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
		$location       = isset( $_POST['location'] ) ? sanitize_text_field( wp_unslash( $_POST['location'] ) ) : '';
		$agency_name    = isset( $_POST['agency_name'] ) ? sanitize_text_field( wp_unslash( $_POST['agency_name'] ) ) : '';
		$agency_address = isset( $_POST['agency_address'] ) ? sanitize_text_field( wp_unslash( $_POST['agency_address'] ) ) : '';
		$company_name   = isset( $_POST['company_name'] ) ? sanitize_text_field( wp_unslash( $_POST['company_name'] ) ) : '';
		$position_title = isset( $_POST['position_title'] ) ? sanitize_text_field( wp_unslash( $_POST['position_title'] ) ) : '';
		$country        = isset( $_POST['country'] ) ? sanitize_text_field( wp_unslash( $_POST['country'] ) ) : '';
		$consortia      = isset( $_POST['consortia'] ) ? sanitize_text_field( wp_unslash( $_POST['consortia'] ) ) : '';
		$host_agency    = isset( $_POST['host_agency'] ) ? sanitize_text_field( wp_unslash( $_POST['host_agency'] ) ) : '';
		$clia_num       = isset( $_POST['clia_num'] ) ? sanitize_text_field( wp_unslash( $_POST['clia_num'] ) ) : '';
		$iata_num       = isset( $_POST['iata_num'] ) ? sanitize_text_field( wp_unslash( $_POST['iata_num'] ) ) : '';

		if ( empty( $first_name ) || empty( $email ) ) {
			wp_send_json_error( array( 'message' => 'First name and email are required.' ) );
		}

		$display_name = trim( $first_name . ' ' . $last_name );

		if ( ! $user_id ) {
			// Create new user
			if ( email_exists( $email ) ) {
				wp_send_json_error( array( 'message' => 'Email address is already in use.' ) );
			}
			if ( empty( $username ) ) {
				$username = sanitize_user( current( explode( '@', $email ) ) );
				if ( username_exists( $username ) ) {
					$username .= '_' . wp_rand( 100, 999 );
				}
			} elseif ( username_exists( $username ) ) {
				wp_send_json_error( array( 'message' => 'Username already exists.' ) );
			}
			if ( empty( $password ) ) {
				$password = wp_generate_password( 12, true );
			}

			$user_id = wp_create_user( $username, $password, $email );
			if ( is_wp_error( $user_id ) ) {
				wp_send_json_error( array( 'message' => $user_id->get_error_message() ) );
			}

			wp_update_user( array(
				'ID'           => $user_id,
				'first_name'   => $first_name,
				'last_name'    => $last_name,
				'display_name' => $display_name ?: $username,
				'role'         => $role,
			) );
		} else {
			// Update existing user
			$update_args = array(
				'ID'           => $user_id,
				'first_name'   => $first_name,
				'last_name'    => $last_name,
				'display_name' => $display_name ?: $username,
				'user_email'   => $email,
			);
			if ( ! empty( $password ) ) {
				$update_args['user_pass'] = $password;
			}
			$res = wp_update_user( $update_args );
			if ( is_wp_error( $res ) ) {
				wp_send_json_error( array( 'message' => $res->get_error_message() ) );
			}
		}

		// Save User Meta. Supplier accounts have no plan (plans live on each listing).
		if ( 'supplier' !== $role ) {
			TPD_Tool_Tiers::set_user_tier( $user_id, $tier );
		}
		update_user_meta( $user_id, 'tpd_account_status', $status );
		update_user_meta( $user_id, 'tpd_phone', $phone );
		update_user_meta( $user_id, 'tpd_location', $location );
		update_user_meta( $user_id, 'tpd_agency_name', $agency_name );
		update_user_meta( $user_id, 'tpd_agency_address', $agency_address );
		update_user_meta( $user_id, 'tpd_company_name', $company_name );
		update_user_meta( $user_id, 'tpd_position_title', $position_title );
		update_user_meta( $user_id, 'tpd_country_of_residence', $country );
		update_user_meta( $user_id, 'tpd_consortia', $consortia );
		update_user_meta( $user_id, 'tpd_host_agency', $host_agency );
		update_user_meta( $user_id, 'tpd_clia_num', $clia_num );
		update_user_meta( $user_id, 'tpd_iata_num', $iata_num );

		// Sync with Paired CPT Post
		$cpt_type = ( 'supplier' === $role ) ? 'supplier_listing' : 'travel_advisor';
		$posts = get_posts( array(
			'post_type'      => $cpt_type,
			'posts_per_page' => 1,
			'meta_key'       => 'tpd_assigned_user',
			'meta_value'     => $user_id,
			'fields'         => 'ids',
		) );

		$post_title = ( 'supplier' === $role && $company_name ) ? $company_name : ( $display_name ?: $username );

		if ( empty( $posts ) ) {
			$post_id = wp_insert_post( array(
				'post_type'   => $cpt_type,
				'post_title'  => $post_title,
				'post_status' => 'publish',
				'post_author' => $user_id,
			) );
		} else {
			$post_id = $posts[0];
			wp_update_post( array(
				'ID'         => $post_id,
				'post_title' => $post_title,
			) );
		}

		if ( $post_id && ! is_wp_error( $post_id ) ) {
			update_post_meta( $post_id, 'tpd_assigned_user', $user_id );
			if ( 'supplier' !== $role ) {
				update_post_meta( $post_id, 'tpd_user_tier', $tier );
			} elseif ( '' === (string) get_post_meta( $post_id, '_tpd_listing_tier', true ) ) {
				TPD_Tool_Listing_Plans::set_plan( $post_id, 'basic' );
			}
			update_post_meta( $post_id, 'tpd_phone', $phone );
			update_post_meta( $post_id, 'tpd_location', $location );
			update_post_meta( $post_id, 'tpd_agency_name', $agency_name );
			update_post_meta( $post_id, 'tpd_agency_address', $agency_address );
			update_post_meta( $post_id, 'tpd_company_name', $company_name );
			update_post_meta( $post_id, 'tpd_position_title', $position_title );
			update_post_meta( $post_id, 'tpd_country_of_residence', $country );
			update_post_meta( $post_id, 'tpd_consortia', $consortia );
			update_post_meta( $post_id, 'tpd_host_agency', $host_agency );
			update_post_meta( $post_id, 'tpd_clia_number', $clia_num );
			update_post_meta( $post_id, 'tpd_iata_number', $iata_num );
		}

		wp_send_json_success( array(
			'message' => 'User account and directory listing saved successfully!',
			'user_id' => $user_id,
		) );
	}

	/**
	 * AJAX: Admin Delete User & Paired CPT
	 */
	public static function ajax_admin_delete_user() {
		check_ajax_referer( 'tpd_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ) );
		}

		$target_uid = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
		if ( ! $target_uid || $target_uid === get_current_user_id() ) {
			wp_send_json_error( array( 'message' => 'Cannot delete this account.' ) );
		}

		require_once ABSPATH . 'wp-admin/includes/user.php';

		// Delete linked CPT posts
		$linked = get_posts( array(
			'post_type'      => array( 'travel_advisor', 'supplier_listing' ),
			'posts_per_page' => -1,
			'meta_key'       => 'tpd_assigned_user',
			'meta_value'     => $target_uid,
			'fields'         => 'ids',
		) );
		foreach ( $linked as $pid ) {
			wp_delete_post( $pid, true );
		}

		wp_delete_user( $target_uid );

		wp_send_json_success( array(
			'message' => 'User account and associated profile deleted.',
			'user_id' => $target_uid,
		) );
	}

	/**
	 * AJAX: Toggle User Active/Inactive Status
	 */
	public static function ajax_admin_toggle_user_status() {
		check_ajax_referer( 'tpd_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ) );
		}

		$target_uid = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
		$current    = get_user_meta( $target_uid, 'tpd_account_status', true ) ?: 'active';
		$next       = ( 'active' === $current ) ? 'inactive' : 'active';
		update_user_meta( $target_uid, 'tpd_account_status', $next );

		wp_send_json_success( array(
			'user_id' => $target_uid,
			'status'  => $next,
			'label'   => ucfirst( $next ),
		) );
	}

	/**
	 * AJAX: Admin Create / Edit Membership Plan
	 */
	public static function ajax_admin_save_plan() {
		check_ajax_referer( 'tpd_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ) );
		}

		$name          = isset( $_POST['plan_name'] ) ? sanitize_text_field( wp_unslash( $_POST['plan_name'] ) ) : '';
		$slug          = isset( $_POST['plan_slug'] ) && ! empty( $_POST['plan_slug'] ) ? sanitize_title( wp_unslash( $_POST['plan_slug'] ) ) : sanitize_title( $name );
		$badge         = isset( $_POST['plan_badge'] ) ? sanitize_text_field( wp_unslash( $_POST['plan_badge'] ) ) : 'Standard';
		$monthly       = isset( $_POST['monthly_price'] ) ? (float) $_POST['monthly_price'] : 0;
		$yearly        = isset( $_POST['yearly_price'] ) ? (float) $_POST['yearly_price'] : 0;
		$role          = isset( $_POST['plan_role'] ) ? sanitize_text_field( wp_unslash( $_POST['plan_role'] ) ) : 'all';
		$specialties   = isset( $_POST['max_specialties'] ) ? absint( $_POST['max_specialties'] ) : 5;
		$pdfs          = isset( $_POST['max_pdfs'] ) ? absint( $_POST['max_pdfs'] ) : 5;
		$featured      = ! empty( $_POST['featured'] );
		$features_raw  = isset( $_POST['features_list'] ) ? sanitize_textarea_field( wp_unslash( $_POST['features_list'] ) ) : '';
		$features_list = array_filter( array_map( 'trim', explode( "\n", $features_raw ) ) );
		$capabilities  = isset( $_POST['capabilities'] ) ? array_map( 'sanitize_text_field', (array) $_POST['capabilities'] ) : array();

		if ( empty( $name ) || empty( $slug ) ) {
			wp_send_json_error( array( 'message' => 'Plan name is required.' ) );
		}

		$plans = self::get_plans();
		$plans[ $slug ] = array(
			'slug'            => $slug,
			'name'            => $name,
			'badge'           => $badge,
			'monthly_price'   => $monthly,
			'yearly_price'    => $yearly,
			'role'            => $role,
			'max_specialties' => $specialties,
			'max_pdfs'        => $pdfs,
			'featured'        => $featured,
			'features_list'   => ! empty( $features_list ) ? array_values( $features_list ) : array( 'Full Directory Access' ),
		);
		update_option( self::OPT_PLANS, $plans );

		// Also update permissions matrix for this plan if capabilities passed
		if ( ! empty( $capabilities ) ) {
			$perms = get_option( TPD_Tool_Tiers::OPTION_PERMISSIONS, array() );
			$perms[ $slug ] = array();
			foreach ( $capabilities as $cap ) {
				$perms[ $slug ][ $cap ] = 1;
			}
			update_option( TPD_Tool_Tiers::OPTION_PERMISSIONS, $perms );
		}

		wp_send_json_success( array(
			'message' => sprintf( 'Membership plan "%s" saved successfully!', $name ),
			'plan'    => $plans[ $slug ],
		) );
	}

	/**
	 * AJAX: Admin Delete Membership Plan
	 */
	public static function ajax_admin_delete_plan() {
		check_ajax_referer( 'tpd_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ) );
		}

		$slug = isset( $_POST['plan_slug'] ) ? sanitize_title( wp_unslash( $_POST['plan_slug'] ) ) : '';
		if ( 'basic' === $slug ) {
			wp_send_json_error( array( 'message' => 'The default Basic plan cannot be deleted, only edited.' ) );
		}

		$plans = self::get_plans();
		if ( isset( $plans[ $slug ] ) ) {
			unset( $plans[ $slug ] );
			update_option( self::OPT_PLANS, $plans );
		}

		wp_send_json_success( array( 'message' => 'Plan deleted.' ) );
	}

	/**
	 * AJAX: Save Payment Gateway Settings
	 */
	public static function ajax_admin_save_payment_settings() {
		check_ajax_referer( 'tpd_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ) );
		}

		$currency = isset( $_POST['currency'] ) ? sanitize_text_field( wp_unslash( $_POST['currency'] ) ) : 'USD';
		$symbols  = array( 'USD' => '$', 'EUR' => '€', 'GBP' => '£', 'CAD' => 'CA$', 'AUD' => 'A$' );

		$settings = array(
			'mode'                   => isset( $_POST['mode'] ) && 'live' === $_POST['mode'] ? 'live' : 'test',
			'currency'               => $currency,
			'currency_symbol'        => isset( $symbols[ $currency ] ) ? $symbols[ $currency ] : '$',
			'stripe_enabled'         => ! empty( $_POST['stripe_enabled'] ) ? 1 : 0,
			'stripe_publishable_key' => isset( $_POST['stripe_publishable_key'] ) ? sanitize_text_field( wp_unslash( $_POST['stripe_publishable_key'] ) ) : '',
			'stripe_secret_key'      => isset( $_POST['stripe_secret_key'] ) ? sanitize_text_field( wp_unslash( $_POST['stripe_secret_key'] ) ) : '',
			'stripe_webhook_secret'  => isset( $_POST['stripe_webhook_secret'] ) ? sanitize_text_field( wp_unslash( $_POST['stripe_webhook_secret'] ) ) : '',
			'paypal_enabled'         => ! empty( $_POST['paypal_enabled'] ) ? 1 : 0,
			'paypal_client_id'       => isset( $_POST['paypal_client_id'] ) ? sanitize_text_field( wp_unslash( $_POST['paypal_client_id'] ) ) : '',
			'paypal_secret'          => isset( $_POST['paypal_secret'] ) ? sanitize_text_field( wp_unslash( $_POST['paypal_secret'] ) ) : '',
			'paypal_webhook_id'      => isset( $_POST['paypal_webhook_id'] ) ? sanitize_text_field( wp_unslash( $_POST['paypal_webhook_id'] ) ) : '',
			'paypal_webhook_secret'  => isset( $_POST['paypal_webhook_secret'] ) ? sanitize_text_field( wp_unslash( $_POST['paypal_webhook_secret'] ) ) : ( isset( $_POST['paypal_webhook_id'] ) ? sanitize_text_field( wp_unslash( $_POST['paypal_webhook_id'] ) ) : '' ),
			'offline_enabled'        => ! empty( $_POST['offline_enabled'] ) ? 1 : 0,
		);

		update_option( self::OPT_PAYMENTS, $settings );
		wp_send_json_success( array( 'message' => 'Payment gateway settings saved!' ) );
	}

	/**
	 * AJAX: Save Registration Form Configuration
	 */
	public static function ajax_admin_save_form_config() {
		check_ajax_referer( 'tpd_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ) );
		}

		$cfg = self::get_form_config();

		$cfg['advisor_steps']         = isset( $_POST['advisor_steps'] ) ? absint( $_POST['advisor_steps'] ) : 3;
		$cfg['supplier_steps']        = isset( $_POST['supplier_steps'] ) ? absint( $_POST['supplier_steps'] ) : 2;
		$cfg['advisor_title']         = isset( $_POST['advisor_title'] ) ? sanitize_text_field( wp_unslash( $_POST['advisor_title'] ) ) : $cfg['advisor_title'];
		$cfg['advisor_subtitle']      = isset( $_POST['advisor_subtitle'] ) ? sanitize_text_field( wp_unslash( $_POST['advisor_subtitle'] ) ) : $cfg['advisor_subtitle'];
		$cfg['supplier_title']        = isset( $_POST['supplier_title'] ) ? sanitize_text_field( wp_unslash( $_POST['supplier_title'] ) ) : $cfg['supplier_title'];
		$cfg['supplier_subtitle']     = isset( $_POST['supplier_subtitle'] ) ? sanitize_text_field( wp_unslash( $_POST['supplier_subtitle'] ) ) : $cfg['supplier_subtitle'];
		$cfg['require_accreditation'] = ! empty( $_POST['require_accreditation'] ) ? 1 : 0;
		if ( isset( $_POST['terms_url'] ) ) {
			$cfg['terms_url'] = esc_url_raw( wp_unslash( $_POST['terms_url'] ) );
		}
		if ( isset( $_POST['privacy_url'] ) ) {
			$cfg['privacy_url'] = esc_url_raw( wp_unslash( $_POST['privacy_url'] ) );
		}
		if ( isset( $_POST['how_to_guide_pdf_url'] ) ) {
			$cfg['how_to_guide_pdf_url'] = esc_url_raw( wp_unslash( $_POST['how_to_guide_pdf_url'] ) );
		}
		if ( isset( $_POST['google_places_api_key'] ) ) {
			$cfg['google_places_api_key'] = sanitize_text_field( wp_unslash( $_POST['google_places_api_key'] ) );
		}

		$list_fields = array(
			'advisor_roles',
			'agency_structures',
			'consortia_options',
			'host_agency_options',
			'franchise_options',
			'personal_sales_options',
			'agency_sales_options',
			'countries',
		);

		foreach ( $list_fields as $lf ) {
			if ( isset( $_POST[ $lf ] ) ) {
				$lines = explode( "\n", sanitize_textarea_field( wp_unslash( $_POST[ $lf ] ) ) );
				$clean = array_values( array_filter( array_map( 'trim', $lines ) ) );
				if ( ! empty( $clean ) ) {
					$cfg[ $lf ] = $clean;
				}
			}
		}

		update_option( self::OPT_FORM_CONFIG, $cfg );
		wp_send_json_success( array( 'message' => 'Registration form settings & dropdown options saved!' ) );
	}

	/**
	 * AJAX: Save Dynamic Custom Field for Advisor / Supplier
	 */
	public static function ajax_admin_save_custom_field() {
		check_ajax_referer( 'tpd_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ) );
		}

		$label   = isset( $_POST['label'] ) ? sanitize_text_field( wp_unslash( $_POST['label'] ) ) : '';
		$key     = isset( $_POST['field_key'] ) && ! empty( $_POST['field_key'] ) ? sanitize_key( $_POST['field_key'] ) : 'tpd_cf_' . sanitize_key( $label );
		$type    = isset( $_POST['type'] ) ? sanitize_text_field( wp_unslash( $_POST['type'] ) ) : 'text';
		$target  = isset( $_POST['target'] ) ? sanitize_text_field( wp_unslash( $_POST['target'] ) ) : 'advisor';
		$options = isset( $_POST['options'] ) ? sanitize_text_field( wp_unslash( $_POST['options'] ) ) : '';
		$req     = ! empty( $_POST['required'] ) ? 1 : 0;
		$on_reg  = ! empty( $_POST['show_on_registration'] ) ? 1 : 0;

		if ( empty( $label ) ) {
			wp_send_json_error( array( 'message' => 'Field label is required.' ) );
		}

		$fields = self::get_custom_fields();
		$fields[ $key ] = array(
			'key'                  => $key,
			'label'                => $label,
			'type'                 => $type,
			'target'               => $target,
			'options'              => array_values( array_filter( array_map( 'trim', explode( ',', $options ) ) ) ),
			'required'             => $req,
			'show_on_registration' => $on_reg,
			'show_in_dashboard'    => 1,
		);

		update_option( self::OPT_CUSTOM_FIELDS, $fields );
		wp_send_json_success( array(
			'message' => sprintf( 'Custom field "%s" added and synced to %s forms & dashboard!', $label, ucfirst( $target ) ),
			'field'   => $fields[ $key ],
		) );
	}

	/**
	 * AJAX: Delete Custom Field
	 */
	public static function ajax_admin_delete_custom_field() {
		check_ajax_referer( 'tpd_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ) );
		}

		$key = isset( $_POST['field_key'] ) ? sanitize_key( $_POST['field_key'] ) : '';
		$fields = self::get_custom_fields();
		if ( isset( $fields[ $key ] ) ) {
			unset( $fields[ $key ] );
			update_option( self::OPT_CUSTOM_FIELDS, $fields );
		}
		wp_send_json_success( array( 'message' => 'Custom field removed.' ) );
	}

	/**
	 * AJAX: Save Dynamic Ad Banners & Hero Config (WP Media Library & Bannerize Integration)
	 */
	public static function ajax_admin_save_ad_banners() {
		check_ajax_referer( 'tpd_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ) );
		}

		$ads = self::get_ad_banners();

		// Welcome Banner fields
		if ( isset( $_POST['welcome_title'] ) ) {
			$ads['welcome_title'] = sanitize_text_field( wp_unslash( $_POST['welcome_title'] ) );
		}
		if ( isset( $_POST['welcome_quote'] ) ) {
			$ads['welcome_quote'] = sanitize_text_field( wp_unslash( $_POST['welcome_quote'] ) );
		}
		if ( isset( $_POST['welcome_bg'] ) ) {
			$ads['welcome_bg'] = esc_url_raw( wp_unslash( $_POST['welcome_bg'] ) );
		}

		// 1. Dynamic Left Sidebar Ads (Under Help & Support)
		$has_left_payload = false;
		$left_ads_raw     = array();
		if ( isset( $_POST['left_sidebar_ads_json'] ) ) {
			$has_left_payload = true;
			$decoded = json_decode( wp_unslash( $_POST['left_sidebar_ads_json'] ), true );
			if ( is_array( $decoded ) ) {
				$left_ads_raw = $decoded;
			}
		} elseif ( isset( $_POST['left_sidebar_ads'] ) && is_array( $_POST['left_sidebar_ads'] ) ) {
			$has_left_payload = true;
			$left_ads_raw = wp_unslash( $_POST['left_sidebar_ads'] );
		}

		if ( $has_left_payload ) {
			$clean_left = array();
			foreach ( $left_ads_raw as $item ) {
				$img = ! empty( $item['image_url'] ) ? esc_url_raw( trim( $item['image_url'] ) ) : '';
				if ( empty( $img ) ) {
					continue;
				}
				$clean_left[] = array(
					'id'        => ! empty( $item['id'] ) ? sanitize_key( $item['id'] ) : 'left_' . uniqid(),
					'image_url' => $img,
					'link_url'  => ! empty( $item['link_url'] ) ? esc_url_raw( trim( $item['link_url'] ) ) : '#tpd-view-suppliers',
					'alt_text'  => ! empty( $item['alt_text'] ) ? sanitize_text_field( trim( $item['alt_text'] ) ) : 'Partner Sponsor',
					'target'    => ( ! empty( $item['target'] ) && '_self' === $item['target'] ) ? '_self' : '_blank',
					'status'    => ( isset( $item['status'] ) && 'inactive' === $item['status'] ) ? 'inactive' : 'active',
				);
			}
			$ads['left_sidebar_ads'] = $clean_left;
		}

		// 2. Dynamic Bottom Strip Banner Ads (Overview Footer)
		$has_bottom_payload = false;
		$bottom_ads_raw     = array();
		if ( isset( $_POST['bottom_strip_ads_json'] ) ) {
			$has_bottom_payload = true;
			$decoded_b = json_decode( wp_unslash( $_POST['bottom_strip_ads_json'] ), true );
			if ( is_array( $decoded_b ) ) {
				$bottom_ads_raw = $decoded_b;
			}
		} elseif ( isset( $_POST['bottom_strip_ads'] ) && is_array( $_POST['bottom_strip_ads'] ) ) {
			$has_bottom_payload = true;
			$bottom_ads_raw = wp_unslash( $_POST['bottom_strip_ads'] );
		}

		if ( $has_bottom_payload ) {
			$clean_bottom = array();
			foreach ( $bottom_ads_raw as $bitem ) {
				$bimg = ! empty( $bitem['image_url'] ) ? esc_url_raw( trim( $bitem['image_url'] ) ) : '';
				if ( empty( $bimg ) ) {
					continue;
				}
				$clean_bottom[] = array(
					'id'        => ! empty( $bitem['id'] ) ? sanitize_key( $bitem['id'] ) : 'bottom_' . uniqid(),
					'image_url' => $bimg,
					'link_url'  => ! empty( $bitem['link_url'] ) ? esc_url_raw( trim( $bitem['link_url'] ) ) : '#tpd-view-suppliers',
					'alt_text'  => ! empty( $bitem['alt_text'] ) ? sanitize_text_field( trim( $bitem['alt_text'] ) ) : 'Partner Offer',
					'target'    => ( ! empty( $bitem['target'] ) && '_self' === $bitem['target'] ) ? '_self' : '_blank',
					'status'    => ( isset( $bitem['status'] ) && 'inactive' === $bitem['status'] ) ? 'inactive' : 'active',
				);
			}
			$ads['bottom_strip_ads'] = $clean_bottom;
		}

		// Backwards-compatible field mapping
		for ( $i = 1; $i <= 4; $i++ ) {
			if ( isset( $_POST["left_ad_{$i}_image"] ) ) {
				$ads["left_ad_{$i}_image"] = esc_url_raw( wp_unslash( $_POST["left_ad_{$i}_image"] ) );
			}
			if ( isset( $_POST["left_ad_{$i}_link_url"] ) ) {
				$ads["left_ad_{$i}_link_url"] = esc_url_raw( wp_unslash( $_POST["left_ad_{$i}_link_url"] ) );
			}
			if ( isset( $_POST["bottom_ad_{$i}_image"] ) ) {
				$ads["bottom_ad_{$i}_image"] = esc_url_raw( wp_unslash( $_POST["bottom_ad_{$i}_image"] ) );
			}
			if ( isset( $_POST["bottom_ad_{$i}_link_url"] ) ) {
				$ads["bottom_ad_{$i}_link_url"] = esc_url_raw( wp_unslash( $_POST["bottom_ad_{$i}_link_url"] ) );
			}
		}

		update_option( self::OPT_AD_BANNERS, $ads );
		wp_send_json_success( array( 'message' => 'Dashboard banner ads successfully saved and published!' ) );
	}

	/**
	 * AJAX: Toggle Featured / Spotlight Status on a Supplier Listing
	 */
	public static function ajax_admin_toggle_featured_listing() {
		check_ajax_referer( 'tpd_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ) );
		}

		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		$cur = get_post_meta( $post_id, 'tpd_featured_supplier', true );
		$next = ( 'yes' === $cur ) ? 'no' : 'yes';
		update_post_meta( $post_id, 'tpd_featured_supplier', $next );

		wp_send_json_success( array(
			'post_id'  => $post_id,
			'featured' => $next,
			'message'  => ( 'yes' === $next ) ? 'Supplier added to Featured Spotlight!' : 'Removed from Featured Spotlight.',
		) );
	}

	/**
	 * AJAX: Quick Create Blog, Event, or FAQ from Super Admin Hub
	 */
	public static function ajax_admin_quick_create_content() {
		check_ajax_referer( 'tpd_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ) );
		}

		$content_type = isset( $_POST['content_type'] ) ? sanitize_text_field( wp_unslash( $_POST['content_type'] ) ) : '';
		$title        = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
		$body         = isset( $_POST['body'] ) ? wp_kses_post( wp_unslash( $_POST['body'] ) ) : '';

		if ( empty( $title ) ) {
			wp_send_json_error( array( 'message' => 'Title / Question is required.' ) );
		}

		if ( 'faq' === $content_type ) {
			$faqs = self::get_faqs();
			$faqs[] = array( 'q' => $title, 'a' => wp_strip_all_tags( $body ) );
			update_option( self::OPT_FAQS, $faqs );
			wp_send_json_success( array( 'message' => 'FAQ published to user dashboards!' ) );
		}

		$post_type = ( 'event' === $content_type ) ? 'tpd_event' : 'supplier_blog';
		$pid = wp_insert_post( array(
			'post_type'    => $post_type,
			'post_title'   => $title,
			'post_content' => $body,
			'post_status'  => 'publish',
		) );

		if ( is_wp_error( $pid ) ) {
			wp_send_json_error( array( 'message' => $pid->get_error_message() ) );
		}

		if ( 'event' === $content_type ) {
			$ev_start   = isset( $_POST['event_start_date'] ) ? sanitize_text_field( wp_unslash( $_POST['event_start_date'] ) ) : ( isset( $_POST['event_date'] ) ? sanitize_text_field( wp_unslash( $_POST['event_date'] ) ) : gmdate( 'Y-m-d' ) );
			$ev_end     = isset( $_POST['event_end_date'] ) ? sanitize_text_field( wp_unslash( $_POST['event_end_date'] ) ) : $ev_start;
			$ev_loc     = isset( $_POST['event_location'] ) ? sanitize_text_field( wp_unslash( $_POST['event_location'] ) ) : 'Virtual';
			$ev_img     = isset( $_POST['event_image'] ) ? esc_url_raw( wp_unslash( $_POST['event_image'] ) ) : '';
			$ev_url     = isset( $_POST['event_url'] ) ? esc_url_raw( wp_unslash( $_POST['event_url'] ) ) : '#';
			$ev_desc    = isset( $_POST['event_desc'] ) ? sanitize_textarea_field( wp_unslash( $_POST['event_desc'] ) ) : $body;
			$ev_time    = isset( $_POST['event_time'] ) ? sanitize_text_field( wp_unslash( $_POST['event_time'] ) ) : 'All Day';
			$ev_series  = isset( $_POST['event_series'] ) ? sanitize_text_field( wp_unslash( $_POST['event_series'] ) ) : 'Trade Event';
			$ts         = strtotime( $ev_start );

			update_post_meta( $pid, '_tpd_event_start_date', $ev_start );
			update_post_meta( $pid, '_tpd_event_end_date', $ev_end );
			update_post_meta( $pid, '_tpd_event_date', $ev_start );
			update_post_meta( $pid, '_tpd_event_location', $ev_loc );
			if ( $ev_img ) {
				update_post_meta( $pid, '_tpd_event_image', $ev_img );
			}
			update_post_meta( $pid, '_tpd_event_url', $ev_url );
			update_post_meta( $pid, '_tpd_event_desc', $ev_desc );
			update_post_meta( $pid, '_tpd_event_month', strtoupper( gmdate( 'M', $ts ) ) );
			update_post_meta( $pid, '_tpd_event_day', gmdate( 'd', $ts ) );
			update_post_meta( $pid, '_tpd_event_time', $ev_time );
			update_post_meta( $pid, '_tpd_event_series', $ev_series );
		}

		wp_send_json_success( array(
			'message' => 'Content published and live on dashboards!',
			'post_id' => $pid,
		) );
	}

	/**
	 * AJAX: Delete Post (Blog, Event, Supplier Listing) from Super Admin Hub
	 */
	public static function ajax_admin_delete_post() {
		check_ajax_referer( 'tpd_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ) );
		}
		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		if ( $post_id ) {
			wp_delete_post( $post_id, true );
		}
		wp_send_json_success( array( 'message' => 'Item deleted.' ) );
	}

	/**
	 * AJAX: User Self-Service Plan Upgrade / Checkout
	 */
	public static function ajax_user_upgrade_plan() {
		check_ajax_referer( 'tpd_nonce', 'nonce' );
		$user_id = get_current_user_id();
		if ( ! $user_id || ! TPD_Tool_Roles::is_account_active( $user_id ) ) {
			wp_send_json_error( array( 'message' => 'Authentication required.' ) );
		}

		$plan_slug    = isset( $_POST['plan_slug'] ) ? sanitize_title( wp_unslash( $_POST['plan_slug'] ) ) : 'basic';
		$billing_type = isset( $_POST['billing_type'] ) ? sanitize_text_field( wp_unslash( $_POST['billing_type'] ) ) : 'Month';
		$gateway      = isset( $_POST['gateway'] ) ? sanitize_text_field( wp_unslash( $_POST['gateway'] ) ) : 'Stripe';

		$plan      = self::get_plan( $plan_slug );
		$is_yearly = ( false !== stripos( $billing_type, 'year' ) || false !== stripos( $billing_type, 'annual' ) );
		$price     = $is_yearly ? (float) ( $plan['yearly_price'] ?? 0 ) : (float) ( $plan['monthly_price'] ?? 0 );
		$payments  = self::get_payment_settings();
		$is_live   = ( isset( $payments['mode'] ) && 'live' === $payments['mode'] );

		if ( $price > 0 ) {
			wp_send_json_error( array( 'message' => __( 'Paid plan upgrades must be completed via the secure Checkout flow with verified payment.', 'tpd-tool' ) ) );
		}

		$updated_tier = TPD_Tool_Tiers::set_user_tier( $user_id, $plan_slug );
		self::record_subscription( $user_id, $updated_tier, $billing_type, 'Free' );

		if ( class_exists( 'TPD_Tool_Financial' ) ) {
			TPD_Tool_Financial::log_plan_transaction( $user_id, $updated_tier, $billing_type, 'free' );
		}

		wp_send_json_success( array(
			'message' => sprintf( __( 'Your membership has been updated to %s (%sly billing)!', 'tpd-tool' ), $plan['name'], $billing_type ),
			'tier'    => $updated_tier,
		) );
	}

	/**
	 * AJAX: User Self-Service Password Update (Requires Current Password Verification)
	 */
	public static function ajax_user_update_account_security() {
		check_ajax_referer( 'tpd_nonce', 'nonce' );
		$user_id = get_current_user_id();
		if ( ! $user_id || ! TPD_Tool_Roles::is_account_active( $user_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Authentication required.', 'tpd-tool' ) ) );
		}

		$current_pass = isset( $_POST['current_password'] ) ? (string) wp_unslash( $_POST['current_password'] ) : '';
		$new_pass     = isset( $_POST['new_password'] ) ? (string) wp_unslash( $_POST['new_password'] ) : '';
		$confirm      = isset( $_POST['confirm_password'] ) ? (string) wp_unslash( $_POST['confirm_password'] ) : '';
		$portal_scope = isset( $_POST['portal_scope'] ) ? sanitize_key( wp_unslash( $_POST['portal_scope'] ) ) : 'all';

		if ( empty( $current_pass ) ) {
			wp_send_json_error( array( 'message' => __( 'Please enter your current password.', 'tpd-tool' ) ) );
		}

		$user = get_userdata( $user_id );
		if ( ! $user ) {
			wp_send_json_error( array( 'message' => __( 'User account not found.', 'tpd-tool' ) ) );
		}

		// Verify current password against primary hash and any portal-specific hashes
		$current_valid = wp_check_password( $current_pass, $user->user_pass, $user_id );
		if ( ! $current_valid ) {
			if ( 'advisor' === $portal_scope || 'all' === $portal_scope ) {
				$adv_hash = get_user_meta( $user_id, 'tpd_advisor_password_hash', true );
				if ( ! empty( $adv_hash ) && wp_check_password( $current_pass, $adv_hash, $user_id ) ) {
					$current_valid = true;
				}
			}
			if ( ! $current_valid && ( 'supplier' === $portal_scope || 'all' === $portal_scope ) ) {
				$sup_hash = get_user_meta( $user_id, 'tpd_supplier_password_hash', true );
				if ( ! empty( $sup_hash ) && wp_check_password( $current_pass, $sup_hash, $user_id ) ) {
					$current_valid = true;
				}
			}
		}

		if ( ! $current_valid ) {
			wp_send_json_error( array( 'message' => __( 'The current password you entered is incorrect.', 'tpd-tool' ) ) );
		}

		if ( empty( $new_pass ) || strlen( $new_pass ) < 8 || ! preg_match( '/[A-Z]/', $new_pass ) || ! preg_match( '/[a-z]/', $new_pass ) || ! preg_match( '/[0-9]/', $new_pass ) ) {
			wp_send_json_error( array( 'message' => __( 'New password must be at least 8 characters and include at least 1 uppercase letter, 1 lowercase letter, and 1 number.', 'tpd-tool' ) ) );
		}
		if ( $new_pass !== $confirm ) {
			wp_send_json_error( array( 'message' => __( 'New passwords do not match.', 'tpd-tool' ) ) );
		}
		if ( $new_pass === $current_pass ) {
			wp_send_json_error( array( 'message' => __( 'New password must be different from your current password.', 'tpd-tool' ) ) );
		}

		if ( 'advisor' === $portal_scope ) {
			update_user_meta( $user_id, 'tpd_advisor_password_hash', wp_hash_password( $new_pass ) );
		} elseif ( 'supplier' === $portal_scope ) {
			update_user_meta( $user_id, 'tpd_supplier_password_hash', wp_hash_password( $new_pass ) );
		} else {
			wp_set_password( $new_pass, $user_id );
			delete_user_meta( $user_id, 'tpd_advisor_password_hash' );
			delete_user_meta( $user_id, 'tpd_supplier_password_hash' );
		}

		wp_set_current_user( $user_id );
		wp_set_auth_cookie( $user_id, true, is_ssl() );

		wp_send_json_success( array( 'message' => __( 'Your password has been securely updated!', 'tpd-tool' ) ) );
	}

	/**
	 * Verify password against primary or portal-specific hashes for the given user.
	 */
	private static function verify_user_password_any_portal( $user, $password ) {
		if ( ! $user || '' === (string) $password ) {
			return false;
		}
		if ( wp_check_password( $password, $user->user_pass, $user->ID ) ) {
			return true;
		}
		foreach ( array( 'tpd_advisor_password_hash', 'tpd_supplier_password_hash' ) as $mk ) {
			$h = get_user_meta( $user->ID, $mk, true );
			if ( ! empty( $h ) && wp_check_password( $password, $h, $user->ID ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * AJAX: Delete Public Advisor Profile Only (keeps WP user account active)
	 */
	public static function ajax_delete_own_profile() {
		check_ajax_referer( 'tpd_nonce', 'nonce' );
		$user_id = get_current_user_id();
		if ( ! $user_id || ! TPD_Tool_Roles::is_account_active( $user_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Authentication required.', 'tpd-tool' ) ) );
		}

		$password  = isset( $_POST['current_password'] ) ? (string) wp_unslash( $_POST['current_password'] ) : ( isset( $_POST['password'] ) ? (string) wp_unslash( $_POST['password'] ) : '' );
		$confirmed = ! empty( $_POST['confirm_delete'] );
		$user      = get_userdata( $user_id );

		if ( ! $confirmed ) {
			wp_send_json_error( array( 'message' => __( 'Please confirm that you want to delete your directory profile.', 'tpd-tool' ) ) );
		}
		if ( ! self::verify_user_password_any_portal( $user, $password ) ) {
			wp_send_json_error( array( 'message' => __( 'Incorrect password. Please enter your current password to delete your profile.', 'tpd-tool' ) ) );
		}

		$linked = get_posts( array(
			'post_type'      => 'travel_advisor',
			'posts_per_page' => -1,
			'meta_key'       => 'tpd_assigned_user',
			'meta_value'     => $user_id,
			'fields'         => 'ids',
		) );
		foreach ( $linked as $pid ) {
			wp_delete_post( $pid, true );
		}

		delete_user_meta( $user_id, 'tpd_profile_handle' );
		delete_user_meta( $user_id, 'tpd_bio_title' );
		delete_user_meta( $user_id, 'tpd_bio' );

		wp_send_json_success( array(
			'message' => __( 'Your public Travel Advisor directory profile has been removed. Your account login remains active.', 'tpd-tool' ),
		) );
	}

	/**
	 * AJAX: User Self-Service Account Deletion (Requires Password + Explicit Confirmation)
	 */
	public static function ajax_delete_own_account() {
		check_ajax_referer( 'tpd_nonce', 'nonce' );
		$user_id = get_current_user_id();
		if ( ! $user_id || ! TPD_Tool_Roles::is_account_active( $user_id ) ) {
			wp_send_json_error( array( 'message' => 'Authentication required.' ) );
		}
		if ( current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Administrator accounts cannot be deleted from the frontend portal.' ) );
		}

		$password  = isset( $_POST['current_password'] ) ? (string) wp_unslash( $_POST['current_password'] ) : ( isset( $_POST['password'] ) ? (string) wp_unslash( $_POST['password'] ) : '' );
		$confirmed = ! empty( $_POST['confirm_delete'] );
		$user      = get_userdata( $user_id );

		if ( ! $confirmed ) {
			wp_send_json_error( array( 'message' => __( 'Please confirm permanent account deletion.', 'tpd-tool' ) ) );
		}
		if ( ! self::verify_user_password_any_portal( $user, $password ) ) {
			wp_send_json_error( array( 'message' => __( 'Incorrect password. Enter your current password to permanently delete your account.', 'tpd-tool' ) ) );
		}

		require_once ABSPATH . 'wp-admin/includes/user.php';

		$linked = get_posts( array(
			'post_type'      => array( 'travel_advisor', 'supplier_listing' ),
			'posts_per_page' => -1,
			'meta_key'       => 'tpd_assigned_user',
			'meta_value'     => $user_id,
			'fields'         => 'ids',
		) );
		foreach ( $linked as $pid ) {
			wp_delete_post( $pid, true );
		}

		wp_logout();
		wp_delete_user( $user_id );

		wp_send_json_success( array(
			'message'      => 'Your account and directory profile have been permanently deleted.',
			'redirect_url' => home_url( '/' ),
		) );
	}

	/**
	 * AJAX: Create New Super Admin Account
	 */
	public static function ajax_admin_create_super_admin() {
		check_ajax_referer( 'tpd_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized: manage_options capability required.', 'tpd-tool' ) ) );
		}

		$first_name = isset( $_POST['first_name'] ) ? sanitize_text_field( wp_unslash( $_POST['first_name'] ) ) : '';
		$last_name  = isset( $_POST['last_name'] ) ? sanitize_text_field( wp_unslash( $_POST['last_name'] ) ) : '';
		$email      = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$username   = isset( $_POST['username'] ) ? sanitize_user( wp_unslash( $_POST['username'] ) ) : '';
		$password   = isset( $_POST['password'] ) ? (string) wp_unslash( $_POST['password'] ) : '';

		if ( empty( $first_name ) || empty( $email ) || empty( $password ) ) {
			wp_send_json_error( array( 'message' => __( 'First name, email address, and password are required.', 'tpd-tool' ) ) );
		}

		if ( ! is_email( $email ) ) {
			wp_send_json_error( array( 'message' => __( 'Please enter a valid email address.', 'tpd-tool' ) ) );
		}

		if ( email_exists( $email ) ) {
			wp_send_json_error( array( 'message' => __( 'An account with this email address already exists.', 'tpd-tool' ) ) );
		}

		if ( empty( $username ) ) {
			$username = sanitize_user( current( explode( '@', $email ) ) );
		}

		if ( username_exists( $username ) ) {
			$username .= '_' . wp_rand( 10, 999 );
		}

		$new_uid = wp_create_user( $username, $password, $email );
		if ( is_wp_error( $new_uid ) ) {
			wp_send_json_error( array( 'message' => $new_uid->get_error_message() ) );
		}

		$display_name = trim( $first_name . ' ' . $last_name );
		wp_update_user( array(
			'ID'           => $new_uid,
			'first_name'   => $first_name,
			'last_name'    => $last_name,
			'display_name' => $display_name ?: $username,
			'role'         => 'administrator',
		) );

		wp_send_json_success( array(
			'message'  => sprintf( __( 'Super Admin account "%s" created successfully! They can now log in at /admin-login/.', 'tpd-tool' ), $username ),
			'user_id'  => $new_uid,
			'username' => $username,
			'email'    => $email,
		) );
	}

	/**
	 * AJAX: Update Super Admin Password
	 */
	public static function ajax_admin_update_admin_password() {
		check_ajax_referer( 'tpd_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized: manage_options capability required.', 'tpd-tool' ) ) );
		}

		$target_uid = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
		$new_pass   = isset( $_POST['new_password'] ) ? (string) wp_unslash( $_POST['new_password'] ) : '';

		if ( ! $target_uid || empty( $new_pass ) ) {
			wp_send_json_error( array( 'message' => __( 'Target user ID and new password are required.', 'tpd-tool' ) ) );
		}

		if ( strlen( $new_pass ) < 6 ) {
			wp_send_json_error( array( 'message' => __( 'Password must be at least 6 characters long.', 'tpd-tool' ) ) );
		}

		$target_user = get_userdata( $target_uid );
		if ( ! $target_user ) {
			wp_send_json_error( array( 'message' => __( 'Target user account not found.', 'tpd-tool' ) ) );
		}

		wp_set_password( $new_pass, $target_uid );

		wp_send_json_success( array(
			'message' => sprintf( __( 'Password for administrator "%s" updated successfully!', 'tpd-tool' ), $target_user->user_login ),
		) );
	}

	/**
	 * AJAX: Delete Super Admin Account
	 */
	public static function ajax_admin_delete_super_admin() {
		check_ajax_referer( 'tpd_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized: manage_options capability required.', 'tpd-tool' ) ) );
		}

		$target_uid  = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
		$current_uid = get_current_user_id();

		if ( $target_uid === $current_uid ) {
			wp_send_json_error( array( 'message' => __( 'Security Protection: You cannot delete your own active administrator account!', 'tpd-tool' ) ) );
		}

		if ( ! $target_uid ) {
			wp_send_json_error( array( 'message' => __( 'Invalid user ID.', 'tpd-tool' ) ) );
		}

		require_once ABSPATH . 'wp-admin/includes/user.php';
		$deleted = wp_delete_user( $target_uid, $current_uid );

		if ( ! $deleted ) {
			wp_send_json_error( array( 'message' => __( 'Failed to delete administrator account.', 'tpd-tool' ) ) );
		}

		wp_send_json_success( array(
			'message' => __( 'Administrator account deleted successfully.', 'tpd-tool' ),
		) );
	}
}

TPD_Tool_Settings::init();
