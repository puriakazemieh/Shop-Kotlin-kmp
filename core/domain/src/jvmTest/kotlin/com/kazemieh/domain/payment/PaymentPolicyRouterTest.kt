package com.kazemieh.domain.payment

import kotlin.test.Test
import kotlin.test.assertEquals
import kotlin.test.assertFalse
import kotlin.test.assertTrue

class PaymentPolicyRouterTest {
    private val physicalItem = PaymentPolicyItem(id = 101L, name = "کتاب چاپی", kind = PaymentItemKind.PHYSICAL)
    private val liveItem = PaymentPolicyItem(id = 202L, name = "مشاوره زنده ۱:۱", kind = PaymentItemKind.LIVE)
    private val digitalItem = PaymentPolicyItem(id = 303L, name = "دوره ویدیویی", kind = PaymentItemKind.DIGITAL)

    @Test
    fun physicalBasketAllowsExternalGatewaysAndCodAcrossAllChannels() {
        DistributionChannel.entries.forEach { channel ->
            val res = PaymentPolicyRouter.evaluate(listOf(physicalItem), channel, PaymentProviderKind.ZARINPAL)
            assertTrue(res.allowed, "Physical should allow external gateway on $channel")
            assertTrue(res.codAllowed, "Physical should allow COD on $channel")
            assertEquals(BasketKind.PHYSICAL, res.basketKind)
            assertEquals(PaymentRouteDecision.EXTERNAL_CHECKOUT, res.paymentRoute)
            assertFalse(res.splitRequired)
        }
    }

    @Test
    fun liveBasketAllowsExternalWithPlayReviewFlagAndBlocksCod() {
        val playRes =
            PaymentPolicyRouter.evaluate(
                listOf(liveItem),
                DistributionChannel.ANDROID_PLAY,
                PaymentProviderKind.ZARINPAL,
            )
        assertTrue(playRes.allowed)
        assertTrue(playRes.playReviewRequired)
        assertEquals("EXTERNAL_WITH_PLAY_LIVE_REVIEW", playRes.policyCode)
        assertFalse(playRes.codAllowed)

        val codRes = PaymentPolicyRouter.evaluate(listOf(liveItem), DistributionChannel.WEB, PaymentProviderKind.COD)
        assertFalse(codRes.allowed)
        assertEquals("COD_PHYSICAL_ONLY", codRes.policyCode)
    }

    @Test
    fun digitalBasketBlockedForExternalCheckoutOnPlayAndAppStoreOnly() {
        val webRes =
            PaymentPolicyRouter.evaluate(
                listOf(digitalItem),
                DistributionChannel.WEB,
                PaymentProviderKind.ZARINPAL,
            )
        assertTrue(webRes.allowed)
        assertEquals(PaymentRouteDecision.EXTERNAL_CHECKOUT, webRes.paymentRoute)

        val directRes =
            PaymentPolicyRouter.evaluate(
                listOf(digitalItem),
                DistributionChannel.ANDROID_DIRECT,
                PaymentProviderKind.ZARINPAL,
            )
        assertTrue(directRes.allowed)

        val playRes =
            PaymentPolicyRouter.evaluate(
                listOf(digitalItem),
                DistributionChannel.ANDROID_PLAY,
                PaymentProviderKind.ZARINPAL,
            )
        assertFalse(playRes.allowed)
        assertEquals(PaymentRouteDecision.STORE_BILLING_OR_CONSUMPTION_ONLY, playRes.paymentRoute)
        assertEquals("PLAY_BILLING_OR_CONSUMPTION_ONLY", playRes.policyCode)
        assertTrue(playRes.allowedProviders.isEmpty())

        val iosRes =
            PaymentPolicyRouter.evaluate(
                listOf(digitalItem),
                DistributionChannel.IOS_APPSTORE,
                PaymentProviderKind.DIRECT_PSP,
            )
        assertFalse(iosRes.allowed)
        assertEquals("APP_STORE_IAP_OR_CONSUMPTION_ONLY", iosRes.policyCode)
    }

    @Test
    fun mixedPhysicalAndDigitalRequiresSplitOnPlayAndAppStore() {
        val mixed = listOf(physicalItem, liveItem, digitalItem)

        val pwaRes = PaymentPolicyRouter.evaluate(mixed, DistributionChannel.PWA, PaymentProviderKind.SNAPPPAY)
        assertTrue(pwaRes.allowed)
        assertEquals(BasketKind.MIXED_WITH_DIGITAL, pwaRes.basketKind)
        assertFalse(pwaRes.splitRequired)
        assertFalse(pwaRes.codAllowed)

        val playRes =
            PaymentPolicyRouter.evaluate(
                mixed,
                DistributionChannel.ANDROID_PLAY,
                PaymentProviderKind.ZARINPAL,
            )
        assertFalse(playRes.allowed)
        assertTrue(playRes.splitRequired)
        assertEquals(PaymentRouteDecision.SPLIT_REQUIRED, playRes.paymentRoute)
        assertEquals("MIXED_BASKET_SPLIT_REQUIRED", playRes.policyCode)
        assertEquals(2, playRes.splitGroups.externalEligible.size)
        assertEquals(1, playRes.splitGroups.storeBillingOrConsumptionOnly.size)
        assertEquals(
            303L,
            playRes.splitGroups.storeBillingOrConsumptionOnly
                .first()
                .id,
        )
    }

    @Test
    fun emptyBasketDeniedCleanly() {
        val res = PaymentPolicyRouter.evaluate(emptyList(), DistributionChannel.WEB)
        assertFalse(res.allowed)
        assertEquals(BasketKind.EMPTY, res.basketKind)
        assertEquals("EMPTY_BASKET", res.policyCode)
    }
}
