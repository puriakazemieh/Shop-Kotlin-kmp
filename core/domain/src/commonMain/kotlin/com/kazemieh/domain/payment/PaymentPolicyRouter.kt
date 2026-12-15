package com.kazemieh.domain.payment

import kotlinx.serialization.Serializable

@Serializable
enum class PaymentItemKind {
    PHYSICAL,
    LIVE,
    DIGITAL;

    companion object {
        fun normalize(raw: String?): PaymentItemKind {
            val normalized = raw.orEmpty().trim().lowercase().replace('-', '_').replace(' ', '_')
            return when (normalized) {
                "live", "live_consultation", "consultation", "appointment", "booking", "session",
                "clinic_booking", "clinic_consultation" -> LIVE
                "digital", "course", "academy", "ebook", "video", "download", "downloadable",
                "virtual", "psych_test", "test", "membership" -> DIGITAL
                else -> PHYSICAL
            }
        }
    }
}

@Serializable
enum class DistributionChannel(val wireName: String) {
    WEB("web"),
    PWA("pwa"),
    ANDROID_DIRECT("android_direct"),
    ANDROID_PLAY("android_play"),
    IOS_APPSTORE("ios_appstore"),
    DESKTOP("desktop");

    val isStrictStorePolicy: Boolean
        get() = this == ANDROID_PLAY || this == IOS_APPSTORE

    companion object {
        fun normalize(raw: String?): DistributionChannel {
            val normalized = raw.orEmpty().trim().lowercase().replace('-', '_').replace(' ', '_')
            return when (normalized) {
                "play", "google_play", "googleplay", "android_play", "play_store" -> ANDROID_PLAY
                "android", "android_direct", "sideload", "bazaar", "myket", "apk" -> ANDROID_DIRECT
                "ios", "ios_appstore", "appstore", "app_store", "iphone", "ipad" -> IOS_APPSTORE
                "pwa", "web_pwa", "webapp" -> PWA
                "desktop", "jvm", "windows", "macos", "linux" -> DESKTOP
                else -> WEB
            }
        }
    }
}

@Serializable
enum class BasketKind {
    EMPTY,
    PHYSICAL,
    LIVE,
    DIGITAL,
    MIXED_PHYSICAL_LIVE,
    MIXED_WITH_DIGITAL
}

@Serializable
enum class PaymentRouteDecision {
    EXTERNAL_CHECKOUT,
    STORE_BILLING_OR_CONSUMPTION_ONLY,
    SPLIT_REQUIRED
}

@Serializable
enum class PaymentProviderKind(val wireId: String) {
    ZARINPAL("zarinpal"),
    DIGIPAY("digipay"),
    SNAPPPAY("snapppay"),
    DIRECT_PSP("direct_psp"),
    CARMILLA_WALLET("carmilla_wallet"),
    COD("cod");

    companion object {
        val EXTERNAL_PROVIDERS = listOf(ZARINPAL, DIGIPAY, SNAPPPAY, DIRECT_PSP, CARMILLA_WALLET)

        fun fromWireId(raw: String?): PaymentProviderKind? {
            val v = raw.orEmpty().trim().lowercase()
            return entries.firstOrNull { it.wireId == v }
        }
    }
}

@Serializable
data class PaymentPolicyItem(
    val id: Long,
    val name: String,
    val kind: PaymentItemKind,
    val qty: Int = 1
)

@Serializable
data class PaymentSplitGroups(
    val externalEligible: List<PaymentPolicyItem> = emptyList(),
    val storeBillingOrConsumptionOnly: List<PaymentPolicyItem> = emptyList()
)

@Serializable
data class PaymentPolicyEvaluation(
    val allowed: Boolean,
    val externalAllowed: Boolean,
    val policyCode: String,
    val basketKind: BasketKind,
    val channel: DistributionChannel,
    val paymentRoute: PaymentRouteDecision,
    val splitRequired: Boolean,
    val splitGroups: PaymentSplitGroups,
    val playReviewRequired: Boolean,
    val codAllowed: Boolean,
    val allowedProviders: List<PaymentProviderKind>,
    val blockedProviders: List<PaymentProviderKind>,
    val deniedReason: String? = null
)

/**
 * Product & Platform Payment Policy Router (`P05-PAYMENT-CODE-020`).
 *
 * Pure multiplatform rule engine matching WordPress Shared Core `PaymentPolicyRouter.php`:
 * - `PHYSICAL`: external gateways/BNPL/PSP + COD allowed on all channels.
 * - `LIVE` (1:1 consultation / booking): external gateways allowed on all channels (`playReviewRequired=true`
 *   on `ANDROID_PLAY` / `IOS_APPSTORE`); COD disallowed.
 * - `DIGITAL` (courses, digital downloads, automated tests): external checkout allowed on `WEB`/`PWA`/
 *   `ANDROID_DIRECT`/`DESKTOP`, blocked on `ANDROID_PLAY` (`PLAY_BILLING_OR_CONSUMPTION_ONLY`) and
 *   `IOS_APPSTORE` (`APP_STORE_IAP_OR_CONSUMPTION_ONLY`); COD disallowed.
 * - `MIXED_WITH_DIGITAL`: allowed in single external checkout on open web/direct channels, blocked with
 *   `SPLIT_REQUIRED` + `splitGroups` on `ANDROID_PLAY` & `IOS_APPSTORE`.
 */
