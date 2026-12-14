<?php
namespace Carmilla\Core\Payment;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( __NAMESPACE__ . '\ZarinPalProvider', false ) ) {

/**
 * ZarinPal Payment Gateway v4 Provider Adapter (Current Spec).
 *
 * Implements ZarinPal v4 REST protocol using canonical integer IRR minor units:
 * - request.json   (`POST /pg/v4/payment/request.json` with explicit `currency: 'IRR'`)
 * - StartPay URL   (`https://(payment|sandbox).zarinpal.com/pg/StartPay/{authority}`)
 * - verify.json    (`POST /pg/v4/payment/verify.json` matching DB-stored IRR amount & authority)
 * - inquiry.json   (`POST /pg/v4/payment/inquiry.json` strictly for status/recovery, never replacing verify)
 *
 * Reads merchant_id exclusively from server-side `carmilla_payment_secrets` (`autoload=false`).
 * Part of Task P05-PAYMENT-CODE-010 (ADR-039 §3 & §4.2).
 */
final class ZarinPalProvider {

    public const PROVIDER_ID = 'zarinpal';

    public static function is_sandbox(): bool {
        if ( defined( 'CARMILLA_ZARINPAL_SANDBOX' ) ) {
            return (bool) CARMILLA_ZARINPAL_SANDBOX;
        }
        $gates = function_exists( 'get_option' ) ? get_option( ProviderCapabilityRegistry::OPTION_PROVIDER_GATES, [] ) : [];
        if ( is_array( $gates ) && isset( $gates[ self::PROVIDER_ID ]['sandbox'] ) ) {
            return (bool) $gates[ self::PROVIDER_ID ]['sandbox'];
        }
        return function_exists( 'get_option' ) && (bool) get_option( 'cb_zarinpal_sandbox', false );
    }

    public static function get_base_url(): string {
        return self::is_sandbox()
            ? 'https://sandbox.zarinpal.com'
            : 'https://payment.zarinpal.com';
    }

    public static function build_start_pay_url( string $authority ): string {
        $clean = rawurlencode( trim( $authority ) );
        return self::get_base_url() . '/pg/StartPay/' . $clean;
    }

    /**
     * Initiates a ZarinPal v4 payment request and returns [authority, startPayUrl, code].
     *
     * @param array<string, mixed> $intent
     * @param array<string, mixed> $metadata
     * @return array<string, mixed>|\WP_Error
     */
    public static function request_payment(
        array $intent,
        string $callback_url,
        string $description = '',
        array $metadata = []
    ) {
        $merchant_id = self::get_merchant_id();
        if ( '' === $merchant_id ) {
            return new \WP_Error( 'PROVIDER_NOT_CONFIGURED', 'Missing server ZarinPal merchant_id.', [ 'status' => 503 ] );
        }

        $amount_irr = (int) ( $intent['amount_irr'] ?? 0 );
        if ( $amount_irr <= 0 ) {
            return new \WP_Error( 'INVALID_AMOUNT', 'ZarinPal request requires positive IRR amount.', [ 'status' => 400 ] );
        }

        $money       = Money::fromRial( $amount_irr );
        $order_id    = (int) ( $intent['order_id'] ?? 0 );
        $desc        = '' !== trim( $description ) ? trim( $description ) : sprintf( 'سفارش #%d', $order_id );
        $req_meta    = array_filter( array_merge( $metadata, [ 'order_id' => $order_id > 0 ? (string) $order_id : null ] ) );

        $payload = [
            'merchant_id'  => $merchant_id,
            'amount'       => $money->toRial(),
            'currency'     => Money::CURRENCY_IRR,
            'callback_url' => $callback_url,
            'description'  => $desc,
        ];
        if ( ! empty( $req_meta ) ) {
            $payload['metadata'] = $req_meta;
        }

        $resp = self::post_json( self::get_base_url() . '/pg/v4/payment/request.json', $payload );
        if ( is_wp_error( $resp ) ) {
            return $resp;
        }

        $http_code = (int) ( $resp['httpCode'] ?? 0 );
        $body      = (array) ( $resp['body'] ?? [] );
        $code      = isset( $body['data']['code'] ) ? (int) $body['data']['code'] : 0;
        $authority = isset( $body['data']['authority'] ) ? trim( (string) $body['data']['authority'] ) : '';

        if ( 200 !== $http_code || 100 !== $code || '' === $authority ) {
            return new \WP_Error(
                'ZARINPAL_REQUEST_FAILED',
                'ZarinPal payment request rejected.',
                [ 'status' => 502, 'providerCode' => $code ]
            );
        }

        return [
            'ok'          => true,
            'providerId'  => self::PROVIDER_ID,
            'authority'   => $authority,
            'startPayUrl' => self::build_start_pay_url( $authority ),
            'amountIrr'   => $money->toRial(),
            'currency'    => Money::CURRENCY_IRR,
            'code'        => $code,
        ];
    }

