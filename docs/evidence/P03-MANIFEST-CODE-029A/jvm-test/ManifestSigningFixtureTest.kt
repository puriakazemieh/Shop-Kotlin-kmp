package com.kazemieh.config.capabilities

import java.io.File
import java.security.KeyFactory
import java.security.Signature
import java.security.spec.X509EncodedKeySpec
import java.util.Base64
import kotlinx.coroutines.runBlocking
import kotlinx.serialization.json.Json
import kotlinx.serialization.json.JsonObject
import kotlinx.serialization.json.jsonArray
import kotlinx.serialization.json.jsonObject
import kotlinx.serialization.json.jsonPrimitive
import kotlinx.serialization.json.long
import kotlin.test.Test
import kotlin.test.assertEquals
import kotlin.test.assertIs
import kotlin.test.assertTrue

class ManifestSigningFixtureTest {
    private val fixture = Json.parseToJsonElement(File(System.getProperty("manifest.signing.fixture")).readText()).jsonObject

    @Test
    fun canonicalEncoding() {
        assertEquals("1", fixture.text("fixtureVersion"))
        val probe = fixture.getValue("encodingProbe").jsonObject
        assertEquals(
            probe.text("canonicalUtf8"),
            RemoteFeatureManifestClient.canonicalizeJson(probe.getValue("value")),
        )
        println("PASS canonical-encoding")
    }

    @Test
    fun manifestSigningCases() = runBlocking {
        val cases = fixture.getValue("cases").jsonArray
        assertEquals(7, cases.size)
        for (element in cases) {
            val case = element.jsonObject
            val id = case.text("id")
            val expected = case.text("expected")
            val kind = BackendKind.valueOf(case.text("profile"))
            val trusted = fixture.getValue("trustedProfiles").jsonObject.getValue(kind.name).jsonObject
            val keys = trusted.getValue("keys").jsonObject
            val origin = trusted.text("origin")
            val wordpress = kind == BackendKind.WORDPRESS
            val profile = BackendProfile(
                kind = kind,
                apiRoot = if (wordpress) "$origin/wp-json/carmilla/v1/" else "$origin/api/v1/",
                assetRoot = "$origin/",
                allowedAuthHosts = setOf(origin.substringAfter("https://")),
                contractVersion = 1,
                manifestPath = if (wordpress) "/wp-json/carmilla/v1/client-manifest" else "/api/v1/manifest",
                wordPressHostMode = if (wordpress) WordPressHostMode.PLUGIN_ONLY else null,
            )
            val payload = case.getValue("payload").jsonObject
            val canonical = case.text("canonicalUtf8")
            assertEquals(
                canonical,
                RemoteFeatureManifestClient.canonicalizeJson(JsonObject(payload - "integrity")),
                id,
            )
            var verifierResult: String? = null
            val result = RemoteFeatureManifestClient(
                profile = profile,
                expectedTenantId = trusted.text("tenantId"),
                transport = RemoteManifestTransport { RemoteManifestResponse(200, payload.toString(), "\"fixture\"") },
                ceiling = CompiledFeatureCeiling(setOf("content.blog", "commerce.core", "commerce.physical")),
                appVersion = fixture.text("appVersion"),
                nowMillisProvider = { fixture.getValue("nowEpochMillis").jsonPrimitive.long },
                requireIntegrity = true,
                integrityVerifier = ManifestIntegrityVerifier { receivedCanonical, integrity ->
                    assertEquals(canonical, receivedCanonical, id)
                    val publicKey = keys[integrity.keyId]?.jsonPrimitive?.content
                    if (publicKey == null) {
                        verifierResult = "unknown-key"
                        false
                    } else {
                        val valid = verify(publicKey, integrity.signature, receivedCanonical)
                        verifierResult = if (valid) "accepted" else "invalid-signature"
                        valid
                    }
                },
            ).fetch()
            val actual = when (result) {
                is RemoteManifestFetchResult.Success -> {
                    assertEquals("accepted", verifierResult, id)
                    assertTrue(result.features.isEnabled("commerce.physical"), id)
                    "accepted"
                }
                is RemoteManifestFetchResult.Failure -> when {
                    result.reason == "Manifest integrity is required." -> "missing-integrity"
                    result.reason.startsWith("Manifest tenant mismatch:") -> "tenant-mismatch"
                    result.reason.startsWith("Manifest backend mismatch:") -> "profile-mismatch"
                    result.reason == "Manifest integrity verification failed." -> assertIs<String>(verifierResult, id)
                    else -> error("$id: ${result.reason}")
                }
                is RemoteManifestFetchResult.NotModified -> error("$id: unexpected 304")
            }
            assertEquals(expected, actual, id)
            println("PASS $id: $actual")
        }
    }

    private fun JsonObject.text(name: String): String = getValue(name).jsonPrimitive.content

    private fun verify(publicKey: String, signature: String, canonical: String): Boolean {
        val decoder = Base64.getUrlDecoder()
        val rawKey = decoder.decode(publicKey)
        val rawSignature = decoder.decode(signature)
        assertEquals(32, rawKey.size)
        assertEquals(64, rawSignature.size)
        // RFC 8410 SubjectPublicKeyInfo header for a raw 32-byte Ed25519 public key.
        val spkiHeader = byteArrayOf(48, 42, 48, 5, 6, 3, 43, 101, 112, 3, 33, 0)
        val key = KeyFactory.getInstance("Ed25519").generatePublic(X509EncodedKeySpec(spkiHeader + rawKey))
        return Signature.getInstance("Ed25519").run {
            initVerify(key)
            update(canonical.toByteArray(Charsets.UTF_8))
            verify(rawSignature)
        }
    }
}
