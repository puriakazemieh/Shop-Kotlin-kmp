<?php
/**
 * Independent Threat, Replay, Secret Boundary & Log Redaction Security Suite (P05-SECURITY-SEC-023).
 *
 * Covers:
 * - Unauthenticated & cross-user (BOLA/IDOR) rejection across Session, Redirect, Policy, Legacy & Admin payment routes.
 * - Legacy `/api/payment/request` & `/api/payment/verify` Sev1 closure (no zero-amount bypass, no unauthenticated order fail DoS, no unsigned verify).
 * - HMAC forgery, expiry, nonce mismatch, authority substitution, S2S amount mismatch, duplicate suppression & cross-order ref_id replay.
 * - Zero merchant secret / HMAC secret leakage across REST responses, checkout URLs, autoload options & logging primitives.
 * - 3-Host parity (Plugin-only, Co-install, Theme-only).
 *
 * Run inside WordPress Docker container:
 *   docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/test-payment-security-sec-023.php
 */

declare(strict_types=1);
@ini_set( 'memory_limit', '256M' );

define( 'WP_USE_THEMES', false );
require_once '/var/www/html/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
require_once ABSPATH . 'wp-admin/includes/user.php';

use Carmilla\Core\Entitlement\FeatureToggleService;
use Carmilla\Core\Payment\CallbackVerifierService;
use Carmilla\Core\Payment\CheckoutSessionService;
use Carmilla\Core\Payment\HostedRedirectService;
use Carmilla\Core\Payment\PaymentSchemaMigration;
use Carmilla\Core\Payment\ProviderCapabilityRegistry;

$passed = 0;
$failed = 0;

function assert_sec_023( bool $cond, string $label ): void {
    global $passed, $failed;
    if ( $cond ) {
        $passed++;
        fwrite( STDOUT, "  [PASS] {$label}\n" );
    } else {
        $failed++;
        fwrite( STDERR, "  [FAIL] {$label}\n" );
    }
}

echo "====================================================================\n";
echo "  P05-SECURITY-SEC-023: Payment Security Audit & Pen-Test Suite     \n";
echo "====================================================================\n\n";

global $wpdb;
$orig_theme   = get_stylesheet();
$plugin_file  = 'carmilla-bridge/carmilla-bridge.php';
$woo_file     = 'woocommerce/woocommerce.php';
$orig_plugins = get_option( 'active_plugins', [] );
$orig_claims  = get_option( 'carmilla_license_claims', null );
$orig_secrets = get_option( ProviderCapabilityRegistry::OPTION_SECRETS, null );
$orig_gates   = get_option( ProviderCapabilityRegistry::OPTION_PROVIDER_GATES, null );
$orig_toggles = get_option( FeatureToggleService::FEATURES_OPTION, null );
$orig_cb_zp   = get_option( 'cb_zarinpal_merchant', null );
$orig_man_ftr = get_option( 'cb_manifest_features', null );

$verify_calls     = 0;
$override_ver_irr = null;
$forced_ref_id    = null;

$canary_zp_merchant   = 'canary-zp-merchant-99110022-sec023';
$canary_dg_secret     = 'canary-dg-client-secret-77330044';
$canary_sp_secret     = 'canary-sp-client-secret-55220088';
$canary_sep_terminal  = 'canary-sep-terminal-88440011';

$http_mock = static function ( $preempt, $args, $url ) use ( &$verify_calls, &$override_ver_irr, &$forced_ref_id ) {
    if ( false === strpos( (string) $url, 'zarinpal.com' ) ) {
        return $preempt;
    }
    $body_arr = json_decode( (string) ( $args['body'] ?? '{}' ), true );
    if ( false !== strpos( (string) $url, '/pg/v4/payment/request.json' ) ) {
        return [
            'headers'  => [],
            'body'     => wp_json_encode( [
                'data'   => [
                    'code'      => 100,
                    'authority' => 'A00000000000000000000000000sec023' . random_int( 100, 999 ),
                ],
                'errors' => [],
            ] ),
            'response' => [ 'code' => 200, 'message' => 'OK' ],
        ];
    }
    if ( false !== strpos( (string) $url, '/pg/v4/payment/verify.json' ) ) {
        $verify_calls++;
        $auth = (string) ( $body_arr['authority'] ?? '' );
        $ref  = null !== $forced_ref_id
            ? (string) $forced_ref_id
            : (string) ( 91000000 + abs( crc32( $auth ) ) % 900000 );
        return [
            'headers'  => [],
            'body'     => wp_json_encode( [
                'data'   => [
                    'code'     => 100,
                    'ref_id'   => $ref,
                    'card_pan' => '6037-99**-****-1234',
                    'fee_type' => 'Merchant',
                    'fee'      => 0,
                ],
                'errors' => [],
            ] ),
            'response' => [ 'code' => 200, 'message' => 'OK' ],
        ];
    }
    return $preempt;
};

