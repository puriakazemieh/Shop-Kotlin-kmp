<?php
namespace Carmilla\Core\Payment;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( __NAMESPACE__ . '\DigiPayProvider', false ) ) {

/**
 * DigiPay Universal Payment Gateway (UPG) Provider Adapter (`Digipay-Version: 2022-02-02`).
 *
 * Implements full DigiPay UPG lifecycle in canonical integer IRR minor units:
 * - OAuth2 token acquisition & bounded caching (`POST /digipay/api/oauth/token`)
 * - Business ticket issuance (`POST /digipay/api/tickets/business?type={type}`)
 * - Authoritative S2S purchase verification (`POST /digipay/api/purchases/verify?type={type}`)
 *   enforcing strict `providerId`, `amount` (IRR), and `type` match
 * - Mandatory BNPL delivery confirmation (`POST /digipay/api/purchases/deliver?type={type}`)
 * - Refund support (`POST /digipay/api/purchases/refund?type={type}`) & status inquiry
 *
 * Strictly governed by `ProviderCapabilityRegistry` (`default_gate = DISABLED`) and
 * server-only `carmilla_payment_secrets['digipay']` (`autoload=false`).
 *
 * Part of Task P05-PAYMENT-CODE-014 (ADR-039 §4.2).
 */
final class DigiPayProvider {

    public const PROVIDER_ID     = 'digipay';
    public const API_VERSION     = '2022-02-02';
    public const DEFAULT_TYPE    = 0;

    public static function is_sandbox(): bool {
        if ( defined( 'CARMILLA_DIGIPAY_SANDBOX' ) ) {
            return (bool) CARMILLA_DIGIPAY_SANDBOX;
        }
        $gates = function_exists( 'get_option' ) ? get_option( ProviderCapabilityRegistry::OPTION_PROVIDER_GATES, [] ) : [];
        if ( is_array( $gates ) && isset( $gates[ self::PROVIDER_ID ]['sandbox'] ) ) {
            return (bool) $gates[ self::PROVIDER_ID ]['sandbox'];
        }
        return function_exists( 'get_option' ) && (bool) get_option( 'cb_digipay_sandbox', true );
    }

    public static function get_base_url(): string {
        return self::is_sandbox()
            ? 'https://uat.mydigipay.com/digipay/api'
            : 'https://api.mydigipay.com/digipay/api';
    }

    public static function get_configured_ticket_type(): int {
        $gates = function_exists( 'get_option' ) ? get_option( ProviderCapabilityRegistry::OPTION_PROVIDER_GATES, [] ) : [];
        if ( is_array( $gates ) && isset( $gates[ self::PROVIDER_ID ]['ticket_type'] ) ) {
            return (int) $gates[ self::PROVIDER_ID ]['ticket_type'];
        }
        return self::DEFAULT_TYPE;
    }

    public static function clear_cached_token_for_test(): void {
        if ( ! function_exists( 'delete_transient' ) ) {
            return;
        }
        $creds = self::get_credentials();
        $cid   = (string) ( $creds['client_id'] ?? '' );
        foreach ( [ true, false ] as $sb ) {
            delete_transient( self::token_transient_key( $sb, $cid ) );
        }
    }

