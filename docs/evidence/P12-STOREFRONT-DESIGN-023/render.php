<?php
if ( PHP_SAPI !== 'cli' || getenv( 'CARMILLA_009B_DISPOSABLE' ) !== 'yes' ) {
	exit( 1 );
}
require '/var/www/html/wp-load.php';
if ( get_template() !== 'carmilla-theme' || in_array( 'carmilla-bridge/carmilla-bridge.php', get_option( 'active_plugins' ), true ) ) {
	exit( 2 );
}
$views = [];
$css = '';
foreach ( [ 'tokens', 'base', 'components', 'woocommerce' ] as $file ) {
	$css .= file_get_contents( get_template_directory() . "/assets/css/$file.css" );
}
foreach ( [ 'ready', 'empty', 'feature-off', 'loading', 'error' ] as $mode ) {
	foreach ( [ 'catalog-list', 'catalog-product', 'cart-summary' ] as $surface ) {
		$base = [ 'state' => $mode ];
		$carmilla_product_data = $base;
		$carmilla_catalog_data = $base + [ 'content' => [] ];
		$carmilla_cart_data = $base + [ 'totalQty' => 0, 'total' => 0 ];
		if ( 'ready' === $mode ) {
			$carmilla_product_data += [ 'id' => 101, 'title' => 'سرم مراقبتی کارمیلا', 'price' => 450000, 'stockStatus' => 'instock' ];
			$carmilla_catalog_data['content'][] = $carmilla_product_data;
			$carmilla_cart_data = [ 'totalQty' => 1, 'total' => 450000 ];
		}
		ob_start();
		include get_template_directory() . "/carmilla/$surface.php";
		$views[ $mode ][ $surface ] = ob_get_clean();
	}
}
echo wp_json_encode( compact( 'css', 'views' ) );
