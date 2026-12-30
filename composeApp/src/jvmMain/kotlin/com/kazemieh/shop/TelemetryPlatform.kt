package com.kazemieh.shop

import io.ktor.client.HttpClient
import org.koin.core.Koin
import com.kazemieh.network.common.createPlatformHttpClient

internal actual fun telemetryClient(): HttpClient = createPlatformHttpClient { followRedirects = false }

internal actual fun hadRecentCrash(koin: Koin, sinceMillis: Long) = false
