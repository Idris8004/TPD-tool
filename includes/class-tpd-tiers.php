<?php
/**
 * Tier Management & Feature Gating for TPD Tool
 * Handles Free vs. Paid Membership Tiers and Admin Permission Configuration.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TPD_Tool_Tiers {

	const OPTION_PERMISSIONS = 'tpd_tier_permissions';

	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'ensure_default_permissions' ) );
		add_action( 'init', array( __CLASS__, 'export_advisors_csv' ) );
		add_action( 'wp_ajax_tpd_update_user_tier', array( __CLASS__, 'ajax_update_user_tier' ) );
		add_action( 'wp_ajax_tpd_save_tier_permissions', array( __CLASS__, 'ajax_save_tier_permissions' ) );

		// Daily WP-Cron for plan expiration checks and renewal reminders
		if ( ! wp_next_scheduled( 'tpd_daily_plan_expiration_check' ) ) {
			wp_schedule_event( time(), 'daily', 'tpd_daily_plan_expiration_check' );
		}
		add_action( 'tpd_daily_plan_expiration_check', array( __CLASS__, 'cron_check_plan_expirations' ) );
	}

	/**
	 * Available Platform Features for Gating
	 */
	public static function get_all_features() {
		return array(
			// Advisor Features
			'advisor' => array(
				'advisor_chat' => array(
					'label'       => __( 'Live Chat & Messaging with Suppliers', 'tpd-tool' ),
					'description' => __( 'Direct instant chat messaging with supplier BDM reps and guests.', 'tpd-tool' ),
					'icon'        => 'fa-comments',
				),
				'advisor_analytics_deep' => array(
					'label'       => __( '30-Day Comparative Analytics', 'tpd-tool' ),
					'description' => __( 'View profile impressions, message trends, and client inquiry analytics.', 'tpd-tool' ),
					'icon'        => 'fa-chart-line',
				),
				'advisor_inquiries' => array(
					'label'       => __( 'Direct Client Lead Management', 'tpd-tool' ),
					'description' => __( 'Receive, manage, and respond to traveler inquiries.', 'tpd-tool' ),
					'icon'        => 'fa-inbox',
				),
				'advisor_saved_suppliers' => array(
					'label'       => __( 'Unlimited Saved Suppliers', 'tpd-tool' ),
					'description' => __( 'Bookmark preferred suppliers for instant 1-click access and updates.', 'tpd-tool' ),
					'icon'        => 'fa-bookmark',
				),
				'advisor_meetings' => array(
					'label'       => __( 'Schedule Supplier Meetings', 'tpd-tool' ),
					'description' => __( 'Book 1-on-1 virtual discovery calls with supplier BDMs.', 'tpd-tool' ),
					'icon'        => 'fa-calendar-check',
				),
				'advisor_events' => array(
					'label'       => __( 'Events & Webinars Registration', 'tpd-tool' ),
					'description' => __( 'Access vendor training webinars, panels, and destination deep dives.', 'tpd-tool' ),
					'icon'        => 'fa-video',
				),
			),

			// Supplier Features
			'supplier' => array(
				'supplier_virtual_office' => array(
					'label'       => __( 'Virtual Office Multi-Rep Showcase', 'tpd-tool' ),
					'description' => __( 'Showcase regional sales directors with live online presence status.', 'tpd-tool' ),
					'icon'        => 'fa-users',
				),
				'supplier_chat' => array(
					'label'       => __( 'Direct Advisor Chat & Email Alerts', 'tpd-tool' ),
					'description' => __( 'Engage advisors in real-time chat with instant email notifications.', 'tpd-tool' ),
					'icon'        => 'fa-comment-dots',
				),
				'supplier_quote_requests' => array(
					'label'       => __( 'Quote Request Center (RFQ)', 'tpd-tool' ),
					'description' => __( 'Receive custom itinerary pricing and quote requests from verified advisors.', 'tpd-tool' ),
					'icon'        => 'fa-paper-plane',
				),
				'supplier_meetings' => array(
					'label'       => __( 'Meeting Scheduler & Office Hours', 'tpd-tool' ),
					'description' => __( 'Host live Q&A webinars and schedule 1-on-1 advisor consultations.', 'tpd-tool' ),
					'icon'        => 'fa-calendar-days',
				),
				'supplier_resources' => array(
					'label'       => __( 'Advisor Toolkits & Content Uploads', 'tpd-tool' ),
					'description' => __( 'Distribute digital brochures, commission sheets, and sales toolkits.', 'tpd-tool' ),
					'icon'        => 'fa-folder-open',
				),
				'supplier_analytics_deep' => array(
					'label'       => __( 'Full Funnel Analytics & Reporting', 'tpd-tool' ),
					'description' => __( 'Track listing saves, conversation volume, quote rates, and reported bookings.', 'tpd-tool' ),
					'icon'        => 'fa-chart-pie',
				),
				'supplier_featured' => array(
					'label'       => __( 'Priority Directory Placement', 'tpd-tool' ),
					'description' => __( 'Featured card status on the advisor dashboard and directory search.', 'tpd-tool' ),
					'icon'        => 'fa-star',
				),
				'supplier_listing_about' => array(
					'label'       => __( 'Basic Company Profile & About Us', 'tpd-tool' ),
					'description' => __( 'Standard company profile, tagline, headquarters, and direct booking portal link.', 'tpd-tool' ),
					'icon'        => 'fa-info-circle',
				),
				'supplier_listing_associations' => array(
					'label'       => __( 'Associations & Conferences Showcase', 'tpd-tool' ),
					'description' => __( 'Display USTOA, ASTA, CLIA, consortia credentials, and upcoming conferences attended.', 'tpd-tool' ),
					'icon'        => 'fa-award',
				),
				'supplier_listing_resources' => array(
					'label'       => __( 'Resources & Brochures Library', 'tpd-tool' ),
					'description' => __( 'Upload digital sales guides, deck plans, commission sheets, and advisor PDF brochures.', 'tpd-tool' ),
					'icon'        => 'fa-folder-open',
				),
				'supplier_listing_faqs' => array(
					'label'       => __( 'Supplier FAQs for Travel Advisors', 'tpd-tool' ),
					'description' => __( 'Custom Q&A knowledgebase for booking procedures, commission policies, and FAMs.', 'tpd-tool' ),
					'icon'        => 'fa-circle-question',
				),
				'supplier_listing_gallery' => array(
					'label'       => __( 'Showcase Photo Gallery', 'tpd-tool' ),
					'description' => __( 'Multi-image high-resolution photo gallery of fleet, properties, and amenities.', 'tpd-tool' ),
					'icon'        => 'fa-images',
				),
				'supplier_listing_videos' => array(
					'label'       => __( 'Showcase Videos & Webinar Showcase', 'tpd-tool' ),
					'description' => __( 'Main video showcase and library of recorded product training webinars.', 'tpd-tool' ),
					'icon'        => 'fa-video',
				),
			),
		);
	}

	/**
	 * Default Permissions Setup (Basic, Standard, Premium)
	 */
	public static function ensure_default_permissions() {
		$existing = get_option( self::OPTION_PERMISSIONS );
		if ( empty( $existing ) || ! isset( $existing['standard'] ) ) {
			$defaults = array(
				'basic' => array(
					// Basic Advisor (Free): Directory access, chat, meetings, saved suppliers, basic profile
					'advisor_chat'            => 1,
					'advisor_saved_suppliers' => 1,
					'advisor_meetings'        => 1,
					'advisor_events'          => 1,
					'advisor_basic_profile'   => 1,
					// Basic Supplier (Free): Basic listing & logo
					'supplier_basic_info'          => 1,
					'supplier_listing_about'       => 1,
				),
				'standard' => array(
					// Standard Advisor ($9.99/mo): All basic + Cruise comparison, Discovery call, Enhanced profile
					'advisor_chat'                 => 1,
					'advisor_saved_suppliers'      => 1,
					'advisor_meetings'             => 1,
					'advisor_events'               => 1,
					'advisor_basic_profile'        => 1,
					'advisor_analytics_deep'       => 1,
					'advisor_inquiries'            => 1,
					'advisor_cruise_comp'          => 1,
					'advisor_discovery_call'       => 1,
					'advisor_enhanced_profile'     => 1,
					'advisor_travel_blog'          => 1,

					// Standard Supplier: Custom banner, 1 gallery, 1 video, 5 PDFs, team members, 1 news
					'supplier_basic_info'          => 1,
					'supplier_custom_banner'       => 1,
					'supplier_gallery'             => 1,
					'supplier_resources_5'         => 1,
					'supplier_team_mgmt'           => 1,
					'supplier_news_events'         => 1,
					'supplier_promos'              => 1,
					'supplier_chat'                => 1,
					'supplier_meetings'            => 1,
					'supplier_listing_about'       => 1,
					'supplier_listing_associations'=> 1,
					'supplier_listing_resources'   => 1,
					'supplier_listing_faqs'        => 1,
					'supplier_listing_gallery'     => 1,
					'supplier_listing_videos'      => 1,
				),
				'premium' => array(
					// Premium Advisor ($19.99/mo): Everything unlocked + 10 specialties, albums, custom inquiry
					'advisor_chat'                 => 1,
					'advisor_saved_suppliers'      => 1,
					'advisor_meetings'             => 1,
					'advisor_events'               => 1,
					'advisor_basic_profile'        => 1,
					'advisor_analytics_deep'       => 1,
					'advisor_inquiries'            => 1,
					'advisor_cruise_comp'          => 1,
					'advisor_discovery_call'       => 1,
					'advisor_enhanced_profile'     => 1,
					'advisor_travel_blog'          => 1,
					'advisor_premium_albums'       => 1,
					'advisor_custom_inquiry'       => 1,
					'advisor_dispute_reviews'      => 1,

					// Premium Supplier: 3 galleries, 10 videos, 20 PDFs, social packs, 5 events, 8 associations, priority
					'supplier_basic_info'          => 1,
					'supplier_custom_banner'       => 1,
					'supplier_gallery'             => 1,
					'supplier_resources_5'         => 1,
					'supplier_resources_20'        => 1,
					'supplier_team_mgmt'           => 1,
					'supplier_news_events'         => 1,
					'supplier_promos'              => 1,
					'supplier_chat'                => 1,
					'supplier_meetings'            => 1,
					'supplier_social_packs'        => 1,
					'supplier_videos_tab'          => 1,
					'supplier_analytics_deep'      => 1,
					'supplier_featured'            => 1,
					'supplier_listing_about'       => 1,
					'supplier_listing_associations'=> 1,
					'supplier_listing_resources'   => 1,
					'supplier_listing_faqs'        => 1,
					'supplier_listing_gallery'     => 1,
					'supplier_listing_videos'      => 1,
				),
			);
			// Also maintain backward-compatible aliases for free and paid
			$defaults['free'] = $defaults['basic'];
			$defaults['paid'] = $defaults['premium'];

			update_option( self::OPTION_PERMISSIONS, $defaults );
		}
	}

	/**
	 * Get User Tier ('basic', 'standard', 'premium')
	 */
	public static function get_user_tier( $user_id = null ) {
		if ( ! $user_id ) {
			$user_id = get_current_user_id();
		}
		if ( ! $user_id ) {
			return 'basic';
		}

		// Administrators always have full premium access
		if ( user_can( $user_id, 'manage_options' ) ) {
			return 'premium';
		}

		$tier = get_user_meta( $user_id, 'tpd_user_tier', true );
		if ( empty( $tier ) || 'free' === $tier ) {
			return 'basic';
		}
		if ( 'paid' === $tier ) {
			return 'standard';
		}
		$tier = sanitize_text_field( $tier );

		// Check if active paid plan has expired; if so, immediately fall back to basic
		if ( 'basic' !== $tier ) {
			$expires_meta = get_user_meta( $user_id, 'plan_expires_at', true );
			if ( empty( $expires_meta ) ) {
				$expires_meta = get_user_meta( $user_id, 'tpd_plan_expiry_date', true );
			}
			if ( ! empty( $expires_meta ) ) {
				$expires_ts = is_numeric( $expires_meta ) ? (int) $expires_meta : strtotime( $expires_meta . ' 23:59:59 UTC' );
				if ( $expires_ts && time() > $expires_ts ) {
					self::expire_plan( $user_id, $tier, $expires_meta, $expires_ts );
					return 'basic';
				}
			}
		}

		return $tier;
	}

	/**
	 * Set User Tier (supports Basic, Standard, Premium, and any Custom Plans created by Admin)
	 */
	public static function set_user_tier( $user_id, $tier ) {
		if ( 'free' === $tier ) {
			$tier = 'basic';
		} elseif ( 'paid' === $tier ) {
			$tier = 'standard';
		}
		$plans = class_exists( 'TPD_Tool_Settings' ) ? TPD_Tool_Settings::get_plans() : array();
		$valid_tiers = ! empty( $plans ) ? array_keys( $plans ) : array( 'basic', 'standard', 'premium' );

		$tier = sanitize_key( $tier );
		if ( ! in_array( $tier, $valid_tiers, true ) ) {
			$tier = 'basic';
		}
		update_user_meta( $user_id, 'tpd_user_tier', $tier );

		// If setting to basic, clear any expiration and reminder metadata
		if ( 'basic' === $tier ) {
			delete_user_meta( $user_id, 'plan_expires_at' );
			delete_user_meta( $user_id, 'tpd_plan_expires_at' );
			delete_user_meta( $user_id, 'tpd_plan_expiry_date' );
			delete_user_meta( $user_id, 'tpd_renewal_reminder_sent' );
			delete_user_meta( $user_id, 'tpd_plan_expired_notice_sent' );
		}

		// Also sync tier to linked CPT post
		$linked = get_posts( array(
			'post_type'      => array( 'travel_advisor', 'supplier_listing' ),
			'posts_per_page' => 1,
			'meta_key'       => 'tpd_assigned_user',
			'meta_value'     => $user_id,
			'fields'         => 'ids',
		) );
		if ( ! empty( $linked ) ) {
			update_post_meta( $linked[0], 'tpd_user_tier', $tier );
		}

		return $tier;
	}

	/**
	 * Check if User Can Access a Specific Feature
	 */
	public static function can_user( $feature_slug, $user_id = null ) {
		if ( ! $user_id ) {
			$user_id = get_current_user_id();
		}
		if ( ! $user_id ) {
			return false;
		}

		// Admins can do anything
		if ( user_can( $user_id, 'manage_options' ) ) {
			return true;
		}

		$tier = self::get_user_tier( $user_id );
		$permissions = get_option( self::OPTION_PERMISSIONS, array() );

		if ( isset( $permissions[ $tier ][ $feature_slug ] ) && $permissions[ $tier ][ $feature_slug ] ) {
			return true;
		}

		return false;
	}

	/**
	 * Check if a Supplier User is on an Enhanced / Paid Tier (Standard or Premium)
	 */
	public static function is_enhanced_supplier( $user_id = null ) {
		if ( ! $user_id ) {
			$user_id = get_current_user_id();
		}
		if ( ! $user_id ) {
			return false;
		}
		if ( user_can( $user_id, 'manage_options' ) ) {
			return true;
		}
		$tier = self::get_user_tier( $user_id );
		return ( 'basic' !== $tier && 'free' !== $tier );
	}

	/**
	 * Check if a Supplier Listing post is an Enhanced / Paid Listing
	 */
	public static function is_listing_enhanced( $listing_id ) {
		$tier = self::get_listing_tier( $listing_id );
		return ( 'basic' !== $tier && 'free' !== $tier );
	}

	/**
	 * Resolve normalized tier ('basic', 'standard', 'premium') for a specific supplier_listing post.
	 */
	public static function get_listing_tier( $listing_id ) {
		$post = get_post( $listing_id );
		if ( ! $post ) {
			return 'basic';
		}
		$post_tier = sanitize_key( (string) get_post_meta( $listing_id, '_tpd_listing_tier', true ) );
		if ( empty( $post_tier ) ) {
			$post_tier = sanitize_key( (string) get_post_meta( $listing_id, 'tpd_user_tier', true ) );
		}
		if ( 'free' === $post_tier ) {
			$post_tier = 'basic';
		} elseif ( 'paid' === $post_tier ) {
			$post_tier = 'standard';
		}
		if ( in_array( $post_tier, array( 'basic', 'standard', 'premium' ), true ) ) {
			return $post_tier;
		}
		$user_id = (int) get_post_meta( $listing_id, 'tpd_assigned_user', true );
		if ( ! $user_id ) {
			$user_id = (int) $post->post_author;
		}
		return self::get_user_tier( $user_id );
	}

	/**
	 * Exact Advisor Profile Permissions & Numeric Caps by Tier (Client Spec Section 4)
	 */
	public static function get_advisor_limits( $user_id = null ) {
		$tier = self::get_user_tier( $user_id );
		if ( 'premium' === $tier ) {
			$billing_type = strtolower( (string) get_user_meta( $user_id, 'tpd_plan_billing_type', true ) );
			$is_annual    = ( false !== strpos( $billing_type, 'year' ) || false !== strpos( $billing_type, 'annual' ) );
			return array(
				'tier'                 => 'premium',
				'max_specialties'      => 10,
				'adjectives'           => true,
				'featured_banners'     => true,
				'tab_certifications'   => true,
				'tab_promotions'       => true,
				'tab_blogs'            => true,
				'max_blogs'            => 20,
				'max_photos_per_blog'  => 10,
				'tab_highlights'       => true,
				'max_highlight_videos' => 5,
				'max_highlight_albums' => 10,
				'max_photos_per_album' => 20,
				'tab_faqs'             => true,
				'tab_group_pages'      => true,
				'tab_custom_links'     => true,
				'reviews_mode'         => $is_annual ? 'dispute' : 'engage',
				'max_disputes_year'    => $is_annual ? 5 : 0,
				'tab_additional'       => true,
			);
		}
		if ( 'standard' === $tier ) {
			return array(
				'tier'                 => 'standard',
				'max_specialties'      => 10,
				'adjectives'           => true,
				'featured_banners'     => true,
				'tab_certifications'   => true,
				'tab_promotions'       => true,
				'tab_blogs'            => true,
				'max_blogs'            => 5,
				'max_photos_per_blog'  => 1,
				'tab_highlights'       => true,
				'max_highlight_videos' => 1,
				'max_highlight_albums' => 5,
				'max_photos_per_album' => 10,
				'tab_faqs'             => true,
				'tab_group_pages'      => false,
				'tab_custom_links'     => false,
				'reviews_mode'         => 'engage',
				'max_disputes_year'    => 0,
				'tab_additional'       => false,
			);
		}
		return array(
			'tier'                 => 'basic',
			'max_specialties'      => 5,
			'adjectives'           => false,
			'featured_banners'     => false,
			'tab_certifications'   => false,
			'tab_promotions'       => false,
			'tab_blogs'            => false,
			'max_blogs'            => 0,
			'max_photos_per_blog'  => 0,
			'tab_highlights'       => false,
			'max_highlight_videos' => 0,
			'max_highlight_albums' => 0,
			'max_photos_per_album' => 0,
			'tab_faqs'             => false,
			'tab_group_pages'      => false,
			'tab_custom_links'     => false,
			'reviews_mode'         => 'readonly',
			'max_disputes_year'    => 0,
			'tab_additional'       => false,
		);
	}

	/**
	 * Exact Supplier Listing Permissions & Numeric Caps by Listing Tier (Client Spec Section 5)
	 */
	public static function get_supplier_listing_limits( $listing_id = 0, $user_id = null ) {
		$tier = $listing_id ? self::get_listing_tier( $listing_id ) : self::get_user_tier( $user_id );
		if ( 'premium' === $tier ) {
			return array(
				'tier'                  => 'premium',
				'extra_contact_slots'   => 10,
				'custom_banner'         => true,
				'max_galleries'         => 3,
				'max_photos_per_gallery'=> 20,
				'main_video'            => true,
				'max_tab_videos'        => 10,
				'max_pdfs'              => 20,
				'social_packs'          => true,
				'social_packs_public'   => true,
				'max_news'              => 1,
				'max_events'            => 5,
				'team_members'          => true,
				'max_associations'      => 8,
				'max_conferences'       => 8,
				'max_promotions'        => 3,
				'max_blogs'             => 2,
				'faqs'                  => true,
			);
		}
		if ( 'standard' === $tier ) {
			return array(
				'tier'                  => 'standard',
				'extra_contact_slots'   => 5,
				'custom_banner'         => true,
				'max_galleries'         => 1,
				'max_photos_per_gallery'=> 20,
				'main_video'            => true,
				'max_tab_videos'        => 0,
				'max_pdfs'              => 5,
				'social_packs'          => true,
				'social_packs_public'   => false,
				'max_news'              => 1,
				'max_events'            => 0,
				'team_members'          => true,
				'max_associations'      => 3,
				'max_conferences'       => 3,
				'max_promotions'        => 3,
				'max_blogs'             => 1,
				'faqs'                  => false,
			);
		}
		return array(
			'tier'                  => 'basic',
			'extra_contact_slots'   => 0,
			'custom_banner'         => false,
			'max_galleries'         => 0,
			'max_photos_per_gallery'=> 0,
			'main_video'            => false,
			'max_tab_videos'        => 0,
			'max_pdfs'              => 0,
			'social_packs'          => false,
			'social_packs_public'   => false,
			'max_news'              => 0,
			'max_events'            => 0,
			'team_members'          => false,
			'max_associations'      => 0,
			'max_conferences'       => 0,
			'max_promotions'        => 0,
			'max_blogs'             => 0,
			'faqs'                  => false,
		);
	}

	/**
	 * AJAX: Toggle User Tier by Admin (Promote / Demote Plan)
	 */
	public static function ajax_update_user_tier() {
		check_ajax_referer( 'tpd_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ) );
		}

		$target_user_id = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
		$new_tier       = isset( $_POST['tier'] ) ? sanitize_text_field( $_POST['tier'] ) : 'basic';

		if ( ! $target_user_id ) {
			wp_send_json_error( array( 'message' => 'Invalid user ID' ) );
		}

		$updated_tier = self::set_user_tier( $target_user_id, $new_tier );
		$plan_info    = class_exists( 'TPD_Tool_Settings' ) ? TPD_Tool_Settings::get_plan( $updated_tier ) : array( 'name' => ucfirst( $updated_tier ) );

		if ( class_exists( 'TPD_Tool_Settings' ) ) {
			TPD_Tool_Settings::record_subscription( $target_user_id, $updated_tier, 'Month', 'Admin Assigned' );
		}

		wp_send_json_success( array(
			'user_id' => $target_user_id,
			'tier'    => $updated_tier,
			'label'   => isset( $plan_info['name'] ) ? $plan_info['name'] : ucfirst( $updated_tier ),
		) );
	}

	/**
	 * Export Advisors Demographics to CSV
	 */
	public static function export_advisors_csv() {
		if ( ! isset( $_GET['tpd_action'] ) || 'export_advisors_csv' !== $_GET['tpd_action'] ) {
			return;
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unauthorized access.', 'tpd-tool' ) );
		}

		check_admin_referer( 'tpd_export_advisors', 'nonce' );

		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=tpd-advisors-demographics-' . gmdate( 'Y-m-d' ) . '.csv' );
		header( 'Pragma: no-cache' );
		header( 'Expires: 0' );

		$output = fopen( 'php://output', 'w' );
		fputcsv( $output, array(
			'User ID',
			'Full Name',
			'Username',
			'Email',
			'Phone',
			'Location',
			'Agency Name',
			'Agency Address',
			'Role',
			'Agency Structure',
			'Consortia',
			'Host Agency',
			'Personal Sales Volume',
			'Agency Sales Volume',
			'CLIA Number',
			'IATA Number',
			'ARC Number',
			'TRUE Number',
			'Membership Tier',
			'Registered Date',
		) );

		$advisors = get_users( array(
			'role'    => 'travel_advisor',
			'orderby' => 'registered',
			'order'   => 'DESC',
		) );

		foreach ( $advisors as $adv ) {
			$uid = $adv->ID;
			$row = array(
				$uid,
				$adv->display_name,
				$adv->user_login,
				$adv->user_email,
				get_user_meta( $uid, 'tpd_phone', true ) ?: 'N/A',
				get_user_meta( $uid, 'tpd_location', true ) ?: 'N/A',
				get_user_meta( $uid, 'tpd_agency_name', true ) ?: 'N/A',
				get_user_meta( $uid, 'tpd_agency_address', true ) ?: 'N/A',
				get_user_meta( $uid, 'tpd_business_structure', true ) ?: 'N/A',
				get_user_meta( $uid, 'tpd_agency_structure', true ) ?: 'N/A',
				get_user_meta( $uid, 'tpd_consortia', true ) ?: 'N/A',
				get_user_meta( $uid, 'tpd_host_agency', true ) ?: 'N/A',
				get_user_meta( $uid, 'tpd_personal_sales_volume', true ) ?: 'N/A',
				get_user_meta( $uid, 'tpd_agency_sales_volume', true ) ?: 'N/A',
				get_user_meta( $uid, 'tpd_clia_num', true ) ?: 'N/A',
				get_user_meta( $uid, 'tpd_iata_num', true ) ?: 'N/A',
				get_user_meta( $uid, 'tpd_arc_num', true ) ?: 'N/A',
				get_user_meta( $uid, 'tpd_true_num', true ) ?: 'N/A',
				strtoupper( self::get_user_tier( $uid ) ),
				$adv->user_registered,
			);
			if ( class_exists( 'TPD_Tool_Settings' ) ) {
				$row = array_map( array( 'TPD_Tool_Settings', 'sanitize_csv_cell' ), $row );
			}
			fputcsv( $output, $row );
		}

		fclose( $output );
		exit;
	}

	/**
	 * AJAX: Save Tier Permissions Matrix by Admin
	 */
	public static function ajax_save_tier_permissions() {
		check_ajax_referer( 'tpd_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Unauthorized' ) );
		}

		$free_perms = isset( $_POST['free_permissions'] ) ? (array) $_POST['free_permissions'] : array();
		$paid_perms = isset( $_POST['paid_permissions'] ) ? (array) $_POST['paid_permissions'] : array();

		$new_permissions = array(
			'free' => array(),
			'paid' => array(),
		);

		foreach ( $free_perms as $f ) {
			$new_permissions['free'][ sanitize_text_field( $f ) ] = 1;
		}
		foreach ( $paid_perms as $p ) {
			$new_permissions['paid'][ sanitize_text_field( $p ) ] = 1;
		}

		update_option( self::OPTION_PERMISSIONS, $new_permissions );

		wp_send_json_success( array(
			'message' => __( 'Tier permissions matrix updated successfully!', 'tpd-tool' ),
		) );
	}

	/**
	 * Render Sleek Pro Feature Teaser Card
	 */
	public static function render_locked_card( $title, $description = '', $feature_slug = '' ) {
		ob_start();
		?>
		<div class="tpd-feature-locked-card">
			<div class="tpd-flc-icon"><i class="fa-solid fa-lock"></i></div>
			<span class="tpd-flc-pill"><i class="fa-solid fa-crown"></i> Pro Tier Feature</span>
			<h3><?php echo esc_html( $title ); ?></h3>
			<p><?php echo esc_html( $description ?: 'This advanced capability is available exclusively to Paid / Pro Tier members.' ); ?></p>
			<div class="tpd-flc-actions">
				<a href="mailto:admin@localhost.com?subject=Request%20Pro%20Tier%20Upgrade" class="tpd-btn tpd-btn-secondary tpd-btn-sm">
					<i class="fa-solid fa-arrow-up-right-from-square"></i> Request Pro Upgrade
				</a>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Render Sleek Enhanced Listing Tab Locked Teaser
	 */
	public static function render_enhanced_tab_locked( $tab_title, $description = '', $icon = 'fa-crown' ) {
		ob_start();
		?>
		<div class="tpd-enhanced-tab-locked-box" style="padding:40px 24px; text-align:center; background:linear-gradient(180deg, #f3f4ee 0%, #eeece4 100%); border:2px dashed #d6d1c7; border-radius:14px; margin:16px 0;">
			<div style="width:58px; height:58px; border-radius:50%; background:#f6e3d6; color:#9a5b3a; display:inline-flex; align-items:center; justify-content:center; font-size:24px; margin-bottom:16px; box-shadow:0 4px 12px rgba(240, 209, 189,0.2);">
				<i class="fa-solid <?php echo esc_attr( $icon ); ?>"></i>
			</div>
			<div style="display:inline-block; padding:4px 12px; background:#e8f0f3; color:#236a7f; border-radius:999px; font-size:11.5px; font-weight:800; text-transform:uppercase; letter-spacing:0.5px; margin-bottom:12px;">
				<i class="fa-solid fa-lock"></i> <?php esc_html_e( 'Enhanced Listing Feature', 'tpd-tool' ); ?>
			</div>
			<h3 style="margin:0 0 8px; font-size:19px; font-weight:800; color:#111827;"><?php echo esc_html( $tab_title ); ?></h3>
			<p style="margin:0 auto 24px; max-width:560px; font-size:13.5px; color:#4b5563; line-height:1.6;">
				<?php echo esc_html( $description ?: 'This section is available on Enhanced / Paid Supplier Listings. Upgrade your membership plan to unlock this tab and showcase this content to travel advisors.' ); ?>
			</p>
			<div style="display:flex; justify-content:center; gap:12px; flex-wrap:wrap;">
				<button type="button" class="tpd-btn tpd-btn-gold tpd-btn-trigger-plan-tab" style="background:#c98a62; color:#111827; font-weight:800; padding:11px 24px; border:none; border-radius:8px; cursor:pointer; box-shadow:0 4px 14px rgba(240, 209, 189,0.35);">
					<i class="fa-solid fa-crown"></i> <?php esc_html_e( 'Upgrade to Enhanced Listing', 'tpd-tool' ); ?> &rarr;
				</button>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Move an expired member to Basic and email them once. Called from the daily cron
	 * AND from get_user_tier() on page load, whichever notices the expiry first.
	 */
	private static function expire_plan( $user_id, $old_tier, $expires_meta, $expires_ts ) {
		$user = get_userdata( $user_id );
		self::set_user_tier( $user_id, 'basic' );
		if ( ! $user || empty( $user->user_email ) ) {
			return;
		}

		$is_supplier = in_array( 'supplier', (array) $user->roles, true );
		$portal_url  = $is_supplier ? home_url( '/supplier-dashboard/' ) : home_url( '/advisor-dashboard/' );
		$plan_info   = class_exists( 'TPD_Tool_Settings' ) ? TPD_Tool_Settings::get_plan( $old_tier ) : array();
		$plan_name   = $plan_info['name'] ?? ucfirst( $old_tier );
		$user_name   = ! empty( $user->display_name ) ? $user->display_name : 'Member';

		$subject = sprintf( __( 'Your Travel Partner Directory %s Membership Has Expired', 'tpd-tool' ), $plan_name );
		$message = sprintf(
			"Dear %s,\n\nYour Travel Partner Directory %s membership expired on %s.\nYour account has been moved to the Basic plan.\n\nTo restore your full access to premium tools, listings, and features, you can renew or upgrade your membership anytime here:\n%s\n\nThank you,\nTravel Partner Directory Team",
			$user_name,
			$plan_name,
			gmdate( 'F j, Y', $expires_ts ),
			$portal_url
		);
		wp_mail( $user->user_email, $subject, $message, array( 'Content-Type: text/plain; charset=UTF-8' ) );
	}

	/**
	 * Daily WP-Cron: Check Plan Expirations and Send Renewal Notices
	 */
	public static function cron_check_plan_expirations() {
		$users = get_users( array(
			'meta_query' => array(
				array(
					'key'     => 'tpd_user_tier',
					'value'   => array( 'basic', 'free' ),
					'compare' => 'NOT IN',
				),
			),
			'fields'     => array( 'ID', 'user_email', 'display_name' ),
		) );

		if ( empty( $users ) ) {
			return;
		}

		$now = time();

		foreach ( $users as $user ) {
			$user_id = (int) $user->ID;

			// Administrators are never subject to expiration
			if ( user_can( $user_id, 'manage_options' ) ) {
				continue;
			}

			$current_tier = get_user_meta( $user_id, 'tpd_user_tier', true );
			if ( empty( $current_tier ) || in_array( $current_tier, array( 'basic', 'free' ), true ) ) {
				continue;
			}

			$expires_meta = get_user_meta( $user_id, 'plan_expires_at', true );
			if ( empty( $expires_meta ) ) {
				$expires_meta = get_user_meta( $user_id, 'tpd_plan_expiry_date', true );
			}

			if ( empty( $expires_meta ) ) {
				continue;
			}

			$expires_ts = is_numeric( $expires_meta ) ? (int) $expires_meta : strtotime( $expires_meta . ' 23:59:59 UTC' );
			if ( ! $expires_ts ) {
				continue;
			}

			$user_roles  = (array) ( get_userdata( $user_id )->roles ?? array() );
			$is_supplier = in_array( 'supplier', $user_roles, true );
			$portal_url  = $is_supplier ? home_url( '/supplier-dashboard/' ) : home_url( '/advisor-dashboard/' );
			$plan_info   = class_exists( 'TPD_Tool_Settings' ) ? TPD_Tool_Settings::get_plan( $current_tier ) : array( 'name' => ucfirst( $current_tier ) );
			$plan_name   = $plan_info['name'] ?? ucfirst( $current_tier );
			$user_name   = ! empty( $user->display_name ) ? $user->display_name : 'Member';
			$formatted_expiry = gmdate( 'F j, Y', $expires_ts );

			// 1. Plan has expired -> demote to basic and send expiration notice
			if ( $now > $expires_ts ) {
				self::expire_plan( $user_id, $current_tier, $expires_meta, $expires_ts );
				continue;
			}

			// 2. Plan is expiring within 7 days -> send renewal reminder notice
			$seconds_remaining = $expires_ts - $now;
			if ( $seconds_remaining <= ( 7 * DAY_IN_SECONDS ) ) {
				$reminder_sent = get_user_meta( $user_id, 'tpd_renewal_reminder_sent', true );
				if ( $reminder_sent !== $expires_meta ) {
					update_user_meta( $user_id, 'tpd_renewal_reminder_sent', $expires_meta );

					$days_left = max( 1, (int) ceil( $seconds_remaining / DAY_IN_SECONDS ) );
					$subject   = sprintf(
						__( 'Your Travel Partner Directory %1$s Membership Renews in %2$d Days', 'tpd-tool' ),
						$plan_name,
						$days_left
					);
					$message   = sprintf(
						"Dear %s,\n\nThis is a friendly reminder that your Travel Partner Directory %s membership will expire in %d days (on %s).\n\nTo ensure uninterrupted access to your premium directory features, please visit your portal to renew your membership:\n%s\n\nThank you,\nTravel Partner Directory Team",
						$user_name,
						$plan_name,
						$days_left,
						$formatted_expiry,
						$portal_url
					);
					wp_mail( $user->user_email, $subject, $message, array( 'Content-Type: text/plain; charset=UTF-8' ) );
				}
			}
		}
	}
}

TPD_Tool_Tiers::init();

// Global helper functions
function tpd_get_user_tier( $user_id = null ) {
	return TPD_Tool_Tiers::get_user_tier( $user_id );
}

function tpd_can_user( $feature_slug, $user_id = null ) {
	return TPD_Tool_Tiers::can_user( $feature_slug, $user_id );
}

function tpd_is_enhanced_supplier( $user_id = null ) {
	return TPD_Tool_Tiers::is_enhanced_supplier( $user_id );
}

function tpd_is_listing_enhanced( $listing_id ) {
	return TPD_Tool_Tiers::is_listing_enhanced( $listing_id );
}
