package com.kazemieh.navigation

import com.kazemieh.config.capabilities.ResolvedFeatures

sealed interface RouteGuardDecision {
    data object Allowed : RouteGuardDecision

    data class Blocked(
        val route: String,
        val featureId: String,
    ) : RouteGuardDecision
}

/** نگاشت مرکزی route به capability؛ ورودی مستقیم خاموش به home امن برمی‌گردد. */
class FeatureRouteGuard(
    private val store: com.kazemieh.config.capabilities.EffectiveFeatureStore,
) {
    @Deprecated(
        "Use EffectiveFeatureStore",
        ReplaceWith("FeatureRouteGuard(com.kazemieh.config.capabilities.DefaultEffectiveFeatureStore(features))"),
    )
    constructor(
        features: com.kazemieh.config.capabilities.ResolvedFeatures,
    ) : this(
        com.kazemieh.config.capabilities
            .DefaultEffectiveFeatureStore(features),
    )

    fun checkRoute(route: String): RouteGuardDecision {
        val featureId = featureIdFor(route) ?: return RouteGuardDecision.Allowed
        return if (store.features.value.isEnabled(featureId)) {
            RouteGuardDecision.Allowed
        } else {
            RouteGuardDecision.Blocked(route, featureId)
        }
    }

    fun checkRoute(destination: Any): RouteGuardDecision {
        val routeName =
            when (destination) {
                is String -> destination
                else -> destination.toString()
            }
        return checkRoute(routeName)
    }

    fun isFeatureEnabled(featureId: String): Boolean = store.features.value.isEnabled(featureId)

    private fun featureIdFor(route: String): String? =
        when {
            route.contains("HomeGraph") -> if (route.contains("showCart=true")) "commerce.core" else null
            route.contains("Admin") || route.contains("Manage") -> "admin.mobile"
            route.contains("Course") ||
                route.contains("Certificate") ||
                route.contains("Placement") ||
                route.contains("PeerReview") ||
                route.contains("LessonQuiz") ||
                route.contains("ProjectSubmission") -> "academy.core"
            route.contains("TherapistCatalog") || route.contains("TherapistDetail") -> "clinic.therapists"
            route.contains("Messaging") -> "clinic.messaging"
            route.contains("Mood") || route.contains("Homework") || route.contains("Journal") -> "clinic.records"
            route.contains("Therapist") ||
                route.contains("Appointment") ||
                route.contains("SessionReceipt") ||
                route.contains("Emergency") -> "clinic.booking"
            route.contains("PsychTest") || route.contains("TakeTest") -> "psych.tests"
            route.contains("Wallet") -> "wallet"
            route.contains("Blog") -> "content.blog"
            route.contains("ProductDetail") ||
                route.contains("Cart") ||
                route.contains("Checkout") ||
                route.contains("CategorySearch") ||
                route.contains("Bundle") ||
                route.contains("Comparison") ||
                route.contains("ShoppingAssistant") ||
                route.contains("ReturnRequest") -> "commerce.core"
            else -> null
        }
}
