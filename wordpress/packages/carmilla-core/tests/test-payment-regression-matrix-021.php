<?php
/**
 * Real WordPress + WooCommerce + MariaDB 3-Host Matrix Acceptance Suite for P05-QA-AUTO-021:
 * Verifies amount integrity, S2S callback & replay suppression, zero duplicate debit/financial effect,
 * SKU vs Release-Gate provider isolation, and post-sale authorized order/refund/settlement handling
 * when new sales (`commerce.core` / `commerce.payment` / provider gates) are disabled across:
 *   1. Theme-only (`carmilla-theme` active, `carmilla-bridge` deactivated)
 *   2. Plugin-only on third-party theme (`carmilla-bridge` active, `twentytwentyfour` active)
 *   3. Co-install (`carmilla-theme` active + `carmilla-bridge` active)
 *
 * Run inside WordPress Docker container:
 *   docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/test-payment-regression-matrix-021.php
 */

declare(strict_types=1);
@ini_set( 'memory_limit', '256M' );

define( 'WP_USE_THEMES', false );
require_once '/var/www/html/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
require_once ABSPATH . 'wp-admin/includes/user.php';

use Carmilla\Core\Entitlement\FeatureToggleService;
use Carmilla\Core\Payment\OutboxFulfillmentService;
use Carmilla\Core\Payment\PaymentSchemaMigration;
use Carmilla\Core\Payment\ProviderCapabilityRegistry;
use Carmilla\Core\Payment\PaymentStateMachine;
use Carmilla\Core\Payment\WalletService;

$passed = 0;
$failed = 0;

