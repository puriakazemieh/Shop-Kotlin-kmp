package com.kazemieh.main.component

import androidx.compose.runtime.Composable
import androidx.compose.runtime.DisposableEffect
import androidx.compose.runtime.staticCompositionLocalOf

/** Web keeps keyboard input on the canvas and exposes the focused destination to assistive technology. */
val LocalNavigationFocus = staticCompositionLocalOf<(String, Boolean) -> Unit> { { _, _ -> } }

@Composable
internal fun ReportNavigationFocus(title: String, focused: Boolean) {
    if (!focused) return
    val report = LocalNavigationFocus.current
    DisposableEffect(title, report) {
        report(title, true)
        onDispose { report(title, false) }
    }
}
