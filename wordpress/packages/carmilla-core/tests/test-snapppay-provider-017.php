<?php
/**
 * Real WordPress + WooCommerce + MariaDB Acceptance Suite for P05-PAYMENT-CODE-017:
 * SnappPayProvider (`contractProfile` verification gate, OAuth2, eligible, token, verify+settle + 30s status SLA, revert/cancel/update)
 *
 * Run inside WordPress Docker container from Plugin AND Theme hosts:
 *   docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/test-snapppay-provider-017.php
 *   docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/themes/carmilla-theme/packages/carmilla-core/tests/test-snapppay-provider-017.php
 */

declare(strict_types=1);

define( 'WP_USE_THEMES', false );
require_once '/var/www/html/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
require_once ABSPATH . 'wp-admin/includes/user.php';

use Carmilla\Core\Payment\CallbackVerifierService;
use Carmilla\Core\Payment\CheckoutSessionService;
use Carmilla\Core\Payment\HostedRedirectService;
use Carmilla\Core\Payment\PaymentSchemaMigration;
use Carmilla\Core\Payment\ProviderCapabilityRegistry;
use Carmilla\Core\Payment\SnappPayProvider;

if ( ! function_exists( 'carmilla_test_assert_017' ) ) {
    function carmilla_test_assert_017( bool $condition, string $message ): void {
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
    carmilla_test_assert_017(
        class_exists( SnappPayProvider::class ),
        'SnappPayProvider class is loaded'
    );
} catch ( \Throwable $e ) {
    fwrite( STDERR, $e->getMessage() . "\n" );
    exit( 1 );
}

PaymentSchemaMigration::ensure_schema();

$sp_calls           = [];
$simulate_verify_to = false;
$sp_filter          = static function ( $preempt, $args, $url ) use ( &$sp_calls, &$simulate_verify_to ) {
    if ( false === strpos( (string) $url, 'snapppay.ir' ) ) {
        return $preempt;
    }
    $headers    = (array) ( $args['headers'] ?? [] );
    $raw        = (string) ( $args['body'] ?? '' );
    $json       = json_decode( $raw, true );
    $sp_calls[] = [
        'url'     => (string) $url,
        'method'  => (string) ( $args['method'] ?? 'POST' ),
        'timeout' => (int) ( $args['timeout'] ?? 0 ),
        'headers' => $headers,
        'body'    => is_array( $json ) ? $json : $raw,
    ];

    if ( false !== strpos( (string) $url, '/api/online/v1/oauth/token' ) ) {
        return [
            'headers'  => [],
            'body'     => wp_json_encode( [
                'access_token' => 'sp_access_tok_017',
                'token_type'   => 'Bearer',
                'expires_in'   => 3600,
            ] ),
            'response' => [ 'code' => 200, 'message' => 'OK' ],
        ];
    }

    if ( false !== strpos( (string) $url, '/api/online/offer/v1/eligible' ) ) {
        return [
            'headers'  => [],
            'body'     => wp_json_encode( [
                'successful' => true,
                'response'   => [ 'eligible' => true, 'title_message' => 'امکان پرداخت اقساطی اسنپ‌پی' ],
            ] ),
            'response' => [ 'code' => 200, 'message' => 'OK' ],
        ];
    }

    if ( false !== strpos( (string) $url, '/api/online/payment/v1/token' ) ) {
        $ptok = 'sp_paytok_' . bin2hex( random_bytes( 4 ) );
        return [
            'headers'  => [],
            'body'     => wp_json_encode( [
                'successful' => true,
                'response'   => [
                    'paymentToken'   => $ptok,
                    'paymentPageUrl' => 'https://api.snapppay.ir/checkout/' . $ptok,
                ],
            ] ),
            'response' => [ 'code' => 200, 'message' => 'OK' ],
        ];
    }

    if ( false !== strpos( (string) $url, '/api/online/payment/v1/verify' ) ) {
        if ( $simulate_verify_to ) {
            return new \WP_Error( 'http_request_failed', 'Operation timed out after 30000 milliseconds' );
        }
        return [
            'headers'  => [],
            'body'     => wp_json_encode( [
                'successful' => true,
                'response'   => [ 'transactionId' => 'TX017VERIFY' ],
            ] ),
            'response' => [ 'code' => 200, 'message' => 'OK' ],
        ];
    }

    if ( false !== strpos( (string) $url, '/api/online/payment/v1/status' ) ) {
        return [
            'headers'  => [],
            'body'     => wp_json_encode( [
                'successful' => true,
                'response'   => [ 'status' => 'VERIFY', 'transactionId' => 'TX017STAT' ],
            ] ),
            'response' => [ 'code' => 200, 'message' => 'OK' ],
        ];
    }

    if ( false !== strpos( (string) $url, '/api/online/payment/v1/settle' )
        || false !== strpos( (string) $url, '/api/online/payment/v1/revert' )
        || false !== strpos( (string) $url, '/api/online/payment/v1/cancel' )
        || false !== strpos( (string) $url, '/api/online/payment/v1/update' )
    ) {
        return [
            'headers'  => [],
            'body'     => wp_json_encode( [
                'successful' => true,
                'response'   => [ 'transactionId' => 'TX017DONE' ],
            ] ),
            'response' => [ 'code' => 200, 'message' => 'OK' ],
        ];
    }

    return $preempt;
};
add_filter( 'pre_http_request', $sp_filter, 10, 3 );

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
    'snapppay' => [
        'client_id'     => 'sp_client_017',
        'client_secret' => 'sp_secret_017',
        'username'      => 'sp_merchant_user',
        'password'      => 'sp_merchant_pass',
    ],
], false );

