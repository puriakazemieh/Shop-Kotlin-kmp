package com.kazemieh.config.capabilities

import io.ktor.client.HttpClient
import io.ktor.client.request.get
import io.ktor.client.request.header
import io.ktor.client.request.url
import io.ktor.client.statement.bodyAsText
import io.ktor.http.HttpHeaders
import io.ktor.http.HttpStatusCode
import kotlinx.coroutines.withTimeout
import kotlinx.serialization.Serializable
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
)

data class RemoteManifestResponse(
    val statusCode: Int,
    val body: String,
    val etag: String?,
)

fun interface RemoteManifestTransport {
    suspend fun execute(request: RemoteManifestRequest): RemoteManifestResponse
}

/** transport واقعی Ktor؛ origin فقط از BackendProfile trusted ساخته می‌شود. */
class KtorRemoteManifestTransport(private val client: HttpClient) : RemoteManifestTransport {
    override suspend fun execute(request: RemoteManifestRequest): RemoteManifestResponse {
        val response =
            withTimeout(request.timeoutMillis) {
                client.get {
                    url(request.url)
                    request.ifNoneMatch?.let { header(HttpHeaders.IfNoneMatch, it) }
                }
            }
        return RemoteManifestResponse(
            statusCode = response.status.value,
            body = if (response.status == HttpStatusCode.NotModified) "" else response.bodyAsText(),
            etag = response.headers[HttpHeaders.ETag],
        )
    }
}

// Host metadata and legacy aliases emitted alongside canonical client features by
// CapabilityResolver::resolve_effective. Never infer a grant from an alias. Keep
// unknown keys for FeatureCatalog to reject, including future WordPress keys.
private val wordPressHostFlagsV1 = setOf(
    "academy.certificates", "academy.courses", "academy.quizzes",
    "banners", "blog", "builder.android",
    "builder.config", "builder.core", "builder.desktop",
    "builder.ios", "builder.pwa", "builder.target.android",
    "builder.target.desktop", "builder.target.ios", "builder.target.pwa",
    "builder.target.web", "builder.ui", "builder.web",
    "clinic", "clinic.consultation", "clinic.private_records",
    "clinic.psych", "clinic.records", "clinic.sessions",
    "clinic.therapists", "commerce.cart", "commerce.payment",
    "commerce.wallet", "consultation.core", "content.banners",
    "content.core", "content.stories", "content.support",
    "courses", "plugin.base", "psych.results",
    "psychtests", "shop", "stories",
    "theme.base",
)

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
            features = if (backendProfile == BackendKind.WORDPRESS.name) features - wordPressHostFlagsV1 else features,
        )
}

sealed interface RemoteManifestFetchResult {
    data class Success(
        val manifest: FeatureManifest,
        val features: ResolvedFeatures,
        val etag: String?,
    ) : RemoteManifestFetchResult

    data class NotModified(val etag: String?) : RemoteManifestFetchResult

