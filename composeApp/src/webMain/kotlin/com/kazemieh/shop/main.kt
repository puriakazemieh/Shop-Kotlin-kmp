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
import kotlinx.serialization.json.Json
import kotlinx.serialization.json.int
import kotlinx.serialization.json.jsonArray
import kotlinx.serialization.json.jsonObject
import kotlinx.serialization.json.jsonPrimitive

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

private fun readBundledWebSpec(config: String, loopback: Boolean): ProductBuildSpec {
    val web = Json.parseToJsonElement(config).jsonObject
    val platform = ClientPlatform.valueOf(web.getValue("platform").jsonPrimitive.content)
    require(web.getValue("schemaVersion").jsonPrimitive.int == 1 && platform in setOf(ClientPlatform.WEB, ClientPlatform.PWA))
    val environment = web.getValue("environment").jsonPrimitive.content
    require(environment == "release" || (environment == "fixture" && loopback))
    val sku = web.getValue("sku").jsonPrimitive.content
    val catalog = GeneratedProductSpecs.specs[sku] ?: error("Unknown Web BuildSpec SKU.")
    val branding = Json.decodeFromJsonElement(BrandingConfig.serializer(), web.getValue("branding"))
    val backend = Json.decodeFromJsonElement(BackendProfile.serializer(), web.getValue("backend"))
    val ceiling = web.getValue("compiledFeatureIds").jsonArray.map { it.jsonPrimitive.content }.toSet()
    val features = web.getValue("features").jsonArray.map { it.jsonPrimitive.content }.toSet()
    require(branding == catalog.branding && ceiling == catalog.compiledFeatureIds)
    require(ceiling.containsAll(features))
    return catalog.copy(
        platform = platform,
        tenant = TenantConfig(web.getValue("tenantId").jsonPrimitive.content),
        backendProfile = backend,
        compiledFeatureIds = features,
    ).also { if (environment == "release") it.validateForRelease() }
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
