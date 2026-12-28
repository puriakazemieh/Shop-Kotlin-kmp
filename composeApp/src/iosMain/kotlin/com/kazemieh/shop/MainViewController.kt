package com.kazemieh.shop

import androidx.compose.ui.window.ComposeUIViewController
import com.kazemieh.common.PaymentEventBus
import com.kazemieh.common.PaymentRedirectLinkParser
import platform.Foundation.NSBundle
import platform.Foundation.NSURL
import platform.Foundation.NSURLComponents
import platform.Foundation.NSURLQueryItem
import platform.UIKit.UIViewController

private var koinInitialized = false

fun MainViewController(sku: String = "carmila", apiOverride: String? = null): UIViewController {
    if (!koinInitialized) {
        initKoin(
            sku = sku,
            apiBaseUrlOverride = apiOverride,
            installedAppVersion = NSBundle.mainBundle.objectForInfoDictionaryKey("CFBundleShortVersionString") as? String
        )
        koinInitialized = true
    }

    return ComposeUIViewController {
        App()
    }
}

fun handleDeepLink(url: String) {
    PaymentRedirectLinkParser.parseOpaqueResultUri(url)?.let { parsed ->
        PaymentEventBus.publish(parsed)
    }
}
