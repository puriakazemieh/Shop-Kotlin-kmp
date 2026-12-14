<?php
/**
 * Real WordPress + Real WooCommerce + MariaDB Acceptance Suite for P05-PAYMENT-CODE-010
 *
 * Verifies ZarinPal v4 Provider end-to-end (request / StartPay / verify / inquiry + currency & amount match):
 * 1. request.json sends exact integer IRR amount + explicit currency='IRR' + merchant_id; returns StartPay URL
 * 2. HostedRedirectService with initiateProvider=true persists provider_authority and issues StartPay checkoutUrl
 * 3. verify.json delegates from CallbackVerifierService -> ZarinPalProvider::verify_payment(), verifying amount & currency
 * 4. inquiry.json checks status (VERIFIED / PAID / IN_BANK / FAILED / REVERSED) strictly as recovery/status query;
 *    PAID from inquiry NEVER replaces verify() or completes WC_Order without verify
 * 5. Admin REST endpoint POST /carmilla/v1/api/admin/payments/inquiry blocks non-admins (403)
 * 6. Identical single gateway + provider behavior across Theme-only, Plugin-only (TT4), and Co-install
 *
 * Run inside Docker:
 *   docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/test-zarinpal-provider-010.php
 */

declare(strict_types=1);
@ini_set( 'memory_limit', '256M' );

require_once '/var/www/html/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
require_once ABSPATH . 'wp-admin/includes/user.php';

$passed = 0;
$failed = 0;

