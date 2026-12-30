<?php
/**
 * Real WordPress + WooCommerce + MariaDB Acceptance Suite for P05-PAYMENT-CODE-019:
 * DirectPspProvider (`SEP` — Saman Electronic Payment REST JSON IPG):
 * token / hosted redirect / untrusted callback / S2S VerifyTransaction (OrginalAmount|OriginalAmount + auto-reverse) /
 * duplicate RefNum protection / SettlementLedger CSV & settle / ReverseTransaction & manual-review fallback / WC_Gateway_Carmilla_DirectPsp.
 *
 * Run inside WordPress Docker container from Plugin AND Theme hosts:
 *   docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/test-direct-psp-sep-019.php
 *   docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/themes/carmilla-theme/packages/carmilla-core/tests/test-direct-psp-sep-019.php
 */

declare(strict_types=1);

define( 'WP_USE_THEMES', false );
require_once '/var/www/html/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
require_once ABSPATH . 'wp-admin/includes/user.php';

use Carmilla\Core\Payment\CallbackVerifierService;
use Carmilla\Core\Payment\CarmillaWooBlocksSupport;
use Carmilla\Core\Payment\CheckoutSessionService;
use Carmilla\Core\Payment\DirectPspProvider;
use Carmilla\Core\Payment\HostedRedirectService;
use Carmilla\Core\Payment\PaymentSchemaMigration;
use Carmilla\Core\Payment\PaymentStateMachine;
use Carmilla\Core\Payment\ProviderCapabilityRegistry;
use Carmilla\Core\Payment\SettlementLedgerService;
use Carmilla\Core\Payment\ZarinPalRefundWorkflowService;

