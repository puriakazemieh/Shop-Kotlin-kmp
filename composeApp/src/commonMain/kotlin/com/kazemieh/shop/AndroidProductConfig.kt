package com.kazemieh.shop

import com.kazemieh.config.capabilities.BackendKind
import com.kazemieh.config.capabilities.ClientPlatform
import com.kazemieh.config.capabilities.LocalFeatureManifestConfig
import com.kazemieh.config.capabilities.ProductBuildSpec

internal data class AndroidProductConfig(
    val spec: ProductBuildSpec,
    val local: LocalFeatureManifestConfig
)

internal fun androidProductConfig(sku: String, profile: String): AndroidProductConfig {
    val spec = requireNotNull(GeneratedProductSpecs.specs[sku]) { "Unknown Android SKU" }
    val local = requireNotNull(GeneratedProductSpecs.localConfigs[sku])
    val original = spec.backendProfile
    require(local.tenantId == spec.tenant.id && local.backendKind == original.kind)
    val kind = if (profile.isEmpty()) original.kind else BackendKind.valueOf(profile)
    // Only switch contracts on a tenant and origin already trusted by this SKU.
    // Never import a second SKU's capabilities, branding or additional auth hosts.
    val selected = if (kind == original.kind) original else {
        val candidates = GeneratedProductSpecs.specs.values
            .filter { it.platform == ClientPlatform.ANDROID && it.tenant == spec.tenant }
            .map { it.backendProfile }
            .filter {
                it.kind == kind && it.apiRoot == original.apiRoot && it.assetRoot == original.assetRoot &&
                    it.allowedAuthHosts == original.allowedAuthHosts
            }.distinct()
        requireNotNull(candidates.singleOrNull()) { "No unique trusted Android backend for this tenant" }
    }
    return AndroidProductConfig(
        spec.copy(platform = ClientPlatform.ANDROID, backendProfile = selected),
        local.copy(backendKind = selected.kind)
    )
}
