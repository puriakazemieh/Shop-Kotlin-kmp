<?php
/**
 * Integration & Contract Verification Suite for P05-PAYMENT-OPS-013:
 * Settlement Ledger, Dashboard Aggregates, CSV Import/Export Fallback & Strict Integer Minor-Unit Math.
 *
 * Run inside WordPress Docker container from Plugin AND Theme hosts:
 *   docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/test-settlement-ledger-013.php
 *   docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/themes/carmilla-theme/packages/carmilla-core/tests/test-settlement-ledger-013.php
 */

declare(strict_types=1);

define( 'WP_USE_THEMES', false );
require_once '/var/www/html/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
require_once ABSPATH . 'wp-admin/includes/user.php';

use Carmilla\Core\Payment\PaymentReconciliationService;
use Carmilla\Core\Payment\PaymentSchemaMigration;
use Carmilla\Core\Payment\PaymentStateMachine;
use Carmilla\Core\Payment\SettlementLedgerService;

if ( ! function_exists( 'carmilla_test_assert_013' ) ) {
    function carmilla_test_assert_013( bool $condition, string $message ): void {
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
    carmilla_test_assert_013(
        class_exists( SettlementLedgerService::class ),
        'SettlementLedgerService class is loaded'
    );
} catch ( \Throwable $e ) {
    fwrite( STDERR, $e->getMessage() . "\n" );
    exit( 1 );
}

PaymentSchemaMigration::ensure_schema();
PaymentReconciliationService::ensure_mismatch_table();

$prev_claims = get_option( 'carmilla_license_claims', null );
update_option( 'carmilla_license_claims', [
    'status'     => 'active',
    'site_url'   => get_site_url(),
    'expires_at' => time() + 86400,
    'skus'       => [ 'sku_theme_base', 'sku_plugin_base', 'sku_commerce' ],
] );

$uid = wp_create_user( 'p05_013_u_' . wp_generate_password( 6, false ), 'Pass#123456', 'p05_013_u_' . time() . '@example.test' );
$adm = wp_create_user( 'p05_013_a_' . wp_generate_password( 6, false ), 'Pass#123456', 'p05_013_a_' . time() . '@example.test' );
( new \WP_User( $adm ) )->set_role( 'administrator' );

global $wpdb;
$tables          = PaymentSchemaMigration::get_table_names();
$mismatch_table  = PaymentReconciliationService::get_mismatch_table_name();
$created_orders  = [];
$created_intents = [];
$exit_code       = 0;

try {
    // Cleanup prior test artifacts
    $wpdb->query( "DELETE FROM `{$tables['settlements']}` WHERE intent_id LIKE 'pi_013_%'" );
    $wpdb->query( "DELETE FROM `{$tables['events']}` WHERE intent_id LIKE 'pi_013_%'" );
    $wpdb->query( "DELETE FROM `{$tables['intents']}` WHERE intent_id LIKE 'pi_013_%'" );
    $wpdb->query( "DELETE FROM `{$mismatch_table}` WHERE intent_id LIKE 'pi_013_%'" );

    $make_paid_intent = static function ( string $tag, int $gross_irr, string $provider_id = 'zarinpal', string $authority = '' ) use ( $uid, &$created_orders, &$created_intents, $wpdb, $tables ): array {
        $oid = 0;
        if ( function_exists( 'wc_create_order' ) ) {
            $order = wc_create_order( [ 'customer_id' => $uid ] );
            $order->set_currency( 'IRR' );
            $order->set_total( (string) $gross_irr );
            $order->save();
            $oid = (int) $order->get_id();
            $created_orders[] = $oid;
        }
        $iid = 'pi_013_' . $tag . '_' . bin2hex( random_bytes( 4 ) );
        $created_intents[] = $iid;
        $now = gmdate( 'Y-m-d H:i:s' );
        $wpdb->insert(
            $tables['intents'],
            [
                'intent_id'          => $iid,
                'idempotency_key'    => 'idem_' . $iid,
                'order_id'           => $oid,
                'user_id'            => $uid,
                'provider_id'        => $provider_id,
                'host_mode'          => 'test',
                'amount_irr'         => $gross_irr,
                'refunded_irr'       => 0,
                'currency'           => 'IRR',
                'status'             => PaymentStateMachine::STATE_DELIVERED,
                'provider_authority' => '' !== $authority ? $authority : 'A013_' . $iid,
                'provider_ref'       => 'ref_' . $iid,
                'session_token'      => 'sess_' . $iid,
                'financial_effects'  => 1,
                'created_at'         => $now,
                'updated_at'         => $now,
            ]
        );
        return [ 'intent_id' => $iid, 'order_id' => $oid, 'gross_irr' => $gross_irr, 'ref' => 'ref_' . $iid ];
    };

    // Case 1: Record settlement with separate gross / fee / reserve / net / date & idempotency
    $i1 = $make_paid_intent( 'settle_1', 500000 );
    $res1 = SettlementLedgerService::record_settlement(
        $i1['intent_id'],
        5000,   // fee_irr (1%)
        25000,  // reserve_irr (5%)
        'batch_2026_12_14_a',
        '2026-12-14 10:30:00'
    );
    carmilla_test_assert_013( ! is_wp_error( $res1 ) && ! empty( $res1['ok'] ), 'Settlement record persists cleanly' );
    carmilla_test_assert_013(
        500000 === (int) ( $res1['settlement']['grossIrr'] ?? 0 )
        && 5000 === (int) ( $res1['settlement']['feeIrr'] ?? 0 )
        && 25000 === (int) ( $res1['settlement']['reserveIrr'] ?? 0 )
        && 470000 === (int) ( $res1['settlement']['netIrr'] ?? 0 )
        && '2026-12-14' === (string) ( $res1['settlement']['settledDate'] ?? '' ),
        'Separates exact integer gross (500000), fee (5000), reserve (25000), net (470000), and date (2026-12-14)'
    );

    // Intent transitions to SETTLED & replay is idempotent
    $row1 = $wpdb->get_row( $wpdb->prepare( "SELECT status FROM `{$tables['intents']}` WHERE intent_id = %s", $i1['intent_id'] ), ARRAY_A );
    carmilla_test_assert_013( PaymentStateMachine::STATE_SETTLED === ( $row1['status'] ?? '' ), 'Intent transitions to SETTLED on settlement record' );

    $dup1 = SettlementLedgerService::record_settlement( $i1['intent_id'], 5000, 25000, 'batch_2026_12_14_a' );
    carmilla_test_assert_013( ! is_wp_error( $dup1 ) && ! empty( $dup1['duplicate'] ), 'Duplicate (intent_id, batch_id) is idempotent without double row' );

    // Reject negative / over-gross math
    $bad_math = SettlementLedgerService::record_settlement( $i1['intent_id'], 400000, 200000, 'batch_bad' );
    carmilla_test_assert_013( is_wp_error( $bad_math ) && 'INVALID_SETTLEMENT_MATH' === $bad_math->get_error_code(), 'Rejects settlement where fee + reserve exceeds gross IRR' );

    // Case 2: CSV Fallback Import (valid row matching by provider_ref + mismatch row rejected & queued)
    $i2 = $make_paid_intent( 'csv_ok', 300000 );
    $i3 = $make_paid_intent( 'csv_bad', 200000 );
    $csv_in = implode( "\n", [
        'batch_id,provider_ref,gross_irr,fee_irr,reserve_irr,net_irr,settled_at,status',
        'batch_csv_20261214,' . $i2['ref'] . ',300000,3000,0,297000,2026-12-14 14:00:00,SETTLED',
        'batch_csv_20261214,' . $i3['ref'] . ',190000,2000,0,188000,2026-12-14 14:05:00,SETTLED',
    ] );
    $imp = SettlementLedgerService::import_csv( $csv_in, 'zarinpal' );
    carmilla_test_assert_013(
        ! is_wp_error( $imp )
        && 1 === (int) ( $imp['importedCount'] ?? 0 )
        && 1 === (int) ( $imp['mismatchCount'] ?? 0 ),
        'CSV fallback import settles matching row and flags gross mismatch row instead of corrupting ledger'
    );
    $csv_mismatches = PaymentReconciliationService::list_mismatches( 'OPEN', 50 );
    $mm_found = false;
    foreach ( $csv_mismatches as $mm ) {
        if ( 'settlement_csv_mismatch:' . $i3['intent_id'] === ( $mm['mismatchKey'] ?? '' ) ) {
            $mm_found = true;
        }
    }
    carmilla_test_assert_013( $mm_found, 'CSV gross drift queued cleanly into mismatch queue' );

    // Case 3: Dashboard Aggregates + CSV Export Fallback
    $view = SettlementLedgerService::query_ledger( [ 'dateFrom' => '2026-12-14', 'dateTo' => '2026-12-14' ] );
    carmilla_test_assert_013(
        (int) ( $view['summary']['entryCount'] ?? 0 ) >= 2
        && (int) ( $view['summary']['totalGrossIrr'] ?? 0 ) >= 800000
        && (int) ( $view['summary']['totalFeeIrr'] ?? 0 ) >= 8000
        && (int) ( $view['summary']['totalReserveIrr'] ?? 0 ) >= 25000
        && (int) ( $view['summary']['totalNetIrr'] ?? 0 ) >= 767000
        && ! empty( $view['dailyBreakdown'] ),
        'Ledger dashboard separates daily and overall gross, fee, reserve, and net totals'
    );

    $export = SettlementLedgerService::export_csv( [ 'batchId' => 'batch_2026_12_14_a' ] );
    carmilla_test_assert_013(
        false !== strpos( $export, 'settlement_id,intent_id,order_id,provider_id,batch_id,gross_irr,fee_irr,reserve_irr,net_irr,status,settled_date,settled_at' )
        && false !== strpos( $export, '"batch_2026_12_14_a",500000,5000,25000,470000,"SETTLED","2026-12-14"' ),
        'CSV export emits canonical separate columns with exact IRR figures and date'
    );

    // Case 4: REST API permission boundary & endpoints
    $server = rest_get_server();
    wp_set_current_user( $uid );
    $r_unauth = $server->dispatch( new \WP_REST_Request( 'GET', '/carmilla/v1/api/admin/payments/settlements' ) );
    carmilla_test_assert_013( in_array( $r_unauth->get_status(), [ 401, 403 ], true ), 'Non-admin denied from /api/admin/payments/settlements' );

    wp_set_current_user( $adm );
    $r_list = $server->dispatch( new \WP_REST_Request( 'GET', '/carmilla/v1/api/admin/payments/settlements' ) );
    $d_list = $r_list->get_data();
    carmilla_test_assert_013( 200 === $r_list->get_status() && isset( $d_list['summary']['totalNetIrr'] ) && isset( $d_list['dailyBreakdown'] ), 'Admin GET /api/admin/payments/settlements returns dashboard payload' );

    $r_exp = $server->dispatch( new \WP_REST_Request( 'GET', '/carmilla/v1/api/admin/payments/settlements/export' ) );
    $d_exp = $r_exp->get_data();
    carmilla_test_assert_013( 200 === $r_exp->get_status() && 'text/csv' === ( $d_exp['mimeType'] ?? '' ) && false !== strpos( (string) ( $d_exp['csv'] ?? '' ), 'gross_irr,fee_irr,reserve_irr,net_irr' ), 'Admin GET /api/admin/payments/settlements/export returns CSV fallback' );

    $i4 = $make_paid_intent( 'rest_rec', 100000 );
    $r_post = new \WP_REST_Request( 'POST', '/carmilla/v1/api/admin/payments/settlements' );
    $r_post->set_header( 'Content-Type', 'application/json' );
    $r_post->set_body( wp_json_encode( [
        'intentId'   => $i4['intent_id'],
        'batchId'    => 'batch_rest_013',
        'feeIrr'     => 1000,
        'reserveIrr' => 0,
        'settledAt'  => '2026-12-14 16:00:00',
    ] ) );
    $resp_post = $server->dispatch( $r_post );
    carmilla_test_assert_013( 200 === $resp_post->get_status() && 99000 === (int) ( $resp_post->get_data()['settlement']['netIrr'] ?? 0 ), 'Admin POST /api/admin/payments/settlements creates settlement entry' );

    // Case 5: Shared wp-admin dashboard renders ledger & CSV form safely under admin user
    if ( class_exists( '\Carmilla\Core\Settings\AdminSettingsPage' ) ) {
        ob_start();
        \Carmilla\Core\Settings\AdminSettingsPage::render_page();
        $html = (string) ob_get_clean();
        carmilla_test_assert_013(
            false !== strpos( $html, 'carmilla-settlement-ledger' )
            && false !== strpos( $html, 'carmilla_settlement_csv_export' ),
            'Shared wp-admin page renders Settlement Ledger dashboard & CSV fallback controls'
        );
    }

    fwrite( STDOUT, "ALL P05-PAYMENT-OPS-013 TESTS PASSED\n" );
} catch ( \Throwable $e ) {
    fwrite( STDERR, $e->getMessage() . "\n" );
    $exit_code = 1;
} finally {
    foreach ( $created_orders as $oid ) {
        wp_delete_post( $oid, true );
    }
    wp_delete_user( $uid );
    wp_delete_user( $adm );
    $wpdb->query( "DELETE FROM `{$tables['settlements']}` WHERE intent_id LIKE 'pi_013_%'" );
    $wpdb->query( "DELETE FROM `{$tables['events']}` WHERE intent_id LIKE 'pi_013_%'" );
    $wpdb->query( "DELETE FROM `{$tables['intents']}` WHERE intent_id LIKE 'pi_013_%'" );
    $wpdb->query( "DELETE FROM `{$mismatch_table}` WHERE intent_id LIKE 'pi_013_%'" );
    if ( null === $prev_claims || false === $prev_claims ) {
        delete_option( 'carmilla_license_claims' );
    } else {
        update_option( 'carmilla_license_claims', $prev_claims, false );
    }
}
exit( $exit_code );
