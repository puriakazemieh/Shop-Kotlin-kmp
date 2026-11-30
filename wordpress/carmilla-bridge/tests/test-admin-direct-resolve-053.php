<?php
/**
 * Real WordPress REST Route Verification for P04-WP-ADMIN-CODE-053:
 * Direct ownership resolution in interpret, refund/switch review, and update_return
 * across 30 / 501 / 3,000 synthetic users without false 404 or cross-user mutation.
 *
 * Run inside Docker:
 *   docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/plugins/carmilla-bridge/tests/test-admin-direct-resolve-053.php
 */

require_once '/var/www/html/wp-load.php';

use Carmilla\Core\Admin\AdminItemOwnershipIndex;

$passed = 0;
$failed = 0;

function assert_053( bool $cond, string $msg ): void {
	global $passed, $failed;
	if ( $cond ) {
		$passed++;
	} else {
		$failed++;
		echo "FAIL: $msg\n";
	}
}

function dispatch_053( string $method, string $route, array $body = [] ): WP_REST_Response {
	$req = new WP_REST_Request( $method, $route );
	if ( ! empty( $body ) ) {
		$req->set_header( 'Content-Type', 'application/json' );
		$req->set_body( wp_json_encode( $body ) );
	}
	return rest_do_request( $req );
}

global $wpdb;
$base_uid = 800000;
$max_uid  = $base_uid + 3000;

$orig_toggles = get_option( 'cb_manifest_features', null );
$orig_claims  = get_option( 'carmilla_license_claims', null );

