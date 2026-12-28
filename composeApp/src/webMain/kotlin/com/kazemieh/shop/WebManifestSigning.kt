package com.kazemieh.shop

import com.kazemieh.config.capabilities.ManifestSignatureVerifier
import com.kazemieh.config.capabilities.SignedManifestRequestOptions
import io.ktor.client.fetchOptions
import kotlinx.browser.window
import kotlinx.coroutines.CancellationException
import kotlinx.coroutines.await
import org.koin.dsl.module
import kotlin.js.Promise

internal fun webManifestSigningModule() = module {
    single<ManifestSignatureVerifier> { WebManifestVerifier }
    bundledManifestSigningTrust?.let { trust -> single { trust } }
    single<SignedManifestRequestOptions> {
        SignedManifestRequestOptions { request ->
            request.fetchOptions { asDynamic().cache = "no-store" }
        }
    }
}

private object WebManifestVerifier : ManifestSignatureVerifier {
    override suspend fun verify(canonicalPayload: ByteArray, signature: ByteArray, publicKey: ByteArray): Boolean {
        if (window.asDynamic().isSecureContext != true) return false
        val subtle = window.asDynamic().crypto?.subtle ?: return false
        return try {
            val algorithm = "Ed25519"
            // Kotlin/JS ByteArray is an Int8Array, which Web Crypto accepts as a BufferSource.
            val key = subtle.importKey("raw", publicKey, algorithm, false, arrayOf("verify"))
                .unsafeCast<Promise<dynamic>>().await()
            subtle.verify(algorithm, key, signature, canonicalPayload).unsafeCast<Promise<Boolean>>().await()
        } catch (error: CancellationException) {
            throw error
        } catch (_: Throwable) {
            false
        }
    }
}
