<?php
namespace Carmilla\Core\Payment;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( __NAMESPACE__ . '\PaymentPolicyRouter', false ) ) {

/**
 * Product & Distribution-Platform Payment Policy Router.
 *
 * Enforces commercial/app-store rules for `physical`, `live` (1:1 consultation / booking),
 * `digital` (courses, automated tests, downloads), and `mixed` baskets across all channels
 * (`web`, `pwa`, `android_direct`, `android_play`, `ios_appstore`, `desktop`).
 *
 * Key invariants (`ADR-039 §4.1` & Google Play Payments policy):
 * - External IPG/BNPL/Direct-PSP gateways on `android_play` and `ios_appstore` are BLOCKED
 *   for pure `DIGITAL` baskets (routed to Store Billing / IAP or consumption-only).
 * - Mixed baskets containing `DIGITAL` alongside `PHYSICAL` or `LIVE` on `android_play` /
 *   `ios_appstore` require deterministic basket splitting (`SPLIT_REQUIRED` + `splitGroups`).
 * - Pure `LIVE` (1:1 consultation / real-world booking) remains externally payable on
 *   `android_play` with `playReviewRequired = true`.
 * - Cash on Delivery (`cod`) is permitted ONLY on pure `PHYSICAL` baskets.
 * - Server classification reads authoritative `WC_Order` items (never trusts forged client hints).
 *
 * Part of Task P05-PAYMENT-CODE-020.
 */
final class PaymentPolicyRouter {

    public const KIND_PHYSICAL = 'physical';
    public const KIND_LIVE     = 'live';
    public const KIND_DIGITAL  = 'digital';

    public const BASKET_EMPTY               = 'EMPTY';
    public const BASKET_PHYSICAL            = 'PHYSICAL';
    public const BASKET_LIVE                = 'LIVE';
    public const BASKET_DIGITAL             = 'DIGITAL';
    public const BASKET_MIXED_PHYSICAL_LIVE = 'MIXED_PHYSICAL_LIVE';
    public const BASKET_MIXED_WITH_DIGITAL  = 'MIXED_WITH_DIGITAL';

    public const PLATFORM_WEB            = 'web';
    public const PLATFORM_PWA            = 'pwa';
    public const PLATFORM_ANDROID_DIRECT = 'android_direct';
    public const PLATFORM_ANDROID_PLAY   = 'android_play';
    public const PLATFORM_IOS_APPSTORE   = 'ios_appstore';
    public const PLATFORM_DESKTOP        = 'desktop';

    public const ROUTE_EXTERNAL_CHECKOUT    = 'EXTERNAL_CHECKOUT';
    public const ROUTE_STORE_OR_CONSUMPTION = 'STORE_BILLING_OR_CONSUMPTION_ONLY';
    public const ROUTE_SPLIT_REQUIRED       = 'SPLIT_REQUIRED';

    /** @var string[] */
    public const EXTERNAL_GATEWAY_PROVIDERS = [
        'zarinpal',
        'digipay',
        'snapppay',
        'direct_psp',
        'carmilla_wallet',
    ];

    public static function normalize_platform( ?string $raw ): string {
        $val = strtolower( trim( (string) $raw ) );
        $val = str_replace( [ '-', ' ' ], '_', $val );

        if ( in_array( $val, [ 'play', 'google_play', 'googleplay', 'android_play', 'play_store' ], true ) ) {
            return self::PLATFORM_ANDROID_PLAY;
        }
        if ( in_array( $val, [ 'android', 'android_direct', 'sideload', 'bazaar', 'myket', 'apk' ], true ) ) {
            return self::PLATFORM_ANDROID_DIRECT;
        }
        if ( in_array( $val, [ 'ios', 'ios_appstore', 'appstore', 'app_store', 'iphone', 'ipad' ], true ) ) {
            return self::PLATFORM_IOS_APPSTORE;
        }
        if ( in_array( $val, [ 'pwa', 'web_pwa', 'webapp' ], true ) ) {
            return self::PLATFORM_PWA;
        }
        if ( in_array( $val, [ 'desktop', 'jvm', 'windows', 'macos', 'linux' ], true ) ) {
            return self::PLATFORM_DESKTOP;
        }
        return self::PLATFORM_WEB;
    }

