package com.kazemieh.common

import kotlinx.coroutines.cancel
import kotlinx.coroutines.CoroutineScope
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.SupervisorJob
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.launch

data class AnalyticsEvent(
    val name: String,
    val params: Map<String, Any> = emptyMap(),
    val isPerformance: Boolean = false,
    val isError: Boolean = false
)

/** The transport receives only the approved event name and anonymous context. */
data class TelemetryDispatch(
    val name: String,
    val client: String,
    val tenantId: String
)

private val allowedTelemetryEvents = setOf(
    "app_activated",
    "pwa_installed",
    "catalog_viewed",
    "cart_changed",
    "checkout_started",
    "checkout_result",
    "app_error",
    "academy_view",
    "academy_enroll",
    "academy_start",
    "academy_complete",
    "academy_quiz",
    "academy_certificate",
    "support_opened"
)

object Telemetry {
    private val _isOptedIn = MutableStateFlow(false)
    val isOptedIn: StateFlow<Boolean> = _isOptedIn

    private var persistConsent: (Boolean) -> Unit = {}
    private var dispatch: (suspend (TelemetryDispatch) -> Unit)? = null
    private var client = "web"
    private var tenantId = ""
    private var scope = CoroutineScope(SupervisorJob() + Dispatchers.Default)

    /** Configures the shared client after the trusted backend profile and local storage are ready. */
    fun configure(
        optedIn: Boolean,
        client: String,
        tenantId: String,
        persistConsent: (Boolean) -> Unit,
        dispatch: suspend (TelemetryDispatch) -> Unit
    ) {
        require(client in setOf("pwa", "android", "web")) { "Unsupported telemetry client." }
        require(tenantId.isNotBlank()) { "Telemetry tenant must not be blank." }
        _isOptedIn.value = false
        scope.cancel()
        scope = CoroutineScope(SupervisorJob() + Dispatchers.Default)
        this.client = client
        this.tenantId = tenantId
        this.persistConsent = persistConsent
        this.dispatch = dispatch
        _isOptedIn.value = optedIn
    }

    fun setOptIn(enabled: Boolean) {
        if (!enabled) {
            _isOptedIn.value = false
            scope.cancel()
            scope = CoroutineScope(SupervisorJob() + Dispatchers.Default)
        }
        persistConsent(enabled)
        _isOptedIn.value = enabled
    }

    fun logEvent(event: AnalyticsEvent) {
        if (!_isOptedIn.value || event.name !in allowedTelemetryEvents) return
        val send = dispatch ?: return
        val payload = TelemetryDispatch(event.name, client, tenantId)
        // Never print arbitrary event names, params, payloads or server exceptions.
        scope.launch {
            if (_isOptedIn.value) runCatching { send(payload) }
        }
    }
}
