package com.kazemieh.domain.payment

import kotlin.test.Test
import kotlin.test.assertFalse
import kotlin.test.assertTrue

class AndroidCheckoutTest {
    private fun permits(
        vararg kinds: String?,
        channel: DistributionChannel = DistributionChannel.ANDROID_PLAY,
        provider: PaymentProviderKind = PaymentProviderKind.ZARINPAL,
    ) = androidCheckoutDenial(kinds.toList(), channel, provider) == null

    @Test fun playRequiresExplicitEligibility() {
        assertTrue(permits("physical"))
        assertTrue(permits("physical", "live_1to1_no_replay"))
        assertTrue(permits("live_1to1_no_replay"))
        for (kind in listOf(null, "", "other", "digital", "course", "live", "session")) {
            assertFalse(permits(kind))
            assertFalse(permits("physical", kind))
            assertFalse(permits(kind, provider = PaymentProviderKind.COD))
        }
        assertFalse(permits())
    }

    @Test fun directCheckoutKeepsLegacySupport() {
        for (kind in listOf(null, "physical", "live", "digital")) {
            assertTrue(permits(kind, channel = DistributionChannel.ANDROID_DIRECT))
        }
        assertTrue(permits("physical", "digital", channel = DistributionChannel.ANDROID_DIRECT))
    }

    @Test fun deliveryRequiresPhysicalProducts() {
        for (channel in listOf(DistributionChannel.ANDROID_PLAY, DistributionChannel.ANDROID_DIRECT)) {
            assertTrue(permits("physical", channel = channel, provider = PaymentProviderKind.COD))
            assertFalse(permits("digital", channel = channel, provider = PaymentProviderKind.COD))
            assertFalse(permits("live_1to1_no_replay", channel = channel, provider = PaymentProviderKind.COD))
        }
    }
}
