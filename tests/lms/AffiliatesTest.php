<?php
/**
 * Affiliate program (Thinkific-style): tracking, linking, commissions, refunds, payouts.
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

class AffiliatesTest extends LmsTestCase {

	private $saved_settings;
	private $affiliate_ids = array();
	private $student_ids   = array();
	private $coupon_ids    = array();
	private static $tx     = 0;

	protected function setUp(): void {
		parent::setUp();
		$this->saved_settings = get_option( TPD_LMS_Native::OPT_SETTINGS );
		TPD_LMS_Affiliates::save_settings( array( 'enabled' => 1, 'rate' => 25, 'cookie_days' => 30, 'hold_days' => 30 ) );
		unset( $_COOKIE[ TPD_LMS_Affiliates::COOKIE ] );
	}

	protected function tearDown(): void {
		global $wpdb;
		foreach ( $this->affiliate_ids as $id ) {
			$wpdb->delete( TPD_LMS_Schema::t( 'affiliate_commissions' ), array( 'affiliate_id' => $id ) );
			$wpdb->delete( TPD_LMS_Schema::t( 'affiliate_referrals' ), array( 'affiliate_id' => $id ) );
			$wpdb->delete( TPD_LMS_Schema::t( 'affiliates' ), array( 'id' => $id ) );
		}
		foreach ( $this->coupon_ids as $id ) {
			TPD_LMS_Store::delete( 'coupons', $id );
		}
		update_option( TPD_LMS_Native::OPT_SETTINGS, $this->saved_settings, false );
		unset( $_COOKIE[ TPD_LMS_Affiliates::COOKIE ] );
		$this->affiliate_ids = array();
		$this->coupon_ids    = array();
		parent::tearDown();
	}

	private function make_affiliate( array $p = array() ) {
		$user = $this->make_user();
		$id   = TPD_LMS_Affiliates::create( $p + array( 'user' => $user ) );
		$this->assertIsInt( $id, is_wp_error( $id ) ? $id->get_error_message() : 'Affiliate not created.' );
		$this->affiliate_ids[] = $id;
		return TPD_LMS_Store::find( 'affiliates', $id );
	}

	private function tx( $user_id, $amount, array $extra = array() ) {
		self::$tx++;
		return (object) array(
			'id'        => 9000000 + wp_rand( 1, 999999 ) * 10 + self::$tx,
			'user_id'   => $user_id,
			'amount'    => $amount,
			'meta_json' => wp_json_encode( array( 'extra' => $extra ) ),
		);
	}

	private function course( $price = 499 ) {
		return $this->make_course( array( 'price' => $price ), array( array( 'type' => 'text', 'title' => 'Intro' ) ) )['course'];
	}

	public function test_first_affiliate_link_wins_and_bad_codes_are_ignored(): void {
		$a = $this->make_affiliate();
		$b = $this->make_affiliate();
		$this->assertSame( $a->code, TPD_LMS_Affiliates::code_to_store( strtolower( $a->code ), '' ) );
		$this->assertNull( TPD_LMS_Affiliates::code_to_store( $b->code, $a->code ), 'A second affiliate does not replace the first.' );
		$this->assertNull( TPD_LMS_Affiliates::code_to_store( 'NO-SUCH-CODE', '' ) );

		TPD_LMS_Store::update( 'affiliates', $a->id, array( 'active' => 0 ) );
		$this->assertSame( $b->code, TPD_LMS_Affiliates::code_to_store( $b->code, $a->code ), 'A turned-off affiliate’s cookie no longer blocks others.' );
		$this->assertNull( TPD_LMS_Affiliates::code_to_store( $a->code, '' ), 'A turned-off affiliate’s link is not tracked.' );
	}

	public function test_signing_up_with_the_cookie_links_the_student_for_good(): void {
		$a = $this->make_affiliate();
		$b = $this->make_affiliate();
		$_COOKIE[ TPD_LMS_Affiliates::COOKIE ] = $a->code;
		$student = $this->make_user(); // Fires user_register.
		$ref     = TPD_LMS_Affiliates::referral_for( $student );
		$this->assertNotNull( $ref );
		$this->assertSame( (int) $a->id, (int) $ref->affiliate_id );

		TPD_LMS_Affiliates::link_student( $student, $b->code );
		$this->assertSame( (int) $a->id, (int) TPD_LMS_Affiliates::referral_for( $student )->affiliate_id, 'An existing link is never replaced.' );
	}

	public function test_a_logged_in_click_is_saved_on_the_account_and_used_at_checkout(): void {
		$a       = $this->make_affiliate();
		$b       = $this->make_affiliate();
		$student = $this->make_user();
		$course  = $this->course( 499 );
		wp_set_current_user( $student );

		$_GET['ref'] = strtolower( $a->code );
		TPD_LMS_Affiliates::track_visit();
		$_GET['ref'] = $b->code;
		TPD_LMS_Affiliates::track_visit();
		unset( $_GET['ref'] );

		$this->assertSame( $a->code, TPD_LMS_Affiliates::account_code( $student ), 'The first click is kept.' );
		$this->assertSame( 1, (int) TPD_LMS_Store::find( 'affiliates', $a->id )->clicks );
		$this->assertSame( 0, (int) TPD_LMS_Store::find( 'affiliates', $b->id )->clicks );

		$item = TPD_LMS_Student::resolve_checkout_item( $student, $course->id, 'USD', '' );
		$this->assertSame( $a->code, $item['extra']['ref_code'] );

		update_user_meta( $student, 'tpd_lms_ref', array( 'code' => $a->code, 'at' => time() - 31 * DAY_IN_SECONDS ) );
		$this->assertSame( '', TPD_LMS_Affiliates::account_code( $student ), 'Expires after the tracking days.' );

		wp_set_current_user( (int) $a->user_id );
		$_GET['ref'] = $a->code;
		TPD_LMS_Affiliates::track_visit();
		unset( $_GET['ref'] );
		$this->assertSame( '', TPD_LMS_Affiliates::account_code( (int) $a->user_id ), 'Your own link isn’t saved.' );
	}

	public function test_commission_is_25_percent_of_the_first_paid_purchase_only(): void {
		$a       = $this->make_affiliate();
		$student = $this->make_user();
		TPD_LMS_Affiliates::link_student( $student, $a->code );
		$c1 = $this->course( 499 );
		$c2 = $this->course( 200 );

		$id = TPD_LMS_Affiliates::on_paid_order( $this->tx( $student, 499 ), $c1 );
		$this->assertIsInt( $id );
		$row = TPD_LMS_Store::find( 'affiliate_commissions', $id );
		$this->assertEquals( 124.75, (float) $row->amount );
		$this->assertSame( 'pending', $row->status );

		$this->assertNull( TPD_LMS_Affiliates::on_paid_order( $this->tx( $student, 200 ), $c2 ), 'Only the first purchase earns.' );
	}

	public function test_the_same_payment_never_earns_twice(): void {
		$a       = $this->make_affiliate();
		$student = $this->make_user();
		TPD_LMS_Affiliates::link_student( $student, $a->code );
		$course = $this->course();
		$tx     = $this->tx( $student, 499 );
		$this->assertIsInt( TPD_LMS_Affiliates::on_paid_order( $tx, $course ) );
		$this->assertNull( TPD_LMS_Affiliates::on_paid_order( $tx, $course ) );
	}

	public function test_checkout_remembers_cookie_and_coupon_and_commission_uses_the_discounted_price(): void {
		$a      = $this->make_affiliate();
		$course = $this->course( 500 );
		$cp     = TPD_LMS_Coupons::create( array( 'code' => 'AFF' . wp_generate_password( 5, false, false ), 'type' => 'percent', 'value' => 20, 'affiliate_id' => $a->id ) );
		$this->assertIsInt( $cp );
		$this->coupon_ids[] = $cp;
		$coupon             = TPD_LMS_Store::find( 'coupons', $cp );

		$student = $this->make_user();
		$item    = TPD_LMS_Student::resolve_checkout_item( $student, $course->id, 'USD', $coupon->code );
		$this->assertIsArray( $item );
		$this->assertEquals( 400.0, $item['amount'] );
		$this->assertSame( (int) $a->id, $item['extra']['coupon_affiliate_id'] );
		$this->assertArrayNotHasKey( 'ref_code', $item['extra'], 'No cookie, so no referral code.' );

		$id  = TPD_LMS_Affiliates::on_paid_order( $this->tx( $student, $item['amount'], $item['extra'] ), $course );
		$row = TPD_LMS_Store::find( 'affiliate_commissions', $id );
		$this->assertEquals( 100.0, (float) $row->amount, '25% of the $400 actually paid.' );
		$this->assertSame( 'coupon', TPD_LMS_Affiliates::referral_for( $student )->source );
	}

	public function test_an_earlier_link_beats_a_coupon_from_another_affiliate(): void {
		$linker  = $this->make_affiliate();
		$couponr = $this->make_affiliate();
		$course  = $this->course( 100 );
		$student = $this->make_user();
		$tx      = $this->tx( $student, 90, array( 'ref_code' => $linker->code, 'coupon_affiliate_id' => (int) $couponr->id ) );
		$id      = TPD_LMS_Affiliates::on_paid_order( $tx, $course );
		$this->assertSame( (int) $linker->id, (int) TPD_LMS_Store::find( 'affiliate_commissions', $id )->affiliate_id );
	}

	public function test_no_commission_on_own_purchase_free_courses_excluded_courses_or_inactive_affiliates(): void {
		$a = $this->make_affiliate();
		$this->assertNull( TPD_LMS_Affiliates::on_paid_order( $this->tx( (int) $a->user_id, 499, array( 'ref_code' => $a->code ) ), $this->course() ), 'Not on your own purchase.' );
		$this->assertNull( TPD_LMS_Affiliates::referral_for( (int) $a->user_id ) );

		$free = $this->make_user();
		$this->assertNull( TPD_LMS_Affiliates::on_paid_order( $this->tx( $free, 0, array( 'ref_code' => $a->code ) ), $this->course( 0 ) ) );
		$this->assertNotNull( TPD_LMS_Affiliates::referral_for( $free ), 'A free enrollment still links the student.' );

		$excluded = $this->course( 300 );
		TPD_LMS_Affiliates::save_settings( array( 'enabled' => 1, 'rate' => 25, 'cookie_days' => 30, 'hold_days' => 30, 'excluded' => array( $excluded->id ) ) );
		$s = $this->make_user();
		$this->assertNull( TPD_LMS_Affiliates::on_paid_order( $this->tx( $s, 300, array( 'ref_code' => $a->code ) ), $excluded ) );

		$off = $this->make_affiliate();
		$s2  = $this->make_user();
		TPD_LMS_Affiliates::link_student( $s2, $off->code );
		TPD_LMS_Store::update( 'affiliates', $off->id, array( 'active' => 0 ) );
		$this->assertNull( TPD_LMS_Affiliates::on_paid_order( $this->tx( $s2, 499 ), $this->course() ) );
	}

	public function test_program_off_records_nothing(): void {
		$a = $this->make_affiliate();
		TPD_LMS_Affiliates::save_settings( array( 'enabled' => 0, 'rate' => 25, 'cookie_days' => 30 ) );
		$student = $this->make_user();
		$this->assertNull( TPD_LMS_Affiliates::on_paid_order( $this->tx( $student, 499, array( 'ref_code' => $a->code ) ), $this->course() ) );
		$this->assertSame( array(), TPD_LMS_Affiliates::checkout_extra() );
	}

	public function test_custom_flat_and_percent_rates(): void {
		$flat = $this->make_affiliate( array( 'commission_type' => 'fixed', 'commission_value' => '50' ) );
		$this->assertEquals( 50.0, TPD_LMS_Affiliates::commission_for( $flat, 499 ) );
		$this->assertEquals( 30.0, TPD_LMS_Affiliates::commission_for( $flat, 30 ), 'Never more than the sale.' );
		$pct = $this->make_affiliate( array( 'commission_type' => 'percent', 'commission_value' => '40' ) );
		$this->assertEquals( 199.6, TPD_LMS_Affiliates::commission_for( $pct, 499 ) );
		TPD_LMS_Affiliates::update_rule( $pct->id, array( 'commission_value' => '' ) );
		$this->assertEquals( 124.75, TPD_LMS_Affiliates::commission_for( TPD_LMS_Store::find( 'affiliates', $pct->id ), 499 ), 'Blank goes back to the default.' );
		$this->assertInstanceOf( WP_Error::class, TPD_LMS_Affiliates::create( array( 'user' => $this->make_user(), 'commission_value' => '150' ) ) );
	}

	public function test_refund_voids_unpaid_commission_and_flags_a_paid_one(): void {
		$a = $this->make_affiliate();
		$s1 = $this->make_user();
		TPD_LMS_Affiliates::link_student( $s1, $a->code );
		$tx1 = $this->tx( $s1, 499 );
		$id1 = TPD_LMS_Affiliates::on_paid_order( $tx1, $this->course() );
		do_action( 'tpd_transaction_status_changed', $tx1, 'refunded' );
		$this->assertSame( 'void', TPD_LMS_Store::find( 'affiliate_commissions', $id1 )->status );

		$s2 = $this->make_user();
		TPD_LMS_Affiliates::link_student( $s2, $a->code );
		$tx2 = $this->tx( $s2, 499 );
		$id2 = TPD_LMS_Affiliates::on_paid_order( $tx2, $this->course() );
		$this->assertTrue( TPD_LMS_Affiliates::set_status( $id2, 'paid', 'PayPal ref 1' ) );
		do_action( 'tpd_transaction_status_changed', $tx2, 'refunded' );
		$row = TPD_LMS_Store::find( 'affiliate_commissions', $id2 );
		$this->assertSame( 'paid', $row->status );
		$this->assertStringContainsString( 'refunded after', $row->note );
	}

	public function test_status_steps_and_approve_due(): void {
		$a = $this->make_affiliate();
		$s = $this->make_user();
		TPD_LMS_Affiliates::link_student( $s, $a->code );
		$id = TPD_LMS_Affiliates::on_paid_order( $this->tx( $s, 100 ), $this->course( 100 ) );

		$this->assertInstanceOf( WP_Error::class, TPD_LMS_Affiliates::set_status( $id, 'pending' ), 'Pending can’t go to pending.' );
		$this->assertSame( 0, TPD_LMS_Affiliates::approve_due(), 'Not due during the 30-day wait.' );
		TPD_LMS_Affiliates::save_settings( array( 'enabled' => 1, 'rate' => 25, 'cookie_days' => 30, 'hold_days' => 0 ) );
		$this->assertGreaterThanOrEqual( 1, TPD_LMS_Affiliates::approve_due() );
		$this->assertSame( 'approved', TPD_LMS_Store::find( 'affiliate_commissions', $id )->status );
		$this->assertTrue( TPD_LMS_Affiliates::set_status( $id, 'paid' ) );
		$this->assertInstanceOf( WP_Error::class, TPD_LMS_Affiliates::set_status( $id, 'void' ), 'A paid commission can’t be voided.' );

		$stats = TPD_LMS_Affiliates::stats( TPD_LMS_Store::find( 'affiliates', $a->id ) );
		$this->assertSame( 1, $stats['students'] );
		$this->assertSame( 1, $stats['sales'] );
		$this->assertEquals( 25.0, $stats['paid'] );
	}

	public function test_fulfilling_a_course_payment_records_the_commission(): void {
		$a       = $this->make_affiliate();
		$course  = $this->course( 499 );
		$student = $this->make_user();
		$tx      = $this->tx( $student, 499, array( 'ref_code' => $a->code ) );
		$tx->item_id = $course->slug;
		$this->assertTrue( TPD_LMS_Student::fulfill( $tx )['ok'] );
		$this->assertNotNull( TPD_LMS_Progress::get_enrollment( $student, $course->id ) );
		$rows = TPD_LMS_Affiliates::commissions( '', $a->id );
		$this->assertCount( 1, $rows );
		$this->assertEquals( 124.75, $rows[0]['amount'] );
	}

	public function test_codes_are_unique_across_affiliates_and_coupons_and_csv_cells_are_safe(): void {
		$a = $this->make_affiliate( array( 'code' => 'SHARED' . wp_generate_password( 4, false, false ) ) );
		$this->assertInstanceOf( WP_Error::class, TPD_LMS_Affiliates::create( array( 'user' => $this->make_user(), 'code' => $a->code ) ) );
		$this->assertInstanceOf( WP_Error::class, TPD_LMS_Affiliates::create( array( 'user' => (int) $a->user_id ) ), 'One affiliate account per member.' );
		$this->assertSame( "'=SUM(A1)", TPD_LMS_Affiliates::csv_cell( '=SUM(A1)' ) );
		$this->assertSame( 'Jane', TPD_LMS_Affiliates::csv_cell( 'Jane' ) );
	}
}
