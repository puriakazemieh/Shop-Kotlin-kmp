package com.kazemieh.config.capabilities

import kotlinx.coroutines.runBlocking
import kotlin.test.Test
import kotlin.test.assertEquals
import kotlin.test.assertFailsWith
import kotlin.test.assertFalse
import kotlin.test.assertIs
import kotlin.test.assertNotEquals
import kotlin.test.assertTrue

class WordPressCanonicalContractTest {
    private val ceiling =
        CompiledFeatureCeiling(
            setOf("content.blog", "commerce.core", "academy.core"),
        )

    private fun wpManifestJson(
        hostMode: String,
        tenantId: String = "1",
        backendProfile: String = "WORDPRESS",
        academyEnabled: Boolean = false,
    ): String =
        """
        {
          "schemaVersion": 1,
          "manifestVersion": "2026.08.1",
          "backendProfile": "$backendProfile",
          "hostMode": "$hostMode",
          "providerMetadata": {
            "mode": "$hostMode",
            "backendProfile": "$backendProfile",
            "kernelVersion": "1.0.0"
          },
          "tenantId": "$tenantId",
          "minimumAppVersion": "1.0.0",
          "issuedAt": "2026-11-29T12:00:00+00:00",
          "expiresAt": "2026-11-30T12:00:00+00:00",
          "features": {
            "content.blog": true,
            "commerce.core": true,
            "academy.core": $academyEnabled
          }
        }
        """.trimIndent()

    @Test
    fun `decodes canonical WordPress manifest across all three host modes and syncs feature-off`() =
        runBlocking {
            val modes =
                listOf(
                    "theme" to WordPressHostMode.THEME_ONLY,
                    "plugin" to WordPressHostMode.PLUGIN_ONLY,
                    "co-install" to WordPressHostMode.CO_INSTALL,
                    "THEME_ONLY" to WordPressHostMode.THEME_ONLY,
                    "PLUGIN_ONLY" to WordPressHostMode.PLUGIN_ONLY,
                    "CO_INSTALL" to WordPressHostMode.CO_INSTALL,
                )

            for ((wireMode, expectedMode) in modes) {
                val profile = BootstrapProfiles.wordpress("https://shop.example.com/wp-json/carmilla/v1", expectedMode)
                val client =
                    RemoteFeatureManifestClient(
                        profile = profile,
                        expectedTenantId = "1",
                        transport =
                            RemoteManifestTransport {
                                RemoteManifestResponse(
                                    200,
                                    wpManifestJson(wireMode, academyEnabled = false),
                                    "\"etag-1\"",
                                )
                            },
                        ceiling = ceiling,
                    )
                val result = client.fetch()
                val success = assertIs<RemoteManifestFetchResult.Success>(result)
                assertEquals(BackendKind.WORDPRESS, success.manifest.backendKind)
                assertEquals("1", success.manifest.tenantId)
                assertFalse(success.features.isEnabled("academy.core"))
                assertTrue(success.features.isEnabled("commerce.core"))
            }
        }

    @Test
    fun `rejects 401 403 tenant mismatch hostMode mismatch and backend mismatch`() =
        runBlocking<Unit> {
            val profile =
                BootstrapProfiles.wordpress(
                    "https://shop.example.com/wp-json/carmilla/v1",
                    WordPressHostMode.CO_INSTALL,
                )

            for (status in listOf(401, 403)) {
                val client =
                    RemoteFeatureManifestClient(
                        profile = profile,
                        expectedTenantId = "1",
                        transport = RemoteManifestTransport { RemoteManifestResponse(status, "", null) },
                        ceiling = ceiling,
                    )
                val result = client.fetch()
                assertIs<RemoteManifestFetchResult.Failure>(result)
                assertTrue(result.reason.contains(status.toString()))
            }

            val tenantMismatch =
                RemoteFeatureManifestClient(
                    profile = profile,
                    expectedTenantId = "1",
                    transport =
                        RemoteManifestTransport {
                            RemoteManifestResponse(200, wpManifestJson("co-install", tenantId = "99"), null)
                        },
                    ceiling = ceiling,
                ).fetch()
            assertIs<RemoteManifestFetchResult.Failure>(tenantMismatch)

            val modeMismatch =
                RemoteFeatureManifestClient(
                    profile = profile,
                    expectedTenantId = "1",
                    transport =
                        RemoteManifestTransport {
                            RemoteManifestResponse(200, wpManifestJson("theme"), null)
                        },
                    ceiling = ceiling,
                ).fetch()
            assertIs<RemoteManifestFetchResult.Failure>(modeMismatch)

            val backendMismatch =
                RemoteFeatureManifestClient(
                    profile = profile,
                    expectedTenantId = "1",
                    transport =
                        RemoteManifestTransport {
                            RemoteManifestResponse(200, wpManifestJson("co-install", backendProfile = "SPRING"), null)
                        },
                    ceiling = ceiling,
                ).fetch()
            assertIs<RemoteManifestFetchResult.Failure>(backendMismatch)
        }

    @Test
    fun `enforces trusted origin and tenant-hostMode cache isolation`() {
        assertFailsWith<IllegalArgumentException> {
            PrivateSessionNamespace(BackendKind.WORDPRESS, "1", "http://evil.example.com", WordPressHostMode.CO_INSTALL)
        }

        val themeNs =
            BootstrapProfiles
                .wordpress(
                    "https://shop.example.com/wp-json/carmilla/v1",
                    WordPressHostMode.THEME_ONLY,
                ).privateSessionNamespace("1")
        val pluginNs =
            BootstrapProfiles
                .wordpress(
                    "https://shop.example.com/wp-json/carmilla/v1",
                    WordPressHostMode.PLUGIN_ONLY,
                ).privateSessionNamespace("1")
        val tenant2Ns =
            BootstrapProfiles
                .wordpress(
                    "https://shop.example.com/wp-json/carmilla/v1",
                    WordPressHostMode.THEME_ONLY,
                ).privateSessionNamespace("2")

        assertNotEquals(themeNs.fingerprint, pluginNs.fingerprint)
        assertNotEquals(themeNs.fingerprint, tenant2Ns.fingerprint)
    }
}
