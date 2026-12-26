<?php
namespace Carmilla\Core\Payment;

use Carmilla\Core\Rest\RestInfrastructure;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( __NAMESPACE__ . '\PaymentReconciliationService', false ) ) {

/**
 * Near-Real-Time Retry, Pending Payment Recovery, Daily Reconciliation & Mismatch Queue Service.
 *
 * Guarantees zero silent financial loss across Theme-only, Plugin-only, and Co-install hosts:
 * - Near-real-time cron (5-min) inquiries pending ZarinPal intents, verifies `PAID`/`VERIFIED` via S2S
 *   `CallbackVerifierService::recover_pending_via_s2s()` (never trusting inquiry status alone),
 *   defers transient transport errors cleanly for retry, repairs interrupted `VERIFIED` -> `WC_Order`/outbox
 *   deliveries, and flags `DEAD_LETTER` outbox entries into the persistent mismatch queue.
 * - Daily reconciliation cross-checks paid intents against authoritative `WC_Order` CRUD totals/status,
 *   detects orphan paid WooCommerce orders, detects stuck `PENDING` refunds, and surfaces all anomalies
 *   into `carmilla_payment_mismatches` for admin triage and resolution.
 *
 * Part of Task P05-PAYMENT-OPS-012.
 */
final class PaymentReconciliationService {

    public const CRON_HOOK_NEAR_RT     = 'carmilla_payment_near_realtime_reconcile';
    public const CRON_HOOK_DAILY       = 'carmilla_payment_daily_reconcile';
    public const CRON_SCHEDULE_NEAR_RT = 'carmilla_every_5_minutes';

    public const OPTION_LAST_NEAR_RT_RUN = 'carmilla_payment_reconcile_last_near_rt';
    public const OPTION_LAST_DAILY_RUN   = 'carmilla_payment_reconcile_last_daily';

    public const PENDING_EXPIRY_SECONDS  = 1800;

    private static bool $initialized = false;

    public static function get_mismatch_table_name(): string {
        global $wpdb;
        $prefix = ( is_object( $wpdb ) && isset( $wpdb->prefix ) ) ? (string) $wpdb->prefix : 'wp_';
        return $prefix . 'carmilla_payment_mismatches';
    }

    /**
     * Registers custom cron schedule, handlers, and singular WP-Cron events (co-install safe).
     */
    public static function init(): void {
        if ( self::$initialized ) {
            return;
        }
        self::$initialized = true;

        self::ensure_mismatch_table();

        if ( function_exists( 'add_filter' ) ) {
            add_filter( 'cron_schedules', [ self::class, 'register_cron_interval' ] );
        }
        if ( function_exists( 'add_action' ) ) {
            add_action( self::CRON_HOOK_NEAR_RT, [ self::class, 'run_near_realtime_cron' ] );
            add_action( self::CRON_HOOK_DAILY, [ self::class, 'run_daily_cron' ] );
        }
        if ( function_exists( 'wp_next_scheduled' ) && function_exists( 'wp_schedule_event' ) ) {
            if ( ! wp_next_scheduled( self::CRON_HOOK_NEAR_RT ) ) {
                wp_schedule_event( time() + 120, self::CRON_SCHEDULE_NEAR_RT, self::CRON_HOOK_NEAR_RT );
            }
            if ( ! wp_next_scheduled( self::CRON_HOOK_DAILY ) ) {
                wp_schedule_event( time() + 300, 'daily', self::CRON_HOOK_DAILY );
            }
        }
    }

    /**
     * @param array<string, array<string, mixed>> $schedules
     * @return array<string, array<string, mixed>>
     */
    public static function register_cron_interval( array $schedules ): array {
        if ( ! isset( $schedules[ self::CRON_SCHEDULE_NEAR_RT ] ) ) {
            $schedules[ self::CRON_SCHEDULE_NEAR_RT ] = [
                'interval' => 300,
                'display'  => 'Every 5 Minutes (Carmilla Payment Reconciliation)',
            ];
        }
        return $schedules;
    }

    public static function run_near_realtime_cron(): void {
        self::run_near_realtime_reconciliation();
    }

    public static function run_daily_cron(): void {
        self::run_daily_reconciliation();
    }

    public static function ensure_mismatch_table(): void {
        global $wpdb;
        if ( ! is_object( $wpdb ) ) {
            return;
        }
        $table = self::get_mismatch_table_name();
        $exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) );
        if ( $exists === $table ) {
            return;
        }
        $charset = method_exists( $wpdb, 'get_charset_collate' ) ? $wpdb->get_charset_collate() : '';
        $sql     = "CREATE TABLE IF NOT EXISTS `{$table}` (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            mismatch_key VARCHAR(160) NOT NULL,
            intent_id VARCHAR(64) NOT NULL DEFAULT '',
            order_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
            mismatch_type VARCHAR(64) NOT NULL,
            severity VARCHAR(20) NOT NULL DEFAULT 'HIGH',
            expected_irr BIGINT(20) NOT NULL DEFAULT 0,
            actual_irr BIGINT(20) NOT NULL DEFAULT 0,
            provider_status VARCHAR(40) NOT NULL DEFAULT '',
            local_status VARCHAR(40) NOT NULL DEFAULT '',
            status VARCHAR(20) NOT NULL DEFAULT 'OPEN',
            details_json LONGTEXT NOT NULL,
            resolved_by BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
            resolution_note VARCHAR(255) NOT NULL DEFAULT '',
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            resolved_at DATETIME NULL DEFAULT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uniq_mismatch_key (mismatch_key),
            KEY idx_status_severity (status, severity),
            KEY idx_intent_order (intent_id, order_id)
        ) ENGINE=InnoDB {$charset};";
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared -- Static CREATE TABLE DDL with plugin-prefixed table name.
        $wpdb->query( $sql );
    }

    /**
     * Executes near-real-time pending payment recovery, S2S retry, crash healing, and outbox sweep.
     *
     * @param array<string, mixed> $args
     * @return array<string, mixed>|\WP_Error
     */
    public static function run_near_realtime_reconciliation( array $args = [] ) {
        PaymentSchemaMigration::ensure_schema();
        self::ensure_mismatch_table();

        $lease = PaymentLockIdempotencyService::acquire_lease( 'reconcile_near_rt', 120 );
        if ( null === $lease ) {
            return [ 'ok' => true, 'skipped' => true, 'reason' => 'reconciliation_lock_busy' ];
        }

        try {
            global $wpdb;
            $tables          = PaymentSchemaMigration::get_table_names();
            $min_age_seconds = isset( $args['min_age_seconds'] ) ? max( 0, (int) $args['min_age_seconds'] ) : 120;
            $lookback_hours  = isset( $args['lookback_hours'] ) ? max( 1, (int) $args['lookback_hours'] ) : 48;
            $limit           = isset( $args['limit'] ) ? max( 1, min( 200, (int) $args['limit'] ) ) : 50;

            $cutoff_older_than = gmdate( 'Y-m-d H:i:s', time() - $min_age_seconds );
            $cutoff_recent     = gmdate( 'Y-m-d H:i:s', time() - ( $lookback_hours * 3600 ) );
            $host_mode         = RestInfrastructure::get_provider_mode();

            $pending_rows = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT * FROM %i
                     WHERE status IN ('CREATED', 'PENDING_REDIRECT', 'AUTHORIZED')
                       AND created_at <= %s
                       AND created_at >= %s
                     ORDER BY id ASC
                     LIMIT %d",
                    $tables['intents'],
                    $cutoff_older_than,
                    $cutoff_recent,
                    $limit
                ),
                ARRAY_A
            );

            $stats = [
                'ok'                    => true,
                'ranAt'                 => gmdate( 'c' ),
                'hostMode'              => $host_mode,
                'checkedPendingCount'   => 0,
                'recoveredPendingCount' => 0,
                'expiredFailedCount'    => 0,
                'retryDeferredCount'    => 0,
                'healedVerifiedCount'   => 0,
                'outboxProcessedCount'  => 0,
                'mismatchesQueuedCount' => 0,
            ];

            if ( is_array( $pending_rows ) ) {
                foreach ( $pending_rows as $row ) {
                    $stats['checkedPendingCount']++;
                    $intent_id   = (string) ( $row['intent_id'] ?? '' );
                    $order_id    = (int) ( $row['order_id'] ?? 0 );
                    $amount_irr  = (int) ( $row['amount_irr'] ?? 0 );
                    $cur_status  = (string) ( $row['status'] ?? '' );
                    $provider_id = strtolower( sanitize_key( (string) ( $row['provider_id'] ?? '' ) ) );
                    $authority   = trim( (string) ( $row['provider_authority'] ?? '' ) );
                    $created_ts  = strtotime( (string) ( $row['created_at'] ?? '' ) . ' UTC' );
                    $age_sec     = false !== $created_ts ? max( 0, time() - $created_ts ) : 0;

                    $order = ( $order_id > 0 && function_exists( 'wc_get_order' ) ) ? wc_get_order( $order_id ) : null;
                    $order_paid = ( $order instanceof \WC_Order ) && $order->is_paid();

                    if ( 'zarinpal' !== $provider_id || '' === $authority ) {
                        if ( $order_paid ) {
                            self::upsert_mismatch(
                                'order_paid_without_verified_intent:' . $intent_id,
                                $intent_id,
                                $order_id,
                                'ORDER_PAID_WITHOUT_VERIFIED_INTENT',
                                'CRITICAL',
                                $amount_irr,
                                self::order_money_irr( $order ),
                                'UNKNOWN',
                                $cur_status,
                                [ 'providerId' => $provider_id, 'reason' => 'WC_Order is paid without gateway authority/verification.' ]
                            );
                            $stats['mismatchesQueuedCount']++;
                        }
                        continue;
                    }

                    $inq = ZarinPalProvider::inquire_payment( $authority );
                    if ( is_wp_error( $inq ) ) {
                        // Network / transport errors NEVER silently discard or fail the intent.
                        $stats['retryDeferredCount']++;
                        continue;
                    }

                    $p_status = strtoupper( (string) ( $inq['providerStatus'] ?? '' ) );
                    if ( in_array( $p_status, [ 'PAID', 'VERIFIED' ], true ) ) {
                        $rec = CallbackVerifierService::recover_pending_via_s2s( $intent_id );
                        if ( ! is_wp_error( $rec ) && ! empty( $rec['ok'] ) ) {
                            if ( ! empty( $rec['recovered'] ) ) {
                                $stats['recoveredPendingCount']++;
                            }
                            continue;
                        }
                        $err_code = is_wp_error( $rec ) ? (string) $rec->get_error_code() : 'RECOVERY_FAILED';
                        if ( in_array( $err_code, [ 'AMOUNT_MISMATCH', 'ORDER_AMOUNT_MISMATCH', 'ORDER_NOT_FOUND', 'VERIFICATION_PERSIST_FAILED' ], true ) ) {
                            $err_data = is_wp_error( $rec ) ? (array) $rec->get_error_data() : [];
                            self::upsert_mismatch(
                                'recovery_' . strtolower( $err_code ) . ':' . $intent_id,
                                $intent_id,
                                $order_id,
                                $err_code,
                                'CRITICAL',
                                $amount_irr,
                                (int) ( $err_data['actualIrr'] ?? ( $order instanceof \WC_Order ? self::order_money_irr( $order ) : 0 ) ),
                                $p_status,
                                $cur_status,
                                [ 'authority' => $authority, 'message' => is_wp_error( $rec ) ? $rec->get_error_message() : '' ]
                            );
                            $stats['mismatchesQueuedCount']++;
                        } else {
                            // Transient S2S verify failure stays pending for retry
                            $stats['retryDeferredCount']++;
                        }
                        continue;
                    }

                    if ( in_array( $p_status, [ 'FAILED', 'REVERSED' ], true ) ) {
                        if ( $order_paid ) {
                            self::upsert_mismatch(
                                'paid_order_gateway_failed:' . $intent_id,
                                $intent_id,
                                $order_id,
                                'PAID_ORDER_GATEWAY_' . $p_status,
                                'CRITICAL',
                                $amount_irr,
                                self::order_money_irr( $order ),
                                $p_status,
                                $cur_status,
                                [ 'authority' => $authority, 'note' => 'Order marked paid locally while ZarinPal reports ' . $p_status ]
                            );
                            $stats['mismatchesQueuedCount']++;
                        } elseif ( PaymentStateMachine::canTransition( $cur_status, PaymentStateMachine::STATE_FAILED ) ) {
                            $now = gmdate( 'Y-m-d H:i:s' );
                            $wpdb->update(
                                $tables['intents'],
                                [ 'status' => PaymentStateMachine::STATE_FAILED, 'updated_at' => $now ],
                                [ 'intent_id' => $intent_id ],
                                [ '%s', '%s' ],
                                [ '%s' ]
                            );
                            self::record_event( $intent_id, PaymentStateMachine::EVENT_VERIFY_FAILED, $cur_status, PaymentStateMachine::STATE_FAILED, $host_mode, $amount_irr, $now );
                            $stats['expiredFailedCount']++;
                        }
                        continue;
                    }

                    // IN_BANK or transient gateway state: fail only after >3600s inactivity
                    if ( $age_sec > 3600 && ! $order_paid && PaymentStateMachine::canTransition( $cur_status, PaymentStateMachine::STATE_FAILED ) ) {
                        $now = gmdate( 'Y-m-d H:i:s' );
                        $wpdb->update(
                            $tables['intents'],
                            [ 'status' => PaymentStateMachine::STATE_FAILED, 'updated_at' => $now ],
                            [ 'intent_id' => $intent_id ],
                            [ '%s', '%s' ],
                            [ '%s' ]
                        );
                        self::record_event( $intent_id, PaymentStateMachine::EVENT_VERIFY_FAILED, $cur_status, PaymentStateMachine::STATE_FAILED, $host_mode, $amount_irr, $now );
                        $stats['expiredFailedCount']++;
                    } else {
                        $stats['retryDeferredCount']++;
                    }
                }
            }

            // Heal VERIFIED intents interrupted before WC_Order completion / outbox grant
            $verified_rows = $wpdb->get_results(
                $wpdb->prepare(
                    'SELECT intent_id FROM %i WHERE status = %s ORDER BY id ASC LIMIT %d',
                    $tables['intents'],
                    PaymentStateMachine::STATE_VERIFIED,
                    $limit
                ),
                ARRAY_A
            );
            if ( is_array( $verified_rows ) ) {
                foreach ( $verified_rows as $v_row ) {
                    $vid = (string) ( $v_row['intent_id'] ?? '' );
                    if ( '' === $vid ) {
                        continue;
                    }
                    $healed = PaymentLockIdempotencyService::recover_intent( $vid );
                    if ( ! is_wp_error( $healed ) && ! empty( $healed['healedOrder'] ) ) {
                        $stats['healedVerifiedCount']++;
                    }
                }
            }

            // Sweep pending outbox fulfillment rows
            if ( class_exists( OutboxFulfillmentService::class ) ) {
                $sweep = OutboxFulfillmentService::process_pending_outbox( $limit );
                $stats['outboxProcessedCount'] = (int) ( $sweep['processed'] ?? 0 );
            }

            // Surface DEAD_LETTER outbox rows into mismatch queue (no silent drop!)
            $dead_rows = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT o.effect_key, o.intent_id, o.effect_type, o.attempts, i.order_id, i.amount_irr, i.status AS intent_status
                     FROM %i o
                     LEFT JOIN %i i ON i.intent_id = o.intent_id
                     WHERE o.status = 'DEAD_LETTER'
                     ORDER BY o.id ASC
                     LIMIT %d",
                    $tables['outbox'],
                    $tables['intents'],
                    $limit
                ),
                ARRAY_A
            );
            if ( is_array( $dead_rows ) ) {
                foreach ( $dead_rows as $dr ) {
                    $eff_key = (string) ( $dr['effect_key'] ?? '' );
                    if ( '' === $eff_key ) {
                        continue;
                    }
                    self::upsert_mismatch(
                        'outbox_dead_letter:' . $eff_key,
                        (string) ( $dr['intent_id'] ?? '' ),
                        (int) ( $dr['order_id'] ?? 0 ),
                        'OUTBOX_DEAD_LETTER',
                        'HIGH',
                        (int) ( $dr['amount_irr'] ?? 0 ),
                        (int) ( $dr['amount_irr'] ?? 0 ),
                        'OUTBOX_' . (string) ( $dr['effect_type'] ?? '' ),
                        (string) ( $dr['intent_status'] ?? '' ),
                        [ 'effectKey' => $eff_key, 'attempts' => (int) ( $dr['attempts'] ?? 0 ) ]
                    );
                    $stats['mismatchesQueuedCount']++;
                }
            }

            if ( function_exists( 'update_option' ) ) {
                update_option( self::OPTION_LAST_NEAR_RT_RUN, $stats, false );
            }

            return $stats;
        } finally {
            PaymentLockIdempotencyService::release_lease( 'reconcile_near_rt', $lease );
        }
    }

    /**
     * Executes daily cross-system financial & operational reconciliation into mismatch queue.
     *
     * @param array<string, mixed> $args
     * @return array<string, mixed>|\WP_Error
     */
    public static function run_daily_reconciliation( array $args = [] ) {
        PaymentSchemaMigration::ensure_schema();
        self::ensure_mismatch_table();

        $lease = PaymentLockIdempotencyService::acquire_lease( 'reconcile_daily', 300 );
        if ( null === $lease ) {
            return [ 'ok' => true, 'skipped' => true, 'reason' => 'daily_reconciliation_lock_busy' ];
        }

        try {
            global $wpdb;
            $tables      = PaymentSchemaMigration::get_table_names();
            $window_days = isset( $args['window_days'] ) ? max( 1, min( 90, (int) $args['window_days'] ) ) : 7;
            $since       = gmdate( 'Y-m-d H:i:s', time() - ( $window_days * 86400 ) );
            $host_mode   = RestInfrastructure::get_provider_mode();

            $intents = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT * FROM %i
                     WHERE status IN ('VERIFIED', 'DELIVERED', 'SETTLED', 'PARTIALLY_REFUNDED', 'REFUND_MANUAL_REVIEW', 'REFUNDED', 'REVERSED')
                       AND created_at >= %s
                     ORDER BY id DESC
                     LIMIT 500",
                    $tables['intents'],
                    $since
                ),
                ARRAY_A
            );

            $stats = [
                'ok'                    => true,
                'ranAt'                 => gmdate( 'c' ),
                'hostMode'              => $host_mode,
                'windowDays'            => $window_days,
                'auditedIntentsCount'   => 0,
                'auditedOrdersCount'    => 0,
                'mismatchesQueuedCount' => 0,
            ];

            $verified_order_ids = [];
            if ( is_array( $intents ) ) {
                foreach ( $intents as $row ) {
                    $stats['auditedIntentsCount']++;
                    $intent_id  = (string) ( $row['intent_id'] ?? '' );
                    $order_id   = (int) ( $row['order_id'] ?? 0 );
                    $amount_irr = (int) ( $row['amount_irr'] ?? 0 );
                    $status     = (string) ( $row['status'] ?? '' );

                    if ( $order_id <= 0 || ! function_exists( 'wc_get_order' ) ) {
                        continue;
                    }
                    $verified_order_ids[ $order_id ] = true;
                    $order = wc_get_order( $order_id );
                    if ( ! ( $order instanceof \WC_Order ) ) {
                        self::upsert_mismatch(
                            'missing_woo_order:' . $intent_id,
                            $intent_id,
                            $order_id,
                            'MISSING_WOO_ORDER',
                            'HIGH',
                            $amount_irr,
                            0,
                            $status,
                            'ORDER_MISSING',
                            [ 'note' => 'Verified/paid payment intent references nonexistent WC_Order.' ]
                        );
                        $stats['mismatchesQueuedCount']++;
                        continue;
                    }

                    $order_irr = self::order_money_irr( $order );
                    if ( $order_irr !== $amount_irr ) {
                        self::upsert_mismatch(
                            'daily_order_amount_mismatch:' . $intent_id,
                            $intent_id,
                            $order_id,
                            'ORDER_AMOUNT_MISMATCH',
                            'CRITICAL',
                            $amount_irr,
                            $order_irr,
                            $status,
                            (string) $order->get_status(),
                            [ 'orderCurrency' => (string) $order->get_currency(), 'orderTotal' => (string) $order->get_total() ]
                        );
                        $stats['mismatchesQueuedCount']++;
                    }

                    $should_be_paid = in_array( $status, [
                        PaymentStateMachine::STATE_VERIFIED,
                        PaymentStateMachine::STATE_DELIVERED,
                        PaymentStateMachine::STATE_SETTLED,
                    ], true );

                    if ( $should_be_paid && ! $order->is_paid() ) {
                        PaymentLockIdempotencyService::recover_intent( $intent_id );
                        $order = wc_get_order( $order_id );
                        if ( ! ( $order instanceof \WC_Order ) || ! $order->is_paid() ) {
                            self::upsert_mismatch(
                                'unpaid_order_for_verified_intent:' . $intent_id,
                                $intent_id,
                                $order_id,
                                'UNPAID_ORDER_FOR_VERIFIED_INTENT',
                                'CRITICAL',
                                $amount_irr,
                                $order_irr,
                                $status,
                                ( $order instanceof \WC_Order ) ? (string) $order->get_status() : 'unknown',
                                [ 'note' => 'Intent is verified/settled but WC_Order failed to become paid.' ]
                            );
                            $stats['mismatchesQueuedCount']++;
                        }
                    }

                    if ( in_array( $status, [ PaymentStateMachine::STATE_REFUNDED, PaymentStateMachine::STATE_REVERSED ], true )
                        && in_array( (string) $order->get_status(), [ 'processing', 'completed' ], true )
                    ) {
                        self::upsert_mismatch(
                            'order_not_marked_refunded:' . $intent_id,
                            $intent_id,
                            $order_id,
                            'ORDER_NOT_MARKED_REFUNDED',
                            'HIGH',
                            $amount_irr,
                            $order_irr,
                            $status,
                            (string) $order->get_status(),
                            [ 'note' => 'Intent is REFUNDED/REVERSED while WC_Order remains processing/completed.' ]
                        );
                        $stats['mismatchesQueuedCount']++;
                    }
                }
            }

            // Detect stuck PENDING refund rows (>15 min)
            $stuck_cutoff = gmdate( 'Y-m-d H:i:s', time() - 900 );
            $stuck_refunds = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT r.refund_id, r.intent_id, r.amount_irr, r.created_at, i.order_id, i.status AS intent_status
                     FROM %i r
                     LEFT JOIN %i i ON i.intent_id = r.intent_id
                     WHERE r.status = 'PENDING' AND r.created_at <= %s
                     ORDER BY r.id ASC
                     LIMIT 100",
                    $tables['refunds'],
                    $tables['intents'],
                    $stuck_cutoff
                ),
                ARRAY_A
            );
            if ( is_array( $stuck_refunds ) ) {
                foreach ( $stuck_refunds as $sr ) {
                    $rf_id = (string) ( $sr['refund_id'] ?? '' );
                    if ( '' === $rf_id ) {
                        continue;
                    }
                    self::upsert_mismatch(
                        'stuck_pending_refund:' . $rf_id,
                        (string) ( $sr['intent_id'] ?? '' ),
                        (int) ( $sr['order_id'] ?? 0 ),
                        'STUCK_PENDING_REFUND',
                        'HIGH',
                        (int) ( $sr['amount_irr'] ?? 0 ),
                        0,
                        'PENDING_REFUND',
                        (string) ( $sr['intent_status'] ?? '' ),
                        [ 'refundId' => $rf_id, 'createdAt' => (string) ( $sr['created_at'] ?? '' ) ]
                    );
                    $stats['mismatchesQueuedCount']++;
                }
            }

            // Detect paid Carmilla WooCommerce orders with NO matching VERIFIED+ intent (HPOS-safe CRUD)
            if ( function_exists( 'wc_get_orders' ) ) {
                $orders = wc_get_orders( [
                    'status'         => [ 'processing', 'completed' ],
                    'payment_method' => [ 'zarinpal', 'carmilla_wallet', 'digipay', 'snapppay', 'direct_psp' ],
                    'date_created'   => '>=' . gmdate( 'Y-m-d', time() - ( $window_days * 86400 ) ),
                    'limit'          => 100,
                ] );
                if ( is_array( $orders ) ) {
                    foreach ( $orders as $ord ) {
                        if ( ! ( $ord instanceof \WC_Order ) ) {
                            continue;
                        }
                        $stats['auditedOrdersCount']++;
                        $oid = (int) $ord->get_id();
                        if ( isset( $verified_order_ids[ $oid ] ) ) {
                            continue;
                        }
                        $has_intent = $wpdb->get_var(
                            $wpdb->prepare(
                                "SELECT intent_id FROM %i WHERE order_id = %d AND status IN ('VERIFIED','DELIVERED','SETTLED','PARTIALLY_REFUNDED','REFUND_MANUAL_REVIEW','REFUNDED','REVERSED') LIMIT 1",
                                $tables['intents'],
                                $oid
                            )
                        );
                        if ( empty( $has_intent ) ) {
                            self::upsert_mismatch(
                                'orphan_paid_woo_order:' . $oid,
                                '',
                                $oid,
                                'ORPHAN_PAID_WOO_ORDER',
                                'HIGH',
                                self::order_money_irr( $ord ),
                                0,
                                'NO_VERIFIED_INTENT',
                                (string) $ord->get_status(),
                                [ 'paymentMethod' => (string) $ord->get_payment_method() ]
                            );
                            $stats['mismatchesQueuedCount']++;
                        }
                    }
                }
            }

            if ( function_exists( 'update_option' ) ) {
                update_option( self::OPTION_LAST_DAILY_RUN, $stats, false );
            }

            return $stats;
        } finally {
            PaymentLockIdempotencyService::release_lease( 'reconcile_daily', $lease );
        }
    }

    /**
     * Inserts or updates an open reconciliation mismatch record idempotently by mismatchKey.
     *
     * @param array<string, mixed> $details
     */
    public static function upsert_mismatch(
        string $mismatch_key,
        string $intent_id,
        int $order_id,
        string $mismatch_type,
        string $severity,
        int $expected_irr,
        int $actual_irr,
        string $provider_status,
        string $local_status,
        array $details = []
    ): void {
        self::ensure_mismatch_table();
        global $wpdb;
        if ( ! is_object( $wpdb ) ) {
            return;
        }
        $table = self::get_mismatch_table_name();
        $clean_key = substr( trim( $mismatch_key ), 0, 160 );
        $now       = gmdate( 'Y-m-d H:i:s' );
        $json      = wp_json_encode( $details );
        $json      = is_string( $json ) ? $json : '{}';

        $existing = $wpdb->get_row(
            $wpdb->prepare( 'SELECT id, status FROM %i WHERE mismatch_key = %s LIMIT 1', $table, $clean_key ),
            ARRAY_A
        );

        if ( is_array( $existing ) && ! empty( $existing ) ) {
            if ( 'RESOLVED' === (string) ( $existing['status'] ?? '' ) ) {
                return;
            }
            $wpdb->update(
                $table,
                [
                    'expected_irr'    => $expected_irr,
                    'actual_irr'      => $actual_irr,
                    'provider_status' => substr( $provider_status, 0, 40 ),
                    'local_status'    => substr( $local_status, 0, 40 ),
                    'details_json'    => $json,
                    'updated_at'      => $now,
                ],
                [ 'mismatch_key' => $clean_key ],
                [ '%d', '%d', '%s', '%s', '%s', '%s' ],
                [ '%s' ]
            );
            return;
        }

        $wpdb->insert(
            $table,
            [
                'mismatch_key'    => $clean_key,
                'intent_id'       => substr( $intent_id, 0, 64 ),
                'order_id'        => max( 0, $order_id ),
                'mismatch_type'   => substr( $mismatch_type, 0, 64 ),
                'severity'        => substr( strtoupper( $severity ), 0, 20 ),
                'expected_irr'    => $expected_irr,
                'actual_irr'      => $actual_irr,
                'provider_status' => substr( $provider_status, 0, 40 ),
                'local_status'    => substr( $local_status, 0, 40 ),
                'status'          => 'OPEN',
                'details_json'    => $json,
                'resolved_by'     => 0,
                'resolution_note' => '',
                'created_at'      => $now,
                'updated_at'      => $now,
                'resolved_at'     => null,
            ]
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function list_mismatches( string $status = 'OPEN', int $limit = 50 ): array {
        self::ensure_mismatch_table();
        global $wpdb;
        if ( ! is_object( $wpdb ) ) {
            return [];
        }
        $table  = self::get_mismatch_table_name();
        $lim    = max( 1, min( 200, $limit ) );
        $clean_st = strtoupper( sanitize_key( $status ) );

        if ( 'ALL' === $clean_st ) {
            $rows = $wpdb->get_results(
                $wpdb->prepare( 'SELECT * FROM %i ORDER BY id DESC LIMIT %d', $table, $lim ),
                ARRAY_A
            );
        } else {
            $rows = $wpdb->get_results(
                $wpdb->prepare( 'SELECT * FROM %i WHERE status = %s ORDER BY id DESC LIMIT %d', $table, $clean_st, $lim ),
                ARRAY_A
            );
        }

        if ( ! is_array( $rows ) ) {
            return [];
        }

        return array_map( static function ( array $row ): array {
            $details = json_decode( (string) ( $row['details_json'] ?? '{}' ), true );
            return [
                'mismatchKey'    => (string) ( $row['mismatch_key'] ?? '' ),
                'intentId'       => (string) ( $row['intent_id'] ?? '' ),
                'orderId'        => (int) ( $row['order_id'] ?? 0 ),
                'mismatchType'   => (string) ( $row['mismatch_type'] ?? '' ),
                'severity'       => (string) ( $row['severity'] ?? '' ),
                'expectedIrr'    => (int) ( $row['expected_irr'] ?? 0 ),
                'actualIrr'      => (int) ( $row['actual_irr'] ?? 0 ),
                'providerStatus' => (string) ( $row['provider_status'] ?? '' ),
                'localStatus'    => (string) ( $row['local_status'] ?? '' ),
                'status'         => (string) ( $row['status'] ?? '' ),
                'details'        => is_array( $details ) ? $details : [],
                'resolvedBy'     => (int) ( $row['resolved_by'] ?? 0 ),
                'resolutionNote' => (string) ( $row['resolution_note'] ?? '' ),
                'createdAt'      => (string) ( $row['created_at'] ?? '' ),
                'resolvedAt'     => $row['resolved_at'] ?? null,
            ];
        }, $rows );
    }

    /**
     * Resolves an open mismatch item cleanly with admin audit attribution.
     *
     * @return array<string, mixed>|\WP_Error
     */
    public static function resolve_mismatch( string $mismatch_key, int $admin_user_id, string $note = '' ) {
        self::ensure_mismatch_table();
        global $wpdb;
        if ( ! is_object( $wpdb ) ) {
            return new \WP_Error( 'DB_UNAVAILABLE', 'Database unavailable.', [ 'status' => 500 ] );
        }
        $clean_key = trim( rawurldecode( $mismatch_key ) );
        if ( '' === $clean_key ) {
            return new \WP_Error( 'MISMATCH_KEY_REQUIRED', 'mismatchKey is required.', [ 'status' => 400 ] );
        }

        $table = self::get_mismatch_table_name();
        $row   = $wpdb->get_row(
            $wpdb->prepare( 'SELECT * FROM %i WHERE mismatch_key = %s LIMIT 1', $table, $clean_key ),
            ARRAY_A
        );
        if ( ! is_array( $row ) || empty( $row ) ) {
            return new \WP_Error( 'MISMATCH_NOT_FOUND', 'Reconciliation mismatch not found.', [ 'status' => 404 ] );
        }

        if ( 'RESOLVED' === (string) ( $row['status'] ?? '' ) ) {
            return [
                'ok'          => true,
                'duplicate'   => true,
                'mismatchKey' => $clean_key,
                'status'      => 'RESOLVED',
            ];
        }

        $now        = gmdate( 'Y-m-d H:i:s' );
        $clean_note = trim( substr( sanitize_text_field( $note ), 0, 255 ) );
        $wpdb->update(
            $table,
            [
                'status'          => 'RESOLVED',
                'resolved_by'     => max( 0, $admin_user_id ),
                'resolution_note' => $clean_note,
                'updated_at'      => $now,
                'resolved_at'     => $now,
            ],
            [ 'mismatch_key' => $clean_key ],
            [ '%s', '%d', '%s', '%s', '%s' ],
            [ '%s' ]
        );

        return [
            'ok'             => true,
            'duplicate'      => false,
            'mismatchKey'    => $clean_key,
            'status'         => 'RESOLVED',
            'resolvedBy'     => $admin_user_id,
            'resolutionNote' => $clean_note,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function get_reconciliation_status(): array {
        self::ensure_mismatch_table();
        global $wpdb;
        $open_count = 0;
        if ( is_object( $wpdb ) ) {
            $table      = self::get_mismatch_table_name();
            $open_count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE status = 'OPEN'", $table ) );
        }

        return [
            'hostMode'           => RestInfrastructure::get_provider_mode(),
            'openMismatchCount'  => $open_count,
            'lastNearRealtime'   => function_exists( 'get_option' ) ? get_option( self::OPTION_LAST_NEAR_RT_RUN, null ) : null,
            'lastDaily'          => function_exists( 'get_option' ) ? get_option( self::OPTION_LAST_DAILY_RUN, null ) : null,
            'cronNearRealtimeAt' => function_exists( 'wp_next_scheduled' ) ? wp_next_scheduled( self::CRON_HOOK_NEAR_RT ) : false,
            'cronDailyAt'        => function_exists( 'wp_next_scheduled' ) ? wp_next_scheduled( self::CRON_HOOK_DAILY ) : false,
        ];
    }

    private static function order_money_irr( \WC_Order $order ): int {
        $currency  = strtoupper( (string) $order->get_currency() );
        $raw_total = trim( (string) $order->get_total() );
        $units     = preg_match( '/^\d+$/', $raw_total ) ? (int) $raw_total : (int) round( (float) $raw_total );
        if ( $units < 0 ) {
            return 0;
        }
        $money = ( Money::CURRENCY_IRT === $currency ) ? Money::fromToman( $units ) : Money::fromRial( $units );
        return $money->toRial();
    }

    private static function record_event(
        string $intent_id,
        string $event_type,
        string $from_status,
        string $to_status,
        string $host_mode,
        int $amount_irr,
        string $occurred_at
    ): void {
        global $wpdb;
        if ( ! is_object( $wpdb ) ) {
            return;
        }
        $tables = PaymentSchemaMigration::get_table_names();
        $wpdb->insert(
            $tables['events'],
            [
                'event_id'    => 'pe_' . bin2hex( random_bytes( 12 ) ),
                'intent_id'   => $intent_id,
                'event_type'  => $event_type,
                'from_status' => $from_status,
                'to_status'   => $to_status,
                'host_mode'   => $host_mode,
                'amount_irr'  => $amount_irr,
                'occurred_at' => $occurred_at,
            ],
            [ '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s' ]
        );
    }
}

}
