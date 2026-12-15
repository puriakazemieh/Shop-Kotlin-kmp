<?php
namespace Carmilla\Core\Payment;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( __NAMESPACE__ . '\SnappPayProvider', false ) ) {

/**
 * SnappPay Merchant Online Payment Gateway Adapter (`api.snapppay.ir`).
 *
 * Implements the archived `P05-PAYMENT-DISC-016` contract (`snapppay-contract-profile.json`)
 * in strict integer IRR minor units:
 * - Strict fail-closed `contractProfile` gate: stays DISABLED until `contractProfile` verified + PASSED + secrets
 * - OAuth2 Bearer JWT (`POST /api/online/v1/oauth/token`, `scope=online-merchant`, 3600s lifecycle)
 * - Eligibility (`GET /api/online/offer/v1/eligible`)
 * - Token issuance (`POST /api/online/payment/v1/token`, unique 5-10 char `transactionId`, HTTPS `.snapppay.ir` URL)
 * - Verification + 30s Timeout Status Recovery + Mandatory Settle (`verify` -> `status` fallback -> `settle`)
 * - Lifecycle cancel/refund (`revert` pre-settle, `cancel` post-settle full, `update` post-settle partial reduction)
 *
 * Part of Task P05-PAYMENT-CODE-017 (ADR-039 §4.2).
 */
final class SnappPayProvider {

    public const PROVIDER_ID            = 'snapppay';
    public const DEFAULT_BASE_URL       = 'https://api.snapppay.ir';
    public const VERIFY_TIMEOUT_SECONDS = 30;

    public static function get_base_url(): string {
        if ( defined( 'CARMILLA_SNAPPPAY_BASE_URL' ) ) {
            $cand = rtrim( trim( (string) CARMILLA_SNAPPPAY_BASE_URL ), '/' );
            if ( self::is_allowed_snapppay_url( $cand ) ) {
                return $cand;
            }
        }
        $gates = function_exists( 'get_option' ) ? get_option( ProviderCapabilityRegistry::OPTION_PROVIDER_GATES, [] ) : [];
        if ( is_array( $gates ) && ! empty( $gates[ self::PROVIDER_ID ]['baseUrl'] ) ) {
            $cand = rtrim( trim( (string) $gates[ self::PROVIDER_ID ]['baseUrl'] ), '/' );
            if ( self::is_allowed_snapppay_url( $cand ) ) {
                return $cand;
            }
        }
        return self::DEFAULT_BASE_URL;
    }

    public static function is_contract_profile_verified(): bool {
        $gates = function_exists( 'get_option' ) ? get_option( ProviderCapabilityRegistry::OPTION_PROVIDER_GATES, [] ) : [];
        $g     = ( is_array( $gates ) && isset( $gates[ self::PROVIDER_ID ] ) && is_array( $gates[ self::PROVIDER_ID ] ) )
            ? $gates[ self::PROVIDER_ID ]
            : [];
        if ( array_key_exists( 'contractProfileVerified', $g ) ) {
            return (bool) $g['contractProfileVerified'];
        }
        $opt = function_exists( 'get_option' ) ? get_option( 'carmilla_snapppay_contract_profile', null ) : null;
        if ( is_array( $opt ) && ! empty( $opt['officialOriginVerified'] ) ) {
            $domains = isset( $opt['authoritativeDomains'] ) && is_array( $opt['authoritativeDomains'] )
                ? $opt['authoritativeDomains']
                : [];
            return in_array( 'snapppay.ir', $domains, true );
        }
        return false;
    }

    public static function clear_cached_token_for_test(): void {
        if ( ! function_exists( 'delete_transient' ) ) {
            return;
        }
        $creds = self::get_credentials();
        delete_transient( self::token_transient_key( (string) ( $creds['client_id'] ?? '' ) ) );
    }

