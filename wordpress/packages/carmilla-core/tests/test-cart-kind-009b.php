<?php
// Only in a fresh, disposable WP + WooCommerce container. Mount the package at /core.
use Carmilla\Core\Commerce\CartOrderService;

if ( 'cli' !== PHP_SAPI || 'yes' !== getenv( 'CARMILLA_009B_DISPOSABLE' ) ) {
	exit( 1 );
}
require '/var/www/html/wp-load.php';
require_once dirname( __DIR__ ) . '/inc/Adapter/WooCommerceAdapter.php';
require_once dirname( __DIR__ ) . '/inc/Payment/PaymentPolicyRouter.php';
require_once dirname( __DIR__ ) . '/inc/Commerce/CartOrderService.php';

$user = wp_create_user( 'qa_' . wp_generate_password( 10, false ), wp_generate_password() );
if ( is_wp_error( $user ) ) {
	exit( 1 );
}
$lines = [];
foreach ( [ 'physical', 'virtual', 'download', 'live', 'unknown', 'parent', 'recorded', 'eligible' ] as $case ) {
	$product = new WC_Product_Simple();
	if ( 'parent' === $case ) {
		$parent = new WC_Product_Variable();
		$parent->set_name( 'QA parent' );
		$parent->update_meta_data( '_carmilla_item_kind', 'course' );
		$product = new WC_Product_Variation();
		$product->set_parent_id( $parent->save() );
	}
	$product->set_name( 'QA ' . $case );
	$product->set_regular_price( '100' );
	$product->set_virtual( 'virtual' === $case );
	$product->set_downloadable( in_array( $case, [ 'download', 'recorded' ], true ) );
	if ( in_array( $case, [ 'live', 'unknown' ], true ) ) {
		$product->update_meta_data( '_carmilla_item_kind', $case );
	}
	if ( in_array( $case, [ 'eligible', 'recorded' ], true ) ) {
		$product->update_meta_data( '_carmilla_item_kind', 'live' );
		$product->update_meta_data( '_carmilla_live_1to1_no_replay', 'yes' );
	}
	$lines[] = [ 'id' => count( $lines ) + 1, 'variantId' => $product->save(), 'qty' => 2, 'itemKind' => 'physical' ];
}
CartOrderService::save_cart_lines( $user, $lines );
$cart = CartOrderService::get_cart( $user );
$expected = [ 'physical', 'digital', 'digital', 'live', 'unknown', 'digital', 'digital', 'live_1to1_no_replay' ];
if ( $expected !== array_column( $cart['items'], 'itemKind' ) || 1600.0 !== $cart['total'] || 16 !== $cart['totalQty'] ) {
	fwrite( STDERR, "Cart classification or price mismatch\n" );
	exit( 1 );
}
update_option( 'qa_cart_009b', $user );
echo "8 classifications, quantity and total passed\n";
