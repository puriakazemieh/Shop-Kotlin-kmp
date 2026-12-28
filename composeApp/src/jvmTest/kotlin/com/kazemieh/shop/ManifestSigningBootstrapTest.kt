package com.kazemieh.shop

import com.kazemieh.config.capabilities.BackendKind
import com.kazemieh.config.capabilities.BackendProfile
import com.kazemieh.config.capabilities.BootstrapProfiles
import com.kazemieh.config.capabilities.CompiledFeatureCeiling
import com.kazemieh.config.capabilities.EffectiveFeatureStore
import com.kazemieh.config.capabilities.FeatureManifest
import com.kazemieh.config.capabilities.FeatureManifestBootstrapCoordinator
import com.kazemieh.config.capabilities.InMemoryLastKnownGoodManifestCache
import com.kazemieh.config.capabilities.ManifestBootstrapSource
import com.kazemieh.config.capabilities.ManifestBootstrapState
import com.kazemieh.config.capabilities.ManifestSignatureVerifier
import com.kazemieh.config.capabilities.ManifestSigningTrust
import com.kazemieh.config.capabilities.RemoteManifestRequest
import com.kazemieh.config.capabilities.RemoteManifestResponse
import com.kazemieh.config.capabilities.RemoteManifestTransport
import com.kazemieh.config.capabilities.ResolvedFeatures
import com.kazemieh.config.capabilities.TenantConfig
import com.kazemieh.config.capabilities.WordPressHostMode
import com.kazemieh.config.capabilities.privateSessionNamespace
import com.sun.net.httpserver.HttpServer
import io.ktor.client.HttpClient
import java.io.File
import java.net.InetSocketAddress
import java.security.KeyFactory
import java.security.Signature
import java.security.spec.X509EncodedKeySpec
import java.util.concurrent.atomic.AtomicInteger
import kotlinx.coroutines.runBlocking
import kotlinx.io.IOException
import kotlinx.serialization.json.Json
import kotlinx.serialization.json.JsonObject
import kotlinx.serialization.json.JsonPrimitive
import kotlinx.serialization.json.jsonArray
import kotlinx.serialization.json.jsonObject
import kotlinx.serialization.json.jsonPrimitive
import kotlinx.serialization.json.long
import org.koin.dsl.koinApplication
import org.koin.dsl.module
import kotlin.test.Test
import kotlin.test.assertEquals
import kotlin.test.assertFalse
import kotlin.test.assertIs
import kotlin.test.assertNull
import kotlin.test.assertTrue
import kotlin.time.Instant

class ManifestSigningBootstrapTest {
    private val fixturePath = "docs/evidence/P03-MANIFEST-CODE-029A/manifest-signing-v1.json"
    private val fixtureFile = generateSequence(File(System.getProperty("user.dir"))) { it.parentFile }
        .map { it.resolve(fixturePath) }
        .first(File::isFile)
    private val fixture = Json.parseToJsonElement(fixtureFile.readText()).jsonObject
    private val cases = fixture.getValue("cases").jsonArray.map { it.jsonObject }.associateBy { it.text("id") }
    private val trusted = fixture.getValue("trustedProfiles").jsonObject.getValue("WORDPRESS").jsonObject
    private val tenant = trusted.text("tenantId")
    private val origin = trusted.text("origin")
    private val pins = trusted.getValue("keys").jsonObject.mapValues { it.value.jsonPrimitive.content }
    private val profile = BootstrapProfiles.wordpress(
        "$origin/wp-json/carmilla/v1/",
        WordPressHostMode.PLUGIN_ONLY,
    )
    private val local = ResolvedFeatures.fromMap(mapOf("content.blog" to true, "commerce.core" to true))
    private val ceiling = CompiledFeatureCeiling(local.asMap().keys)
    private val validBody = body("valid-wordpress")
    private val etag = "\"signed-v1\""
    private val fixtureTime = fixture.getValue("nowEpochMillis").jsonPrimitive.long
    private val fixtureExpiry =
        Instant.parse(cases.getValue("valid-wordpress").getValue("payload").jsonObject.text("expiresAt")).toEpochMilliseconds()

