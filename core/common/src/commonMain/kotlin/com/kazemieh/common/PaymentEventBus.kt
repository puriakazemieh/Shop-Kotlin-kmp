package com.kazemieh.common

import kotlinx.coroutines.channels.BufferOverflow
import kotlinx.coroutines.flow.MutableSharedFlow
import kotlinx.coroutines.flow.SharedFlow
import kotlinx.coroutines.flow.asSharedFlow

object PaymentEventBus {
    private val _events = MutableSharedFlow<PaymentResult>(
        replay = 1,
        onBufferOverflow = BufferOverflow.DROP_OLDEST
    )
    val events: SharedFlow<PaymentResult> = _events.asSharedFlow()

    fun publish(result: PaymentResult) {
        _events.tryEmit(result)
    }

    fun reset() {
        _events.tryEmit(PaymentResult(null, null))
    }
}

data class PaymentResult(
    val token: String?,
    val sessionToken: String? = null
)

/**
 * Parses hosted return HTTPS / App Link / Universal Link / custom-scheme URIs safely.
 *
 * Strictly extracts ONLY an opaque `sessionToken` or lookup handle `token` so client
 * screens ALWAYS query the authoritative server status before clearing cart or marking paid.
 * Any forged query parameters (`status`, `success`, `amount`, `cart`, `paid`, `refId`) are ignored.
 */
object PaymentRedirectLinkParser {

    private val opaqueTokenRegex = Regex("^[a-zA-Z0-9_-]{3,128}$")
    private val digitsOnlyRegex = Regex("^\\d{1,19}$")

    fun parseOpaqueResultUri(uriOrQuery: String): PaymentResult? {
        val raw = uriOrQuery.trim()
        if (raw.isEmpty()) return null

        val withoutFragment = raw.substringBefore('#')
        val query = when {
            withoutFragment.startsWith("?") -> withoutFragment.substring(1)
            withoutFragment.contains("?") -> withoutFragment.substringAfter("?")
            else -> return null
        }

        if (withoutFragment.contains("://")) {
            val lower = withoutFragment.lowercase()
            val allowedPrefix = lower.startsWith("https://") ||
                lower.startsWith("http://") ||
                lower.startsWith("myapp://payment-result") ||
                lower.startsWith("carmilla://payment/result")
            if (!allowedPrefix) return null
        }

        val params = parseQueryParams(query)
        val rawSessionToken = params["sessionToken"]?.trim()?.takeIf { opaqueTokenRegex.matches(it) }
        val rawToken = params["token"]?.trim()

        val resolvedSessionToken = rawSessionToken
            ?: rawToken?.takeIf { !digitsOnlyRegex.matches(it) && opaqueTokenRegex.matches(it) }
        val resolvedNumericToken = rawToken?.takeIf { digitsOnlyRegex.matches(it) }

        if (resolvedSessionToken == null && resolvedNumericToken == null) {
            return null
        }

        return PaymentResult(
            token = resolvedNumericToken,
            sessionToken = resolvedSessionToken
        )
    }

    fun isSafeExternalCheckoutUrl(url: String): Boolean {
        val trimmed = url.trim()
        if (trimmed.isEmpty()) return false
        val lower = trimmed.lowercase()
        if (lower.startsWith("javascript:") || lower.startsWith("data:") || lower.startsWith("file:")) {
            return false
        }
        val schemeOk = lower.startsWith("https://") ||
            lower.startsWith("http://localhost") ||
            lower.startsWith("http://127.0.0.1")
        if (!schemeOk) return false

        // Reject accidental secret leakage in redirect URL query params.
        val forbiddenParams = listOf(
            "merchant_id=",
            "client_secret=",
            "terminal_id=",
            "merchant_key=",
            "access_token=",
            "api_key=",
            "private_key=",
            "password="
        )
        return forbiddenParams.none { lower.contains(it) }
    }

    /**
     * Removes opaque payment-result and potentially forged status/amount/cart query parameters
     * from a browser URL query string so Web/PWA history and reload do not retain or trust them.
     * Returns null when no payment-result parameters are present.
     */
    fun stripPaymentResultQueryParams(search: String): String? {
        val raw = search.trim()
        if (raw.isEmpty()) return null
        val query = raw.removePrefix("?").substringBefore('#')
        if (query.isBlank()) return null

        val sensitiveKeys = setOf(
            "sessiontoken",
            "token",
            "status",
            "success",
            "amount",
            "cart",
            "paid",
            "refid",
            "authority",
            "merchant_id",
            "client_secret",
            "terminal_id",
            "merchant_key",
            "access_token",
            "api_key",
            "private_key",
            "password"
        )
        var removed = false
        val kept = mutableListOf<String>()
        query.split("&").forEach { part ->
            if (part.isBlank()) return@forEach
            val key = part.substringBefore('=').lowercase()
            if (key in sensitiveKeys) {
                removed = true
            } else {
                kept.add(part)
            }
        }
        if (!removed) return null
        return if (kept.isEmpty()) "" else "?" + kept.joinToString("&")
    }

    private fun parseQueryParams(query: String): Map<String, String> {
        if (query.isBlank()) return emptyMap()
        val out = linkedMapOf<String, String>()
        query.split("&").forEach { part ->
            if (part.isNotBlank()) {
                val eq = part.indexOf('=')
                val key = if (eq >= 0) part.substring(0, eq) else part
                val value = if (eq >= 0) part.substring(eq + 1) else ""
                if (key.isNotBlank() && key !in out) {
                    out[key] = value
                }
            }
        }
        return out
    }
}
