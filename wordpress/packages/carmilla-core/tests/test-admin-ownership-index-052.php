<?php
/**
 * Real WordPress/MariaDB Behavioral & Migration Verification for P04-WP-ADMIN-DATA-052:
 * Durable Ownership Index for refund, therapist_switch, psych_attempt, and return items.
 *
 * Run inside Docker:
 *   docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/test-admin-ownership-index-052.php
 */

require_once '/var/www/html/wp-load.php';

use Carmilla\Core\Admin\AdminItemOwnershipIndex;

$passed = 0;
$failed = 0;

function assert_052( bool $cond, string $msg ): void {
	global $passed, $failed;
	if ( $cond ) {
		$passed++;
	} else {
		$failed++;
		echo "FAIL: $msg\n";
	}
}

global $wpdb;
$created_users = [];

try {
	// Create synthetic test users
	for ( $i = 1; $i <= 4; $i++ ) {
		$login = 'qa_owner_052_' . $i;
		$uid   = username_exists( $login );
		if ( ! $uid ) {
			$uid = wp_create_user( $login, 'TestPass1234!', $login . '@example.test' );
		}
		$created_users[ $i ] = (int) $uid;
	}

	// Seed historical synthetic user-meta payloads across all 4 types
	$refund_payload = [ [ 'id' => 900101, 'courseId' => 11, 'status' => 'PENDING', 'reason' => 'synthetic' ] ];
	$switch_payload = [ [ 'id' => 900201, 'therapistId' => 22, 'status' => 'PENDING' ] ];
	$psych_payload  = [ [ 'id' => 900301, 'testId' => 33, 'status' => 'AWAITING_INTERPRETATION' ] ];
	$return_payload = [ [ 'id' => 900401, 'orderId' => 44, 'status' => 'PENDING' ] ];

	update_user_meta( $created_users[1], 'cb_course_refunds', $refund_payload );
	update_user_meta( $created_users[2], 'cb_switch_requests', $switch_payload );
	update_user_meta( $created_users[3], 'cb_psych_attempts', $psych_payload );
	update_user_meta( $created_users[4], 'cb_returns', $return_payload );

	// 1. Idempotent backfill
	$bf1 = AdminItemOwnershipIndex::backfill_from_usermeta( 2 );
	$bf2 = AdminItemOwnershipIndex::backfill_from_usermeta( 2 );
	assert_052( $bf1['indexedItems'] >= 4 && $bf1['indexedItems'] === $bf2['indexedItems'], 'Idempotent backfill indexes all 4 types without duplicates' );

	// 2. Preserve existing user-meta payloads and IDs verbatim
	assert_052( get_user_meta( $created_users[1], 'cb_course_refunds', true ) === $refund_payload, 'Refund user-meta payload preserved verbatim' );
	assert_052( get_user_meta( $created_users[4], 'cb_returns', true ) === $return_payload, 'Return user-meta payload preserved verbatim' );

	// 3. Direct O(1) owner resolution for all 4 types
	assert_052( AdminItemOwnershipIndex::resolve_owner( AdminItemOwnershipIndex::TYPE_REFUND, 900101 ) === $created_users[1], 'Resolves refund owner' );
	assert_052( AdminItemOwnershipIndex::resolve_owner( AdminItemOwnershipIndex::TYPE_THERAPIST_SWITCH, 900201 ) === $created_users[2], 'Resolves therapist_switch owner' );
	assert_052( AdminItemOwnershipIndex::resolve_owner( AdminItemOwnershipIndex::TYPE_PSYCH_ATTEMPT, 900301 ) === $created_users[3], 'Resolves psych_attempt owner' );
	assert_052( AdminItemOwnershipIndex::resolve_owner( AdminItemOwnershipIndex::TYPE_RETURN, 900401 ) === $created_users[4], 'Resolves return owner' );

	// 4. Repair missing mapping
	AdminItemOwnershipIndex::remove_item( AdminItemOwnershipIndex::TYPE_REFUND, 900101 );
	assert_052( null === AdminItemOwnershipIndex::resolve_owner( AdminItemOwnershipIndex::TYPE_REFUND, 900101, false ), 'Missing mapping confirmed absent without repair' );
	assert_052( AdminItemOwnershipIndex::resolve_owner( AdminItemOwnershipIndex::TYPE_REFUND, 900101, true ) === $created_users[1], 'Missing mapping repaired from usermeta' );

	// 5. Repair stale/wrong-user mapping
	AdminItemOwnershipIndex::index_item( AdminItemOwnershipIndex::TYPE_RETURN, 900401, $created_users[1] );
	assert_052( AdminItemOwnershipIndex::resolve_owner( AdminItemOwnershipIndex::TYPE_RETURN, 900401, true ) === $created_users[4], 'Stale wrong-user mapping repaired to true owner' );

	// 6. Prune orphaned mapping when item deleted from usermeta
	delete_user_meta( $created_users[3], 'cb_psych_attempts' );
	assert_052( null === AdminItemOwnershipIndex::resolve_owner( AdminItemOwnershipIndex::TYPE_PSYCH_ATTEMPT, 900301, true ), 'Orphaned mapping returns null and is pruned' );
	assert_052( null === AdminItemOwnershipIndex::resolve_owner( AdminItemOwnershipIndex::TYPE_PSYCH_ATTEMPT, 900301, false ), 'Pruned mapping stays removed' );
} finally {
	foreach ( $created_users as $uid ) {
		delete_user_meta( $uid, 'cb_course_refunds' );
		delete_user_meta( $uid, 'cb_switch_requests' );
		delete_user_meta( $uid, 'cb_psych_attempts' );
		delete_user_meta( $uid, 'cb_returns' );
	}
	AdminItemOwnershipIndex::backfill_from_usermeta();
}

echo "P04-WP-ADMIN-DATA-052: $passed passed, $failed failed.\n";
exit( $failed > 0 ? 1 : 0 );
