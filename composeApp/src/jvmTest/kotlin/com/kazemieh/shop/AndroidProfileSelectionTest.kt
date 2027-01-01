package com.kazemieh.shop

import com.kazemieh.config.capabilities.BackendKind
import com.kazemieh.config.capabilities.ClientPlatform
import com.kazemieh.config.capabilities.privateSessionNamespace
import kotlin.test.Test
import kotlin.test.assertEquals
import kotlin.test.assertFailsWith
import kotlin.test.assertNotEquals

class AndroidProfileSelectionTest {
    @Test
    fun explicitProfileControlsManifestWithoutChangingBrandOrCeiling() {
        for (sku in listOf("carmila", "academy")) {
            val original = GeneratedProductSpecs.specs.getValue(sku)
            val wp = androidProductConfig(sku, "WORDPRESS")
            val spring = androidProductConfig(sku, "SPRING")
            for ((config, kind) in listOf(wp to BackendKind.WORDPRESS, spring to BackendKind.SPRING)) {
                val spec = config.spec
                assertEquals(original.copy(backendProfile = spec.backendProfile), spec)
                assertEquals(kind, spec.backendProfile.kind)
                assertEquals(original.backendProfile.allowedAuthHosts, spec.backendProfile.allowedAuthHosts)
                assertEquals(original.backendProfile.apiRoot, spec.backendProfile.apiRoot)
                assertEquals(GeneratedProductSpecs.localConfigs.getValue(sku).copy(backendKind = kind), config.local)
                assertEquals(kind, config.local.toManifest().backendKind)
            }
            assertEquals("/wp-json/carmilla/v1/client-manifest", wp.spec.backendProfile.manifestPath)
            assertEquals("/api/v1/manifest", spring.spec.backendProfile.manifestPath)
            assertNotEquals(wp.spec.backendProfile.privateSessionNamespace(original.tenant.id),
                spring.spec.backendProfile.privateSessionNamespace(original.tenant.id))
        }
    }

    @Test
    fun absentOverrideKeepsAllLegacyFlavorsAndInvalidInputsFailClosed() {
        for ((sku, spec) in GeneratedProductSpecs.specs) {
            assertEquals(spec.copy(platform = ClientPlatform.ANDROID), androidProductConfig(sku, "").spec)
        }
        assertFailsWith<IllegalArgumentException> { androidProductConfig("academy", "UNKNOWN") }
        assertFailsWith<IllegalArgumentException> { androidProductConfig("missing", "WORDPRESS") }
    }
}