    @Test
    fun `verified bootstrap accepts exact 304 and transient failure until signed expiry`() = runBlocking {
        Harness().use { harness ->
            assertFalse(harness.store.features.value.isEnabled("commerce.core"))
            assertEquals(ManifestBootstrapSource.REMOTE, assertIs<ManifestBootstrapState.Ready>(harness.load()).source)
            assertTrue(harness.store.features.value.isEnabled("commerce.core"))

            harness.response = RemoteManifestResponse(304, "", etag)
            assertEquals(ManifestBootstrapSource.LAST_KNOWN_GOOD, assertIs<ManifestBootstrapState.Ready>(harness.load()).source)
            assertEquals(etag, harness.requests.last().ifNoneMatch)

            harness.response = RemoteManifestResponse(503, "", null)
            assertEquals(ManifestBootstrapSource.LAST_KNOWN_GOOD, assertIs<ManifestBootstrapState.Error>(harness.load()).source)
            assertTrue(harness.store.features.value.isEnabled("commerce.core"))

            harness.beforeResponse = { throw IOException("Fixture connection unavailable") }
            assertEquals(ManifestBootstrapSource.LAST_KNOWN_GOOD, assertIs<ManifestBootstrapState.Error>(harness.load()).source)
            assertTrue(harness.store.features.value.isEnabled("commerce.core"))

            harness.response = RemoteManifestResponse(304, "", etag)
            harness.beforeResponse = { harness.now = fixtureExpiry }
            assertLocal(harness)
            assertNull(harness.cached())
            harness.beforeResponse = {}
            assertLocal(harness)
            assertNull(harness.requests.last().ifNoneMatch)
        }
    }

    @Test
    fun `response validation failures evict a previously verified record`() = runBlocking {
        val validPayload = Json.parseToJsonElement(validBody).jsonObject
        val validIntegrity = validPayload.getValue("integrity").jsonObject
        val malformedSignature = JsonObject(validIntegrity + ("signature" to JsonPrimitive("!".repeat(86))))
        val malformedPayload = JsonObject(validPayload + ("integrity" to malformedSignature))
        val rejected = listOf("missing-integrity", "changed-feature", "untrusted-key-for-profile", "wrong-tenant")
            .map { RemoteManifestResponse(200, body(it), etag) } +
            listOf(
                RemoteManifestResponse(200, malformedPayload.toString(), etag),
                RemoteManifestResponse(304, "", "\"different\""),
                RemoteManifestResponse(304, "", null),
                RemoteManifestResponse(304, "", etag, "https://other.example.test/"),
                RemoteManifestResponse(403, "", null),
                RemoteManifestResponse(200, "not-json", etag),
            )
        for (response in rejected) {
            Harness().use { harness ->
                assertIs<ManifestBootstrapState.Ready>(harness.load())
                harness.response = response
                assertLocal(harness)
                assertNull(harness.cached())
                harness.response = RemoteManifestResponse(503, "", null)
                assertLocal(harness)
                assertNull(harness.requests.last().ifNoneMatch)
            }
        }
    }

    @Test
    fun `changing namespace or signing trust cannot reuse old cache`() = runBlocking {
        val alternatives = listOf(
            trust(version = "v2"),
            trust(keys = emptyMap()),
            trust(tenantId = "another-fixture"),
            trust(apiOrigin = "https://other.example.test"),
            trust(apiOrigin = "https://example.test:invalid-port"),
        )
        for (alternative in alternatives) {
            val shared = InMemoryLastKnownGoodManifestCache(ceiling = ceiling)
            Harness(cache = shared).use { harness -> assertIs<ManifestBootstrapState.Ready>(harness.load()) }
            Harness(cache = shared, signingTrust = alternative).use { harness ->
                harness.response = RemoteManifestResponse(503, "", null)
                assertLocal(harness)
                assertNull(harness.cached())
                assertTrue(harness.requests.all { it.ifNoneMatch == null })
            }
        }

        val shared = InMemoryLastKnownGoodManifestCache(ceiling = ceiling)
        Harness(cache = shared).use { assertIs<ManifestBootstrapState.Ready>(it.load()) }
        Harness(cache = shared, tenantId = "another-fixture", signingTrust = trust(tenantId = "another-fixture")).use { harness ->
            harness.response = RemoteManifestResponse(503, "", null)
            assertLocal(harness)
            assertNull(harness.requests.single().ifNoneMatch)
        }
    }

    @Test
    fun `unsigned cache and missing verifier do not activate remote features`() = runBlocking {
        val cache = InMemoryLastKnownGoodManifestCache(ceiling = ceiling)
        val namespace = profile.privateSessionNamespace(tenant)
        cache.write(namespace, FeatureManifest(1, "legacy", BackendKind.WORDPRESS, tenant, local.asMap()), etag, fixtureExpiry, fixtureTime)
        Harness(cache = cache).use { harness ->
            harness.response = RemoteManifestResponse(304, "", etag)
            assertLocal(harness)
            assertNull(harness.requests.single().ifNoneMatch)
            assertNull(harness.cached())
        }
        Harness(adapter = null).use { harness ->
            assertLocal(harness)
            assertTrue(harness.requests.isEmpty())
        }
    }

