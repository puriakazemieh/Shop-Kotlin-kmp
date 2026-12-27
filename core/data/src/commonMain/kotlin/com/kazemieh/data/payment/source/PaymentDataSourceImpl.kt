package com.kazemieh.data.payment.source

import com.kazemieh.common.AppResult
import com.kazemieh.network.common.safeApiCall
import com.kazemieh.network.payment.PaymentApi
import com.kazemieh.network.payment.dto.request.PaymentRequest
import com.kazemieh.network.payment.dto.response.PaymentResponse
import com.kazemieh.network.payment.dto.response.PaymentSessionStatusDto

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
