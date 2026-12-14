<?php
/**
 * Real WordPress + WooCommerce + MariaDB Acceptance Suite for P05-PAYMENT-CODE-014:
 * DigiPayProvider (OAuth token, business ticket, S2S verify with providerId/amount/type match, deliver, refund, sandbox)
 *
 * Run inside WordPress Docker container from Plugin AND Theme hosts:
 *   docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/test-digipay-provider-014.php
 *   docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/themes/carmilla-theme/packages/carmilla-core/tests/test-digipay-provider-014.php
 */

declare(strict_types=1);

define( 'WP_USE_THEMES', false );
require_once '/var/www/html/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
require_once ABSPATH . 'wp-admin/includes/user.php';

use Carmilla\Core\Payment\CallbackVerifierService;
use Carmilla\Core\Payment\CheckoutSessionService;
use Carmilla\Core\Payment\DigiPayProvider;
use Carmilla\Core\Payment\HostedRedirectService;
use Carmilla\Core\Payment\PaymentSchemaMigration;
use Carmilla\Core\Payment\PaymentStateMachine;
use Carmilla\Core\Payment\ProviderCapabilityRegistry;

if ( ! function_exists( 'carmilla_test_assert_014' ) ) {
    function carmilla_test_assert_014( bool $condition, string $message ): void {
        if ( ! $condition ) {
            throw new \RuntimeException( "FAIL: {$message}" );
        }
        fwrite( STDOUT, "PASS: {$message}\n" );
    }
}

if ( ! class_exists( 'Carmilla_Kernel', false ) ) {
    fwrite( STDERR, "FAIL: Carmilla_Kernel not booted.\n" );
    exit( 1 );
}

try {
    carmilla_test_assert_014(
        class_exists( DigiPayProvider::class ),
        'DigiPayProvider class is loaded'
    );
} catch ( \Throwable $e ) {
    fwrite( STDERR, $e->getMessage() . "\n" );
    exit( 1 );
}

PaymentSchemaMigration::ensure_schema();

$dp_calls = [];
$dp_verify_override = [];
$dp_filter = static function ( $preempt, $args, $url ) use ( &$dp_calls, &$dp_verify_override ) {
    if ( false === strpos( (string) $url, 'mydigipay.com' ) ) {
        return $preempt;
    }
    $headers = (array) ( $args['headers'] ?? [] );
    $raw     = (string) ( $args['body'] ?? '' );
    $json    = json_decode( $raw, true );
    $dp_calls[] = [
        'url'     => (string) $url,
        'headers' => $headers,
        'body'    => is_array( $json ) ? $json : $raw,
    ];

    if ( false !== strpos( (string) $url, '/digipay/api/oauth/token' ) ) {
        return [
            'headers'  => [],
            'body'     => wp_json_encode( [
                'access_token' => 'dp_access_tok_014',
                'token_type'   => 'Bearer',
                'expires_in'   => 600,
            ] ),
            'response' => [ 'code' => 200, 'message' => 'OK' ],
        ];
    }

    if ( false !== strpos( (string) $url, '/digipay/api/tickets/business' ) ) {
        $ticket = 'dp_ticket_' . bin2hex( random_bytes( 4 ) );
        return [
            'headers'  => [],
            'body'     => wp_json_encode( [
                'result'      => [ 'status' => 0, 'message' => 'عملیات با موفقیت انجام شد' ],
                'ticket'      => $ticket,
                'redirectUrl' => 'https://uat.mydigipay.com/digipay/api/purchases/ipg/' . $ticket,
            ] ),
            'response' => [ 'code' => 200, 'message' => 'OK' ],
        ];
    }

    if ( false !== strpos( (string) $url, '/digipay/api/purchases/verify' ) ) {
        $tracking = (string) ( $json['trackingCode'] ?? 'dp_trk_1001' );
        $amount   = $dp_verify_override['amount'] ?? 450000;
        $pid      = $dp_verify_override['providerId'] ?? (string) ( $json['providerId'] ?? '' );
        $type     = $dp_verify_override['type'] ?? 0;
        return [
            'headers'  => [],
            'body'     => wp_json_encode( [
                'result'       => [ 'status' => 0, 'message' => 'SUCCESS' ],
                'amount'       => $amount,
                'providerId'   => $pid,
                'trackingCode' => $tracking,
                'type'         => $type,
            ] ),
            'response' => [ 'code' => 200, 'message' => 'OK' ],
        ];
    }

    if ( false !== strpos( (string) $url, '/digipay/api/purchases/deliver' ) ) {
        return [
            'headers'  => [],
            'body'     => wp_json_encode( [
                'result'  => [ 'status' => 0, 'message' => 'DELIVERED' ],
                'status'  => 'DELIVERED',
            ] ),
            'response' => [ 'code' => 200, 'message' => 'OK' ],
        ];
    }

    if ( false !== strpos( (string) $url, '/digipay/api/purchases/refund' ) ) {
        return [
            'headers'  => [],
            'body'     => wp_json_encode( [
                'result'  => [ 'status' => 0, 'message' => 'REFUNDED' ],
                'status'  => 'REFUNDED',
            ] ),
            'response' => [ 'code' => 200, 'message' => 'OK' ],
        ];
    }

    return $preempt;
};
add_filter( 'pre_http_request', $dp_filter, 10, 3 );