    public static function normalize_item_kind( ?string $raw ): string {
        $val = strtolower( trim( (string) $raw ) );
        $val = str_replace( [ '-', ' ' ], '_', $val );

        if ( in_array( $val, [ 'live', 'live_consultation', 'consultation', 'appointment', 'booking', 'session', 'clinic_booking', 'clinic_consultation' ], true ) ) {
            return self::KIND_LIVE;
        }
        if ( in_array( $val, [ 'digital', 'course', 'academy', 'ebook', 'video', 'download', 'downloadable', 'virtual', 'psych_test', 'test', 'membership' ], true ) ) {
            return self::KIND_DIGITAL;
        }
        return self::KIND_PHYSICAL;
    }

    /**
     * Extracts canonical basket item descriptors directly from an authoritative `WC_Order`.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function extract_order_items( \WC_Order $order ): array {
        $items         = [];
        $order_kind    = (string) $order->get_meta( '_carmilla_item_kind', true );
        $order_appt    = (int) $order->get_meta( '_carmilla_appointment_id', true );
        $order_courses = $order->get_meta( '_carmilla_course_ids', true );
        $has_order_crs = is_array( $order_courses ) && ! empty( $order_courses );

        foreach ( $order->get_items( [ 'line_item', 'fee' ] ) as $item ) {
            if ( ! is_object( $item ) || ! method_exists( $item, 'get_name' ) ) {
                continue;
            }
            $item_id   = method_exists( $item, 'get_id' ) ? (int) $item->get_id() : 0;
            $prod_id   = method_exists( $item, 'get_product_id' ) ? (int) $item->get_product_id() : 0;
            $name      = (string) $item->get_name();
            $meta_kind = method_exists( $item, 'get_meta' ) ? (string) $item->get_meta( '_carmilla_item_kind', true ) : '';
            $item_appt = method_exists( $item, 'get_meta' ) ? (int) $item->get_meta( '_carmilla_appointment_id', true ) : 0;
            $item_test = method_exists( $item, 'get_meta' ) ? (string) $item->get_meta( '_carmilla_psych_test_id', true ) : '';
            $item_crs  = method_exists( $item, 'get_meta' ) ? (int) $item->get_meta( '_carmilla_course_id', true ) : 0;

            $resolved_kind = '';
            if ( '' !== trim( $meta_kind ) ) {
                $resolved_kind = self::normalize_item_kind( $meta_kind );
            } elseif ( $item_appt > 0 || $order_appt > 0 ) {
                $resolved_kind = self::KIND_LIVE;
            } elseif ( $item_crs > 0 || '' !== trim( $item_test ) ) {
                $resolved_kind = self::KIND_DIGITAL;
            } elseif ( method_exists( $item, 'get_product' ) ) {
                $product = $item->get_product();
                if ( $product instanceof \WC_Product ) {
                    $p_meta_kind = (string) $product->get_meta( '_carmilla_item_kind', true );
                    if ( '' !== trim( $p_meta_kind ) ) {
                        $resolved_kind = self::normalize_item_kind( $p_meta_kind );
                    } elseif ( self::product_matches_course_or_test( $product ) ) {
                        $resolved_kind = self::KIND_DIGITAL;
                    } elseif ( $product->is_virtual() || $product->is_downloadable() ) {
                        $resolved_kind = self::KIND_DIGITAL;
                    }
                }
            }

            if ( '' === $resolved_kind ) {
                if ( '' !== trim( $order_kind ) ) {
                    $resolved_kind = self::normalize_item_kind( $order_kind );
                } elseif ( $has_order_crs ) {
                    $resolved_kind = self::KIND_DIGITAL;
                } else {
                    $resolved_kind = self::KIND_PHYSICAL;
                }
            }

            $items[] = [
                'id'        => $prod_id > 0 ? $prod_id : $item_id,
                'lineId'    => $item_id,
                'name'      => $name,
                'kind'      => $resolved_kind,
                'qty'       => method_exists( $item, 'get_quantity' ) ? max( 1, (int) $item->get_quantity() ) : 1,
            ];
        }

        // Handle explicit appointment/course orders created cleanly via fee or custom items without product lines.
        if ( empty( $items ) ) {
            if ( $order_appt > 0 || 'live' === strtolower( trim( $order_kind ) ) ) {
                $items[] = [
                    'id'     => $order_appt > 0 ? $order_appt : (int) $order->get_id(),
                    'lineId' => 1,
                    'name'   => sprintf( 'نوبت مشاوره #%d', (int) $order->get_id() ),
                    'kind'   => self::KIND_LIVE,
                    'qty'    => 1,
                ];
            } elseif ( $has_order_crs || 'digital' === strtolower( trim( $order_kind ) ) ) {
                $items[] = [
                    'id'     => (int) $order->get_id(),
                    'lineId' => 1,
                    'name'   => sprintf( 'محصول دیجیتال #%d', (int) $order->get_id() ),
                    'kind'   => self::KIND_DIGITAL,
                    'qty'    => 1,
                ];
            }
        }

        return $items;
    }

    /**
     * Classifies a normalized basket item array into canonical `PHYSICAL` / `LIVE` / `DIGITAL` / mixed buckets.
     *
     * @param array<int, array<string, mixed>> $items
     * @return array<string, mixed>
     */
    public static function classify_basket( array $items ): array {
        $physical = [];
        $live     = [];
        $digital  = [];

        foreach ( $items as $idx => $item ) {
            if ( ! is_array( $item ) ) {
                continue;
            }
            $kind       = self::normalize_item_kind( (string) ( $item['kind'] ?? $item['itemKind'] ?? $item['type'] ?? self::KIND_PHYSICAL ) );
            $normalized = [
                'id'     => (int) ( $item['id'] ?? $item['productId'] ?? ( $idx + 1 ) ),
                'lineId' => (int) ( $item['lineId'] ?? ( $idx + 1 ) ),
                'name'   => sanitize_text_field( (string) ( $item['name'] ?? '' ) ),
                'kind'   => $kind,
                'qty'    => max( 1, (int) ( $item['qty'] ?? $item['quantity'] ?? 1 ) ),
            ];

            if ( self::KIND_LIVE === $kind ) {
                $live[] = $normalized;
            } elseif ( self::KIND_DIGITAL === $kind ) {
                $digital[] = $normalized;
            } else {
                $physical[] = $normalized;
            }
        }

        $has_p = ! empty( $physical );
        $has_l = ! empty( $live );
        $has_d = ! empty( $digital );

        if ( ! $has_p && ! $has_l && ! $has_d ) {
            $basket_kind = self::BASKET_EMPTY;
        } elseif ( $has_d && ( $has_p || $has_l ) ) {
            $basket_kind = self::BASKET_MIXED_WITH_DIGITAL;
        } elseif ( $has_p && $has_l ) {
            $basket_kind = self::BASKET_MIXED_PHYSICAL_LIVE;
        } elseif ( $has_d ) {
            $basket_kind = self::BASKET_DIGITAL;
        } elseif ( $has_l ) {
            $basket_kind = self::BASKET_LIVE;
        } else {
            $basket_kind = self::BASKET_PHYSICAL;
        }

        return [
            'basketKind' => $basket_kind,
            'counts'     => [
                'physical' => count( $physical ),
                'live'     => count( $live ),
                'digital'  => count( $digital ),
                'total'    => count( $physical ) + count( $live ) + count( $digital ),
            ],
            'splitGroups' => [
                'externalEligible'            => array_merge( $physical, $live ),
                'storeBillingOrConsumptionOnly' => $digital,
            ],
        ];
    }