    /**
     * Acquires and caches a short-lived DigiPay OAuth2 Bearer access token.
     *
     * @return array{ok:bool, accessToken:string, tokenType:string, expiresIn:int}|\WP_Error
     */
    public static function get_oauth_token( bool $force_refresh = false ) {
        $creds = self::get_credentials();
        $cid   = trim( (string) ( $creds['client_id'] ?? '' ) );
        $csec  = trim( (string) ( $creds['client_secret'] ?? '' ) );
        $user  = trim( (string) ( $creds['username'] ?? '' ) );
        $pass  = trim( (string) ( $creds['password'] ?? '' ) );

        if ( '' === $cid || '' === $csec ) {
            return new \WP_Error( 'PROVIDER_NOT_CONFIGURED', 'Missing server DigiPay client credentials.', [ 'status' => 503 ] );
        }

        $cache_key = self::token_transient_key( self::is_sandbox(), $cid );
        if ( ! $force_refresh && function_exists( 'get_transient' ) ) {
            $cached = get_transient( $cache_key );
            if ( is_array( $cached ) && ! empty( $cached['accessToken'] ) ) {
                return [
                    'ok'          => true,
                    'accessToken' => (string) $cached['accessToken'],
                    'tokenType'   => (string) ( $cached['tokenType'] ?? 'Bearer' ),
                    'expiresIn'   => (int) ( $cached['expiresIn'] ?? 300 ),
                    'cached'      => true,
                ];
            }
        }

        if ( ! function_exists( 'wp_remote_post' ) ) {
            return new \WP_Error( 'HTTP_UNAVAILABLE', 'WordPress HTTP API is unavailable.', [ 'status' => 500 ] );
        }

        $form_body = ( '' !== $user && '' !== $pass )
            ? [
                'grant_type' => 'password',
                'username'   => $user,
                'password'   => $pass,
            ]
            : [
                'grant_type' => 'client_credentials',
            ];

        $response = wp_remote_post(
            self::get_base_url() . '/oauth/token',
            [
                'timeout' => 15,
                'headers' => [
                    'Authorization' => 'Basic ' . base64_encode( $cid . ':' . $csec ),
                    'Content-Type'  => 'application/x-www-form-urlencoded',
                    'Accept'        => 'application/json',
                ],
                'body'    => http_build_query( $form_body ),
            ]
        );

        if ( is_wp_error( $response ) ) {
            return new \WP_Error( 'S2S_TRANSPORT_ERROR', $response->get_error_message(), [ 'status' => 502 ] );
        }

        $http_code = (int) wp_remote_retrieve_response_code( $response );
        $body      = json_decode( (string) wp_remote_retrieve_body( $response ), true );
        $body      = is_array( $body ) ? $body : [];
        $token     = trim( (string) ( $body['access_token'] ?? '' ) );
        $expires   = max( 60, (int) ( $body['expires_in'] ?? 600 ) );

        if ( 200 !== $http_code || '' === $token ) {
            return new \WP_Error(
                'DIGIPAY_OAUTH_FAILED',
                'DigiPay OAuth token acquisition failed.',
                [ 'status' => 502, 'httpCode' => $http_code ]
            );
        }

        if ( function_exists( 'set_transient' ) ) {
            $ttl = max( 30, $expires - 60 );
            set_transient(
                $cache_key,
                [
                    'accessToken' => $token,
                    'tokenType'   => (string) ( $body['token_type'] ?? 'Bearer' ),
                    'expiresIn'   => $expires,
                ],
                $ttl
            );
        }

        return [
            'ok'          => true,
            'accessToken' => $token,
            'tokenType'   => (string) ( $body['token_type'] ?? 'Bearer' ),
            'expiresIn'   => $expires,
            'cached'      => false,
        ];
    }

