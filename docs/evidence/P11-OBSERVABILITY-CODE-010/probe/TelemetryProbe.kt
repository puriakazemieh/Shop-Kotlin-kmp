package com.kazemieh.shop

import android.app.Activity
import android.app.Instrumentation
import android.content.pm.ApplicationInfo
import android.os.Bundle
import com.kazemieh.common.Telemetry
import com.kazemieh.config.capabilities.PrivateSessionNamespace
import com.russhwolf.settings.Settings
import org.koin.core.context.GlobalContext

class TelemetryProbe : Instrumentation() {
    private lateinit var phase: String

    override fun onCreate(arguments: Bundle?) {
        super.onCreate(arguments)
        check(arguments?.getString("fixture") == "disposable")
        phase = requireNotNull(arguments?.getString("phase"))
        start()
    }

    override fun onStart() {
        waitForIdleSync()
        val context = targetContext
        check(context.applicationInfo.flags and ApplicationInfo.FLAG_DEBUGGABLE != 0)
        val settings = GlobalContext.get().get<Settings>()
        val ns = GlobalContext.get().get<PrivateSessionNamespace>()
        check(ns.origin.startsWith("http://10.0.2.2:47895/"))
        val duration = ns.key("startup_100ms")
        when (phase) {
            "enable" -> {
                check(!Telemetry.isOptedIn.value && !settings.hasKey(duration))
                Telemetry.setOptIn(true)
            }
            "disable" -> {
                check(Telemetry.isOptedIn.value && settings.hasKey(duration))
                Thread.sleep(1500)
                Telemetry.setOptIn(false)
                check(!settings.hasKey(duration))
            }
            "verify" -> check(!Telemetry.isOptedIn.value && !settings.hasKey(duration))
            else -> error("Invalid probe phase")
        }
        check(context.getSharedPreferences("secure_profile_prefs", 0).edit().commit())
        finish(Activity.RESULT_OK, Bundle().apply { putString("passed", phase) })
    }
}
