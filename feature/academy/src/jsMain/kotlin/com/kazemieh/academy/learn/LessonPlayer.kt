package com.kazemieh.academy.learn

import androidx.compose.runtime.Composable
import androidx.compose.ui.Modifier

@Composable
internal actual fun LessonPlayer(
    url: String,
    modifier: Modifier,
    resume: Int,
    save: (Int) -> Unit,
    ended: () -> Unit,
    refresh: () -> Unit
) {
    com.kazemieh.details.BrowserVideo(url, modifier, resume, save, ended, refresh)
}
