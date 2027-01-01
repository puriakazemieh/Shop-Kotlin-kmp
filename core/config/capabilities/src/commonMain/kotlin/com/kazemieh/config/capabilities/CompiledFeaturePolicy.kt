package com.kazemieh.config.capabilities

/** سقف قابلیت‌های کامپایل‌شده؛ Manifest فقط اجازهٔ کاهش این مجموعه را دارد. */
data class CompiledFeatureCeiling(val allowedFeatureIds: Set<String>) {
    fun apply(resolved: ResolvedFeatures): ResolvedFeatures {
        val limited = resolved.asMap().mapValues { (id, enabled) -> enabled && id in allowedFeatureIds }.toMutableMap()
        if (limited["clinic.booking"] != true && "clinic.consultation" in limited) limited["clinic.consultation"] = false
        if (limited["clinic.consultation"] != true) {
            for (id in listOf("clinic.records", "clinic.messaging")) {
                if (id in limited) limited[id] = false
            }
        }
        return ResolvedFeatures(limited)
    }
}
