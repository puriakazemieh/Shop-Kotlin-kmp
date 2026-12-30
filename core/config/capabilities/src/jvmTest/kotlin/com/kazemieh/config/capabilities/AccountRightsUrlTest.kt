package com.kazemieh.config.capabilities

import kotlin.test.Test
import kotlin.test.assertEquals
import kotlin.test.assertNull

class AccountRightsUrlTest {
    private val wp = BackendProfile(BackendKind.WORDPRESS, "https://shop.test/", "https://shop.test/",
        setOf("shop.test", "10.0.2.2"), 1, "/wp-json/carmilla/v1/client-manifest")

    @Test fun respectsWordPressRootAndInstallationPath() {
        assertEquals("https://shop.test/?carmilla_account=privacy", wp.accountRightsUrl())
        assertEquals("https://shop.test/store/?carmilla_account=privacy",
            wp.copy(apiRoot = "https://shop.test/store/wp-json/carmilla/v1/").accountRightsUrl())
        assertEquals("http://10.0.2.2:47895/?carmilla_account=privacy",
            wp.copy(apiRoot = "http://10.0.2.2:47895").accountRightsUrl())
    }

    @Test fun neverForwardsSecretsOrGuessesBackend() {
        assertNull(wp.copy(kind = BackendKind.SPRING).accountRightsUrl())
        for (root in listOf("shop.test@bad.test", "bad.test", "shop.test/?s=private", "shop.test/#private",
            "shop.test/../fake", "shop.test//other", "shop.test:99999", "shop.test/%2e%2e")) {
            assertNull(wp.copy(apiRoot = "https://$root").accountRightsUrl())
        }
    }
}