$prev_gates   = get_option( ProviderCapabilityRegistry::OPTION_PROVIDER_GATES, null );
$prev_secrets = get_option( ProviderCapabilityRegistry::OPTION_SECRETS, null );
$prev_claims  = get_option( 'carmilla_license_claims', null );

update_option( 'carmilla_license_claims', [
    'status'     => 'active',
    'site_url'   => get_site_url(),
    'expires_at' => time() + 86400,
    'skus'       => [ 'sku_theme_base', 'sku_plugin_base', 'sku_commerce' ],
] );
update_option( ProviderCapabilityRegistry::OPTION_SECRETS, [
    'digipay' => [
        'client_id'     => 'dp_client_014',
        'client_secret' => 'dp_secret_014',
        'username'      => 'dp_merchant_user',
        'password'      => 'dp_merchant_pass',
    ],
], false );
// Verify default DISABLED stays blocked BEFORE enabling gate
delete_option( ProviderCapabilityRegistry::OPTION_PROVIDER_GATES );
carmilla_test_assert_014( ! ProviderCapabilityRegistry::is_method_available( 'digipay' ), 'DigiPay remains disabled until release gate is PASSED' );

update_option( ProviderCapabilityRegistry::OPTION_PROVIDER_GATES, [
    'digipay' => [ 'gateStatus' => 'PASSED', 'sandbox' => true, 'ticket_type' => 0 ],
], false );
carmilla_test_assert_014( ProviderCapabilityRegistry::is_method_available( 'digipay' ), 'DigiPay becomes available in sandbox when secrets configured and gate PASSED' );
carmilla_test_assert_014( false !== strpos( DigiPayProvider::get_base_url(), 'https://uat.mydigipay.com/digipay/api' ), 'Sandbox uses DigiPay UAT base URL' );

$uid = wp_create_user( 'p05_014_u_' . wp_generate_password( 6, false ), 'Pass#123456', 'p05_014_u_' . time() . '@example.test' );
global $wpdb;
$tables          = PaymentSchemaMigration::get_table_names();
$created_orders  = [];
$created_intents = [];
$exit_code       = 0;

