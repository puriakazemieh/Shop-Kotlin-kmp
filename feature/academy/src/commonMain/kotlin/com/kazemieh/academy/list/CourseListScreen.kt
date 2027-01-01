package com.kazemieh.academy.list

import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.LinearProgressIndicator
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Text
import androidx.compose.material3.TopAppBar
import androidx.compose.material3.TopAppBarDefaults
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import com.kazemieh.designsystem.AppTheme
import com.kazemieh.designsystem.responsiveMaxWidth
import com.kazemieh.designsystem.FontSize
import com.kazemieh.designsystem.Radius
import com.kazemieh.designsystem.Resources
import com.kazemieh.domain.academy.CourseSummary
import com.seiko.imageloader.rememberImagePainter
import org.jetbrains.compose.resources.painterResource
import org.koin.compose.viewmodel.koinViewModel

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun CourseListScreen(
    mine: Boolean,
    title: String,
    navigateBack: () -> Unit,
    navigateToCourse: (String) -> Unit,
    navigateToCatalog: (() -> Unit)? = null,
    freeOnly: Boolean = false,
    instructorFilter: String? = null,
    levelFilter: String? = null,
    navigateToInstructor: ((String) -> Unit)? = null,
    embedded: Boolean = false
) {
    val viewModel = koinViewModel<CourseListViewModel>()
    val state by viewModel.state.collectAsState()
    val colors = AppTheme.colors

    LaunchedEffect(mine, freeOnly, instructorFilter, levelFilter) { viewModel.load(mine, freeOnly, instructorFilter, levelFilter) }

    if (embedded) {
        CourseListBody(
            state = state,
            mine = mine,
            embedded = true,
            navigateToCourse = navigateToCourse,
            navigateToCatalog = navigateToCatalog,
            navigateToInstructor = navigateToInstructor,
            colors = colors,
            modifier = Modifier.fillMaxWidth().height(560.dp)
        )
        return
    }

    Scaffold(
        containerColor = colors.background,
        topBar = {
            TopAppBar(
                title = { Text(title, fontSize = FontSize.MEDIUM, color = colors.onSurface) },
                navigationIcon = {
                    IconButton(onClick = navigateBack) {
                        Icon(Icons.AutoMirrored.Filled.ArrowBack, contentDescription = null, tint = colors.onSurface)
                    }
                },
                colors = TopAppBarDefaults.topAppBarColors(
                    containerColor = colors.surface,
                    titleContentColor = colors.onSurface,
                    navigationIconContentColor = colors.onSurface
                )
            )
        }
    ) { padding ->
        CourseListBody(
            state = state,
            mine = mine,
            embedded = false,
            navigateToCourse = navigateToCourse,
            navigateToCatalog = navigateToCatalog,
            navigateToInstructor = navigateToInstructor,
            colors = colors,
            modifier = Modifier.fillMaxSize().padding(padding)
        )
    }
}

@Composable
private fun CourseListBody(
    state: CourseListState,
    mine: Boolean,
    embedded: Boolean,
    navigateToCourse: (String) -> Unit,
    navigateToCatalog: (() -> Unit)?,
    navigateToInstructor: ((String) -> Unit)?,
    colors: com.kazemieh.designsystem.AppColors,
    modifier: Modifier = Modifier
) {
    Box(modifier = modifier) {
        when {
            state.isLoading -> CircularProgressIndicator(
                modifier = Modifier.align(Alignment.Center), color = colors.primary
            )
            state.courses.isEmpty() -> Column(
                modifier = Modifier.align(Alignment.Center).padding(24.dp),
                horizontalAlignment = Alignment.CenterHorizontally
            ) {
                Text(
                    text = if (mine) "هنوز در دوره‌ای ثبت‌نام نکرده‌اید." else "دوره‌ای موجود نیست.",
                    color = colors.onSurfaceVariant
                )
                if (mine && navigateToCatalog != null) {
                    Spacer(Modifier.height(16.dp))
                    Text(
                        text = "مشاهده‌ی دوره‌ها",
                        modifier = Modifier
                            .clip(RoundedCornerShape(Radius.button))
                            .background(colors.primary)
                            .clickable { navigateToCatalog() }
                            .padding(horizontal = 20.dp, vertical = 12.dp),
                        color = colors.onPrimary,
                        fontWeight = FontWeight.Bold,
                        fontSize = FontSize.REGULAR
                    )
                }
            }
            else -> LazyColumn(
                modifier = Modifier.fillMaxSize().responsiveMaxWidth().padding(horizontal = 16.dp),
                verticalArrangement = Arrangement.spacedBy(12.dp),
                contentPadding = androidx.compose.foundation.layout.PaddingValues(vertical = 12.dp)
            ) {
                if (mine && embedded) {
                    item {
                        Text(
                            "دوره‌های من",
                            fontWeight = FontWeight.Bold,
                            fontSize = FontSize.EXTRA_MEDIUM,
                            color = colors.onSurface,
                            modifier = Modifier.padding(bottom = 4.dp)
                        )
                    }
                }
                items(state.courses) { course ->
                    CourseRow(
                        course = course,
                        onClick = { navigateToCourse(course.slug) },
                        onInstructorClick = navigateToInstructor
                    )
                }
            }
        }
    }
}

