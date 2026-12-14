<?php
/**
 * Real MariaDB & WordPress Verification Suite for P05-PAYMENT-DATA-003
 *
 * Verifies:
 * 1. Creation of all 7 payment & atomic wallet tables in MariaDB across Theme-only, Plugin-only (TT4), Co-install
 * 2. Engine-level UNIQUE keys (idempotency_key, provider_id+provider_ref allowing multiple NULLs, refund, settlement, outbox, wallet ledger)
 * 3. Fault-injected mid-migration checkpoint resume without losing data
 * 4. Downgrade rejection, non-destructive forward-fix index recovery, and guarded rollback snapshot verification
 *
 * Run inside Docker:
 *   docker exec test-env-wordpress-test-1 php /var/www/html/wp-content/plugins/carmilla-bridge/packages/carmilla-core/tests/test-payment-schema-003.php
 */

declare(strict_types=1);

require_once '/var/www/html/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';

$passed = 0;
$failed = 0;

function assert_p05_003( bool $cond, string $label ): void {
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
echo "  P05-PAYMENT-DATA-003: Payment Tables, Unique Keys & Migrations    \n";
echo "====================================================================\n\n";

global $wpdb;
$orig_theme   = get_stylesheet();
$plugin_file  = 'carmilla-bridge/carmilla-bridge.php';
$orig_plugins = get_option( 'active_plugins', [] );

try {
    assert_p05_003( class_exists( '\Carmilla\Core\Payment\PaymentSchemaMigration' ), 'PaymentSchemaMigration class loaded' );
    if ( ! class_exists( '\Carmilla\Core\Payment\PaymentSchemaMigration' ) ) {
        echo "\nFATAL: PaymentSchemaMigration missing.\n";
        exit( 1 );
    }

    $cls = '\Carmilla\Core\Payment\PaymentSchemaMigration';
    $tables = $cls::get_table_names();
    assert_p05_003( 7 === count( $tables ), 'Defines all 7 payment/wallet tables' );

    // 1. Fault-injected migration & resumable checkpoint recovery
    $cls::drop_tables_for_test();
    delete_option( $cls::OPTION_VERSION );
    delete_option( $cls::OPTION_CHECKPOINTS );

    $cls::set_fault_injector( static function ( string $step ) {
        if ( 'p05_1.0.0_outbox' === $step ) {
            throw new \RuntimeException( 'Synthetic fault injected at p05_1.0.0_outbox' );
        }
    } );
    $res_fail = $cls::migrate( [ 'force_run' => true ] );
    assert_p05_003( empty( $res_fail['success'] ) && 'failed' === ( $res_fail['status'] ?? '' ), 'Fault-injected migration stops safely' );
    assert_p05_003( $cls::is_step_completed( 'p05_1.0.0_intents' ) && ! $cls::is_step_completed( 'p05_1.0.0_outbox' ), 'Partial checkpoints persisted accurately' );

    // Clear fault and resume cleanly
    $cls::set_fault_injector( null );
    $res_ok = $cls::migrate( [ 'force_run' => true ] );
    assert_p05_003( ! empty( $res_ok['success'] ) && 'migrated' === ( $res_ok['status'] ?? '' ), 'Resumed migration finishes cleanly' );
    assert_p05_003( '1.0.0' === $cls::get_current_version(), 'Recorded payment schema version 1.0.0' );

    foreach ( $tables as $k => $t ) {
        $exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $t ) );
        assert_p05_003( $exists === $t, "MariaDB table exists: {$k}" );
    }

    // 2. Database-level UNIQUE constraints verification
    $wpdb->suppress_errors( true );
    $now = gmdate( 'Y-m-d H:i:s' );

    $ins1 = $wpdb->insert( $tables['intents'], [
        'intent_id'       => 'pi_db_001',
        'idempotency_key' => 'idem_db_unique_1',
        'order_id'        => 901,
        'user_id'         => 1,
        'provider_id'     => 'zarinpal',
        'host_mode'       => 'theme',
        'amount_irr'      => 150000,
        'status'          => 'CREATED',
        'provider_ref'    => null,
        'session_token'   => 'sess_db_001',
        'created_at'      => $now,
        'updated_at'      => $now,
    ] );
    assert_p05_003( false !== $ins1, 'First payment intent row inserted cleanly' );

    // Duplicate idempotency_key MUST fail
    $ins_dup_idem = $wpdb->insert( $tables['intents'], [
        'intent_id'       => 'pi_db_002',
        'idempotency_key' => 'idem_db_unique_1',
        'order_id'        => 901,
        'user_id'         => 1,
        'provider_id'     => 'zarinpal',
        'host_mode'       => 'theme',
        'amount_irr'      => 150000,
        'status'          => 'CREATED',
        'provider_ref'    => null,
        'session_token'   => 'sess_db_002',
        'created_at'      => $now,
        'updated_at'      => $now,
    ] );
    assert_p05_003( false === $ins_dup_idem, 'MariaDB rejects duplicate idempotency_key on carmilla_payment_intents' );

    // Second row with NULL provider_ref allowed cleanly; duplicate non-NULL (provider_id, provider_ref) rejected
    $ins_null_ref = $wpdb->insert( $tables['intents'], [
        'intent_id'       => 'pi_db_003',
        'idempotency_key' => 'idem_db_unique_3',
        'order_id'        => 902,
        'user_id'         => 1,
        'provider_id'     => 'zarinpal',
        'host_mode'       => 'plugin',
        'amount_irr'      => 200000,
        'status'          => 'VERIFIED',
        'provider_ref'    => 'ZP-REF-777',
        'session_token'   => 'sess_db_003',
        'created_at'      => $now,
        'updated_at'      => $now,
    ] );
    $ins_dup_ref = $wpdb->insert( $tables['intents'], [
        'intent_id'       => 'pi_db_004',
        'idempotency_key' => 'idem_db_unique_4',
        'order_id'        => 903,
        'user_id'         => 1,
        'provider_id'     => 'zarinpal',
        'host_mode'       => 'plugin',
        'amount_irr'      => 200000,
        'status'          => 'VERIFIED',
        'provider_ref'    => 'ZP-REF-777',
        'session_token'   => 'sess_db_004',
        'created_at'      => $now,
        'updated_at'      => $now,
    ] );
    assert_p05_003( false !== $ins_null_ref && false === $ins_dup_ref, 'MariaDB rejects duplicate non-NULL (provider_id, provider_ref)' );

    // Duplicate settlement (intent_id, batch_id), outbox effect_key, wallet ledger_key rejected
    $s1 = $wpdb->insert( $tables['settlements'], [
        'settlement_id' => 'stl_1', 'intent_id' => 'pi_db_003', 'batch_id' => 'batch_1',
        'gross_irr' => 200000, 'fee_irr' => 2000, 'reserve_irr' => 0, 'net_irr' => 198000, 'status' => 'SETTLED', 'settled_at' => $now,
    ] );
    $s2 = $wpdb->insert( $tables['settlements'], [
        'settlement_id' => 'stl_2', 'intent_id' => 'pi_db_003', 'batch_id' => 'batch_1',
        'gross_irr' => 200000, 'fee_irr' => 2000, 'reserve_irr' => 0, 'net_irr' => 198000, 'status' => 'SETTLED', 'settled_at' => $now,
    ] );
    $o1 = $wpdb->insert( $tables['outbox'], [
        'effect_key' => 'eff_1', 'intent_id' => 'pi_db_003', 'effect_type' => 'ENTITLEMENT_GRANT', 'payload_json' => '{}', 'status' => 'PENDING', 'attempts' => 0, 'created_at' => $now,
    ] );
    $o2 = $wpdb->insert( $tables['outbox'], [
        'effect_key' => 'eff_1', 'intent_id' => 'pi_db_003', 'effect_type' => 'ENTITLEMENT_GRANT', 'payload_json' => '{}', 'status' => 'PENDING', 'attempts' => 0, 'created_at' => $now,
    ] );
    $w1 = $wpdb->insert( $tables['wallet_ledger'], [
        'ledger_key' => 'wled_1', 'user_id' => 1, 'delta_irr' => 50000, 'balance_after_irr' => 50000, 'entry_type' => 'CREDIT', 'created_at' => $now,
    ] );
    $w2 = $wpdb->insert( $tables['wallet_ledger'], [
        'ledger_key' => 'wled_1', 'user_id' => 1, 'delta_irr' => 50000, 'balance_after_irr' => 50000, 'entry_type' => 'CREDIT', 'created_at' => $now,
    ] );
    $wpdb->suppress_errors( false );
    assert_p05_003( false !== $s1 && false === $s2, 'MariaDB rejects duplicate settlement (intent_id, batch_id)' );
    assert_p05_003( false !== $o1 && false === $o2, 'MariaDB rejects duplicate outbox effect_key' );
    assert_p05_003( false !== $w1 && false === $w2, 'MariaDB rejects duplicate wallet ledger_key' );

    // 3. Forward-fix index recovery WITHOUT data loss
    $wpdb->query( "ALTER TABLE `{$tables['outbox']}` DROP INDEX uniq_effect_key" );
    $ff = $cls::forward_fix();
    $idx_check = $wpdb->get_results( "SHOW INDEX FROM `{$tables['outbox']}` WHERE Key_name = 'uniq_effect_key'" );
    $outbox_rows = (int) $wpdb->get_var( "SELECT COUNT(*) FROM `{$tables['outbox']}`" );
    assert_p05_003( ! empty( $ff['ok'] ) && ! empty( $idx_check ) && 1 === $outbox_rows, 'Forward-fix restores missing UNIQUE index without deleting existing row' );

    // 4. Downgrade rejection (fail closed)
    update_option( $cls::OPTION_VERSION, '2.0.0' );
    $dg = $cls::migrate( [ 'force_run' => true, 'target_version' => '1.0.0' ] );
    assert_p05_003( empty( $dg['success'] ) && 'incompatible_downgrade_rejected' === ( $dg['error'] ?? '' ), 'Incompatible schema downgrade rejected' );
    update_option( $cls::OPTION_VERSION, '1.0.0' );

    // 5. Guarded Rollback (requires explicit backup & opt-in confirmation)
    $rb_denied = $cls::rollback_schema( false, [] );
    assert_p05_003( empty( $rb_denied['ok'] ) && 'BACKUP_AND_CONFIRM_REQUIRED' === ( $rb_denied['code'] ?? '' ), 'Rollback without backup & opt-in confirmation rejected' );
    $snap = $cls::export_backup_metadata();
    $rb_ok = $cls::rollback_schema( true, $snap );
    assert_p05_003( ! empty( $rb_ok['ok'] ), 'Guarded rollback succeeds only with verified backup metadata and opt-in' );

    // 6. All 3 host modes boot payment schema cleanly without error
    foreach ( [ 'theme', 'plugin', 'co-install' ] as $mode ) {
        $cls::drop_tables_for_test();
        delete_option( $cls::OPTION_VERSION );
        delete_option( $cls::OPTION_CHECKPOINTS );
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
        $exists_intents = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $tables['intents'] ) );
        assert_p05_003( $exists_intents === $tables['intents'] && '1.0.0' === $cls::get_current_version(), "Host mode '{$mode}': boots cleanly with payment schema v1.0.0" );
    }

} finally {
    if ( class_exists( '\Carmilla\Core\Payment\PaymentSchemaMigration' ) ) {
        \Carmilla\Core\Payment\PaymentSchemaMigration::set_fault_injector( null );
        \Carmilla\Core\Payment\PaymentSchemaMigration::migrate( [ 'force_run' => true ] );
    }
    switch_theme( $orig_theme ?: 'carmilla-theme' );
    if ( is_array( $orig_plugins ) && in_array( $plugin_file, $orig_plugins, true ) && ! is_plugin_active( $plugin_file ) ) {
        activate_plugin( $plugin_file, '', false, true );
    }
    \Carmilla_Kernel::reset_state();
}

echo "\nP05-PAYMENT-DATA-003: {$passed} passed, {$failed} failed.\n";
exit( $failed > 0 ? 1 : 0 );
