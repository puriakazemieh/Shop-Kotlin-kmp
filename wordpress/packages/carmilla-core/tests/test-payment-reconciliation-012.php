<?php
/**
 * Integration & Recovery Verification Suite for P05-PAYMENT-OPS-012:
 * Near-real-time & Daily Payment Reconciliation, Pending Recovery & Mismatch Queue.
 *
 * Run inside WordPress Docker container from Plugin AND Theme hosts:
 *   docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/test-payment-reconciliation-012.php
 *   docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/themes/carmilla-theme/packages/carmilla-core/tests/test-payment-reconciliation-012.php
 */

declare(strict_types=1);

define( 'WP_USE_THEMES', false );
require_once '/var/www/html/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
require_once ABSPATH . 'wp-admin/includes/user.php';

use Carmilla\Core\Payment\PaymentReconciliationService;
use Carmilla\Core\Payment\PaymentSchemaMigration;
use Carmilla\Core\Payment\PaymentStateMachine;
use Carmilla\Core\Payment\ProviderCapabilityRegistry;

if ( ! function_exists( 'carmilla_test_assert_012' ) ) {
    function carmilla_test_assert_012( bool $condition, string $message ): void {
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

carmilla_test_assert_012(
    class_exists( PaymentReconciliationService::class ),
    'PaymentReconciliationService class is loaded'
);

PaymentSchemaMigration::ensure_schema();
PaymentReconciliationService::ensure_mismatch_table();

if ( ! class_exists( 'WC_Payment_Gateway' ) || ! function_exists( 'wc_create_order' ) ) {
    fwrite( STDERR, "FAIL: WooCommerce must be active in test container.\n" );
    exit( 1 );
}

$zp_calls       = [];
$fail_transient = false;
$run_seq        = random_int( 100000, 999999 );
$zp_filter      = static function ( $preempt, $args, $url ) use ( &$zp_calls, &$fail_transient, &$run_seq ) {
    if ( false === strpos( (string) $url, 'zarinpal.com' ) ) {
        return $preempt;
    }
    $body       = json_decode( (string) ( $args['body'] ?? '' ), true );
    $body       = is_array( $body ) ? $body : [];
    $zp_calls[] = [ 'url' => (string) $url, 'body' => $body ];
    $auth       = (string) ( $body['authority'] ?? '' );

    if ( $fail_transient && false !== strpos( $auth, 'RETRY' ) ) {
        return new \WP_Error( 'http_request_failed', 'Temporary network timeout' );
    }

    if ( false !== strpos( (string) $url, '/pg/v4/payment/inquiry.json' ) ) {
        if ( false !== strpos( $auth, 'FAILED' ) ) {
            return [
                'headers'  => [],
                'body'     => wp_json_encode( [ 'data' => [ 'code' => 100, 'status' => 'FAILED' ] ] ),
                'response' => [ 'code' => 200, 'message' => 'OK' ],
            ];
        }
        return [
            'headers'  => [],
            'body'     => wp_json_encode( [ 'data' => [ 'code' => 100, 'status' => 'PAID' ] ] ),
            'response' => [ 'code' => 200, 'message' => 'OK' ],
        ];
    }

    if ( false !== strpos( (string) $url, '/pg/v4/payment/verify.json' ) ) {
        if ( false !== strpos( $auth, 'PAIDONLY' ) ) {
            return [
                'headers'  => [],
                'body'     => wp_json_encode( [ 'data' => [ 'code' => -51 ] ] ),
                'response' => [ 'code' => 200, 'message' => 'OK' ],
            ];
        }
        $run_seq++;
        return [
            'headers'  => [],
            'body'     => wp_json_encode( [ 'data' => [ 'code' => 100, 'ref_id' => $run_seq, 'card_pan' => '603799******0012' ] ] ),
            'response' => [ 'code' => 200, 'message' => 'OK' ],
        ];
    }

    return $preempt;
};
add_filter( 'pre_http_request', $zp_filter, 10, 3 );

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
    'zarinpal' => [ 'merchant_id' => '11111111-1111-1111-1111-111111111111' ],
], false );
update_option( ProviderCapabilityRegistry::OPTION_PROVIDER_GATES, [
    'zarinpal' => [ 'gateStatus' => 'PASSED', 'sandbox' => true ],
], false );

