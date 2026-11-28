<?php
/**
 * Carmilla Theme override for shared cart summary (`carmilla/cart-summary.php`).
 * Aligned with StorefrontDesignContract v1 (RTL, states, price parity).
 *
 * @package Carmilla
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Carmilla\Core\Storefront\StorefrontDesignContract;

$cart      = isset( $carmilla_cart_data ) && is_array( $carmilla_cart_data ) ? $carmilla_cart_data : array();
$total_qty = (int) ( $cart['totalQty'] ?? 0 );
$state     = class_exists( StorefrontDesignContract::class )
	? StorefrontDesignContract::resolve_state( $cart, $total_qty > 0 )
	: ( $total_qty > 0 ? 'ready' : 'empty' );
$total_raw = isset( $cart['total'] ) ? (float) $cart['total'] : 0;
$total_fmt = function_exists( 'carmilla_price' ) ? carmilla_price( $total_raw ) : (string) $total_raw;
?>
<section class="card carmilla-theme-cart" dir="rtl" data-carmilla-surface="cart" data-storefront-contract="1" data-state="<?php echo esc_attr( $state ); ?>" data-cart-total="<?php echo esc_attr( (string) ( $cart['total'] ?? 0 ) ); ?>">
	<h2 class="t-headline"><?php esc_html_e( 'سبد خرید', 'carmilla' ); ?></h2>
	<?php if ( 'feature-off' === $state ) : ?>
		<div class="carmilla-state carmilla-state--feature-off t-body"><?php esc_html_e( 'سبد خرید غیرفعال است.', 'carmilla' ); ?></div>
	<?php elseif ( 'loading' === $state ) : ?>
		<div class="carmilla-state carmilla-state--loading t-body" aria-busy="true"><?php esc_html_e( 'در حال به‌روزرسانی سبد خرید...', 'carmilla' ); ?></div>
	<?php elseif ( 'error' === $state ) : ?>
		<div class="carmilla-state carmilla-state--error t-body" role="alert"><?php echo esc_html( (string) ( $cart['error'] ?? __( 'خطا در اتصال به سبد خرید.', 'carmilla' ) ) ); ?></div>
	<?php elseif ( 'empty' === $state ) : ?>
		<div class="carmilla-state carmilla-state--empty t-body"><?php esc_html_e( 'سبد خرید شما خالی است.', 'carmilla' ); ?></div>
	<?php else : ?>
		<p class="t-body"><?php echo esc_html( sprintf( 'تعداد اقلام: %d | جمع کل: %s', $total_qty, $total_fmt ) ); ?></p>
	<?php endif; ?>
</section>