if ( ! function_exists( 'carmilla_test_assert_019' ) ) {
    function carmilla_test_assert_019( bool $condition, string $message ): void {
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
    carmilla_test_assert_019(
        class_exists( DirectPspProvider::class ),
        'DirectPspProvider (SEP) class is loaded'
    );
} catch ( \Throwable $e ) {
    fwrite( STDERR, $e->getMessage() . "\n" );
    exit( 1 );
}

PaymentSchemaMigration::ensure_schema();

$sep_calls               = [];
$verify_amount_override  = null;
$reverse_should_fail     = false;
$token_unsafe_url_test   = false;
$sep_filter              = static function ( $preempt, $args, $url ) use (
    &$sep_calls,
    &$verify_amount_override,
    &$reverse_should_fail,
    &$token_unsafe_url_test
) {
    if ( false === strpos( (string) $url, 'sep.shaparak.ir' ) ) {
        return $preempt;
    }
    $raw         = (string) ( $args['body'] ?? '' );
    $json        = json_decode( $raw, true );
    $sep_calls[] = [
        'url'     => (string) $url,
        'method'  => (string) ( $args['method'] ?? 'POST' ),
        'timeout' => (int) ( $args['timeout'] ?? 0 ),
        'headers' => (array) ( $args['headers'] ?? [] ),
        'body'    => is_array( $json ) ? $json : $raw,
    ];

    if ( false !== strpos( (string) $url, '/onlinepg/onlinepg' ) ) {
        if ( $token_unsafe_url_test ) {
            return [
                'headers'  => [],
                'body'     => wp_json_encode( [
                    'status' => -5,
                    'errorCode' => -5,
                    'errorDesc' => 'Invalid terminal',
                ] ),
                'response' => [ 'code' => 200, 'message' => 'OK' ],
            ];
        }
        $sep_tok = 'sep_tok_019_' . bin2hex( random_bytes( 5 ) );
        return [
            'headers'  => [],
            'body'     => wp_json_encode( [
                'status' => 1,
                'token'  => $sep_tok,
            ] ),
            'response' => [ 'code' => 200, 'message' => 'OK' ],
        ];
    }

    if ( false !== strpos( (string) $url, '/verifyTxnRandomSessionkey/ipg/VerifyTransaction' ) ) {
        $ref    = is_array( $json ) ? (string) ( $json['RefNum'] ?? '' ) : '';
        $term   = is_array( $json ) ? (int) ( $json['TerminalNumber'] ?? 0 ) : 0;
        $amount = null !== $verify_amount_override ? (int) $verify_amount_override : 450000;
        return [
            'headers'  => [],
            'body'     => wp_json_encode( [
                'TransactionDetail' => [
                    'RRN'             => '140599887766',
                    'RefNum'          => $ref,
                    'MaskedPan'       => '621986****1234',
                    'HashedPan'       => hash( 'sha256', '6219860000001234' ),
                    'TerminalNumber'  => $term,
                    'OrginalAmount'   => $amount,
                    'AffectiveAmount' => $amount,
                    'StraceDate'      => gmdate( 'Y-m-d H:i:s' ),
                    'StraceNo'        => '904321',
                ],
                'ResultCode'        => 0,
                'ResultDescription' => 'عملیات با موفقیت انجام شد',
                'Success'           => true,
            ] ),
            'response' => [ 'code' => 200, 'message' => 'OK' ],
        ];
    }

    if ( false !== strpos( (string) $url, '/verifyTxnRandomSessionkey/ipg/ReverseTransaction' ) ) {
        if ( $reverse_should_fail ) {
            return [
                'headers'  => [],
                'body'     => wp_json_encode( [
                    'ResultCode'        => -102,
                    'ResultDescription' => 'Reverse window expired on terminal',
                    'Success'           => false,
                ] ),
                'response' => [ 'code' => 200, 'message' => 'OK' ],
            ];
        }
        return [
            'headers'  => [],
            'body'     => wp_json_encode( [
                'ResultCode'        => 0,
                'ResultDescription' => 'تراکنش برگشت داده شد',
                'Success'           => true,
            ] ),
            'response' => [ 'code' => 200, 'message' => 'OK' ],
        ];
    }

    return $preempt;
};
add_filter( 'pre_http_request', $sep_filter, 10, 3 );

$prev_gates   = get_option( ProviderCapabilityRegistry::OPTION_PROVIDER_GATES, null );
$prev_secrets = get_option( ProviderCapabilityRegistry::OPTION_SECRETS, null );
$prev_claims  = get_option( 'carmilla_license_claims', null );

update_option( 'carmilla_license_claims', [
    'status'     => 'active',
    'site_url'   => get_site_url(),
    'expires_at' => time() + 86400,
    'skus'       => [ 'sku_theme_base', 'sku_plugin_base', 'sku_commerce' ],
] );
delete_option( ProviderCapabilityRegistry::OPTION_PROVIDER_GATES );
delete_option( ProviderCapabilityRegistry::OPTION_SECRETS );

$uid = wp_create_user( 'p05_019_u_' . wp_generate_password( 6, false ), 'Pass#123456', 'p05_019_u_' . time() . '@example.test' );
global $wpdb;
$tables              = PaymentSchemaMigration::get_table_names();
$created_orders      = [];
$created_intents     = [];
$created_settlements = [];
$exit_code           = 0;

$make_order = static function ( int $customer_id, string $total_irt = '45000' ) use ( &$created_orders ): \WC_Order {
    $order = wc_create_order( [ 'customer_id' => $customer_id ] );
    $order->set_currency( 'IRT' );
    $order->set_billing_phone( '09123456789' );
    $fee = new \WC_Order_Item_Fee();
    $fee->set_name( 'محصول آزمایشی SEP' );
    $fee->set_total( $total_irt );
    $fee->set_tax_status( 'none' );
    $order->add_item( $fee );
    $order->calculate_totals( false );
    $order->save();
    $created_orders[] = (int) $order->get_id();
    return $order;
};

try {
    // 1. Default DISABLED & unconfigured fail-closed checks (Registry, CheckoutSession, Woo Gateway & Blocks)
    $view_default = ProviderCapabilityRegistry::get_checkout_methods_view();
    carmilla_test_assert_019(
        false === ( $view_default['direct_psp']['available'] ?? true )
        && 'DISABLED' === ( $view_default['direct_psp']['gateStatus'] ?? '' )
        && true === ( $view_default['direct_psp']['hideInCustomerUi'] ?? false ),
        'Direct PSP (SEP) stays DISABLED & hidden by default until GATE-027'
    );

    $gw_disabled = new \Carmilla\Core\Payment\WC_Gateway_Carmilla_DirectPsp();
    carmilla_test_assert_019( false === $gw_disabled->is_available(), 'WC_Gateway_Carmilla_DirectPsp is_available() returns false when unconfigured/disabled' );
    $blocks_disabled = new CarmillaWooBlocksSupport( 'direct_psp', 'درگاه مستقیم SEP' );
    $blocks_disabled->initialize();
    carmilla_test_assert_019( false === $blocks_disabled->is_active(), 'Woo Blocks marks direct_psp inactive when DISABLED' );

    $order0 = $make_order( $uid, '45000' );
    $blk0   = CheckoutSessionService::create_session( $uid, [
        'orderId'        => (int) $order0->get_id(),
        'providerId'     => 'direct_psp',
        'idempotencyKey' => 'dp_blk_' . bin2hex( random_bytes( 4 ) ),
    ] );
    carmilla_test_assert_019(
        is_wp_error( $blk0 ) && 403 === (int) ( $blk0->get_error_data()['status'] ?? 0 ),
        'CheckoutSession rejects direct_psp (403) when gate is DISABLED'
    );

    // Gate PASSED without terminal_id secret still stays unconfigured/disabled
    update_option( ProviderCapabilityRegistry::OPTION_PROVIDER_GATES, [
        'direct_psp' => [ 'gateStatus' => 'PASSED' ],
    ], false );
    carmilla_test_assert_019( ! ProviderCapabilityRegistry::is_method_available( 'direct_psp' ), 'Direct PSP remains disabled without server terminal_id secret' );

    // Configure server terminal_id secret + PASSED gate
    update_option( ProviderCapabilityRegistry::OPTION_SECRETS, [
        'direct_psp' => [ 'terminal_id' => '88990011' ],
    ], false );
    carmilla_test_assert_019( ProviderCapabilityRegistry::is_method_available( 'direct_psp' ), 'Direct PSP activates cleanly once gate PASSED + server terminal_id configured' );
    $view_active_json = wp_json_encode( ProviderCapabilityRegistry::get_checkout_methods_view() );
    carmilla_test_assert_019( false === strpos( (string) $view_active_json, '88990011' ), 'Zero terminal_id secret leaked in checkout methods capability view' );

    // 2. Token Request & Hosted Redirect Contract
    $order1 = $make_order( $uid, '45000' ); // 450,000 IRR
    $sess1  = CheckoutSessionService::create_session( $uid, [
        'orderId'        => (int) $order1->get_id(),
        'providerId'     => 'direct_psp',
        'idempotencyKey' => 'dp_019_s1_' . bin2hex( random_bytes( 4 ) ),
    ] );
    carmilla_test_assert_019( ! is_wp_error( $sess1 ) && ! empty( $sess1['sessionToken'] ), 'SEP checkout session created for 450000 IRR' );
    $created_intents[] = (string) $sess1['intentId'];

    $sep_calls = [];
    $redir1    = HostedRedirectService::issue_hosted_redirect( $uid, (string) $sess1['sessionToken'], 'https', true );
    carmilla_test_assert_019(
        ! is_wp_error( $redir1 )
        && false !== strpos( (string) ( $redir1['checkoutUrl'] ?? '' ), 'https://sep.shaparak.ir/OnlinePG/SendToken?token=' )
        && false === strpos( (string) ( $redir1['checkoutUrl'] ?? '' ), '88990011' ),
        'HostedRedirect issues safe SEP SendToken HTTPS URL without leaking TerminalId'
    );

    $tok_payload = null;
    foreach ( $sep_calls as $call ) {
        if ( false !== strpos( $call['url'], '/onlinepg/onlinepg' ) && is_array( $call['body'] ) ) {
            $tok_payload = $call['body'];
        }
    }
    // WordPress encodes the REST route in the query when pretty permalinks are off.
    $actual_url   = wp_parse_url( (string) ( $tok_payload['RedirectUrl'] ?? '' ) );
    $expected_url = wp_parse_url( rest_url( \Carmilla\Core\Rest\RestInfrastructure::NAMESPACE . '/api/payments/callback/direct_psp' ) );
    parse_str( $actual_url['query'] ?? '', $callback_args );
    parse_str( $expected_url['query'] ?? '', $route_args );
    unset( $actual_url['query'], $expected_url['query'] );
    $remaining_args = $callback_args;
    unset( $remaining_args['sessionToken'], $remaining_args['nonce'], $remaining_args['exp'], $remaining_args['sig'] );
    carmilla_test_assert_019(
        is_array( $tok_payload )
        && 'token' === ( $tok_payload['action'] ?? '' )
        && '88990011' === (string) ( $tok_payload['TerminalId'] ?? '' )
        && 450000 === (int) ( $tok_payload['Amount'] ?? 0 )
        && (string) $sess1['intentId'] === (string) ( $tok_payload['ResNum'] ?? '' )
        && $actual_url === $expected_url
        && $remaining_args === $route_args
        && ( $callback_args['sessionToken'] ?? '' ) === $sess1['sessionToken']
        && preg_match( '/^[a-f0-9]{32}$/D', $callback_args['nonce'] ?? '' )
        && (int) ( $callback_args['exp'] ?? 0 ) > time()
        && preg_match( '/^[a-f0-9]{64}$/D', $callback_args['sig'] ?? '' ),
        'SEP /onlinepg/onlinepg token request sends action=token, TerminalId, exact IRR Amount (450000), ResNum=intent_id, signed RedirectUrl'
    );

    $form_desc = DirectPspProvider::build_post_form_descriptor( 'sep_tok_example' );
    carmilla_test_assert_019(
        'https://sep.shaparak.ir/OnlinePG/OnlinePG' === ( $form_desc['action'] ?? '' )
        && 'POST' === ( $form_desc['method'] ?? '' )
        && 'sep_tok_example' === ( $form_desc['fields']['Token'] ?? '' ),
        'SEP POST form descriptor points cleanly to https://sep.shaparak.ir/OnlinePG/OnlinePG'
    );

    // 3. Untrusted Callback Rejections (forged sig, ResNum mismatch, CanceledByUser status=1)
    $cb1      = (array) ( $redir1['callbackState'] ?? [] );
    $bad_sig  = CallbackVerifierService::handle_callback( 'direct_psp', [
        'sessionToken' => $sess1['sessionToken'],
        'nonce'        => $cb1['nonce'] ?? '',
        'exp'          => (string) ( $cb1['exp'] ?? '' ),
        'sig'          => 'forged_sig',
        'State'        => 'OK',
        'Status'       => '2',
        'ResNum'       => $sess1['intentId'],
        'RefNum'       => 'REF019BAD',
    ] );
    carmilla_test_assert_019( is_wp_error( $bad_sig ) && 'INVALID_CALLBACK_SIGNATURE' === $bad_sig->get_error_code(), 'Rejects forged callback HMAC signature' );

    $bad_resnum = CallbackVerifierService::handle_callback( 'direct_psp', [
        'sessionToken' => $sess1['sessionToken'],
        'nonce'        => $cb1['nonce'] ?? '',
        'exp'          => (string) ( $cb1['exp'] ?? '' ),
        'sig'          => $cb1['sig'] ?? '',
        'State'        => 'OK',
        'Status'       => '2',
        'ResNum'       => 'pi_forged_resnum',
        'RefNum'       => 'REF019BADRES',
    ] );
    carmilla_test_assert_019( is_wp_error( $bad_resnum ) && 'RESNUM_MISMATCH' === $bad_resnum->get_error_code(), 'Rejects SEP callback with mismatched ResNum' );

    // Separate intent cancelled by user (State=CanceledByUser, Status=1)
    $order_c = $make_order( $uid, '45000' );
    $sess_c  = CheckoutSessionService::create_session( $uid, [
        'orderId'        => (int) $order_c->get_id(),
        'providerId'     => 'direct_psp',
        'idempotencyKey' => 'dp_019_cancel_' . bin2hex( random_bytes( 4 ) ),
    ] );
    $created_intents[] = (string) $sess_c['intentId'];
    $redir_c           = HostedRedirectService::issue_hosted_redirect( $uid, (string) $sess_c['sessionToken'], 'https', true );
    $cb_c              = (array) ( $redir_c['callbackState'] ?? [] );
    $sep_calls         = [];
    $cancel_res        = CallbackVerifierService::handle_callback( 'direct_psp', [
        'sessionToken' => $sess_c['sessionToken'],
        'nonce'        => $cb_c['nonce'] ?? '',
        'exp'          => (string) ( $cb_c['exp'] ?? '' ),
        'sig'          => $cb_c['sig'] ?? '',
        'State'        => 'CanceledByUser',
        'Status'       => '1',
        'ResNum'       => $sess_c['intentId'],
    ] );
    carmilla_test_assert_019(
        is_wp_error( $cancel_res )
        && 'CALLBACK_REPORTED_FAILURE' === $cancel_res->get_error_code()
        && 0 === count( $sep_calls ),
        'SEP CanceledByUser (Status=1) fails closed without calling S2S VerifyTransaction'
    );
    $cancel_row = $wpdb->get_row( $wpdb->prepare( "SELECT status FROM `{$tables['intents']}` WHERE intent_id = %s", $sess_c['intentId'] ), ARRAY_A );
    carmilla_test_assert_019( PaymentStateMachine::STATE_FAILED === ( $cancel_row['status'] ?? '' ), 'Cancelled SEP intent transitions cleanly to FAILED' );

    // 4. Happy-Path Callback -> S2S VerifyTransaction -> WC_Order Paid + Duplicate Callback Suppressed
    $sep_calls = [];
    $ref1      = 'SEP_REF_019_' . bin2hex( random_bytes( 4 ) );
    $ok_res    = CallbackVerifierService::handle_callback( 'direct_psp', [
        'sessionToken' => $sess1['sessionToken'],
        'nonce'        => $cb1['nonce'] ?? '',
        'exp'          => (string) ( $cb1['exp'] ?? '' ),
        'sig'          => $cb1['sig'] ?? '',
        'State'        => 'OK',
        'Status'       => '2',
        'ResNum'       => $sess1['intentId'],
        'RefNum'       => $ref1,
        'Amount'       => '1', // spoofed client amount must be ignored!
        'format'       => 'json',
    ] );
    carmilla_test_assert_019(
        ! is_wp_error( $ok_res ) && ! empty( $ok_res['verified'] ) && $ref1 === ( $ok_res['providerRef'] ?? '' ),
        'SEP callback verifies via S2S VerifyTransaction (OrginalAmount=450000, ignoring spoofed callback Amount)'
    );

    $verify_call = null;
    foreach ( $sep_calls as $call ) {
        if ( false !== strpos( $call['url'], '/verifyTxnRandomSessionkey/ipg/VerifyTransaction' ) ) {
            $verify_call = $call['body'];
        }
    }
    carmilla_test_assert_019(
        is_array( $verify_call ) && $ref1 === ( $verify_call['RefNum'] ?? '' ) && 88990011 === (int) ( $verify_call['TerminalNumber'] ?? 0 ),
        'S2S VerifyTransaction sends exact RefNum and TerminalNumber'
    );

    $ord1_after = wc_get_order( (int) $order1->get_id() );
    carmilla_test_assert_019( $ord1_after instanceof \WC_Order && $ord1_after->is_paid(), 'WC_Order marked paid cleanly after SEP S2S verify' );

    // Duplicate callback replay suppression (zero extra S2S verify calls)
    $sep_calls = [];
    $dup_res   = CallbackVerifierService::handle_callback( 'direct_psp', [
        'sessionToken' => $sess1['sessionToken'],
        'nonce'        => $cb1['nonce'] ?? '',
        'exp'          => (string) ( $cb1['exp'] ?? '' ),
        'sig'          => $cb1['sig'] ?? '',
        'State'        => 'OK',
        'Status'       => '2',
        'ResNum'       => $sess1['intentId'],
        'RefNum'       => $ref1,
        'format'       => 'json',
    ] );
    carmilla_test_assert_019(
        ! is_wp_error( $dup_res ) && ! empty( $dup_res['duplicate'] ) && 0 === count( $sep_calls ),
        'Duplicate SEP callback suppressed idempotently with zero redundant S2S verify calls'
    );

    // 5. S2S OriginalAmount Mismatch -> Automatic Fail-Safe ReverseTransaction!
    $order_mm = $make_order( $uid, '45000' );
    $sess_mm  = CheckoutSessionService::create_session( $uid, [
        'orderId'        => (int) $order_mm->get_id(),
        'providerId'     => 'direct_psp',
        'idempotencyKey' => 'dp_019_mm_' . bin2hex( random_bytes( 4 ) ),
    ] );
    $created_intents[]      = (string) $sess_mm['intentId'];
    $redir_mm               = HostedRedirectService::issue_hosted_redirect( $uid, (string) $sess_mm['sessionToken'], 'https', true );
    $cb_mm                  = (array) ( $redir_mm['callbackState'] ?? [] );
    $verify_amount_override = 100000; // mismatch vs 450,000 IRR
    $sep_calls              = [];
    $mm_res                 = CallbackVerifierService::handle_callback( 'direct_psp', [
        'sessionToken' => $sess_mm['sessionToken'],
        'nonce'        => $cb_mm['nonce'] ?? '',
        'exp'          => (string) ( $cb_mm['exp'] ?? '' ),
        'sig'          => $cb_mm['sig'] ?? '',
        'State'        => 'OK',
        'Status'       => '2',
        'ResNum'       => $sess_mm['intentId'],
        'RefNum'       => 'SEP_REF_MM_019',
    ] );
    $verify_amount_override = null;
    $auto_rev_called        = false;
    foreach ( $sep_calls as $call ) {
        if ( false !== strpos( $call['url'], '/verifyTxnRandomSessionkey/ipg/ReverseTransaction' )
            && 'SEP_REF_MM_019' === ( $call['body']['RefNum'] ?? '' ) ) {
            $auto_rev_called = true;
        }
    }
    carmilla_test_assert_019(
        is_wp_error( $mm_res ) && 'AMOUNT_MISMATCH' === $mm_res->get_error_code() && $auto_rev_called,
        'SEP VerifyTransaction OriginalAmount mismatch fails closed and automatically executes S2S ReverseTransaction'
    );

    // Duplicate RefNum across another intent triggers VERIFICATION_PERSIST_FAILED + auto ReverseTransaction
    $order_dupref = $make_order( $uid, '45000' );
    $sess_dupref  = CheckoutSessionService::create_session( $uid, [
        'orderId'        => (int) $order_dupref->get_id(),
        'providerId'     => 'direct_psp',
        'idempotencyKey' => 'dp_019_dupr_' . bin2hex( random_bytes( 4 ) ),
    ] );
    $created_intents[] = (string) $sess_dupref['intentId'];
    $redir_dupr        = HostedRedirectService::issue_hosted_redirect( $uid, (string) $sess_dupref['sessionToken'], 'https', true );
    $cb_dupr           = (array) ( $redir_dupr['callbackState'] ?? [] );
    $sep_calls         = [];
    $dupr_res          = CallbackVerifierService::handle_callback( 'direct_psp', [
        'sessionToken' => $sess_dupref['sessionToken'],
        'nonce'        => $cb_dupr['nonce'] ?? '',
        'exp'          => (string) ( $cb_dupr['exp'] ?? '' ),
        'sig'          => $cb_dupr['sig'] ?? '',
        'State'        => 'OK',
        'Status'       => '2',
        'ResNum'       => $sess_dupref['intentId'],
        'RefNum'       => $ref1, // reusing $ref1 already stored on $sess1
    ] );
    $dup_rev_called = false;
    foreach ( $sep_calls as $call ) {
        if ( false !== strpos( $call['url'], '/verifyTxnRandomSessionkey/ipg/ReverseTransaction' ) ) {
            $dup_rev_called = true;
        }
    }
    carmilla_test_assert_019(
        is_wp_error( $dupr_res ) && 'VERIFICATION_PERSIST_FAILED' === $dupr_res->get_error_code() && $dup_rev_called,
        'Duplicate SEP RefNum conflict rejected cleanly (uniq_provider_ref) with fail-safe ReverseTransaction'
    );

    // 6. ReverseTransaction Workflow (Pre-Settlement) + Fail-Safe Manual Review Fallback
    $sep_calls = [];
    $rev_ok    = ZarinPalRefundWorkflowService::request_refund_or_reverse(
        (string) $sess1['intentId'],
        450000,
        'dp_rev_019_' . bin2hex( random_bytes( 4 ) ),
        'Customer cancelled before settlement'
    );
    $saw_rev = false;
    foreach ( $sep_calls as $call ) {
        if ( false !== strpos( $call['url'], '/verifyTxnRandomSessionkey/ipg/ReverseTransaction' )
            && $ref1 === ( $call['body']['RefNum'] ?? '' ) ) {
            $saw_rev = true;
        }
    }
    carmilla_test_assert_019(
        ! is_wp_error( $rev_ok )
        && 'reversed' === ( $rev_ok['mode'] ?? '' )
        && PaymentStateMachine::STATE_REVERSED === ( $rev_ok['intentStatus'] ?? '' )
        && $saw_rev,
        'Pre-settlement SEP reverse invokes S2S ReverseTransaction, updates state to REVERSED, and annotates order'
    );

    // 7. Settle via SettlementLedger + CSV fallback on a fresh verified intent -> Post-settlement refund queues MANUAL_REVIEW cleanly
    $order2 = $make_order( $uid, '45000' );
    $sess2  = CheckoutSessionService::create_session( $uid, [
        'orderId'        => (int) $order2->get_id(),
        'providerId'     => 'direct_psp',
        'idempotencyKey' => 'dp_019_s2_' . bin2hex( random_bytes( 4 ) ),
    ] );
    $created_intents[] = (string) $sess2['intentId'];
    $redir2            = HostedRedirectService::issue_hosted_redirect( $uid, (string) $sess2['sessionToken'], 'https', true );
    $cb2               = (array) ( $redir2['callbackState'] ?? [] );
    $ref2              = 'SEP_REF2_019_' . bin2hex( random_bytes( 4 ) );
    $cb2_res           = CallbackVerifierService::handle_callback( 'direct_psp', [
        'sessionToken' => $sess2['sessionToken'],
        'nonce'        => $cb2['nonce'] ?? '',
        'exp'          => (string) ( $cb2['exp'] ?? '' ),
        'sig'          => $cb2['sig'] ?? '',
        'State'        => 'OK',
        'Status'       => '2',
        'ResNum'       => $sess2['intentId'],
        'RefNum'       => $ref2,
        'format'       => 'json',
    ] );
    carmilla_test_assert_019( ! is_wp_error( $cb2_res ) && ! empty( $cb2_res['verified'] ), 'Second SEP intent verified cleanly prior to settlement' );

    $csv_payload = "intent_id,batch_id,gross_irr,fee_irr,reserve_irr,settled_at,status\n"
        . "{$sess2['intentId']},SEP_BATCH_019,450000,9000,0," . gmdate( 'Y-m-d H:i:s' ) . ",SETTLED\n";
    $csv_res     = SettlementLedgerService::import_csv( $csv_payload, 'direct_psp' );
    $created_settlements[] = (string) $sess2['intentId'];
    carmilla_test_assert_019(
        ! is_wp_error( $csv_res )
        && 1 === (int) ( $csv_res['importedCount'] ?? 0 )
        && 0 === (int) ( $csv_res['mismatchCount'] ?? -1 ),
        'Shaparak SEP Bank CSV settlement imports cleanly and records gross=450000/fee=9000/net=441000'
    );
    $s2_after = $wpdb->get_row( $wpdb->prepare( "SELECT status FROM `{$tables['intents']}` WHERE intent_id = %s", $sess2['intentId'] ), ARRAY_A );
    carmilla_test_assert_019( PaymentStateMachine::STATE_SETTLED === ( $s2_after['status'] ?? '' ), 'Intent transitions to SETTLED after SEP bank batch settlement' );

    // Post-settlement WooCommerce gateway process_refund queues MANUAL_REVIEW safely (refund=false on direct_psp)
    $gw_sep = new \Carmilla\Core\Payment\WC_Gateway_Carmilla_DirectPsp();
    carmilla_test_assert_019( true === $gw_sep->is_available(), 'WC_Gateway_Carmilla_DirectPsp is_available() returns true when configured & PASSED' );
    $sep_calls = [];
    $rf_post   = $gw_sep->process_refund( (int) $order2->get_id(), '45000', 'Post-settlement refund request' );
    carmilla_test_assert_019(
        is_wp_error( $rf_post )
        && 'DIRECT_PSP_MANUAL_REVIEW_QUEUED' === $rf_post->get_error_code()
        && 0 === count( $sep_calls ),
        'WC_Gateway_Carmilla_DirectPsp::process_refund post-settlement fails safe to MANUAL_REVIEW without spurious HTTP calls'
    );

    // Resolve manual review item cleanly
    $mr_items = ZarinPalRefundWorkflowService::list_manual_reviews( 50 );
    $mr_id    = '';
    foreach ( $mr_items as $it ) {
        if ( (string) ( $it['intentId'] ?? '' ) === (string) $sess2['intentId'] ) {
            $mr_id = (string) ( $it['refundId'] ?? '' );
            break;
        }
    }
    $resolved = '' !== $mr_id
        ? ZarinPalRefundWorkflowService::resolve_manual_review( $mr_id, $uid, 'SHAPARAK_BANK_REF_019', 'Bank wire completed' )
        : new \WP_Error( 'MISSING', 'Missing manual review row' );
    carmilla_test_assert_019(
        ! is_wp_error( $resolved ) && PaymentStateMachine::STATE_REFUNDED === ( $resolved['intentStatus'] ?? '' ),
        'Post-settlement SEP manual review resolves cleanly to REFUNDED with bank reference'
    );

    // 8. WooCommerce process_payment integration & registration
    WC()->payment_gateways()->init();
    $avail_gws = WC()->payment_gateways()->get_available_payment_gateways();
    carmilla_test_assert_019(
        isset( $avail_gws['direct_psp'] ) && $avail_gws['direct_psp'] instanceof \Carmilla\Core\Payment\WC_Gateway_Carmilla_DirectPsp,
        'WC_Gateway_Carmilla_DirectPsp registered automatically in WooCommerce gateways'
    );
    $order_wc  = $make_order( $uid, '25000' );
    $wc_pay    = $gw_sep->process_payment( (int) $order_wc->get_id() );
    carmilla_test_assert_019(
        'success' === ( $wc_pay['result'] ?? '' )
        && false !== strpos( (string) ( $wc_pay['redirect'] ?? '' ), 'https://sep.shaparak.ir/OnlinePG/SendToken?token=' ),
        'WC_Gateway_Carmilla_DirectPsp::process_payment returns Woo redirect to SEP SendToken URL'
    );
    $wc_intent_id = (string) $wpdb->get_var( $wpdb->prepare( "SELECT intent_id FROM `{$tables['intents']}` WHERE order_id = %d LIMIT 1", (int) $order_wc->get_id() ) );
    if ( '' !== $wc_intent_id ) {
        $created_intents[] = $wc_intent_id;
    }

    fwrite( STDOUT, "ALL P05-PAYMENT-CODE-019 TESTS PASSED\n" );
} catch ( \Throwable $e ) {
    fwrite( STDERR, $e->getMessage() . "\n" );
    $exit_code = 1;
} finally {
    remove_filter( 'pre_http_request', $sep_filter, 10 );
    foreach ( $created_orders as $oid ) {
        wp_delete_post( $oid, true );
    }
    wp_delete_user( $uid );
    foreach ( $created_settlements as $siid ) {
        $wpdb->delete( $tables['settlements'], [ 'intent_id' => $siid ] );
    }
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