$uid = wp_create_user( 'p05_012_u_' . wp_generate_password( 6, false ), 'Pass#123456', 'p05_012_u_' . time() . '@example.test' );
$adm = wp_create_user( 'p05_012_a_' . wp_generate_password( 6, false ), 'Pass#123456', 'p05_012_a_' . time() . '@example.test' );
( new \WP_User( $adm ) )->set_role( 'administrator' );

global $wpdb;
$tables          = PaymentSchemaMigration::get_table_names();
$mismatch_table  = PaymentReconciliationService::get_mismatch_table_name();
$created_orders  = [];
$created_intents = [];
$created_keys    = [];

$exit_code = 0;
try {
    // Clean up any leftover rows from aborted runs of this test suite
    $wpdb->query( "DELETE FROM `{$tables['outbox']}` WHERE intent_id LIKE 'pi_012_%'" );
    $wpdb->query( "DELETE FROM `{$tables['refunds']}` WHERE intent_id LIKE 'pi_012_%'" );
    $wpdb->query( "DELETE FROM `{$tables['events']}` WHERE intent_id LIKE 'pi_012_%'" );
    $wpdb->query( "DELETE FROM `{$tables['intents']}` WHERE intent_id LIKE 'pi_012_%'" );

    // Verify singular cron registration hooks
    carmilla_test_assert_012(
        false !== wp_next_scheduled( PaymentReconciliationService::CRON_HOOK_NEAR_RT )
        && false !== wp_next_scheduled( PaymentReconciliationService::CRON_HOOK_DAILY ),
        'Near-real-time and daily cron events are scheduled once'
    );

    $make_intent = static function ( string $tag, string $status, string $authority, int $toman = 10000, bool $mark_order_paid = false, ?int $override_order_toman = null ) use ( $uid, &$created_orders, &$created_intents, $wpdb, $tables ): array {
        $order = wc_create_order( [ 'customer_id' => $uid ] );
        $order->set_currency( 'IRT' );
        $order->set_total( (string) ( $override_order_toman ?? $toman ) );
        $order->set_payment_method( 'zarinpal' );
        $order->save();
        if ( $mark_order_paid ) {
            $order->payment_complete( 'wc_ref_' . $tag );
        }
        $oid = (int) $order->get_id();
        $created_orders[] = $oid;

        $iid = 'pi_012_' . $tag . '_' . bin2hex( random_bytes( 4 ) );
        $created_intents[] = $iid;
        $now = gmdate( 'Y-m-d H:i:s', time() - 300 );

        $wpdb->insert(
            $tables['intents'],
            [
                'intent_id'          => $iid,
                'idempotency_key'    => 'idem_' . $iid,
                'order_id'           => $oid,
                'user_id'            => $uid,
                'provider_id'        => 'zarinpal',
                'host_mode'          => 'test',
                'amount_irr'         => $toman * 10,
                'refunded_irr'       => 0,
                'currency'           => 'IRR',
                'status'             => $status,
                'provider_authority' => $authority,
                'provider_ref'       => PaymentStateMachine::isVerifiedOrBeyond( $status ) ? 'ref_' . $iid : null,
                'session_token'      => 'sess_' . $iid,
                'financial_effects'  => PaymentStateMachine::isVerifiedOrBeyond( $status ) ? 1 : 0,
                'created_at'         => $now,
                'updated_at'         => $now,
            ]
        );
        return [ 'intent_id' => $iid, 'order_id' => $oid, 'amount_irr' => $toman * 10 ];
    };

    // Case 1: Dropped callback in PENDING_REDIRECT where gateway PAID -> near-RT recovers via S2S verify.json (NOT inquiry alone!)
    $c1 = $make_intent( 'drop_cb', PaymentStateMachine::STATE_PENDING_REDIRECT, 'A00000000000000000000000000000120001', 15000 );
    $zp_calls = [];
    $near1 = PaymentReconciliationService::run_near_realtime_reconciliation( [ 'min_age_seconds' => 0 ] );
    carmilla_test_assert_012( ! empty( $near1['ok'] ) && (int) ( $near1['recoveredPendingCount'] ?? 0 ) >= 1, 'Near-real-time recovery heals PENDING_REDIRECT intent with PAID inquiry' );
    $verify_called = false;
    foreach ( $zp_calls as $call ) {
        if ( false !== strpos( $call['url'], '/pg/v4/payment/verify.json' ) && ( $call['body']['authority'] ?? '' ) === 'A00000000000000000000000000000120001' ) {
            $verify_called = true;
        }
    }
    carmilla_test_assert_012( $verify_called, 'Recovery runs authoritative verify.json rather than trusting inquiry status alone' );
    $o1 = wc_get_order( $c1['order_id'] );
    $row1 = $wpdb->get_row( $wpdb->prepare( "SELECT status FROM `{$tables['intents']}` WHERE intent_id = %s", $c1['intent_id'] ), ARRAY_A );
    $outbox1 = $wpdb->get_row( $wpdb->prepare( "SELECT status FROM `{$tables['outbox']}` WHERE intent_id = %s", $c1['intent_id'] ), ARRAY_A );
    carmilla_test_assert_012(
        $o1 instanceof \WC_Order
        && $o1->is_paid()
        && PaymentStateMachine::isVerifiedOrBeyond( (string) ( $row1['status'] ?? '' ) )
        && 'PROCESSED' === ( $outbox1['status'] ?? '' ),
        'Recovered intent marks WC_Order paid and completes delivery outbox'
    );

    // Case 2: Retry resilience on transient network outage (no silent drop!)
    $fail_transient = true;
    $c2 = $make_intent( 'retry', PaymentStateMachine::STATE_PENDING_REDIRECT, 'A00000000000000000000000000RETRY0002', 11000 );
    $near2a = PaymentReconciliationService::run_near_realtime_reconciliation( [ 'min_age_seconds' => 0 ] );
    $row2a  = $wpdb->get_row( $wpdb->prepare( "SELECT status FROM `{$tables['intents']}` WHERE intent_id = %s", $c2['intent_id'] ), ARRAY_A );
    carmilla_test_assert_012( PaymentStateMachine::STATE_PENDING_REDIRECT === ( $row2a['status'] ?? '' ) && (int) ( $near2a['retryDeferredCount'] ?? 0 ) >= 1, 'Transient timeout keeps PENDING_REDIRECT alive for retry (no silent drop)' );
    $fail_transient = false;
    $near2b = PaymentReconciliationService::run_near_realtime_reconciliation( [ 'min_age_seconds' => 0 ] );
    $o2 = wc_get_order( $c2['order_id'] );
    carmilla_test_assert_012( $o2 instanceof \WC_Order && $o2->is_paid(), 'Subsequent reconciliation retry recovers deferred pending payment' );

    // Case 3: Crash-recovery on VERIFIED intent with unpaid WC_Order + DEAD_LETTER outbox -> healed / mismatch queued
    $c3 = $make_intent( 'verified_unpaid', PaymentStateMachine::STATE_VERIFIED, 'A00000000000000000000000000000120003', 12000, false );
    $wpdb->insert(
        $tables['outbox'],
        [
            'effect_key'   => 'dead_' . $c3['intent_id'],
            'intent_id'    => $c3['intent_id'],
            'effect_type'  => 'ENTITLEMENT_GRANT',
            'payload_json' => '{"courses":[1]}',
            'status'       => 'DEAD_LETTER',
            'attempts'     => 5,
            'created_at'   => gmdate( 'Y-m-d H:i:s' ),
            'processed_at' => null,
        ]
    );
    $created_keys[] = 'outbox_dead_letter:dead_' . $c3['intent_id'];
    $near3 = PaymentReconciliationService::run_near_realtime_reconciliation( [ 'min_age_seconds' => 0 ] );
    $o3 = wc_get_order( $c3['order_id'] );
    carmilla_test_assert_012( $o3 instanceof \WC_Order && $o3->is_paid(), 'Near-RT reconciliation repairs unpaid WC_Order for VERIFIED intent' );

    // Case 4: Daily reconciliation detects financial & state mismatches (no silent loss!)
    // 4a) Gateway FAILED while WC_Order is paid
    $c4a = $make_intent( 'paid_gw_fail', PaymentStateMachine::STATE_PENDING_REDIRECT, 'A000000000000000000000000000FAILED04', 18000, true );
    $created_keys[] = 'paid_order_gateway_failed:' . $c4a['intent_id'];
    // 4b) Order total drifted vs intent amount_irr
    $c4b = $make_intent( 'amt_drift', PaymentStateMachine::STATE_DELIVERED, 'A00000000000000000000000000000120005', 25000, true, 19000 );
    $created_keys[] = 'daily_order_amount_mismatch:' . $c4b['intent_id'];
    // 4c) Stuck PENDING refund row
    $wpdb->insert(
        $tables['refunds'],
        [
            'refund_id'       => 'rf_stuck_' . $c4b['intent_id'],
            'idempotency_key' => 'idem_rf_stuck_' . $c4b['intent_id'],
            'intent_id'       => $c4b['intent_id'],
            'amount_irr'      => 10000,
            'status'          => 'PENDING',
            'reason'          => 'stuck worker',
            'created_at'      => gmdate( 'Y-m-d H:i:s', time() - 1800 ),
        ]
    );
    $created_keys[] = 'stuck_pending_refund:rf_stuck_' . $c4b['intent_id'];

    PaymentReconciliationService::run_near_realtime_reconciliation( [ 'min_age_seconds' => 0 ] );
    $daily = PaymentReconciliationService::run_daily_reconciliation( [ 'window_days' => 1 ] );
    carmilla_test_assert_012( ! empty( $daily['ok'] ), 'Daily reconciliation completes cleanly' );

    $open_mismatches = PaymentReconciliationService::list_mismatches( 'OPEN', 100 );
    $found_keys = array_column( $open_mismatches, 'mismatchKey' );
    foreach ( $created_keys as $ek ) {
        carmilla_test_assert_012( in_array( $ek, $found_keys, true ), "Mismatch queued cleanly: {$ek}" );
    }

    // Case 5: Admin REST endpoints + non-admin rejection + manual mismatch resolution
    $server = rest_get_server();
    wp_set_current_user( $uid );
    $r_deny = $server->dispatch( new \WP_REST_Request( 'GET', '/carmilla/v1/api/admin/payments/mismatches' ) );
    carmilla_test_assert_012( in_array( $r_deny->get_status(), [ 401, 403 ], true ), 'Non-admin rejected from /api/admin/payments/mismatches' );

    wp_set_current_user( $adm );
    $r_stat = $server->dispatch( new \WP_REST_Request( 'GET', '/carmilla/v1/api/admin/payments/reconciliation/status' ) );
    carmilla_test_assert_012( 200 === $r_stat->get_status() && isset( $r_stat->get_data()['openMismatchCount'] ), 'Admin status endpoint returns reconciliation telemetry' );

    $r_run = new \WP_REST_Request( 'POST', '/carmilla/v1/api/admin/payments/reconciliation/run' );
    $r_run->set_header( 'Content-Type', 'application/json' );
    $r_run->set_body( wp_json_encode( [ 'mode' => 'both', 'minAgeSeconds' => 0 ] ) );
    $resp_run = $server->dispatch( $r_run );
    carmilla_test_assert_012( 200 === $resp_run->get_status() && ! empty( $resp_run->get_data()['ok'] ), 'Admin POST /reconciliation/run executes both near-RT & daily sweeps' );

    $r_res = new \WP_REST_Request( 'POST', '/carmilla/v1/api/admin/payments/mismatches/' . rawurlencode( $created_keys[0] ) . '/resolve' );
    $r_res->set_header( 'Content-Type', 'application/json' );
    $r_res->set_body( wp_json_encode( [ 'note' => 'Verified and closed in test' ] ) );
    $resp_res = $server->dispatch( $r_res );
    carmilla_test_assert_012( 200 === $resp_res->get_status() && 'RESOLVED' === ( $resp_res->get_data()['status'] ?? '' ), 'Admin REST endpoint resolves mismatch item cleanly' );

    fwrite( STDOUT, "ALL P05-PAYMENT-OPS-012 TESTS PASSED\n" );
} catch ( \Throwable $e ) {
    fwrite( STDERR, $e->getMessage() . "\n" );
    $exit_code = 1;
} finally {
    remove_filter( 'pre_http_request', $zp_filter, 10 );
    foreach ( $created_orders as $oid ) {
        wp_delete_post( $oid, true );
    }
    wp_delete_user( $uid );
    wp_delete_user( $adm );
    foreach ( $created_intents as $iid ) {
        $wpdb->delete( $tables['outbox'], [ 'intent_id' => $iid ] );
        $wpdb->delete( $tables['refunds'], [ 'intent_id' => $iid ] );
        $wpdb->delete( $tables['events'], [ 'intent_id' => $iid ] );
        $wpdb->delete( $tables['intents'], [ 'intent_id' => $iid ] );
    }
    foreach ( $created_keys as $mk ) {
        $wpdb->delete( $mismatch_table, [ 'mismatch_key' => $mk ] );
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
