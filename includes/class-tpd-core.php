<?php
/**
 * Core Orchestrator for TPD Tool
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class TPD_Tool_Core {

	private static $instance = null;

	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'template_include', array( $this, 'template_loader' ), 999 );
		add_action( 'template_redirect', array( $this, 'no_page_cache_for_logged_in' ), 0 );
		add_action( 'admin_init', array( $this, 'restrict_admin_access' ) );
		add_action( 'after_setup_theme', array( $this, 'hide_admin_bar' ) );
		add_action( 'admin_menu', array( $this, 'register_admin_menu' ) );
		add_filter( 'login_redirect', array( $this, 'custom_login_redirect' ), 10, 3 );
	}

	public function enqueue_assets() {
		$css_ver     = file_exists( TPD_TOOL_DIR . 'assets/css/tpd-tool.css' ) ? filemtime( TPD_TOOL_DIR . 'assets/css/tpd-tool.css' ) : TPD_TOOL_VERSION;
		$chat_ver    = file_exists( TPD_TOOL_DIR . 'assets/css/tpd-chat.css' ) ? filemtime( TPD_TOOL_DIR . 'assets/css/tpd-chat.css' ) : TPD_TOOL_VERSION;
		$chat_js_ver = file_exists( TPD_TOOL_DIR . 'assets/js/tpd-chat.js' ) ? filemtime( TPD_TOOL_DIR . 'assets/js/tpd-chat.js' ) : TPD_TOOL_VERSION;
		$dash_ver    = file_exists( TPD_TOOL_DIR . 'assets/js/tpd-dashboard.js' ) ? filemtime( TPD_TOOL_DIR . 'assets/js/tpd-dashboard.js' ) : TPD_TOOL_VERSION;
		$adm_ver     = file_exists( TPD_TOOL_DIR . 'assets/js/tpd-admin.js' ) ? filemtime( TPD_TOOL_DIR . 'assets/js/tpd-admin.js' ) : TPD_TOOL_VERSION;

		// Font Awesome 6
		wp_enqueue_style( 'font-awesome-6', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css', array(), '6.5.1' );

		// Google Fonts
		wp_enqueue_style( 'tpd-fonts', 'https://fonts.googleapis.com/css2?family=Open+Sans:wght@300;400;500;600;700;800&family=Playfair+Display:ital,wght@0,600;0,700;1,400&family=Caveat:wght@600&display=swap', array(), null );

		// TPD Tool Stylesheet
		wp_enqueue_style( 'tpd-tool-style', TPD_TOOL_URL . 'assets/css/tpd-tool.css', array( 'font-awesome-6', 'tpd-fonts' ), $css_ver );
		wp_enqueue_style( 'tpd-chat-style', TPD_TOOL_URL . 'assets/css/tpd-chat.css', array( 'tpd-tool-style' ), $chat_ver );

		// Scripts
		$form_cfg   = class_exists( 'TPD_Tool_Settings' ) ? TPD_Tool_Settings::get_form_config() : array();
		$places_key = ! empty( $form_cfg['google_places_api_key'] ) ? sanitize_text_field( $form_cfg['google_places_api_key'] ) : '';
		$dash_deps  = array( 'jquery' );
		if ( '' !== $places_key ) {
			wp_enqueue_script(
				'tpd-google-places',
				'https://maps.googleapis.com/maps/api/js?key=' . rawurlencode( $places_key ) . '&libraries=places',
				array(),
				null,
				true
			);
			$dash_deps[] = 'tpd-google-places';
		}

		wp_enqueue_script( 'tpd-dashboard-js', TPD_TOOL_URL . 'assets/js/tpd-dashboard.js', $dash_deps, $dash_ver, true );
		wp_enqueue_script( 'tpd-chat-js', TPD_TOOL_URL . 'assets/js/tpd-chat.js', array( 'jquery' ), $chat_js_ver, true );
		wp_enqueue_script( 'tpd-admin-js', TPD_TOOL_URL . 'assets/js/tpd-admin.js', array( 'jquery' ), $adm_ver, true );

		$current_uid = get_current_user_id();

		if ( current_user_can( 'manage_options' ) && function_exists( 'wp_enqueue_media' ) ) {
			wp_enqueue_media();
		}

		$is_admin_user    = TPD_Tool_Roles::is_admin( $current_uid );
		$localize_payload = array(
			'ajax_url'       => admin_url( 'admin-ajax.php' ),
			'nonce'          => wp_create_nonce( 'tpd_nonce' ),
			'chat_nonce'     => wp_create_nonce( 'tpd_chat_nonce' ),
			'admin_nonce'    => $is_admin_user ? wp_create_nonce( 'tpd_admin_nonce' ) : '',
			'site_url'       => home_url(),
			'user_id'        => $current_uid,
			'user_tier'      => tpd_get_user_tier( $current_uid ),
			'is_advisor'     => TPD_Tool_Roles::is_advisor( $current_uid ),
			'is_supplier'    => TPD_Tool_Roles::is_supplier( $current_uid ),
			'is_admin'       => $is_admin_user,
			'places_enabled' => ( '' !== $places_key ),
		);

		wp_localize_script( 'tpd-dashboard-js', 'tpd_data', $localize_payload );
		wp_localize_script( 'tpd-admin-js', 'tpd_data', $localize_payload );
	}

	public function enqueue_admin_assets() {
		$css_ver = file_exists( TPD_TOOL_DIR . 'assets/css/tpd-tool.css' ) ? filemtime( TPD_TOOL_DIR . 'assets/css/tpd-tool.css' ) : TPD_TOOL_VERSION;
		$adm_ver = file_exists( TPD_TOOL_DIR . 'assets/js/tpd-admin.js' ) ? filemtime( TPD_TOOL_DIR . 'assets/js/tpd-admin.js' ) : TPD_TOOL_VERSION;

		wp_enqueue_style( 'font-awesome-6', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css', array(), '6.5.1' );
		wp_enqueue_style( 'tpd-fonts', 'https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600;700;800&family=Playfair+Display:wght@500;600;700&display=swap', array(), null );
		wp_enqueue_style( 'tpd-tool-style', TPD_TOOL_URL . 'assets/css/tpd-tool.css', array( 'font-awesome-6' ), $css_ver );
		wp_enqueue_script( 'tpd-admin-js', TPD_TOOL_URL . 'assets/js/tpd-admin.js', array( 'jquery' ), $adm_ver, true );

		if ( function_exists( 'wp_enqueue_media' ) ) {
			wp_enqueue_media();
		}

		wp_localize_script( 'tpd-admin-js', 'tpd_data', array(
			'ajax_url'    => admin_url( 'admin-ajax.php' ),
			'nonce'       => wp_create_nonce( 'tpd_nonce' ),
			'admin_nonce' => wp_create_nonce( 'tpd_admin_nonce' ),
		) );
	}

	/**
	 * Logged-in pages (dashboards, courses, messages, plans) are personal and change
	 * all the time, so page caches must not keep copies of them. nocache_headers()
	 * alone is not enough: LiteSpeed Cache's private cache ignores Cache-Control.
	 * Guests are unaffected, so public pages stay cached.
	 */
	public function no_page_cache_for_logged_in() {
		if ( ! is_user_logged_in() ) {
			return;
		}
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		do_action( 'litespeed_control_set_nocache', 'TPD: logged-in pages are personal' );
	}

	public function template_loader( $template ) {
		// Never override Elementor editor preview, Elementor Canvas/Full Width, Theme Builder, or Elementor-built pages.
		if ( isset( $_GET['elementor-preview'] ) || isset( $_REQUEST['elementor-preview'] ) || is_singular( 'elementor_library' ) ) {
			return $template;
		}
		if ( did_action( 'elementor/loaded' ) && class_exists( '\Elementor\Plugin' ) ) {
			$el = \Elementor\Plugin::$instance;
			if ( isset( $el->preview ) && method_exists( $el->preview, 'is_preview_mode' ) && $el->preview->is_preview_mode() ) {
				return $template;
			}
		}
		if ( is_string( $template ) && false !== strpos( wp_normalize_path( $template ), '/elementor' ) ) {
			return $template;
		}
		$queried_id = get_queried_object_id();
		if ( $queried_id && 'builder' === get_post_meta( $queried_id, '_elementor_edit_mode', true ) ) {
			return $template;
		}

		$uri = trim( parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH ), '/' );

		// Advisor Dashboard — Strictly Protected
		if ( $uri === 'advisor-dashboard' || is_page( 'advisor-dashboard' ) || $uri === 'advisor-portal' ) {
			TPD_Tool_Roles::enforce_portal_access( 'advisor' );
			$file = TPD_TOOL_DIR . 'templates/advisor/dashboard.php';
			if ( file_exists( $file ) ) {
				status_header( 200 );
				return $file;
			}
		}

		// Supplier Dashboard — Strictly Protected
		if ( $uri === 'supplier-dashboard' || is_page( 'supplier-dashboard' ) || $uri === 'supplier-portal' ) {
			TPD_Tool_Roles::enforce_portal_access( 'supplier' );
			$file = TPD_TOOL_DIR . 'templates/supplier/dashboard.php';
			if ( file_exists( $file ) ) {
				status_header( 200 );
				return $file;
			}
		}

		// Super Admin Dashboard — Strictly Protected (Admins Only)
		if ( $uri === 'tpd-admin' || is_page( 'tpd-admin' ) ) {
			TPD_Tool_Roles::enforce_portal_access( 'admin' );
			$file = TPD_TOOL_DIR . 'templates/admin/super-admin-dashboard.php';
			if ( file_exists( $file ) ) {
				status_header( 200 );
				return $file;
			}
		}

		// Advisor Registration Page
		if ( $uri === 'advisor-registration' || is_page( 'advisor-registration' ) ) {
			$file = TPD_TOOL_DIR . 'templates/registration/advisor-registration.php';
			if ( file_exists( $file ) ) {
				status_header( 200 );
				return $file;
			}
		}

		// Supplier Registration Page
		if ( $uri === 'supplier-registration' || is_page( 'supplier-registration' ) ) {
			$file = TPD_TOOL_DIR . 'templates/registration/supplier-registration.php';
			if ( file_exists( $file ) ) {
				status_header( 200 );
				return $file;
			}
		}

		// Unified Portal Login (Travel Advisor & Supplier Partner - replaces separate dedicated pages)
		$is_portal_home = ( is_front_page() || is_home() || '' === $uri ) && get_option( 'tpd_enable_homepage_portal_login', 0 );
		if ( $is_portal_home || in_array( $uri, array( 'portal-login', 'tarc-login', 'portal', 'dual-login', 'gateway', 'login', 'member-login', 'advisor-login', 'supplier-login', 'tpd-login' ), true ) || is_page( array( 'portal-login', 'tarc-login', 'portal', 'dual-login', 'login', 'member-login', 'advisor-login', 'supplier-login' ) ) ) {
			$file = TPD_TOOL_DIR . 'templates/auth/portal-login.php';
			if ( file_exists( $file ) ) {
				status_header( 200 );
				return $file;
			}
		}

		// Dedicated Super Admin Login Page
		if ( in_array( $uri, array( 'admin-login', 'tpd-admin-login', 'super-admin-login' ), true ) || is_page( array( 'admin-login', 'tpd-admin-login', 'super-admin-login' ) ) ) {
			$file = TPD_TOOL_DIR . 'templates/auth/admin-login.php';
			if ( file_exists( $file ) ) {
				status_header( 200 );
				return $file;
			}
		}

		// Public Supplier User / Representative Profile
		if ( in_array( $uri, array( 'supplier-profile', 'rep-profile', 'supplier-rep-profile' ), true ) || is_page( array( 'supplier-profile', 'rep-profile', 'supplier-rep-profile' ) ) ) {
			$file = TPD_TOOL_DIR . 'templates/supplier/supplier-user-profile.php';
			if ( file_exists( $file ) ) {
				status_header( 200 );
				return $file;
			}
		}

		// Supplier Account Info & Profile Editor
		if ( in_array( $uri, array( 'supplier-account-info', 'supplier-profile-edit' ), true ) || is_page( array( 'supplier-account-info', 'supplier-profile-edit' ) ) ) {
			$file = TPD_TOOL_DIR . 'templates/supplier/supplier-account-info.php';
			if ( file_exists( $file ) ) {
				status_header( 200 );
				return $file;
			}
		}

		// Single Supplier Listing Profile / Showcase
		if ( is_singular( 'supplier_listing' ) ) {
			// If Elementor Pro Theme Builder handles Single supplier_listing, let Elementor Pro render it.
			if ( class_exists( '\ElementorPro\Modules\ThemeBuilder\Module' ) ) {
				$conditions = \ElementorPro\Modules\ThemeBuilder\Module::instance()->get_conditions_manager();
				if ( $conditions && ! empty( $conditions->get_documents_for_location( 'single' ) ) ) {
					return $template;
				}
			}
			$theme_file = locate_template( array( 'single-supplier_listing.php', 'single-supplier.php' ) );
			if ( $theme_file ) {
				return $theme_file;
			}
			$file = TPD_TOOL_DIR . 'templates/supplier/single-supplier.php';
			if ( file_exists( $file ) ) {
				status_header( 200 );
				return $file;
			}
		}

		return $template;
	}

	public function restrict_admin_access() {
		if ( wp_doing_ajax() || ( defined( 'DOING_CRON' ) && DOING_CRON ) ) {
			return;
		}
		if ( current_user_can( 'manage_options' ) ) {
			return;
		}

		$user = wp_get_current_user();
		if ( in_array( 'travel_advisor', (array) $user->roles, true ) ) {
			wp_safe_redirect( home_url( '/advisor-dashboard/' ) );
			exit;
		}
		if ( in_array( 'supplier', (array) $user->roles, true ) ) {
			wp_safe_redirect( home_url( '/supplier-dashboard/' ) );
			exit;
		}
	}

	public function hide_admin_bar() {
		if ( ! is_user_logged_in() ) return;
		$user = wp_get_current_user();
		if ( in_array( 'travel_advisor', (array) $user->roles, true ) || in_array( 'supplier', (array) $user->roles, true ) ) {
			show_admin_bar( false );
		}
	}

	public function register_admin_menu() {
		add_menu_page(
			__( 'TPD Super Admin', 'tpd-tool' ),
			__( 'TPD Control Hub', 'tpd-tool' ),
			'manage_options',
			'tpd-super-admin',
			array( $this, 'render_super_admin_page' ),
			'dashicons-superhero',
			3
		);
	}

	public function render_super_admin_page() {
		add_filter( 'admin_footer_text', '__return_empty_string', 999 );
		add_filter( 'update_footer', '__return_empty_string', 999 );
		include TPD_TOOL_DIR . 'templates/admin/super-admin-dashboard.php';
	}

	public function custom_login_redirect( $redirect_to, $requested_redirect_to, $user ) {
		if ( ! is_a( $user, 'WP_User' ) ) {
			return $redirect_to;
		}

		// If a specific redirect destination was requested, honor it (including /wp-admin/)
		if ( ! empty( $requested_redirect_to ) ) {
			return $requested_redirect_to;
		}

		// Clean separation: WP admin login stays in /wp-admin/ for administrators
		if ( in_array( 'administrator', (array) $user->roles, true ) ) {
			return admin_url();
		}
		if ( in_array( 'travel_advisor', (array) $user->roles, true ) ) {
			return home_url( '/advisor-dashboard/' );
		}
		if ( in_array( 'supplier', (array) $user->roles, true ) ) {
			return home_url( '/supplier-dashboard/' );
		}

		return $redirect_to;
	}

	public static function activate() {
		TPD_Tool_Roles::register_roles();
		TPD_Tool_CPT::register_all();
		TPD_Tool_Tiers::ensure_default_permissions();
		if ( class_exists( 'TPD_Tool_Financial' ) ) {
			TPD_Tool_Financial::create_table();
		}
		if ( class_exists( 'TPD_Tool_Resources' ) ) {
			TPD_Tool_Resources::ensure_defaults();
		}
		// Only real essentials here. Demo accounts used to be created on every activation (T11).
		TPD_Tool_Seeder::seed_essentials();
		flush_rewrite_rules();
	}

	public static function deactivate() {
		wp_clear_scheduled_hook( 'tpd_daily_plan_expiration_check' );
		flush_rewrite_rules();
	}
}
