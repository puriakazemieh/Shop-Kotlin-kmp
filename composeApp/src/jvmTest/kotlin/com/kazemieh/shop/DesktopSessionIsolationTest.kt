package com.kazemieh.shop

import com.kazemieh.common.AppResult
import com.kazemieh.common.AuthState
import com.kazemieh.common.isDebugLoggingEnabled
import com.kazemieh.config.capabilities.BackendKind
import com.kazemieh.config.capabilities.ClientPlatform
import com.kazemieh.config.capabilities.PrivateSessionNamespace
import com.kazemieh.config.capabilities.ProductBuildSpec
import com.kazemieh.config.capabilities.TenantConfig
import com.kazemieh.data.local.ProfileLocalDataSource
import com.kazemieh.data.local.TokenManager
import com.kazemieh.domain.auth.AuthRepository
import com.kazemieh.domain.payment.DistributionChannel
import com.kazemieh.network.common.ApiConfig
import com.sun.net.httpserver.HttpServer
import io.ktor.client.HttpClient
import io.ktor.client.request.get
import io.ktor.http.HttpStatusCode
import kotlinx.coroutines.flow.first
import kotlinx.coroutines.runBlocking
import org.koin.core.context.GlobalContext
import org.koin.core.context.stopKoin
import java.net.InetSocketAddress
import java.util.concurrent.LinkedBlockingQueue
import kotlin.test.Test
import kotlin.test.assertEquals
import kotlin.test.assertIs
import kotlin.test.assertNotEquals
import kotlin.test.assertNull

class DesktopSessionIsolationTest {
    @Test
    fun desktopDoesNotReusePrivateStateWhenChangingTenantOrBackend() = runBlocking {
        val requests = LinkedBlockingQueue<Pair<String, String?>>()
        val server = HttpServer.create(InetSocketAddress("127.0.0.1", 0), 0)
        server.createContext("/") { exchange ->
            exchange.use {
                val path = it.requestURI.path
                requests.add(path to it.requestHeaders.getFirst("Authorization"))
                when {
                    path.endsWith("/api/auth/login") && it.requestMethod == "POST" -> {
                        it.requestBody.readBytes()
                        val body = """
                            {"accessToken":"synthetic-access","refreshToken":"synthetic-refresh",
                             "user":{"id":11,"email":null,"city":null,"postalCode":null,"role":"USER"}}
                        """.trimIndent().toByteArray()
                        it.responseHeaders.set("Content-Type", "application/json")
                        it.sendResponseHeaders(200, body.size.toLong())
                        it.responseBody.write(body)
                    }
                    path.endsWith("/api/profile-probe") -> it.sendResponseHeaders(204, -1)
                    else -> it.sendResponseHeaders(404, -1)
                }
            }
        }

        val previousApi = ApiConfig.baseUrlOverride
        val previousLogging = isDebugLoggingEnabled
        var client: HttpClient? = null
        fun stopProfile() {
            client?.close()
            client = null
            stopKoin()
        }

        suspend fun checkProfile(sku: String, tenant: String, backend: BackendKind, path: String): PrivateSessionNamespace {
            val origin = "http://127.0.0.1:${server.address.port}/$path/"
            initKoin(sku = sku, apiBaseUrlOverride = origin, desktopTenant = TenantConfig(tenant))
            val koin = GlobalContext.get()
            val spec = koin.get<ProductBuildSpec>()
            val namespace = koin.get<PrivateSessionNamespace>()
            assertEquals(ClientPlatform.DESKTOP, spec.platform)
            assertEquals(DistributionChannel.DESKTOP, koin.get<DistributionChannel>())
            assertEquals(backend, namespace.backendKind)
            assertEquals(tenant, namespace.tenantId)
            assertEquals(origin, namespace.origin)
            assertEquals(AuthState.Unauthenticated, koin.get<AuthRepository>().authState.value)
            assertNull(koin.get<TokenManager>().getAccessToken())
            assertNull(koin.get<ProfileLocalDataSource>().observeProfile().first())

            val http = koin.get<HttpClient>()
            client = http
            assertEquals(HttpStatusCode.NoContent, http.get("api/profile-probe").status)
            assertEquals("/$path/api/profile-probe" to null, requests.remove())
            return namespace
        }

        suspend fun checkLogin(path: String) {
            val koin = GlobalContext.get()
            assertIs<AppResult.Success<*>>(koin.get<AuthRepository>().login("synthetic@example.invalid", "synthetic"))
            assertEquals("/$path/api/auth/login" to null, requests.remove())
            assertEquals(11L, koin.get<ProfileLocalDataSource>().observeProfile().first()?.id)
            assertEquals("synthetic-access", koin.get<TokenManager>().getAccessToken())
            assertEquals(HttpStatusCode.NoContent, koin.get<HttpClient>().get("api/profile-probe").status)
            assertEquals("/$path/api/profile-probe" to "Bearer synthetic-access", requests.remove())
        }

        server.start()
        try {
            isDebugLoggingEnabled = true
            val first = checkProfile("carmila", "qa-a", BackendKind.WORDPRESS, "wp")
            checkLogin("wp")
            stopProfile()

            val second = checkProfile("carmila", "qa-b", BackendKind.WORDPRESS, "wp")
            assertNotEquals(first, second)
            stopProfile()

            val spring = checkProfile("academy", "qa-b", BackendKind.SPRING, "spring")
            assertNotEquals(second, spring)
            checkLogin("spring")
            stopProfile()

            assertEquals(first, checkProfile("carmila", "qa-a", BackendKind.WORDPRESS, "wp"))
        } finally {
            stopProfile()
            server.stop(0)
            isDebugLoggingEnabled = previousLogging
            ApiConfig.baseUrlOverride = previousApi
        }
    }
}
