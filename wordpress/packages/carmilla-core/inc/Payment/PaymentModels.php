<?php
namespace Carmilla\Core\Payment;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( __NAMESPACE__ . '\PaymentIntent', false ) ) {

/**
 * Canonical PaymentIntent aggregate root backed by integer IRR Money.
 */
final class PaymentIntent {

    private string $intentId;
    private int $orderId;
    private int $userId;
    private string $providerId;
    private string $hostMode;
    private string $idempotencyKey;
    private Money $amount;
    private Money $refundedAmount;
    private string $status;
    private ?string $providerAuthority;
    private ?string $providerRef;
    private int $financialEffects;
    private string $createdAt;

    public function __construct(
        string $intentId,
        int $orderId,
        int $userId,
        string $providerId,
        string $hostMode,
        string $idempotencyKey,
        Money $amount,
        string $status = PaymentStateMachine::STATE_CREATED,
        ?string $providerAuthority = null,
        ?string $providerRef = null,
        ?Money $refundedAmount = null,
        int $financialEffects = 0,
        ?string $createdAt = null
    ) {
        if ( '' === trim( $intentId ) || '' === trim( $idempotencyKey ) || '' === trim( $providerId ) ) {
            throw new \InvalidArgumentException( 'intentId, providerId, and idempotencyKey are required.' );
        }
        $this->intentId          = $intentId;
        $this->orderId           = $orderId;
        $this->userId            = $userId;
        $this->providerId        = $providerId;
        $this->hostMode          = $hostMode;
        $this->idempotencyKey    = $idempotencyKey;
        $this->amount            = $amount;
        $this->status            = $status;
        $this->providerAuthority = $providerAuthority;
        $this->providerRef       = $providerRef;
        $this->refundedAmount    = $refundedAmount ?? Money::zero();
        $this->financialEffects  = $financialEffects;
        $this->createdAt         = $createdAt ?? gmdate( 'c' );
    }

    public function getIntentId(): string { return $this->intentId; }
    public function getOrderId(): int { return $this->orderId; }
    public function getUserId(): int { return $this->userId; }
    public function getProviderId(): string { return $this->providerId; }
    public function getHostMode(): string { return $this->hostMode; }
    public function getIdempotencyKey(): string { return $this->idempotencyKey; }
    public function getAmount(): Money { return $this->amount; }
    public function getRefundedAmount(): Money { return $this->refundedAmount; }
    public function getStatus(): string { return $this->status; }
    public function getProviderAuthority(): ?string { return $this->providerAuthority; }
    public function getProviderRef(): ?string { return $this->providerRef; }
    public function getFinancialEffects(): int { return $this->financialEffects; }

    public function withTransition(
        string $nextStatus,
        ?string $providerAuthority = null,
        ?string $providerRef = null,
        ?Money $refundedAmount = null,
        int $incrementEffects = 0
    ): self {
        if ( $nextStatus !== $this->status ) {
            PaymentStateMachine::assertTransition( $this->status, $nextStatus );
        }
        return new self(
            $this->intentId,
            $this->orderId,
            $this->userId,
            $this->providerId,
            $this->hostMode,
            $this->idempotencyKey,
            $this->amount,
            $nextStatus,
            $providerAuthority ?? $this->providerAuthority,
            $providerRef ?? $this->providerRef,
            $refundedAmount ?? $this->refundedAmount,
            $this->financialEffects + $incrementEffects,
            $this->createdAt
        );
    }

    public function toArray(): array {
        return [
            'intentId'          => $this->intentId,
            'orderId'           => $this->orderId,
            'userId'            => $this->userId,
            'providerId'        => $this->providerId,
            'hostMode'          => $this->hostMode,
            'idempotencyKey'    => $this->idempotencyKey,
            'amount'            => $this->amount->toArray(),
            'refundedAmount'    => $this->refundedAmount->toArray(),
            'status'            => $this->status,
            'providerAuthority' => $this->providerAuthority,
            'providerRef'       => $this->providerRef,
            'financialEffects'  => $this->financialEffects,
            'createdAt'         => $this->createdAt,
        ];
    }
}

}

