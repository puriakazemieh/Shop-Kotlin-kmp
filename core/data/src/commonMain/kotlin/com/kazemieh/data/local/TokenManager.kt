package com.kazemieh.data.local

import com.kazemieh.network.common.*
import com.kazemieh.common.*

import com.russhwolf.settings.Settings
import com.russhwolf.settings.set
import com.kazemieh.config.capabilities.PrivateSessionNamespace

class TokenManager(
    private val settings: Settings,
    private var namespace: PrivateSessionNamespace,
    private val onNamespaceChanged: (
        (previous: PrivateSessionNamespace, next: PrivateSessionNamespace) -> Unit
    )? = null,
) : TokenProvider {

    companion object {
        private const val KEY_ACTIVE_NAMESPACE = "private.active_session_namespace"
        private const val KEY_ACCESS_TOKEN = "access_token"
        private const val KEY_REFRESH_TOKEN = "refresh_token"
    }

    init {
        // Android may reopen the same encrypted preferences after installing a different profile.
        val previous = settings.getStringOrNull(KEY_ACTIVE_NAMESPACE)
        if (previous != null && previous != namespace.fingerprint) {
            settings.remove("private.$previous.$KEY_ACCESS_TOKEN")
            settings.remove("private.$previous.$KEY_REFRESH_TOKEN")
            clearTokens()
        }
        if (previous != namespace.fingerprint) settings[KEY_ACTIVE_NAMESPACE] = namespace.fingerprint
    }

    private var onTokenExpiredListener: (() -> Unit)? = null

    override fun saveTokens(accessToken: String, refreshToken: String) {
        settings[namespace.key(KEY_ACCESS_TOKEN)] = accessToken
        settings[namespace.key(KEY_REFRESH_TOKEN)] = refreshToken
    }

    override fun getAccessToken(): String? {
        return settings.getStringOrNull(namespace.key(KEY_ACCESS_TOKEN))
    }

    override fun getRefreshToken(): String? {
        return settings.getStringOrNull(namespace.key(KEY_REFRESH_TOKEN))
    }

    override fun clearTokens() {
        settings.remove(namespace.key(KEY_ACCESS_TOKEN))
        settings.remove(namespace.key(KEY_REFRESH_TOKEN))
    }

    override fun setOnTokenExpiredListener(listener: () -> Unit) {
        onTokenExpiredListener = listener
    }

    override fun notifyTokenExpired() {
        clearTokens()
        onTokenExpiredListener?.invoke()
    }

    fun hasValidToken(): Boolean {
        return !getAccessToken().isNullOrEmpty()
    }

    fun currentNamespace(): PrivateSessionNamespace = namespace

    /** تغییر tenant/backend/origin باید logout و پاک‌سازی دادهٔ خصوصی فعال را اجباری کند. */
    fun switchNamespace(next: PrivateSessionNamespace): Boolean {
        val previous = namespace
        if (previous.fingerprint == next.fingerprint) return false
        clearTokens()
        namespace = next
        clearTokens()
        settings[KEY_ACTIVE_NAMESPACE] = next.fingerprint
        onNamespaceChanged?.invoke(previous, next)
        onTokenExpiredListener?.invoke()
        return true
    }
}