    /**
     * Issues a DigiPay business payment ticket (`/digipay/api/tickets/business?type={type}`).
     *
     * @param array<string, mixed> $intent
     * @param string[]             $items
     * @return array<string, mixed>|\WP_Error
     */
    public static function request_ticket(
        array $intent,
        string $callback_url,
        ?int $ticket_type = null,
        string $cell_number = '',
        array $items = []
    ) {
        $amount_irr = (int) ( $intent['amount_irr'] ?? 0 );
        if ( $amount_irr <= 0 ) {
            return new \WP_Error( 'INVALID_AMOUNT', 'DigiPay ticket requires positive IRR amount.', [ 'status' => 400 ] );
        }

        $intent_id = trim( (string) ( $intent['intent_id'] ?? '' ) );
        if ( '' === $intent_id ) {
            return new \WP_Error( 'INVALID_INTENT', 'DigiPay ticket requires valid intentId.', [ 'status' => 400 ] );
        }

        $auth = self::get_oauth_token();
        if ( is_wp_error( $auth ) ) {
            return $auth;
        }

        $type     = $ticket_type ?? self::get_configured_ticket_type();
        $money    = Money::fromRial( $amount_irr );
        $endpoint = add_query_arg( [ 'type' => $type ], self::get_base_url() . '/tickets/business' );

        $payload = [
            'amount'      => $money->toRial(),
            'providerId'  => $intent_id,
            'callbackUrl' => $callback_url,
        ];
        if ( '' !== trim( $cell_number ) ) {
            $payload['cellNumber'] = preg_replace( '/[^0-9+]/', '', trim( $cell_number ) );
        }
        if ( ! empty( $items ) ) {
            $payload['items'] = array_values( $items );
        }

        $resp = self::post_bearer_json( $endpoint, (string) $auth['accessToken'], $payload );
        if ( is_wp_error( $resp ) ) {
            return $resp;
        }

        $http_code    = (int) ( $resp['httpCode'] ?? 0 );
        $body         = (array) ( $resp['body'] ?? [] );
        $result_st    = isset( $body['result']['status'] ) ? (int) $body['result']['status'] : -1;
        $ticket       = trim( (string) ( $body['ticket'] ?? '' ) );
        $redirect_url = trim( (string) ( $body['redirectUrl'] ?? '' ) );

        if ( 200 !== $http_code || 0 !== $result_st || '' === $ticket || '' === $redirect_url ) {
            return new \WP_Error(
                'DIGIPAY_TICKET_FAILED',
                (string) ( $body['result']['message'] ?? 'DigiPay business ticket request failed.' ),
                [ 'status' => 502, 'httpCode' => $http_code, 'providerStatus' => $result_st ]
            );
        }

        if ( ! self::is_safe_digipay_redirect( $redirect_url ) ) {
            return new \WP_Error( 'UNSAFE_CHECKOUT_URL', 'DigiPay returned an unsafe redirectUrl.', [ 'status' => 502 ] );
        }

        self::save_ticket_meta( $intent_id, [
            'ticket'      => $ticket,
            'redirectUrl' => $redirect_url,
            'ticketType'  => $type,
            'providerId'  => $intent_id,
            'amountIrr'   => $money->toRial(),
        ] );

        return [
            'ok'          => true,
            'providerId'  => self::PROVIDER_ID,
            'ticket'      => $ticket,
            'redirectUrl' => $redirect_url,
            'ticketType'  => $type,
            'amountIrr'   => $money->toRial(),
            'currency'    => Money::CURRENCY_IRR,
        ];
    }

    public static function get_saved_redirect_url( string $intent_id ): string {
        $meta = self::get_ticket_meta( $intent_id );
        return is_array( $meta ) ? trim( (string) ( $meta['redirectUrl'] ?? '' ) ) : '';
    }

