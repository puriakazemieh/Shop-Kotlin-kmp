package com.kazemieh.shop

import io.ktor.client.HttpClient
import org.koin.core.Koin
import io.ktor.client.engine.js.Js

internal actual fun telemetryClient() = HttpClient(Js) {
    followRedirects = false
    engine {
        configureRequest {
            credentials = "omit"
            asDynamic().redirect = "error"
        }
    }
}

internal actual fun hadRecentCrash(koin: Koin, sinceMillis: Long) = false
