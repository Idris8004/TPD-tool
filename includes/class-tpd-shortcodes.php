<?php
/**
 * Shortcodes Registry for TPD Tool
 * Includes Full Portal Shortcodes, Auth Shortcodes, and Universal Dynamic Field Shortcodes ([tpd_field]).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TPD_Tool_Shortcodes {

	public static function init() {
		add_shortcode( 'tpd_advisor_dashboard', array( __CLASS__, 'render_advisor_dashboard' ) );
		add_shortcode( 'tpd_supplier_dashboard', array( __CLASS__, 'render_supplier_dashboard' ) );
		add_shortcode( 'tpd_admin_dashboard', array( __CLASS__, 'render_admin_dashboard' ) );
		add_shortcode( 'tpd_advisor_registration', array( __CLASS__, 'render_advisor_registration' ) );
		add_shortcode( 'tpd_supplier_registration', array( __CLASS__, 'render_supplier_registration' ) );
		add_shortcode( 'tpd_advisor_login', array( __CLASS__, 'render_advisor_login' ) );
		add_shortcode( 'tpd_member_login', array( __CLASS__, 'render_advisor_login' ) );
		add_shortcode( 'tpd_login', array( __CLASS__, 'render_advisor_login' ) );
		add_shortcode( 'tpd_supplier_login', array( __CLASS__, 'render_supplier_login' ) );
		add_shortcode( 'tpd_admin_login', array( __CLASS__, 'render_admin_login' ) );
		add_shortcode( 'tpd_portal_login', array( __CLASS__, 'render_portal_login' ) );
		add_shortcode( 'tarc_portal_login', array( __CLASS__, 'render_portal_login' ) );
		add_shortcode( 'tpd_dual_login', array( __CLASS__, 'render_portal_login' ) );
		add_shortcode( 'tpd_chat_inbox', array( __CLASS__, 'render_chat_inbox' ) );
		add_shortcode( 'tpd_events_list', array( __CLASS__, 'render_events_list' ) );
		add_shortcode( 'tpd_upcoming_events', array( __CLASS__, 'render_events_list' ) );
		add_shortcode( 'tpd_saved_suppliers', array( __CLASS__, 'render_saved_suppliers' ) );
		add_shortcode( 'tpd_advisor_profile', array( __CLASS__, 'render_advisor_profile' ) );
		add_shortcode( 'tpd_advisor_card', array( __CLASS__, 'render_advisor_card' ) );
		add_shortcode( 'tpd_featured_advisors', array( __CLASS__, 'render_featured_advisors' ) );
		add_shortcode( 'tpd_advisor_directory', array( __CLASS__, 'render_advisor_directory' ) );
		add_shortcode( 'tpd_supplier_profile', array( __CLASS__, 'render_supplier_profile' ) );
		add_shortcode( 'tpd_supplier_showcase', array( __CLASS__, 'render_supplier_profile' ) );
		add_shortcode( 'tpd_supplier_card', array( __CLASS__, 'render_supplier_card' ) );
		add_shortcode( 'tpd_supplier_directory', array( __CLASS__, 'render_supplier_directory' ) );
		add_shortcode( 'tpd_hero_search', array( __CLASS__, 'render_hero_search' ) );

		// Supplier User / Representative Profile & Account Info
		add_shortcode( 'tpd_supplier_user_profile', array( __CLASS__, 'render_supplier_user_profile' ) );
		add_shortcode( 'tpd_supplier_rep_profile', array( __CLASS__, 'render_supplier_user_profile' ) );
		add_shortcode( 'tpd_supplier_account_info', array( __CLASS__, 'render_supplier_account_info' ) );

		// Client Trip Inquiry Form & Inquire Button Shortcodes
		add_shortcode( 'tpd_advisor_inquiry_form', array( __CLASS__, 'render_inquiry_form' ) );
		add_shortcode( 'tpd_inquire_button', array( __CLASS__, 'render_inquire_button' ) );

		// AJAX Submission Handlers for Client Inquiries & Advisor Reviews
		add_action( 'wp_ajax_tpd_submit_client_inquiry', array( __CLASS__, 'ajax_submit_client_inquiry' ) );
		add_action( 'wp_ajax_nopriv_tpd_submit_client_inquiry', array( __CLASS__, 'ajax_submit_client_inquiry' ) );
		add_action( 'wp_ajax_tpd_submit_advisor_review', array( __CLASS__, 'ajax_submit_advisor_review' ) );
		add_action( 'wp_ajax_nopriv_tpd_submit_advisor_review', array( __CLASS__, 'ajax_submit_advisor_review' ) );

		// Universal Dynamic Field Shortcodes for Elementor / Gutenberg / Theme Templates
		add_shortcode( 'tpd_field', array( __CLASS__, 'render_dynamic_field' ) );
		add_shortcode( 'tpd_advisor_field', array( __CLASS__, 'render_dynamic_field' ) );
		add_shortcode( 'tpd_supplier_field', array( __CLASS__, 'render_dynamic_field' ) );
	}

	/**
	 * Universal Dynamic Field Shortcode:
	 * [tpd_field key="tpd_agency_name" source="auto" render="text|badges|image|button" default=""]
	 */
	public static function render_dynamic_field( $atts ) {
		$atts = shortcode_atts(
			array(
				'key'     => 'display_name',
				'post_id' => 0,
				'user_id' => 0,
				'source'  => 'auto',
				'render'  => 'text',
				'label'   => '',
				'default' => '',
				'class'   => '',
			),
			$atts,
			'tpd_field'
		);

		$val = class_exists( 'TPD_Tool_CPT' )
			? TPD_Tool_CPT::resolve_field_value( $atts['key'], absint( $atts['post_id'] ), absint( $atts['user_id'] ), $atts['source'] )
			: '';

		if ( '' === $val ) {
			$val = $atts['default'];
		}
		if ( '' === $val ) {
			return '';
		}

		$cls = sanitize_html_class( $atts['class'] );

		if ( 'image' === $atts['render'] ) {
			return sprintf(
				'<img src="%s" alt="%s" class="tpd-sc-img %s" style="max-width:100%%; height:auto;" />',
				esc_url( $val ),
				esc_attr( $atts['key'] ),
				esc_attr( $cls )
			);
		}

		if ( 'badges' === $atts['render'] ) {
			$items = array_filter( array_map( 'trim', explode( ',', $val ) ) );
			$out   = '<span class="tpd-sc-badges ' . esc_attr( $cls ) . '" style="display:inline-flex; flex-wrap:wrap; gap:6px;">';
			foreach ( $items as $item ) {
				$out .= '<span style="background:#e8f0f3; color:#236a7f; padding:4px 10px; border-radius:999px; font-size:12px; font-weight:600;">' . esc_html( $item ) . '</span>';
			}
			$out .= '</span>';
			return $out;
		}

		if ( 'button' === $atts['render'] ) {
			$btn_label = ! empty( $atts['label'] ) ? $atts['label'] : $val;
			return sprintf(
				'<a href="%s" class="tpd-btn tpd-btn-sm tpd-btn-primary %s" style="text-decoration:none;">%s</a>',
				esc_url( $val ),
				esc_attr( $cls ),
				esc_html( $btn_label )
			);
		}

		return wp_kses_post( $val );
	}

	public static function render_advisor_dashboard( $atts ) {
		ob_start();
		$template = TPD_TOOL_DIR . 'templates/advisor/dashboard.php';
		if ( file_exists( $template ) ) {
			include $template;
		}
		return ob_get_clean();
	}

	public static function render_supplier_dashboard( $atts ) {
		ob_start();
		$template = TPD_TOOL_DIR . 'templates/supplier/dashboard.php';
		if ( file_exists( $template ) ) {
			include $template;
		}
		return ob_get_clean();
	}

	/**
	 * Render Public Supplier Profile Showcase (6 Tabs for Enhanced, Basic for Free)
	 * Usage:
	 *   [tpd_supplier_profile id="123"]
	 *   [tpd_supplier_profile slug="amawaterways"]
	 *   [tpd_supplier_profile user_id="2"]
	 *   [tpd_supplier_profile] (auto-resolves current post, logged-in supplier, or sample listing)
	 */
	public static function render_supplier_profile( $atts ) {
		$atts = shortcode_atts(
			array(
				'id'       => '',
				'slug'     => '',
				'user_id'  => '',
				'fallback' => 'yes',
			),
			$atts,
			'tpd_supplier_profile'
		);

		$raw_id     = trim( (string) $atts['id'] );
		if ( '' === $raw_id && ! empty( $_GET['supplier_id'] ) ) {
			$raw_id = sanitize_text_field( wp_unslash( $_GET['supplier_id'] ) );
		} elseif ( '' === $raw_id && ! empty( $_GET['listing_id'] ) ) {
			$raw_id = sanitize_text_field( wp_unslash( $_GET['listing_id'] ) );
		}
		$slug       = trim( (string) $atts['slug'] );
		$user_id    = absint( $atts['user_id'] );
		if ( ! $user_id && ! empty( $_GET['user_id'] ) ) {
			$user_id = absint( $_GET['user_id'] );
		}
		$allow_fb   = ! in_array( strtolower( (string) $atts['fallback'] ), array( 'no', '0', 'false' ), true );

		$target_post   = null;
		$notice_banner = '';

		// 1. Resolve by Slug if specified (or if 'id' contains a slug string)
		$lookup_slug = $slug ?: ( ! empty( $raw_id ) && ! is_numeric( $raw_id ) ? $raw_id : '' );
		if ( $lookup_slug ) {
			$by_slug = get_posts( array(
				'post_type'      => 'supplier_listing',
				'name'           => sanitize_title( $lookup_slug ),
				'post_status'    => array( 'publish', 'draft', 'pending' ),
				'posts_per_page' => 1,
			) );
			if ( ! empty( $by_slug ) ) {
				$target_post = $by_slug[0];
			}
		}

		// 2. Resolve by numeric Post ID if provided
		if ( ! $target_post && is_numeric( $raw_id ) && (int) $raw_id > 0 ) {
			$candidate_id = absint( $raw_id );
			$p = get_post( $candidate_id );
			if ( $p && 'supplier_listing' === $p->post_type ) {
				$target_post = $p;
			} else {
				// Maybe $candidate_id was a Supplier User ID?
				$by_user = get_posts( array(
					'post_type'      => 'supplier_listing',
					'author'         => $candidate_id,
					'post_status'    => array( 'publish', 'draft' ),
					'posts_per_page' => 1,
				) );
				if ( ! empty( $by_user ) ) {
					$target_post = $by_user[0];
				} else {
					$by_meta = get_posts( array(
						'post_type'      => 'supplier_listing',
						'meta_key'       => 'tpd_assigned_user',
						'meta_value'     => $candidate_id,
						'post_status'    => array( 'publish', 'draft' ),
						'posts_per_page' => 1,
					) );
					if ( ! empty( $by_meta ) ) {
						$target_post = $by_meta[0];
					}
				}
			}
		}

		// 3. Resolve by user_id attribute if passed explicitly
		if ( ! $target_post && $user_id > 0 ) {
			$by_user = get_posts( array(
				'post_type'      => 'supplier_listing',
				'author'         => $user_id,
				'post_status'    => array( 'publish', 'draft' ),
				'posts_per_page' => 1,
			) );
			if ( ! empty( $by_user ) ) {
				$target_post = $by_user[0];
			}
		}

		// 4. Resolve from current queried post (if viewed on a supplier_listing single page)
		if ( ! $target_post ) {
			$cur_post_id = get_the_ID();
			if ( $cur_post_id && 'supplier_listing' === get_post_type( $cur_post_id ) ) {
				$target_post = get_post( $cur_post_id );
			}
		}

		// 5. Resolve for logged-in user if they are a supplier
		if ( ! $target_post && is_user_logged_in() ) {
			$my_listings = get_posts( array(
				'post_type'      => 'supplier_listing',
				'author'         => get_current_user_id(),
				'post_status'    => array( 'publish', 'draft' ),
				'posts_per_page' => 1,
			) );
			if ( ! empty( $my_listings ) ) {
				$target_post = $my_listings[0];
			}
		}

		// 6. Fallback: If no match found (e.g. user entered a test ID like "123" that doesn't exist)
		if ( ! $target_post && $allow_fb ) {
			$sample = get_posts( array(
				'post_type'      => 'supplier_listing',
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'orderby'        => 'date',
				'order'          => 'DESC',
			) );
			if ( ! empty( $sample ) ) {
				$target_post = $sample[0];
				if ( ! empty( $raw_id ) ) {
					// Retrieve available listings to show user helpful info
					$all_avail = get_posts( array(
						'post_type'      => 'supplier_listing',
						'post_status'    => 'publish',
						'posts_per_page' => 5,
					) );
					$avail_hints = array();
					foreach ( $all_avail as $av ) {
						$avail_hints[] = sprintf( '<code>[tpd_supplier_profile id="%d"]</code> (%s)', $av->ID, esc_html( $av->post_title ) );
					}
					$notice_banner = '<div class="tpd-alert" style="margin:16px auto; max-width:1200px; padding:14px 20px; background:#fbf3ed; border:1px solid #f0d1bd; border-radius:10px; color:#8a4f31; font-size:13px; line-height:1.6; font-family:\'Open Sans\',sans-serif;">' .
						'<strong><i class="fa-solid fa-circle-info"></i> Notice:</strong> Supplier listing with ID <code>#' . esc_html( $raw_id ) . '</code> was not found. ' .
						'Displaying preview for <strong>' . esc_html( $target_post->post_title ) . ' (ID: ' . $target_post->ID . ')</strong>.<br>' .
						( ! empty( $avail_hints ) ? '<span style="font-size:12px; color:#9a5b3a;">Available listings: ' . implode( ', ', $avail_hints ) . '</span>' : '' ) .
						'</div>';
				}
			}
		}

		if ( $target_post && 'publish' !== $target_post->post_status ) {
			$cur_uid  = get_current_user_id();
			$assigned = (int) get_post_meta( $target_post->ID, 'tpd_assigned_user', true );
			if ( ! current_user_can( 'manage_options' ) && ( ! $cur_uid || ( (int) $target_post->post_author !== $cur_uid && $assigned !== $cur_uid ) ) ) {
				$target_post = null;
			}
		}

		if ( ! $target_post ) {
			return '<div class="tpd-alert tpd-alert-info" style="margin:20px auto; max-width:800px; padding:20px; background:#eef4f6; border:1px solid #c9dce2; border-radius:12px; color:#1e5d6f; font-size:14px; text-align:center; font-family:\'Open Sans\',sans-serif;">' .
				'<i class="fa-solid fa-circle-info" style="font-size:24px; margin-bottom:8px; display:block;"></i>' .
				'<strong>' . esc_html__( 'No Supplier Listing Found', 'tpd-tool' ) . '</strong><br>' .
				'<span style="color:#6b7280; font-size:13px;">' . esc_html__( 'Please create a supplier listing in the Supplier Dashboard or verify the listing ID / slug in the shortcode.', 'tpd-tool' ) . '</span>' .
				'</div>';
		}

		$listing_id = $target_post->ID;

		global $post;
		$orig_post = $post;
		$post = $target_post;
		setup_postdata( $post );

		if ( ! defined( 'TPD_EMBEDDED_PROFILE' ) ) {
			define( 'TPD_EMBEDDED_PROFILE', true );
		}

		ob_start();
		if ( ! empty( $notice_banner ) ) {
			echo $notice_banner;
		}
		$template = TPD_TOOL_DIR . 'templates/supplier/single-supplier.php';
		if ( file_exists( $template ) ) {
			include $template;
		}
		$output = ob_get_clean();

		$post = $orig_post;
		if ( $post ) {
			setup_postdata( $post );
		} else {
			wp_reset_postdata();
		}

		return $output;
	}

	/**
	 * Shared Resolver for Travel Advisor CPT Post & User ID
	 */
	private static function resolve_advisor_target( $raw_id = 0, $user_id = 0, $slug = '', $allow_fb = true ) {
		if ( empty( $raw_id ) && ! empty( $_GET['advisor_id'] ) ) {
			$raw_id = sanitize_text_field( wp_unslash( $_GET['advisor_id'] ) );
		}
		if ( ! $user_id && ! empty( $_GET['user_id'] ) ) {
			$user_id = absint( $_GET['user_id'] );
		}

		$target_post = null;

		if ( $slug ) {
			$p = get_page_by_path( $slug, OBJECT, 'travel_advisor' );
			if ( $p ) {
				$target_post = $p;
			}
		}

		if ( ! $target_post && ! empty( $raw_id ) ) {
			if ( is_string( $raw_id ) && ! is_numeric( $raw_id ) ) {
				$p = get_page_by_path( sanitize_title( $raw_id ), OBJECT, 'travel_advisor' );
				if ( $p ) {
					$target_post = $p;
				}
			}
			if ( ! $target_post && is_numeric( $raw_id ) ) {
				$cid = absint( $raw_id );
				$p   = get_post( $cid );
				if ( $p && 'travel_advisor' === $p->post_type ) {
					$target_post = $p;
				} else {
					$by_meta = get_posts( array(
						'post_type'      => 'travel_advisor',
						'meta_key'       => 'tpd_assigned_user',
						'meta_value'     => $cid,
						'post_status'    => array( 'publish', 'draft' ),
						'posts_per_page' => 1,
					) );
					if ( ! empty( $by_meta ) ) {
						$target_post = $by_meta[0];
					} elseif ( get_userdata( $cid ) && TPD_Tool_Roles::is_advisor( $cid ) ) {
						$user_id = $cid;
					}
				}
			}
		}

		if ( ! $target_post && $user_id > 0 ) {
			$by_user = get_posts( array(
				'post_type'      => 'travel_advisor',
				'meta_key'       => 'tpd_assigned_user',
				'meta_value'     => $user_id,
				'post_status'    => array( 'publish', 'draft' ),
				'posts_per_page' => 1,
			) );
			if ( ! empty( $by_user ) ) {
				$target_post = $by_user[0];
			}
		}

		if ( ! $target_post ) {
			$cur_post_id = get_the_ID();
			if ( $cur_post_id && 'travel_advisor' === get_post_type( $cur_post_id ) ) {
				$target_post = get_post( $cur_post_id );
			}
		}

		if ( ! $target_post && ! $user_id && is_user_logged_in() && TPD_Tool_Roles::is_advisor( get_current_user_id() ) ) {
			$cur_uid  = get_current_user_id();
			$my_posts = get_posts( array(
				'post_type'      => 'travel_advisor',
				'meta_key'       => 'tpd_assigned_user',
				'meta_value'     => $cur_uid,
				'post_status'    => array( 'publish', 'draft' ),
				'posts_per_page' => 1,
			) );
			if ( ! empty( $my_posts ) ) {
				$target_post = $my_posts[0];
			} else {
				$user_id = $cur_uid;
			}
		}

		if ( ! $target_post && ! $user_id && $allow_fb ) {
			$sample = get_posts( array(
				'post_type'      => 'travel_advisor',
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'orderby'        => 'date',
				'order'          => 'DESC',
			) );
			if ( ! empty( $sample ) ) {
				$target_post = $sample[0];
			}
		}

		if ( $target_post && 'publish' !== $target_post->post_status ) {
			$cur_uid  = get_current_user_id();
			$assigned = (int) get_post_meta( $target_post->ID, 'tpd_assigned_user', true );
			if ( ! current_user_can( 'manage_options' ) && ( ! $cur_uid || ( (int) $target_post->post_author !== $cur_uid && $assigned !== $cur_uid ) ) ) {
				$target_post = null;
			}
		}

		return array(
			'post'    => $target_post,
			'user_id' => $user_id,
		);
	}

	/**
	 * Render Public Travel Advisor Profile (Full-Width Classic Layout — No Header / No Footer)
	 * [tpd_advisor_profile id="123" user_id="45" slug="kristi"]
	 */
	public static function render_advisor_profile( $atts = array() ) {
		$atts = shortcode_atts(
			array(
				'id'                  => 0,
				'advisor_id'          => 0,
				'user_id'             => 0,
				'slug'                => '',
				'fallback'            => 'yes',
				'location_mode'       => 'city_country',
				'show_cover'          => 'yes',
				'show_certifications' => 'yes',
				'show_specialties'    => 'yes',
				'show_reviews'        => 'yes',
				'accent_color'        => '#00808d',
				'warm_band_bg'        => '#edeae5',
				'cover_bg'            => '#b4b7b6',
			),
			$atts,
			'tpd_advisor_profile'
		);

		$resolved    = self::resolve_advisor_target(
			$atts['id'] ?: $atts['advisor_id'],
			absint( $atts['user_id'] ),
			sanitize_title( $atts['slug'] ),
			! in_array( strtolower( (string) $atts['fallback'] ), array( 'no', '0', 'false' ), true )
		);
		$target_post = $resolved['post'];
		$user_id     = $resolved['user_id'];

		if ( ! $target_post && ! $user_id ) {
			return '<div class="tpd-alert tpd-alert-info" style="margin:20px auto; max-width:800px; padding:20px; background:#eff6ff; border:1px solid #bfdbfe; border-radius:12px; color:#1e40af; font-size:14px; text-align:center;">' .
				'<strong>' . esc_html__( 'No Travel Advisor Profile Found', 'tpd-tool' ) . '</strong><br>' .
				'<span style="color:#64748b; font-size:13px;">' . esc_html__( 'Create a Travel Advisor profile or specify an Advisor ID in the widget settings.', 'tpd-tool' ) . '</span>' .
				'</div>';
		}

		$tpd_advisor_widget_args = array(
			'post_id'             => $target_post ? $target_post->ID : 0,
			'user_id'             => $user_id,
			'location_mode'       => $atts['location_mode'],
			'show_cover'          => $atts['show_cover'],
			'show_certifications' => $atts['show_certifications'],
			'show_specialties'    => $atts['show_specialties'],
			'show_reviews'        => $atts['show_reviews'],
			'accent_color'        => $atts['accent_color'],
			'warm_band_bg'        => $atts['warm_band_bg'],
			'cover_bg'            => $atts['cover_bg'],
		);

		ob_start();
		$template = TPD_TOOL_DIR . 'templates/advisor/single-advisor.php';
		if ( file_exists( $template ) ) {
			include $template;
		}
		return ob_get_clean();
	}

	/**
	 * Render Single Pro User Archive Card (For Elementor Loop Grids / Custom Archives)
	 * [tpd_advisor_card id="123"]
	 */
	public static function render_advisor_card( $atts = array() ) {
		$atts = shortcode_atts(
			array(
				'id'               => 0,
				'advisor_id'       => 0,
				'user_id'          => 0,
				'slug'             => '',
				'fallback'         => 'yes',
				'card_style'       => 'directory_row',
				'location_mode'    => 'city_country',
				'profile_base_url' => '',
				'excerpt_words'    => 24,
				'show_socials'     => 'yes',
				'accent_color'     => '#00808d',
				'gold_color'       => '#d4a017',
			),
			$atts,
			'tpd_advisor_card'
		);

		$resolved    = self::resolve_advisor_target(
			$atts['id'] ?: $atts['advisor_id'],
			absint( $atts['user_id'] ),
			sanitize_title( $atts['slug'] ),
			! in_array( strtolower( (string) $atts['fallback'] ), array( 'no', '0', 'false' ), true )
		);
		$target_post = $resolved['post'];

		if ( ! $target_post ) {
			return '<div class="tpd-alert tpd-alert-info" style="padding:14px; background:#eff6ff; border:1px solid #bfdbfe; border-radius:8px; color:#1e40af; font-size:13px;">' . esc_html__( 'No Travel Advisor card available.', 'tpd-tool' ) . '</div>';
		}

		$tpd_adv_card_args = array(
			'post_id'          => $target_post->ID,
			'location_mode'    => $atts['location_mode'],
			'profile_base_url' => $atts['profile_base_url'],
			'excerpt_words'    => absint( $atts['excerpt_words'] ) ?: 24,
			'show_socials'     => $atts['show_socials'],
			'accent_color'     => $atts['accent_color'],
			'gold_color'       => $atts['gold_color'],
		);

		$is_featured = in_array( sanitize_key( $atts['card_style'] ), array( 'featured', 'featured_card' ), true );
		$rel_tpl     = $is_featured ? 'templates/advisor/featured-card.php' : 'templates/advisor/archive-card.php';

		ob_start();
		$template = TPD_TOOL_DIR . $rel_tpl;
		if ( file_exists( $template ) ) {
			include $template;
		}
		return ob_get_clean();
	}

	/**
	 * Render Featured Travel Pros Multi-Column Grid (Hover Reveal: Email / Call / Inquire)
	 * [tpd_featured_advisors count="4" columns="4" tier_mode="paid_first"]
	 */
	public static function render_featured_advisors( $atts = array() ) {
		$atts = shortcode_atts(
			array(
				'count'            => 4,
				'columns'          => 4,
				'tier_mode'        => 'paid_first',
				'profile_base_url' => '',
				'location_mode'    => 'city_country',
				'excerpt_words'    => 16,
				'accent_color'     => '#00808d',
				'gold_color'       => '#d4a017',
			),
			$atts,
			'tpd_featured_advisors'
		);

		$count     = max( 1, min( 24, absint( $atts['count'] ) ) );
		$columns   = max( 1, min( 4, absint( $atts['columns'] ) ) );
		$tier_mode = sanitize_key( $atts['tier_mode'] );

		$all_posts = get_posts( array(
			'post_type'      => 'travel_advisor',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'date',
			'order'          => 'DESC',
		) );

		if ( empty( $all_posts ) ) {
			return '<div class="tpd-alert tpd-alert-info" style="padding:20px; background:#eff6ff; border:1px solid #bfdbfe; border-radius:10px; color:#1e40af; font-size:13.5px; text-align:center;">' . esc_html__( 'No published Travel Advisors found yet.', 'tpd-tool' ) . '</div>';
		}

		$weights = array( 'premium' => 3, 'standard' => 2, 'basic' => 1 );
		if ( 'premium_only' === $tier_mode ) {
			$all_posts = array_values( array_filter( $all_posts, function( $p ) {
				$uid  = (int) get_post_meta( $p->ID, 'tpd_assigned_user', true ) ?: (int) $p->post_author;
				$tier = ( $uid && function_exists( 'tpd_get_user_tier' ) ) ? tpd_get_user_tier( $uid ) : 'basic';
				return in_array( $tier, array( 'premium', 'standard' ), true );
			} ) );
		}

		if ( 'newest' !== $tier_mode ) {
			usort( $all_posts, function( $a, $b ) use ( $weights ) {
				$auid  = (int) get_post_meta( $a->ID, 'tpd_assigned_user', true ) ?: (int) $a->post_author;
				$buid  = (int) get_post_meta( $b->ID, 'tpd_assigned_user', true ) ?: (int) $b->post_author;
				$atier = ( $auid && function_exists( 'tpd_get_user_tier' ) ) ? tpd_get_user_tier( $auid ) : 'basic';
				$btier = ( $buid && function_exists( 'tpd_get_user_tier' ) ) ? tpd_get_user_tier( $buid ) : 'basic';
				$aw    = $weights[ $atier ] ?? 1;
				$bw    = $weights[ $btier ] ?? 1;
				if ( $aw === $bw ) {
					return strtotime( $b->post_date ) - strtotime( $a->post_date );
				}
				return ( $aw > $bw ) ? -1 : 1;
			} );
		}

		$selected = array_slice( $all_posts, 0, $count );
		if ( empty( $selected ) ) {
			return '';
		}

		$grid_id = wp_unique_id( 'tpd-feat-grid-' );
		ob_start();
		?>
		<div id="<?php echo esc_attr( $grid_id ); ?>" class="tpd-feat-grid" style="--tpd-fg-cols: <?php echo esc_attr( $columns ); ?>;">
			<style>
				#<?php echo esc_attr( $grid_id ); ?> {
					display: grid;
					grid-template-columns: repeat(var(--tpd-fg-cols, 4), minmax(0, 1fr));
					gap: 22px;
					width: 100%;
				}
				@media (max-width: 1100px) {
					#<?php echo esc_attr( $grid_id ); ?> { grid-template-columns: repeat(2, minmax(0, 1fr)); }
				}
				@media (max-width: 640px) {
					#<?php echo esc_attr( $grid_id ); ?> { grid-template-columns: 1fr; }
				}
			</style>
			<?php
			foreach ( $selected as $adv_p ) {
				$tpd_adv_card_args = array(
					'post_id'          => $adv_p->ID,
					'location_mode'    => $atts['location_mode'],
					'profile_base_url' => $atts['profile_base_url'],
					'excerpt_words'    => absint( $atts['excerpt_words'] ) ?: 16,
					'accent_color'     => $atts['accent_color'],
					'gold_color'       => $atts['gold_color'],
				);
				$tpl = TPD_TOOL_DIR . 'templates/advisor/featured-card.php';
				if ( file_exists( $tpl ) ) {
					include $tpl;
				}
			}
			?>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Render Full Advisor Archive Directory With Filters & Sort (Without Header or Footer)
	 * [tpd_advisor_directory per_page="10"]
	 */
	public static function render_advisor_directory( $atts = array() ) {
		$atts = shortcode_atts(
			array(
				'per_page'         => 10,
				'profile_base_url' => '',
				'show_breadcrumb'  => 'no',
				'show_sort'        => 'yes',
				'show_filters'     => 'yes',
				'location_mode'    => 'city_country',
				'excerpt_words'    => 24,
				'show_socials'     => 'yes',
				'accent_color'     => '#00808d',
			),
			$atts,
			'tpd_advisor_directory'
		);

		$tpd_adv_dir_args = array(
			'per_page'         => absint( $atts['per_page'] ) ?: 10,
			'profile_base_url' => $atts['profile_base_url'],
			'show_breadcrumb'  => $atts['show_breadcrumb'],
			'show_sort'        => $atts['show_sort'],
			'show_filters'     => $atts['show_filters'],
			'location_mode'    => $atts['location_mode'],
			'excerpt_words'    => absint( $atts['excerpt_words'] ) ?: 24,
			'show_socials'     => $atts['show_socials'],
			'accent_color'     => $atts['accent_color'],
		);

		ob_start();
		$template = TPD_TOOL_DIR . 'templates/advisor/advisor-directory.php';
		if ( file_exists( $template ) ) {
			include $template;
		}
		return ob_get_clean();
	}

	/**
	 * Render Landing Hero Directory Search Bar (No Header / No Footer)
	 * [tpd_hero_search target_url="/advisors/"]
	 */
	public static function render_hero_search( $atts = array() ) {
		$atts = shortcode_atts(
			array(
				'target_url'              => '',
				'placeholder_location'    => __( 'Pro Location', 'tpd-tool' ),
				'placeholder_style'       => __( 'Travel Style', 'tpd-tool' ),
				'placeholder_destination' => __( 'Travel Destination', 'tpd-tool' ),
				'param_location'          => 'location',
				'param_style'             => 'style',
				'param_destination'       => 'destination',
				'button_text'             => __( 'SEARCH', 'tpd-tool' ),
				'accent_color'            => '#00808d',
				'bar_bg'                  => 'rgba(164, 180, 196, 0.56)',
				'max_width'               => 1080,
				'input_height'            => 44,
				'border_radius'           => 6,
			),
			$atts,
			'tpd_hero_search'
		);

		$tpd_hero_search_args = $atts;

		ob_start();
		$template = TPD_TOOL_DIR . 'templates/shared/hero-search.php';
		if ( file_exists( $template ) ) {
			include $template;
		}
		return ob_get_clean();
	}

	/**
	 * Render Single Supplier Archive Card
	 * [tpd_supplier_card id="123"]
	 */
	public static function render_supplier_card( $atts = array() ) {
		$atts = shortcode_atts(
			array(
				'id'               => 0,
				'supplier_id'      => 0,
				'profile_base_url' => '',
				'excerpt_words'    => 24,
				'show_socials'     => 'yes',
				'accent_color'     => '#00808d',
			),
			$atts,
			'tpd_supplier_card'
		);

		$post_id = absint( $atts['id'] ?: $atts['supplier_id'] );
		if ( ! $post_id && ! empty( $_GET['supplier_id'] ) ) {
			$post_id = absint( $_GET['supplier_id'] );
		}
		if ( ! $post_id ) {
			$cur_id = get_the_ID();
			if ( $cur_id && 'supplier_listing' === get_post_type( $cur_id ) ) {
				$post_id = $cur_id;
			}
		}
		if ( ! $post_id ) {
			$sample = get_posts( array(
				'post_type'      => 'supplier_listing',
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'fields'         => 'ids',
			) );
			$post_id = ! empty( $sample[0] ) ? absint( $sample[0] ) : 0;
		}

		if ( ! $post_id ) {
			return '<div class="tpd-alert tpd-alert-info" style="padding:14px; background:#eff6ff; border:1px solid #bfdbfe; border-radius:8px; color:#1e40af; font-size:13px;">' . esc_html__( 'No Supplier card available.', 'tpd-tool' ) . '</div>';
		}

		$tpd_supp_card_args = array(
			'post_id'          => $post_id,
			'profile_base_url' => $atts['profile_base_url'],
			'excerpt_words'    => absint( $atts['excerpt_words'] ) ?: 24,
			'show_socials'     => $atts['show_socials'],
			'accent_color'     => $atts['accent_color'],
		);

		ob_start();
		$template = TPD_TOOL_DIR . 'templates/supplier/archive-card.php';
		if ( file_exists( $template ) ) {
			include $template;
		}
		return ob_get_clean();
	}

	/**
	 * Render Full Supplier Archive Directory With Filters & Sort (Without Header or Footer)
	 * [tpd_supplier_directory per_page="10"]
	 */
	public static function render_supplier_directory( $atts = array() ) {
		$atts = shortcode_atts(
			array(
				'per_page'         => 10,
				'profile_base_url' => '',
				'show_breadcrumb'  => 'no',
				'show_sort'        => 'yes',
				'show_filters'     => 'yes',
				'excerpt_words'    => 24,
				'show_socials'     => 'yes',
				'accent_color'     => '#00808d',
			),
			$atts,
			'tpd_supplier_directory'
		);

		$tpd_supp_dir_args = array(
			'per_page'         => absint( $atts['per_page'] ) ?: 10,
			'profile_base_url' => $atts['profile_base_url'],
			'show_breadcrumb'  => $atts['show_breadcrumb'],
			'show_sort'        => $atts['show_sort'],
			'show_filters'     => $atts['show_filters'],
			'excerpt_words'    => absint( $atts['excerpt_words'] ) ?: 24,
			'show_socials'     => $atts['show_socials'],
			'accent_color'     => $atts['accent_color'],
		);

		ob_start();
		$template = TPD_TOOL_DIR . 'templates/supplier/supplier-directory.php';
		if ( file_exists( $template ) ) {
			include $template;
		}
		return ob_get_clean();
	}

	/**
	 * Public AJAX Handler: Submit a Client Review onto an Advisor Profile
	 */
	public static function ajax_submit_advisor_review() {
		check_ajax_referer( 'tpd_nonce', 'nonce' );

		$post_id       = isset( $_POST['advisor_post_id'] ) ? absint( $_POST['advisor_post_id'] ) : 0;
		$reviewer_name = isset( $_POST['reviewer_name'] ) ? sanitize_text_field( wp_unslash( $_POST['reviewer_name'] ) ) : '';
		$trip_info     = isset( $_POST['trip_info'] ) ? sanitize_text_field( wp_unslash( $_POST['trip_info'] ) ) : '';
		$rating        = isset( $_POST['rating'] ) ? max( 1, min( 5, absint( $_POST['rating'] ) ) ) : 5;
		$comment       = isset( $_POST['comment'] ) ? sanitize_textarea_field( wp_unslash( $_POST['comment'] ) ) : '';

		if ( '' === $reviewer_name || '' === $comment ) {
			wp_send_json_error( array( 'message' => __( 'Please enter your name and review comment.', 'tpd-tool' ) ) );
		}

		$post = $post_id ? get_post( $post_id ) : null;
		if ( ! $post || 'travel_advisor' !== $post->post_type || 'publish' !== $post->post_status ) {
			wp_send_json_error( array( 'message' => __( 'Advisor profile not found.', 'tpd-tool' ) ) );
		}

		$client_ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0.0.0.0';
		$rate_key  = 'tpd_adv_review_' . md5( $client_ip . '_' . $post_id );
		$sent_cnt  = (int) get_transient( $rate_key );
		if ( $sent_cnt >= 5 ) {
			wp_send_json_error( array( 'message' => __( 'Too many review submissions. Please try again later.', 'tpd-tool' ) ) );
		}
		set_transient( $rate_key, $sent_cnt + 1, 10 * MINUTE_IN_SECONDS );

		$reviews = get_post_meta( $post_id, 'tpd_advisor_reviews', true );
		$reviews = is_array( $reviews ) ? $reviews : array();

		$entry = array(
			'id'         => 'rev_' . wp_generate_password( 8, false, false ),
			'author'     => $reviewer_name,
			'trip'       => $trip_info,
			'rating'     => $rating,
			'comment'    => $comment,
			'created_at' => current_time( 'mysql' ),
		);
		array_unshift( $reviews, $entry );
		update_post_meta( $post_id, 'tpd_advisor_reviews', $reviews );

		$total = count( $reviews );
		$sum   = 0;
		foreach ( $reviews as $rv ) {
			$sum += max( 1, min( 5, (int) ( $rv['rating'] ?? 5 ) ) );
		}
		$avg = $total > 0 ? round( $sum / $total, 1 ) : $rating;

		wp_send_json_success( array(
			'message'       => __( 'Thank you! Your review has been published.', 'tpd-tool' ),
			'review'        => $entry,
			'avg_rating'    => $avg,
			'reviews_count' => $total,
			'summary_label' => sprintf( __( '%1$s (%2$d %3$s)', 'tpd-tool' ), number_format( $avg, 1 ), $total, _n( 'Review', 'Reviews', $total, 'tpd-tool' ) ),
		) );
	}

	/**
	 * Render Public Supplier User / Representative Profile
	 * [tpd_supplier_user_profile user_id="123" rep_id="123"]
	 */
	public static function render_supplier_user_profile( $atts ) {
		$atts = shortcode_atts(
			array(
				'user_id' => 0,
				'rep_id'  => 0,
			),
			$atts,
			'tpd_supplier_user_profile'
		);

		$user_id = absint( $atts['user_id'] ?: $atts['rep_id'] );

		if ( ! defined( 'TPD_EMBEDDED_PROFILE' ) ) {
			define( 'TPD_EMBEDDED_PROFILE', true );
		}

		ob_start();
		$template = TPD_TOOL_DIR . 'templates/supplier/supplier-user-profile.php';
		if ( file_exists( $template ) ) {
			include $template;
		}
		return ob_get_clean();
	}

	/**
	 * Render Frontend Supplier Account Info & Profile Editor
	 * [tpd_supplier_account_info]
	 */
	public static function render_supplier_account_info( $atts ) {
		if ( ! defined( 'TPD_EMBEDDED_PROFILE' ) ) {
			define( 'TPD_EMBEDDED_PROFILE', true );
		}

		ob_start();
		$template = TPD_TOOL_DIR . 'templates/supplier/supplier-account-info.php';
		if ( file_exists( $template ) ) {
			include $template;
		}
		return ob_get_clean();
	}

	public static function render_admin_dashboard( $atts ) {
		ob_start();
		$template = TPD_TOOL_DIR . 'templates/admin/super-admin-dashboard.php';
		if ( file_exists( $template ) ) {
			include $template;
		}
		return ob_get_clean();
	}

	public static function render_advisor_login( $atts ) {
		ob_start();
		$template = TPD_TOOL_DIR . 'templates/auth/advisor-login.php';
		if ( file_exists( $template ) ) {
			include $template;
		}
		return ob_get_clean();
	}

	public static function render_supplier_login( $atts ) {
		ob_start();
		$template = TPD_TOOL_DIR . 'templates/auth/supplier-login.php';
		if ( file_exists( $template ) ) {
			include $template;
		}
		return ob_get_clean();
	}

	public static function render_admin_login( $atts ) {
		ob_start();
		$template = TPD_TOOL_DIR . 'templates/auth/admin-login.php';
		if ( file_exists( $template ) ) {
			include $template;
		}
		return ob_get_clean();
	}

	public static function render_portal_login( $atts = array() ) {
		$atts = shortcode_atts(
			array(
				'show_hero'      => 'yes',
				'default_portal' => 'advisor',
			),
			$atts,
			'tpd_portal_login'
		);
		ob_start();
		$template = TPD_TOOL_DIR . 'templates/auth/portal-login.php';
		if ( file_exists( $template ) ) {
			include $template;
		}
		return ob_get_clean();
	}

	public static function render_chat_inbox( $atts ) {
		ob_start();
		$template = TPD_TOOL_DIR . 'templates/shared/chat-box.php';
		if ( file_exists( $template ) ) {
			include $template;
		}
		return ob_get_clean();
	}

	public static function render_saved_suppliers( $atts ) {
		$atts = shortcode_atts(
			array(
				'user_id' => 0,
			),
			$atts,
			'tpd_saved_suppliers'
		);

		$user_id = $atts['user_id'] ? absint( $atts['user_id'] ) : get_current_user_id();
		return class_exists( 'TPD_Tool_Favorites' ) ? TPD_Tool_Favorites::render_saved_suppliers( $user_id ) : '';
	}

	public static function render_events_list( $atts ) {
		$atts = shortcode_atts(
			array(
				'title'       => __( 'Upcoming Events', 'tpd-tool' ),
				'show_title'  => 'yes',
				'limit'       => 4,
				'columns'     => 4,
				'button_text' => __( 'View Event', 'tpd-tool' ),
				'class'       => '',
				'mode'        => 'grid',
			),
			$atts,
			'tpd_events_list'
		);

		$show_title = ! in_array( strtolower( (string) $atts['show_title'] ), array( 'no', '0', 'false' ), true );

		return class_exists( 'TPD_Tool_Events' ) ? TPD_Tool_Events::render_events_grid( array(
			'title'       => $atts['title'],
			'show_title'  => $show_title,
			'limit'       => absint( $atts['limit'] ) ?: 4,
			'columns'     => absint( $atts['columns'] ) ?: 4,
			'button_text' => $atts['button_text'],
			'extra_class' => sanitize_html_class( $atts['class'] ),
			'mode'        => sanitize_key( $atts['mode'] ),
		) ) : '';
	}

	public static function render_advisor_registration( $atts ) {
		ob_start();
		$template = TPD_TOOL_DIR . 'templates/registration/advisor-registration.php';
		if ( file_exists( $template ) ) {
			include $template;
		}
		return ob_get_clean();
	}

	public static function render_supplier_registration( $atts ) {
		ob_start();
		$template = TPD_TOOL_DIR . 'templates/registration/supplier-registration.php';
		if ( file_exists( $template ) ) {
			include $template;
		}
		return ob_get_clean();
	}

	/**
	 * Render Public Trip Inquiry Form for an Advisor
	 * Usage: [tpd_advisor_inquiry_form advisor_id="123"]
	 */
	public static function render_inquiry_form( $atts ) {
		$atts = shortcode_atts(
			array(
				'advisor_id' => 0,
				'title'      => 'Request a Custom Travel Consultation',
			),
			$atts,
			'tpd_advisor_inquiry_form'
		);

		$advisor_id = absint( $atts['advisor_id'] );
		if ( ! $advisor_id ) {
			$post_id = get_the_ID();
			if ( $post_id && 'travel_advisor' === get_post_type( $post_id ) ) {
				$advisor_id = (int) get_post_meta( $post_id, 'tpd_assigned_user', true ) ?: $post_id;
			}
		}

		ob_start();
		?>
		<div class="tpd-inquiry-form-card" style="background:#ffffff; border:1px solid #e7e3db; border-radius:12px; padding:24px; box-shadow:0 4px 14px rgba(0,0,0,0.04); max-width:620px; margin:0 auto;">
			<h4 style="margin:0 0 8px; font-size:18px; color:#1e5d6f; font-weight:800;"><i class="fa-solid fa-paper-plane text-gold"></i> <?php echo esc_html( $atts['title'] ); ?></h4>
			<p style="margin:0 0 16px; font-size:13px; color:#6b7280;"><?php esc_html_e( 'Submit your travel dates, preferred destination, and budget directly to this verified travel advisor.', 'tpd-tool' ); ?></p>

			<form class="tpd-client-inquiry-form" method="post">
				<input type="hidden" name="action" value="tpd_submit_client_inquiry">
				<input type="hidden" name="advisor_id" value="<?php echo esc_attr( $advisor_id ); ?>">
				<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'tpd_nonce' ) ); ?>">

				<div class="tpd-form-grid-2" style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:12px;">
					<div>
						<label style="display:block; font-size:12px; font-weight:700; color:#2d3748; margin-bottom:4px;"><?php esc_html_e( 'Your Name *', 'tpd-tool' ); ?></label>
						<input type="text" name="traveler_name" required placeholder="Full Name" style="width:100%; padding:10px 12px; border:1px solid #d6d1c7; border-radius:8px; font-size:13px;">
					</div>
					<div>
						<label style="display:block; font-size:12px; font-weight:700; color:#2d3748; margin-bottom:4px;"><?php esc_html_e( 'Your Email *', 'tpd-tool' ); ?></label>
						<input type="email" name="traveler_email" required placeholder="email@example.com" style="width:100%; padding:10px 12px; border:1px solid #d6d1c7; border-radius:8px; font-size:13px;">
					</div>
				</div>

				<div class="tpd-form-grid-3" style="display:grid; grid-template-columns:repeat(3, 1fr); gap:12px; margin-bottom:12px;">
					<div>
						<label style="display:block; font-size:12px; font-weight:700; color:#2d3748; margin-bottom:4px;"><?php esc_html_e( 'Phone Number', 'tpd-tool' ); ?></label>
						<input type="tel" name="traveler_phone" placeholder="+1 (555) 000-0000" style="width:100%; padding:10px 12px; border:1px solid #d6d1c7; border-radius:8px; font-size:13px;">
					</div>
					<div>
						<label style="display:block; font-size:12px; font-weight:700; color:#2d3748; margin-bottom:4px;"><?php esc_html_e( 'Destination *', 'tpd-tool' ); ?></label>
						<input type="text" name="destination" required placeholder="e.g. Italy, Caribbean" style="width:100%; padding:10px 12px; border:1px solid #d6d1c7; border-radius:8px; font-size:13px;">
					</div>
					<div>
						<label style="display:block; font-size:12px; font-weight:700; color:#2d3748; margin-bottom:4px;"><?php esc_html_e( 'Approx Budget', 'tpd-tool' ); ?></label>
						<select name="budget" style="width:100%; padding:10px 12px; border:1px solid #d6d1c7; border-radius:8px; font-size:13px; background:#fff;">
							<option value="$2,500 - $5,000">$2,500 - $5,000</option>
							<option value="$5,000 - $10,000" selected>$5,000 - $10,000</option>
							<option value="$10,000 - $20,000">$10,000 - $20,000</option>
							<option value="$20,000+">$20,000+ (Luxury)</option>
						</select>
					</div>
				</div>

				<div class="tpd-form-grid-2" style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:12px;">
					<div>
						<label style="display:block; font-size:12px; font-weight:700; color:#2d3748; margin-bottom:4px;"><?php esc_html_e( 'Estimated Travel Dates', 'tpd-tool' ); ?></label>
						<input type="text" name="travel_dates" placeholder="e.g. June 2026 or Spring 2026" style="width:100%; padding:10px 12px; border:1px solid #d6d1c7; border-radius:8px; font-size:13px;">
					</div>
					<div>
						<label style="display:block; font-size:12px; font-weight:700; color:#2d3748; margin-bottom:4px;"><?php esc_html_e( 'Number of Travelers', 'tpd-tool' ); ?></label>
						<input type="text" name="passengers" placeholder="e.g. 2 Adults, 2 Kids" style="width:100%; padding:10px 12px; border:1px solid #d6d1c7; border-radius:8px; font-size:13px;">
					</div>
				</div>

				<div style="margin-bottom:14px;">
					<label style="display:block; font-size:12px; font-weight:700; color:#2d3748; margin-bottom:4px;"><?php esc_html_e( 'Trip Details & Requests *', 'tpd-tool' ); ?></label>
					<textarea name="message" rows="3" required placeholder="Tell the advisor about your dream itinerary, preferences, accommodation style, etc." style="width:100%; padding:10px 12px; border:1px solid #d6d1c7; border-radius:8px; font-size:13px;"></textarea>
				</div>

				<div class="tpd-inquiry-status" style="display:none; padding:10px 14px; border-radius:8px; font-size:13px; margin-bottom:12px;"></div>

				<button type="submit" class="tpd-btn tpd-btn-darkblue tpd-btn-block" style="width:100%; padding:12px; font-size:14px; font-weight:700;">
					<i class="fa-solid fa-paper-plane"></i> <?php esc_html_e( 'Submit Trip Inquiry', 'tpd-tool' ); ?>
				</button>
			</form>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Inquire Button that opens modal or scrolls to inquiry form
	 */
	public static function render_inquire_button( $atts ) {
		$atts = shortcode_atts(
			array(
				'advisor_id' => 0,
				'label'      => 'Inquire with Advisor',
				'class'      => '',
			),
			$atts,
			'tpd_inquire_button'
		);

		return sprintf(
			'<button type="button" class="tpd-btn tpd-btn-primary tpd-btn-open-inquiry-modal %s" data-advisor-id="%d"><i class="fa-solid fa-paper-plane"></i> %s</button>',
			esc_attr( $atts['class'] ),
			absint( $atts['advisor_id'] ),
			esc_html( $atts['label'] )
		);
	}

	/**
	 * AJAX Handler for Client Trip Inquiry Submissions
	 */
	public static function ajax_submit_client_inquiry() {
		check_ajax_referer( 'tpd_nonce', 'nonce' );

		$name        = isset( $_POST['traveler_name'] ) ? sanitize_text_field( wp_unslash( $_POST['traveler_name'] ) ) : '';
		$email       = isset( $_POST['traveler_email'] ) ? sanitize_email( wp_unslash( $_POST['traveler_email'] ) ) : '';
		$phone       = isset( $_POST['traveler_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['traveler_phone'] ) ) : '';
		$destination = isset( $_POST['destination'] ) ? sanitize_text_field( wp_unslash( $_POST['destination'] ) ) : '';
		$dates       = isset( $_POST['travel_dates'] ) ? sanitize_text_field( wp_unslash( $_POST['travel_dates'] ) ) : '';
		$passengers  = isset( $_POST['passengers'] ) ? sanitize_text_field( wp_unslash( $_POST['passengers'] ) ) : '';
		$budget      = isset( $_POST['budget'] ) ? sanitize_text_field( wp_unslash( $_POST['budget'] ) ) : '';
		$msg         = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';
		$advisor_id  = isset( $_POST['advisor_id'] ) ? absint( $_POST['advisor_id'] ) : 0;

		if ( empty( $name ) || empty( $email ) || ! is_email( $email ) || empty( $destination ) ) {
			wp_send_json_error( array( 'message' => __( 'Please enter a valid name, email address, and destination.', 'tpd-tool' ) ) );
		}

		$client_ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0.0.0.0';
		$rate_key  = 'tpd_client_inquiry_' . md5( $client_ip );
		$sent_cnt  = (int) get_transient( $rate_key );
		if ( $sent_cnt >= 5 ) {
			wp_send_json_error( array( 'message' => __( 'Too many inquiry submissions. Please wait a few minutes before sending another.', 'tpd-tool' ) ) );
		}
		set_transient( $rate_key, $sent_cnt + 1, 10 * MINUTE_IN_SECONDS );

		// Resolve valid advisor user ID (from advisor user ID or travel_advisor CPT ID) — never target arbitrary users/admins.
		$resolved_advisor_uid = 0;
		$advisor_email        = '';
		if ( $advisor_id > 0 ) {
			$u = get_userdata( $advisor_id );
			if ( $u && TPD_Tool_Roles::is_advisor( $advisor_id ) && TPD_Tool_Roles::is_account_active( $advisor_id ) ) {
				$resolved_advisor_uid = $advisor_id;
				$advisor_email        = $u->user_email;
			} else {
				$adv_post = get_post( $advisor_id );
				if ( $adv_post && 'travel_advisor' === $adv_post->post_type && 'publish' === $adv_post->post_status ) {
					$assigned_uid = (int) get_post_meta( $advisor_id, 'tpd_assigned_user', true ) ?: (int) $adv_post->post_author;
					$au           = $assigned_uid ? get_userdata( $assigned_uid ) : null;
					if ( $au && TPD_Tool_Roles::is_advisor( $assigned_uid ) && TPD_Tool_Roles::is_account_active( $assigned_uid ) ) {
						$resolved_advisor_uid = $assigned_uid;
						$advisor_email        = $au->user_email;
					}
				}
			}
		}

		if ( ! $resolved_advisor_uid ) {
			wp_send_json_error( array( 'message' => __( 'The selected travel advisor could not be found.', 'tpd-tool' ) ) );
		}

		$post_id = wp_insert_post( array(
			'post_type'    => 'tpd_inquiry',
			'post_status'  => 'publish',
			'post_title'   => sprintf( 'Inquiry from %s for %s', $name, $destination ),
			'post_content' => $msg,
			'post_author'  => $resolved_advisor_uid,
		) );

		if ( is_wp_error( $post_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Failed to submit inquiry. Please try again.', 'tpd-tool' ) ) );
		}

		update_post_meta( $post_id, '_tpd_advisor_id', $resolved_advisor_uid );
		update_post_meta( $post_id, '_tpd_traveler_name', $name );
		update_post_meta( $post_id, '_tpd_traveler_email', $email );
		update_post_meta( $post_id, '_tpd_traveler_phone', $phone );
		update_post_meta( $post_id, '_tpd_destination', $destination );
		update_post_meta( $post_id, '_tpd_travel_dates', $dates );
		update_post_meta( $post_id, '_tpd_passengers', $passengers );
		update_post_meta( $post_id, '_tpd_budget', $budget );
		update_post_meta( $post_id, '_tpd_status', 'New' );
		update_post_meta( $post_id, '_tpd_timestamp', current_time( 'timestamp' ) );

		if ( is_email( $advisor_email ) ) {
			$subj      = sprintf( '[TPD Lead] New Trip Inquiry from %s on Travel Partner Directory', $name );
			$safe_name = trim( str_replace( array( "\r", "\n", '<', '>', '"' ), '', $name ) );
			$body      = "Hi,\n\nYou have received a new client trip inquiry on Travel Partner Directory:\n\n" .
				"Traveler Name: " . $name . "\n" .
				"Email: " . $email . "\n" .
				"Phone: " . $phone . "\n" .
				"Destination: " . $destination . "\n" .
				"Estimated Dates: " . $dates . "\n" .
				"Passengers: " . $passengers . "\n" .
				"Budget: " . $budget . "\n\n" .
				"Trip Details:\n" . $msg . "\n\n" .
				"Log in to your Advisor Dashboard to manage this lead:\n" .
				home_url( '/advisor-dashboard/?tab=inquiries' ) . "\n\n" .
				"Travel Partner Directory by TARC\n";

			wp_mail( $advisor_email, $subj, $body, array( 'Reply-To: ' . ( '' !== $safe_name ? $safe_name : 'Traveler' ) . ' <' . $email . '>' ) );
		}

		wp_send_json_success( array(
			'message' => __( 'Thank you! Your inquiry has been sent to the advisor. They will be in touch shortly.', 'tpd-tool' ),
		) );
	}
}

TPD_Tool_Shortcodes::init();
