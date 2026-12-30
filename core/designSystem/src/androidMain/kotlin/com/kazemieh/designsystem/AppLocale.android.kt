package com.kazemieh.designsystem

import android.content.res.Configuration
import androidx.compose.runtime.Composable
import androidx.compose.runtime.ProvidedValue
import androidx.compose.ui.platform.LocalConfiguration
import java.util.Locale

actual object AppLocale {
    @Composable
    actual infix fun provides(value: String): ProvidedValue<*> {
        // The system replaces its configuration on density and rotation changes.
        // Never mutate Compose's upstream configuration or the Activity's resources.
        val localized = Configuration(LocalConfiguration.current)
        val locale = Locale.forLanguageTag(value)
        if (Locale.getDefault() != locale) Locale.setDefault(locale)
        localized.setLocale(locale)
        return LocalConfiguration.provides(localized)
    }
}
