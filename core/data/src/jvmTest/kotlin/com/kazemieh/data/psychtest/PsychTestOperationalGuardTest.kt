package com.kazemieh.data.psychtest

import com.kazemieh.common.AppResult
import com.kazemieh.config.capabilities.AssetUrlResolver
import com.kazemieh.config.capabilities.BackendKind
import com.kazemieh.config.capabilities.DefaultEffectiveFeatureStore
import com.kazemieh.config.capabilities.EffectiveFeatureStore
import com.kazemieh.config.capabilities.FeatureUseCaseGuard
import com.kazemieh.config.capabilities.ManifestBootstrapSource
import com.kazemieh.config.capabilities.ManifestBootstrapState
import com.kazemieh.config.capabilities.PrivateSessionNamespace
import com.kazemieh.config.capabilities.ResolvedFeatures
import com.kazemieh.data.di.dataModule
import com.kazemieh.data.di.platformModule
import com.kazemieh.data.local.TokenManager
import com.kazemieh.domain.psychtest.AdminPsychTestRepository
import com.kazemieh.domain.psychtest.PsychTestRepository
import com.kazemieh.network.common.ApiConfig
import com.kazemieh.network.di.networkModule
import com.sun.net.httpserver.HttpServer
import kotlinx.coroutines.runBlocking
import org.koin.core.Koin
import org.koin.core.KoinApplication
import org.koin.core.module.Module
import org.koin.dsl.koinApplication
import org.koin.dsl.module
import java.net.InetSocketAddress
import java.util.concurrent.atomic.AtomicInteger
import kotlin.test.AfterTest
import kotlin.test.BeforeTest
import kotlin.test.Test
import kotlin.test.assertEquals
import kotlin.test.assertIs
import kotlin.test.assertTrue

class PsychTestOperationalGuardTest {
    private lateinit var server: HttpServer
    private val requestCount = AtomicInteger(0)
    private val requestHeadersList = mutableListOf<Map<String, String>>()
    private val originalBaseUrl = ApiConfig.baseUrlOverride

    private val namespace =
        PrivateSessionNamespace(
            backendKind = BackendKind.WORDPRESS,
            tenantId = "psychtest-guard-test",
            origin = "http://127.0.0.1",
        )

    private val testAssetUrlResolver =
        object : AssetUrlResolver {
            override fun resolve(path: String): String = path
        }

    private var activeKoinApp: KoinApplication? = null

    private fun createKoin(testModule: Module): Koin {
        activeKoinApp?.close()
        val app =
            koinApplication {
                modules(networkModule, dataModule, platformModule(), testModule)
            }
        activeKoinApp = app
        return app.koin
    }

    @BeforeTest
    fun setup() {
        requestCount.set(0)
        requestHeadersList.clear()

        server = HttpServer.create(InetSocketAddress("127.0.0.1", 0), 0)
        server.createContext("/") { exchange ->
            requestCount.incrementAndGet()
            val path = exchange.requestURI.path
            val headersMap = exchange.requestHeaders.entries.associate { (k, v) -> k to v.joinToString(",") }
            synchronized(requestHeadersList) {
                requestHeadersList.add(headersMap)
            }

            // Server-side ownership / authorization simulation
            if (path.contains("/api/my-psych-tests/999")) {
                val forbiddenBody = """{"message":"Access denied: test attempt belongs to another user"}"""
                exchange.responseHeaders.add("Content-Type", "application/json")
                val bytes = forbiddenBody.toByteArray(Charsets.UTF_8)
                exchange.sendResponseHeaders(403, bytes.size.toLong())
                exchange.responseBody.write(bytes)
                exchange.close()
                return@createContext
            }

            val responseBody =
                when {
                    path.contains("/api/psych-tests/sample-test") ->
                        "{\"id\":1,\"title\":\"Sample Test\",\"slug\":\"sample-test\"," +
                            "\"description\":\"Sample Desc\",\"" +
                            "price\":0.0,\"resultMode\":\"AUTOMATIC\",\"owned\":true,\"questions\":[]}"
                    path.contains("/api/psych-tests") -> """[]"""
                    path.contains("/api/my-psych-tests/1/questions") ->
                        """{"id":1,"title":"Quiz","slug":"demo","price":0.0,"resultMode":"AUTO","owned":true,
                            "draftAnswers":{"0":0,"1":-1},"attemptStatus":"IN_PROGRESS",
                            "questions":[{"index":0,"text":"A","options":[{"text":"X","score":null}]}]}"""
                    path.contains("/api/my-psych-tests/1/draft") -> """{"saved":true}"""
                    path.contains("/api/my-psych-tests/1/submit") ->
                        "{\"id\":1,\"testId\":1,\"testTitle\":\"Sample Test\"," +
                            "\"status\":\"COMPLETED\",\"resultMode\":\"" +
                            "AUTOMATIC\",\"totalScore\":85.0}"
                    path.contains("/api/my-psych-tests") -> """[]"""
                    path.contains("/api/admin/psych-tests/pending-interpretations") -> """[]"""
                    path.contains("/api/admin/psych-tests/1") ->
                        "{\"id\":1,\"title\":\"Sample Test\",\"slug\":\"sample-test\"," +
                            "\"price\":0.0,\"resultMode\":\"AUT" +
                            "OMATIC\",\"isPublished\":true,\"questions\":[],\"ranges\":[]}"
                    path.contains("/api/admin/psych-tests") -> """[]"""
                    else -> "{}"
                }

            exchange.responseHeaders.add("Content-Type", "application/json")
            val bytes = responseBody.toByteArray(Charsets.UTF_8)
            exchange.sendResponseHeaders(200, bytes.size.toLong())
            exchange.responseBody.write(bytes)
            exchange.close()
        }
        server.start()

        ApiConfig.baseUrlOverride = "http://127.0.0.1:${server.address.port}/"
    }

