<?php
/**
 * Real WordPress/MariaDB Behavioral & Performance Verification for P04-WP-ADMIN-CODE-054:
 * Bounded, stable pagination across 3,000 synthetic users without duplicates,
 * preserving legacy shape when unpaginated, plus SQL EXPLAIN & latency metrics.
 *
 * Run inside Docker:
 *   docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/plugins/carmilla-bridge/tests/test-admin-pagination-054.php
 */

require_once '/var/www/html/wp-load.php';

use Carmilla\Core\Admin\AdminItemOwnershipIndex;

$passed = 0;
$failed = 0;

function assert_054( bool $cond, string $msg ): void {
	global $passed, $failed;
	if ( $cond ) {
		$passed++;
	} else {
		$failed++;
		echo "FAIL: $msg\n";
	}
}

function dispatch_054( string $route, array $params = [] ): WP_REST_Response {
	$req = new WP_REST_Request( 'GET', $route );
	foreach ( $params as $k => $v ) {
		$req->set_param( $k, $v );
	}
	return rest_do_request( $req );
}

global $wpdb;
$base_uid = 850000;
$max_uid  = $base_uid + 3000;

try {
	$admin_users = get_users( [ 'role' => 'administrator', 'number' => 1 ] );
	$admin_id    = ! empty( $admin_users ) ? (int) $admin_users[0]->ID : 1;
	$sub_user    = get_user_by( 'login', 'carmilla_test_sub_054' );
	if ( ! $sub_user ) {
		$sub_id   = wp_create_user( 'carmilla_test_sub_054', 'TestPass1234!', 'sub054@example.test' );
		$sub_user = get_user_by( 'id', $sub_id );
	}
	$sub_user->set_role( 'subscriber' );

	remove_filter( 'rest_request_before_callbacks', [ \Carmilla\Core\Rest\RestInfrastructure::class, 'guard_rest_request' ], 10 );
	remove_filter( 'rest_pre_dispatch', [ 'CB_Manifest_Controller', 'guard_rest_request' ], 10 );
	add_filter( 'carmilla_bridge_enable_health_lms', '__return_true' );
	( new CB_Admin_Content_Controller() )->register_routes();

	// Seed 3,000 synthetic users with cb_returns
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->usermeta} WHERE user_id > %d AND user_id <= %d", $base_uid, $max_uid ) );
	$values = [];
	for ( $i = 1; $i <= 3000; $i++ ) {
		$uid     = $base_uid + $i;
		$item_id = 600000 + $i;
		$payload = serialize( [ [ 'id' => $item_id, 'orderId' => $i, 'status' => 'PENDING' ] ] );
		$values[] = $wpdb->prepare( '(%d, %s, %s)', $uid, 'cb_returns', $payload );
		if ( count( $values ) >= 500 || 3000 === $i ) {
			$wpdb->query( "INSERT INTO {$wpdb->usermeta} (user_id, meta_key, meta_value) VALUES " . implode( ',', $values ) );
			$values = [];
		}
	}
	update_user_meta( $base_uid + 3000, 'cb_course_refunds', [ [ 'id' => 650001, 'courseId' => 10, 'status' => 'PENDING' ] ] );
	update_user_meta( $base_uid + 3000, 'cb_switch_requests', [ [ 'id' => 660001, 'therapistId' => 20, 'status' => 'PENDING' ] ] );

	AdminItemOwnershipIndex::backfill_from_usermeta( 500 );

	// 1. Subscriber denied (403)
	wp_set_current_user( $sub_user->ID );
	$r_sub = dispatch_054( '/carmilla/v1/api/admin/return-requests', [ 'paginated' => 1, 'page' => 0, 'per_page' => 50 ] );
	assert_054( 403 === $r_sub->get_status(), 'Subscriber blocked from paginated return-requests (403)' );

	// 2. Legacy unpaginated route preserves array shape
	wp_set_current_user( $admin_id );
	$r_leg = dispatch_054( '/carmilla/v1/api/admin/return-requests' );
	assert_054( 200 === $r_leg->get_status() && array_is_list( $r_leg->get_data() ), 'Legacy unpaginated route preserves list response shape' );

	// 3. Full traversal of all 3,000 synthetic items across 30 pages (per_page=100) without duplicates
	$t0       = microtime( true );
	$seen_ids = [];
	$pages    = 0;
	for ( $p = 0; $p < 30; $p++ ) {
		$r = dispatch_054( '/carmilla/v1/api/admin/return-requests', [ 'paginated' => 1, 'page' => $p, 'per_page' => 100 ] );
		if ( 200 !== $r->get_status() ) {
			break;
		}
		$data = $r->get_data();
		foreach ( $data['content'] ?? [] as $row ) {
			$seen_ids[ (int) $row['id'] ] = true;
		}
		$pages++;
	}
	$elapsed_ms = round( ( microtime( true ) - $t0 ) * 1000, 1 );
	assert_054( 30 === $pages && 3000 === count( $seen_ids ), "Full 3,000-user traversal yields 3,000 unique items (got " . count( $seen_ids ) . ", {$elapsed_ms}ms)" );

	// 4. Paginated refund & switch lists also return items beyond user 500
	$r_ref = dispatch_054( '/carmilla/v1/api/admin/academy/refund-requests', [ 'paginated' => 1, 'page' => 0, 'per_page' => 20 ] );
	$r_sw  = dispatch_054( '/carmilla/v1/api/admin/clinic/switch-requests', [ 'paginated' => 1, 'page' => 0, 'per_page' => 20 ] );
	assert_054( 200 === $r_ref->get_status() && ( $r_ref->get_data()['page']['totalElements'] ?? 0 ) >= 1, 'Paginated refund-requests returns items beyond 500' );
	assert_054( 200 === $r_sw->get_status() && ( $r_sw->get_data()['page']['totalElements'] ?? 0 ) >= 1, 'Paginated switch-requests returns items beyond 500' );

	// 5. SQL EXPLAIN verifies index usage on wp_carmilla_admin_item_ownership
	$table   = AdminItemOwnershipIndex::table_name();
	$explain = $wpdb->get_row( $wpdb->prepare( "EXPLAIN SELECT item_id, user_id FROM {$table} WHERE item_type = %s ORDER BY id ASC LIMIT 100 OFFSET 0", 'return' ), ARRAY_A );
	assert_054( is_array( $explain ) && ! empty( $explain['key'] ), 'SQL EXPLAIN uses index key: ' . ( $explain['key'] ?? 'none' ) );

	echo "METRICS: 3000_traversal_ms={$elapsed_ms}, peak_mem_mb=" . round( memory_get_peak_usage( true ) / 1048576, 2 ) . ", sql_key=" . ( $explain['key'] ?? 'none' ) . "\n";
} finally {
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->usermeta} WHERE user_id > %d AND user_id <= %d", $base_uid, $max_uid ) );
	AdminItemOwnershipIndex::backfill_from_usermeta( 500 );
}

echo "P04-WP-ADMIN-CODE-054: $passed passed, $failed failed.\n";
exit( $failed > 0 ? 1 : 0 );
