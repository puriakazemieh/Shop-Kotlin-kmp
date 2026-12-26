package com.kazemieh.cart.payment_completed

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.kazemieh.common.AppResult
import com.kazemieh.domain.cart.ClearCartUseCase
import com.kazemieh.domain.payment.GetPaymentSessionStatusUseCase
import kotlinx.coroutines.channels.Channel
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.receiveAsFlow
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.launch

class PaymentViewModel(
    private val getOrderUseCase: com.kazemieh.domain.order.GetOrderUseCase,
    private val clearCartUseCase: ClearCartUseCase,
    private val getPaymentSessionStatusUseCase: GetPaymentSessionStatusUseCase? = null,
) : ViewModel() {
    private val _state = MutableStateFlow(PaymentState())
    val state = _state.asStateFlow()

    private val _effect = Channel<PaymentEffect>()
    val effect = _effect.receiveAsFlow()

    fun handleIntent(intent: PaymentIntent) {
        when (intent) {
            is PaymentIntent.VerifyPayment -> verifyPayment(intent.orderId, intent.sessionToken)
            is PaymentIntent.OnBackClick -> {
                viewModelScope.launch {
                    _effect.send(PaymentEffect.NavigateBack)
                }
            }
        }
    }

    private fun verifyPayment(
        orderId: Long?,
        sessionToken: String? = null,
    ) {
        viewModelScope.launch {
            _state.update { it.copy(result = AppResult.Loading) }
            val cleanToken = sessionToken?.trim()?.takeIf(String::isNotEmpty)
            if (cleanToken != null && getPaymentSessionStatusUseCase != null) {
                verifyBySessionToken(cleanToken)
                return@launch
            }
            if (orderId == null) {
                _state.update { it.copy(result = AppResult.Error("شناسه سفارش نامعتبر است")) }
                return@launch
            }
            verifyByOrderId(orderId)
        }
    }

    private suspend fun verifyBySessionToken(cleanToken: String) {
        val statusUseCase = getPaymentSessionStatusUseCase ?: return
        when (val sessionResult = statusUseCase(cleanToken)) {
            is AppResult.Success -> handleSessionStatus(sessionResult.data)
            is AppResult.Error -> _state.update { it.copy(result = AppResult.Error(sessionResult.message)) }
            is AppResult.Loading -> Unit
        }
    }

    private suspend fun handleSessionStatus(s: com.kazemieh.domain.payment.PaymentSessionStatus) {
        val statusUpper = s.status.uppercase()
        val serverConfirmed =
            !s.expired &&
                (s.paid || statusUpper in CONFIRMED_SESSION_STATUSES)
        when {
            serverConfirmed -> {
                clearCartUseCase()
                _state.update { it.copy(result = AppResult.Success(Unit)) }
            }
            s.expired -> _state.update { it.copy(result = AppResult.Error("نشست نتیجه پرداخت منقضی شده است")) }
            else ->
                _state.update {
                    it.copy(result = AppResult.Error("پرداخت توسط سرور تایید نشد (وضعیت: ${s.status})"))
                }
        }
    }

    private suspend fun verifyByOrderId(orderId: Long) {
        when (val result = getOrderUseCase(orderId)) {
            is AppResult.Success -> {
                val status = result.data.status.lowercase()
                if (status == "processing" || status == "completed") {
                    clearCartUseCase()
                    _state.update { it.copy(result = AppResult.Success(Unit)) }
                } else {
                    _state.update {
                        it.copy(result = AppResult.Error("پرداخت تایید نشد (وضعیت: ${result.data.status})"))
                    }
                }
            }
            is AppResult.Error -> _state.update { it.copy(result = AppResult.Error(result.message)) }
            is AppResult.Loading -> Unit
        }
    }

    private companion object {
        val CONFIRMED_SESSION_STATUSES = setOf("VERIFIED", "DELIVERED", "SETTLED")
    }
}
