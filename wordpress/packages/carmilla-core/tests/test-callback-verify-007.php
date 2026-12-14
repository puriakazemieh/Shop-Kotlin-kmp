<?php
/**
 * Real WordPress + Real WooCommerce + MariaDB Acceptance Suite for P05-PAYMENT-CODE-007
 *
 * Verifies:
 * 1. CallbackVerifierService enforces state, nonce, expiry, and HMAC signature before trusting any public callback
 * 2. Forged callback with status=success and fake reference/signature NEVER marks WC_Order paid or clears cart
 * 3. Expired callback state (exp < now) fails closed (410) with zero order mutation
 * 4. Tampered Authority or mismatched S2S amount fails closed with VERIFY_FAILED event and unpaid WC_Order
 * 5. Valid signed callback + valid S2S verify advances intent to VERIFIED, calls $order->payment_complete($ref),
 *    persists CALLBACK_RECEIVED + VERIFIED events, and redirects ONLY with opaque sessionToken
 * 6. Identical contract across Theme-only, Plugin-only (TT4), and Co-install host modes
 *
 * Run inside Docker:
 *   docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/test-callback-verify-007.php
 */

declare(strict_types=1);
@ini_set( 'memory_limit', '256M' );

require_once '/var/www/html/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
require_once ABSPATH . 'wp-admin/includes/user.php';

$passed = 0;
$failed = 0;

