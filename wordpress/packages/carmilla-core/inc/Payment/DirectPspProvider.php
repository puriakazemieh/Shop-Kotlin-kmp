<?php
namespace Carmilla\Core\Payment;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( __NAMESPACE__ . '\DirectPspProvider', false ) ) {

/**
 * First Direct PSP Adapter: SEP — Saman Electronic Payment (`sep.shaparak.ir` REST JSON IPG).
 *
 * Selected by `ADR-040` (`P05-PAYMENT-ADR-018`) to preserve shared-host WordPress portability
 * without requiring PHP `ext-soap`. Implements full lifecycle in canonical integer IRR minor units:
 * - Token request (`POST /onlinepg/onlinepg`, `action="token"`, integer IRR `Amount`, `ResNum`)
 * - Hosted redirect (`https://sep.shaparak.ir/OnlinePG/SendToken?token=...` & POST form descriptor)
 * - Untrusted callback validation (`State`, `Status`, `ResNum === intent_id`, `RefNum`)
 * - Mandatory S2S verification (`POST /verifyTxnRandomSessionkey/ipg/VerifyTransaction`) checking
 *   `ResultCode === 0`, `Success === true`, and `OrginalAmount|OriginalAmount === intent.amount_irr`
 * - Automatic pre-settlement S2S reversal (`POST /verifyTxnRandomSessionkey/ipg/ReverseTransaction`)
 *   on amount mismatch / duplicate / fatal fulfillment failures or eligible refund windows
 * - Server-only `carmilla_payment_secrets['direct_psp']` (`terminal_id` + optional `merchant_key`)
 *
 * Strictly stays DISABLED until customer terminal provisioning & `P05-PAYMENT-GATE-027`.
 * Part of Task P05-PAYMENT-CODE-019 (ADR-040).
 */
final class DirectPspProvider {

    public const PROVIDER_ID      = 'direct_psp';
    public const DEFAULT_BASE_URL = 'https://sep.shaparak.ir';
    public const HTTP_TIMEOUT     = 20;

    public static function get_base_url(): string {
        if ( defined( 'CARMILLA_SEP_BASE_URL' ) ) {
            $cand = rtrim( trim( (string) CARMILLA_SEP_BASE_URL ), '/' );
            if ( self::is_allowed_sep_url( $cand ) ) {
                return $cand;
            }
        }
        $gates = function_exists( 'get_option' ) ? get_option( ProviderCapabilityRegistry::OPTION_PROVIDER_GATES, [] ) : [];
        if ( is_array( $gates ) && ! empty( $gates[ self::PROVIDER_ID ]['baseUrl'] ) ) {
            $cand = rtrim( trim( (string) $gates[ self::PROVIDER_ID ]['baseUrl'] ), '/' );
            if ( self::is_allowed_sep_url( $cand ) ) {
                return $cand;
            }
        }
        return self::DEFAULT_BASE_URL;
    }

    public static function build_send_token_url( string $sep_token ): string {
        $clean = trim( $sep_token );
        if ( '' === $clean ) {
            return '';
        }
        return add_query_arg(
            [ 'token' => $clean ],
            self::get_base_url() . '/OnlinePG/SendToken'
        );
    }

    /**
     * Returns a hosted HTML POST form descriptor for `OnlinePG/OnlinePG` when a browser form submit is needed.
     *
     * @return array<string, mixed>
     */
    public static function build_post_form_descriptor( string $sep_token ): array {
        return [
            'action' => self::get_base_url() . '/OnlinePG/OnlinePG',
            'method' => 'POST',
            'fields' => [
                'Token'     => trim( $sep_token ),
                'GetMethod' => 'true',
            ],
        ];
    }

