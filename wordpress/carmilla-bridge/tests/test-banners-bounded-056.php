<?php
/**
 * Real WordPress/MariaDB Behavioral & Performance Verification for P04-WP-CONTENT-PERF-CODE-056:
 * Bounded banner listing with active filtering, deterministic sort order,
 * legacy shape preservation, and full 3,000-banner traversal without duplicates.
 *
 * Run inside Docker:
 *   docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/plugins/carmilla-bridge/tests/test-banners-bounded-056.php
 */

require_once '/var/www/html/wp-load.php';

$passed = 0;
$failed = 0;

function assert_056( bool $cond, string $msg ): void {
	global $passed, $failed;
	if ( $cond ) {
		$passed++;
	} else {
		$failed++;
		echo "FAIL: $msg\n";
	}
}

function get_banners_056( array $params = [] ): WP_REST_Response {
	$req = new WP_REST_Request( 'GET', '/carmilla/v1/api/banners' );
	foreach ( $params as $k => $v ) {
		$req->set_param( $k, $v );
	}
	return rest_do_request( $req );
}

global $wpdb;
$inserted_ids = [];
$captured_sql = [];

try {
	// Fast synthetic insert of 3,000 cb_banner posts (2,500 active + 500 inactive)
	$now = current_time( 'mysql' );
	$gmt = current_time( 'mysql', true );
	for ( $i = 1; $i <= 3000; $i++ ) {
		$wpdb->insert( $wpdb->posts, [
			'post_author'           => 1,
			'post_date'             => $now,
			'post_date_gmt'         => $gmt,
			'post_content'          => '',
			'post_title'            => 'QA056 Banner #' . $i,
			'post_excerpt'          => '',
			'post_status'           => 'publish',
			'comment_status'        => 'closed',
			'ping_status'           => 'closed',
			'post_name'             => 'qa056-banner-' . $i,
			'post_modified'         => $now,
			'post_modified_gmt'     => $gmt,
			'post_parent'           => 0,
			'guid'                  => 'http://localhost:8080/?p=0',
			'menu_order'            => 0,
			'post_type'             => 'cb_banner',
		] );
		$pid            = (int) $wpdb->insert_id;
		$inserted_ids[] = $pid;
	}

	$meta_values = [];
	foreach ( $inserted_ids as $idx => $pid ) {
		$n         = $idx + 1;
		$is_active = ( 0 === $n % 6 ) ? '0' : '1'; // 500 inactive, 2500 active
		$meta_values[] = $wpdb->prepare( '(%d, %s, %s)', $pid, 'sort_order', (string) $n );
		$meta_values[] = $wpdb->prepare( '(%d, %s, %s)', $pid, 'is_active', $is_active );
		if ( count( $meta_values ) >= 1000 || count( $inserted_ids ) === $n ) {
			$wpdb->query( "INSERT INTO {$wpdb->postmeta} (post_id, meta_key, meta_value) VALUES " . implode( ',', $meta_values ) );
			$meta_values = [];
		}
	}

	add_filter( 'posts_request', function ( string $sql ) use ( &$captured_sql ) {
		if ( false !== strpos( $sql, 'cb_banner' ) ) {
			$captured_sql[] = $sql;
		}
		return $sql;
	} );

	// 1. Legacy unpaginated route preserves list array shape (bounded at 100)
	$r_leg = get_banners_056();
	$leg_data = $r_leg->get_data();
	assert_056( 200 === $r_leg->get_status() && array_is_list( $leg_data ) && count( $leg_data ) <= 100, 'Legacy unpaginated route preserves bounded array shape' );

	// 2. Full paginated traversal across 25 pages (per_page=100) -> 2,500 unique active banners in sortOrder
	$t0         = microtime( true );
	$seen_ids   = [];
	$prev_order = -1;
	$monotonic  = true;
	$pages      = 0;
	for ( $p = 0; $p < 25; $p++ ) {
		$r = get_banners_056( [ 'paginated' => 1, 'page' => $p, 'per_page' => 100 ] );
		if ( 200 !== $r->get_status() ) {
			break;
		}
		$d = $r->get_data();
		foreach ( $d['content'] ?? [] as $row ) {
			$seen_ids[ (int) $row['id'] ] = true;
			if ( (int) $row['sortOrder'] < $prev_order ) {
				$monotonic = false;
			}
			$prev_order = (int) $row['sortOrder'];
		}
		$pages++;
	}
	$elapsed_ms = round( ( microtime( true ) - $t0 ) * 1000, 1 );
	assert_056( 25 === $pages && 2500 === count( $seen_ids ), 'Full 3,000-banner traversal yields exact 2,500 active unique banners (got ' . count( $seen_ids ) . ')' );
	assert_056( $monotonic, 'Sort order is strictly monotonic across all 25 pages' );

	// 3. Direct CB_Catalog_Controller::banners parity
	$ctrl = new CB_Catalog_Controller();
	$req  = new WP_REST_Request( 'GET', '/carmilla/v1/api/banners' );
	$req->set_param( 'paginated', 1 );
	$req->set_param( 'page', 0 );
	$req->set_param( 'per_page', 10 );
	$r_ctrl = $ctrl->banners( $req );
	assert_056( 200 === $r_ctrl->get_status() && 10 === count( $r_ctrl->get_data()['content'] ?? [] ), 'CB_Catalog_Controller::banners supports paginated contract' );

	// 4. SQL EXPLAIN check
	assert_056( ! empty( $captured_sql ), 'Captured SQL for cb_banner query' );
	if ( ! empty( $captured_sql ) ) {
		$explain = $wpdb->get_results( 'EXPLAIN ' . $captured_sql[0], ARRAY_A );
		assert_056( is_array( $explain ) && count( $explain ) >= 1, 'SQL EXPLAIN succeeded on banner query' );
	}

	echo "METRICS: 2500_active_traversal_ms={$elapsed_ms}, peak_mem_mb=" . round( memory_get_peak_usage( true ) / 1048576, 2 ) . "\n";
} finally {
	if ( ! empty( $inserted_ids ) ) {
		$id_list = implode( ',', array_map( 'intval', $inserted_ids ) );
		$wpdb->query( "DELETE FROM {$wpdb->postmeta} WHERE post_id IN ({$id_list})" );
		$wpdb->query( "DELETE FROM {$wpdb->posts} WHERE ID IN ({$id_list})" );
	}
}

echo "P04-WP-CONTENT-PERF-CODE-056: $passed passed, $failed failed.\n";
exit( $failed > 0 ? 1 : 0 );
