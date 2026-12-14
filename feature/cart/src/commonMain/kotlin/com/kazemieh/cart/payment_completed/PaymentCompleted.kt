package com.kazemieh.cart.payment_completed

import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.systemBarsPadding
import androidx.compose.material3.MaterialTheme
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.unit.dp
import com.kazemieh.designsystem.Resources
import com.kazemieh.designsystem.component.InfoCard
import com.kazemieh.designsystem.component.LoadingCard
import com.kazemieh.designsystem.component.PrimaryButton
import com.kazemieh.designsystem.util.DisplayResult
import org.jetbrains.compose.resources.stringResource
import org.koin.compose.viewmodel.koinViewModel

@Composable
fun PaymentCompleted(
    orderId: Long?,
    sessionToken: String? = null,
    navigateBack: () -> Unit,
) {
    val viewModel = koinViewModel<PaymentViewModel>()
    val state by viewModel.state.collectAsState()

    LaunchedEffect(Unit) {
        viewModel.effect.collect { effect ->
            when (effect) {
                is PaymentEffect.NavigateBack -> navigateBack()
            }
        }
    }

    LaunchedEffect(orderId, sessionToken) {
        viewModel.handleIntent(PaymentIntent.VerifyPayment(orderId, sessionToken))
    }

    Column(
        modifier = Modifier
            .fillMaxSize()
            .background(MaterialTheme.colorScheme.surface)
            .systemBarsPadding()
            .padding(all = 24.dp)
    ) {
        state.result.DisplayResult(
            onLoading = { LoadingCard(modifier = Modifier.fillMaxSize()) },
            onSuccess = {
                Column {
                    Box(
                        modifier = Modifier.weight(1f),
                        contentAlignment = Alignment.Center
                    ) {
                        InfoCard(
                            title = stringResource(Resources.String.Success),
                            subtitle = stringResource(Resources.String.PurchaseOnTheWay),
                            image = Resources.Image.Checkmark
                        )
                    }
                    PrimaryButton(
                        text = stringResource(Resources.String.GoBack),
                        icon = Resources.Icon.RightArrow,
                        onClick = { viewModel.handleIntent(PaymentIntent.OnBackClick) }
                    )
                }
            },
            onError = { message ->
                Column {
                    Box(
                        modifier = Modifier.weight(1f),
                        contentAlignment = Alignment.Center
                    ) {
                        InfoCard(
                            title = stringResource(Resources.String.Oops),
                            subtitle = message,
                            image = Resources.Image.Cat
                        )
                    }
                    PrimaryButton(
                        text = stringResource(Resources.String.GoBack),
                        icon = Resources.Icon.RightArrow,
                        onClick = { viewModel.handleIntent(PaymentIntent.OnBackClick) }
                    )
                }
            }
        )
    }
}