    /**
     * Converts a synthetic `basketKind` hint (only when no `WC_Order` or explicit `items` exist) into classification.
     *
     * @return array<string, mixed>
     */
    public static function classify_hint_kind( string $hint ): array {
        $u = strtoupper( trim( str_replace( '-', '_', $hint ) ) );
        switch ( $u ) {
            case self::BASKET_LIVE:
                return self::classify_basket( [ [ 'id' => 1, 'name' => 'Live item', 'kind' => self::KIND_LIVE ] ] );
            case self::BASKET_DIGITAL:
                return self::classify_basket( [ [ 'id' => 1, 'name' => 'Digital item', 'kind' => self::KIND_DIGITAL ] ] );
            case self::BASKET_MIXED_PHYSICAL_LIVE:
                return self::classify_basket( [
                    [ 'id' => 1, 'name' => 'Physical item', 'kind' => self::KIND_PHYSICAL ],
                    [ 'id' => 2, 'name' => 'Live item', 'kind' => self::KIND_LIVE ],
                ] );
            case 'MIXED':
            case self::BASKET_MIXED_WITH_DIGITAL:
                return self::classify_basket( [
                    [ 'id' => 1, 'name' => 'Physical item', 'kind' => self::KIND_PHYSICAL ],
                    [ 'id' => 2, 'name' => 'Digital item', 'kind' => self::KIND_DIGITAL ],
                ] );
            case self::BASKET_PHYSICAL:
            default:
                return self::classify_basket( [ [ 'id' => 1, 'name' => 'Physical item', 'kind' => self::KIND_PHYSICAL ] ] );
        }
    }