function assert_p05_010( bool $cond, string $label ): void {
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
echo "  P05-PAYMENT-CODE-010: ZarinPalProvider (v4 Request/StartPay/Verify)\n";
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
$admin_u = 0;
$prod_id = 0;
$created_orders = [];
$http_stubs = [];

add_filter( 'pre_http_request', static function ( $pre, array $args, string $url ) use ( &$http_stubs ) {
    if ( strpos( $url, 'zarinpal.com' ) === false ) {
        return $pre;
    }
    $http_stubs['last_url']  = $url;
    $http_stubs['last_body'] = json_decode( (string) ( $args['body'] ?? '{}' ), true );
    if ( isset( $http_stubs['handler'] ) && is_callable( $http_stubs['handler'] ) ) {
        return call_user_func( $http_stubs['handler'], $url, $http_stubs['last_body'] );
    }
    return $pre;
}, 10, 3 );

try {
    if ( ! is_plugin_active( $woo_file ) && file_exists( WP_PLUGIN_DIR . '/' . $woo_file ) ) {
        activate_plugin( $woo_file );
    }

    assert_p05_010( class_exists( '\Carmilla\Core\Payment\ZarinPalProvider' ), 'ZarinPalProvider loaded in Shared Core' );

    if ( ! class_exists( '\Carmilla\Core\Payment\ZarinPalProvider' ) ) {
        echo "\nFATAL: ZarinPalProvider missing.\n";
        exit( 1 );
    }

    $make_user = static function ( string $login, string $role ): int {
        $u = get_user_by( 'login', $login );
        if ( $u ) {
            return (int) $u->ID;
        }
        $uid = wp_create_user( $login, 'Pass010!#2026', $login . '@synthetic.local' );
        ( new WP_User( $uid ) )->set_role( $role );
        return (int) $uid;
    };
    $user_a  = $make_user( 'qa010_buyer_a', 'customer' );
    $admin_u = $make_user( 'qa010_admin', 'administrator' );

    $p = new WC_Product_Simple();
    $p->set_name( 'QA010 ZarinPal Test Item' );
    $p->set_regular_price( '350000' );
    $p->set_status( 'publish' );
    $prod_id = $p->save();

    update_option( 'carmilla_license_claims', [
        'status'     => 'active',
        'site_url'   => get_site_url(),
        'expires_at' => time() + 86400,
        'skus'       => [ 'sku_theme_base', 'sku_plugin_base', 'sku_commerce' ],
    ] );
    update_option( 'carmilla_payment_secrets', [ 'zarinpal' => [ 'merchant_id' => '00000000-0000-0000-0000-000000000010' ] ], false );
    update_option( 'carmilla_payment_provider_gates', [ 'zarinpal' => [ 'gateStatus' => 'PASSED', 'sandbox' => true ] ], false );

    $run_mode_checks = static function ( string $mode ) use ( $user_a, $admin_u, $prod_id, $plugin_file, &$created_orders, &$http_stubs ) {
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
        $tables = \Carmilla\Core\Payment\PaymentSchemaMigration::get_table_names();

        $o = wc_create_order( [ 'customer_id' => $user_a ] );
        $o->add_product( wc_get_product( $prod_id ), 1 );
        $o->calculate_totals();
        $o->update_status( 'pending' );
        $o->save();
        $created_orders[] = $o->get_id();

        wp_set_current_user( $user_a );
        $req_c = new WP_REST_Request( 'POST', '/carmilla/v1/api/payments/sessions' );
        $req_c->set_header( 'content-type', 'application/json' );
        $req_c->set_header( 'Idempotency-Key', 'idem_010_' . $mode );
        $req_c->set_body( wp_json_encode( [ 'orderId' => $o->get_id(), 'providerId' => 'zarinpal' ] ) );
        $d_c       = $server->dispatch( $req_c )->get_data();
        $token     = (string) $d_c['sessionToken'];
        $amt_irr   = (int) $d_c['amount']['amountIrr'];

        // 1. Hosted redirect with initiateProvider=true calls ZarinPal v4 request.json & builds StartPay URL
        $auth_code = 'A0000000000000000000000000000010' . substr( $mode, 0, 3 );
        $http_stubs['handler'] = static function ( string $url, array $body ) use ( $auth_code ) {
            if ( strpos( $url, '/pg/v4/payment/request.json' ) !== false ) {
                return [
                    'response' => [ 'code' => 200, 'message' => 'OK' ],
                    'body'     => wp_json_encode( [
                        'data'   => [ 'code' => 100, 'message' => 'Success', 'authority' => $auth_code ],
                        'errors' => [],
                    ] ),
                ];
            }
            return [ 'response' => [ 'code' => 404 ], 'body' => '{}' ];
        };

        $req_r = new WP_REST_Request( 'POST', '/carmilla/v1/api/payments/sessions/' . $token . '/redirect' );
        $req_r->set_header( 'content-type', 'application/json' );
        $req_r->set_body( wp_json_encode( [ 'initiateProvider' => true ] ) );
        $res_r = $server->dispatch( $req_r );
        $d_r   = $res_r->get_data();
        $cb    = $d_r['callbackState'] ?? [];

        assert_p05_010( 200 === $res_r->get_status(), "{$mode}: Redirect + ZarinPal v4 request succeeds" );
        assert_p05_010( strpos( (string) ( $http_stubs['last_url'] ?? '' ), 'sandbox.zarinpal.com/pg/v4/payment/request.json' ) !== false, "{$mode}: Called official ZarinPal v4 request endpoint" );
        assert_p05_010( $amt_irr === (int) ( $http_stubs['last_body']['amount'] ?? 0 ) && 'IRR' === ( $http_stubs['last_body']['currency'] ?? '' ), "{$mode}: Sent exact integer IRR amount ({$amt_irr}) and explicit currency=IRR" );
        assert_p05_010( 'https://sandbox.zarinpal.com/pg/StartPay/' . $auth_code === ( $d_r['checkoutUrl'] ?? '' ), "{$mode}: checkoutUrl uses canonical StartPay/{authority}" );

        // 2. Inquiry reports PAID (paid at bank, NOT yet verified) -> must NOT mark WC_Order paid!
        $http_stubs['handler'] = static function ( string $url, array $body ) {
            if ( strpos( $url, '/pg/v4/payment/inquiry.json' ) !== false ) {
                return [
                    'response' => [ 'code' => 200, 'message' => 'OK' ],
                    'body'     => wp_json_encode( [ 'data' => [ 'status' => 'PAID', 'code' => 100 ] ] ),
                ];
            }
            return [ 'response' => [ 'code' => 404 ], 'body' => '{}' ];
        };

        // Non-admin rejected from admin inquiry endpoint
        $req_inq_cust = new WP_REST_Request( 'POST', '/carmilla/v1/api/admin/payments/inquiry' );
        $req_inq_cust->set_header( 'content-type', 'application/json' );
        $req_inq_cust->set_body( wp_json_encode( [ 'sessionToken' => $token ] ) );
        assert_p05_010( 403 === $server->dispatch( $req_inq_cust )->get_status(), "{$mode}: Customer blocked from admin inquiry endpoint (403)" );

        wp_set_current_user( $admin_u );
        $req_inq_adm = new WP_REST_Request( 'POST', '/carmilla/v1/api/admin/payments/inquiry' );
        $req_inq_adm->set_header( 'content-type', 'application/json' );
        $req_inq_adm->set_body( wp_json_encode( [ 'sessionToken' => $token ] ) );
        $res_inq = $server->dispatch( $req_inq_adm );
        $d_inq   = $res_inq->get_data();
        $o_pre   = wc_get_order( $o->get_id() );

        assert_p05_010( 200 === $res_inq->get_status() && 'PAID' === ( $d_inq['providerStatus'] ?? '' ) && true === ( $d_inq['paidNotVerified'] ?? false ), "{$mode}: Inquiry detects PAID (unverified) status cleanly" );
        assert_p05_010( $o_pre instanceof \WC_Order && ! $o_pre->is_paid(), "{$mode}: Inquiry PAID never marks WC_Order paid without S2S verify" );

        // 3. Callback with mismatched Authority blocked cleanly
        wp_set_current_user( 0 );
        $req_bad_auth = new WP_REST_Request( 'GET', '/carmilla/v1/api/payments/callback/zarinpal' );
        $req_bad_auth->set_query_params( [
            'sessionToken' => $token,
            'Status'       => 'OK',
            'Authority'    => 'A_WRONG_AUTH',
            'nonce'        => (string) $cb['nonce'],
            'exp'          => (string) $cb['exp'],
            'sig'          => (string) $cb['sig'],
            'format'       => 'json',
        ] );
        assert_p05_010( 403 === $server->dispatch( $req_bad_auth )->get_status(), "{$mode}: Mismatched Authority rejected (403)" );

        // 4. Real S2S ZarinPal verify.json through ZarinPalProvider completes WC_Order cleanly
        $http_stubs['handler'] = static function ( string $url, array $body ) use ( $o ) {
            if ( strpos( $url, '/pg/v4/payment/verify.json' ) !== false ) {
                return [
                    'response' => [ 'code' => 200, 'message' => 'OK' ],
                    'body'     => wp_json_encode( [
                        'data'   => [
                            'code'     => 100,
                            'message'  => 'Verified',
                            'ref_id'   => 987654321 + $o->get_id(),
                            'card_pan' => '603799******1234',
                        ],
                        'errors' => [],
                    ] ),
                ];
            }
            return [ 'response' => [ 'code' => 404 ], 'body' => '{}' ];
        };

        $req_ok = new WP_REST_Request( 'GET', '/carmilla/v1/api/payments/callback/zarinpal' );
        $req_ok->set_query_params( [
            'sessionToken' => $token,
            'Status'       => 'OK',
            'Authority'    => $auth_code,
            'nonce'        => (string) $cb['nonce'],
            'exp'          => (string) $cb['exp'],
            'sig'          => (string) $cb['sig'],
            'format'       => 'json',
        ] );
        $res_ok   = $server->dispatch( $req_ok );
        $d_ok     = $res_ok->get_data();
        $o_after  = wc_get_order( $o->get_id() );

        assert_p05_010( 200 === $res_ok->get_status() && true === ( $d_ok['verified'] ?? false ), "{$mode}: ZarinPalProvider S2S verify succeeds (code 100)" );
        assert_p05_010( $amt_irr === (int) ( $http_stubs['last_body']['amount'] ?? 0 ) && 'IRR' === ( $http_stubs['last_body']['currency'] ?? '' ), "{$mode}: Verify sent DB-authoritative amount & currency=IRR" );
        assert_p05_010( $o_after instanceof \WC_Order && $o_after->is_paid(), "{$mode}: WC_Order marked paid after ZarinPalProvider verify" );

        // 5. Verify Woo gateway adapter WC_Gateway_Carmilla_ZarinPal registers once cleanly
        WC()->payment_gateways()->init();
        $gws = WC()->payment_gateways()->payment_gateways();
        assert_p05_010( isset( $gws['zarinpal'] ) && $gws['zarinpal'] instanceof \Carmilla\Core\Payment\WC_Gateway_Carmilla_ZarinPal, "{$mode}: Woo gateway WC_Gateway_Carmilla_ZarinPal registered cleanly" );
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

echo "\nP05-PAYMENT-CODE-010: {$passed} passed, {$failed} failed.\n";
exit( $failed > 0 ? 1 : 0 );
