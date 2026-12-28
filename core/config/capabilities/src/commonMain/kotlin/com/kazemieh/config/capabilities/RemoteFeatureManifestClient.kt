package com.kazemieh.config.capabilities

import io.ktor.client.HttpClient
import io.ktor.client.plugins.expectSuccess
import io.ktor.client.request.HttpRequestBuilder
import io.ktor.client.request.get
import io.ktor.client.request.header
import io.ktor.client.request.url
import io.ktor.client.statement.bodyAsText
import io.ktor.http.HttpHeaders
import io.ktor.http.HttpStatusCode
import kotlinx.coroutines.CancellationException
import kotlinx.coroutines.withTimeoutOrNull
import kotlinx.io.IOException
import kotlinx.serialization.ExperimentalSerializationApi
import kotlinx.serialization.Serializable
import kotlinx.serialization.descriptors.elementNames
import kotlinx.serialization.json.Json
import kotlinx.serialization.json.JsonArray
import kotlinx.serialization.json.JsonElement
import kotlinx.serialization.json.JsonObject
import kotlinx.serialization.json.JsonPrimitive
import kotlinx.serialization.json.jsonObject

/** مشخصات امضای مانیفست مطابق ADR-004. */
@Serializable
data class ManifestIntegrity(
    val algorithm: String,
    val keyId: String,
    val signature: String,
)

/** بررسی‌کنندهٔ قابل‌تزریق امضای canonical مانیفست بدون شیء `integrity`. */
fun interface ManifestIntegrityVerifier {
    fun verify(
        canonicalPayloadWithoutIntegrity: String,
        integrity: ManifestIntegrity,
    ): Boolean
}

/** درخواست transport را از policy manifest جدا می‌کند تا timeout و cache قابل تست بمانند. */
data class RemoteManifestRequest(
    val url: String,
    val timeoutMillis: Long,
    val ifNoneMatch: String?,
    val followRedirects: Boolean = true,
)

data class RemoteManifestResponse(
    val statusCode: Int,
    val body: String,
    val etag: String?,
    val responseUrl: String? = null,
)

fun interface RemoteManifestTransport {
    suspend fun execute(request: RemoteManifestRequest): RemoteManifestResponse
}

fun interface SignedManifestRequestOptions {
    fun configure(request: HttpRequestBuilder)

    fun isEngineConnectionFailure(error: Throwable): Boolean = false
}

/** transport واقعی Ktor؛ origin فقط از BackendProfile trusted ساخته می‌شود. */
class KtorRemoteManifestTransport(
    private val client: HttpClient,
    private val signedRequestOptions: SignedManifestRequestOptions? = null,
) : RemoteManifestTransport {
    override suspend fun execute(request: RemoteManifestRequest): RemoteManifestResponse {
        // A signed manifest is a public request to the pinned origin. Borrow the existing engine.
        val requestClient = if (request.followRedirects) client else HttpClient(client.engine) { followRedirects = false }
        return try {
            withTimeoutOrNull(request.timeoutMillis) {
                val response = try {
                    requestClient.get {
                        expectSuccess = false
                        url(request.url)
                        request.ifNoneMatch?.let { header(HttpHeaders.IfNoneMatch, it) }
                        if (!request.followRedirects) signedRequestOptions?.configure(this)
                    }
                } catch (error: CancellationException) {
                    throw error
                } catch (error: Throwable) {
                    if (error is Error &&
                        (request.followRedirects || signedRequestOptions?.isEngineConnectionFailure(error) != true)
                    ) throw error
                    // Platform engines may throw their own error type before returning HTTP.
                    throw ManifestRequestUnavailable()
                }
                RemoteManifestResponse(
                    statusCode = response.status.value,
                    body = if (response.status == HttpStatusCode.OK) response.bodyAsText() else "",
                    etag = response.headers[HttpHeaders.ETag],
                    responseUrl = response.call.request.url.toString(),
                )
            } ?: throw ManifestRequestUnavailable()
        } finally {
            if (requestClient !== client) requestClient.close()
        }
    }
}