    @Test
    fun `production transport verifies signed HTTP and refuses redirects`() = runBlocking {
        val server = HttpServer.create(InetSocketAddress("127.0.0.1", 0), 0)
        val endpointRequests = AtomicInteger()
        val redirectRequests = AtomicInteger()
        val http = HttpClient()
        try {
            server.createContext("/bootstrap") { exchange ->
                exchange.use {
                    if (endpointRequests.getAndIncrement() == 0) {
                        val payload = validBody.encodeToByteArray()
                        exchange.responseHeaders.set("Content-Type", "application/json")
                        exchange.responseHeaders.set("ETag", etag)
                        exchange.sendResponseHeaders(200, payload.size.toLong())
                        exchange.responseBody.write(payload)
                    } else {
                        exchange.responseHeaders.set("Location", "/redirect-target")
                        exchange.sendResponseHeaders(302, -1)
                    }
                }
            }
            server.createContext("/redirect-target") { exchange ->
                redirectRequests.incrementAndGet()
                exchange.use { it.sendResponseHeaders(304, -1) }
            }
            server.start()
            val localOrigin = "http://127.0.0.1:${server.address.port}"
            val httpProfile = profile.copy(apiRoot = "$localOrigin/", manifestPath = "/bootstrap")
            Harness(signingTrust = trust(apiOrigin = localOrigin), backendProfile = httpProfile, http = http).use { harness ->
                assertEquals(ManifestBootstrapSource.REMOTE, assertIs<ManifestBootstrapState.Ready>(harness.load()).source)
                assertLocal(harness)
                assertNull(harness.cached())
                assertEquals(2, endpointRequests.get())
                assertEquals(0, redirectRequests.get())
            }
        } finally {
            http.close()
            server.stop(0)
        }
    }

    private suspend fun assertLocal(harness: Harness) {
        val result = assertIs<ManifestBootstrapState.Error>(harness.load())
        assertEquals(ManifestBootstrapSource.LOCAL, result.source)
        assertTrue(harness.store.features.value.isEnabled("content.blog"))
        assertFalse(harness.store.features.value.isEnabled("commerce.core"))
    }

    private fun trust(
        version: String = "v1",
        keys: Map<String, String> = pins,
        tenantId: String = tenant,
        apiOrigin: String = origin,
    ) = ManifestSigningTrust(BackendKind.WORDPRESS, tenantId, apiOrigin, version, keys)

    private inner class Harness(
        cache: InMemoryLastKnownGoodManifestCache? = null,
        tenantId: String = tenant,
        signingTrust: ManifestSigningTrust = trust(),
        adapter: ManifestSignatureVerifier? = jcaFixtureVerifier,
        backendProfile: BackendProfile = profile,
        http: HttpClient? = null,
    ) : AutoCloseable {
        private val namespace = backendProfile.privateSessionNamespace(tenantId)
        var now = fixtureTime
        var response = RemoteManifestResponse(200, validBody, etag)
        var beforeResponse: () -> Unit = {}
        val requests = mutableListOf<RemoteManifestRequest>()
        private val application = koinApplication {
            modules(remoteManifestModule(fixture.text("appVersion")) { now }, module {
                single { backendProfile }
                single { TenantConfig(id = tenantId) }
                single { namespace }
                single { local }
                single { ceiling }
                if (cache != null) single { cache }
                single { signingTrust }
                if (adapter != null) single<ManifestSignatureVerifier> { adapter }
                if (http != null) {
                    single { http }
                } else {
                    single<RemoteManifestTransport> {
                        RemoteManifestTransport {
                            requests += it
                            beforeResponse()
                            response
                        }
                    }
                }
            })
        }
        val store = application.koin.get<EffectiveFeatureStore>()
        private val bootstrap = application.koin.get<FeatureManifestBootstrapCoordinator>()
        private val manifestCache = application.koin.get<InMemoryLastKnownGoodManifestCache>()

        suspend fun load(): ManifestBootstrapState = bootstrap.load().also(store::update)
        fun cached() = manifestCache.read(namespace, now)
        override fun close() = application.close()
    }

    private fun body(id: String): String = cases.getValue(id).getValue("payload").toString()
    private fun JsonObject.text(name: String): String = getValue(name).jsonPrimitive.content

    private val jcaFixtureVerifier = ManifestSignatureVerifier { bytes, signature, rawKey ->
        // RFC 8410 SubjectPublicKeyInfo header for an Ed25519 public key.
        val header = byteArrayOf(48, 42, 48, 5, 6, 3, 43, 101, 112, 3, 33, 0)
        val key = KeyFactory.getInstance("Ed25519").generatePublic(X509EncodedKeySpec(header + rawKey))
        Signature.getInstance("Ed25519").run {
            initVerify(key)
            update(bytes)
            verify(signature)
        }
    }
}