function assert_p05_021( bool $cond, string $label ): void {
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
echo "  P05-QA-AUTO-021: Three-Host Payment Regression Matrix             \n";
echo "====================================================================\n\n";

global $wpdb;
$orig_theme   = get_stylesheet();
$plugin_file  = 'carmilla-bridge/carmilla-bridge.php';
$woo_file     = 'woocommerce/woocommerce.php';
$orig_plugins = get_option( 'active_plugins', [] );
$orig_claims  = get_option( 'carmilla_license_claims', null );
$orig_secrets = get_option( 'carmilla_payment_secrets', null );
$orig_gates   = get_option( 'carmilla_payment_provider_gates', null );
$orig_toggles = get_option( FeatureToggleService::FEATURES_OPTION, null );

$verify_calls    = 0;
$zp_http_filter  = static function ( $preempt, $args, $url ) use ( &$verify_calls ) {
    if ( false === strpos( (string) $url, 'zarinpal.com' ) ) {
        return $preempt;
    }
    $body = json_decode( (string) ( $args['body'] ?? '' ), true );
    if ( false !== strpos( (string) $url, '/pg/v4/payment/request.json' ) ) {
        $auth = 'A00000000000000000000000000000021' . bin2hex( random_bytes( 2 ) );
        return [
            'headers'  => [],
            'body'     => wp_json_encode( [ 'data' => [ 'code' => 100, 'authority' => $auth ] ] ),
            'response' => [ 'code' => 200, 'message' => 'OK' ],
        ];
    }
    if ( false !== strpos( (string) $url, '/pg/v4/payment/verify.json' ) ) {
        $verify_calls++;
        $amt = isset( $body['amount'] ) ? (int) $body['amount'] : 0;
        if ( 250000 !== $amt ) {
            return [
                'headers'  => [],
                'body'     => wp_json_encode( [ 'data' => [ 'code' => -50 ], 'errors' => [ 'code' => -50 ] ] ),
                'response' => [ 'code' => 200, 'message' => 'OK' ],
            ];
        }
        return [
            'headers'  => [],
            'body'     => wp_json_encode( [ 'data' => [ 'code' => 100, 'ref_id' => (int) ( 8800000 + $verify_calls ) ] ] ),
            'response' => [ 'code' => 200, 'message' => 'OK' ],
        ];
    }
    return $preempt;
};
add_filter( 'pre_http_request', $zp_http_filter, 10, 3 );

$created_orders = [];
$buyer_id       = 0;
$admin_id       = 0;

try {
    if ( ! is_plugin_active( $woo_file ) && file_exists( WP_PLUGIN_DIR . '/' . $woo_file ) ) {
        activate_plugin( $woo_file );
    }

    $buyer_login = 'qa021_buyer_' . substr( bin2hex( random_bytes( 3 ) ), 0, 6 );
    $buyer_id    = wp_create_user( $buyer_login, 'Pass021!#2026', $buyer_login . '@synthetic.local' );
    ( new \WP_User( $buyer_id ) )->set_role( 'customer' );

    $admin_login = 'qa021_admin_' . substr( bin2hex( random_bytes( 3 ) ), 0, 6 );
    $admin_id    = wp_create_user( $admin_login, 'Admin021!#2026', $admin_login . '@synthetic.local' );
    ( new \WP_User( $admin_id ) )->set_role( 'administrator' );

    $tables = PaymentSchemaMigration::get_table_names();

    foreach ( [ 'theme', 'plugin', 'co-install' ] as $mode ) {
        echo "\n-- Host Matrix Mode: {$mode} --\n";

        PaymentSchemaMigration::drop_tables_for_test();
        delete_option( PaymentSchemaMigration::OPTION_VERSION );
        delete_option( PaymentSchemaMigration::OPTION_CHECKPOINTS );
        delete_option( 'cb_manifest_features' );

        if ( 'theme' === $mode ) {
            if ( is_plugin_active( $plugin_file ) ) {
                deactivate_plugins( $plugin_file, true );
            }
            switch_theme( 'carmilla-theme' );
            \Carmilla_Kernel::reset_state();
            \Carmilla_Kernel::boot( 'theme', '0.8.0' );
        } elseif ( 'plugin' === $mode ) {
            if ( ! is_plugin_active( $plugin_file ) ) {
                activate_plugin( $plugin_file, '', false, true );
            }
            switch_theme( 'twentytwentyfour' );
            \Carmilla_Kernel::reset_state();
            \Carmilla_Kernel::boot( 'plugin', '1.0.0' );
        } else {
            if ( ! is_plugin_active( $plugin_file ) ) {
                activate_plugin( $plugin_file, '', false, true );
            }
            switch_theme( 'carmilla-theme' );
            \Carmilla_Kernel::reset_state();
            \Carmilla_Kernel::boot( 'theme', '0.8.0' );
            \Carmilla_Kernel::boot( 'plugin', '1.0.0' );
        }

        PaymentSchemaMigration::ensure_schema();
        \Carmilla\Core\Rest\RestInfrastructure::on_rest_api_init();
        $server = rest_get_server();

        // 1. SKU Isolation: Base SKU (no sku_commerce) blocks ALL providers even if secrets present
        update_option( 'carmilla_license_claims', [
            'status'     => 'active',
            'site_url'   => get_site_url(),
            'expires_at' => time() + 86400,
            'skus'       => [ 'theme' === $mode ? 'sku_theme_base' : 'sku_plugin_base' ],
        ], false );
        \Carmilla_Kernel::resolve_features();
        update_option( ProviderCapabilityRegistry::OPTION_SECRETS, [
            'zarinpal'   => [ 'merchant_id' => '00000000-0000-0000-0000-000000000021' ],
            'digipay'    => [ 'client_id' => 'dp_id', 'client_secret' => 'dp_sec' ],
            'snapppay'   => [ 'client_id' => 'sp_id', 'client_secret' => 'sp_sec' ],
            'direct_psp' => [ 'terminal_id' => '88990021' ],
        ], false );
        update_option( ProviderCapabilityRegistry::OPTION_PROVIDER_GATES, [
            'zarinpal'   => [ 'gateStatus' => 'PASSED', 'sandbox' => true ],
            'digipay'    => [ 'gateStatus' => 'DISABLED' ],
            'snapppay'   => [ 'gateStatus' => 'DISABLED' ],
            'direct_psp' => [ 'gateStatus' => 'DISABLED' ],
        ], false );

        $base_view = ProviderCapabilityRegistry::get_checkout_methods_view();
        assert_p05_021(
            false === ( $base_view['zarinpal']['available'] ?? true )
            && false === ( $base_view['digipay']['available'] ?? true )
            && false === ( $base_view['snapppay']['available'] ?? true )
            && false === ( $base_view['direct_psp']['available'] ?? true ),
            "{$mode}: Base SKU (no sku_commerce) locks all payment providers"
        );

        // 2. Commerce SKU enabled -> ONLY gate PASSED provider (`zarinpal`) opens; unapproved remain DISABLED & 403
        update_option( 'carmilla_license_claims', [
            'status'     => 'active',
            'site_url'   => get_site_url(),
            'expires_at' => time() + 86400,
            'skus'       => [ 'sku_theme_base', 'sku_plugin_base', 'sku_commerce' ],
        ], false );
        \Carmilla_Kernel::resolve_features();

        $com_view = ProviderCapabilityRegistry::get_checkout_methods_view();
        assert_p05_021(
            true === ( $com_view['zarinpal']['available'] ?? false )
            && false === ( $com_view['digipay']['available'] ?? true )
            && false === ( $com_view['snapppay']['available'] ?? true )
            && false === ( $com_view['direct_psp']['available'] ?? true ),
            "{$mode}: sku_commerce opens ONLY Gate-PASSED ZarinPal and keeps unapproved providers DISABLED"
        );

        // Create authoritative WooCommerce order (25,000 IRT = 250,000 IRR)
        $order = wc_create_order( [ 'customer_id' => $buyer_id ] );
        $order->set_currency( 'IRT' );
        $fee = new \WC_Order_Item_Fee();
        $fee->set_name( "QA021 Synthetic Order ({$mode})" );
        $fee->set_total( '25000' );
        $fee->set_tax_status( 'none' );
        $order->add_item( $fee );
        $order->calculate_totals( false );
        $order->save();
        $oid              = (int) $order->get_id();
        $created_orders[] = $oid;

        wp_set_current_user( $buyer_id );

        // Attempt gated provider `direct_psp` -> 403 PROVIDER_UNAVAILABLE
        $req_gated = new \WP_REST_Request( 'POST', '/carmilla/v1/api/payments/sessions' );
        $req_gated->set_header( 'Content-Type', 'application/json' );
        $req_gated->set_body( wp_json_encode( [
            'orderId'        => $oid,
            'providerId'     => 'direct_psp',
            'idempotencyKey' => "qa021_gated_{$mode}_" . bin2hex( random_bytes( 3 ) ),
        ] ) );
        $resp_gated = $server->dispatch( $req_gated );
        assert_p05_021( 403 === $resp_gated->get_status(), "{$mode}: Unapproved direct_psp rejected with 403" );

        // 3. Create Session (tampered client amount ignored), Issue Redirect, Verify Callback & Duplicate Replay Suppression
        $req_create = new \WP_REST_Request( 'POST', '/carmilla/v1/api/payments/sessions' );
        $req_create->set_header( 'Content-Type', 'application/json' );
        $req_create->set_body( wp_json_encode( [
            'orderId'        => $oid,
            'providerId'     => 'zarinpal',
            'amount'         => 100, // tampered client amount
            'idempotencyKey' => "qa021_sess_{$mode}_" . bin2hex( random_bytes( 4 ) ),
        ] ) );
        $resp_create = $server->dispatch( $req_create );
        $sess_data   = (array) $resp_create->get_data();
        assert_p05_021(
            201 === $resp_create->get_status()
            && 250000 === (int) ( $sess_data['amount']['amountIrr'] ?? 0 )
            && $mode === (string) ( $sess_data['hostMode'] ?? '' ),
            "{$mode}: CheckoutSession ignores client amount and creates 250000 IRR intent under hostMode='{$mode}'"
        );

        $stoken    = (string) ( $sess_data['sessionToken'] ?? '' );
        $intent_id = (string) ( $sess_data['intentId'] ?? '' );

        $req_redir = new \WP_REST_Request( 'POST', '/carmilla/v1/api/payments/sessions/' . $stoken . '/redirect' );
        $req_redir->set_header( 'Content-Type', 'application/json' );
        $req_redir->set_body( wp_json_encode( [ 'initiateProvider' => true ] ) );
        $resp_redir = $server->dispatch( $req_redir );
        $redir_data = (array) $resp_redir->get_data();
        $cb_state   = (array) ( $redir_data['callbackState'] ?? [] );
        $auth_tok   = '';
        if ( preg_match( '/StartPay\/([^\/?]+)/', (string) ( $redir_data['checkoutUrl'] ?? '' ), $m ) ) {
            $auth_tok = rawurldecode( $m[1] );
        }
        assert_p05_021( 200 === $resp_redir->get_status() && '' !== $auth_tok, "{$mode}: Hosted redirect issued StartPay authority cleanly" );

        wp_set_current_user( 0 );
        $verify_calls = 0;
        $req_cb1      = new \WP_REST_Request( 'GET', '/carmilla/v1/api/payments/callback/zarinpal' );
        $req_cb1->set_query_params( [
            'sessionToken' => $stoken,
            'nonce'        => (string) ( $cb_state['nonce'] ?? '' ),
            'exp'          => (string) ( $cb_state['exp'] ?? '' ),
            'sig'          => (string) ( $cb_state['sig'] ?? '' ),
            'Authority'    => $auth_tok,
            'Status'       => 'OK',
            'format'       => 'json',
        ] );
        $resp_cb1 = $server->dispatch( $req_cb1 );
        $cb1_data = (array) $resp_cb1->get_data();
        assert_p05_021(
            200 === $resp_cb1->get_status()
            && true === ( $cb1_data['verified'] ?? false )
            && 1 === $verify_calls,
            "{$mode}: First callback executes S2S verify once and completes order"
        );

        // Replay identical callback -> must suppress duplicate without second S2S verify or duplicate financial_effect!
        $resp_cb2 = $server->dispatch( $req_cb1 );
        $cb2_data = (array) $resp_cb2->get_data();
        $fe_count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT financial_effects FROM `{$tables['intents']}` WHERE intent_id = %s", $intent_id ) );
        assert_p05_021(
            200 === $resp_cb2->get_status()
            && true === ( $cb2_data['duplicate'] ?? false )
            && 1 === $verify_calls
            && 1 === $fe_count,
            "{$mode}: Duplicate callback suppressed with zero extra S2S calls and financial_effects === 1"
        );

        // Wallet & ledger zero duplicate debit guard + outbox single-grant check
        require_once dirname( __DIR__ ) . '/inc/Payment/WalletService.php';
        $now_utc = gmdate( 'Y-m-d H:i:s' );
        $wpdb->suppress_errors( true );
        $wl1 = $wpdb->insert( $tables['wallet_ledger'], [
            'ledger_key'        => "qa021_wdeb_{$mode}",
            'user_id'           => $buyer_id,
            'delta_irr'         => -30000,
            'balance_after_irr' => 70000,
            'entry_type'        => 'DEBIT',
            'created_at'        => $now_utc,
        ] );
        $wl2 = $wpdb->insert( $tables['wallet_ledger'], [
            'ledger_key'        => "qa021_wdeb_{$mode}",
            'user_id'           => $buyer_id,
            'delta_irr'         => -30000,
            'balance_after_irr' => 40000,
            'entry_type'        => 'DEBIT',
            'created_at'        => $now_utc,
        ] );
        $wpdb->suppress_errors( false );
        $ob_dup = OutboxFulfillmentService::enqueue_grant_for_intent( $intent_id );
        assert_p05_021(
            false === WalletService::deduct_funds( $buyer_id, 30000, 'guard' )
            && false !== $wl1 && false === $wl2
            && ! is_wp_error( $ob_dup ) && ! empty( $ob_dup['duplicate'] ),
            "{$mode}: Zero duplicate debit (uniq_ledger_key & WalletService guard) and outbox single-grant enforced"
        );

        // 4. Turn OFF new sales (`commerce.core = false`, `commerce.payment = false`, and `zarinpal = DISABLED`)
        //    -> New checkout BLOCKED; Authorized post-sale order handling (status, refund/resolve, reconcile, CSV export) STILL WORKS!
        update_option( FeatureToggleService::FEATURES_OPTION, [
            'theme.base'       => true,
            'plugin.base'      => true,
            'commerce.core'    => false,
            'commerce.cart'    => false,
            'commerce.payment' => false,
        ], false );
        update_option( ProviderCapabilityRegistry::OPTION_PROVIDER_GATES, [
            'zarinpal' => [ 'gateStatus' => 'DISABLED' ],
        ], false );
        \Carmilla_Kernel::resolve_features();

        // 4a. Customer cannot create a NEW checkout session when new sales are disabled
        wp_set_current_user( $buyer_id );
        $req_new_blk = new \WP_REST_Request( 'POST', '/carmilla/v1/api/payments/sessions' );
        $req_new_blk->set_header( 'Content-Type', 'application/json' );
        $req_new_blk->set_body( wp_json_encode( [
            'orderId'        => $oid,
            'providerId'     => 'zarinpal',
            'idempotencyKey' => "qa021_newsales_off_{$mode}",
        ] ) );
        $resp_new_blk = $server->dispatch( $req_new_blk );
        assert_p05_021( 403 === $resp_new_blk->get_status(), "{$mode}: Disabling new sales strictly blocks new checkout sessions (403)" );

        // 4b. Customer CAN still inspect their existing owned payment session status
        $req_own_get  = new \WP_REST_Request( 'GET', '/carmilla/v1/api/payments/sessions/' . $stoken );
        $resp_own_get = $server->dispatch( $req_own_get );
        assert_p05_021(
            200 === $resp_own_get->get_status() && true === ( $resp_own_get->get_data()['paid'] ?? false ),
            "{$mode}: Existing buyer can still inspect previously paid session status after new sales turned off"
        );

        // 4c. Customer STILL blocked from admin refund/settlement endpoints (no bypass!)
        $req_cust_rf = new \WP_REST_Request( 'POST', '/carmilla/v1/api/admin/payments/refund' );
        $req_cust_rf->set_header( 'Content-Type', 'application/json' );
        $req_cust_rf->set_body( wp_json_encode( [ 'intentId' => $intent_id, 'amountIrr' => 250000, 'idempotencyKey' => 'bypass_try' ] ) );
        $resp_cust_rf = $server->dispatch( $req_cust_rf );
        assert_p05_021( in_array( $resp_cust_rf->get_status(), [ 401, 403 ], true ), "{$mode}: Non-admin stays blocked (403) from admin refund endpoint when sales disabled" );

        // 4d. Authorized admin CAN process refund/manual-review, reconcile, and export settlement CSV on existing order
        wp_set_current_user( $admin_id );

        $req_adm_rf = new \WP_REST_Request( 'POST', '/carmilla/v1/api/admin/payments/refund' );
        $req_adm_rf->set_header( 'Content-Type', 'application/json' );
        $req_adm_rf->set_body( wp_json_encode( [
            'intentId'       => $intent_id,
            'amountIrr'      => 250000,
            'idempotencyKey' => "qa021_rf_{$mode}",
            'reason'         => 'Post-sale refund after disabling new sales',
        ] ) );
        $resp_adm_rf = $server->dispatch( $req_adm_rf );
        $rf_data     = (array) $resp_adm_rf->get_data();
        $rf_id       = (string) ( $rf_data['refundId'] ?? '' );
        assert_p05_021(
            200 === $resp_adm_rf->get_status()
            && 'manual_review' === ( $rf_data['mode'] ?? '' )
            && '' !== $rf_id,
            "{$mode}: Authorized admin can initiate post-sale refund when new sales are OFF"
        );

        $req_adm_res = new \WP_REST_Request( 'POST', '/carmilla/v1/api/admin/payments/refunds/' . $rf_id . '/resolve' );
        $req_adm_res->set_header( 'Content-Type', 'application/json' );
        $req_adm_res->set_body( wp_json_encode( [
            'bankRef' => "BANK_021_{$mode}",
            'note'    => 'Completed offline settlement adjustment',
        ] ) );
        $resp_adm_res = $server->dispatch( $req_adm_res );
        assert_p05_021(
            200 === $resp_adm_res->get_status()
            && PaymentStateMachine::STATE_REFUNDED === ( $resp_adm_res->get_data()['intentStatus'] ?? '' ),
            "{$mode}: Authorized admin completes post-sale manual refund resolution -> REFUNDED when sales OFF"
        );

        $req_adm_exp  = new \WP_REST_Request( 'GET', '/carmilla/v1/api/admin/payments/settlements/export' );
        $resp_adm_exp = $server->dispatch( $req_adm_exp );
        assert_p05_021( 200 === $resp_adm_exp->get_status(), "{$mode}: Authorized admin can export settlement CSV when sales OFF" );

        $req_adm_rec = new \WP_REST_Request( 'POST', '/carmilla/v1/api/admin/payments/reconciliation/run' );
        $req_adm_rec->set_header( 'Content-Type', 'application/json' );
        $req_adm_rec->set_body( wp_json_encode( [ 'mode' => 'daily', 'windowDays' => 7 ] ) );
        $resp_adm_rec = $server->dispatch( $req_adm_rec );
        assert_p05_021( 200 === $resp_adm_rec->get_status(), "{$mode}: Authorized admin can run daily reconciliation when sales OFF" );
    }
} finally {
    remove_filter( 'pre_http_request', $zp_http_filter, 10 );
    wp_set_current_user( 0 );
    foreach ( $created_orders as $oid ) {
        wp_delete_post( $oid, true );
    }
    if ( $buyer_id > 0 ) {
        wp_delete_user( $buyer_id );
    }
    if ( $admin_id > 0 ) {
        wp_delete_user( $admin_id );
    }
    switch_theme( $orig_theme ?: 'carmilla-theme' );
    update_option( 'active_plugins', $orig_plugins );
    if ( null === $orig_claims ) { delete_option( 'carmilla_license_claims' ); } else { update_option( 'carmilla_license_claims', $orig_claims ); }
    if ( null === $orig_secrets ) { delete_option( 'carmilla_payment_secrets' ); } else { update_option( 'carmilla_payment_secrets', $orig_secrets ); }
    if ( null === $orig_gates ) { delete_option( 'carmilla_payment_provider_gates' ); } else { update_option( 'carmilla_payment_provider_gates', $orig_gates ); }
    if ( null === $orig_toggles ) { delete_option( FeatureToggleService::FEATURES_OPTION ); } else { update_option( FeatureToggleService::FEATURES_OPTION, $orig_toggles ); }
    \Carmilla_Kernel::reset_state();
}

echo "\nP05-QA-AUTO-021 MATRIX SUMMARY: {$passed} passed, {$failed} failed.\n";
exit( $failed > 0 ? 1 : 0 );
