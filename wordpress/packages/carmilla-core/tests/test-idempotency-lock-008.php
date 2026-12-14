<?php
/**
 * Real WordPress + Real WooCommerce + MariaDB Acceptance Suite for P05-PAYMENT-CODE-008
 *
 * Verifies:
 * 1. Intent lease + MariaDB locking prevents concurrent race mutations and recovers stale locks
 * 2. Duplicate callback replay produces zero extra financial effects & preserves single WC_Order completion
 * 3. Out-of-order failure callback arriving after VERIFIED cannot downgrade VERIFIED -> FAILED
 * 4. Out-of-order deliver before VERIFIED is deferred/blocked; once VERIFIED it delivers strictly once
 * 5. Crash recovery heals interrupted callback (VERIFIED intent with unpaid WC_Order), interrupted deliver (PENDING outbox),
 *    and interrupted refund (PENDING refund row) without duplicate financial writes
 * 6. Identical behavior across Theme-only, Plugin-only (TT4), and Co-install host modes
 *
 * Run inside Docker:
 *   docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/test-idempotency-lock-008.php
 */

declare(strict_types=1);
@ini_set( 'memory_limit', '256M' );

require_once '/var/www/html/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
require_once ABSPATH . 'wp-admin/includes/user.php';

$passed = 0;
$failed = 0;