$uid = wp_create_user( 'p05_017_u_' . wp_generate_password( 6, false ), 'Pass#123456', 'p05_017_u_' . time() . '@example.test' );
global $wpdb;
$tables          = PaymentSchemaMigration::get_table_names();
$created_orders  = [];
$created_intents = [];
$exit_code       = 0;

try {
    SnappPayProvider::clear_cached_token_for_test();

    // Case 1: Strict Gate -> Even with gateStatus PASSED + secrets, provider stays DISABLED until contractProfileVerified = true!
    update_option( ProviderCapabilityRegistry::OPTION_PROVIDER_GATES, [
        'snapppay' => [ 'gateStatus' => 'PASSED' ],
    ], false );
    carmilla_test_assert_017(
        ! ProviderCapabilityRegistry::is_method_available( 'snapppay' ),
        'SnappPay stays strictly DISABLED when contractProfileVerified is missing/unverified'
    );

    $order_blocked = wc_create_order( [ 'customer_id' => $uid ] );
    $order_blocked->set_currency( 'IRT' );
    $fee_b = new \WC_Order_Item_Fee();
    $fee_b->set_name( 'Blocked Test' );
    $fee_b->set_total( '20000' );
    $fee_b->set_tax_status( 'none' );
    $order_blocked->add_item( $fee_b );
    $order_blocked->calculate_totals( false );
    $order_blocked->save();
    $created_orders[] = (int) $order_blocked->get_id();

    $sess_blocked = CheckoutSessionService::create_session( $uid, [
        'orderId'        => (int) $order_blocked->get_id(),
        'providerId'     => 'snapppay',
        'idempotencyKey' => 'sp_blk_' . bin2hex( random_bytes( 4 ) ),
    ] );
    carmilla_test_assert_017( is_wp_error( $sess_blocked ) && 403 === (int) ( $sess_blocked->get_error_data()['status'] ?? 0 ), 'CheckoutSession rejects SnappPay (403) before contractProfile verified' );

    // Enable contractProfileVerified = true (from Task 016 archived profile)
    update_option( ProviderCapabilityRegistry::OPTION_PROVIDER_GATES, [
        'snapppay' => [
            'gateStatus'              => 'PASSED',
            'contractProfileVerified' => true,
            'sandbox'                 => true,
        ],
    ], false );
    carmilla_test_assert_017( ProviderCapabilityRegistry::is_method_available( 'snapppay' ), 'SnappPay activates cleanly after contractProfileVerified = true + PASSED + secrets' );

    // Case 2: Eligibility + CheckoutSession + HostedRedirect (initiateProvider=true) -> OAuth + payment/v1/token
    $elig = SnappPayProvider::check_eligible( 600000 );
    carmilla_test_assert_017( ! is_wp_error( $elig ) && ! empty( $elig['eligible'] ), 'SnappPay eligibility check succeeds for integer IRR amount' );

    $order = wc_create_order( [ 'customer_id' => $uid ] );
    $order->set_currency( 'IRT' );
    $fee = new \WC_Order_Item_Fee();
    $fee->set_name( 'دوره آموزشی کارمیلا' );
    $fee->set_total( '60000' ); // 600,000 IRR
    $fee->set_tax_status( 'none' );
    $order->add_item( $fee );
    $order->calculate_totals( false );
    $order->save();
    $oid = (int) $order->get_id();
    $created_orders[] = $oid;

    $session = CheckoutSessionService::create_session( $uid, [
        'orderId'        => $oid,
        'providerId'     => 'snapppay',
        'idempotencyKey' => 'sp_017_sess_' . bin2hex( random_bytes( 4 ) ),
    ] );
    carmilla_test_assert_017( ! is_wp_error( $session ) && ! empty( $session['sessionToken'] ), 'SnappPay checkout session created (600000 IRR)' );
    $created_intents[] = (string) $session['intentId'];

    $sp_calls = [];
    $redir = HostedRedirectService::issue_hosted_redirect( $uid, (string) $session['sessionToken'], 'https', true );
    carmilla_test_assert_017(
        ! is_wp_error( $redir )
        && false !== strpos( (string) ( $redir['checkoutUrl'] ?? '' ), 'https://api.snapppay.ir/checkout/' ),
        'Hosted redirect issues SnappPay HTTPS checkout URL cleanly'
    );
    $tok_tx  = '';
    $tok_amt = 0;
    foreach ( $sp_calls as $call ) {
        if ( false !== strpos( $call['url'], '/api/online/payment/v1/token' ) && is_array( $call['body'] ) ) {
            $tok_tx  = (string) ( $call['body']['transactionId'] ?? '' );
            $tok_amt = (int) ( $call['body']['amount'] ?? 0 );
        }
    }
    carmilla_test_assert_017( strlen( $tok_tx ) >= 5 && strlen( $tok_tx ) <= 10 && 600000 === $tok_amt, 'Token request sends 5-10 char transactionId and exact IRR amount (600000)' );

    // Case 3: Callback rejection on tampered transactionId or FAILED state
    $cb_state = (array) ( $redir['callbackState'] ?? [] );
    $bad_tx = CallbackVerifierService::handle_callback( 'snapppay', [
        'sessionToken'  => $session['sessionToken'],
        'nonce'         => $cb_state['nonce'] ?? '',
        'exp'           => (string) ( $cb_state['exp'] ?? '' ),
        'sig'           => $cb_state['sig'] ?? '',
        'transactionId' => 'FORGED_TX',
        'state'         => 'OK',
    ] );
    carmilla_test_assert_017( is_wp_error( $bad_tx ) && 'TRANSACTION_ID_MISMATCH' === $bad_tx->get_error_code(), 'Rejects SnappPay callback with mismatched transactionId' );

    // Case 4: Verify 30s Timeout SLA -> automatic Status fallback (`VERIFY`) -> Settle completes order!
    $simulate_verify_to = true;
    $sp_calls           = [];
    $ok_cb = CallbackVerifierService::handle_callback( 'snapppay', [
        'sessionToken'  => $session['sessionToken'],
        'nonce'         => $cb_state['nonce'] ?? '',
        'exp'           => (string) ( $cb_state['exp'] ?? '' ),
        'sig'           => $cb_state['sig'] ?? '',
        'transactionId' => $tok_tx,
        'state'         => 'OK',
        'format'        => 'json',
    ] );
    $simulate_verify_to = false;
    carmilla_test_assert_017( ! is_wp_error( $ok_cb ) && ! empty( $ok_cb['verified'] ), '30s verify timeout recovers cleanly via status inquiry (VERIFY -> settle)' );
    $status_called = false;
    $settle_called = false;
    $verify_to_30  = false;
    foreach ( $sp_calls as $call ) {
        if ( false !== strpos( $call['url'], '/api/online/payment/v1/verify' ) && 30 === $call['timeout'] ) {
            $verify_to_30 = true;
        }
        if ( false !== strpos( $call['url'], '/api/online/payment/v1/status' ) ) {
            $status_called = true;
        }
        if ( false !== strpos( $call['url'], '/api/online/payment/v1/settle' ) ) {
            $settle_called = true;
        }
    }
    carmilla_test_assert_017( $verify_to_30 && $status_called && $settle_called, 'Enforces 30s verify timeout, invokes status recovery, and executes mandatory settle' );
    $ord_after = wc_get_order( $oid );
    carmilla_test_assert_017( $ord_after instanceof \WC_Order && $ord_after->is_paid(), 'WC_Order marked paid after SnappPay verify+settle' );

    // Case 5: Partial refund (`/update`) & full cancel (`/cancel`) + Woo gateway registration
    $intent_row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `{$tables['intents']}` WHERE intent_id = %s", $session['intentId'] ), ARRAY_A );
    $sp_calls   = [];
    $rf_part    = SnappPayProvider::refund_or_cancel( $intent_row, 150000, 'Partial adjustment' );
    $rf_full    = SnappPayProvider::refund_or_cancel( $intent_row, 600000, 'Full cancel' );
    $saw_update = false;
    $saw_cancel = false;
    foreach ( $sp_calls as $call ) {
        if ( false !== strpos( $call['url'], '/api/online/payment/v1/update' ) && 450000 === (int) ( $call['body']['amount'] ?? 0 ) ) {
            $saw_update = true;
        }
        if ( false !== strpos( $call['url'], '/api/online/payment/v1/cancel' ) ) {
            $saw_cancel = true;
        }
    }
    carmilla_test_assert_017( ! is_wp_error( $rf_part ) && $saw_update && ! is_wp_error( $rf_full ) && $saw_cancel, 'SnappPay partial refund invokes /update (reduced total 450000) and full cancel invokes /cancel' );

    WC()->payment_gateways()->init();
    $gws = WC()->payment_gateways()->get_available_payment_gateways();
    carmilla_test_assert_017( isset( $gws['snapppay'] ) && $gws['snapppay'] instanceof \Carmilla\Core\Payment\WC_Gateway_Carmilla_SnappPay, 'WC_Gateway_Carmilla_SnappPay registered in WooCommerce when verified & PASSED' );

    fwrite( STDOUT, "ALL P05-PAYMENT-CODE-017 TESTS PASSED\n" );
} catch ( \Throwable $e ) {
    fwrite( STDERR, $e->getMessage() . "\n" );
    $exit_code = 1;
} finally {
    remove_filter( 'pre_http_request', $sp_filter, 10 );
    SnappPayProvider::clear_cached_token_for_test();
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