    /**
     * Requests a SEP IPG payment token (`POST /onlinepg/onlinepg`).
     *
     * @param array<string, mixed> $intent
     * @return array<string, mixed>|\WP_Error
     */
    public static function request_token( array $intent, string $redirect_url, string $cell_number = '' ) {
        $creds       = self::get_credentials();
        $terminal_id = $creds['terminal_id'];
        if ( '' === $terminal_id ) {
            return new \WP_Error( 'PROVIDER_NOT_CONFIGURED', 'Missing server Direct PSP (SEP) terminal_id.', [ 'status' => 503 ] );
        }

        $intent_id  = trim( (string) ( $intent['intent_id'] ?? '' ) );
        $amount_irr = (int) ( $intent['amount_irr'] ?? 0 );
        if ( '' === $intent_id || $amount_irr <= 0 ) {
            return new \WP_Error( 'INVALID_INTENT', 'Valid intent and positive IRR amount are required for SEP token.', [ 'status' => 400 ] );
        }

        $clean_redirect = trim( $redirect_url );
        if ( '' === $clean_redirect ) {
            return new \WP_Error( 'INVALID_CALLBACK_URL', 'Callback RedirectUrl is required for SEP token.', [ 'status' => 400 ] );
        }

        $money   = Money::fromRial( $amount_irr );
        $payload = [
            'action'      => 'token',
            'TerminalId'  => $terminal_id,
            'Amount'      => $money->toRial(),
            'ResNum'      => $intent_id,
            'RedirectUrl' => $clean_redirect,
        ];

        $digits = preg_replace( '/\D+/', '', $cell_number );
        if ( is_string( $digits ) && strlen( $digits ) >= 10 && strlen( $digits ) <= 13 ) {
            $payload['CellNumber'] = $digits;
        }

        $resp = self::post_json( self::get_base_url() . '/onlinepg/onlinepg', $payload );
        if ( is_wp_error( $resp ) ) {
            return $resp;
        }

        $http_code = (int) ( $resp['httpCode'] ?? 0 );
        $body      = (array) ( $resp['body'] ?? [] );
        $status    = isset( $body['status'] ) ? (int) $body['status'] : 0;
        $sep_token = trim( (string) ( $body['token'] ?? '' ) );

        if ( 200 !== $http_code || 1 !== $status || '' === $sep_token ) {
            $err_code = (string) ( $body['errorCode'] ?? $status );
            $err_desc = trim( (string) ( $body['errorDesc'] ?? 'SEP token request failed.' ) );
            return new \WP_Error(
                'SEP_TOKEN_FAILED',
                $err_desc,
                [ 'status' => 502, 'httpCode' => $http_code, 'providerCode' => $err_code ]
            );
        }

        $checkout_url = self::build_send_token_url( $sep_token );
        if ( ! self::is_allowed_sep_url( $checkout_url ) ) {
            return new \WP_Error( 'UNSAFE_CHECKOUT_URL', 'SEP generated checkout URL failed safety check.', [ 'status' => 502 ] );
        }

        self::save_tx_meta( $intent_id, [
            'sepToken'     => $sep_token,
            'resNum'       => $intent_id,
            'checkoutUrl'  => $checkout_url,
            'amountIrr'    => $money->toRial(),
            'reversed'     => false,
        ] );

        return [
            'ok'             => true,
            'providerId'     => self::PROVIDER_ID,
            'token'          => $sep_token,
            'resNum'         => $intent_id,
            'checkoutUrl'    => $checkout_url,
            'formDescriptor' => self::build_post_form_descriptor( $sep_token ),
            'amountIrr'      => $money->toRial(),
            'currency'       => Money::CURRENCY_IRR,
        ];
    }

    public static function get_saved_checkout_url( string $intent_id ): string {
        $meta = self::get_tx_meta( $intent_id );
        if ( is_array( $meta ) && ! empty( $meta['checkoutUrl'] ) ) {
            return trim( (string) $meta['checkoutUrl'] );
        }
        return '';
    }

    /**
     * Checks whether SEP callback parameters represent an explicit failure/cancellation trigger.
     *
     * @param array<string, mixed> $params
     */
    public static function is_callback_failure( array $params ): bool {
        $state = strtoupper( trim( (string) ( $params['State'] ?? $params['state'] ?? '' ) ) );
        if ( '' !== $state && 'OK' !== $state ) {
            return true;
        }
        $status_raw = trim( (string) ( $params['Status'] ?? $params['status'] ?? '' ) );
        if ( '' !== $status_raw ) {
            if ( ctype_digit( $status_raw ) ) {
                return '2' !== $status_raw;
            }
            if ( in_array( strtoupper( $status_raw ), [ 'NOK', 'FAILED', 'CANCELLED', 'CANCELED', 'CANCELEDBYUSER' ], true ) ) {
                return true;
            }
        }
        return false;
    }