@Composable
private fun CourseRow(course: CourseSummary, onClick: () -> Unit, onInstructorClick: ((String) -> Unit)? = null) {
    val colors = AppTheme.colors
    Column(
        modifier = Modifier
            .fillMaxWidth()
            .clip(RoundedCornerShape(Radius.md))
            .background(colors.surface)
            .border(1.dp, colors.line, RoundedCornerShape(Radius.md))
            .clickable { onClick() }
            .padding(14.dp)
    ) {
        Row(verticalAlignment = Alignment.CenterVertically) {
            Column(modifier = Modifier.weight(1f)) {
                Row(verticalAlignment = Alignment.CenterVertically) {
                    Text(course.title, fontWeight = FontWeight.Bold, color = colors.onSurface, fontSize = FontSize.REGULAR, modifier = Modifier.weight(1f, fill = false))
                    if (course.hasUnseenUpdate) {
                        Spacer(Modifier.size(6.dp))
                        Text(
                            "به‌روزرسانیِ جدید",
                            modifier = Modifier.clip(RoundedCornerShape(Radius.full)).background(colors.gold.copy(alpha = 0.15f)).padding(horizontal = 8.dp, vertical = 3.dp),
                            color = colors.gold, fontSize = FontSize.EXTRA_SMALL, fontWeight = FontWeight.SemiBold
                        )
                    }
                }
                if (!course.instructor.isNullOrBlank()) {
                    Spacer(Modifier.height(4.dp))
                    Text(
                        course.instructor!!, color = colors.onSurfaceVariant, fontSize = FontSize.SMALL,
                        modifier = if (onInstructorClick != null) Modifier.clickable { onInstructorClick(course.instructor!!) } else Modifier
                    )
                }
            }
            Spacer(Modifier.size(12.dp))
            Box(
                modifier = Modifier.size(64.dp).clip(RoundedCornerShape(Radius.sm)).background(colors.surfaceVariant),
                contentAlignment = Alignment.Center
            ) {
                if (!course.thumbnailUrl.isNullOrBlank()) {
                    androidx.compose.foundation.Image(
                        painter = rememberImagePainter(course.thumbnailUrl!!),
                        contentDescription = null,
                        modifier = Modifier.fillMaxSize().clip(RoundedCornerShape(Radius.sm)),
                        contentScale = ContentScale.Crop
                    )
                } else {
                    Icon(
                        painter = painterResource(Resources.Icon.Book),
                        contentDescription = null,
                        modifier = Modifier.size(24.dp),
                        tint = colors.onSurfaceVariant,
                    )
                }
            }
        }

        if (course.enrolled) {
            Spacer(Modifier.height(12.dp))
            LinearProgressIndicator(
                progress = { (course.progressPercent / 100f).coerceIn(0f, 1f) },
                modifier = Modifier.fillMaxWidth().height(7.dp).clip(RoundedCornerShape(Radius.full)),
                color = colors.primary,
                trackColor = colors.surfaceVariant
            )
            Spacer(Modifier.height(10.dp))
            Row(
                modifier = Modifier.fillMaxWidth(),
                horizontalArrangement = Arrangement.SpaceBetween,
                verticalAlignment = Alignment.CenterVertically
            ) {
                Text(
                    "${course.progressPercent}٪ پیشرفت · ${course.completedLessons} از ${course.lessonCount} جلسه",
                    color = colors.onSurfaceVariant, fontSize = FontSize.SMALL
                )
                Text(
                    "ادامه دوره ←",
                    modifier = Modifier.clickable { onClick() },
                    color = colors.primary, fontSize = FontSize.SMALL, fontWeight = FontWeight.Bold
                )
            }
        } else {
            Spacer(Modifier.height(8.dp))
            Text("${course.lessonCount} درس", color = colors.onSurfaceVariant, fontSize = FontSize.SMALL)
        }
    }
}
