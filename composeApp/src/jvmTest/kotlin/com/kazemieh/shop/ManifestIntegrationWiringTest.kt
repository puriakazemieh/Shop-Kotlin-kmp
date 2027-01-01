package com.kazemieh.shop

import com.kazemieh.common.AppResult
import com.kazemieh.common.Screen
import com.kazemieh.config.capabilities.AssetUrlResolver
import com.kazemieh.config.capabilities.BackendKind
import com.kazemieh.config.capabilities.BackendProfile
import com.kazemieh.config.capabilities.BootstrapProfiles
import com.kazemieh.config.capabilities.CompiledFeatureCeiling
import com.kazemieh.config.capabilities.DefaultEffectiveFeatureStore
import com.kazemieh.config.capabilities.EffectiveFeatureStore
import com.kazemieh.config.capabilities.FeatureCatalog
import com.kazemieh.config.capabilities.FeatureManifest
import com.kazemieh.config.capabilities.FeatureManifestBootstrapCoordinator
import com.kazemieh.config.capabilities.FeatureUseCaseGuard
import com.kazemieh.config.capabilities.InMemoryLastKnownGoodManifestCache
import com.kazemieh.config.capabilities.KtorRemoteManifestTransport
import com.kazemieh.config.capabilities.ManifestBootstrapSource
import com.kazemieh.config.capabilities.ManifestBootstrapState
import com.kazemieh.config.capabilities.PrivateSessionNamespace
import com.kazemieh.config.capabilities.RemoteFeatureManifestClient
import com.kazemieh.config.capabilities.RemoteManifestFetchResult
import com.kazemieh.config.capabilities.ResolvedFeatures
import com.kazemieh.config.capabilities.WordPressHostMode
import com.kazemieh.config.capabilities.privateSessionNamespace
import com.kazemieh.data.di.dataModule
import com.kazemieh.data.di.platformModule
import com.kazemieh.domain.academy.AcademyRepository
import com.kazemieh.domain.cart.CartRepository
import com.kazemieh.domain.clinic.ClinicRepository
import com.kazemieh.domain.psychtest.PsychTestRepository
import com.kazemieh.main.component.BottomBarDestination
import com.kazemieh.navigation.FeatureRouteGuard
import com.kazemieh.navigation.RouteGuardDecision
import com.kazemieh.network.common.ApiConfig
import com.kazemieh.network.di.networkModule
import com.sun.net.httpserver.HttpServer
import io.ktor.client.HttpClient
import kotlinx.coroutines.flow.first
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
import kotlin.test.assertFalse
import kotlin.test.assertIs
import kotlin.test.assertTrue

/**
 * P03-QA-AUTO-026 — آزمون wiring واقعی Manifest و دو پروفایل
 *
 * [FIXTURE] Contract-level Simulated Endpoint Fixture (labeled per P03-QA-AUTO-026: not actual server implementation)
 * این تست جامع یکپارچگی، پایپلاین کامل را از دریافت مانیفست سرور در دو پروفایل (WordPress با ۳ مد و Spring)،
 * تا اعمال سقف کامپایل‌شده (Ceiling)، به‌روزرسانی منو و وضعیت موثر (Store)، روت‌گاردها (RouteGuard)
 * و رفتن به لایه انتقال داده (Transport با شمارنده واقعی و بررسی صفر ریکوئست در وضعیت خاموش) بررسی می‌کند.
 */
class ManifestIntegrationWiringTest {
    private lateinit var server: HttpServer
    private val requestCount = AtomicInteger(0)
    private val manifestRequestCount = AtomicInteger(0)
    private val requestHeadersList = mutableListOf<Map<String, String>>()
    private val originalBaseUrl = ApiConfig.baseUrlOverride

    private val defaultNamespace =
        PrivateSessionNamespace(
            backendKind = BackendKind.WORDPRESS,
            tenantId = "default-wiring-test",
            origin = "http://127.0.0.1",
        )

