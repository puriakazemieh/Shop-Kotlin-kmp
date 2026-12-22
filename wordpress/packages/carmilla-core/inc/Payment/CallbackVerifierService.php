<?php
namespace Carmilla\Core\Payment;

use Carmilla\Core\Rest\RestInfrastructure;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( __NAMESPACE__ . '\CallbackVerifierService', false ) ) {

/**
 * Shared Core Callback Recorder & Server-to-Server (S2S) Verification Service.
 *
 * Security invariants (ADR-039 §3, §5.3 & P05-PAYMENT-CODE-007):
 * - Public callbacks & return URLs are strictly untrusted triggers.
 * - Verifies HMAC-SHA256 signature, nonce binding, and expiration BEFORE any DB/order work.
 * - Ignores client/callback `status=success`, `amount`, or `cart` flags; reads expected IRR amount
 *   authoritatively from MariaDB (`carmilla_payment_intents`) and WooCommerce (`WC_Order`).
 * - Records `CALLBACK_RECEIVED` and `VERIFY_FAILED` / `VERIFIED` events in `carmilla_payment_events`.
 * - Completes WooCommerce order strictly after S2S verification and exact IRR/currency match.
 *
 * Part of Task P05-PAYMENT-CODE-007.
 */
final class CallbackVerifierService {

    public const OPTION_CALLBACK_HMAC_SECRET = 'carmilla_payment_callback_hmac_secret';

    /** @var callable|null */
    private static $s2s_verifier_for_test = null;

    public static function set_s2s_verifier_for_test( ?callable $verifier ): void {
        self::$s2s_verifier_for_test = $verifier;
    }

    /**
     * Issues a server-signed callback state (nonce, exp, HMAC-SHA256) bound to provider + sessionToken.
     *
     * @return array<string, mixed>
     */
    public static function issue_callback_state( string $provider_id, string $session_token, int $ttl_seconds = 900 ): array {
        $clean_provider = strtolower( sanitize_key( $provider_id ) );
        $clean_token    = self::sanitize_token( $session_token );
        $nonce          = bin2hex( random_bytes( 16 ) );
        $exp            = time() + max( 60, $ttl_seconds );
        $payload        = self::canonical_signature_payload( $clean_provider, $clean_token, $nonce, $exp );
        $sig            = hash_hmac( 'sha256', $payload, self::get_hmac_secret() );

        if ( function_exists( 'set_transient' ) && '' !== $clean_token ) {
            set_transient(
                self::nonce_transient_key( $clean_token ),
                [
                    'nonce'      => $nonce,
                    'exp'        => $exp,
                    'providerId' => $clean_provider,
                ],
                max( 60, $ttl_seconds ) + 60
            );
        }

        $base = function_exists( 'rest_url' )
            ? rest_url( RestInfrastructure::NAMESPACE . '/api/payments/callback/' . $clean_provider )
            : home_url( '/wp-json/' . RestInfrastructure::NAMESPACE . '/api/payments/callback/' . $clean_provider );

        $callback_url = add_query_arg(
            [
                'sessionToken' => $clean_token,
                'nonce'        => $nonce,
                'exp'          => (string) $exp,
                'sig'          => $sig,
            ],
            $base
        );

        return [
            'nonce'       => $nonce,
            'exp'         => $exp,
            'sig'         => $sig,
            'callbackUrl' => $callback_url,
        ];
    }

    /**
     * Records an inbound callback trigger, validates state/nonce/expiry/HMAC, performs S2S verification,
     * and marks the WooCommerce order paid strictly on exact authoritative match.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>|\WP_Error
     */
    public static function handle_callback(
        string $provider_id,
        array $params,
        string $raw_body = '',
        ?string $webhook_hmac = null
    ) {
        $clean_provider = strtolower( sanitize_key( $provider_id ) );
        if ( '' === $clean_provider ) {
            return new \WP_Error( 'INVALID_PROVIDER', 'Payment provider is required.', [ 'status' => 400 ] );
        }

        $session_token = self::sanitize_token( (string) ( $params['sessionToken'] ?? '' ) );
        $nonce         = trim( (string) ( $params['nonce'] ?? '' ) );
        $exp_raw       = trim( (string) ( $params['exp'] ?? '' ) );
        $sig           = trim( (string) ( $params['sig'] ?? '' ) );
        $authority     = trim( sanitize_text_field( (string) ( $params['Authority'] ?? $params['authority'] ?? $params['ticket'] ?? '' ) ) );
        $cb_status     = trim( (string) ( $params['Status'] ?? $params['status'] ?? '' ) );

        if ( '' === $session_token || '' === $nonce || '' === $exp_raw || '' === $sig || ! ctype_digit( $exp_raw ) ) {
            return new \WP_Error( 'INVALID_CALLBACK_STATE', 'Signed callback state (sessionToken, nonce, exp, sig) is required.', [ 'status' => 403 ] );
        }

        $exp          = (int) $exp_raw;
        $expected_sig = hash_hmac(
            'sha256',
            self::canonical_signature_payload( $clean_provider, $session_token, $nonce, $exp ),
            self::get_hmac_secret()
        );

        if ( ! hash_equals( $expected_sig, $sig ) ) {
            return new \WP_Error( 'INVALID_CALLBACK_SIGNATURE', 'Callback HMAC verification failed.', [ 'status' => 403 ] );
        }

        if ( $exp < time() ) {
            return new \WP_Error( 'CALLBACK_STATE_EXPIRED', 'Callback state token has expired.', [ 'status' => 410 ] );
        }

        if ( function_exists( 'get_transient' ) ) {
            $bound = get_transient( self::nonce_transient_key( $session_token ) );
            if ( is_array( $bound ) ) {
                $bound_nonce    = (string) ( $bound['nonce'] ?? '' );
                $bound_provider = (string) ( $bound['providerId'] ?? '' );
                if ( ! hash_equals( $bound_nonce, $nonce ) || $bound_provider !== $clean_provider ) {
                    return new \WP_Error( 'CALLBACK_NONCE_MISMATCH', 'Callback nonce mismatch.', [ 'status' => 403 ] );
                }
            }
        }

        PaymentSchemaMigration::ensure_schema();
        $intent = self::find_intent_by_session_token( $session_token );
        if ( null === $intent ) {
            return new \WP_Error( 'SESSION_NOT_FOUND', 'Checkout session not found.', [ 'status' => 404 ] );
        }

        if ( (string) ( $intent['provider_id'] ?? '' ) !== $clean_provider ) {
            return new \WP_Error( 'PROVIDER_MISMATCH', 'Callback provider mismatch.', [ 'status' => 403 ] );
        }

        if ( HostedRedirectService::is_session_expired( $intent ) ) {
            return new \WP_Error( 'SESSION_EXPIRED', 'Payment session has expired.', [ 'status' => 410 ] );
        }

        $intent_id = (string) ( $intent['intent_id'] ?? '' );

        return PaymentLockIdempotencyService::with_intent_lock(
            $intent_id,
            static function () use ( $session_token, $clean_provider, $authority, $cb_status, $params, $raw_body, $webhook_hmac ) {
                return self::process_locked_callback(
                    $session_token,
                    $clean_provider,
                    $authority,
                    $cb_status,
                    $params,
                    $raw_body,
                    $webhook_hmac
                );
            }
        );
    }

    /**
     * Authoritative S2S recovery for a pending intent discovered paid at gateway during reconciliation.
     *
     * Never trusts gateway inquiry alone: always invokes S2S `verify_payment()` and verifies amount,
     * currency, and WC_Order total before persisting VERIFIED and running outbox grant fulfillment.
     *
     * @return array<string, mixed>|\WP_Error
     */
    public static function recover_pending_via_s2s( string $intent_id ) {
        PaymentSchemaMigration::ensure_schema();

        return PaymentLockIdempotencyService::with_intent_lock(
            $intent_id,
            static function () use ( $intent_id ) {
                global $wpdb;
                $tables = PaymentSchemaMigration::get_table_names();
                $intent = $wpdb->get_row(
                    $wpdb->prepare( 'SELECT * FROM %i WHERE intent_id = %s LIMIT 1', $tables['intents'], $intent_id ),
                    ARRAY_A
                );
                if ( ! is_array( $intent ) || empty( $intent ) ) {
                    return new \WP_Error( 'INTENT_NOT_FOUND', 'Payment intent not found.', [ 'status' => 404 ] );
                }

                $cur_status = (string) ( $intent['status'] ?? '' );
                if ( PaymentStateMachine::isVerifiedOrBeyond( $cur_status ) ) {
                    return [
                        'ok'              => true,
                        'recovered'       => false,
                        'alreadyVerified' => true,
                        'intentId'        => $intent_id,
                        'status'          => $cur_status,
                    ];
                }

                $provider_id = strtolower( sanitize_key( (string) ( $intent['provider_id'] ?? '' ) ) );
                $authority   = trim( (string) ( $intent['provider_authority'] ?? '' ) );
                $host_mode   = RestInfrastructure::get_provider_mode();
                $now         = gmdate( 'Y-m-d H:i:s' );
                $amount_irr  = (int) ( $intent['amount_irr'] ?? 0 );

                $s2s = self::verify_with_provider( $provider_id, $intent, [ 'authority' => $authority ], '', null );
                if ( is_wp_error( $s2s ) ) {
                    self::record_verify_failure( $intent_id, $cur_status, $host_mode, $amount_irr, $now );
                    return $s2s;
                }
                if ( empty( $s2s['ok'] ) ) {
                    self::record_verify_failure( $intent_id, $cur_status, $host_mode, $amount_irr, $now );
                    return new \WP_Error(
                        'S2S_VERIFY_DECLINED',
                        (string) ( $s2s['message'] ?? 'Provider S2S verification declined payment.' ),
                        [ 'status' => 422 ]
                    );
                }

                $final = self::finalize_verified_s2s( $intent, $s2s, $authority, $host_mode, $now, true );
                if ( is_wp_error( $final ) ) {
                    return $final;
                }
                $final['recovered'] = true;
                return $final;
            }
        );
    }

    /**
     * Executes callback recording & S2S verify while holding the intent lock, preventing race conditions
     * and late out-of-order regressions.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>|\WP_Error
     */
    private static function process_locked_callback(
        string $session_token,
        string $clean_provider,
        string $authority,
        string $cb_status,
        array $params,
        string $raw_body,
        ?string $webhook_hmac
    ) {
        $intent = self::find_intent_by_session_token( $session_token );
        if ( null === $intent ) {
            return new \WP_Error( 'SESSION_NOT_FOUND', 'Checkout session not found.', [ 'status' => 404 ] );
        }

        $intent_id  = (string) ( $intent['intent_id'] ?? '' );
        $order_id   = (int) ( $intent['order_id'] ?? 0 );
        $amount_irr = (int) ( $intent['amount_irr'] ?? 0 );
        $cur_status = (string) ( $intent['status'] ?? PaymentStateMachine::STATE_CREATED );
        $host_mode  = RestInfrastructure::get_provider_mode();
        $now        = gmdate( 'Y-m-d H:i:s' );

        // Record inbound callback trigger before S2S decision.
        self::record_event(
            $intent_id,
            PaymentStateMachine::EVENT_CALLBACK_RECEIVED,
            $cur_status,
            $cur_status,
            $host_mode,
            $amount_irr,
            $now
        );

        if ( PaymentStateMachine::isVerifiedOrBeyond( $cur_status ) ) {
            // Heal interrupted order completion if crashed between DB intent verify & WC_Order complete.
            if ( function_exists( 'wc_get_order' ) && $order_id > 0 ) {
                $ord = wc_get_order( $order_id );
                if ( $ord instanceof \WC_Order && ! $ord->is_paid() ) {
                    $ord->payment_complete( (string) ( $intent['provider_ref'] ?? '' ) );
                }
            }
            self::record_event(
                $intent_id,
                PaymentStateMachine::EVENT_DUPLICATE_SUPPRESSED,
                $cur_status,
                $cur_status,
                $host_mode,
                $amount_irr,
                $now
            );
            return [
                'ok'           => true,
                'verified'     => true,
                'duplicate'    => true,
                'intentId'     => $intent_id,
                'sessionToken' => $session_token,
                'orderId'      => $order_id,
                'providerId'   => $clean_provider,
                'providerRef'  => (string) ( $intent['provider_ref'] ?? '' ),
                'status'       => $cur_status,
                'redirectUrl'  => HostedRedirectService::build_opaque_result_url( $session_token ),
            ];
        }

        $saved_authority = trim( (string) ( $intent['provider_authority'] ?? '' ) );
        if ( '' !== $saved_authority && ( ! in_array( $clean_provider, [ 'digipay', 'snapppay', 'direct_psp' ], true ) || '' !== $authority ) && ! hash_equals( $saved_authority, $authority ) ) {
            self::record_verify_failure( $intent_id, $cur_status, $host_mode, $amount_irr, $now );
            return new \WP_Error( 'AUTHORITY_MISMATCH', 'Gateway authority mismatch.', [ 'status' => 403 ] );
        }

        // Gateway cancellation / failure trigger cannot transition to VERIFIED.
        $upper_cb = strtoupper( $cb_status );
        $is_sep_failure = ( DirectPspProvider::PROVIDER_ID === $clean_provider && class_exists( DirectPspProvider::class ) && DirectPspProvider::is_callback_failure( $params ) );
        if ( $is_sep_failure || in_array( $upper_cb, [ 'NOK', 'FAILED', 'CANCELLED', 'CANCELED' ], true ) ) {
            self::fail_intent_if_allowed( $intent_id, $cur_status, $host_mode, $amount_irr, $now );
            return new \WP_Error( 'CALLBACK_REPORTED_FAILURE', 'Gateway reported non-OK callback status.', [ 'status' => 422 ] );
        }

        // Server-to-server verification (ignores any client URL amount/status flags).
        $s2s = self::verify_with_provider( $clean_provider, $intent, $params, $raw_body, $webhook_hmac );
        if ( is_wp_error( $s2s ) ) {
            self::record_verify_failure( $intent_id, $cur_status, $host_mode, $amount_irr, $now );
            return $s2s;
        }

        if ( empty( $s2s['ok'] ) ) {
            self::record_verify_failure( $intent_id, $cur_status, $host_mode, $amount_irr, $now );
            return new \WP_Error(
                'S2S_VERIFY_DECLINED',
                (string) ( $s2s['message'] ?? 'Provider S2S verification declined payment.' ),
                [ 'status' => 422 ]
            );
        }

        $final = self::finalize_verified_s2s( $intent, $s2s, $authority, $host_mode, $now, false );
        if ( is_wp_error( $final ) ) {
            return $final;
        }
        return $final;
    }

    /**
     * Validates S2S amount/currency + WC_Order match, persists VERIFIED state & event,
     * completes WC_Order, and executes durable outbox fulfillment.
     *
     * @param array<string, mixed> $intent
     * @param array<string, mixed> $s2s
     * @return array<string, mixed>|\WP_Error
     */
    private static function finalize_verified_s2s(
        array $intent,
        array $s2s,
        string $authority,
        string $host_mode,
        string $now,
        bool $is_recovery
    ) {
        $intent_id       = (string) ( $intent['intent_id'] ?? '' );
        $session_token   = (string) ( $intent['session_token'] ?? '' );
        $clean_provider  = strtolower( sanitize_key( (string) ( $intent['provider_id'] ?? '' ) ) );
        $order_id        = (int) ( $intent['order_id'] ?? 0 );
        $amount_irr      = (int) ( $intent['amount_irr'] ?? 0 );
        $cur_status      = (string) ( $intent['status'] ?? PaymentStateMachine::STATE_CREATED );
        $saved_authority = trim( (string) ( $intent['provider_authority'] ?? '' ) );

        $provider_ref      = trim( (string) ( $s2s['providerRef'] ?? '' ) );
        $verified_amount   = isset( $s2s['verifiedAmountIrr'] ) ? (int) $s2s['verifiedAmountIrr'] : -1;
        $verified_currency = strtoupper( (string) ( $s2s['currency'] ?? '' ) );

        if ( '' === $provider_ref ) {
            self::record_verify_failure( $intent_id, $cur_status, $host_mode, $amount_irr, $now );
            return new \WP_Error( 'MISSING_PROVIDER_REF', 'Provider S2S verification omitted providerRef.', [ 'status' => 422 ] );
        }

        if ( $verified_amount !== $amount_irr || Money::CURRENCY_IRR !== $verified_currency ) {
            self::record_verify_failure( $intent_id, $cur_status, $host_mode, $amount_irr, $now );
            return new \WP_Error(
                'AMOUNT_MISMATCH',
                'S2S verified amount or currency does not match server intent.',
                [ 'status' => 422, 'expectedIrr' => $amount_irr, 'actualIrr' => $verified_amount ]
            );
        }

        $order = function_exists( 'wc_get_order' ) ? wc_get_order( $order_id ) : null;
        if ( ! ( $order instanceof \WC_Order ) ) {
            self::record_verify_failure( $intent_id, $cur_status, $host_mode, $amount_irr, $now );
            return new \WP_Error( 'ORDER_NOT_FOUND', 'Associated WooCommerce order not found.', [ 'status' => 404 ] );
        }

        if ( ! self::order_matches_intent_irr( $order, $amount_irr ) ) {
            if ( 'direct_psp' === $clean_provider && class_exists( DirectPspProvider::class ) ) {
                DirectPspProvider::reverse_payment( $provider_ref, 'post_verify_order_amount_mismatch' );
            }
            self::record_verify_failure( $intent_id, $cur_status, $host_mode, $amount_irr, $now );
            return new \WP_Error( 'ORDER_AMOUNT_MISMATCH', 'Order total changed after intent creation.', [ 'status' => 409 ] );
        }

        PaymentStateMachine::assertTransition( $cur_status, PaymentStateMachine::STATE_VERIFIED );

        global $wpdb;
        $tables  = PaymentSchemaMigration::get_table_names();
        $updates = [
            'status'            => PaymentStateMachine::STATE_VERIFIED,
            'provider_ref'      => $provider_ref,
            'financial_effects' => (int) ( $intent['financial_effects'] ?? 0 ) + 1,
            'updated_at'        => $now,
        ];
        $formats = [ '%s', '%s', '%d', '%s' ];
        if ( '' === $saved_authority && '' !== $authority ) {
            $updates['provider_authority'] = $authority;
            $formats[]                     = '%s';
        }

        $updated = $wpdb->update(
            $tables['intents'],
            $updates,
            [ 'intent_id' => $intent_id ],
            $formats,
            [ '%s' ]
        );

        if ( false === $updated ) {
            if ( 'direct_psp' === $clean_provider && class_exists( DirectPspProvider::class ) ) {
                DirectPspProvider::reverse_payment( $provider_ref, 'post_verify_persist_or_duplicate_ref_conflict' );
            }
            self::record_verify_failure( $intent_id, $cur_status, $host_mode, $amount_irr, $now );
            return new \WP_Error( 'VERIFICATION_PERSIST_FAILED', 'Failed to persist verified payment intent (possible duplicate providerRef).', [ 'status' => 409 ] );
        }

        self::record_event(
            $intent_id,
            PaymentStateMachine::EVENT_VERIFIED,
            $cur_status,
            PaymentStateMachine::STATE_VERIFIED,
            $host_mode,
            $amount_irr,
            $now
        );

        if ( ! $order->is_paid() ) {
            $order->payment_complete( $provider_ref );
            $note_tpl = $is_recovery
                ? 'پرداخت (%s) با بازیابی و تایید سروری S2S تکمیل شد. کد پیگیری: %s'
                : 'پرداخت (%s) با تایید سروری S2S تکمیل شد. کد پیگیری: %s';
            $order->add_order_note( sprintf( $note_tpl, $clean_provider, $provider_ref ) );
        }

        if ( class_exists( OutboxFulfillmentService::class ) ) {
            OutboxFulfillmentService::enqueue_grant_for_intent( $intent_id, $order );
            if ( ! $is_recovery ) {
                OutboxFulfillmentService::trigger_fault( 'after_verify_before_grant' );
            }
            OutboxFulfillmentService::process_intent_outbox( $intent_id, true );
        }

        $refreshed = self::find_intent_by_session_token( $session_token );
        $final_status = is_array( $refreshed ) && ! empty( $refreshed['status'] )
            ? (string) $refreshed['status']
            : PaymentStateMachine::STATE_VERIFIED;

        return [
            'ok'           => true,
            'verified'     => true,
            'duplicate'    => false,
            'intentId'     => $intent_id,
            'sessionToken' => $session_token,
            'orderId'      => $order_id,
            'providerId'   => $clean_provider,
            'providerRef'  => $provider_ref,
            'status'       => $final_status,
            'redirectUrl'  => '' !== $session_token ? HostedRedirectService::build_opaque_result_url( $session_token ) : '',
        ];
    }

    /**
     * Executes server-to-server verification call against provider endpoint (or test double).
     *
     * @param array<string, mixed> $intent
     * @param array<string, mixed> $params
     * @return array<string, mixed>|\WP_Error
     */
    private static function verify_with_provider(
        string $provider_id,
        array $intent,
        array $params,
        string $raw_body,
        ?string $webhook_hmac
    ) {
        if ( null !== self::$s2s_verifier_for_test ) {
            $res = call_user_func( self::$s2s_verifier_for_test, $provider_id, $intent, $params, $raw_body, $webhook_hmac );
            return is_array( $res ) ? $res : [ 'ok' => false, 'message' => 'Invalid S2S test verifier response.' ];
        }

        if ( 'zarinpal' === $provider_id ) {
            $authority = trim( (string) ( $intent['provider_authority'] ?? $params['Authority'] ?? $params['authority'] ?? '' ) );
            return ZarinPalProvider::verify_payment( $intent, $authority );
        }

        if ( 'digipay' === $provider_id && class_exists( DigiPayProvider::class ) ) {
            return DigiPayProvider::verify_payment( $intent, $params );
        }

        if ( 'snapppay' === $provider_id && class_exists( SnappPayProvider::class ) ) {
            return SnappPayProvider::verify_payment( $intent, $params );
        }

        if ( 'direct_psp' === $provider_id && class_exists( DirectPspProvider::class ) ) {
            return DirectPspProvider::verify_payment( $intent, $params );
        }

        return new \WP_Error( 'UNSUPPORTED_CALLBACK_PROVIDER', "No S2S verifier configured for '{$provider_id}'.", [ 'status' => 422 ] );
    }

    private static function order_matches_intent_irr( \WC_Order $order, int $expected_irr ): bool {
        $currency  = strtoupper( (string) $order->get_currency() );
        $raw_total = trim( (string) $order->get_total() );
        $units     = preg_match( '/^\d+$/', $raw_total ) ? (int) $raw_total : (int) round( (float) $raw_total );
        if ( $units <= 0 ) {
            return false;
        }
        $money = ( Money::CURRENCY_IRT === $currency ) ? Money::fromToman( $units ) : Money::fromRial( $units );
        return $money->toRial() === $expected_irr;
    }

    private static function fail_intent_if_allowed( string $intent_id, string $cur_status, string $host_mode, int $amount_irr, string $now ): void {
        if ( PaymentStateMachine::canTransition( $cur_status, PaymentStateMachine::STATE_FAILED ) ) {
            global $wpdb;
            $tables = PaymentSchemaMigration::get_table_names();
            $wpdb->update(
                $tables['intents'],
                [ 'status' => PaymentStateMachine::STATE_FAILED, 'updated_at' => $now ],
                [ 'intent_id' => $intent_id ],
                [ '%s', '%s' ],
                [ '%s' ]
            );
            self::record_event( $intent_id, PaymentStateMachine::EVENT_VERIFY_FAILED, $cur_status, PaymentStateMachine::STATE_FAILED, $host_mode, $amount_irr, $now );
        } else {
            self::record_verify_failure( $intent_id, $cur_status, $host_mode, $amount_irr, $now );
        }
    }

    private static function record_verify_failure( string $intent_id, string $cur_status, string $host_mode, int $amount_irr, string $now ): void {
        self::record_event( $intent_id, PaymentStateMachine::EVENT_VERIFY_FAILED, $cur_status, $cur_status, $host_mode, $amount_irr, $now );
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

    /**
     * @return array<string, mixed>|null
     */
    private static function find_intent_by_session_token( string $session_token ): ?array {
        global $wpdb;
        if ( ! is_object( $wpdb ) ) {
            return null;
        }
        $tables = PaymentSchemaMigration::get_table_names();
        $row    = $wpdb->get_row(
            $wpdb->prepare( 'SELECT * FROM %i WHERE session_token = %s LIMIT 1', $tables['intents'], $session_token ),
            ARRAY_A
        );
        return is_array( $row ) && ! empty( $row ) ? $row : null;
    }

    private static function canonical_signature_payload( string $provider_id, string $session_token, string $nonce, int $exp ): string {
        return $provider_id . '|' . $session_token . '|' . $nonce . '|' . $exp;
    }

    private static function nonce_transient_key( string $session_token ): string {
        return 'carmilla_cb_nonce_' . substr( hash( 'sha256', $session_token ), 0, 32 );
    }

    private static function get_hmac_secret(): string {
        $secret = function_exists( 'get_option' ) ? trim( (string) get_option( self::OPTION_CALLBACK_HMAC_SECRET, '' ) ) : '';
        if ( '' !== $secret ) {
            return $secret;
        }
        $generated = bin2hex( random_bytes( 32 ) );
        if ( function_exists( 'update_option' ) ) {
            update_option( self::OPTION_CALLBACK_HMAC_SECRET, $generated, false );
        }
        return $generated;
    }

    private static function sanitize_token( string $raw ): string {
        $clean = preg_replace( '/[^a-zA-Z0-9_-]/', '', trim( $raw ) );
        return is_string( $clean ) ? $clean : '';
    }
}

}