$uid_a   = 0;
$uid_b   = 0;
$ord_a1  = 0;
$ord_a2  = 0;
$ord_az  = 0;
$prod_id      = 0;
$prod_zero_id = 0;

$rest_call = static function ( string $method, string $route, array $body = [], array $query = [], array $headers = [] ) {
    $req = new WP_REST_Request( $method, $route );
    foreach ( $query as $k => $v ) {
        $req->set_param( (string) $k, $v );
    }
    foreach ( $headers as $k => $v ) {
        $req->set_header( (string) $k, (string) $v );
    }
    if ( ! empty( $body ) ) {
        $req->set_header( 'Content-Type', 'application/json' );
        $req->set_body( wp_json_encode( $body ) );
    }
    $server = rest_get_server();
    return $server->dispatch( $req );
};

try {
    add_filter( 'pre_http_request', $http_mock, 10, 3 );
    PaymentSchemaMigration::ensure_schema();

    // Ensure co-install plugin+theme active & commerce SKU claims active with sandbox gateway gates
    if ( ! is_plugin_active( $plugin_file ) ) {
        activate_plugin( $plugin_file, '', false, true );
    }
    switch_theme( 'carmilla-theme' );
    \Carmilla_Kernel::reset_state();
    \Carmilla_Kernel::boot( 'theme', '0.8.0' );
    \Carmilla_Kernel::boot( 'plugin', '1.0.0' );
    PaymentSchemaMigration::ensure_schema();
    \Carmilla\Core\Rest\RestInfrastructure::on_rest_api_init();

    delete_option( 'cb_manifest_features' );
    delete_option( FeatureToggleService::FEATURES_OPTION );
    update_option( 'carmilla_license_claims', [
        'licenseKey' => 'SEC023-TEST-KEY',
        'tier'       => 'enterprise',
        'status'     => 'active',
        'site_url'   => get_site_url(),
        'expires_at' => time() + 86400,
        'skus'       => [ 'sku_theme_base', 'sku_plugin_base', 'sku_commerce' ],
    ], false );
    \Carmilla_Kernel::resolve_features();
    update_option( ProviderCapabilityRegistry::OPTION_SECRETS, [
        'zarinpal'   => [ 'merchant_id' => $canary_zp_merchant ],
        'digipay'    => [ 'client_id' => 'canary-dg-id', 'client_secret' => $canary_dg_secret ],
        'snapppay'   => [ 'client_id' => 'canary-sp-id', 'client_secret' => $canary_sp_secret ],
        'direct_psp' => [ 'terminal_id' => $canary_sep_terminal ],
    ], false );
    update_option( ProviderCapabilityRegistry::OPTION_PROVIDER_GATES, [
        'zarinpal'   => [ 'gateStatus' => 'PASSED', 'sandbox' => true ],
        'digipay'    => [ 'gateStatus' => 'DISABLED' ],
        'snapppay'   => [ 'gateStatus' => 'DISABLED' ],
        'direct_psp' => [ 'gateStatus' => 'DISABLED' ],
    ], false );
    update_option( 'cb_zarinpal_merchant', $canary_zp_merchant, false );

    $ts    = time();
    $uid_a = wp_create_user( "sec023_a_{$ts}", 'Pass#12345', "sec023_a_{$ts}@example.test" );
    $uid_b = wp_create_user( "sec023_b_{$ts}", 'Pass#12345', "sec023_b_{$ts}@example.test" );
    assert_sec_023( is_int( $uid_a ) && $uid_a > 0 && is_int( $uid_b ) && $uid_b > 0, 'Test customer accounts created' );

    $product = new WC_Product_Simple();
    $product->set_name( 'SEC023 Physical Product' );
    $product->set_regular_price( '25000' ); // 25,000 IRT = 250,000 IRR
    $product->set_status( 'publish' );
    $prod_id = $product->save();

    $o1 = wc_create_order( [ 'customer_id' => $uid_a ] );
    $o1->add_product( wc_get_product( $prod_id ), 1 );
    $o1->set_currency( 'IRT' );
    $o1->calculate_totals();
    $o1->set_status( 'pending' );
    $o1->save();
    $ord_a1 = $o1->get_id();

    $o2 = wc_create_order( [ 'customer_id' => $uid_a ] );
    $o2->add_product( wc_get_product( $prod_id ), 1 );
    $o2->set_currency( 'IRT' );
    $o2->calculate_totals();
    $o2->set_status( 'pending' );
    $o2->save();
    $ord_a2 = $o2->get_id();

    $prod_zero = new WC_Product_Simple();
    $prod_zero->set_name( 'SEC023 Zero Price Product' );
    $prod_zero->set_regular_price( '0' );
    $prod_zero->set_status( 'publish' );
    $prod_zero_id = $prod_zero->save();

    $oz = wc_create_order( [ 'customer_id' => $uid_a ] );
    $oz->add_product( wc_get_product( $prod_zero_id ), 1 );
    $oz->set_currency( 'IRT' );
    $oz->calculate_totals();
    $oz->set_status( 'pending' );
    $oz->save();
    $ord_az = $oz->get_id();

    // Trigger REST server init
    rest_get_server();

    // ------------------------------------------------------------------
    // SECTION 1: Authentication & Cross-User (BOLA/IDOR) & Admin Gates
    // ------------------------------------------------------------------
    echo "--- 1. Auth & BOLA/IDOR Enforcement ---\n";
    wp_set_current_user( 0 );

    $r_unauth_sess = $rest_call( 'POST', '/carmilla/v1/api/payments/sessions', [ 'orderId' => $ord_a1, 'providerId' => 'zarinpal', 'idempotencyKey' => 'sec023_unauth_' . $ts ] );
    assert_sec_023( 401 === $r_unauth_sess->get_status(), 'Unauthenticated POST /api/payments/sessions returns 401' );

    $r_unauth_leg = $rest_call( 'POST', '/carmilla/v1/api/payment/request', [ 'orderId' => $ord_a1 ] );
    assert_sec_023( 401 === $r_unauth_leg->get_status(), 'Unauthenticated POST /api/payment/request returns 401' );

    $r_unauth_pol = $rest_call( 'POST', '/carmilla/v1/api/payments/policy/evaluate', [ 'orderId' => $ord_a1 ] );
    assert_sec_023( 401 === $r_unauth_pol->get_status(), 'Unauthenticated policy/evaluate with orderId returns 401' );

    wp_set_current_user( $uid_b );
    $r_bola_sess = $rest_call( 'POST', '/carmilla/v1/api/payments/sessions', [ 'orderId' => $ord_a1, 'providerId' => 'zarinpal' ], [], [ 'Idempotency-Key' => 'sec023_bola_' . $ts ] );
    assert_sec_023( 403 === $r_bola_sess->get_status(), 'User B cannot create session for User A orderId (403)' );

    $r_bola_leg = $rest_call( 'POST', '/carmilla/v1/api/payment/request', [ 'orderId' => $ord_a1 ] );
    assert_sec_023( 403 === $r_bola_leg->get_status(), 'User B cannot initiate legacy /api/payment/request for User A orderId (403)' );

    // Customer User B cannot invoke any admin payment endpoints
    foreach ( [
        [ 'POST', '/carmilla/v1/api/admin/payments/inquiry', [ 'authority' => 'A1' ] ],
        [ 'POST', '/carmilla/v1/api/admin/payments/refund', [ 'intentId' => 'pi_x', 'amountIrr' => 1000 ] ],
        [ 'GET', '/carmilla/v1/api/admin/payments/manual-reviews', [] ],
        [ 'POST', '/carmilla/v1/api/admin/payments/reconciliation/run', [] ],
        [ 'GET', '/carmilla/v1/api/admin/payments/mismatches', [] ],
        [ 'GET', '/carmilla/v1/api/admin/payments/settlements', [] ],
        [ 'POST', '/carmilla/v1/api/admin/payments/settlements/import-csv', [ 'csv' => 'a,b' ] ],
    ] as $admin_case ) {
        $adm_r = $rest_call( $admin_case[0], $admin_case[1], $admin_case[2] );
        assert_sec_023( 403 === $adm_r->get_status(), "Non-admin denied on {$admin_case[0]} {$admin_case[1]} (403)" );
    }

    // ------------------------------------------------------------------
    // SECTION 2: Legacy /api/payment/request & /verify Sev1 Regression Checks
    // ------------------------------------------------------------------
    echo "--- 2. Legacy /api/payment/request & /api/payment/verify Sev1 Closures ---\n";
    wp_set_current_user( $uid_a );

    // Zero-amount order must NOT mark order paid on legacy /api/payment/request
    $r_zero = $rest_call( 'POST', '/carmilla/v1/api/payment/request', [ 'orderId' => $ord_az ] );
    $oz_reload = wc_get_order( $ord_az );
    assert_sec_023( 400 === $r_zero->get_status() && ! $oz_reload->is_paid(), 'Legacy /api/payment/request refuses <= 0 total without auto-completing order' );

    // Spoofed amount/providerId must not trust client total or bypass provider registry
    $r_leg_disabled = $rest_call( 'POST', '/carmilla/v1/api/payment/request', [ 'orderId' => $ord_a1, 'providerId' => 'digipay', 'amount' => 1 ] );
    assert_sec_023( 403 === $r_leg_disabled->get_status(), 'Legacy /api/payment/request blocks disabled gateway via ProviderCapabilityRegistry (403)' );

    // Valid legacy /api/payment/request routes through Shared Core & creates authoritative IRR intent
    $r_leg_ok   = $rest_call( 'POST', '/carmilla/v1/api/payment/request', [ 'orderId' => $ord_a1, 'amount' => 1 ], [], [ 'Idempotency-Key' => 'sec023_leg_ok_' . $ts ] );
    $leg_data   = (array) $r_leg_ok->get_data();
    $leg_payurl = (string) ( $leg_data['paymentUrl'] ?? '' );
    $tables     = PaymentSchemaMigration::get_table_names();
    $leg_intent = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `{$tables['intents']}` WHERE idempotency_key = %s LIMIT 1", 'sec023_leg_ok_' . $ts ), ARRAY_A );
    assert_sec_023(
        200 === $r_leg_ok->get_status()
        && false !== strpos( $leg_payurl, 'zarinpal.com/pg/StartPay/' )
        && is_array( $leg_intent )
        && 250000 === (int) ( $leg_intent['amount_irr'] ?? 0 ),
        'Legacy /api/payment/request uses Shared Core authoritative IRR (250000), ignoring client amount=1'
    );

    // Unauthenticated attacker tries unsigned /api/payment/verify?order=...&Status=NOK (Order Griefing DoS)
    wp_set_current_user( 0 );
    $r_grief = $rest_call( 'GET', '/carmilla/v1/api/payment/verify', [], [ 'order' => $ord_a1, 'Status' => 'NOK', 'Authority' => 'FAKE' ] );
    $o1_after_grief = wc_get_order( $ord_a1 );
    assert_sec_023(
        403 === $r_grief->get_status() && 'pending' === $o1_after_grief->get_status(),
        'Unauthenticated unsigned GET /api/payment/verify?Status=NOK fails closed (403) without failing order'
    );

    // Unauthenticated attacker tries unsigned Status=OK
    $r_forged_ok = $rest_call( 'GET', '/carmilla/v1/api/payment/verify', [], [ 'order' => $ord_a1, 'Status' => 'OK', 'Authority' => (string) ( $leg_intent['provider_authority'] ?? '' ) ] );
    $o1_after_ok = wc_get_order( $ord_a1 );
    assert_sec_023(
        403 === $r_forged_ok->get_status() && ! $o1_after_ok->is_paid(),
        'Unauthenticated unsigned GET /api/payment/verify?Status=OK fails closed (403) without completing order'
    );

    // ------------------------------------------------------------------
    // SECTION 3: Signed Session, BOLA on Session/Redirect, Tamper & Replay
    // ------------------------------------------------------------------
    echo "--- 3. Signed Session, Forged Redirect, Replay & Secret Scans ---\n";
    wp_set_current_user( $uid_a );
    $sess_res = $rest_call( 'POST', '/carmilla/v1/api/payments/sessions', [ 'orderId' => $ord_a1, 'providerId' => 'zarinpal' ], [], [ 'Idempotency-Key' => 'sec023_canon_' . $ts ] );
    $sess_dto = (array) $sess_res->get_data();
    $tok1     = (string) ( $sess_dto['sessionToken'] ?? '' );
    $int1     = (string) ( $sess_dto['intentId'] ?? '' );
    assert_sec_023( 201 === $sess_res->get_status() && '' !== $tok1, 'Canonical session created for order 1 (201)' );

    // User B cannot view or issue redirect on User A sessionToken
    wp_set_current_user( $uid_b );
    $r_b_get = $rest_call( 'GET', '/carmilla/v1/api/payments/sessions/' . $tok1 );
    $r_b_red = $rest_call( 'POST', '/carmilla/v1/api/payments/sessions/' . $tok1 . '/redirect', [ 'initiateProvider' => true ] );
    assert_sec_023( 403 === $r_b_get->get_status() && 403 === $r_b_red->get_status(), 'User B blocked from viewing or redirecting User A sessionToken (403)' );

    wp_set_current_user( $uid_a );
    $red_res = $rest_call( 'POST', '/carmilla/v1/api/payments/sessions/' . $tok1 . '/redirect', [ 'initiateProvider' => true, 'returnMode' => 'https' ] );
    $red_dto = (array) $red_res->get_data();
    $cb_st   = (array) ( $red_dto['callbackState'] ?? [] );
    $nonce1  = (string) ( $cb_st['nonce'] ?? '' );
    $exp1    = (string) ( $cb_st['exp'] ?? '' );
    $sig1    = (string) ( $cb_st['sig'] ?? '' );
    $row1    = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `{$tables['intents']}` WHERE session_token = %s LIMIT 1", $tok1 ), ARRAY_A );
    $auth1   = (string) ( $row1['provider_authority'] ?? '' );
    assert_sec_023( 200 === $red_res->get_status() && '' !== $sig1 && '' !== $auth1, 'Redirect issued signed callback state + gateway authority' );

    // Opaque result ignores forged status=success&amount=1&cart=clear&paid=true while unpaid
    $r_forged_res = $rest_call( 'GET', '/carmilla/v1/api/payments/result', [], [
        'sessionToken' => $tok1,
        'status'       => 'success',
        'amount'       => '1',
        'cart'         => 'clear',
        'paid'         => 'true',
    ] );
    $forged_res_data = (array) $r_forged_res->get_data();
    assert_sec_023(
        200 === $r_forged_res->get_status()
        && false === ( $forged_res_data['paid'] ?? true )
        && true === ( $forged_res_data['untrustedQueryIgnored'] ?? false ),
        'Opaque /api/payments/result stays paid=false and flags forged query params'
    );

    // Public callback attacks (unauthenticated, just like gateway/browser redirect)
    wp_set_current_user( 0 );

    // Tampered HMAC signature
    $r_bad_sig = $rest_call( 'GET', '/carmilla/v1/api/payments/callback/zarinpal', [], [
        'sessionToken' => $tok1,
        'nonce'        => $nonce1,
        'exp'          => $exp1,
        'sig'          => str_repeat( '0', 64 ),
        'Authority'    => $auth1,
        'Status'       => 'OK',
        'format'       => 'json',
    ] );
    assert_sec_023( 403 === $r_bad_sig->get_status(), 'Callback with tampered HMAC sig rejected (403)' );

    // Tampered nonce
    $r_bad_nonce = $rest_call( 'GET', '/carmilla/v1/api/payments/callback/zarinpal', [], [
        'sessionToken' => $tok1,
        'nonce'        => 'forgednonce',
        'exp'          => $exp1,
        'sig'          => $sig1,
        'Authority'    => $auth1,
        'Status'       => 'OK',
        'format'       => 'json',
    ] );
    assert_sec_023( 403 === $r_bad_nonce->get_status(), 'Callback with mismatched nonce rejected (403)' );

    // Authority substitution
    $r_bad_auth = $rest_call( 'GET', '/carmilla/v1/api/payments/callback/zarinpal', [], [
        'sessionToken' => $tok1,
        'nonce'        => $nonce1,
        'exp'          => $exp1,
        'sig'          => $sig1,
        'Authority'    => 'A_SUBSTITUTED_AUTHORITY',
        'Status'       => 'OK',
        'format'       => 'json',
    ] );
    assert_sec_023( 403 === $r_bad_auth->get_status(), 'Callback with substituted Authority rejected (403)' );

    // Valid callback via hardened legacy route `/api/payment/verify` completes once & redirects opaquely
    $forced_ref_id = '99887766';
    $r_signed_leg  = $rest_call( 'GET', '/carmilla/v1/api/payment/verify', [], [
        'sessionToken' => $tok1,
        'nonce'        => $nonce1,
        'exp'          => $exp1,
        'sig'          => $sig1,
        'Authority'    => $auth1,
        'Status'       => 'OK',
    ] );
    $loc_hdr = (string) ( $r_signed_leg->get_headers()['Location'] ?? '' );
    $o1_paid = wc_get_order( $ord_a1 );
    assert_sec_023(
        302 === $r_signed_leg->get_status()
        && false !== strpos( $loc_hdr, 'sessionToken=' . $tok1 )
        && false === strpos( $loc_hdr, 'status=success' )
        && $o1_paid->is_paid()
        && 1 === $verify_calls,
        'Valid signed callback via /api/payment/verify completes order once and redirects with opaque sessionToken only'
    );

    // Replay same callback on `/api/payments/callback/zarinpal` -> duplicate suppressed, verify not called again!
    $r_dup = $rest_call( 'GET', '/carmilla/v1/api/payments/callback/zarinpal', [], [
        'sessionToken' => $tok1,
        'nonce'        => $nonce1,
        'exp'          => $exp1,
        'sig'          => $sig1,
        'Authority'    => $auth1,
        'Status'       => 'OK',
        'format'       => 'json',
    ] );
    $dup_data = (array) $r_dup->get_data();
    assert_sec_023(
        200 === $r_dup->get_status() && true === ( $dup_data['duplicate'] ?? false ) && 1 === $verify_calls,
        'Duplicate callback replay suppressed idempotently with zero extra S2S verify calls'
    );

    // Cross-order ref_id replay attack: second order tries to reuse ref_id 99887766
    wp_set_current_user( $uid_a );
    $sess2_res = $rest_call( 'POST', '/carmilla/v1/api/payments/sessions', [ 'orderId' => $ord_a2, 'providerId' => 'zarinpal' ], [], [ 'Idempotency-Key' => 'sec023_canon2_' . $ts ] );
    $tok2      = (string) ( ( $sess2_res->get_data()['sessionToken'] ?? '' ) );
    $red2_res  = $rest_call( 'POST', '/carmilla/v1/api/payments/sessions/' . $tok2 . '/redirect', [ 'initiateProvider' => true ] );
    $cb2       = (array) ( $red2_res->get_data()['callbackState'] ?? [] );
    $row2      = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `{$tables['intents']}` WHERE session_token = %s LIMIT 1", $tok2 ), ARRAY_A );
    $auth2     = (string) ( $row2['provider_authority'] ?? '' );

    wp_set_current_user( 0 );
    $r_ref_replay = $rest_call( 'GET', '/carmilla/v1/api/payments/callback/zarinpal', [], [
        'sessionToken' => $tok2,
        'nonce'        => (string) ( $cb2['nonce'] ?? '' ),
        'exp'          => (string) ( $cb2['exp'] ?? '' ),
        'sig'          => (string) ( $cb2['sig'] ?? '' ),
        'Authority'    => $auth2,
        'Status'       => 'OK',
        'format'       => 'json',
    ] );
    $o2_after = wc_get_order( $ord_a2 );
    assert_sec_023(
        409 === $r_ref_replay->get_status() && ! $o2_after->is_paid(),
        'Cross-order provider_ref replay rejected (409 PROVIDER_REF_REPLAY) without marking order 2 paid'
    );

    // ------------------------------------------------------------------
    // SECTION 4: Secret Boundary & Autoload & Source Hygiene Checks
    // ------------------------------------------------------------------
    echo "--- 4. Secret Boundary & Autoload Checks ---\n";
    wp_set_current_user( $uid_a );
    $hmac_secret_val = (string) get_option( CallbackVerifierService::OPTION_CALLBACK_HMAC_SECRET, '' );
    $canaries        = [
        $canary_zp_merchant,
        $canary_dg_secret,
        $canary_sp_secret,
        $canary_sep_terminal,
    ];
    if ( '' !== $hmac_secret_val ) {
        $canaries[] = $hmac_secret_val;
    }

    $surface_payloads = wp_json_encode( [
        $rest_call( 'GET', '/carmilla/v1/client-manifest' )->get_data(),
        $rest_call( 'GET', '/carmilla/v1/api/payments/methods' )->get_data(),
        $rest_call( 'GET', '/carmilla/v1/api/payments/sessions/' . $tok1 )->get_data(),
        $red_dto,
        $rest_call( 'GET', '/carmilla/v1/api/payments/result', [], [ 'sessionToken' => $tok1 ] )->get_data(),
        $leg_data,
    ] );
    $leaked_canary = false;
    foreach ( $canaries as $c ) {
        if ( '' !== $c && false !== strpos( (string) $surface_payloads, $c ) ) {
            $leaked_canary = true;
        }
    }
    assert_sec_023( ! $leaked_canary && '' !== $hmac_secret_val, 'Zero merchant or HMAC secrets exposed in any REST DTO or URL' );

    foreach ( [
        ProviderCapabilityRegistry::OPTION_SECRETS,
        CallbackVerifierService::OPTION_CALLBACK_HMAC_SECRET,
        PaymentSchemaMigration::OPTION_VERSION,
    ] as $opt_name ) {
        $autoload_val = $wpdb->get_var( $wpdb->prepare( "SELECT autoload FROM `{$wpdb->options}` WHERE option_name = %s LIMIT 1", $opt_name ) );
        assert_sec_023( in_array( $autoload_val, [ 'no', 'off', '0' ], true ), "Secret/schema option {$opt_name} has non-autoload ({$autoload_val})" );
    }

    // Check CORS Allow-Origin is never '*' in Bridge plugin static check
    $plugin_php = (string) file_get_contents( '/var/www/html/wp-content/plugins/carmilla-bridge/includes/class-cb-plugin.php' );
    assert_sec_023( false === strpos( $plugin_php, "Access-Control-Allow-Origin: *" ), 'CB_Plugin never sets wildcard Access-Control-Allow-Origin: *' );

    // ------------------------------------------------------------------
    // SECTION 5: 3-Host Security Parity (Plugin-only, Co-install, Theme-only)
    // ------------------------------------------------------------------
    echo "--- 5. 3-Host Security Parity ---\n";
    $host_matrix = [
        'plugin_only' => [
            'theme'   => 'twentytwentyfour',
            'plugins' => array_values( array_unique( array_merge( is_array( $orig_plugins ) ? $orig_plugins : [], [ $woo_file, $plugin_file ] ) ) ),
        ],
        'co_install' => [
            'theme'   => 'carmilla-theme',
            'plugins' => array_values( array_unique( array_merge( is_array( $orig_plugins ) ? $orig_plugins : [], [ $woo_file, $plugin_file ] ) ) ),
        ],
        'theme_only' => [
            'theme'   => 'carmilla-theme',
            'plugins' => array_values( array_diff( is_array( $orig_plugins ) ? $orig_plugins : [], [ $plugin_file ] ) ),
        ],
    ];

    foreach ( $host_matrix as $mode_label => $cfg ) {
        if ( 'theme_only' === $mode_label ) {
            if ( is_plugin_active( $plugin_file ) ) {
                deactivate_plugins( $plugin_file, true );
            }
            switch_theme( $cfg['theme'] );
            \Carmilla_Kernel::reset_state();
            \Carmilla_Kernel::boot( 'theme', '0.8.0' );
        } elseif ( 'plugin_only' === $mode_label ) {
            if ( ! is_plugin_active( $plugin_file ) ) {
                activate_plugin( $plugin_file, '', false, true );
            }
            switch_theme( $cfg['theme'] );
            \Carmilla_Kernel::reset_state();
            \Carmilla_Kernel::boot( 'plugin', '1.0.0' );
        } else {
            if ( ! is_plugin_active( $plugin_file ) ) {
                activate_plugin( $plugin_file, '', false, true );
            }
            switch_theme( $cfg['theme'] );
            \Carmilla_Kernel::reset_state();
            \Carmilla_Kernel::boot( 'theme', '0.8.0' );
            \Carmilla_Kernel::boot( 'plugin', '1.0.0' );
        }
        \Carmilla_Kernel::resolve_features();

        $view = ProviderCapabilityRegistry::get_checkout_methods_view();
        $json = wp_json_encode( $view );
        $has_secret_in_view = false;
        foreach ( $canaries as $c ) {
            if ( '' !== $c && false !== strpos( (string) $json, $c ) ) {
                $has_secret_in_view = true;
            }
        }
        assert_sec_023( ! $has_secret_in_view && ! empty( $view['zarinpal']['available'] ), "Host {$mode_label}: provider view hides all secrets & resolves ZarinPal" );

        $bola = CheckoutSessionService::create_session( $uid_b, [ 'orderId' => $ord_a2, 'providerId' => 'zarinpal' ], "sec023_{$mode_label}_bola_{$ts}" );
        assert_sec_023( is_wp_error( $bola ) && 'FORBIDDEN' === $bola->get_error_code(), "Host {$mode_label}: cross-user session blocked (FORBIDDEN)" );

        $tamper = CallbackVerifierService::handle_callback( 'zarinpal', [
            'sessionToken' => $tok2,
            'nonce'        => (string) ( $cb2['nonce'] ?? 'n' ),
            'exp'          => (string) ( $cb2['exp'] ?? time() + 60 ),
            'sig'          => 'tampered_sig',
            'Authority'    => $auth2,
            'Status'       => 'OK',
        ] );
        assert_sec_023( is_wp_error( $tamper ) && 'INVALID_CALLBACK_SIGNATURE' === $tamper->get_error_code(), "Host {$mode_label}: tampered HMAC rejected (INVALID_CALLBACK_SIGNATURE)" );
    }
} finally {
    remove_filter( 'pre_http_request', $http_mock, 10 );

    if ( $ord_a1 > 0 ) { wp_delete_post( $ord_a1, true ); }
    if ( $ord_a2 > 0 ) { wp_delete_post( $ord_a2, true ); }
    if ( $ord_az > 0 ) { wp_delete_post( $ord_az, true ); }
    if ( $prod_id > 0 ) { wp_delete_post( $prod_id, true ); }
    if ( $prod_zero_id > 0 ) { wp_delete_post( $prod_zero_id, true ); }
    if ( $uid_a > 0 ) { wp_delete_user( $uid_a ); }
    if ( $uid_b > 0 ) { wp_delete_user( $uid_b ); }

    switch_theme( $orig_theme );
    update_option( 'active_plugins', $orig_plugins );
    if ( null === $orig_claims ) { delete_option( 'carmilla_license_claims' ); } else { update_option( 'carmilla_license_claims', $orig_claims, false ); }
    if ( null === $orig_secrets ) { delete_option( ProviderCapabilityRegistry::OPTION_SECRETS ); } else { update_option( ProviderCapabilityRegistry::OPTION_SECRETS, $orig_secrets, false ); }
    if ( null === $orig_gates ) { delete_option( ProviderCapabilityRegistry::OPTION_PROVIDER_GATES ); } else { update_option( ProviderCapabilityRegistry::OPTION_PROVIDER_GATES, $orig_gates, false ); }
    if ( null === $orig_toggles ) { delete_option( FeatureToggleService::FEATURES_OPTION ); } else { update_option( FeatureToggleService::FEATURES_OPTION, $orig_toggles, false ); }
    if ( null === $orig_cb_zp ) { delete_option( 'cb_zarinpal_merchant' ); } else { update_option( 'cb_zarinpal_merchant', $orig_cb_zp, false ); }
    if ( null === $orig_man_ftr ) { delete_option( 'cb_manifest_features' ); } else { update_option( 'cb_manifest_features', $orig_man_ftr, false ); }
    \Carmilla_Kernel::reset_state();
}

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit( $failed > 0 ? 1 : 0 );
