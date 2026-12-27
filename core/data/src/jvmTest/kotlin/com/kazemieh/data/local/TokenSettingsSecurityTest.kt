package com.kazemieh.data.local

import com.kazemieh.config.capabilities.BackendKind
import com.kazemieh.config.capabilities.CompiledFeatureCeiling
import com.kazemieh.config.capabilities.FeatureManifest
import com.kazemieh.config.capabilities.InMemoryLastKnownGoodManifestCache
import com.kazemieh.config.capabilities.PrivateSessionNamespace
import kotlin.test.Test
import kotlin.test.assertEquals
import kotlin.test.assertFalse
import kotlin.test.assertNotNull
import kotlin.test.assertNull
import kotlin.test.assertTrue

class TokenSettingsSecurityTest {
    @Test
    fun tokensDoNotSurviveANewJvmTokenSettingsInstance() {
        val namespace = PrivateSessionNamespace(
            backendKind = BackendKind.WORDPRESS,
            tenantId = "jvm-token-security-test",
            origin = "https://example.test"
        )
        val first = TokenManager(createTokenSettings(createSettings()), namespace)
        first.clearTokens()

        try {
            first.saveTokens("synthetic-access", "synthetic-refresh")
            assertEquals("synthetic-access", first.getAccessToken())
            assertEquals("synthetic-refresh", first.getRefreshToken())

            val afterRestart = TokenManager(createTokenSettings(createSettings()), namespace)
            assertNull(afterRestart.getAccessToken())
            assertNull(afterRestart.getRefreshToken())
        } finally {
            first.clearTokens()
        }
    }

    @Test
    fun switchingTenantPurgesPreviousPrivateCacheClearsTokensAndTriggersLogout() {
        val tenantA = PrivateSessionNamespace(BackendKind.WORDPRESS, "tenant-a", "https://example.test")
        val tenantB = PrivateSessionNamespace(BackendKind.WORDPRESS, "tenant-b", "https://example.test")
        val cache =
            InMemoryLastKnownGoodManifestCache(
                ceiling = CompiledFeatureCeiling(setOf("content.blog")),
            )
        val manifestA = FeatureManifest(1, "v1", BackendKind.WORDPRESS, "tenant-a", mapOf("content.blog" to true))
        val manifestB = FeatureManifest(1, "v1", BackendKind.WORDPRESS, "tenant-b", mapOf("content.blog" to true))
        cache.write(tenantA, manifestA, null, expiresAtEpochMillis = 2_000L, nowEpochMillis = 1_000L)
        cache.write(tenantB, manifestB, null, expiresAtEpochMillis = 2_000L, nowEpochMillis = 1_000L)

        var logoutCount = 0
        val purged = mutableListOf<PrivateSessionNamespace>()
        val tokens =
            TokenManager(
                settings = createTokenSettings(createSettings()),
                namespace = tenantA,
                onNamespaceChanged = { previous, _ ->
                    purged += previous
                    cache.invalidate(previous)
                },
            )
        tokens.setOnTokenExpiredListener { logoutCount++ }
        tokens.saveTokens("synthetic-a-access", "synthetic-a-refresh")

        // Same namespace must be a no-op
        assertFalse(tokens.switchNamespace(tenantA))
        assertEquals("synthetic-a-access", tokens.getAccessToken())
        assertEquals(0, logoutCount)
        assertNotNull(cache.read(tenantA, 1_500L))

        // Different tenant must clear tokens, purge previous cache, switch namespace, and trigger logout
        assertTrue(tokens.switchNamespace(tenantB))
        assertEquals(tenantB, tokens.currentNamespace())
        assertNull(tokens.getAccessToken())
        assertNull(tokens.getRefreshToken())
        assertEquals(1, logoutCount)
        assertEquals(listOf(tenantA), purged)
        assertNull(cache.read(tenantA, 1_500L))
        assertNotNull(cache.read(tenantB, 1_500L))

        // Switching back must not resurrect tenant A's old tokens
        assertTrue(tokens.switchNamespace(tenantA))
        assertNull(tokens.getAccessToken())
        assertNull(tokens.getRefreshToken())
        assertEquals(2, logoutCount)
    }
}
