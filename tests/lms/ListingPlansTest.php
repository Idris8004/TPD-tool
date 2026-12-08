<?php
/**
 * Supplier listing plans: plans live on each listing (not the supplier account), admin-set plans
 * with expiry, per-listing checkout and renewal, expiry back to Basic, and the one-time migration.
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

class ListingPlansTest extends LmsTestCase {

	private $users    = array();
	private $listings = array();

	protected function tearDown(): void {
		foreach ( $this->listings as $id ) {
			wp_delete_post( $id, true );
		}
		require_once ABSPATH . 'wp-admin/includes/user.php';
		foreach ( $this->users as $id ) {
			wp_delete_user( $id );
		}
		parent::tearDown();
	}

	private function supplier( $tier = 'basic', $roles = array( 'supplier' ) ) {
		$id = wp_insert_user( array(
			'user_login' => 'lp_' . wp_generate_password( 8, false, false ),
			'user_email' => wp_generate_password( 8, false, false ) . '@example.test',
			'user_pass'  => 'x',
			'role'       => $roles[0],
		) );
		$u = new WP_User( $id );
		foreach ( array_slice( $roles, 1 ) as $r ) {
			$u->add_role( $r );
		}
		update_user_meta( $id, 'tpd_user_tier', $tier );
		$this->users[] = $id;
		return $id;
	}

	private function listing( $owner ) {
		$id = wp_insert_post( array(
			'post_type'   => 'supplier_listing',
			'post_title'  => 'LP ' . wp_generate_password( 5, false, false ),
			'post_status' => 'publish',
			'post_author' => $owner,
		) );
		update_post_meta( $id, 'tpd_assigned_user', $owner );
		update_post_meta( $id, '_tpd_listing_admins', array( $owner ) );
		TPD_Tool_Listing_Plans::set_plan( $id, 'basic' );
		$this->listings[] = $id;
		return $id;
	}

	private function tx( $item_id, $cycle, $user ) {
		return (object) array( 'item_id' => $item_id, 'billing_cycle' => $cycle, 'user_id' => $user, 'amount' => 10, 'gateway' => 'stripe' );
	}

	public function test_listings_have_independent_plans_with_default_one_year_expiry() {
		$s = $this->supplier();
		$a = $this->listing( $s );
		$b = $this->listing( $s );
		$r = TPD_Tool_Listing_Plans::set_plan( $a, 'premium' );
		$this->assertSame( gmdate( 'Y-m-d', strtotime( '+1 year' ) ), $r['expires'] );
		$this->assertSame( 'premium', TPD_Tool_Tiers::get_listing_tier( $a ) );
		$this->assertSame( 'basic', TPD_Tool_Tiers::get_listing_tier( $b ) );
		TPD_Tool_Listing_Plans::set_plan( $a, 'basic' );
		$this->assertSame( '', TPD_Tool_Listing_Plans::expires( $a ) );
	}

	public function test_user_plan_changes_never_touch_listings() {
		$s = $this->supplier();
		$a = $this->listing( $s );
		TPD_Tool_Listing_Plans::set_plan( $a, 'standard', '2030-05-05' );
		TPD_Tool_Tiers::set_user_tier( $s, 'premium' );
		$this->assertSame( 'standard', TPD_Tool_Tiers::get_listing_tier( $a ) );
		TPD_Tool_Tiers::set_user_tier( $s, 'basic' );
		$this->assertSame( 'standard', TPD_Tool_Tiers::get_listing_tier( $a ) );
		$this->assertSame( '2030-05-05', TPD_Tool_Listing_Plans::expires( $a ) );
	}

	public function test_expired_plan_falls_back_to_basic() {
		$s = $this->supplier();
		$a = $this->listing( $s );
		TPD_Tool_Listing_Plans::set_plan( $a, 'premium' );
		$this->assertTrue( TPD_Tool_Tiers::is_enhanced_supplier( $s ) );
		update_post_meta( $a, '_tpd_listing_expires', gmdate( 'Y-m-d', strtotime( '-2 days' ) ) );
		$this->assertSame( 'basic', TPD_Tool_Tiers::get_listing_tier( $a ) );
		$this->assertFalse( TPD_Tool_Tiers::is_enhanced_supplier( $s ) );
	}

	public function test_reminder_is_sent_once_per_expiry_date() {
		$s = $this->supplier();
		$a = $this->listing( $s );
		$exp = gmdate( 'Y-m-d', strtotime( '+3 days' ) );
		TPD_Tool_Listing_Plans::set_plan( $a, 'premium', $exp );
		TPD_Tool_Listing_Plans::cron_check_expirations();
		$this->assertSame( $exp, get_post_meta( $a, '_tpd_listing_reminder_sent', true ) );
		$this->assertSame( 'premium', TPD_Tool_Tiers::get_listing_tier( $a ) );
	}

	public function test_checkout_rules() {
		$s     = $this->supplier();
		$other = $this->supplier();
		$a     = $this->listing( $s );
		$b     = $this->listing( $s );
		TPD_Tool_Listing_Plans::set_plan( $a, 'premium' );
		$plans = TPD_Tool_Settings::get_plans();

		$this->assertSame( 'not_listing_admin', TPD_Tool_Listing_Plans::resolve_checkout_item( $other, 'premium:' . $b, 'month', 'USD' )->get_error_code() );
		$this->assertSame( 'invalid_plan', TPD_Tool_Listing_Plans::resolve_checkout_item( $s, 'basic:' . $b, 'month', 'USD' )->get_error_code() );
		$this->assertSame( 'downgrade', TPD_Tool_Listing_Plans::resolve_checkout_item( $s, 'standard:' . $a, 'month', 'USD' )->get_error_code() );

		$item = TPD_Tool_Financial::resolve_checkout( $s, 'listing_plan', 'premium:' . $b, 'Year', 'preview' );
		$this->assertSame( 'listing_plan', $item['item_type'] );
		$this->assertSame( 'premium:' . $b, $item['item_id'] );
		$this->assertEquals( round( (float) $plans['premium']['yearly_price'], 2 ), $item['amount'] );
	}

	public function test_fulfill_sets_plan_and_renewal_extends() {
		$s = $this->supplier();
		$a = $this->listing( $s );
		$b = $this->listing( $s );
		$this->assertTrue( TPD_Tool_Listing_Plans::fulfill( $this->tx( 'standard:' . $a, 'month', $s ) )['ok'] );
		$m1 = gmdate( 'Y-m-d', strtotime( '+1 month' ) );
		$this->assertSame( 'standard', TPD_Tool_Tiers::get_listing_tier( $a ) );
		$this->assertSame( $m1, TPD_Tool_Listing_Plans::expires( $a ) );
		TPD_Tool_Listing_Plans::fulfill( $this->tx( 'standard:' . $a, 'month', $s ) );
		$this->assertSame( gmdate( 'Y-m-d', strtotime( '+1 month', strtotime( $m1 . ' 23:59:59 UTC' ) ) ), TPD_Tool_Listing_Plans::expires( $a ) );
		TPD_Tool_Listing_Plans::fulfill( $this->tx( 'premium:' . $a, 'year', $s ) );
		$this->assertSame( 'premium', TPD_Tool_Tiers::get_listing_tier( $a ) );
		$this->assertSame( gmdate( 'Y-m-d', strtotime( '+1 year' ) ), TPD_Tool_Listing_Plans::expires( $a ) );
		$this->assertSame( 'basic', TPD_Tool_Tiers::get_listing_tier( $b ) );
		$this->assertSame( 'basic', get_user_meta( $s, 'tpd_user_tier', true ) );
	}

	public function test_owned_listings_exclude_co_admin_and_reassigned() {
		$s     = $this->supplier();
		$other = $this->supplier();
		$own   = $this->listing( $s );
		$co    = $this->listing( $other );
		update_post_meta( $co, '_tpd_listing_admins', array( $other, $s ) );
		$moved = $this->listing( $s );
		update_post_meta( $moved, 'tpd_assigned_user', $other );
		$ids = TPD_Tool_Listing_Plans::owned_listing_ids( $s );
		$this->assertContains( $own, $ids );
		$this->assertNotContains( $co, $ids );
		$this->assertNotContains( $moved, $ids );
	}

	public function test_migration_copies_supplier_plan_to_owned_listings_once() {
		$s   = $this->supplier( 'premium' );
		update_user_meta( $s, 'plan_expires_at', '2030-06-30' );
		$a   = $this->listing( $s );
		$b   = $this->listing( $s );
		$dual = $this->supplier( 'standard', array( 'supplier', 'travel_advisor' ) );
		$d   = $this->listing( $dual );

		TPD_Tool_Listing_Plans::migrate();
		$this->assertSame( 'premium', TPD_Tool_Tiers::get_listing_tier( $a ) );
		$this->assertSame( '2030-06-30', TPD_Tool_Listing_Plans::expires( $b ) );
		$this->assertSame( 'basic', TPD_Tool_Tiers::get_listing_tier( $d ), 'advisor+supplier keeps the plan as an advisor plan' );

		$again = array_filter( TPD_Tool_Listing_Plans::migrate(), function ( $row ) use ( $a ) {
			return $row[1] === $a;
		} );
		$this->assertCount( 0, $again );
	}
}
