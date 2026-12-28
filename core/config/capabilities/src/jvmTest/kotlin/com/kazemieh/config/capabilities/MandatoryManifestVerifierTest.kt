package com.kazemieh.config.capabilities

import kotlinx.coroutines.runBlocking
import kotlin.test.Test
import kotlin.test.assertIs

class MandatoryManifestVerifierTest {
    @Test
    fun `integrity cannot be marked mandatory without a verifier`() = runBlocking {
        val body = """
            {"schemaVersion":1,"manifestVersion":"2026.08.1","backendProfile":"SPRING","tenantId":"fixture",
             "features":{"content.blog":true},
             "integrity":{"algorithm":"Ed25519","keyId":"fixture-v1","signature":"${"a".repeat(86)}"}}
        """.trimIndent()
        val client = RemoteFeatureManifestClient(
            profile = BootstrapProfiles.spring("https://spring.example.test/"),
            expectedTenantId = "fixture",
            transport = RemoteManifestTransport { RemoteManifestResponse(200, body, null) },
            ceiling = CompiledFeatureCeiling(setOf("content.blog")),
            requireIntegrity = true,
        )
        assertIs<RemoteManifestFetchResult.Failure>(client.fetch())
        Unit
    }
}
