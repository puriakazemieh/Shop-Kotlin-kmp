<?php
namespace Carmilla\Core\Payment;

use Carmilla\Core\Migration\SchemaRunner;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( __NAMESPACE__ . '\PaymentSchemaMigration', false ) ) {

/**
 * Payment & Wallet Ledger Schema Migration Manager.
 *
 * Creates and maintains InnoDB tables and engine-level UNIQUE constraints
 * for PaymentIntents, Events, Refunds, Settlements, Outbox, and Atomic Wallet Ledger
 * identically across Theme-only, Plugin-only, and Co-install modes.
 *
 * Part of Task P05-PAYMENT-DATA-003 (ADR-039 §2.2).
 */
final class PaymentSchemaMigration {

    public const CURRENT_VERSION    = '1.0.0';
    public const OPTION_VERSION     = 'carmilla_payment_schema_version';
    public const OPTION_CHECKPOINTS = 'carmilla_payment_schema_checkpoints';
    public const LOCK_OPTION        = 'carmilla_payment_schema_lock';

    /** @var callable|null */
    private static $fault_injector = null;

    /**
     * @return array<string, string>
     */
    public static function get_table_names(): array {
        global $wpdb;
        $prefix = ( is_object( $wpdb ) && isset( $wpdb->prefix ) ) ? (string) $wpdb->prefix : 'wp_';
        return [
            'intents'        => $prefix . 'carmilla_payment_intents',
            'events'         => $prefix . 'carmilla_payment_events',
            'refunds'        => $prefix . 'carmilla_payment_refunds',
            'settlements'    => $prefix . 'carmilla_payment_settlements',
            'outbox'         => $prefix . 'carmilla_payment_outbox',
            'wallet_account' => $prefix . 'carmilla_wallet_accounts',
            'wallet_ledger'  => $prefix . 'carmilla_wallet_ledger',
        ];
    }

    public static function get_current_version(): string {
        return function_exists( 'get_option' ) ? (string) get_option( self::OPTION_VERSION, '0.0.0' ) : '0.0.0';
    }

    public static function set_fault_injector( ?callable $injector ): void {
        self::$fault_injector = $injector;
    }

    public static function is_step_completed( string $step ): bool {
        $cps = function_exists( 'get_option' ) ? get_option( self::OPTION_CHECKPOINTS, [] ) : [];
        return is_array( $cps ) && ! empty( $cps[ $step ] );
    }

    private static function mark_step_completed( string $step ): void {
        if ( ! function_exists( 'get_option' ) || ! function_exists( 'update_option' ) ) {
            return;
        }
        $cps = get_option( self::OPTION_CHECKPOINTS, [] );
        if ( ! is_array( $cps ) ) {
            $cps = [];
        }
        $cps[ $step ] = gmdate( 'c' );
        update_option( self::OPTION_CHECKPOINTS, $cps, false );
    }

    public static function ensure_schema(): array {
        return self::migrate();
    }

    /**
     * Runs resumable forward schema migrations with downgrade rejection and distributed lock protection.
     *
     * @param array<string, mixed> $options
     * @return array<string, mixed>
     */
    public static function migrate( array $options = [] ): array {
        $force_run = ! empty( $options['force_run'] );
        if ( ! $force_run && class_exists( SchemaRunner::class ) && ! SchemaRunner::register_checkpoint( 'payment_schema_cycle' ) ) {
            return [ 'success' => true, 'status' => 'skipped', 'version' => self::get_current_version() ];
        }

        $current = self::get_current_version();
        $target  = (string) ( $options['target_version'] ?? self::CURRENT_VERSION );

        if ( version_compare( $current, $target, '>' ) ) {
            return [
                'success' => false,
                'status'  => 'rejected',
                'error'   => 'incompatible_downgrade_rejected',
                'current' => $current,
                'target'  => $target,
            ];
        }

        if ( version_compare( $current, $target, '=' ) ) {
            return [ 'success' => true, 'status' => 'noop', 'version' => $current ];
        }

        $token = uniqid( 'p05_mig_', true );
        if ( ! self::acquire_lock( $token ) ) {
            return [ 'success' => false, 'status' => 'locked', 'error' => 'migration_in_progress' ];
        }

        try {
            if ( version_compare( $current, '1.0.0', '<' ) && version_compare( $target, '1.0.0', '>=' ) ) {
                self::migrate_to_1_0_0();
            }
            if ( function_exists( 'update_option' ) ) {
                update_option( self::OPTION_VERSION, $target, false );
            }
            return [ 'success' => true, 'status' => 'migrated', 'from' => $current, 'to' => $target ];
        } catch ( \Throwable $e ) {
            return [
                'success'         => false,
                'status'          => 'failed',
                'error'           => $e->getMessage(),
                'current_version' => self::get_current_version(),
            ];
        } finally {
            self::release_lock( $token );
        }
    }

    private static function migrate_to_1_0_0(): void {
        foreach ( self::get_ddl_definitions() as $step_key => $sql ) {
            self::run_step( $step_key, static function () use ( $sql ) {
                global $wpdb;
                if ( ! is_object( $wpdb ) || ! method_exists( $wpdb, 'query' ) ) {
                    return;
                }
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared -- Static DDL statements from self::get_ddl_definitions().
                $wpdb->query( $sql );
            } );
        }
    }

    private static function run_step( string $step_key, callable $fn ): void {
        if ( self::is_step_completed( $step_key ) ) {
            return;
        }
        if ( null !== self::$fault_injector ) {
            call_user_func( self::$fault_injector, $step_key );
        }
        $fn();
        self::mark_step_completed( $step_key );
    }

    /**
     * Non-destructive forward-fix: verifies all tables and restores missing UNIQUE indexes without deleting rows.
     *
     * @return array<string, mixed>
     */
    public static function forward_fix(): array {
        global $wpdb;
        if ( ! is_object( $wpdb ) ) {
            return [ 'ok' => false, 'code' => 'NO_WPDB' ];
        }

        self::migrate_to_1_0_0();

        $tables           = self::get_table_names();
        $required_uniques = [
            $tables['intents']        => [
                'uniq_intent_id'       => '(intent_id)',
                'uniq_idempotency_key' => '(idempotency_key)',
                'uniq_provider_ref'    => '(provider_id, provider_ref)',
                'uniq_session_token'   => '(session_token)',
            ],
            $tables['events']         => [
                'uniq_event_id' => '(event_id)',
            ],
            $tables['refunds']        => [
                'uniq_refund_id'   => '(refund_id)',
                'uniq_refund_idem' => '(idempotency_key)',
            ],
            $tables['settlements']    => [
                'uniq_settlement_id' => '(settlement_id)',
                'uniq_intent_batch'  => '(intent_id, batch_id)',
            ],
            $tables['outbox']         => [
                'uniq_effect_key' => '(effect_key)',
            ],
            $tables['wallet_ledger']  => [
                'uniq_ledger_key' => '(ledger_key)',
            ],
        ];

        $repaired = [];
        foreach ( $required_uniques as $table => $indexes ) {
            foreach ( $indexes as $idx_name => $cols ) {
                $existing = $wpdb->get_results( $wpdb->prepare( 'SHOW INDEX FROM %i WHERE Key_name = %s', $table, $idx_name ) );
                if ( empty( $existing ) ) {
                    $alter_sql = sprintf(
                        'ALTER TABLE `%s` ADD UNIQUE KEY `%s` %s',
                        esc_sql( $table ),
                        esc_sql( $idx_name ),
                        $cols
                    );
                    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared -- DDL with internal hardcoded table/index/column identifiers only.
                    $wpdb->query( $alter_sql );
                    $repaired[] = "{$table}.{$idx_name}";
                }
            }
        }

        return [ 'ok' => true, 'repaired_indexes' => $repaired, 'version' => self::get_current_version() ];
    }

    /**
     * Exports non-sensitive table row counts & schema version snapshot prior to guarded rollback.
     *
     * @return array<string, mixed>
     */
    public static function export_backup_metadata(): array {
        global $wpdb;
        $counts = [];
        foreach ( self::get_table_names() as $alias => $table ) {
            $exists = is_object( $wpdb ) ? $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) : null;
            $counts[ $alias ] = ( $exists === $table ) ? (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $table ) ) : 0;
        }
        return [
            'captured_at' => gmdate( 'c' ),
            'version'     => self::get_current_version(),
            'row_counts'  => $counts,
        ];
    }

    /**
     * Guarded schema rollback: blocked unless opt-in confirmation AND pre-rollback backup snapshot are provided.
     *
     * @param array<string, mixed> $backup_metadata
     * @return array<string, mixed>
     */
    public static function rollback_schema( bool $confirm_opt_in, array $backup_metadata ): array {
        if ( ! $confirm_opt_in || empty( $backup_metadata['captured_at'] ) || ! isset( $backup_metadata['row_counts'] ) ) {
            return [
                'ok'      => false,
                'code'    => 'BACKUP_AND_CONFIRM_REQUIRED',
                'message' => 'بازگردانی جدول‌های پرداخت بدون پشتیبان‌گیری و تأیید صریح مجاز نیست.',
            ];
        }

        self::drop_tables_for_test();
        if ( function_exists( 'delete_option' ) ) {
            delete_option( self::OPTION_VERSION );
            delete_option( self::OPTION_CHECKPOINTS );
        }

        return [ 'ok' => true, 'rolled_back_to' => '0.0.0', 'snapshot_captured_at' => $backup_metadata['captured_at'] ];
    }

    public static function drop_tables_for_test(): void {
        global $wpdb;
        if ( ! is_object( $wpdb ) || ! method_exists( $wpdb, 'query' ) ) {
            return;
        }
        foreach ( array_reverse( self::get_table_names() ) as $table ) {
            $wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $table ) );
        }
    }

    /**
     * @return array<string, string>
     */
    private static function get_ddl_definitions(): array {
        global $wpdb;
        $charset = ( is_object( $wpdb ) && method_exists( $wpdb, 'get_charset_collate' ) ) ? $wpdb->get_charset_collate() : '';
        $t       = self::get_table_names();

        return [
            'p05_1.0.0_intents' => "CREATE TABLE IF NOT EXISTS `{$t['intents']}` (
                id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                intent_id VARCHAR(64) NOT NULL,
                idempotency_key VARCHAR(128) NOT NULL,
                order_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
                user_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
                provider_id VARCHAR(40) NOT NULL,
                host_mode VARCHAR(20) NOT NULL DEFAULT 'unknown',
                amount_irr BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
                refunded_irr BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
                currency VARCHAR(8) NOT NULL DEFAULT 'IRR',
                status VARCHAR(40) NOT NULL DEFAULT 'CREATED',
                provider_authority VARCHAR(128) NULL DEFAULT NULL,
                provider_ref VARCHAR(128) NULL DEFAULT NULL,
                session_token VARCHAR(128) NULL DEFAULT NULL,
                financial_effects INT(10) UNSIGNED NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uniq_intent_id (intent_id),
                UNIQUE KEY uniq_idempotency_key (idempotency_key),
                UNIQUE KEY uniq_provider_ref (provider_id, provider_ref),
                UNIQUE KEY uniq_session_token (session_token),
                KEY idx_order_id (order_id),
                KEY idx_user_id (user_id),
                KEY idx_status (status),
                KEY idx_provider_authority (provider_id, provider_authority)
            ) ENGINE=InnoDB {$charset};",

            'p05_1.0.0_events' => "CREATE TABLE IF NOT EXISTS `{$t['events']}` (
                id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                event_id VARCHAR(64) NOT NULL,
                intent_id VARCHAR(64) NOT NULL,
                event_type VARCHAR(40) NOT NULL,
                from_status VARCHAR(40) NOT NULL,
                to_status VARCHAR(40) NOT NULL,
                host_mode VARCHAR(20) NOT NULL DEFAULT 'unknown',
                amount_irr BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
                occurred_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uniq_event_id (event_id),
                KEY idx_intent_id (intent_id)
            ) ENGINE=InnoDB {$charset};",

            'p05_1.0.0_refunds' => "CREATE TABLE IF NOT EXISTS `{$t['refunds']}` (
                id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                refund_id VARCHAR(64) NOT NULL,
                idempotency_key VARCHAR(128) NOT NULL,
                intent_id VARCHAR(64) NOT NULL,
                amount_irr BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
                status VARCHAR(40) NOT NULL,
                reason VARCHAR(255) NOT NULL DEFAULT '',
                created_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uniq_refund_id (refund_id),
                UNIQUE KEY uniq_refund_idem (idempotency_key),
                KEY idx_refund_intent (intent_id)
            ) ENGINE=InnoDB {$charset};",

            'p05_1.0.0_settlements' => "CREATE TABLE IF NOT EXISTS `{$t['settlements']}` (
                id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                settlement_id VARCHAR(64) NOT NULL,
                intent_id VARCHAR(64) NOT NULL,
                batch_id VARCHAR(64) NOT NULL,
                gross_irr BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
                fee_irr BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
                reserve_irr BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
                net_irr BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
                status VARCHAR(40) NOT NULL DEFAULT 'SETTLED',
                settled_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uniq_settlement_id (settlement_id),
                UNIQUE KEY uniq_intent_batch (intent_id, batch_id)
            ) ENGINE=InnoDB {$charset};",

            'p05_1.0.0_outbox' => "CREATE TABLE IF NOT EXISTS `{$t['outbox']}` (
                id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                effect_key VARCHAR(128) NOT NULL,
                intent_id VARCHAR(64) NOT NULL,
                effect_type VARCHAR(40) NOT NULL DEFAULT 'ENTITLEMENT_GRANT',
                payload_json LONGTEXT NOT NULL,
                status VARCHAR(40) NOT NULL DEFAULT 'PENDING',
                attempts INT(10) UNSIGNED NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL,
                processed_at DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uniq_effect_key (effect_key),
                KEY idx_outbox_intent (intent_id),
                KEY idx_outbox_status (status)
            ) ENGINE=InnoDB {$charset};",

            'p05_1.0.0_wallet_account' => "CREATE TABLE IF NOT EXISTS `{$t['wallet_account']}` (
                user_id BIGINT(20) UNSIGNED NOT NULL,
                balance_irr BIGINT(20) NOT NULL DEFAULT 0,
                version BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
                updated_at DATETIME NOT NULL,
                PRIMARY KEY (user_id)
            ) ENGINE=InnoDB {$charset};",

            'p05_1.0.0_wallet_ledger' => "CREATE TABLE IF NOT EXISTS `{$t['wallet_ledger']}` (
                id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                ledger_key VARCHAR(128) NOT NULL,
                user_id BIGINT(20) UNSIGNED NOT NULL,
                delta_irr BIGINT(20) NOT NULL,
                balance_after_irr BIGINT(20) NOT NULL,
                entry_type VARCHAR(32) NOT NULL,
                ref_intent_id VARCHAR(64) NULL DEFAULT NULL,
                note VARCHAR(255) NOT NULL DEFAULT '',
                created_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uniq_ledger_key (ledger_key),
                KEY idx_wallet_user (user_id)
            ) ENGINE=InnoDB {$charset};",
        ];
    }

    private static function acquire_lock( string $token ): bool {
        if ( ! function_exists( 'get_option' ) || ! function_exists( 'add_option' ) ) {
            return true;
        }
        $now = time();
        if ( add_option( self::LOCK_OPTION, [ 'token' => $token, 'expires' => $now + 60 ], '', 'no' ) ) {
            return true;
        }
        $existing = get_option( self::LOCK_OPTION, null );
        if ( is_array( $existing ) && isset( $existing['expires'] ) && $now > (int) $existing['expires'] ) {
            update_option( self::LOCK_OPTION, [ 'token' => $token, 'expires' => $now + 60 ], false );
            return true;
        }
        return false;
    }

    private static function release_lock( string $token ): void {
        if ( ! function_exists( 'get_option' ) || ! function_exists( 'delete_option' ) ) {
            return;
        }
        $existing = get_option( self::LOCK_OPTION, null );
        if ( is_array( $existing ) && ( $existing['token'] ?? '' ) === $token ) {
            delete_option( self::LOCK_OPTION );
        }
    }
}

}
