package com.kazemieh.config.capabilities

import kotlinx.coroutines.runBlocking
import kotlin.test.Test
import kotlin.test.assertEquals
import kotlin.test.assertTrue

class RemoteFeatureManifestClientTest {
    private val profile = BackendProfile(
        kind = BackendKind.WORDPRESS,
        apiRoot = "https://tenant.example.test/wp-json/carmilla/v1/",
        assetRoot = "https://tenant.example.test/",
        allowedAuthHosts = setOf("tenant.example.test"),
        contractVersion = 1,
        manifestPath = "/wp-json/carmilla/v1/client-manifest"
    )

    @Test
    fun `sends trusted url timeout and etag and resolves manifest`() = runBlocking {
        var request: RemoteManifestRequest? = null
        val transport = RemoteManifestTransport {
            request = it
            RemoteManifestResponse(200, validPayload(), "\"v1\"")
        }
        val result = RemoteFeatureManifestClient(
            profile = profile,
            expectedTenantId = "tenant-1",
            transport = transport,
            timeoutMillis = 1_250L,
            ceiling = CompiledFeatureCeiling(setOf("content.blog", "commerce.core", "commerce.physical", "commerce.digital", "wallet"))
        ).fetch("\"old\"")

        assertEquals("https://tenant.example.test/wp-json/carmilla/v1/client-manifest", request?.url)
        assertEquals(1_250L, request?.timeoutMillis)
        assertEquals("\"old\"", request?.ifNoneMatch)
        assertTrue(result is RemoteManifestFetchResult.Success)
        assertTrue((result as RemoteManifestFetchResult.Success).features.isEnabled("commerce.core"))
    }

    @Test
    fun `not modified preserves etag`() = runBlocking {
        val result = RemoteFeatureManifestClient(
            profile = profile,
            expectedTenantId = "tenant-1",
            transport = RemoteManifestTransport { RemoteManifestResponse(304, "", null) },
            ceiling = CompiledFeatureCeiling(setOf("content.blog", "commerce.core", "commerce.physical", "commerce.digital", "wallet"))
        ).fetch("\"cached\"")

        assertEquals(RemoteManifestFetchResult.NotModified("\"cached\""), result)
    }

    @Test
    fun `invalid schema backend tenant unknown feature and timeout fail closed`() = runBlocking {
        val invalidPayloads = listOf(
            validPayload().replace("\"schemaVersion\":1", "\"schemaVersion\":2"),
            validPayload().replace("\"backendProfile\":\"WORDPRESS\"", "\"backendProfile\":\"SPRING\""),
            validPayload().replace("\"tenantId\":\"tenant-1\"", "\"tenantId\":\"other\""),
            validPayload().replace("\"commerce.core\":true", "\"unknown.feature\":true")
        )
        invalidPayloads.forEach { body ->
            val result = RemoteFeatureManifestClient(
                profile = profile,
                expectedTenantId = "tenant-1",
                transport = RemoteManifestTransport { RemoteManifestResponse(200, body, null) },
                ceiling = CompiledFeatureCeiling(setOf("content.blog", "commerce.core", "commerce.physical", "commerce.digital", "wallet"))
            ).fetch()
            assertTrue(result is RemoteManifestFetchResult.Failure)
        }

        val timeout = RemoteFeatureManifestClient(
            profile = profile,
            expectedTenantId = "tenant-1",
            transport = RemoteManifestTransport { error("timeout") },
            ceiling = CompiledFeatureCeiling(setOf("content.blog", "commerce.core", "commerce.physical", "commerce.digital", "wallet"))
        ).fetch()
        assertTrue(timeout is RemoteManifestFetchResult.Failure)
    }