    /**
     * Executes ZarinPal v4 Server-to-Server verification matching DB-stored IRR amount & authority.
     *
     * @param array<string, mixed> $intent
     * @return array<string, mixed>|\WP_Error
     */
    public static function verify_payment( array $intent, string $authority ) {
        $merchant_id = self::get_merchant_id();
        if ( '' === $merchant_id ) {
            return new \WP_Error( 'PROVIDER_NOT_CONFIGURED', 'Missing server ZarinPal merchant_id.', [ 'status' => 503 ] );
        }

        $clean_auth = trim( $authority );
        if ( '' === $clean_auth ) {
            return new \WP_Error( 'MISSING_AUTHORITY', 'Authority is required for ZarinPal verification.', [ 'status' => 422 ] );
        }

        $expected_irr = (int) ( $intent['amount_irr'] ?? 0 );
        if ( $expected_irr <= 0 ) {
            return new \WP_Error( 'INVALID_INTENT_AMOUNT', 'Stored intent amount must be positive IRR.', [ 'status' => 422 ] );
        }

        $money = Money::fromRial( $expected_irr );
        $resp  = self::post_json(
            self::get_base_url() . '/pg/v4/payment/verify.json',
            [
                'merchant_id' => $merchant_id,
                'amount'      => $money->toRial(),
                'currency'    => Money::CURRENCY_IRR,
                'authority'   => $clean_auth,
            ]
        );

        if ( is_wp_error( $resp ) ) {
            return $resp;
        }

        $http_code = (int) ( $resp['httpCode'] ?? 0 );
        $body      = (array) ( $resp['body'] ?? [] );
        $zp_code   = isset( $body['data']['code'] ) ? (int) $body['data']['code'] : 0;
        $ref_id    = isset( $body['data']['ref_id'] ) ? trim( (string) $body['data']['ref_id'] ) : '';

        if ( 200 !== $http_code || ( 100 !== $zp_code && 101 !== $zp_code ) || '' === $ref_id ) {
            return [
                'ok'           => false,
                'providerCode' => $zp_code,
                'message'      => 'ZarinPal S2S verify declined payment.',
            ];
        }

        return [
            'ok'                => true,
            'providerRef'       => $ref_id,
            'verifiedAmountIrr' => $money->toRial(),
            'currency'          => Money::CURRENCY_IRR,
            'providerCode'      => $zp_code,
            'alreadyVerified'   => ( 101 === $zp_code ),
            'cardPanMasked'     => isset( $body['data']['card_pan'] ) ? sanitize_text_field( (string) $body['data']['card_pan'] ) : null,
        ];
    }

    /**
     * Executes ZarinPal v4 status inquiry (recovery & diagnostics ONLY; never substitutes for verify).
     *
     * @return array<string, mixed>|\WP_Error
     */
    public static function inquire_payment( string $authority ) {
        $merchant_id = self::get_merchant_id();
        if ( '' === $merchant_id ) {
            return new \WP_Error( 'PROVIDER_NOT_CONFIGURED', 'Missing server ZarinPal merchant_id.', [ 'status' => 503 ] );
        }

        $clean_auth = trim( $authority );
        if ( '' === $clean_auth ) {
            return new \WP_Error( 'MISSING_AUTHORITY', 'Authority is required for ZarinPal inquiry.', [ 'status' => 400 ] );
        }

        $resp = self::post_json(
            self::get_base_url() . '/pg/v4/payment/inquiry.json',
            [
                'merchant_id' => $merchant_id,
                'authority'   => $clean_auth,
            ]
        );

        if ( is_wp_error( $resp ) ) {
            return $resp;
        }

        $http_code       = (int) ( $resp['httpCode'] ?? 0 );
        $body            = (array) ( $resp['body'] ?? [] );
        $provider_status = strtoupper( trim( (string) ( $body['data']['status'] ?? '' ) ) );
        $zp_code         = isset( $body['data']['code'] ) ? (int) $body['data']['code'] : 0;

        if ( 200 !== $http_code || '' === $provider_status ) {
            return new \WP_Error( 'ZARINPAL_INQUIRY_FAILED', 'ZarinPal inquiry failed.', [ 'status' => 502 ] );
        }

        return [
            'ok'              => true,
            'providerId'      => self::PROVIDER_ID,
            'authority'       => $clean_auth,
            'providerStatus'  => $provider_status,
            'verified'        => ( 'VERIFIED' === $provider_status ),
            'paidNotVerified' => ( 'PAID' === $provider_status ),
            'code'            => $zp_code,
            'canSubstituteVerify' => false,
        ];
    }

