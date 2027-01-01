package com.kazemieh.shop

import com.kazemieh.common.AnalyticsEvent
import com.kazemieh.common.Telemetry
import com.kazemieh.common.TelemetryDispatch
import com.kazemieh.config.capabilities.EndpointResolver
import com.sun.net.httpserver.HttpServer
import java.net.InetSocketAddress
import java.util.concurrent.LinkedBlockingQueue
import java.util.concurrent.TimeUnit
import kotlinx.coroutines.CompletableDeferred
import kotlinx.coroutines.awaitCancellation
import kotlinx.coroutines.runBlocking
import kotlinx.coroutines.withTimeout
import org.junit.After
import org.junit.Assert.*
import org.junit.Test

class TelemetryPrivacyTest {
    @After fun reset() {
        Telemetry.configure(false, "android", "demo", {}, {})
    }

    @Test fun withdrawalAndReconfigurationCancelOldWork() = runBlocking {
        for (switch in listOf(true, false)) {
            val started = CompletableDeferred<Unit>()
            val cancelled = CompletableDeferred<Unit>()
            Telemetry.configure(true, "android", "first", {}, {
                started.complete(Unit)
                try { awaitCancellation() } finally { cancelled.complete(Unit) }
            })
            Telemetry.logEvent(AnalyticsEvent("app_error"))
            withTimeout(3000) { started.await() }
            if (switch) Telemetry.configure(true, "android", "second", {}, {}) else Telemetry.setOptIn(false)
            withTimeout(3000) { cancelled.await() }
        }
    }

    @Test fun onlyApprovedAnonymousFieldsReachHttp() {
        val server = HttpServer.create(InetSocketAddress("127.0.0.1", 0), 0)
        val requests = LinkedBlockingQueue<String>()
        server.createContext("/telemetry/events") { exchange ->
            exchange.use {
                requests.add(listOf(it.requestHeaders.getFirst("Authorization"),
                    it.requestHeaders.getFirst("Cookie"), it.requestBody.bufferedReader().readText()).joinToString("|"))
                it.sendResponseHeaders(204, -1)
            }
        }
        server.start()
        val transport = TelemetryTransport(object : EndpointResolver {
            override fun resolve(path: String) = "http://127.0.0.1:${server.address.port}/$path"
        })
        try {
            val saved = mutableListOf<Boolean>()
            Telemetry.configure(false, "android", "demo", { saved.add(it) }, transport::send)
            Telemetry.logEvent(AnalyticsEvent("checkout_started"))
            Telemetry.setOptIn(true)
            Telemetry.logEvent(AnalyticsEvent("invalid_sensitive_name"))
            Telemetry.logEvent(AnalyticsEvent("app_error", mapOf("msg" to "sensitive_value"), isError = true))
            assertEquals("""null|null|{"consent":true,"name":"app_error","client":"android","tenantId":"demo"}""",
                requests.poll(5, TimeUnit.SECONDS))
            for (stage in listOf("view", "enroll", "start", "complete", "quiz", "certificate")) {
                val name = "academy_$stage"
                Telemetry.logEvent(AnalyticsEvent(name, mapOf("answer" to "private", "lesson" to 5)))
                assertEquals("""null|null|{"consent":true,"name":"$name","client":"android","tenantId":"demo"}""",
                    requests.poll(5, TimeUnit.SECONDS))
            }
            Telemetry.logEvent(AnalyticsEvent("academy_private"))
            Telemetry.setOptIn(false)
            Telemetry.logEvent(AnalyticsEvent("app_activated"))
            Telemetry.logEvent(AnalyticsEvent("academy_view"))
            assertNull(requests.poll(250, TimeUnit.MILLISECONDS))
            assertEquals(listOf(true, false), saved)
        } finally {
            server.stop(0)
        }
    }
}
