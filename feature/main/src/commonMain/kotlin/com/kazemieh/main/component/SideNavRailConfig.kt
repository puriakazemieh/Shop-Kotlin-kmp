package com.kazemieh.main.component

import androidx.compose.runtime.Composable

data class SideNavRailConfig(
    val expanded: Boolean = false,
    val destinations: List<BottomBarDestination> = BottomBarDestination.entries,
    val header: (@Composable () -> Unit)? = null,
)
