<?php
/**
 * Carmilla Theme override for shared catalog list (`carmilla/catalog-list.php`).
 * Aligned with StorefrontDesignContract v1 (RTL, breakpoints 600/840, states).
 *
 * @package Carmilla
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Carmilla\Core\Storefront\StorefrontDesignContract;

$data  = isset( $carmilla_catalog_data ) && is_array( $carmilla_catalog_data ) ? $carmilla_catalog_data : array();
$items = isset( $data['content'] ) && is_array( $data['content'] ) ? $data['content'] : array();
$state = class_exists( StorefrontDesignContract::class )
	? StorefrontDesignContract::resolve_state( $data, ! empty( $items ) )
	: ( ! empty( $items ) ? 'ready' : 'empty' );
?>
<section class="card carmilla-theme-catalog" dir="rtl" data-carmilla-surface="catalog" data-storefront-contract="1" data-state="<?php echo esc_attr( $state ); ?>">
	<h2 class="t-headline"><?php esc_html_e( 'فروشگاه', 'carmilla' ); ?></h2>
	<?php if ( 'feature-off' === $state ) : ?>
		<div class="carmilla-state carmilla-state--feature-off t-body"><?php esc_html_e( 'بخش فروشگاه در حال حاضر غیرفعال است.', 'carmilla' ); ?></div>
	<?php elseif ( 'loading' === $state ) : ?>
		<div class="carmilla-state carmilla-state--loading t-body" aria-busy="true"><?php esc_html_e( 'در حال بارگذاری محصولات...', 'carmilla' ); ?></div>
	<?php elseif ( 'error' === $state ) : ?>
		<div class="carmilla-state carmilla-state--error t-body" role="alert"><?php echo esc_html( (string) ( $data['error'] ?? __( 'خطا در دریافت اطلاعات فروشگاه. لطفاً دوباره تلاش کنید.', 'carmilla' ) ) ); ?></div>
	<?php elseif ( 'empty' === $state ) : ?>
		<div class="carmilla-state carmilla-state--empty t-body"><?php esc_html_e( 'محصولی برای نمایش یافت نشد.', 'carmilla' ); ?></div>
	<?php else : ?>
		<ul class="carmilla-catalog-list">
			<?php foreach ( $items as $item ) : ?>
				<?php
				$stock = class_exists( StorefrontDesignContract::class )
					? StorefrontDesignContract::normalize_stock( is_array( $item ) ? $item : array() )
					: array( 'code' => 'IN_STOCK', 'label' => 'موجود', 'purchasable' => true );
				$price_raw = isset( $item['price'] ) ? (float) $item['price'] : 0;
				$price_fmt = function_exists( 'carmilla_price' ) ? carmilla_price( $price_raw ) : (string) $price_raw;
				?>
				<li class="carmilla-catalog-card" data-product-id="<?php echo esc_attr( (string) ( $item['id'] ?? 0 ) ); ?>" data-stock-status="<?php echo esc_attr( $stock['code'] ); ?>">
					<strong class="t-title"><?php echo esc_html( (string) ( $item['title'] ?? '' ) ); ?></strong>
					<span class="carmilla-price t-body"><?php echo esc_html( $price_fmt ); ?></span>
					<span class="carmilla-stock-badge t-caption"><?php echo esc_html( $stock['label'] ); ?></span>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
</section>
