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

    /**
     * Registers lightweight Checkout Blocks script binding strictly from safe method metadata.
     *
     * @return string[]
     */
    public function get_payment_method_script_handles(): array {
        $handle = 'carmilla-woo-blocks-payments';
        if ( function_exists( 'wp_register_script' ) && ! wp_script_is( $handle, 'registered' ) ) {
            wp_register_script(
                $handle,
                false,
                [ 'wc-blocks-registry', 'wc-settings', 'wp-element', 'wp-html-entities' ],
                defined( '\Carmilla_Kernel::VERSION' ) ? \Carmilla_Kernel::VERSION : '1.0.0',
                true
            );
            $inline = <<<'JS'
(function(){
    if (!window.wc || !window.wc.wcBlocksRegistry || !window.wc.wcSettings || !window.wp || !window.wp.element) return;
    var el = window.wp.element.createElement;
    var decode = window.wp.htmlEntities && window.wp.htmlEntities.decodeEntities ? window.wp.htmlEntities.decodeEntities : function(s){return s||'';};
    ['zarinpal','digipay','snapppay','direct_psp'].forEach(function(id){
        var data = window.wc.wcSettings.getSetting(id + '_data', null);
        if (!data || !data.available) return;
        var label = decode(data.title || id);
        var desc = decode(data.description || '');
        window.wc.wcBlocksRegistry.registerPaymentMethod({
            name: id,
            label: el('span', null, label),
            content: el('div', null, desc || label),
            edit: el('div', null, desc || label),
            canMakePayment: function(){ return !!data.available; },
            ariaLabel: label,
            supports: { features: Array.isArray(data.supports) ? data.supports : ['products'] }
        });
    });
})();
JS;
            wp_add_inline_script( $handle, $inline );
        }
        return [ $handle ];
    }
}

}
