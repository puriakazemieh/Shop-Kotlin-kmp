package com.kazemieh.data.payment.repository

import com.kazemieh.network.payment.dto.request.*
import com.kazemieh.network.payment.dto.response.*
import com.kazemieh.domain.payment.*
import com.kazemieh.network.common.*
import com.kazemieh.common.*
import com.kazemieh.data.payment.source.PaymentDataSource



class PaymentRepositoryImpl(
    private val dataSource: PaymentDataSource
) : PaymentRepository {
    override suspend fun requestPayment(orderId: Long): AppResult<String> =
        dataSource.requestPayment(orderId).map { it.paymentUrl }

    override suspend fun getPaymentSessionStatus(sessionToken: String): AppResult<PaymentSessionStatus> =
        dataSource.getPaymentSessionStatus(sessionToken).map { dto ->
            PaymentSessionStatus(
                intentId = dto.intentId,
                sessionToken = dto.sessionToken,
                orderId = dto.orderId,
                providerId = dto.providerId,
                status = dto.status,
                paid = dto.paid,
                expired = dto.expired,
                expiresAt = dto.expiresAt
            )
        }
}
