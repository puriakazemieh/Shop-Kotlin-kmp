<?php
namespace Carmilla\Core\Adapter;

defined( 'ABSPATH' ) || exit;

abstract class ShopWidget extends SiteWidget {
    public static function enabled(): bool {
        return parent::enabled() && WooCommerceAdapter::is_available()
            && \Carmilla_Kernel::is_feature_active( 'commerce.core' );
    }

    protected function fields(): void {
        $this->add_control( 'product_id', [
            'type' => \Elementor\Controls_Manager::NUMBER, 'label' => 'شناسه محصول', 'min' => 1,
        ] );
    }

    protected function visible( $product ): bool {
        return $product && 'publish' === $product->get_status()
            && ! post_password_required( $product->get_id() )
            && in_array( $product->get_catalog_visibility(), [ 'visible', 'catalog' ], true )
            && $product->is_visible();
    }

    protected function card( $product, string $label ): void {
        printf( '<a href="%s">%s</a> %s', esc_url( $product->get_permalink() ),
            esc_html( $label ?: $product->get_name() ), wp_kses_post( $product->get_price_html() ) );
    }
}

final class ShopListWidget extends ShopWidget {
    const SLUG = 'shop_list';
    const TITLE = 'فهرست محصولات';

    protected function fields(): void {
        $this->add_control( 'limit', [
            'type' => \Elementor\Controls_Manager::NUMBER, 'label' => 'تعداد', 'min' => 1, 'max' => 24, 'default' => 6,
        ] );
    }

    protected function output( array $settings, string $label ): void {
        $items = WooCommerceAdapter::get_products( [
            'status' => 'publish', 'limit' => max( 1, min( 24, (int) $settings['limit'] ) ),
            'visibility' => 'catalog',
        ] );
        echo '<ul aria-label="' . esc_attr( $label ?: self::TITLE ) . '">';
        foreach ( $items as $item ) {
            if ( $this->visible( $item ) ) {
                echo '<li>';
                $this->card( $item, '' );
                echo '</li>';
            }
        }
        echo '</ul>';
    }
}

final class ShopProductWidget extends ShopWidget {
    const SLUG = 'shop_product';
    const TITLE = 'جزئیات محصول';

    protected function output( array $settings, string $label ): void {
        $product = WooCommerceAdapter::get_product( absint( $settings['product_id'] ?? 0 ) );
        if ( $this->visible( $product ) ) {
            $this->card( $product, $label );
            echo wp_kses_post( wpautop( $product->get_short_description() ) );
        }
    }
}

final class ShopCartWidget extends ShopWidget {
    const SLUG = 'shop_cart';
    const TITLE = 'افزودن به سبد خرید';

    public static function enabled(): bool {
        return parent::enabled() && \Carmilla_Kernel::is_feature_active( 'commerce.cart' );
    }

    protected function output( array $settings, string $label ): void {
        $product = WooCommerceAdapter::get_product( absint( $settings['product_id'] ?? 0 ) );
        if ( ! $this->visible( $product ) || ! $product->is_purchasable() || ! $product->is_in_stock() ) {
            return;
        }
        if ( ! $product->is_type( 'simple' ) ) {
            $this->card( $product, $label );
            return;
        }
        printf( '<form method="post" action="%s"><button type="submit" name="add-to-cart" value="%d">%s</button></form>',
            esc_url( $product->get_permalink() ), absint( $product->get_id() ), esc_html( $label ?: self::TITLE ) );
    }
}
