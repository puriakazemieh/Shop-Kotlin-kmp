<?php
namespace Carmilla\Core\Payment;

use Carmilla\Core\Catalog\CapabilityResolver;
use Carmilla\Core\Commerce\CartOrderService;
use Carmilla\Core\Rest\RestInfrastructure;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( __NAMESPACE__ . '\CheckoutSessionService', false ) ) {

/**
 * Shared Core Checkout Session & Server-Side Cart/Order Recalculation Service.
 *
 * Strictly forbids trusting any client-supplied monetary amount, total, or price.
 * Enforces ownership, capability/provider release gates, canonical IRR minor units,
 * and MariaDB UNIQUE-key Idempotency-Key semantics across Theme, Plugin, and Co-install hosts.
 *
 * Part of Task P05-PAYMENT-CODE-005 (ADR-039 §3).
 */
final class CheckoutSessionService {

    /**
     * Creates (or idempotently replays) a server-authoritative checkout payment session.
     *
     * @param int                  $user_id
     * @param array<string, mixed> $body
     * @param string|null          $header_idempotency_key
     * @return array<string, mixed>|\WP_Error
     */
    public static function create_session( int $user_id, array $body, ?string $header_idempotency_key = null ) {
        if ( $user_id <= 0 ) {
            return new \WP_Error( 'UNAUTHORIZED', 'Authentication required.', [ 'status' => 401 ] );
        }

        if ( class_exists( CapabilityResolver::class ) && ! CapabilityResolver::is_feature_active( 'commerce.payment' ) ) {
            return new \WP_Error( 'FEATURE_LOCKED', 'Payment feature is not active on this site.', [ 'status' => 403 ] );
        }

        $provider_id = strtolower( sanitize_key( (string) ( $body['providerId'] ?? $body['gateway'] ?? '' ) ) );
        if ( '' === $provider_id ) {
            return new \WP_Error( 'INVALID_PROVIDER', 'Payment providerId is required.', [ 'status' => 400 ] );
        }

        if ( ! ProviderCapabilityRegistry::is_method_available( $provider_id ) ) {
            return new \WP_Error(
                'PROVIDER_UNAVAILABLE',
                sprintf( "Payment provider '%s' is disabled, unconfigured, or not permitted.", $provider_id ),
                [ 'status' => 403 ]
            );
        }

        $raw_idem = null !== $header_idempotency_key && '' !== trim( $header_idempotency_key )
            ? $header_idempotency_key
            : (string) ( $body['idempotencyKey'] ?? '' );
        $idempotency_key = self::sanitize_idempotency_key( $raw_idem );
        if ( '' === $idempotency_key ) {
            return new \WP_Error( 'IDEMPOTENCY_KEY_REQUIRED', 'Idempotency-Key header or idempotencyKey field is required.', [ 'status' => 400 ] );
        }

        PaymentSchemaMigration::ensure_schema();

        $requested_order_id = isset( $body['orderId'] ) ? (int) $body['orderId'] : 0;
        if ( $requested_order_id < 0 ) {
            return new \WP_Error( 'INVALID_ORDER_ID', 'Invalid orderId.', [ 'status' => 400 ] );
        }

        // Check idempotency BEFORE creating any new Woo order from cart so retries stay side-effect-free.
        $existing = self::find_intent_by_idempotency_key( $idempotency_key );
        if ( null !== $existing ) {
            return self::handle_idempotency_hit( $existing, $user_id, $requested_order_id, $provider_id );
        }

        $order = self::resolve_authoritative_order( $user_id, $requested_order_id, $body );
        if ( is_wp_error( $order ) ) {
            return $order;
        }

        if ( class_exists( PaymentPolicyRouter::class ) ) {
            $raw_platform = isset( $body['platform'] ) && is_string( $body['platform'] )
                ? $body['platform']
                : ( isset( $_SERVER['HTTP_X_CARMILLA_PLATFORM'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_CARMILLA_PLATFORM'] ) ) : 'web' );
            $policy       = PaymentPolicyRouter::evaluate( [
                'order'      => $order,
                'platform'   => $raw_platform,
                'providerId' => $provider_id,
            ] );
            if ( empty( $policy['allowed'] ) ) {
                return new \WP_Error(
                    'PAYMENT_POLICY_BLOCKED',
                    (string) ( $policy['deniedReason'] ?? 'Payment method is blocked by product/platform policy.' ),
                    [
                        'status' => 422,
                        'policy' => $policy,
                    ]
                );
            }
        }

        $money = self::recalculate_order_money( $order );
        if ( is_wp_error( $money ) ) {
            return $money;
        }

        global $wpdb;
        if ( ! is_object( $wpdb ) ) {
            return new \WP_Error( 'DB_UNAVAILABLE', 'Database connection unavailable.', [ 'status' => 500 ] );
        }

        $tables        = PaymentSchemaMigration::get_table_names();
        $host_mode     = RestInfrastructure::get_provider_mode();
        $intent_id     = self::generate_id( 'pi_', 12 );
        $session_token = self::generate_id( 'ps_', 18 );
        $now           = gmdate( 'Y-m-d H:i:s' );

        $row_data = [
            'intent_id'          => $intent_id,
            'idempotency_key'    => $idempotency_key,
            'order_id'           => (int) $order->get_id(),
            'user_id'            => $user_id,
            'provider_id'        => $provider_id,
            'host_mode'          => $host_mode,
            'amount_irr'         => $money->toRial(),
            'refunded_irr'       => 0,
            'currency'           => Money::CURRENCY_IRR,
            'status'             => PaymentStateMachine::STATE_CREATED,
            'provider_authority' => null,
            'provider_ref'       => null,
            'session_token'      => $session_token,
            'financial_effects'  => 0,
            'created_at'         => $now,
            'updated_at'         => $now,
        ];

        $inserted = $wpdb->insert(
            $tables['intents'],
            $row_data,
            [ '%s', '%s', '%d', '%d', '%s', '%s', '%d', '%d', '%s', '%s', null, null, '%s', '%d', '%s', '%s' ]
        );

        if ( false === $inserted ) {
            // Re-check for concurrent same-key race.
            $raced = self::find_intent_by_idempotency_key( $idempotency_key );
            if ( null !== $raced ) {
                return self::handle_idempotency_hit( $raced, $user_id, (int) $order->get_id(), $provider_id );
            }
            return new \WP_Error( 'INTENT_PERSIST_FAILED', 'Failed to persist payment session.', [ 'status' => 500 ] );
        }

        self::record_event(
            $intent_id,
            PaymentStateMachine::EVENT_INTENT_CREATED,
            'NONE',
            PaymentStateMachine::STATE_CREATED,
            $host_mode,
            $money->toRial(),
            $now
        );

        return self::format_session_dto( $row_data, false );
    }

    /**
     * Owner-scoped checkout session status lookup. Zero merchant secrets returned.
     *
     * @return array<string, mixed>|\WP_Error
     */
    public static function get_session( int $user_id, string $session_token ) {
        if ( $user_id <= 0 ) {
            return new \WP_Error( 'UNAUTHORIZED', 'Authentication required.', [ 'status' => 401 ] );
        }

        $clean_token = trim( preg_replace( '/[^a-zA-Z0-9_-]/', '', $session_token ) );
        if ( '' === $clean_token ) {
            return new \WP_Error( 'INVALID_SESSION_TOKEN', 'Invalid checkout session token.', [ 'status' => 400 ] );
        }

        PaymentSchemaMigration::ensure_schema();

        global $wpdb;
        $tables = PaymentSchemaMigration::get_table_names();
        $row    = $wpdb->get_row(
            $wpdb->prepare( "SELECT * FROM `{$tables['intents']}` WHERE session_token = %s LIMIT 1", $clean_token ),
            ARRAY_A
        );

        if ( ! is_array( $row ) || empty( $row ) ) {
            return new \WP_Error( 'SESSION_NOT_FOUND', 'Checkout session not found.', [ 'status' => 404 ] );
        }

        if ( (int) ( $row['user_id'] ?? 0 ) !== $user_id ) {
            return new \WP_Error( 'FORBIDDEN', 'You do not have permission to access this checkout session.', [ 'status' => 403 ] );
        }

        return self::format_session_dto( $row, false );
    }

    /**
     * Secret-free checkout payment method availability view.
     *
     * @param array<string, mixed> $context
     * @return array<string, mixed>
     */
    public static function get_methods( array $context = [] ): array {
        $by_id  = ProviderCapabilityRegistry::get_checkout_methods_view( $context );
        $policy = null;

        if ( class_exists( PaymentPolicyRouter::class ) ) {
            $policy_args = [
                'platform' => isset( $context['platform'] ) ? (string) $context['platform'] : 'web',
            ];
            $order_id = isset( $context['orderId'] ) ? (int) $context['orderId'] : 0;
            $uid      = isset( $context['userId'] ) ? (int) $context['userId'] : ( function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0 );
            if ( $order_id > 0 && $uid > 0 && function_exists( 'wc_get_order' ) ) {
                $ord = wc_get_order( $order_id );
                if ( $ord instanceof \WC_Order && ( (int) $ord->get_customer_id() === $uid || current_user_can( 'manage_options' ) ) ) {
                    $policy_args['order'] = $ord;
                }
            } elseif ( ! empty( $context['items'] ) && is_array( $context['items'] ) ) {
                $policy_args['items'] = $context['items'];
            } elseif ( ! empty( $context['basketKind'] ) && is_string( $context['basketKind'] ) ) {
                $policy_args['basketKind'] = $context['basketKind'];
            }

            $policy = PaymentPolicyRouter::evaluate( $policy_args );
            $by_id  = PaymentPolicyRouter::apply_to_methods_view( $by_id, $policy );
        }

        $resp = [
            'hostMode' => RestInfrastructure::get_provider_mode(),
            'methods'  => array_values( $by_id ),
        ];
        if ( null !== $policy ) {
            $resp['policy'] = $policy;
        }
        return $resp;
    }

    /**
     * @param array<string, mixed> $existing
     * @return array<string, mixed>|\WP_Error
     */
    private static function handle_idempotency_hit( array $existing, int $user_id, int $requested_order_id, string $provider_id ) {
        if ( (int) ( $existing['user_id'] ?? 0 ) !== $user_id ) {
            return new \WP_Error( 'IDEMPOTENCY_CONFLICT', 'Idempotency-Key conflicts with another user session.', [ 'status' => 409 ] );
        }

        if ( $requested_order_id > 0 && (int) ( $existing['order_id'] ?? 0 ) !== $requested_order_id ) {
            return new \WP_Error( 'IDEMPOTENCY_CONFLICT', 'Idempotency-Key is already bound to a different order.', [ 'status' => 409 ] );
        }

        if ( (string) ( $existing['provider_id'] ?? '' ) !== $provider_id ) {
            return new \WP_Error( 'IDEMPOTENCY_CONFLICT', 'Idempotency-Key is already bound to a different payment provider.', [ 'status' => 409 ] );
        }

        self::record_event(
            (string) $existing['intent_id'],
            PaymentStateMachine::EVENT_DUPLICATE_SUPPRESSED,
            (string) $existing['status'],
            (string) $existing['status'],
            RestInfrastructure::get_provider_mode(),
            (int) $existing['amount_irr'],
            gmdate( 'Y-m-d H:i:s' )
        );

        return self::format_session_dto( $existing, true );
    }

    /**
     * Resolves and verifies ownership of an explicit WooCommerce order, or creates one from server cart.
     * Never reads price/amount fields from client input.
     *
     * @param array<string, mixed> $body
     * @return \WC_Order|\WP_Error
     */
    private static function resolve_authoritative_order( int $user_id, int $requested_order_id, array $body ) {
        if ( ! function_exists( 'wc_get_order' ) ) {
            return new \WP_Error( 'WOO_UNAVAILABLE', 'WooCommerce order service is unavailable.', [ 'status' => 503 ] );
        }

        if ( $requested_order_id > 0 ) {
            $order = wc_get_order( $requested_order_id );
            if ( ! ( $order instanceof \WC_Order ) ) {
                return new \WP_Error( 'ORDER_NOT_FOUND', 'Order not found.', [ 'status' => 404 ] );
            }
            if ( (int) $order->get_customer_id() !== $user_id ) {
                return new \WP_Error( 'FORBIDDEN', 'Order does not belong to the authenticated customer.', [ 'status' => 403 ] );
            }
            if ( $order->is_paid() ) {
                return new \WP_Error( 'ORDER_ALREADY_PAID', 'Order is already paid.', [ 'status' => 409 ] );
            }
            return $order;
        }

        // Cart-based checkout: strip all monetary fields; allow only safe checkout metadata.
        $safe_body = [];
        foreach ( [ 'shippingAddress', 'billingAddress', 'note', 'couponCode', 'shippingMethod' ] as $k ) {
            if ( isset( $body[ $k ] ) ) {
                $safe_body[ $k ] = $body[ $k ];
            }
        }

        $order_dto = CartOrderService::create_order( $user_id, $safe_body );
        if ( is_wp_error( $order_dto ) ) {
            return $order_dto;
        }

        $created_id = (int) ( $order_dto['id'] ?? 0 );
        $order      = $created_id > 0 ? wc_get_order( $created_id ) : null;
        if ( ! ( $order instanceof \WC_Order ) || (int) $order->get_customer_id() !== $user_id ) {
            return new \WP_Error( 'ORDER_CREATION_FAILED', 'Failed to resolve newly created WooCommerce order.', [ 'status' => 500 ] );
        }

        return $order;
    }

    /**
     * Recalculates authoritative totals directly from WC_Order line items, shipping, taxes, and coupons.
     *
     * @return Money|\WP_Error
     */
    private static function recalculate_order_money( \WC_Order $order ) {
        $order->calculate_totals( false );
        $order->save();

        $woo_currency = strtoupper( (string) $order->get_currency() );
        $raw_total    = trim( (string) $order->get_total() );

        if ( preg_match( '/^\d+$/', $raw_total ) ) {
            $units = (int) $raw_total;
        } else {
            $units = (int) round( (float) $raw_total );
        }

        if ( $units <= 0 ) {
            return new \WP_Error( 'INVALID_ORDER_AMOUNT', 'Authoritative order total must be positive.', [ 'status' => 400 ] );
        }

        return ( Money::CURRENCY_IRT === $woo_currency )
            ? Money::fromToman( $units )
            : Money::fromRial( $units );
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function find_intent_by_idempotency_key( string $idempotency_key ): ?array {
        global $wpdb;
        if ( ! is_object( $wpdb ) ) {
            return null;
        }
        $tables = PaymentSchemaMigration::get_table_names();
        $row    = $wpdb->get_row(
            $wpdb->prepare( "SELECT * FROM `{$tables['intents']}` WHERE idempotency_key = %s LIMIT 1", $idempotency_key ),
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
                'event_id'    => self::generate_id( 'pe_', 12 ),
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

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private static function format_session_dto( array $row, bool $duplicate ): array {
        $money         = Money::fromRial( max( 0, (int) ( $row['amount_irr'] ?? 0 ) ) );
        $status        = (string) ( $row['status'] ?? PaymentStateMachine::STATE_CREATED );
        $session_token = (string) ( $row['session_token'] ?? '' );
        return [
            'intentId'     => (string) ( $row['intent_id'] ?? '' ),
            'sessionToken' => $session_token,
            'orderId'      => (int) ( $row['order_id'] ?? 0 ),
            'providerId'   => (string) ( $row['provider_id'] ?? '' ),
            'hostMode'     => (string) ( $row['host_mode'] ?? 'unknown' ),
            'status'       => $status,
            'paid'         => HostedRedirectService::is_paid_status( $status ),
            'expired'      => HostedRedirectService::is_session_expired( $row ),
            'expiresAt'    => HostedRedirectService::get_expires_at( $row ),
            'resultUrl'    => HostedRedirectService::build_opaque_result_url( $session_token ),
            'duplicate'    => $duplicate,
            'amount'       => $money->toArray(),
            'refundedIrr'  => (int) ( $row['refunded_irr'] ?? 0 ),
            'createdAt'    => (string) ( $row['created_at'] ?? '' ),
            'updatedAt'    => (string) ( $row['updated_at'] ?? '' ),
        ];
    }

    private static function sanitize_idempotency_key( string $raw ): string {
        $clean = preg_replace( '/[^a-zA-Z0-9._:-]/', '', trim( $raw ) );
        return is_string( $clean ) ? substr( $clean, 0, 128 ) : '';
    }

    private static function generate_id( string $prefix, int $bytes ): string {
        return $prefix . bin2hex( random_bytes( $bytes ) );
    }
}

}
