package com.kazemieh.config.capabilities

import kotlinx.coroutines.runBlocking
import kotlin.test.Test
import kotlin.test.assertEquals
import kotlin.test.assertFalse
import kotlin.test.assertIs
import kotlin.test.assertTrue

class FeatureManifestBootstrapCoordinatorTest {
    private val profile = BackendProfile(BackendKind.WORDPRESS, "https://tenant.example.test/", "https://tenant.example.test/", setOf("tenant.example.test"), 1, "/manifest")
    private val namespace = profile.privateSessionNamespace("tenant-1")
    private val local = ResolvedFeatures.fromMap(mapOf("content.blog" to true, "commerce.core" to true, "commerce.physical" to true, "commerce.digital" to false))
    private val payload = """{"schemaVersion":1,"manifestVersion":"2026.08.1","backendProfile":"WORDPRESS","tenantId":"tenant-1","features":{"content.blog":true,"commerce.core":true,"commerce.physical":true,"commerce.digital":true}}"""

    @Test
    fun `remote is reduced by local source and compiled ceiling`() = runBlocking {
        val state = coordinator(RemoteManifestResponse(200, payload, "\"v1\"")).load()
        assertTrue(state is ManifestBootstrapState.Ready)
        assertEquals(ManifestBootstrapSource.REMOTE, (state as ManifestBootstrapState.Ready).source)
        assertFalse(state.features.isEnabled("commerce.digital"))
    }

    @Test
    fun `remote failure keeps safe local fallback and retry only calls remote`() = runBlocking {
        var calls = 0
        val client = client(RemoteManifestTransport { calls++; RemoteManifestResponse(503, "", null) })
        val coordinator = FeatureManifestBootstrapCoordinator(local, client, InMemoryLastKnownGoodManifestCache(ceiling = CompiledFeatureCeiling(setOf("content.blog", "commerce.core", "commerce.physical", "commerce.digital", "wallet"))), namespace, { 100L })
        val first = coordinator.load()
        coordinator.retry()
        assertTrue(first is ManifestBootstrapState.Error)
        assertEquals(2, calls)
        assertEquals(ManifestBootstrapSource.LOCAL, (first as ManifestBootstrapState.Error).source)
        assertTrue(first.features.isEnabled("commerce.core"))
    }

    @Test
    fun `valid cache is used on remote failure and stale cache is ignored`() = runBlocking {
        var now = 100L
        val cache = InMemoryLastKnownGoodManifestCache(ceiling = CompiledFeatureCeiling(setOf("content.blog", "commerce.core", "commerce.physical", "commerce.digital", "wallet")))
        cache.write(namespace, FeatureManifest(1, "cached", BackendKind.WORDPRESS, "tenant-1", mapOf("content.blog" to true)), null, 200L, now)
        val cachedState = FeatureManifestBootstrapCoordinator(local, client(RemoteManifestResponse(503, "", null)), cache, namespace, { now }, 50L).load()
        assertEquals(ManifestBootstrapSource.LAST_KNOWN_GOOD, (cachedState as ManifestBootstrapState.Error).source)
        now = 201L
        val staleState = FeatureManifestBootstrapCoordinator(local, client(RemoteManifestResponse(503, "", null)), cache, namespace, { now }, 50L).load()
        assertEquals(ManifestBootstrapSource.LOCAL, (staleState as ManifestBootstrapState.Error).source)
    }

    @Test
    fun `304 received at expiration cannot revive remote manifest`() = runBlocking {
        var now = 1_000L
        val timedPayload = payload.replace(
            "\"features\":",
            "\"issuedAt\":\"1970-01-01T00:00:01Z\",\"expiresAt\":\"1970-01-01T00:00:03Z\",\"features\":"
        )
        val ceiling = CompiledFeatureCeiling(setOf("content.blog", "commerce.core", "commerce.physical", "commerce.digital"))
        val etag = "\"timed\""
        val requests = mutableListOf<String?>()
        val transport = RemoteManifestTransport { request ->
            requests += request.ifNoneMatch
            if (requests.size == 1) {
                RemoteManifestResponse(200, timedPayload, etag)
            } else {
                now = 3_000L
                RemoteManifestResponse(304, "", etag)
            }
        }
        val client = RemoteFeatureManifestClient(profile, namespace.tenantId, transport, ceiling = ceiling, nowMillisProvider = { now })
        val coordinator = FeatureManifestBootstrapCoordinator(local, client, InMemoryLastKnownGoodManifestCache(ceiling = ceiling), namespace, { now })

        assertIs<ManifestBootstrapState.Ready>(coordinator.load())
        val inFlightExpiry = coordinator.retry()
        val afterExpiry = coordinator.retry()

        assertEquals(listOf(null, etag, null), requests)
        assertEquals(ManifestBootstrapSource.LOCAL, assertIs<ManifestBootstrapState.Error>(inFlightExpiry).source)
        assertEquals(ManifestBootstrapSource.LOCAL, assertIs<ManifestBootstrapState.Error>(afterExpiry).source)
    }

    @Test
    fun `higher minimum version discards last known good manifest`() = runBlocking {
        var minimumVersion = "1.0.0"
        val ceiling = CompiledFeatureCeiling(setOf("content.blog", "commerce.core", "commerce.physical", "commerce.digital"))
        val client = RemoteFeatureManifestClient(
            profile, namespace.tenantId, RemoteManifestTransport {
                RemoteManifestResponse(200, payload.replace("\"features\":", "\"minimumAppVersion\":\"$minimumVersion\",\"features\":"), "\"tag\"")
            }, ceiling = ceiling, appVersion = "1.0.0"
        )
        val cache = InMemoryLastKnownGoodManifestCache(ceiling = ceiling)
        val coordinator = FeatureManifestBootstrapCoordinator(local, client, cache, namespace, { 100L })

        assertIs<ManifestBootstrapState.Ready>(coordinator.load())
        minimumVersion = "1.0.1"
        val state = assertIs<ManifestBootstrapState.Error>(coordinator.retry())

        assertEquals(ManifestBootstrapSource.LOCAL, state.source)
        assertEquals(null, cache.read(namespace, 100L))
    }

    private fun client(response: RemoteManifestResponse): RemoteFeatureManifestClient =
        client(RemoteManifestTransport { response })

    private fun client(transport: RemoteManifestTransport) = RemoteFeatureManifestClient(profile, "tenant-1", transport, ceiling = CompiledFeatureCeiling(setOf("content.blog", "commerce.core", "commerce.physical", "commerce.digital", "wallet")))

    private fun coordinator(response: RemoteManifestResponse) = FeatureManifestBootstrapCoordinator(local, client(response), InMemoryLastKnownGoodManifestCache(ceiling = CompiledFeatureCeiling(setOf("content.blog", "commerce.core", "commerce.physical", "commerce.digital", "wallet"))), namespace, { 100L })
}