    /**
     * Executes ZarinPal v4 Reverse (`POST /pg/v4/payment/reverse.json`).
     *
     * Strictly valid for full transactions within 30 minutes of payment when terminal IP
     * whitelisting is enabled on ZarinPal (`-62` if IP limit is inactive).
     *
     * @return array<string, mixed>|\WP_Error
     */
    public static function reverse_payment( string $authority ) {
        $merchant_id = self::get_merchant_id();
        if ( '' === $merchant_id ) {
            return new \WP_Error(
                'PROVIDER_NOT_CONFIGURED',
                'Missing server ZarinPal merchant_id.',
                [ 'status' => 503, 'manualReviewFallback' => true ]
            );
        }

        $clean_auth = trim( $authority );
        if ( '' === $clean_auth ) {
            return new \WP_Error(
                'MISSING_AUTHORITY',
                'Authority is required for ZarinPal reverse.',
                [ 'status' => 400, 'manualReviewFallback' => true ]
            );
        }

        $resp = self::post_json(
            self::get_base_url() . '/pg/v4/payment/reverse.json',
            [
                'merchant_id' => $merchant_id,
                'authority'   => $clean_auth,
            ]
        );

        if ( is_wp_error( $resp ) ) {
            $data                         = $resp->get_error_data();
            $data                         = is_array( $data ) ? $data : [];
            $data['manualReviewFallback'] = true;
            return new \WP_Error( $resp->get_error_code(), $resp->get_error_message(), $data );
        }

        $http_code = (int) ( $resp['httpCode'] ?? 0 );
        $body      = (array) ( $resp['body'] ?? [] );
        $zp_code   = isset( $body['data']['code'] ) ? (int) $body['data']['code'] : 0;
        $err_code  = isset( $body['errors']['code'] ) ? (int) $body['errors']['code'] : $zp_code;
        $err_msg   = isset( $body['errors']['message'] )
            ? trim( (string) $body['errors']['message'] )
            : trim( (string) ( $body['data']['message'] ?? '' ) );

        if ( 200 === $http_code && in_array( $zp_code, [ 100, 101 ], true ) ) {
            return [
                'ok'              => true,
                'providerId'      => self::PROVIDER_ID,
                'authority'       => $clean_auth,
                'code'            => $zp_code,
                'alreadyReversed' => ( 101 === $zp_code ),
            ];
        }

        return new \WP_Error(
            'ZARINPAL_REVERSE_FAILED',
            '' !== $err_msg ? $err_msg : 'ZarinPal reverse request was not accepted.',
            [
                'status'               => 502,
                'httpCode'             => $http_code,
                'zpCode'               => $err_code,
                'ipWhitelistRequired'  => ( -62 === $err_code ),
                'manualReviewFallback' => true,
            ]
        );
    }

    /**
     * @param array<string, mixed> $payload
     * @return array{httpCode:int, body:array<string, mixed>}|\WP_Error
     */
    private static function post_json( string $endpoint, array $payload ) {
        if ( ! function_exists( 'wp_remote_post' ) ) {
            return new \WP_Error( 'HTTP_UNAVAILABLE', 'WordPress HTTP API is unavailable.', [ 'status' => 500 ] );
        }

        $response = wp_remote_post(
            $endpoint,
            [
                'timeout' => 15,
                'headers' => [
                    'Content-Type' => 'application/json',
                    'Accept'       => 'application/json',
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

    private static function get_merchant_id(): string {
        $secrets = function_exists( 'get_option' ) ? get_option( ProviderCapabilityRegistry::OPTION_SECRETS, [] ) : [];
        $mid     = is_array( $secrets ) ? trim( (string) ( $secrets[ self::PROVIDER_ID ]['merchant_id'] ?? '' ) ) : '';
        if ( '' === $mid && function_exists( 'get_option' ) ) {
            $mid = trim( (string) get_option( 'cb_zarinpal_merchant', '' ) );
        }
        return $mid;
    }
}

}
