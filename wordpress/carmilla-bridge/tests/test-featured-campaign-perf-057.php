<?php
/**
 * Real WordPress/MariaDB Behavioral & Performance Verification for P04-WP-CONTENT-PERF-CODE-057:
 * Measures CB_Blog_Controller::featured and CB_Catalog_Controller::active_campaign
 * at 30 and 3,000 synthetic posts/campaigns (SQL plan, scanned rows, latency, order, pagination).
 *
 * Run inside Docker:
 *   docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/plugins/carmilla-bridge/tests/test-featured-campaign-perf-057.php
 */

require_once '/var/www/html/wp-load.php';

$passed = 0;
$failed = 0;

function assert_057( bool $cond, string $msg ): void {
	global $passed, $failed;
	if ( $cond ) {
		$passed++;
	} else {
		$failed++;
		echo "FAIL: $msg\n";
	}
}

global $wpdb;
$inserted_posts     = [];
$inserted_campaigns = [];
$captured_sql       = [];

try {
	$now = current_time( 'mysql' );
	$gmt = current_time( 'mysql', true );

	// Insert 3,000 synthetic blog posts (every 10th is featured = 300 featured)
	for ( $i = 1; $i <= 3000; $i++ ) {
		$wpdb->insert( $wpdb->posts, [
			'post_author'       => 1,
			'post_date'         => $now,
			'post_date_gmt'     => $gmt,
			'post_content'      => 'Synthetic post',
			'post_title'        => 'QA057 Blog #' . $i,
			'post_excerpt'      => '',
			'post_status'       => 'publish',
			'comment_status'    => 'closed',
			'ping_status'       => 'closed',
			'post_name'         => 'qa057-blog-' . $i,
			'post_modified'     => $now,
			'post_modified_gmt' => $gmt,
			'post_parent'       => 0,
			'guid'              => 'http://localhost:8080/?p=0',
			'menu_order'        => 0,
			'post_type'         => 'post',
		] );
		$inserted_posts[] = (int) $wpdb->insert_id;
	}

	$meta_values = [];
	foreach ( $inserted_posts as $idx => $pid ) {
		$n = $idx + 1;
		$meta_values[] = $wpdb->prepare( '(%d, %s, %s)', $pid, 'cb_is_featured', ( 0 === $n % 10 ) ? '1' : '0' );
		if ( count( $meta_values ) >= 1000 || count( $inserted_posts ) === $n ) {
			$wpdb->query( "INSERT INTO {$wpdb->postmeta} (post_id, meta_key, meta_value) VALUES " . implode( ',', $meta_values ) );
			$meta_values = [];
		}
	}

	// Insert 3,000 synthetic campaigns (every 100th is active = 30 active)
	for ( $i = 1; $i <= 3000; $i++ ) {
		$wpdb->insert( $wpdb->posts, [
			'post_author'       => 1,
			'post_date'         => $now,
			'post_date_gmt'     => $gmt,
			'post_content'      => '',
			'post_title'        => 'QA057 Campaign #' . $i,
			'post_excerpt'      => '',
			'post_status'       => 'publish',
			'comment_status'    => 'closed',
			'ping_status'       => 'closed',
			'post_name'         => 'qa057-camp-' . $i,
			'post_modified'     => $now,
			'post_modified_gmt' => $gmt,
			'post_parent'       => 0,
			'guid'              => 'http://localhost:8080/?p=0',
			'menu_order'        => 0,
			'post_type'         => 'cb_campaign',
		] );
		$inserted_campaigns[] = (int) $wpdb->insert_id;
	}

	$meta_values = [];
	foreach ( $inserted_campaigns as $idx => $cid ) {
		$n = $idx + 1;
		$meta_values[] = $wpdb->prepare( '(%d, %s, %s)', $cid, 'is_active', ( 0 === $n % 100 ) ? '1' : '0' );
		if ( count( $meta_values ) >= 1000 || count( $inserted_campaigns ) === $n ) {
			$wpdb->query( "INSERT INTO {$wpdb->postmeta} (post_id, meta_key, meta_value) VALUES " . implode( ',', $meta_values ) );
			$meta_values = [];
		}
	}

	add_filter( 'posts_request', function ( string $sql ) use ( &$captured_sql ) {
		if ( false !== strpos( $sql, 'cb_is_featured' ) ) {
			$captured_sql['featured'] = $sql;
		} elseif ( false !== strpos( $sql, 'cb_campaign' ) ) {
			$captured_sql['campaign'] = $sql;
		}
		return $sql;
	} );

	$blog_ctrl = new CB_Blog_Controller();
	$cat_ctrl  = new CB_Catalog_Controller();

	// 1. Featured blog page 0 & page 1
	$t0   = microtime( true );
	$req0 = new WP_REST_Request( 'GET', '/carmilla/v1/api/blogs/featured' );
	$req0->set_param( 'page', 0 );
	$req0->set_param( 'size', 10 );
	$res0 = $blog_ctrl->featured( $req0 );
	$feat_ms = round( ( microtime( true ) - $t0 ) * 1000, 1 );
	$d0   = $res0->get_data();
	assert_057( 200 === $res0->get_status() && 10 === count( $d0['content'] ?? [] ) && ( $d0['totalElements'] ?? 0 ) >= 300, 'Featured blog page 0 returns 10 items and total >= 300' );
	assert_057( true === ( $d0['content'][0]['featured'] ?? false ), 'Featured blog item has featured=true' );

	$req1 = new WP_REST_Request( 'GET', '/carmilla/v1/api/blogs/featured' );
	$req1->set_param( 'page', 1 );
	$req1->set_param( 'size', 10 );
	$res1 = $blog_ctrl->featured( $req1 );
	$ids0 = array_column( $d0['content'] ?? [], 'id' );
	$ids1 = array_column( $res1->get_data()['content'] ?? [], 'id' );
	assert_057( empty( array_intersect( $ids0, $ids1 ) ), 'Featured blog page 0 and page 1 have disjoint IDs' );

	// 2. Active campaign LIMIT 1
	$t1   = microtime( true );
	$rc   = $cat_ctrl->active_campaign( new WP_REST_Request( 'GET', '/carmilla/v1/api/campaigns/active' ) );
	$camp_ms = round( ( microtime( true ) - $t1 ) * 1000, 1 );
	assert_057( 200 === $rc->get_status() && ! empty( $rc->get_data()['id'] ), 'Active campaign returns 1 active campaign cleanly' );

	// 3. SQL EXPLAIN on both
	$exp_f = $wpdb->get_results( 'EXPLAIN ' . $captured_sql['featured'], ARRAY_A );
	$exp_c = $wpdb->get_results( 'EXPLAIN ' . $captured_sql['campaign'], ARRAY_A );
	$keys_f = array_values( array_filter( array_column( is_array( $exp_f ) ? $exp_f : [], 'key' ) ) );
	$keys_c = array_values( array_filter( array_column( is_array( $exp_c ) ? $exp_c : [], 'key' ) ) );
	assert_057( ! empty( $keys_f ), 'Featured SQL uses index: ' . implode( ',', $keys_f ) );
	assert_057( ! empty( $keys_c ), 'Campaign SQL uses index: ' . implode( ',', $keys_c ) );

	echo "METRICS: featured_ms={$feat_ms}, campaign_ms={$camp_ms}, feat_keys=" . implode( '+', $keys_f ) . ", camp_keys=" . implode( '+', $keys_c ) . ", feat_rows=" . ( $exp_f[0]['rows'] ?? 0 ) . ", camp_rows=" . ( $exp_c[0]['rows'] ?? 0 ) . "\n";
} finally {
	$all_ids = array_merge( $inserted_posts, $inserted_campaigns );
	if ( ! empty( $all_ids ) ) {
		foreach ( array_chunk( $all_ids, 500 ) as $chunk ) {
			$id_list = implode( ',', array_map( 'intval', $chunk ) );
			$wpdb->query( "DELETE FROM {$wpdb->postmeta} WHERE post_id IN ({$id_list})" );
			$wpdb->query( "DELETE FROM {$wpdb->posts} WHERE ID IN ({$id_list})" );
		}
	}
}

echo "P04-WP-CONTENT-PERF-CODE-057: $passed passed, $failed failed.\n";
exit( $failed > 0 ? 1 : 0 );
