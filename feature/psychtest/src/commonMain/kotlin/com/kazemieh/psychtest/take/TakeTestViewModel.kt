package com.kazemieh.psychtest.take

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.kazemieh.common.AppResult
import com.kazemieh.domain.psychtest.GetUserTestQuestionsUseCase
import com.kazemieh.domain.psychtest.PsychTestDetail
import com.kazemieh.domain.psychtest.SavePsychDraftUseCase
import com.kazemieh.domain.psychtest.SubmitPsychTestUseCase
import com.kazemieh.domain.psychtest.UserPsychTest
import kotlinx.coroutines.channels.Channel
import kotlinx.coroutines.flow.Flow
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.receiveAsFlow
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.launch

data class TakeTestState(
    val isLoading: Boolean = false,
    val test: PsychTestDetail? = null,
    val answers: Map<Int, Int> = emptyMap(),
    val saving: Boolean = false,
    val saved: Boolean = false,
    val submitting: Boolean = false,
    val result: UserPsychTest? = null
)

sealed interface TakeTestEffect {
    data class ShowError(val message: Any) : TakeTestEffect
}

class TakeTestViewModel(
    private val getUserTestQuestionsUseCase: GetUserTestQuestionsUseCase,
    private val saveDraftUseCase: SavePsychDraftUseCase,
    private val submitPsychTestUseCase: SubmitPsychTestUseCase
) : ViewModel() {

    private val _state = MutableStateFlow(TakeTestState())
    val state: StateFlow<TakeTestState> = _state.asStateFlow()

    private val _effect = Channel<TakeTestEffect>()
    val effect: Flow<TakeTestEffect> = _effect.receiveAsFlow()

    private var userTestId: Long = 0

    fun load(userTestId: Long) {
        this.userTestId = userTestId
        _state.value = TakeTestState(isLoading = true)
        viewModelScope.launch {
            val r = getUserTestQuestionsUseCase(userTestId)
            if (this@TakeTestViewModel.userTestId != userTestId) return@launch
            when (r) {
                is AppResult.Success -> _state.update { it.copy(isLoading = false, test = r.data, answers = r.data.draftAnswers.orEmpty()) }
                is AppResult.Error -> {
                    _state.update { it.copy(isLoading = false) }
                    _effect.send(TakeTestEffect.ShowError(r.message))
                }
                else -> {}
            }
        }
    }

    fun selectAnswer(questionIndex: Int, optionIndex: Int) {
        if (state.value.submitting || state.value.saving) return
        _state.update { it.copy(saved = false, answers = it.answers + (questionIndex to optionIndex)) }
    }

    fun allAnswered(): Boolean {
        val test = _state.value.test ?: return false
        return test.questions.all { _state.value.answers.containsKey(it.index) }
    }

    fun saveDraft() {
        val snapshot = state.value
        if (snapshot.saving || snapshot.submitting || snapshot.test?.draftAnswers == null) return
        val id = userTestId
        _state.update { it.copy(saving = true, saved = false) }
        viewModelScope.launch {
            val result = saveDraftUseCase(id, snapshot.answers)
            if (id != userTestId) return@launch
            _state.update { it.copy(saving = false, saved = result is AppResult.Success) }
            if (result is AppResult.Error) _effect.send(TakeTestEffect.ShowError(result.message))
        }
    }

    fun submit() {
        if (state.value.saving || state.value.submitting || !allAnswered()) return
        val id = userTestId
        val answers = state.value.answers
        _state.update { it.copy(submitting = true) }
        viewModelScope.launch {
            val r = submitPsychTestUseCase(id, answers)
            if (id != userTestId) return@launch
            when (r) {
                is AppResult.Success -> _state.update { it.copy(submitting = false, result = r.data) }
                is AppResult.Error -> {
                    _state.update { it.copy(submitting = false) }
                    _effect.send(TakeTestEffect.ShowError(r.message))
                }
                else -> {}
            }
        }
    }
}