    /**
     * Executes DigiPay S2S purchase verification enforcing strict providerId, IRR amount, and type match.
     *
     * @param array<string, mixed> $intent
     * @param array<string, mixed> $params
     * @return array<string, mixed>|\WP_Error
     */
    public static function verify_payment( array $intent, array $params = [], ?int $expected_type = null ) {
        $intent_id     = trim( (string) ( $intent['intent_id'] ?? '' ) );
        $expected_irr  = (int) ( $intent['amount_irr'] ?? 0 );
        $ticket_meta   = '' !== $intent_id ? self::get_ticket_meta( $intent_id ) : null;
        $resolved_type = $expected_type ?? ( is_array( $ticket_meta ) && isset( $ticket_meta['ticketType'] )
            ? (int) $ticket_meta['ticketType']
            : self::get_configured_ticket_type() );

        $cb_provider_id = trim( sanitize_text_field( (string) ( $params['providerId'] ?? '' ) ) );
        if ( '' !== $cb_provider_id && '' !== $intent_id && ! hash_equals( $intent_id, $cb_provider_id ) ) {
            return new \WP_Error(
                'PROVIDER_ID_MISMATCH',
                'DigiPay callback providerId does not match server intent.',
                [ 'status' => 422 ]
            );
        }

        if ( array_key_exists( 'type', $params ) && '' !== trim( (string) $params['type'] ) ) {
            $cb_type = (int) $params['type'];
            if ( $cb_type !== $resolved_type ) {
                return new \WP_Error(
                    'TYPE_MISMATCH',
                    'DigiPay callback purchase type does not match expected ticket type.',
                    [ 'status' => 422, 'expectedType' => $resolved_type, 'actualType' => $cb_type ]
                );
            }
        }

        $tracking_code = trim( sanitize_text_field( (string) ( $params['trackingCode'] ?? $params['tracking_code'] ?? '' ) ) );
        if ( '' === $tracking_code ) {
            return new \WP_Error( 'MISSING_TRACKING_CODE', 'DigiPay verify requires trackingCode.', [ 'status' => 400 ] );
        }

        $auth = self::get_oauth_token();
        if ( is_wp_error( $auth ) ) {
            return $auth;
        }

        $endpoint = add_query_arg( [ 'type' => $resolved_type ], self::get_base_url() . '/purchases/verify' );
        $resp     = self::post_bearer_json(
            $endpoint,
            (string) $auth['accessToken'],
            [
                'trackingCode' => $tracking_code,
                'providerId'   => $intent_id,
            ]
        );

        if ( is_wp_error( $resp ) ) {
            return $resp;
        }

        $http_code = (int) ( $resp['httpCode'] ?? 0 );
        $body      = (array) ( $resp['body'] ?? [] );
        $res_st    = isset( $body['result']['status'] ) ? (int) $body['result']['status'] : -1;

        if ( 200 !== $http_code || 0 !== $res_st ) {
            return new \WP_Error(
                'DIGIPAY_VERIFY_DECLINED',
                (string) ( $body['result']['message'] ?? 'DigiPay S2S verify rejected transaction.' ),
                [ 'status' => 422, 'httpCode' => $http_code, 'providerStatus' => $res_st ]
            );
        }

        $resp_provider_id = isset( $body['providerId'] ) ? trim( (string) $body['providerId'] ) : '';
        if ( '' !== $resp_provider_id && ! hash_equals( $intent_id, $resp_provider_id ) ) {
            return new \WP_Error(
                'PROVIDER_ID_MISMATCH',
                'DigiPay S2S verify returned mismatched providerId.',
                [ 'status' => 422 ]
            );
        }

        if ( array_key_exists( 'type', $body ) && (int) $body['type'] !== $resolved_type ) {
            return new \WP_Error(
                'TYPE_MISMATCH',
                'DigiPay S2S verify returned mismatched purchase type.',
                [ 'status' => 422 ]
            );
        }

        $verified_amount = isset( $body['amount'] ) ? (int) $body['amount'] : -1;
        if ( $verified_amount !== $expected_irr || $expected_irr <= 0 ) {
            return new \WP_Error(
                'AMOUNT_MISMATCH',
                'DigiPay S2S verified amount does not match server intent IRR.',
                [ 'status' => 422, 'expectedIrr' => $expected_irr, 'actualIrr' => $verified_amount ]
            );
        }

        $final_ref = trim( (string) ( $body['trackingCode'] ?? $tracking_code ) );

        return [
            'ok'                => true,
            'providerId'        => self::PROVIDER_ID,
            'providerRef'       => $final_ref,
            'providerIdRef'     => $intent_id,
            'verifiedAmountIrr' => $verified_amount,
            'currency'          => Money::CURRENCY_IRR,
            'ticketType'        => $resolved_type,
        ];
    }

