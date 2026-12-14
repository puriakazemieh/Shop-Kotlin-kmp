<?php
namespace Carmilla\Core\Payment;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( class_exists( 'WC_Payment_Gateway' ) && ! class_exists( __NAMESPACE__ . '\WC_Gateway_Carmilla_ZarinPal', false ) ) {

/**
 * Concrete Capability-Driven WooCommerce Gateway Adapter for ZarinPal v4.
 *
 * Uses Shared Core CheckoutSessionService + HostedRedirectService + ZarinPalProvider
 * identically across Theme-only, Plugin-only, and Co-install WooCommerce checkouts.
 *
 * Part of Task P05-PAYMENT-CODE-010.
 */
class WC_Gateway_Carmilla_ZarinPal extends AbstractCarmillaWooGateway {

    public function __construct() {
        parent::__construct(
            ZarinPalProvider::PROVIDER_ID,
            'درگاه پرداخت زرین‌پال',
            'پرداخت امن بانکی از طریق درگاه زرین‌پال'
        );
    }

    /**
     * Initiates a ZarinPal checkout session & hosted redirect from WooCommerce checkout.
     *
     * @param int $order_id
     * @return array<string, mixed>
     */
    public function process_payment( $order_id ) {
        if ( ! $this->is_available() ) {
            if ( function_exists( 'wc_add_notice' ) ) {
                wc_add_notice( 'درگاه زرین‌پال در حال حاضر فعال نیست.', 'error' );
            }
            return [ 'result' => 'failure', 'code' => 'METHOD_UNAVAILABLE' ];
        }

        $order = function_exists( 'wc_get_order' ) ? wc_get_order( (int) $order_id ) : null;
        if ( ! ( $order instanceof \WC_Order ) ) {
            return [ 'result' => 'failure', 'code' => 'ORDER_NOT_FOUND' ];
        }

        $uid     = (int) $order->get_customer_id();
        $user_id = $uid > 0 ? $uid : get_current_user_id();
        $idem    = 'woo_zp_' . (int) $order_id . '_' . substr( hash( 'sha256', (string) $order->get_order_key() ), 0, 12 );

        $session = CheckoutSessionService::create_session(
            $user_id,
            [
                'orderId'        => (int) $order_id,
                'providerId'     => ZarinPalProvider::PROVIDER_ID,
                'idempotencyKey' => $idem,
            ]
        );
        if ( is_wp_error( $session ) ) {
            if ( function_exists( 'wc_add_notice' ) ) {
                wc_add_notice( $session->get_error_message(), 'error' );
            }
            return [ 'result' => 'failure', 'code' => $session->get_error_code() ];
        }

        $redir = HostedRedirectService::issue_hosted_redirect(
            $user_id,
            (string) ( $session['sessionToken'] ?? '' ),
            'https',
            true
        );
        if ( is_wp_error( $redir ) ) {
            if ( function_exists( 'wc_add_notice' ) ) {
                wc_add_notice( $redir->get_error_message(), 'error' );
            }
            return [ 'result' => 'failure', 'code' => $redir->get_error_code() ];
        }

        return [
            'result'   => 'success',
            'redirect' => (string) ( $redir['checkoutUrl'] ?? '' ),
        ];
    }
}

}