    data class Failure(val reason: String) : RemoteManifestFetchResult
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
) {
    init {
        require(expectedTenantId.isNotBlank()) { "Tenant id must not be blank." }
        require(timeoutMillis > 0) { "Manifest timeout must be positive." }
        require(maxClockSkewMillis >= 0) { "Manifest max clock skew must be non-negative." }
    }

    suspend fun fetch(ifNoneMatch: String? = null): RemoteManifestFetchResult =
        runCatching {
            val response =
                transport.execute(
                    RemoteManifestRequest(
                        url = profile.resolveManifestUrl(),
                        timeoutMillis = timeoutMillis,
                        ifNoneMatch = ifNoneMatch,
                    ),
                )
            when (response.statusCode) {
                HttpStatusCode.NotModified.value ->
                    RemoteManifestFetchResult.NotModified(response.etag ?: ifNoneMatch)
                HttpStatusCode.OK.value -> decode(response.body, response.etag)
                else -> RemoteManifestFetchResult.Failure("Manifest HTTP ${response.statusCode}.")
            }
        }.getOrElse { error ->
            RemoteManifestFetchResult.Failure(error.message ?: "Manifest request failed.")
        }

    private fun decode(
        body: String,
        etag: String?,
    ): RemoteManifestFetchResult {
        val rawElement = json.parseToJsonElement(body).jsonObject
        val payload = json.decodeFromString<RemoteFeatureManifestPayload>(body)
        require(payload.schemaVersion == 1) { "Unsupported manifest schema." }
        require(payload.backendProfile == profile.kind.name) {
            "Manifest backend mismatch: expected ${profile.kind.name}, got ${payload.backendProfile}."
        }
        require(payload.tenantId == expectedTenantId) {
            "Manifest tenant mismatch: expected $expectedTenantId, got ${payload.tenantId}."
        }
        if (profile.kind == BackendKind.SPRING) {
            require(payload.hostMode == null) { "Spring manifest must not specify hostMode." }
        } else if (profile.wordPressHostMode != null && payload.hostMode != null) {
            val resolvedMode = WordPressHostMode.fromWire(payload.hostMode)
            require(resolvedMode == profile.wordPressHostMode) {
                "Manifest host mode mismatch: expected ${profile.wordPressHostMode.name}, got ${payload.hostMode}."
            }
        }
        validateIntegrity(rawElement, payload.integrity)
        validateTemporalBounds(payload.issuedAt, payload.expiresAt)
        validateMinimumAppVersion(payload.minimumAppVersion)
        val manifest = payload.toManifest()
        val resolved = ceiling.apply(catalog.resolve(manifest))
        return RemoteManifestFetchResult.Success(manifest, resolved, etag)
    }

    private fun validateIntegrity(
        rawObject: JsonObject,
        integrity: ManifestIntegrity?,
    ) {
        if (integrity == null) {
            require(!requireIntegrity && integrityVerifier == null) {
                "Manifest integrity is required."
            }
            return
        }
        require(integrity.algorithm == SUPPORTED_INTEGRITY_ALGORITHM) {
            "Unsupported manifest integrity algorithm."
        }
        require(KEY_ID_REGEX.matches(integrity.keyId)) {
            "Invalid manifest integrity keyId."
        }
        val sigLen = integrity.signature.length
        require(integrity.signature.isNotBlank() && sigLen in MIN_SIGNATURE_LENGTH..MAX_SIGNATURE_LENGTH) {
            "Invalid manifest integrity signature format."
        }
        val verifier = integrityVerifier ?: return
        val canonicalWithoutIntegrity =
            canonicalizeJson(
                JsonObject(rawObject.filterKeys { it != "integrity" }),
            )
        require(verifier.verify(canonicalWithoutIntegrity, integrity)) {
            "Manifest integrity verification failed."
        }
    }

    private fun validateTemporalBounds(
        issuedAtRaw: String,
        expiresAtRaw: String,
    ) {
        val nowMillis = nowMillisProvider?.invoke()
        if (nowMillis != null) {
            require(issuedAtRaw.isNotBlank()) { "Manifest issuedAt is required." }
            require(expiresAtRaw.isNotBlank()) { "Manifest expiresAt is required." }
        }
        val issuedAtMillis = if (issuedAtRaw.isNotBlank()) parseIso8601EpochMillis(issuedAtRaw) else null
        val expiresAtMillis = if (expiresAtRaw.isNotBlank()) parseIso8601EpochMillis(expiresAtRaw) else null
        if (issuedAtMillis != null && expiresAtMillis != null) {
            require(expiresAtMillis >= issuedAtMillis) {
                "Manifest expiresAt must not precede issuedAt."
            }
        }
        if (nowMillis != null && issuedAtMillis != null && expiresAtMillis != null) {
            require(issuedAtMillis <= nowMillis + maxClockSkewMillis) {
                "Manifest issuedAt is in the future."
            }
            require(nowMillis <= expiresAtMillis) {
                "Manifest has expired."
            }
        }
    }

    private fun validateMinimumAppVersion(minimumAppVersion: String) {
        if (minimumAppVersion.isBlank()) return
        val minParts = parseSemVer(minimumAppVersion)
        val currentVersion = appVersion ?: return
        val currentParts = parseSemVer(currentVersion)
        require(compareSemVer(currentParts, minParts) >= 0) {
            "App version is below manifest minimumAppVersion."
        }
    }

    @Suppress("MagicNumber")
    companion object {
        const val DEFAULT_TIMEOUT_MILLIS = 5_000L
        const val DEFAULT_MAX_CLOCK_SKEW_MILLIS = 5 * 60_000L
        const val SUPPORTED_INTEGRITY_ALGORITHM = "Ed25519"
        private const val MIN_SIGNATURE_LENGTH = 64
        private const val MAX_SIGNATURE_LENGTH = 512
        private val KEY_ID_REGEX = Regex("^[A-Za-z0-9._-]{1,64}$")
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
