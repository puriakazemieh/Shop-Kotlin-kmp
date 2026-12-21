package com.kazemieh.shop

import android.content.Intent
import android.os.Bundle
import androidx.activity.ComponentActivity
import androidx.activity.compose.setContent
import androidx.activity.enableEdgeToEdge
import com.kazemieh.common.PaymentEventBus
import com.kazemieh.common.PaymentResult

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
        intent?.data?.let { uri ->
            parsePaymentResultToken(
                scheme = uri.scheme,
                host = uri.host,
                token = uri.getQueryParameter("token")
            )?.let(PaymentEventBus::publish)
        }
    }
}

internal fun parsePaymentResultToken(
    scheme: String?,
    host: String?,
    token: String?
): PaymentResult? {
    if (scheme != "myapp" || host != "payment-result") return null
    val cleanToken = token?.trim().orEmpty()
    if (cleanToken.isEmpty()) return null
    return PaymentResult(cleanToken)
}

