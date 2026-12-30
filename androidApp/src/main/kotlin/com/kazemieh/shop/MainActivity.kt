package com.kazemieh.shop

import android.content.Intent
import android.os.Bundle
import androidx.activity.ComponentActivity
import androidx.activity.compose.setContent
import androidx.activity.enableEdgeToEdge
import com.kazemieh.common.PaymentEventBus
import com.kazemieh.common.PaymentRedirectLinkParser
import com.kazemieh.common.PaymentResult
import com.kazemieh.shop.app.BuildConfig
import java.net.URI
import java.net.URISyntaxException

class MainActivity : ComponentActivity() {
    override fun onCreate(savedInstanceState: Bundle?) {
        enableEdgeToEdge()
        super.onCreate(savedInstanceState)
        handleIntent(intent)
        setContent {
            App()
        }
    }

    override fun onNewIntent(intent: Intent) {
        super.onNewIntent(intent)
        handleIntent(intent)
    }

    private fun handleIntent(intent: Intent?) {
        if (intent?.action != Intent.ACTION_VIEW) return
        val link = intent.dataString ?: return
        intent.data = null
        paymentReturn(link, BuildConfig.PAYMENT_RETURN_HOST)?.let(PaymentEventBus::publish)
    }
}

internal fun paymentReturn(link: String, trustedHost: String): PaymentResult? {
    if (link.length > 4096) return null
    val uri = try {
        URI(link)
    } catch (_: URISyntaxException) {
        return null
    }
    if (uri.rawFragment != null || uri.rawAuthority != uri.host || uri.host == null) return null
    val allowed = when (uri.scheme) {
        "https" -> trustedHost.isNotEmpty() && uri.host == trustedHost &&
            uri.rawPath == "/wp-json/carmilla/v1/api/payments/result"
        "carmilla" -> uri.host == "payment" && uri.rawPath == "/result"
        "myapp" -> uri.host == "payment-result" && uri.rawPath.isEmpty()
        else -> false
    }
    if (!allowed) return null
    val parameters = uri.rawQuery?.split('&') ?: return null
    if (parameters.any { '%' in it.substringBefore('=') }) return null
    val handle = parameters.singleOrNull { it.substringBefore('=') in setOf("token", "sessionToken") }
        ?: return null
    if (uri.scheme == "myapp" && handle.startsWith("token=")) {
        return parsePaymentResultToken(uri.scheme, uri.host, handle.substringAfter('='))
    }
    return PaymentRedirectLinkParser.parseOpaqueResultUri("?$handle")
}

internal fun parsePaymentResultToken(
    scheme: String?,
    host: String?,
    token: String?,
): PaymentResult? =
    if (scheme == "myapp" && host == "payment-result") {
        token?.trim()?.takeIf { it.matches(Regex("[a-zA-Z0-9_-]{1,128}")) }
            ?.let { PaymentRedirectLinkParser.parseOpaqueResultUri("?token=$it") }
    } else {
        null
    }
