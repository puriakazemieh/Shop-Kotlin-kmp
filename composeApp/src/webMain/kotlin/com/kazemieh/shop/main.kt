package com.kazemieh.shop

import androidx.compose.runtime.CompositionLocalProvider
import androidx.compose.ui.ExperimentalComposeUiApi
import androidx.compose.ui.window.ComposeViewport
import com.kazemieh.common.PaymentEventBus
import com.kazemieh.common.PaymentRedirectLinkParser
import com.kazemieh.common.TokenExpiredEventBus
import com.kazemieh.common.AuthState
import com.kazemieh.main.component.LocalNavigationFocus
import kotlinx.browser.window
import kotlinx.coroutines.GlobalScope
import kotlinx.coroutines.launch
import kotlinx.coroutines.flow.collectLatest

@OptIn(ExperimentalComposeUiApi::class)
fun main() {
    val (sku, apiOverride) = resolveSkuAndApi()
    initKoin(sku = sku, apiBaseUrlOverride = apiOverride, telemetryClient = "pwa")
    handleWebDeepLink()
    handleWebLogoutPurge()
    val reportFocus: (String, Boolean) -> Unit = { title, focused ->
        val bridge = window.asDynamic().carmillaNavigationFocus
        if (bridge != null) bridge(title, focused)
    }
    ComposeViewport {
        CompositionLocalProvider(LocalNavigationFocus provides reportFocus) {
            App()
        }
    }
}

private fun handleWebLogoutPurge() {
    GlobalScope.launch {
        TokenExpiredEventBus.events.collectLatest { state ->
            if (state == AuthState.Unauthenticated) {
                try {
                    val worker = window.navigator.asDynamic().serviceWorker?.controller
                    worker?.postMessage(js("({type: 'CARMILLA_LOGOUT'})"))
                } catch (e: Exception) {
                    console.log("Failed to clear SW caches on logout: " + e.message)
                }
            }
        }
    }
}

private fun resolveSkuAndApi(): Pair<String, String?> {
    // The bootstrap validates URL overrides. A profile selector is never an API URL.
    val appConfig = window.asDynamic().appConfig
    
    val sku = if (appConfig != null) {
        appConfig.sku as String
    } else {
        "carmila"
    }

    val configApi = if (appConfig != null) {
        appConfig.backend.apiRoot as String
    } else {
        null
    }

    return Pair(sku, configApi)
}

private fun handleWebDeepLink() {
    val search = window.location.search
    PaymentRedirectLinkParser.parseOpaqueResultUri(search)?.let { parsed ->
        PaymentEventBus.publish(parsed)
    }
    PaymentRedirectLinkParser.stripPaymentResultQueryParams(search)?.let { sanitizedSearch ->
        val cleanUrl = window.location.pathname + sanitizedSearch + window.location.hash
        try {
            window.history.replaceState(null, "", cleanUrl)
        } catch (e: Exception) {
            console.log("Failed to scrub payment query params from history: " + e.message)
        }
    }
}
