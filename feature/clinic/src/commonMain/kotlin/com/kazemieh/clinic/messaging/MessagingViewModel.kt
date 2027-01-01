package com.kazemieh.clinic.messaging

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.kazemieh.common.AppResult
import com.kazemieh.domain.clinic.ClinicMessage
import com.kazemieh.domain.clinic.GetClinicMessagesUseCase
import com.kazemieh.domain.clinic.GetMessagingStatusUseCase
import com.kazemieh.domain.clinic.MessagingPlanStatus
import com.kazemieh.domain.clinic.SendClinicMessageUseCase
import kotlinx.coroutines.channels.Channel
import kotlinx.coroutines.flow.Flow
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.receiveAsFlow
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.launch

data class MessagingState(
    val isLoading: Boolean = false,
    val isSending: Boolean = false,
    val isLoadingOlder: Boolean = false,
    val loadFailed: Boolean = false,
    val nextCursor: String? = null,
    val messages: List<ClinicMessage> = emptyList(),
    val status: MessagingPlanStatus? = null
)

sealed interface MessagingEffect {
    data class ShowError(val message: Any) : MessagingEffect
}

class MessagingViewModel(
    private val getClinicMessagesUseCase: GetClinicMessagesUseCase,
    private val sendClinicMessageUseCase: SendClinicMessageUseCase,
    private val getMessagingStatusUseCase: GetMessagingStatusUseCase
) : ViewModel() {

    private val _state = MutableStateFlow(MessagingState())
    val state: StateFlow<MessagingState> = _state.asStateFlow()

    private val _effect = Channel<MessagingEffect>()
    val effect: Flow<MessagingEffect> = _effect.receiveAsFlow()

    private var therapistId: Long = 0
    private var generation: Long = 0

    fun load(therapistId: Long) {
        this.therapistId = therapistId
        val request = ++generation
        _state.value = MessagingState(isLoading = true)
        viewModelScope.launch {
            when (val status = getMessagingStatusUseCase(therapistId)) {
                is AppResult.Success -> {
                    if (request != generation) return@launch
                    _state.update { it.copy(status = status.data) }
                    when (status.data.messagePageSchemaVersion) {
                        1 -> when (val page = getClinicMessagesUseCase.page(therapistId)) {
                            is AppResult.Success -> if (request == generation) {
                                _state.update { it.copy(isLoading = false, messages = page.data.items.distinctBy { it.id }, nextCursor = page.data.nextCursor) }
                            }
                            is AppResult.Error -> failInitialLoad(request, page.message)
                            else -> Unit
                        }
                        null -> when (val messages = getClinicMessagesUseCase(therapistId)) {
                            is AppResult.Success -> if (request == generation) {
                                _state.update { it.copy(isLoading = false, messages = messages.data.distinctBy { it.id }) }
                            }
                            is AppResult.Error -> failInitialLoad(request, messages.message)
                            else -> Unit
                        }
                        else -> failInitialLoad(request, "نسخهٔ تاریخچهٔ پیام در این برنامه پشتیبانی نمی‌شود.")
                    }
                }
                is AppResult.Error -> failInitialLoad(request, status.message)
                else -> Unit
            }
        }
    }

    private suspend fun failInitialLoad(request: Long, message: Any) {
        if (request != generation) return
        _state.update { it.copy(isLoading = false, loadFailed = true) }
        _effect.send(MessagingEffect.ShowError(message))
    }

    fun loadOlder() {
        val current = _state.value
        val cursor = current.nextCursor ?: return
        if (current.isLoading || current.isLoadingOlder) return
        val target = therapistId
        val request = generation
        _state.update { it.copy(isLoadingOlder = true) }
        viewModelScope.launch {
            val result = getClinicMessagesUseCase.page(target, cursor)
            if (request != generation) return@launch
            when (result) {
                is AppResult.Success -> _state.update { state ->
                    state.copy(
                        isLoadingOlder = false,
                        messages = (result.data.items + state.messages).distinctBy { it.id },
                        nextCursor = result.data.nextCursor
                    )
                }
                is AppResult.Error -> {
                    _state.update { it.copy(isLoadingOlder = false) }
                    _effect.send(MessagingEffect.ShowError(result.message))
                }
                else -> _state.update { it.copy(isLoadingOlder = false) }
            }
        }
    }

    fun send(body: String) {
        val current = _state.value
        if (body.isBlank() || current.isSending || current.isLoading || current.loadFailed || therapistId < 1) return
        val target = therapistId
        val request = generation
        _state.update { it.copy(isSending = true) }
        viewModelScope.launch {
            val result = sendClinicMessageUseCase(target, body.trim())
            if (request != generation) return@launch
            when (result) {
                is AppResult.Success -> {
                    _state.update { it.copy(isSending = false, messages = (it.messages + result.data).distinctBy { message -> message.id }) }
                    val status = getMessagingStatusUseCase(target)
                    if (status is AppResult.Success && request == generation) {
                        _state.update { it.copy(status = status.data) }
                    }
                }
                is AppResult.Error -> {
                    _state.update { it.copy(isSending = false) }
                    _effect.send(MessagingEffect.ShowError(result.message))
                }
                else -> _state.update { it.copy(isSending = false) }
            }
        }
    }
}
