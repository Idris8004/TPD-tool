<?php
/**
 * Security & production-readiness regression tests.
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

class SecurityAuditTest extends LmsTestCase {

	private $saved_claims;
	private $saved_resources;
	private $post_ids = array();

	protected function setUp(): void {
		parent::setUp();
		$this->saved_claims    = get_option( 'tpd_pending_listing_claims' );
		$this->saved_resources = get_option( TPD_Tool_Resources::OPT_RESOURCES );
	}

	protected function tearDown(): void {
		update_option( 'tpd_pending_listing_claims', $this->saved_claims );
		update_option( TPD_Tool_Resources::OPT_RESOURCES, $this->saved_resources );
		foreach ( $this->post_ids as $pid ) {
			wp_delete_post( $pid, true );
		}
		$_POST = $_REQUEST = $_FILES = array();
		parent::tearDown();
	}

	private function ajax( callable $handler, array $post, $nonce_action = 'tpd_nonce' ) {
		$_POST = $_REQUEST = $post + array( 'nonce' => wp_create_nonce( $nonce_action ) );
		$doing = static function () { return true; };
		$die   = static function () {
			return static function () { throw new RuntimeException( 'ajax_die' ); };
		};
		add_filter( 'wp_doing_ajax', $doing );
		add_filter( 'wp_die_ajax_handler', $die );
		ob_start();
		try {
			$handler();
		} catch ( RuntimeException $e ) {
		} finally {
			$out = ob_get_clean();
			remove_filter( 'wp_doing_ajax', $doing );
			remove_filter( 'wp_die_ajax_handler', $die );
		}
		return json_decode( $out, true );
	}

	public function test_dynamic_fields_whitelist_blocks_arbitrary_meta_overwrite() {
		$user_id = $this->make_user( 'travel_advisor' );
		update_user_meta( $user_id, 'tpd_user_tier', 'basic' );

		$post_id = wp_insert_post( array(
			'post_type'   => 'travel_advisor',
			'post_title'  => 'Whitelist Test Advisor',
			'post_status' => 'publish',
			'post_author' => $user_id,
		) );
		$this->post_ids[] = $post_id;

		$_POST['tpd_dyn'] = array(
			'tpd_user_tier'   => 'premium',
			'wp_capabilities' => array( 'administrator' => true ),
			'plan_expires_at' => '2099-12-31',
		);

		TPD_Tool_CPT::save_dynamic_fields_submission( 'travel_advisor', $post_id, $user_id );

		$this->assertSame( 'basic', get_user_meta( $user_id, 'tpd_user_tier', true ) );
		$this->assertSame( '', get_user_meta( $user_id, 'plan_expires_at', true ) );
		$this->assertSame( false, user_can( $user_id, 'manage_options' ) );
	}

	public function test_media_upload_rejects_svg() {
		$user_id = $this->make_user( 'supplier' );
		wp_set_current_user( $user_id );

		$_FILES['file'] = array(
			'name'     => 'xss.svg',
			'type'     => 'image/svg+xml',
			'tmp_name' => __FILE__,
			'error'    => UPLOAD_ERR_OK,
			'size'     => 100,
		);

		$res = $this->ajax( array( 'TPD_Tool_Profile_Editor', 'ajax_upload_media' ), array() );
		$this->assertSame( false, ! empty( $res['success'] ), wp_json_encode( $res ) );
	}

	public function test_check_registration_email_redacts_pii_for_logged_out_visitor() {
		$supplier = $this->make_user( 'supplier' );
		wp_update_user( array( 'ID' => $supplier, 'first_name' => 'SecretFirst', 'last_name' => 'SecretLast' ) );
		update_user_meta( $supplier, 'tpd_phone', '+15551234567' );
		update_user_meta( $supplier, 'tpd_country', 'Canada' );

		wp_set_current_user( 0 );
		$res = $this->ajax( array( 'TPD_Tool_Registration', 'ajax_check_registration_email' ), array(
			'email'       => get_userdata( $supplier )->user_email,
			'target_role' => 'travel_advisor',
		) );

		$this->assertTrue( ! empty( $res['success'] ), wp_json_encode( $res ) );
		$this->assertSame( 'cross_role_available', $res['data']['status'] );
		$this->assertSame( '', $res['data']['first_name'] );
		$this->assertSame( '', $res['data']['last_name'] );
		$this->assertSame( '', $res['data']['phone'] );
		$this->assertSame( '', $res['data']['existing_username'] );
	}

	public function test_resources_api_redacts_locked_file_url() {
		$advisor = $this->make_user( 'travel_advisor' );
		update_user_meta( $advisor, 'tpd_user_tier', 'basic' );
		wp_set_current_user( $advisor );

		update_option( TPD_Tool_Resources::OPT_RESOURCES, array(
			'paid_kit' => array(
				'id'            => 'paid_kit',
				'title'         => 'Paid Toolkit',
				'price'         => 99.00,
				'tier_included' => 'none',
				'file_url'      => 'https://example.com/secret-paid-file.pdf',
				'status'        => 'published',
			),
		) );

		$res = $this->ajax( array( 'TPD_Tool_Resources', 'ajax_get_resources_data' ), array() );
		$this->assertTrue( ! empty( $res['success'] ), wp_json_encode( $res ) );
		$this->assertSame( 1, count( $res['data']['resources'] ) );
		$this->assertSame( false, $res['data']['resources'][0]['has_access'] );
		$this->assertSame( '', $res['data']['resources'][0]['file_url'] );
	}

	public function test_get_claims_does_not_seed_fake_claim_and_rejects_non_listing() {
		delete_option( 'tpd_pending_listing_claims' );
		$this->assertSame( array(), TPD_Tool_Profile_Editor::get_claims() );

		$supplier = $this->make_user( 'supplier' );
		wp_set_current_user( $supplier );

		$page_id = wp_insert_post( array(
			'post_type'   => 'page',
			'post_title'  => 'Ordinary Page',
			'post_status' => 'publish',
		) );
		$this->post_ids[] = $page_id;

		$res = $this->ajax( array( 'TPD_Tool_Profile_Editor', 'ajax_submit_claim_listing' ), array(
			'listing_id'  => $page_id,
			'claim_notes' => 'Trying to claim a page',
		) );
		$this->assertSame( false, ! empty( $res['success'] ), wp_json_encode( $res ) );
	}

	public function test_events_do_not_return_fake_default_models() {
		$events = TPD_Tool_Events::get_upcoming_events( 10 );
		foreach ( $events as $ev ) {
			$post = get_post( (int) $ev['id'] );
			$this->assertTrue( $post && 'tpd_event' === $post->post_type, 'Event must be a real published tpd_event post, not a hardcoded model.' );
		}
	}

	public function test_csv_formula_sanitization() {
		$this->assertSame( "'=CMD|'/C calc'!A0", TPD_Tool_Settings::sanitize_csv_cell( "=CMD|'/C calc'!A0" ) );
		$this->assertSame( "'+1+1", TPD_Tool_Settings::sanitize_csv_cell( '+1+1' ) );
		$this->assertSame( "'-2+3", TPD_Tool_Settings::sanitize_csv_cell( '-2+3' ) );
		$this->assertSame( "'@SUM(1,2)", TPD_Tool_Settings::sanitize_csv_cell( '@SUM(1,2)' ) );
		$this->assertSame( 'Normal Text', TPD_Tool_Settings::sanitize_csv_cell( 'Normal Text' ) );
	}

	public function test_client_inquiry_and_guest_chat_reject_admin_recipient() {
		$admin_id = $this->make_user( 'administrator' );
		wp_set_current_user( 0 );

		$inq = $this->ajax( array( 'TPD_Tool_Shortcodes', 'ajax_submit_client_inquiry' ), array(
			'traveler_name'  => 'Attacker',
			'traveler_email' => 'attacker@example.test',
			'destination'    => 'Paris',
			'advisor_id'     => $admin_id,
		) );
		$this->assertSame( false, ! empty( $inq['success'] ), wp_json_encode( $inq ) );

		$chat = $this->ajax( array( 'TPD_Tool_Chat', 'ajax_send_message' ), array(
			'recipient_id' => $admin_id,
			'guest_name'   => 'Guest',
			'guest_email'  => 'guest@example.test',
			'message'      => 'Hello admin',
		), 'tpd_chat_nonce' );
		$this->assertSame( false, ! empty( $chat['success'] ), wp_json_encode( $chat ) );
	}

	public function test_spec_master_lists_and_tiers() {
		$stypes = TPD_Tool_Settings::get_supplier_types_list();
		$styles = TPD_Tool_Settings::get_travel_styles_list();
		$dests  = TPD_Tool_Settings::get_destinations_grouped();
		$cons   = TPD_Tool_Settings::get_default_consortia_options();
		$hosts  = TPD_Tool_Settings::get_default_host_agency_options();

		$this->assertSame( 30, count( $stypes ) );
		$this->assertSame( 80, count( $styles ) );
		$this->assertTrue( isset( $dests['Eastern Africa'] ) );
		$this->assertTrue( isset( $dests['Western Africa'] ) );
		$this->assertTrue( count( $cons ) >= 13 );
		$this->assertTrue( count( $hosts ) >= 52 );

		// Host agencies and franchises are separate lists (Dec 2026 update).
		$fran = TPD_Tool_Settings::get_default_franchise_options();
		$this->assertSame( 'Other', end( $hosts ) );
		$this->assertSame( 'Other', end( $fran ) );
		$this->assertContains( 'WorldVia Travel Network', $hosts );
		$this->assertContains( 'Dream Vacations / CruiseOne', $fran );
		$this->assertNotContains( 'Cruise Planners', $hosts );
		$this->assertSame( array( 'Other' ), array_values( array_intersect( $hosts, $fran ) ) );
		$cfg = TPD_Tool_Settings::get_form_config();
		$this->assertSame( $fran, $cfg['franchise_options'] );
	}

	public function test_registration_password_strength_captcha_and_supplier_user_only() {
		$this->assertTrue( is_string( TPD_Tool_Registration::validate_password_strength( 'weakpass' ) ) );
		$this->assertTrue( true === TPD_Tool_Registration::validate_password_strength( 'StrongPass1' ) );

		wp_set_current_user( 0 );
		$res_fail_terms = $this->ajax( array( 'TPD_Tool_Registration', 'ajax_register_supplier' ), array(
			'tpd_form_submitted' => '1',
			'first_name'         => 'Spec',
			'last_name'          => 'Supplier',
			'email'              => 'spec_supp_' . wp_rand( 1000, 9999 ) . '@example.test',
			'password'           => 'StrongPass1',
			'confirm_password'   => 'StrongPass1',
		) );
		$this->assertSame( false, ! empty( $res_fail_terms['success'] ), wp_json_encode( $res_fail_terms ) );

		$challenge = TPD_Tool_Registration::generate_captcha_challenge();
		preg_match( '/(\d+)\s*\+\s*(\d+)/', $challenge['question'], $m );
		$answer = (int) $m[1] + (int) $m[2];

		$res_supp = $this->ajax( array( 'TPD_Tool_Registration', 'ajax_register_supplier' ), array(
			'tpd_form_submitted' => '1',
			'first_name'         => 'Clean',
			'last_name'          => 'Rep',
			'email'              => 'clean_rep_' . wp_rand( 1000, 9999 ) . '@example.test',
			'username'           => 'cleanrep_' . wp_rand( 1000, 9999 ),
			'phone'              => '5551234567',
			'country'            => 'United States',
			'password'           => 'StrongPass1',
			'confirm_password'   => 'StrongPass1',
			'accept_terms'       => '1',
			'tpd_captcha_token'  => $challenge['token'],
			'tpd_captcha_answer' => (string) $answer,
		) );
		$this->assertTrue( ! empty( $res_supp['success'] ), wp_json_encode( $res_supp ) );
		$new_uid = (int) $res_supp['data']['user_id'];
		$this->assertSame( 'basic', tpd_get_user_tier( $new_uid ) );

		$created_listings = get_posts( array(
			'post_type'      => 'supplier_listing',
			'author'         => $new_uid,
			'posts_per_page' => -1,
			'fields'         => 'ids',
		) );
		$this->assertSame( 0, count( $created_listings ), 'Supplier registration must be user-only and not auto-create a CPT.' );
	}

	public function test_advisor_tier_caps_and_profile_vs_account_delete_passwords() {
		$adv = $this->make_user( 'travel_advisor' );
		update_user_meta( $adv, 'tpd_user_tier', 'basic' );
		wp_set_password( 'InitPass123', $adv );
		wp_set_current_user( $adv );

		$save = $this->ajax( array( 'TPD_Tool_Profile_Editor', 'ajax_save_advisor_profile' ), array(
			'first_name'       => 'Cap',
			'last_name'        => 'Tester',
			'email'            => get_userdata( $adv )->user_email,
			'destinations'     => array( 'Kenya', 'Egypt', 'Morocco', 'Benin', 'Ghana', 'Togo', 'Mali' ),
			'group_pages_json' => wp_json_encode( array( array( 'title' => 'Hacked Group' ) ) ),
		) );
		$this->assertTrue( ! empty( $save['success'] ), wp_json_encode( $save ) );

		$adv_posts = get_posts( array(
			'post_type'      => 'travel_advisor',
			'meta_key'       => 'tpd_assigned_user',
			'meta_value'     => $adv,
			'fields'         => 'ids',
		) );
		$this->assertNotEmpty( $adv_posts );
		$apid = $adv_posts[0];
		$this->post_ids[] = $apid;

		$terms = wp_get_object_terms( $apid, 'travel_destination', array( 'fields' => 'names' ) );
		$this->assertSame( 5, count( $terms ), 'Basic plan must cap destinations to 5.' );
		$this->assertTrue( empty( get_post_meta( $apid, 'tpd_group_pages', true ) ), 'Basic plan must not save Premium group pages.' );

		// Review reply blocked on Basic
		$rev_basic = $this->ajax( array( 'TPD_Tool_Profile_Editor', 'ajax_advisor_review_action' ), array(
			'review_op' => 'reply',
			'review_id' => 'rev1',
			'note'      => 'Thanks!',
		) );
		$this->assertSame( false, ! empty( $rev_basic['success'] ) );

		// Wrong password fails Delete Public Profile
		$del_bad = $this->ajax( array( 'TPD_Tool_Settings', 'ajax_delete_own_profile' ), array(
			'current_password' => 'WrongPass1',
			'confirm_delete'   => '1',
		) );
		$this->assertSame( false, ! empty( $del_bad['success'] ) );

		// Valid password deletes CPT profile only, user still exists
		$del_ok = $this->ajax( array( 'TPD_Tool_Settings', 'ajax_delete_own_profile' ), array(
			'current_password' => 'InitPass123',
			'confirm_delete'   => '1',
		) );
		$this->assertTrue( ! empty( $del_ok['success'] ), wp_json_encode( $del_ok ) );
		$this->assertSame( null, get_post( $apid ) );
		$this->assertTrue( get_userdata( $adv ) instanceof WP_User );
	}

	public function test_supplier_basic_listing_admin_guard_and_team_desc_cap() {
		$supp_admin = $this->make_user( 'supplier' );
		$supp_rep   = $this->make_user( 'supplier' );
		wp_set_current_user( $supp_admin );

		$create = $this->ajax( array( 'TPD_Tool_Profile_Editor', 'ajax_create_basic_supplier_listing' ), array(
			'company_name'  => 'Oceanic Lines Test',
			'supplier_type' => 'Cruise – Ocean',
		) );
		$this->assertTrue( ! empty( $create['success'] ), wp_json_encode( $create ) );
		$lid = (int) $create['data']['listing_id'];
		$this->post_ids[] = $lid;
		$this->assertSame( 'basic', TPD_Tool_Tiers::get_listing_tier( $lid ) );

		// Upgrade listing to Standard so Team Members & extra slots unlock
		update_post_meta( $lid, '_tpd_listing_tier', 'standard' );
		update_post_meta( $lid, 'tpd_user_tier', 'standard' );

		// Linking a member needs a connection first (approved join request / accepted invite).
		$refused = $this->ajax( array( 'TPD_Tool_Profile_Editor', 'ajax_manage_team_member' ), array(
			'listing_id'       => $lid,
			'assigned_user_id' => $supp_rep,
			'member_name'      => 'Rep Member',
			'title'            => 'Regional BDM',
		) );
		$this->assertTrue( empty( $refused['success'] ), wp_json_encode( $refused ) );
		update_post_meta( $lid, TPD_Tool_Team_Connections::META, array( array(
			'key' => 'k1', 'user_id' => $supp_rep, 'email' => strtolower( get_userdata( $supp_rep )->user_email ),
			'status' => 'connected', 'via' => 'request', 'by' => $supp_admin, 'created' => current_time( 'mysql', true ),
		) ) );

		$add_team = $this->ajax( array( 'TPD_Tool_Profile_Editor', 'ajax_manage_team_member' ), array(
			'listing_id'       => $lid,
			'assigned_user_id' => $supp_rep,
			'member_name'      => 'Rep Member',
			'title'            => 'Regional BDM',
			'description'      => 'This description is way longer than thirty characters',
		) );
		$this->assertTrue( ! empty( $add_team['success'] ), wp_json_encode( $add_team ) );
		$saved_team = get_post_meta( $lid, '_tpd_team_members', true );
		$this->assertTrue( strlen( $saved_team[0]['description'] ) <= 30 );

		// Non-admin team member can view listing data, but CANNOT save Manage Your Content
		wp_set_current_user( $supp_rep );
		$this->assertTrue( TPD_Tool_Profile_Editor::can_user_access_listing( $lid, $supp_rep ) );
		$this->assertSame( false, TPD_Tool_Profile_Editor::is_user_listing_admin( $lid, $supp_rep ) );

		$denied = $this->ajax( array( 'TPD_Tool_Profile_Editor', 'ajax_save_supplier_listing' ), array(
			'listing_id'   => $lid,
			'company_name' => 'Hijacked Name',
		) );
		$this->assertSame( false, ! empty( $denied['success'] ) );
	}
}