    @AfterTest
    fun tearDown() {
        activeKoinApp?.close()
        activeKoinApp = null
        server.stop(0)
        ApiConfig.baseUrlOverride = originalBaseUrl
    }

    private fun assertBlockedByFeature(
        result: AppResult<*>,
        featureId: String,
        label: String,
    ) {
        assertIs<AppResult.Error>(result)
        assertEquals(403, result.code)
        assertTrue(result.message.toString().contains(featureId))
        assertEquals(0, requestCount.get(), "$label must produce 0 network requests when $featureId is disabled")
    }

    @Test
    fun `when psych test is disabled in DI then repositories emit 0 requests to transport and fail closed`() =
        runBlocking {
            val store: EffectiveFeatureStore =
                DefaultEffectiveFeatureStore(
                    ResolvedFeatures.fromMap(mapOf("psych.tests" to false)),
                )
            val testModule =
                module {
                    single<EffectiveFeatureStore> { store }
                    single { FeatureUseCaseGuard(store) }
                    single { namespace }
                    single<AssetUrlResolver> { testAssetUrlResolver }
                }
            val koin = createKoin(testModule)
            val psychRepo = koin.get<PsychTestRepository>()
            val adminPsychRepo = koin.get<AdminPsychTestRepository>()

            assertBlockedByFeature(psychRepo.getTests(), "psych.tests", "getTests")
            assertBlockedByFeature(psychRepo.getTest("sample-test"), "psych.tests", "getTest")
            assertBlockedByFeature(psychRepo.getMyTests(), "psych.tests", "getMyTests")
            assertBlockedByFeature(psychRepo.getUserTestQuestions(1L), "psych.tests", "getUserTestQuestions")
            assertBlockedByFeature(psychRepo.saveDraft(1L, mapOf(0 to 0)), "psych.tests", "draft")
            assertBlockedByFeature(psychRepo.submit(1L, mapOf(0 to 1)), "psych.tests", "submit")
            assertBlockedByFeature(adminPsychRepo.list(), "psych.tests", "Admin list")
            assertBlockedByFeature(adminPsychRepo.detail(1L), "psych.tests", "Admin detail")
            assertBlockedByFeature(
                adminPsychRepo.pendingInterpretations(),
                "psych.tests",
                "Admin pendingInterpretations",
            )
        }

    @Test
    fun `when psych test is enabled then valid requests reach transport and increment request counter`() =
        runBlocking {
            val store: EffectiveFeatureStore =
                DefaultEffectiveFeatureStore(
                    ResolvedFeatures.fromMap(
                        mapOf(
                            "admin.mobile" to true,
                            "psych.tests" to true,
                        ),
                    ),
                )
            val guard = FeatureUseCaseGuard(store)

            val testModule =
                module {
                    single<EffectiveFeatureStore> { store }
                    single { guard }
                    single { namespace }
                    single<AssetUrlResolver> { testAssetUrlResolver }
                }

            val koin = createKoin(testModule)

            val tokenManager = koin.get<TokenManager>()
            tokenManager.saveTokens("synthetic-psych-bearer-token", "synthetic-psych-refresh-token")

            val psychRepo = koin.get<PsychTestRepository>()
            val adminPsychRepo = koin.get<AdminPsychTestRepository>()

            // 1. getTests call with feature enabled
            val testsResult = psychRepo.getTests()
            assertIs<AppResult.Success<*>>(testsResult)
            assertEquals(
                1,
                requestCount.get(),
                "Enabled psych.tests must forward getTests request to transport (count=1)",
            )

            // 2. getMyTests call with feature enabled
            val myTestsResult = psychRepo.getMyTests()
            assertIs<AppResult.Success<*>>(myTestsResult)
            assertEquals(
                2,
                requestCount.get(),
                "Enabled psych.tests must forward getMyTests request to transport (count=2)",
            )

            // 3. getUserTestQuestions call with feature enabled
            val questionsResult = psychRepo.getUserTestQuestions(1L)
            assertIs<AppResult.Success<*>>(questionsResult)
            assertEquals(
                3,
                requestCount.get(),
                "Enabled psych.tests must forward getUserTestQuestions request to transport (count=3)",
            )

            // 4. admin list call with feature enabled
            val adminListResult = adminPsychRepo.list()
            assertIs<AppResult.Success<*>>(adminListResult)
            assertEquals(4, requestCount.get(), "Enabled psych.tests must forward admin list to transport (count=4)")

            // 5. admin pendingInterpretations call with feature enabled
            val adminPendingResult = adminPsychRepo.pendingInterpretations()
            assertIs<AppResult.Success<*>>(adminPendingResult)
            assertEquals(
                5,
                requestCount.get(),
                "Enabled psych.tests must forward admin pendingInterpretations to transport (count=5)",
            )
            val detail = questionsResult.data as com.kazemieh.domain.psychtest.PsychTestDetail
            assertEquals(mapOf(0 to 0), detail.draftAnswers)
            assertIs<AppResult.Success<*>>(psychRepo.saveDraft(1L, mapOf(0 to 0)))
            assertEquals(6, requestCount.get())
        }