if ( ! class_exists( __NAMESPACE__ . '\PaymentEvent', false ) ) {

/** Append-only audit/lifecycle event linked to a PaymentIntent. */
final class PaymentEvent {

    private string $eventId;
    private string $intentId;
    private string $type;
    private string $fromStatus;
    private string $toStatus;
    private string $hostMode;
    private Money $amount;
    private string $occurredAt;

    public function __construct(
        string $eventId,
        string $intentId,
        string $type,
        string $fromStatus,
        string $toStatus,
        string $hostMode,
        Money $amount,
        ?string $occurredAt = null
    ) {
        $this->eventId    = $eventId;
        $this->intentId   = $intentId;
        $this->type       = $type;
        $this->fromStatus = $fromStatus;
        $this->toStatus   = $toStatus;
        $this->hostMode   = $hostMode;
        $this->amount     = $amount;
        $this->occurredAt = $occurredAt ?? gmdate( 'c' );
    }

    public function getEventId(): string { return $this->eventId; }
    public function getIntentId(): string { return $this->intentId; }
    public function getType(): string { return $this->type; }
    public function getToStatus(): string { return $this->toStatus; }
    public function getHostMode(): string { return $this->hostMode; }
    public function getAmount(): Money { return $this->amount; }

    public function toArray(): array {
        return [
            'eventId'    => $this->eventId,
            'intentId'   => $this->intentId,
            'type'       => $this->type,
            'fromStatus' => $this->fromStatus,
            'toStatus'   => $this->toStatus,
            'hostMode'   => $this->hostMode,
            'amount'     => $this->amount->toArray(),
            'occurredAt' => $this->occurredAt,
        ];
    }
}

}

if ( ! class_exists( __NAMESPACE__ . '\PaymentRefund', false ) ) {

/** Idempotent refund record in integer IRR minor units. */
final class PaymentRefund {

    private string $refundId;
    private string $intentId;
    private string $idempotencyKey;
    private Money $amount;
    private string $status;
    private string $reason;

    public function __construct(
        string $refundId,
        string $intentId,
        string $idempotencyKey,
        Money $amount,
        string $status,
        string $reason
    ) {
        $this->refundId       = $refundId;
        $this->intentId       = $intentId;
        $this->idempotencyKey = $idempotencyKey;
        $this->amount         = $amount;
        $this->status         = $status;
        $this->reason         = $reason;
    }

    public function getRefundId(): string { return $this->refundId; }
    public function getAmount(): Money { return $this->amount; }
    public function getStatus(): string { return $this->status; }

    public function toArray(): array {
        return [
            'refundId'       => $this->refundId,
            'intentId'       => $this->intentId,
            'idempotencyKey' => $this->idempotencyKey,
            'amount'         => $this->amount->toArray(),
            'status'         => $this->status,
            'reason'         => $this->reason,
        ];
    }
}

}

if ( ! class_exists( __NAMESPACE__ . '\SettlementRecord', false ) ) {

/** Settlement reconciliation ledger record separating gross, fee, reserve, and net IRR amounts. */
final class SettlementRecord {

    private string $settlementId;
    private string $intentId;
    private string $batchId;
    private Money $grossAmount;
    private Money $feeAmount;
    private Money $reserveAmount;
    private Money $netAmount;
    private string $status;

    public function __construct(
        string $settlementId,
        string $intentId,
        string $batchId,
        Money $grossAmount,
        Money $feeAmount,
        Money $reserveAmount,
        string $status = 'SETTLED'
    ) {
        $this->settlementId  = $settlementId;
        $this->intentId      = $intentId;
        $this->batchId       = $batchId;
        $this->grossAmount   = $grossAmount;
        $this->feeAmount     = $feeAmount;
        $this->reserveAmount = $reserveAmount;
        $this->netAmount     = $grossAmount->subtract( $feeAmount )->subtract( $reserveAmount );
        $this->status        = $status;
    }

    public function getSettlementId(): string { return $this->settlementId; }
    public function getNetAmount(): Money { return $this->netAmount; }
    public function getStatus(): string { return $this->status; }

    public function toArray(): array {
        return [
            'settlementId'  => $this->settlementId,
            'intentId'      => $this->intentId,
            'batchId'       => $this->batchId,
            'grossAmount'   => $this->grossAmount->toArray(),
            'feeAmount'     => $this->feeAmount->toArray(),
            'reserveAmount' => $this->reserveAmount->toArray(),
            'netAmount'     => $this->netAmount->toArray(),
            'status'        => $this->status,
        ];
    }
}

}

if ( ! class_exists( __NAMESPACE__ . '\PaymentEntitlementEffect', false ) ) {

/** Authoritative grant/revoke effect produced once upon payment verification & delivery. */
final class PaymentEntitlementEffect {

    private string $effectId;
    private string $intentId;
    private string $effectKey;
    /** @var string[] */
    private array $featureIds;
    private string $status;

    /**
     * @param string[] $featureIds
     */
    public function __construct(
        string $effectId,
        string $intentId,
        string $effectKey,
        array $featureIds,
        string $status = 'GRANTED'
    ) {
        $this->effectId   = $effectId;
        $this->intentId   = $intentId;
        $this->effectKey  = $effectKey;
        $this->featureIds = array_values( $featureIds );
        $this->status     = $status;
    }

    public function getEffectId(): string { return $this->effectId; }
    public function getStatus(): string { return $this->status; }
    /** @return string[] */
    public function getFeatureIds(): array { return $this->featureIds; }

    public function toArray(): array {
        return [
            'effectId'   => $this->effectId,
            'intentId'   => $this->intentId,
            'effectKey'  => $this->effectKey,
            'featureIds' => $this->featureIds,
            'status'     => $this->status,
        ];
    }
}

}