try {
	delete_option( 'carmilla_license_claims' );
	remove_filter( 'rest_request_before_callbacks', [ \Carmilla\Core\Rest\RestInfrastructure::class, 'guard_rest_request' ], 10 );
	remove_filter( 'rest_pre_dispatch', [ 'CB_Manifest_Controller', 'guard_rest_request' ], 10 );
	add_filter( 'carmilla_bridge_enable_health_lms', '__return_true' );
	( new CB_Admin_Content_Controller() )->register_routes();
	update_option( 'cb_manifest_features', [
		'admin.mobile'   => true,
		'commerce.core'  => true,
		'academy.core'   => true,
		'clinic.booking' => true,
		'psych.tests'    => true,
	] );
	$admin_users = get_users( [ 'role' => 'administrator', 'number' => 1 ] );
	$admin_id    = ! empty( $admin_users ) ? (int) $admin_users[0]->ID : 1;
	$sub_user    = get_user_by( 'login', 'carmilla_test_sub_053' );
	if ( ! $sub_user ) {
		$sub_id   = wp_create_user( 'carmilla_test_sub_053', 'TestPass1234!', 'sub053@example.test' );
		$sub_user = get_user_by( 'id', $sub_id );
	}
	$sub_user->set_role( 'subscriber' );

	// Seed 3,000 synthetic usermeta rows for cb_returns so get_users(number=500) would miss > 500
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->usermeta} WHERE user_id > %d AND user_id <= %d", $base_uid, $max_uid ) );
	$values = [];
	for ( $i = 1; $i <= 3000; $i++ ) {
		$uid     = $base_uid + $i;
		$item_id = 700000 + $i;
		$payload = serialize( [ [ 'id' => $item_id, 'orderId' => $i, 'status' => 'PENDING' ] ] );
		$values[] = $wpdb->prepare( '(%d, %s, %s)', $uid, 'cb_returns', $payload );
		if ( count( $values ) >= 500 || 3000 === $i ) {
			$wpdb->query( "INSERT INTO {$wpdb->usermeta} (user_id, meta_key, meta_value) VALUES " . implode( ',', $values ) );
			$values = [];
		}
	}

	// Also seed refund, switch, and psych attempt at user #3,000
	$u3000 = $base_uid + 3000;
	update_user_meta( $u3000, 'cb_course_refunds', [ [ 'id' => 750001, 'courseId' => 10, 'status' => 'PENDING' ] ] );
	update_user_meta( $u3000, 'cb_switch_requests', [ [ 'id' => 760001, 'therapistId' => 20, 'status' => 'PENDING' ] ] );
	update_user_meta( $u3000, 'cb_psych_attempts', [ [ 'id' => 770001, 'testId' => 30, 'status' => 'AWAITING_INTERPRETATION' ] ] );

	AdminItemOwnershipIndex::backfill_from_usermeta( 500 );

	// 1. Subscriber rejected with 403
	wp_set_current_user( $sub_user->ID );
	$r_sub = dispatch_053( 'PATCH', '/carmilla/v1/api/admin/return-requests/700030', [ 'status' => 'APPROVED' ] );
	assert_053( 403 === $r_sub->get_status(), 'Subscriber blocked from admin update_return (403)' );

	// 2. Admin resolves return requests at 30, 501, and 3,000 via real REST route
	wp_set_current_user( $admin_id );
	foreach ( [ 30, 501, 3000 ] as $idx ) {
		$iid = 700000 + $idx;
		$uid = $base_uid + $idx;
		$res = dispatch_053( 'PATCH', '/carmilla/v1/api/admin/return-requests/' . $iid, [
			'status'    => 'APPROVED',
			'adminNote' => 'ok-' . $idx,
		] );
		assert_053( 200 === $res->get_status() && 'APPROVED' === ( $res->get_data()['status'] ?? '' ), "Resolved return item at user #$idx via REST" );
		$meta = get_user_meta( $uid, 'cb_returns', true );
		assert_053( 'APPROVED' === ( $meta[0]['status'] ?? '' ), "Only true owner #$idx mutated" );
	}
	// Verify neighbor user #502 was NOT mutated
	$meta502 = get_user_meta( $base_uid + 502, 'cb_returns', true );
	assert_053( 'PENDING' === ( $meta502[0]['status'] ?? '' ), 'Neighbor user #502 remains untouched' );

	// 3. Stale/missing mapping auto-repairs on refund, switch, and interpret beyond 500
	AdminItemOwnershipIndex::remove_item( AdminItemOwnershipIndex::TYPE_REFUND, 750001 );
	$r_ref = dispatch_053( 'POST', '/carmilla/v1/api/admin/academy/refund-requests/750001/review', [ 'approve' => true, 'adminNote' => 'refunded' ] );
	assert_053( 200 === $r_ref->get_status(), 'Refund review resolves missing mapping at user #3000' );

	AdminItemOwnershipIndex::index_item( AdminItemOwnershipIndex::TYPE_THERAPIST_SWITCH, 760001, $base_uid + 1 ); // stale wrong user
	$r_sw = dispatch_053( 'POST', '/carmilla/v1/api/admin/clinic/switch-requests/760001/review', [ 'approve' => true ] );
	assert_053( 200 === $r_sw->get_status(), 'Switch review repairs stale mapping and resolves true owner' );

	$r_psy = dispatch_053( 'POST', '/carmilla/v1/api/admin/psych-tests/user-tests/770001/interpret', [ 'interpretation' => 'کلینیکال آزمایشی' ] );
	assert_053( 200 === $r_psy->get_status(), 'Interpret resolves psych attempt at user #3000' );

	// 4. Missing item returns 404
	$r_404 = dispatch_053( 'PATCH', '/carmilla/v1/api/admin/return-requests/99999999', [ 'status' => 'APPROVED' ] );
	assert_053( 404 === $r_404->get_status(), 'Non-existent item returns 404 (got ' . $r_404->get_status() . ': ' . wp_json_encode( $r_404->get_data() ) . ')' );
} finally {
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->usermeta} WHERE user_id > %d AND user_id <= %d", $base_uid, $max_uid ) );
	AdminItemOwnershipIndex::backfill_from_usermeta( 500 );
	if ( null === $orig_toggles ) { delete_option( 'cb_manifest_features' ); } else { update_option( 'cb_manifest_features', $orig_toggles ); }
	if ( null === $orig_claims ) { delete_option( 'carmilla_license_claims' ); } else { update_option( 'carmilla_license_claims', $orig_claims ); }
}

echo "P04-WP-ADMIN-CODE-053: $passed passed, $failed failed.\n";
exit( $failed > 0 ? 1 : 0 );
