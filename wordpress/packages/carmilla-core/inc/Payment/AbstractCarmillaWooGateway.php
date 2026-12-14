<?php
namespace Carmilla\Core\Payment;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( class_exists( 'WC_Payment_Gateway' ) && ! class_exists( __NAMESPACE__ . '\AbstractCarmillaWooGateway', false ) ) {

/**
 * Capability-Driven WooCommerce Gateway Base (HPOS & Checkout Blocks Ready).
 *
 * Subclasses declare their provider_id and inherit:
 * - Dynamic availability checking against ProviderCapabilityRegistry (domain SKU + release gate + server secret)
 * - Dynamic Woo 'supports' flags (omitting 'refunds' unless provider capability allows automated/queued refund)
 * - Fail-closed process_payment / process_refund guards when unsupported or misconfigured
 * - Shared HPOS-compatible WC_Order handling via WooCommerceAdapter
 *
 * Part of Task P05-PAYMENT-CODE-004 (ADR-039 §3 & §4).
 */
abstract class AbstractCarmillaWooGateway extends \WC_Payment_Gateway {

    protected string $provider_id;

    public function __construct( string $provider_id, string $default_title, string $default_description = '' ) {
        $this->provider_id        = $provider_id;
        $this->id                 = $provider_id;
        $this->method_title       = $default_title;
        $this->method_description = $default_description;
        $this->has_fields         = false;
        $this->enabled            = 'yes';

        $supports = [ 'products' ];
        if ( ProviderCapabilityRegistry::supports( $this->provider_id, 'refund' ) ) {
            $supports[] = 'refunds';
        }
        $this->supports = $supports;

        $this->init_form_fields();
        $this->init_settings();

        $saved_title       = (string) $this->get_option( 'title', '' );
        $saved_description = (string) $this->get_option( 'description', '' );
        $this->title       = '' !== $saved_title ? $saved_title : $default_title;
        $this->description = '' !== $saved_description ? $saved_description : $default_description;

        if ( function_exists( 'add_action' ) ) {
            add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, [ $this, 'process_admin_options' ] );
        }
    }

    public function init_form_fields(): void {
        $this->form_fields = [
            'enabled' => [
                'title'   => 'فعال‌سازی',
                'type'    => 'checkbox',
                'label'   => 'نمایش این روش در صورت مجاز بودن قابلیت و گیت',
                'default' => 'yes',
            ],
            'title' => [
                'title'   => 'عنوان درگاه',
                'type'    => 'text',
                'default' => $this->method_title,
            ],
            'description' => [
                'title'   => 'توضیحات',
                'type'    => 'textarea',
                'default' => $this->method_description,
            ],
        ];
    }

    /**
     * Hides / disables unsupported methods cleanly across Classic & Blocks Woo checkout.
     */
    public function is_available(): bool {
        if ( 'yes' !== $this->enabled ) {
            return false;
        }
        return ProviderCapabilityRegistry::is_method_available( $this->provider_id );
    }

    /**
     * Fail-closed default payment initiation when disabled or unimplemented.
     *
     * @param int $order_id
     * @return array<string, mixed>
     */
    public function process_payment( $order_id ) {
        if ( ! $this->is_available() ) {
            if ( function_exists( 'wc_add_notice' ) ) {
                wc_add_notice( 'این روش پرداخت در حال حاضر غیرفعال یا غیرمجاز است.', 'error' );
            }
            return [ 'result' => 'failure', 'code' => 'METHOD_UNAVAILABLE' ];
        }
        if ( function_exists( 'wc_add_notice' ) ) {
            wc_add_notice( 'پیاده‌سازی اختصاصی این درگاه هنوز متصل نشده است.', 'error' );
        }
        return [ 'result' => 'failure', 'code' => 'GATEWAY_PROVIDER_NOT_WIRED' ];
    }

    /**
     * Fail-closed refund handler respecting provider refund capabilities.
     *
     * @param int        $order_id
     * @param float|null $amount
     * @param string     $reason
     * @return bool|\WP_Error
     */
    public function process_refund( $order_id, $amount = null, $reason = '' ) {
        if ( ! ProviderCapabilityRegistry::supports( $this->provider_id, 'refund' ) ) {
            return new \WP_Error( 'REFUND_UNSUPPORTED', 'بازپرداخت خودکار برای این درگاه فعال یا پشتیبانی نمی‌شود.' );
        }
        return new \WP_Error( 'REFUND_NOT_WIRED', 'سرویس بازپرداخت این درگاه در این نسخه ثبت نشده است.' );
    }
}

}
