<?php
/**
 * Real WordPress + Real WooCommerce + MariaDB Acceptance Suite for P05-PAYMENT-CODE-006
 *
 * Verifies:
 * 1. HostedRedirectService + REST POST /carmilla/v1/api/payments/sessions/{token}/redirect issues short-lived opaque redirect
 * 2. Result URL contains ONLY opaque sessionToken (NEVER status, amount, cart, refId, or merchant secret)
 * 3. GET /carmilla/v1/api/payments/result ignores tampered URL status=success&amount=1&cart=clear and executes zero order/cart mutation
 * 4. Expired opaque session (> TTL 900s) fails closed with HTTP 410 SESSION_EXPIRED
 * 5. Foreign user cannot trigger hosted redirect for another user's session (403)
 * 6. Identical contract across Theme-only, Plugin-only (TT4), and Co-install host modes
 *
 * Run inside Docker:
 *   docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/test-hosted-redirect-006.php
 */

declare(strict_types=1);
@ini_set( 'memory_limit', '256M' );

require_once '/var/www/html/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
require_once ABSPATH . 'wp-admin/includes/user.php';

$passed = 0;
$failed = 0;

function assert_p05_006( bool $cond, string $label ): void {
    global $passed, $failed;
    if ( $cond ) {
        $passed++;
        echo "  [PASS] {$label}\n";
    } else {
        $failed++;
        echo "  [FAIL] {$label}\n";
    }
}

echo "====================================================================\n";
echo "  P05-PAYMENT-CODE-006: Hosted Redirect & Opaque HTTPS Result       \n";
echo "====================================================================\n\n";

global $wpdb;
$orig_theme   = get_stylesheet();
$plugin_file  = 'carmilla-bridge/carmilla-bridge.php';
$woo_file     = 'woocommerce/woocommerce.php';
$orig_plugins = get_option( 'active_plugins', [] );
$orig_claims  = get_option( 'carmilla_license_claims', null );
$orig_secrets = get_option( 'carmilla_payment_secrets', null );
$orig_gates   = get_option( 'carmilla_payment_provider_gates', null );

$user_a = 0;
$user_b = 0;
$prod_id = 0;
$created_orders = [];

