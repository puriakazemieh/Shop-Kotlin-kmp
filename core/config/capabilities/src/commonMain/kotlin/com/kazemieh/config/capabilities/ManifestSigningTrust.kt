package com.kazemieh.config.capabilities

import io.ktor.http.URLProtocol
import io.ktor.http.Url
import kotlin.io.encoding.Base64

/** Provisioned by the trusted bootstrap of a build. A response cannot supply this binding. */
class ManifestSigningTrust(
    backendKind: BackendKind,
    tenantId: String,
    origin: String,
    keySetVersion: String,
    publicKeys: Map<String, String>,
) {
    internal val binding = ManifestTrustBinding(
        backendKind, tenantId, manifestOrigin(origin), keySetVersion, publicKeys.toMap(),
    )

    internal fun matches(profile: BackendProfile, tenantId: String): Boolean =
        binding.backendKind == profile.kind && binding.tenantId == tenantId &&
            binding.origin != null && binding.origin == manifestOrigin(profile.apiRoot) &&
            binding.keySetVersion.isNotBlank()
}

internal data class ManifestTrustBinding(
    val backendKind: BackendKind,
    val tenantId: String,
    val origin: String?,
    val keySetVersion: String,
    val publicKeys: Map<String, String>,
)

/** Platform adapters verify detached Ed25519 over canonical UTF-8 bytes with the selected pin. */
fun interface ManifestSignatureVerifier {
    suspend fun verify(canonicalPayload: ByteArray, signature: ByteArray, publicKey: ByteArray): Boolean
}

class VerifiedManifestSignature internal constructor(
    val keyId: String,
    internal val binding: ManifestTrustBinding,
)

internal fun manifestOrigin(address: String): String? {
    if (!address.contains("://")) return null
    val url = runCatching { Url(address) }.getOrNull() ?: return null
    if (url.protocol !in setOf(URLProtocol.HTTP, URLProtocol.HTTPS) || url.host.isBlank() ||
        url.user != null || url.password != null) return null
    return "${url.protocol.name}://${url.host.lowercase()}:${url.port}"
}

private val manifestBase64 = Base64.UrlSafe.withPadding(Base64.PaddingOption.ABSENT)

internal fun decodeManifestSigningValue(value: String, expectedSize: Int): ByteArray? {
    if (value.length != (expectedSize * 8 + 5) / 6) return null
    val decoded = try {
        manifestBase64.decode(value)
    } catch (_: IllegalArgumentException) {
        return null
    }
    return decoded.takeIf { it.size == expectedSize && manifestBase64.encode(it) == value }
}

/** ADR-004's local F0 ceiling, also used before the first verification completes. */
fun ResolvedFeatures.manifestSafeFallback(): ResolvedFeatures =
    ResolvedFeatures.fromMap(mapOf("content.blog" to isEnabled("content.blog")))