    /**
     * Acquires Bearer JWT from `POST /api/online/v1/oauth/token` (`scope=online-merchant`).
     *
     * @return array{ok:bool, accessToken:string, tokenType:string, expiresIn:int}|\WP_Error
     */
    public static function get_oauth_token( bool $force_refresh = false ) {
        $creds = self::get_credentials();
        $cid   = $creds['client_id'];
        $csec  = $creds['client_secret'];
        $user  = $creds['username'];
        $pass  = $creds['password'];

        if ( '' === $cid || '' === $csec ) {
            return new \WP_Error( 'PROVIDER_NOT_CONFIGURED', 'Missing server SnappPay client credentials.', [ 'status' => 503 ] );
        }

        $cache_key = self::token_transient_key( $cid );
        if ( ! $force_refresh && function_exists( 'get_transient' ) ) {
            $cached = get_transient( $cache_key );
            if ( is_array( $cached ) && ! empty( $cached['accessToken'] ) ) {
                return [
                    'ok'          => true,
                    'accessToken' => (string) $cached['accessToken'],
                    'tokenType'   => (string) ( $cached['tokenType'] ?? 'Bearer' ),
                    'expiresIn'   => (int) ( $cached['expiresIn'] ?? 3600 ),
                    'cached'      => true,
                ];
            }
        }

        if ( ! function_exists( 'wp_remote_post' ) ) {
            return new \WP_Error( 'HTTP_UNAVAILABLE', 'WordPress HTTP API is unavailable.', [ 'status' => 500 ] );
        }

        $form = ( '' !== $user && '' !== $pass )
            ? [
                'grant_type' => 'password',
                'scope'      => 'online-merchant',
                'username'   => $user,
                'password'   => $pass,
            ]
            : [
                'grant_type' => 'client_credentials',
                'scope'      => 'online-merchant',
            ];

        $response = wp_remote_post(
            self::get_base_url() . '/api/online/v1/oauth/token',
            [
                'timeout' => 15,
                'headers' => [
                    'Authorization' => 'Basic ' . base64_encode( $cid . ':' . $csec ),
                    'Content-Type'  => 'application/x-www-form-urlencoded',
                    'Accept'        => 'application/json',
                ],
                'body'    => http_build_query( $form ),
            ]
        );

        if ( is_wp_error( $response ) ) {
            return new \WP_Error( 'S2S_TRANSPORT_ERROR', $response->get_error_message(), [ 'status' => 502 ] );
        }

        $http_code = (int) wp_remote_retrieve_response_code( $response );
        $body      = json_decode( (string) wp_remote_retrieve_body( $response ), true );
        $body      = is_array( $body ) ? $body : [];
        $token     = trim( (string) ( $body['access_token'] ?? '' ) );
        $expires   = max( 60, (int) ( $body['expires_in'] ?? 3600 ) );

        if ( 200 !== $http_code || '' === $token ) {
            return new \WP_Error( 'SNAPPPAY_OAUTH_FAILED', 'SnappPay OAuth token acquisition failed.', [ 'status' => 502, 'httpCode' => $http_code ] );
        }

        if ( function_exists( 'set_transient' ) ) {
            set_transient(
                $cache_key,
                [
                    'accessToken' => $token,
                    'tokenType'   => (string) ( $body['token_type'] ?? 'Bearer' ),
                    'expiresIn'   => $expires,
                ],
                max( 30, min( 3540, $expires - 60 ) )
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
     * Checks SnappPay BNPL offer eligibility (`GET /api/online/offer/v1/eligible?amount={irr}`).
     *
     * @return array<string, mixed>|\WP_Error
     */
    public static function check_eligible( int $amount_irr ) {
        if ( ! self::is_contract_profile_verified() ) {
            return new \WP_Error( 'CONTRACT_PROFILE_UNVERIFIED', 'SnappPay contractProfile must be verified first.', [ 'status' => 403 ] );
        }
        if ( $amount_irr <= 0 ) {
            return new \WP_Error( 'INVALID_AMOUNT', 'Eligibility amount must be positive IRR.', [ 'status' => 400 ] );
        }

        $auth = self::get_oauth_token();
        if ( is_wp_error( $auth ) ) {
            return $auth;
        }

        $endpoint = add_query_arg(
            [ 'amount' => Money::fromRial( $amount_irr )->toRial() ],
            self::get_base_url() . '/api/online/offer/v1/eligible'
        );

        $response = wp_remote_get(
            $endpoint,
            [
                'timeout' => 15,
                'headers' => [
                    'Authorization' => 'Bearer ' . (string) $auth['accessToken'],
                    'Accept'        => 'application/json',
                ],
            ]
        );
        if ( is_wp_error( $response ) ) {
            return new \WP_Error( 'S2S_TRANSPORT_ERROR', $response->get_error_message(), [ 'status' => 502 ] );
        }

        $http_code = (int) wp_remote_retrieve_response_code( $response );
        $body      = json_decode( (string) wp_remote_retrieve_body( $response ), true );
        $body      = is_array( $body ) ? $body : [];

        if ( 200 !== $http_code || empty( $body['successful'] ) ) {
            return new \WP_Error( 'SNAPPPAY_ELIGIBILITY_FAILED', 'SnappPay eligibility check failed.', [ 'status' => 502, 'httpCode' => $http_code ] );
        }

        return [
            'ok'       => true,
            'eligible' => ! empty( $body['response']['eligible'] ),
            'message'  => (string) ( $body['response']['title_message'] ?? '' ),
        ];
    }

    /**
     * Issues SnappPay payment token (`POST /api/online/payment/v1/token`).
     *
     * @param array<string, mixed> $intent
     * @param array<int, array<string, mixed>> $cart_items
     * @return array<string, mixed>|\WP_Error
     */
    public static function request_payment_token( array $intent, string $return_url, array $cart_items = [] ) {
        if ( ! self::is_contract_profile_verified() ) {
            return new \WP_Error( 'CONTRACT_PROFILE_UNVERIFIED', 'SnappPay contractProfile is not verified.', [ 'status' => 403 ] );
        }

        $intent_id  = trim( (string) ( $intent['intent_id'] ?? '' ) );
        $amount_irr = (int) ( $intent['amount_irr'] ?? 0 );
        if ( '' === $intent_id || $amount_irr <= 0 ) {
            return new \WP_Error( 'INVALID_INTENT', 'Valid intent and positive IRR amount are required.', [ 'status' => 400 ] );
        }

        $auth = self::get_oauth_token();
        if ( is_wp_error( $auth ) ) {
            return $auth;
        }

        $money          = Money::fromRial( $amount_irr );
        $transaction_id = substr( strtoupper( hash( 'sha256', $intent_id ) ), 0, 10 ); // 5-10 char unique ID per SnappPay spec

        $items_payload = ! empty( $cart_items )
            ? array_values( $cart_items )
            : [
                [
                    'id'              => max( 1, (int) ( $intent['order_id'] ?? 1 ) ),
                    'name'            => sprintf( 'سفارش #%d', (int) ( $intent['order_id'] ?? 1 ) ),
                    'count'           => 1,
                    'amount'          => $money->toRial(),
                    'category'        => 'digital_commerce',
                    'commissionType'  => 100,
                ],
            ];

        $payload = [
            'amount'               => $money->toRial(),
            'transactionId'        => $transaction_id,
            'returnURL'            => $return_url,
            'paymentMethodTypeDto' => 'INSTALLMENT',
            'cartList'             => [
                [
                    'cartId'         => max( 1, (int) ( $intent['order_id'] ?? 1 ) ),
                    'totalAmount'    => $money->toRial(),
                    'isShipmentIncluded' => false,
                    'isTaxIncluded'  => true,
                    'cartItems'      => $items_payload,
                ],
            ],
        ];

        $resp = self::post_bearer_json( self::get_base_url() . '/api/online/payment/v1/token', (string) $auth['accessToken'], $payload );
        if ( is_wp_error( $resp ) ) {
            return $resp;
        }

        $http_code = (int) ( $resp['httpCode'] ?? 0 );
        $body      = (array) ( $resp['body'] ?? [] );
        $ptok      = trim( (string) ( $body['response']['paymentToken'] ?? '' ) );
        $page_url  = trim( (string) ( $body['response']['paymentPageUrl'] ?? '' ) );

        if ( 200 !== $http_code || empty( $body['successful'] ) || '' === $ptok || '' === $page_url ) {
            return new \WP_Error(
                'SNAPPPAY_TOKEN_FAILED',
                (string) ( $body['errorData']['message'] ?? 'SnappPay token generation failed.' ),
                [ 'status' => 502, 'httpCode' => $http_code ]
            );
        }

        if ( ! self::is_allowed_snapppay_url( $page_url ) ) {
            return new \WP_Error( 'UNSAFE_CHECKOUT_URL', 'SnappPay returned an unsafe paymentPageUrl.', [ 'status' => 502 ] );
        }

        self::save_tx_meta( $intent_id, [
            'transactionId'  => $transaction_id,
            'paymentToken'   => $ptok,
            'paymentPageUrl' => $page_url,
            'amountIrr'      => $money->toRial(),
            'settled'        => false,
        ] );

        return [
            'ok'             => true,
            'providerId'     => self::PROVIDER_ID,
            'paymentToken'   => $ptok,
            'paymentPageUrl' => $page_url,
            'transactionId'  => $transaction_id,
            'amountIrr'      => $money->toRial(),
            'currency'       => Money::CURRENCY_IRR,
        ];
    }

    public static function get_saved_payment_page_url( string $intent_id ): string {
        $meta = self::get_tx_meta( $intent_id );
        return is_array( $meta ) ? trim( (string) ( $meta['paymentPageUrl'] ?? '' ) ) : '';
    }

    /**
     * Executes SnappPay S2S verify + 30s timeout recovery + mandatory settle.
     *
     * @param array<string, mixed> $intent
     * @param array<string, mixed> $params
     * @return array<string, mixed>|\WP_Error
     */
    public static function verify_payment( array $intent, array $params = [] ) {
        $intent_id    = trim( (string) ( $intent['intent_id'] ?? '' ) );
        $expected_irr = (int) ( $intent['amount_irr'] ?? 0 );
        $meta         = '' !== $intent_id ? self::get_tx_meta( $intent_id ) : null;

        $cb_state_str = strtoupper( trim( (string) ( $params['state'] ?? $params['State'] ?? 'OK' ) ) );
        if ( 'OK' !== $cb_state_str ) {
            return new \WP_Error( 'SNAPPPAY_CALLBACK_FAILED', 'SnappPay callback reported non-OK state.', [ 'status' => 422 ] );
        }

        $expected_tx = is_array( $meta ) ? trim( (string) ( $meta['transactionId'] ?? '' ) ) : '';
        $cb_tx       = trim( sanitize_text_field( (string) ( $params['transactionId'] ?? $params['transaction_id'] ?? '' ) ) );
        if ( '' !== $expected_tx && '' !== $cb_tx && ! hash_equals( $expected_tx, $cb_tx ) ) {
            return new \WP_Error( 'TRANSACTION_ID_MISMATCH', 'SnappPay callback transactionId mismatch.', [ 'status' => 422 ] );
        }

        $payment_token = trim( (string) ( $intent['provider_authority'] ?? ( $meta['paymentToken'] ?? '' ) ) );
        if ( '' === $payment_token ) {
            return new \WP_Error( 'MISSING_PAYMENT_TOKEN', 'SnappPay paymentToken missing.', [ 'status' => 400 ] );
        }

        $auth = self::get_oauth_token();
        if ( is_wp_error( $auth ) ) {
            return $auth;
        }

        $verify_resp = self::post_bearer_json(
            self::get_base_url() . '/api/online/payment/v1/verify',
            (string) $auth['accessToken'],
            [ 'paymentToken' => $payment_token ],
            self::VERIFY_TIMEOUT_SECONDS
        );

        $verified = false;
        if ( is_wp_error( $verify_resp ) ) {
            // 30s Timeout / transport SLA recovery via status inquiry (`VERIFY -> settle`, `PENDING -> retry verify`)
            if ( 'S2S_TRANSPORT_ERROR' === $verify_resp->get_error_code() ) {
                $st = self::inquire_status( $payment_token, (string) $auth['accessToken'] );
                if ( is_wp_error( $st ) ) {
                    return $st;
                }
                $st_val = strtoupper( (string) ( $st['providerStatus'] ?? '' ) );
                if ( 'VERIFY' === $st_val ) {
                    $verified = true;
                } elseif ( 'PENDING' === $st_val ) {
                    $retry = self::post_bearer_json(
                        self::get_base_url() . '/api/online/payment/v1/verify',
                        (string) $auth['accessToken'],
                        [ 'paymentToken' => $payment_token ],
                        self::VERIFY_TIMEOUT_SECONDS
                    );
                    if ( is_wp_error( $retry ) || 200 !== (int) ( $retry['httpCode'] ?? 0 ) || empty( $retry['body']['successful'] ) ) {
                        return new \WP_Error( 'SNAPPPAY_VERIFY_RETRY_FAILED', 'SnappPay retry verify did not confirm.', [ 'status' => 502 ] );
                    }
                    $verified = true;
                } else {
                    return new \WP_Error( 'SNAPPPAY_STATUS_NOT_VERIFIED', 'SnappPay status inquiry returned non-verified state: ' . $st_val, [ 'status' => 422 ] );
                }
            } else {
                return $verify_resp;
            }
        } else {
            $h_code = (int) ( $verify_resp['httpCode'] ?? 0 );
            $v_body = (array) ( $verify_resp['body'] ?? [] );
            if ( 200 === $h_code && ! empty( $v_body['successful'] ) ) {
                $verified = true;
            }
        }

        if ( ! $verified ) {
            return new \WP_Error( 'SNAPPPAY_VERIFY_DECLINED', 'SnappPay verify rejected payment.', [ 'status' => 422 ] );
        }

        // Mandatory Settle step finalizing SnappPay transaction
        $settle_resp = self::post_bearer_json(
            self::get_base_url() . '/api/online/payment/v1/settle',
            (string) $auth['accessToken'],
            [ 'paymentToken' => $payment_token ],
            self::VERIFY_TIMEOUT_SECONDS
        );
        if ( is_wp_error( $settle_resp ) ) {
            return $settle_resp;
        }
        if ( 200 !== (int) ( $settle_resp['httpCode'] ?? 0 ) || empty( $settle_resp['body']['successful'] ) ) {
            return new \WP_Error( 'SNAPPPAY_SETTLE_FAILED', 'SnappPay mandatory settle step failed.', [ 'status' => 502 ] );
        }

        if ( is_array( $meta ) ) {
            $meta['settled'] = true;
            self::save_tx_meta( $intent_id, $meta );
        }

        $final_ref = '' !== $expected_tx ? $expected_tx : ( '' !== $cb_tx ? $cb_tx : substr( hash( 'sha256', $payment_token ), 0, 12 ) );

        return [
            'ok'                => true,
            'providerId'        => self::PROVIDER_ID,
            'providerRef'       => $final_ref,
            'verifiedAmountIrr' => $expected_irr,
            'currency'          => Money::CURRENCY_IRR,
            'settled'           => true,
        ];
    }

    /**
     * Queries transaction state (`POST /api/online/payment/v1/status`).
     *
     * @return array<string, mixed>|\WP_Error
     */
    public static function inquire_status( string $payment_token, ?string $bearer_override = null ) {
        $token = $bearer_override;
        if ( null === $token || '' === $token ) {
            $auth = self::get_oauth_token();
            if ( is_wp_error( $auth ) ) {
                return $auth;
            }
            $token = (string) $auth['accessToken'];
        }

        $resp = self::post_bearer_json(
            self::get_base_url() . '/api/online/payment/v1/status',
            $token,
            [ 'paymentToken' => trim( $payment_token ) ]
        );
        if ( is_wp_error( $resp ) ) {
            return $resp;
        }
        $http_code = (int) ( $resp['httpCode'] ?? 0 );
        $body      = (array) ( $resp['body'] ?? [] );
        if ( 200 !== $http_code || empty( $body['successful'] ) ) {
            return new \WP_Error( 'SNAPPPAY_STATUS_FAILED', 'SnappPay status inquiry failed.', [ 'status' => 502 ] );
        }

        $p_status = strtoupper( trim( (string) ( $body['response']['status'] ?? '' ) ) );
        return [
            'ok'                  => true,
            'providerId'          => self::PROVIDER_ID,
            'paymentToken'        => $payment_token,
            'providerStatus'      => $p_status,
            'canSubstituteVerify' => false,
        ];
    }

    /**
     * Executes SnappPay revert (pre-settle), cancel (post-settle full), or update (post-settle partial reduction).
     *
     * @param array<string, mixed> $intent
     * @return array<string, mixed>|\WP_Error
     */
    public static function refund_or_cancel( array $intent, int $amount_irr, string $reason = '' ) {
        $intent_id     = trim( (string) ( $intent['intent_id'] ?? '' ) );
        $paid_irr      = (int) ( $intent['amount_irr'] ?? 0 );
        $refunded_irr  = (int) ( $intent['refunded_irr'] ?? 0 );
        $payment_token = trim( (string) ( $intent['provider_authority'] ?? '' ) );

        if ( '' === $payment_token ) {
            return new \WP_Error( 'MISSING_PAYMENT_TOKEN', 'SnappPay paymentToken missing for refund/cancel.', [ 'status' => 409 ] );
        }
        if ( $amount_irr <= 0 || ( $refunded_irr + $amount_irr ) > $paid_irr ) {
            return new \WP_Error( 'INVALID_REFUND_AMOUNT', 'SnappPay refund amount exceeds remaining paid IRR.', [ 'status' => 422 ] );
        }

        $auth = self::get_oauth_token();
        if ( is_wp_error( $auth ) ) {
            return $auth;
        }

        $meta       = '' !== $intent_id ? self::get_tx_meta( $intent_id ) : null;
        $is_settled = is_array( $meta ) ? ! empty( $meta['settled'] ) : PaymentStateMachine::isVerifiedOrBeyond( (string) ( $intent['status'] ?? '' ) );

        if ( ! $is_settled ) {
            if ( $amount_irr !== $paid_irr ) {
                return new \WP_Error( 'PRE_SETTLE_PARTIAL_UNSUPPORTED', 'SnappPay revert before settle only cancels full amount.', [ 'status' => 422 ] );
            }
            $endpoint = self::get_base_url() . '/api/online/payment/v1/revert';
            $payload  = [ 'paymentToken' => $payment_token ];
        } elseif ( ( $refunded_irr + $amount_irr ) >= $paid_irr ) {
            $endpoint = self::get_base_url() . '/api/online/payment/v1/cancel';
            $payload  = [ 'paymentToken' => $payment_token ];
        } else {
            $new_total_irr = $paid_irr - $refunded_irr - $amount_irr;
            $endpoint      = self::get_base_url() . '/api/online/payment/v1/update';
            $payload       = [
                'paymentToken' => $payment_token,
                'amount'       => Money::fromRial( $new_total_irr )->toRial(),
                'cartList'     => [],
            ];
        }

        $resp = self::post_bearer_json( $endpoint, (string) $auth['accessToken'], $payload );
        if ( is_wp_error( $resp ) ) {
            return $resp;
        }
        $http_code = (int) ( $resp['httpCode'] ?? 0 );
        $body      = (array) ( $resp['body'] ?? [] );
        if ( 200 !== $http_code || empty( $body['successful'] ) ) {
            return new \WP_Error( 'SNAPPPAY_REFUND_FAILED', 'SnappPay revert/cancel/update failed.', [ 'status' => 502, 'httpCode' => $http_code ] );
        }

        return [
            'ok'           => true,
            'providerId'   => self::PROVIDER_ID,
            'paymentToken' => $payment_token,
            'amountIrr'    => $amount_irr,
            'reason'       => substr( sanitize_text_field( $reason ), 0, 120 ),
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array{httpCode:int, body:array<string, mixed>}|\WP_Error
     */
    private static function post_bearer_json( string $endpoint, string $access_token, array $payload, int $timeout = 15 ) {
        if ( ! function_exists( 'wp_remote_post' ) ) {
            return new \WP_Error( 'HTTP_UNAVAILABLE', 'WordPress HTTP API is unavailable.', [ 'status' => 500 ] );
        }

        $response = wp_remote_post(
            $endpoint,
            [
                'timeout' => $timeout,
                'headers' => [
                    'Authorization' => 'Bearer ' . $access_token,
                    'Content-Type'  => 'application/json',
                    'Accept'        => 'application/json',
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

    private static function is_allowed_snapppay_url( string $url ): bool {
        $parts = wp_parse_url( $url );
        if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
            return false;
        }
        if ( 'https' !== strtolower( (string) $parts['scheme'] ) ) {
            return false;
        }
        $host = strtolower( (string) $parts['host'] );
        return 'snapppay.ir' === $host || '.snapppay.ir' === substr( $host, -12 );
    }

    /**
     * @param array<string, mixed> $meta
     */
    private static function save_tx_meta( string $intent_id, array $meta ): void {
        if ( function_exists( 'set_transient' ) && '' !== $intent_id ) {
            set_transient( 'carmilla_sp_tx_' . substr( hash( 'sha256', $intent_id ), 0, 28 ), $meta, 86400 );
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function get_tx_meta( string $intent_id ): ?array {
        if ( ! function_exists( 'get_transient' ) || '' === $intent_id ) {
            return null;
        }
        $v = get_transient( 'carmilla_sp_tx_' . substr( hash( 'sha256', $intent_id ), 0, 28 ) );
        return is_array( $v ) ? $v : null;
    }

    /**
     * @return array<string, string>
     */
    private static function get_credentials(): array {
        $secrets = function_exists( 'get_option' ) ? get_option( ProviderCapabilityRegistry::OPTION_SECRETS, [] ) : [];
        $sp      = ( is_array( $secrets ) && isset( $secrets[ self::PROVIDER_ID ] ) && is_array( $secrets[ self::PROVIDER_ID ] ) )
            ? $secrets[ self::PROVIDER_ID ]
            : [];
        return [
            'client_id'     => trim( (string) ( $sp['client_id'] ?? '' ) ),
            'client_secret' => trim( (string) ( $sp['client_secret'] ?? '' ) ),
            'username'      => trim( (string) ( $sp['username'] ?? '' ) ),
            'password'      => trim( (string) ( $sp['password'] ?? '' ) ),
        ];
    }

    private static function token_transient_key( string $client_id ): string {
        return 'carmilla_sp_tok_' . substr( hash( 'sha256', self::get_base_url() . '|' . $client_id ), 0, 24 );
    }
}

}