    @Test
    fun `hostMode matching succeeds and mismatching or invalid hostMode fails closed`() = runBlocking {
        val wpProfileWithMode = profile.copy(wordPressHostMode = WordPressHostMode.PLUGIN_ONLY)
        val validPayloadWithMode = validPayload().replace(
            "\"tenantId\":\"tenant-1\",",
            "\"tenantId\":\"tenant-1\",\"hostMode\":\"PLUGIN_ONLY\","
        )

        // Matching hostMode succeeds
        val successResult = RemoteFeatureManifestClient(
            profile = wpProfileWithMode,
            expectedTenantId = "tenant-1",
            transport = RemoteManifestTransport { RemoteManifestResponse(200, validPayloadWithMode, null) },
            ceiling = CompiledFeatureCeiling(setOf("content.blog", "commerce.core", "commerce.physical", "commerce.digital", "wallet"))
        ).fetch()
        assertTrue(successResult is RemoteManifestFetchResult.Success)

        // Mismatched hostMode fails closed
        val mismatchedPayload = validPayloadWithMode.replace("\"PLUGIN_ONLY\"", "\"THEME_ONLY\"")
        val mismatchedResult = RemoteFeatureManifestClient(
            profile = wpProfileWithMode,
            expectedTenantId = "tenant-1",
            transport = RemoteManifestTransport { RemoteManifestResponse(200, mismatchedPayload, null) },
            ceiling = CompiledFeatureCeiling(setOf("content.blog", "commerce.core", "commerce.physical", "commerce.digital", "wallet"))
        ).fetch()
        assertTrue(mismatchedResult is RemoteManifestFetchResult.Failure)

        // Spring profile receiving hostMode fails closed
        val springProfile = BackendProfile(
            kind = BackendKind.SPRING,
            apiRoot = "https://api.example.test/",
            assetRoot = "https://assets.example.test/",
            allowedAuthHosts = setOf("api.example.test"),
            contractVersion = 1,
            manifestPath = "/api/v1/manifest"
        )
        val springPayloadWithHostMode = validPayloadWithMode.replace("\"WORDPRESS\"", "\"SPRING\"")
        val springResult = RemoteFeatureManifestClient(
            profile = springProfile,
            expectedTenantId = "tenant-1",
            transport = RemoteManifestTransport { RemoteManifestResponse(200, springPayloadWithHostMode, null) },
            ceiling = CompiledFeatureCeiling(setOf("content.blog", "commerce.core", "commerce.physical", "commerce.digital", "wallet"))
        ).fetch()
        assertTrue(springResult is RemoteManifestFetchResult.Failure)
    }

    @Test
    fun `integrity verification enforces algorithm keyId canonical payload and never leaks signature`() =
        runBlocking {
            val sig = "a".repeat(88)
            val signedPayload =
                validPayload().dropLast(1) +
                    ""","integrity":{"algorithm":"Ed25519","keyId":"key-v1","signature":"$sig"}}"""
            val ceiling = defaultCeiling()

            var seenCanonical: String? = null
            val accepted =
                RemoteFeatureManifestClient(
                    profile = profile,
                    expectedTenantId = "tenant-1",
                    transport = RemoteManifestTransport { RemoteManifestResponse(200, signedPayload, null) },
                    ceiling = ceiling,
                    requireIntegrity = true,
                    integrityVerifier =
                        ManifestIntegrityVerifier { canonical, integrity ->
                            seenCanonical = canonical
                            integrity.algorithm == "Ed25519" &&
                                integrity.keyId == "key-v1" &&
                                integrity.signature == sig
                        },
                ).fetch()
            assertTrue(accepted is RemoteManifestFetchResult.Success)
            assertTrue(seenCanonical != null && !seenCanonical!!.contains("\"integrity\""))

            // Rejected signature must fail closed without leaking the signature string
            val rejected =
                RemoteFeatureManifestClient(
                    profile = profile,
                    expectedTenantId = "tenant-1",
                    transport = RemoteManifestTransport { RemoteManifestResponse(200, signedPayload, null) },
                    ceiling = ceiling,
                    requireIntegrity = true,
                    integrityVerifier = ManifestIntegrityVerifier { _, _ -> false },
                ).fetch()
            assertTrue(rejected is RemoteManifestFetchResult.Failure)
            assertTrue(!(rejected as RemoteManifestFetchResult.Failure).reason.contains(sig))

            // Missing integrity when required fails closed
            val missing =
                RemoteFeatureManifestClient(
                    profile = profile,
                    expectedTenantId = "tenant-1",
                    transport = RemoteManifestTransport { RemoteManifestResponse(200, validPayload(), null) },
                    ceiling = ceiling,
                    requireIntegrity = true,
                ).fetch()
            assertTrue(missing is RemoteManifestFetchResult.Failure)

            // Unknown algorithm fails closed
            val badAlg = signedPayload.replace("\"Ed25519\"", "\"HS256\"")
            val badAlgResult =
                RemoteFeatureManifestClient(
                    profile = profile,
                    expectedTenantId = "tenant-1",
                    transport = RemoteManifestTransport { RemoteManifestResponse(200, badAlg, null) },
                    ceiling = ceiling,
                    integrityVerifier = ManifestIntegrityVerifier { _, _ -> true },
                ).fetch()
            assertTrue(badAlgResult is RemoteManifestFetchResult.Failure)
        }

