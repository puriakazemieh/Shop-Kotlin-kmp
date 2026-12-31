package com.kazemieh.config.capabilities

import kotlinx.coroutines.runBlocking
import kotlin.test.Test
import kotlin.test.assertFalse
import kotlin.test.assertTrue

class ClinicPermissionTest {
    @Test
    fun clinicProductsDoNotRequireAnEnabledBlog() {
        for (id in listOf("clinic.booking", "clinic.therapists")) {
            val manifest = FeatureManifest(
                1, "clinic-only", BackendKind.WORDPRESS, "synthetic",
                mapOf("content.blog" to false, id to true),
            )
            val actual = FeatureCatalog().resolve(manifest)
            assertTrue(actual.isEnabled(id))
            assertFalse(actual.isEnabled("content.blog"))
            assertFalse(actual.isEnabled("clinic.records"))
        }
    }

    private fun resolve(vararg ids: String) = FeatureCatalog().resolve(
        FeatureManifest(1, "clinic-v1", BackendKind.WORDPRESS, "synthetic", (ids.toSet() + "content.blog").associateWith { true }),
    )

    @Test
    fun directoryAndBookingDoNotGrantPrivateAccess() {
        val directory = resolve("clinic.therapists")
        assertTrue(directory.isEnabled("clinic.therapists"))
        assertFalse(directory.isEnabled("clinic.booking"))
        val legacy = resolve("clinic.booking", "clinic.messaging")
        assertTrue(legacy.isEnabled("clinic.therapists"))
        assertFalse(legacy.isEnabled("clinic.messaging"))
        assertFalse(legacy.isEnabled("clinic.records"))
    }

    @Test
    fun compiledCeilingEnforcesPrivatePrerequisites() {
        val all = resolve("clinic.booking", "clinic.consultation", "clinic.records", "clinic.messaging")
        assertTrue(all.isEnabled("clinic.records"))
        assertTrue(all.isEnabled("clinic.messaging"))
        for (missing in setOf("clinic.booking", "clinic.consultation")) {
            val limited = CompiledFeatureCeiling(all.asMap().keys - missing).apply(all)
            assertFalse(limited.isEnabled("clinic.records"))
            assertFalse(limited.isEnabled("clinic.messaging"))
        }
    }

    @Test
    fun onlyCanonicalWordPressGrantsCanUnlockSensitiveFields() = runBlocking {
        val profile = BackendProfile(
            BackendKind.WORDPRESS, "https://example.test/", "https://example.test/",
            setOf("example.test"), 1, "/wp-json/carmilla/v1/client-manifest",
        )
        suspend fun fetch(extra: String): ResolvedFeatures {
            val body = """{"schemaVersion":1,"manifestVersion":"1","backendProfile":"WORDPRESS","tenantId":"synthetic",
                "features":{"content.blog":true,"clinic.booking":true,$extra}}"""
            val result = RemoteFeatureManifestClient(
                profile = profile,
                expectedTenantId = "synthetic",
                transport = RemoteManifestTransport { RemoteManifestResponse(200, body, null) },
                ceiling = CompiledFeatureCeiling(FeatureCatalog.knownFeatureIds),
            ).fetch()
            assertTrue(result is RemoteManifestFetchResult.Success)
            return result.features
        }
        val aliases = fetch(""""clinic.sessions":true,"consultation.core":true,"clinic.private_records":true""")
        assertFalse(aliases.isEnabled("clinic.consultation"))
        assertFalse(aliases.isEnabled("clinic.records"))
        val canonical = fetch(""""clinic.consultation":true,"clinic.records":true,"clinic.therapists":false""")
        assertTrue(canonical.isEnabled("clinic.records"))
        assertFalse(canonical.isEnabled("clinic.therapists"))
    }
}