private class ManifestRequestUnavailable : Exception()

@Serializable
private data class RemoteFeatureManifestPayload(
    val schemaVersion: Int,
    val manifestVersion: String,
    val backendProfile: String,
    val tenantId: String,
    val hostMode: String? = null,
    val providerMetadata: JsonObject? = null,
    val minimumAppVersion: String = "",
    val issuedAt: String = "",
    val expiresAt: String = "",
    val integrity: ManifestIntegrity? = null,
    val features: Map<String, Boolean>,
) {
    fun toManifest(): FeatureManifest =
        FeatureManifest(
            schemaVersion = schemaVersion,
            manifestVersion = manifestVersion,
            backendKind = BackendKind.valueOf(backendProfile),
            tenantId = tenantId,
            features = features,
        )
}

sealed interface RemoteManifestFetchResult {
    data class Success(
        val manifest: FeatureManifest,
        val features: ResolvedFeatures,
        val etag: String?,
        val expiresAtEpochMillis: Long?,
        val verifiedSignature: VerifiedManifestSignature? = null,
    ) : RemoteManifestFetchResult

    data class NotModified(val etag: String?) : RemoteManifestFetchResult

    data class Failure(
        val reason: String,
        val requiresAppUpdate: Boolean = false,
        val isTransient: Boolean = false,
    ) : RemoteManifestFetchResult
}