    @Test
    fun `temporal bounds reject expired future inverted and malformed timestamps`() =
        runBlocking {
            val ceiling = defaultCeiling()
            val withinWindow = RemoteFeatureManifestClient.parseIso8601EpochMillis("2026-08-26T12:00:00Z")
            val afterExpiry = RemoteFeatureManifestClient.parseIso8601EpochMillis("2026-08-27T00:00:01Z")
            val beforeIssued = RemoteFeatureManifestClient.parseIso8601EpochMillis("2026-08-25T23:50:00Z")

            val valid =
                RemoteFeatureManifestClient(
                    profile = profile,
                    expectedTenantId = "tenant-1",
                    transport = RemoteManifestTransport { RemoteManifestResponse(200, validPayload(), null) },
                    ceiling = ceiling,
                    nowMillisProvider = { withinWindow },
                ).fetch()
            assertTrue(valid is RemoteManifestFetchResult.Success)

            val expired =
                RemoteFeatureManifestClient(
                    profile = profile,
                    expectedTenantId = "tenant-1",
                    transport = RemoteManifestTransport { RemoteManifestResponse(200, validPayload(), null) },
                    ceiling = ceiling,
                    nowMillisProvider = { afterExpiry },
                ).fetch()
            assertTrue(expired is RemoteManifestFetchResult.Failure)

            val future =
                RemoteFeatureManifestClient(
                    profile = profile,
                    expectedTenantId = "tenant-1",
                    transport = RemoteManifestTransport { RemoteManifestResponse(200, validPayload(), null) },
                    ceiling = ceiling,
                    nowMillisProvider = { beforeIssued },
                ).fetch()
            assertTrue(future is RemoteManifestFetchResult.Failure)

            val invertedPayload = validPayload().replace("2026-08-26T00:00:00Z", "2026-08-28T00:00:00Z")
            val inverted =
                RemoteFeatureManifestClient(
                    profile = profile,
                    expectedTenantId = "tenant-1",
                    transport = RemoteManifestTransport { RemoteManifestResponse(200, invertedPayload, null) },
                    ceiling = ceiling,
                ).fetch()
            assertTrue(inverted is RemoteManifestFetchResult.Failure)

            val badDate = validPayload().replace("2026-08-26T00:00:00Z", "not-a-date")
            val malformed =
                RemoteFeatureManifestClient(
                    profile = profile,
                    expectedTenantId = "tenant-1",
                    transport = RemoteManifestTransport { RemoteManifestResponse(200, badDate, null) },
                    ceiling = ceiling,
                ).fetch()
            assertTrue(malformed is RemoteManifestFetchResult.Failure)
        }

