package com.kazemieh.shop

import com.kazemieh.config.capabilities.ManifestSignatureVerifier
import java.security.GeneralSecurityException
import java.security.KeyFactory
import java.security.Signature
import java.security.spec.X509EncodedKeySpec

internal fun desktopManifestSigningModule() = nativeManifestSigningModule(bundledManifestSigningTrust, DesktopManifestVerifier)

internal object DesktopManifestVerifier : ManifestSignatureVerifier {
    // RFC 8410 SubjectPublicKeyInfo header for a raw 32-byte Ed25519 public key.
    private val publicKeyHeader = byteArrayOf(48, 42, 48, 5, 6, 3, 43, 101, 112, 3, 33, 0)

    override suspend fun verify(canonicalPayload: ByteArray, signature: ByteArray, publicKey: ByteArray): Boolean =
        try {
            val key = KeyFactory.getInstance("Ed25519").generatePublic(X509EncodedKeySpec(publicKeyHeader + publicKey))
            Signature.getInstance("Ed25519").run {
                initVerify(key)
                update(canonicalPayload)
                verify(signature)
            }
        } catch (_: GeneralSecurityException) {
            false
        }
}
