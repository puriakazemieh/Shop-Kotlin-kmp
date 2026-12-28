package com.kazemieh.shop

import com.kazemieh.config.capabilities.CompiledFeatureCeiling
import com.kazemieh.config.capabilities.FeatureManifestBootstrapCoordinator
import com.kazemieh.config.capabilities.InMemoryLastKnownGoodManifestCache
import com.kazemieh.config.capabilities.KtorRemoteManifestTransport
import com.kazemieh.config.capabilities.LocalFeatureManifestSource
import com.kazemieh.config.capabilities.ManifestBootstrapSource
import com.kazemieh.config.capabilities.ManifestBootstrapState
import com.kazemieh.config.capabilities.RemoteFeatureManifestClient
import com.kazemieh.config.capabilities.privateSessionNamespace
import com.sun.net.httpserver.HttpServer
import io.ktor.client.HttpClient
import java.net.InetSocketAddress
import java.util.concurrent.CopyOnWriteArrayList
import kotlin.test.Test
import kotlin.test.assertEquals
import kotlin.test.assertFalse
import kotlin.test.assertIs
import kotlin.test.assertTrue
import kotlin.time.Instant
import kotlinx.coroutines.runBlocking

class ManifestBootstrapPrecedenceTest {
    @Test
    fun `valid remote restricts local and 304 or failure reuses only unexpired cache over HTTP`() = runBlocking {
        val build = GeneratedProductSpecs.specs.getValue("carmila")
        val ceiling = CompiledFeatureCeiling(build.compiledFeatureIds)
        val generatedConfig = GeneratedProductSpecs.localConfigs.getValue(build.sku)
        val local = LocalFeatureManifestSource(generatedConfig, ceiling = ceiling).resolveFor(build.backendProfile.kind)

        val issuedAt = Instant.parse("2026-12-28T10:00:00Z")
        val expiresAt = Instant.parse("2026-12-28T10:00:10Z")
        var now = issuedAt.toEpochMilliseconds() + 1_000
        val etag = "\"bootstrap-qa\""
        val acceptedManifest =
            """
            {
              "schemaVersion": 1,
              "manifestVersion": "2026.12.28",
              "backendProfile": "WORDPRESS",
              "tenantId": "${build.tenant.id}",
              "minimumAppVersion": "${build.buildIdentity.versionName}",
              "issuedAt": "$issuedAt",
              "expiresAt": "$expiresAt",
              "features": { "content.blog": true, "commerce.core": false, "commerce.digital": true }
            }
            """.trimIndent()

        val requestEtags = CopyOnWriteArrayList<String?>()
        val server = HttpServer.create(InetSocketAddress("127.0.0.1", 0), 0)
        val http = HttpClient()
        try {
            server.createContext("/bootstrap") { exchange ->
                requestEtags.add(exchange.requestHeaders.getFirst("If-None-Match"))
                val status = when (requestEtags.size) {
                    1, 2 -> 200
                    3 -> 304
                    else -> 503
                }
                if (status == 200) {
                    val body = if (requestEtags.size == 1) acceptedManifest.replace(build.tenant.id, "other-tenant")
                        else acceptedManifest
                    val bytes = body.encodeToByteArray()
                    exchange.responseHeaders.set("Content-Type", "application/json")
                    exchange.responseHeaders.set("ETag", etag)
                    exchange.sendResponseHeaders(status, bytes.size.toLong())
                    exchange.responseBody.use { it.write(bytes) }
                } else {
                    exchange.sendResponseHeaders(status, -1)
                }
                exchange.close()
            }
            server.start()

            val profile = build.backendProfile.copy(
                apiRoot = "http://127.0.0.1:${server.address.port}/",
                manifestPath = "/bootstrap",
            )
            val clock = { now }
            val client = RemoteFeatureManifestClient(
                profile, build.tenant.id, KtorRemoteManifestTransport(http), ceiling = ceiling,
                appVersion = build.buildIdentity.versionName, nowMillisProvider = clock,
            )
            val coordinator = FeatureManifestBootstrapCoordinator(
                local, client, InMemoryLastKnownGoodManifestCache(ceiling = ceiling),
                profile.privateSessionNamespace(build.tenant.id), clock,
            )

            assertEquals(ManifestBootstrapState.Loading, coordinator.state)
            val invalid = assertIs<ManifestBootstrapState.Error>(coordinator.load())
            assertEquals(ManifestBootstrapSource.LOCAL, invalid.source)
            assertEquals(local.asMap(), invalid.features.asMap())
            assertTrue(invalid.features.isEnabled("commerce.core"))

            val accepted = assertIs<ManifestBootstrapState.Ready>(coordinator.retry())
            assertEquals(ManifestBootstrapSource.REMOTE, accepted.source)
            assertFalse(accepted.features.isEnabled("commerce.core"))
            assertFalse(accepted.features.isEnabled("commerce.digital"))

            val revalidated = assertIs<ManifestBootstrapState.Ready>(coordinator.retry())
            assertEquals(ManifestBootstrapSource.LAST_KNOWN_GOOD, revalidated.source)
            assertEquals(accepted.features.asMap(), revalidated.features.asMap())

            val outage = assertIs<ManifestBootstrapState.Error>(coordinator.retry())
            assertEquals(ManifestBootstrapSource.LAST_KNOWN_GOOD, outage.source)
            assertEquals(accepted.features.asMap(), outage.features.asMap())

            now = expiresAt.toEpochMilliseconds()
            val expired = assertIs<ManifestBootstrapState.Error>(coordinator.retry())
            assertEquals(ManifestBootstrapSource.LOCAL, expired.source)
            assertEquals(local.asMap(), expired.features.asMap())
            assertEquals(listOf(null, null, etag, etag, null), requestEtags)
        } finally {
            http.close()
            server.stop(0)
        }
    }
}
