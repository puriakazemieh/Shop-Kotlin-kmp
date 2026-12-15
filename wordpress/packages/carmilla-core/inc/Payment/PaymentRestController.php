<?php
namespace Carmilla\Core\Payment;

use Carmilla\Core\Rest\RestInfrastructure;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( __NAMESPACE__ . '\PaymentRestController', false ) ) {

/**
 * Canonical Shared REST Controller for Checkout Sessions and Payment Methods.
 *
 * Exposes:
 * - POST /carmilla/v1/api/payments/sessions
 * - GET  /carmilla/v1/api/payments/sessions/{token}
 * - GET  /carmilla/v1/api/payments/methods
 *
 * Registered once per request from RestInfrastructure so Theme-only,
 * Plugin-only, and Co-install hosts execute the exact same server write path.
 *
 * Part of Task P05-PAYMENT-CODE-005 (ADR-039 §3).
 */
final class PaymentRestController {

    private static bool $registered = false;

    public static function register_routes(): void {
        if ( self::$registered ) {
            return;
        }

        $server = function_exists( 'rest_get_server' ) ? rest_get_server() : null;
        if ( $server && is_object( $server ) ) {
            $routes = $server->get_routes();
            if ( ! empty( $routes[ '/' . RestInfrastructure::NAMESPACE . '/api/payments/sessions' ] )
                && ! empty( $routes[ '/' . RestInfrastructure::NAMESPACE . '/api/payments/methods' ] ) ) {
                self::$registered = true;
                return;
            }
        }

        self::$registered = true;
        $login = [ self::class, 'require_login' ];

        RestInfrastructure::register_route( '/api/payments/sessions', [
            'methods'             => 'POST',
            'callback'            => [ self::class, 'create_session' ],
            'permission_callback' => $login,
        ] );

        RestInfrastructure::register_route( '/api/payments/sessions/(?P<token>[a-zA-Z0-9_-]+)', [
            'methods'             => 'GET',
            'callback'            => [ self::class, 'get_session' ],
            'permission_callback' => $login,
        ] );

        RestInfrastructure::register_route( '/api/payments/sessions/(?P<token>[a-zA-Z0-9_-]+)/redirect', [
            'methods'             => 'POST',
            'callback'            => [ self::class, 'issue_redirect' ],
            'permission_callback' => $login,
        ] );

        RestInfrastructure::register_route( '/api/payments/result', [
            'methods'             => 'GET',
            'callback'            => [ self::class, 'get_opaque_result' ],
            'permission_callback' => '__return_true',
        ] );

        RestInfrastructure::register_route( '/api/payments/callback/(?P<provider>[a-zA-Z0-9_-]+)', [
            'methods'             => [ 'GET', 'POST' ],
            'callback'            => [ self::class, 'handle_callback' ],
            'permission_callback' => '__return_true',
        ] );

        RestInfrastructure::register_route( '/api/payments/methods', [
            'methods'             => 'GET',
            'callback'            => [ self::class, 'list_methods' ],
            'permission_callback' => '__return_true',
        ] );

        RestInfrastructure::register_route( '/api/payments/policy/evaluate', [
            'methods'             => 'POST',
            'callback'            => [ self::class, 'evaluate_policy' ],
            'permission_callback' => '__return_true',
        ] );

        RestInfrastructure::register_route( '/api/admin/payments/inquiry', [
            'methods'             => 'POST',
            'callback'            => [ self::class, 'inquire_payment' ],
            'permission_callback' => [ self::class, 'require_payment_admin' ],
        ] );

        RestInfrastructure::register_route( '/api/admin/payments/refund', [
            'methods'             => 'POST',
            'callback'            => [ self::class, 'request_refund' ],
            'permission_callback' => [ self::class, 'require_payment_admin' ],
        ] );

        RestInfrastructure::register_route( '/api/admin/payments/refunds/(?P<refund_id>[a-zA-Z0-9_-]+)/resolve', [
            'methods'             => 'POST',
            'callback'            => [ self::class, 'resolve_manual_review' ],
            'permission_callback' => [ self::class, 'require_payment_admin' ],
        ] );

        RestInfrastructure::register_route( '/api/admin/payments/manual-reviews', [
            'methods'             => 'GET',
            'callback'            => [ self::class, 'list_manual_reviews' ],
            'permission_callback' => [ self::class, 'require_payment_admin' ],
        ] );

        RestInfrastructure::register_route( '/api/admin/payments/reconciliation/status', [
            'methods'             => 'GET',
            'callback'            => [ self::class, 'get_reconciliation_status' ],
            'permission_callback' => [ self::class, 'require_payment_admin' ],
        ] );

        RestInfrastructure::register_route( '/api/admin/payments/reconciliation/run', [
            'methods'             => 'POST',
            'callback'            => [ self::class, 'run_reconciliation' ],
            'permission_callback' => [ self::class, 'require_payment_admin' ],
        ] );

        RestInfrastructure::register_route( '/api/admin/payments/mismatches', [
            'methods'             => 'GET',
            'callback'            => [ self::class, 'list_mismatches' ],
            'permission_callback' => [ self::class, 'require_payment_admin' ],
        ] );

        RestInfrastructure::register_route( '/api/admin/payments/mismatches/(?P<mismatch_key>[a-zA-Z0-9_.:%-]+)/resolve', [
            'methods'             => 'POST',
            'callback'            => [ self::class, 'resolve_mismatch' ],
            'permission_callback' => [ self::class, 'require_payment_admin' ],
        ] );

        RestInfrastructure::register_route( '/api/admin/payments/settlements', [
            [
                'methods'             => 'GET',
                'callback'            => [ self::class, 'list_settlements' ],
                'permission_callback' => [ self::class, 'require_payment_admin' ],
            ],
            [
                'methods'             => 'POST',
                'callback'            => [ self::class, 'record_settlement' ],
                'permission_callback' => [ self::class, 'require_payment_admin' ],
            ],
        ] );

        RestInfrastructure::register_route( '/api/admin/payments/settlements/export', [
            'methods'             => 'GET',
            'callback'            => [ self::class, 'export_settlements_csv' ],
            'permission_callback' => [ self::class, 'require_payment_admin' ],
        ] );

        RestInfrastructure::register_route( '/api/admin/payments/settlements/import-csv', [
            'methods'             => 'POST',
            'callback'            => [ self::class, 'import_settlements_csv' ],
            'permission_callback' => [ self::class, 'require_payment_admin' ],
        ] );
    }

    public static function require_payment_admin(): bool {
        return current_user_can( 'manage_options' ) || current_user_can( 'carmilla_manage_settings' );
    }

    public static function require_login(): bool {
        return is_user_logged_in();
    }

    public static function create_session( \WP_REST_Request $request ): \WP_REST_Response {
        $body = (array) $request->get_json_params();
        if ( empty( $body ) ) {
            $body = (array) $request->get_body_params();
        }
        $idem_header = $request->get_header( 'Idempotency-Key' );
        $result      = CheckoutSessionService::create_session(
            get_current_user_id(),
            $body,
            is_string( $idem_header ) ? $idem_header : null
        );

        if ( is_wp_error( $result ) ) {
            return self::to_error_response( $result, (string) $request->get_route() );
        }

        $status = ! empty( $result['duplicate'] ) ? 200 : 201;
        return new \WP_REST_Response( $result, $status );
    }

    public static function get_session( \WP_REST_Request $request ): \WP_REST_Response {
        $token  = (string) ( $request['token'] ?? '' );
        $result = CheckoutSessionService::get_session( get_current_user_id(), $token );

        if ( is_wp_error( $result ) ) {
            return self::to_error_response( $result, (string) $request->get_route() );
        }

        return new \WP_REST_Response( $result, 200 );
    }

    public static function issue_redirect( \WP_REST_Request $request ): \WP_REST_Response {
        $token             = (string) ( $request['token'] ?? '' );
        $body              = (array) $request->get_json_params();
        $return_mode       = sanitize_key( (string) ( $body['returnMode'] ?? $request->get_param( 'returnMode' ) ?? 'https' ) );
        $initiate_provider = ! empty( $body['initiateProvider'] );
        $result            = HostedRedirectService::issue_hosted_redirect( get_current_user_id(), $token, $return_mode, $initiate_provider );

        if ( is_wp_error( $result ) ) {
            return self::to_error_response( $result, (string) $request->get_route() );
        }

        return new \WP_REST_Response( $result, 200 );
    }

    public static function get_opaque_result( \WP_REST_Request $request ): \WP_REST_Response {
        $token  = (string) ( $request->get_param( 'sessionToken' ) ?? '' );
        $result = HostedRedirectService::render_opaque_result_session( $token, (array) $request->get_query_params() );

        if ( is_wp_error( $result ) ) {
            return self::to_error_response( $result, (string) $request->get_route() );
        }

        $status = (int) ( $result['_httpStatus'] ?? 200 );
        unset( $result['_httpStatus'] );
        return new \WP_REST_Response( $result, $status );
    }

    public static function handle_callback( \WP_REST_Request $request ): \WP_REST_Response {
        $provider  = (string) ( $request['provider'] ?? '' );
        $params    = array_merge( (array) $request->get_query_params(), (array) $request->get_json_params(), (array) $request->get_body_params() );
        $raw_body  = (string) $request->get_body();
        $hmac_hdr  = $request->get_header( 'X-Carmilla-Signature' );
        $format    = strtolower( (string) ( $params['format'] ?? '' ) );

        $result = CallbackVerifierService::handle_callback(
            $provider,
            $params,
            $raw_body,
            is_string( $hmac_hdr ) ? $hmac_hdr : null
        );

        if ( is_wp_error( $result ) ) {
            return self::to_error_response( $result, (string) $request->get_route() );
        }

        if ( 'json' === $format || ! empty( $result['duplicate'] ) && 'json' === $format ) {
            return new \WP_REST_Response( $result, 200 );
        }

        $redirect_url = (string) ( $result['redirectUrl'] ?? '' );
        if ( '' !== $redirect_url && 'json' !== $format ) {
            return new \WP_REST_Response( null, 302, [ 'Location' => $redirect_url ] );
        }

        return new \WP_REST_Response( $result, 200 );
    }

    public static function list_methods( \WP_REST_Request $request ): \WP_REST_Response {
        $context = [];
        $country = $request->get_param( 'country' );
        if ( is_string( $country ) && '' !== trim( $country ) ) {
            $context['country'] = sanitize_text_field( $country );
        }
        $platform = $request->get_param( 'platform' );
        if ( ! is_string( $platform ) || '' === trim( $platform ) ) {
            $platform = (string) $request->get_header( 'X-Carmilla-Platform' );
        }
        if ( '' !== trim( (string) $platform ) ) {
            $context['platform'] = sanitize_text_field( (string) $platform );
        }
        $basket_kind = $request->get_param( 'basketKind' );
        if ( is_string( $basket_kind ) && '' !== trim( $basket_kind ) ) {
            $context['basketKind'] = sanitize_text_field( $basket_kind );
        }
        $order_id = (int) ( $request->get_param( 'orderId' ) ?? 0 );
        if ( $order_id > 0 && is_user_logged_in() ) {
            $context['orderId'] = $order_id;
            $context['userId']  = get_current_user_id();
        }
        return new \WP_REST_Response( CheckoutSessionService::get_methods( $context ), 200 );
    }

    public static function evaluate_policy( \WP_REST_Request $request ): \WP_REST_Response {
        $body     = (array) $request->get_json_params();
        $platform = (string) ( $body['platform'] ?? $request->get_header( 'X-Carmilla-Platform' ) ?? 'web' );
        $provider = isset( $body['providerId'] ) ? (string) $body['providerId'] : null;
        $order_id = isset( $body['orderId'] ) ? (int) $body['orderId'] : 0;

        $args = [
            'platform' => $platform,
        ];
        if ( null !== $provider && '' !== trim( $provider ) ) {
            $args['providerId'] = $provider;
        }

        if ( $order_id > 0 ) {
            if ( ! is_user_logged_in() ) {
                return RestInfrastructure::error_response( 'UNAUTHORIZED', 'Authentication required to inspect an order.', 401, (string) $request->get_route() );
            }
            $order = function_exists( 'wc_get_order' ) ? wc_get_order( $order_id ) : null;
            if ( ! ( $order instanceof \WC_Order ) ) {
                return RestInfrastructure::error_response( 'ORDER_NOT_FOUND', 'Order not found.', 404, (string) $request->get_route() );
            }
            if ( (int) $order->get_customer_id() !== get_current_user_id() && ! self::require_payment_admin() ) {
                return RestInfrastructure::error_response( 'FORBIDDEN', 'Order does not belong to the authenticated customer.', 403, (string) $request->get_route() );
            }
            $args['order'] = $order;
        } elseif ( ! empty( $body['items'] ) && is_array( $body['items'] ) ) {
            $args['items'] = $body['items'];
        } elseif ( ! empty( $body['basketKind'] ) && is_string( $body['basketKind'] ) ) {
            $args['basketKind'] = $body['basketKind'];
        }

        return new \WP_REST_Response( PaymentPolicyRouter::evaluate( $args ), 200 );
    }

    public static function inquire_payment( \WP_REST_Request $request ): \WP_REST_Response {
        $body          = (array) $request->get_json_params();
        $session_token = sanitize_text_field( (string) ( $body['sessionToken'] ?? '' ) );
        $authority     = sanitize_text_field( (string) ( $body['authority'] ?? '' ) );
        $provider_id   = strtolower( sanitize_key( (string) ( $body['providerId'] ?? 'zarinpal' ) ) );

        if ( '' === $authority && '' !== $session_token ) {
            PaymentSchemaMigration::ensure_schema();
            global $wpdb;
            $tables = PaymentSchemaMigration::get_table_names();
            $row    = $wpdb->get_row(
                $wpdb->prepare( "SELECT provider_id, provider_authority FROM `{$tables['intents']}` WHERE session_token = %s LIMIT 1", $session_token ),
                ARRAY_A
            );
            if ( ! is_array( $row ) || empty( $row ) ) {
                return RestInfrastructure::error_response( 'SESSION_NOT_FOUND', 'Checkout session not found.', 404, (string) $request->get_route() );
            }
            $provider_id = (string) ( $row['provider_id'] ?? $provider_id );
            $authority   = (string) ( $row['provider_authority'] ?? '' );
        }

        if ( ZarinPalProvider::PROVIDER_ID !== $provider_id ) {
            return RestInfrastructure::error_response( 'UNSUPPORTED_INQUIRY_PROVIDER', 'Inquiry not supported for provider.', 400, (string) $request->get_route() );
        }

        $res = ZarinPalProvider::inquire_payment( $authority );
        if ( is_wp_error( $res ) ) {
            return self::to_error_response( $res, (string) $request->get_route() );
        }
        return new \WP_REST_Response( $res, 200 );
    }

    public static function request_refund( \WP_REST_Request $request ): \WP_REST_Response {
        $body           = (array) $request->get_json_params();
        $intent_id      = sanitize_text_field( (string) ( $body['intentId'] ?? '' ) );
        $amount_irr     = (int) ( $body['amountIrr'] ?? 0 );
        $idem_header    = (string) $request->get_header( 'Idempotency-Key' );
        $idempotency    = sanitize_text_field( (string) ( $body['idempotencyKey'] ?? ( '' !== $idem_header ? $idem_header : '' ) ) );
        $reason         = sanitize_text_field( (string) ( $body['reason'] ?? '' ) );

        $res = ZarinPalRefundWorkflowService::request_refund_or_reverse(
            $intent_id,
            $amount_irr,
            $idempotency,
            $reason
        );
        if ( is_wp_error( $res ) ) {
            return self::to_error_response( $res, (string) $request->get_route() );
        }
        return new \WP_REST_Response( $res, 200 );
    }

    public static function resolve_manual_review( \WP_REST_Request $request ): \WP_REST_Response {
        $refund_id = sanitize_text_field( (string) ( $request['refund_id'] ?? '' ) );
        $body      = (array) $request->get_json_params();
        $bank_ref  = sanitize_text_field( (string) ( $body['bankRef'] ?? '' ) );
        $note      = sanitize_text_field( (string) ( $body['note'] ?? '' ) );

        $res = ZarinPalRefundWorkflowService::resolve_manual_review(
            $refund_id,
            get_current_user_id(),
            $bank_ref,
            $note
        );
        if ( is_wp_error( $res ) ) {
            return self::to_error_response( $res, (string) $request->get_route() );
        }
        return new \WP_REST_Response( $res, 200 );
    }

    public static function list_manual_reviews( \WP_REST_Request $request ): \WP_REST_Response {
        $limit = (int) ( $request->get_param( 'limit' ) ?? 50 );
        return new \WP_REST_Response( [
            'items' => ZarinPalRefundWorkflowService::list_manual_reviews( $limit ),
        ], 200 );
    }

    public static function get_reconciliation_status(): \WP_REST_Response {
        return new \WP_REST_Response( PaymentReconciliationService::get_reconciliation_status(), 200 );
    }

    public static function run_reconciliation( \WP_REST_Request $request ): \WP_REST_Response {
        $body    = (array) $request->get_json_params();
        $mode    = strtolower( sanitize_key( (string) ( $body['mode'] ?? 'near_realtime' ) ) );
        $min_age = isset( $body['minAgeSeconds'] ) ? max( 0, (int) $body['minAgeSeconds'] ) : 120;
        $days    = isset( $body['windowDays'] ) ? max( 1, (int) $body['windowDays'] ) : 7;

        $out = [ 'ok' => true, 'mode' => $mode ];
        if ( 'near_realtime' === $mode || 'both' === $mode ) {
            $res = PaymentReconciliationService::run_near_realtime_reconciliation( [ 'min_age_seconds' => $min_age ] );
            if ( is_wp_error( $res ) ) {
                return self::to_error_response( $res, (string) $request->get_route() );
            }
            $out['nearRealtime'] = $res;
        }
        if ( 'daily' === $mode || 'both' === $mode ) {
            $res = PaymentReconciliationService::run_daily_reconciliation( [ 'window_days' => $days ] );
            if ( is_wp_error( $res ) ) {
                return self::to_error_response( $res, (string) $request->get_route() );
            }
            $out['daily'] = $res;
        }

        return new \WP_REST_Response( $out, 200 );
    }

    public static function list_mismatches( \WP_REST_Request $request ): \WP_REST_Response {
        $status = (string) ( $request->get_param( 'status' ) ?? 'OPEN' );
        $limit  = (int) ( $request->get_param( 'limit' ) ?? 50 );
        return new \WP_REST_Response( [
            'items' => PaymentReconciliationService::list_mismatches( $status, $limit ),
        ], 200 );
    }

    public static function resolve_mismatch( \WP_REST_Request $request ): \WP_REST_Response {
        $key  = (string) ( $request['mismatch_key'] ?? '' );
        $body = (array) $request->get_json_params();
        $note = sanitize_text_field( (string) ( $body['note'] ?? '' ) );

        $res = PaymentReconciliationService::resolve_mismatch( $key, get_current_user_id(), $note );
        if ( is_wp_error( $res ) ) {
            return self::to_error_response( $res, (string) $request->get_route() );
        }
        return new \WP_REST_Response( $res, 200 );
    }

    public static function list_settlements( \WP_REST_Request $request ): \WP_REST_Response {
        $filters = [
            'providerId' => (string) ( $request->get_param( 'providerId' ) ?? '' ),
            'batchId'    => (string) ( $request->get_param( 'batchId' ) ?? '' ),
            'status'     => (string) ( $request->get_param( 'status' ) ?? '' ),
            'dateFrom'   => (string) ( $request->get_param( 'dateFrom' ) ?? '' ),
            'dateTo'     => (string) ( $request->get_param( 'dateTo' ) ?? '' ),
            'limit'      => (int) ( $request->get_param( 'limit' ) ?? 100 ),
        ];
        return new \WP_REST_Response( SettlementLedgerService::query_ledger( $filters ), 200 );
    }

    public static function record_settlement( \WP_REST_Request $request ): \WP_REST_Response {
        $body = (array) $request->get_json_params();
        $res  = SettlementLedgerService::record_settlement(
            (string) ( $body['intentId'] ?? '' ),
            (int) ( $body['feeIrr'] ?? 0 ),
            (int) ( $body['reserveIrr'] ?? 0 ),
            (string) ( $body['batchId'] ?? '' ),
            isset( $body['settledAt'] ) ? (string) $body['settledAt'] : null,
            (string) ( $body['status'] ?? 'SETTLED' )
        );
        if ( is_wp_error( $res ) ) {
            return self::to_error_response( $res, (string) $request->get_route() );
        }
        return new \WP_REST_Response( $res, 200 );
    }

    public static function export_settlements_csv( \WP_REST_Request $request ): \WP_REST_Response {
        $filters = [
            'providerId' => (string) ( $request->get_param( 'providerId' ) ?? '' ),
            'batchId'    => (string) ( $request->get_param( 'batchId' ) ?? '' ),
            'dateFrom'   => (string) ( $request->get_param( 'dateFrom' ) ?? '' ),
            'dateTo'     => (string) ( $request->get_param( 'dateTo' ) ?? '' ),
        ];
        $csv = SettlementLedgerService::export_csv( $filters );
        return new \WP_REST_Response( [
            'ok'       => true,
            'filename' => 'carmilla-settlements-' . gmdate( 'Y-m-d' ) . '.csv',
            'mimeType' => 'text/csv',
            'csv'      => $csv,
        ], 200 );
    }

    public static function import_settlements_csv( \WP_REST_Request $request ): \WP_REST_Response {
        $body     = (array) $request->get_json_params();
        $provider = (string) ( $body['providerId'] ?? 'zarinpal' );
        $csv      = (string) ( $body['csv'] ?? '' );

        $res = SettlementLedgerService::import_csv( $csv, $provider );
        if ( is_wp_error( $res ) ) {
            return self::to_error_response( $res, (string) $request->get_route() );
        }
        return new \WP_REST_Response( $res, 200 );
    }

    private static function to_error_response( \WP_Error $error, string $path ): \WP_REST_Response {
        $data   = $error->get_error_data();
        $status = is_array( $data ) && isset( $data['status'] ) ? (int) $data['status'] : 400;
        return RestInfrastructure::error_response(
            (string) $error->get_error_code(),
            $error->get_error_message(),
            $status,
            $path
        );
    }
}

}
