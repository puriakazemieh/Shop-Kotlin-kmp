package com.kazemieh.domain.payment

import com.kazemieh.common.AppResult

/**
 * Authoritatively queries payment session status from the server using an opaque sessionToken.
 * Clients must NEVER trust status or amount flags from redirect URLs directly.
 */
class GetPaymentSessionStatusUseCase(
    private val repository: PaymentRepository
) {
    suspend operator fun invoke(sessionToken: String): AppResult<PaymentSessionStatus> {
        return repository.getPaymentSessionStatus(sessionToken)
    }
}