    /**
     * Executes authoritative S2S SEP `VerifyTransaction`, asserting exact IRR amount and terminal match.
     * Automatically triggers fail-safe S2S `ReverseTransaction` if SEP reports a mismatched amount.
     *
     * @param array<string, mixed> $intent
     * @param array<string, mixed> $params
     * @return array<string, mixed>|\WP_Error
     */
    public static function verify_payment( array $intent, array $params = [] ) {
        $creds       = self::get_credentials();
        $terminal_id = $creds['terminal_id'];
        if ( '' === $terminal_id ) {
            return new \WP_Error( 'PROVIDER_NOT_CONFIGURED', 'Missing server Direct PSP (SEP) terminal_id.', [ 'status' => 503 ] );
        }

        if ( self::is_callback_failure( $params ) ) {
            return new \WP_Error( 'SEP_CALLBACK_FAILED', 'SEP callback reported non-OK state or status.', [ 'status' => 422 ] );
        }

        $intent_id    = trim( (string) ( $intent['intent_id'] ?? '' ) );
        $expected_irr = (int) ( $intent['amount_irr'] ?? 0 );
        if ( '' === $intent_id || $expected_irr <= 0 ) {
            return new \WP_Error( 'INVALID_INTENT', 'Valid intent and positive IRR amount are required.', [ 'status' => 422 ] );
        }

        $cb_res_num = trim( sanitize_text_field( (string) ( $params['ResNum'] ?? $params['resNum'] ?? $params['res_num'] ?? '' ) ) );
        if ( '' !== $cb_res_num && ! hash_equals( $intent_id, $cb_res_num ) ) {
            return new \WP_Error( 'RESNUM_MISMATCH', 'SEP callback ResNum mismatch.', [ 'status' => 422 ] );
        }

        $ref_num = trim( sanitize_text_field( (string) ( $params['RefNum'] ?? $params['refNum'] ?? $params['ref_num'] ?? '' ) ) );
        if ( '' === $ref_num ) {
            return new \WP_Error( 'MISSING_REFNUM', 'SEP RefNum is required for VerifyTransaction.', [ 'status' => 422 ] );
        }

        $term_payload = ctype_digit( $terminal_id ) ? (int) $terminal_id : $terminal_id;
        $resp         = self::post_json(
            self::get_base_url() . '/verifyTxnRandomSessionkey/ipg/VerifyTransaction',
            [
                'RefNum'         => $ref_num,
                'TerminalNumber' => $term_payload,
            ]
        );

        if ( is_wp_error( $resp ) ) {
            return $resp;
        }

        $http_code   = (int) ( $resp['httpCode'] ?? 0 );
        $body        = (array) ( $resp['body'] ?? [] );
        $result_code = isset( $body['ResultCode'] ) ? (int) $body['ResultCode'] : -999;
        $success     = ! empty( $body['Success'] );
        $detail      = isset( $body['TransactionDetail'] ) && is_array( $body['TransactionDetail'] )
            ? $body['TransactionDetail']
            : [];

        if ( 200 !== $http_code || ! $success || 0 !== $result_code ) {
            return [
                'ok'           => false,
                'providerId'   => self::PROVIDER_ID,
                'providerCode' => $result_code,
                'message'      => (string) ( $body['ResultDescription'] ?? 'SEP VerifyTransaction declined.' ),
            ];
        }

        $resp_term = trim( (string) ( $detail['TerminalNumber'] ?? '' ) );
        if ( '' !== $resp_term && (string) $term_payload !== $resp_term && $terminal_id !== $resp_term ) {
            return new \WP_Error( 'TERMINAL_MISMATCH', 'SEP VerifyTransaction terminal mismatch.', [ 'status' => 422 ] );
        }

        $resp_ref = trim( (string) ( $detail['RefNum'] ?? $ref_num ) );
        if ( '' === $resp_ref ) {
            $resp_ref = $ref_num;
        }

        // SEP API historically spells field `OrginalAmount` (and newer docs also show `OriginalAmount`).
        $original_irr = isset( $detail['OriginalAmount'] )
            ? (int) $detail['OriginalAmount']
            : ( isset( $detail['OrginalAmount'] ) ? (int) $detail['OrginalAmount'] : -1 );

        if ( $original_irr !== $expected_irr ) {
            $rev = self::reverse_payment( $resp_ref, 'sep_verify_amount_mismatch' );
            return new \WP_Error(
                'AMOUNT_MISMATCH',
                'SEP verified OriginalAmount does not match stored intent IRR amount.',
                [
                    'status'        => 422,
                    'expectedIrr'   => $expected_irr,
                    'actualIrr'     => $original_irr,
                    'autoReversed'  => ! is_wp_error( $rev ) && ! empty( $rev['ok'] ),
                ]
            );
        }

        $meta = self::get_tx_meta( $intent_id );
        if ( is_array( $meta ) ) {
            $meta['refNum']    = $resp_ref;
            $meta['rrn']       = (string) ( $detail['RRN'] ?? '' );
            $meta['traceNo']   = (string) ( $detail['StraceNo'] ?? $detail['TraceNo'] ?? '' );
            $meta['maskedPan'] = (string) ( $detail['MaskedPan'] ?? '' );
            self::save_tx_meta( $intent_id, $meta );
        }

        return [
            'ok'                => true,
            'providerId'        => self::PROVIDER_ID,
            'providerRef'       => $resp_ref,
            'verifiedAmountIrr' => Money::fromRial( $original_irr )->toRial(),
            'currency'          => Money::CURRENCY_IRR,
            'resultCode'        => $result_code,
            'rrn'               => (string) ( $detail['RRN'] ?? '' ),
            'traceNo'           => (string) ( $detail['StraceNo'] ?? $detail['TraceNo'] ?? '' ),
            'maskedPan'         => (string) ( $detail['MaskedPan'] ?? '' ),
        ];
    }