    /**
     * Evaluates payment policy for an authoritative `WC_Order`, explicit `items`, or `basketKind` hint.
     *
     * @param array<string, mixed> $args Keys: `order` (\WC_Order), `items` (array), `basketKind` (string),
     *                                   `platform` (string), `providerId` (?string)
     * @return array<string, mixed>
     */
    public static function evaluate( array $args ): array {
        $platform = self::normalize_platform( isset( $args['platform'] ) ? (string) $args['platform'] : null );
        $provider = isset( $args['providerId'] ) ? strtolower( sanitize_key( (string) $args['providerId'] ) ) : '';

        if ( isset( $args['order'] ) && $args['order'] instanceof \WC_Order ) {
            $classified = self::classify_basket( self::extract_order_items( $args['order'] ) );
        } elseif ( isset( $args['items'] ) && is_array( $args['items'] ) && ! empty( $args['items'] ) ) {
            $classified = self::classify_basket( $args['items'] );
        } elseif ( ! empty( $args['basketKind'] ) && is_string( $args['basketKind'] ) ) {
            $classified = self::classify_hint_kind( $args['basketKind'] );
        } else {
            // Default backwards-compatible safe baseline when evaluating generic checkout without items.
            $classified = self::classify_hint_kind( self::BASKET_PHYSICAL );
        }

        $basket_kind  = (string) $classified['basketKind'];
        $split_groups = (array) $classified['splitGroups'];
        $counts       = (array) $classified['counts'];

        $is_store_strict = in_array( $platform, [ self::PLATFORM_ANDROID_PLAY, self::PLATFORM_IOS_APPSTORE ], true );
        $cod_allowed     = ( self::BASKET_PHYSICAL === $basket_kind );
        $play_review     = false;
        $split_required  = false;
        $route           = self::ROUTE_EXTERNAL_CHECKOUT;
        $policy_code     = 'EXTERNAL_ALLOWED';
        $denied_reason   = null;

        if ( self::BASKET_EMPTY === $basket_kind ) {
            $route         = self::ROUTE_EXTERNAL_CHECKOUT;
            $policy_code   = 'EMPTY_BASKET';
            $denied_reason = 'سبد خرید خالی است و امکان بررسی سیاست پرداخت وجود ندارد.';
            $allowed_all   = false;
        } elseif ( $is_store_strict && self::BASKET_DIGITAL === $basket_kind ) {
            $route       = self::ROUTE_STORE_OR_CONSUMPTION;
            $policy_code = ( self::PLATFORM_ANDROID_PLAY === $platform )
                ? 'PLAY_BILLING_OR_CONSUMPTION_ONLY'
                : 'APP_STORE_IAP_OR_CONSUMPTION_ONLY';
            $denied_reason = 'محصولات دیجیتال در نسخهٔ فروشگاهی اپلیکیشن فقط از طریق پرداخت درون‌برنامه‌ای استور یا مصرف دسترسی خریداری‌شده در وب مجاز هستند.';
            $allowed_all   = false;
        } elseif ( $is_store_strict && self::BASKET_MIXED_WITH_DIGITAL === $basket_kind ) {
            $route          = self::ROUTE_SPLIT_REQUIRED;
            $split_required = true;
            $policy_code    = 'MIXED_BASKET_SPLIT_REQUIRED';
            $denied_reason  = 'سبد ترکیبی دارای محصول دیجیتال و کالا/نوبت در نسخهٔ استور باید تفکیک (Split) شود.';
            $allowed_all    = false;
        } else {
            $allowed_all = true;
            if ( self::PLATFORM_ANDROID_PLAY === $platform
                && in_array( $basket_kind, [ self::BASKET_LIVE, self::BASKET_MIXED_PHYSICAL_LIVE ], true )
            ) {
                $play_review = true;
                $policy_code = 'EXTERNAL_WITH_PLAY_LIVE_REVIEW';
            } elseif ( self::PLATFORM_IOS_APPSTORE === $platform
                && in_array( $basket_kind, [ self::BASKET_LIVE, self::BASKET_MIXED_PHYSICAL_LIVE ], true )
            ) {
                $play_review = true;
                $policy_code = 'EXTERNAL_WITH_STORE_LIVE_REVIEW';
            }
        }

        $allowed_providers = $allowed_all ? self::EXTERNAL_GATEWAY_PROVIDERS : [];
        if ( $cod_allowed && self::BASKET_EMPTY !== $basket_kind ) {
            $allowed_providers[] = 'cod';
        }

        $blocked_providers = [];
        foreach ( array_merge( self::EXTERNAL_GATEWAY_PROVIDERS, [ 'cod' ] ) as $cand ) {
            if ( ! in_array( $cand, $allowed_providers, true ) ) {
                $blocked_providers[] = $cand;
            }
        }

        $provider_allowed = $allowed_all;
        $effective_code   = $policy_code;
        $effective_reason = $denied_reason;

        if ( '' !== $provider ) {
            if ( 'cod' === $provider && ! $cod_allowed ) {
                $provider_allowed = false;
                $effective_code   = 'COD_PHYSICAL_ONLY';
                $effective_reason = 'پرداخت در محل (COD) فقط برای سفارش‌های صرفاً فیزیکی مجاز است.';
            } else {
                $provider_allowed = in_array( $provider, $allowed_providers, true );
            }
        }

        return [
            'allowed'            => $provider_allowed,
            'externalAllowed'    => $allowed_all,
            'policyCode'         => $effective_code,
            'basketKind'         => $basket_kind,
            'platform'           => $platform,
            'paymentRoute'       => $route,
            'splitRequired'      => $split_required,
            'splitGroups'        => $split_groups,
            'playReviewRequired' => $play_review,
            'codAllowed'         => $cod_allowed,
            'allowedProviders'   => array_values( $allowed_providers ),
            'blockedProviders'   => array_values( $blocked_providers ),
            'deniedReason'       => $effective_reason,
            'counts'             => $counts,
        ];
    }

