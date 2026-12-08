<?php
/**
 * Frontend Profile & Listing Editor for TPD Tool
 * Enables Travel Advisors and Suppliers to manage their profile pictures,
 * agency logos, banners, brochures, team members, listing content, and dynamic ACF/custom fields
 * directly from the frontend with 100% bi-directional sync to WP Admin CPTs.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TPD_Tool_Profile_Editor {

	public static function init() {
		add_action( 'wp_ajax_tpd_save_advisor_profile', array( __CLASS__, 'ajax_save_advisor_profile' ) );
		add_action( 'wp_ajax_tpd_save_supplier_listing', array( __CLASS__, 'ajax_save_supplier_listing' ) );
		add_action( 'wp_ajax_tpd_create_basic_supplier_listing', array( __CLASS__, 'ajax_create_basic_supplier_listing' ) );
		add_action( 'wp_ajax_tpd_save_supplier_rep_profile', array( __CLASS__, 'ajax_save_supplier_rep_profile' ) );
		add_action( 'wp_ajax_tpd_upload_media_file', array( __CLASS__, 'ajax_upload_media' ) );
		add_action( 'wp_ajax_tpd_submit_claim_listing', array( __CLASS__, 'ajax_submit_claim_listing' ) );
		add_action( 'wp_ajax_tpd_admin_review_claim', array( __CLASS__, 'ajax_review_claim' ) );
		add_action( 'wp_ajax_tpd_manage_team_member', array( __CLASS__, 'ajax_manage_team_member' ) );
		add_action( 'wp_ajax_tpd_remove_team_member', array( __CLASS__, 'ajax_remove_team_member' ) );
		add_action( 'wp_ajax_tpd_delete_supplier_listing', array( __CLASS__, 'ajax_delete_supplier_listing' ) );
		add_action( 'wp_ajax_tpd_get_supplier_listing_data', array( __CLASS__, 'ajax_get_supplier_listing_data' ) );
		add_action( 'wp_ajax_tpd_advisor_review_action', array( __CLASS__, 'ajax_advisor_review_action' ) );
		add_action( 'wp_ajax_tpd_send_social_pack', array( __CLASS__, 'ajax_send_social_pack' ) );
		add_action( 'wp_ajax_tpd_supplier_review_action', array( __CLASS__, 'ajax_supplier_review_action' ) );
		add_action( 'wp_ajax_tpd_submit_support_message', array( __CLASS__, 'ajax_submit_support_message' ) );
	}

	/**
	 * Check whether a user is an Admin for a specific Supplier Listing.
	 * Only Listing Admins (or WP Admins) can access "Manage Your Content".
	 */
	public static function is_user_listing_admin( $listing_id, $user_id ) {
		if ( ! $user_id ) {
			return false;
		}
		if ( TPD_Tool_Roles::is_admin( $user_id ) ) {
			return true;
		}
		$post = get_post( $listing_id );
		if ( ! $post || 'supplier_listing' !== $post->post_type ) {
			return false;
		}
		$assigned_user = (int) get_post_meta( $listing_id, 'tpd_assigned_user', true );
		$admins        = get_post_meta( $listing_id, '_tpd_listing_admins', true );
		$admins_int    = is_array( $admins ) ? array_map( 'intval', $admins ) : array();
		if ( (int) $post->post_author === (int) $user_id || $assigned_user === (int) $user_id || in_array( (int) $user_id, $admins_int, true ) ) {
			return true;
		}
		return false;
	}

	/**
	 * Check whether a supplier user belongs to a listing (either Admin or Virtual Office Team Member).
	 */
	public static function can_user_access_listing( $listing_id, $user_id ) {
		if ( self::is_user_listing_admin( $listing_id, $user_id ) ) {
			return true;
		}
		// Access needs a real link: a connected account (approved request / accepted invite) or a
		// Team Member entry linked to this user ID. A matching email alone no longer grants access.
		if ( class_exists( 'TPD_Tool_Team_Connections' ) && TPD_Tool_Team_Connections::is_connected( $listing_id, $user_id ) ) {
			return true;
		}
		$team = get_post_meta( $listing_id, '_tpd_team_members', true );
		if ( is_array( $team ) ) {
			foreach ( $team as $tm ) {
				if ( ! empty( $tm['user_id'] ) && (int) $tm['user_id'] === (int) $user_id ) {
					return true;
				}
			}
		}
		return false;
	}

	/**
	 * Retrieve Gallery Images for an Advisor or Supplier (Profile & Directory Sync)
	 *
	 * @param int $user_id
	 * @param int $post_id
	 * @return array Array of image URLs
	 */
	public static function get_user_gallery( $user_id, $post_id = 0 ) {
		$gallery = array();
		if ( $post_id > 0 ) {
			$raw = get_post_meta( $post_id, 'tpd_gallery_images', true );
			if ( ! empty( $raw ) ) {
				$gallery = is_array( $raw ) ? $raw : json_decode( $raw, true );
			}
		}
		if ( empty( $gallery ) && $user_id > 0 ) {
			$raw = get_user_meta( $user_id, 'tpd_gallery_images', true );
			if ( ! empty( $raw ) ) {
				$gallery = is_array( $raw ) ? $raw : json_decode( $raw, true );
			}
		}
		return is_array( $gallery ) ? array_values( array_filter( array_map( 'esc_url_raw', $gallery ) ) ) : array();
	}

	/**
	 * AJAX Upload for Profile Headshots, Logos, Banners, Gallery Images, and PDF Brochures
	 */
	public static function ajax_upload_media() {
		$nonce = isset( $_REQUEST['nonce'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['nonce'] ) ) : ( isset( $_REQUEST['_ajax_nonce'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['_ajax_nonce'] ) ) : '' );
		if ( ! wp_verify_nonce( $nonce, 'tpd_nonce' ) && ! wp_verify_nonce( $nonce, 'tpd_admin_nonce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security verification failed (invalid nonce). Please refresh the page.', 'tpd-tool' ) ) );
		}

		$current_user_id = get_current_user_id();
		if ( ! $current_user_id || ! TPD_Tool_Roles::is_account_active( $current_user_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Authentication required.', 'tpd-tool' ) ) );
		}

		if ( empty( $_FILES['file'] ) || empty( $_FILES['file']['name'] ) ) {
			wp_send_json_error( array( 'message' => __( 'No file was uploaded.', 'tpd-tool' ) ) );
		}

		if ( isset( $_FILES['file']['error'] ) && $_FILES['file']['error'] !== UPLOAD_ERR_OK ) {
			$err_msg = __( 'File upload error occurred. Please try again.', 'tpd-tool' );
			switch ( $_FILES['file']['error'] ) {
				case UPLOAD_ERR_INI_SIZE:
				case UPLOAD_ERR_FORM_SIZE:
					$err_msg = __( 'The uploaded file exceeds the maximum allowed upload size.', 'tpd-tool' );
					break;
				case UPLOAD_ERR_PARTIAL:
					$err_msg = __( 'The file was only partially uploaded. Please try again.', 'tpd-tool' );
					break;
				case UPLOAD_ERR_NO_FILE:
					$err_msg = __( 'No file was received. Please select a file.', 'tpd-tool' );
					break;
			}
			wp_send_json_error( array( 'message' => $err_msg ) );
		}

		// Validate file extension and true MIME content against allowed formats (no SVG to prevent Stored XSS)
		$raw_name     = sanitize_file_name( wp_unslash( $_FILES['file']['name'] ) );
		$ext          = strtolower( pathinfo( $raw_name, PATHINFO_EXTENSION ) );
		$allowed_exts = array( 'jpg', 'jpeg', 'jpe', 'png', 'gif', 'webp', 'pdf' );

		if ( ! in_array( $ext, $allowed_exts, true ) ) {
			wp_send_json_error( array( 'message' => __( 'Security Error: Only JPG, PNG, GIF, WEBP images and PDF documents are allowed.', 'tpd-tool' ) ) );
		}

		$allowed_mimes = array(
			'jpg|jpeg|jpe' => 'image/jpeg',
			'png'          => 'image/png',
			'gif'          => 'image/gif',
			'webp'         => 'image/webp',
			'pdf'          => 'application/pdf',
		);

		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';

		$tmp_path = isset( $_FILES['file']['tmp_name'] ) ? (string) $_FILES['file']['tmp_name'] : '';
		$ft_check = $tmp_path ? wp_check_filetype_and_ext( $tmp_path, $raw_name, $allowed_mimes ) : array();
		if ( empty( $ft_check['ext'] ) || empty( $ft_check['type'] ) ) {
			wp_send_json_error( array( 'message' => __( 'Security Error: Uploaded file content does not match an allowed image or PDF format.', 'tpd-tool' ) ) );
		}

		$upload_overrides = array(
			'test_form' => false,
			'mimes'     => $allowed_mimes,
		);

		$allow_upload_cap = static function( $allcaps ) {
			$allcaps['upload_files'] = true;
			return $allcaps;
		};
		add_filter( 'user_has_cap', $allow_upload_cap );

		try {
			$attachment_id = media_handle_upload( 'file', 0, array(), $upload_overrides );
			$url           = '';

			if ( is_wp_error( $attachment_id ) ) {
				// Fallback: direct wp_handle_upload in case media_handle_upload failed
				$file = wp_handle_upload( $_FILES['file'], $upload_overrides );
				if ( isset( $file['error'] ) ) {
					wp_send_json_error( array( 'message' => $file['error'] ) );
				}
				$url = ! empty( $file['url'] ) ? $file['url'] : '';
				$attachment = array(
					'post_mime_type' => ! empty( $file['type'] ) ? $file['type'] : 'image/jpeg',
					'guid'           => $url,
					'post_title'     => preg_replace( '/\.[^.]+$/', '', basename( $raw_name ) ),
					'post_content'   => '',
					'post_status'    => 'inherit',
					'post_author'    => $current_user_id,
				);
				$attach_id = wp_insert_attachment( $attachment, $file['file'] );
				if ( ! is_wp_error( $attach_id ) && $attach_id > 0 ) {
					$attach_data = wp_generate_attachment_metadata( $attach_id, $file['file'] );
					wp_update_attachment_metadata( $attach_id, $attach_data );
					$attachment_id = $attach_id;
				}
			} else {
				$url = wp_get_attachment_url( $attachment_id );
			}
		} finally {
			remove_filter( 'user_has_cap', $allow_upload_cap );
		}

		if ( empty( $url ) ) {
			wp_send_json_error( array( 'message' => __( 'Could not process media file URL.', 'tpd-tool' ) ) );
		}

		wp_send_json_success( array(
			'attachment_id' => (int) $attachment_id,
			'url'           => esc_url_raw( $url ),
			'message'       => __( 'File uploaded successfully!', 'tpd-tool' ),
		) );
	}

	/**
	 * AJAX: Save Advisor Profile Updates (Bi-Directionally Synced with travel_advisor CPT & ACF)
	 */
	public static function ajax_save_advisor_profile() {
		check_ajax_referer( 'tpd_nonce', 'nonce' );

		$user_id = get_current_user_id();
		if ( ! $user_id || ! TPD_Tool_Roles::is_account_active( $user_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Authentication required.', 'tpd-tool' ) ) );
		}
		if ( ! TPD_Tool_Roles::is_advisor( $user_id ) && ! TPD_Tool_Roles::is_admin( $user_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized: Travel Advisor role required.', 'tpd-tool' ) ) );
		}

		$first_name         = isset( $_POST['first_name'] ) ? sanitize_text_field( wp_unslash( $_POST['first_name'] ) ) : '';
		$last_name          = isset( $_POST['last_name'] ) ? sanitize_text_field( wp_unslash( $_POST['last_name'] ) ) : '';
		$display_name       = trim( $first_name . ' ' . $last_name );
		$phone_code         = isset( $_POST['phone_country_code'] ) ? sanitize_text_field( wp_unslash( $_POST['phone_country_code'] ) ) : '';
		$raw_phone          = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
		$phone              = trim( ( $phone_code && 0 !== strpos( $raw_phone, '+' ) ? $phone_code . ' ' : '' ) . $raw_phone );
		$email              = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$profile_handle     = isset( $_POST['profile_handle'] ) ? sanitize_text_field( wp_unslash( $_POST['profile_handle'] ) ) : '';
		$agency_name        = isset( $_POST['agency_name'] ) ? sanitize_text_field( wp_unslash( $_POST['agency_name'] ) ) : '';
		$agency_address     = isset( $_POST['agency_address'] ) ? sanitize_text_field( wp_unslash( $_POST['agency_address'] ) ) : '';
		$location           = isset( $_POST['location'] ) ? sanitize_text_field( wp_unslash( $_POST['location'] ) ) : '';
		$website            = isset( $_POST['website'] ) ? esc_url_raw( wp_unslash( $_POST['website'] ) ) : '';

		$business_structure = isset( $_POST['business_structure'] ) ? sanitize_text_field( wp_unslash( $_POST['business_structure'] ) ) : '';
		$role_other         = isset( $_POST['role_other'] ) ? sanitize_text_field( wp_unslash( $_POST['role_other'] ) ) : '';
		if ( 'Other' === $business_structure && '' !== $role_other ) {
			$business_structure = $role_other;
		}
		$agency_structure       = isset( $_POST['agency_structure'] ) ? sanitize_text_field( wp_unslash( $_POST['agency_structure'] ) ) : '';
		$agency_structure_other = isset( $_POST['agency_structure_other'] ) ? sanitize_text_field( wp_unslash( $_POST['agency_structure_other'] ) ) : '';
		if ( 'Other' === $agency_structure && '' !== $agency_structure_other ) {
			$agency_structure = $agency_structure_other;
		}
		$agency_advisors_cnt = isset( $_POST['agency_advisors_count'] ) ? sanitize_text_field( wp_unslash( $_POST['agency_advisors_count'] ) ) : '';
		$agency_sales_volume = isset( $_POST['agency_sales_volume'] ) ? sanitize_text_field( wp_unslash( $_POST['agency_sales_volume'] ) ) : '';

		$has_consortia   = ! empty( $_POST['has_consortia'] ) ? 'yes' : 'no';
		$consortia       = isset( $_POST['consortia'] ) ? sanitize_text_field( wp_unslash( $_POST['consortia'] ) ) : '';
		$consortia_other = isset( $_POST['consortia_other'] ) ? sanitize_text_field( wp_unslash( $_POST['consortia_other'] ) ) : '';
		if ( 'Other' === $consortia && '' !== $consortia_other ) {
			$consortia = $consortia_other;
		}
		if ( isset( $_POST['has_consortia_present'] ) && 'no' === $has_consortia ) {
			$consortia = '';
		}

		$has_host          = isset( $_POST['has_host_present'] ) ? ( ! empty( $_POST['has_host'] ) ? 'yes' : 'no' ) : ( isset( $_POST['has_host'] ) ? sanitize_text_field( wp_unslash( $_POST['has_host'] ) ) : 'yes' );
		$host_agency       = isset( $_POST['host_agency'] ) ? sanitize_text_field( wp_unslash( $_POST['host_agency'] ) ) : '';
		$host_agency_other = isset( $_POST['host_agency_other'] ) ? sanitize_text_field( wp_unslash( $_POST['host_agency_other'] ) ) : '';
		if ( 'Other' === $host_agency && '' !== $host_agency_other ) {
			$host_agency = $host_agency_other;
		}
		if ( 'no' === $has_host ) {
			$host_agency = '';
		}

		$has_franchise   = ! empty( $_POST['has_franchise'] ) ? 'yes' : 'no';
		$franchise       = isset( $_POST['franchise'] ) ? sanitize_text_field( wp_unslash( $_POST['franchise'] ) ) : '';
		$franchise_other = isset( $_POST['franchise_other'] ) ? sanitize_text_field( wp_unslash( $_POST['franchise_other'] ) ) : '';
		if ( 'Other' === $franchise && '' !== $franchise_other ) {
			$franchise = $franchise_other;
		}
		if ( isset( $_POST['has_franchise_present'] ) && 'no' === $has_franchise ) {
			$franchise = '';
		}

		$parse_yn = function( $key, $default = 'no' ) {
			if ( ! isset( $_POST[ $key ] ) ) {
				return $default;
			}
			$v = strtolower( sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) );
			if ( '' === $v ) {
				return $default;
			}
			return in_array( $v, array( '1', 'yes', 'true', 'on' ), true ) ? 'yes' : 'no';
		};
		$list_consortia = $parse_yn( 'list_consortia', 'no' );
		$list_host      = $parse_yn( 'list_host', 'no' );
		$list_franchise = $parse_yn( 'list_franchise', 'no' );

		$adv_limits_pre = class_exists( 'TPD_Tool_Tiers' ) ? TPD_Tool_Tiers::get_advisor_limits( $user_id ) : array( 'max_specialties' => 5 );
		$max_spec_cap   = max( 1, (int) ( $adv_limits_pre['max_specialties'] ?? 5 ) );

		$clia_num           = ( isset( $_POST['acc_clia_present'] ) && empty( $_POST['acc_clia_checked'] ) ) ? '' : ( isset( $_POST['clia_number'] ) ? sanitize_text_field( wp_unslash( $_POST['clia_number'] ) ) : '' );
		$iata_num           = ( isset( $_POST['acc_iata_present'] ) && empty( $_POST['acc_iata_checked'] ) ) ? '' : ( isset( $_POST['iata_number'] ) ? sanitize_text_field( wp_unslash( $_POST['iata_number'] ) ) : '' );
		$arc_num            = ( isset( $_POST['acc_arc_present'] ) && empty( $_POST['acc_arc_checked'] ) ) ? '' : ( isset( $_POST['arc_number'] ) ? sanitize_text_field( wp_unslash( $_POST['arc_number'] ) ) : '' );
		$true_num           = ( isset( $_POST['acc_true_present'] ) && empty( $_POST['acc_true_checked'] ) ) ? '' : ( isset( $_POST['true_number'] ) ? sanitize_text_field( wp_unslash( $_POST['true_number'] ) ) : '' );
		$about_me_title     = isset( $_POST['about_me_title'] ) ? sanitize_text_field( wp_unslash( $_POST['about_me_title'] ) ) : '';
		$bio                = isset( $_POST['bio'] ) ? wp_kses_post( wp_unslash( $_POST['bio'] ) ) : '';
		$review_description = isset( $_POST['review_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['review_description'] ) ) : '';
		$adjectives         = isset( $_POST['adjectives'] ) ? sanitize_text_field( wp_unslash( $_POST['adjectives'] ) ) : '';
		$consultation_fee   = isset( $_POST['consultation_fee'] ) ? sanitize_text_field( wp_unslash( $_POST['consultation_fee'] ) ) : 'yes';
		$years_experience   = isset( $_POST['years_experience'] ) ? sanitize_text_field( wp_unslash( $_POST['years_experience'] ) ) : '';
		$group_travel_spec  = isset( $_POST['group_travel_spec'] ) ? sanitize_text_field( wp_unslash( $_POST['group_travel_spec'] ) ) : '';
		$clients_per_year   = isset( $_POST['clients_per_year'] ) ? sanitize_text_field( wp_unslash( $_POST['clients_per_year'] ) ) : '';
		$sales_volume       = isset( $_POST['sales_volume'] ) ? sanitize_text_field( wp_unslash( $_POST['sales_volume'] ) ) : '';
		$sales_volume_goal  = isset( $_POST['sales_volume_goal'] ) ? sanitize_text_field( wp_unslash( $_POST['sales_volume_goal'] ) ) : '';
		if ( isset( $_POST['preferred_suppliers_list'] ) && is_array( $_POST['preferred_suppliers_list'] ) ) {
			$supp_arr       = array_slice( array_values( array_filter( array_map( 'sanitize_text_field', wp_unslash( $_POST['preferred_suppliers_list'] ) ) ) ), 0, $max_spec_cap );
			$pref_suppliers = implode( ', ', $supp_arr );
		} else {
			$raw_supp       = isset( $_POST['preferred_suppliers'] ) ? sanitize_text_field( wp_unslash( $_POST['preferred_suppliers'] ) ) : '';
			$supp_parts     = array_slice( array_values( array_filter( array_map( 'trim', explode( ',', $raw_supp ) ) ) ), 0, $max_spec_cap );
			$pref_suppliers = implode( ', ', $supp_parts );
		}
		$travel_types       = isset( $_POST['travel_types'] ) ? sanitize_text_field( wp_unslash( $_POST['travel_types'] ) ) : '';
		$home_airports      = isset( $_POST['home_airports'] ) ? sanitize_text_field( wp_unslash( $_POST['home_airports'] ) ) : '';
		$country            = isset( $_POST['country'] ) ? sanitize_text_field( wp_unslash( $_POST['country'] ) ) : 'United States';
		$accolades          = isset( $_POST['accolades'] ) ? sanitize_text_field( wp_unslash( $_POST['accolades'] ) ) : '';
		$portfolio          = isset( $_POST['portfolio_highlights'] ) ? sanitize_textarea_field( wp_unslash( $_POST['portfolio_highlights'] ) ) : '';
		$social_facebook    = isset( $_POST['social_facebook'] ) ? esc_url_raw( wp_unslash( $_POST['social_facebook'] ) ) : '';
		$social_twitter     = isset( $_POST['social_twitter'] ) ? esc_url_raw( wp_unslash( $_POST['social_twitter'] ) ) : '';
		$social_youtube     = isset( $_POST['social_youtube'] ) ? esc_url_raw( wp_unslash( $_POST['social_youtube'] ) ) : '';
		$social_instagram   = isset( $_POST['social_instagram'] ) ? esc_url_raw( wp_unslash( $_POST['social_instagram'] ) ) : '';
		$social_tiktok      = isset( $_POST['social_tiktok'] ) ? esc_url_raw( wp_unslash( $_POST['social_tiktok'] ) ) : '';
		$social_linkedin    = isset( $_POST['social_linkedin'] ) ? esc_url_raw( wp_unslash( $_POST['social_linkedin'] ) ) : '';
		$headshot_url       = isset( $_POST['headshot_url'] ) ? esc_url_raw( wp_unslash( $_POST['headshot_url'] ) ) : '';
		$logo_url           = isset( $_POST['logo_url'] ) ? esc_url_raw( wp_unslash( $_POST['logo_url'] ) ) : '';
		$banner_url         = isset( $_POST['banner_url'] ) ? esc_url_raw( wp_unslash( $_POST['banner_url'] ) ) : '';
		if ( ! empty( $_POST['preset_banner_choice'] ) && empty( $banner_url ) ) {
			$banner_url = esc_url_raw( wp_unslash( $_POST['preset_banner_choice'] ) );
		}

		$adv_limits = class_exists( 'TPD_Tool_Tiers' ) ? TPD_Tool_Tiers::get_advisor_limits( $user_id ) : array( 'max_specialties' => 5 );
		$max_specs  = isset( $adv_limits['max_specialties'] ) ? (int) $adv_limits['max_specialties'] : 5;

		// Enforce preferred suppliers limit on comma-separated list
		if ( '' !== $pref_suppliers ) {
			$ps_parts = array_values( array_filter( array_map( 'trim', explode( ',', $pref_suppliers ) ) ) );
			if ( count( $ps_parts ) > $max_specs ) {
				$ps_parts = array_slice( $ps_parts, 0, $max_specs );
			}
			$pref_suppliers = implode( ', ', $ps_parts );
		}

		// Update WP User
		$user_data = array( 'ID' => $user_id );
		if ( $first_name ) $user_data['first_name'] = $first_name;
		if ( $last_name ) $user_data['last_name'] = $last_name;
		if ( $display_name ) $user_data['display_name'] = $display_name;
		if ( $email && is_email( $email ) ) $user_data['user_email'] = $email;
		wp_update_user( $user_data );

		// Update user meta
		if ( $headshot_url ) update_user_meta( $user_id, 'tpd_headshot_url', $headshot_url );
		if ( isset( $_POST['logo_url'] ) ) update_user_meta( $user_id, 'tpd_logo_url', $logo_url );
		if ( isset( $_POST['banner_url'] ) ) update_user_meta( $user_id, 'tpd_banner_url', $banner_url );
		update_user_meta( $user_id, 'tpd_profile_handle', $profile_handle );
		if ( $phone_code ) update_user_meta( $user_id, 'tpd_phone_country_code', $phone_code );
		update_user_meta( $user_id, 'tpd_phone', $phone );
		update_user_meta( $user_id, 'tpd_agency_name', $agency_name );
		update_user_meta( $user_id, 'tpd_agency_address', $agency_address );
		update_user_meta( $user_id, 'tpd_location', $location );
		update_user_meta( $user_id, 'tpd_website', $website );
		update_user_meta( $user_id, 'tpd_business_structure', $business_structure );
		update_user_meta( $user_id, 'tpd_agency_structure', $agency_structure );
		update_user_meta( $user_id, 'tpd_agency_advisors_count', $agency_advisors_cnt );
		update_user_meta( $user_id, 'tpd_agency_sales_volume', $agency_sales_volume );
		update_user_meta( $user_id, 'tpd_has_consortia', $has_consortia );
		update_user_meta( $user_id, 'tpd_consortia', $consortia );
		update_user_meta( $user_id, 'tpd_has_host', $has_host );
		update_user_meta( $user_id, 'tpd_host_agency', $host_agency );
		update_user_meta( $user_id, 'tpd_has_franchise', $has_franchise );
		update_user_meta( $user_id, 'tpd_franchise', $franchise );
		if ( isset( $_POST['my_listing_flags_present'] ) ) {
			update_user_meta( $user_id, 'tpd_list_consortia', $list_consortia );
			update_user_meta( $user_id, 'tpd_list_host', $list_host );
			update_user_meta( $user_id, 'tpd_list_franchise', $list_franchise );
		}
		update_user_meta( $user_id, 'tpd_clia_num', $clia_num );
		update_user_meta( $user_id, 'tpd_iata_num', $iata_num );
		update_user_meta( $user_id, 'tpd_arc_num', $arc_num );
		update_user_meta( $user_id, 'tpd_true_num', $true_num );
		update_user_meta( $user_id, 'tpd_about_me_title', $about_me_title );
		update_user_meta( $user_id, 'tpd_review_description', $review_description );
		if ( ! empty( $adv_limits['adjectives'] ) && isset( $_POST['adjectives'] ) ) {
			update_user_meta( $user_id, 'tpd_adjectives', $adjectives );
		}
		update_user_meta( $user_id, 'tpd_consultation_fee', $consultation_fee );
		update_user_meta( $user_id, 'tpd_years_experience', $years_experience );
		update_user_meta( $user_id, 'tpd_group_travel_spec', $group_travel_spec );
		update_user_meta( $user_id, 'tpd_clients_per_year', $clients_per_year );
		update_user_meta( $user_id, 'tpd_personal_sales_volume', $sales_volume );
		update_user_meta( $user_id, 'tpd_sales_volume_goal', $sales_volume_goal );
		update_user_meta( $user_id, 'tpd_preferred_suppliers', $pref_suppliers );
		update_user_meta( $user_id, 'tpd_travel_types', $travel_types );
		update_user_meta( $user_id, 'tpd_home_airports', $home_airports );
		update_user_meta( $user_id, 'tpd_country', $country );
		update_user_meta( $user_id, 'tpd_accolades', $accolades );
		update_user_meta( $user_id, 'tpd_portfolio_highlights', $portfolio );
		update_user_meta( $user_id, 'tpd_social_facebook', $social_facebook );
		update_user_meta( $user_id, 'tpd_social_twitter', $social_twitter );
		update_user_meta( $user_id, 'tpd_social_youtube', $social_youtube );
		update_user_meta( $user_id, 'tpd_social_instagram', $social_instagram );
		update_user_meta( $user_id, 'tpd_social_tiktok', $social_tiktok );
		update_user_meta( $user_id, 'tpd_social_linkedin', $social_linkedin );

		// Find or create paired travel_advisor CPT
		$query = get_posts( array(
			'post_type'      => 'travel_advisor',
			'posts_per_page' => 1,
			'meta_key'       => 'tpd_assigned_user',
			'meta_value'     => $user_id,
			'fields'         => 'ids',
		) );

		if ( empty( $query ) ) {
			$post_id = wp_insert_post( array(
				'post_type'    => 'travel_advisor',
				'post_title'   => $display_name ?: 'Travel Advisor',
				'post_name'    => sanitize_title( $profile_handle ?: $display_name ),
				'post_content' => $bio,
				'post_status'  => 'publish',
				'post_author'  => $user_id,
			) );
			update_post_meta( $post_id, 'tpd_assigned_user', $user_id );
		} else {
			$post_id = $query[0];
			$upd_post = array(
				'ID'           => $post_id,
				'post_title'   => $display_name ?: get_the_title( $post_id ),
				'post_content' => $bio,
			);
			if ( $profile_handle ) {
				$upd_post['post_name'] = sanitize_title( $profile_handle );
			}
			wp_update_post( $upd_post );
		}

		if ( $post_id && ! is_wp_error( $post_id ) ) {
			update_post_meta( $post_id, 'tpd_profile_handle', $profile_handle );
			update_post_meta( $post_id, 'tpd_agency_name', $agency_name );
			update_post_meta( $post_id, 'tpd_agency_address', $agency_address );
			update_post_meta( $post_id, 'tpd_phone', $phone );
			update_post_meta( $post_id, 'tpd_location', $location );
			update_post_meta( $post_id, 'tpd_website', $website );
			update_post_meta( $post_id, 'tpd_has_host', $has_host );
			update_post_meta( $post_id, 'tpd_consortia', $consortia );
			update_post_meta( $post_id, 'tpd_host_agency', $host_agency );
			update_post_meta( $post_id, 'tpd_clia_number', $clia_num );
			update_post_meta( $post_id, 'tpd_iata_number', $iata_num );
			update_post_meta( $post_id, 'tpd_arc_number', $arc_num );
			update_post_meta( $post_id, 'tpd_true_number', $true_num );
			update_post_meta( $post_id, 'tpd_consultation_fee', $consultation_fee );
			update_post_meta( $post_id, 'tpd_years_experience', $years_experience );
			update_post_meta( $post_id, 'tpd_group_travel_spec', $group_travel_spec );
			update_post_meta( $post_id, 'tpd_clients_per_year', $clients_per_year );
			update_post_meta( $post_id, 'tpd_personal_sales_volume', $sales_volume );
			update_post_meta( $post_id, 'tpd_sales_volume_goal', $sales_volume_goal );
			update_post_meta( $post_id, 'tpd_preferred_suppliers', $pref_suppliers );
			update_post_meta( $post_id, 'tpd_travel_types', $travel_types );
			update_post_meta( $post_id, 'tpd_home_airports', $home_airports );
			update_post_meta( $post_id, 'tpd_country', $country );
			update_post_meta( $post_id, 'tpd_accolades', $accolades );
			update_post_meta( $post_id, 'tpd_portfolio_highlights', $portfolio );
			update_post_meta( $post_id, 'tpd_social_facebook', $social_facebook );
			update_post_meta( $post_id, 'tpd_social_twitter', $social_twitter );
			update_post_meta( $post_id, 'tpd_social_youtube', $social_youtube );
			update_post_meta( $post_id, 'tpd_social_instagram', $social_instagram );
			update_post_meta( $post_id, 'tpd_social_tiktok', $social_tiktok );
			update_post_meta( $post_id, 'tpd_social_linkedin', $social_linkedin );
			if ( $headshot_url ) {
				update_post_meta( $post_id, 'tpd_headshot_url', $headshot_url );
				update_user_meta( $user_id, 'tpd_headshot_url', $headshot_url );
				update_user_meta( $user_id, 'tpd_avatar_url', $headshot_url );
			}
			if ( isset( $_POST['logo_url'] ) ) {
				update_post_meta( $post_id, 'tpd_logo_url', $logo_url );
				update_user_meta( $user_id, 'tpd_logo_url', $logo_url );
			}
			if ( isset( $_POST['banner_url'] ) ) {
				update_post_meta( $post_id, 'tpd_banner_url', $banner_url );
				update_user_meta( $user_id, 'tpd_banner_url', $banner_url );
			}

			// Save Travel Advisor Gallery Images
			$gallery_imgs = array();
			if ( isset( $_POST['gallery_images_json'] ) ) {
				$dec = json_decode( wp_unslash( $_POST['gallery_images_json'] ), true );
				if ( is_array( $dec ) ) {
					$gallery_imgs = array_map( 'esc_url_raw', $dec );
				}
			} elseif ( isset( $_POST['gallery_images'] ) && is_array( $_POST['gallery_images'] ) ) {
				$gallery_imgs = array_map( 'esc_url_raw', wp_unslash( $_POST['gallery_images'] ) );
			}
			$gallery_imgs = array_values( array_filter( $gallery_imgs ) );
			if ( isset( $_POST['gallery_images_json'] ) || isset( $_POST['gallery_images'] ) ) {
				update_user_meta( $user_id, 'tpd_gallery_images', $gallery_imgs );
				update_post_meta( $post_id, 'tpd_gallery_images', $gallery_imgs );
			}

			if ( isset( $_POST['destinations'] ) ) {
				$dests = array_slice( array_map( 'sanitize_text_field', (array) $_POST['destinations'] ), 0, $max_specs );
				wp_set_object_terms( $post_id, $dests, 'travel_destination' );
			}
			if ( isset( $_POST['travel_styles'] ) ) {
				$styles = array_slice( array_map( 'sanitize_text_field', (array) $_POST['travel_styles'] ), 0, $max_specs );
				wp_set_object_terms( $post_id, $styles, 'travel_style' );
			}

			// Sync extended 12-tab data with tier caps enforced server-side
			update_post_meta( $post_id, 'tpd_business_structure', $business_structure );
			update_post_meta( $post_id, 'tpd_agency_structure', $agency_structure );
			update_post_meta( $post_id, 'tpd_agency_advisors_count', $agency_advisors_cnt );
			update_post_meta( $post_id, 'tpd_agency_sales_volume', $agency_sales_volume );
			update_post_meta( $post_id, 'tpd_has_consortia', $has_consortia );
			update_post_meta( $post_id, 'tpd_has_franchise', $has_franchise );
			update_post_meta( $post_id, 'tpd_franchise', $franchise );
			update_post_meta( $post_id, 'tpd_about_me_title', $about_me_title );
			update_post_meta( $post_id, 'tpd_review_description', $review_description );
			if ( isset( $_POST['my_listing_flags_present'] ) ) {
				update_post_meta( $post_id, 'tpd_list_consortia', $list_consortia );
				update_post_meta( $post_id, 'tpd_list_host', $list_host );
				update_post_meta( $post_id, 'tpd_list_franchise', $list_franchise );
			}
			if ( ! empty( $adv_limits['adjectives'] ) && isset( $_POST['adjectives'] ) ) {
				update_post_meta( $post_id, 'tpd_adjectives', $adjectives );
			}

			// Standard / Premium Tab 4: Certifications, Conferences, Memberships & Associations
			if ( ! empty( $adv_limits['tab_certifications'] ) ) {
				if ( isset( $_POST['certifications_notes'] ) ) {
					update_post_meta( $post_id, 'tpd_certifications_notes', sanitize_textarea_field( wp_unslash( $_POST['certifications_notes'] ) ) );
				}
				if ( isset( $_POST['conferences_attended'] ) ) {
					update_post_meta( $post_id, 'tpd_conferences_attended', sanitize_textarea_field( wp_unslash( $_POST['conferences_attended'] ) ) );
				}
				if ( isset( $_POST['memberships_list'] ) ) {
					update_post_meta( $post_id, 'tpd_memberships_list', sanitize_textarea_field( wp_unslash( $_POST['memberships_list'] ) ) );
				}
			}

			// Standard / Premium Tab 5: Current Promotions
			if ( ! empty( $adv_limits['tab_promotions'] ) && isset( $_POST['advisor_promotions_json'] ) ) {
				$raw_p = json_decode( wp_unslash( $_POST['advisor_promotions_json'] ), true );
				$clean_p = array();
				if ( is_array( $raw_p ) ) {
					foreach ( $raw_p as $pr ) {
						if ( ! empty( $pr['title'] ) ) {
							$clean_p[] = array(
								'title'   => sanitize_text_field( $pr['title'] ),
								'dates'   => sanitize_text_field( $pr['dates'] ?? '' ),
								'details' => sanitize_textarea_field( $pr['details'] ?? '' ),
							);
						}
					}
				}
				update_post_meta( $post_id, 'tpd_advisor_promotions', $clean_p );
			}

			// Standard (5 blogs x 1 photo) / Premium (20 blogs x 10 photos) Tab 6: Travel Journal (Blogs)
			if ( ! empty( $adv_limits['tab_blogs'] ) && isset( $_POST['advisor_blogs_json'] ) ) {
				$raw_b   = json_decode( wp_unslash( $_POST['advisor_blogs_json'] ), true );
				$clean_b = array();
				$max_b   = (int) ( $adv_limits['max_blogs'] ?? 5 );
				$max_bp  = (int) ( $adv_limits['max_photos_per_blog'] ?? 1 );
				if ( is_array( $raw_b ) ) {
					foreach ( array_slice( $raw_b, 0, $max_b ) as $bl ) {
						if ( ! empty( $bl['title'] ) ) {
							$photos = array();
							if ( ! empty( $bl['photos'] ) && is_array( $bl['photos'] ) ) {
								$photos = array_slice( array_values( array_filter( array_map( 'esc_url_raw', $bl['photos'] ) ) ), 0, $max_bp );
							}
							$clean_b[] = array(
								'title'   => sanitize_text_field( $bl['title'] ),
								'content' => wp_kses_post( $bl['content'] ?? '' ),
								'photos'  => $photos,
							);
						}
					}
				}
				update_post_meta( $post_id, 'tpd_advisor_blogs', $clean_b );
			}

			// Standard (1 video, 5 albums x 10 photos) / Premium (5 videos, 10 albums x 20 photos) Tab 7: Travel Highlights
			if ( ! empty( $adv_limits['tab_highlights'] ) ) {
				if ( isset( $_POST['highlight_videos_json'] ) ) {
					$raw_v   = json_decode( wp_unslash( $_POST['highlight_videos_json'] ), true );
					$clean_v = array();
					$max_v   = (int) ( $adv_limits['max_highlight_videos'] ?? 1 );
					if ( is_array( $raw_v ) ) {
						foreach ( array_slice( $raw_v, 0, $max_v ) as $vd ) {
							if ( ! empty( $vd['url'] ) ) {
								$clean_v[] = array(
									'title' => sanitize_text_field( $vd['title'] ?? '' ),
									'url'   => esc_url_raw( $vd['url'] ),
								);
							}
						}
					}
					update_post_meta( $post_id, 'tpd_highlight_videos', $clean_v );
				}
				if ( isset( $_POST['highlight_albums_json'] ) ) {
					$raw_a   = json_decode( wp_unslash( $_POST['highlight_albums_json'] ), true );
					$clean_a = array();
					$max_a   = (int) ( $adv_limits['max_highlight_albums'] ?? 5 );
					$max_ap  = (int) ( $adv_limits['max_photos_per_album'] ?? 10 );
					if ( is_array( $raw_a ) ) {
						foreach ( array_slice( $raw_a, 0, $max_a ) as $al ) {
							if ( ! empty( $al['title'] ) ) {
								$photos = array();
								if ( ! empty( $al['photos'] ) && is_array( $al['photos'] ) ) {
									$photos = array_slice( array_values( array_filter( array_map( 'esc_url_raw', $al['photos'] ) ) ), 0, $max_ap );
								}
								$clean_a[] = array(
									'title'  => sanitize_text_field( $al['title'] ),
									'photos' => $photos,
								);
							}
						}
					}
					update_post_meta( $post_id, 'tpd_highlight_albums', $clean_a );
				}
			}

			// Standard / Premium Tab 8: FAQs
			if ( ! empty( $adv_limits['tab_faqs'] ) && isset( $_POST['advisor_faqs_json'] ) ) {
				$raw_f   = json_decode( wp_unslash( $_POST['advisor_faqs_json'] ), true );
				$clean_f = array();
				if ( is_array( $raw_f ) ) {
					foreach ( $raw_f as $fq ) {
						if ( ! empty( $fq['question'] ) ) {
							$clean_f[] = array(
								'question' => sanitize_text_field( $fq['question'] ),
								'answer'   => wp_kses_post( $fq['answer'] ?? '' ),
							);
						}
					}
				}
				update_post_meta( $post_id, 'tpd_advisor_faqs', $clean_f );
			}

			// Premium ONLY Tab 9: Group Pages
			if ( ! empty( $adv_limits['tab_group_pages'] ) && isset( $_POST['group_pages_json'] ) ) {
				$raw_g   = json_decode( wp_unslash( $_POST['group_pages_json'] ), true );
				$clean_g = array();
				if ( is_array( $raw_g ) ) {
					foreach ( $raw_g as $gp ) {
						if ( ! empty( $gp['title'] ) ) {
							$clean_g[] = array(
								'title'       => sanitize_text_field( $gp['title'] ),
								'destination' => sanitize_text_field( $gp['destination'] ?? '' ),
								'dates'       => sanitize_text_field( $gp['dates'] ?? '' ),
								'summary'     => sanitize_textarea_field( $gp['summary'] ?? '' ),
								'inquiry_form'=> ! empty( $gp['inquiry_form'] ) ? 1 : 0,
							);
						}
					}
				}
				update_post_meta( $post_id, 'tpd_group_pages', $clean_g );
			}

			// Premium ONLY Tab 10: Custom Links
			if ( ! empty( $adv_limits['tab_custom_links'] ) && isset( $_POST['custom_links_json'] ) ) {
				$raw_l   = json_decode( wp_unslash( $_POST['custom_links_json'] ), true );
				$clean_l = array();
				if ( is_array( $raw_l ) ) {
					foreach ( $raw_l as $cl ) {
						if ( ! empty( $cl['label'] ) && ! empty( $cl['url'] ) ) {
							$clean_l[] = array(
								'label' => sanitize_text_field( $cl['label'] ),
								'url'   => esc_url_raw( $cl['url'] ),
							);
						}
					}
				}
				update_post_meta( $post_id, 'tpd_custom_links', $clean_l );
			}

			// Premium ONLY Tab 12: Additional Add-ons
			if ( ! empty( $adv_limits['tab_additional'] ) ) {
				$addon_keys = array(
					'recent_trips_taken'       => 'tpd_recent_trips_taken',
					'upcoming_trips'           => 'tpd_upcoming_trips',
					'travel_styles_notes'      => 'tpd_travel_styles_notes',
					'recent_trips_planned'     => 'tpd_recent_trips_planned',
					'destination_expertise_map'=> 'tpd_destination_expertise_map',
					'travel_tips'              => 'tpd_travel_tips',
					'ideal_traveler'           => 'tpd_ideal_traveler',
				);
				foreach ( $addon_keys as $post_k => $meta_k ) {
					if ( isset( $_POST[ $post_k ] ) ) {
						update_post_meta( $post_id, $meta_k, sanitize_textarea_field( wp_unslash( $_POST[ $post_k ] ) ) );
					}
				}
			}

			// Save Dynamic ACF & Admin Custom Fields
			if ( class_exists( 'TPD_Tool_CPT' ) ) {
				TPD_Tool_CPT::save_dynamic_fields_submission( 'travel_advisor', $post_id, $user_id );
			}
		}

		$listing_status = self::get_advisor_listing_status( $user_id, isset( $post_id ) ? (int) $post_id : 0 );

		wp_send_json_success( array(
			'message'        => __( 'Account Info & Directory Profile updated and synced!', 'tpd-tool' ),
			'display_name'   => $display_name,
			'headshot_url'   => $headshot_url,
			'logo_url'       => $logo_url,
			'listing_status' => $listing_status,
		) );
	}

	/**
	 * AJAX: Advisor Reply or Dispute Action on Directory Reviews (Tab 11)
	 * Basic: read-only, Standard: reply/engage, Premium Annual: reply + up to 5 disputes/year.
	 */
	public static function ajax_advisor_review_action() {
		check_ajax_referer( 'tpd_nonce', 'nonce' );

		$user_id = get_current_user_id();
		if ( ! $user_id || ! TPD_Tool_Roles::is_account_active( $user_id ) || ! TPD_Tool_Roles::is_advisor( $user_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Authentication required.', 'tpd-tool' ) ) );
		}

		$limits    = class_exists( 'TPD_Tool_Tiers' ) ? TPD_Tool_Tiers::get_advisor_limits( $user_id ) : array( 'reviews_mode' => 'readonly', 'max_disputes_year' => 0 );
		$mode      = $limits['reviews_mode'] ?? 'readonly';
		$op        = isset( $_POST['review_op'] ) ? sanitize_key( wp_unslash( $_POST['review_op'] ) ) : 'reply';
		$review_id = isset( $_POST['review_id'] ) ? sanitize_key( wp_unslash( $_POST['review_id'] ) ) : '';
		$note      = isset( $_POST['note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['note'] ) ) : '';

		if ( 'readonly' === $mode ) {
			wp_send_json_error( array( 'message' => __( 'Review replies require a Standard or Premium membership plan.', 'tpd-tool' ) ) );
		}

		if ( '' === $note ) {
			wp_send_json_error( array( 'message' => __( 'Please enter a response or dispute reason.', 'tpd-tool' ) ) );
		}

		if ( 'dispute' === $op ) {
			$max_d = (int) ( $limits['max_disputes_year'] ?? 0 );
			if ( 'dispute' !== $mode || $max_d <= 0 ) {
				wp_send_json_error( array( 'message' => __( 'Review disputes are available exclusively on the Annual Premium plan (max 5/year).', 'tpd-tool' ) ) );
			}
			$yr_key = 'tpd_disputes_used_' . gmdate( 'Y' );
			$used   = (int) get_user_meta( $user_id, $yr_key, true );
			if ( $used >= $max_d ) {
				wp_send_json_error( array( 'message' => sprintf( __( 'Annual dispute limit reached (%d / %d used this year).', 'tpd-tool' ), $used, $max_d ) ) );
			}
			update_user_meta( $user_id, $yr_key, $used + 1 );
			wp_mail(
				get_option( 'admin_email' ),
				'[TPD Review Dispute] Advisor #' . $user_id . ' (' . $review_id . ')',
				"Advisor ID: {$user_id}\nReview ID: {$review_id}\nDispute Reason:\n{$note}"
			);
			wp_send_json_success( array(
				'message'        => __( 'Dispute submitted for admin review.', 'tpd-tool' ),
				'disputes_used'  => $used + 1,
				'disputes_limit' => $max_d,
			) );
		}

		$replies = (array) get_user_meta( $user_id, 'tpd_advisor_review_replies', true );
		if ( $review_id ) {
			$replies[ $review_id ] = array(
				'reply'      => $note,
				'updated_at' => current_time( 'mysql' ),
			);
			update_user_meta( $user_id, 'tpd_advisor_review_replies', $replies );
		}
		wp_send_json_success( array( 'message' => __( 'Review response published!', 'tpd-tool' ) ) );
	}

	/**
	 * AJAX: Create a New Standalone Basic Supplier Listing (per Client Spec Section 5)
	 */
	public static function ajax_create_basic_supplier_listing() {
		check_ajax_referer( 'tpd_nonce', 'nonce' );

		$user_id = get_current_user_id();
		if ( ! $user_id || ! TPD_Tool_Roles::is_account_active( $user_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Authentication required.', 'tpd-tool' ) ) );
		}
		if ( ! TPD_Tool_Roles::is_supplier( $user_id ) && ! TPD_Tool_Roles::is_admin( $user_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized: Supplier Partner role required.', 'tpd-tool' ) ) );
		}

		$company_name  = isset( $_POST['company_name'] ) ? sanitize_text_field( wp_unslash( $_POST['company_name'] ) ) : '';
		$tagline       = isset( $_POST['tagline'] ) ? sanitize_text_field( wp_unslash( $_POST['tagline'] ) ) : '';
		$phone         = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
		$country       = isset( $_POST['country'] ) ? sanitize_text_field( wp_unslash( $_POST['country'] ) ) : '';
		$supplier_type = isset( $_POST['supplier_type'] ) ? sanitize_text_field( wp_unslash( $_POST['supplier_type'] ) ) : '';
		$description   = isset( $_POST['description'] ) ? wp_kses_post( wp_unslash( $_POST['description'] ) ) : '';

		if ( '' === $company_name ) {
			wp_send_json_error( array( 'message' => __( 'Company / Brand Name is required to create a Basic Listing.', 'tpd-tool' ) ) );
		}

		$listing_id = wp_insert_post( array(
			'post_type'    => 'supplier_listing',
			'post_title'   => $company_name,
			'post_content' => $description,
			'post_status'  => 'publish',
			'post_author'  => $user_id,
		) );

		if ( ! $listing_id || is_wp_error( $listing_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Unable to create listing. Please try again.', 'tpd-tool' ) ) );
		}

		update_post_meta( $listing_id, 'tpd_assigned_user', $user_id );
		update_post_meta( $listing_id, '_tpd_listing_admins', array( $user_id ) );
		update_post_meta( $listing_id, '_tpd_listing_tier', 'basic' );
		update_post_meta( $listing_id, 'tpd_user_tier', 'basic' );
		update_post_meta( $listing_id, 'tpd_company_name', $company_name );
		update_post_meta( $listing_id, 'tpd_tagline', $tagline );
		update_post_meta( $listing_id, 'tpd_primary_rep_phone', $phone );
		update_post_meta( $listing_id, 'tpd_country_of_residence', $country );
		if ( $supplier_type ) {
			wp_set_object_terms( $listing_id, array( $supplier_type ), 'supplier_type' );
			update_post_meta( $listing_id, 'tpd_supplier_type', $supplier_type );
		}

		wp_send_json_success( array(
			'message'    => __( 'New Basic Supplier Listing created! You are the Admin for this listing.', 'tpd-tool' ),
			'listing_id' => (int) $listing_id,
		) );
	}

	/**
	 * AJAX: Save Supplier Listing Showcase Content (Admin-Only & Enforced Tier Limits)
	 */
	public static function ajax_save_supplier_listing() {
		check_ajax_referer( 'tpd_nonce', 'nonce' );

		$user_id = get_current_user_id();
		if ( ! $user_id || ! TPD_Tool_Roles::is_account_active( $user_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Authentication required.', 'tpd-tool' ) ) );
		}
		if ( ! TPD_Tool_Roles::is_supplier( $user_id ) && ! TPD_Tool_Roles::is_admin( $user_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized: Supplier Partner role required.', 'tpd-tool' ) ) );
		}

		$listing_id = isset( $_POST['listing_id'] ) ? absint( $_POST['listing_id'] ) : 0;
		if ( $listing_id > 0 && ! self::is_user_listing_admin( $listing_id, $user_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized: Only a Listing Admin can edit Manage Your Content.', 'tpd-tool' ) ) );
		}

		$limits      = class_exists( 'TPD_Tool_Tiers' ) ? TPD_Tool_Tiers::get_supplier_listing_limits( $listing_id, $user_id ) : array(
			'tier'                => 'basic',
			'extra_contact_slots' => 0,
			'custom_banner'       => false,
			'max_galleries'       => 0,
			'max_photos_per_gallery' => 0,
			'main_video'          => false,
			'max_tab_videos'      => 0,
			'max_pdfs'            => 0,
			'social_packs'        => false,
			'social_packs_public' => false,
			'max_news'            => 0,
			'max_events'          => 0,
			'team_members'        => false,
			'max_associations'    => 0,
			'max_conferences'     => 0,
			'max_promotions'      => 0,
			'max_blogs'           => 0,
			'faqs'                => false,
		);
		$listing_tier = $limits['tier'] ?? 'basic';
		$is_enhanced  = ( 'basic' !== $listing_tier );

		// 1. Basic Information & Logo (All Plans: Basic, Standard, Premium)
		$company_name           = isset( $_POST['company_name'] ) ? sanitize_text_field( wp_unslash( $_POST['company_name'] ) ) : '';
		$tagline                = isset( $_POST['tagline'] ) ? sanitize_text_field( wp_unslash( $_POST['tagline'] ) ) : '';
		$phone                  = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
		$booking_url            = isset( $_POST['booking_url'] ) ? esc_url_raw( wp_unslash( $_POST['booking_url'] ) ) : '';
		$education_training_url = isset( $_POST['education_training_url'] ) ? esc_url_raw( wp_unslash( $_POST['education_training_url'] ) ) : '';
		$additional_website     = isset( $_POST['additional_website'] ) ? esc_url_raw( wp_unslash( $_POST['additional_website'] ) ) : '';
		$additional_phone_1     = isset( $_POST['additional_phone_1'] ) ? sanitize_text_field( wp_unslash( $_POST['additional_phone_1'] ) ) : '';
		$additional_phone_2     = isset( $_POST['additional_phone_2'] ) ? sanitize_text_field( wp_unslash( $_POST['additional_phone_2'] ) ) : '';
		$headquarters           = isset( $_POST['headquarters'] ) ? sanitize_text_field( wp_unslash( $_POST['headquarters'] ) ) : '';
		$country                = isset( $_POST['country'] ) ? sanitize_text_field( wp_unslash( $_POST['country'] ) ) : '';
		$description            = isset( $_POST['description'] ) ? wp_kses_post( wp_unslash( $_POST['description'] ) ) : '';
		$logo_url               = isset( $_POST['logo_url'] ) ? esc_url_raw( wp_unslash( $_POST['logo_url'] ) ) : '';
		$banner_url             = isset( $_POST['banner_url'] ) ? esc_url_raw( wp_unslash( $_POST['banner_url'] ) ) : '';

		$social_facebook        = isset( $_POST['social_facebook'] ) ? esc_url_raw( wp_unslash( $_POST['social_facebook'] ) ) : '';
		$social_twitter         = isset( $_POST['social_twitter'] ) ? esc_url_raw( wp_unslash( $_POST['social_twitter'] ) ) : '';
		$social_youtube         = isset( $_POST['social_youtube'] ) ? esc_url_raw( wp_unslash( $_POST['social_youtube'] ) ) : '';
		$social_instagram       = isset( $_POST['social_instagram'] ) ? esc_url_raw( wp_unslash( $_POST['social_instagram'] ) ) : '';
		$social_tiktok          = isset( $_POST['social_tiktok'] ) ? esc_url_raw( wp_unslash( $_POST['social_tiktok'] ) ) : '';
		$social_linkedin        = isset( $_POST['social_linkedin'] ) ? esc_url_raw( wp_unslash( $_POST['social_linkedin'] ) ) : '';

		if ( ! $listing_id ) {
			$listing_id = wp_insert_post( array(
				'post_type'    => 'supplier_listing',
				'post_title'   => $company_name ?: 'New Supplier Listing',
				'post_content' => $description,
				'post_status'  => 'publish',
				'post_author'  => $user_id,
			) );
			update_post_meta( $listing_id, 'tpd_assigned_user', $user_id );
			update_post_meta( $listing_id, '_tpd_listing_admins', array( $user_id ) );
			update_post_meta( $listing_id, '_tpd_listing_tier', 'basic' );
		} else {
			wp_update_post( array(
				'ID'           => $listing_id,
				'post_title'   => $company_name ?: get_the_title( $listing_id ),
				'post_content' => $description,
			) );
		}

		update_post_meta( $listing_id, 'tpd_company_name', $company_name );
		update_post_meta( $listing_id, 'tpd_tagline', $tagline );
		update_post_meta( $listing_id, 'tpd_primary_rep_phone', $phone );
		update_post_meta( $listing_id, 'tpd_booking_portal_url', $booking_url );
		update_post_meta( $listing_id, 'tpd_education_training_url', $education_training_url );
		update_post_meta( $listing_id, 'tpd_additional_website', $additional_website );
		update_post_meta( $listing_id, 'tpd_additional_phone_1', $additional_phone_1 );
		update_post_meta( $listing_id, 'tpd_additional_phone_2', $additional_phone_2 );
		update_post_meta( $listing_id, 'tpd_headquarters', $headquarters );

		// Free-flow custom contact slots (Basic: 0, Standard: 5, Premium: 10)
		$max_slots = (int) ( $limits['extra_contact_slots'] ?? 0 );
		if ( $max_slots > 0 && isset( $_POST['extra_contacts_json'] ) ) {
			$raw_slots   = json_decode( wp_unslash( $_POST['extra_contacts_json'] ), true );
			$clean_slots = array();
			if ( is_array( $raw_slots ) ) {
				foreach ( array_slice( $raw_slots, 0, $max_slots ) as $sl ) {
					if ( ! empty( $sl['label'] ) || ! empty( $sl['detail'] ) ) {
						$clean_slots[] = array(
							'label'  => sanitize_text_field( $sl['label'] ?? '' ),
							'detail' => sanitize_text_field( $sl['detail'] ?? '' ),
						);
					}
				}
			}
			update_post_meta( $listing_id, '_tpd_extra_contacts', $clean_slots );
		}

		update_post_meta( $listing_id, 'tpd_social_facebook', $social_facebook );
		update_post_meta( $listing_id, 'tpd_social_twitter', $social_twitter );
		update_post_meta( $listing_id, 'tpd_social_youtube', $social_youtube );
		update_post_meta( $listing_id, 'tpd_social_instagram', $social_instagram );
		update_post_meta( $listing_id, 'tpd_social_tiktok', $social_tiktok );
		update_post_meta( $listing_id, 'tpd_social_linkedin', $social_linkedin );

		if ( isset( $_POST['destinations'] ) ) {
			$dests = is_array( $_POST['destinations'] ) ? array_map( 'sanitize_text_field', (array) $_POST['destinations'] ) : array_filter( array_map( 'trim', explode( ',', sanitize_text_field( wp_unslash( $_POST['destinations'] ) ) ) ) );
			wp_set_object_terms( $listing_id, $dests, 'travel_destination' );
		}
		if ( isset( $_POST['travel_styles'] ) ) {
			$styles = is_array( $_POST['travel_styles'] ) ? array_map( 'sanitize_text_field', (array) $_POST['travel_styles'] ) : array_filter( array_map( 'trim', explode( ',', sanitize_text_field( wp_unslash( $_POST['travel_styles'] ) ) ) ) );
			wp_set_object_terms( $listing_id, $styles, 'travel_style' );
		}
		if ( isset( $_POST['supplier_types'] ) && is_array( $_POST['supplier_types'] ) ) {
			$stypes = array_values( array_filter( array_map( 'sanitize_text_field', wp_unslash( $_POST['supplier_types'] ) ) ) );
			wp_set_object_terms( $listing_id, $stypes, 'supplier_type' );
			update_post_meta( $listing_id, 'tpd_supplier_type', implode( ', ', $stypes ) );
		} elseif ( isset( $_POST['supplier_type'] ) ) {
			$stype = sanitize_text_field( wp_unslash( $_POST['supplier_type'] ) );
			if ( $stype ) {
				wp_set_object_terms( $listing_id, array( $stype ), 'supplier_type' );
				update_post_meta( $listing_id, 'tpd_supplier_type', $stype );
			}
		}

		if ( $country ) {
			update_post_meta( $listing_id, 'tpd_country_of_residence', $country );
		}
		if ( isset( $_POST['logo_url'] ) ) {
			update_post_meta( $listing_id, 'tpd_logo_url', $logo_url );
			update_user_meta( $user_id, 'tpd_logo_url', $logo_url );
		}
		// Custom Header Banner (Standard & Premium)
		if ( isset( $_POST['banner_url'] ) && ! empty( $limits['custom_banner'] ) ) {
			update_post_meta( $listing_id, 'tpd_banner_url', $banner_url );
			update_user_meta( $user_id, 'tpd_banner_url', $banner_url );
		}
		update_post_meta( $listing_id, '_tpd_listing_tier', $listing_tier );
		update_post_meta( $listing_id, 'tpd_user_tier', $listing_tier );

		// 2. Standard & Premium Showcase Sections (Exact Per-Tier Caps)
		if ( $is_enhanced ) {
			$rewards      = isset( $_POST['rewards'] ) ? sanitize_text_field( wp_unslash( $_POST['rewards'] ) ) : 'No';
			$rewards_desc = isset( $_POST['rewards_desc'] ) ? sanitize_textarea_field( wp_unslash( $_POST['rewards_desc'] ) ) : '';
			$ustoa        = isset( $_POST['ustoa'] ) ? sanitize_text_field( wp_unslash( $_POST['ustoa'] ) ) : 'No';
			$asta         = isset( $_POST['asta'] ) ? sanitize_text_field( wp_unslash( $_POST['asta'] ) ) : 'No';
			$clia         = isset( $_POST['clia'] ) ? sanitize_text_field( wp_unslash( $_POST['clia'] ) ) : 'No';
			$associations = isset( $_POST['associations'] ) ? sanitize_text_field( wp_unslash( $_POST['associations'] ) ) : '';
			$video_url    = ! empty( $limits['main_video'] ) && isset( $_POST['video_url'] ) ? esc_url_raw( wp_unslash( $_POST['video_url'] ) ) : '';
			$promo_title  = isset( $_POST['promo_title'] ) ? sanitize_text_field( wp_unslash( $_POST['promo_title'] ) ) : '';
			$promo_desc   = isset( $_POST['promo_desc'] ) ? sanitize_textarea_field( wp_unslash( $_POST['promo_desc'] ) ) : '';

			update_post_meta( $listing_id, 'tpd_agent_rewards', $rewards );
			update_post_meta( $listing_id, 'tpd_agent_rewards_desc', $rewards_desc );
			update_post_meta( $listing_id, 'tpd_member_ustoa', $ustoa );
			update_post_meta( $listing_id, 'tpd_member_asta', $asta );
			update_post_meta( $listing_id, 'tpd_member_clia', $clia );
			update_post_meta( $listing_id, 'tpd_associations', $associations );
			if ( ! empty( $limits['main_video'] ) ) {
				update_post_meta( $listing_id, 'tpd_main_video_url', $video_url );
			}
			update_post_meta( $listing_id, 'tpd_promo_title', $promo_title );
			update_post_meta( $listing_id, 'tpd_promo_desc', $promo_desc );

			// Structured Associations (max 3 Std, 8 Prem)
			$max_assoc = (int) ( $limits['max_associations'] ?? 0 );
			if ( $max_assoc > 0 && isset( $_POST['associations_json'] ) ) {
				$raw_as   = json_decode( wp_unslash( $_POST['associations_json'] ), true );
				$clean_as = array();
				if ( is_array( $raw_as ) ) {
					foreach ( array_slice( $raw_as, 0, $max_assoc ) as $as ) {
						if ( ! empty( $as['name'] ) ) {
							$clean_as[] = array(
								'name' => sanitize_text_field( $as['name'] ),
								'url'  => esc_url_raw( $as['url'] ?? '' ),
							);
						}
					}
				}
				update_post_meta( $listing_id, '_tpd_supplier_associations', $clean_as );
			}

			// Conferences with Start/End Dates (max 3 Std, 8 Prem)
			$max_conf    = (int) ( $limits['max_conferences'] ?? 0 );
			$conferences = array();
			$raw_conf    = isset( $_POST['conferences_json'] ) ? json_decode( wp_unslash( $_POST['conferences_json'] ), true ) : ( isset( $_POST['conferences'] ) ? wp_unslash( $_POST['conferences'] ) : null );
			if ( is_array( $raw_conf ) && $max_conf > 0 ) {
				foreach ( array_slice( $raw_conf, 0, $max_conf ) as $c ) {
					$c_title = ! empty( $c['name'] ) ? $c['name'] : ( ! empty( $c['title'] ) ? $c['title'] : '' );
					if ( ! empty( $c_title ) ) {
						$conferences[] = array(
							'name'       => sanitize_text_field( $c_title ),
							'title'      => sanitize_text_field( $c_title ),
							'start_date' => sanitize_text_field( $c['start_date'] ?? '' ),
							'end_date'   => sanitize_text_field( $c['end_date'] ?? '' ),
							'date'       => sanitize_text_field( $c['date'] ?? '' ),
							'location'   => sanitize_text_field( $c['location'] ?? '' ),
							'file_url'   => esc_url_raw( $c['file_url'] ?? '' ),
							'url'        => esc_url_raw( $c['url'] ?? '' ),
						);
					}
				}
				update_post_meta( $listing_id, '_tpd_supplier_conferences', $conferences );
			}

			// Advisor Resources PDFs (max 5 Std, 20 Prem)
			$max_pdfs = (int) ( $limits['max_pdfs'] ?? 0 );
			$raw_res  = isset( $_POST['resources_json'] ) ? json_decode( wp_unslash( $_POST['resources_json'] ), true ) : ( isset( $_POST['resources'] ) ? wp_unslash( $_POST['resources'] ) : null );
			if ( is_array( $raw_res ) && $max_pdfs > 0 ) {
				$resources = array();
				foreach ( array_slice( $raw_res, 0, $max_pdfs ) as $r ) {
					if ( ! empty( $r['title'] ) && ! empty( $r['file_url'] ) ) {
						$resources[] = array(
							'title'       => sanitize_text_field( $r['title'] ),
							'file_url'    => esc_url_raw( $r['file_url'] ),
							'category'    => sanitize_text_field( $r['category'] ?? 'Brochure' ),
							'description' => sanitize_text_field( $r['description'] ?? '' ),
						);
					}
				}
				update_post_meta( $listing_id, '_tpd_supplier_resources', $resources );
			}

			// Multi-Gallery Support (max 1 Std, max 3 Prem x 20 photos)
			$max_gal    = (int) ( $limits['max_galleries'] ?? 0 );
			$max_per_gl = (int) ( $limits['max_photos_per_gallery'] ?? 20 );
			if ( $max_gal > 0 && isset( $_POST['photo_galleries_json'] ) ) {
				$raw_pg   = json_decode( wp_unslash( $_POST['photo_galleries_json'] ), true );
				$clean_pg = array();
				$flat     = array();
				if ( is_array( $raw_pg ) ) {
					foreach ( array_slice( $raw_pg, 0, $max_gal ) as $gl ) {
						$photos = array();
						if ( ! empty( $gl['photos'] ) && is_array( $gl['photos'] ) ) {
							$photos = array_slice( array_values( array_filter( array_map( 'esc_url_raw', $gl['photos'] ) ) ), 0, $max_per_gl );
						}
						$clean_pg[] = array(
							'title'  => sanitize_text_field( $gl['title'] ?? 'Gallery' ),
							'photos' => $photos,
						);
						$flat = array_merge( $flat, $photos );
					}
				}
				update_post_meta( $listing_id, '_tpd_photo_galleries', $clean_pg );
				update_post_meta( $listing_id, 'tpd_gallery_images', array_values( array_unique( $flat ) ) );
			} elseif ( $max_gal > 0 && ( isset( $_POST['gallery_images_json'] ) || isset( $_POST['gallery_images'] ) ) ) {
				$gallery_imgs = isset( $_POST['gallery_images_json'] )
					? array_map( 'esc_url_raw', (array) json_decode( wp_unslash( $_POST['gallery_images_json'] ), true ) )
					: array_map( 'esc_url_raw', (array) wp_unslash( $_POST['gallery_images'] ) );
				$gallery_imgs = array_slice( array_values( array_filter( $gallery_imgs ) ), 0, $max_per_gl );
				update_post_meta( $listing_id, 'tpd_gallery_images', $gallery_imgs );
				update_post_meta( $listing_id, '_tpd_photo_galleries', array( array( 'title' => 'Featured Gallery', 'photos' => $gallery_imgs ) ) );
			}

			// Videos Tab (Standard: main video only; Premium: up to 10 showcase videos)
			$max_vids = (int) ( $limits['max_tab_videos'] ?? 0 );
			if ( $max_vids > 0 && ( isset( $_POST['videos_json'] ) || isset( $_POST['videos'] ) ) ) {
				$raw_v = isset( $_POST['videos_json'] ) ? json_decode( wp_unslash( $_POST['videos_json'] ), true ) : wp_unslash( $_POST['videos'] );
				$videos_list = array();
				if ( is_array( $raw_v ) ) {
					foreach ( array_slice( $raw_v, 0, $max_vids ) as $v ) {
						if ( ! empty( $v['video_url'] ) ) {
							$videos_list[] = array(
								'title'       => sanitize_text_field( $v['title'] ?? '' ),
								'video_url'   => esc_url_raw( $v['video_url'] ),
								'description' => sanitize_text_field( $v['description'] ?? '' ),
							);
						}
					}
				}
				update_post_meta( $listing_id, '_tpd_supplier_videos', $videos_list );
			}

			// News (max 1 active article Std & Prem)
			$max_news = (int) ( $limits['max_news'] ?? 0 );
			if ( $max_news > 0 && isset( $_POST['news_json'] ) ) {
				$raw_n   = json_decode( wp_unslash( $_POST['news_json'] ), true );
				$clean_n = array();
				if ( is_array( $raw_n ) ) {
					foreach ( array_slice( $raw_n, 0, $max_news ) as $nw ) {
						if ( ! empty( $nw['title'] ) ) {
							$clean_n[] = array(
								'title'   => sanitize_text_field( $nw['title'] ),
								'date'    => sanitize_text_field( $nw['date'] ?? '' ),
								'summary' => sanitize_textarea_field( $nw['summary'] ?? '' ),
								'url'     => esc_url_raw( $nw['url'] ?? '' ),
							);
						}
					}
				}
				update_post_meta( $listing_id, '_tpd_supplier_news', $clean_n );
			}

			// Events (Premium: up to 5)
			$max_ev = (int) ( $limits['max_events'] ?? 0 );
			if ( $max_ev > 0 && isset( $_POST['events_json'] ) ) {
				$raw_e   = json_decode( wp_unslash( $_POST['events_json'] ), true );
				$clean_e = array();
				if ( is_array( $raw_e ) ) {
					foreach ( array_slice( $raw_e, 0, $max_ev ) as $ev ) {
						if ( ! empty( $ev['title'] ) ) {
							$clean_e[] = array(
								'title'       => sanitize_text_field( $ev['title'] ),
								'start_date'  => sanitize_text_field( $ev['start_date'] ?? '' ),
								'end_date'    => sanitize_text_field( $ev['end_date'] ?? '' ),
								'location'    => sanitize_text_field( $ev['location'] ?? '' ),
								'description' => sanitize_textarea_field( $ev['description'] ?? '' ),
								'url'         => esc_url_raw( $ev['url'] ?? '' ),
							);
						}
					}
				}
				update_post_meta( $listing_id, '_tpd_supplier_events', $clean_e );
			}

			// Promotions & Offers (max 3 Std & Prem, with start/end dates)
			$max_prom = (int) ( $limits['max_promotions'] ?? 0 );
			if ( $max_prom > 0 && isset( $_POST['promotions_json'] ) ) {
				$raw_p   = json_decode( wp_unslash( $_POST['promotions_json'] ), true );
				$clean_p = array();
				if ( is_array( $raw_p ) ) {
					foreach ( array_slice( $raw_p, 0, $max_prom ) as $pr ) {
						if ( ! empty( $pr['title'] ) ) {
							$clean_p[] = array(
								'title'      => sanitize_text_field( $pr['title'] ),
								'start_date' => sanitize_text_field( $pr['start_date'] ?? '' ),
								'end_date'   => sanitize_text_field( $pr['end_date'] ?? '' ),
								'details'    => sanitize_textarea_field( $pr['details'] ?? '' ),
							);
						}
					}
				}
				update_post_meta( $listing_id, '_tpd_supplier_promotions', $clean_p );
			}

			// Blogs (max 1 Std, max 2 Prem)
			$max_blogs = (int) ( $limits['max_blogs'] ?? 0 );
			if ( $max_blogs > 0 && isset( $_POST['blogs_json'] ) ) {
				$raw_b   = json_decode( wp_unslash( $_POST['blogs_json'] ), true );
				$clean_b = array();
				if ( is_array( $raw_b ) ) {
					foreach ( array_slice( $raw_b, 0, $max_blogs ) as $bl ) {
						if ( ! empty( $bl['title'] ) ) {
							$clean_b[] = array(
								'title'     => sanitize_text_field( $bl['title'] ),
								'content'   => wp_kses_post( $bl['content'] ?? '' ),
								'image_url' => esc_url_raw( $bl['image_url'] ?? '' ),
							);
						}
					}
				}
				update_post_meta( $listing_id, '_tpd_supplier_blogs', $clean_b );
			}

			// FAQs (Standard & Premium)
			if ( ! empty( $limits['faqs'] ) ) {
				$raw_f = isset( $_POST['faqs_json'] ) ? json_decode( wp_unslash( $_POST['faqs_json'] ), true ) : ( isset( $_POST['faqs'] ) ? wp_unslash( $_POST['faqs'] ) : null );
				if ( is_array( $raw_f ) ) {
					$faqs_list = array();
					foreach ( $raw_f as $f ) {
						if ( ! empty( $f['question'] ) ) {
							$faqs_list[] = array(
								'question' => sanitize_text_field( $f['question'] ),
								'answer'   => wp_kses_post( $f['answer'] ?? '' ),
							);
						}
					}
					update_post_meta( $listing_id, '_tpd_supplier_faqs', $faqs_list );
				}
			}
		}

		// Save Dynamic ACF & Admin Custom Fields
		if ( class_exists( 'TPD_Tool_CPT' ) ) {
			TPD_Tool_CPT::save_dynamic_fields_submission( 'supplier_listing', $listing_id, $user_id );
		}

		wp_send_json_success( array(
			'message'      => __( 'Supplier Listing & Content saved!', 'tpd-tool' ),
			'listing_id'   => $listing_id,
			'company_name' => $company_name,
			'logo_url'     => $logo_url,
			'banner_url'   => $banner_url,
			'tier'         => $listing_tier,
			'is_enhanced'  => $is_enhanced,
		) );
	}

	/**
	 * AJAX: Delete a Supplier Listing (Listing Admin Only)
	 */
	public static function ajax_delete_supplier_listing() {
		check_ajax_referer( 'tpd_nonce', 'nonce' );

		$user_id = get_current_user_id();
		if ( ! $user_id || ! TPD_Tool_Roles::is_account_active( $user_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Authentication required.', 'tpd-tool' ) ) );
		}

		$listing_id = isset( $_POST['listing_id'] ) ? absint( $_POST['listing_id'] ) : 0;
		if ( ! $listing_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid listing ID.', 'tpd-tool' ) ) );
		}

		$post = get_post( $listing_id );
		if ( ! $post || 'supplier_listing' !== $post->post_type ) {
			wp_send_json_error( array( 'message' => __( 'Listing not found.', 'tpd-tool' ) ) );
		}

		if ( ! self::is_user_listing_admin( $listing_id, $user_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized: Only a Listing Admin can delete this listing.', 'tpd-tool' ) ) );
		}

		$title = $post->post_title;
		$deleted = wp_delete_post( $listing_id, true );

		if ( ! $deleted ) {
			wp_send_json_error( array( 'message' => __( 'Failed to delete listing. Please try again.', 'tpd-tool' ) ) );
		}

		wp_send_json_success( array(
			'message'    => sprintf( __( 'Listing "%s" deleted successfully.', 'tpd-tool' ), $title ),
			'listing_id' => $listing_id,
		) );
	}

	/**
	 * AJAX: Fetch Supplier Listing Data to Load into Frontend Editor
	 */
	public static function ajax_get_supplier_listing_data() {
		check_ajax_referer( 'tpd_nonce', 'nonce' );

		$user_id = get_current_user_id();
		if ( ! $user_id || ! TPD_Tool_Roles::is_account_active( $user_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Authentication required.', 'tpd-tool' ) ) );
		}

		$listing_id = isset( $_POST['listing_id'] ) ? absint( $_POST['listing_id'] ) : 0;
		if ( ! $listing_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid listing ID.', 'tpd-tool' ) ) );
		}

		$post = get_post( $listing_id );
		if ( ! $post || 'supplier_listing' !== $post->post_type ) {
			wp_send_json_error( array( 'message' => __( 'Listing not found.', 'tpd-tool' ) ) );
		}

		if ( ! self::can_user_access_listing( $listing_id, $user_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized.', 'tpd-tool' ) ) );
		}

		$is_listing_admin = self::is_user_listing_admin( $listing_id, $user_id );
		$limits           = class_exists( 'TPD_Tool_Tiers' ) ? TPD_Tool_Tiers::get_supplier_listing_limits( $listing_id, $user_id ) : array();
		$is_enhanced      = class_exists( 'TPD_Tool_Tiers' ) ? TPD_Tool_Tiers::is_listing_enhanced( $listing_id ) : false;
		$gallery          = self::get_user_gallery( $user_id, $listing_id );
		$photo_galleries  = get_post_meta( $listing_id, '_tpd_photo_galleries', true );
		$extra_contacts   = get_post_meta( $listing_id, '_tpd_extra_contacts', true );
		$associations_lst = get_post_meta( $listing_id, '_tpd_supplier_associations', true );
		$conferences      = get_post_meta( $listing_id, '_tpd_supplier_conferences', true );
		$resources        = get_post_meta( $listing_id, '_tpd_supplier_resources', true );
		$news             = get_post_meta( $listing_id, '_tpd_supplier_news', true );
		$events           = get_post_meta( $listing_id, '_tpd_supplier_events', true );
		$promotions       = get_post_meta( $listing_id, '_tpd_supplier_promotions', true );
		$blogs            = get_post_meta( $listing_id, '_tpd_supplier_blogs', true );
		$faqs             = get_post_meta( $listing_id, '_tpd_supplier_faqs', true );
		$videos           = get_post_meta( $listing_id, '_tpd_supplier_videos', true );
		$team             = get_post_meta( $listing_id, '_tpd_team_members', true );
		$social_packs     = get_post_meta( $listing_id, '_tpd_social_packs', true );
		$reviews          = get_post_meta( $listing_id, 'tpd_supplier_reviews', true );

		$dest_terms   = wp_get_object_terms( $listing_id, 'travel_destination', array( 'fields' => 'names' ) );
		$dest_names   = ( ! empty( $dest_terms ) && ! is_wp_error( $dest_terms ) ) ? $dest_terms : array();

		$style_terms  = wp_get_object_terms( $listing_id, 'travel_style', array( 'fields' => 'names' ) );
		$style_names  = ( ! empty( $style_terms ) && ! is_wp_error( $style_terms ) ) ? $style_terms : array();

		$stype_terms  = wp_get_object_terms( $listing_id, 'supplier_type', array( 'fields' => 'names' ) );
		$stype_names  = ( ! empty( $stype_terms ) && ! is_wp_error( $stype_terms ) ) ? $stype_terms : array();
		$stype_name   = ! empty( $stype_names ) ? $stype_names[0] : ( get_post_meta( $listing_id, 'tpd_supplier_type', true ) ?: '' );

		if ( empty( $photo_galleries ) && ! empty( $gallery ) ) {
			$photo_galleries = array( array( 'title' => 'Featured Gallery', 'photos' => $gallery ) );
		}

		wp_send_json_success( array(
			'listing_id'             => $listing_id,
			'tier'                   => $limits['tier'] ?? 'basic',
			'limits'                 => $limits,
			'is_listing_admin'       => $is_listing_admin,
			'is_enhanced'            => $is_enhanced,
			'company_name'           => $post->post_title,
			'tagline'                => get_post_meta( $listing_id, 'tpd_tagline', true ) ?: '',
			'phone'                  => get_post_meta( $listing_id, 'tpd_primary_rep_phone', true ) ?: '',
			'booking_url'            => get_post_meta( $listing_id, 'tpd_booking_portal_url', true ) ?: '',
			'education_training_url' => get_post_meta( $listing_id, 'tpd_education_training_url', true ) ?: '',
			'additional_website'     => get_post_meta( $listing_id, 'tpd_additional_website', true ) ?: '',
			'additional_phone_1'     => get_post_meta( $listing_id, 'tpd_additional_phone_1', true ) ?: '',
			'additional_phone_2'     => get_post_meta( $listing_id, 'tpd_additional_phone_2', true ) ?: '',
			'extra_contacts'         => is_array( $extra_contacts ) ? $extra_contacts : array(),
			'headquarters'           => get_post_meta( $listing_id, 'tpd_headquarters', true ) ?: '',
			'country'                => get_post_meta( $listing_id, 'tpd_country_of_residence', true ) ?: '',
			'social_facebook'        => get_post_meta( $listing_id, 'tpd_social_facebook', true ) ?: '',
			'social_twitter'         => get_post_meta( $listing_id, 'tpd_social_twitter', true ) ?: '',
			'social_youtube'         => get_post_meta( $listing_id, 'tpd_social_youtube', true ) ?: '',
			'social_instagram'       => get_post_meta( $listing_id, 'tpd_social_instagram', true ) ?: '',
			'social_tiktok'          => get_post_meta( $listing_id, 'tpd_social_tiktok', true ) ?: '',
			'social_linkedin'        => get_post_meta( $listing_id, 'tpd_social_linkedin', true ) ?: '',
			'destinations'           => $dest_names,
			'travel_styles'          => $style_names,
			'supplier_type'          => $stype_name,
			'supplier_types'         => $stype_names,
			'rewards'                => get_post_meta( $listing_id, 'tpd_agent_rewards', true ) ?: 'No',
			'rewards_desc'           => get_post_meta( $listing_id, 'tpd_agent_rewards_desc', true ) ?: '',
			'ustoa'                  => get_post_meta( $listing_id, 'tpd_member_ustoa', true ) ?: 'No',
			'asta'                   => get_post_meta( $listing_id, 'tpd_member_asta', true ) ?: 'No',
			'clia'                   => get_post_meta( $listing_id, 'tpd_member_clia', true ) ?: 'No',
			'associations'           => get_post_meta( $listing_id, 'tpd_associations', true ) ?: '',
			'associations_list'      => is_array( $associations_lst ) ? $associations_lst : array(),
			'description'            => $post->post_content ?: '',
			'logo_url'               => get_post_meta( $listing_id, 'tpd_logo_url', true ) ?: '',
			'banner_url'             => get_post_meta( $listing_id, 'tpd_banner_url', true ) ?: '',
			'video_url'              => get_post_meta( $listing_id, 'tpd_main_video_url', true ) ?: '',
			'promo_title'            => get_post_meta( $listing_id, 'tpd_promo_title', true ) ?: '',
			'promo_desc'             => get_post_meta( $listing_id, 'tpd_promo_desc', true ) ?: '',
			'gallery'                => is_array( $gallery ) ? $gallery : array(),
			'photo_galleries'        => is_array( $photo_galleries ) ? $photo_galleries : array(),
			'conferences'            => is_array( $conferences ) ? $conferences : array(),
			'resources'              => is_array( $resources ) ? $resources : array(),
			'news'                   => is_array( $news ) ? $news : array(),
			'events'                 => is_array( $events ) ? $events : array(),
			'promotions'             => is_array( $promotions ) ? $promotions : array(),
			'blogs'                  => is_array( $blogs ) ? $blogs : array(),
			'faqs'                   => is_array( $faqs ) ? $faqs : array(),
			'videos'                 => is_array( $videos ) ? $videos : array(),
			'team'                   => is_array( $team ) ? $team : array(),
			'social_packs'           => is_array( $social_packs ) ? $social_packs : array(),
			'reviews'                => is_array( $reviews ) ? $reviews : array(),
			'public_url'             => get_permalink( $listing_id ),
		) );
	}

	/**
	 * AJAX: Save Supplier Personal User Account Settings (User-Scoped Only)
	 */
	public static function ajax_save_supplier_rep_profile() {
		check_ajax_referer( 'tpd_nonce', 'nonce' );

		$user_id = get_current_user_id();
		if ( ! $user_id || ! TPD_Tool_Roles::is_account_active( $user_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Authentication required.', 'tpd-tool' ) ) );
		}
		if ( ! TPD_Tool_Roles::is_supplier( $user_id ) && ! TPD_Tool_Roles::is_admin( $user_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized: Supplier Partner role required.', 'tpd-tool' ) ) );
		}

		$first_name       = isset( $_POST['first_name'] ) ? sanitize_text_field( wp_unslash( $_POST['first_name'] ) ) : '';
		$last_name        = isset( $_POST['last_name'] ) ? sanitize_text_field( wp_unslash( $_POST['last_name'] ) ) : '';
		$display_name     = trim( $first_name . ' ' . $last_name );
		$email            = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$phone            = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
		$additional_phone = isset( $_POST['additional_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['additional_phone'] ) ) : '';
		$country          = isset( $_POST['country'] ) ? sanitize_text_field( wp_unslash( $_POST['country'] ) ) : '';
		$bio              = isset( $_POST['bio'] ) ? sanitize_textarea_field( wp_unslash( $_POST['bio'] ) ) : '';
		$linkedin         = isset( $_POST['linkedin'] ) ? esc_url_raw( wp_unslash( $_POST['linkedin'] ) ) : '';
		$twitter          = isset( $_POST['twitter'] ) ? esc_url_raw( wp_unslash( $_POST['twitter'] ) ) : '';
		$website          = isset( $_POST['website'] ) ? esc_url_raw( wp_unslash( $_POST['website'] ) ) : '';
		$avatar_url       = isset( $_POST['headshot_url'] ) ? esc_url_raw( wp_unslash( $_POST['headshot_url'] ) ) : '';

		$user_args = array( 'ID' => $user_id );
		if ( $first_name ) $user_args['first_name'] = $first_name;
		if ( $last_name ) $user_args['last_name'] = $last_name;
		if ( $display_name ) $user_args['display_name'] = $display_name;
		if ( $email && is_email( $email ) ) $user_args['user_email'] = $email;
		if ( '' !== $bio ) $user_args['description'] = $bio;
		wp_update_user( $user_args );

		update_user_meta( $user_id, 'tpd_phone', $phone );
		update_user_meta( $user_id, 'tpd_additional_phone', $additional_phone );
		if ( $country ) update_user_meta( $user_id, 'tpd_country_of_residence', $country );
		update_user_meta( $user_id, 'tpd_bio', $bio );
		update_user_meta( $user_id, 'tpd_social_linkedin', $linkedin );
		update_user_meta( $user_id, 'tpd_social_twitter', $twitter );
		update_user_meta( $user_id, 'tpd_website', $website );
		if ( $avatar_url ) {
			update_user_meta( $user_id, 'tpd_headshot_url', $avatar_url );
			update_user_meta( $user_id, 'tpd_avatar_url', $avatar_url );
		}

		wp_send_json_success( array(
			'message'      => __( 'Account profile settings saved!', 'tpd-tool' ),
			'display_name' => $display_name,
			'headshot_url' => $avatar_url,
		) );
	}

	/**
	 * AJAX: Submit Claim a Listing Request
	 */
	public static function ajax_submit_claim_listing() {
		check_ajax_referer( 'tpd_nonce', 'nonce' );

		$user_id    = get_current_user_id();
		$listing_id = isset( $_POST['listing_id'] ) ? absint( $_POST['listing_id'] ) : 0;
		$notes      = isset( $_POST['claim_notes'] ) ? sanitize_textarea_field( wp_unslash( $_POST['claim_notes'] ) ) : '';

		if ( ! $user_id || ! TPD_Tool_Roles::is_account_active( $user_id ) || ! $listing_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid listing or authentication.', 'tpd-tool' ) ) );
		}
		if ( ! TPD_Tool_Roles::is_supplier( $user_id ) && ! TPD_Tool_Roles::is_admin( $user_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized: Supplier Partner account required to claim a listing.', 'tpd-tool' ) ) );
		}

		$listing = get_post( $listing_id );
		if ( ! $listing || 'supplier_listing' !== $listing->post_type ) {
			wp_send_json_error( array( 'message' => __( 'Supplier listing not found.', 'tpd-tool' ) ) );
		}

		$claims = (array) get_option( 'tpd_pending_listing_claims', array() );
		if ( isset( $claims[ $listing_id ] ) && in_array( $claims[ $listing_id ]['status'] ?? '', array( 'pending', 'approved' ), true ) && (int) ( $claims[ $listing_id ]['user_id'] ?? 0 ) !== $user_id ) {
			wp_send_json_error( array( 'message' => __( 'A claim request for this listing is already under review or approved.', 'tpd-tool' ) ) );
		}

		$claims[ $listing_id ] = array(
			'user_id'    => $user_id,
			'listing_id' => $listing_id,
			'date'       => current_time( 'mysql' ),
			'notes'      => $notes,
			'status'     => 'pending',
		);
		update_option( 'tpd_pending_listing_claims', $claims );

		// Notify Super Admin via email
		$admin_email = get_option( 'admin_email' );
		$user = get_userdata( $user_id );
		$listing_title = $listing->post_title;
		wp_mail(
			$admin_email,
			sprintf( '[TPD Claim Request] %s claimed %s', $user->display_name, $listing_title ),
			sprintf( "%s (%s) has submitted a claim for listing '%s'.\n\nNotes: %s\n\nPlease approve or reject this claim in the TPD Super Admin Hub:\n%s",
				$user->display_name,
				$user->user_email,
				$listing_title,
				$notes,
				admin_url( 'admin.php?page=tpd-super-admin' )
			)
		);

		wp_send_json_success( array(
			'message' => __( 'Claim request submitted! Our team will verify and activate your listing shortly.', 'tpd-tool' ),
		) );
	}

	/**
	 * AJAX: Manage Virtual Office Team Member per Listing (Admin-only, supports 30-char description & WP user assignment)
	 */
	public static function ajax_manage_team_member() {
		check_ajax_referer( 'tpd_nonce', 'nonce' );

		$user_id = get_current_user_id();
		if ( ! $user_id || ! TPD_Tool_Roles::is_account_active( $user_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Authentication required.', 'tpd-tool' ) ) );
		}

		$listing_id       = isset( $_POST['listing_id'] ) ? absint( $_POST['listing_id'] ) : 0;
		$assigned_user_id = isset( $_POST['assigned_user_id'] ) ? absint( $_POST['assigned_user_id'] ) : 0;
		$member_name      = isset( $_POST['member_name'] ) ? sanitize_text_field( wp_unslash( $_POST['member_name'] ) ) : '';
		$title            = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
		$description_raw  = isset( $_POST['description'] ) ? sanitize_text_field( wp_unslash( $_POST['description'] ) ) : '';
		$description      = function_exists( 'mb_substr' ) ? mb_substr( $description_raw, 0, 30 ) : substr( $description_raw, 0, 30 );
		$email            = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$phone            = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
		$photo_url        = isset( $_POST['photo_url'] ) ? esc_url_raw( wp_unslash( $_POST['photo_url'] ) ) : '';
		$make_admin       = ! empty( $_POST['is_admin'] );

		if ( ! $listing_id ) {
			wp_send_json_error( array( 'message' => __( 'Listing ID is required.', 'tpd-tool' ) ) );
		}

		if ( ! self::is_user_listing_admin( $listing_id, $user_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized: Only a Listing Admin can manage team members.', 'tpd-tool' ) ) );
		}

		$limits = class_exists( 'TPD_Tool_Tiers' ) ? TPD_Tool_Tiers::get_supplier_listing_limits( $listing_id, $user_id ) : array( 'team_members' => false );
		if ( empty( $limits['team_members'] ) ) {
			wp_send_json_error( array( 'message' => __( 'Team Members management requires Standard or Premium listing tier.', 'tpd-tool' ) ) );
		}

		// A Supplier account can only be linked once it is connected to this listing (approved join
		// request or accepted invite). Unlinked reps are display-only and get no access.
		if ( $assigned_user_id > 0 && ! self::is_user_listing_admin( $listing_id, $assigned_user_id ) && ! TPD_Tool_Team_Connections::is_connected( $listing_id, $assigned_user_id ) ) {
			wp_send_json_error( array( 'message' => __( 'That account is not connected to this listing yet. Invite them by email or approve their join request first.', 'tpd-tool' ) ) );
		}
		if ( $assigned_user_id > 0 ) {
			$existing_team = get_post_meta( $listing_id, '_tpd_team_members', true );
			foreach ( is_array( $existing_team ) ? $existing_team : array() as $tm ) {
				if ( (int) ( $tm['user_id'] ?? 0 ) === $assigned_user_id ) {
					wp_send_json_error( array( 'message' => __( 'That person is already a Team Member on this listing.', 'tpd-tool' ) ) );
				}
			}
		}
		if ( $assigned_user_id > 0 ) {
			$u_obj = get_userdata( $assigned_user_id );
			if ( $u_obj && '' === $member_name ) {
				$member_name = $u_obj->display_name;
			}
			if ( $u_obj && '' === $email ) {
				$email = $u_obj->user_email;
			}
			if ( $u_obj && '' === $photo_url ) {
				$photo_url = (string) get_user_meta( $assigned_user_id, 'tpd_headshot_url', true );
			}
		}

		if ( '' === $member_name ) {
			wp_send_json_error( array( 'message' => __( 'Member Name or existing Supplier account is required.', 'tpd-tool' ) ) );
		}

		$team = get_post_meta( $listing_id, '_tpd_team_members', true );
		if ( ! is_array( $team ) ) {
			$team = array();
		}
		$team[] = array(
			'user_id'     => $assigned_user_id,
			'name'        => $member_name,
			'title'       => $title,
			'description' => $description,
			'email'       => $email,
			'phone'       => $phone,
			'photo_url'   => $photo_url,
			'is_admin'    => $make_admin ? 1 : 0,
		);
		update_post_meta( $listing_id, '_tpd_team_members', $team );

		if ( $make_admin && $assigned_user_id > 0 ) {
			$admins = get_post_meta( $listing_id, '_tpd_listing_admins', true );
			$admins = is_array( $admins ) ? array_map( 'intval', $admins ) : array();
			if ( ! in_array( $assigned_user_id, $admins, true ) ) {
				$admins[] = $assigned_user_id;
				update_post_meta( $listing_id, '_tpd_listing_admins', $admins );
			}
		}

		wp_send_json_success( array(
			'message' => __( 'Team member assigned to listing!', 'tpd-tool' ),
			'team'    => $team,
		) );
	}

	/**
	 * AJAX: Remove Virtual Office Team Member from Listing (Admin-only)
	 */
	public static function ajax_remove_team_member() {
		check_ajax_referer( 'tpd_nonce', 'nonce' );

		$user_id    = get_current_user_id();
		$listing_id = isset( $_POST['listing_id'] ) ? absint( $_POST['listing_id'] ) : 0;
		$index      = isset( $_POST['member_index'] ) ? (int) $_POST['member_index'] : -1;

		if ( ! $user_id || ! TPD_Tool_Roles::is_account_active( $user_id ) || ! $listing_id ) {
			wp_send_json_error( array( 'message' => __( 'Authentication required.', 'tpd-tool' ) ) );
		}
		if ( ! self::is_user_listing_admin( $listing_id, $user_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized: Only a Listing Admin can remove team members.', 'tpd-tool' ) ) );
		}

		$team = get_post_meta( $listing_id, '_tpd_team_members', true );
		if ( ! is_array( $team ) || ! isset( $team[ $index ] ) ) {
			wp_send_json_error( array( 'message' => __( 'Team member entry not found.', 'tpd-tool' ) ) );
		}

		$removed_uid = (int) ( $team[ $index ]['user_id'] ?? 0 );
		array_splice( $team, $index, 1 );
		$team = array_values( $team );
		update_post_meta( $listing_id, '_tpd_team_members', $team );

		if ( $removed_uid > 0 ) {
			// Removing a linked member also ends their connection, so they lose access to the listing.
			TPD_Tool_Team_Connections::disconnect( $listing_id, $removed_uid );
			$admins = get_post_meta( $listing_id, '_tpd_listing_admins', true );
			if ( is_array( $admins ) ) {
				$admins = array_values( array_diff( array_map( 'intval', $admins ), array( $removed_uid ) ) );
				update_post_meta( $listing_id, '_tpd_listing_admins', $admins );
			}
		}

		wp_send_json_success( array(
			'message' => __( 'Team member removed.', 'tpd-tool' ),
			'team'    => $team,
		) );
	}

	/**
	 * AJAX: Submit Social Media Pack (Standard: newsletter/TARC; Premium: Public/Advisor placement)
	 */
	public static function ajax_send_social_pack() {
		check_ajax_referer( 'tpd_nonce', 'nonce' );

		$user_id    = get_current_user_id();
		$listing_id = isset( $_POST['listing_id'] ) ? absint( $_POST['listing_id'] ) : 0;
		$title      = isset( $_POST['pack_title'] ) ? sanitize_text_field( wp_unslash( $_POST['pack_title'] ) ) : '';
		$caption    = isset( $_POST['pack_caption'] ) ? sanitize_textarea_field( wp_unslash( $_POST['pack_caption'] ) ) : '';
		$asset_url  = isset( $_POST['pack_url'] ) ? esc_url_raw( wp_unslash( $_POST['pack_url'] ) ) : '';

		if ( ! $user_id || ! TPD_Tool_Roles::is_account_active( $user_id ) || ! $listing_id ) {
			wp_send_json_error( array( 'message' => __( 'Authentication required.', 'tpd-tool' ) ) );
		}
		if ( ! self::is_user_listing_admin( $listing_id, $user_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized: Listing Admin required.', 'tpd-tool' ) ) );
		}

		$limits = class_exists( 'TPD_Tool_Tiers' ) ? TPD_Tool_Tiers::get_supplier_listing_limits( $listing_id, $user_id ) : array( 'social_packs' => false );
		if ( empty( $limits['social_packs'] ) ) {
			wp_send_json_error( array( 'message' => __( 'Social Media Packs require a Standard or Premium listing plan.', 'tpd-tool' ) ) );
		}
		if ( '' === $title || '' === $caption ) {
			wp_send_json_error( array( 'message' => __( 'Pack title and social caption are required.', 'tpd-tool' ) ) );
		}

		$scope = ! empty( $limits['social_packs_public'] ) ? 'public_and_advisors' : 'tarc_internal_newsletter';
		$packs = get_post_meta( $listing_id, '_tpd_social_packs', true );
		if ( ! is_array( $packs ) ) {
			$packs = array();
		}
		$packs[] = array(
			'title'      => $title,
			'caption'    => $caption,
			'asset_url'  => $asset_url,
			'scope'      => $scope,
			'created_at' => current_time( 'mysql' ),
		);
		update_post_meta( $listing_id, '_tpd_social_packs', $packs );

		wp_mail(
			get_option( 'admin_email' ),
			sprintf( '[TPD Social Media Pack] %s (%s)', get_the_title( $listing_id ), $scope ),
			"Title: {$title}\nScope: {$scope}\nAsset URL: {$asset_url}\n\nCaption:\n{$caption}"
		);

		wp_send_json_success( array(
			'message' => 'public_and_advisors' === $scope
				? __( 'Social Media Pack published for Advisors & TARC newsletter!', 'tpd-tool' )
				: __( 'Social Media Pack submitted to TARC for upcoming newsletters & social channels!', 'tpd-tool' ),
			'packs'   => $packs,
		) );
	}

	/**
	 * AJAX: Supplier Reply to Listing Reviews (Standard / Premium)
	 */
	public static function ajax_supplier_review_action() {
		check_ajax_referer( 'tpd_nonce', 'nonce' );

		$user_id    = get_current_user_id();
		$listing_id = isset( $_POST['listing_id'] ) ? absint( $_POST['listing_id'] ) : 0;
		$review_id  = isset( $_POST['review_id'] ) ? sanitize_key( wp_unslash( $_POST['review_id'] ) ) : '';
		$note       = isset( $_POST['note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['note'] ) ) : '';

		if ( ! $user_id || ! TPD_Tool_Roles::is_account_active( $user_id ) || ! $listing_id ) {
			wp_send_json_error( array( 'message' => __( 'Authentication required.', 'tpd-tool' ) ) );
		}
		if ( ! self::is_user_listing_admin( $listing_id, $user_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized: Listing Admin required.', 'tpd-tool' ) ) );
		}

		$tier = class_exists( 'TPD_Tool_Tiers' ) ? TPD_Tool_Tiers::get_listing_tier( $listing_id ) : 'basic';
		if ( 'basic' === $tier ) {
			wp_send_json_error( array( 'message' => __( 'Replying to advisor reviews requires a Standard or Premium listing.', 'tpd-tool' ) ) );
		}
		if ( '' === $note ) {
			wp_send_json_error( array( 'message' => __( 'Please enter a reply.', 'tpd-tool' ) ) );
		}

		$replies = (array) get_post_meta( $listing_id, '_tpd_supplier_review_replies', true );
		if ( $review_id ) {
			$replies[ $review_id ] = array( 'reply' => $note, 'updated_at' => current_time( 'mysql' ) );
			update_post_meta( $listing_id, '_tpd_supplier_review_replies', $replies );
		}
		wp_send_json_success( array( 'message' => __( 'Review reply published!', 'tpd-tool' ) ) );
	}

	/**
	 * AJAX: Super Admin Review Listing Claim (Approve / Reject)
	 */
	public static function ajax_review_claim() {
		check_ajax_referer( 'tpd_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized access.', 'tpd-tool' ) ) );
		}

		$listing_id = isset( $_POST['listing_id'] ) ? absint( $_POST['listing_id'] ) : 0;
		$decision   = isset( $_POST['decision'] ) ? sanitize_text_field( $_POST['decision'] ) : '';

		if ( ! $listing_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid listing ID.', 'tpd-tool' ) ) );
		}

		$claims = (array) get_option( 'tpd_pending_listing_claims', array() );
		if ( ! isset( $claims[ $listing_id ] ) ) {
			wp_send_json_error( array( 'message' => __( 'Claim record not found.', 'tpd-tool' ) ) );
		}

		if ( 'approve' === $decision ) {
			$listing = get_post( $listing_id );
			if ( ! $listing || 'supplier_listing' !== $listing->post_type ) {
				wp_send_json_error( array( 'message' => __( 'Target post is not a valid supplier listing.', 'tpd-tool' ) ) );
			}
			$claiming_user_id = absint( $claims[ $listing_id ]['user_id'] ?? 0 );
			if ( ! $claiming_user_id || ! get_userdata( $claiming_user_id ) ) {
				wp_send_json_error( array( 'message' => __( 'Claiming user account not found.', 'tpd-tool' ) ) );
			}
			wp_update_post( array(
				'ID'          => $listing_id,
				'post_author' => $claiming_user_id,
			) );
			update_post_meta( $listing_id, 'tpd_assigned_user', $claiming_user_id );
			$claims[ $listing_id ]['status'] = 'approved';
			update_option( 'tpd_pending_listing_claims', $claims );

			wp_send_json_success( array(
				'message' => __( 'Claim approved! The listing has been assigned to the supplier.', 'tpd-tool' ),
				'status'  => 'approved',
			) );
		} elseif ( 'reject' === $decision ) {
			$claims[ $listing_id ]['status'] = 'rejected';
			update_option( 'tpd_pending_listing_claims', $claims );

			wp_send_json_success( array(
				'message' => __( 'Claim rejected.', 'tpd-tool' ),
				'status'  => 'rejected',
			) );
		} else {
			wp_send_json_error( array( 'message' => __( 'Invalid decision.', 'tpd-tool' ) ) );
		}
	}

	/**
	 * Get All Claims
	 */
	public static function get_claims() {
		$claims = get_option( 'tpd_pending_listing_claims', array() );
		return is_array( $claims ) ? $claims : array();
	}

	/**
	 * Compute Travel Advisor Listing Completion Status from both user_meta and travel_advisor post_meta.
	 */
	public static function get_advisor_listing_status( $user_id, $advisor_post_id = 0 ) {
		$user_id         = absint( $user_id );
		$advisor_post_id = absint( $advisor_post_id );

		if ( $user_id && ! $advisor_post_id ) {
			$found = get_posts( array(
				'post_type'      => 'travel_advisor',
				'posts_per_page' => 1,
				'post_status'    => array( 'publish', 'draft' ),
				'meta_key'       => 'tpd_assigned_user',
				'meta_value'     => $user_id,
				'fields'         => 'ids',
			) );
			if ( empty( $found ) ) {
				$found = get_posts( array(
					'post_type'      => 'travel_advisor',
					'posts_per_page' => 1,
					'post_status'    => array( 'publish', 'draft' ),
					'author'         => $user_id,
					'fields'         => 'ids',
				) );
			}
			if ( ! empty( $found ) ) {
				$advisor_post_id = (int) $found[0];
			}
		}

		$adv_u = $user_id ? get_userdata( $user_id ) : null;
		$has_val = function( $user_keys, $post_keys = array() ) use ( $user_id, $advisor_post_id ) {
			foreach ( (array) $user_keys as $uk ) {
				if ( $user_id && '' !== (string) get_user_meta( $user_id, $uk, true ) ) {
					return true;
				}
			}
			foreach ( (array) $post_keys as $pk ) {
				if ( $advisor_post_id && '' !== (string) get_post_meta( $advisor_post_id, $pk, true ) ) {
					return true;
				}
			}
			return false;
		};

		$bio_content = $advisor_post_id ? trim( wp_strip_all_tags( (string) get_post_field( 'post_content', $advisor_post_id ) ) ) : '';
		$has_dest    = $advisor_post_id && ! is_wp_error( $dt = wp_get_object_terms( $advisor_post_id, 'travel_destination', array( 'fields' => 'ids' ) ) ) && ! empty( $dt );
		$has_style   = $advisor_post_id && ! is_wp_error( $st = wp_get_object_terms( $advisor_post_id, 'travel_style', array( 'fields' => 'ids' ) ) ) && ! empty( $st );

		$items = array(
			array(
				'label' => __( 'First & Last Name', 'tpd-tool' ),
				'done'  => ( $adv_u && ! empty( $adv_u->first_name ) && ! empty( $adv_u->last_name ) ),
				'link'  => '#tpd-acct-sec-personal',
			),
			array(
				'label' => __( 'Direct Phone Number', 'tpd-tool' ),
				'done'  => $has_val( array( 'tpd_phone' ), array( 'tpd_phone' ) ),
				'link'  => '#tpd-acct-sec-personal',
			),
			array(
				'label' => __( 'Profile Handle & URL', 'tpd-tool' ),
				'done'  => $has_val( array( 'tpd_profile_handle' ), array( 'tpd_profile_handle' ) ),
				'link'  => '#tpd-acct-sec-personal',
			),
			array(
				'label' => __( 'Advisor Location / Address', 'tpd-tool' ),
				'done'  => $has_val( array( 'tpd_location', 'tpd_advisor_location', 'tpd_advisor_city' ), array( 'tpd_location', 'tpd_advisor_city' ) ),
				'link'  => '#tpd-acct-sec-account-info',
			),
			array(
				'label' => __( 'Agency Name & Structure', 'tpd-tool' ),
				'done'  => $has_val( array( 'tpd_agency_name' ), array( 'tpd_agency_name' ) ),
				'link'  => '#tpd-acct-sec-account-info',
			),
			array(
				'label' => __( 'Industry Accreditation (CLIA/IATA/ARC/TRUE)', 'tpd-tool' ),
				'done'  => $has_val(
					array( 'tpd_accreditation_num', 'tpd_clia_num', 'tpd_iata_num', 'tpd_arc_num', 'tpd_true_num' ),
					array( 'tpd_clia_number', 'tpd_iata_number', 'tpd_arc_number', 'tpd_true_number' )
				),
				'link'  => '#tpd-acct-sec-account-info',
			),
			array(
				'label' => __( 'About Me / Biography', 'tpd-tool' ),
				'done'  => ( '' !== $bio_content ) || $has_val( array( 'tpd_bio', 'description', 'tpd_about_me_title' ), array( 'tpd_about_me_title' ) ),
				'link'  => '#tpd-acct-sec-my-listing',
			),
			array(
				'label' => __( 'Travel Specialties (Destinations/Styles)', 'tpd-tool' ),
				'done'  => $has_dest || $has_style || $has_val( array( 'tpd_travel_types', 'tpd_preferred_suppliers' ), array( 'tpd_travel_types', 'tpd_preferred_suppliers' ) ),
				'link'  => '#tpd-acct-sec-my-listing',
			),
			array(
				'label' => __( 'Profile Photo / Headshot', 'tpd-tool' ),
				'done'  => $has_val( array( 'tpd_avatar_url', 'tpd_headshot_url' ), array( 'tpd_headshot_url' ) ),
				'link'  => '#tpd-acct-sec-my-listing',
			),
			array(
				'label' => __( 'Custom Banner Image', 'tpd-tool' ),
				'done'  => $has_val( array( 'tpd_banner_url' ), array( 'tpd_banner_url' ) ),
				'link'  => '#tpd-acct-sec-my-listing',
			),
		);

		$total = count( $items );
		$done  = count( array_filter( $items, function( $i ) { return ! empty( $i['done'] ); } ) );
		$pct   = $total > 0 ? (int) round( ( $done / $total ) * 100 ) : 0;

		return array(
			'items'       => $items,
			'done_count'  => $done,
			'total_count' => $total,
			'percent'     => $pct,
		);
	}

	/**
	 * AJAX: Submit Help & Support Contact Us Message
	 */
	public static function ajax_submit_support_message() {
		check_ajax_referer( 'tpd_nonce', 'nonce' );

		$user_id = get_current_user_id();
		if ( ! $user_id || ! TPD_Tool_Roles::is_account_active( $user_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Please log in to send a support message.', 'tpd-tool' ) ) );
		}

		$first_name = isset( $_POST['first_name'] ) ? sanitize_text_field( wp_unslash( $_POST['first_name'] ) ) : '';
		$last_name  = isset( $_POST['last_name'] ) ? sanitize_text_field( wp_unslash( $_POST['last_name'] ) ) : '';
		$email      = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$phone      = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
		$subject    = isset( $_POST['subject'] ) ? sanitize_text_field( wp_unslash( $_POST['subject'] ) ) : '';
		$message    = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';
		$newsletter = ! empty( $_POST['subscribe_newsletter'] ) ? 'Yes' : 'No';

		if ( '' === $first_name || '' === $last_name || '' === $subject || '' === $message ) {
			wp_send_json_error( array( 'message' => __( 'Please complete all required fields (First Name, Last Name, Subject, Message).', 'tpd-tool' ) ) );
		}
		if ( ! is_email( $email ) ) {
			wp_send_json_error( array( 'message' => __( 'Please enter a valid email address.', 'tpd-tool' ) ) );
		}

		$to      = apply_filters( 'tpd_support_email_recipient', get_option( 'admin_email' ) );
		$headers = array(
			'Content-Type: text/plain; charset=UTF-8',
			'Reply-To: ' . $first_name . ' ' . $last_name . ' <' . $email . '>',
		);

		$mail_body = sprintf(
			"New Support Message from Travel Advisor Portal\n\n" .
			"Name: %s %s\n" .
			"Email: %s\n" .
			"Phone: %s\n" .
			"Newsletter Opt-In: %s\n" .
			"User ID: %d\n\n" .
			"Subject: %s\n\n" .
			"Message:\n%s\n",
			$first_name,
			$last_name,
			$email,
			$phone ?: 'N/A',
			$newsletter,
			$user_id,
			$subject,
			$message
		);

		wp_mail( $to, '[TARC Support] ' . $subject, $mail_body, $headers );

		wp_send_json_success( array(
			'message' => __( 'Thank you! Your message has been sent to our support team. We respond within 24 hours on business days.', 'tpd-tool' ),
		) );
	}
}

TPD_Tool_Profile_Editor::init();