    /**
     * Executes DigiPay purchase delivery notification (`/digipay/api/purchases/deliver?type={type}`).
     *
     * @param array<string, mixed> $intent
     * @param string[]             $products
     * @return array<string, mixed>|\WP_Error
     */
    public static function deliver_purchase( array $intent, string $invoice_number = '', array $products = [], ?int $ticket_type = null ) {
        $intent_id     = trim( (string) ( $intent['intent_id'] ?? '' ) );
        $tracking_code = trim( (string) ( $intent['provider_ref'] ?? '' ) );
        $order_id      = (int) ( $intent['order_id'] ?? 0 );

        if ( '' === $tracking_code ) {
            return new \WP_Error( 'MISSING_TRACKING_CODE', 'DigiPay deliver requires verified provider_ref trackingCode.', [ 'status' => 409 ] );
        }

        $auth = self::get_oauth_token();
        if ( is_wp_error( $auth ) ) {
            return $auth;
        }

        $meta          = '' !== $intent_id ? self::get_ticket_meta( $intent_id ) : null;
        $resolved_type = $ticket_type ?? ( is_array( $meta ) && isset( $meta['ticketType'] )
            ? (int) $meta['ticketType']
            : self::get_configured_ticket_type() );

        $prod_list = ! empty( $products ) ? array_values( $products ) : [ 'order_' . max( 1, $order_id ) ];
        $inv       = '' !== trim( $invoice_number ) ? trim( $invoice_number ) : (string) max( 1, $order_id );
        $endpoint  = add_query_arg( [ 'type' => $resolved_type ], self::get_base_url() . '/purchases/deliver' );

        $resp = self::post_bearer_json(
            $endpoint,
            (string) $auth['accessToken'],
            [
                'deliveryDate'  => (int) round( microtime( true ) * 1000 ),
                'invoiceNumber' => $inv,
                'trackingCode'  => $tracking_code,
                'products'      => $prod_list,
            ]
        );

        if ( is_wp_error( $resp ) ) {
            return $resp;
        }

        $http_code = (int) ( $resp['httpCode'] ?? 0 );
        $body      = (array) ( $resp['body'] ?? [] );
        $res_st    = isset( $body['result']['status'] ) ? (int) $body['result']['status'] : -1;

        if ( 200 !== $http_code || 0 !== $res_st ) {
            return new \WP_Error(
                'DIGIPAY_DELIVER_FAILED',
                (string) ( $body['result']['message'] ?? 'DigiPay deliver call failed.' ),
                [ 'status' => 502, 'httpCode' => $http_code, 'providerStatus' => $res_st ]
            );
        }

        return [
            'ok'           => true,
            'providerId'   => self::PROVIDER_ID,
            'trackingCode' => $tracking_code,
            'ticketType'   => $resolved_type,
            'status'       => (string) ( $body['status'] ?? 'DELIVERED' ),
        ];
    }

