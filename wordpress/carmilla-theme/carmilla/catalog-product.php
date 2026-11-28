<?php
/**
 * Carmilla Theme override for shared product detail (`carmilla/catalog-product.php`).
 * Aligned with StorefrontDesignContract v1 (RTL, states, stock & price parity).
 *
 * @package Carmilla
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Carmilla\Core\Storefront\StorefrontDesignContract;

$product = isset( $carmilla_product_data ) && is_array( $carmilla_product_data ) ? $carmilla_product_data : array();
$state   = class_exists( StorefrontDesignContract::class )
	? StorefrontDesignContract::resolve_state( $product, ! empty( $product['id'] ) || ! empty( $product['title'] ) )
	: ( ! empty( $product['title'] ) ? 'ready' : 'empty' );
$stock   = class_exists( StorefrontDesignContract::class )
	? StorefrontDesignContract::normalize_stock( $product )
	: array( 'code' => 'IN_STOCK', 'label' => 'موجود', 'purchasable' => true );
$price_raw = isset( $product['price'] ) ? (float) $product['price'] : 0;
$price_fmt = function_exists( 'carmilla_price' ) ? carmilla_price( $price_raw ) : (string) $price_raw;
?>
<article class="card carmilla-theme-product" dir="rtl" data-carmilla-surface="product" data-storefront-contract="1" data-state="<?php echo esc_attr( $state ); ?>" data-product-id="<?php echo esc_attr( (string) ( $product['id'] ?? 0 ) ); ?>" data-stock-status="<?php echo esc_attr( $stock['code'] ); ?>">
	<?php if ( 'feature-off' === $state ) : ?>
		<div class="carmilla-state carmilla-state--feature-off t-body"><?php esc_html_e( 'نمایش محصول غیرفعال است.', 'carmilla' ); ?></div>
	<?php elseif ( 'loading' === $state ) : ?>
		<div class="carmilla-state carmilla-state--loading t-body" aria-busy="true"><?php esc_html_e( 'در حال بارگذاری جزئیات محصول...', 'carmilla' ); ?></div>
	<?php elseif ( 'error' === $state ) : ?>
		<div class="carmilla-state carmilla-state--error t-body" role="alert"><?php echo esc_html( (string) ( $product['error'] ?? __( 'خطا در بارگذاری محصول.', 'carmilla' ) ) ); ?></div>
	<?php elseif ( 'empty' === $state ) : ?>
		<div class="carmilla-state carmilla-state--empty t-body"><?php esc_html_e( 'محصول یافت نشد.', 'carmilla' ); ?></div>
	<?php else : ?>
		<h2 class="t-headline"><?php echo esc_html( (string) ( $product['title'] ?? '' ) ); ?></h2>
		<div class="carmilla-product-meta">
			<span class="carmilla-price t-title"><?php echo esc_html( $price_fmt ); ?></span>
			<span class="carmilla-stock-badge t-caption"><?php echo esc_html( $stock['label'] ); ?></span>
		</div>
		<div class="entry-content t-body"><?php echo wp_kses_post( (string) ( $product['description'] ?? '' ) ); ?></div>
	<?php endif; ?>
</article>
