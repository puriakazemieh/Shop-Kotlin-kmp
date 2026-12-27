package com.kazemieh.common

import co.touchlab.kermit.Logger
import co.touchlab.kermit.StaticConfig
import co.touchlab.kermit.platformLogWriter

expect var isDebugLoggingEnabled: Boolean

val AppLogger =
    Logger(
        config =
            StaticConfig(
                minSeverity = co.touchlab.kermit.Severity.Verbose,
                logWriterList = listOf(platformLogWriter()),
            ),
        tag = "949494",
    )

// Extension function
fun <T> T.ld(message: String = ""): T =
    this.apply {
        AppLogger.d { "$message = $this" }
    }

fun <T> T.le(message: String = ""): T =
    this.apply {
        AppLogger.e { "$message = $this" }
    }

fun String.redactedForLog(): String =
    replace(
        Regex(
            "(?i)(authorization|bearer|token|password|otp|authority|payment|" +
                "merchant_id|merchant_key|client_secret|terminal_id|session_token|" +
                "sessiontoken|refresh_token|access_token|api_key|private_key|" +
                "signature|secret|sig(?=[=:\\s])|nonce(?=[=:\\s]))[^\\r\\n]*",
        ),
        "\$1=<redacted>",
    )