    private val testAssetUrlResolver =
        object : AssetUrlResolver {
            override fun resolve(path: String): String = path
        }

    private var activeKoinApp: KoinApplication? = null

    private fun createKoin(testModule: Module): Koin {
        activeKoinApp?.close()
        val baseModule =
            module {
                single<AssetUrlResolver> { testAssetUrlResolver }
                single { defaultNamespace }
            }
        val app =
            koinApplication {
                allowOverride(true)
                modules(networkModule, dataModule, platformModule(), baseModule, testModule)
            }
        activeKoinApp = app
        return app.koin
    }

    private fun sendJsonResponse(
        exchange: com.sun.net.httpserver.HttpExchange,
        status: Int,
        body: String,
        etag: String? = null,
    ) {
        exchange.responseHeaders.add("Content-Type", "application/json")
        if (etag != null) exchange.responseHeaders.add("ETag", etag)
        val bytes = body.toByteArray(Charsets.UTF_8)
        exchange.sendResponseHeaders(status, bytes.size.toLong())
        exchange.responseBody.write(bytes)
        exchange.close()
    }

    private fun manifestFeaturesJson(tenantId: String): String =
        if (tenantId == "tenant-beta") {
            """
            "content.blog": true,
            "commerce.core": false,
            "commerce.physical": false,
            "commerce.digital": false,
            "academy.core": false,
            "clinic.booking": true,
            "clinic.messaging": true,
            "psych.tests": true,
            "wallet": false,
            "admin.mobile": false
            """.trimIndent()
        } else {
            """
            "content.blog": true,
            "commerce.core": true,
            "commerce.physical": true,
            "commerce.digital": true,
            "academy.core": true,
            "academy.quiz": true,
            "academy.certificate": true,
            "clinic.booking": true,
            "clinic.messaging": false,
            "psych.tests": false,
            "wallet": true,
            "admin.mobile": true
            """.trimIndent()
        }

    private fun handleManifestRequest(
        exchange: com.sun.net.httpserver.HttpExchange,
        path: String,
        query: String,
        headersMap: Map<String, String>,
    ) {
        manifestRequestCount.incrementAndGet()
        if (query.contains("fail=true") || headersMap["X-Simulate-Failure"] == "503") {
            sendJsonResponse(exchange, 503, """{"error":"Service Unavailable"}""")
            return
        }
        val isSpring = isSpringManifestRequest(path, query, headersMap)
        val tenantId =
            if (query.contains("tenant=tenant-beta") || headersMap["X-Tenant-Id"] == "tenant-beta") {
                "tenant-beta"
            } else {
                "tenant-alpha"
            }
        val hostMode = resolveHostMode(isSpring, query)
        val hostModeJson = if (hostMode != null) ""","hostMode":"$hostMode"""" else ""
        val backendProfile = if (isSpring) "SPRING" else "WORDPRESS"
        val manifestBody =
            """
            {
                "schemaVersion": 1,
                "manifestVersion": "v2026.08.1",
                "backendProfile": "$backendProfile",
                "tenantId": "$tenantId"$hostModeJson,
                "features": {
                    ${manifestFeaturesJson(tenantId)}
                }
            }
            """.trimIndent()
        sendJsonResponse(exchange, 200, manifestBody, etag = "\"v2026.08.1-$tenantId\"")
    }

    private fun isSpringManifestRequest(
        path: String,
        query: String,
        headersMap: Map<String, String>,
    ): Boolean =
        path.contains("spring") ||
            query.contains("spring") ||
            path.contains("/api/v1/manifest") ||
            headersMap["X-Backend-Kind"] == "SPRING"

    private fun resolveHostMode(
        isSpring: Boolean,
        query: String,
    ): String? =
        when {
            isSpring -> null
            query.contains("mode=THEME_ONLY") -> "THEME_ONLY"
            query.contains("mode=PLUGIN_ONLY") -> "PLUGIN_ONLY"
            else -> "CO_INSTALL"
        }

