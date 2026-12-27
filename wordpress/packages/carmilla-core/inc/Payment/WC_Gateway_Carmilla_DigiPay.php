<?php
namespace Carmilla\Core\Payment;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( class_exists( 'WC_Payment_Gateway' ) && ! class_exists( __NAMESPACE__ . '\WC_Gateway_Carmilla_DigiPay', false ) ) {

/**
 * Concrete Capability-Driven WooCommerce Gateway Adapter for DigiPay UPG/BNPL.
 *
 * Strictly stays hidden/disabled unless `digipay` gate is PASSED and server OAuth credentials
 * are configured in `carmilla_payment_secrets`. Identical across Theme, Plugin, and Co-install hosts.
 *
 * Part of Task P05-PAYMENT-CODE-014.
 */
class WC_Gateway_Carmilla_DigiPay extends AbstractCarmillaWooGateway {

    public function __construct() {
        parent::__construct(
            DigiPayProvider::PROVIDER_ID,
            'پرداخت اعتباری دیجی‌پی (BNPL)',
            'پرداخت اقساطی یا اعتباری امن از طریق درگاه دیجی‌پی'
        );
    }

    /**
     * Initiates a DigiPay ticket & hosted redirect from WooCommerce checkout.
     *
     * @param int $order_id
     * @return array<string, mixed>
     */
    public function process_payment( $order_id ) {
        if ( ! $this->is_available() ) {
            if ( function_exists( 'wc_add_notice' ) ) {
                wc_add_notice( 'درگاه دیجی‌پی در حال حاضر فعال یا مجاز نیست.', 'error' );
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
                'providerId'     => DigiPayProvider::PROVIDER_ID,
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
     * Executes DigiPay purchase refund under payment lock when refund capability is active.
     *
     * @param int        $order_id
     * @param float|null $amount
     * @param string     $reason
     * @return bool|\WP_Error
     */
    public function process_refund( $order_id, $amount = null, $reason = '' ) {
        if ( ! ProviderCapabilityRegistry::supports( DigiPayProvider::PROVIDER_ID, 'refund' ) ) {
            return new \WP_Error( 'REFUND_UNSUPPORTED', 'بازپرداخت خودکار دیجی‌پی غیرفعال است.' );
        }

        global $wpdb;
        if ( ! is_object( $wpdb ) ) {
            return new \WP_Error( 'DB_UNAVAILABLE', 'Database unavailable.' );
        }
        $tables = PaymentSchemaMigration::get_table_names();
        $intent = $wpdb->get_row(
            $wpdb->prepare(
                'SELECT * FROM %i WHERE order_id = %d AND provider_id = %s ORDER BY id DESC LIMIT 1',
                $tables['intents'],
                (int) $order_id,
                DigiPayProvider::PROVIDER_ID
            ),
            ARRAY_A
        );
        if ( ! is_array( $intent ) || empty( $intent ) ) {
            return new \WP_Error( 'INTENT_NOT_FOUND', 'تراکنش دیجی‌پی برای این سفارش یافت نشد.' );
        }

        $order      = function_exists( 'wc_get_order' ) ? wc_get_order( (int) $order_id ) : null;
        $amount_irr = null === $amount
            ? max( 0, (int) $intent['amount_irr'] - (int) $intent['refunded_irr'] )
            : ( ( ( $order instanceof \WC_Order ) && Money::CURRENCY_IRT === strtoupper( (string) $order->get_currency() ) )
                ? Money::fromToman( max( 0, (int) round( (float) $amount ) ) )->toRial()
                : Money::fromRial( max( 0, (int) round( (float) $amount ) ) )->toRial() );

        $idem = 'wc_dp_rf_' . (int) $order_id . '_' . $amount_irr . '_' . substr( hash( 'sha256', (string) $intent['intent_id'] . '|' . (string) $reason ), 0, 12 );
        $res  = PaymentLockIdempotencyService::execute_refund(
            (string) $intent['intent_id'],
            $amount_irr,
            $idem,
            (string) $reason,
            static function ( array $locked_intent, int $irr, string $rsn ) {
                return DigiPayProvider::refund_purchase( $locked_intent, $irr, $rsn );
            }
        );

        return is_wp_error( $res ) ? $res : true;
    }
}

}
