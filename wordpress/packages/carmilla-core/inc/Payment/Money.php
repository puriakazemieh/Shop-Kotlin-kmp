<?php
namespace Carmilla\Core\Payment;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( __NAMESPACE__ . '\Money', false ) ) {

/**
 * Immutable Money Value Object in canonical integer IRR minor units.
 *
 * Strictly avoids floating-point arithmetic for monetary storage, conversion,
 * fee calculation, and Toman (IRT) rounding across Theme, Plugin, and Co-install hosts.
 *
 * Part of Task P05-PAYMENT-CODE-002 (ADR-039 §2.3).
 */
final class Money {

    public const CURRENCY_IRR = 'IRR';
    public const CURRENCY_IRT = 'IRT';

    public const ROUND_HALF_UP   = 1;
    public const ROUND_DOWN      = 2;
    public const ROUND_HALF_EVEN = 3;

    private int $irrAmount;
    private string $currency;

    private function __construct( int $irrAmount, string $currency = self::CURRENCY_IRR ) {
        if ( $irrAmount < 0 ) {
            throw new \InvalidArgumentException( 'Monetary amount in IRR minor unit cannot be negative.' );
        }
        if ( self::CURRENCY_IRR !== $currency ) {
            throw new \InvalidArgumentException( sprintf( 'Canonical Money unit must be IRR, got %s.', esc_html( $currency ) ) );
        }
        $this->irrAmount = $irrAmount;
        $this->currency  = $currency;
    }

    /** Creates Money from an exact integer amount in IRR (Rial). */
    public static function fromRial( int $irrAmount ): self {
        return new self( $irrAmount, self::CURRENCY_IRR );
    }

    /** Creates Money from an exact integer amount in IRT (Toman = 10 IRR). */
    public static function fromToman( int $irtAmount ): self {
        if ( $irtAmount < 0 ) {
            throw new \InvalidArgumentException( 'Toman amount cannot be negative.' );
        }
        if ( $irtAmount > (int) floor( PHP_INT_MAX / 10 ) ) {
            throw new \OverflowException( 'Toman to Rial conversion overflows 64-bit integer range.' );
        }
        return new self( $irtAmount * 10, self::CURRENCY_IRR );
    }

    public static function zero(): self {
        return new self( 0, self::CURRENCY_IRR );
    }

    public function toRial(): int {
        return $this->irrAmount;
    }

    public function getCurrency(): string {
        return $this->currency;
    }

    /** Returns the sub-Toman remainder in Rials (0..9). */
    public function toTomanRemainderRial(): int {
        return $this->irrAmount % 10;
    }

    /** Converts canonical IRR amount to integer Toman (IRT) using explicit rounding mode. */
    public function toTomanRounded( int $roundingMode = self::ROUND_HALF_UP ): int {
        return self::dividePositiveInt( $this->irrAmount, 10, $roundingMode );
    }

    public function add( self $other ): self {
        $this->assertSameCurrency( $other );
        if ( $this->irrAmount > PHP_INT_MAX - $other->irrAmount ) {
            throw new \OverflowException( 'Money addition overflows integer range.' );
        }
        return new self( $this->irrAmount + $other->irrAmount, $this->currency );
    }

    public function subtract( self $other ): self {
        $this->assertSameCurrency( $other );
        if ( $this->irrAmount < $other->irrAmount ) {
            throw new \InvalidArgumentException( 'Money subtraction cannot underflow below zero.' );
        }
        return new self( $this->irrAmount - $other->irrAmount, $this->currency );
    }

    /**
     * Multiplies by integer basis points (10000 = 100.00%, 250 = 2.50%) using exact integer arithmetic.
     */
    public function multiplyBasisPoints( int $basisPoints, int $roundingMode = self::ROUND_HALF_UP ): self {
        if ( $basisPoints < 0 ) {
            throw new \InvalidArgumentException( 'Basis points cannot be negative.' );
        }
        if ( 0 === $this->irrAmount || 0 === $basisPoints ) {
            return self::zero();
        }
        if ( $this->irrAmount > (int) floor( PHP_INT_MAX / $basisPoints ) ) {
            throw new \OverflowException( 'Basis-points multiplication overflows integer range.' );
        }
        $numerator = $this->irrAmount * $basisPoints;
        return new self( self::dividePositiveInt( $numerator, 10000, $roundingMode ), $this->currency );
    }

    public function isZero(): bool {
        return 0 === $this->irrAmount;
    }

    public function isPositive(): bool {
        return $this->irrAmount > 0;
    }

    public function equals( self $other ): bool {
        return $this->currency === $other->currency && $this->irrAmount === $other->irrAmount;
    }

    public function greaterThan( self $other ): bool {
        $this->assertSameCurrency( $other );
        return $this->irrAmount > $other->irrAmount;
    }

    /**
     * @return array{amountIrr: int, amountIrtRounded: int, remainderIrr: int, currency: string}
     */
    public function toArray( int $roundingMode = self::ROUND_HALF_UP ): array {
        return [
            'amountIrr'        => $this->irrAmount,
            'amountIrtRounded' => $this->toTomanRounded( $roundingMode ),
            'remainderIrr'     => $this->toTomanRemainderRial(),
            'currency'         => $this->currency,
        ];
    }

    private function assertSameCurrency( self $other ): void {
        if ( $this->currency !== $other->currency ) {
            throw new \InvalidArgumentException( sprintf( 'Currency mismatch: %s vs %s.', esc_html( $this->currency ), esc_html( $other->currency ) ) );
        }
    }

    private static function dividePositiveInt( int $numerator, int $divisor, int $roundingMode ): int {
        $quotient  = intdiv( $numerator, $divisor );
        $remainder = $numerator % $divisor;
        if ( 0 === $remainder || self::ROUND_DOWN === $roundingMode ) {
            return $quotient;
        }

        $twiceRemainder = $remainder * 2;
        if ( self::ROUND_HALF_UP === $roundingMode ) {
            return ( $twiceRemainder >= $divisor ) ? $quotient + 1 : $quotient;
        }
        if ( self::ROUND_HALF_EVEN === $roundingMode ) {
            if ( $twiceRemainder > $divisor ) {
                return $quotient + 1;
            }
            if ( $twiceRemainder === $divisor && ( $quotient % 2 ) !== 0 ) {
                return $quotient + 1;
            }
            return $quotient;
        }

        throw new \InvalidArgumentException( sprintf( 'Unsupported rounding mode: %d', (int) $roundingMode ) );
    }
}

}