    /**
     * Filters/annotates `ProviderCapabilityRegistry::get_checkout_methods_view()` output with active basket policy.
     *
     * @param array<string, array<string, mixed>> $methods_view
     * @param array<string, mixed>                $policy
     * @return array<string, array<string, mixed>>
     */
    public static function apply_to_methods_view( array $methods_view, array $policy ): array {
        $allowed_providers = (array) ( $policy['allowedProviders'] ?? [] );
        $policy_code       = (string) ( $policy['policyCode'] ?? 'EXTERNAL_ALLOWED' );
        $denied_reason     = isset( $policy['deniedReason'] ) && is_string( $policy['deniedReason'] )
            ? $policy['deniedReason']
            : null;
        $play_review       = ! empty( $policy['playReviewRequired'] );

        foreach ( $methods_view as $pid => $meta ) {
            $permitted = in_array( (string) $pid, $allowed_providers, true );
            $meta['policyAllowed']      = $permitted;
            $meta['policyCode']         = $permitted ? $policy_code : ( 'cod' === $pid ? 'COD_PHYSICAL_ONLY' : $policy_code );
            $meta['playReviewRequired'] = $permitted && $play_review;

            if ( ! $permitted ) {
                $meta['available']        = false;
                $meta['disabled']         = true;
                $meta['hideInCustomerUi'] = true;
                if ( null !== $denied_reason && empty( $meta['disabledReason'] ) ) {
                    $meta['disabledReason'] = $denied_reason;
                }
            }
            $methods_view[ $pid ] = $meta;
        }

        return $methods_view;
    }

    private static function product_matches_course_or_test( \WC_Product $product ): bool {
        $slug = (string) $product->get_slug();
        if ( '' === $slug || ! function_exists( 'get_posts' ) ) {
            return false;
        }
        $linked_courses = get_posts( [
            'post_type'      => 'cb_course',
            'post_status'    => 'publish',
            'meta_key'       => 'cb_product_slug',
            'meta_value'     => $slug,
            'fields'         => 'ids',
            'posts_per_page' => 1,
        ] );
        if ( ! empty( $linked_courses ) ) {
            return true;
        }
        $linked_tests = get_posts( [
            'post_type'      => 'cb_psych_test',
            'post_status'    => 'publish',
            'meta_key'       => 'cb_product_slug',
            'meta_value'     => $slug,
            'fields'         => 'ids',
            'posts_per_page' => 1,
        ] );
        return ! empty( $linked_tests );
    }
}

}
