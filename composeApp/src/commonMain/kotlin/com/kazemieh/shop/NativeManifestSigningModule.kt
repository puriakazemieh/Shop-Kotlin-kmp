package com.kazemieh.shop

import com.kazemieh.config.capabilities.ManifestSignatureVerifier
import com.kazemieh.config.capabilities.ManifestSigningTrust
import org.koin.dsl.module

internal fun nativeManifestSigningModule(trust: ManifestSigningTrust?, verifier: ManifestSignatureVerifier) = module {
    single { verifier }
    if (trust != null) single { trust }
}
