package com.kazemieh.data.local

import com.kazemieh.config.capabilities.BackendKind
import com.kazemieh.config.capabilities.PrivateSessionNamespace
import kotlin.test.Test
import kotlin.test.assertEquals
import kotlin.test.assertNull
import kotlin.test.assertTrue

class ProfileSessionIsolationTest {
    private val wp = PrivateSessionNamespace(BackendKind.WORDPRESS, "tenant-a", "https://example.test")
    private val changes = listOf(
        wp.copy(backendKind = BackendKind.SPRING),
        wp.copy(tenantId = "tenant-b"),
        wp.copy(origin = "https://other.test")
    )

    @Test
    fun expiryRemovesCredentialsBeforeNotifyingTheObserver() {
        val manager = TokenManager(createTokenSettings(createSettings()), wp)
        manager.saveTokens("sample", "refresh")
        var notified = false
        manager.setOnTokenExpiredListener {
            assertNull(manager.getAccessToken())
            assertNull(manager.getRefreshToken())
            notified = true
        }
        manager.notifyTokenExpired()
        assertTrue(notified)
    }

    @Test
    fun restartKeepsOnlyTheSameSessionUntilTheProfileChanges() {
        for (next in changes) {
            val store = createTokenSettings(createSettings())
            TokenManager(store, wp).saveTokens("synthetic-access", "synthetic-refresh")
            assertEquals("synthetic-refresh", TokenManager(store, wp).getRefreshToken())
            val switched = TokenManager(store, next)
            assertNull(switched.getAccessToken())
            assertNull(switched.getRefreshToken())
            assertNull(store.getStringOrNull(wp.key("access_token")))
            assertNull(store.getStringOrNull(wp.key("refresh_token")))
            val back = TokenManager(store, wp)
            assertNull(back.getRefreshToken())
        }
    }

    @Test
    fun switchingCannotReactivateAnOldDestinationSession() {
        for (next in changes) {
            val store = createTokenSettings(createSettings())
            val manager = TokenManager(store, wp)
            manager.saveTokens("synthetic-access", "synthetic-refresh")
            store.putString(next.key("access_token"), "stale")
            store.putString(next.key("refresh_token"), "stale")
            store.putString("unrelated", "preserve")
            assertTrue(manager.switchNamespace(next))
            assertNull(manager.getAccessToken())
            assertNull(manager.getRefreshToken())
            assertEquals("preserve", store.getStringOrNull("unrelated"))
        }
    }
}
