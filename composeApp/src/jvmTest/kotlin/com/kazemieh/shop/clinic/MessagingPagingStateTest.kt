package com.kazemieh.shop.clinic

import androidx.compose.ui.test.ExperimentalTestApi
import androidx.compose.ui.test.assertCountEquals
import androidx.compose.ui.test.assertIsDisplayed
import androidx.compose.ui.test.onAllNodesWithText
import androidx.compose.ui.test.onNodeWithText
import androidx.compose.ui.test.performClick
import androidx.compose.ui.test.runDesktopComposeUiTest
import com.kazemieh.clinic.messaging.MessagingScreen
import com.kazemieh.clinic.messaging.MessagingViewModel
import com.kazemieh.designsystem.AppTheme
import com.kazemieh.common.AppResult
import com.kazemieh.domain.clinic.ClinicMessage
import com.kazemieh.domain.clinic.ClinicMessagePage
import com.kazemieh.domain.clinic.ClinicRepository
import com.kazemieh.domain.clinic.GetClinicMessagesUseCase
import com.kazemieh.domain.clinic.GetMessagingStatusUseCase
import com.kazemieh.domain.clinic.MessageSenderType
import com.kazemieh.domain.clinic.MessagingPlanStatus
import com.kazemieh.domain.clinic.SendClinicMessageUseCase
import java.lang.reflect.Proxy
import kotlin.test.Test
import kotlin.test.assertEquals
import kotlin.test.assertFalse
import kotlin.test.assertNull
import kotlin.test.assertTrue
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.runBlocking
import kotlinx.coroutines.withContext
import org.koin.compose.KoinApplication
import org.koin.core.module.dsl.viewModel
import org.koin.dsl.module

class MessagingPagingStateTest {
    private fun message(id: Long) = ClinicMessage(id, MessageSenderType.PATIENT, "Synthetic message $id", null)

    private fun model(handler: (String, Array<out Any?>) -> Any): MessagingViewModel {
        val type = ClinicRepository::class.java
        val repository = type.cast(Proxy.newProxyInstance(type.classLoader, arrayOf(type)) { _, method, args ->
            handler(method.name, args ?: emptyArray())
        })
        return MessagingViewModel(
            GetClinicMessagesUseCase(repository),
            SendClinicMessageUseCase(repository),
            GetMessagingStatusUseCase(repository)
        )
    }

    @Test
    fun olderPagesPrependWithoutDuplicatesAndRetryKeepsTheCursor() = runBlocking {
        withContext(Dispatchers.Main.immediate) {
            var olderLoads = 0
            val vm = model { call, args ->
                when (call) {
                    "messagingStatus" -> AppResult.Success(MessagingPlanStatus(7, true, 0, 1))
                    "listMessagePage" -> when (args[1]) {
                        null -> AppResult.Success(ClinicMessagePage(listOf(message(4), message(5)), "older"))
                        "older" -> if (++olderLoads == 1) AppResult.Error("Synthetic failure", 503)
                        else AppResult.Success(ClinicMessagePage(listOf(message(2), message(3), message(4)), null))
                        else -> error("Unexpected cursor")
                    }
                    else -> error("Unexpected call $call")
                }
            }
            vm.load(7)
            assertEquals(listOf(4L, 5L), vm.state.value.messages.map { it.id })
            assertEquals("older", vm.state.value.nextCursor)
            vm.loadOlder()
            assertFalse(vm.state.value.isLoadingOlder)
            assertEquals("older", vm.state.value.nextCursor)
            assertEquals(listOf(4L, 5L), vm.state.value.messages.map { it.id })
            vm.loadOlder()
            assertEquals(listOf(2L, 3L, 4L, 5L), vm.state.value.messages.map { it.id })
            assertNull(vm.state.value.nextCursor)
            vm.loadOlder()
            assertEquals(2, olderLoads)
        }
    }

    @Test
    fun legacyUsesItsArrayButPageFailureDoesNotFallBack() = runBlocking {
        withContext(Dispatchers.Main.immediate) {
            var legacyReads = 0
            val vm = model { call, args ->
                when (call) {
                    "messagingStatus" -> {
                        val target = args[0] as Long
                        AppResult.Success(MessagingPlanStatus(target, true, 0, if (target == 7L) null else 1))
                    }
                    "listMessages" -> {
                        legacyReads++
                        AppResult.Success(listOf(message(1)))
                    }
                    "listMessagePage" -> AppResult.Error("Synthetic denied request", 404)
                    else -> error("Unexpected call $call")
                }
            }
            vm.load(7)
            assertEquals(listOf(1L), vm.state.value.messages.map { it.id })
            vm.load(8)
            assertTrue(vm.state.value.messages.isEmpty())
            assertTrue(vm.state.value.loadFailed)
            assertEquals(1, legacyReads)
        }
    }

    @OptIn(ExperimentalTestApi::class)
    @Test
    fun pagingButtonPrependsOlderMessagesAndDisappearsAtTheEnd() = runDesktopComposeUiTest {
        val vm = model { call, args ->
            when (call) {
                "messagingStatus" -> AppResult.Success(MessagingPlanStatus(7, true, 0, 1))
                "listMessagePage" -> if (args[1] == null) {
                    AppResult.Success(ClinicMessagePage(listOf(message(4), message(5)), "older"))
                } else {
                    AppResult.Success(ClinicMessagePage(listOf(message(2), message(3), message(4)), null))
                }
                else -> error("Unexpected call $call")
            }
        }
        val services = module { viewModel { vm } }
        setContent {
            KoinApplication(application = { modules(services) }) {
                AppTheme { MessagingScreen(therapistId = 7, navigateBack = {}) }
            }
        }
        onNodeWithText("Synthetic message 5").assertIsDisplayed()
        onNodeWithText("نمایش پیام‌های قدیمی‌تر").performClick()
        onNodeWithText("Synthetic message 2").assertIsDisplayed()
        onAllNodesWithText("Synthetic message 4").assertCountEquals(1)
        onAllNodesWithText("نمایش پیام‌های قدیمی‌تر").assertCountEquals(0)
    }
}