    @Test
    fun `auth token is forwarded when enabled and server ownership cannot be bypassed by client toggle`() =
        runBlocking {
            val store: EffectiveFeatureStore =
                DefaultEffectiveFeatureStore(
                    ResolvedFeatures.fromMap(
                        mapOf(
                            "admin.mobile" to true,
                            "psych.tests" to true,
                        ),
                    ),
                )
            val guard = FeatureUseCaseGuard(store)

            val testModule =
                module {
                    single<EffectiveFeatureStore> { store }
                    single { guard }
                    single { namespace }
                    single<AssetUrlResolver> { testAssetUrlResolver }
                }

            val koin = createKoin(testModule)

            val tokenManager = koin.get<TokenManager>()
            tokenManager.saveTokens("psych-bearer-token-xyz", "psych-refresh-token-xyz")

            val psychRepo = koin.get<PsychTestRepository>()

            // 1. Normal authorized call sends bearer header
            val testsResult = psychRepo.getTests()
            assertIs<AppResult.Success<*>>(testsResult)
            assertEquals(1, requestCount.get())

            val lastHeaders = synchronized(requestHeadersList) { requestHeadersList.lastOrNull() }
            val authHeader =
                lastHeaders
                    ?.entries
                    ?.firstOrNull { it.key.equals("Authorization", ignoreCase = true) }
                    ?.value
            assertEquals(
                "Bearer psych-bearer-token-xyz",
                authHeader,
                "Authorization Bearer token must be forwarded on transport",
            )

            // 2. Call to forbidden user test (another user's test questions) - server denies access (HTTP 403)
            val forbiddenResult = psychRepo.getUserTestQuestions(999L)
            assertIs<AppResult.Error>(forbiddenResult)
            assertEquals(
                403,
                forbiddenResult.code,
                "Server ownership check must reject unauthorized access (403) even when client toggle is true",
            )
            assertEquals(
                2,
                requestCount.get(),
                "Request must have reached server where ownership was verified and denied",
            )
        }

    @Test
    fun `dynamic runtime transition - switching feature store state updates repository guard without DI rebuild`() =
        runBlocking {
            val store: EffectiveFeatureStore =
                DefaultEffectiveFeatureStore(
                    ResolvedFeatures.fromMap(
                        mapOf(
                            "psych.tests" to false,
                        ),
                    ),
                )
            val guard = FeatureUseCaseGuard(store)

            val testModule =
                module {
                    single<EffectiveFeatureStore> { store }
                    single { guard }
                    single { namespace }
                    single<AssetUrlResolver> { testAssetUrlResolver }
                }

            val koin = createKoin(testModule)
            val psychRepo = koin.get<PsychTestRepository>()

            // Phase 1: Disabled -> 0 requests, returns 403
            val initialResult = psychRepo.getTests()
            assertIs<AppResult.Error>(initialResult)
            assertEquals(403, initialResult.code)
            assertEquals(0, requestCount.get(), "Initially disabled feature must produce 0 requests")

            // Phase 2: Runtime dynamic update (simulate server manifest fetch or user setting update)
            store.update(
                ManifestBootstrapState.Ready(
                    ResolvedFeatures.fromMap(
                        mapOf(
                            "psych.tests" to true,
                        ),
                    ),
                    ManifestBootstrapSource.REMOTE,
                    "revision-psych-enabled",
                ),
            )

            // Phase 3: Immediate call now succeeds and produces 1 request through the same repository instance
            val postUpdateResult = psychRepo.getTests()
            assertIs<AppResult.Success<*>>(postUpdateResult)
            assertEquals(
                1,
                requestCount.get(),
                "After dynamic store update, subsequent call must reach transport (count=1)",
            )
        }
}