object PaymentPolicyRouter {

    fun classifyBasket(items: List<PaymentPolicyItem>): Pair<BasketKind, PaymentSplitGroups> {
        val physical = items.filter { it.kind == PaymentItemKind.PHYSICAL }
        val live = items.filter { it.kind == PaymentItemKind.LIVE }
        val digital = items.filter { it.kind == PaymentItemKind.DIGITAL }

        val basketKind = when {
            physical.isEmpty() && live.isEmpty() && digital.isEmpty() -> BasketKind.EMPTY
            digital.isNotEmpty() && (physical.isNotEmpty() || live.isNotEmpty()) -> BasketKind.MIXED_WITH_DIGITAL
            physical.isNotEmpty() && live.isNotEmpty() -> BasketKind.MIXED_PHYSICAL_LIVE
            digital.isNotEmpty() -> BasketKind.DIGITAL
            live.isNotEmpty() -> BasketKind.LIVE
            else -> BasketKind.PHYSICAL
        }

        return basketKind to PaymentSplitGroups(
            externalEligible = physical + live,
            storeBillingOrConsumptionOnly = digital
        )
    }

    fun evaluate(
        items: List<PaymentPolicyItem>,
        channel: DistributionChannel,
        provider: PaymentProviderKind? = null
    ): PaymentPolicyEvaluation {
        val (basketKind, splitGroups) = classifyBasket(items)
        val isStoreStrict = channel.isStrictStorePolicy
        val codAllowed = basketKind == BasketKind.PHYSICAL

        var playReviewRequired = false
        var splitRequired = false
        var route = PaymentRouteDecision.EXTERNAL_CHECKOUT
        var policyCode = "EXTERNAL_ALLOWED"
        var deniedReason: String? = null
        val externalAllowed: Boolean

        when {
            basketKind == BasketKind.EMPTY -> {
                externalAllowed = false
                policyCode = "EMPTY_BASKET"
                deniedReason = "سبد خرید خالی است و امکان بررسی سیاست پرداخت وجود ندارد."
            }
            isStoreStrict && basketKind == BasketKind.DIGITAL -> {
                externalAllowed = false
                route = PaymentRouteDecision.STORE_BILLING_OR_CONSUMPTION_ONLY
                policyCode = if (channel == DistributionChannel.ANDROID_PLAY) {
                    "PLAY_BILLING_OR_CONSUMPTION_ONLY"
                } else {
                    "APP_STORE_IAP_OR_CONSUMPTION_ONLY"
                }
                deniedReason = "محصولات دیجیتال در نسخهٔ استور فقط با پرداخت استور یا دسترسی خریداری‌شده در وب مجازند."
            }
            isStoreStrict && basketKind == BasketKind.MIXED_WITH_DIGITAL -> {
                externalAllowed = false
                splitRequired = true
                route = PaymentRouteDecision.SPLIT_REQUIRED
                policyCode = "MIXED_BASKET_SPLIT_REQUIRED"
                deniedReason = "سبد ترکیبی شامل آیتم دیجیتال در نسخهٔ استور باید تفکیک (Split) شود."
            }
            else -> {
                externalAllowed = true
                if (isStoreStrict && (basketKind == BasketKind.LIVE || basketKind == BasketKind.MIXED_PHYSICAL_LIVE)) {
                    playReviewRequired = true
                    policyCode = if (channel == DistributionChannel.ANDROID_PLAY) {
                        "EXTERNAL_WITH_PLAY_LIVE_REVIEW"
                    } else {
                        "EXTERNAL_WITH_STORE_LIVE_REVIEW"
                    }
                }
            }
        }

        val allowedProviders = buildList {
            if (externalAllowed) addAll(PaymentProviderKind.EXTERNAL_PROVIDERS)
            if (codAllowed) add(PaymentProviderKind.COD)
        }
        val blockedProviders = PaymentProviderKind.entries.filter { it !in allowedProviders }

        val effectiveAllowed: Boolean
        val effectiveCode: String
        val effectiveReason: String?
        if (provider == PaymentProviderKind.COD && !codAllowed) {
            effectiveAllowed = false
            effectiveCode = "COD_PHYSICAL_ONLY"
            effectiveReason = "پرداخت در محل (COD) فقط برای کالاهای فیزیکی مجاز است."
        } else if (provider != null) {
            effectiveAllowed = provider in allowedProviders
            effectiveCode = policyCode
            effectiveReason = deniedReason
        } else {
            effectiveAllowed = externalAllowed
            effectiveCode = policyCode
            effectiveReason = deniedReason
        }

        return PaymentPolicyEvaluation(
            allowed = effectiveAllowed,
            externalAllowed = externalAllowed,
            policyCode = effectiveCode,
            basketKind = basketKind,
            channel = channel,
            paymentRoute = route,
            splitRequired = splitRequired,
            splitGroups = splitGroups,
            playReviewRequired = playReviewRequired,
            codAllowed = codAllowed,
            allowedProviders = allowedProviders,
            blockedProviders = blockedProviders,
            deniedReason = effectiveReason
        )
    }
}