/** دریافت و اعتبارسنجی fail-closed manifest tenant. */
@Suppress("LongParameterList")
class RemoteFeatureManifestClient(
    private val profile: BackendProfile,
    private val expectedTenantId: String,
    private val transport: RemoteManifestTransport,
    private val catalog: FeatureCatalog = FeatureCatalog(),
    private val ceiling: CompiledFeatureCeiling,
    private val timeoutMillis: Long = DEFAULT_TIMEOUT_MILLIS,
    private val json: Json = strictJson,
    private val appVersion: String? = null,
    private val nowMillisProvider: (() -> Long)? = null,
    private val maxClockSkewMillis: Long = DEFAULT_MAX_CLOCK_SKEW_MILLIS,
    private val integrityVerifier: ManifestIntegrityVerifier? = null,
    private val requireIntegrity: Boolean = false,
    private val signingTrust: ManifestSigningTrust? = null,
    private val signatureVerifier: ManifestSignatureVerifier? = null,
) {
    init {
        require(expectedTenantId.isNotBlank()) { "Tenant id must not be blank." }
        require(timeoutMillis > 0) { "Manifest timeout must be positive." }
        require(maxClockSkewMillis >= 0) { "Manifest max clock skew must be non-negative." }
    }

    internal val requiresVerifiedManifest: Boolean
        get() = signingTrust != null || requireIntegrity || integrityVerifier != null

    internal fun acceptsCachedSignature(signature: VerifiedManifestSignature?): Boolean {
        if (!requiresVerifiedManifest) return signature == null
        val trust = signingTrust ?: return false
        return signature != null && signatureVerifier != null && trust.matches(profile, expectedTenantId) &&
            signature.binding == trust.binding && signature.keyId in trust.binding.publicKeys
    }

    suspend fun fetch(ifNoneMatch: String? = null): RemoteManifestFetchResult {
        if (signingTrust != null && (!signingTrust.matches(profile, expectedTenantId) ||
                signatureVerifier == null || nowMillisProvider == null || appVersion.isNullOrBlank())
        ) {
            return RemoteManifestFetchResult.Failure("Manifest signing trust is unavailable.")
        }

        val response = try {
            transport.execute(
                RemoteManifestRequest(profile.resolveManifestUrl(), timeoutMillis, ifNoneMatch, followRedirects = !requiresVerifiedManifest)
            )
        } catch (error: CancellationException) {
            throw error
        } catch (error: Exception) {
            return RemoteManifestFetchResult.Failure(
                "Manifest request failed.",
                isTransient = error is ManifestRequestUnavailable || error is IOException,
            )
        }
        if (requiresVerifiedManifest && response.responseUrl != null &&
            manifestOrigin(response.responseUrl) != manifestOrigin(profile.apiRoot)
        ) {
            return RemoteManifestFetchResult.Failure("Manifest response origin mismatch.")
        }
        return when (response.statusCode) {
            HttpStatusCode.NotModified.value -> {
                if (requiresVerifiedManifest && (ifNoneMatch.isNullOrBlank() || response.etag != ifNoneMatch)) {
                    RemoteManifestFetchResult.Failure("Manifest revalidation ETag mismatch.")
                } else {
                    RemoteManifestFetchResult.NotModified(response.etag ?: ifNoneMatch)
                }
            }
            HttpStatusCode.OK.value -> try {
                decode(response.body, response.etag)
            } catch (error: CancellationException) {
                throw error
            } catch (error: ManifestValidationException) {
                RemoteManifestFetchResult.Failure(error.message ?: "Manifest is invalid.")
            } catch (_: Exception) {
                RemoteManifestFetchResult.Failure("Manifest payload is invalid.")
            }
            else -> RemoteManifestFetchResult.Failure(
                "Manifest HTTP ${response.statusCode}.",
                isTransient = response.statusCode in 500..599 || response.statusCode == 408 || response.statusCode == 429,
            )
        }
    }

    private suspend fun decode(
        body: String,
        etag: String?,
    ): RemoteManifestFetchResult {
        val rawElement = json.parseToJsonElement(body).jsonObject
        if (!json.configuration.ignoreUnknownKeys) {
            validate(PAYLOAD_KEYS.containsAll(rawElement.keys)) { "Encountered unknown key in manifest." }
        }
        val payload = json.decodeFromString<RemoteFeatureManifestPayload>(body)
        validate(payload.schemaVersion == 1) { "Unsupported manifest schema." }
        validate(payload.backendProfile == profile.kind.name) {
            "Manifest backend mismatch: unexpected profile."
        }
        validate(payload.tenantId == expectedTenantId) {
            "Manifest tenant mismatch: unexpected tenant."
        }
        if (profile.kind == BackendKind.SPRING) {
            validate(payload.hostMode == null) { "Spring manifest must not specify hostMode." }
        } else if (profile.wordPressHostMode != null && payload.hostMode != null) {
            val resolvedMode = WordPressHostMode.fromWire(payload.hostMode)
            validate(resolvedMode == profile.wordPressHostMode) {
                "Manifest host mode mismatch: unexpected mode."
            }
        }
        val verifiedSignature = validateIntegrity(rawElement, payload.integrity)
        val expiresAt = validateTemporalBounds(payload.issuedAt, payload.expiresAt)
        if (!meetsMinimumAppVersion(payload.minimumAppVersion)) {
            return RemoteManifestFetchResult.Failure(
                "App version is below manifest minimumAppVersion.",
                requiresAppUpdate = true,
            )
        }
        val manifest = payload.toManifest()
        val resolved = ceiling.apply(catalog.resolve(manifest))
        return RemoteManifestFetchResult.Success(manifest, resolved, etag, expiresAt, verifiedSignature)
    }

    private suspend fun validateIntegrity(
        rawObject: JsonObject,
        integrity: ManifestIntegrity?,
    ): VerifiedManifestSignature? {
        if (integrity == null) {
            validate(!requiresVerifiedManifest) { "Manifest integrity is required." }
            return null
        }
        validate(integrity.algorithm == SUPPORTED_INTEGRITY_ALGORITHM) {
            "Unsupported manifest integrity algorithm."
        }
        validate(KEY_ID_REGEX.matches(integrity.keyId)) {
            "Invalid manifest integrity keyId."
        }
        val sigLen = integrity.signature.length
        validate(integrity.signature.isNotBlank() && sigLen in MIN_SIGNATURE_LENGTH..MAX_SIGNATURE_LENGTH) {
            "Invalid manifest integrity signature format."
        }
        if (!requiresVerifiedManifest) return null
        val canonical = canonicalizeJson(JsonObject(rawObject - "integrity"))
        val trust = signingTrust
        if (trust != null) {
            val verifier = signatureVerifier ?: throw ManifestValidationException("Manifest verifier is unavailable.")
            val pin = trust.binding.publicKeys[integrity.keyId]?.let { decodeManifestSigningValue(it, 32) }
                ?: throw ManifestValidationException("Manifest integrity key is not trusted.")
            val detachedSignature = decodeManifestSigningValue(integrity.signature, 64)
                ?: throw ManifestValidationException("Invalid manifest integrity signature format.")
            validate(verifier.verify(canonical.encodeToByteArray(), detachedSignature, pin)) {
                "Manifest integrity verification failed."
            }
            return VerifiedManifestSignature(integrity.keyId, trust.binding)
        }
        val verifier = integrityVerifier ?: throw ManifestValidationException("Manifest verifier is unavailable.")
        validate(verifier.verify(canonical, integrity)) {
            "Manifest integrity verification failed."
        }
        return null
    }

    private fun validateTemporalBounds(
        issuedAtRaw: String,
        expiresAtRaw: String,
    ): Long? {
        val nowMillis = nowMillisProvider?.invoke()
        if (nowMillis != null) {
            validate(issuedAtRaw.isNotBlank()) { "Manifest issuedAt is required." }
            validate(expiresAtRaw.isNotBlank()) { "Manifest expiresAt is required." }
        }
        val issuedAtMillis = if (issuedAtRaw.isNotBlank()) parseIso8601EpochMillis(issuedAtRaw) else null
        val expiresAtMillis = if (expiresAtRaw.isNotBlank()) parseIso8601EpochMillis(expiresAtRaw) else null
        if (issuedAtMillis != null && expiresAtMillis != null) {
            validate(expiresAtMillis >= issuedAtMillis) {
                "Manifest expiresAt must not precede issuedAt."
            }
        }
        if (nowMillis != null && issuedAtMillis != null && expiresAtMillis != null) {
            validate(issuedAtMillis <= nowMillis + maxClockSkewMillis) {
                "Manifest issuedAt is in the future."
            }
            validate(nowMillis < expiresAtMillis) {
                "Manifest has expired."
            }
        }
        return expiresAtMillis
    }

    private fun meetsMinimumAppVersion(minimumAppVersion: String): Boolean {
        if (minimumAppVersion.isBlank()) return true
        val minParts = parseSemVer(minimumAppVersion)
        val currentVersion = appVersion ?: return true
        // Native packages may use major.minor. The server still sends three components.
        val normalizedVersion = if (currentVersion.count { it == '.' } == 1) "$currentVersion.0" else currentVersion
        return compareSemVer(parseSemVer(normalizedVersion), minParts) >= 0
    }

    private class ManifestValidationException(message: String) : Exception(message)

    private inline fun validate(condition: Boolean, message: () -> String) {
        if (!condition) throw ManifestValidationException(message())
    }

    @Suppress("MagicNumber")
    companion object {
        const val DEFAULT_TIMEOUT_MILLIS = 5_000L
        const val DEFAULT_MAX_CLOCK_SKEW_MILLIS = 5 * 60_000L
        const val SUPPORTED_INTEGRITY_ALGORITHM = "Ed25519"
        private const val MIN_SIGNATURE_LENGTH = 64
        private const val MAX_SIGNATURE_LENGTH = 512
        private val KEY_ID_REGEX = Regex("^[A-Za-z0-9._-]{1,64}$")
        @OptIn(ExperimentalSerializationApi::class)
        private val PAYLOAD_KEYS = RemoteFeatureManifestPayload.serializer().descriptor.elementNames.toSet()
        private val SEMVER_REGEX = Regex("^([0-9]+)\\.([0-9]+)\\.([0-9]+)$")
        private val ISO_8601_REGEX =
            Regex(
                "^(\\d{4})-(\\d{2})-(\\d{2})T(\\d{2}):(\\d{2}):(\\d{2})(?:\\.\\d{1,9})?(Z|([+-])(\\d{2}):(\\d{2}))$",
            )

        val strictJson: Json =
            Json {
                ignoreUnknownKeys = false
                isLenient = false
                explicitNulls = true
            }

        internal fun canonicalizeJson(element: JsonElement): String =
            when (element) {
                is JsonObject ->
                    element.entries
                        .sortedBy { it.key }
                        .joinToString(prefix = "{", postfix = "}", separator = ",") { (k, v) ->
                            "${JsonPrimitive(k)}:${canonicalizeJson(v)}"
                        }
                is JsonArray ->
                    element.joinToString(prefix = "[", postfix = "]", separator = ",") {
                        canonicalizeJson(it)
                    }
                is JsonPrimitive -> element.toString()
            }

        internal fun parseSemVer(version: String): Triple<Int, Int, Int> {
            val match =
                SEMVER_REGEX.matchEntire(version)
                    ?: throw IllegalArgumentException("Invalid semantic version format.")
            return Triple(
                match.groupValues[1].toInt(),
                match.groupValues[2].toInt(),
                match.groupValues[3].toInt(),
            )
        }

        internal fun compareSemVer(
            a: Triple<Int, Int, Int>,
            b: Triple<Int, Int, Int>,
        ): Int =
            when {
                a.first != b.first -> a.first.compareTo(b.first)
                a.second != b.second -> a.second.compareTo(b.second)
                else -> a.third.compareTo(b.third)
            }

        internal fun parseIso8601EpochMillis(value: String): Long {
            val match =
                ISO_8601_REGEX.matchEntire(value)
                    ?: throw IllegalArgumentException("Invalid ISO-8601 timestamp format.")
            val year = match.groupValues[1].toInt()
            val month = match.groupValues[2].toInt()
            val day = match.groupValues[3].toInt()
            val hour = match.groupValues[4].toInt()
            val minute = match.groupValues[5].toInt()
            val second = match.groupValues[6].toInt()
            val tz = match.groupValues[7]
            require(month in 1..12) { "Invalid ISO-8601 month." }
            require(day in 1..daysInMonth(year, month)) { "Invalid ISO-8601 day." }
            require(hour in 0..23 && minute in 0..59 && second in 0..59) { "Invalid ISO-8601 time." }
            val offsetSeconds =
                if (tz == "Z") {
                    0L
                } else {
                    val sign = if (match.groupValues[8] == "+") 1L else -1L
                    val offHour = match.groupValues[9].toInt()
                    val offMin = match.groupValues[10].toInt()
                    require(offHour in 0..23 && offMin in 0..59) { "Invalid ISO-8601 timezone offset." }
                    sign * (offHour * 3600L + offMin * 60L)
                }
            val epochDays = daysFromCivil(year, month, day)
            val totalSeconds = epochDays * 86_400L + hour * 3600L + minute * 60L + second - offsetSeconds
            return totalSeconds * 1000L
        }

        private fun isLeapYear(year: Int): Boolean = (year % 4 == 0 && year % 100 != 0) || (year % 400 == 0)

        private fun daysInMonth(
            year: Int,
            month: Int,
        ): Int =
            when (month) {
                1, 3, 5, 7, 8, 10, 12 -> 31
                4, 6, 9, 11 -> 30
                2 -> if (isLeapYear(year)) 29 else 28
                else -> 0
            }

        /** تبدیل تاریخ میلادی به تعداد روز از 1970-01-01 (الگوریتم Howard Hinnant). */
        private fun daysFromCivil(
            y: Int,
            m: Int,
            d: Int,
        ): Long {
            val adjY = if (m <= 2) y - 1 else y
            val era = (if (adjY >= 0) adjY else adjY - 399) / 400
            val yoe = (adjY - era * 400).toLong()
            val doy = ((153 * (m + (if (m > 2) -3 else 9)) + 2) / 5 + d - 1).toLong()
            val doe = yoe * 365 + yoe / 4 - yoe / 100 + doy
            return era.toLong() * 146_097L + doe - 719_468L
        }
    }
}
