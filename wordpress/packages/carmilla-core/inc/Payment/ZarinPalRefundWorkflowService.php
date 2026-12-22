<?php
namespace Carmilla\Core\Payment;

use Carmilla\Core\Rest\RestInfrastructure;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( __NAMESPACE__ . '\ZarinPalRefundWorkflowService', false ) ) {

/**
 * Capability-Governed Refund, Reverse, and Fail-Safe Manual Review Workflow (ZarinPal).
 *
 * Implements ADR-039 §4.2, §7 (OD-P05-01), and ZarinPal REST API v4 constraints:
 * - Automated `reverse.json` runs ONLY when account capability `reverse` is enabled,
 *   the request covers the FULL unpaid-refunded IRR amount, and `<= 1800` seconds (30 min)
 *   have elapsed since payment verification (`created_at` fallback).
 * - If ZarinPal returns `-62` (Terminal IP whitelist inactive) or HTTP/API failure,
 *   fails safe into `STATE_REFUND_MANUAL_REVIEW` (`MANUAL_REVIEW` queue row + Woo note).
 * - Whenever automated `refund`/`partial_refund` or `reverse` capability/constraints are absent,
 *   fails safe into `STATE_REFUND_MANUAL_REVIEW` instead of faking an automated payout.
 * - Admin manual resolution transitions `REFUND_MANUAL_REVIEW -> PARTIALLY_REFUNDED | REFUNDED`,
 *   updates `refunded_irr`, logs immutable `EVENT_REFUNDED`, and enqueues/runs `ENTITLEMENT_REVOKE`
 *   when fully refunded.
 *
 * Part of Task P05-PAYMENT-CODE-011.
 */
final class ZarinPalRefundWorkflowService {

    public const REVERSE_WINDOW_SECONDS = 1800;

    /**
     * Evaluates provider capabilities and time/amount constraints for an intent refund request.
     *
     * @param array<string, mixed> $intent
     * @return array<string, mixed>
     */
    public static function assess_capabilities( array $intent, int $amount_irr, ?int $now_ts = null ): array {
        $provider_id      = (string) ( $intent['provider_id'] ?? ZarinPalProvider::PROVIDER_ID );
        $paid_irr         = (int) ( $intent['amount_irr'] ?? 0 );
        $already_refunded = (int) ( $intent['refunded_irr'] ?? 0 );
        $authority        = trim( (string) ( $intent['provider_authority'] ?? '' ) );

        $supports_reverse = ProviderCapabilityRegistry::supports( $provider_id, 'reverse' );
        $supports_refund  = ProviderCapabilityRegistry::supports( $provider_id, 'refund' );
        $supports_partial = ProviderCapabilityRegistry::supports( $provider_id, 'partial_refund' );

        $is_full_amount   = ( $paid_irr > 0 && 0 === $already_refunded && $amount_irr === $paid_irr );
        $anchor_ts        = self::resolve_payment_anchor_ts( $intent );
        $now              = null !== $now_ts ? $now_ts : time();
        $age_seconds      = max( 0, $now - $anchor_ts );
        $within_window    = ( $age_seconds <= self::REVERSE_WINDOW_SECONDS );
        $cur_status       = (string) ( $intent['status'] ?? '' );
        $not_settled      = ( PaymentStateMachine::STATE_SETTLED !== $cur_status );

        if ( $supports_reverse && $is_full_amount && $within_window && $not_settled && '' !== $authority ) {
            return [
                'eligibleOperation'     => 'reverse',
                'supportsReverse'       => true,
                'supportsRefund'        => $supports_refund,
                'supportsPartialRefund' => $supports_partial,
                'isFullAmount'          => true,
                'withinReverseWindow'   => true,
                'ageSeconds'            => $age_seconds,
                'reverseWindowSeconds'  => self::REVERSE_WINDOW_SECONDS,
                'fallbackReason'        => null,
            ];
        }

        if ( $supports_refund && ( $is_full_amount || $supports_partial ) ) {
            return [
                'eligibleOperation'     => 'refund',
                'supportsReverse'       => $supports_reverse,
                'supportsRefund'        => true,
                'supportsPartialRefund' => $supports_partial,
                'isFullAmount'          => $is_full_amount,
                'withinReverseWindow'   => $within_window,
                'ageSeconds'            => $age_seconds,
                'reverseWindowSeconds'  => self::REVERSE_WINDOW_SECONDS,
                'fallbackReason'        => null,
            ];
        }

        $fallback_reason = 'unsupported_provider_refund_capability';
        if ( ! $is_full_amount && ! $supports_partial ) {
            $fallback_reason = $supports_reverse
                ? 'partial_refund_not_eligible_for_reverse_or_provider'
                : 'partial_refund_capability_disabled';
        } elseif ( $supports_reverse && ! $within_window ) {
            $fallback_reason = 'reverse_window_expired_over_30_minutes';
        } elseif ( $supports_reverse && ! $not_settled ) {
            $fallback_reason = 'intent_already_settled_reverse_unavailable';
        } elseif ( $supports_reverse && '' === $authority ) {
            $fallback_reason = 'missing_provider_authority';
        }

        return [
            'eligibleOperation'     => 'manual_review',
            'supportsReverse'       => $supports_reverse,
            'supportsRefund'        => $supports_refund,
            'supportsPartialRefund' => $supports_partial,
            'isFullAmount'          => $is_full_amount,
            'withinReverseWindow'   => $within_window,
            'ageSeconds'            => $age_seconds,
            'reverseWindowSeconds'  => self::REVERSE_WINDOW_SECONDS,
            'fallbackReason'        => $fallback_reason,
        ];
    }

    /**
     * Executes capability-gated reverse/refund or fail-safe queues the request for manual admin review.
     *
     * @return array<string, mixed>|\WP_Error
     */
    public static function request_refund_or_reverse(
        string $intent_id,
        int $amount_irr,
        string $idempotency_key,
        string $reason = '',
        ?int $now_ts = null
    ) {
        if ( $amount_irr <= 0 ) {
            return new \WP_Error( 'INVALID_REFUND_AMOUNT', 'Refund amount must be positive IRR.', [ 'status' => 400 ] );
        }

        $clean_idem = trim( substr( preg_replace( '/[^a-zA-Z0-9._:-]/', '', $idempotency_key ), 0, 128 ) );
        if ( '' === $clean_idem ) {
            return new \WP_Error( 'IDEMPOTENCY_KEY_REQUIRED', 'Refund idempotencyKey is required.', [ 'status' => 400 ] );
        }

        PaymentSchemaMigration::ensure_schema();

        return PaymentLockIdempotencyService::with_intent_lock(
            $intent_id,
            static function () use ( $intent_id, $amount_irr, $clean_idem, $reason, $now_ts ) {
                global $wpdb;
                $tables = PaymentSchemaMigration::get_table_names();
                $intent = self::find_intent_by_id( $intent_id );
                if ( null === $intent ) {
                    return new \WP_Error( 'INTENT_NOT_FOUND', 'Payment intent not found.', [ 'status' => 404 ] );
                }

                $existing = $wpdb->get_row(
                    $wpdb->prepare( 'SELECT * FROM %i WHERE idempotency_key = %s LIMIT 1', $tables['refunds'], $clean_idem ),
                    ARRAY_A
                );
                if ( is_array( $existing ) && ! empty( $existing ) ) {
                    if ( (string) ( $existing['intent_id'] ?? '' ) !== $intent_id || (int) ( $existing['amount_irr'] ?? 0 ) !== $amount_irr ) {
                        return new \WP_Error( 'IDEMPOTENCY_CONFLICT', 'Refund idempotencyKey conflicts with another refund.', [ 'status' => 409 ] );
                    }
                    $ex_status = (string) ( $existing['status'] ?? '' );
                    if ( in_array( $ex_status, [ 'COMPLETED', 'MANUAL_REVIEW' ], true ) ) {
                        return [
                            'ok'           => true,
                            'duplicate'    => true,
                            'mode'         => 'MANUAL_REVIEW' === $ex_status ? 'manual_review' : ( PaymentStateMachine::STATE_REVERSED === (string) $intent['status'] ? 'reversed' : 'refunded' ),
                            'refundId'     => (string) ( $existing['refund_id'] ?? '' ),
                            'intentId'     => $intent_id,
                            'status'       => $ex_status,
                            'intentStatus' => (string) ( $intent['status'] ?? '' ),
                            'refundedIrr'  => (int) ( $intent['refunded_irr'] ?? 0 ),
                        ];
                    }
                    $refund_id = (string) ( $existing['refund_id'] ?? '' );
                } else {
                    $refund_id = 'rf_' . bin2hex( random_bytes( 12 ) );
                }

                $cur_status = (string) ( $intent['status'] ?? '' );
                if ( ! PaymentStateMachine::isVerifiedOrBeyond( $cur_status ) ) {
                    return new \WP_Error( 'INTENT_NOT_REFUNDABLE', 'Refund requires a verified payment intent.', [ 'status' => 409 ] );
                }

                $paid_irr     = (int) ( $intent['amount_irr'] ?? 0 );
                $refunded_irr = (int) ( $intent['refunded_irr'] ?? 0 );
                if ( ( $refunded_irr + $amount_irr ) > $paid_irr ) {
                    return new \WP_Error( 'REFUND_EXCEEDS_PAID_AMOUNT', 'Cumulative refund exceeds paid amount.', [ 'status' => 422 ] );
                }

                $host_mode   = RestInfrastructure::get_provider_mode();
                $now         = gmdate( 'Y-m-d H:i:s' );
                $assessment  = self::assess_capabilities( $intent, $amount_irr, $now_ts );
                $clean_note  = trim( substr( sanitize_text_field( $reason ), 0, 180 ) );

                if ( ! is_array( $existing ) || empty( $existing ) ) {
                    $wpdb->insert(
                        $tables['refunds'],
                        [
                            'refund_id'       => $refund_id,
                            'idempotency_key' => $clean_idem,
                            'intent_id'       => $intent_id,
                            'amount_irr'      => $amount_irr,
                            'status'          => 'PENDING',
                            'reason'          => $clean_note,
                            'created_at'      => $now,
                        ],
                        [ '%s', '%s', '%s', '%d', '%s', '%s', '%s' ]
                    );
                    self::record_event( $intent_id, PaymentStateMachine::EVENT_REFUND_REQUESTED, $cur_status, $cur_status, $host_mode, $amount_irr, $now );
                }

                $provider_id     = strtolower( sanitize_key( (string) ( $intent['provider_id'] ?? ZarinPalProvider::PROVIDER_ID ) ) );
                $fallback_from   = null;
                $fallback_reason = $assessment['fallbackReason'];

                if ( 'reverse' === $assessment['eligibleOperation'] && PaymentStateMachine::canTransition( $cur_status, PaymentStateMachine::STATE_REVERSED ) ) {
                    $rev = ( DirectPspProvider::PROVIDER_ID === $provider_id && class_exists( DirectPspProvider::class ) )
                        ? DirectPspProvider::reverse_payment( $intent, $clean_note )
                        : ZarinPalProvider::reverse_payment( (string) ( $intent['provider_authority'] ?? '' ) );
                    if ( ! is_wp_error( $rev ) && ! empty( $rev['ok'] ) ) {
                        $wpdb->update(
                            $tables['refunds'],
                            [
                                'status' => 'COMPLETED',
                                'reason' => substr( trim( $clean_note . " [{$provider_id}_reverse_ok]" ), 0, 255 ),
                            ],
                            [ 'refund_id' => $refund_id ],
                            [ '%s', '%s' ],
                            [ '%s' ]
                        );
                        $wpdb->update(
                            $tables['intents'],
                            [
                                'status'       => PaymentStateMachine::STATE_REVERSED,
                                'refunded_irr' => $paid_irr,
                                'updated_at'   => $now,
                            ],
                            [ 'intent_id' => $intent_id ],
                            [ '%s', '%d', '%s' ],
                            [ '%s' ]
                        );
                        self::record_event(
                            $intent_id,
                            PaymentStateMachine::EVENT_REVERSED,
                            $cur_status,
                            PaymentStateMachine::STATE_REVERSED,
                            $host_mode,
                            $amount_irr,
                            $now
                        );
                        if ( class_exists( OutboxFulfillmentService::class ) ) {
                            OutboxFulfillmentService::enqueue_revoke_for_intent( $intent_id, $clean_note ?: "{$provider_id}_reverse" );
                            OutboxFulfillmentService::process_intent_outbox( $intent_id, true );
                        }
                        self::annotate_woo_order(
                            (int) ( $intent['order_id'] ?? 0 ),
                            sprintf(
                                'تراکنش درگاه (%s) با موفقیت به صورت آنی برگشت داده شد (Reverse). شناسه بازپرداخت: %s | مبلغ: %s ریال',
                                $provider_id,
                                $refund_id,
                                number_format( $amount_irr )
                            ),
                            true
                        );

                        return [
                            'ok'           => true,
                            'duplicate'    => false,
                            'mode'         => 'reversed',
                            'refundId'     => $refund_id,
                            'intentId'     => $intent_id,
                            'status'       => 'COMPLETED',
                            'intentStatus' => PaymentStateMachine::STATE_REVERSED,
                            'refundedIrr'  => $paid_irr,
                            'assessment'   => $assessment,
                        ];
                    }

                    $err_data        = is_wp_error( $rev ) ? (array) $rev->get_error_data() : [];
                    $zp_code         = isset( $err_data['zpCode'] ) ? (int) $err_data['zpCode'] : ( isset( $err_data['sepCode'] ) ? (int) $err_data['sepCode'] : 0 );
                    $fallback_from   = 'reverse';
                    $fallback_reason = ( -62 === $zp_code )
                        ? 'reverse_ip_whitelist_required_-62'
                        : ( 'reverse_provider_rejected_' . ( $zp_code ?: 'error' ) );
                }

                // Fail-safe Manual Review Queue (never fakes automated GraphQL/PSP refund)
                $next_intent = PaymentStateMachine::canTransition( $cur_status, PaymentStateMachine::STATE_REFUND_MANUAL_REVIEW )
                    ? PaymentStateMachine::STATE_REFUND_MANUAL_REVIEW
                    : $cur_status;

                $stored_reason = substr( trim( $clean_note . ' [manual:' . (string) ( $fallback_reason ?: 'manual_review' ) . ']' ), 0, 255 );
                $wpdb->update(
                    $tables['refunds'],
                    [
                        'status' => 'MANUAL_REVIEW',
                        'reason' => $stored_reason,
                    ],
                    [ 'refund_id' => $refund_id ],
                    [ '%s', '%s' ],
                    [ '%s' ]
                );
                if ( $next_intent !== $cur_status ) {
                    $wpdb->update(
                        $tables['intents'],
                        [
                            'status'     => $next_intent,
                            'updated_at' => $now,
                        ],
                        [ 'intent_id' => $intent_id ],
                        [ '%s', '%s' ],
                        [ '%s' ]
                    );
                }
                self::record_event(
                    $intent_id,
                    PaymentStateMachine::EVENT_REFUND_MANUAL_QUEUE,
                    $cur_status,
                    $next_intent,
                    $host_mode,
                    $amount_irr,
                    $now
                );

                self::annotate_woo_order(
                    (int) ( $intent['order_id'] ?? 0 ),
                    sprintf(
                        'درخواست استرداد زرین‌پال نیازمند بررسی و واریز دستی از پنل زرین‌پال است (Manual Review). شناسه صف: %s | مبلغ: %s ریال | دلیل: %s',
                        $refund_id,
                        number_format( $amount_irr ),
                        (string) $fallback_reason
                    ),
                    false
                );

                return [
                    'ok'             => true,
                    'duplicate'      => false,
                    'mode'           => 'manual_review',
                    'refundId'       => $refund_id,
                    'intentId'       => $intent_id,
                    'status'         => 'MANUAL_REVIEW',
                    'intentStatus'   => $next_intent,
                    'refundedIrr'    => $refunded_irr,
                    'fallbackFrom'   => $fallback_from,
                    'fallbackReason' => $fallback_reason,
                    'assessment'     => $assessment,
                ];
            }
        );
    }

    /**
     * Resolves a queued manual-review refund after an admin performs the transfer in ZarinPal/bank.
     *
     * @return array<string, mixed>|\WP_Error
     */
    public static function resolve_manual_review(
        string $refund_id,
        int $admin_user_id,
        string $bank_ref,
        string $note = ''
    ) {
        $clean_refund_id = trim( sanitize_text_field( $refund_id ) );
        $clean_bank_ref  = trim( substr( sanitize_text_field( $bank_ref ), 0, 96 ) );
        if ( '' === $clean_refund_id ) {
            return new \WP_Error( 'REFUND_ID_REQUIRED', 'refundId is required.', [ 'status' => 400 ] );
        }
        if ( '' === $clean_bank_ref ) {
            return new \WP_Error( 'BANK_REF_REQUIRED', 'Transfer bankRef is required to resolve manual review.', [ 'status' => 400 ] );
        }

        PaymentSchemaMigration::ensure_schema();

        global $wpdb;
        $tables  = PaymentSchemaMigration::get_table_names();
        $row_pre = $wpdb->get_row(
            $wpdb->prepare( 'SELECT intent_id FROM %i WHERE refund_id = %s LIMIT 1', $tables['refunds'], $clean_refund_id ),
            ARRAY_A
        );
        if ( ! is_array( $row_pre ) || empty( $row_pre['intent_id'] ) ) {
            return new \WP_Error( 'REFUND_NOT_FOUND', 'Refund queue item not found.', [ 'status' => 404 ] );
        }

        $intent_id = (string) $row_pre['intent_id'];

        return PaymentLockIdempotencyService::with_intent_lock(
            $intent_id,
            static function () use ( $clean_refund_id, $intent_id, $admin_user_id, $clean_bank_ref, $note ) {
                global $wpdb;
                $tables = PaymentSchemaMigration::get_table_names();
                $refund = $wpdb->get_row(
                    $wpdb->prepare( 'SELECT * FROM %i WHERE refund_id = %s LIMIT 1', $tables['refunds'], $clean_refund_id ),
                    ARRAY_A
                );
                $intent = self::find_intent_by_id( $intent_id );

                if ( ! is_array( $refund ) || empty( $refund ) || null === $intent ) {
                    return new \WP_Error( 'REFUND_NOT_FOUND', 'Refund or intent record missing.', [ 'status' => 404 ] );
                }

                $cur_refund_status = (string) ( $refund['status'] ?? '' );
                $cur_intent_status = (string) ( $intent['status'] ?? '' );
                if ( 'COMPLETED' === $cur_refund_status ) {
                    return [
                        'ok'           => true,
                        'duplicate'    => true,
                        'refundId'     => $clean_refund_id,
                        'intentId'     => $intent_id,
                        'status'       => 'COMPLETED',
                        'intentStatus' => $cur_intent_status,
                        'refundedIrr'  => (int) ( $intent['refunded_irr'] ?? 0 ),
                    ];
                }
                if ( 'MANUAL_REVIEW' !== $cur_refund_status ) {
                    return new \WP_Error( 'REFUND_NOT_MANUAL_REVIEW', 'Refund is not awaiting manual review.', [ 'status' => 409 ] );
                }

                $paid_irr     = (int) ( $intent['amount_irr'] ?? 0 );
                $refunded_irr = (int) ( $intent['refunded_irr'] ?? 0 );
                $delta_irr    = (int) ( $refund['amount_irr'] ?? 0 );
                $new_refunded = $refunded_irr + $delta_irr;

                if ( $delta_irr <= 0 || $new_refunded > $paid_irr ) {
                    return new \WP_Error( 'REFUND_EXCEEDS_PAID_AMOUNT', 'Manual refund exceeds paid amount.', [ 'status' => 422 ] );
                }

                $next_intent = ( $new_refunded >= $paid_irr )
                    ? PaymentStateMachine::STATE_REFUNDED
                    : PaymentStateMachine::STATE_PARTIALLY_REFUNDED;

                if ( ! PaymentStateMachine::canTransition( $cur_intent_status, $next_intent ) ) {
                    return new \WP_Error(
                        'INVALID_REFUND_TRANSITION',
                        sprintf( 'Cannot transition intent %s -> %s', $cur_intent_status, $next_intent ),
                        [ 'status' => 409 ]
                    );
                }

                $now       = gmdate( 'Y-m-d H:i:s' );
                $host_mode = RestInfrastructure::get_provider_mode();
                $old_rsn   = trim( (string) ( $refund['reason'] ?? '' ) );
                $clean_nt  = trim( sanitize_text_field( $note ) );
                $new_rsn   = substr(
                    trim( $old_rsn . sprintf( ' [resolved_ref:%s|admin:%d%s]', $clean_bank_ref, $admin_user_id, '' !== $clean_nt ? '|' . $clean_nt : '' ) ),
                    0,
                    255
                );

                $wpdb->update(
                    $tables['refunds'],
                    [
                        'status' => 'COMPLETED',
                        'reason' => $new_rsn,
                    ],
                    [ 'refund_id' => $clean_refund_id ],
                    [ '%s', '%s' ],
                    [ '%s' ]
                );

                $wpdb->update(
                    $tables['intents'],
                    [
                        'status'       => $next_intent,
                        'refunded_irr' => $new_refunded,
                        'updated_at'   => $now,
                    ],
                    [ 'intent_id' => $intent_id ],
                    [ '%s', '%d', '%s' ],
                    [ '%s' ]
                );

                self::record_event(
                    $intent_id,
                    PaymentStateMachine::EVENT_REFUNDED,
                    $cur_intent_status,
                    $next_intent,
                    $host_mode,
                    $delta_irr,
                    $now
                );

                $is_full = ( PaymentStateMachine::STATE_REFUNDED === $next_intent );
                if ( $is_full && class_exists( OutboxFulfillmentService::class ) ) {
                    OutboxFulfillmentService::enqueue_revoke_for_intent( $intent_id, 'manual_refund_resolved:' . $clean_bank_ref );
                    OutboxFulfillmentService::process_intent_outbox( $intent_id, true );
                }

                self::annotate_woo_order(
                    (int) ( $intent['order_id'] ?? 0 ),
                    sprintf(
                        'استرداد دستی توسط مدیر (#%d) تأیید شد. شناسه واریز بانکی: %s | مبلغ: %s ریال%s',
                        $admin_user_id,
                        $clean_bank_ref,
                        number_format( $delta_irr ),
                        '' !== $clean_nt ? ' | یادداشت: ' . $clean_nt : ''
                    ),
                    $is_full
                );

                return [
                    'ok'           => true,
                    'duplicate'    => false,
                    'refundId'     => $clean_refund_id,
                    'intentId'     => $intent_id,
                    'status'       => 'COMPLETED',
                    'intentStatus' => $next_intent,
                    'refundedIrr'  => $new_refunded,
                    'bankRef'      => $clean_bank_ref,
                ];
            }
        );
    }

    /**
     * Lists refund requests currently awaiting manual review by finance/admin staff.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function list_manual_reviews( int $limit = 50 ): array {
        PaymentSchemaMigration::ensure_schema();
        global $wpdb;
        if ( ! is_object( $wpdb ) ) {
            return [];
        }
        $tables = PaymentSchemaMigration::get_table_names();
        $lim    = max( 1, min( 200, $limit ) );
        $rows   = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT r.refund_id, r.intent_id, r.amount_irr, r.status, r.reason, r.created_at,
                        i.order_id, i.user_id, i.provider_id, i.provider_authority, i.provider_ref,
                        i.amount_irr AS intent_amount_irr, i.refunded_irr AS intent_refunded_irr, i.status AS intent_status
                 FROM %i r
                 INNER JOIN %i i ON i.intent_id = r.intent_id
                 WHERE r.status = %s
                 ORDER BY r.id DESC
                 LIMIT %d",
                $tables['refunds'],
                $tables['intents'],
                'MANUAL_REVIEW',
                $lim
            ),
            ARRAY_A
        );

        if ( ! is_array( $rows ) ) {
            return [];
        }

        return array_map( static function ( array $row ): array {
            return [
                'refundId'          => (string) ( $row['refund_id'] ?? '' ),
                'intentId'          => (string) ( $row['intent_id'] ?? '' ),
                'orderId'           => (int) ( $row['order_id'] ?? 0 ),
                'userId'            => (int) ( $row['user_id'] ?? 0 ),
                'providerId'        => (string) ( $row['provider_id'] ?? '' ),
                'providerAuthority' => (string) ( $row['provider_authority'] ?? '' ),
                'providerRef'       => (string) ( $row['provider_ref'] ?? '' ),
                'amountIrr'         => (int) ( $row['amount_irr'] ?? 0 ),
                'intentAmountIrr'   => (int) ( $row['intent_amount_irr'] ?? 0 ),
                'intentRefundedIrr' => (int) ( $row['intent_refunded_irr'] ?? 0 ),
                'status'            => (string) ( $row['status'] ?? '' ),
                'intentStatus'      => (string) ( $row['intent_status'] ?? '' ),
                'reason'            => (string) ( $row['reason'] ?? '' ),
                'createdAt'         => (string) ( $row['created_at'] ?? '' ),
            ];
        }, $rows );
    }

    /**
     * Resolves the most authoritative verified/paid intent row for a WooCommerce order.
     *
     * @return array<string, mixed>|null
     */
    public static function find_refundable_intent_for_order( int $order_id, string $provider_id = ZarinPalProvider::PROVIDER_ID ): ?array {
        PaymentSchemaMigration::ensure_schema();
        global $wpdb;
        if ( ! is_object( $wpdb ) || $order_id <= 0 ) {
            return null;
        }
        $clean_provider = strtolower( sanitize_key( $provider_id ) );
        if ( '' === $clean_provider ) {
            $clean_provider = ZarinPalProvider::PROVIDER_ID;
        }
        $tables = PaymentSchemaMigration::get_table_names();
        $rows   = $wpdb->get_results(
            $wpdb->prepare(
                'SELECT * FROM %i WHERE order_id = %d AND provider_id = %s ORDER BY id DESC LIMIT 10',
                $tables['intents'],
                $order_id,
                $clean_provider
            ),
            ARRAY_A
        );
        if ( ! is_array( $rows ) ) {
            return null;
        }
        foreach ( $rows as $row ) {
            if ( PaymentStateMachine::isVerifiedOrBeyond( (string) ( $row['status'] ?? '' ) ) ) {
                return $row;
            }
        }
        return null;
    }

    /**
     * @param array<string, mixed> $intent
     */
    private static function resolve_payment_anchor_ts( array $intent ): int {
        global $wpdb;
        $intent_id = (string) ( $intent['intent_id'] ?? '' );
        if ( is_object( $wpdb ) && '' !== $intent_id ) {
            $tables = PaymentSchemaMigration::get_table_names();
            $ts_str = $wpdb->get_var(
                $wpdb->prepare(
                    'SELECT occurred_at FROM %i WHERE intent_id = %s AND event_type = %s ORDER BY id ASC LIMIT 1',
                    $tables['events'],
                    $intent_id,
                    PaymentStateMachine::EVENT_VERIFIED
                )
            );
            if ( is_string( $ts_str ) && '' !== trim( $ts_str ) ) {
                $parsed = strtotime( trim( $ts_str ) . ' UTC' );
                if ( false !== $parsed && $parsed > 0 ) {
                    return $parsed;
                }
            }
        }
        $created = trim( (string) ( $intent['created_at'] ?? '' ) );
        $parsed  = '' !== $created ? strtotime( $created . ' UTC' ) : false;
        return ( false !== $parsed && $parsed > 0 ) ? $parsed : time();
    }

    private static function annotate_woo_order( int $order_id, string $note, bool $mark_refunded ): void {
        if ( $order_id <= 0 || ! function_exists( 'wc_get_order' ) ) {
            return;
        }
        $order = wc_get_order( $order_id );
        if ( ! ( $order instanceof \WC_Order ) ) {
            return;
        }
        $order->add_order_note( $note );
        if ( $mark_refunded && 'refunded' !== $order->get_status() ) {
            $order->set_status( 'refunded', 'تغییر وضعیت خودکار سفارش پس از بازگشت/استرداد کامل وجه' );
        }
        $order->save();
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function find_intent_by_id( string $intent_id ): ?array {
        global $wpdb;
        if ( ! is_object( $wpdb ) ) {
            return null;
        }
        $tables = PaymentSchemaMigration::get_table_names();
        $row    = $wpdb->get_row(
            $wpdb->prepare( 'SELECT * FROM %i WHERE intent_id = %s LIMIT 1', $tables['intents'], $intent_id ),
            ARRAY_A
        );
        return is_array( $row ) && ! empty( $row ) ? $row : null;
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
