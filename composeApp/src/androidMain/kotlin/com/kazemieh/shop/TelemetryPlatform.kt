package com.kazemieh.shop

import io.ktor.client.HttpClient
import org.koin.core.Koin
import com.kazemieh.network.common.createPlatformHttpClient

internal actual fun telemetryClient(): HttpClient = createPlatformHttpClient { followRedirects = false }

internal actual fun hadRecentCrash(koin: Koin, sinceMillis: Long): Boolean {
    if (android.os.Build.VERSION.SDK_INT < 30) return false
    val context = koin.get<android.content.Context>()
    val manager = context.getSystemService(android.app.ActivityManager::class.java) ?: return false
    val last = manager.getHistoricalProcessExitReasons(context.packageName, 0, 1).firstOrNull() ?: return false
    return last.timestamp > sinceMillis && last.processName == context.packageName &&
        (last.reason == android.app.ApplicationExitInfo.REASON_CRASH ||
            last.reason == android.app.ApplicationExitInfo.REASON_CRASH_NATIVE)
}
