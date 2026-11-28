<?php
/**
 * Real WordPress Behavioral & Golden Snapshot Verification for P04-STOREFRONT-CODE-049:
 * Storefront Design Contract Parity in Standalone Theme Mode (Bridge deactivated).
 *
 * Run inside Docker:
 *   docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/themes/carmilla-theme/tests/test-storefront-contract-049.php
 */

require_once '/var/www/html/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';

use Carmilla\Core\Storefront\StorefrontDesignContract;

$passed = 0;
$failed = 0;

function assert_049( bool $cond, string $msg ): void {
	global $passed, $failed;
	if ( $cond ) {
		$passed++;
	} else {
		$failed++;
		echo "FAIL: $msg\n";
	}
}

$orig_plugins = get_option( 'active_plugins', [] );

try {
	// Enforce Theme-only (Bridge deactivated)
	deactivate_plugins( 'carmilla-bridge/carmilla-bridge.php', true );

	// 1. Contract version, RTL, breakpoints (600/840/1200), spacing, native exceptions
	$contract = StorefrontDesignContract::get_contract();
	assert_049( 1 === $contract['contractVersion'], 'Contract version is 1' );
	assert_049( 'rtl' === $contract['direction'] && 'Vazirmatn' === $contract['tokens']['typography']['family'], 'Contract specifies RTL + Vazirmatn' );
	assert_049( 600 === $contract['tokens']['breakpoints']['mediumMinPx'] && 840 === $contract['tokens']['breakpoints']['expandedMinPx'], 'Breakpoints align with WindowSize.kt (600 / 840)' );
	assert_049( ! empty( $contract['nativeExceptions']['biometricAuth'] ) && ! empty( $contract['nativeExceptions']['pushChannel'] ), 'Native exceptions explicitly documented' );

	// 2. CSS token & responsive breakpoint parity in tokens.css
	$tokens_css = (string) file_get_contents( get_template_directory() . '/assets/css/tokens.css' );
	assert_049( false !== strpos( $tokens_css, '--bp-medium:   600px;' ) && false !== strpos( $tokens_css, '--bp-expanded: 840px;' ), 'tokens.css defines mobile/desktop RTL breakpoints 600px and 840px' );

	// 3. Synthetic Woo catalog / detail / cart ready state + price/stock parity
	$carmilla_catalog_data = [
		'content' => [
			[ 'id' => 101, 'title' => 'سرم مراقبتی کارمیلا', 'price' => 450000, 'stockStatus' => 'instock' ],
			[ 'id' => 102, 'title' => 'کرم مرطوب‌کننده', 'price' => 280000, 'stockStatus' => 'outofstock' ],
		],
	];
	ob_start();
	include get_template_directory() . '/carmilla/catalog-list.php';
	$catalog_html = (string) ob_get_clean();
	assert_049( false !== strpos( $catalog_html, 'data-state="ready"' ) && false !== strpos( $catalog_html, 'dir="rtl"' ), 'Catalog ready state renders RTL contract' );
	assert_049( false !== strpos( $catalog_html, 'data-stock-status="IN_STOCK"' ) && false !== strpos( $catalog_html, 'موجود' ), 'Catalog IN_STOCK parity matches Kotlin/PWA' );
	assert_049( false !== strpos( $catalog_html, 'data-stock-status="OUT_OF_STOCK"' ) && false !== strpos( $catalog_html, 'ناموجود' ), 'Catalog OUT_OF_STOCK parity matches Kotlin/PWA' );

	$carmilla_product_data = [
		'id'          => 101,
		'title'       => 'سرم مراقبتی کارمیلا',
		'price'       => 450000,
		'stockStatus' => 'instock',
		'description' => '<p>توضیحات محصول آزمایشی</p>',
	];
	ob_start();
	include get_template_directory() . '/carmilla/catalog-product.php';
	$product_html = (string) ob_get_clean();
	assert_049( false !== strpos( $product_html, 'data-carmilla-surface="product"' ) && false !== strpos( $product_html, 'data-state="ready"' ), 'Product detail renders ready state' );

	$carmilla_cart_data = [ 'totalQty' => 2, 'total' => 730000 ];
	ob_start();
	include get_template_directory() . '/carmilla/cart-summary.php';
	$cart_html = (string) ob_get_clean();
	assert_049( false !== strpos( $cart_html, 'data-carmilla-surface="cart"' ) && false !== strpos( $cart_html, 'data-state="ready"' ), 'Cart summary renders ready state' );

	// 4. Golden state matrix: loading, empty, error, feature-off on all surfaces
	foreach ( [ 'loading', 'empty', 'error', 'feature-off' ] as $st ) {
		$carmilla_catalog_data = [ 'state' => $st, 'content' => [] ];
		ob_start();
		include get_template_directory() . '/carmilla/catalog-list.php';
		$h_cat = (string) ob_get_clean();
		assert_049( false !== strpos( $h_cat, 'data-state="' . $st . '"' ), "Catalog renders golden state: $st" );

		$carmilla_cart_data = [ 'state' => $st, 'totalQty' => 0, 'total' => 0 ];
		ob_start();
		include get_template_directory() . '/carmilla/cart-summary.php';
		$h_cart = (string) ob_get_clean();
		assert_049( false !== strpos( $h_cart, 'data-state="' . $st . '"' ), "Cart renders golden state: $st" );
	}
} finally {
	update_option( 'active_plugins', $orig_plugins );
}

echo "P04-STOREFRONT-CODE-049: $passed passed, $failed failed.\n";
exit( $failed > 0 ? 1 : 0 );