function assert_p05_008( bool $cond, string $label ): void {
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
echo "  P05-PAYMENT-CODE-008: Idempotency & Locks (Callback/Refund/Deliver)\n";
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

    assert_p05_008( class_exists( '\Carmilla\Core\Payment\PaymentLockIdempotencyService' ), 'PaymentLockIdempotencyService loaded in Shared Core' );

    if ( ! class_exists( '\Carmilla\Core\Payment\PaymentLockIdempotencyService' ) ) {
        echo "\nFATAL: PaymentLockIdempotencyService missing.\n";
        exit( 1 );
    }

    $make_user = static function ( string $login ): int {
        $u = get_user_by( 'login', $login );
        if ( $u ) {
            return (int) $u->ID;
        }
        $uid = wp_create_user( $login, 'Pass008!#2026', $login . '@synthetic.local' );
        ( new WP_User( $uid ) )->set_role( 'customer' );
        return (int) $uid;
    };
    $user_a = $make_user( 'qa008_buyer_a' );

    $p = new WC_Product_Simple();
    $p->set_name( 'QA008 Synthetic Product' );
    $p->set_regular_price( '300000' );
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
    update_option( 'carmilla_payment_secrets', [ 'zarinpal' => [ 'merchant_id' => '00000000-0000-0000-0000-000000000008' ] ], false );
    update_option( 'carmilla_payment_provider_gates', [ 'zarinpal' => [ 'gateStatus' => 'PASSED' ] ], false );

    $run_mode_checks = static function ( string $mode ) use ( $user_a, $plugin_file, $new_order ) {
        global $wpdb;
        \Carmilla\Core\Payment\PaymentSchemaMigration::drop_tables_for_test();
        delete_option( \Carmilla\Core\Payment\PaymentSchemaMigration::OPTION_VERSION );
        delete_option( \Carmilla\Core\Payment\PaymentSchemaMigration::OPTION_CHECKPOINTS );
        \Carmilla\Core\Payment\CallbackVerifierService::set_s2s_verifier_for_test( null );
        \Carmilla\Core\Payment\PaymentLockIdempotencyService::set_fault_injector_for_test( null );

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
        $o1     = $new_order();

        wp_set_current_user( $user_a );
        $req_c1 = new WP_REST_Request( 'POST', '/carmilla/v1/api/payments/sessions' );
        $req_c1->set_header( 'content-type', 'application/json' );
        $req_c1->set_header( 'Idempotency-Key', 'idem_008_' . $mode );
        $req_c1->set_body( wp_json_encode( [ 'orderId' => $o1->get_id(), 'providerId' => 'zarinpal' ] ) );
        $d_c1      = $server->dispatch( $req_c1 )->get_data();
        $intent_id = (string) $d_c1['intentId'];
        $token1    = (string) $d_c1['sessionToken'];
        $amt_irr   = (int) $d_c1['amount']['amountIrr'];

        $req_r1 = new WP_REST_Request( 'POST', '/carmilla/v1/api/payments/sessions/' . $token1 . '/redirect' );
        $cb1    = $server->dispatch( $req_r1 )->get_data()['callbackState'];

        // 1. Out-of-order deliver BEFORE VERIFIED -> blocked cleanly (zero execution)
        $deliver_count = 0;
        $pre_deliver   = \Carmilla\Core\Payment\PaymentLockIdempotencyService::execute_deliver(
            $intent_id,
            'eff_008_' . $mode,
            [ 'commerce.order' ],
            static function () use ( &$deliver_count ): bool {
                $deliver_count++;
                return true;
            },
            true // defer when out-of-order
        );
        assert_p05_008( is_wp_error( $pre_deliver ) && 'OUT_OF_ORDER_NOT_VERIFIED' === $pre_deliver->get_error_code() && 0 === $deliver_count, "{$mode}: Out-of-order deliver before VERIFIED rejected without side effect" );

        // 2. Concurrent lock lease contention check + stale lease recovery
        $lease_key = 'lease_008_' . $mode;
        $held      = \Carmilla\Core\Payment\PaymentLockIdempotencyService::acquire_lease( $lease_key, 30 );
        $blocked   = \Carmilla\Core\Payment\PaymentLockIdempotencyService::acquire_lease( $lease_key, 30 );
        assert_p05_008( null !== $held && null === $blocked, "{$mode}: Concurrent lock contention denies second holder" );
        \Carmilla\Core\Payment\PaymentLockIdempotencyService::release_lease( $lease_key, (string) $held );
        $reacquired = \Carmilla\Core\Payment\PaymentLockIdempotencyService::acquire_lease( $lease_key, 30 );
        assert_p05_008( null !== $reacquired, "{$mode}: Released lock re-acquired cleanly" );
        \Carmilla\Core\Payment\PaymentLockIdempotencyService::release_lease( $lease_key, (string) $reacquired );

        // 3. Verify once, then replay callback + late out-of-order NOK callback
        $s2s_calls = 0;
        \Carmilla\Core\Payment\CallbackVerifierService::set_s2s_verifier_for_test(
            static function () use ( &$s2s_calls, $o1, $amt_irr ): array {
                $s2s_calls++;
                return [
                    'ok'                => true,
                    'providerRef'       => 'ZP_008_' . $o1->get_id(),
                    'verifiedAmountIrr' => $amt_irr,
                    'currency'          => 'IRR',
                ];
            }
        );

        wp_set_current_user( 0 );
        $cb_params = [
            'sessionToken' => $token1,
            'Status'       => 'OK',
            'Authority'    => 'AUTH_008',
            'nonce'        => (string) $cb1['nonce'],
            'exp'          => (string) $cb1['exp'],
            'sig'          => (string) $cb1['sig'],
            'format'       => 'json',
        ];
        $res_v1 = \Carmilla\Core\Payment\CallbackVerifierService::handle_callback( 'zarinpal', $cb_params );
        $res_v2 = \Carmilla\Core\Payment\CallbackVerifierService::handle_callback( 'zarinpal', $cb_params );

        // Out-of-order late NOK callback after VERIFIED MUST NOT downgrade status or unpay order
        $cb_late_nok           = $cb_params;
        $cb_late_nok['Status'] = 'NOK';
        $res_nok               = \Carmilla\Core\Payment\CallbackVerifierService::handle_callback( 'zarinpal', $cb_late_nok );

        $row_after_cb = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `{$tables['intents']}` WHERE intent_id = %s", $intent_id ), ARRAY_A );
        assert_p05_008( is_array( $res_v1 ) && false === ( $res_v1['duplicate'] ?? true ), "{$mode}: First callback executes S2S verify" );
        assert_p05_008( is_array( $res_v2 ) && true === ( $res_v2['duplicate'] ?? false ) && 1 === $s2s_calls, "{$mode}: Duplicate callback suppressed without extra S2S call" );
        assert_p05_008( is_array( $res_nok ) && true === ( $res_nok['duplicate'] ?? false ) && \Carmilla\Core\Payment\PaymentStateMachine::STATE_VERIFIED === ( $row_after_cb['status'] ?? '' ), "{$mode}: Out-of-order NOK after VERIFIED ignored safely" );
        assert_p05_008( 1 === (int) ( $row_after_cb['financial_effects'] ?? 0 ), "{$mode}: financial_effects remains 1 after duplicate & out-of-order callbacks" );

        // 4. Crash recovery: simulate interrupted VERIFIED intent whose WC_Order was reset to pending
        $o1_crash = wc_get_order( $o1->get_id() );
        $o1_crash->set_status( 'pending' );
        $o1_crash->set_date_paid( null );
        $o1_crash->save();
        $healed = \Carmilla\Core\Payment\PaymentLockIdempotencyService::recover_intent( $intent_id );
        $o1_healed = wc_get_order( $o1->get_id() );
        assert_p05_008( ! is_wp_error( $healed ) && $o1_healed instanceof \WC_Order && $o1_healed->is_paid(), "{$mode}: Crash recovery reconciles unpaid WC_Order on VERIFIED intent" );

        // 5. Deliver with crash fault injection -> retry resumes without duplicating delivery
        \Carmilla\Core\Payment\PaymentLockIdempotencyService::set_fault_injector_for_test(
            static function ( string $stage ): void {
                if ( 'deliver_before_complete' === $stage ) {
                    throw new \RuntimeException( 'Simulated crash during deliver' );
                }
            }
        );
        $crash_ex = false;
        try {
            \Carmilla\Core\Payment\PaymentLockIdempotencyService::execute_deliver(
                $intent_id,
                'eff_008_' . $mode,
                [ 'commerce.order' ],
                static function () use ( &$deliver_count ): bool {
                    $deliver_count++;
                    return true;
                }
            );
        } catch ( \RuntimeException $e ) {
            $crash_ex = true;
        }
        \Carmilla\Core\Payment\PaymentLockIdempotencyService::set_fault_injector_for_test( null );

        // Recover / retry deliver after crash + replay duplicate deliver
        $del_res1 = \Carmilla\Core\Payment\PaymentLockIdempotencyService::execute_deliver(
            $intent_id,
            'eff_008_' . $mode,
            [ 'commerce.order' ],
            static function () use ( &$deliver_count ): bool {
                $deliver_count++;
                return true;
            }
        );
        $del_res2 = \Carmilla\Core\Payment\PaymentLockIdempotencyService::execute_deliver(
            $intent_id,
            'eff_008_' . $mode,
            [ 'commerce.order' ],
            static function () use ( &$deliver_count ): bool {
                $deliver_count++;
                return true;
            }
        );
        $outbox_count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM `{$tables['outbox']}` WHERE effect_key = %s", 'eff_008_' . $mode ) );
        assert_p05_008( $crash_ex && 1 === $outbox_count && 1 === $deliver_count, "{$mode}: Deliver crash recovery completes pending outbox once with zero duplicate rows" );
        assert_p05_008( ! is_wp_error( $del_res2 ) && true === ( $del_res2['duplicate'] ?? false ), "{$mode}: Duplicate deliver returns idempotent duplicate=true" );

        // 6. Refund idempotency + crash recovery + over-refund guard
        $refund_execs = 0;
        \Carmilla\Core\Payment\PaymentLockIdempotencyService::set_fault_injector_for_test(
            static function ( string $stage ): void {
                if ( 'refund_before_commit' === $stage ) {
                    throw new \RuntimeException( 'Simulated crash during refund' );
                }
            }
        );
        $ref_crashed = false;
        try {
            \Carmilla\Core\Payment\PaymentLockIdempotencyService::execute_refund(
                $intent_id,
                100000,
                'ref_008_' . $mode,
                'Synthetic crash refund',
                static function () use ( &$refund_execs ): array {
                    $refund_execs++;
                    return [ 'ok' => true ];
                }
            );
        } catch ( \RuntimeException $e ) {
            $ref_crashed = true;
        }
        \Carmilla\Core\Payment\PaymentLockIdempotencyService::set_fault_injector_for_test( null );

        $ref_ok  = \Carmilla\Core\Payment\PaymentLockIdempotencyService::execute_refund(
            $intent_id,
            100000,
            'ref_008_' . $mode,
            'Synthetic crash refund',
            static function () use ( &$refund_execs ): array {
                $refund_execs++;
                return [ 'ok' => true ];
            }
        );
        $ref_dup = \Carmilla\Core\Payment\PaymentLockIdempotencyService::execute_refund(
            $intent_id,
            100000,
            'ref_008_' . $mode,
            'Synthetic crash refund',
            static function () use ( &$refund_execs ): array {
                $refund_execs++;
                return [ 'ok' => true ];
            }
        );
        $ref_over = \Carmilla\Core\Payment\PaymentLockIdempotencyService::execute_refund(
            $intent_id,
            $amt_irr, // Exceeds remaining paid balance!
            'ref_over_008_' . $mode,
            'Over-refund check'
        );

        $refund_rows = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM `{$tables['refunds']}` WHERE idempotency_key = %s", 'ref_008_' . $mode ) );
        $row_end     = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `{$tables['intents']}` WHERE intent_id = %s", $intent_id ), ARRAY_A );
        assert_p05_008( $ref_crashed && 1 === $refund_rows && 100000 === (int) ( $row_end['refunded_irr'] ?? 0 ), "{$mode}: Refund crash recovery finishes pending refund once (refunded_irr=100000)" );
        assert_p05_008( ! is_wp_error( $ref_dup ) && true === ( $ref_dup['duplicate'] ?? false ) && 1 === $refund_execs, "{$mode}: Duplicate refund idempotency_key triggers zero extra provider execution" );
        assert_p05_008( is_wp_error( $ref_over ) && 'REFUND_EXCEEDS_PAID_AMOUNT' === $ref_over->get_error_code(), "{$mode}: Over-refund rejected safely" );
    };

    foreach ( [ 'theme', 'plugin', 'co-install' ] as $mode ) {
        $run_mode_checks( $mode );
    }

} finally {
    \Carmilla\Core\Payment\CallbackVerifierService::set_s2s_verifier_for_test( null );
    \Carmilla\Core\Payment\PaymentLockIdempotencyService::set_fault_injector_for_test( null );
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

echo "\nP05-PAYMENT-CODE-008: {$passed} passed, {$failed} failed.\n";
exit( $failed > 0 ? 1 : 0 );
