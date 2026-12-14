<?php
namespace Carmilla\Core\Payment;

use Carmilla\Core\Rest\RestInfrastructure;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( __NAMESPACE__ . '\PaymentLockIdempotencyService', false ) ) {

/**
 * Shared Core Intent Lock, Duplicate Suppression, Out-of-Order Guard & Crash Recovery Service.
 *
 * Covers Callback, Deliver/Outbox, and Refund paths identically across Theme-only,
 * Plugin-only, and Co-install hosts via MariaDB GET_LOCK + option lease + UNIQUE keys.
 *
 * Part of Task P05-PAYMENT-CODE-008 (ADR-039 §3 & §5.3).
 */
final class PaymentLockIdempotencyService {

    /** @var callable|null */
    private static $fault_injector_for_test = null;

    public static function set_fault_injector_for_test( ?callable $injector ): void {
        self::$fault_injector_for_test = $injector;
    }

    private static function trigger_fault( string $stage ): void {
        if ( null !== self::$fault_injector_for_test ) {
            call_user_func( self::$fault_injector_for_test, $stage );
        }
    }

    /**
     * Acquires an exclusive non-blocking lease lock (option lease + MariaDB GET_LOCK when available).
     * Automatically recovers stale locks whose TTL expired from crashed workers.
     */
    public static function acquire_lease( string $scope_key, int $ttl_seconds = 30 ): ?string {
        $hash  = substr( hash( 'sha256', $scope_key ), 0, 32 );
        $opt   = 'carmilla_plock_' . $hash;
        $token = bin2hex( random_bytes( 12 ) );
        $now   = time();
        $exp   = $now + max( 1, $ttl_seconds );

        if ( function_exists( 'add_option' ) ) {
            $added = add_option( $opt, [ 'token' => $token, 'expires' => $exp ], '', 'no' );
            if ( ! $added ) {
                $existing = get_option( $opt, null );
                if ( is_array( $existing ) && isset( $existing['expires'] ) && $now > (int) $existing['expires'] ) {
                    // Recover expired lease from crashed holder atomically if unchanged.
                    update_option( $opt, [ 'token' => $token, 'expires' => $exp ], false );
                    $confirm = get_option( $opt, null );
                    if ( ! is_array( $confirm ) || ( $confirm['token'] ?? '' ) !== $token ) {
                        return null;
                    }
                } else {
                    return null;
                }
            }
        }

        global $wpdb;
        if ( is_object( $wpdb ) && method_exists( $wpdb, 'get_var' ) ) {
            $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 0)', 'cpl_' . $hash ) );
        }

        return $token;
    }

    public static function release_lease( string $scope_key, string $lease_token ): void {
        $hash = substr( hash( 'sha256', $scope_key ), 0, 32 );
        $opt  = 'carmilla_plock_' . $hash;

        if ( function_exists( 'get_option' ) && function_exists( 'delete_option' ) ) {
            $existing = get_option( $opt, null );
            if ( is_array( $existing ) && ( $existing['token'] ?? '' ) === $lease_token ) {
                delete_option( $opt );
            }
        }

        global $wpdb;
        if ( is_object( $wpdb ) && method_exists( $wpdb, 'get_var' ) ) {
            $wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', 'cpl_' . $hash ) );
        }
    }

    /**
     * Executes $fn under an intent-scoped exclusive lease lock.
     *
     * @return mixed
     */
    public static function with_intent_lock( string $intent_id, callable $fn, int $ttl_seconds = 30 ) {
        $scope = 'intent_' . $intent_id;
        $lease = self::acquire_lease( $scope, $ttl_seconds );
        if ( null === $lease ) {
            return new \WP_Error( 'LOCK_CONTENTION', 'Payment intent is currently locked by another operation.', [ 'status' => 423 ] );
        }

        try {
            return $fn();
        } finally {
            self::release_lease( $scope, $lease );
        }
    }

    /**
     * Crash-recovery reconciliation for a VERIFIED+ intent whose WooCommerce order completion was interrupted.
     *
     * @return array<string, mixed>|\WP_Error
     */
    public static function recover_intent( string $intent_id ) {
        PaymentSchemaMigration::ensure_schema();

        return self::with_intent_lock( $intent_id, static function () use ( $intent_id ) {
            $intent = self::find_intent_by_id( $intent_id );
            if ( null === $intent ) {
                return new \WP_Error( 'INTENT_NOT_FOUND', 'Payment intent not found.', [ 'status' => 404 ] );
            }

            $status       = (string) ( $intent['status'] ?? '' );
            $healed_order = false;

            if ( PaymentStateMachine::isVerifiedOrBeyond( $status ) && function_exists( 'wc_get_order' ) ) {
                $order = wc_get_order( (int) ( $intent['order_id'] ?? 0 ) );
                if ( $order instanceof \WC_Order && ! $order->is_paid() ) {
                    $ref = (string) ( $intent['provider_ref'] ?? '' );
                    $order->payment_complete( $ref );
                    $order->add_order_note( 'بازیابی خودکار وضعیت پرداخت پس از وقفه (Crash Recovery).' );
                    $healed_order = true;
                }
                if ( class_exists( OutboxFulfillmentService::class )
                    && ! in_array( $status, [ PaymentStateMachine::STATE_REFUNDED, PaymentStateMachine::STATE_REVERSED ], true )
                ) {
                    OutboxFulfillmentService::enqueue_grant_for_intent( $intent_id, ( $order instanceof \WC_Order ) ? $order : null );
                    OutboxFulfillmentService::process_intent_outbox( $intent_id, true );
                }
            }

            return [
                'ok'          => true,
                'intentId'    => $intent_id,
                'status'      => $status,
                'healedOrder' => $healed_order,
            ];
        } );
    }

    /**
     * Locked, idempotent, crash-recoverable delivery / outbox execution.
     * Rejects out-of-order execution prior to VERIFIED.
     *
     * @param string[]      $feature_ids
     * @param callable|null $deliver_fn
     * @return array<string, mixed>|\WP_Error
     */
    public static function execute_deliver(
        string $intent_id,
        string $effect_key,
        array $feature_ids = [],
        ?callable $deliver_fn = null,
        bool $allow_defer = false
    ) {
        $clean_effect = trim( substr( preg_replace( '/[^a-zA-Z0-9._:-]/', '', $effect_key ), 0, 128 ) );
        if ( '' === $clean_effect ) {
            return new \WP_Error( 'INVALID_EFFECT_KEY', 'effectKey is required.', [ 'status' => 400 ] );
        }

        PaymentSchemaMigration::ensure_schema();

        return self::with_intent_lock( $intent_id, static function () use ( $intent_id, $clean_effect, $feature_ids, $deliver_fn ) {
            global $wpdb;
            $tables = PaymentSchemaMigration::get_table_names();
            $intent = self::find_intent_by_id( $intent_id );

            if ( null === $intent ) {
                return new \WP_Error( 'INTENT_NOT_FOUND', 'Payment intent not found.', [ 'status' => 404 ] );
            }

            $cur_status = (string) ( $intent['status'] ?? '' );
            if ( ! PaymentStateMachine::isVerifiedOrBeyond( $cur_status ) ) {
                return new \WP_Error(
                    'OUT_OF_ORDER_NOT_VERIFIED',
                    'Delivery cannot run before S2S payment verification.',
                    [ 'status' => 409 ]
                );
            }

            $existing = $wpdb->get_row(
                $wpdb->prepare( "SELECT * FROM `{$tables['outbox']}` WHERE effect_key = %s LIMIT 1", $clean_effect ),
                ARRAY_A
            );

            if ( is_array( $existing ) && ! empty( $existing ) ) {
                if ( (string) ( $existing['intent_id'] ?? '' ) !== $intent_id ) {
                    return new \WP_Error( 'IDEMPOTENCY_CONFLICT', 'effectKey already bound to another intent.', [ 'status' => 409 ] );
                }
                if ( 'PROCESSED' === (string) ( $existing['status'] ?? '' ) ) {
                    return [
                        'ok'        => true,
                        'duplicate' => true,
                        'intentId'  => $intent_id,
                        'effectKey' => $clean_effect,
                        'status'    => 'PROCESSED',
                    ];
                }
                // Existing PENDING row -> crash recovery resumes below without inserting a duplicate outbox row.
                $outbox_id = (int) $existing['id'];
                $attempts  = (int) ( $existing['attempts'] ?? 0 ) + 1;
            } else {
                $now = gmdate( 'Y-m-d H:i:s' );
                $wpdb->insert(
                    $tables['outbox'],
                    [
                        'effect_key'   => $clean_effect,
                        'intent_id'    => $intent_id,
                        'effect_type'  => 'ENTITLEMENT_GRANT',
                        'payload_json' => wp_json_encode( [ 'features' => array_values( $feature_ids ) ] ),
                        'status'       => 'PENDING',
                        'attempts'     => 1,
                        'created_at'   => $now,
                        'processed_at' => null,
                    ],
                    [ '%s', '%s', '%s', '%s', '%s', '%d', '%s', null ]
                );
                $outbox_id = (int) $wpdb->insert_id;
                $attempts  = 1;
            }

            $wpdb->update(
                $tables['outbox'],
                [ 'attempts' => $attempts ],
                [ 'id' => $outbox_id ],
                [ '%d' ],
                [ '%d' ]
            );

            // Allow testing crash after PENDING outbox persistence, prior to deliver execution.
            self::trigger_fault( 'deliver_before_complete' );

            if ( null !== $deliver_fn ) {
                $res = call_user_func( $deliver_fn, $intent, $feature_ids );
                if ( is_wp_error( $res ) ) {
                    return $res;
                }
                if ( false === $res ) {
                    return new \WP_Error( 'DELIVER_FAILED', 'Delivery callback returned false.', [ 'status' => 502 ] );
                }
            }

            $now = gmdate( 'Y-m-d H:i:s' );
            $wpdb->update(
                $tables['outbox'],
                [
                    'status'       => 'PROCESSED',
                    'processed_at' => $now,
                ],
                [ 'id' => $outbox_id ],
                [ '%s', '%s' ],
                [ '%d' ]
            );

            if ( PaymentStateMachine::STATE_VERIFIED === $cur_status ) {
                $wpdb->update(
                    $tables['intents'],
                    [
                        'status'     => PaymentStateMachine::STATE_DELIVERED,
                        'updated_at' => $now,
                    ],
                    [ 'intent_id' => $intent_id ],
                    [ '%s', '%s' ],
                    [ '%s' ]
                );
                self::record_event(
                    $intent_id,
                    PaymentStateMachine::EVENT_DELIVERED,
                    $cur_status,
                    PaymentStateMachine::STATE_DELIVERED,
                    RestInfrastructure::get_provider_mode(),
                    (int) ( $intent['amount_irr'] ?? 0 ),
                    $now
                );
            }

            return [
                'ok'        => true,
                'duplicate' => false,
                'intentId'  => $intent_id,
                'effectKey' => $clean_effect,
                'status'    => 'PROCESSED',
            ];
        } );
    }

    /**
     * Locked, idempotent, crash-recoverable refund execution in integer IRR minor units.
     *
     * @return array<string, mixed>|\WP_Error
     */
    public static function execute_refund(
        string $intent_id,
        int $amount_irr,
        string $idempotency_key,
        string $reason = '',
        ?callable $provider_refund_fn = null
    ) {
        if ( $amount_irr <= 0 ) {
            return new \WP_Error( 'INVALID_REFUND_AMOUNT', 'Refund amount must be positive IRR.', [ 'status' => 400 ] );
        }
        $clean_idem = trim( substr( preg_replace( '/[^a-zA-Z0-9._:-]/', '', $idempotency_key ), 0, 128 ) );
        if ( '' === $clean_idem ) {
            return new \WP_Error( 'IDEMPOTENCY_KEY_REQUIRED', 'Refund idempotencyKey is required.', [ 'status' => 400 ] );
        }

        PaymentSchemaMigration::ensure_schema();

        return self::with_intent_lock( $intent_id, static function () use ( $intent_id, $amount_irr, $clean_idem, $reason, $provider_refund_fn ) {
            global $wpdb;
            $tables = PaymentSchemaMigration::get_table_names();
            $intent = self::find_intent_by_id( $intent_id );

            if ( null === $intent ) {
                return new \WP_Error( 'INTENT_NOT_FOUND', 'Payment intent not found.', [ 'status' => 404 ] );
            }

            $existing = $wpdb->get_row(
                $wpdb->prepare( "SELECT * FROM `{$tables['refunds']}` WHERE idempotency_key = %s LIMIT 1", $clean_idem ),
                ARRAY_A
            );

            if ( is_array( $existing ) && ! empty( $existing ) ) {
                if ( (string) ( $existing['intent_id'] ?? '' ) !== $intent_id || (int) ( $existing['amount_irr'] ?? 0 ) !== $amount_irr ) {
                    return new \WP_Error( 'IDEMPOTENCY_CONFLICT', 'Refund idempotencyKey conflicts with another refund.', [ 'status' => 409 ] );
                }
                $ex_status = (string) ( $existing['status'] ?? '' );
                if ( in_array( $ex_status, [ 'COMPLETED', 'MANUAL_REVIEW' ], true ) ) {
                    return [
                        'ok'          => true,
                        'duplicate'   => true,
                        'refundId'    => (string) ( $existing['refund_id'] ?? '' ),
                        'intentId'    => $intent_id,
                        'status'      => $ex_status,
                        'refundedIrr' => (int) ( $intent['refunded_irr'] ?? 0 ),
                    ];
                }
                // Crash recovery resumes PENDING refund row cleanly.
                $refund_id = (string) ( $existing['refund_id'] ?? '' );
            } else {
                $refund_id = 'rf_' . bin2hex( random_bytes( 12 ) );
            }

            $cur_status = (string) ( $intent['status'] ?? '' );
            if ( ! PaymentStateMachine::isVerifiedOrBeyond( $cur_status ) ) {
                return new \WP_Error( 'INTENT_NOT_REFUNDABLE', 'Refund requires verified payment.', [ 'status' => 409 ] );
            }

            $paid_irr     = (int) ( $intent['amount_irr'] ?? 0 );
            $refunded_irr = (int) ( $intent['refunded_irr'] ?? 0 );
            if ( ( $refunded_irr + $amount_irr ) > $paid_irr ) {
                return new \WP_Error( 'REFUND_EXCEEDS_PAID_AMOUNT', 'Cumulative refund exceeds paid amount.', [ 'status' => 422 ] );
            }

            $host_mode = RestInfrastructure::get_provider_mode();
            $now       = gmdate( 'Y-m-d H:i:s' );

            if ( ! is_array( $existing ) || empty( $existing ) ) {
                $wpdb->insert(
                    $tables['refunds'],
                    [
                        'refund_id'       => $refund_id,
                        'idempotency_key' => $clean_idem,
                        'intent_id'       => $intent_id,
                        'amount_irr'      => $amount_irr,
                        'status'          => 'PENDING',
                        'reason'          => substr( sanitize_text_field( $reason ), 0, 255 ),
                        'created_at'      => $now,
                    ],
                    [ '%s', '%s', '%s', '%d', '%s', '%s', '%s' ]
                );
                self::record_event( $intent_id, PaymentStateMachine::EVENT_REFUND_REQUESTED, $cur_status, $cur_status, $host_mode, $amount_irr, $now );
            }

            self::trigger_fault( 'refund_before_commit' );

            $provider_id = (string) ( $intent['provider_id'] ?? '' );
            $manual_only = ( null === $provider_refund_fn ) && ! ProviderCapabilityRegistry::supports( $provider_id, 'refund' );

            if ( ! $manual_only && null !== $provider_refund_fn ) {
                $p_res = call_user_func( $provider_refund_fn, $intent, $amount_irr, $reason );
                if ( is_wp_error( $p_res ) ) {
                    return $p_res;
                }
                if ( empty( $p_res['ok'] ) ) {
                    return new \WP_Error( 'PROVIDER_REFUND_FAILED', (string) ( $p_res['message'] ?? 'Provider refund failed.' ), [ 'status' => 502 ] );
                }
            }

            $new_refunded = $refunded_irr + $amount_irr;
            if ( $manual_only ) {
                $refund_status = 'MANUAL_REVIEW';
                $next_intent   = PaymentStateMachine::STATE_REFUND_MANUAL_REVIEW;
                $event_type    = PaymentStateMachine::EVENT_REFUND_MANUAL_QUEUE;
            } else {
                $refund_status = 'COMPLETED';
                $next_intent   = ( $new_refunded >= $paid_irr )
                    ? PaymentStateMachine::STATE_REFUNDED
                    : PaymentStateMachine::STATE_PARTIALLY_REFUNDED;
                $event_type    = PaymentStateMachine::EVENT_REFUNDED;
            }

            $wpdb->update(
                $tables['refunds'],
                [ 'status' => $refund_status ],
                [ 'refund_id' => $refund_id ],
                [ '%s' ],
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

            self::record_event( $intent_id, $event_type, $cur_status, $next_intent, $host_mode, $amount_irr, $now );

            if ( PaymentStateMachine::STATE_REFUNDED === $next_intent && class_exists( OutboxFulfillmentService::class ) ) {
                OutboxFulfillmentService::enqueue_revoke_for_intent( $intent_id, $reason ?: 'full_refund' );
                OutboxFulfillmentService::process_intent_outbox( $intent_id, true );
            }

            return [
                'ok'          => true,
                'duplicate'   => false,
                'refundId'    => $refund_id,
                'intentId'    => $intent_id,
                'status'      => $refund_status,
                'intentStatus'=> $next_intent,
                'refundedIrr' => $new_refunded,
            ];
        } );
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
            $wpdb->prepare( "SELECT * FROM `{$tables['intents']}` WHERE intent_id = %s LIMIT 1", $intent_id ),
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
