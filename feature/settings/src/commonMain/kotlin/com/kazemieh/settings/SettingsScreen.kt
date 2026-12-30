package com.kazemieh.settings

import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.TextButton
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.platform.LocalUriHandler
import androidx.compose.foundation.selection.selectable
import androidx.compose.foundation.selection.selectableGroup
import androidx.compose.foundation.selection.toggleable
import androidx.compose.ui.semantics.Role
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.RadioButton
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Switch
import androidx.compose.material3.Text
import androidx.compose.material3.TopAppBar
import androidx.compose.material3.TopAppBarDefaults
import androidx.compose.runtime.Composable
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.graphicsLayer
import androidx.compose.ui.platform.LocalLayoutDirection
import androidx.compose.ui.unit.LayoutDirection
import androidx.compose.ui.unit.dp
import com.kazemieh.common.AppLanguage
import com.kazemieh.common.AppThemeMode
import com.kazemieh.common.Telemetry
import com.kazemieh.designsystem.AppFont
import com.kazemieh.designsystem.FontSize
import com.kazemieh.designsystem.Radius
import com.kazemieh.designsystem.Resources
import com.kazemieh.designsystem.responsiveMaxWidth
import org.jetbrains.compose.resources.StringResource
import org.jetbrains.compose.resources.painterResource
import org.jetbrains.compose.resources.stringResource
import org.koin.compose.viewmodel.koinViewModel

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun SettingsScreen(
    viewModel: SettingsViewModel = koinViewModel(),
    accountRightsUrl: String?,
    navigateBack: () -> Unit
) {
    val state by viewModel.state.collectAsState()
    val persian = state.language == AppLanguage.PERSIAN
    val telemetryEnabled by Telemetry.isOptedIn.collectAsState()
    val isRtl = LocalLayoutDirection.current == LayoutDirection.Rtl

    Scaffold(
        containerColor = MaterialTheme.colorScheme.surface,
        topBar = {
            TopAppBar(
                title = {
                    Text(
                        text = stringResource(Resources.String.Settings),
                        fontFamily = AppFont(),
                        color = MaterialTheme.colorScheme.onSurface,
                        fontSize = FontSize.LARGE
                    )
                },
                navigationIcon = {
                    IconButton(onClick = navigateBack) {
                        Icon(
                            modifier = Modifier.graphicsLayer { rotationY = if (isRtl) 180f else 0f },
                            painter = painterResource(Resources.Icon.BackArrow),
                            contentDescription = stringResource(Resources.String.BackDesc),
                            tint = MaterialTheme.colorScheme.onSurface
                        )
                    }
                },
                colors = TopAppBarDefaults.topAppBarColors(
                    containerColor = MaterialTheme.colorScheme.surface,
                    titleContentColor = MaterialTheme.colorScheme.onSurface,
                    navigationIconContentColor = MaterialTheme.colorScheme.onSurface
                )
            )
        }
    ) { padding ->
        Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(padding)
                .verticalScroll(rememberScrollState())
                .responsiveMaxWidth(com.kazemieh.designsystem.ContentWidth.readable)
                .padding(16.dp)
        ) {
            Text(
                text = stringResource(Resources.String.Language),
                style = MaterialTheme.typography.titleMedium,
                fontFamily = AppFont(),
                color = MaterialTheme.colorScheme.onSurface
            )
            Spacer(modifier = Modifier.height(12.dp))

            Card(
                modifier = Modifier.fillMaxWidth(),
                colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
                border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline),
                shape = RoundedCornerShape(Radius.md)
            ) {
                Column(Modifier.selectableGroup()) {
                    AppLanguage.entries.forEachIndexed { index, language ->
                        SettingsItem(
                            label = language.label,
                            isSelected = state.language == language,
                            onSelect = { viewModel.handleIntent(SettingsIntent.SelectLanguage(language)) }
                        )
                        if (index < AppLanguage.entries.size - 1) {
                            HorizontalDivider(
                                modifier = Modifier.padding(horizontal = 16.dp),
                                color = MaterialTheme.colorScheme.outline.copy(alpha = 0.5f)
                            )
                        }
                    }
                }
            }

            Spacer(modifier = Modifier.height(24.dp))

            Text(
                text = if (persian) "آمار اختیاری" else "Optional analytics",
                style = MaterialTheme.typography.titleMedium,
                fontFamily = AppFont(),
                color = MaterialTheme.colorScheme.onSurface
            )
            Spacer(modifier = Modifier.height(12.dp))
            Card(
                modifier = Modifier.fillMaxWidth(),
                colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
                border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline),
                shape = RoundedCornerShape(Radius.md)
            ) {
                Row(
                    modifier = Modifier.fillMaxWidth()
                        .toggleable(telemetryEnabled, role = Role.Switch, onValueChange = Telemetry::setOptIn)
                        .padding(16.dp),
                    verticalAlignment = Alignment.CenterVertically
                ) {
                    Text(
                        text = if (persian) "ارسال آمار استفاده و خرابی برنامه بدون اطلاعات حساب"
                            else "Share app usage and crash counts without account details",
                        modifier = Modifier.weight(1f),
                        fontFamily = AppFont(),
                        color = MaterialTheme.colorScheme.onSurface
                    )
                    Switch(
                        checked = telemetryEnabled,
                        onCheckedChange = null
                    )
                }
            }

            if (accountRightsUrl != null) {
                val browser = LocalUriHandler.current
                var failed by remember(accountRightsUrl) { mutableStateOf(false) }
                TextButton(
                    onClick = { failed = runCatching { browser.openUri(accountRightsUrl) }.isFailure },
                    modifier = Modifier.fillMaxWidth()
                ) {
                    Text(
                        if (persian) "درخواست حذف حساب یا دریافت داده‌ها در وب"
                        else "Request account deletion or a copy of your data online",
                        fontFamily = AppFont(),
                        color = MaterialTheme.colorScheme.onSurface
                    )
                }
                if (failed) {
                    val message = if (persian) "مرورگر باز نشد. این نشانی را در مرورگر وارد کنید"
                        else "Could not open the browser. Enter this address in your browser"
                    Text("$message\n$accountRightsUrl", fontFamily = AppFont())
                }
            }

            Spacer(modifier = Modifier.height(24.dp))

            Text(
                text = stringResource(Resources.String.Theme),
                style = MaterialTheme.typography.titleMedium,
                fontFamily = AppFont(),
                color = MaterialTheme.colorScheme.onSurface
            )
            Spacer(modifier = Modifier.height(12.dp))

            Card(
                modifier = Modifier.fillMaxWidth(),
                colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
                border = BorderStroke(1.dp, MaterialTheme.colorScheme.outline),
                shape = RoundedCornerShape(Radius.md)
            ) {
                Column(Modifier.selectableGroup()) {
                    AppThemeMode.entries.forEachIndexed { index, mode ->
                        SettingsItem(
                            label = stringResource(mode.toResource()),
                            isSelected = state.themeMode == mode,
                            onSelect = { viewModel.handleIntent(SettingsIntent.SelectThemeMode(mode)) }
                        )
                        if (index < AppThemeMode.entries.size - 1) {
                            HorizontalDivider(
                                modifier = Modifier.padding(horizontal = 16.dp),
                                color = MaterialTheme.colorScheme.outline.copy(alpha = 0.5f)
                            )
                        }
                    }
                }
            }
        }
    }
}

fun AppThemeMode.toResource(): StringResource {
    return when (this) {
        AppThemeMode.LIGHT -> Resources.String.Light
        AppThemeMode.DARK -> Resources.String.Dark
        AppThemeMode.SYSTEM -> Resources.String.SystemDefault
    }
}

@Composable
fun SettingsItem(
    label: String,
    isSelected: Boolean,
    onSelect: () -> Unit
) {
    Row(
        modifier = Modifier
            .fillMaxWidth()
            .selectable(selected = isSelected, role = Role.RadioButton, onClick = onSelect)
            .padding(vertical = 14.dp, horizontal = 16.dp),
        verticalAlignment = Alignment.CenterVertically
    ) {
        RadioButton(
            selected = isSelected,
            onClick = null
        )
        Text(
            text = label,
            modifier = Modifier.padding(start = 12.dp),
            fontFamily = AppFont(),
            color = MaterialTheme.colorScheme.onSurface
        )
    }
}
