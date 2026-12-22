package com.kazemieh.data.payment.source

import com.kazemieh.common.*
import com.kazemieh.domain.payment.*
import com.kazemieh.network.common.*
import com.kazemieh.network.payment.PaymentApi
import com.kazemieh.network.payment.dto.request.*
import com.kazemieh.network.payment.dto.response.*

class PaymentDataSourceImpl(
    private val api: PaymentApi,
) : PaymentDataSource {
    override suspend fun requestPayment(orderId: Long): AppResult<PaymentResponse> =
        safeApiCall {
            api.requestPayment(PaymentRequest(orderId))
        }

    override suspend fun getPaymentSessionStatus(sessionToken: String): AppResult<PaymentSessionStatusDto> =
        safeApiCall {
            api.getPaymentSessionStatus(sessionToken)
        }
}
