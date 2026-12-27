<?php
namespace Carmilla\Core\Payment;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( __NAMESPACE__ . '\PaymentStateMachine', false ) ) {

/**
 * Authoritative State Machine for PaymentIntents and Event/Refund/Settlement/Entitlement tracking.
 *
 * Enforces legal forward transitions and rejects illegal regressions or post-terminal mutations.
 * Part of Task P05-PAYMENT-CODE-002 (ADR-039 §2.2).
 */
final class PaymentStateMachine {

    public const STATE_CREATED              = 'CREATED';
    public const STATE_PENDING_REDIRECT     = 'PENDING_REDIRECT';
    public const STATE_AUTHORIZED           = 'AUTHORIZED';
    public const STATE_VERIFIED             = 'VERIFIED';
    public const STATE_DELIVERED            = 'DELIVERED';
    public const STATE_SETTLED              = 'SETTLED';
    public const STATE_FAILED               = 'FAILED';
    public const STATE_REVERSED             = 'REVERSED';
    public const STATE_REFUND_PENDING       = 'REFUND_PENDING';
    public const STATE_PARTIALLY_REFUNDED   = 'PARTIALLY_REFUNDED';
    public const STATE_REFUNDED             = 'REFUNDED';
    public const STATE_REFUND_MANUAL_REVIEW = 'REFUND_MANUAL_REVIEW';

    public const EVENT_INTENT_CREATED      = 'INTENT_CREATED';
    public const EVENT_REDIRECT_ISSUED     = 'REDIRECT_ISSUED';
    public const EVENT_CALLBACK_RECEIVED   = 'CALLBACK_RECEIVED';
    public const EVENT_VERIFIED            = 'VERIFIED';
    public const EVENT_VERIFY_FAILED       = 'VERIFY_FAILED';
    public const EVENT_DELIVERED           = 'DELIVERED';
    public const EVENT_SETTLED             = 'SETTLED';
    public const EVENT_REVERSED            = 'REVERSED';
    public const EVENT_REFUND_REQUESTED    = 'REFUND_REQUESTED';
    public const EVENT_REFUNDED            = 'REFUNDED';
    public const EVENT_REFUND_MANUAL_QUEUE = 'REFUND_MANUAL_QUEUED';
    public const EVENT_DUPLICATE_SUPPRESSED = 'DUPLICATE_SUPPRESSED';

    /** @var array<string, string[]> */
    private const ALLOWED_TRANSITIONS = [
        self::STATE_CREATED => [
            self::STATE_PENDING_REDIRECT,
            self::STATE_VERIFIED,
            self::STATE_FAILED,
            self::STATE_REVERSED,
        ],
        self::STATE_PENDING_REDIRECT => [
            self::STATE_AUTHORIZED,
            self::STATE_VERIFIED,
            self::STATE_FAILED,
            self::STATE_REVERSED,
        ],
        self::STATE_AUTHORIZED => [
            self::STATE_VERIFIED,
            self::STATE_FAILED,
            self::STATE_REVERSED,
        ],
        self::STATE_VERIFIED => [
            self::STATE_DELIVERED,
            self::STATE_SETTLED,
            self::STATE_REFUND_PENDING,
            self::STATE_PARTIALLY_REFUNDED,
            self::STATE_REFUNDED,
            self::STATE_REFUND_MANUAL_REVIEW,
            self::STATE_REVERSED,
        ],
        self::STATE_DELIVERED => [
            self::STATE_SETTLED,
            self::STATE_REFUND_PENDING,
            self::STATE_PARTIALLY_REFUNDED,
            self::STATE_REFUNDED,
            self::STATE_REFUND_MANUAL_REVIEW,
            self::STATE_REVERSED,
        ],
        self::STATE_SETTLED => [
            self::STATE_REFUND_PENDING,
            self::STATE_PARTIALLY_REFUNDED,
            self::STATE_REFUNDED,
            self::STATE_REFUND_MANUAL_REVIEW,
        ],
        self::STATE_REFUND_PENDING => [
            self::STATE_PARTIALLY_REFUNDED,
            self::STATE_REFUNDED,
            self::STATE_REFUND_MANUAL_REVIEW,
            self::STATE_FAILED,
        ],
        self::STATE_PARTIALLY_REFUNDED => [
            self::STATE_REFUND_PENDING,
            self::STATE_PARTIALLY_REFUNDED,
            self::STATE_REFUNDED,
            self::STATE_REFUND_MANUAL_REVIEW,
        ],
        self::STATE_REFUND_MANUAL_REVIEW => [
            self::STATE_PARTIALLY_REFUNDED,
            self::STATE_REFUNDED,
        ],
        self::STATE_FAILED   => [],
        self::STATE_REVERSED => [],
        self::STATE_REFUNDED => [],
    ];

    public static function canTransition( string $from, string $to ): bool {
        if ( ! isset( self::ALLOWED_TRANSITIONS[ $from ] ) ) {
            return false;
        }
        return in_array( $to, self::ALLOWED_TRANSITIONS[ $from ], true );
    }

    public static function assertTransition( string $from, string $to ): void {
        if ( ! self::canTransition( $from, $to ) ) {
            throw new \InvalidArgumentException(
                sprintf( 'Illegal payment state transition: %s -> %s', esc_html( $from ), esc_html( $to ) )
            );
        }
    }

    public static function isVerifiedOrBeyond( string $status ): bool {
        return in_array(
            $status,
            [
                self::STATE_VERIFIED,
                self::STATE_DELIVERED,
                self::STATE_SETTLED,
                self::STATE_REFUND_PENDING,
                self::STATE_PARTIALLY_REFUNDED,
                self::STATE_REFUNDED,
                self::STATE_REFUND_MANUAL_REVIEW,
            ],
            true
        );
    }
}

}