    /**
     * Executes DigiPay purchase refund (`/digipay/api/purchases/refund?type={type}`).
     *
     * @param array<string, mixed> $intent
     * @return array<string, mixed>|\WP_Error
     */
    public static function refund_purchase( array $intent, int $amount_irr, string $reason = '', ?int $ticket_type = null ) {
        $intent_id     = trim( (string) ( $intent['intent_id'] ?? '' ) );
        $tracking_code = trim( (string) ( $intent['provider_ref'] ?? '' ) );
        if ( '' === $tracking_code ) {
            return new \WP_Error( 'MISSING_TRACKING_CODE', 'DigiPay refund requires verified provider_ref trackingCode.', [ 'status' => 409 ] );
        }
        if ( $amount_irr <= 0 ) {
            return new \WP_Error( 'INVALID_REFUND_AMOUNT', 'DigiPay refund amount must be positive IRR.', [ 'status' => 400 ] );
        }

        $auth = self::get_oauth_token();
        if ( is_wp_error( $auth ) ) {
            return $auth;
        }

        $meta          = '' !== $intent_id ? self::get_ticket_meta( $intent_id ) : null;
        $resolved_type = $ticket_type ?? ( is_array( $meta ) && isset( $meta['ticketType'] )
            ? (int) $meta['ticketType']
            : self::get_configured_ticket_type() );

        $endpoint = add_query_arg( [ 'type' => $resolved_type ], self::get_base_url() . '/purchases/refund' );
        $payload  = [
            'providerId'   => $intent_id,
            'trackingCode' => $tracking_code,
            'amount'       => Money::fromRial( $amount_irr )->toRial(),
        ];
        if ( '' !== trim( $reason ) ) {
            $payload['reason'] = substr( sanitize_text_field( $reason ), 0, 200 );
        }

        $resp = self::post_bearer_json( $endpoint, (string) $auth['accessToken'], $payload );
        if ( is_wp_error( $resp ) ) {
            return $resp;
        }

        $http_code = (int) ( $resp['httpCode'] ?? 0 );
        $body      = (array) ( $resp['body'] ?? [] );
        $res_st    = isset( $body['result']['status'] ) ? (int) $body['result']['status'] : -1;

        if ( 200 !== $http_code || 0 !== $res_st ) {
            return new \WP_Error(
                'DIGIPAY_REFUND_FAILED',
                (string) ( $body['result']['message'] ?? 'DigiPay refund request failed.' ),
                [ 'status' => 502, 'httpCode' => $http_code, 'providerStatus' => $res_st ]
            );
        }

        return [
            'ok'           => true,
            'providerId'   => self::PROVIDER_ID,
            'trackingCode' => $tracking_code,
            'amountIrr'    => $amount_irr,
            'status'       => (string) ( $body['status'] ?? 'REFUNDED' ),
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array{httpCode:int, body:array<string, mixed>}|\WP_Error
     */
    private static function post_bearer_json( string $endpoint, string $access_token, array $payload ) {
        if ( ! function_exists( 'wp_remote_post' ) ) {
            return new \WP_Error( 'HTTP_UNAVAILABLE', 'WordPress HTTP API is unavailable.', [ 'status' => 500 ] );
        }

        $response = wp_remote_post(
            $endpoint,
            [
                'timeout' => 15,
                'headers' => [
                    'Authorization'   => 'Bearer ' . $access_token,
                    'Content-Type'    => 'application/json',
                    'Accept'          => 'application/json',
                    'Agent'           => 'WEB',
                    'Digipay-Version' => self::API_VERSION,
                ],
                'body'    => wp_json_encode( $payload ),
            ]
        );

        if ( is_wp_error( $response ) ) {
            return new \WP_Error( 'S2S_TRANSPORT_ERROR', $response->get_error_message(), [ 'status' => 502 ] );
        }

        $code = (int) wp_remote_retrieve_response_code( $response );
        $body = json_decode( (string) wp_remote_retrieve_body( $response ), true );

        return [
            'httpCode' => $code,
            'body'     => is_array( $body ) ? $body : [],
        ];
    }

    private static function is_safe_digipay_redirect( string $url ): bool {
        $parts = wp_parse_url( $url );
        if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
            return false;
        }
        if ( 'https' !== strtolower( (string) $parts['scheme'] ) ) {
            return false;
        }
        $host = strtolower( (string) $parts['host'] );
        return ( 'uat.mydigipay.com' === $host || 'api.mydigipay.com' === $host || false !== strpos( $host, '.mydigipay.com' ) );
    }

    /**
     * @param array<string, mixed> $meta
     */
    private static function save_ticket_meta( string $intent_id, array $meta ): void {
        if ( function_exists( 'set_transient' ) && '' !== $intent_id ) {
            set_transient( 'carmilla_dp_ticket_' . substr( hash( 'sha256', $intent_id ), 0, 28 ), $meta, 86400 );
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function get_ticket_meta( string $intent_id ): ?array {
        if ( ! function_exists( 'get_transient' ) || '' === $intent_id ) {
            return null;
        }
        $v = get_transient( 'carmilla_dp_ticket_' . substr( hash( 'sha256', $intent_id ), 0, 28 ) );
        return is_array( $v ) ? $v : null;
    }

    /**
     * @return array<string, string>
     */
    private static function get_credentials(): array {
        $secrets = function_exists( 'get_option' ) ? get_option( ProviderCapabilityRegistry::OPTION_SECRETS, [] ) : [];
        $dp      = ( is_array( $secrets ) && isset( $secrets[ self::PROVIDER_ID ] ) && is_array( $secrets[ self::PROVIDER_ID ] ) )
            ? $secrets[ self::PROVIDER_ID ]
            : [];
        return [
            'client_id'     => trim( (string) ( $dp['client_id'] ?? '' ) ),
            'client_secret' => trim( (string) ( $dp['client_secret'] ?? '' ) ),
            'username'      => trim( (string) ( $dp['username'] ?? '' ) ),
            'password'      => trim( (string) ( $dp['password'] ?? '' ) ),
        ];
    }

    private static function token_transient_key( bool $sandbox, string $client_id ): string {
        return 'carmilla_dp_tok_' . ( $sandbox ? 'uat_' : 'prd_' ) . substr( hash( 'sha256', $client_id ), 0, 20 );
    }
}

}
