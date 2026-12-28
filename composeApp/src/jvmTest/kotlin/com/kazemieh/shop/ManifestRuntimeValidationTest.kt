package com.kazemieh.shop

import com.kazemieh.config.capabilities.BackendKind
import com.kazemieh.config.capabilities.BackendProfile
import com.kazemieh.config.capabilities.CompiledFeatureCeiling
import com.kazemieh.config.capabilities.RemoteFeatureManifestClient
import com.kazemieh.config.capabilities.RemoteManifestFetchResult
import com.kazemieh.config.capabilities.TenantConfig
import com.sun.net.httpserver.HttpServer
import io.ktor.client.HttpClient
import java.net.InetSocketAddress
import kotlin.test.Test
import kotlin.test.assertEquals
import kotlin.test.assertIs
import kotlin.time.Clock
import kotlin.time.Duration.Companion.minutes
import kotlinx.coroutines.runBlocking
import org.koin.dsl.koinApplication
import org.koin.dsl.module

class ManifestRuntimeValidationTest {
    @Test
    fun `manifest expired according to the system clock is rejected over HTTP`() = runBlocking {
        val version = GeneratedProductSpecs.specs.getValue("carmila").buildIdentity.versionName
        withClient(version, manifest(minimumVersion = version, expired = true)) { client ->
            val result = assertIs<RemoteManifestFetchResult.Failure>(client.fetch())
            assertEquals("Manifest has expired.", result.reason)
        }
    }

    @Test
    fun `manifest rejects a minimum above a native two part app version over HTTP`() = runBlocking {
        withClient("2.4", manifest(minimumVersion = "2.4.0")) { client ->
            assertIs<RemoteManifestFetchResult.Success>(client.fetch())
        }
        withClient("2.4", manifest(minimumVersion = "2.4.1")) { client ->
            val result = assertIs<RemoteManifestFetchResult.Failure>(client.fetch())
            assertEquals(true, result.requiresAppUpdate)
            assertEquals("App version is below manifest minimumAppVersion.", result.reason)
        }
    }

    private suspend fun withClient(
        appVersion: String,
        body: String,
        verify: suspend (RemoteFeatureManifestClient) -> Unit,
    ) {
        val server = HttpServer.create(InetSocketAddress("127.0.0.1", 0), 0)
        val http = HttpClient()
        val origin = "http://127.0.0.1:${server.address.port}/"
        val application = koinApplication {
            modules(remoteManifestModule(appVersion), module {
                single { http }
                single { BackendProfile(BackendKind.WORDPRESS, origin, origin, setOf("127.0.0.1"), 1, "/manifest") }
                single { TenantConfig("manifest-qa") }
                single { CompiledFeatureCeiling(setOf("content.blog")) }
            })
        }
        try {
            server.createContext("/manifest") { exchange ->
                val bytes = body.encodeToByteArray()
                exchange.responseHeaders.set("Content-Type", "application/json")
                exchange.sendResponseHeaders(200, bytes.size.toLong())
                exchange.responseBody.use { it.write(bytes) }
            }
            server.start()
            verify(application.koin.get())
        } finally {
            application.close()
            http.close()
            server.stop(0)
        }
    }

    private fun manifest(minimumVersion: String, expired: Boolean = false): String {
        val now = Clock.System.now()
        val expiresAt = if (expired) now - 1.minutes else now + 5.minutes
        return """
            {
              "schemaVersion": 1,
              "manifestVersion": "1.0.0",
              "backendProfile": "WORDPRESS",
              "tenantId": "manifest-qa",
              "minimumAppVersion": "$minimumVersion",
              "issuedAt": "${now - 2.minutes}",
              "expiresAt": "$expiresAt",
              "features": { "content.blog": true }
            }
        """.trimIndent()
    }
}