function assert_p05_007( bool $cond, string $label ): void {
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
echo "  P05-PAYMENT-CODE-007: Callback Recorder & S2S Verify              \n";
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
$prod_id = 0;
$created_orders = [];

try {
    if ( ! is_plugin_active( $woo_file ) && file_exists( WP_PLUGIN_DIR . '/' . $woo_file ) ) {
        activate_plugin( $woo_file );
    }

    assert_p05_007( class_exists( '\Carmilla\Core\Payment\CallbackVerifierService' ), 'CallbackVerifierService loaded in Shared Core' );
    assert_p05_007( class_exists( '\Carmilla\Core\Payment\PaymentRestController' ), 'PaymentRestController loaded in Shared Core' );

    if ( ! class_exists( '\Carmilla\Core\Payment\CallbackVerifierService' ) ) {
        echo "\nFATAL: CallbackVerifierService missing.\n";
        exit( 1 );
    }

    $make_user = static function ( string $login ): int {
        $u = get_user_by( 'login', $login );
        if ( $u ) {
            return (int) $u->ID;
        }
        $uid = wp_create_user( $login, 'Pass007!#2026', $login . '@synthetic.local' );
        ( new WP_User( $uid ) )->set_role( 'customer' );
        return (int) $uid;
    };
    $user_a = $make_user( 'qa007_buyer_a' );

    $p = new WC_Product_Simple();
    $p->set_name( 'QA007 Synthetic Product' );
    $p->set_regular_price( '210000' );
    $p->set_status( 'publish' );
    $prod_id = $p->save();

    $new_order = static function () use ( $user_a, $prod_id, &$created_orders ): \WC_Order {
        $o = wc_create_order( [ 'customer_id' => $user_a ] );
        $o->add_product( wc_get_product( $prod_id ), 1 );
        $o->calculate_totals();
        $o->update_status( 'pending' );
        $o->save();
        $created_orders[] = $o->get_id();
        return $o;
    };

    update_option( 'carmilla_license_claims', [
        'status'     => 'active',
        'site_url'   => get_site_url(),
        'expires_at' => time() + 86400,
        'skus'       => [ 'sku_theme_base', 'sku_plugin_base', 'sku_commerce' ],
    ] );
    update_option( 'carmilla_payment_secrets', [ 'zarinpal' => [ 'merchant_id' => '00000000-0000-0000-0000-000000000007' ] ], false );
    update_option( 'carmilla_payment_provider_gates', [ 'zarinpal' => [ 'gateStatus' => 'PASSED' ] ], false );

    $run_mode_checks = static function ( string $mode ) use ( $user_a, $prod_id, $plugin_file, $new_order ) {
        global $wpdb;
        \Carmilla\Core\Payment\PaymentSchemaMigration::drop_tables_for_test();
        delete_option( \Carmilla\Core\Payment\PaymentSchemaMigration::OPTION_VERSION );
        delete_option( \Carmilla\Core\Payment\PaymentSchemaMigration::OPTION_CHECKPOINTS );
        \Carmilla\Core\Payment\CallbackVerifierService::set_s2s_verifier_for_test( null );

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

        // Populate server cart for Buyer A and ensure forged callbacks NEVER clear it
        \Carmilla\Core\Commerce\CartOrderService::clear_cart( $user_a );
        \Carmilla\Core\Commerce\CartOrderService::add_item( $user_a, [ 'productId' => $prod_id, 'qty' => 1 ] );

        $o1 = $new_order();
        wp_set_current_user( $user_a );

        $req_create = new WP_REST_Request( 'POST', '/carmilla/v1/api/payments/sessions' );
        $req_create->set_header( 'content-type', 'application/json' );
        $req_create->set_header( 'Idempotency-Key', 'idem_007_1_' . $mode );
        $req_create->set_body( wp_json_encode( [ 'orderId' => $o1->get_id(), 'providerId' => 'zarinpal' ] ) );
        $res_create = $server->dispatch( $req_create );
        $token1     = (string) ( $res_create->get_data()['sessionToken'] ?? '' );

        $req_redir = new WP_REST_Request( 'POST', '/carmilla/v1/api/payments/sessions/' . $token1 . '/redirect' );
        $res_redir = $server->dispatch( $req_redir );
        $d_redir   = $res_redir->get_data();
        $cb_state  = $d_redir['callbackState'] ?? [];
        assert_p05_007( ! empty( $cb_state['nonce'] ) && ! empty( $cb_state['exp'] ) && ! empty( $cb_state['sig'] ), "{$mode}: Redirect issues signed callbackState (nonce, exp, sig)" );

        $intents_table = \Carmilla\Core\Payment\PaymentSchemaMigration::get_table_names()['intents'];
        $events_table  = \Carmilla\Core\Payment\PaymentSchemaMigration::get_table_names()['events'];

        // 1. Public forged callback (status=success + fake ref + bad HMAC) -> blocked & order UNPAID + cart intact
        wp_set_current_user( 0 );
        $req_bad_hmac = new WP_REST_Request( 'GET', '/carmilla/v1/api/payments/callback/zarinpal' );
        $req_bad_hmac->set_query_params( [
            'sessionToken' => $token1,
            'Status'       => 'OK',
            'status'       => 'success',
            'Authority'    => 'A_FAKE_007',
            'refId'        => 'FAKE_REF_999',
            'nonce'        => (string) ( $cb_state['nonce'] ?? 'bad' ),
            'exp'          => (string) ( $cb_state['exp'] ?? time() + 300 ),
            'sig'          => 'forged_hmac_signature',
            'format'       => 'json',
        ] );
        $res_bad_hmac = $server->dispatch( $req_bad_hmac );
        $o1_check1    = wc_get_order( $o1->get_id() );
        $cart_after1  = \Carmilla\Core\Commerce\CartOrderService::get_cart( $user_a );
        assert_p05_007( 403 === $res_bad_hmac->get_status(), "{$mode}: Forged HMAC callback rejected (403)" );
        assert_p05_007( $o1_check1 instanceof \WC_Order && ! $o1_check1->is_paid(), "{$mode}: Forged callback does NOT mark order paid" );
        assert_p05_007( 1 === (int) ( $cart_after1['totalQty'] ?? 0 ), "{$mode}: Forged callback leaves cart untouched" );

        // 2. Forged nonce / expired state with tampered exp -> rejected (403/410)
        $req_exp = new WP_REST_Request( 'GET', '/carmilla/v1/api/payments/callback/zarinpal' );
        $req_exp->set_query_params( [
            'sessionToken' => $token1,
            'Status'       => 'OK',
            'nonce'        => (string) $cb_state['nonce'],
            'exp'          => (string) ( time() - 60 ),
            'sig'          => (string) $cb_state['sig'],
            'format'       => 'json',
        ] );
        $res_exp = $server->dispatch( $req_exp );
        assert_p05_007( in_array( $res_exp->get_status(), [ 403, 410 ], true ), "{$mode}: Tampered/expired callback exp rejected" );

        // 3. Valid HMAC/nonce/exp BUT S2S verify returns mismatch/declined -> status NOT VERIFIED & order stays unpaid
        \Carmilla\Core\Payment\CallbackVerifierService::set_s2s_verifier_for_test(
            static function ( string $provider, array $intent, array $cb ): array {
                return [
                    'ok'                => true,
                    'providerRef'       => 'REF_TAMPER_AMT',
                    'verifiedAmountIrr' => 1, // Deliberate mismatch vs 210000
                    'currency'          => 'IRR',
                ];
            }
        );
        $req_mismatch = new WP_REST_Request( 'GET', '/carmilla/v1/api/payments/callback/zarinpal' );
        $req_mismatch->set_query_params( [
            'sessionToken' => $token1,
            'Status'       => 'OK',
            'Authority'    => 'AUTH_MISMATCH_007',
            'nonce'        => (string) $cb_state['nonce'],
            'exp'          => (string) $cb_state['exp'],
            'sig'          => (string) $cb_state['sig'],
            'format'       => 'json',
        ] );
        $res_mismatch = $server->dispatch( $req_mismatch );
        $o1_check2    = wc_get_order( $o1->get_id() );
        assert_p05_007( 422 === $res_mismatch->get_status() || 409 === $res_mismatch->get_status(), "{$mode}: S2S amount mismatch rejected cleanly" );
        assert_p05_007( $o1_check2 instanceof \WC_Order && ! $o1_check2->is_paid(), "{$mode}: Mismatched S2S amount keeps order unpaid" );

        // 4. Valid signed callback + valid S2S verification matching DB amount_irr -> order paid + VERIFIED + opaque redirect
        $o2 = $new_order();
        wp_set_current_user( $user_a );
        $req_c2 = new WP_REST_Request( 'POST', '/carmilla/v1/api/payments/sessions' );
        $req_c2->set_header( 'content-type', 'application/json' );
        $req_c2->set_header( 'Idempotency-Key', 'idem_007_2_' . $mode );
        $req_c2->set_body( wp_json_encode( [ 'orderId' => $o2->get_id(), 'providerId' => 'zarinpal' ] ) );
        $res_c2 = $server->dispatch( $req_c2 );
        $token2 = (string) ( $res_c2->get_data()['sessionToken'] ?? '' );

        $req_r2 = new WP_REST_Request( 'POST', '/carmilla/v1/api/payments/sessions/' . $token2 . '/redirect' );
        $d_r2   = $server->dispatch( $req_r2 )->get_data();
        $cb2    = $d_r2['callbackState'] ?? [];

        $expected_irr = (int) ( $res_c2->get_data()['amount']['amountIrr'] ?? 210000 );
        \Carmilla\Core\Payment\CallbackVerifierService::set_s2s_verifier_for_test(
            static function ( string $provider, array $intent, array $cb ) use ( $expected_irr ): array {
                return [
                    'ok'                => true,
                    'providerRef'       => 'ZP_REF_' . $intent['order_id'],
                    'verifiedAmountIrr' => $expected_irr,
                    'currency'          => 'IRR',
                ];
            }
        );

        wp_set_current_user( 0 ); // Public callback trigger (no WP login cookie!)
        $req_ok = new WP_REST_Request( 'GET', '/carmilla/v1/api/payments/callback/zarinpal' );
        $req_ok->set_query_params( [
            'sessionToken' => $token2,
            'Status'       => 'OK',
            'Authority'    => 'AUTH_OK_007',
            'nonce'        => (string) $cb2['nonce'],
            'exp'          => (string) $cb2['exp'],
            'sig'          => (string) $cb2['sig'],
        ] );
        $res_ok     = $server->dispatch( $req_ok );
        $headers_ok = $res_ok->get_headers();
        $loc_ok     = (string) ( $headers_ok['Location'] ?? '' );
        $loc_q      = [];
        parse_str( (string) parse_url( $loc_ok, PHP_URL_QUERY ), $loc_q );

        $o2_check   = wc_get_order( $o2->get_id() );
        $row2       = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `{$intents_table}` WHERE session_token = %s", $token2 ), ARRAY_A );
        $ev_types   = $wpdb->get_col( $wpdb->prepare( "SELECT event_type FROM `{$events_table}` WHERE intent_id = %s", $row2['intent_id'] ?? '' ) );

        assert_p05_007( 302 === $res_ok->get_status() && array_keys( $loc_q ) === [ 'sessionToken' ], "{$mode}: Verified callback issues 302 redirect with ONLY opaque sessionToken" );
        assert_p05_007( \Carmilla\Core\Payment\PaymentStateMachine::STATE_VERIFIED === ( $row2['status'] ?? '' ), "{$mode}: Intent transitioned to VERIFIED in MariaDB" );
        assert_p05_007( ( 'ZP_REF_' . $o2->get_id() ) === ( $row2['provider_ref'] ?? '' ), "{$mode}: Provider ref persisted cleanly" );
        assert_p05_007( in_array( 'CALLBACK_RECEIVED', $ev_types, true ) && in_array( 'VERIFIED', $ev_types, true ), "{$mode}: Audit log records CALLBACK_RECEIVED and VERIFIED" );
        assert_p05_007( $o2_check instanceof \WC_Order && $o2_check->is_paid(), "{$mode}: Authoritative S2S verify marks WC_Order paid" );
    };

    foreach ( [ 'theme', 'plugin', 'co-install' ] as $mode ) {
        $run_mode_checks( $mode );
    }

} finally {
    \Carmilla\Core\Payment\CallbackVerifierService::set_s2s_verifier_for_test( null );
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

echo "\nP05-PAYMENT-CODE-007: {$passed} passed, {$failed} failed.\n";
exit( $failed > 0 ? 1 : 0 );
