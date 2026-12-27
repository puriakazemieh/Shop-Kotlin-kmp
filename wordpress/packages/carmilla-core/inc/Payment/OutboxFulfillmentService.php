<?php
namespace Carmilla\Core\Payment;

use Carmilla\Core\Rest\RestInfrastructure;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( __NAMESPACE__ . '\OutboxFulfillmentService', false ) ) {

/**
 * Shared Core Transactional Outbox Fulfillment & Entitlement Grant/Revoke Service.
 *
 * Guarantees that a crash between S2S verification and domain entitlement granting
 * (Academy courses, Clinic appointments, Commerce features) never loses an entitlement:
 * - Enqueues durable `ENTITLEMENT_GRANT` rows in `carmilla_payment_outbox` (`UNIQUE effect_key`)
 * - Processes pending outbox items under per-intent locks with crash recovery & retry backoff
 * - Reverses / revokes granted entitlements cleanly on full refund or reverse (`ENTITLEMENT_REVOKE`)
 * - Operates identically across Theme-only, Plugin-only, and Co-install hosts.
 *
 * Part of Task P05-PAYMENT-CODE-009 (ADR-039 §3).
 */
final class OutboxFulfillmentService {

    public const MAX_ATTEMPTS      = 5;
    public const USER_META_LEDGER  = 'carmilla_granted_entitlements';

    /** @var callable|null */
    private static $fault_injector_for_test = null;

    public static function set_fault_injector_for_test( ?callable $injector ): void {
        self::$fault_injector_for_test = $injector;
    }

    public static function trigger_fault( string $stage ): void {
        if ( null !== self::$fault_injector_for_test ) {
            call_user_func( self::$fault_injector_for_test, $stage );
        }
    }

    /**
     * Enqueues an idempotent ENTITLEMENT_GRANT outbox job for a VERIFIED+ intent.
     *
     * @return array<string, mixed>|\WP_Error
     */
    public static function enqueue_grant_for_intent( string $intent_id, ?\WC_Order $order = null ) {
        PaymentSchemaMigration::ensure_schema();
        global $wpdb;
        $tables = PaymentSchemaMigration::get_table_names();

        $intent = $wpdb->get_row(
            $wpdb->prepare( 'SELECT * FROM %i WHERE intent_id = %s LIMIT 1', $tables['intents'], $intent_id ),
            ARRAY_A
        );
        if ( ! is_array( $intent ) || empty( $intent ) ) {
            return new \WP_Error( 'INTENT_NOT_FOUND', 'Payment intent not found.', [ 'status' => 404 ] );
        }

        $effect_key = 'grant_' . $intent_id;
        $existing   = $wpdb->get_row(
            $wpdb->prepare( 'SELECT * FROM %i WHERE effect_key = %s LIMIT 1', $tables['outbox'], $effect_key ),
            ARRAY_A
        );
        if ( is_array( $existing ) && ! empty( $existing ) ) {
            return [ 'ok' => true, 'duplicate' => true, 'effectKey' => $effect_key, 'outboxId' => (int) $existing['id'] ];
        }

        if ( null === $order && function_exists( 'wc_get_order' ) && (int) ( $intent['order_id'] ?? 0 ) > 0 ) {
            $loaded = wc_get_order( (int) $intent['order_id'] );
            if ( $loaded instanceof \WC_Order ) {
                $order = $loaded;
            }
        }

        $targets = self::resolve_order_entitlement_targets( $order, $intent );
        $now     = gmdate( 'Y-m-d H:i:s' );

        $inserted = $wpdb->insert(
            $tables['outbox'],
            [
                'effect_key'   => $effect_key,
                'intent_id'    => $intent_id,
                'effect_type'  => 'ENTITLEMENT_GRANT',
                'payload_json' => wp_json_encode( $targets ),
                'status'       => 'PENDING',
                'attempts'     => 0,
                'created_at'   => $now,
                'processed_at' => null,
            ],
            [ '%s', '%s', '%s', '%s', '%s', '%d', '%s', null ]
        );

        if ( false === $inserted ) {
            $raced = $wpdb->get_row(
                $wpdb->prepare( 'SELECT * FROM %i WHERE effect_key = %s LIMIT 1', $tables['outbox'], $effect_key ),
                ARRAY_A
            );
            if ( is_array( $raced ) && ! empty( $raced ) ) {
                return [ 'ok' => true, 'duplicate' => true, 'effectKey' => $effect_key, 'outboxId' => (int) $raced['id'] ];
            }
            return new \WP_Error( 'OUTBOX_ENQUEUE_FAILED', 'Failed to enqueue outbox grant.', [ 'status' => 500 ] );
        }

        return [ 'ok' => true, 'duplicate' => false, 'effectKey' => $effect_key, 'outboxId' => (int) $wpdb->insert_id ];
    }

    /**
     * Enqueues an idempotent ENTITLEMENT_REVOKE outbox job on full refund / reverse.
     *
     * @return array<string, mixed>|\WP_Error
     */
    public static function enqueue_revoke_for_intent( string $intent_id, string $reason = 'full_refund' ) {
        PaymentSchemaMigration::ensure_schema();
        global $wpdb;
        $tables = PaymentSchemaMigration::get_table_names();

        $intent = $wpdb->get_row(
            $wpdb->prepare( 'SELECT * FROM %i WHERE intent_id = %s LIMIT 1', $tables['intents'], $intent_id ),
            ARRAY_A
        );
        if ( ! is_array( $intent ) || empty( $intent ) ) {
            return new \WP_Error( 'INTENT_NOT_FOUND', 'Payment intent not found.', [ 'status' => 404 ] );
        }

        $effect_key = 'revoke_' . $intent_id;
        $existing   = $wpdb->get_row(
            $wpdb->prepare( 'SELECT * FROM %i WHERE effect_key = %s LIMIT 1', $tables['outbox'], $effect_key ),
            ARRAY_A
        );
        if ( is_array( $existing ) && ! empty( $existing ) ) {
            return [ 'ok' => true, 'duplicate' => true, 'effectKey' => $effect_key, 'outboxId' => (int) $existing['id'] ];
        }

        $order = ( function_exists( 'wc_get_order' ) && (int) ( $intent['order_id'] ?? 0 ) > 0 )
            ? wc_get_order( (int) $intent['order_id'] )
            : null;

        $targets           = self::resolve_order_entitlement_targets( ( $order instanceof \WC_Order ) ? $order : null, $intent );
        $targets['reason'] = sanitize_text_field( $reason );
        $now               = gmdate( 'Y-m-d H:i:s' );

        $wpdb->insert(
            $tables['outbox'],
            [
                'effect_key'   => $effect_key,
                'intent_id'    => $intent_id,
                'effect_type'  => 'ENTITLEMENT_REVOKE',
                'payload_json' => wp_json_encode( $targets ),
                'status'       => 'PENDING',
                'attempts'     => 0,
                'created_at'   => $now,
                'processed_at' => null,
            ],
            [ '%s', '%s', '%s', '%s', '%s', '%d', '%s', null ]
        );

        return [ 'ok' => true, 'duplicate' => false, 'effectKey' => $effect_key, 'outboxId' => (int) $wpdb->insert_id ];
    }

    /**
     * Processes pending outbox items for a specific intent (safe inside or outside intent lock).
     *
     * @return array<string, mixed>
     */
    public static function process_intent_outbox( string $intent_id, bool $already_locked = false ): array {
        PaymentSchemaMigration::ensure_schema();
        global $wpdb;
        $tables = PaymentSchemaMigration::get_table_names();
        $rows   = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM %i WHERE intent_id = %s AND status = 'PENDING' ORDER BY id ASC",
                $tables['outbox'],
                $intent_id
            ),
            ARRAY_A
        );

        $processed = 0;
        $errors    = 0;
        if ( is_array( $rows ) ) {
            foreach ( $rows as $row ) {
                $res = $already_locked
                    ? self::process_single_locked_row( $row )
                    : self::process_row_with_lock( $row );
                if ( is_wp_error( $res ) ) {
                    $errors++;
                } else {
                    $processed++;
                }
            }
        }

        return [ 'ok' => ( 0 === $errors ), 'processed' => $processed, 'errors' => $errors ];
    }

    /**
     * Worker sweep across all pending outbox fulfillment rows (used by recovery/cron).
     *
     * @return array<string, mixed>
     */
    public static function process_pending_outbox( int $limit = 50 ): array {
        PaymentSchemaMigration::ensure_schema();
        global $wpdb;
        $tables = PaymentSchemaMigration::get_table_names();
        $rows   = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT * FROM %i WHERE status = 'PENDING' ORDER BY id ASC LIMIT %d",
                $tables['outbox'],
                max( 1, $limit )
            ),
            ARRAY_A
        );

        $processed = 0;
        $errors    = 0;
        if ( is_array( $rows ) ) {
            foreach ( $rows as $row ) {
                $res = self::process_row_with_lock( $row );
                if ( is_wp_error( $res ) ) {
                    $errors++;
                } else {
                    $processed++;
                }
            }
        }

        return [ 'ok' => ( 0 === $errors ), 'processed' => $processed, 'errors' => $errors ];
    }

    /**
     * Reads a user's authoritative payment entitlement record for a specific intent.
     *
     * @return array<string, mixed>|null
     */
    public static function get_user_entitlement( int $user_id, string $intent_id ): ?array {
        if ( $user_id <= 0 || '' === $intent_id || ! function_exists( 'get_user_meta' ) ) {
            return null;
        }
        $ledger = get_user_meta( $user_id, self::USER_META_LEDGER, true );
        return ( is_array( $ledger ) && isset( $ledger[ $intent_id ] ) && is_array( $ledger[ $intent_id ] ) )
            ? $ledger[ $intent_id ]
            : null;
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>|\WP_Error
     */
    private static function process_row_with_lock( array $row ) {
        $intent_id = (string) ( $row['intent_id'] ?? '' );
        return PaymentLockIdempotencyService::with_intent_lock(
            $intent_id,
            static function () use ( $row ) {
                return self::process_single_locked_row( $row );
            }
        );
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>|\WP_Error
     */
    private static function process_single_locked_row( array $row ) {
        global $wpdb;
        $tables    = PaymentSchemaMigration::get_table_names();
        $outbox_id = (int) ( $row['id'] ?? 0 );
        $intent_id = (string) ( $row['intent_id'] ?? '' );

        // Re-read authoritative row under lock.
        $fresh = $wpdb->get_row(
            $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d LIMIT 1', $tables['outbox'], $outbox_id ),
            ARRAY_A
        );
        if ( ! is_array( $fresh ) || 'PENDING' !== (string) ( $fresh['status'] ?? '' ) ) {
            return [ 'ok' => true, 'duplicate' => true, 'status' => (string) ( $fresh['status'] ?? 'SKIPPED' ) ];
        }

        $intent = $wpdb->get_row(
            $wpdb->prepare( 'SELECT * FROM %i WHERE intent_id = %s LIMIT 1', $tables['intents'], $intent_id ),
            ARRAY_A
        );
        if ( ! is_array( $intent ) || empty( $intent ) ) {
            return new \WP_Error( 'INTENT_NOT_FOUND', 'Payment intent missing for outbox item.', [ 'status' => 404 ] );
        }

        $attempts = (int) ( $fresh['attempts'] ?? 0 ) + 1;
        $wpdb->update(
            $tables['outbox'],
            [ 'attempts' => $attempts ],
            [ 'id' => $outbox_id ],
            [ '%d' ],
            [ '%d' ]
        );

        $effect_type = (string) ( $fresh['effect_type'] ?? 'ENTITLEMENT_GRANT' );
        $payload     = json_decode( (string) ( $fresh['payload_json'] ?? '{}' ), true );
        if ( ! is_array( $payload ) ) {
            $payload = [];
        }

        $cur_status = (string) ( $intent['status'] ?? '' );

        try {
            if ( 'ENTITLEMENT_REVOKE' === $effect_type ) {
                self::apply_revoke( $intent, $payload );
            } else {
                if ( ! PaymentStateMachine::isVerifiedOrBeyond( $cur_status )
                    || in_array( $cur_status, [ PaymentStateMachine::STATE_REFUNDED, PaymentStateMachine::STATE_REVERSED ], true )
                ) {
                    $wpdb->update(
                        $tables['outbox'],
                        [ 'status' => 'SKIPPED_NOT_VERIFIED', 'processed_at' => gmdate( 'Y-m-d H:i:s' ) ],
                        [ 'id' => $outbox_id ],
                        [ '%s', '%s' ],
                        [ '%d' ]
                    );
                    return [ 'ok' => true, 'skipped' => true ];
                }
                self::apply_grant( $intent, $payload );
            }
        } catch ( \Throwable $e ) {
            if ( $attempts >= self::MAX_ATTEMPTS ) {
                $wpdb->update(
                    $tables['outbox'],
                    [ 'status' => 'DEAD_LETTER' ],
                    [ 'id' => $outbox_id ],
                    [ '%s' ],
                    [ '%d' ]
                );
            }
            throw $e;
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

        return [ 'ok' => true, 'processed' => true, 'effectType' => $effect_type ];
    }

    /**
     * @param array<string, mixed> $intent
     * @param array<string, mixed> $payload
     */
    private static function apply_grant( array $intent, array $payload ): void {
        global $wpdb;
        $tables    = PaymentSchemaMigration::get_table_names();
        $intent_id = (string) ( $intent['intent_id'] ?? '' );
        $user_id   = (int) ( $intent['user_id'] ?? 0 );
        $order_id  = (int) ( $intent['order_id'] ?? 0 );
        $now       = gmdate( 'Y-m-d H:i:s' );

        $course_ids = array_values( array_unique( array_filter( array_map( 'intval', (array) ( $payload['courseIds'] ?? [] ) ) ) ) );
        $appt_ids   = array_values( array_unique( array_filter( array_map( 'intval', (array) ( $payload['appointmentIds'] ?? [] ) ) ) ) );
        $features   = array_values( array_unique( array_filter( array_map( 'strval', (array) ( $payload['features'] ?? [] ) ) ) ) );

        if ( $user_id > 0 && function_exists( 'update_user_meta' ) ) {
            foreach ( $course_ids as $cid ) {
                update_user_meta( $user_id, "cb_course_enrolled_{$cid}", [
                    'intentId'  => $intent_id,
                    'orderId'   => $order_id,
                    'grantedAt' => $now,
                ] );
                $prog = get_user_meta( $user_id, "cb_course_prog_{$cid}", true );
                if ( ! is_array( $prog ) ) {
                    update_user_meta( $user_id, "cb_course_prog_{$cid}", [] );
                }
            }
        }

        if ( function_exists( 'update_post_meta' ) ) {
            foreach ( $appt_ids as $aid ) {
                $appt = function_exists( 'get_post' ) ? get_post( $aid ) : null;
                if ( $appt instanceof \WP_Post && 'cb_appointment' === $appt->post_type ) {
                    update_post_meta( $aid, 'cb_status', 'CONFIRMED' );
                    update_post_meta( $aid, '_carmilla_paid_intent_id', $intent_id );
                }
            }
        }

        if ( $user_id > 0 && function_exists( 'get_user_meta' ) ) {
            $ledger = get_user_meta( $user_id, self::USER_META_LEDGER, true );
            if ( ! is_array( $ledger ) ) {
                $ledger = [];
            }
            $ledger[ $intent_id ] = [
                'intentId'       => $intent_id,
                'orderId'        => $order_id,
                'status'         => 'GRANTED',
                'courseIds'      => $course_ids,
                'appointmentIds' => $appt_ids,
                'features'       => $features,
                'grantedAt'      => $now,
            ];
            update_user_meta( $user_id, self::USER_META_LEDGER, $ledger );
        }

        if ( $order_id > 0 && function_exists( 'wc_get_order' ) ) {
            $order = wc_get_order( $order_id );
            if ( $order instanceof \WC_Order ) {
                $order->update_meta_data( '_carmilla_entitlement_status', 'GRANTED' );
                $order->save();
            }
        }

        if ( 'digipay' === strtolower( (string) ( $intent['provider_id'] ?? '' ) )
            && class_exists( DigiPayProvider::class )
            && class_exists( ProviderCapabilityRegistry::class )
            && ProviderCapabilityRegistry::supports( 'digipay', 'deliver' )
            && '' !== trim( (string) ( $intent['provider_ref'] ?? '' ) )
        ) {
            $defer_deliver = function_exists( 'apply_filters' )
                ? (bool) apply_filters( 'carmilla_digipay_defer_deliver', false, $intent, $payload )
                : false;
            if ( ! $defer_deliver ) {
                $products = [];
                if ( $order_id > 0 && function_exists( 'wc_get_order' ) ) {
                    $dp_ord = wc_get_order( $order_id );
                    if ( $dp_ord instanceof \WC_Order ) {
                        foreach ( $dp_ord->get_items() as $item ) {
                            if ( method_exists( $item, 'get_name' ) ) {
                                $products[] = (string) $item->get_name();
                            }
                        }
                    }
                }
                $dp_res = DigiPayProvider::deliver_purchase( $intent, (string) max( 1, $order_id ), $products );
                if ( is_wp_error( $dp_res ) ) {
                    throw new \RuntimeException( 'DigiPay deliver failed: ' . esc_html( $dp_res->get_error_message() ) );
                }
            }
        }

        self::trigger_fault( 'during_grant_before_mark_processed' );

        $has_domain_targets = ! empty( $course_ids ) || ! empty( $appt_ids ) || ! empty( $features );
        if ( $has_domain_targets && PaymentStateMachine::STATE_VERIFIED === (string) ( $intent['status'] ?? '' ) ) {
            $wpdb->update(
                $tables['intents'],
                [ 'status' => PaymentStateMachine::STATE_DELIVERED, 'updated_at' => $now ],
                [ 'intent_id' => $intent_id ],
                [ '%s', '%s' ],
                [ '%s' ]
            );
            $wpdb->insert(
                $tables['events'],
                [
                    'event_id'    => 'pe_' . bin2hex( random_bytes( 12 ) ),
                    'intent_id'   => $intent_id,
                    'event_type'  => PaymentStateMachine::EVENT_DELIVERED,
                    'from_status' => PaymentStateMachine::STATE_VERIFIED,
                    'to_status'   => PaymentStateMachine::STATE_DELIVERED,
                    'host_mode'   => RestInfrastructure::get_provider_mode(),
                    'amount_irr'  => (int) ( $intent['amount_irr'] ?? 0 ),
                    'occurred_at' => $now,
                ],
                [ '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s' ]
            );
        }
    }

    /**
     * @param array<string, mixed> $intent
     * @param array<string, mixed> $payload
     */
    private static function apply_revoke( array $intent, array $payload ): void {
        global $wpdb;
        $tables    = PaymentSchemaMigration::get_table_names();
        $intent_id = (string) ( $intent['intent_id'] ?? '' );
        $user_id   = (int) ( $intent['user_id'] ?? 0 );
        $order_id  = (int) ( $intent['order_id'] ?? 0 );
        $now       = gmdate( 'Y-m-d H:i:s' );

        $course_ids = array_values( array_unique( array_filter( array_map( 'intval', (array) ( $payload['courseIds'] ?? [] ) ) ) ) );
        $appt_ids   = array_values( array_unique( array_filter( array_map( 'intval', (array) ( $payload['appointmentIds'] ?? [] ) ) ) ) );

        if ( $user_id > 0 && function_exists( 'delete_user_meta' ) ) {
            foreach ( $course_ids as $cid ) {
                delete_user_meta( $user_id, "cb_course_enrolled_{$cid}" );
            }
        }

        if ( function_exists( 'update_post_meta' ) ) {
            foreach ( $appt_ids as $aid ) {
                $appt = function_exists( 'get_post' ) ? get_post( $aid ) : null;
                if ( $appt instanceof \WP_Post && 'cb_appointment' === $appt->post_type ) {
                    update_post_meta( $aid, 'cb_status', 'CANCELLED' );
                }
            }
        }

        if ( $user_id > 0 && function_exists( 'get_user_meta' ) ) {
            $ledger = get_user_meta( $user_id, self::USER_META_LEDGER, true );
            if ( ! is_array( $ledger ) ) {
                $ledger = [];
            }
            $prev_entry           = isset( $ledger[ $intent_id ] ) && is_array( $ledger[ $intent_id ] ) ? $ledger[ $intent_id ] : [];
            $ledger[ $intent_id ] = array_merge( $prev_entry, [
                'intentId'       => $intent_id,
                'orderId'        => $order_id,
                'status'         => 'REVOKED',
                'courseIds'      => $course_ids,
                'appointmentIds' => $appt_ids,
                'revokedAt'      => $now,
                'revokeReason'   => (string) ( $payload['reason'] ?? 'full_refund' ),
            ] );
            update_user_meta( $user_id, self::USER_META_LEDGER, $ledger );
        }

        if ( $order_id > 0 && function_exists( 'wc_get_order' ) ) {
            $order = wc_get_order( $order_id );
            if ( $order instanceof \WC_Order ) {
                $order->update_meta_data( '_carmilla_entitlement_status', 'REVOKED' );
                if ( 'refunded' !== $order->get_status() ) {
                    $order->update_status( 'refunded', 'بازگشت کامل وجه و لغو دسترسی‌ها (Outbox Revoke).' );
                } else {
                    $order->save();
                }
            }
        }

        $wpdb->insert(
            $tables['events'],
            [
                'event_id'    => 'pe_' . bin2hex( random_bytes( 12 ) ),
                'intent_id'   => $intent_id,
                'event_type'  => 'ENTITLEMENT_REVOKED',
                'from_status' => (string) ( $intent['status'] ?? PaymentStateMachine::STATE_REFUNDED ),
                'to_status'   => (string) ( $intent['status'] ?? PaymentStateMachine::STATE_REFUNDED ),
                'host_mode'   => RestInfrastructure::get_provider_mode(),
                'amount_irr'  => (int) ( $intent['amount_irr'] ?? 0 ),
                'occurred_at' => $now,
            ],
            [ '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s' ]
        );
    }

    /**
     * Resolves domain entitlements linked to a WooCommerce order and its items.
     *
     * @param array<string, mixed> $intent
     * @return array<string, mixed>
     */
    private static function resolve_order_entitlement_targets( ?\WC_Order $order, array $intent ): array {
        $course_ids = [];
        $appt_ids   = [];
        $features   = [];

        if ( $order instanceof \WC_Order ) {
            $order_appt = (int) $order->get_meta( '_carmilla_appointment_id', true );
            if ( $order_appt > 0 ) {
                $appt_ids[] = $order_appt;
            }
            $order_courses = $order->get_meta( '_carmilla_course_ids', true );
            if ( is_array( $order_courses ) ) {
                foreach ( $order_courses as $cid ) {
                    if ( (int) $cid > 0 ) {
                        $course_ids[] = (int) $cid;
                    }
                }
            }
            $order_features = $order->get_meta( '_carmilla_entitlement_features', true );
            if ( is_array( $order_features ) ) {
                foreach ( $order_features as $f ) {
                    if ( is_string( $f ) && '' !== trim( $f ) ) {
                        $features[] = sanitize_text_field( $f );
                    }
                }
            }

            foreach ( $order->get_items() as $item ) {
                if ( ! $item instanceof \WC_Order_Item_Product ) {
                    continue;
                }
                $product = $item->get_product();
                if ( $product instanceof \WC_Product ) {
                    $slug = (string) $product->get_slug();
                    if ( '' !== $slug && function_exists( 'get_posts' ) ) {
                        $linked = get_posts( [
                            'post_type'      => 'cb_course',
                            'post_status'    => 'publish',
                            'meta_key'       => 'cb_product_slug',
                            'meta_value'     => $slug,
                            'fields'         => 'ids',
                            'posts_per_page' => 20,
                        ] );
                        foreach ( (array) $linked as $cid ) {
                            $course_ids[] = (int) $cid;
                        }
                    }
                }
                $item_appt = (int) $item->get_meta( '_carmilla_appointment_id', true );
                if ( $item_appt > 0 ) {
                    $appt_ids[] = $item_appt;
                }
            }
        }

        return [
            'userId'         => (int) ( $intent['user_id'] ?? 0 ),
            'orderId'        => (int) ( $intent['order_id'] ?? 0 ),
            'courseIds'      => array_values( array_unique( array_filter( $course_ids ) ) ),
            'appointmentIds' => array_values( array_unique( array_filter( $appt_ids ) ) ),
            'features'       => array_values( array_unique( $features ) ),
        ];
    }
}

}