    /**
     * Executes S2S SEP `ReverseTransaction` (`POST /verifyTxnRandomSessionkey/ipg/ReverseTransaction`).
     *
     * @param string|array<string, mixed> $ref_num_or_intent
     * @return array<string, mixed>|\WP_Error
     */
    public static function reverse_payment( $ref_num_or_intent, string $reason = '' ) {
        $creds       = self::get_credentials();
        $terminal_id = $creds['terminal_id'];
        if ( '' === $terminal_id ) {
            return new \WP_Error( 'PROVIDER_NOT_CONFIGURED', 'Missing server Direct PSP (SEP) terminal_id.', [ 'status' => 503 ] );
        }

        $intent_id = '';
        if ( is_array( $ref_num_or_intent ) ) {
            $intent_id = trim( (string) ( $ref_num_or_intent['intent_id'] ?? '' ) );
            $ref_num   = trim( (string) ( $ref_num_or_intent['provider_ref'] ?? '' ) );
            if ( '' === $ref_num && '' !== $intent_id ) {
                $meta    = self::get_tx_meta( $intent_id );
                $ref_num = is_array( $meta ) ? trim( (string) ( $meta['refNum'] ?? '' ) ) : '';
            }
        } else {
            $ref_num = trim( (string) $ref_num_or_intent );
        }

        if ( '' === $ref_num ) {
            return new \WP_Error( 'MISSING_REFNUM', 'RefNum is required for SEP ReverseTransaction.', [ 'status' => 422 ] );
        }

        $term_payload = ctype_digit( $terminal_id ) ? (int) $terminal_id : $terminal_id;
        $resp         = self::post_json(
            self::get_base_url() . '/verifyTxnRandomSessionkey/ipg/ReverseTransaction',
            [
                'RefNum'         => $ref_num,
                'TerminalNumber' => $term_payload,
            ]
        );

        if ( is_wp_error( $resp ) ) {
            return $resp;
        }

        $http_code   = (int) ( $resp['httpCode'] ?? 0 );
        $body        = (array) ( $resp['body'] ?? [] );
        $result_code = isset( $body['ResultCode'] ) ? (int) $body['ResultCode'] : -999;
        $success     = ! empty( $body['Success'] );

        if ( 200 !== $http_code || ( ! $success && 0 !== $result_code ) ) {
            return new \WP_Error(
                'SEP_REVERSE_FAILED',
                (string) ( $body['ResultDescription'] ?? 'SEP ReverseTransaction failed.' ),
                [ 'status' => 502, 'httpCode' => $http_code, 'sepCode' => $result_code ]
            );
        }

        if ( '' !== $intent_id ) {
            $meta = self::get_tx_meta( $intent_id );
            if ( is_array( $meta ) ) {
                $meta['reversed'] = true;
                self::save_tx_meta( $intent_id, $meta );
            }
        }

        return [
            'ok'         => true,
            'providerId' => self::PROVIDER_ID,
            'refNum'     => $ref_num,
            'resultCode' => $result_code,
            'reason'     => substr( sanitize_text_field( $reason ), 0, 120 ),
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array{httpCode:int, body:array<string, mixed>}|\WP_Error
     */
    private static function post_json( string $endpoint, array $payload, int $timeout = self::HTTP_TIMEOUT ) {
        if ( ! function_exists( 'wp_remote_post' ) ) {
            return new \WP_Error( 'HTTP_UNAVAILABLE', 'WordPress HTTP API is unavailable.', [ 'status' => 500 ] );
        }

        $response = wp_remote_post(
            $endpoint,
            [
                'timeout' => $timeout,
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

    private static function is_allowed_sep_url( string $url ): bool {
        $parts = wp_parse_url( $url );
        if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
            return false;
        }
        if ( 'https' !== strtolower( (string) $parts['scheme'] ) ) {
            return false;
        }
        $host = strtolower( (string) $parts['host'] );
        return 'sep.shaparak.ir' === $host || '.shaparak.ir' === substr( $host, -12 );
    }

    /**
     * @param array<string, mixed> $meta
     */
    private static function save_tx_meta( string $intent_id, array $meta ): void {
        if ( function_exists( 'set_transient' ) && '' !== $intent_id ) {
            set_transient( 'carmilla_sep_tx_' . substr( hash( 'sha256', $intent_id ), 0, 28 ), $meta, 86400 );
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function get_tx_meta( string $intent_id ): ?array {
        if ( ! function_exists( 'get_transient' ) || '' === $intent_id ) {
            return null;
        }
        $v = get_transient( 'carmilla_sep_tx_' . substr( hash( 'sha256', $intent_id ), 0, 28 ) );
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
            'terminal_id'  => trim( (string) ( $dp['terminal_id'] ?? '' ) ),
            'merchant_key' => trim( (string) ( $dp['merchant_key'] ?? '' ) ),
        ];
    }
}

}
