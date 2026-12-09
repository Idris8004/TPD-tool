<?php
/**
 * Listing team connections: only accounts connected to a listing (approved request or accepted
 * invite) or linked by user ID on the team get access; a matching email alone does not.
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

class TeamConnectionsTest extends LmsTestCase {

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

	private function supplier() {
		$email = 'tc_' . strtolower( wp_generate_password( 8, false, false ) ) . '@example.test';
		$id    = wp_insert_user( array(
			'user_login' => 'tc_' . wp_generate_password( 8, false, false ),
			'user_email' => $email,
			'user_pass'  => 'x',
			'role'       => 'supplier',
		) );
		$this->users[] = $id;
		return $id;
	}

	private function listing( $owner ) {
		$id = wp_insert_post( array(
			'post_type'   => 'supplier_listing',
			'post_title'  => 'TC ' . wp_generate_password( 5, false, false ),
			'post_status' => 'publish',
			'post_author' => $owner,
		) );
		update_post_meta( $id, 'tpd_assigned_user', $owner );
		update_post_meta( $id, '_tpd_listing_admins', array( $owner ) );
		$this->listings[] = $id;
		return $id;
	}

	private function entry( $user_id, $email, $status ) {
		return array( 'key' => wp_generate_password( 8, false, false ), 'user_id' => $user_id, 'email' => $email, 'status' => $status, 'via' => 'invite', 'by' => 0, 'created' => current_time( 'mysql', true ) );
	}

	public function test_email_on_team_alone_grants_no_access() {
		$owner = $this->supplier();
		$other = $this->supplier();
		$l     = $this->listing( $owner );
		update_post_meta( $l, '_tpd_team_members', array( array( 'name' => 'X', 'email' => get_userdata( $other )->user_email, 'user_id' => 0 ) ) );
		$this->assertTrue( TPD_Tool_Profile_Editor::can_user_access_listing( $l, $owner ) );
		$this->assertFalse( TPD_Tool_Profile_Editor::can_user_access_listing( $l, $other ) );

		update_post_meta( $l, '_tpd_team_members', array( array( 'name' => 'X', 'email' => '', 'user_id' => $other ) ) );
		$this->assertTrue( TPD_Tool_Profile_Editor::can_user_access_listing( $l, $other ), 'a user-ID-linked member keeps access' );
	}

	public function test_only_connected_status_grants_access() {
		$owner = $this->supplier();
		$req   = $this->supplier();
		$inv   = $this->supplier();
		$l     = $this->listing( $owner );
		update_post_meta( $l, TPD_Tool_Team_Connections::META, array(
			$this->entry( $req, get_userdata( $req )->user_email, 'requested' ),
			$this->entry( $inv, get_userdata( $inv )->user_email, 'invited' ),
		) );
		$this->assertFalse( TPD_Tool_Profile_Editor::can_user_access_listing( $l, $req ) );
		$this->assertFalse( TPD_Tool_Profile_Editor::can_user_access_listing( $l, $inv ) );
		$this->assertSame( array(), TPD_Tool_Team_Connections::connected_users( $l ) );

		$list              = TPD_Tool_Team_Connections::all( $l );
		$list[0]['status'] = 'connected';
		update_post_meta( $l, TPD_Tool_Team_Connections::META, $list );
		$this->assertTrue( TPD_Tool_Profile_Editor::can_user_access_listing( $l, $req ) );
		$this->assertSame( array( $req ), wp_list_pluck( TPD_Tool_Team_Connections::connected_users( $l ), 'ID' ) );

		TPD_Tool_Team_Connections::disconnect( $l, $req );
		$this->assertFalse( TPD_Tool_Profile_Editor::can_user_access_listing( $l, $req ) );
		$this->assertSame( 'invited', TPD_Tool_Team_Connections::status_for( $l, $inv ) );
	}

	public function test_team_listings_show_admin_and_member_roles_but_not_pending_or_owned() {
		$owner   = $this->supplier();
		$admin   = $this->supplier();
		$member  = $this->supplier();
		$pending = $this->supplier();
		$l       = $this->listing( $owner );
		update_post_meta( $l, '_tpd_listing_admins', array( $owner, $admin ) );
		update_post_meta( $l, TPD_Tool_Team_Connections::META, array(
			$this->entry( $admin, get_userdata( $admin )->user_email, 'connected' ),
			$this->entry( $member, get_userdata( $member )->user_email, 'connected' ),
			$this->entry( $pending, get_userdata( $pending )->user_email, 'invited' ),
		) );

		$a = TPD_Tool_Team_Connections::team_listings( $admin );
		$this->assertCount( 1, $a );
		$this->assertSame( array( $l, 'admin' ), array( $a[0]['id'], $a[0]['role'] ) );
		$m = TPD_Tool_Team_Connections::team_listings( $member );
		$this->assertSame( 'member', $m[0]['role'] );
		$this->assertSame( array(), TPD_Tool_Team_Connections::team_listings( $pending ) );
		$this->assertSame( array(), TPD_Tool_Team_Connections::team_listings( $owner ), 'owned listings are not team listings' );

		// A linked Team Member who is also connected shows once.
		update_post_meta( $l, '_tpd_team_members', array( array( 'name' => 'M', 'email' => '', 'user_id' => $member ) ) );
		$this->assertCount( 1, TPD_Tool_Team_Connections::team_listings( $member ) );
	}

	public function test_admin_rights_can_be_granted_and_removed_for_team_members_only() {
		$owner  = $this->supplier();
		$member = $this->supplier();
		$other  = $this->supplier();
		$l      = $this->listing( $owner );
		update_post_meta( $l, TPD_Tool_Team_Connections::META, array( $this->entry( $member, get_userdata( $member )->user_email, 'connected' ) ) );
		update_post_meta( $l, '_tpd_team_members', array( array( 'name' => 'M', 'email' => '', 'user_id' => $member, 'is_admin' => 0 ) ) );

		$this->assertFalse( TPD_Tool_Profile_Editor::is_user_listing_admin( $l, $member ), 'a team member is not an admin by default' );
		$this->assertTrue( TPD_Tool_Profile_Editor::can_user_access_listing( $l, $member ) );

		$this->assertTrue( TPD_Tool_Profile_Editor::set_listing_admin( $l, $member, true ) );
		$this->assertTrue( TPD_Tool_Profile_Editor::is_user_listing_admin( $l, $member ) );
		$this->assertSame( 1, get_post_meta( $l, '_tpd_team_members', true )[0]['is_admin'] );
		$this->assertSame( 'admin', TPD_Tool_Team_Connections::team_listings( $member )[0]['role'] );

		$this->assertTrue( TPD_Tool_Profile_Editor::set_listing_admin( $l, $member, false ) );
		$this->assertFalse( TPD_Tool_Profile_Editor::is_user_listing_admin( $l, $member ) );
		$this->assertTrue( TPD_Tool_Profile_Editor::can_user_access_listing( $l, $member ), 'removing admin keeps them on the team' );
		$this->assertSame( 0, get_post_meta( $l, '_tpd_team_members', true )[0]['is_admin'] );

		$this->assertWPError( TPD_Tool_Profile_Editor::set_listing_admin( $l, $other, true ), 'an account not on the team cannot be made admin' );
		$this->assertFalse( TPD_Tool_Profile_Editor::is_user_listing_admin( $l, $other ) );
		$this->assertWPError( TPD_Tool_Profile_Editor::set_listing_admin( $l, $owner, false ), 'the owner keeps admin rights' );
		$this->assertTrue( TPD_Tool_Profile_Editor::is_user_listing_admin( $l, $owner ) );
	}

	private function assertWPError( $v, $msg = '' ) {
		$this->assertTrue( is_wp_error( $v ), $msg );
	}

	public function test_invite_sent_before_registration_is_found_by_email() {
		$owner = $this->supplier();
		$l     = $this->listing( $owner );
		$email = 'later_' . strtolower( wp_generate_password( 6, false, false ) ) . '@example.test';
		update_post_meta( $l, TPD_Tool_Team_Connections::META, array( $this->entry( 0, $email, 'invited' ) ) );

		$new           = wp_insert_user( array( 'user_login' => 'tcl_' . wp_generate_password( 6, false, false ), 'user_email' => $email, 'user_pass' => 'x', 'role' => 'supplier' ) );
		$this->users[] = $new;
		$this->assertSame( 'invited', TPD_Tool_Team_Connections::status_for( $l, $new ) );
		$this->assertFalse( TPD_Tool_Team_Connections::is_connected( $l, $new ) );

		$mine = TPD_Tool_Team_Connections::for_user( $new );
		$this->assertCount( 1, $mine );
		$this->assertSame( $l, $mine[0]['listing_id'] );
		$this->assertSame( array(), TPD_Tool_Team_Connections::for_user( $owner ) );
	}
}
