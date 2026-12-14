<?php
/**
 * Real WordPress + Real WooCommerce + MariaDB Acceptance Suite for P05-PAYMENT-CODE-005
 *
 * Verifies:
 * 1. POST /carmilla/v1/api/payments/sessions recalculates cart/order totals server-side (never trusts tampered client amount)
 * 2. Duplicate request with identical Idempotency-Key returns the SAME intentId & sessionToken (zero duplicate DB rows)
 * 3. Reusing an idempotencyKey for a different order rejects with HTTP 409 IDEMPOTENCY_CONFLICT
 * 4. Cross-user order ownership access rejected; unauthenticated calls return 401/403
 * 5. GET /carmilla/v1/api/payments/methods returns capability-driven secret-free list
 * 6. Identical route, write path, and integer IRR amounts across Theme-only, Plugin-only (TT4), and Co-install
 *
 * Run inside Docker:
 *   docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/test-checkout-session-005.php
 */

declare(strict_types=1);
@ini_set( 'memory_limit', '256M' );

require_once '/var/www/html/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
require_once ABSPATH . 'wp-admin/includes/user.php';

$passed = 0;
$failed = 0;

function assert_p05_005( bool $cond, string $label ): void {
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
echo "  P05-PAYMENT-CODE-005: Checkout Session & Server Recalculation     \n";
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

    assert_p05_005( class_exists( '\Carmilla\Core\Payment\CheckoutSessionService' ), 'CheckoutSessionService loaded in Shared Core' );
    assert_p05_005( class_exists( '\Carmilla\Core\Payment\PaymentRestController' ), 'PaymentRestController loaded in Shared Core' );

    if ( ! class_exists( '\Carmilla\Core\Payment\CheckoutSessionService' ) || ! class_exists( '\Carmilla\Core\Payment\PaymentRestController' ) ) {
        echo "\nFATAL: CheckoutSessionService or PaymentRestController missing.\n";
        exit( 1 );
    }

    // Setup two users & a real Woo product (price = 120000)
    $make_user = static function ( string $login ): int {
        $u = get_user_by( 'login', $login );
        if ( $u ) {
            return (int) $u->ID;
        }
        $uid = wp_create_user( $login, 'Pass005!#2026', $login . '@synthetic.local' );
        ( new WP_User( $uid ) )->set_role( 'customer' );
        return (int) $uid;
    };
    $user_a = $make_user( 'qa005_buyer_a' );
    $user_b = $make_user( 'qa005_buyer_b' );

    $p = new WC_Product_Simple();
    $p->set_name( 'QA005 Synthetic Product' );
    $p->set_regular_price( '120000' );
    $p->set_status( 'publish' );
    $prod_id = $p->save();

    // Create two Woo orders owned by user A (2 x 120000 = 240000) and user B (120000)
    $o_a = wc_create_order( [ 'customer_id' => $user_a ] );
    $o_a->add_product( wc_get_product( $prod_id ), 2 );
    $o_a->calculate_totals();
    $o_a->update_status( 'pending' );
    $o_a->save();
    $created_orders[] = $o_a->get_id();

    $o_a2 = wc_create_order( [ 'customer_id' => $user_a ] );
    $o_a2->add_product( wc_get_product( $prod_id ), 1 );
    $o_a2->calculate_totals();
    $o_a2->update_status( 'pending' );
    $o_a2->save();
    $created_orders[] = $o_a2->get_id();

    $o_b = wc_create_order( [ 'customer_id' => $user_b ] );
    $o_b->add_product( wc_get_product( $prod_id ), 1 );
    $o_b->calculate_totals();
    $o_b->update_status( 'pending' );
    $o_b->save();
    $created_orders[] = $o_b->get_id();

    // Activate valid commerce SKU & zarinpal gate/secret
    update_option( 'carmilla_license_claims', [
        'status'     => 'active',
        'site_url'   => get_site_url(),
        'expires_at' => time() + 86400,
        'skus'       => [ 'sku_theme_base', 'sku_plugin_base', 'sku_commerce' ],
    ] );
    update_option( 'carmilla_payment_secrets', [ 'zarinpal' => [ 'merchant_id' => '00000000-0000-0000-0000-000000000005' ] ], false );
    update_option( 'carmilla_payment_provider_gates', [ 'zarinpal' => [ 'gateStatus' => 'PASSED' ] ], false );

    $run_mode_checks = static function ( string $mode ) use ( $user_a, $user_b, $o_a, $o_a2, $o_b, $prod_id, $plugin_file, &$created_orders ) {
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

        // Expected authoritative IRR for o_a (total = 240000 in site currency; IRR = 240000 or 2400000 if IRT)
        $woo_currency = function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : 'IRR';
        $expected_irr_a = ( 'IRT' === strtoupper( $woo_currency ) ) ? 2400000 : 240000;

        // 1. Unauthenticated request blocked
        wp_set_current_user( 0 );
        $req_anon = new WP_REST_Request( 'POST', '/carmilla/v1/api/payments/sessions' );
        $res_anon = $server->dispatch( $req_anon );
        assert_p05_005( in_array( $res_anon->get_status(), [ 401, 403 ], true ), "{$mode}: Unauthenticated session creation rejected" );

        // 2. Client supplies tampered amount=1, total=5 -> server MUST ignore & recalculate $expected_irr_a
        wp_set_current_user( $user_a );
        $idem_key = 'idem_005_' . $mode . '_a';
        $req_1 = new WP_REST_Request( 'POST', '/carmilla/v1/api/payments/sessions' );
        $req_1->set_header( 'content-type', 'application/json' );
        $req_1->set_header( 'Idempotency-Key', $idem_key );
        $req_1->set_body( wp_json_encode( [
            'orderId'    => $o_a->get_id(),
            'providerId' => 'zarinpal',
            'amount'     => 1,
            'total'      => 5,
            'price'      => 1,
        ] ) );
        $res_1 = $server->dispatch( $req_1 );
        $d1    = $res_1->get_data();
        assert_p05_005( 201 === $res_1->get_status(), "{$mode}: Session create returns HTTP 201" );
        assert_p05_005( false === ( $d1['duplicate'] ?? null ), "{$mode}: First session has duplicate=false" );
        assert_p05_005( (int) ( $d1['amount']['amountIrr'] ?? 0 ) === $expected_irr_a, "{$mode}: Server ignores client tampered amount and uses {$expected_irr_a} IRR" );
        assert_p05_005( $mode === ( $d1['hostMode'] ?? '' ), "{$mode}: Session records hostMode '{$mode}'" );

        // 3. Duplicate request with same Idempotency-Key -> returns EXACT SAME intentId & sessionToken; DB row count stays 1
        $req_2 = new WP_REST_Request( 'POST', '/carmilla/v1/api/payments/sessions' );
        $req_2->set_header( 'content-type', 'application/json' );
        $req_2->set_header( 'Idempotency-Key', $idem_key );
        $req_2->set_body( wp_json_encode( [
            'orderId'    => $o_a->get_id(),
            'providerId' => 'zarinpal',
            'amount'     => 1,
        ] ) );
        $res_2 = $server->dispatch( $req_2 );
        $d2    = $res_2->get_data();
        $intents_table = \Carmilla\Core\Payment\PaymentSchemaMigration::get_table_names()['intents'];
        $row_count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM `{$intents_table}` WHERE idempotency_key = %s", $idem_key ) );
        assert_p05_005( 200 === $res_2->get_status() && true === ( $d2['duplicate'] ?? false ), "{$mode}: Duplicate Idempotency-Key returns HTTP 200 & duplicate=true" );
        assert_p05_005( ( $d2['intentId'] ?? '' ) === ( $d1['intentId'] ?? 'x' ) && ( $d2['sessionToken'] ?? '' ) === ( $d1['sessionToken'] ?? 'y' ), "{$mode}: Duplicate returns exact same intentId & sessionToken" );
        assert_p05_005( 1 === $row_count, "{$mode}: MariaDB intents row count stays 1" );

        // 4. Reusing same Idempotency-Key on a DIFFERENT order rejected (409 IDEMPOTENCY_CONFLICT)
        $req_conflict = new WP_REST_Request( 'POST', '/carmilla/v1/api/payments/sessions' );
        $req_conflict->set_header( 'content-type', 'application/json' );
        $req_conflict->set_header( 'Idempotency-Key', $idem_key );
        $req_conflict->set_body( wp_json_encode( [ 'orderId' => $o_a2->get_id(), 'providerId' => 'zarinpal' ] ) );
        $res_conflict = $server->dispatch( $req_conflict );
        assert_p05_005( 409 === $res_conflict->get_status(), "{$mode}: Reusing Idempotency-Key on different order returns 409" );

        // 5. Foreign order access rejected + cross-user session lookup rejected
        $req_foreign = new WP_REST_Request( 'POST', '/carmilla/v1/api/payments/sessions' );
        $req_foreign->set_header( 'content-type', 'application/json' );
        $req_foreign->set_header( 'Idempotency-Key', 'idem_foreign_' . $mode );
        $req_foreign->set_body( wp_json_encode( [ 'orderId' => $o_b->get_id(), 'providerId' => 'zarinpal' ] ) );
        $res_foreign = $server->dispatch( $req_foreign );
        assert_p05_005( 404 === $res_foreign->get_status() || 403 === $res_foreign->get_status(), "{$mode}: Foreign user order denied" );

        wp_set_current_user( $user_b );
        $req_q_b = new WP_REST_Request( 'GET', '/carmilla/v1/api/payments/sessions/' . $d1['sessionToken'] );
        $res_q_b = $server->dispatch( $req_q_b );
        assert_p05_005( 403 === $res_q_b->get_status() || 404 === $res_q_b->get_status(), "{$mode}: Foreign user blocked from reading buyer A session" );

        wp_set_current_user( $user_a );
        $req_q_a = new WP_REST_Request( 'GET', '/carmilla/v1/api/payments/sessions/' . $d1['sessionToken'] );
        $res_q_a = $server->dispatch( $req_q_a );
        assert_p05_005( 200 === $res_q_a->get_status() && ( $res_q_a->get_data()['intentId'] ?? '' ) === $d1['intentId'], "{$mode}: Owner reads session status cleanly" );

        // 6. Cart-based checkout session recalculates server cart without orderId
        \Carmilla\Core\Commerce\CartOrderService::clear_cart( $user_a );
        \Carmilla\Core\Commerce\CartOrderService::add_item( $user_a, [ 'productId' => $prod_id, 'qty' => 1 ] );
        $req_cart = new WP_REST_Request( 'POST', '/carmilla/v1/api/payments/sessions' );
        $req_cart->set_header( 'content-type', 'application/json' );
        $req_cart->set_header( 'Idempotency-Key', 'idem_cart_' . $mode );
        $req_cart->set_body( wp_json_encode( [ 'providerId' => 'zarinpal', 'amount' => 10 ] ) );
        $res_cart = $server->dispatch( $req_cart );
        $dc = $res_cart->get_data();
        $expected_cart_irr = ( 'IRT' === strtoupper( $woo_currency ) ) ? 1200000 : 120000;
        if ( ! empty( $dc['orderId'] ) ) {
            $created_orders[] = (int) $dc['orderId'];
        }
        assert_p05_005( 201 === $res_cart->get_status() && (int) ( $dc['amount']['amountIrr'] ?? 0 ) === $expected_cart_irr, "{$mode}: Cart checkout creates order and uses recalculated {$expected_cart_irr} IRR" );

        // 7. Unsupported provider rejected + methods endpoint secret-free
        $req_bad_prov = new WP_REST_Request( 'POST', '/carmilla/v1/api/payments/sessions' );
        $req_bad_prov->set_header( 'content-type', 'application/json' );
        $req_bad_prov->set_header( 'Idempotency-Key', 'idem_badprov_' . $mode );
        $req_bad_prov->set_body( wp_json_encode( [ 'orderId' => $o_a->get_id(), 'providerId' => 'snapppay' ] ) );
        $res_bad_prov = $server->dispatch( $req_bad_prov );
        assert_p05_005( 403 === $res_bad_prov->get_status(), "{$mode}: Disabled snapppay provider rejected (403)" );

        $req_methods = new WP_REST_Request( 'GET', '/carmilla/v1/api/payments/methods' );
        $res_methods = $server->dispatch( $req_methods );
        $mjson = (string) wp_json_encode( $res_methods->get_data() );
        assert_p05_005( 200 === $res_methods->get_status() && false === strpos( $mjson, '00000000-0000-0000-0000-000000000005' ), "{$mode}: /api/payments/methods returns secret-free capabilities" );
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

echo "\nP05-PAYMENT-CODE-005: {$passed} passed, {$failed} failed.\n";
exit( $failed > 0 ? 1 : 0 );
