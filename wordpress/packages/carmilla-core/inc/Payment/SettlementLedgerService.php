<?php
namespace Carmilla\Core\Payment;

use Carmilla\Core\Rest\RestInfrastructure;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( __NAMESPACE__ . '\SettlementLedgerService', false ) ) {

/**
 * Shared Core Settlement Ledger, Dashboard Aggregates & CSV Fallback Service.
 *
 * Implements ADR-039 §3 and P05-PAYMENT-OPS-013 identically across Theme-only, Plugin-only,
 * and Co-install WordPress hosts:
 * - Persists canonical integer IRR gross, fee, reserve, net, and settled timestamp per (intent, batch).
 * - Separates gross / fee / reserve / net / date in dashboard summaries, daily breakdowns, and REST responses.
 * - Provides CSV export and bank/provider settlement CSV import fallback with mismatch detection.
 *
 * Part of Task P05-PAYMENT-OPS-013.
 */
final class SettlementLedgerService {

    public const NONCE_CSV_EXPORT = 'carmilla_settlement_csv_export_nonce';
    public const NONCE_CSV_IMPORT = 'carmilla_settlement_csv_import_nonce';

    private static bool $handlers_registered = false;

    public static function register_admin_post_handlers(): void {
        if ( self::$handlers_registered || ! function_exists( 'add_action' ) ) {
            return;
        }
        self::$handlers_registered = true;
        add_action( 'admin_post_carmilla_settlement_csv_export', [ self::class, 'handle_admin_csv_export' ] );
        add_action( 'admin_post_carmilla_settlement_csv_import', [ self::class, 'handle_admin_csv_import' ] );
    }

    /**
     * Records a settlement batch entry atomically with exact integer minor-unit arithmetic.
     *
     * @return array<string, mixed>|\WP_Error
     */
    public static function record_settlement(
        string $intent_id,
        int $fee_irr,
        int $reserve_irr,
        string $batch_id,
        ?string $settled_at = null,
        string $status = 'SETTLED'
    ) {
        $clean_intent_id = trim( sanitize_text_field( $intent_id ) );
        $clean_batch_id  = trim( substr( preg_replace( '/[^a-zA-Z0-9._:-]/', '', $batch_id ), 0, 64 ) );
        $clean_status    = strtoupper( trim( sanitize_key( $status ) ) ) ?: 'SETTLED';

        if ( '' === $clean_intent_id ) {
            return new \WP_Error( 'INTENT_ID_REQUIRED', 'intentId is required.', [ 'status' => 400 ] );
        }
        if ( '' === $clean_batch_id ) {
            return new \WP_Error( 'BATCH_ID_REQUIRED', 'batchId is required.', [ 'status' => 400 ] );
        }
        if ( $fee_irr < 0 || $reserve_irr < 0 ) {
            return new \WP_Error( 'INVALID_SETTLEMENT_MATH', 'Fee and reserve IRR must be non-negative integers.', [ 'status' => 422 ] );
        }

        $settled_mysql = self::normalize_datetime_utc( $settled_at );

        PaymentSchemaMigration::ensure_schema();

        return PaymentLockIdempotencyService::with_intent_lock(
            $clean_intent_id,
            static function () use ( $clean_intent_id, $fee_irr, $reserve_irr, $clean_batch_id, $settled_mysql, $clean_status ) {
                global $wpdb;
                $tables = PaymentSchemaMigration::get_table_names();
                $intent = $wpdb->get_row(
                    $wpdb->prepare( 'SELECT * FROM %i WHERE intent_id = %s LIMIT 1', $tables['intents'], $clean_intent_id ),
                    ARRAY_A
                );

                if ( ! is_array( $intent ) || empty( $intent ) ) {
                    return new \WP_Error( 'INTENT_NOT_FOUND', 'Payment intent not found.', [ 'status' => 404 ] );
                }

                $existing = $wpdb->get_row(
                    $wpdb->prepare(
                        'SELECT * FROM %i WHERE intent_id = %s AND batch_id = %s LIMIT 1',
                        $tables['settlements'],
                        $clean_intent_id,
                        $clean_batch_id
                    ),
                    ARRAY_A
                );
                if ( is_array( $existing ) && ! empty( $existing ) ) {
                    if ( (int) $existing['fee_irr'] !== $fee_irr || (int) $existing['reserve_irr'] !== $reserve_irr ) {
                        return new \WP_Error( 'IDEMPOTENCY_CONFLICT', 'Settlement entry conflicts with existing batch fee/reserve.', [ 'status' => 409 ] );
                    }
                    return [
                        'ok'         => true,
                        'duplicate'  => true,
                        'settlement' => self::format_settlement_row( $existing, $intent ),
                    ];
                }

                $cur_status = (string) ( $intent['status'] ?? '' );
                if ( ! PaymentStateMachine::isVerifiedOrBeyond( $cur_status )
                    || in_array( $cur_status, [ PaymentStateMachine::STATE_REFUNDED, PaymentStateMachine::STATE_REVERSED ], true )
                ) {
                    return new \WP_Error( 'INTENT_NOT_SETTLEABLE', 'Only verified/delivered intents can be settled.', [ 'status' => 409 ] );
                }

                $gross_irr = (int) ( $intent['amount_irr'] ?? 0 );
                if ( ( $fee_irr + $reserve_irr ) > $gross_irr ) {
                    return new \WP_Error( 'INVALID_SETTLEMENT_MATH', 'Sum of fee and reserve exceeds gross IRR.', [ 'status' => 422 ] );
                }

                $record = new SettlementRecord(
                    'st_' . bin2hex( random_bytes( 12 ) ),
                    $clean_intent_id,
                    $clean_batch_id,
                    Money::fromRial( $gross_irr ),
                    Money::fromRial( $fee_irr ),
                    Money::fromRial( $reserve_irr ),
                    $clean_status
                );
                $net_irr = $record->getNetAmount()->toRial();

                $inserted = $wpdb->insert(
                    $tables['settlements'],
                    [
                        'settlement_id' => $record->getSettlementId(),
                        'intent_id'     => $clean_intent_id,
                        'batch_id'      => $clean_batch_id,
                        'gross_irr'     => $gross_irr,
                        'fee_irr'       => $fee_irr,
                        'reserve_irr'   => $reserve_irr,
                        'net_irr'       => $net_irr,
                        'status'        => $clean_status,
                        'settled_at'    => $settled_mysql,
                    ],
                    [ '%s', '%s', '%s', '%d', '%d', '%d', '%d', '%s', '%s' ]
                );

                if ( false === $inserted ) {
                    return new \WP_Error( 'SETTLEMENT_PERSIST_FAILED', 'Failed to persist settlement record.', [ 'status' => 500 ] );
                }

                $now       = gmdate( 'Y-m-d H:i:s' );
                $host_mode = RestInfrastructure::get_provider_mode();
                if ( PaymentStateMachine::canTransition( $cur_status, PaymentStateMachine::STATE_SETTLED ) ) {
                    $wpdb->update(
                        $tables['intents'],
                        [ 'status' => PaymentStateMachine::STATE_SETTLED, 'updated_at' => $now ],
                        [ 'intent_id' => $clean_intent_id ],
                        [ '%s', '%s' ],
                        [ '%s' ]
                    );
                    $next_status = PaymentStateMachine::STATE_SETTLED;
                } else {
                    $next_status = $cur_status;
                }

                self::record_event( $clean_intent_id, PaymentStateMachine::EVENT_SETTLED, $cur_status, $next_status, $host_mode, $net_irr, $now );

                $saved_row = [
                    'settlement_id' => $record->getSettlementId(),
                    'intent_id'     => $clean_intent_id,
                    'batch_id'      => $clean_batch_id,
                    'gross_irr'     => $gross_irr,
                    'fee_irr'       => $fee_irr,
                    'reserve_irr'   => $reserve_irr,
                    'net_irr'       => $net_irr,
                    'status'        => $clean_status,
                    'settled_at'    => $settled_mysql,
                ];

                return [
                    'ok'         => true,
                    'duplicate'  => false,
                    'settlement' => self::format_settlement_row( $saved_row, $intent ),
                ];
            }
        );
    }

    /**
     * Imports a settlement CSV fallback sheet, matching rows cleanly and isolating drift into mismatch queue.
     *
     * @return array<string, mixed>|\WP_Error
     */
    public static function import_csv( string $csv_content, string $provider_id = 'zarinpal' ) {
        $clean_csv = trim( str_replace( "\r\n", "\n", $csv_content ) );
        if ( '' === $clean_csv ) {
            return new \WP_Error( 'EMPTY_CSV', 'Settlement CSV content cannot be empty.', [ 'status' => 400 ] );
        }
        // Strip UTF-8 BOM if present
        $clean_csv = preg_replace( '/^\xEF\xBB\xBF/', '', $clean_csv );

        $lines = array_values( array_filter( explode( "\n", (string) $clean_csv ), static function ( string $l ): bool {
            return '' !== trim( $l );
        } ) );
        if ( count( $lines ) < 2 ) {
            return new \WP_Error( 'CSV_NO_DATA_ROWS', 'Settlement CSV must contain a header row and at least one data row.', [ 'status' => 400 ] );
        }

        $headers = array_map( static function ( $h ): string {
            return strtolower( trim( (string) $h ) );
        }, str_getcsv( $lines[0] ) );

        $clean_provider = strtolower( sanitize_key( $provider_id ) ) ?: 'zarinpal';
        PaymentSchemaMigration::ensure_schema();
        global $wpdb;
        $tables = PaymentSchemaMigration::get_table_names();

        $imported   = 0;
        $duplicates = 0;
        $mismatches = 0;
        $errors     = [];

        for ( $i = 1; $i < count( $lines ); $i++ ) {
            $cols = str_getcsv( $lines[ $i ] );
            if ( count( $cols ) !== count( $headers ) ) {
                $errors[] = sprintf( 'Row %d column count mismatch.', $i + 1 );
                continue;
            }
            $row_map = array_combine( $headers, $cols );
            if ( ! is_array( $row_map ) ) {
                continue;
            }

            $batch_id   = trim( (string) ( $row_map['batch_id'] ?? '' ) );
            $intent_ref = trim( (string) ( $row_map['intent_id'] ?? '' ) );
            $prov_ref   = trim( (string) ( $row_map['provider_ref'] ?? '' ) );
            $authority  = trim( (string) ( $row_map['authority'] ?? $row_map['provider_authority'] ?? '' ) );
            $order_ref  = (int) ( $row_map['order_id'] ?? 0 );

            $intent = null;
            if ( '' !== $intent_ref ) {
                $intent = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE intent_id = %s LIMIT 1', $tables['intents'], $intent_ref ), ARRAY_A );
            } elseif ( '' !== $prov_ref ) {
                $intent = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE provider_id = %s AND provider_ref = %s LIMIT 1', $tables['intents'], $clean_provider, $prov_ref ), ARRAY_A );
            } elseif ( '' !== $authority ) {
                $intent = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE provider_id = %s AND provider_authority = %s LIMIT 1', $tables['intents'], $clean_provider, $authority ), ARRAY_A );
            } elseif ( $order_ref > 0 ) {
                $intent = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE order_id = %d ORDER BY id DESC LIMIT 1', $tables['intents'], $order_ref ), ARRAY_A );
            }

            if ( ! is_array( $intent ) || empty( $intent ) ) {
                $missing_key = 'settlement_csv_missing_intent:' . hash( 'sha256', $lines[ $i ] );
                if ( class_exists( PaymentReconciliationService::class ) ) {
                    PaymentReconciliationService::upsert_mismatch(
                        $missing_key,
                        $intent_ref,
                        $order_ref,
                        'SETTLEMENT_CSV_MISSING_INTENT',
                        'HIGH',
                        (int) ( $row_map['gross_irr'] ?? 0 ),
                        0,
                        'CSV_IMPORT',
                        'NOT_FOUND',
                        [ 'row' => $i + 1, 'batchId' => $batch_id, 'providerRef' => $prov_ref ]
                    );
                }
                $mismatches++;
                continue;
            }

            $iid          = (string) $intent['intent_id'];
            $expected_irr = (int) ( $intent['amount_irr'] ?? 0 );
            $csv_gross    = isset( $row_map['gross_irr'] ) && '' !== trim( (string) $row_map['gross_irr'] )
                ? (int) $row_map['gross_irr']
                : $expected_irr;
            $fee_irr      = isset( $row_map['fee_irr'] ) ? (int) $row_map['fee_irr'] : 0;
            $reserve_irr  = isset( $row_map['reserve_irr'] ) ? (int) $row_map['reserve_irr'] : 0;
            $csv_net      = isset( $row_map['net_irr'] ) && '' !== trim( (string) $row_map['net_irr'] )
                ? (int) $row_map['net_irr']
                : ( $csv_gross - $fee_irr - $reserve_irr );

            if ( $csv_gross !== $expected_irr || ( $csv_gross - $fee_irr - $reserve_irr ) !== $csv_net ) {
                if ( class_exists( PaymentReconciliationService::class ) ) {
                    PaymentReconciliationService::upsert_mismatch(
                        'settlement_csv_mismatch:' . $iid,
                        $iid,
                        (int) ( $intent['order_id'] ?? 0 ),
                        'SETTLEMENT_CSV_MISMATCH',
                        'CRITICAL',
                        $expected_irr,
                        $csv_gross,
                        'CSV_IMPORT',
                        (string) ( $intent['status'] ?? '' ),
                        [ 'batchId' => $batch_id, 'csvNetIrr' => $csv_net, 'feeIrr' => $fee_irr, 'reserveIrr' => $reserve_irr ]
                    );
                }
                $mismatches++;
                continue;
            }

            $settled_at = (string) ( $row_map['settled_at'] ?? $row_map['date'] ?? '' );
            $status     = (string) ( $row_map['status'] ?? 'SETTLED' );
            $rec        = self::record_settlement( $iid, $fee_irr, $reserve_irr, $batch_id ?: ( 'csv_' . gmdate( 'Ymd' ) ), $settled_at, $status );
            if ( is_wp_error( $rec ) ) {
                $errors[] = sprintf( 'Row %d (%s): %s', $i + 1, $iid, $rec->get_error_message() );
            } elseif ( ! empty( $rec['duplicate'] ) ) {
                $duplicates++;
            } else {
                $imported++;
            }
        }

        return [
            'ok'             => true,
            'importedCount'  => $imported,
            'duplicateCount' => $duplicates,
            'mismatchCount'  => $mismatches,
            'errors'         => $errors,
        ];
    }

    /**
     * Queries settlement ledger items plus aggregated period/daily/provider breakdown.
     *
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public static function query_ledger( array $filters = [] ): array {
        PaymentSchemaMigration::ensure_schema();
        global $wpdb;
        if ( ! is_object( $wpdb ) ) {
            return [
                'summary'           => [ 'entryCount' => 0, 'totalGrossIrr' => 0, 'totalFeeIrr' => 0, 'totalReserveIrr' => 0, 'totalNetIrr' => 0 ],
                'items'             => [],
                'dailyBreakdown'    => [],
                'providerBreakdown' => [],
            ];
        }

        $tables   = PaymentSchemaMigration::get_table_names();
        $where    = [ '1=1' ];
        $params   = [];

        $provider = strtolower( sanitize_key( (string) ( $filters['providerId'] ?? '' ) ) );
        $batch_id = trim( sanitize_text_field( (string) ( $filters['batchId'] ?? '' ) ) );
        $status   = strtoupper( sanitize_key( (string) ( $filters['status'] ?? '' ) ) );
        $date_from = trim( (string) ( $filters['dateFrom'] ?? '' ) );
        $date_to   = trim( (string) ( $filters['dateTo'] ?? '' ) );
        $limit     = isset( $filters['limit'] ) ? max( 1, min( 500, (int) $filters['limit'] ) ) : 100;

        if ( '' !== $provider ) {
            $where[]  = 'i.provider_id = %s';
            $params[] = $provider;
        }
        if ( '' !== $batch_id ) {
            $where[]  = 's.batch_id = %s';
            $params[] = $batch_id;
        }
        if ( '' !== $status ) {
            $where[]  = 's.status = %s';
            $params[] = $status;
        }
        if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date_from ) ) {
            $where[]  = 's.settled_at >= %s';
            $params[] = $date_from . ' 00:00:00';
        }
        if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date_to ) ) {
            $where[]  = 's.settled_at <= %s';
            $params[] = $date_to . ' 23:59:59';
        }

        $where_sql = implode( ' AND ', $where );
        $sql       = "SELECT s.*, i.order_id, i.provider_id
                      FROM `{$tables['settlements']}` s
                      INNER JOIN `{$tables['intents']}` i ON i.intent_id = s.intent_id
                      WHERE {$where_sql}
                      ORDER BY s.settled_at DESC, s.id DESC
                      LIMIT %d";
        $params[]  = $limit;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.NotPrepared -- $where_sql contains only static fragments with %s/%d placeholders prepared below.
        $rows = $wpdb->get_results( $wpdb->prepare( $sql, $params ), ARRAY_A );
        $rows = is_array( $rows ) ? $rows : [];

        $items              = [];
        $total_gross        = 0;
        $total_fee          = 0;
        $total_reserve      = 0;
        $total_net          = 0;
        $daily_map          = [];
        $provider_map       = [];

        foreach ( $rows as $row ) {
            $item = self::format_settlement_row( $row, $row );
            $items[] = $item;

            $g = (int) $item['grossIrr'];
            $f = (int) $item['feeIrr'];
            $r = (int) $item['reserveIrr'];
            $n = (int) $item['netIrr'];
            $total_gross   += $g;
            $total_fee     += $f;
            $total_reserve += $r;
            $total_net     += $n;

            $d = (string) $item['settledDate'];
            if ( ! isset( $daily_map[ $d ] ) ) {
                $daily_map[ $d ] = [ 'date' => $d, 'entryCount' => 0, 'grossIrr' => 0, 'feeIrr' => 0, 'reserveIrr' => 0, 'netIrr' => 0 ];
            }
            $daily_map[ $d ]['entryCount']++;
            $daily_map[ $d ]['grossIrr']   += $g;
            $daily_map[ $d ]['feeIrr']     += $f;
            $daily_map[ $d ]['reserveIrr'] += $r;
            $daily_map[ $d ]['netIrr']     += $n;

            $pid = (string) $item['providerId'];
            if ( ! isset( $provider_map[ $pid ] ) ) {
                $provider_map[ $pid ] = [ 'providerId' => $pid, 'entryCount' => 0, 'grossIrr' => 0, 'feeIrr' => 0, 'reserveIrr' => 0, 'netIrr' => 0 ];
            }
            $provider_map[ $pid ]['entryCount']++;
            $provider_map[ $pid ]['grossIrr']   += $g;
            $provider_map[ $pid ]['feeIrr']     += $f;
            $provider_map[ $pid ]['reserveIrr'] += $r;
            $provider_map[ $pid ]['netIrr']     += $n;
        }

        return [
            'summary' => [
                'entryCount'         => count( $items ),
                'totalGrossIrr'      => $total_gross,
                'totalFeeIrr'        => $total_fee,
                'totalReserveIrr'    => $total_reserve,
                'totalNetIrr'        => $total_net,
                'totalGrossIrt'      => Money::fromRial( $total_gross )->toTomanRounded(),
                'totalFeeIrt'        => Money::fromRial( $total_fee )->toTomanRounded(),
                'totalReserveIrt'    => Money::fromRial( $total_reserve )->toTomanRounded(),
                'totalNetIrt'        => Money::fromRial( $total_net )->toTomanRounded(),
            ],
            'items'             => $items,
            'dailyBreakdown'    => array_values( $daily_map ),
            'providerBreakdown' => array_values( $provider_map ),
        ];
    }

    /**
     * Generates a formula-safe UTF-8 CSV export separating gross, fee, reserve, net, and date.
     *
     * @param array<string, mixed> $filters
     */
    public static function export_csv( array $filters = [] ): string {
        $filters['limit'] = $filters['limit'] ?? 500;
        $ledger           = self::query_ledger( $filters );

        $lines = [
            implode( ',', [
                'settlement_id',
                'intent_id',
                'order_id',
                'provider_id',
                'batch_id',
                'gross_irr',
                'fee_irr',
                'reserve_irr',
                'net_irr',
                'status',
                'settled_date',
                'settled_at',
            ] ),
        ];

        foreach ( (array) ( $ledger['items'] ?? [] ) as $item ) {
            $cells = [
                self::escape_csv_cell( (string) ( $item['settlementId'] ?? '' ) ),
                self::escape_csv_cell( (string) ( $item['intentId'] ?? '' ) ),
                (string) (int) ( $item['orderId'] ?? 0 ),
                self::escape_csv_cell( (string) ( $item['providerId'] ?? '' ) ),
                self::escape_csv_cell( (string) ( $item['batchId'] ?? '' ) ),
                (string) (int) ( $item['grossIrr'] ?? 0 ),
                (string) (int) ( $item['feeIrr'] ?? 0 ),
                (string) (int) ( $item['reserveIrr'] ?? 0 ),
                (string) (int) ( $item['netIrr'] ?? 0 ),
                self::escape_csv_cell( (string) ( $item['status'] ?? '' ) ),
                self::escape_csv_cell( (string) ( $item['settledDate'] ?? '' ) ),
                self::escape_csv_cell( (string) ( $item['settledAt'] ?? '' ) ),
            ];
            $lines[] = implode( ',', $cells );
        }

        return "\xEF\xBB\xBF" . implode( "\n", $lines ) . "\n";
    }

    public static function handle_admin_csv_export(): void {
        if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'carmilla_manage_settings' ) ) {
            wp_die( 'Unauthorized', 403 );
        }
        check_admin_referer( self::NONCE_CSV_EXPORT );

        $csv      = self::export_csv( [] );
        $filename = 'carmilla-settlements-' . gmdate( 'Y-m-d' ) . '.csv';
        header( 'Content-Type: text/csv; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
        echo $csv; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        exit;
    }

    public static function handle_admin_csv_import(): void {
        if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'carmilla_manage_settings' ) ) {
            wp_die( 'Unauthorized', 403 );
        }
        check_admin_referer( self::NONCE_CSV_IMPORT );

        $provider = sanitize_key( (string) ( $_POST['provider_id'] ?? 'zarinpal' ) );
        $raw_csv  = sanitize_textarea_field( wp_unslash( (string) ( $_POST['settlement_csv_payload'] ?? '' ) ) );
        $res      = self::import_csv( $raw_csv, $provider );
        $q        = is_wp_error( $res )
            ? [ 'carmilla_settlement_err' => rawurlencode( $res->get_error_message() ) ]
            : [
                'carmilla_settlement_imported'   => (int) ( $res['importedCount'] ?? 0 ),
                'carmilla_settlement_mismatches' => (int) ( $res['mismatchCount'] ?? 0 ),
            ];

        wp_safe_redirect( add_query_arg( $q, admin_url( 'admin.php?page=carmilla-settings' ) ) );
        exit;
    }

    /**
     * @param array<string, mixed> $row
     * @param array<string, mixed> $intent
     * @return array<string, mixed>
     */
    private static function format_settlement_row( array $row, array $intent ): array {
        $gross_irr   = (int) ( $row['gross_irr'] ?? 0 );
        $fee_irr     = (int) ( $row['fee_irr'] ?? 0 );
        $reserve_irr = (int) ( $row['reserve_irr'] ?? 0 );
        $net_irr     = (int) ( $row['net_irr'] ?? 0 );
        $settled_at  = (string) ( $row['settled_at'] ?? '' );
        $date_part   = strlen( $settled_at ) >= 10 ? substr( $settled_at, 0, 10 ) : '';

        return [
            'settlementId'     => (string) ( $row['settlement_id'] ?? '' ),
            'intentId'         => (string) ( $row['intent_id'] ?? '' ),
            'orderId'          => (int) ( $intent['order_id'] ?? $row['order_id'] ?? 0 ),
            'providerId'       => (string) ( $intent['provider_id'] ?? $row['provider_id'] ?? '' ),
            'batchId'          => (string) ( $row['batch_id'] ?? '' ),
            'grossIrr'         => $gross_irr,
            'feeIrr'           => $fee_irr,
            'reserveIrr'       => $reserve_irr,
            'netIrr'           => $net_irr,
            'grossIrtRounded'  => Money::fromRial( max( 0, $gross_irr ) )->toTomanRounded(),
            'feeIrtRounded'    => Money::fromRial( max( 0, $fee_irr ) )->toTomanRounded(),
            'reserveIrtRounded'=> Money::fromRial( max( 0, $reserve_irr ) )->toTomanRounded(),
            'netIrtRounded'    => Money::fromRial( max( 0, $net_irr ) )->toTomanRounded(),
            'status'           => (string) ( $row['status'] ?? 'SETTLED' ),
            'settledDate'      => $date_part,
            'settledAt'        => $settled_at,
        ];
    }

    private static function normalize_datetime_utc( ?string $raw ): string {
        $trimmed = trim( (string) $raw );
        if ( '' === $trimmed ) {
            return gmdate( 'Y-m-d H:i:s' );
        }
        $ts = strtotime( $trimmed . ' UTC' );
        if ( false === $ts ) {
            $ts = strtotime( $trimmed );
        }
        return false !== $ts ? gmdate( 'Y-m-d H:i:s', $ts ) : gmdate( 'Y-m-d H:i:s' );
    }

    private static function escape_csv_cell( string $val ): string {
        $clean = str_replace( [ "\r", "\n" ], ' ', $val );
        if ( '' !== $clean && in_array( $clean[0], [ '=', '+', '-', '@', "\t" ], true ) ) {
            $clean = "'" . $clean;
        }
        return '"' . str_replace( '"', '""', $clean ) . '"';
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
