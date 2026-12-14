package com.kazemieh.network.payment.dto.response

import kotlinx.serialization.Serializable

@Serializable
data class PaymentResponse(
    val paymentUrl: String
)

@Serializable
data class PaymentSessionStatusDto(
    val intentId: String = "",
    val sessionToken: String = "",
    val orderId: Long = 0L,
    val providerId: String = "",
    val hostMode: String = "",
    val status: String = "",
    val paid: Boolean = false,
    val expired: Boolean = false,
    val expiresAt: String? = null
)
