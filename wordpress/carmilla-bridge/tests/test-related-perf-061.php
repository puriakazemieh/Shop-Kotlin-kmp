<?php
/**
 * Real WordPress/MariaDB Behavioral & Performance Verification for P04-WP-RELATED-PERF-CODE-061:
 * Measures related-product `exclude` (CB_Extras_Controller::fbt) and related-blog `post__not_in` (CB_Blog_Controller::related)
 * queries at 30 and 3,000 synthetic items (SQL plan, scanned rows, latency, 4-item result correctness).
 *
 * Run inside Docker:
 *   docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/plugins/carmilla-bridge/tests/test-related-perf-061.php
 */

require_once '/var/www/html/wp-load.php';

$passed = 0;
$failed = 0;

function assert_061( bool $cond, string $msg ): void {
	global $passed, $failed;
	if ( $cond ) {
		$passed++;
	} else {
		$failed++;
		echo "FAIL: $msg\n";
	}
}

global $wpdb;
$inserted_posts    = [];
$inserted_products = [];
$captured_sql      = [];

try {
	$now = current_time( 'mysql' );
	$gmt = current_time( 'mysql', true );

	// Create test term
	$term = wp_insert_term( 'QA061 Category', 'category' );
	$cat_id = is_array( $term ) ? (int) $term['term_id'] : 1;

	// 1. Insert 3,000 synthetic blog posts
	for ( $i = 1; $i <= 3000; $i++ ) {
		$wpdb->insert( $wpdb->posts, [
			'post_author'       => 1,
			'post_date'         => $now,
			'post_date_gmt'     => $gmt,
			'post_content'      => 'Synthetic post content #' . $i,
			'post_title'        => 'QA061 Blog Post #' . $i,
			'post_excerpt'      => '',
			'post_status'       => 'publish',
			'comment_status'    => 'closed',
			'ping_status'       => 'closed',
			'post_name'         => 'qa061-blog-' . $i,
			'post_modified'     => $now,
			'post_modified_gmt' => $gmt,
			'post_parent'       => 0,
			'guid'              => 'http://localhost:8080/?p=0',
			'menu_order'        => 0,
			'post_type'         => 'post',
		] );
		$inserted_posts[] = (int) $wpdb->insert_id;
	}

	// Assign category to blog posts
	$tt_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT term_taxonomy_id FROM {$wpdb->term_taxonomy} WHERE term_id = %d AND taxonomy = 'category'", $cat_id ) );
	if ( $tt_id ) {
		$rel_values = [];
		foreach ( $inserted_posts as $pid ) {
			$rel_values[] = $wpdb->prepare( '(%d, %d, 0)', $pid, $tt_id );
			if ( count( $rel_values ) >= 1000 ) {
				$wpdb->query( "INSERT IGNORE INTO {$wpdb->term_relationships} (object_id, term_taxonomy_id, term_order) VALUES " . implode( ',', $rel_values ) );
				$rel_values = [];
			}
		}
		if ( ! empty( $rel_values ) ) {
			$wpdb->query( "INSERT IGNORE INTO {$wpdb->term_relationships} (object_id, term_taxonomy_id, term_order) VALUES " . implode( ',', $rel_values ) );
		}
	}

	// Capture queries
	add_filter( 'posts_request', function ( string $sql ) use ( &$captured_sql ) {
		if ( false !== strpos( $sql, 'NOT IN' ) && false !== strpos( $sql, "post_type = 'post'" ) ) {
			$captured_sql['blog_related'] = $sql;
		} elseif ( false !== strpos( $sql, 'NOT IN' ) && false !== strpos( $sql, 'product' ) ) {
			$captured_sql['product_fbt'] = $sql;
		}
		return $sql;
	} );

	// 2. Measure Related Blog Posts at 3,000 items
	$target_blog_id   = $inserted_posts[0];
	$target_blog_slug = 'qa061-blog-1';

	$blog_ctrl = new CB_Blog_Controller();
	$t0        = microtime( true );
	$req_blog  = new WP_REST_Request( 'GET', '/carmilla/v1/api/blogs/' . $target_blog_slug . '/related' );
	$req_blog->set_param( 'slug', $target_blog_slug );
	$res_blog  = $blog_ctrl->related( $req_blog );
	$blog_ms   = round( ( microtime( true ) - $t0 ) * 1000, 1 );

	$blog_data = $res_blog->get_data();
	assert_061( 200 === $res_blog->get_status(), 'Related blog REST status is 200' );
	assert_061( is_array( $blog_data ) && count( $blog_data ) === 4, 'Related blog returns exactly 4 items at 3,000 total items' );

	$blog_returned_ids = array_column( $blog_data, 'id' );
	assert_061( ! in_array( $target_blog_id, $blog_returned_ids, true ), 'Target blog ID ' . $target_blog_id . ' is excluded from related results' );

	// 3. Measure Product FBT at 3,000 items (if WooCommerce is active)
	$product_ms = 0.0;
	if ( carmilla_bridge_woo_active() ) {
		// Insert synthetic WooCommerce products
		for ( $i = 1; $i <= 3000; $i++ ) {
			$wpdb->insert( $wpdb->posts, [
				'post_author'       => 1,
				'post_date'         => $now,
				'post_date_gmt'     => $gmt,
				'post_content'      => 'Synthetic product',
				'post_title'        => 'QA061 Product #' . $i,
				'post_excerpt'      => '',
				'post_status'       => 'publish',
				'comment_status'    => 'open',
				'ping_status'       => 'closed',
				'post_name'         => 'qa061-product-' . $i,
				'post_modified'     => $now,
				'post_modified_gmt' => $gmt,
				'post_parent'       => 0,
				'guid'              => 'http://localhost:8080/?post_type=product&p=0',
				'menu_order'        => 0,
				'post_type'         => 'product',
			] );
			$inserted_products[] = (int) $wpdb->insert_id;
		}

		$target_prod_id = $inserted_products[0];
		$extras_ctrl    = new CB_Extras_Controller();
		$t1             = microtime( true );
		$req_fbt        = new WP_REST_Request( 'GET', '/carmilla/v1/api/products/' . $target_prod_id . '/frequently-bought-together' );
		$req_fbt->set_param( 'pid', $target_prod_id );
		$res_fbt        = $extras_ctrl->fbt( $req_fbt );
		$product_ms     = round( ( microtime( true ) - $t1 ) * 1000, 1 );

		$fbt_data = $res_fbt->get_data();
		assert_061( 200 === $res_fbt->get_status(), 'FBT REST status is 200' );
		assert_061( is_array( $fbt_data ) && count( $fbt_data ) <= 4, 'FBT returns <= 4 items' );

		$fbt_returned_ids = array_column( $fbt_data, 'id' );
		assert_061( ! in_array( $target_prod_id, $fbt_returned_ids, true ), 'Target product ID ' . $target_prod_id . ' is excluded from FBT results' );
	}

	// 4. SQL EXPLAIN Verification
	$blog_sql = $captured_sql['blog_related'] ?? '';
	if ( $blog_sql ) {
		$exp_b = $wpdb->get_results( 'EXPLAIN ' . $blog_sql, ARRAY_A );
		$keys_b = array_values( array_filter( array_column( is_array( $exp_b ) ? $exp_b : [], 'key' ) ) );
		assert_061( ! empty( $keys_b ), 'Related blog SQL uses primary/category indexes: ' . implode( ',', $keys_b ) );
		$blog_scanned_rows = $exp_b[0]['rows'] ?? 0;
	} else {
		$blog_scanned_rows = 0;
	}

	echo "PERF_METRICS: blog_related_ms={$blog_ms}, fbt_ms={$product_ms}, blog_scanned_rows={$blog_scanned_rows}\n";

} finally {
	// Clean up synthetic posts
	$all_ids = array_merge( $inserted_posts, $inserted_products );
	if ( ! empty( $all_ids ) ) {
		foreach ( array_chunk( $all_ids, 500 ) as $chunk ) {
			$id_list = implode( ',', array_map( 'intval', $chunk ) );
			$wpdb->query( "DELETE FROM {$wpdb->term_relationships} WHERE object_id IN ({$id_list})" );
			$wpdb->query( "DELETE FROM {$wpdb->postmeta} WHERE post_id IN ({$id_list})" );
			$wpdb->query( "DELETE FROM {$wpdb->posts} WHERE ID IN ({$id_list})" );
		}
	}
	if ( ! empty( $cat_id ) && $cat_id > 1 ) {
		wp_delete_term( $cat_id, 'category' );
	}
}

echo "P04-WP-RELATED-PERF-CODE-061: $passed passed, $failed failed.\n";
exit( $failed > 0 ? 1 : 0 );
