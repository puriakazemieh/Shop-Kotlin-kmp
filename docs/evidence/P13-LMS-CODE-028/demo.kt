package com.kazemieh.shop

import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.runtime.*
import androidx.compose.ui.ExperimentalComposeUiApi
import androidx.compose.ui.Modifier
import androidx.compose.ui.window.ComposeViewport
import com.kazemieh.details.BrowserVideo
import kotlinx.browser.window

@OptIn(ExperimentalComposeUiApi::class)
fun main() {
    val env = window.asDynamic()
    ComposeViewport {
        var src by remember { mutableStateOf(env.qaUrl as String) }
        if (src.isNotEmpty()) {
            BrowserVideo(
                src, Modifier.fillMaxSize(), 2,
                { env.saved = it }, { env.ended = true },
                { src = env.nextUrl as String }
            )
        }
    }
}
