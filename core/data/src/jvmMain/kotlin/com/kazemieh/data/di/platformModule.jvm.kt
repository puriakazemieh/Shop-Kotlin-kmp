package com.kazemieh.data.di

import com.kazemieh.data.local.createSettings
import com.kazemieh.data.local.createTokenSettings
import com.russhwolf.settings.Settings
import org.koin.core.module.Module
import org.koin.core.qualifier.named
import org.koin.dsl.module

actual fun platformModule(): Module = module {
    single<Settings> {
        createSettings()
    }
    // Profile and credentials share the lifetime of the current JVM session.
    single<Settings>(named("session-profile")) { createTokenSettings(get()) }
}
