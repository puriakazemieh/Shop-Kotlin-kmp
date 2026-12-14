<?php
namespace Carmilla\Core\Payment;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( class_exists( '\Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType' ) && ! class_exists( __NAMESPACE__ . '\CarmillaWooBlocksSupport', false ) ) {

/**
 * Capability-Driven WooCommerce Cart & Checkout Blocks Payment Method Support.
 *
 * Exposes safe UI capabilities and disabled state metadata to Checkout Blocks
 * while omitting all merchant secrets and private keys.
 *
 * Part of Task P05-PAYMENT-CODE-004 (ADR-039 §4 & §5).
 */
final class CarmillaWooBlocksSupport extends \Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType {

    private string $default_title;

    public function __construct( string $provider_id, string $default_title = '' ) {
        $this->name          = $provider_id;
        $this->default_title = $default_title;
    }

    public function initialize(): void {
        $settings       = function_exists( 'get_option' ) ? get_option( 'woocommerce_' . $this->name . '_settings', [] ) : [];
        $this->settings = is_array( $settings ) ? $settings : [];
    }

    public function is_active(): bool {
        if ( isset( $this->settings['enabled'] ) && 'yes' !== $this->settings['enabled'] ) {
            return false;
        }
        return ProviderCapabilityRegistry::is_method_available( $this->name );
    }

    /**
     * Strict secret-free payload safe for browser / Checkout Blocks hydration.
     *
     * @return array<string, mixed>
     */
    public function get_payment_method_data(): array {
        $view   = ProviderCapabilityRegistry::get_checkout_methods_view();
        $method = $view[ $this->name ] ?? [
            'title'          => $this->default_title ?: $this->name,
            'available'      => false,
            'disabledReason' => 'روش پرداخت پشتیبانی نمی‌شود.',
            'supports'       => [],
            'gateStatus'     => 'DISABLED',
        ];

        $features = [ 'products' ];
        if ( ! empty( $method['supports']['refund'] ) ) {
            $features[] = 'refunds';
        }

        return [
            'id'             => $this->name,
            'title'          => (string) ( $this->settings['title'] ?? $method['title'] ),
            'description'    => (string) ( $this->settings['description'] ?? '' ),
            'available'      => ! empty( $method['available'] ) && $this->is_active(),
            'gateStatus'     => (string) ( $method['gateStatus'] ?? 'DISABLED' ),
            'disabledReason' => $method['disabledReason'] ?? null,
            'supports'       => $features,
        ];
    }
}

}