    @Test
    fun `minimumAppVersion rejects older app versions and invalid semver`() =
        runBlocking {
            val ceiling = defaultCeiling()
            val payloadMin120 =
                validPayload().replace(
                    "\"minimumAppVersion\":\"1.0.0\"",
                    "\"minimumAppVersion\":\"1.2.0\"",
                )

            val ok =
                RemoteFeatureManifestClient(
                    profile = profile,
                    expectedTenantId = "tenant-1",
                    transport = RemoteManifestTransport { RemoteManifestResponse(200, payloadMin120, null) },
                    ceiling = ceiling,
                    appVersion = "1.2.0",
                ).fetch()
            assertTrue(ok is RemoteManifestFetchResult.Success)

            val tooOld =
                RemoteFeatureManifestClient(
                    profile = profile,
                    expectedTenantId = "tenant-1",
                    transport = RemoteManifestTransport { RemoteManifestResponse(200, payloadMin120, null) },
                    ceiling = ceiling,
                    appVersion = "1.1.9",
                ).fetch()
            assertTrue(tooOld is RemoteManifestFetchResult.Failure)

            val badMin =
                validPayload().replace(
                    "\"minimumAppVersion\":\"1.0.0\"",
                    "\"minimumAppVersion\":\"1.x\"",
                )
            val invalidMin =
                RemoteFeatureManifestClient(
                    profile = profile,
                    expectedTenantId = "tenant-1",
                    transport = RemoteManifestTransport { RemoteManifestResponse(200, badMin, null) },
                    ceiling = ceiling,
                    appVersion = "1.0.0",
                ).fetch()
            assertTrue(invalidMin is RemoteManifestFetchResult.Failure)
        }

    @Test
    fun `WordPress host flags cannot grant client capabilities or bypass unknown feature checks`() = runBlocking {
        suspend fun fetch(kind: BackendKind, extra: String): RemoteManifestFetchResult {
            val payload = validPayload().replace("WORDPRESS", kind.name)
                .replace("\"commerce.core\":true", "\"commerce.core\":false,$extra")
            return RemoteFeatureManifestClient(
                profile = profile.copy(kind = kind, wordPressHostMode = null),
                expectedTenantId = "tenant-1",
                transport = RemoteManifestTransport { RemoteManifestResponse(200, payload, null) },
                ceiling = defaultCeiling(),
            ).fetch()
        }

        val hostFlags = """"theme.base":true,"shop":true,"commerce.wallet":true,"builder.target.web":true,"academy.core":true"""
        val result = fetch(BackendKind.WORDPRESS, hostFlags)
        assertTrue(result is RemoteManifestFetchResult.Success)
        assertTrue(result.features.isEnabled("content.blog"))
        assertTrue("shop" !in result.manifest.features)
        assertEquals(false, result.features.isEnabled("commerce.core"))
        assertEquals(false, result.features.isEnabled("commerce.physical"))
        assertEquals(false, result.features.isEnabled("wallet"))
        assertEquals(false, result.features.isEnabled("academy.core"))
        assertTrue(fetch(BackendKind.SPRING, hostFlags) is RemoteManifestFetchResult.Failure)
        assertTrue(fetch(BackendKind.WORDPRESS, "$hostFlags,\"builder.unknown\":true") is RemoteManifestFetchResult.Failure)
    }

    private fun defaultCeiling() =
        CompiledFeatureCeiling(
            setOf("content.blog", "commerce.core", "commerce.physical", "commerce.digital", "wallet"),
        )

    private fun validPayload() =
        """{"schemaVersion":1,"manifestVersion":"2026.08.1","backendProfile":"WORDPRESS","tenantId":"tenant-1","minimumAppVersion":"1.0.0","issuedAt":"2026-08-26T00:00:00Z","expiresAt":"2026-08-27T00:00:00Z","features":{"content.blog":true,"commerce.core":true,"commerce.physical":true,"commerce.digital":false}}"""
}
