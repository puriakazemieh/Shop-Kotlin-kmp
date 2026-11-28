<?php
namespace Carmilla\Core\Storefront;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( __NAMESPACE__ . '\StorefrontDesignContract', false ) ) {

/**
 * Versioned Storefront Design & Parity Contract (Kotlin <-> Theme <-> PWA).
 *
 * Aligns CSS design tokens, RTL typography/spacing, responsive breakpoints
 * (600px / 840px / 1200px), semantic states (ready/loading/empty/error/feature-off),
 * price/stock semantics, and explicit native-only exceptions without embedding KMP
 * or coupling Theme to Bridge.
 *
 * Part of Task P04-STOREFRONT-CODE-049.
 */
class StorefrontDesignContract {

	public const CONTRACT_VERSION = 1;

	public const STATES = [ 'ready', 'loading', 'empty', 'error', 'feature-off' ];

	/**
	 * Returns the versioned storefront design & parity contract.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_contract(): array {
		return [
			'contractVersion' => self::CONTRACT_VERSION,
			'direction'       => 'rtl',
			'locale'          => 'fa-IR',
			'surfaces'        => [ 'catalog', 'product', 'cart' ],
			'states'          => self::STATES,
			'tokens'          => [
				'colors' => [
					'accent'    => '#20305C',
					'bg'        => '#F6F5F1',
					'surface'   => '#FFFFFF',
					'ink'       => '#192038',
					'sale'      => '#D8453B',
					'ok'        => '#1F9D6B',
				],
				'spacing' => [
					'xs'  => '4px',
					'sm'  => '8px',
					'md'  => '12px',
					'lg'  => '16px',
					'xl'  => '24px',
					'xxl' => '32px',
				],
				'radius' => [
					'xs'     => '8px',
					'sm'     => '11px',
					'button' => '13px',
					'md'     => '16px',
					'lg'     => '22px',
					'full'   => '999px',
				],
				'typography' => [
					'family' => 'Vazirmatn',
					'scales' => [ 't-headline', 't-title', 't-body', 't-caption' ],
				],
				'breakpoints' => [
					'compactMaxPx'  => 599,
					'mediumMinPx'   => 600,
					'expandedMinPx' => 840,
					'wideMaxPx'     => 1200,
				],
			],
			'navigation' => [
				'catalog' => '/shop/',
				'product' => '/product/{slug}/',
				'cart'    => '/cart/',
			],
			'nativeExceptions' => [
				'biometricAuth' => 'Web Theme uses standard WordPress session/OTP; native biometric prompt is Android/iOS-only.',
				'pushChannel'   => 'Web Theme uses in-page notices; FCM/APNs push notifications are native-only.',
				'systemShare'   => 'Web Theme falls back to copy-link when navigator.share is unavailable.',
			],
		];
	}

	/**
	 * Normalizes product stock status into parity semantics matching Kotlin/PWA.
	 *
	 * @param array<string, mixed> $product
	 * @return array{code: string, label: string, purchasable: bool}
	 */
	public static function normalize_stock( array $product ): array {
		$raw   = strtolower( trim( (string) ( $product['stockStatus'] ?? $product['stock_status'] ?? 'instock' ) ) );
		$qty   = isset( $product['stockQuantity'] ) ? (int) $product['stockQuantity'] : null;

		if ( 'outofstock' === $raw || 'out_of_stock' === $raw || ( null !== $qty && $qty <= 0 ) ) {
			return [
				'code'        => 'OUT_OF_STOCK',
				'label'       => 'ناموجود',
				'purchasable' => false,
			];
		}

		if ( 'low_stock' === $raw || ( null !== $qty && $qty > 0 && $qty <= 3 ) ) {
			return [
				'code'        => 'LOW_STOCK',
				'label'       => 'تعداد محدود',
				'purchasable' => true,
			];
		}

		return [
			'code'        => 'IN_STOCK',
			'label'       => 'موجود',
			'purchasable' => true,
		];
	}

	/**
	 * Resolves surface state cleanly across ready/loading/empty/error/feature-off.
	 *
	 * @param array<string, mixed> $context
	 */
	public static function resolve_state( array $context, bool $has_items ): string {
		$explicit = strtolower( trim( (string) ( $context['state'] ?? '' ) ) );
		if ( in_array( $explicit, self::STATES, true ) ) {
			return $explicit;
		}
		if ( isset( $context['featureEnabled'] ) && false === $context['featureEnabled'] ) {
			return 'feature-off';
		}
		if ( ! empty( $context['error'] ) ) {
			return 'error';
		}
		if ( ! empty( $context['loading'] ) ) {
			return 'loading';
		}
		return $has_items ? 'ready' : 'empty';
	}
}

}
