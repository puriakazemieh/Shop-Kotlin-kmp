<?php
namespace Carmilla\Core\Payment;

use Carmilla\Core\Catalog\CapabilityResolver;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( __NAMESPACE__ . '\ProviderCapabilityRegistry', false ) ) {

/**
 * Capability-Driven Payment Provider Registry (Orthogonal to SKU Licensing).
 *
 * Separates Layer 1 (Domain SKU entitlement via CapabilityResolver) from Layer 2
 * (Per-provider release gates, server secret presence, and supported operations).
 * Unsupported, unentitled, unconfigured, or unapproved providers stay hidden/disabled.
 * Never exposes merchant secrets or private credentials to UI, REST, or Blocks.
 *
 * Part of Task P05-PAYMENT-CODE-004 (ADR-039 §4).
 */
final class ProviderCapabilityRegistry {

    public const OPTION_SECRETS        = 'carmilla_payment_secrets';
    public const OPTION_PROVIDER_GATES = 'carmilla_payment_provider_gates';

    /**
     * Baseline provider catalog matching ADR-039 §4.2.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function get_base_catalog(): array {
        return [
            'zarinpal' => [
                'id'               => 'zarinpal',
                'title'            => 'درگاه پرداخت زرین‌پال',
                'category'         => 'ipg',
                'required_feature' => 'commerce.payment',
                'default_gate'     => 'PASSED',
                'supports'         => [
                    'create'         => true,
                    'verify'         => true,
                    'query'          => true,
                    'reverse'        => false,
                    'refund'         => false,
                    'partial_refund' => false,
                    'deliver'        => false,
                    'settlement'     => true,
                ],
                'secret_keys' => [ 'merchant_id' ],
            ],
            'carmilla_wallet' => [
                'id'               => 'carmilla_wallet',
                'title'            => 'کیف پول کارمیلا',
                'category'         => 'wallet',
                'required_feature' => 'commerce.wallet',
                'default_gate'     => 'DISABLED',
                'supports'         => [
                    'create'         => false,
                    'verify'         => false,
                    'query'          => true,
                    'reverse'        => false,
                    'refund'         => false,
                    'partial_refund' => false,
                    'deliver'        => false,
                    'settlement'     => true,
                ],
                'secret_keys' => [],
            ],
            'digipay' => [
                'id'               => 'digipay',
                'title'            => 'پرداخت اعتباری دیجی‌پی (BNPL)',
                'category'         => 'bnpl',
                'required_feature' => 'commerce.payment',
                'default_gate'     => 'DISABLED',
                'supports'         => [
                    'create'         => true,
                    'verify'         => true,
                    'query'          => true,
                    'reverse'        => false,
                    'refund'         => true,
                    'partial_refund' => false,
                    'deliver'        => true,
                    'settlement'     => true,
                ],
                'secret_keys' => [ 'client_id', 'client_secret' ],
            ],
            'snapppay' => [
                'id'               => 'snapppay',
                'title'            => 'پرداخت اقساطی اسنپ‌پی (BNPL)',
                'category'         => 'bnpl',
                'required_feature' => 'commerce.payment',
                'default_gate'     => 'DISABLED',
                'supports'         => [
                    'create'         => true,
                    'verify'         => true,
                    'query'          => true,
                    'reverse'        => true,
                    'refund'         => true,
                    'partial_refund' => true,
                    'deliver'        => true,
                    'settlement'     => true,
                ],
                'secret_keys' => [ 'client_id', 'client_secret' ],
            ],
            'direct_psp' => [
                'id'               => 'direct_psp',
                'title'            => 'درگاه مستقیم بانکی (PSP)',
                'category'         => 'psp',
                'required_feature' => 'commerce.payment',
                'default_gate'     => 'DISABLED',
                'supports'         => [
                    'create'         => true,
                    'verify'         => true,
                    'query'          => true,
                    'reverse'        => true,
                    'refund'         => false,
                    'partial_refund' => false,
                    'deliver'        => false,
                    'settlement'     => true,
                ],
                'secret_keys' => [ 'terminal_id', 'merchant_key' ],
            ],
        ];
    }

    /**
     * Resolves safe, secret-free capability state for all payment providers.
     *
     * @param array<string, mixed> $context Optional checkout context ('woocommerce_active', etc.)
     * @return array<string, array<string, mixed>>
     */
    public static function get_checkout_methods_view( array $context = [] ): array {
        $catalog        = self::get_base_catalog();
        $gates_opt      = function_exists( 'get_option' ) ? get_option( self::OPTION_PROVIDER_GATES, [] ) : [];
        $gates_opt      = is_array( $gates_opt ) ? $gates_opt : [];
        $secrets_opt    = function_exists( 'get_option' ) ? get_option( self::OPTION_SECRETS, [] ) : [];
        $secrets_opt    = is_array( $secrets_opt ) ? $secrets_opt : [];

        $matrix_args = [];
        if ( array_key_exists( 'woocommerce_active', $context ) ) {
            $matrix_args['environment'] = [ 'woocommerce_active' => (bool) $context['woocommerce_active'] ];
        } else {
            // Method availability itself evaluates WooCommerce separately or inherits true in unit contexts when WC_Payment_Gateway is present
            $matrix_args['environment'] = [ 'woocommerce_active' => true ];
        }

        $out = [];
        foreach ( $catalog as $provider_id => $meta ) {
            $req_feature    = (string) $meta['required_feature'];
            $domain_active  = class_exists( CapabilityResolver::class )
                ? CapabilityResolver::is_feature_active( $req_feature, $matrix_args )
                : false;

            $gate_override  = isset( $gates_opt[ $provider_id ] ) && is_array( $gates_opt[ $provider_id ] ) ? $gates_opt[ $provider_id ] : [];
            $gate_status    = strtoupper( (string) ( $gate_override['gateStatus'] ?? $meta['default_gate'] ) );

            $supports = $meta['supports'];
            if ( array_key_exists( 'refund_supported', $gate_override ) ) {
                $supports['refund'] = (bool) $gate_override['refund_supported'];
            }
            if ( array_key_exists( 'partial_refund_supported', $gate_override ) ) {
                $supports['partial_refund'] = (bool) $gate_override['partial_refund_supported'];
            }
            if ( array_key_exists( 'reverse_supported', $gate_override ) ) {
                $supports['reverse'] = (bool) $gate_override['reverse_supported'];
            }

            $configured = self::has_required_secrets( $provider_id, (array) $meta['secret_keys'], $secrets_opt );

            $disabled_reason = null;
            if ( ! $domain_active ) {
                $disabled_reason = 'قابلیت پرداخت در مجوز یا تنظیمات سایت فعال نیست.';
            } elseif ( 'PASSED' !== $gate_status ) {
                $disabled_reason = 'گیت انتشار این روش پرداخت هنوز تأیید نشده است.';
            } elseif ( ! $configured ) {
                $disabled_reason = 'اطلاعات پذیرنده این درگاه در سرور پیکربندی نشده است.';
            } elseif ( 'snapppay' === $provider_id && ! self::is_snapppay_contract_profile_verified( $gate_override ) ) {
                $disabled_reason = 'پروفایل قرارداد رسمی اسنپ‌پی (contractProfile) هنوز تأیید نشده است.';
            }

            $available = ( null === $disabled_reason );

            $out[ $provider_id ] = [
                'id'               => $provider_id,
                'title'            => (string) $meta['title'],
                'category'         => (string) $meta['category'],
                'domainActive'     => $domain_active,
                'gateStatus'       => $gate_status,
                'configured'       => $configured,
                'available'        => $available,
                'disabled'         => ! $available,
                'hideInCustomerUi' => ! $available,
                'disabledReason'   => $disabled_reason,
                'supports'         => $supports,
            ];
        }

        return $out;
    }

    public static function is_method_available( string $provider_id, array $context = [] ): bool {
        $view = self::get_checkout_methods_view( $context );
        return ! empty( $view[ $provider_id ]['available'] );
    }

    public static function supports( string $provider_id, string $operation, array $context = [] ): bool {
        $view = self::get_checkout_methods_view( $context );
        if ( empty( $view[ $provider_id ]['domainActive'] ) || 'PASSED' !== ( $view[ $provider_id ]['gateStatus'] ?? '' ) ) {
            return false;
        }
        return ! empty( $view[ $provider_id ]['supports'][ $operation ] );
    }

    /**
     * @param string[]             $required_keys
     * @param array<string, mixed> $secrets_opt
     */
    private static function has_required_secrets( string $provider_id, array $required_keys, array $secrets_opt ): bool {
        if ( empty( $required_keys ) ) {
            return true;
        }
        $provider_secrets = isset( $secrets_opt[ $provider_id ] ) && is_array( $secrets_opt[ $provider_id ] )
            ? $secrets_opt[ $provider_id ]
            : [];
        foreach ( $required_keys as $k ) {
            if ( '' === trim( (string) ( $provider_secrets[ $k ] ?? '' ) ) ) {
                return false;
            }
        }
        return true;
    }

    /**
     * Enforces P05-PAYMENT-CODE-017 rule: SnappPay remains disabled unless contractProfile is explicitly verified.
     *
     * @param array<string, mixed> $gate_override
     */
    private static function is_snapppay_contract_profile_verified( array $gate_override ): bool {
        if ( array_key_exists( 'contractProfileVerified', $gate_override ) ) {
            return (bool) $gate_override['contractProfileVerified'];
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
}

}
