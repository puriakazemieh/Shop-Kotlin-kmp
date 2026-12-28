package com.kazemieh.config.capabilities

import kotlinx.coroutines.sync.Mutex
import kotlinx.coroutines.sync.withLock

enum class ManifestBootstrapSource { LOCAL, REMOTE, LAST_KNOWN_GOOD }

sealed interface ManifestBootstrapState {
    data object Loading : ManifestBootstrapState

    data class Ready(
        val features: ResolvedFeatures,
        val source: ManifestBootstrapSource,
        val etag: String?
    ) : ManifestBootstrapState

    /** خطای remote همراه با fallback امن و قابل نمایش به UI. */
    data class Error(
        val features: ResolvedFeatures,
        val source: ManifestBootstrapSource,
        val reason: String
    ) : ManifestBootstrapState
}

/** ترتیب منابع manifest را مستقل از UI و NavHost اجرا می‌کند. */
class FeatureManifestBootstrapCoordinator(
    private val localFeatures: ResolvedFeatures,
    private val remoteClient: RemoteFeatureManifestClient,
    private val cache: InMemoryLastKnownGoodManifestCache,
    private val namespace: PrivateSessionNamespace,
    private val nowEpochMillis: () -> Long,
    private val cacheTtlMillis: Long = DEFAULT_CACHE_TTL_MILLIS,
    private val shadowMode: FeatureFlagShadowMode? = null
) {
    init {
        require(cacheTtlMillis > 0) { "Manifest cache TTL must be positive." }
    }

    var state: ManifestBootstrapState = ManifestBootstrapState.Loading
        private set

    private val fetchLock = Mutex()
    private val fallbackFeatures =
        if (remoteClient.requiresVerifiedManifest) localFeatures.manifestSafeFallback() else localFeatures

    suspend fun load(): ManifestBootstrapState = fetchRemote()

    /** retry فقط remote را دوباره می‌خواند؛ local و cache دوباره ساخته نمی‌شوند. */
    suspend fun retry(): ManifestBootstrapState = fetchRemote()

    private suspend fun fetchRemote(): ManifestBootstrapState = fetchLock.withLock {
        state = ManifestBootstrapState.Loading
        val cached = cache.read(namespace, nowEpochMillis())?.let {
            if (remoteClient.acceptsCachedSignature(it.verifiedSignature)) it else {
                cache.invalidate(namespace)
                null
            }
        }
        val result = remoteClient.fetch(cached?.etag)
        val now = nowEpochMillis()
        val stillValid = cache.read(namespace, now)?.takeIf { it === cached }
        state = when (result) {
            is RemoteManifestFetchResult.Success -> {
                val cacheExpiry = minOf(now + cacheTtlMillis, result.expiresAtEpochMillis ?: Long.MAX_VALUE)
                if (!remoteClient.acceptsCachedSignature(result.verifiedSignature)) {
                    cache.invalidate(namespace)
                    localFailure("Manifest does not have a trusted signature.")
                } else if (cacheExpiry <= now) {
                    if (remoteClient.requiresVerifiedManifest) cache.invalidate(namespace)
                    localFailure("Manifest has expired.")
                } else {
                    cache.write(namespace, result.manifest, result.etag, cacheExpiry, now, result.verifiedSignature)
                    val remoteFeatures = result.features.restrictedTo(localFeatures)
                    val effectiveFeatures = shadowMode?.observe(localFeatures, remoteFeatures, result.manifest.manifestVersion)
                        ?: remoteFeatures
                    ManifestBootstrapState.Ready(effectiveFeatures, ManifestBootstrapSource.REMOTE, result.etag)
                }
            }
            is RemoteManifestFetchResult.NotModified -> {
                stillValid?.let {
                    ManifestBootstrapState.Ready(cache.resolve(it).restrictedTo(localFeatures), ManifestBootstrapSource.LAST_KNOWN_GOOD, it.etag)
                } ?: localFailure("Remote manifest not modified without valid cache.")
            }
            is RemoteManifestFetchResult.Failure -> {
                if (result.requiresAppUpdate || (remoteClient.requiresVerifiedManifest && !result.isTransient)) {
                    cache.invalidate(namespace)
                    localFailure(result.reason)
                } else {
                    stillValid?.let {
                        ManifestBootstrapState.Error(cache.resolve(it).restrictedTo(localFeatures), ManifestBootstrapSource.LAST_KNOWN_GOOD, result.reason)
                    } ?: localFailure(result.reason)
                }
            }
        }
        state
    }

    private fun localFailure(reason: String) =
        ManifestBootstrapState.Error(fallbackFeatures, ManifestBootstrapSource.LOCAL, reason)

    companion object {
        const val DEFAULT_CACHE_TTL_MILLIS = 86_400_000L
    }
}
