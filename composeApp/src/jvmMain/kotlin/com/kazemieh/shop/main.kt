package com.kazemieh.shop

import androidx.compose.ui.unit.dp
import androidx.compose.ui.window.Window
import androidx.compose.ui.window.application
import androidx.compose.ui.window.rememberWindowState
import com.kazemieh.common.PaymentEventBus
import com.kazemieh.common.PaymentRedirectLinkParser
import com.kazemieh.config.capabilities.TenantConfig
import java.awt.Desktop
import java.awt.Dimension
import java.net.URI

fun main(args: Array<String>) = application {
    val packagedSku = DesktopPackageConfig.sku
    val sku = packagedSku ?: System.getProperty("brand")?.takeIf { it.isNotBlank() } ?: "carmila"
    val apiOverride = if (packagedSku == null) System.getProperty("api")?.takeIf { it.isNotBlank() } else null
    val tenant = DesktopPackageConfig.tenantId?.let(::TenantConfig)
        ?: requireNotNull(GeneratedProductSpecs.specs[sku]) { "Unknown desktop SKU: $sku" }.tenant

    initKoin(sku = sku, apiBaseUrlOverride = apiOverride, desktopTenant = tenant)

    // Handle deep link from arguments (if app was launched with URI)
    args.firstOrNull()?.let { handleUri(it) }

    // Handle deep link while app is running
    try {
        if (Desktop.isDesktopSupported()) {
            val desktop = Desktop.getDesktop()
            if (desktop.isSupported(Desktop.Action.APP_OPEN_URI)) {
                desktop.setOpenURIHandler { event ->
                    handleUri(event.uri.toString())
                }
            }
        }
    } catch (e: Exception) {
        e.printStackTrace()
    }

    Window(
        onCloseRequest = ::exitApplication,
        state = rememberWindowState(
            width = 1000.dp,
            height = 700.dp
        )
    ) {
        window.minimumSize = Dimension(800, 600)
        App()
    }
}

private fun handleUri(uriString: String) {
    try {
        PaymentRedirectLinkParser.parseOpaqueResultUri(uriString)?.let { parsed ->
            PaymentEventBus.publish(parsed)
        }
    } catch (e: Exception) {
        e.printStackTrace()
    }
}
