package com.kazemieh.config.capabilities

import kotlinx.serialization.Serializable

/** تنها نوع‌های backend مجاز برای artifactهای محصول. */
@Serializable
enum class BackendKind {
    WORDPRESS,
    SPRING
}

/**
 * سه حالت میزبانی مجاز و مستقل برای محیط WordPress.
 * فقط با BackendKind.WORDPRESS مجاز است و در BackendKind.SPRING ممنوع می‌باشد.
 */
@Serializable
enum class WordPressHostMode {
    THEME_ONLY,
    PLUGIN_ONLY,
    CO_INSTALL;

    companion object {
        /** نگاشت حالت‌های wire وردپرس ('theme', 'plugin', 'co-install') و نام enum به WordPressHostMode. */
        fun fromWire(raw: String): WordPressHostMode? = when (raw.trim()) {
            "THEME_ONLY", "theme" -> THEME_ONLY
            "PLUGIN_ONLY", "plugin" -> PLUGIN_ONLY
            "CO_INSTALL", "co-install" -> CO_INSTALL
            else -> null
        }
    }
}

/** هویت tenant مستقل از backend و branding؛ در cache و manifest namespace می‌شود. */
@Serializable
data class TenantConfig(val id: String) {
    init {
        require(id.isNotBlank()) { "Tenant id must not be blank." }
    }
}

/**
 * هویت تغییرناپذیر backend که از branding و قابلیت‌های tenant جدا نگه داشته می‌شود.
 * Manifest فقط tenant و capability را حمل می‌کند و نمی‌تواند این originها یا حالت host را تغییر دهد.
 */
@Serializable
data class BackendProfile(
    val kind: BackendKind,
    val apiRoot: String,
    val assetRoot: String,
    val allowedAuthHosts: Set<String>,
    val contractVersion: Int,
    val manifestPath: String,
    val wordPressHostMode: WordPressHostMode? = null
) {
    init {
        require(apiRoot.isTrustedHttpsUrl()) { "API root must use HTTPS." }
        require(assetRoot.isTrustedHttpsUrl()) { "Asset root must use HTTPS." }
        require(allowedAuthHosts.isNotEmpty() && allowedAuthHosts.all { it.isValidHostName() }) {
            "At least one valid authentication host is required."
        }
        require(contractVersion > 0) { "Contract version must be positive." }
        require(manifestPath.startsWith("/")) { "Manifest path must be absolute." }

        // Spring provider با WordPress mode اشتباه گرفته نمی‌شود؛ backend سوم نیز مجاز نیست
        if (kind == BackendKind.SPRING) {
            require(wordPressHostMode == null) {
                "Spring backend profile must not specify a WordPressHostMode."
            }
        }
    }

    /** حالت مؤثر میزبانی وردپرس؛ در صورت عدم تعیین صریح، برای وردپرس CO_INSTALL و برای اسپرینگ null است. */
    val effectiveHostMode: WordPressHostMode?
        get() = if (kind == BackendKind.WORDPRESS) wordPressHostMode ?: WordPressHostMode.CO_INSTALL else null
}

/** داده‌های هویتی/نمایشی برند؛ بدون endpoint و بدون feature flag. */
@Serializable
data class BrandingConfig(
    val id: String,
    val displayName: String,
    val currency: String
) {
    init {
        require(id.isNotBlank()) { "Brand id must not be blank." }
        require(displayName.isNotBlank()) { "Brand display name must not be blank." }
        require(currency.isNotBlank()) { "Brand currency must not be blank." }
    }
}

/** هویت build که با tenant، branding و backend origin یکی نیست. */
@Serializable
data class BuildIdentity(
    val applicationId: String,
    val versionName: String,
    val versionCode: Int
) {
    init {
        require(applicationId.isNotBlank()) { "Application id must not be blank." }
        require(versionName.isNotBlank()) { "Version name must not be blank." }
        require(versionCode > 0) { "Version code must be positive." }
    }
}

/**
 * دادهٔ خام Manifest پیش از اعمال catalog، dependency و compiled ceiling.
 * این سه کنترل در P03-MANIFEST-CODE-007 و P03-MANIFEST-CODE-008 اعمال می‌شوند.
 */
@Serializable
data class FeatureManifest(
    val schemaVersion: Int,
    val manifestVersion: String,
    val backendKind: BackendKind,
    val tenantId: String,
    val features: Map<String, Boolean>
) {
    init {
        require(schemaVersion > 0) { "Schema version must be positive." }
        require(manifestVersion.isNotBlank()) { "Manifest version must not be blank." }
        require(tenantId.isNotBlank()) { "Tenant id must not be blank." }
    }
}

@Serializable
enum class ProductKind {
    APP,
    THEME,
    PLUGIN_ONLY,
    PORTAL
}

@Serializable
enum class ClientPlatform {
    ANDROID,
    IOS,
    DESKTOP,
    WEB,
    PWA
}

/** 
 * مشخصات کامل یک artifact بیلد شده که شامل تمام داده‌های پیکربندی و سقف قابلیت‌های استاتیک می‌باشد.
 */
@Serializable
data class ProductBuildSpec(
    val productKind: ProductKind,
    val sku: String,
    val platform: ClientPlatform,
    val tenant: TenantConfig,
    val branding: BrandingConfig,
    val buildIdentity: BuildIdentity,
    val backendProfile: BackendProfile,
    val compiledFeatureIds: Set<String>
) {
    init {
        require(sku.isNotBlank()) { "SKU must not be blank." }
        require(!sku.contains(' ')) { "SKU must not contain whitespace." }
        val unknown = compiledFeatureIds - FeatureCatalog.knownFeatureIds
        require(unknown.isEmpty()) { "Unknown feature IDs in compiled features: $unknown" }
    }

    /**
     * اعتبارسنجی الزامات سخت‌گیرانه برای بیلد Release:
     * - tenant باید واقعی باشد (غیر از local-default یا test).
     * - apiRoot و assetRoot باید حتماً HTTPS باشند.
     */
    fun validateForRelease() {
        require(tenant.id.isNotBlank() && tenant.id != "local-default" && tenant.id != "test") {
            "Real tenant is required in release build: got '${tenant.id}'."
        }
        require(backendProfile.apiRoot.startsWith("https://")) {
            "Release API root must use HTTPS: got '${backendProfile.apiRoot}'."
        }
        require(backendProfile.assetRoot.startsWith("https://")) {
            "Release Asset root must use HTTPS: got '${backendProfile.assetRoot}'."
        }
    }
}

private fun String.isTrustedHttpsUrl(): Boolean =
    (startsWith("https://") || startsWith("http://localhost") || startsWith("http://127.0.0.1") || startsWith("http://10.0.2.2")) &&
        none(Char::isWhitespace)

private fun String.isValidHostName(): Boolean =
    isNotBlank() && none(Char::isWhitespace) && !contains("://") && !contains('/')
