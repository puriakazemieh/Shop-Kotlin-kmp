<?php
namespace Carmilla\Core\Payment;

use Carmilla\Core\Rest\RestInfrastructure;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( __NAMESPACE__ . '\HostedRedirectService', false ) ) {

/**
 * Shared Core Hosted Checkout Redirect & Opaque HTTPS Result Session Service.
 *
 * Ensures client apps open a hosted HTTPS/system-browser checkout URL instead of
 * embedded WebView card capture, never receive merchant secrets, and only ever receive
 * a short-lived opaque `sessionToken` on return (ignoring any forged status/amount/cart params).
 *
 * Part of Task P05-PAYMENT-CODE-006 (ADR-039 §3 & §5.2).
 */
final class HostedRedirectService {

    public const SESSION_TTL_SECONDS = 900; // 15 minutes short-lived opaque session TTL.

    public static function is_paid_status( string $status ): bool {
        return in_array(
            $status,
            [
                PaymentStateMachine::STATE_VERIFIED,
                PaymentStateMachine::STATE_DELIVERED,
                PaymentStateMachine::STATE_SETTLED,
            ],
            true
        );
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function get_expires_at( array $row ): string {
        $created = trim( (string) ( $row['created_at'] ?? '' ) );
        $ts      = '' !== $created ? strtotime( $created . ' UTC' ) : false;
        if ( false === $ts ) {
            $ts = time();
        }
        return gmdate( 'Y-m-d H:i:s', $ts + self::SESSION_TTL_SECONDS );
    }

    /**
     * Pre-verify opaque checkout/result tokens expire after SESSION_TTL_SECONDS.
     *
     * @param array<string, mixed> $row
     */
    public static function is_session_expired( array $row, ?int $now_ts = null ): bool {
        $status = (string) ( $row['status'] ?? PaymentStateMachine::STATE_CREATED );
        if ( self::is_paid_status( $status ) ) {
            return false;
        }
        $created = trim( (string) ( $row['created_at'] ?? '' ) );
        $ts      = '' !== $created ? strtotime( $created . ' UTC' ) : false;
        if ( false === $ts ) {
            return true;
        }
        $now = $now_ts ?? time();
        return ( $ts + self::SESSION_TTL_SECONDS ) < $now;
    }

    /**
     * Builds an opaque result URL containing ONLY `sessionToken` (zero status, amount, cart, or secret).
     */
    public static function build_opaque_result_url( string $session_token, string $return_mode = 'https' ): string {
        $clean_token = self::sanitize_token( $session_token );
        if ( '' === $clean_token ) {
            return '';
        }

        if ( 'app_link' === $return_mode && function_exists( 'get_option' ) ) {
            $base = trim( (string) get_option( 'cb_app_return_url', 'carmilla://payment/result' ) );
            $base_clean = strtok( $base, '?' );
            if ( is_string( $base_clean ) && '' !== $base_clean && self::is_allowed_return_scheme( $base_clean ) ) {
                return add_query_arg( [ 'sessionToken' => $clean_token ], $base_clean );
            }
        }

        $https_base = function_exists( 'rest_url' )
            ? rest_url( RestInfrastructure::NAMESPACE . '/api/payments/result' )
            : home_url( '/wp-json/' . RestInfrastructure::NAMESPACE . '/api/payments/result' );

        return add_query_arg( [ 'sessionToken' => $clean_token ], $https_base );
    }

    /**
     * Issues a hosted external redirect descriptor for an owned, unexpired checkout session.
     * Transitions intent status CREATED -> PENDING_REDIRECT and logs EVENT_REDIRECT_ISSUED.
     *
     * @return array<string, mixed>|\WP_Error
     */
    public static function issue_hosted_redirect( int $user_id, string $session_token, string $return_mode = 'https', bool $initiate_provider = false ) {
        if ( $user_id <= 0 ) {
            return new \WP_Error( 'UNAUTHORIZED', 'Authentication required.', [ 'status' => 401 ] );
        }

        $clean_token = self::sanitize_token( $session_token );
        if ( '' === $clean_token ) {
            return new \WP_Error( 'INVALID_SESSION_TOKEN', 'Invalid checkout session token.', [ 'status' => 400 ] );
        }

        PaymentSchemaMigration::ensure_schema();
        $row = self::find_by_session_token( $clean_token );
        if ( null === $row ) {
            return new \WP_Error( 'SESSION_NOT_FOUND', 'Checkout session not found.', [ 'status' => 404 ] );
        }

        if ( (int) ( $row['user_id'] ?? 0 ) !== $user_id ) {
            return new \WP_Error( 'FORBIDDEN', 'You do not have permission to access this checkout session.', [ 'status' => 403 ] );
        }

        if ( self::is_session_expired( $row ) ) {
            return new \WP_Error( 'SESSION_EXPIRED', 'Checkout session has expired.', [ 'status' => 410 ] );
        }

        $provider_id = (string) ( $row['provider_id'] ?? '' );
        if ( ! ProviderCapabilityRegistry::is_method_available( $provider_id ) ) {
            return new \WP_Error( 'PROVIDER_UNAVAILABLE', 'Selected payment provider is unavailable.', [ 'status' => 403 ] );
        }

        $status = (string) ( $row['status'] ?? PaymentStateMachine::STATE_CREATED );
        if ( PaymentStateMachine::STATE_CREATED === $status ) {
            PaymentStateMachine::assertTransition( $status, PaymentStateMachine::STATE_PENDING_REDIRECT );
            $now = gmdate( 'Y-m-d H:i:s' );

            global $wpdb;
            $tables = PaymentSchemaMigration::get_table_names();
            $wpdb->update(
                $tables['intents'],
                [
                    'status'     => PaymentStateMachine::STATE_PENDING_REDIRECT,
                    'updated_at' => $now,
                ],
                [ 'intent_id' => (string) $row['intent_id'] ],
                [ '%s', '%s' ],
                [ '%s' ]
            );
            $wpdb->insert(
                $tables['events'],
                [
                    'event_id'    => 'pe_' . bin2hex( random_bytes( 12 ) ),
                    'intent_id'   => (string) $row['intent_id'],
                    'event_type'  => PaymentStateMachine::EVENT_REDIRECT_ISSUED,
                    'from_status' => $status,
                    'to_status'   => PaymentStateMachine::STATE_PENDING_REDIRECT,
                    'host_mode'   => RestInfrastructure::get_provider_mode(),
                    'amount_irr'  => (int) ( $row['amount_irr'] ?? 0 ),
                    'occurred_at' => $now,
                ],
                [ '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s' ]
            );

            $row['status']     = PaymentStateMachine::STATE_PENDING_REDIRECT;
            $row['updated_at'] = $now;
        }

        $normalized_mode = ( 'app_link' === $return_mode ) ? 'app_link' : 'https';
        $result_url      = self::build_opaque_result_url( $clean_token, $normalized_mode );
        $callback_state  = class_exists( CallbackVerifierService::class )
            ? CallbackVerifierService::issue_callback_state( $provider_id, $clean_token, self::SESSION_TTL_SECONDS )
            : [];

        if ( $initiate_provider
            && 'zarinpal' === $provider_id
            && '' === trim( (string) ( $row['provider_authority'] ?? '' ) )
            && class_exists( ZarinPalProvider::class )
        ) {
            $req = ZarinPalProvider::request_payment(
                $row,
                (string) ( $callback_state['callbackUrl'] ?? '' ),
                sprintf( 'سفارش #%d', (int) ( $row['order_id'] ?? 0 ) )
            );
            if ( is_wp_error( $req ) ) {
                return $req;
            }
            $authority                 = (string) ( $req['authority'] ?? '' );
            $row['provider_authority'] = $authority;
            global $wpdb;
            $tables = PaymentSchemaMigration::get_table_names();
            $wpdb->update(
                $tables['intents'],
                [ 'provider_authority' => $authority, 'updated_at' => gmdate( 'Y-m-d H:i:s' ) ],
                [ 'intent_id' => (string) $row['intent_id'] ],
                [ '%s', '%s' ],
                [ '%s' ]
            );
        } elseif ( $initiate_provider
            && 'digipay' === $provider_id
            && '' === trim( (string) ( $row['provider_authority'] ?? '' ) )
            && class_exists( DigiPayProvider::class )
        ) {
            $order      = ( function_exists( 'wc_get_order' ) && (int) ( $row['order_id'] ?? 0 ) > 0 ) ? wc_get_order( (int) $row['order_id'] ) : null;
            $cell       = ( $order instanceof \WC_Order ) ? (string) $order->get_billing_phone() : '';
            $item_names = [];
            if ( $order instanceof \WC_Order ) {
                foreach ( $order->get_items() as $item ) {
                    if ( method_exists( $item, 'get_name' ) ) {
                        $item_names[] = (string) $item->get_name();
                    }
                }
            }
            $req = DigiPayProvider::request_ticket(
                $row,
                (string) ( $callback_state['callbackUrl'] ?? '' ),
                null,
                $cell,
                $item_names
            );
            if ( is_wp_error( $req ) ) {
                return $req;
            }
            $ticket                    = (string) ( $req['ticket'] ?? '' );
            $row['provider_authority'] = $ticket;
            global $wpdb;
            $tables = PaymentSchemaMigration::get_table_names();
            $wpdb->update(
                $tables['intents'],
                [ 'provider_authority' => $ticket, 'updated_at' => gmdate( 'Y-m-d H:i:s' ) ],
                [ 'intent_id' => (string) $row['intent_id'] ],
                [ '%s', '%s' ],
                [ '%s' ]
            );
        } elseif ( $initiate_provider
            && 'snapppay' === $provider_id
            && '' === trim( (string) ( $row['provider_authority'] ?? '' ) )
            && class_exists( SnappPayProvider::class )
        ) {
            $order      = ( function_exists( 'wc_get_order' ) && (int) ( $row['order_id'] ?? 0 ) > 0 ) ? wc_get_order( (int) $row['order_id'] ) : null;
            $cart_items = [];
            if ( $order instanceof \WC_Order ) {
                foreach ( $order->get_items() as $item ) {
                    if ( method_exists( $item, 'get_name' ) && method_exists( $item, 'get_total' ) ) {
                        $cnt        = max( 1, method_exists( $item, 'get_quantity' ) ? (int) $item->get_quantity() : 1 );
                        $item_units = (int) round( (float) $item->get_total() );
                        $item_irr   = ( Money::CURRENCY_IRT === strtoupper( (string) $order->get_currency() ) )
                            ? Money::fromToman( max( 0, $item_units ) )->toRial()
                            : Money::fromRial( max( 0, $item_units ) )->toRial();
                        $cart_items[] = [
                            'id'             => method_exists( $item, 'get_product_id' ) ? (int) $item->get_product_id() : 1,
                            'name'           => (string) $item->get_name(),
                            'count'          => $cnt,
                            'amount'         => (int) floor( max( 0, $item_irr ) / $cnt ),
                            'category'       => 'digital_commerce',
                            'commissionType' => 100,
                        ];
                    }
                }
            }
            $req = SnappPayProvider::request_payment_token(
                $row,
                (string) ( $callback_state['callbackUrl'] ?? '' ),
                $cart_items
            );
            if ( is_wp_error( $req ) ) {
                return $req;
            }
            $ptok                      = (string) ( $req['paymentToken'] ?? '' );
            $row['provider_authority'] = $ptok;
            global $wpdb;
            $tables = PaymentSchemaMigration::get_table_names();
            $wpdb->update(
                $tables['intents'],
                [ 'provider_authority' => $ptok, 'updated_at' => gmdate( 'Y-m-d H:i:s' ) ],
                [ 'intent_id' => (string) $row['intent_id'] ],
                [ '%s', '%s' ],
                [ '%s' ]
            );
        } elseif ( $initiate_provider
            && 'direct_psp' === $provider_id
            && '' === trim( (string) ( $row['provider_authority'] ?? '' ) )
            && class_exists( DirectPspProvider::class )
        ) {
            $order = ( function_exists( 'wc_get_order' ) && (int) ( $row['order_id'] ?? 0 ) > 0 ) ? wc_get_order( (int) $row['order_id'] ) : null;
            $cell  = ( $order instanceof \WC_Order ) ? (string) $order->get_billing_phone() : '';
            $req   = DirectPspProvider::request_token(
                $row,
                (string) ( $callback_state['callbackUrl'] ?? '' ),
                $cell
            );
            if ( is_wp_error( $req ) ) {
                return $req;
            }
            $sep_token                 = (string) ( $req['token'] ?? '' );
            $row['provider_authority'] = $sep_token;
            global $wpdb;
            $tables = PaymentSchemaMigration::get_table_names();
            $wpdb->update(
                $tables['intents'],
                [ 'provider_authority' => $sep_token, 'updated_at' => gmdate( 'Y-m-d H:i:s' ) ],
                [ 'intent_id' => (string) $row['intent_id'] ],
                [ '%s', '%s' ],
                [ '%s' ]
            );
        }

        $checkout_url = self::resolve_safe_checkout_url( $row, $clean_token );
        if ( is_wp_error( $checkout_url ) ) {
            return $checkout_url;
        }

        return [
            'intentId'      => (string) ( $row['intent_id'] ?? '' ),
            'sessionToken'  => $clean_token,
            'orderId'       => (int) ( $row['order_id'] ?? 0 ),
            'providerId'    => $provider_id,
            'hostMode'      => RestInfrastructure::get_provider_mode(),
            'status'        => (string) ( $row['status'] ?? PaymentStateMachine::STATE_PENDING_REDIRECT ),
            'paid'          => self::is_paid_status( (string) ( $row['status'] ?? '' ) ),
            'expired'       => false,
            'expiresAt'     => self::get_expires_at( $row ),
            'returnMode'    => $normalized_mode,
            'checkoutUrl'   => $checkout_url,
            'resultUrl'     => $result_url,
            'callbackState' => $callback_state,
        ];
    }

    /**
     * Resolves an opaque HTTPS result session without trusting URL query flags or mutating order/cart state.
     *
     * @param array<string, mixed> $untrusted_query
     * @return array<string, mixed>|\WP_Error
     */
    public static function render_opaque_result_session( string $session_token, array $untrusted_query = [] ) {
        $clean_token = self::sanitize_token( $session_token );
        if ( '' === $clean_token ) {
            return new \WP_Error( 'INVALID_SESSION_TOKEN', 'sessionToken is required.', [ 'status' => 400 ] );
        }

        PaymentSchemaMigration::ensure_schema();
        $row = self::find_by_session_token( $clean_token );
        if ( null === $row ) {
            return new \WP_Error( 'SESSION_NOT_FOUND', 'Checkout result session not found.', [ 'status' => 404 ] );
        }

        $expired = self::is_session_expired( $row );
        $status  = (string) ( $row['status'] ?? PaymentStateMachine::STATE_CREATED );
        $paid    = ! $expired && self::is_paid_status( $status );

        $untrusted_keys = [ 'status', 'success', 'amount', 'total', 'price', 'cart', 'paid', 'refId', 'authority' ];
        $ignored        = false;
        foreach ( $untrusted_keys as $k ) {
            if ( array_key_exists( $k, $untrusted_query ) ) {
                $ignored = true;
                break;
            }
        }

        $money = Money::fromRial( max( 0, (int) ( $row['amount_irr'] ?? 0 ) ) );

        return [
            'intentId'                   => (string) ( $row['intent_id'] ?? '' ),
            'sessionToken'               => $clean_token,
            'orderId'                    => (int) ( $row['order_id'] ?? 0 ),
            'providerId'                 => (string) ( $row['provider_id'] ?? '' ),
            'hostMode'                   => (string) ( $row['host_mode'] ?? 'unknown' ),
            'status'                     => $status,
            'paid'                       => $paid,
            'expired'                    => $expired,
            'expiresAt'                  => self::get_expires_at( $row ),
            'requiresAuthoritativeQuery' => true,
            'untrustedQueryIgnored'      => $ignored,
            'amount'                     => $money->toArray(),
            '_httpStatus'                => $expired ? 410 : 200,
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @return string|\WP_Error
     */
    private static function resolve_safe_checkout_url( array $row, string $session_token ) {
        $authority = trim( (string) ( $row['provider_authority'] ?? '' ) );
        $pid       = (string) ( $row['provider_id'] ?? '' );
        $url       = '';

        if ( '' !== $authority && 'zarinpal' === $pid ) {
            $url = class_exists( ZarinPalProvider::class )
                ? ZarinPalProvider::build_start_pay_url( $authority )
                : ( 'https://payment.zarinpal.com/pg/StartPay/' . rawurlencode( $authority ) );
        } elseif ( 'digipay' === $pid && class_exists( DigiPayProvider::class ) ) {
            $saved = DigiPayProvider::get_saved_redirect_url( (string) ( $row['intent_id'] ?? '' ) );
            if ( '' !== $saved ) {
                $url = $saved;
            }
        } elseif ( 'snapppay' === $pid && class_exists( SnappPayProvider::class ) ) {
            $saved = SnappPayProvider::get_saved_payment_page_url( (string) ( $row['intent_id'] ?? '' ) );
            if ( '' !== $saved ) {
                $url = $saved;
            }
        } elseif ( 'direct_psp' === $pid && class_exists( DirectPspProvider::class ) ) {
            $saved = DirectPspProvider::get_saved_checkout_url( (string) ( $row['intent_id'] ?? '' ) );
            if ( '' !== $saved ) {
                $url = $saved;
            } elseif ( '' !== $authority ) {
                $url = DirectPspProvider::build_send_token_url( $authority );
            }
        }
        if ( '' === $url ) {
            $base = function_exists( 'rest_url' )
                ? rest_url( RestInfrastructure::NAMESPACE . '/api/payments/result' )
                : home_url( '/wp-json/' . RestInfrastructure::NAMESPACE . '/api/payments/result' );
            $url  = add_query_arg( [ 'sessionToken' => $session_token ], $base );
        }

        if ( ! self::is_safe_http_url( $url ) ) {
            return new \WP_Error( 'UNSAFE_CHECKOUT_URL', 'Generated checkout redirect URL failed safety check.', [ 'status' => 500 ] );
        }

        return $url;
    }

    private static function is_safe_http_url( string $url ): bool {
        $parts = wp_parse_url( $url );
        if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
            return false;
        }
        $scheme = strtolower( (string) $parts['scheme'] );
        $host   = strtolower( (string) $parts['host'] );
        if ( 'https' === $scheme ) {
            return true;
        }
        return 'http' === $scheme && in_array( $host, [ 'localhost', '127.0.0.1' ], true );
    }

    private static function is_allowed_return_scheme( string $url ): bool {
        $parts = wp_parse_url( $url );
        if ( ! is_array( $parts ) || empty( $parts['scheme'] ) ) {
            return false;
        }
        $scheme = strtolower( (string) $parts['scheme'] );
        return in_array( $scheme, [ 'https', 'http', 'carmilla', 'myapp' ], true );
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function find_by_session_token( string $clean_token ): ?array {
        global $wpdb;
        if ( ! is_object( $wpdb ) ) {
            return null;
        }
        $tables = PaymentSchemaMigration::get_table_names();
        $row    = $wpdb->get_row(
            $wpdb->prepare( "SELECT * FROM `{$tables['intents']}` WHERE session_token = %s LIMIT 1", $clean_token ),
            ARRAY_A
        );
        return is_array( $row ) && ! empty( $row ) ? $row : null;
    }

    private static function sanitize_token( string $raw ): string {
        $clean = preg_replace( '/[^a-zA-Z0-9_-]/', '', trim( $raw ) );
        return is_string( $clean ) ? $clean : '';
    }
}

}
