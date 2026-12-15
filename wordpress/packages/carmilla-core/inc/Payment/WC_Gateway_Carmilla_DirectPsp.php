<?php
namespace Carmilla\Core\Payment;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( class_exists( 'WC_Payment_Gateway' ) && ! class_exists( __NAMESPACE__ . '\WC_Gateway_Carmilla_DirectPsp', false ) ) {

/**
 * Concrete Capability-Driven WooCommerce Gateway Adapter for Direct PSP (`SEP` — Saman Electronic Payment).
 *
 * Strictly hidden/disabled until `gateStatus === 'PASSED'`, `commerce.payment` SKU enabled,
 * and server-side `terminal_id` is configured (`ADR-040`).
 * Identical across Theme-only, Plugin-only, and Co-install WooCommerce checkouts.
 *
 * Part of Task P05-PAYMENT-CODE-019.
 */
class WC_Gateway_Carmilla_DirectPsp extends AbstractCarmillaWooGateway {

    public function __construct() {
        parent::__construct(
            DirectPspProvider::PROVIDER_ID,
            'درگاه مستقیم بانکی سامان (SEP)',
            'پرداخت آنلاین شاپرکی مستقیم از طریق درگاه پرداخت الکترونیک سامان (SEP)'
        );
    }

    /**
     * Initiates SEP payment token & hosted redirect from WooCommerce checkout.
     *
     * @param int $order_id
     * @return array<string, mixed>
     */
    public function process_payment( $order_id ) {
        if ( ! $this->is_available() ) {
            if ( function_exists( 'wc_add_notice' ) ) {
                wc_add_notice( 'درگاه مستقیم بانکی در حال حاضر فعال یا مجاز نیست.', 'error' );
            }
            return [ 'result' => 'failure', 'code' => 'METHOD_UNAVAILABLE' ];
        }

        $order = function_exists( 'wc_get_order' ) ? wc_get_order( (int) $order_id ) : null;
        if ( ! ( $order instanceof \WC_Order ) ) {
            return [ 'result' => 'failure', 'code' => 'ORDER_NOT_FOUND' ];
        }

        $uid     = (int) $order->get_customer_id();
        $user_id = $uid > 0 ? $uid : get_current_user_id();
        $idem    = 'woo_dp_' . (int) $order_id . '_' . substr( hash( 'sha256', (string) $order->get_order_key() ), 0, 12 );

        $session = CheckoutSessionService::create_session(
            $user_id,
            [
                'orderId'        => (int) $order_id,
                'providerId'     => DirectPspProvider::PROVIDER_ID,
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

    /**
     * Handles WooCommerce refund/reverse through the capability-governed workflow.
     *
     * Executes SEP `ReverseTransaction` only when eligible (`reverse` capability, full amount,
     * pre-settlement, within 30m window); otherwise safely queues `MANUAL_REVIEW`.
     *
     * @param int        $order_id
     * @param float|null $amount
     * @param string     $reason
     * @return bool|\WP_Error
     */
    public function process_refund( $order_id, $amount = null, $reason = '' ) {
        $oid    = (int) $order_id;
        $intent = ZarinPalRefundWorkflowService::find_refundable_intent_for_order( $oid, DirectPspProvider::PROVIDER_ID );
        if ( null === $intent ) {
            return new \WP_Error( 'INTENT_NOT_FOUND', 'تراکنش قابل استرداد درگاه مستقیم برای این سفارش یافت نشد.' );
        }

        if ( null === $amount ) {
            $amount_irr = max( 0, (int) ( $intent['amount_irr'] ?? 0 ) - (int) ( $intent['refunded_irr'] ?? 0 ) );
        } else {
            $order        = function_exists( 'wc_get_order' ) ? wc_get_order( $oid ) : null;
            $woo_currency = ( $order instanceof \WC_Order ) ? strtoupper( (string) $order->get_currency() ) : Money::CURRENCY_IRT;
            $units        = (int) round( (float) $amount );
            $amount_irr   = ( Money::CURRENCY_IRT === $woo_currency )
                ? Money::fromToman( max( 0, $units ) )->toRial()
                : Money::fromRial( max( 0, $units ) )->toRial();
        }

        if ( $amount_irr <= 0 ) {
            return new \WP_Error( 'INVALID_REFUND_AMOUNT', 'مبلغ بازپرداخت نامعتبر است.' );
        }

        $idem = 'wc_dp_rf_' . $oid . '_' . $amount_irr . '_' . substr(
            hash( 'sha256', (string) $intent['intent_id'] . '|' . (int) ( $intent['refunded_irr'] ?? 0 ) . '|' . (string) $reason ),
            0,
            12
        );

        $res = ZarinPalRefundWorkflowService::request_refund_or_reverse(
            (string) $intent['intent_id'],
            $amount_irr,
            $idem,
            (string) $reason
        );
        if ( is_wp_error( $res ) ) {
            return $res;
        }

        if ( in_array( (string) ( $res['mode'] ?? '' ), [ 'reversed', 'refunded' ], true ) ) {
            return true;
        }

        return new \WP_Error(
            'DIRECT_PSP_MANUAL_REVIEW_QUEUED',
            sprintf(
                'استرداد خودکار پس از تسویه درگاه مستقیم فعال نیست؛ درخواست در صف بررسی دستی ثبت شد (%s).',
                (string) ( $res['refundId'] ?? '' )
            )
        );
    }
}

}
