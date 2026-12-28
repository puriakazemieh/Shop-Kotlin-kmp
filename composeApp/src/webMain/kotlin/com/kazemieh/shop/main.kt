package com.kazemieh.shop

import androidx.compose.ui.ExperimentalComposeUiApi
import androidx.compose.ui.window.ComposeViewport
import com.kazemieh.common.PaymentEventBus
import com.kazemieh.common.PaymentRedirectLinkParser
import com.kazemieh.common.TokenExpiredEventBus
import com.kazemieh.common.AuthState
import com.kazemieh.config.capabilities.BackendProfile
import com.kazemieh.config.capabilities.BrandingConfig
import com.kazemieh.config.capabilities.ClientPlatform
import com.kazemieh.config.capabilities.ProductBuildSpec
import com.kazemieh.config.capabilities.TenantConfig
import kotlinx.browser.window
import org.w3c.dom.url.URLSearchParams
import kotlinx.coroutines.GlobalScope
import kotlinx.coroutines.launch
import kotlinx.coroutines.flow.collectLatest
import kotlinx.serialization.Serializable
import kotlinx.serialization.json.Json

@OptIn(ExperimentalComposeUiApi::class)
fun main() {
    val loopback = window.location.hostname in setOf("localhost", "127.0.0.1")
    val webBuildSpec = bundledWebBuildConfigJson?.let { readBundledWebSpec(it, loopback) }
    require(webBuildSpec != null || loopback) { "A release Web BuildSpec is required." }
    val (sku, apiOverride) = webBuildSpec?.let { it.sku to null } ?: resolveSkuAndApi()
    initKoin(sku = sku, apiBaseUrlOverride = apiOverride, telemetryClient = "pwa", webBuildSpec = webBuildSpec) {
        modules(webManifestSigningModule())
    }
    handleWebDeepLink()
    handleWebLogoutPurge()
    ComposeViewport {
        App()
    }
}

@Serializable
private data class WebBuildConfig(
    val schemaVersion: Int,
    val environment: String,
    val platform: ClientPlatform,
    val sku: String,
    val tenantId: String,
    val branding: BrandingConfig,
    val backend: BackendProfile,
    val features: Set<String>,
    val compiledFeatureIds: Set<String>,
)

private fun readBundledWebSpec(config: String, loopback: Boolean): ProductBuildSpec {
    val web = Json.decodeFromString<WebBuildConfig>(config)
    require(web.schemaVersion == 1 && web.platform in setOf(ClientPlatform.WEB, ClientPlatform.PWA))
    require(web.environment == "release" || (web.environment == "fixture" && loopback))
    val catalog = GeneratedProductSpecs.specs[web.sku] ?: error("Unknown Web BuildSpec SKU.")
    require(web.branding == catalog.branding && web.compiledFeatureIds == catalog.compiledFeatureIds)
    require(web.compiledFeatureIds.containsAll(web.features))
    return catalog.copy(
        platform = web.platform,
        tenant = TenantConfig(web.tenantId),
        backendProfile = web.backend,
        compiledFeatureIds = web.features,
    ).also { if (web.environment == "release") it.validateForRelease() }
}

private fun handleWebLogoutPurge() {
    GlobalScope.launch {
        TokenExpiredEventBus.events.collectLatest { state ->
            if (state == AuthState.Unauthenticated) {
                try {
                    val caches = window.asDynamic().caches
                    if (caches != null) {
                        caches.keys().then { keys: Array<String> ->
                            keys.forEach { key ->
                                caches.delete(key)
                            }
                        }
                    }
                } catch (e: Exception) {
                    console.log("Failed to clear SW caches on logout: " + e.message)
                }
            }
        }
    }
}

private fun resolveSkuAndApi(): Pair<String, String?> {
    val params = URLSearchParams(window.location.search)
    val queryApi = params.get("api")?.takeIf { it.isNotBlank() }
        ?: params.get("wpApi")?.takeIf { it.isNotBlank() }

    // In production, app-config.json sets window.appConfig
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

    val isLocalhost = window.location.hostname == "localhost" || window.location.hostname == "127.0.0.1"
    
    // In release, untrusted query parameter origin overrides (?api= / ?wpApi=) are completely ignored.
    val api = if (isLocalhost) {
        queryApi ?: configApi
    } else {
        configApi
    }
    
    return Pair(sku, api)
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
