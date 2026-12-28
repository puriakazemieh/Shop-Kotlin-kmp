package com.kazemieh.shop

import com.google.crypto.tink.subtle.Ed25519Verify
import com.kazemieh.config.capabilities.ManifestSignatureVerifier
import java.security.GeneralSecurityException

fun androidManifestSigningModule() = nativeManifestSigningModule(bundledManifestSigningTrust, AndroidManifestVerifier)

private object AndroidManifestVerifier : ManifestSignatureVerifier {
    override suspend fun verify(canonicalPayload: ByteArray, signature: ByteArray, publicKey: ByteArray): Boolean =
        try {
            Ed25519Verify(publicKey).verify(signature, canonicalPayload)
            true
        } catch (_: GeneralSecurityException) {
            false
        }
}
