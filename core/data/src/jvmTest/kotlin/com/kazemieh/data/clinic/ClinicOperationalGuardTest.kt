package com.kazemieh.data.clinic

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
import com.kazemieh.domain.clinic.AdminClinicRepository
import com.kazemieh.domain.clinic.ClinicRepository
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
import kotlin.test.assertNull
import kotlin.test.assertTrue

class ClinicOperationalGuardTest {
    private lateinit var server: HttpServer
    private val requestCount = AtomicInteger(0)
    private val requestHeadersList = mutableListOf<Map<String, String>>()
    private val lastQuery = java.util.concurrent.atomic.AtomicReference<String?>()

    private val originalBaseUrl = ApiConfig.baseUrlOverride

    private val namespace =
        PrivateSessionNamespace(
            backendKind = BackendKind.WORDPRESS,
            tenantId = "clinic-guard-test",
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

    private fun resolveClinicResponseBody(path: String): String =
        when {
            path.contains("/api/therapists/sample-therapist") ->
                "{\"id\":1,\"name\":\"Dr. Sara\",\"slug\":\"sample-therapist\",\"specialty\":\"CBT\",\"sessionPr" +
                    "ice\":500000.0,\"sessionDurationMinutes\":50,\"slots\":[]}"
            path.contains("/api/therapists") -> """[]"""
            path.endsWith("/appointments/1/join") ->
                """{"url":"https://meet.example.invalid/session","recording":false,"expiresAt":${System.currentTimeMillis()/1000 + 60}}"""
            path.endsWith("/appointments/2/join") ->
                """{"url":"https://meet.example.invalid/session","recording":false,"expiresAt":1}"""
            path.endsWith("/appointments/3/join") ->
                """{"url":"tel:123","recording":false,"expiresAt":${System.currentTimeMillis()/1000 + 60}}"""
            path.contains("/api/clinic/my-appointments") ->
                """[{"id":1,"therapistName":"Test","status":"CONFIRMED","dayLabel":"day","timeLabel":"time",
                    "videoRoomUrl":"https://example.invalid","canJoin":true,"notes":"private"}]"""
            path.contains("/api/clinic/appointments/1/receipt") ->
                "{\"appointmentId\":1,\"patientName\":\"Ali\",\"therapistName\":\"Dr. Sara\",\"therapistSpec" +
                    "ialty\":\"CBT\",\"sessionMode\":\"ONLINE\",\"sessionDate\":\"2026-11-22\",\"sessionDurationM" +
                    "inutes\":50,\"amountPaid\":500000.0}"
            path.endsWith("/api/clinic/therapists/1/messages/page") ->
                """{"items":[{"id":9,"senderType":"PATIENT","body":"Synthetic"}],"nextCursor":"12:9","schemaVersion":1}"""
            path.endsWith("/api/clinic/therapists/2/messages/page") ->
                """{"items":[],"nextCursor":"123","schemaVersion":2}"""
            path.endsWith("/api/clinic/therapists/2/messaging-status") ->
                """{"therapistId":2,"active":true,"freeMessagesRemaining":5,"messagePageSchemaVersion":1}"""
            path.contains("/api/clinic/therapists/1/messages") -> """[]"""
            path.contains("/api/clinic/therapists/1/messaging-status") ->
                """{"therapistId":1,"active":true,"freeMessagesRemaining":5}"""
            path.contains("/api/clinic/homework") -> """[]"""
            path.contains("/api/clinic/journal") -> """[]"""
            path.contains("/api/clinic/therapist-match/questions") -> """[]"""
            path.endsWith("/api/admin/therapists/1/patients/2/messages/page") ->
                """{"items":[{"id":8,"senderType":"THERAPIST","body":"Synthetic"}],"nextCursor":"12:8","schemaVersion":1}"""
            path.contains("/api/admin/therapists/1/patients/2/messages") -> """[]"""
            path.contains("/api/admin/therapists/appointments") -> """[]"""
            path.contains("/api/admin/therapists") -> """[]"""
            else -> "{}"
        }

    private fun isForbiddenAppointmentPath(path: String): Boolean =
        path.contains("/api/clinic/appointments/999/cancel") ||
            path.contains("/api/clinic/appointments/999/receipt")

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

    @BeforeTest
    fun setup() {
        requestCount.set(0)
        requestHeadersList.clear()

        server = HttpServer.create(InetSocketAddress("127.0.0.1", 0), 0)
        server.createContext("/") { exchange ->
            requestCount.incrementAndGet()
            val path = exchange.requestURI.path
            lastQuery.set(exchange.requestURI.query)
            val headersMap = exchange.requestHeaders.entries.associate { (k, v) -> k to v.joinToString(",") }
            synchronized(requestHeadersList) {
                requestHeadersList.add(headersMap)
            }

            val (status, responseBody) =
                if (path.endsWith("/api/admin/therapists/1/patients/3/messages/page")) {
                    403 to """{"message":"Access denied"}"""
                } else if (isForbiddenAppointmentPath(path)) {
                    403 to """{"message":"Access denied: appointment belongs to another patient"}"""
                } else {
                    200 to resolveClinicResponseBody(path)
                }

            exchange.responseHeaders.add("Content-Type", "application/json")
            val bytes = responseBody.toByteArray(Charsets.UTF_8)
            exchange.sendResponseHeaders(status, bytes.size.toLong())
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

    @Test
    fun `when clinic is disabled in DI then repositories emit 0 requests to transport and fail closed`() =
        runBlocking {
            val fallback = ResolvedFeatures.fromMap(mapOf("clinic.booking" to false, "clinic.messaging" to false))
            val store: EffectiveFeatureStore = DefaultEffectiveFeatureStore(fallback)
            val testModule =
                module {
                    single<EffectiveFeatureStore> { store }
                    single { FeatureUseCaseGuard(store) }
                    single { namespace }
                    single<AssetUrlResolver> { testAssetUrlResolver }
                }
            val koin = createKoin(testModule)
            val clinicRepo = koin.get<ClinicRepository>()
            val adminClinicRepo = koin.get<AdminClinicRepository>()

            assertBlockedByFeature(clinicRepo.getTherapists(), "clinic.therapists", "getTherapists")
            assertBlockedByFeature(clinicRepo.getTherapist("sample-therapist"), "clinic.therapists", "getTherapist")
            assertBlockedByFeature(clinicRepo.getMyAppointments(), "clinic.booking", "getMyAppointments")
            assertBlockedByFeature(clinicRepo.listMessages(1L), "clinic.messaging", "listMessages")
            assertBlockedByFeature(clinicRepo.myHomework(), "clinic.records", "myHomework")
            assertBlockedByFeature(clinicRepo.myJournal(), "clinic.records", "myJournal")
            assertBlockedByFeature(clinicRepo.matchQuestions(), "clinic.booking", "matchQuestions")
            assertBlockedByFeature(adminClinicRepo.listTherapists(), "clinic.therapists", "Admin listTherapists")
            assertBlockedByFeature(adminClinicRepo.listAppointments(), "clinic.booking", "Admin listAppointments")
            assertBlockedByFeature(
                adminClinicRepo.listMessagesWithPatient(1L, 2L),
                "clinic.messaging",
                "Admin listMessagesWithPatient",
            )
        }

    @Test
    fun `when clinic is enabled then valid requests reach transport and increment request counter`() =
        runBlocking {
            val store: EffectiveFeatureStore =
                DefaultEffectiveFeatureStore(
                    ResolvedFeatures.fromMap(
                        mapOf(
                            "admin.mobile" to true,
                            "clinic.booking" to true,
                            "clinic.therapists" to true,
                            "clinic.messaging" to true,
                            "clinic.consultation" to true,
                            "clinic.records" to true,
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
            tokenManager.saveTokens("synthetic-clinic-bearer-token", "synthetic-clinic-refresh-token")

            val clinicRepo = koin.get<ClinicRepository>()
            val adminClinicRepo = koin.get<AdminClinicRepository>()

            assertForwarded(clinicRepo.getTherapists(), 1, "clinic.therapists getTherapists")
            val legacy = clinicRepo.getMyAppointments()
            assertForwarded(legacy, 2, "clinic.booking getMyAppointments")
            assertIs<AppResult.Success<*>>(legacy)
            val visit = (legacy.data as List<*>).single() as com.kazemieh.domain.clinic.Appointment
            assertTrue(visit.videoRoomUrl == null && !visit.canJoin)
            assertForwarded(clinicRepo.listMessages(1L), 3, "clinic.messaging listMessages")
            assertForwarded(clinicRepo.myHomework(), 4, "clinic.records myHomework")
            assertForwarded(adminClinicRepo.listTherapists(), 5, "clinic.therapists admin listTherapists")
            assertForwarded(
                adminClinicRepo.listMessagesWithPatient(1L, 2L),
                6,
                "clinic.messaging admin listMessagesWithPatient",
            )
            assertForwarded(clinicRepo.joinSession(1L), 7, "clinic.consultation")
            assertIs<AppResult.Error>(clinicRepo.joinSession(2L))
            assertIs<AppResult.Error>(clinicRepo.joinSession(3L))
            assertEquals(9, requestCount.get())
        }

    private fun assertForwarded(
        result: AppResult<*>,
        expectedCount: Int,
        label: String,
    ) {
        assertIs<AppResult.Success<*>>(result)
        assertEquals(expectedCount, requestCount.get(), "Enabled $label must forward to transport ($expectedCount)")
    }

    private fun assertBlockedAtCount(
        result: AppResult<*>,
        featureId: String,
        expectedCount: Int,
    ) {
        assertIs<AppResult.Error>(result)
        assertEquals(403, result.code)
        assertTrue(result.message.toString().contains(featureId))
        assertEquals(expectedCount, requestCount.get(), "Disabled $featureId must keep count at $expectedCount")
    }

    @Test
    fun `hierarchy of clinic sub-features - messaging disabled while clinic booking is enabled`() =
        runBlocking {
            val store: EffectiveFeatureStore =
                DefaultEffectiveFeatureStore(
                    ResolvedFeatures.fromMap(
                        mapOf(
                            "clinic.booking" to true,
                            "clinic.therapists" to true,
                            "clinic.messaging" to false,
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
            val clinicRepo = koin.get<ClinicRepository>()
            val adminClinicRepo = koin.get<AdminClinicRepository>()

            assertForwarded(clinicRepo.getTherapists(), 1, "clinic.therapists getTherapists")
            assertBlockedAtCount(clinicRepo.joinSession(1L), "clinic.consultation", 1)
            assertBlockedAtCount(clinicRepo.myJournal(), "clinic.records", 1)
            assertBlockedAtCount(adminClinicRepo.listPatientNotes(1L), "clinic.records", 1)
            assertBlockedAtCount(clinicRepo.listMessages(1L), "clinic.messaging", 1)
            assertBlockedAtCount(clinicRepo.sendMessage(1L, "Hello doctor"), "clinic.messaging", 1)
            assertBlockedAtCount(clinicRepo.messagingStatus(1L), "clinic.messaging", 1)
            assertBlockedAtCount(adminClinicRepo.listMessagesWithPatient(1L, 2L), "clinic.messaging", 1)
            val response = clinicRepo.getMyAppointments()
            assertIs<AppResult.Success<*>>(response)
            val appointment = (response.data as List<*>).single() as com.kazemieh.domain.clinic.Appointment
            assertTrue(appointment.notes == null && appointment.videoRoomUrl == null && !appointment.canJoin)
        }

    @Test
    fun `auth token is forwarded when enabled and server ownership cannot be bypassed by client toggle`() =
        runBlocking {
            val store: EffectiveFeatureStore =
                DefaultEffectiveFeatureStore(
                    ResolvedFeatures.fromMap(
                        mapOf(
                            "admin.mobile" to true,
                            "clinic.booking" to true,
                            "clinic.therapists" to true,
                            "clinic.messaging" to true,
                            "clinic.consultation" to true,
                            "clinic.records" to true,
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
            tokenManager.saveTokens("clinic-bearer-token-xyz", "clinic-refresh-token-xyz")

            val clinicRepo = koin.get<ClinicRepository>()

            // 1. Normal authorized call sends bearer header
            val therapistsResult = clinicRepo.getTherapists()
            assertIs<AppResult.Success<*>>(therapistsResult)
            assertEquals(1, requestCount.get())

            val lastHeaders = synchronized(requestHeadersList) { requestHeadersList.lastOrNull() }
            val authHeader =
                lastHeaders
                    ?.entries
                    ?.firstOrNull { it.key.equals("Authorization", ignoreCase = true) }
                    ?.value
            assertEquals(
                "Bearer clinic-bearer-token-xyz",
                authHeader,
                "Authorization Bearer token must be forwarded on transport",
            )

            // 2. Call to forbidden appointment (another patient's appointment) - server denies access (HTTP 403)
            val forbiddenResult = clinicRepo.cancel(999L)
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
                            "clinic.booking" to false,
                            "clinic.messaging" to false,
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
            val clinicRepo = koin.get<ClinicRepository>()

            // Phase 1: Disabled -> 0 requests, returns 403
            val initialResult = clinicRepo.getTherapists()
            assertIs<AppResult.Error>(initialResult)
            assertEquals(403, initialResult.code)
            assertEquals(0, requestCount.get(), "Initially disabled feature must produce 0 requests")

            // Phase 2: Runtime dynamic update (simulate server manifest fetch or user setting update)
            store.update(
                ManifestBootstrapState.Ready(
                    ResolvedFeatures.fromMap(
                        mapOf(
                            "clinic.booking" to true,
                            "clinic.therapists" to true,
                            "clinic.messaging" to true,
                            "clinic.consultation" to true,
                            "clinic.records" to true,
                        ),
                    ),
                    ManifestBootstrapSource.REMOTE,
                    "revision-clinic-enabled",
                ),
            )

            // Phase 3: Immediate call now succeeds and produces 1 request through the same repository instance
            val postUpdateResult = clinicRepo.getTherapists()
            assertIs<AppResult.Success<*>>(postUpdateResult)
            assertEquals(
                1,
                requestCount.get(),
                "After dynamic store update, subsequent call must reach transport (count=1)",
            )
        }

    @Test
    fun patientMessagePageHonorsTheExistingFeatureGuardAndValidatesTheSchema() = runBlocking {
        val store = DefaultEffectiveFeatureStore(
            ResolvedFeatures.fromMap(mapOf("clinic.messaging" to true)),
        )
        val koin = createKoin(
            module {
                single<EffectiveFeatureStore> { store }
                single { FeatureUseCaseGuard(store) }
                single { namespace }
                single<AssetUrlResolver> { testAssetUrlResolver }
            },
        )
        val repository = koin.get<ClinicRepository>()
        assertNull(assertIs<AppResult.Success<*>>(repository.messagingStatus(1L)).let {
            (it.data as com.kazemieh.domain.clinic.MessagingPlanStatus).messagePageSchemaVersion
        })
        val capability = assertIs<AppResult.Success<*>>(repository.messagingStatus(2L))
        assertEquals(1, (capability.data as com.kazemieh.domain.clinic.MessagingPlanStatus).messagePageSchemaVersion)
        val response = assertIs<AppResult.Success<*>>(repository.listMessagePage(1L, "12:10"))
        val page = response.data as com.kazemieh.domain.clinic.ClinicMessagePage
        assertEquals("12:9", page.nextCursor)
        assertEquals(9L, page.items.single().id)
        assertEquals("cursor=12:10", lastQuery.get())
        assertIs<AppResult.Error>(repository.listMessagePage(2L, null))
        assertEquals(4, requestCount.get())
    }

    @Test
    fun administrationPageKeepsLegacyReadsAndDoesNotRetryDeniedPages() = runBlocking {
        val store = DefaultEffectiveFeatureStore(ResolvedFeatures.fromMap(mapOf("admin.mobile" to true, "clinic.messaging" to true)))
        val koin = createKoin(
            module {
                single<EffectiveFeatureStore> { store }
                single { FeatureUseCaseGuard(store) }
                single { namespace }
                single<AssetUrlResolver> { testAssetUrlResolver }
            },
        )
        koin.get<TokenManager>().saveTokens("synthetic-admin-bearer-token", "synthetic-admin-refresh-token")
        val repository = koin.get<AdminClinicRepository>()
        val old = assertIs<AppResult.Success<*>>(repository.listMessagesWithPatient(1L, 2L))
        assertEquals(emptyList<Any>(), old.data)
        val result = assertIs<AppResult.Success<*>>(repository.listPatientMessagePage(1L, 2L, "12:10"))
        val page = result.data as com.kazemieh.domain.clinic.ClinicMessagePage
        assertEquals(8L, page.items.single().id)
        assertEquals("12:8", page.nextCursor)
        assertEquals("cursor=12:10", lastQuery.get())
        val denied = assertIs<AppResult.Error>(repository.listPatientMessagePage(1L, 3L, null))
        assertEquals(403, denied.code)
        assertEquals(3, requestCount.get())
    }
}
