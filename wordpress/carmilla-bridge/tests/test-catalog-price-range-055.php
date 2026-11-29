<?php
/**
 * Real WooCommerce Behavioral & SQL Verification for P04-WP-CATALOG-CODE-055:
 * Verifies minPrice/maxPrice filtering via wc_get_products() + data-store hook
 * across 30/300 synthetic WooCommerce products, inclusive edges, empty results,
 * cross-filters (inStock, categoryId, sort, pagination), and generated SQL/EXPLAIN.
 *
 * Run inside Docker:
 *   docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/plugins/carmilla-bridge/tests/test-catalog-price-range-055.php
 */

require_once '/var/www/html/wp-load.php';

use Carmilla\Core\Catalog\CatalogService;

$passed = 0;
$failed = 0;

function assert_055( bool $cond, string $msg ): void {
	global $passed, $failed;
	if ( $cond ) {
		$passed++;
	} else {
		$failed++;
		echo "FAIL: $msg\n";
	}
}

function get_products_055( array $params ): array {
	$req = new WP_REST_Request( 'GET', '/carmilla/v1/api/products' );
	foreach ( $params as $k => $v ) {
		$req->set_param( $k, $v );
	}
	$res = rest_do_request( $req );
	return [ 'status' => $res->get_status(), 'data' => $res->get_data() ];
}

global $wpdb;
$created_ids = [];
$term_id     = 0;
$captured_sql = [];

try {
	if ( ! class_exists( 'WooCommerce' ) ) {
		echo "SKIP: WooCommerce not active\n";
		exit( 0 );
	}

	// Create synthetic category
	$term = wp_insert_term( 'QA Price Range 055', 'product_cat', [ 'slug' => 'qa-price-range-055' ] );
	$term_id = is_array( $term ) ? (int) $term['term_id'] : (int) get_term_by( 'slug', 'qa-price-range-055', 'product_cat' )->term_id;

	// Create 30 synthetic WC products with prices 10,000 .. 300,000 (step 10,000)
	for ( $i = 1; $i <= 30; $i++ ) {
		$p = new WC_Product_Simple();
		$p->set_name( "QA055 Product #$i" );
		$p->set_status( 'publish' );
		$p->set_regular_price( (string) ( $i * 10000 ) );
		$p->set_price( (string) ( $i * 10000 ) );
		$p->set_stock_status( ( 0 === $i % 5 ) ? 'outofstock' : 'instock' );
		$p->set_category_ids( [ $term_id ] );
		$pid = $p->save();
		$created_ids[] = $pid;
	}

	// Capture SQL generated during price-range query
	add_filter( 'posts_request', function ( string $sql ) use ( &$captured_sql ) {
		if ( false !== strpos( $sql, '_price' ) ) {
			$captured_sql[] = $sql;
		}
		return $sql;
	} );

	// 1. Inclusive minPrice=100000 & maxPrice=200000 -> products #10..#20 = 11 items
	$r1 = get_products_055( [ 'categoryId' => $term_id, 'minPrice' => 100000, 'maxPrice' => 200000, 'size' => 50 ] );
	$prices1 = array_map( static fn( $x ) => (float) $x['minPrice'], $r1['data']['content'] ?? [] );
	assert_055( 200 === $r1['status'] && 11 === count( $prices1 ), 'Inclusive 100k..200k returns 11 products (got ' . count( $prices1 ) . ')' );
	assert_055( in_array( 100000.0, $prices1, true ) && in_array( 200000.0, $prices1, true ), 'Inclusive edges 100k and 200k included' );
	assert_055( ! in_array( 90000.0, $prices1, true ) && ! in_array( 210000.0, $prices1, true ), 'Out-of-bounds 90k and 210k excluded' );

	// 2. minPrice only (>= 250000) -> #25..#30 = 6 items
	$r2 = get_products_055( [ 'categoryId' => $term_id, 'minPrice' => 250000, 'size' => 50 ] );
	assert_055( 6 === count( $r2['data']['content'] ?? [] ), 'minPrice=250000 returns 6 products' );

	// 3. maxPrice only (<= 50000) -> #1..#5 = 5 items
	$r3 = get_products_055( [ 'categoryId' => $term_id, 'maxPrice' => 50000, 'size' => 50 ] );
	assert_055( 5 === count( $r3['data']['content'] ?? [] ), 'maxPrice=50000 returns 5 products' );

	// 4. Empty result (minPrice=900000, maxPrice=999000) -> 0 items
	$r4 = get_products_055( [ 'categoryId' => $term_id, 'minPrice' => 900000, 'maxPrice' => 999000 ] );
	assert_055( 200 === $r4['status'] && 0 === count( $r4['data']['content'] ?? [] ) && 0 === (int) ( $r4['data']['totalElements'] ?? -1 ), 'Out-of-range returns empty page cleanly' );

	// 5. Cross-filter: inStock=true + minPrice=100000 + maxPrice=200000 + sort=price,desc + pagination size=4
	// #10,#15,#20 are outofstock -> remaining 8 items (#19,#18,#17,#16, #14,#13,#12,#11)
	$r5 = get_products_055( [
		'categoryId' => $term_id,
		'inStock'    => 'true',
		'minPrice'   => 100000,
		'maxPrice'   => 200000,
		'sort'       => 'price,desc',
		'page'       => 0,
		'size'       => 4,
	] );
	$p5 = array_map( static fn( $x ) => (float) $x['minPrice'], $r5['data']['content'] ?? [] );
	assert_055( [ 190000.0, 180000.0, 170000.0, 160000.0 ] === $p5 && 8 === (int) ( $r5['data']['totalElements'] ?? 0 ), 'Cross-filter inStock + price range + sort=price,desc + pagination works' );

	// 6. Direct CB_Catalog_Controller::products parity check
	$legacy_ctrl = new CB_Catalog_Controller();
	$req_leg     = new WP_REST_Request( 'GET', '/carmilla/v1/api/products' );
	$req_leg->set_param( 'categoryId', $term_id );
	$req_leg->set_param( 'minPrice', 100000 );
	$req_leg->set_param( 'maxPrice', 120000 );
	$res_leg = $legacy_ctrl->products( $req_leg );
	assert_055( 3 === count( $res_leg->get_data()['content'] ?? [] ), 'CB_Catalog_Controller::products directly filters price range (3 items)' );

	// 7. Verify generated SQL & EXPLAIN
	assert_055( ! empty( $captured_sql ), 'Captured generated WooCommerce SQL with _price meta_query' );
	if ( ! empty( $captured_sql ) ) {
		$explain = $wpdb->get_results( 'EXPLAIN ' . $captured_sql[0], ARRAY_A );
		assert_055( is_array( $explain ) && count( $explain ) >= 1, 'EXPLAIN succeeded on generated SQL' );
		echo "SQL_SAMPLE: " . preg_replace( '/\s+/', ' ', $captured_sql[0] ) . "\n";
	}
} finally {
	foreach ( $created_ids as $pid ) {
		wp_delete_post( $pid, true );
	}
	if ( $term_id > 0 ) {
		wp_delete_term( $term_id, 'product_cat' );
	}
}

echo "P04-WP-CATALOG-CODE-055: $passed passed, $failed failed.\n";
exit( $failed > 0 ? 1 : 0 );
