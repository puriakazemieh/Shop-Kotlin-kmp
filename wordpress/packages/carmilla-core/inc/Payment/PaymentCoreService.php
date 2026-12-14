<?php
namespace Carmilla\Core\Payment;

use Carmilla\Core\Rest\RestInfrastructure;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( __NAMESPACE__ . '\PaymentCoreService', false ) ) {

/**
 * Single Shared Core Payment Write-Path Service for Theme-only, Plugin-only, and Co-install hosts.
 *
 * Guarantees identical state transitions, integer IRR minor-unit verification,
 * idempotent replay handling, and zero duplicate financial effects across all host modes.
 * Persistent DB schema/locking lands in P05-PAYMENT-DATA-003.
 *
 * Part of Task P05-PAYMENT-CODE-002 (ADR-039 §2.1).
 */
final class PaymentCoreService {

    private static ?self $instance = null;

    /** @var array<string, PaymentIntent> */
    private array $intentsById = [];
    /** @var array<string, string> */
    private array $intentIdByIdempotency = [];
    /** @var array<string, string> */
    private array $verifiedRefToIntent = [];
    /** @var array<string, PaymentEvent[]> */
    private array $eventsByIntent = [];
    /** @var array<string, PaymentRefund> */
    private array $refundsByKey = [];
    /** @var array<string, SettlementRecord> */
    private array $settlementsByKey = [];
    /** @var array<string, PaymentEntitlementEffect> */
    private array $entitlementsByKey = [];
    private int $sequence = 0;

    private function __construct() {}

    public static function instance(): self {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public static function reset_state(): void {
        self::$instance = null;
    }

    public function resolveHostMode(): string {
        return class_exists( RestInfrastructure::class )
            ? RestInfrastructure::get_provider_mode()
            : 'unknown';
    }

    /**
     * Creates a new PaymentIntent or returns the existing one for identical idempotencyKey.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function createIntent( array $params ): array {
        $idempotencyKey = trim( (string) ( $params['idempotencyKey'] ?? '' ) );
        if ( '' === $idempotencyKey ) {
            return [ 'ok' => false, 'code' => 'MISSING_IDEMPOTENCY_KEY', 'duplicate' => false ];
        }

        if ( isset( $this->intentIdByIdempotency[ $idempotencyKey ] ) ) {
            $existing = $this->intentsById[ $this->intentIdByIdempotency[ $idempotencyKey ] ];
            $this->appendEvent(
                $existing->getIntentId(),
                PaymentStateMachine::EVENT_DUPLICATE_SUPPRESSED,
                $existing->getStatus(),
                $existing->getStatus(),
                $existing->getAmount()
            );
            return [ 'ok' => true, 'duplicate' => true, 'intent' => $existing ];
        }

        $amount = $params['amount'] ?? null;
        if ( ! $amount instanceof Money || ! $amount->isPositive() ) {
            return [ 'ok' => false, 'code' => 'INVALID_AMOUNT', 'duplicate' => false ];
        }

        $intentId = 'pi_' . ( ++$this->sequence ) . '_' . substr( hash( 'sha256', $idempotencyKey ), 0, 12 );
        $hostMode = $this->resolveHostMode();
        $intent   = new PaymentIntent(
            $intentId,
            (int) ( $params['orderId'] ?? 0 ),
            (int) ( $params['userId'] ?? 0 ),
            (string) ( $params['providerId'] ?? 'zarinpal' ),
            $hostMode,
            $idempotencyKey,
            $amount
        );

        $this->intentsById[ $intentId ]               = $intent;
        $this->intentIdByIdempotency[ $idempotencyKey ] = $intentId;
        $this->appendEvent(
            $intentId,
            PaymentStateMachine::EVENT_INTENT_CREATED,
            PaymentStateMachine::STATE_CREATED,
            PaymentStateMachine::STATE_CREATED,
            $amount
        );

        return [ 'ok' => true, 'duplicate' => false, 'intent' => $intent ];
    }

    public function markPendingRedirect( string $intentId, string $providerAuthority ): array {
        $intent = $this->intentsById[ $intentId ] ?? null;
        if ( null === $intent ) {
            return [ 'ok' => false, 'code' => 'INTENT_NOT_FOUND' ];
        }
        $prev = $intent->getStatus();
        $next = $intent->withTransition( PaymentStateMachine::STATE_PENDING_REDIRECT, $providerAuthority );
        $this->intentsById[ $intentId ] = $next;
        $this->appendEvent( $intentId, PaymentStateMachine::EVENT_REDIRECT_ISSUED, $prev, $next->getStatus(), $next->getAmount() );

        return [ 'ok' => true, 'intent' => $next ];
    }

    /**
     * Verifies callback amount/authority in canonical integer IRR minor units with idempotency.
     */
    public function applyVerification( string $intentId, string $providerAuthority, string $providerRef, Money $callbackAmount ): array {
        $intent = $this->intentsById[ $intentId ] ?? null;
        if ( null === $intent ) {
            return [ 'ok' => false, 'code' => 'INTENT_NOT_FOUND', 'duplicate' => false ];
        }

        if ( PaymentStateMachine::isVerifiedOrBeyond( $intent->getStatus() ) ) {
            $this->appendEvent(
                $intentId,
                PaymentStateMachine::EVENT_DUPLICATE_SUPPRESSED,
                $intent->getStatus(),
                $intent->getStatus(),
                $intent->getAmount()
            );
            return [ 'ok' => true, 'duplicate' => true, 'intent' => $intent ];
        }

        $refKey = $intent->getProviderId() . ':' . $providerRef;
        if ( isset( $this->verifiedRefToIntent[ $refKey ] ) ) {
            return [ 'ok' => true, 'duplicate' => true, 'intent' => $intent ];
        }

        if ( $intent->getProviderAuthority() !== $providerAuthority ) {
            return [ 'ok' => false, 'code' => 'AUTHORITY_MISMATCH', 'duplicate' => false ];
        }

        if ( ! $intent->getAmount()->equals( $callbackAmount ) ) {
            return [ 'ok' => false, 'code' => 'AMOUNT_MISMATCH', 'duplicate' => false ];
        }

        $prev = $intent->getStatus();
        $next = $intent->withTransition( PaymentStateMachine::STATE_VERIFIED, $providerAuthority, $providerRef, null, 1 );
        $this->intentsById[ $intentId ]       = $next;
        $this->verifiedRefToIntent[ $refKey ] = $intentId;
        $this->appendEvent( $intentId, PaymentStateMachine::EVENT_VERIFIED, $prev, $next->getStatus(), $next->getAmount() );

        return [ 'ok' => true, 'duplicate' => false, 'intent' => $next ];
    }

    /**
     * Marks delivery & grants authoritative entitlements once per effectKey.
     *
     * @param string[] $featureIds
     */
    public function recordDeliveryAndEntitlement( string $intentId, array $featureIds, string $effectKey ): array {
        if ( isset( $this->entitlementsByKey[ $effectKey ] ) ) {
            return [
                'ok'          => true,
                'duplicate'   => true,
                'intent'      => $this->intentsById[ $intentId ] ?? null,
                'entitlement' => $this->entitlementsByKey[ $effectKey ],
            ];
        }

        $intent = $this->intentsById[ $intentId ] ?? null;
        if ( null === $intent || ! PaymentStateMachine::isVerifiedOrBeyond( $intent->getStatus() ) ) {
            return [ 'ok' => false, 'code' => 'INTENT_NOT_VERIFIED', 'duplicate' => false ];
        }

        $prev = $intent->getStatus();
        $next = ( PaymentStateMachine::STATE_VERIFIED === $prev )
            ? $intent->withTransition( PaymentStateMachine::STATE_DELIVERED )
            : $intent;
        $this->intentsById[ $intentId ] = $next;

        $effect = new PaymentEntitlementEffect(
            'ent_' . ( ++$this->sequence ),
            $intentId,
            $effectKey,
            $featureIds,
            'GRANTED'
        );
        $this->entitlementsByKey[ $effectKey ] = $effect;
        if ( $prev !== $next->getStatus() ) {
            $this->appendEvent( $intentId, PaymentStateMachine::EVENT_DELIVERED, $prev, $next->getStatus(), $next->getAmount() );
        }

        return [ 'ok' => true, 'duplicate' => false, 'intent' => $next, 'entitlement' => $effect ];
    }

    public function recordSettlement( string $intentId, Money $fee, Money $reserve, string $batchId ): array {
        $key = $intentId . ':' . $batchId;
        if ( isset( $this->settlementsByKey[ $key ] ) ) {
            return [
                'ok'         => true,
                'duplicate'  => true,
                'intent'     => $this->intentsById[ $intentId ] ?? null,
                'settlement' => $this->settlementsByKey[ $key ],
            ];
        }

        $intent = $this->intentsById[ $intentId ] ?? null;
        if ( null === $intent || ! PaymentStateMachine::isVerifiedOrBeyond( $intent->getStatus() ) ) {
            return [ 'ok' => false, 'code' => 'INTENT_NOT_VERIFIED', 'duplicate' => false ];
        }

        $settlement = new SettlementRecord(
            'stl_' . ( ++$this->sequence ),
            $intentId,
            $batchId,
            $intent->getAmount(),
            $fee,
            $reserve,
            'SETTLED'
        );
        $prev = $intent->getStatus();
        $next = in_array( $prev, [ PaymentStateMachine::STATE_VERIFIED, PaymentStateMachine::STATE_DELIVERED ], true )
            ? $intent->withTransition( PaymentStateMachine::STATE_SETTLED )
            : $intent;

        $this->intentsById[ $intentId ]  = $next;
        $this->settlementsByKey[ $key ]  = $settlement;
        $this->appendEvent( $intentId, PaymentStateMachine::EVENT_SETTLED, $prev, $next->getStatus(), $settlement->getNetAmount() );

        return [ 'ok' => true, 'duplicate' => false, 'intent' => $next, 'settlement' => $settlement ];
    }

    public function recordRefund( string $intentId, Money $refundAmount, string $reason, string $refundKey, bool $manualReview = false ): array {
        if ( isset( $this->refundsByKey[ $refundKey ] ) ) {
            return [
                'ok'        => true,
                'duplicate' => true,
                'intent'    => $this->intentsById[ $intentId ] ?? null,
                'refund'    => $this->refundsByKey[ $refundKey ],
            ];
        }

        $intent = $this->intentsById[ $intentId ] ?? null;
        if ( null === $intent || ! PaymentStateMachine::isVerifiedOrBeyond( $intent->getStatus() ) ) {
            return [ 'ok' => false, 'code' => 'INTENT_NOT_REFUNDABLE', 'duplicate' => false ];
        }

        $newRefunded = $intent->getRefundedAmount()->add( $refundAmount );
        if ( $newRefunded->greaterThan( $intent->getAmount() ) ) {
            return [ 'ok' => false, 'code' => 'REFUND_EXCEEDS_TOTAL', 'duplicate' => false ];
        }

        $targetStatus = $manualReview
            ? PaymentStateMachine::STATE_REFUND_MANUAL_REVIEW
            : ( $newRefunded->equals( $intent->getAmount() )
                ? PaymentStateMachine::STATE_REFUNDED
                : PaymentStateMachine::STATE_PARTIALLY_REFUNDED );

        $prev = $intent->getStatus();
        $next = $intent->withTransition( $targetStatus, null, null, $newRefunded );
        $refund = new PaymentRefund(
            'rf_' . ( ++$this->sequence ),
            $intentId,
            $refundKey,
            $refundAmount,
            $manualReview ? 'MANUAL_REVIEW' : 'SUCCEEDED',
            $reason
        );

        $this->intentsById[ $intentId ] = $next;
        $this->refundsByKey[ $refundKey ] = $refund;
        $this->appendEvent(
            $intentId,
            $manualReview ? PaymentStateMachine::EVENT_REFUND_MANUAL_QUEUE : PaymentStateMachine::EVENT_REFUNDED,
            $prev,
            $next->getStatus(),
            $refundAmount
        );

        return [ 'ok' => true, 'duplicate' => false, 'intent' => $next, 'refund' => $refund ];
    }

    public function countIntents(): int {
        return count( $this->intentsById );
    }

    public function getFinancialEffectCount( string $intentId ): int {
        return isset( $this->intentsById[ $intentId ] ) ? $this->intentsById[ $intentId ]->getFinancialEffects() : 0;
    }

    /** @return PaymentEvent[] */
    public function getEventsForIntent( string $intentId ): array {
        return $this->eventsByIntent[ $intentId ] ?? [];
    }

    private function appendEvent( string $intentId, string $type, string $from, string $to, Money $amount ): void {
        $event = new PaymentEvent(
            'evt_' . ( ++$this->sequence ),
            $intentId,
            $type,
            $from,
            $to,
            $this->resolveHostMode(),
            $amount
        );
        $this->eventsByIntent[ $intentId ][] = $event;
    }
}

}
