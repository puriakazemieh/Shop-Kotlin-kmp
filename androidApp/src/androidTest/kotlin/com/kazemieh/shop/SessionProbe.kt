package com.kazemieh.shop

import android.app.Activity
import android.app.Instrumentation
import android.content.Context
import android.content.pm.ApplicationInfo
import android.os.Bundle
import com.kazemieh.config.capabilities.BackendKind
import com.kazemieh.data.local.TokenManager
import com.kazemieh.data.local.createSettings
import com.kazemieh.domain.auth.AuthRepository
import kotlinx.coroutines.runBlocking
import org.koin.core.context.GlobalContext
import java.io.File

/** Explicit opt-in probe for a disposable emulator. Never use customer accounts. */
class SessionProbe : Instrumentation() {
    private lateinit var phase: String

    override fun onCreate(arguments: Bundle?) {
        super.onCreate(arguments)
        check(arguments?.getString("fixture") == "disposable")
        phase = requireNotNull(arguments?.getString("phase"))
        start()
    }

    override fun onStart() {
        waitForIdleSync()
        val ctx = targetContext
        check(ctx.applicationInfo.flags and ApplicationInfo.FLAG_DEBUGGABLE != 0)
        check(ctx.applicationInfo.flags and ApplicationInfo.FLAG_ALLOW_BACKUP == 0)
        val manager = GlobalContext.get().get<TokenManager>()
        val original = manager.currentNamespace()
        val access = "sample-access-P11"
        val refresh = "sample-refresh-P11"
        fun empty() {
            check(manager.getAccessToken() == null && manager.getRefreshToken() == null)
        }
        when (phase) {
            "save" -> {
                empty()
                val legacy = ctx.getSharedPreferences("profile_prefs", Context.MODE_PRIVATE)
                check(legacy.edit().putString("access_token", access).putString("refresh_token", refresh)
                    .putString(original.key("access_token"), access).putString("keep", "ok").commit())
                createSettings(ctx)
                check(legacy.all == mapOf("keep" to "ok"))
                manager.saveTokens(access, refresh)
                check(ctx.getSharedPreferences("secure_profile_prefs", Context.MODE_PRIVATE).edit().commit())
            }
            "restart" -> {
                check(manager.getAccessToken() == access && manager.getRefreshToken() == refresh)
                val files = File(ctx.applicationInfo.dataDir, "shared_prefs").listFiles()!!
                check(files.any { it.name == "secure_profile_prefs.xml" })
                files.filter { it.isFile }.forEach {
                    val body = it.readText()
                    check(access !in body && refresh !in body)
                }
                runBlocking { GlobalContext.get().get<AuthRepository>().signOut() }
                empty()
                for (next in listOf(
                    original.copy(tenantId = "alternate"),
                    original.copy(origin = "https://alternate.test"),
                    original.copy(backendKind = if (original.backendKind == BackendKind.SPRING)
                        BackendKind.WORDPRESS else BackendKind.SPRING, hostMode = null),
                )) {
                    manager.saveTokens(access, refresh)
                    check(manager.switchNamespace(next))
                    empty()
                    check(manager.switchNamespace(original))
                    empty()
                }
                manager.saveTokens(access, refresh)
                manager.notifyTokenExpired()
                empty()
                check(ctx.getSharedPreferences("secure_profile_prefs", Context.MODE_PRIVATE).edit().commit())
            }
            "purged" -> empty()
            else -> error("Unknown phase")
        }
        finish(Activity.RESULT_OK, Bundle().apply { putString("passed", phase) })
    }
}
