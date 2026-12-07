<?php
/**
 * Member referral program: codes, tracking, linking, store credit, checkout, refunds.
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

class ReferralsTest extends LmsTestCase {

	private $saved_settings;
	private $users = array();
	private $txs   = array();

	protected function setUp(): void {
		parent::setUp();
		$this->saved_settings = get_option( TPD_LMS_Native::OPT_SETTINGS );
		TPD_LMS_Referrals::save_settings( array( 'enabled' => 1, 'reward' => 20, 'wait_days' => 14 ) );
		TPD_LMS_Affiliates::save_settings( array( 'enabled' => 1, 'rate' => 25, 'cookie_days' => 30, 'hold_days' => 30 ) );
		unset( $_COOKIE[ TPD_LMS_Affiliates::COOKIE ] );
	}

	protected function tearDown(): void {
		global $wpdb;
		foreach ( $this->users as $u ) {
			foreach ( array( 'referral_codes', 'referral_links', 'credit_ledger', 'affiliate_referrals' ) as $t ) {
				$wpdb->delete( TPD_LMS_Schema::t( $t ), array( 'user_id' => $u ) );
			}
			$wpdb->delete( TPD_LMS_Schema::t( 'referral_links' ), array( 'referrer_id' => $u ) );
			$aff = TPD_LMS_Affiliates::find_by_user( $u );
			if ( $aff ) {
				$wpdb->delete( TPD_LMS_Schema::t( 'affiliate_commissions' ), array( 'affiliate_id' => $aff->id ) );
				$wpdb->delete( TPD_LMS_Schema::t( 'affiliates' ), array( 'id' => $aff->id ) );
			}
		}
		foreach ( $this->txs as $id ) {
			$wpdb->delete( TPD_Tool_Financial::table_name(), array( 'id' => $id ) );
		}
		update_option( TPD_LMS_Native::OPT_SETTINGS, $this->saved_settings, false );
		unset( $_COOKIE[ TPD_LMS_Affiliates::COOKIE ] );
		$this->users = array();
		$this->txs   = array();
		parent::tearDown();
	}

	private function member() {
		$id            = $this->make_user();
		$this->users[] = $id;
		return $id;
	}

	/** A real row in TPD's payments ledger. */
	private function tx( $user_id, $amount, $item_type = 'plan', array $extra = array(), $status = 'paid' ) {
		global $wpdb;
		$wpdb->insert( TPD_Tool_Financial::table_name(), array(
			'tx_ref'        => 'REFTEST-' . wp_generate_password( 10, false, false ),
			'user_id'       => $user_id,
			'item_type'     => $item_type,
			'item_id'       => 'plan' === $item_type ? 'standard' : 'some-course',
			'item_title'    => 'plan' === $item_type ? 'Standard (Monthly)' : 'Some course',
			'billing_cycle' => 'plan' === $item_type ? 'month' : 'once',
			'amount'        => $amount,
			'currency'      => 'USD',
			'gateway'       => 'stripe',
			'status'        => $status,
			'meta_json'     => wp_json_encode( array( 'extra' => $extra ) ),
			'created_at'    => current_time( 'mysql' ),
		) );
		$this->txs[] = (int) $wpdb->insert_id;
		return TPD_Tool_Financial::get_tx_by_id( $wpdb->insert_id );
	}

	private function make_usable( $user_id ) {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( 'UPDATE ' . TPD_LMS_Schema::t( 'credit_ledger' ) . " SET available_at = '2000-01-01 00:00:00' WHERE user_id = %d", $user_id ) );
	}

	public function test_every_member_gets_a_unique_code(): void {
		$a  = $this->member();
		$ca = TPD_LMS_Referrals::code_for( $a );
		$this->assertNotEmpty( $ca->code );
		$this->assertSame( $ca->code, TPD_LMS_Referrals::code_for( $a )->code, 'Same code every time.' );
		$this->assertSame( (int) $a, (int) TPD_LMS_Referrals::find_code( strtolower( $ca->code ) )->user_id );
		$this->assertStringContainsString( 'ref=' . $ca->code, TPD_LMS_Referrals::link_url( $ca ) );
	}

	public function test_tracking_accepts_member_codes_and_first_link_wins_across_programs(): void {
		$referrer = $this->member();
		$code     = TPD_LMS_Referrals::code_for( $referrer )->code;
		$owner    = TPD_LMS_Affiliates::code_owner( $code );
		$this->assertSame( 'member', $owner['kind'] );

		$affu = $this->member();
		$aff  = TPD_LMS_Store::find( 'affiliates', TPD_LMS_Affiliates::create( array( 'user' => $affu ) ) );
		$this->assertNull( TPD_LMS_Affiliates::code_to_store( $aff->code, $code ), 'A saved member code is not replaced by an affiliate code.' );
		$this->assertNull( TPD_LMS_Affiliates::code_to_store( $code, $aff->code ), 'And the other way round.' );

		TPD_LMS_Referrals::save_settings( array( 'enabled' => 0, 'reward' => 20, 'wait_days' => 14 ) );
		$this->assertNull( TPD_LMS_Affiliates::code_owner( $code ), 'Member codes are not tracked while the program is off.' );
	}

	public function test_a_logged_in_click_on_a_member_link_is_saved_and_counted(): void {
		$referrer = $this->member();
		$friend   = $this->member();
		$code     = TPD_LMS_Referrals::code_for( $referrer )->code;
		wp_set_current_user( $friend );
		$_GET['ref'] = $code;
		TPD_LMS_Affiliates::track_visit();
		unset( $_GET['ref'] );
		$this->assertSame( $code, TPD_LMS_Affiliates::account_code( $friend ) );
		$this->assertSame( 1, (int) TPD_LMS_Referrals::code_for( $referrer )->clicks );

		wp_set_current_user( $referrer );
		$_GET['ref'] = $code;
		TPD_LMS_Affiliates::track_visit();
		unset( $_GET['ref'] );
		$this->assertSame( '', TPD_LMS_Affiliates::account_code( $referrer ), 'Your own link isn’t saved.' );
	}

	public function test_linking_rules(): void {
		$referrer = $this->member();
		$code     = TPD_LMS_Referrals::code_for( $referrer )->code;
		$this->assertNull( TPD_LMS_Referrals::link_friend( $referrer, $code ), 'Nobody refers themselves.' );

		$_COOKIE[ TPD_LMS_Affiliates::COOKIE ] = $code;
		$friend = $this->member(); // Registers with the cookie.
		unset( $_COOKIE[ TPD_LMS_Affiliates::COOKIE ] );
		$this->assertSame( (int) $referrer, (int) TPD_LMS_Referrals::link_for( $friend )->referrer_id );

		$affu = $this->member();
		$aff  = TPD_LMS_Store::find( 'affiliates', TPD_LMS_Affiliates::create( array( 'user' => $affu ) ) );
		$this->assertNull( TPD_LMS_Affiliates::link_student( $friend, $aff->code ), 'A member-referred friend is never also an affiliate referral.' );

		$other = $this->member();
		TPD_LMS_Affiliates::link_student( $other, $aff->code );
		$this->assertNull( TPD_LMS_Referrals::link_friend( $other, $code ), 'An affiliate-referred friend is never also a member referral.' );
	}

	public function test_first_paid_purchase_earns_20_credit_pending_for_14_days(): void {
		$referrer = $this->member();
		$friend   = $this->member();
		$code     = TPD_LMS_Referrals::code_for( $referrer )->code;

		$this->assertNull( TPD_LMS_Referrals::reward_referrer( $this->tx( $friend, 0, 'plan', array( 'ref_code' => $code ) ), array( 'ref_code' => $code ) ), 'Nothing paid: no reward.' );

		$tx = $this->tx( $friend, 9.99, 'plan', array( 'ref_code' => $code ) );
		$id = TPD_LMS_Referrals::reward_referrer( $tx, array( 'ref_code' => $code ) );
		$this->assertIsInt( $id );
		$this->assertEquals( 0.0, TPD_LMS_Referrals::balance( $referrer ), 'Pending, not usable yet.' );
		$this->assertEquals( 20.0, TPD_LMS_Referrals::pending( $referrer ) );
		$row = TPD_LMS_Store::find( 'credit_ledger', $id );
		$this->assertGreaterThan( time() + 13 * DAY_IN_SECONDS, strtotime( $row->available_at . ' UTC' ) );

		$this->assertNull( TPD_LMS_Referrals::reward_referrer( $this->tx( $friend, 499, 'lms_course' ), array() ), 'Only the first paid purchase earns.' );

		$this->make_usable( $referrer );
		$this->assertEquals( 20.0, TPD_LMS_Referrals::balance( $referrer ) );
	}

	public function test_a_friend_who_paid_before_being_referred_earns_nothing(): void {
		$referrer = $this->member();
		$friend   = $this->member();
		$this->tx( $friend, 49, 'lms_course' );
		$code = TPD_LMS_Referrals::code_for( $referrer )->code;
		$this->assertNull( TPD_LMS_Referrals::reward_referrer( $this->tx( $friend, 9.99, 'plan', array( 'ref_code' => $code ) ), array( 'ref_code' => $code ) ) );
	}

	public function test_credit_comes_off_the_checkout_and_keeps_the_stripe_minimum(): void {
		$this->assertEquals( 9.99, TPD_LMS_Referrals::credit_to_use( 20, 9.99 ), 'Covers the whole price: free.' );
		$this->assertEquals( 9.49, TPD_LMS_Referrals::credit_to_use( 9.80, 9.99 ), 'Leaves $0.50 to charge.' );
		$this->assertEquals( 0.0, TPD_LMS_Referrals::credit_to_use( 0, 9.99 ) );

		$buyer = $this->member();
		TPD_LMS_Referrals::adjust( $buyer, 20, 'test' );
		$item = TPD_Tool_Financial::resolve_checkout( $buyer, 'plan', 'standard', 'month', 'preview' );
		$this->assertIsArray( $item );
		$plan = TPD_Tool_Settings::get_plan( 'standard' );
		$this->assertEquals( 0.0, $item['amount'], 'Credit covers the month.' );
		$this->assertEquals( (float) $plan['monthly_price'], $item['extra']['credit_used'] );
		$this->assertStringContainsString( 'Referral credit', $item['description'] );

		$raw = TPD_Tool_Financial::resolve_item( $buyer, 'plan', 'standard', 'month' );
		$this->assertEquals( (float) $plan['monthly_price'], $raw['amount'], 'Admin plan assignment (resolve_item) never uses credit.' );
	}

	public function test_fulfilled_payment_spends_the_credit_once_and_a_refund_returns_it(): void {
		$buyer = $this->member();
		TPD_LMS_Referrals::adjust( $buyer, 20, 'test' );
		$tx = $this->tx( $buyer, 0.50, 'plan', array( 'credit_used' => 9.49 ) );
		do_action( 'tpd_transaction_fulfilled', $tx );
		do_action( 'tpd_transaction_fulfilled', $tx );
		$this->assertEquals( 10.51, TPD_LMS_Referrals::balance( $buyer ) );

		do_action( 'tpd_transaction_status_changed', $tx, 'refunded' );
		$this->assertEquals( 20.0, TPD_LMS_Referrals::balance( $buyer ), 'Refund gives the credit back.' );
	}

	public function test_refund_of_the_friends_purchase_voids_pending_credit(): void {
		$referrer = $this->member();
		$friend   = $this->member();
		$code     = TPD_LMS_Referrals::code_for( $referrer )->code;
		$tx       = $this->tx( $friend, 499, 'lms_course', array( 'ref_code' => $code ) );
		$id       = TPD_LMS_Referrals::reward_referrer( $tx, array( 'ref_code' => $code ) );
		do_action( 'tpd_transaction_status_changed', $tx, 'refunded' );
		$this->assertSame( 'void', TPD_LMS_Store::find( 'credit_ledger', $id )->status );
		$this->assertEquals( 0.0, TPD_LMS_Referrals::pending( $referrer ) );
	}

	public function test_paying_for_a_plan_through_tpd_fulfilment_rewards_the_referrer(): void {
		$referrer = $this->member();
		$friend   = $this->member();
		$code     = TPD_LMS_Referrals::code_for( $referrer )->code;
		$tx       = $this->tx( $friend, 9.99, 'plan', array( 'ref_code' => $code ) );
		$res      = TPD_Tool_Financial::fulfill_transaction( $tx );
		$this->assertTrue( $res['ok'] );
		$this->assertEquals( 20.0, TPD_LMS_Referrals::pending( $referrer ) );
		$this->assertSame( (int) $referrer, (int) TPD_LMS_Referrals::link_for( $friend )->referrer_id );
	}

	public function test_admin_adjustments(): void {
		$m = $this->member();
		$this->assertIsInt( TPD_LMS_Referrals::adjust( $m, 15, 'Goodwill' ) );
		$this->assertEquals( 15.0, TPD_LMS_Referrals::balance( $m ) );
		$this->assertInstanceOf( WP_Error::class, TPD_LMS_Referrals::adjust( $m, -50, 'too much' ) );
		$this->assertIsInt( TPD_LMS_Referrals::adjust( $m, -5, 'Correction' ) );
		$this->assertEquals( 10.0, TPD_LMS_Referrals::balance( $m ) );
		$this->assertInstanceOf( WP_Error::class, TPD_LMS_Referrals::adjust( 'nobody-here@example.test', 5, 'x' ) );
	}

	public function test_program_off_earns_and_applies_nothing(): void {
		$referrer = $this->member();
		$friend   = $this->member();
		$code     = TPD_LMS_Referrals::code_for( $referrer )->code;
		TPD_LMS_Referrals::save_settings( array( 'enabled' => 0, 'reward' => 20, 'wait_days' => 14 ) );
		do_action( 'tpd_transaction_fulfilled', $this->tx( $friend, 9.99, 'plan', array( 'ref_code' => $code ) ) );
		$this->assertEquals( 0.0, TPD_LMS_Referrals::pending( $referrer ) );

		$item = TPD_Tool_Financial::resolve_checkout( $friend, 'plan', 'standard', 'month', 'preview' );
		$this->assertArrayNotHasKey( 'credit_used', $item['extra'] );
	}
}
