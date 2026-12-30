package com.kazemieh.domain.payment

import com.kazemieh.common.AppResult

// The legacy request endpoint selects ZarinPal. Other providers need their own
// explicit destination contract before the client can launch their checkout.
private val hostedZarinPal =
    Regex("""https://(?:payment|sandbox|www)\.zarinpal\.com/pg/StartPay/[A-Za-z0-9_-]{1,256}""")

class RequestPaymentUseCase(
    private val repository: PaymentRepository,
) {
    suspend operator fun invoke(orderId: Long): AppResult<String> {
        if (orderId <= 0) return AppResult.Error("شناسه سفارش نامعتبر است.")
        val result = repository.requestPayment(orderId)
        if (result is AppResult.Success && !hostedZarinPal.matches(result.data)) {
            return AppResult.Error("نشانی درگاه پرداخت معتبر نیست.")
        }
        return result
    }
}