try {
    // Clean any cached DigiPay OAuth token transient before test
    DigiPayProvider::clear_cached_token_for_test();

    // Case 1: WooCommerce Order + CheckoutSession + HostedRedirect (initiateProvider=true) -> OAuth + ticket
    $order = wc_create_order( [ 'customer_id' => $uid ] );
    $order->set_currency( 'IRT' );
    $fee = new \WC_Order_Item_Fee();
    $fee->set_name( 'محصول آزمایشی دیجی‌پی' );
    $fee->set_total( '45000' ); // 450,000 IRR
    $fee->set_tax_status( 'none' );
    $order->add_item( $fee );
    $order->calculate_totals( false );
    $order->save();
    $oid = (int) $order->get_id();
    $created_orders[] = $oid;

    $session = CheckoutSessionService::create_session( $uid, [
        'orderId'        => $oid,
        'providerId'     => 'digipay',
        'idempotencyKey' => 'dp_014_sess_' . bin2hex( random_bytes( 4 ) ),
    ] );
    carmilla_test_assert_014( ! is_wp_error( $session ) && ! empty( $session['sessionToken'] ), 'Checkout session created for digipay (450000 IRR)' );
    $created_intents[] = (string) $session['intentId'];

    $dp_calls = [];
    $redir = HostedRedirectService::issue_hosted_redirect( $uid, (string) $session['sessionToken'], 'https', true );
    carmilla_test_assert_014(
        ! is_wp_error( $redir )
        && false !== strpos( (string) ( $redir['checkoutUrl'] ?? '' ), 'https://uat.mydigipay.com/digipay/api/purchases/ipg/' ),
        'Hosted redirect issues DigiPay UAT ticket URL cleanly'
    );
    $oauth_called = false;
    $ticket_amt   = 0;
    $ticket_pid   = '';
    foreach ( $dp_calls as $call ) {
        if ( false !== strpos( $call['url'], '/oauth/token' ) ) {
            $oauth_called = true;
            carmilla_test_assert_014( 0 === strpos( (string) ( $call['headers']['Authorization'] ?? '' ), 'Basic ' ), 'OAuth token request uses Basic client auth' );
        }
        if ( false !== strpos( $call['url'], '/tickets/business?type=0' ) && is_array( $call['body'] ) ) {
            $ticket_amt = (int) ( $call['body']['amount'] ?? 0 );
            $ticket_pid = (string) ( $call['body']['providerId'] ?? '' );
            carmilla_test_assert_014( '2022-02-02' === (string) ( $call['headers']['Digipay-Version'] ?? '' ), 'Ticket call sends Digipay-Version 2022-02-02 header' );
        }
    }
    carmilla_test_assert_014( $oauth_called && 450000 === $ticket_amt && $ticket_pid === $session['intentId'], 'Ticket request uses cached/OAuth Bearer token with exact IRR amount & intent providerId' );

    // Case 2: Callback verification security: reject mismatched providerId, amount, and type!
    $cb_state = (array) ( $redir['callbackState'] ?? [] );
    $bad_pid = CallbackVerifierService::handle_callback( 'digipay', [
        'sessionToken' => $session['sessionToken'],
        'nonce'        => $cb_state['nonce'] ?? '',
        'exp'          => (string) ( $cb_state['exp'] ?? '' ),
        'sig'          => $cb_state['sig'] ?? '',
        'trackingCode' => 'DP_TRK_BAD_PID',
        'providerId'   => 'forged_other_intent',
        'amount'       => '450000',
        'type'         => '0',
    ] );
    carmilla_test_assert_014( is_wp_error( $bad_pid ) && 'PROVIDER_ID_MISMATCH' === $bad_pid->get_error_code(), 'Rejects DigiPay callback with mismatched providerId' );

    $bad_type = CallbackVerifierService::handle_callback( 'digipay', [
        'sessionToken' => $session['sessionToken'],
        'nonce'        => $cb_state['nonce'] ?? '',
        'exp'          => (string) ( $cb_state['exp'] ?? '' ),
        'sig'          => $cb_state['sig'] ?? '',
        'trackingCode' => 'DP_TRK_BAD_TYPE',
        'providerId'   => $session['intentId'],
        'amount'       => '450000',
        'type'         => '11', // mismatched type!
    ] );
    carmilla_test_assert_014( is_wp_error( $bad_type ) && 'TYPE_MISMATCH' === $bad_type->get_error_code(), 'Rejects DigiPay callback with mismatched purchase type' );

    $dp_verify_override = [ 'amount' => 123456 ];
    $bad_amt = CallbackVerifierService::handle_callback( 'digipay', [
        'sessionToken' => $session['sessionToken'],
        'nonce'        => $cb_state['nonce'] ?? '',
        'exp'          => (string) ( $cb_state['exp'] ?? '' ),
        'sig'          => $cb_state['sig'] ?? '',
        'trackingCode' => 'DP_TRK_BAD_AMT',
        'providerId'   => $session['intentId'],
        'amount'       => '450000',
        'type'         => '0',
    ] );
    carmilla_test_assert_014( is_wp_error( $bad_amt ) && 'AMOUNT_MISMATCH' === $bad_amt->get_error_code(), 'Rejects DigiPay S2S verify amount mismatch' );
    $dp_verify_override = [];

    // Case 3: Matching providerId + amount + type -> S2S verify + deliver + WC_Order completed!
    $dp_calls = [];
    $ok_cb = CallbackVerifierService::handle_callback( 'digipay', [
        'sessionToken' => $session['sessionToken'],
        'nonce'        => $cb_state['nonce'] ?? '',
        'exp'          => (string) ( $cb_state['exp'] ?? '' ),
        'sig'          => $cb_state['sig'] ?? '',
        'trackingCode' => 'DP_TRK_OK_1001',
        'providerId'   => $session['intentId'],
        'amount'       => '450000',
        'type'         => '0',
        'format'       => 'json',
    ] );
    carmilla_test_assert_014( ! is_wp_error( $ok_cb ) && ! empty( $ok_cb['verified'] ), 'Verified DigiPay callback completes payment when providerId, amount, and type match' );
    $deliver_called = false;
    foreach ( $dp_calls as $call ) {
        if ( false !== strpos( $call['url'], '/purchases/deliver?type=0' ) && 'DP_TRK_OK_1001' === (string) ( $call['body']['trackingCode'] ?? '' ) ) {
            $deliver_called = true;
        }
    }
    carmilla_test_assert_014( $deliver_called, 'Durable outbox triggers DigiPay /purchases/deliver cleanly' );
    $ord_after = wc_get_order( $oid );
    carmilla_test_assert_014( $ord_after instanceof \WC_Order && $ord_after->is_paid(), 'WC_Order marked paid after DigiPay S2S verify & deliver' );

    // Case 4: Full refund via DigiPayProvider::refund_purchase
    $intent_row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `{$tables['intents']}` WHERE intent_id = %s", $session['intentId'] ), ARRAY_A );
    $rf = DigiPayProvider::refund_purchase( $intent_row, 450000, 'Customer cancellation' );
    carmilla_test_assert_014( ! is_wp_error( $rf ) && ! empty( $rf['ok'] ), 'DigiPayProvider::refund_purchase succeeds cleanly' );

    // Case 5: WC_Gateway_Carmilla_DigiPay registered in Woo gateways when gate PASSED
    WC()->payment_gateways()->init();
    $gws = WC()->payment_gateways()->get_available_payment_gateways();
    carmilla_test_assert_014( isset( $gws['digipay'] ) && $gws['digipay'] instanceof \Carmilla\Core\Payment\WC_Gateway_Carmilla_DigiPay, 'WC_Gateway_Carmilla_DigiPay registered in WooCommerce when gate PASSED' );

    fwrite( STDOUT, "ALL P05-PAYMENT-CODE-014 TESTS PASSED\n" );
} catch ( \Throwable $e ) {
    fwrite( STDERR, $e->getMessage() . "\n" );
    $exit_code = 1;
} finally {
    remove_filter( 'pre_http_request', $dp_filter, 10 );
    DigiPayProvider::clear_cached_token_for_test();
    foreach ( $created_orders as $oid ) {
        wp_delete_post( $oid, true );
    }
    wp_delete_user( $uid );
    foreach ( $created_intents as $iid ) {
        $wpdb->delete( $tables['outbox'], [ 'intent_id' => $iid ] );
        $wpdb->delete( $tables['refunds'], [ 'intent_id' => $iid ] );
        $wpdb->delete( $tables['events'], [ 'intent_id' => $iid ] );
        $wpdb->delete( $tables['intents'], [ 'intent_id' => $iid ] );
    }
    foreach ( [
        ProviderCapabilityRegistry::OPTION_PROVIDER_GATES => $prev_gates,
        ProviderCapabilityRegistry::OPTION_SECRETS        => $prev_secrets,
        'carmilla_license_claims'                         => $prev_claims,
    ] as $opt_key => $opt_prev ) {
        if ( null === $opt_prev || false === $opt_prev ) {
            delete_option( $opt_key );
        } else {
            update_option( $opt_key, $opt_prev, false );
        }
    }
}
exit( $exit_code );