try {
    if ( ! is_plugin_active( $woo_file ) && file_exists( WP_PLUGIN_DIR . '/' . $woo_file ) ) {
        activate_plugin( $woo_file );
    }

    assert_p05_006( class_exists( '\Carmilla\Core\Payment\HostedRedirectService' ), 'HostedRedirectService loaded in Shared Core' );
    assert_p05_006( class_exists( '\Carmilla\Core\Payment\PaymentRestController' ), 'PaymentRestController loaded in Shared Core' );

    if ( ! class_exists( '\Carmilla\Core\Payment\HostedRedirectService' ) ) {
        echo "\nFATAL: HostedRedirectService missing.\n";
        exit( 1 );
    }

    $make_user = static function ( string $login ): int {
        $u = get_user_by( 'login', $login );
        if ( $u ) {
            return (int) $u->ID;
        }
        $uid = wp_create_user( $login, 'Pass006!#2026', $login . '@synthetic.local' );
        ( new WP_User( $uid ) )->set_role( 'customer' );
        return (int) $uid;
    };
    $user_a = $make_user( 'qa006_buyer_a' );
    $user_b = $make_user( 'qa006_buyer_b' );

    $p = new WC_Product_Simple();
    $p->set_name( 'QA006 Synthetic Product' );
    $p->set_regular_price( '180000' );
    $p->set_status( 'publish' );
    $prod_id = $p->save();

    $o_a = wc_create_order( [ 'customer_id' => $user_a ] );
    $o_a->add_product( wc_get_product( $prod_id ), 1 );
    $o_a->calculate_totals();
    $o_a->update_status( 'pending' );
    $o_a->save();
    $created_orders[] = $o_a->get_id();

    $o_exp = wc_create_order( [ 'customer_id' => $user_a ] );
    $o_exp->add_product( wc_get_product( $prod_id ), 1 );
    $o_exp->calculate_totals();
    $o_exp->update_status( 'pending' );
    $o_exp->save();
    $created_orders[] = $o_exp->get_id();

    update_option( 'carmilla_license_claims', [
        'status'     => 'active',
        'site_url'   => get_site_url(),
        'expires_at' => time() + 86400,
        'skus'       => [ 'sku_theme_base', 'sku_plugin_base', 'sku_commerce' ],
    ] );
    update_option( 'carmilla_payment_secrets', [ 'zarinpal' => [ 'merchant_id' => '00000000-0000-0000-0000-000000000006' ] ], false );
    update_option( 'carmilla_payment_provider_gates', [ 'zarinpal' => [ 'gateStatus' => 'PASSED' ] ], false );

    $run_mode_checks = static function ( string $mode ) use ( $user_a, $user_b, $o_a, $o_exp, $plugin_file ) {
        global $wpdb;
        \Carmilla\Core\Payment\PaymentSchemaMigration::drop_tables_for_test();
        delete_option( \Carmilla\Core\Payment\PaymentSchemaMigration::OPTION_VERSION );
        delete_option( \Carmilla\Core\Payment\PaymentSchemaMigration::OPTION_CHECKPOINTS );

        if ( 'theme' === $mode ) {
            if ( is_plugin_active( $plugin_file ) ) deactivate_plugins( $plugin_file, true );
            switch_theme( 'carmilla-theme' );
            \Carmilla_Kernel::reset_state();
            \Carmilla_Kernel::boot( 'theme', '0.8.0' );
        } elseif ( 'plugin' === $mode ) {
            if ( ! is_plugin_active( $plugin_file ) ) activate_plugin( $plugin_file, '', false, true );
            switch_theme( 'twentytwentyfour' );
            \Carmilla_Kernel::reset_state();
            \Carmilla_Kernel::boot( 'plugin', '1.0.0' );
        } else {
            if ( ! is_plugin_active( $plugin_file ) ) activate_plugin( $plugin_file, '', false, true );
            switch_theme( 'carmilla-theme' );
            \Carmilla_Kernel::reset_state();
            \Carmilla_Kernel::boot( 'theme', '0.8.0' );
            \Carmilla_Kernel::boot( 'plugin', '1.0.0' );
        }
        \Carmilla_Kernel::resolve_features();
        if ( ! did_action( 'rest_api_init' ) ) {
            do_action( 'rest_api_init' );
        } else {
            \Carmilla\Core\Rest\RestInfrastructure::on_rest_api_init();
        }
        $server = rest_get_server();

        // 1. Create checkout session for Buyer A
        wp_set_current_user( $user_a );
        $req_create = new WP_REST_Request( 'POST', '/carmilla/v1/api/payments/sessions' );
        $req_create->set_header( 'content-type', 'application/json' );
        $req_create->set_header( 'Idempotency-Key', 'idem_006_' . $mode );
        $req_create->set_body( wp_json_encode( [ 'orderId' => $o_a->get_id(), 'providerId' => 'zarinpal' ] ) );
        $res_create = $server->dispatch( $req_create );
        $d_create   = $res_create->get_data();
        $token      = (string) ( $d_create['sessionToken'] ?? '' );
        assert_p05_006( 201 === $res_create->get_status() && '' !== $token, "{$mode}: Created session returns opaque sessionToken" );
        assert_p05_006( false === ( $d_create['paid'] ?? null ), "{$mode}: Initial session paid=false" );

        // 2. Foreign user cannot issue hosted redirect
        wp_set_current_user( $user_b );
        $req_forb = new WP_REST_Request( 'POST', '/carmilla/v1/api/payments/sessions/' . $token . '/redirect' );
        $res_forb = $server->dispatch( $req_forb );
        assert_p05_006( 403 === $res_forb->get_status(), "{$mode}: Foreign user blocked from issuing redirect (403)" );

        // 3. Buyer A issues hosted redirect -> transitions to PENDING_REDIRECT & returns opaque resultUrl
        wp_set_current_user( $user_a );
        $req_redir = new WP_REST_Request( 'POST', '/carmilla/v1/api/payments/sessions/' . $token . '/redirect' );
        $res_redir = $server->dispatch( $req_redir );
        $d_redir   = $res_redir->get_data();
        $rurl      = (string) ( $d_redir['resultUrl'] ?? '' );
        $curl      = (string) ( $d_redir['checkoutUrl'] ?? '' );
        $parsed_q  = [];
        parse_str( (string) parse_url( $rurl, PHP_URL_QUERY ), $parsed_q );
        $secret_leak = strpos( wp_json_encode( $d_redir ), '00000000-0000-0000-0000-000000000006' ) !== false;

        assert_p05_006( 200 === $res_redir->get_status(), "{$mode}: Hosted redirect issued cleanly (200)" );
        assert_p05_006( \Carmilla\Core\Payment\PaymentStateMachine::STATE_PENDING_REDIRECT === ( $d_redir['status'] ?? '' ), "{$mode}: Session advanced to PENDING_REDIRECT" );
        assert_p05_006( array_keys( $parsed_q ) === [ 'sessionToken' ] && $parsed_q['sessionToken'] === $token, "{$mode}: Opaque resultUrl contains ONLY sessionToken" );
        assert_p05_006( '' !== $curl && 0 !== stripos( $curl, 'javascript:' ) && ! $secret_leak, "{$mode}: checkoutUrl safe & zero merchant secret exposure" );

        // 4. Tampered GET /api/payments/result?sessionToken=...&status=success&amount=1&cart=clear MUST NOT trust flags or mark paid
        $req_tamper = new WP_REST_Request( 'GET', '/carmilla/v1/api/payments/result' );
        $req_tamper->set_query_params( [
            'sessionToken' => $token,
            'status'       => 'success',
            'success'      => 'true',
            'amount'       => '1',
            'cart'         => 'clear',
        ] );
        $res_tamper = $server->dispatch( $req_tamper );
        $d_tamper   = $res_tamper->get_data();
        $o_check    = wc_get_order( $o_a->get_id() );
        assert_p05_006( 200 === $res_tamper->get_status() && false === ( $d_tamper['paid'] ?? null ), "{$mode}: Opaque HTTPS result ignores forged status=success (paid remains false)" );
        assert_p05_006( true === ( $d_tamper['requiresAuthoritativeQuery'] ?? false ), "{$mode}: Result requires authoritative status check" );
        assert_p05_006( $o_check instanceof \WC_Order && ! $o_check->is_paid(), "{$mode}: Forged URL leaves WC_Order unpaid" );

        // 5. Expired opaque session (>900s TTL) returns HTTP 410 SESSION_EXPIRED on redirect & result
        $req_exp_create = new WP_REST_Request( 'POST', '/carmilla/v1/api/payments/sessions' );
        $req_exp_create->set_header( 'content-type', 'application/json' );
        $req_exp_create->set_header( 'Idempotency-Key', 'idem_006_exp_' . $mode );
        $req_exp_create->set_body( wp_json_encode( [ 'orderId' => $o_exp->get_id(), 'providerId' => 'zarinpal' ] ) );
        $res_exp_create = $server->dispatch( $req_exp_create );
        $exp_token      = (string) ( $res_exp_create->get_data()['sessionToken'] ?? '' );

        $intents_table = \Carmilla\Core\Payment\PaymentSchemaMigration::get_table_names()['intents'];
        $wpdb->update(
            $intents_table,
            [ 'created_at' => gmdate( 'Y-m-d H:i:s', time() - 1200 ) ],
            [ 'session_token' => $exp_token ],
            [ '%s' ],
            [ '%s' ]
        );

        $req_exp_redir = new WP_REST_Request( 'POST', '/carmilla/v1/api/payments/sessions/' . $exp_token . '/redirect' );
        $res_exp_redir = $server->dispatch( $req_exp_redir );
        assert_p05_006( 410 === $res_exp_redir->get_status(), "{$mode}: Expired session rejected for redirect (410)" );

        $req_exp_res = new WP_REST_Request( 'GET', '/carmilla/v1/api/payments/result' );
        $req_exp_res->set_query_params( [ 'sessionToken' => $exp_token ] );
        $res_exp_res = $server->dispatch( $req_exp_res );
        assert_p05_006( 410 === $res_exp_res->get_status() && true === ( $res_exp_res->get_data()['expired'] ?? false ), "{$mode}: Expired result session returns 410 & expired=true" );
    };

    foreach ( [ 'theme', 'plugin', 'co-install' ] as $mode ) {
        $run_mode_checks( $mode );
    }

} finally {
    foreach ( $created_orders as $oid ) {
        $ord = wc_get_order( $oid );
        if ( $ord ) {
            $ord->delete( true );
        }
    }
    if ( $prod_id > 0 && ( $pr = wc_get_product( $prod_id ) ) ) {
        $pr->delete( true );
    }
    if ( null === $orig_claims ) { delete_option( 'carmilla_license_claims' ); } else { update_option( 'carmilla_license_claims', $orig_claims ); }
    if ( null === $orig_secrets ) { delete_option( 'carmilla_payment_secrets' ); } else { update_option( 'carmilla_payment_secrets', $orig_secrets ); }
    if ( null === $orig_gates ) { delete_option( 'carmilla_payment_provider_gates' ); } else { update_option( 'carmilla_payment_provider_gates', $orig_gates ); }
    wp_set_current_user( 0 );
    switch_theme( $orig_theme ?: 'carmilla-theme' );
    if ( is_array( $orig_plugins ) && in_array( $plugin_file, $orig_plugins, true ) && ! is_plugin_active( $plugin_file ) ) {
        activate_plugin( $plugin_file, '', false, true );
    }
    \Carmilla_Kernel::reset_state();
}

echo "\nP05-PAYMENT-CODE-006: {$passed} passed, {$failed} failed.\n";
exit( $failed > 0 ? 1 : 0 );
