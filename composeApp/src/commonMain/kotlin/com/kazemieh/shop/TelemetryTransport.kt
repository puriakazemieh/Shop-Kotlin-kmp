package com.kazemieh.shop

import com.kazemieh.common.TelemetryDispatch
import com.kazemieh.config.capabilities.EndpointResolver
import kotlinx.serialization.json.buildJsonObject
import kotlinx.serialization.json.put
import io.ktor.client.request.post
import io.ktor.client.request.setBody
import io.ktor.client.request.url
import io.ktor.http.ContentType
import io.ktor.http.contentType

/** Sends the privacy-minimised, consented event contract to the selected backend. */
class TelemetryTransport(
    private val endpoints: EndpointResolver
) {
    suspend fun send(event: TelemetryDispatch) {
        telemetryClient().use { client ->
            client.post {
                url(endpoints.resolve("telemetry/events"))
                contentType(ContentType.Application.Json)
                setBody(buildJsonObject {
                    put("consent", true)
                    put("name", event.name)
                    put("client", event.client)
                    put("tenantId", event.tenantId)
                }.toString())
            }
        }
    }
}

internal expect fun telemetryClient(): io.ktor.client.HttpClient
internal expect fun hadRecentCrash(koin: org.koin.core.Koin, sinceMillis: Long): Boolean
