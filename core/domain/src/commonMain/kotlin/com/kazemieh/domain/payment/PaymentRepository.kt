package com.kazemieh.domain.payment

import com.kazemieh.common.AppResult

data class PaymentSessionStatus(
    val intentId: String,
    val sessionToken: String,
    val orderId: Long,
    val providerId: String,
    val status: String,
    val paid: Boolean,
    val expired: Boolean,
    val expiresAt: String? = null
)

interface PaymentRepository {
    suspend fun requestPayment(orderId: Long): AppResult<String>
    suspend fun getPaymentSessionStatus(sessionToken: String): AppResult<PaymentSessionStatus>
}