    private fun resolveDomainResponse(path: String): String =
        when {
            path.contains("/api/cart") -> """{"id":1,"items":[],"totalPrice":0.0}"""
            path.contains("/api/courses") -> """[]"""
            path.contains("/api/therapists") -> """[]"""
            path.contains("/api/psych-tests") -> """[]"""
            path.contains("/api/blog") -> """[]"""
            else -> "{}"
        }

    @BeforeTest
    fun setup() {
        requestCount.set(0)
        manifestRequestCount.set(0)
        requestHeadersList.clear()

        // Contract-level simulated HTTP server fixture on localhost
        server = HttpServer.create(InetSocketAddress("127.0.0.1", 0), 0)
        server.createContext("/") { exchange ->
            val path = exchange.requestURI.path
            val query = exchange.requestURI.query ?: ""
            val headersMap = exchange.requestHeaders.entries.associate { (k, v) -> k to v.joinToString(",") }
            synchronized(requestHeadersList) {
                requestHeadersList.add(headersMap)
            }

            if (path.contains("client-manifest") || path.contains("/api/v1/manifest")) {
                handleManifestRequest(exchange, path, query, headersMap)
                return@createContext
            }

            requestCount.incrementAndGet()
            sendJsonResponse(exchange, 200, resolveDomainResponse(path))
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

    private fun buildWordPressTestProfile(
        serverPort: Int,
        hostMode: WordPressHostMode,
    ): BackendProfile =
        BackendProfile(
            kind = BackendKind.WORDPRESS,
            apiRoot = "http://127.0.0.1:$serverPort/wp-json/carmilla/v1/",
            assetRoot = "http://127.0.0.1:$serverPort/",
            allowedAuthHosts = setOf("127.0.0.1"),
            contractVersion = 1,
            manifestPath = "/wp-json/carmilla/v1/client-manifest?mode=${hostMode.name}",
            wordPressHostMode = hostMode,
        )

    @Test
    fun `matrix of two backend profiles and three wordpress host modes boots from simulated fixture`() =
        runBlocking {
            val serverPort = server.address.port
            val ceiling = CompiledFeatureCeiling(FeatureCatalog.knownFeatureIds)
            val wpThemeProfile = buildWordPressTestProfile(serverPort, WordPressHostMode.THEME_ONLY)
            val wpPluginProfile = buildWordPressTestProfile(serverPort, WordPressHostMode.PLUGIN_ONLY)
            val wpCoInstallProfile = buildWordPressTestProfile(serverPort, WordPressHostMode.CO_INSTALL)
            val springProfile =
                BackendProfile(
                    kind = BackendKind.SPRING,
                    apiRoot = "http://127.0.0.1:$serverPort/api/",
                    assetRoot = "http://127.0.0.1:$serverPort/",
                    allowedAuthHosts = setOf("127.0.0.1"),
                    contractVersion = 1,
                    manifestPath = "/client-manifest?path=spring",
                    wordPressHostMode = null,
                )

            assertEquals(WordPressHostMode.THEME_ONLY, wpThemeProfile.effectiveHostMode)
            assertEquals(WordPressHostMode.PLUGIN_ONLY, wpPluginProfile.effectiveHostMode)
            assertEquals(WordPressHostMode.CO_INSTALL, wpCoInstallProfile.effectiveHostMode)
            assertEquals(null, springProfile.effectiveHostMode)

            val transport = KtorRemoteManifestTransport(createKoin(module {}).get<HttpClient>())
            val profiles = listOf(wpThemeProfile, wpPluginProfile, wpCoInstallProfile, springProfile)
            for (prof in profiles) {
                val result = RemoteFeatureManifestClient(prof, "tenant-alpha", transport, ceiling = ceiling).fetch()
                assertIs<RemoteManifestFetchResult.Success>(
                    result,
                    "Fetch must succeed for profile ${prof.kind} with hostMode ${prof.wordPressHostMode}",
                )
                assertEquals(prof.kind, result.manifest.backendKind)
                assertEquals("tenant-alpha", result.manifest.tenantId)
            }
            assertEquals(4, manifestRequestCount.get(), "Each profile in matrix must issue exactly 1 manifest request")
        }

    private fun featureMap(enabled: Boolean): Map<String, Boolean> =
        mapOf(
            "admin.mobile" to enabled,
            "content.blog" to enabled,
            "commerce.core" to enabled,
            "commerce.physical" to enabled,
            "commerce.digital" to enabled,
            "academy.core" to enabled,
            "academy.quiz" to enabled,
            "academy.certificate" to enabled,
            "clinic.therapists" to enabled,
            "clinic.booking" to enabled,
            "clinic.messaging" to enabled,
            "psych.tests" to enabled,
            "wallet" to enabled,
        )

    private fun visibleDestinations(store: EffectiveFeatureStore): List<BottomBarDestination> =
        if (store.features.value.isEnabled("commerce.core")) {
            BottomBarDestination.entries
        } else {
            listOf(BottomBarDestination.ProductsOverview, BottomBarDestination.Search, BottomBarDestination.More)
        }

    private suspend fun assertDisabledPipeline(
        store: EffectiveFeatureStore,
        routeGuard: FeatureRouteGuard,
        koin: org.koin.core.Koin,
    ) {
        assertFalse(visibleDestinations(store).contains(BottomBarDestination.Cart))
        assertFalse(store.features.value.isEnabled("academy.core"))
        assertFalse(store.features.value.isEnabled("clinic.booking"))
        assertFalse(store.features.value.isEnabled("psych.tests"))

        assertTrue(
            routeGuard.checkRoute(Screen.Cart).let {
                it is RouteGuardDecision.Blocked && it.featureId == "commerce.core"
            },
        )
        assertTrue(
            routeGuard.checkRoute(Screen.CourseCatalog).let {
                it is RouteGuardDecision.Blocked && it.featureId == "academy.core"
            },
        )
        assertTrue(
            routeGuard.checkRoute(Screen.TherapistCatalog).let {
                it is RouteGuardDecision.Blocked && it.featureId == "clinic.therapists"
            },
        )
        assertTrue(
            routeGuard.checkRoute(Screen.MyAppointments).let {
                it is RouteGuardDecision.Blocked && it.featureId == "clinic.booking"
            },
        )
        assertTrue(
            routeGuard.checkRoute(Screen.PsychTestCatalog).let {
                it is RouteGuardDecision.Blocked && it.featureId == "psych.tests"
            },
        )

        assertIs<AppResult.Error>(koin.get<CartRepository>().getCart().first())
        assertIs<AppResult.Error>(koin.get<AcademyRepository>().getCourses())
        assertIs<AppResult.Error>(koin.get<ClinicRepository>().getTherapists())
        assertIs<AppResult.Error>(koin.get<PsychTestRepository>().getTests())
        assertEquals(0, requestCount.get(), "Zero requests must reach transport when all 5 domains are disabled")
    }

    private suspend fun assertEnabledPipeline(
        store: EffectiveFeatureStore,
        routeGuard: FeatureRouteGuard,
        koin: org.koin.core.Koin,
    ) {
        assertTrue(visibleDestinations(store).contains(BottomBarDestination.Cart))
        assertTrue(store.features.value.isEnabled("academy.core"))
        assertTrue(store.features.value.isEnabled("clinic.booking"))
        assertTrue(store.features.value.isEnabled("psych.tests"))

        assertEquals(RouteGuardDecision.Allowed, routeGuard.checkRoute(Screen.Cart))
        assertEquals(RouteGuardDecision.Allowed, routeGuard.checkRoute(Screen.CourseCatalog))
        assertEquals(RouteGuardDecision.Allowed, routeGuard.checkRoute(Screen.TherapistCatalog))
        assertEquals(RouteGuardDecision.Allowed, routeGuard.checkRoute(Screen.MyAppointments))
        assertEquals(RouteGuardDecision.Allowed, routeGuard.checkRoute(Screen.PsychTestCatalog))

        assertIs<AppResult.Success<*>>(koin.get<CartRepository>().getCart().first { it !is AppResult.Loading })
        assertEquals(1, requestCount.get(), "Cart call must reach transport (count=1)")
        assertIs<AppResult.Success<*>>(koin.get<AcademyRepository>().getCourses())
        assertEquals(2, requestCount.get(), "Academy call must reach transport (count=2)")
        assertIs<AppResult.Success<*>>(koin.get<ClinicRepository>().getTherapists())
        assertEquals(3, requestCount.get(), "Clinic call must reach transport (count=3)")
        assertIs<AppResult.Success<*>>(koin.get<PsychTestRepository>().getTests())
        assertEquals(4, requestCount.get(), "Psych test call must reach transport (count=4)")
    }

    @Test
    fun `full pipeline wiring on and off across all five domains from bootstrap to menu to route guard to transport`() =
        runBlocking {
            val store: EffectiveFeatureStore = DefaultEffectiveFeatureStore(ResolvedFeatures.fromMap(featureMap(false)))
            val routeGuard = FeatureRouteGuard(store)
            val namespace =
                PrivateSessionNamespace(
                    backendKind = BackendKind.WORDPRESS,
                    tenantId = "tenant-wiring-test",
                    origin = "http://127.0.0.1:${server.address.port}",
                )
            val koin =
                createKoin(
                    module {
                        single<EffectiveFeatureStore> { store }
                        single { FeatureUseCaseGuard(store) }
                        single { routeGuard }
                        single { namespace }
                        single<AssetUrlResolver> { testAssetUrlResolver }
                    },
                )

            assertDisabledPipeline(store, routeGuard, koin)
            store.update(
                ManifestBootstrapState.Ready(
                    ResolvedFeatures.fromMap(featureMap(true)),
                    ManifestBootstrapSource.REMOTE,
                    "rev-enabled-all",
                ),
            )
            assertEnabledPipeline(store, routeGuard, koin)
        }

    @Test
    fun `tenant switch isolates private namespaces and refreshes manifest with verified request count`() =
        runBlocking {
            val serverPort = server.address.port
            val ceiling = CompiledFeatureCeiling(FeatureCatalog.knownFeatureIds)

            val profile =
                BootstrapProfiles.forBackend(
                    BackendKind.WORDPRESS,
                    "http://127.0.0.1:$serverPort/wp-json/carmilla/v1/",
                    WordPressHostMode.CO_INSTALL,
                )

            val testKoin = createKoin(module {})
            val httpClient = testKoin.get<HttpClient>()
            val transport = KtorRemoteManifestTransport(httpClient)

            val fullLocal = ResolvedFeatures.fromMap(FeatureCatalog.knownFeatureIds.associateWith { true })

            // Session 1: tenant-alpha
            val profileAlpha = profile.copy(manifestPath = "/wp-json/carmilla/v1/client-manifest?tenant=tenant-alpha")
            val nsAlpha = profileAlpha.privateSessionNamespace("tenant-alpha")
            val clientAlpha = RemoteFeatureManifestClient(profileAlpha, "tenant-alpha", transport, ceiling = ceiling)
            val coordinatorAlpha =
                FeatureManifestBootstrapCoordinator(
                    localFeatures = fullLocal,
                    remoteClient = clientAlpha,
                    cache = InMemoryLastKnownGoodManifestCache(ceiling = ceiling),
                    namespace = nsAlpha,
                    nowEpochMillis = { 1000L },
                )

            val stateAlpha = coordinatorAlpha.load()
            assertIs<ManifestBootstrapState.Ready>(stateAlpha)
            assertTrue(stateAlpha.features.isEnabled("commerce.core"), "Tenant Alpha has commerce enabled")
            assertFalse(stateAlpha.features.isEnabled("psych.tests"), "Tenant Alpha has psych disabled")
            assertEquals(1, manifestRequestCount.get(), "Tenant Alpha fetch issued request 1")

            // Verify private session namespace key isolation
            val tokenKeyAlpha = nsAlpha.key("authToken")
            assertTrue(tokenKeyAlpha.contains("tenant-alpha"))

            // Session 2: tenant-beta (Tenant Switch)
            val profileBeta = profile.copy(manifestPath = "/wp-json/carmilla/v1/client-manifest?tenant=tenant-beta")
            val nsBeta = profileBeta.privateSessionNamespace("tenant-beta")
            val clientBeta = RemoteFeatureManifestClient(profileBeta, "tenant-beta", transport, ceiling = ceiling)
            val coordinatorBeta =
                FeatureManifestBootstrapCoordinator(
                    localFeatures = fullLocal,
                    remoteClient = clientBeta,
                    cache = InMemoryLastKnownGoodManifestCache(ceiling = ceiling),
                    namespace = nsBeta,
                    nowEpochMillis = { 1000L },
                )

            val stateBeta = coordinatorBeta.load()
            assertIs<ManifestBootstrapState.Ready>(stateBeta)
            assertFalse(stateBeta.features.isEnabled("commerce.core"), "Tenant Beta has commerce disabled")
            assertTrue(stateBeta.features.isEnabled("psych.tests"), "Tenant Beta has psych enabled")
            assertEquals(2, manifestRequestCount.get(), "Tenant Beta fetch issued request 2")

            val tokenKeyBeta = nsBeta.key("authToken")
            assertTrue(tokenKeyBeta.contains("tenant-beta"))
            assertFalse(tokenKeyAlpha == tokenKeyBeta, "Session namespace keys must be isolated between tenants")
        }

    private fun seedCachedManifest(
        cache: InMemoryLastKnownGoodManifestCache,
        namespace: PrivateSessionNamespace,
    ) {
        cache.write(
            namespace = namespace,
            manifest =
                FeatureManifest(
                    schemaVersion = 1,
                    manifestVersion = "v-cached",
                    backendKind = BackendKind.WORDPRESS,
                    tenantId = "tenant-stale-test",
                    features = mapOf("content.blog" to true, "commerce.core" to true),
                ),
            etag = "etag-cached",
            expiresAtEpochMillis = 150L,
            nowEpochMillis = 100L,
        )
    }

    @Test
    fun `stale manifest cache is rejected on network failure and falls back to safe local configuration`() =
        runBlocking {
            val serverPort = server.address.port
            val ceiling = CompiledFeatureCeiling(FeatureCatalog.knownFeatureIds)
            val failingProfile =
                BackendProfile(
                    kind = BackendKind.WORDPRESS,
                    apiRoot = "http://127.0.0.1:$serverPort/wp-json/carmilla/v1/",
                    assetRoot = "http://127.0.0.1:$serverPort/",
                    allowedAuthHosts = setOf("127.0.0.1"),
                    contractVersion = 1,
                    manifestPath = "/wp-json/carmilla/v1/client-manifest?fail=true",
                    wordPressHostMode = WordPressHostMode.CO_INSTALL,
                )
            val transport = KtorRemoteManifestTransport(createKoin(module {}).get<HttpClient>())
            val namespace = failingProfile.privateSessionNamespace("tenant-stale-test")
            val client = RemoteFeatureManifestClient(failingProfile, "tenant-stale-test", transport, ceiling = ceiling)
            val cache = InMemoryLastKnownGoodManifestCache(ceiling = ceiling)
            val safeLocal =
                ResolvedFeatures.fromMap(
                    mapOf("content.blog" to true, "commerce.core" to true, "psych.tests" to false),
                )
            seedCachedManifest(cache, namespace)

            val freshState =
                FeatureManifestBootstrapCoordinator(
                    localFeatures = safeLocal,
                    remoteClient = client,
                    cache = cache,
                    namespace = namespace,
                    nowEpochMillis = { 120L },
                    cacheTtlMillis = 50L,
                ).load()
            assertIs<ManifestBootstrapState.Error>(freshState)
            assertEquals(ManifestBootstrapSource.LAST_KNOWN_GOOD, freshState.source)
            assertTrue(freshState.features.isEnabled("commerce.core"))

            val staleState =
                FeatureManifestBootstrapCoordinator(
                    localFeatures = safeLocal,
                    remoteClient = client,
                    cache = cache,
                    namespace = namespace,
                    nowEpochMillis = { 200L },
                    cacheTtlMillis = 50L,
                ).load()
            assertIs<ManifestBootstrapState.Error>(staleState)
            assertEquals(ManifestBootstrapSource.LOCAL, staleState.source)
            assertTrue(staleState.features.isEnabled("commerce.core"))
            assertFalse(staleState.features.isEnabled("psych.tests"))
        }

    @Test
    fun `simulated purchase ceiling prevents unauthorized feature activation from remote manifest`() =
        runBlocking {
            val serverPort = server.address.port

            // Chronos-like ceiling: physical commerce only, explicitly excludes academy, clinic and psych
            val limitedCeiling =
                CompiledFeatureCeiling(
                    setOf("content.blog", "commerce.core", "commerce.physical"),
                )

            val profile =
                BootstrapProfiles.forBackend(
                    BackendKind.WORDPRESS,
                    "http://127.0.0.1:$serverPort/wp-json/carmilla/v1/",
                    WordPressHostMode.CO_INSTALL,
                )

            val testKoin = createKoin(module {})
            val httpClient = testKoin.get<HttpClient>()
            val transport = KtorRemoteManifestTransport(httpClient)

            // Remote manifest on server claims academy.core, clinic.booking, and psych.tests are true for tenant-alpha
            val client = RemoteFeatureManifestClient(profile, "tenant-alpha", transport, ceiling = limitedCeiling)
            val result = client.fetch()
            assertIs<RemoteManifestFetchResult.Success>(result)

            // Verify ceiling blocked the unauthorized features
            val effectiveFeatures = result.features
            assertTrue(effectiveFeatures.isEnabled("commerce.core"), "Allowed compiled feature remains enabled")
            assertTrue(effectiveFeatures.isEnabled("commerce.physical"), "Allowed compiled feature remains enabled")

            assertFalse(
                effectiveFeatures.isEnabled("academy.core"),
                "Feature outside purchase ceiling MUST be disabled",
            )
            assertFalse(
                effectiveFeatures.isEnabled("clinic.booking"),
                "Feature outside purchase ceiling MUST be disabled",
            )
            assertFalse(effectiveFeatures.isEnabled("psych.tests"), "Feature outside purchase ceiling MUST be disabled")

            // Verify at Route Guard level
            val store: EffectiveFeatureStore = DefaultEffectiveFeatureStore(effectiveFeatures)
            val routeGuard = FeatureRouteGuard(store)

            val allowedRoute = routeGuard.checkRoute(Screen.ProductDetail(slug = "widget"))
            assertEquals(RouteGuardDecision.Allowed, allowedRoute)

            val blockedAcademy = routeGuard.checkRoute(Screen.CourseCatalog)
            assertTrue(blockedAcademy is RouteGuardDecision.Blocked && blockedAcademy.featureId == "academy.core")

            val blockedClinic = routeGuard.checkRoute(Screen.TherapistCatalog)
            assertTrue(blockedClinic is RouteGuardDecision.Blocked && blockedClinic.featureId == "clinic.therapists")
            val blockedBooking = routeGuard.checkRoute(Screen.MyAppointments)
            assertTrue(blockedBooking is RouteGuardDecision.Blocked && blockedBooking.featureId == "clinic.booking")

            val blockedPsych = routeGuard.checkRoute(Screen.PsychTestCatalog)
            assertTrue(blockedPsych is RouteGuardDecision.Blocked && blockedPsych.featureId == "psych.tests")
        }
}
