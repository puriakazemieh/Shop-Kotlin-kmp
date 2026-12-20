<?php
/**
 * Focused verification for P07-SEED-DATA-011 (shop-fa-v1):
 * - valid JSON parseable by PHP (no UTF-8 BOM)
 * - >= 4 categories, >= 12 products covering simple/variable/physical/digital/out-of-stock
 * - valid sale_price < regular_price
 * - >= 1 coupon
 * - feature dependency "woo" gating verified with Carmilla_Importer dry-run
 */

$wp_load = '/var/www/html/wp-load.php';
if ( ! file_exists( $wp_load ) ) {
	fwrite( STDERR, "wp-load.php not found\n" );
	exit( 1 );
}
require_once $wp_load;

$manifest_path = '/tmp/shop-fa-v1.json';
if ( ! file_exists( $manifest_path ) ) {
	$manifest_path = '/var/www/html/wp-content/plugins/carmilla-bridge/seeds/shop-fa-v1.json';
}

$passed = 0;
$failed = 0;

function seed011_assert( bool $cond, string $label ): void {
	global $passed, $failed;
	if ( $cond ) {
		echo "PASS: {$label}\n";
		$passed++;
	} else {
		echo "FAIL: {$label}\n";
		$failed++;
	}
}

$raw = file_get_contents( $manifest_path );
$json = json_decode( (string) $raw, true );

seed011_assert( is_array( $json ) && ( $json['pack_id'] ?? '' ) === 'shop-fa-v1', 'Valid JSON with pack_id=shop-fa-v1 (no UTF-8 BOM)' );

$cats = [];
$prods = [];
$coupons = [];
$all_deps_woo = true;
$has_simple = false;
$has_variable = false;
$has_physical = false;
$has_digital = false;
$has_oos = false;
$sale_valid = true;

foreach ( ( $json['chunks'] ?? [] ) as $chunk ) {
	if ( ! in_array( 'woo', (array) ( $chunk['dependencies'] ?? [] ), true ) ) {
		$all_deps_woo = false;
	}
	$schema = $chunk['schema'] ?? '';
	$data = $chunk['data'] ?? [];
	if ( $schema === 'wc_categories' ) {
		$cats = $data;
	} elseif ( $schema === 'wc_products' ) {
		$prods = $data;
		foreach ( $data as $p ) {
			$type = $p['type'] ?? '';
			$virtual = $type === 'digital' || ! empty( $p['virtual'] ) || ! empty( $p['downloadable'] );
			$stock = $p['stock_status'] ?? ( $p['status'] ?? 'instock' );
			if ( $type === 'simple' ) {
				$has_simple = true;
			}
			if ( $type === 'variable' ) {
				$has_variable = true;
			}
			if ( $virtual ) {
				$has_digital = true;
			} else {
				$has_physical = true;
			}
			if ( $stock === 'outofstock' || $stock === 'out-of-stock' || ( isset( $p['stock'] ) && $p['stock'] === 0 ) ) {
				$has_oos = true;
			}
			$regular = $p['regular_price'] ?? ( $p['price'] ?? null );
			if ( isset( $p['sale_price'] ) && null !== $regular ) {
				if ( (float) $p['sale_price'] >= (float) $regular || (float) $p['sale_price'] < 0 ) {
					$sale_valid = false;
				}
			}
		}
	} elseif ( $schema === 'wc_coupons' ) {
		$coupons = $data;
	}
}

seed011_assert( count( $cats ) >= 4, 'At least 4 categories present (' . count( $cats ) . ')' );
seed011_assert( count( $prods ) >= 12, 'At least 12 products present (' . count( $prods ) . ')' );
seed011_assert( count( $coupons ) >= 1, 'At least 1 coupon present (' . count( $coupons ) . ')' );
seed011_assert( $all_deps_woo && count( $json['chunks'] ?? [] ) === 3, 'All 3 chunks declare woo dependency' );
seed011_assert( $has_simple && $has_variable && $has_physical && $has_digital && $has_oos, 'Products cover simple, variable, physical, digital, and out-of-stock' );
seed011_assert( $sale_valid, 'All sale_price values are valid (< regular_price)' );

$orig_state = get_option( 'carmilla_import_state', null );
$orig_cursor = get_option( 'carmilla_import_cursor', null );
$enable_woo = static function ( $features ) {
	$features[] = 'woo';
	return $features;
};
try {
	delete_option( 'carmilla_import_state' );
	delete_option( 'carmilla_import_cursor' );
	$imp = new \Carmilla\Core\Import\Carmilla_Importer( $manifest_path );
	$dry_off = $imp->process_import( true );
	seed011_assert(
		is_array( $dry_off ) && $dry_off['create'] === 0 && $dry_off['skip'] === 3,
		'With woo inactive, dry-run skips all 3 chunks (0/0/3/0)'
	);

	add_filter( 'carmilla_active_features', $enable_woo );
	$dry_on = $imp->process_import( true );
	seed011_assert(
		is_array( $dry_on ) && $dry_on['create'] === 3 && $dry_on['skip'] === 0 && $dry_on['conflict'] === 0,
		'With woo active, dry-run previews create=3, skip=0, conflict=0'
	);
} finally {
	remove_filter( 'carmilla_active_features', $enable_woo );
	if ( null === $orig_state ) {
		delete_option( 'carmilla_import_state' );
	} else {
		update_option( 'carmilla_import_state', $orig_state );
	}
	if ( null === $orig_cursor ) {
		delete_option( 'carmilla_import_cursor' );
	} else {
		update_option( 'carmilla_import_cursor', $orig_cursor );
	}
}

echo "\nSUMMARY: {$passed} passed, {$failed} failed\n";
exit( $failed > 0 ? 1 : 0 );
