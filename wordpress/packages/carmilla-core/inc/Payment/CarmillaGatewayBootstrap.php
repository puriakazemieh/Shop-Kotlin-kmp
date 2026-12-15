<?php
namespace Carmilla\Core\Payment;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( __NAMESPACE__ . '\CarmillaGatewayBootstrap', false ) ) {

/**
 * Shared Idempotent WooCommerce Gateway & Checkout Blocks Registrar.
 *
 * Ensures Theme-only, Plugin-only, and Co-install hosts share one registration path
 * without duplicating gateway hooks or activating legacy unsafe Wallet gateways.
 *
 * Part of Task P05-PAYMENT-CODE-004 (ADR-039 §2.1).
 */
final class CarmillaGatewayBootstrap {

    private static bool $initialized = false;

    public static function init(): void {
        self::ensure_gateway_classes();

        if ( self::$initialized ) {
            return;
        }
        self::$initialized = true;

        if ( function_exists( 'add_filter' ) ) {
            add_filter( 'woocommerce_payment_gateways', [ self::class, 'filter_woocommerce_gateways' ], 20 );
        }
        if ( function_exists( 'add_action' ) ) {
            add_action( 'woocommerce_loaded', [ self::class, 'ensure_gateway_classes' ] );
            add_action( 'woocommerce_blocks_payment_method_type_registration', [ self::class, 'register_blocks_methods' ] );
        }
    }

    public static function ensure_gateway_classes(): void {
        if ( class_exists( 'WC_Payment_Gateway' ) && ! class_exists( __NAMESPACE__ . '\AbstractCarmillaWooGateway', false ) ) {
            $path = __DIR__ . '/AbstractCarmillaWooGateway.php';
            if ( file_exists( $path ) ) {
                require_once $path;
            }
        }
        if ( class_exists( __NAMESPACE__ . '\AbstractCarmillaWooGateway', false ) && ! class_exists( __NAMESPACE__ . '\WC_Gateway_Carmilla_ZarinPal', false ) ) {
            $zp_path = __DIR__ . '/WC_Gateway_Carmilla_ZarinPal.php';
            if ( file_exists( $zp_path ) ) {
                require_once $zp_path;
            }
        }
        if ( class_exists( __NAMESPACE__ . '\AbstractCarmillaWooGateway', false ) && ! class_exists( __NAMESPACE__ . '\WC_Gateway_Carmilla_DigiPay', false ) ) {
            $dp_path = __DIR__ . '/WC_Gateway_Carmilla_DigiPay.php';
            if ( file_exists( $dp_path ) ) {
                require_once $dp_path;
            }
        }
        if ( class_exists( __NAMESPACE__ . '\AbstractCarmillaWooGateway', false ) && ! class_exists( __NAMESPACE__ . '\WC_Gateway_Carmilla_SnappPay', false ) ) {
            $sp_path = __DIR__ . '/WC_Gateway_Carmilla_SnappPay.php';
            if ( file_exists( $sp_path ) ) {
                require_once $sp_path;
            }
        }
        if ( class_exists( __NAMESPACE__ . '\AbstractCarmillaWooGateway', false ) && ! class_exists( __NAMESPACE__ . '\WC_Gateway_Carmilla_DirectPsp', false ) ) {
            $dp_psp_path = __DIR__ . '/WC_Gateway_Carmilla_DirectPsp.php';
            if ( file_exists( $dp_psp_path ) ) {
                require_once $dp_psp_path;
            }
        }
        if ( class_exists( '\Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType' )
            && ! class_exists( __NAMESPACE__ . '\CarmillaWooBlocksSupport', false ) ) {
            $path = __DIR__ . '/CarmillaWooBlocksSupport.php';
            if ( file_exists( $path ) ) {
                require_once $path;
            }
        }
    }

    /**
     * Filters WooCommerce gateways, preserving existing ones and registering only active provider adapters.
     *
     * @param array<int, mixed> $gateways
     * @return array<int, mixed>
     */
    public static function filter_woocommerce_gateways( array $gateways ): array {
        self::ensure_gateway_classes();

        /**
         * Extension point for concrete Phase 05 gateway classes (e.g. ZarinPal in P05-PAYMENT-CODE-010).
         * Capability-disabled providers must remain filtered out or return is_available() === false.
         */
        $default_gateways = [];
        if ( class_exists( __NAMESPACE__ . '\WC_Gateway_Carmilla_ZarinPal', false ) ) {
            $default_gateways[] = new WC_Gateway_Carmilla_ZarinPal();
        }
        if ( class_exists( __NAMESPACE__ . '\WC_Gateway_Carmilla_DigiPay', false ) ) {
            $default_gateways[] = new WC_Gateway_Carmilla_DigiPay();
        }
        if ( class_exists( __NAMESPACE__ . '\WC_Gateway_Carmilla_SnappPay', false ) ) {
            $default_gateways[] = new WC_Gateway_Carmilla_SnappPay();
        }
        if ( class_exists( __NAMESPACE__ . '\WC_Gateway_Carmilla_DirectPsp', false ) ) {
            $default_gateways[] = new WC_Gateway_Carmilla_DirectPsp();
        }

        $carmilla_gateways = function_exists( 'apply_filters' )
            ? (array) apply_filters( 'carmilla_registered_woo_gateways', $default_gateways )
            : $default_gateways;

        foreach ( $carmilla_gateways as $gw ) {
            if ( is_object( $gw ) && method_exists( $gw, 'is_available' ) && ! $gw->is_available() ) {
                continue;
            }
            $gateways[] = $gw;
        }
        return $gateways;
    }

    /**
     * Registers capability-driven Blocks payment methods once Woo Blocks initializes.
     *
     * @param object $registry
     */
    public static function register_blocks_methods( $registry ): void {
        self::ensure_gateway_classes();
        if ( ! class_exists( __NAMESPACE__ . '\CarmillaWooBlocksSupport', false ) || ! is_object( $registry ) || ! method_exists( $registry, 'register' ) ) {
            return;
        }
        $defaults = [
            new CarmillaWooBlocksSupport( 'zarinpal', 'درگاه پرداخت زرین‌پال' ),
            new CarmillaWooBlocksSupport( 'digipay', 'پرداخت اعتباری دیجی‌پی (BNPL)' ),
            new CarmillaWooBlocksSupport( 'snapppay', 'پرداخت اقساطی اسنپ‌پی (BNPL)' ),
            new CarmillaWooBlocksSupport( 'direct_psp', 'درگاه مستقیم بانکی سامان (SEP)' ),
        ];
        $blocks = function_exists( 'apply_filters' )
            ? (array) apply_filters( 'carmilla_registered_blocks_methods', $defaults )
            : $defaults;
        foreach ( $blocks as $method_support ) {
            if ( $method_support instanceof CarmillaWooBlocksSupport ) {
                $registry->register( $method_support );
            }
        }
    }

    public static function reset_state(): void {
        self::$initialized = false;
    }
}

}
