@file:OptIn(
    androidx.compose.material3.ExperimentalMaterial3Api::class,
    androidx.compose.foundation.layout.ExperimentalLayoutApi::class
)

package com.example.studymate.ui.screens.main

import android.content.Intent
import android.content.ActivityNotFoundException
import android.content.Context
import android.net.Uri
import android.webkit.ConsoleMessage
import android.webkit.WebChromeClient
import android.webkit.WebResourceRequest
import android.webkit.WebView
import android.webkit.WebViewClient
import android.widget.Toast
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.FlowRow
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.heightIn
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.layout.widthIn
import androidx.compose.foundation.layout.WindowInsets
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.aspectRatio
import androidx.compose.foundation.clickable
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.ArrowBack
import androidx.compose.material.icons.filled.Add
import androidx.compose.material.icons.filled.Article
import androidx.compose.material.icons.filled.CalendarToday
import androidx.compose.material.icons.filled.CheckCircle
import androidx.compose.material.icons.filled.Close
import androidx.compose.material.icons.filled.ChevronRight
import androidx.compose.material.icons.filled.Call
import androidx.compose.material.icons.filled.Chat
import androidx.compose.material.icons.filled.EmojiEvents
import androidx.compose.material.icons.filled.FilterList
import androidx.compose.material.icons.filled.Language
import androidx.compose.material.icons.filled.LocationOn
import androidx.compose.material.icons.filled.LocationCity
import androidx.compose.material.icons.filled.MenuBook
import androidx.compose.material.icons.filled.MoreVert
import androidx.compose.material.icons.filled.Edit
import androidx.compose.material.icons.filled.Delete
import androidx.compose.material.icons.filled.ArrowDropDown
import androidx.compose.material.icons.filled.NotificationsNone
import androidx.compose.material.icons.filled.PlayCircle
import androidx.compose.material.icons.filled.PlayArrow
import androidx.compose.material.icons.filled.PushPin
import androidx.compose.material.icons.filled.School
import androidx.compose.material.icons.filled.TrendingUp
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.DropdownMenu
import androidx.compose.material3.DropdownMenuItem
import androidx.compose.material3.FilterChip
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.LinearProgressIndicator
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.Scaffold
import androidx.compose.material3.SnackbarHost
import androidx.compose.material3.SnackbarHostState
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.material3.TopAppBar
import androidx.compose.material3.TopAppBarDefaults
import androidx.compose.foundation.text.KeyboardActions
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.runtime.*
import androidx.compose.runtime.collectAsState
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.platform.LocalUriHandler
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.text.style.TextDecoration
import androidx.compose.ui.unit.dp
import androidx.compose.ui.text.input.ImeAction
import androidx.compose.ui.viewinterop.AndroidView
import androidx.lifecycle.Lifecycle
import androidx.lifecycle.LifecycleEventObserver
import androidx.lifecycle.compose.LocalLifecycleOwner
import androidx.navigation.NavHostController
import coil.compose.AsyncImage
import com.example.studymate.ui.components.StudyMateBackHeader
import com.example.studymate.ui.components.SearchBar
import com.example.studymate.viewmodel.DashboardResultType
import com.example.studymate.viewmodel.DashboardSearchResult
import com.example.studymate.viewmodel.DashboardNewsItem
import com.example.studymate.viewmodel.DashboardViewModel
import com.example.studymate.viewmodel.TutoringProvince
import com.example.studymate.network.isValidYouTubeUrl
import com.example.studymate.network.youtubeVideoId
import com.example.studymate.ui.localization.localizedUiLabel
import com.example.studymate.ui.localization.LocalAppLanguage
import com.example.studymate.ui.localization.appString
import com.example.studymate.ui.localization.localizedFormat
import java.net.URI

@Composable
internal fun LearningProgressScreen(
    navController: NavHostController,
    scheduleViewModel: com.example.studymate.ui.screens.schedule.ScheduleViewModel,
    notesViewModel: com.example.studymate.ui.screens.notes.NotesViewModel,
    focusTimerViewModel: FocusTimerViewModel,
    goalsViewModel: LearningGoalsViewModel
) {
    val language = LocalAppLanguage.current
    val schedules by scheduleViewModel.fullSchedules.collectAsState()
    val notes by notesViewModel.fullNotes.collectAsState()
    val focus by focusTimerViewModel.state.collectAsState()
    val goals by goalsViewModel.goals.collectAsState()
    val awards by goalsViewModel.awards.collectAsState()
    val metrics = remember(schedules, notes, focus.completedFocusSessions) {
        LearningProgressMetrics.from(schedules, notes, focus.completedFocusSessions)
    }
    val snackbarState = remember { SnackbarHostState() }
    var hasLoadedAwards by remember { mutableStateOf(false) }

    LaunchedEffect(metrics, goals) {
        goalsViewModel.refreshAchievements(metrics)
    }
    LaunchedEffect(awards) {
        if (hasLoadedAwards && awards.isNotEmpty()) {
            snackbarState.showSnackbar(appString(language, "goal_achievement_snackbar"))
        }
        hasLoadedAwards = true
    }
    val activeGoals = goals.filter { it.completedAtMillis == null }
    val completedGoals = goals.filter { it.completedAtMillis != null }

    Scaffold(
        topBar = {
            Surface(
                color = MaterialTheme.colorScheme.background,
                shadowElevation = 2.dp
            ) {
                DestinationTopBar("Progress Belajar", navController)
            }
        },
        snackbarHost = { SnackbarHost(snackbarState) },
        containerColor = MaterialTheme.colorScheme.background
    ) { insets ->
        LazyColumn(
            modifier = Modifier.fillMaxSize(),
            contentPadding = PaddingValues(start = 16.dp, top = insets.calculateTopPadding() + 8.dp, end = 16.dp, bottom = 24.dp),
            verticalArrangement = Arrangement.spacedBy(14.dp)
        ) {
            item {
                SchoolTaskSummaryCard(metrics) {
                    navController.navigate("add_schedule")
                }
            }
            item {
                Row(verticalAlignment = Alignment.CenterVertically) {
                    Text(localizedUiLabel("Ringkasan aktivitas"), modifier = Modifier.weight(1f), style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.SemiBold)
                    Text("${metrics.eligibleSchedules} ${localizedUiLabel("Aktivitas terjadwal")}", style = MaterialTheme.typography.labelSmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                }
            }
            item {
                Column(verticalArrangement = Arrangement.spacedBy(10.dp)) {
                    Row(horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                        ProgressMetric("Aktivitas selesai", metrics.completedActivities.toString(), Icons.Default.CheckCircle, Modifier.weight(1f))
                        ProgressMetric("Aktivitas belum selesai", metrics.remainingActivities.toString(), Icons.Default.CalendarToday, Modifier.weight(1f))
                    }
                    Row(horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                        ProgressMetric("Total catatan", metrics.noteCount.toString(), Icons.Default.MenuBook, Modifier.weight(1f))
                        ProgressMetric("Sesi Fokus selesai", metrics.focusSessions.toString(), Icons.Default.PlayCircle, Modifier.weight(1f))
                    }
                    Row(horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                        ProgressMetric("Aktivitas terjadwal", metrics.eligibleSchedules.toString(), Icons.Default.CalendarToday, Modifier.weight(1f))
                        ProgressMetric("Durasi Fokus", "${metrics.focusDurationMinutes} mnt", Icons.Default.TrendingUp, Modifier.weight(1f))
                    }
                }
            }
            item {
                Text(localizedUiLabel("Riwayat Fokus Belajar"), style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.SemiBold)
            }
            if (focus.completedFocusSessions.isEmpty()) {
                item {
                    Text(
                        localizedUiLabel("Sesi akan tercatat setelah timer mode Fokus selesai sepenuhnya. Timer biasa dan sesi yang dibatalkan tidak dihitung."),
                        style = MaterialTheme.typography.bodyMedium,
                        color = MaterialTheme.colorScheme.onSurfaceVariant
                    )
                }
            } else {
                items(focus.completedFocusSessions.sortedByDescending { it.completedAtMillis }, key = { "focus-${it.id}" }) { session ->
                    FocusSessionCard(session)
                }
            }
            item {
                Row(verticalAlignment = Alignment.CenterVertically) {
                    Text(localizedUiLabel("Target belajar"), modifier = Modifier.weight(1f), style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.SemiBold)
                    TextButton(onClick = { navController.navigate("add_learning_goal") }) { Text(localizedUiLabel("Tambah Target")) }
                }
            }
            if (activeGoals.isEmpty()) {
                item {
                    Card(
                        modifier = Modifier.fillMaxWidth(),
                        shape = RoundedCornerShape(16.dp),
                        colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surfaceVariant)
                    ) {
                        Column(Modifier.fillMaxWidth().padding(16.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                            Text(localizedUiLabel("Belum ada target aktif"), style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.SemiBold)
                            Text(
                                localizedUiLabel("Progres target dihitung otomatis dari tugas sekolah, catatan, atau sesi Fokus yang benar-benar selesai."),
                                style = MaterialTheme.typography.bodyMedium,
                                color = MaterialTheme.colorScheme.onSurfaceVariant
                            )
                            Button(onClick = { navController.navigate("add_learning_goal") }) { Text(localizedUiLabel("Buat Target")) }
                        }
                    }
                }
            } else {
                items(activeGoals, key = { it.id }) { goal ->
                    LearningGoalProgressCard(
                        goal = goal,
                        metrics = metrics,
                        onEdit = { navController.navigate("edit_learning_goal/${goal.id}") },
                        onDelete = { goalsViewModel.deleteGoal(goal.id) }
                    )
                }
            }
            if (completedGoals.isNotEmpty()) {
                item {
                    Text(localizedUiLabel("Target selesai"), style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.SemiBold)
                }
                items(completedGoals, key = { "completed-${it.id}" }) { goal ->
                    LearningGoalProgressCard(
                        goal = goal,
                        metrics = metrics,
                        onEdit = { navController.navigate("edit_learning_goal/${goal.id}") },
                        onDelete = { goalsViewModel.deleteGoal(goal.id) }
                    )
                }
            }
            item {
                Text(localizedUiLabel("Riwayat pencapaian"), style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.SemiBold)
            }
            if (awards.isEmpty()) {
                item {
                    Text(
                        localizedUiLabel("Penghargaan akan muncul setelah target belajar berhasil dicapai."),
                        style = MaterialTheme.typography.bodyMedium,
                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                        modifier = Modifier.padding(vertical = 4.dp)
                    )
                }
            } else {
                items(awards.sortedByDescending { it.earnedAtMillis }, key = { it.id }) { award ->
                    AchievementCard(award)
                }
            }
        }
    }
}

@Composable
private fun SchoolTaskSummaryCard(metrics: LearningProgressMetrics, onAddTask: () -> Unit) {
    val fraction = metrics.schoolTaskCompletionPercent / 100f
    Card(
        modifier = Modifier.fillMaxWidth(),
        shape = RoundedCornerShape(18.dp),
        colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surfaceVariant)
    ) {
        Column(
            modifier = Modifier.fillMaxWidth().padding(18.dp),
            verticalArrangement = Arrangement.spacedBy(10.dp)
        ) {
            Row(verticalAlignment = Alignment.CenterVertically) {
                Icon(Icons.Default.School, contentDescription = null, tint = MaterialTheme.colorScheme.primary)
                Text(
                    localizedUiLabel("Progres tugas sekolah"),
                    modifier = Modifier.weight(1f).padding(start = 10.dp),
                    style = MaterialTheme.typography.titleMedium,
                    fontWeight = FontWeight.SemiBold
                )
                Text(
                    "${metrics.schoolTaskCompletionPercent}%",
                    style = MaterialTheme.typography.titleLarge,
                    color = MaterialTheme.colorScheme.primary,
                    fontWeight = FontWeight.Bold
                )
            }
            LinearProgressIndicator(
                progress = { fraction },
                modifier = Modifier.fillMaxWidth().height(8.dp),
                color = MaterialTheme.colorScheme.primary,
                trackColor = MaterialTheme.colorScheme.surface
            )
            Text(
                String.format(
                    java.util.Locale.forLanguageTag(com.example.studymate.ui.localization.LocalAppLanguage.current),
                    com.example.studymate.ui.localization.appString(com.example.studymate.ui.localization.LocalAppLanguage.current, "school_task_count_summary"),
                    metrics.completedSchoolTasks,
                    metrics.schoolTaskCount,
                    metrics.remainingSchoolTasks
                ),
                style = MaterialTheme.typography.bodyMedium,
                color = MaterialTheme.colorScheme.onSurfaceVariant
            )
            Text(
                if (metrics.schoolTaskCount == 0) {
                    localizedUiLabel("Buat jadwal dengan kategori Tugas Sekolah untuk mulai mencatat tugas.")
                } else {
                    localizedUiLabel("Hanya jadwal berkategori Tugas Sekolah yang dihitung di sini. Tandai selesai dari menu jadwal.")
                },
                style = MaterialTheme.typography.bodySmall,
                color = MaterialTheme.colorScheme.onSurfaceVariant
            )
            if (metrics.schoolTaskCount == 0) {
                TextButton(onClick = onAddTask) { Text(localizedUiLabel("Tambah Tugas Sekolah")) }
            }
        }
    }
}

@Composable
private fun FocusSessionCard(session: FocusSession) {
    val language = LocalAppLanguage.current
    val date = remember(session.completedAtMillis, language) {
        java.text.SimpleDateFormat("d MMM yyyy, HH:mm", java.util.Locale.forLanguageTag(language))
            .format(java.util.Date(session.completedAtMillis))
    }
    Card(
        modifier = Modifier.fillMaxWidth(),
        shape = RoundedCornerShape(14.dp),
        colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surfaceVariant)
    ) {
        Row(
            modifier = Modifier.fillMaxWidth().padding(horizontal = 14.dp, vertical = 12.dp),
            verticalAlignment = Alignment.CenterVertically
        ) {
            Icon(Icons.Default.PlayCircle, contentDescription = null, tint = MaterialTheme.colorScheme.primary)
            Column(Modifier.weight(1f).padding(start = 10.dp)) {
                Text(date, style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.Medium)
                Text(
                    String.format(
                        java.util.Locale.forLanguageTag(language),
                        appString(language, "focus_duration_completed"),
                        session.durationMillis / 60_000L
                    ),
                    style = MaterialTheme.typography.bodySmall,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
            }
        }
    }
}

@Composable
private fun LearningGoalProgressCard(
    goal: LearningGoal,
    metrics: LearningProgressMetrics,
    onEdit: () -> Unit,
    onDelete: () -> Unit
) {
    val language = LocalAppLanguage.current
    val current = metrics.valueFor(goal.type).coerceAtLeast(0)
    val isCompleted = goal.completedAtMillis != null
    val displayedCurrent = if (isCompleted) goal.targetValue else current
    val fraction = if (isCompleted) 1f else
        (current.toFloat() / goal.targetValue.coerceAtLeast(1)).coerceIn(0f, 1f)
    var menuExpanded by remember(goal.id) { mutableStateOf(false) }
    var confirmDelete by remember(goal.id) { mutableStateOf(false) }
    Card(
        modifier = Modifier.fillMaxWidth(),
        shape = RoundedCornerShape(18.dp),
        colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surfaceVariant)
    ) {
        Column(modifier = Modifier.padding(18.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
            Row(verticalAlignment = Alignment.CenterVertically) {
                Text(goal.name, modifier = Modifier.weight(1f), style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.SemiBold)
                Text("${(fraction * 100).toInt()}%", style = MaterialTheme.typography.titleLarge, color = MaterialTheme.colorScheme.primary, fontWeight = FontWeight.Bold)
            }
            Text(localizedUiLabel(goal.type.label), style = MaterialTheme.typography.labelMedium, color = MaterialTheme.colorScheme.onSurfaceVariant)
            LinearProgressIndicator(
                progress = { fraction },
                modifier = Modifier.fillMaxWidth().height(8.dp),
                color = MaterialTheme.colorScheme.primary,
                trackColor = MaterialTheme.colorScheme.surface
            )
            Row(verticalAlignment = Alignment.CenterVertically) {
                Text(
                    String.format(
                        java.util.Locale.forLanguageTag(language),
                        appString(language, if (isCompleted) "goal_progress_done" else "goal_progress_remaining"),
                        displayedCurrent,
                        goal.targetValue,
                        localizedUiLabel(goal.type.unit),
                        (goal.targetValue - current).coerceAtLeast(0)
                    ).let { if (isCompleted) "$it · ${appString(language, "done")}" else it },
                    modifier = Modifier.weight(1f),
                    style = MaterialTheme.typography.bodyMedium,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
                Box {
                    IconButton(onClick = { menuExpanded = true }, modifier = Modifier.size(32.dp)) {
                        Icon(
                            Icons.Default.MoreVert,
                            contentDescription = localizedFormat(
                                com.example.studymate.ui.localization.LocalAppLanguage.current,
                                "manage_goal",
                                goal.name
                            )
                        )
                    }
                    DropdownMenu(expanded = menuExpanded, onDismissRequest = { menuExpanded = false }) {
                        DropdownMenuItem(
                            text = { Text(localizedUiLabel("Edit")) },
                            leadingIcon = { Icon(Icons.Default.Edit, contentDescription = null) },
                            onClick = {
                                menuExpanded = false
                                onEdit()
                            }
                        )
                        DropdownMenuItem(
                            text = { Text(localizedUiLabel("Hapus")) },
                            leadingIcon = { Icon(Icons.Default.Delete, contentDescription = null) },
                            onClick = {
                                menuExpanded = false
                                confirmDelete = true
                            }
                        )
                    }
                }
            }
            if (isCompleted) {
                Text(localizedUiLabel("Target ini telah diselesaikan dan penghargaan tersimpan."), style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.primary)
            }
            if (goal.description.isNotBlank()) {
                Text(goal.description, style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
            }
        }
        if (confirmDelete) {
            AlertDialog(
                onDismissRequest = { confirmDelete = false },
                title = { Text(localizedUiLabel("Hapus target?")) },
                text = {
                    Text(
                        String.format(
                            java.util.Locale.forLanguageTag(language),
                            appString(language, "delete_goal_description"),
                            goal.name
                        )
                    )
                },
                confirmButton = {
                    TextButton(onClick = {
                        confirmDelete = false
                        onDelete()
                    }) { Text(localizedUiLabel("Hapus"), color = MaterialTheme.colorScheme.error) }
                },
                dismissButton = { TextButton(onClick = { confirmDelete = false }) { Text(localizedUiLabel("Batal")) } }
            )
        }
    }
}

@Composable
private fun AchievementCard(award: LearningAward) {
    val language = LocalAppLanguage.current
    val date = remember(award.earnedAtMillis, language) {
        java.text.SimpleDateFormat("d MMM yyyy", java.util.Locale.forLanguageTag(language))
            .format(java.util.Date(award.earnedAtMillis))
    }
    Card(
        modifier = Modifier.fillMaxWidth(),
        shape = RoundedCornerShape(16.dp),
        colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surfaceVariant)
    ) {
        Row(
            modifier = Modifier.fillMaxWidth().padding(16.dp),
            verticalAlignment = Alignment.CenterVertically
        ) {
            Icon(Icons.Default.EmojiEvents, contentDescription = null, tint = MaterialTheme.colorScheme.primary, modifier = Modifier.size(30.dp))
            Column(modifier = Modifier.weight(1f).padding(start = 12.dp)) {
                Text(award.goalName, style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.SemiBold)
                Text(
                    String.format(
                        java.util.Locale.forLanguageTag(language),
                        appString(language, "award_earned_date"),
                        localizedUiLabel(award.goalType.label),
                        date
                    ),
                    style = MaterialTheme.typography.bodySmall,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
            }
        }
    }
}

@Composable
private fun ProgressMetric(label: String, value: String, icon: ImageVector, modifier: Modifier = Modifier) {
    Card(
        modifier = modifier,
        shape = RoundedCornerShape(14.dp),
        colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surfaceVariant)
    ) {
        Column(modifier = Modifier.fillMaxWidth().padding(vertical = 14.dp, horizontal = 8.dp), horizontalAlignment = Alignment.CenterHorizontally) {
            Icon(icon, contentDescription = null, tint = MaterialTheme.colorScheme.primary, modifier = Modifier.size(20.dp))
            Text(value, style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.SemiBold, modifier = Modifier.padding(top = 4.dp))
            Text(localizedUiLabel(label), style = MaterialTheme.typography.labelSmall, color = MaterialTheme.colorScheme.onSurfaceVariant, maxLines = 2, overflow = TextOverflow.Ellipsis)
        }
    }
}

@Composable
fun TutoringCentersScreen(navController: NavHostController, viewModel: DashboardViewModel) {
    var query by remember { mutableStateOf("") }
    val tutoringState by viewModel.tutoringCentersState.collectAsState()
    val tutoringCenters = tutoringState.items
    val provinceState by viewModel.tutoringProvincesState.collectAsState()
    val citiesState by viewModel.tutoringCitiesState.collectAsState()
    var selectedFilters by remember {
        mutableStateOf(
            mapOf(
                "province" to "Semua Provinsi",
                "location" to "Semua",
                "education" to "Semua"
            )
        )
    }
    val provinceChoices = when {
        provinceState.loadedFromApi -> provinceState.items
        provinceState.isLoading -> emptyList()
        else -> tutoringCenters
            .mapNotNull { center ->
                center.province?.takeIf(String::isNotBlank)?.let { TutoringProvince("", it) }
            }
            .distinctBy { it.name }
            .sortedBy { it.name }
    }
    val provinceNames = provinceChoices.map { it.name }
    LaunchedEffect(selectedFilters["province"], provinceChoices) {
        val selectedProvince = selectedFilters["province"]
        val province = provinceChoices.firstOrNull { it.name == selectedProvince }
        viewModel.refreshTutoringCities(province?.code.orEmpty())
    }
    val filtered = viewModel.filterTutoringCenters(
        query = query,
        location = selectedFilters.getValue("location"),
        province = selectedFilters.getValue("province"),
        educationLevel = selectedFilters.getValue("education")
    )

    Scaffold(
        topBar = {
            DestinationTopBar("Info Bimbel", navController) {
                FilterPopupButton(
                    groups = listOf(
                        FilterPopupGroup(
                            key = "province",
                            title = "Provinsi",
                            options = listOf("Semua Provinsi") + provinceNames,
                            defaultOption = "Semua Provinsi",
                            resetOnSelection = mapOf("location" to "Semua"),
                            unavailableMessage = when {
                                provinceState.isLoading -> "Memuat daftar provinsi dari backend..."
                                provinceState.errorMessage != null ->
                                    "Gagal memuat daftar provinsi dari backend; pilihan dari data bimbel ditampilkan."
                                provinceNames.isEmpty() -> "Daftar provinsi belum tersedia."
                                else -> null
                            },
                            compactOptions = true,
                            isSelectionEnabled = { !provinceState.isLoading }
                        ),
                        FilterPopupGroup(
                            key = "location",
                            title = "Kota/Kabupaten",
                            options = listOf("Semua"),
                            defaultOption = "Semua",
                            optionsForSelection = { draftFilters ->
                                val provinceName = draftFilters["province"] ?: "Semua Provinsi"
                                val province = provinceChoices.firstOrNull { it.name == provinceName }
                                when {
                                    provinceName == "Semua Provinsi" -> listOf("Semua")
                                    province == null -> listOf("Semua")
                                    province.code.isBlank() -> listOf("Semua") + tutoringCenters
                                        .filter { it.province == province.name }
                                        .mapNotNull { it.city?.takeIf(String::isNotBlank) }
                                        .distinct()
                                    citiesState.provinceCode == province.code && citiesState.loadedFromApi ->
                                        listOf("Semua") + citiesState.items
                                    else -> listOf("Semua")
                                }
                            },
                            unavailableMessageForSelection = { draftFilters ->
                                val provinceName = draftFilters["province"] ?: "Semua Provinsi"
                                val province = provinceChoices.firstOrNull { it.name == provinceName }
                                when {
                                    provinceName == "Semua Provinsi" -> "Pilih provinsi terlebih dahulu."
                                    province == null -> "Provinsi tidak tersedia."
                                    province.code.isBlank() -> "Menggunakan kota/kabupaten dari data bimbel."
                                    citiesState.provinceCode == province.code && citiesState.isLoading ->
                                        "Memuat kota/kabupaten dari backend..."
                                    citiesState.provinceCode == province.code && citiesState.errorMessage != null ->
                                        "Gagal memuat kota/kabupaten dari backend."
                                    citiesState.provinceCode == province.code && citiesState.loadedFromApi &&
                                        citiesState.items.isEmpty() -> "Tidak ada kota/kabupaten untuk provinsi ini."
                                    else -> "Memuat kota/kabupaten dari backend..."
                                }
                            },
                            compactOptions = true,
                            isSelectionEnabled = { draftFilters ->
                                val provinceName = draftFilters["province"] ?: "Semua Provinsi"
                                val province = provinceChoices.firstOrNull { it.name == provinceName }
                                provinceName != "Semua Provinsi" &&
                                    province != null &&
                                    (province.code.isBlank() ||
                                        (citiesState.provinceCode == province.code &&
                                            !citiesState.isLoading &&
                                            citiesState.errorMessage == null))
                            },
                            resetOnSelection = emptyMap()
                        ),
                        FilterPopupGroup(
                            key = "education",
                            title = "Jenjang Pendidikan",
                            options = educationLevels,
                            defaultOption = "Semua"
                        )
                    ),
                    selected = selectedFilters,
                    onApply = { selectedFilters = it },
                    onSelectionChanged = { groupKey, option ->
                        if (groupKey == "province") {
                            val province = provinceChoices.firstOrNull { it.name == option }
                            viewModel.refreshTutoringCities(province?.code.orEmpty())
                        }
                    }
                )
            }
        },
        contentWindowInsets = WindowInsets(0.dp)
    ) { insets ->
        Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(insets)
                .padding(top = 8.dp)
        ) {
            val sourceMessage = when {
                tutoringState.errorMessage != null && tutoringState.loadedFromApi ->
                    "Refresh gagal; menampilkan data terakhir."
                tutoringState.errorMessage != null ->
                    "Server belum tersedia; menampilkan data contoh."
                tutoringState.isLoading && !tutoringState.loadedFromApi ->
                    "Memuat info bimbel dari server..."
                !tutoringState.loadedFromApi ->
                    "Contoh data lokal untuk pratinjau."
                else -> null
            }
            if (sourceMessage != null) {
                Text(
                    localizedUiLabel(sourceMessage),
                    modifier = Modifier.padding(horizontal = 16.dp),
                    style = MaterialTheme.typography.bodySmall,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
            }
            if (tutoringState.errorMessage != null) {
                TextButton(
                    onClick = viewModel::refreshTutoringCenters,
                    modifier = Modifier.padding(horizontal = 12.dp)
                ) {
                    Text(localizedUiLabel("Coba lagi"))
                }
            }
            SearchBar(
                query = query,
                onQueryChange = { query = it },
                placeholder = "Cari bimbel...",
                modifier = Modifier.padding(top = 8.dp),
                compact = true
            )
            Spacer(Modifier.height(12.dp))
            LazyColumn(
                modifier = Modifier.weight(1f).fillMaxWidth(),
                contentPadding = PaddingValues(start = 16.dp, end = 16.dp, bottom = 16.dp),
                verticalArrangement = Arrangement.spacedBy(10.dp)
            ) {
                if (filtered.isEmpty()) {
                    item { EmptyDestination(localizedUiLabel("Bimbel tidak ditemukan"), localizedUiLabel("Coba kata kunci atau kategori lain.")) }
                } else {
                    items(filtered, key = { it.id }) { center ->
                        Card(
                            onClick = { navController.navigate("tutoring_detail/${center.id}") },
                            modifier = Modifier.fillMaxWidth(),
                            shape = RoundedCornerShape(16.dp),
                            colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surfaceVariant),
                            elevation = CardDefaults.elevatedCardElevation(defaultElevation = 2.dp)
                        ) {
                            Row(
                                modifier = Modifier.fillMaxWidth().padding(12.dp),
                                verticalAlignment = Alignment.CenterVertically
                            ) {
                                TutoringCenterImage(
                                    center = center,
                                    modifier = Modifier.size(width = 84.dp, height = 76.dp),
                                    placeholderIconSize = 32.dp
                                )
                                Spacer(Modifier.width(12.dp))
                                Column(
                                    Modifier.weight(1f),
                                    verticalArrangement = Arrangement.spacedBy(4.dp)
                                ) {
                                    Text(
                                        center.name,
                                        style = MaterialTheme.typography.titleSmall,
                                        fontWeight = FontWeight.SemiBold,
                                        maxLines = 2,
                                        overflow = TextOverflow.Ellipsis
                                    )
                                    Text(
                                        center.categoryLabel,
                                        style = MaterialTheme.typography.labelMedium,
                                        color = MaterialTheme.colorScheme.primary,
                                        maxLines = 1,
                                        overflow = TextOverflow.Ellipsis
                                    )
                                    TutoringInfoBadge(
                                        icon = Icons.Default.School,
                                        text = center.educationLevel ?: "Jenjang belum tersedia"
                                    )
                                    Row(verticalAlignment = Alignment.CenterVertically) {
                                        Icon(
                                            Icons.Default.LocationOn,
                                            contentDescription = null,
                                            tint = MaterialTheme.colorScheme.primary,
                                            modifier = Modifier.size(15.dp)
                                        )
                                        Spacer(Modifier.width(3.dp))
                                        Text(
                                            tutoringCenterLocation(center),
                                            style = MaterialTheme.typography.bodySmall,
                                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                                            maxLines = 1,
                                            overflow = TextOverflow.Ellipsis
                                        )
                                    }
                                    if (center.sampleFee != null) {
                                        Text(
                                            center.sampleFee,
                                            style = MaterialTheme.typography.bodySmall,
                                            color = MaterialTheme.colorScheme.onSurface,
                                            maxLines = 1,
                                            overflow = TextOverflow.Ellipsis
                                        )
                                    }
                                }
                                Icon(
                                    Icons.Default.ChevronRight,
                                    contentDescription = localizedFormat(
                                        com.example.studymate.ui.localization.LocalAppLanguage.current,
                                        "detail_item",
                                        center.name
                                    ),
                                    tint = MaterialTheme.colorScheme.onSurfaceVariant
                                )
                            }
                        }
                    }
                }
            }
        }
    }
}

@Composable
fun TutoringCenterDetailScreen(navController: NavHostController, viewModel: DashboardViewModel, centerId: Int) {
    val tutoringState by viewModel.tutoringCentersState.collectAsState()
    val center = tutoringState.items.find { it.id == centerId }
    val context = LocalContext.current
    val uriHandler = LocalUriHandler.current
    val dialNumber = center?.contactNumber?.let(::normalizedContactNumber)
    val whatsappNumber = center?.contactNumber?.let(::whatsAppNumber)
    val website = center?.website?.takeIf(::isValidHttpUrl)
    val mapUrl = center?.googleMapsUrl?.takeIf(::isValidHttpUrl)
    Scaffold(
        topBar = {
            Surface(
                modifier = Modifier.fillMaxWidth(),
                color = MaterialTheme.colorScheme.surface,
                shadowElevation = 2.dp
            ) {
                DestinationTopBar("Detail Bimbel", navController)
            }
        },
        contentWindowInsets = WindowInsets(0.dp)
    ) { insets ->
        if (center == null) {
            Box(Modifier.fillMaxSize().padding(insets), contentAlignment = Alignment.Center) {
                EmptyDestination(localizedUiLabel("Bimbel tidak ditemukan"), localizedUiLabel("Informasi bimbel ini tidak tersedia."))
            }
        } else {
            LazyColumn(
                modifier = Modifier.fillMaxSize().padding(insets),
                contentPadding = PaddingValues(start = 16.dp, top = 8.dp, end = 16.dp, bottom = 0.dp),
                verticalArrangement = Arrangement.spacedBy(8.dp)
            ) {
                item {
                    TutoringCenterImage(
                        center = center,
                        modifier = Modifier.fillMaxWidth().height(190.dp),
                        placeholderIconSize = 60.dp,
                        imageUrlOverride = center.posterUrl,
                        imageContentScale = ContentScale.Crop
                    )
                }
                item {
                    Card(
                        modifier = Modifier.fillMaxWidth(),
                        shape = RoundedCornerShape(18.dp),
                        colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surfaceVariant)
                    ) {
                        Row(
                            modifier = Modifier.fillMaxWidth().padding(14.dp),
                            horizontalArrangement = Arrangement.spacedBy(12.dp),
                            verticalAlignment = Alignment.CenterVertically
                        ) {
                            TutoringCenterImage(
                                center = center,
                                modifier = Modifier.size(72.dp),
                                placeholderIconSize = 36.dp
                            )
                            Column(
                                modifier = Modifier.weight(1f),
                                verticalArrangement = Arrangement.spacedBy(7.dp)
                            ) {
                                Text(
                                    center.name,
                                    style = MaterialTheme.typography.titleLarge,
                                    fontWeight = FontWeight.Bold
                                )
                                Text(
                                    center.categoryLabel,
                                    style = MaterialTheme.typography.bodyMedium,
                                    color = MaterialTheme.colorScheme.onSurfaceVariant
                                )
                                FlowRow(
                                    horizontalArrangement = Arrangement.spacedBy(6.dp),
                                    verticalArrangement = Arrangement.spacedBy(6.dp)
                                ) {
                                    TutoringInfoBadge(
                                        icon = Icons.Default.School,
                                        text = center.educationLevel ?: "Jenjang belum tersedia"
                                    )
                                    TutoringInfoBadge(
                                        icon = Icons.Default.LocationOn,
                                        text = tutoringCenterLocation(center)
                                    )
                                }
                            }
                        }
                    }
                }
                item {
                    Column(verticalArrangement = Arrangement.spacedBy(6.dp)) {
                        TutoringSectionTitle("Alamat")
                        Row(
                            horizontalArrangement = Arrangement.spacedBy(10.dp),
                            verticalAlignment = Alignment.Top
                        ) {
                            Icon(
                                Icons.Default.LocationOn,
                                contentDescription = null,
                                tint = MaterialTheme.colorScheme.primary,
                                modifier = Modifier.padding(top = 2.dp).size(20.dp)
                            )
                            Column(verticalArrangement = Arrangement.spacedBy(3.dp)) {
                                Text(
                                    center.address?.takeIf(String::isNotBlank)
                                        ?: tutoringCenterLocation(center),
                                    style = MaterialTheme.typography.bodyMedium,
                                    color = MaterialTheme.colorScheme.onSurface
                                )
                                if (center.address.isNullOrBlank()) {
                                    Text(
                                        localizedUiLabel("Alamat lengkap belum tersedia pada data contoh."),
                                        style = MaterialTheme.typography.bodySmall,
                                        color = MaterialTheme.colorScheme.onSurfaceVariant
                                    )
                                }
                            }
                        }
                    }
                }
                item {
                    Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                        TutoringSectionTitle("Tentang Kami")
                        Text(
                            center.description,
                            style = MaterialTheme.typography.bodyLarge,
                            color = MaterialTheme.colorScheme.onSurfaceVariant
                        )
                    }
                }
                if (center.sampleFee != null) {
                    item { DetailLine("Biaya", center.sampleFee) }
                }
                item {
                    Column(verticalArrangement = Arrangement.spacedBy(10.dp)) {
                        if (whatsappNumber != null) {
                            Button(
                                onClick = { uriHandler.openUri("https://wa.me/$whatsappNumber") },
                                modifier = Modifier.fillMaxWidth(),
                                shape = RoundedCornerShape(14.dp),
                                colors = ButtonDefaults.buttonColors(
                                    containerColor = androidx.compose.ui.graphics.Color(0xFF25D366),
                                    contentColor = androidx.compose.ui.graphics.Color.White
                                )
                            ) {
                                Icon(Icons.Default.Chat, contentDescription = null)
                                Spacer(Modifier.width(8.dp))
                                Text(localizedUiLabel("Hubungi via WhatsApp"))
                            }
                        }
                        if (dialNumber != null || website != null || mapUrl != null) {
                            Row(
                                modifier = Modifier.fillMaxWidth(),
                                horizontalArrangement = Arrangement.spacedBy(8.dp)
                            ) {
                                if (dialNumber != null) {
                                    OutlinedButton(
                                        onClick = {
                                            context.startActivity(
                                                Intent(Intent.ACTION_DIAL, Uri.fromParts("tel", dialNumber, null))
                                            )
                                        },
                                        modifier = Modifier.weight(1f).heightIn(min = 64.dp),
                                        shape = RoundedCornerShape(14.dp),
                                        contentPadding = PaddingValues(horizontal = 4.dp, vertical = 6.dp)
                                    ) {
                                        Column(
                                            horizontalAlignment = Alignment.CenterHorizontally,
                                            verticalArrangement = Arrangement.spacedBy(4.dp)
                                        ) {
                                            Icon(Icons.Default.Call, contentDescription = null, modifier = Modifier.size(18.dp))
                                            Text(localizedUiLabel("Telepon"), maxLines = 1, style = MaterialTheme.typography.labelSmall)
                                        }
                                    }
                                }
                                if (website != null) {
                                    OutlinedButton(
                                        onClick = { uriHandler.openUri(website) },
                                        modifier = Modifier.weight(1f).heightIn(min = 64.dp),
                                        shape = RoundedCornerShape(14.dp),
                                        contentPadding = PaddingValues(horizontal = 4.dp, vertical = 6.dp)
                                    ) {
                                        Column(
                                            horizontalAlignment = Alignment.CenterHorizontally,
                                            verticalArrangement = Arrangement.spacedBy(4.dp)
                                        ) {
                                            Icon(Icons.Default.Language, contentDescription = null, modifier = Modifier.size(18.dp))
                                            Text(localizedUiLabel("Kunjungi Website"), maxLines = 1, style = MaterialTheme.typography.labelSmall)
                                        }
                                    }
                                }
                                if (mapUrl != null) {
                                    OutlinedButton(
                                        onClick = { uriHandler.openUri(mapUrl) },
                                        modifier = Modifier.weight(1f).heightIn(min = 64.dp),
                                        shape = RoundedCornerShape(14.dp),
                                        contentPadding = PaddingValues(horizontal = 4.dp, vertical = 6.dp)
                                    ) {
                                        Column(
                                            horizontalAlignment = Alignment.CenterHorizontally,
                                            verticalArrangement = Arrangement.spacedBy(4.dp)
                                        ) {
                                            Icon(Icons.Default.LocationOn, contentDescription = null, modifier = Modifier.size(18.dp))
                                            Text(localizedUiLabel("Lihat Lokasi"), maxLines = 1, style = MaterialTheme.typography.labelSmall)
                                        }
                                    }
                                }
                            }
                        }
                        if (dialNumber == null && website == null && mapUrl == null) {
                            Text(
                                localizedUiLabel("Informasi kontak belum tersedia pada data contoh."),
                                style = MaterialTheme.typography.bodySmall,
                                color = MaterialTheme.colorScheme.onSurfaceVariant
                            )
                        }
                        if (!tutoringState.loadedFromApi) {
                            Text(
                                localizedUiLabel("Informasi ini merupakan data contoh, bukan penawaran terverifikasi."),
                                style = MaterialTheme.typography.bodySmall,
                                color = MaterialTheme.colorScheme.onSurfaceVariant
                            )
                        }
                    }
                }
            }
        }
    }
}

@Composable
private fun TutoringCenterImage(
    center: com.example.studymate.viewmodel.TutoringCenter,
    modifier: Modifier,
    placeholderIconSize: androidx.compose.ui.unit.Dp,
    imageUrlOverride: String? = null,
    imageContentScale: ContentScale = ContentScale.Fit
) {
    Box(
        modifier = modifier
            .clip(RoundedCornerShape(14.dp))
            .background(MaterialTheme.colorScheme.surfaceVariant),
        contentAlignment = Alignment.Center
    ) {
        val imageUrl = (imageUrlOverride ?: center.imageUrl)?.takeIf(::isValidHttpUrl)
        var imageLoaded by remember(imageUrl) { mutableStateOf(false) }
        if (imageUrl == null) {
            Icon(
                Icons.Default.LocationCity,
                contentDescription = null,
                tint = MaterialTheme.colorScheme.primary,
                modifier = Modifier.size(placeholderIconSize)
            )
        } else {
            if (!imageLoaded) {
                Icon(
                    Icons.Default.LocationCity,
                    contentDescription = null,
                    tint = MaterialTheme.colorScheme.primary,
                    modifier = Modifier.size(placeholderIconSize)
                )
            }
            AsyncImage(
                model = imageUrl,
                contentDescription = center.name,
                modifier = Modifier.fillMaxSize(),
                contentScale = imageContentScale,
                onSuccess = { imageLoaded = true },
                onError = { imageLoaded = false }
            )
        }
    }
}

@Composable
private fun TutoringInfoBadge(icon: ImageVector, text: String) {
    Surface(
        shape = RoundedCornerShape(50),
        color = MaterialTheme.colorScheme.primary.copy(alpha = 0.12f)
    ) {
        Row(
            modifier = Modifier.padding(horizontal = 8.dp, vertical = 5.dp),
            horizontalArrangement = Arrangement.spacedBy(4.dp),
            verticalAlignment = Alignment.CenterVertically
        ) {
            Icon(
                icon,
                contentDescription = null,
                tint = MaterialTheme.colorScheme.primary,
                modifier = Modifier.size(14.dp)
            )
            Text(
                text,
                style = MaterialTheme.typography.labelSmall,
                color = MaterialTheme.colorScheme.primary,
                maxLines = 1,
                overflow = TextOverflow.Ellipsis
            )
        }
    }
}

@Composable
private fun TutoringSectionTitle(title: String) {
    Row(
        horizontalArrangement = Arrangement.spacedBy(8.dp),
        verticalAlignment = Alignment.CenterVertically
    ) {
        Box(
            Modifier
                .width(4.dp)
                .height(22.dp)
                .clip(RoundedCornerShape(2.dp))
                .background(MaterialTheme.colorScheme.primary)
        )
        Text(
            localizedUiLabel(title),
            style = MaterialTheme.typography.titleMedium,
            fontWeight = FontWeight.SemiBold,
            color = MaterialTheme.colorScheme.onSurface
        )
    }
}

private fun tutoringCenterLocation(center: com.example.studymate.viewmodel.TutoringCenter): String {
    val cityOrLocation = center.city?.takeIf(String::isNotBlank) ?: center.location
    return listOf(cityOrLocation, center.province?.takeIf(String::isNotBlank))
        .filterNotNull()
        .joinToString(", ")
}

private fun normalizedContactNumber(value: String?): String? {
    val normalized = value.orEmpty().filter { it.isDigit() || it == '+' }
    return normalized.takeIf { it.count(Char::isDigit) in 7..15 }
}

private fun whatsAppNumber(value: String?): String? {
    val digits = normalizedContactNumber(value)?.filter(Char::isDigit) ?: return null
    val international = when {
        digits.startsWith("00") -> digits.drop(2)
        digits.startsWith("0") -> "62${digits.drop(1)}"
        else -> digits
    }
    return international.takeIf { it.length in 7..15 }
}

@Composable
fun LearningVideosScreen(navController: NavHostController, viewModel: DashboardViewModel) {
    var query by remember { mutableStateOf("") }
    var selectedEducation by remember { mutableStateOf("Semua") }
    var selectedSubjects by remember { mutableStateOf(emptySet<String>()) }
    val context = LocalContext.current
    val videosState by viewModel.learningVideosState.collectAsState()
    val filtered = remember(query, selectedEducation, selectedSubjects, videosState.items) {
        viewModel.filterLearningVideos(
            query = query,
            educationLevel = selectedEducation,
            subjects = selectedSubjects
        )
    }

    Scaffold(
        topBar = {
            DestinationTopBar("Materi Video", navController) {
                LearningVideoFilterPopupButton(
                    selectedEducation = selectedEducation,
                    selectedSubjects = selectedSubjects,
                    onApply = { education, subjects ->
                        selectedEducation = education
                        selectedSubjects = subjects
                    }
                )
            }
        },
        contentWindowInsets = WindowInsets(0.dp)
    ) { insets ->
        Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(insets)
                .padding(top = 6.dp)
        ) {
            SearchBar(
                query = query,
                onQueryChange = { query = it },
                placeholder = "Cari materi",
                modifier = Modifier.padding(bottom = 8.dp),
                compact = true
            )
            LazyColumn(
                modifier = Modifier.weight(1f).fillMaxWidth(),
                contentPadding = PaddingValues(start = 16.dp, top = 10.dp, end = 16.dp),
                verticalArrangement = Arrangement.spacedBy(10.dp)
            ) {
                if (videosState.isLoading && !videosState.loadedFromApi) {
                    item { LinearProgressIndicator(Modifier.fillMaxWidth()) }
                }
                videosState.errorMessage?.let {
                    item {
                        ContentRefreshNotice(
                            message = contentRefreshMessage(videosState.items.isNotEmpty(), videosState.loadedFromApi),
                            onRetry = viewModel::refreshLearningVideos
                        )
                    }
                }
                if (filtered.isEmpty()) {
                    item {
                        val emptyMessage = when {
                            videosState.isLoading && videosState.items.isEmpty() -> "Materi video sedang dimuat."
                            videosState.errorMessage != null && videosState.items.isEmpty() -> "Materi video belum dapat dimuat."
                            videosState.loadedFromApi && videosState.items.isEmpty() -> "Belum ada materi video."
                            else -> "Materi tidak ditemukan"
                        }
                        EmptyDestination(
                            localizedUiLabel(emptyMessage),
                            localizedUiLabel("Coba kata kunci atau mata pelajaran lain.")
                        )
                    }
                } else {
                    items(filtered, key = { it.id }) { video ->
                        Card(
                            onClick = { navController.navigate("video_detail/${video.id}") },
                            modifier = Modifier.fillMaxWidth(),
                            shape = RoundedCornerShape(12.dp),
                            colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface)
                        ) {
                            Row(modifier = Modifier.padding(10.dp), verticalAlignment = Alignment.CenterVertically) {
                                Box(
                                    modifier = Modifier
                                        .width(124.dp)
                                        .aspectRatio(16f / 9f)
                                        .clip(RoundedCornerShape(10.dp))
                                        .background(MaterialTheme.colorScheme.surfaceVariant)
                                        .clickable { navController.navigate("video_player/${video.id}") },
                                    contentAlignment = Alignment.Center
                                ) {
                                    ThumbnailImage(
                                        primaryUrl = video.thumbnailUrl,
                                        fallbackUrl = remember(video.videoUrl) { youtubeThumbnailUrl(video.videoUrl) },
                                        contentDescription = "Thumbnail ${video.title}",
                                        modifier = Modifier.fillMaxSize(),
                                        contentScale = ContentScale.Crop
                                    ) {
                                        Icon(Icons.Default.PlayCircle, contentDescription = null, tint = MaterialTheme.colorScheme.primary, modifier = Modifier.size(42.dp))
                                    }
                                    video.duration?.let { duration ->
                                        Surface(
                                            modifier = Modifier.align(Alignment.BottomEnd).padding(4.dp),
                                            shape = RoundedCornerShape(4.dp),
                                            color = MaterialTheme.colorScheme.inverseSurface,
                                            contentColor = MaterialTheme.colorScheme.inverseOnSurface
                                        ) {
                                            Text(duration, modifier = Modifier.padding(horizontal = 4.dp, vertical = 2.dp), style = MaterialTheme.typography.labelSmall)
                                        }
                                    }
                                }
                                Spacer(Modifier.width(10.dp))
                                Column(Modifier.weight(1f)) {
                                    Text(
                                        video.title,
                                        modifier = Modifier.clickable(
                                            enabled = isValidYouTubeUrl(video.videoUrl)
                                        ) { openVideoOnYouTube(context, video.videoUrl) },
                                        style = MaterialTheme.typography.titleSmall,
                                        fontWeight = FontWeight.SemiBold,
                                        color = MaterialTheme.colorScheme.primary,
                                        textDecoration = if (isValidYouTubeUrl(video.videoUrl)) {
                                            TextDecoration.Underline
                                        } else {
                                            TextDecoration.None
                                        },
                                        maxLines = 2,
                                        overflow = TextOverflow.Ellipsis
                                    )
                                    val metadata = listOfNotNull(video.subject?.takeIf(String::isNotBlank), video.educationLevel)
                                        .joinToString(" · ")
                                    Text(metadata, style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant, maxLines = 1, overflow = TextOverflow.Ellipsis)
                                    video.duration?.let {
                                        Text(it, style = MaterialTheme.typography.labelSmall, color = MaterialTheme.colorScheme.primary, maxLines = 1)
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }
    }
}

private val educationLevels = listOf("Semua", "SD", "SMP", "SMA", "SMK", "Kuliah")

private val nationalSchoolSubjects = listOf(
    "Bahasa Indonesia",
    "Bahasa Inggris",
    "Bahasa Daerah / Muatan Lokal",
    "Biologi",
    "Ekonomi",
    "Fisika",
    "Geografi",
    "Ilmu Pengetahuan Alam (IPA)",
    "Ilmu Pengetahuan Alam dan Sosial (IPAS)",
    "Ilmu Pengetahuan Sosial (IPS)",
    "Informatika / TIK",
    "Kimia",
    "Matematika",
    "Pendidikan Agama dan Budi Pekerti",
    "Pendidikan Pancasila dan Kewarganegaraan (PPKn) / Pancasila",
    "Seni Budaya / Seni Rupa / Seni Musik / Seni Teater",
    "Sejarah",
    "PJOK"
)

private data class LearningVideoFilterSelection(
    val education: String = "Semua",
    val subjects: Set<String> = emptySet()
)

@Composable
private fun LearningVideoFilterPopupButton(
    selectedEducation: String,
    selectedSubjects: Set<String>,
    onApply: (String, Set<String>) -> Unit
) {
    var expanded by remember { mutableStateOf(false) }
    var draft by remember { mutableStateOf(LearningVideoFilterSelection()) }
    var subjectInput by remember { mutableStateOf("") }
    val activeCount = (if (selectedEducation != "Semua") 1 else 0) +
        (if (selectedSubjects.isNotEmpty()) 1 else 0)
    val manualSubjectEntry = draft.education == "SMK" || draft.education == "Kuliah"
    val subjectLabel = if (draft.education == "Kuliah") "Mata Kuliah" else "Mata Pelajaran"

    val addSubject = {
        val subject = subjectInput.trim()
        if (subject.isNotEmpty()) {
            draft = draft.copy(subjects = draft.subjects + subject)
            subjectInput = ""
        }
    }

    Box {
        IconButton(
            onClick = {
                if (expanded) {
                    expanded = false
                } else {
                    draft = LearningVideoFilterSelection(selectedEducation, selectedSubjects)
                    subjectInput = ""
                    expanded = true
                }
            },
            modifier = Modifier.size(48.dp)
        ) {
            Box {
                Icon(
                    Icons.Default.FilterList,
                    contentDescription = localizedUiLabel("Filter"),
                    tint = if (activeCount > 0) MaterialTheme.colorScheme.primary else MaterialTheme.colorScheme.onSurfaceVariant
                )
                if (activeCount > 0) {
                    Box(
                        Modifier
                            .align(Alignment.TopEnd)
                            .size(8.dp)
                            .clip(CircleShape)
                            .background(MaterialTheme.colorScheme.primary)
                    )
                }
            }
        }
        DropdownMenu(
            expanded = expanded,
            onDismissRequest = {
                expanded = false
                draft = LearningVideoFilterSelection(selectedEducation, selectedSubjects)
                subjectInput = ""
            },
            modifier = Modifier.widthIn(min = 280.dp, max = 360.dp).heightIn(max = 560.dp)
        ) {
            Column(Modifier.padding(horizontal = 16.dp, vertical = 12.dp)) {
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    verticalAlignment = Alignment.CenterVertically
                ) {
                    Text(
                        localizedUiLabel("Filter"),
                        modifier = Modifier.weight(1f),
                        style = MaterialTheme.typography.titleMedium,
                        fontWeight = FontWeight.SemiBold
                    )
                    IconButton(
                        onClick = {
                            expanded = false
                            draft = LearningVideoFilterSelection(selectedEducation, selectedSubjects)
                            subjectInput = ""
                        },
                        modifier = Modifier.size(40.dp)
                    ) {
                        Icon(
                            Icons.Default.Close,
                            contentDescription = localizedUiLabel("Tutup"),
                            modifier = Modifier.size(20.dp)
                        )
                    }
                }
                Column(
                    modifier = Modifier.fillMaxWidth().padding(top = 12.dp),
                    verticalArrangement = Arrangement.spacedBy(6.dp)
                ) {
                    Text(
                        localizedUiLabel("Jenjang Pendidikan"),
                        style = MaterialTheme.typography.labelLarge,
                        color = MaterialTheme.colorScheme.onSurface
                    )
                    FlowRow(
                        horizontalArrangement = Arrangement.spacedBy(6.dp),
                        verticalArrangement = Arrangement.spacedBy(4.dp)
                    ) {
                        educationLevels.forEach { level ->
                            FilterChip(
                                selected = draft.education == level,
                                onClick = {
                                    if (draft.education != level) {
                                        val resetSubjects = draft.education == "SMK" ||
                                            draft.education == "Kuliah" ||
                                            level == "SMK" ||
                                            level == "Kuliah"
                                        draft = draft.copy(
                                            education = level,
                                            subjects = if (resetSubjects) emptySet() else draft.subjects
                                        )
                                        subjectInput = ""
                                    }
                                },
                                label = { Text(localizedUiLabel(level)) }
                            )
                        }
                    }
                }

                Column(
                    modifier = Modifier.fillMaxWidth().padding(top = 12.dp),
                    verticalArrangement = Arrangement.spacedBy(6.dp)
                ) {
                    Text(
                        localizedUiLabel(subjectLabel),
                        style = MaterialTheme.typography.labelLarge,
                        color = MaterialTheme.colorScheme.onSurface
                    )
                    if (manualSubjectEntry) {
                        OutlinedTextField(
                            value = subjectInput,
                            onValueChange = { subjectInput = it },
                            modifier = Modifier.fillMaxWidth(),
                            label = { Text(localizedUiLabel(subjectLabel)) },
                            placeholder = {
                                Text(
                                    localizedUiLabel(
                                        if (draft.education == "Kuliah") {
                                            "Ketik nama mata kuliah"
                                        } else {
                                            "Ketik nama mata pelajaran"
                                        }
                                    )
                                )
                            },
                            trailingIcon = {
                                IconButton(onClick = addSubject, enabled = subjectInput.isNotBlank()) {
                                    Icon(
                                        Icons.Default.Add,
                                        contentDescription = localizedUiLabel("Tambah")
                                    )
                                }
                            },
                            singleLine = true,
                            keyboardOptions = KeyboardOptions(imeAction = ImeAction.Done),
                            keyboardActions = KeyboardActions(onDone = { addSubject() })
                        )
                        if (draft.subjects.isNotEmpty()) {
                            FlowRow(
                                horizontalArrangement = Arrangement.spacedBy(6.dp),
                                verticalArrangement = Arrangement.spacedBy(4.dp)
                            ) {
                                draft.subjects.forEach { subject ->
                                    FilterChip(
                                        selected = true,
                                        onClick = { draft = draft.copy(subjects = draft.subjects - subject) },
                                        label = { Text(subject) }
                                    )
                                }
                            }
                        }
                    } else {
                        FlowRow(
                            horizontalArrangement = Arrangement.spacedBy(6.dp),
                            verticalArrangement = Arrangement.spacedBy(4.dp)
                        ) {
                            FilterChip(
                                selected = draft.subjects.isEmpty(),
                                onClick = { draft = draft.copy(subjects = emptySet()) },
                                label = { Text(localizedUiLabel("Semua")) }
                            )
                            nationalSchoolSubjects.forEach { subject ->
                                FilterChip(
                                    selected = subject in draft.subjects,
                                    onClick = {
                                        draft = draft.copy(
                                            subjects = if (subject in draft.subjects) {
                                                draft.subjects - subject
                                            } else {
                                                draft.subjects + subject
                                            }
                                        )
                                    },
                                    label = { Text(subject) }
                                )
                            }
                        }
                    }
                }
                Row(
                    modifier = Modifier.fillMaxWidth().padding(top = 14.dp),
                    horizontalArrangement = Arrangement.End,
                    verticalAlignment = Alignment.CenterVertically
                ) {
                    TextButton(
                        onClick = {
                            draft = LearningVideoFilterSelection()
                            subjectInput = ""
                        }
                    ) { Text(localizedUiLabel("Reset")) }
                    TextButton(
                        onClick = {
                            val pendingSubject = subjectInput.trim()
                            val subjects = if (manualSubjectEntry && pendingSubject.isNotEmpty()) {
                                draft.subjects + pendingSubject
                            } else {
                                draft.subjects
                            }
                            onApply(draft.education, subjects)
                            subjectInput = ""
                            expanded = false
                        }
                    ) { Text(localizedUiLabel("Terapkan")) }
                }
            }
        }
    }
}

private data class FilterPopupGroup(
    val key: String,
    val title: String,
    val options: List<String>,
    val defaultOption: String,
    val enabledOptions: Set<String>? = null,
    val unavailableMessage: String? = null,
    val optionsForSelection: ((Map<String, String>) -> List<String>)? = null,
    val unavailableMessageForSelection: ((Map<String, String>) -> String?)? = null,
    val compactOptions: Boolean = false,
    val isSelectionEnabled: ((Map<String, String>) -> Boolean)? = null,
    val resetOnSelection: Map<String, String> = emptyMap()
)

@Composable
private fun FilterPopupButton(
    groups: List<FilterPopupGroup>,
    selected: Map<String, String>,
    onApply: (Map<String, String>) -> Unit,
    onSelectionChanged: (groupKey: String, option: String) -> Unit = { _, _ -> }
) {
    var expanded by remember { mutableStateOf(false) }
    var draft by remember { mutableStateOf(selected) }
    var expandedOptionGroup by remember { mutableStateOf<String?>(null) }
    val activeCount = groups.count { selected[it.key] != it.defaultOption }

    Box {
        IconButton(
            onClick = {
                if (expanded) {
                    expanded = false
                } else {
                    draft = selected
                    expanded = true
                }
            },
            modifier = Modifier.size(48.dp)
        ) {
            Box {
                Icon(
                    Icons.Default.FilterList,
                    contentDescription = localizedUiLabel("Filter"),
                    tint = if (activeCount > 0) MaterialTheme.colorScheme.primary else MaterialTheme.colorScheme.onSurfaceVariant
                )
                if (activeCount > 0) {
                    Box(
                        Modifier
                            .align(Alignment.TopEnd)
                            .size(8.dp)
                            .clip(CircleShape)
                            .background(MaterialTheme.colorScheme.primary)
                    )
                }
            }
        }
        DropdownMenu(
            expanded = expanded,
            onDismissRequest = {
                expanded = false
                draft = selected
            },
            modifier = Modifier.widthIn(min = 280.dp, max = 360.dp).heightIn(max = 560.dp)
        ) {
            Column(
                Modifier
                    .padding(horizontal = 16.dp, vertical = 12.dp)
            ) {
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    verticalAlignment = Alignment.CenterVertically
                ) {
                    Text(
                        localizedUiLabel("Filter"),
                        modifier = Modifier.weight(1f),
                        style = MaterialTheme.typography.titleMedium,
                        fontWeight = FontWeight.SemiBold
                    )
                    IconButton(
                        onClick = {
                            expanded = false
                            draft = selected
                        },
                        modifier = Modifier.size(40.dp)
                    ) {
                        Icon(
                            Icons.Default.Close,
                            contentDescription = localizedUiLabel("Tutup"),
                            modifier = Modifier.size(20.dp)
                        )
                    }
                }
                groups.forEach { group ->
                    key(group.key) {
                        Column(
                            modifier = Modifier.fillMaxWidth().padding(top = 12.dp),
                            verticalArrangement = Arrangement.spacedBy(6.dp)
                        ) {
                            Text(group.title, style = MaterialTheme.typography.labelLarge, color = MaterialTheme.colorScheme.onSurface)
                            val options = group.optionsForSelection?.invoke(draft) ?: group.options
                            if (group.compactOptions) {
                                val selectedOption = draft[group.key] ?: group.defaultOption
                                val isEnabled = group.isSelectionEnabled?.invoke(draft) ?: true
                                Box(Modifier.fillMaxWidth()) {
                                    OutlinedButton(
                                        onClick = { expandedOptionGroup = group.key },
                                        modifier = Modifier.fillMaxWidth(),
                                        enabled = isEnabled,
                                        contentPadding = PaddingValues(horizontal = 12.dp, vertical = 8.dp)
                                    ) {
                                        Row(
                                            modifier = Modifier.fillMaxWidth(),
                                            verticalAlignment = Alignment.CenterVertically
                                        ) {
                                            Text(
                                                if (group.key == "location" &&
                                                    (draft["province"] == null || draft["province"] == "Semua Provinsi")
                                                ) "Pilih provinsi terlebih dahulu" else selectedOption,
                                                modifier = Modifier.weight(1f),
                                                textAlign = TextAlign.Start,
                                                maxLines = 1,
                                                overflow = TextOverflow.Ellipsis
                                            )
                                            Icon(Icons.Default.ArrowDropDown, contentDescription = null)
                                        }
                                    }
                                    DropdownMenu(
                                        expanded = expandedOptionGroup == group.key,
                                        onDismissRequest = { expandedOptionGroup = null }
                                    ) {
                                        options.forEach { option ->
                                            val enabled = group.enabledOptions?.contains(option) ?: true
                                            DropdownMenuItem(
                                                text = { Text(option) },
                                                enabled = enabled,
                                                onClick = {
                                                    draft = (draft + (group.key to option)) + group.resetOnSelection
                                                    onSelectionChanged(group.key, option)
                                                    expandedOptionGroup = null
                                                }
                                            )
                                        }
                                    }
                                }
                            } else {
                                FlowRow(
                                    horizontalArrangement = Arrangement.spacedBy(6.dp),
                                    verticalArrangement = Arrangement.spacedBy(4.dp)
                                ) {
                                    options.forEach { option ->
                                        val enabled = group.enabledOptions?.contains(option) ?: true
                                        FilterChip(
                                            selected = draft[group.key] == option,
                                            onClick = {
                                                if (enabled) {
                                                    draft = (draft + (group.key to option)) + group.resetOnSelection
                                                    onSelectionChanged(group.key, option)
                                                }
                                            },
                                            enabled = enabled,
                                            label = { Text(option) }
                                        )
                                    }
                                }
                            }
                            val unavailableMessage = group.unavailableMessageForSelection?.invoke(draft)
                                ?: group.unavailableMessage
                            unavailableMessage?.let {
                                Text(
                                    localizedUiLabel(it),
                                    style = MaterialTheme.typography.bodySmall,
                                    color = MaterialTheme.colorScheme.onSurfaceVariant
                                )
                            }
                        }
                    }
                }
                Row(
                    modifier = Modifier.fillMaxWidth().padding(top = 14.dp),
                    horizontalArrangement = Arrangement.End,
                    verticalAlignment = Alignment.CenterVertically
                ) {
                    TextButton(
                        onClick = {
                            draft = groups.associate { it.key to it.defaultOption }
                        }
                    ) { Text(localizedUiLabel("Reset")) }
                    TextButton(
                        onClick = {
                            onApply(draft)
                            expanded = false
                        }
                    ) { Text(localizedUiLabel("Terapkan")) }
                }
            }
        }
    }
}

private fun youtubeThumbnailUrl(videoUrl: String?): String? {
    return youtubeVideoId(videoUrl)?.let { "https://img.youtube.com/vi/$it/hqdefault.jpg" }
}

@Composable
fun LearningVideoDetailScreen(navController: NavHostController, viewModel: DashboardViewModel, videoId: Int) {
    val videosState by viewModel.learningVideosState.collectAsState()
    val video = videosState.items.find { it.id == videoId }
    val context = LocalContext.current
    var playInline by remember(videoId) { mutableStateOf(false) }
    var playerStatus by remember(videoId) { mutableStateOf(YouTubePlayerStatus.Loading) }
    LaunchedEffect(playInline, playerStatus, video?.id) {
        if (playInline && playerStatus == YouTubePlayerStatus.Loading) {
            kotlinx.coroutines.delay(20_000)
            if (playerStatus == YouTubePlayerStatus.Loading) {
                playerStatus = YouTubePlayerStatus.Error
            }
        }
    }
    Scaffold(topBar = {
        Surface(color = MaterialTheme.colorScheme.surface) {
            DestinationTopBar("Detail Materi", navController)
        }
    }) { insets ->
        if (video == null) {
            Column(
                modifier = Modifier.fillMaxSize().padding(insets),
                verticalArrangement = Arrangement.Center,
                horizontalAlignment = Alignment.CenterHorizontally
            ) {
                val message = if (videosState.isLoading) "Materi video sedang dimuat." else "Materi tidak ditemukan."
                EmptyDestination(localizedUiLabel(message), localizedUiLabel("Konten belum tersedia."))
                if (videosState.errorMessage != null) {
                    TextButton(onClick = viewModel::refreshLearningVideos) { Text(localizedUiLabel("Coba lagi")) }
                }
            }
        } else {
            val validUrl = video.videoUrl?.takeIf(::isValidYouTubeUrl)
            LazyColumn(
                modifier = Modifier.fillMaxSize(),
                contentPadding = PaddingValues(start = 20.dp, top = insets.calculateTopPadding() + 12.dp, end = 20.dp, bottom = 28.dp),
                verticalArrangement = Arrangement.spacedBy(14.dp)
            ) {
                item {
                    val youtubeId = youtubeVideoId(video.videoUrl)
                    if (playInline && youtubeId != null) {
                        Box(
                            modifier = Modifier
                                .fillMaxWidth()
                                .aspectRatio(16f / 9f)
                                .clip(RoundedCornerShape(18.dp))
                                .background(MaterialTheme.colorScheme.surfaceVariant),
                            contentAlignment = Alignment.Center
                        ) {
                            EmbeddedYouTubePlayer(
                                videoId = youtubeId,
                                onStatusChange = { playerStatus = it }
                            )
                            if (playerStatus == YouTubePlayerStatus.Loading) {
                                Surface(
                                    modifier = Modifier.fillMaxSize(),
                                    color = MaterialTheme.colorScheme.surface.copy(alpha = 0.88f)
                                ) {
                                    Column(
                                        verticalArrangement = Arrangement.Center,
                                        horizontalAlignment = Alignment.CenterHorizontally
                                    ) {
                                        CircularProgressIndicator()
                                        Text(
                                            localizedUiLabel("Memuat pemutar video..."),
                                            modifier = Modifier.padding(top = 12.dp)
                                        )
                                    }
                                }
                            } else if (playerStatus == YouTubePlayerStatus.Error) {
                                Surface(
                                    modifier = Modifier.fillMaxSize(),
                                    color = MaterialTheme.colorScheme.surface.copy(alpha = 0.96f)
                                ) {
                                    Column(
                                        modifier = Modifier.padding(16.dp),
                                        verticalArrangement = Arrangement.Center,
                                        horizontalAlignment = Alignment.CenterHorizontally
                                    ) {
                                        Text(
                                            localizedUiLabel("Video tidak dapat diputar di aplikasi. Video mungkin dibatasi, tidak tersedia, atau koneksi bermasalah."),
                                            textAlign = TextAlign.Center
                                        )
                                        if (validUrl != null) {
                                            TextButton(onClick = { openVideoOnYouTube(context, validUrl) }) {
                                                Text(localizedUiLabel("Buka Video"))
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    } else {
                        Box(
                            modifier = Modifier
                                .fillMaxWidth()
                                .height(180.dp)
                                .clip(RoundedCornerShape(18.dp))
                                .background(MaterialTheme.colorScheme.surfaceVariant)
                                .clickable(enabled = youtubeId != null) {
                                    playerStatus = YouTubePlayerStatus.Loading
                                    playInline = true
                                },
                            contentAlignment = Alignment.Center
                        ) {
                            ThumbnailImage(
                                primaryUrl = video.thumbnailUrl,
                                fallbackUrl = remember(video.videoUrl) { youtubeThumbnailUrl(video.videoUrl) },
                                contentDescription = "Thumbnail ${video.title}",
                                modifier = Modifier.fillMaxSize(),
                                contentScale = ContentScale.Crop
                            ) {}
                            Icon(Icons.Default.PlayCircle, contentDescription = null, tint = MaterialTheme.colorScheme.primary, modifier = Modifier.size(68.dp))
                        }
                    }
                }
                item {
                    Text(
                        video.title,
                        modifier = Modifier.clickable(enabled = validUrl != null) {
                            openVideoOnYouTube(context, validUrl)
                        },
                        style = MaterialTheme.typography.headlineSmall,
                        fontWeight = FontWeight.Bold,
                        color = if (validUrl != null) MaterialTheme.colorScheme.primary else MaterialTheme.colorScheme.onSurface,
                        textDecoration = if (validUrl != null) TextDecoration.Underline else TextDecoration.None
                    )
                }
                video.subject?.takeIf(String::isNotBlank)?.let { subject ->
                    item { DetailLine("Mata pelajaran", subject) }
                }
                item { DetailLine("Tingkat", video.educationLevel) }
                video.sourceName?.takeIf(String::isNotBlank)?.let { source ->
                    item { DetailLine("Sumber", source) }
                }
                video.duration?.takeIf(String::isNotBlank)?.let { duration ->
                    item { DetailLine("Durasi", duration) }
                }
                video.description?.takeIf(String::isNotBlank)?.let { description ->
                    item { Text(description, style = MaterialTheme.typography.bodyLarge, color = MaterialTheme.colorScheme.onSurfaceVariant) }
                }
                item {
                    Button(
                        onClick = {
                            playerStatus = YouTubePlayerStatus.Loading
                            playInline = true
                        },
                        modifier = Modifier.fillMaxWidth(),
                        enabled = isValidYouTubeUrl(video.videoUrl)
                    ) {
                        Icon(Icons.Default.PlayArrow, contentDescription = null)
                        Spacer(Modifier.width(8.dp))
                        Text(localizedUiLabel("Putar dalam aplikasi"))
                    }
                }
                item {
                    if (validUrl != null) {
                        Button(
                            onClick = { openVideoOnYouTube(context, validUrl) },
                            modifier = Modifier.fillMaxWidth()
                        ) { Text(localizedUiLabel("Buka Video")) }
                    } else {
                        Text(localizedUiLabel("URL video belum tersedia untuk materi contoh ini."), style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                    }
                }
            }
        }
    }
}

@Composable
fun LearningVideoPlayerScreen(
    navController: NavHostController,
    viewModel: DashboardViewModel,
    videoId: Int
) {
    val videosState by viewModel.learningVideosState.collectAsState()
    val video = videosState.items.find { it.id == videoId }
    val context = LocalContext.current
    var playerStatus by remember(videoId) { mutableStateOf(YouTubePlayerStatus.Loading) }
    val youtubeId = youtubeVideoId(video?.videoUrl)
    val validUrl = video?.videoUrl?.takeIf(::isValidYouTubeUrl)

    LaunchedEffect(playerStatus, youtubeId) {
        if (playerStatus == YouTubePlayerStatus.Loading && youtubeId != null) {
            kotlinx.coroutines.delay(20_000)
            if (playerStatus == YouTubePlayerStatus.Loading) {
                playerStatus = YouTubePlayerStatus.Error
            }
        }
    }

    Scaffold(topBar = {
        Surface(color = MaterialTheme.colorScheme.surface) {
            DestinationTopBar("Pemutar Video", navController)
        }
    }) { insets ->
        if (video == null) {
            Column(
                modifier = Modifier.fillMaxSize().padding(insets),
                verticalArrangement = Arrangement.Center,
                horizontalAlignment = Alignment.CenterHorizontally
            ) {
                val message = if (videosState.isLoading) "Materi video sedang dimuat." else "Materi tidak ditemukan."
                EmptyDestination(localizedUiLabel(message), localizedUiLabel("Konten belum tersedia."))
                if (videosState.errorMessage != null) {
                    TextButton(onClick = viewModel::refreshLearningVideos) { Text(localizedUiLabel("Coba lagi")) }
                }
            }
        } else {
            Column(
                modifier = Modifier
                    .fillMaxSize()
                    .padding(insets)
                    .padding(16.dp),
                verticalArrangement = Arrangement.spacedBy(14.dp)
            ) {
                Text(
                    video.title,
                    modifier = Modifier.clickable(enabled = validUrl != null) {
                        openVideoOnYouTube(context, validUrl)
                    },
                    style = MaterialTheme.typography.titleLarge,
                    fontWeight = FontWeight.Bold,
                    color = if (validUrl != null) MaterialTheme.colorScheme.primary else MaterialTheme.colorScheme.onSurface,
                    textDecoration = if (validUrl != null) TextDecoration.Underline else TextDecoration.None
                )
                Box(
                    modifier = Modifier
                        .fillMaxWidth()
                        .aspectRatio(16f / 9f)
                        .clip(RoundedCornerShape(12.dp))
                        .background(MaterialTheme.colorScheme.surfaceVariant),
                    contentAlignment = Alignment.Center
                ) {
                    if (youtubeId != null) {
                        EmbeddedYouTubePlayer(
                            videoId = youtubeId,
                            onStatusChange = { playerStatus = it }
                        )
                    } else {
                        Text(
                            localizedUiLabel("URL YouTube tidak valid sehingga video tidak dapat diputar."),
                            modifier = Modifier.padding(16.dp),
                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                            textAlign = TextAlign.Center
                        )
                    }

                    if (playerStatus == YouTubePlayerStatus.Loading && youtubeId != null) {
                        Surface(
                            modifier = Modifier.fillMaxSize(),
                            color = MaterialTheme.colorScheme.surface.copy(alpha = 0.88f)
                        ) {
                            Column(
                                verticalArrangement = Arrangement.Center,
                                horizontalAlignment = Alignment.CenterHorizontally
                            ) {
                                CircularProgressIndicator()
                                Text(
                                    localizedUiLabel("Memuat pemutar video..."),
                                    modifier = Modifier.padding(top = 12.dp),
                                    style = MaterialTheme.typography.bodyMedium
                                )
                            }
                        }
                    } else if (playerStatus == YouTubePlayerStatus.Error && youtubeId != null) {
                        Surface(
                            modifier = Modifier.fillMaxSize(),
                            color = MaterialTheme.colorScheme.surface.copy(alpha = 0.96f)
                        ) {
                            Column(
                                modifier = Modifier.padding(16.dp),
                                verticalArrangement = Arrangement.Center,
                                horizontalAlignment = Alignment.CenterHorizontally
                            ) {
                                Text(
                                    localizedUiLabel("Video tidak dapat diputar di aplikasi. Video mungkin dibatasi, tidak tersedia, atau koneksi bermasalah."),
                                    textAlign = TextAlign.Center,
                                    style = MaterialTheme.typography.bodyMedium
                                )
                                if (validUrl != null) {
                                    TextButton(onClick = { openVideoOnYouTube(context, validUrl) }) {
                                        Text(localizedUiLabel("Buka Video"))
                                    }
                                }
                            }
                        }
                    }
                }
                video.subject?.takeIf(String::isNotBlank)?.let {
                    DetailLine("Mata pelajaran", it)
                }
                DetailLine("Tingkat", video.educationLevel)
                if (validUrl != null) {
                    Button(
                        onClick = { openVideoOnYouTube(context, validUrl) },
                        modifier = Modifier.fillMaxWidth()
                    ) { Text(localizedUiLabel("Buka Video")) }
                }
            }
        }
    }
}

private enum class YouTubePlayerStatus { Loading, Ready, Error }

@Composable
private fun EmbeddedYouTubePlayer(
    videoId: String,
    onStatusChange: (YouTubePlayerStatus) -> Unit
) {
    val lifecycleOwner = LocalLifecycleOwner.current
    var playerWebView by remember(videoId) { mutableStateOf<WebView?>(null) }

    DisposableEffect(lifecycleOwner, playerWebView) {
        val observer = LifecycleEventObserver { _, event ->
            when (event) {
                Lifecycle.Event.ON_PAUSE -> playerWebView?.onPause()
                Lifecycle.Event.ON_RESUME -> playerWebView?.onResume()
                else -> Unit
            }
        }
        lifecycleOwner.lifecycle.addObserver(observer)
        onDispose {
            lifecycleOwner.lifecycle.removeObserver(observer)
            playerWebView?.onPause()
        }
    }

    AndroidView(
        modifier = Modifier.fillMaxSize(),
        factory = { viewContext ->
            WebView(viewContext).apply {
                val webViewInstance = this
                playerWebView = webViewInstance
                settings.javaScriptEnabled = true
                settings.domStorageEnabled = true
                settings.allowFileAccess = false
                settings.allowContentAccess = false
                settings.mixedContentMode = android.webkit.WebSettings.MIXED_CONTENT_NEVER_ALLOW
                settings.mediaPlaybackRequiresUserGesture = true
                settings.setSupportMultipleWindows(false)
                android.webkit.CookieManager.getInstance()
                    .setAcceptThirdPartyCookies(this, true)
                webChromeClient = object : WebChromeClient() {
                    override fun onConsoleMessage(message: ConsoleMessage): Boolean =
                        when {
                            message.message() == "STUDYMATE_PLAYER_READY" -> {
                                webViewInstance.post { onStatusChange(YouTubePlayerStatus.Ready) }
                                true
                            }
                            message.message().startsWith("STUDYMATE_PLAYER_ERROR:") -> {
                                webViewInstance.post { onStatusChange(YouTubePlayerStatus.Error) }
                                true
                            }
                            else -> false
                        }
                }
                webViewClient = object : WebViewClient() {
                    override fun shouldOverrideUrlLoading(
                        view: WebView,
                        request: WebResourceRequest
                    ): Boolean = request.isForMainFrame

                    override fun onReceivedError(
                        view: WebView,
                        request: WebResourceRequest,
                        error: android.webkit.WebResourceError
                    ) {
                        if (request.isForMainFrame) {
                            webViewInstance.post { onStatusChange(YouTubePlayerStatus.Error) }
                        }
                    }
                }
                loadDataWithBaseURL(
                    "https://www.youtube.com",
                    youtubePlayerHtml(videoId),
                    "text/html",
                    "UTF-8",
                    null
                )
            }
        },
        onRelease = { webView ->
            webView.stopLoading()
            webView.loadUrl("about:blank")
            webView.destroy()
            playerWebView = null
        }
    )
}

private fun youtubePlayerHtml(videoId: String): String = """
    <!doctype html>
    <html>
    <head>
      <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
      <style>html,body,#player{margin:0;width:100%;height:100%;background:#000;overflow:hidden}</style>
    </head>
    <body>
      <div id="player"></div>
      <script>
        var player;
        function onYouTubeIframeAPIReady() {
          player = new YT.Player('player', {
            width: '100%',
            height: '100%',
            videoId: '$videoId',
            playerVars: {playsinline: 1, rel: 0, origin: 'https://www.youtube.com'},
            events: {
              onReady: function() { console.log('STUDYMATE_PLAYER_READY'); },
              onError: function(event) { console.log('STUDYMATE_PLAYER_ERROR:' + event.data); }
            }
          });
        }
      </script>
      <script src="https://www.youtube.com/iframe_api"></script>
    </body>
    </html>
""".trimIndent()

private fun openVideoOnYouTube(context: Context, url: String?) {
    if (!isValidYouTubeUrl(url)) return
    val uri = Uri.parse(url)
    val youtubeIntent = Intent(Intent.ACTION_VIEW, uri).setPackage("com.google.android.youtube")
    try {
        context.startActivity(youtubeIntent)
    } catch (_: ActivityNotFoundException) {
        try {
            context.startActivity(Intent(Intent.ACTION_VIEW, uri))
        } catch (_: ActivityNotFoundException) {
            Toast.makeText(context, "Tidak ada aplikasi untuk membuka video.", Toast.LENGTH_SHORT).show()
        }
    }
}

@Composable
fun NewsListScreen(navController: NavHostController, viewModel: DashboardViewModel) {
    var query by remember { mutableStateOf("") }
    val newsState by viewModel.newsState.collectAsState()
    val filtered = remember(query, newsState.items) { viewModel.filterNews(query) }

    Scaffold(topBar = { DestinationTopBar("Berita Pendidikan", navController) }) { insets ->
        Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(top = insets.calculateTopPadding() + 4.dp)
        ) {
            SearchBar(
                query = query,
                onQueryChange = { query = it },
                placeholder = "Cari berita...",
                compact = true
            )
            Spacer(Modifier.height(12.dp))
            LazyColumn(
                modifier = Modifier.weight(1f).fillMaxWidth().padding(horizontal = 16.dp),
                contentPadding = PaddingValues(bottom = 24.dp),
                verticalArrangement = Arrangement.spacedBy(10.dp)
            ) {
            if (newsState.isLoading && !newsState.loadedFromApi) {
                item { LinearProgressIndicator(Modifier.fillMaxWidth()) }
            }
            newsState.errorMessage?.let {
                item {
                    ContentRefreshNotice(
                        message = contentRefreshMessage(newsState.items.isNotEmpty(), newsState.loadedFromApi),
                        onRetry = viewModel::refreshNews
                    )
                }
            }
            if (filtered.isEmpty()) {
                item {
                    val emptyMessage = when {
                        newsState.isLoading && newsState.items.isEmpty() -> "Berita sedang dimuat."
                        newsState.errorMessage != null && newsState.items.isEmpty() -> "Berita belum dapat dimuat."
                        newsState.loadedFromApi && newsState.items.isEmpty() -> "Belum ada berita."
                        else -> "Berita tidak ditemukan"
                    }
                    EmptyDestination(localizedUiLabel(emptyMessage), localizedUiLabel("Coba kata kunci atau kategori lain."))
                }
            } else {
                items(filtered, key = { it.id }) { news ->
                    NewsItemCard(news = news, onClick = { navController.navigate("news_detail/${news.id}") })
                }
            }
            }
        }
    }
}

@Composable
fun NewsDetailScreen(navController: NavHostController, viewModel: DashboardViewModel, newsId: Int) {
    val newsState by viewModel.newsState.collectAsState()
    val news = newsState.items.find { it.id == newsId }
    val uriHandler = LocalUriHandler.current
    Scaffold(topBar = {
        Surface(color = MaterialTheme.colorScheme.surface) {
            DestinationTopBar("Detail Berita", navController)
        }
    }) { insets ->
        if (news == null) {
            Column(
                modifier = Modifier.fillMaxSize().padding(insets),
                verticalArrangement = Arrangement.Center,
                horizontalAlignment = Alignment.CenterHorizontally
            ) {
                val message = if (newsState.isLoading) "Berita sedang dimuat." else "Berita tidak ditemukan."
                EmptyDestination(localizedUiLabel(message), localizedUiLabel("Konten belum tersedia."))
                if (newsState.errorMessage != null) {
                    TextButton(onClick = viewModel::refreshNews) { Text(localizedUiLabel("Coba lagi")) }
                }
            }
        } else {
            LazyColumn(
                modifier = Modifier.fillMaxSize(),
                contentPadding = PaddingValues(start = 20.dp, top = insets.calculateTopPadding() + 12.dp, end = 20.dp, bottom = 24.dp),
                verticalArrangement = Arrangement.spacedBy(14.dp)
            ) {
                item {
                    Box(
                        modifier = Modifier.fillMaxWidth().height(190.dp).clip(RoundedCornerShape(18.dp)).background(MaterialTheme.colorScheme.surfaceVariant),
                        contentAlignment = Alignment.Center
                    ) {
                        val thumbnailUrl = news.thumbnailUrl
                        if (!thumbnailUrl.isNullOrBlank()) {
                            AsyncImage(
                                model = thumbnailUrl,
                                contentDescription = news.title,
                                modifier = Modifier.fillMaxSize(),
                                contentScale = ContentScale.Crop
                            )
                        } else {
                            Icon(Icons.Default.Article, contentDescription = null, tint = MaterialTheme.colorScheme.primary, modifier = Modifier.size(56.dp))
                        }
                    }
                }
                item { Text(news.title, style = MaterialTheme.typography.headlineSmall, fontWeight = FontWeight.Bold) }
                item {
                    Row(horizontalArrangement = Arrangement.spacedBy(10.dp), verticalAlignment = Alignment.CenterVertically) {
                        Text(news.category, style = MaterialTheme.typography.labelLarge, color = MaterialTheme.colorScheme.primary)
                        news.publishedAt?.takeIf(String::isNotBlank)?.let { publishedAt ->
                            Text(publishedAt, style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                        }
                    }
                }
                news.sourceName?.let { source -> item { DetailLine("Sumber", source) } }
                item { Text(localizedUiLabel("Ringkasan"), style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.Medium) }
                item { Text(news.summary, style = MaterialTheme.typography.bodyLarge, color = MaterialTheme.colorScheme.onSurfaceVariant) }
                news.content?.takeIf(String::isNotBlank)?.let { content ->
                    item { Text(content, style = MaterialTheme.typography.bodyLarge, color = MaterialTheme.colorScheme.onSurfaceVariant) }
                }
                item {
                    val validUrl = news.sourceUrl?.takeIf(::isValidHttpUrl)
                    if (validUrl != null) {
                        Button(onClick = { uriHandler.openUri(validUrl) }) { Text(localizedUiLabel("Buka sumber asli")) }
                    } else {
                        Text(localizedUiLabel("Tautan sumber asli tidak tersedia."), style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                    }
                }
            }
        }
    }
}

@Composable
@OptIn(ExperimentalMaterial3Api::class)
fun NotificationsScreen(navController: NavHostController, viewModel: DashboardViewModel) {
    val notifications by viewModel.notifications.collectAsState()
    val unreadCount = notifications.count { !it.isRead }
    Scaffold(topBar = { DestinationTopBar("Notifikasi", navController) }) { insets ->
        if (notifications.isEmpty()) {
            Box(Modifier.fillMaxSize().padding(insets), contentAlignment = Alignment.Center) {
                EmptyDestination("Belum ada notifikasi", "Notifikasi StudyMate akan muncul di sini.")
            }
        } else {
            LazyColumn(
                modifier = Modifier.fillMaxSize(),
                contentPadding = PaddingValues(start = 16.dp, top = insets.calculateTopPadding() + 4.dp, end = 16.dp, bottom = 24.dp),
                verticalArrangement = Arrangement.spacedBy(10.dp)
            ) {
                if (unreadCount > 0) {
                    item {
                        Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.End) {
                            TextButton(onClick = viewModel::markAllNotificationsRead) {
                                Text(localizedUiLabel("Tandai semua dibaca"))
                            }
                        }
                    }
                }
                items(notifications, key = { it.id }) { notification ->
                    Card(
                        onClick = {
                            viewModel.markNotificationRead(notification.id)
                            navController.navigate("notification_detail/${notification.id}")
                        },
                        modifier = Modifier.fillMaxWidth(),
                        shape = RoundedCornerShape(15.dp),
                        colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surfaceVariant)
                    ) {
                        Row(Modifier.padding(14.dp), verticalAlignment = Alignment.Top) {
                            Icon(
                                Icons.Default.NotificationsNone,
                                contentDescription = null,
                                tint = if (notification.isRead) MaterialTheme.colorScheme.onSurfaceVariant else MaterialTheme.colorScheme.primary,
                                modifier = Modifier.padding(top = 2.dp).size(21.dp)
                            )
                            Spacer(Modifier.width(12.dp))
                            Column(Modifier.weight(1f)) {
                                Row(verticalAlignment = Alignment.CenterVertically) {
                                    Text(notification.title, modifier = Modifier.weight(1f), style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.SemiBold)
                                    if (!notification.isRead) Box(Modifier.size(8.dp).clip(CircleShape).background(MaterialTheme.colorScheme.primary))
                                }
                                Text(notification.message, style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant, maxLines = 2, overflow = TextOverflow.Ellipsis)
                                Text(notification.timeLabel, style = MaterialTheme.typography.labelSmall, color = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.padding(top = 6.dp))
                            }
                        }
                    }
                }
            }
        }
    }
}

@Composable
fun NotificationDetailScreen(navController: NavHostController, viewModel: DashboardViewModel, notificationId: Int) {
    val notification = viewModel.findNotification(notificationId)
    Scaffold(topBar = { DestinationTopBar("Detail Notifikasi", navController) }) { insets ->
        if (notification == null) {
            Box(Modifier.fillMaxSize().padding(insets), contentAlignment = Alignment.Center) {
                EmptyDestination(localizedUiLabel("Notifikasi tidak ditemukan"), localizedUiLabel("Notifikasi ini tidak tersedia."))
            }
        } else {
            Column(Modifier.fillMaxSize().padding(insets).padding(20.dp), verticalArrangement = Arrangement.spacedBy(14.dp)) {
                Icon(Icons.Default.NotificationsNone, contentDescription = null, tint = MaterialTheme.colorScheme.primary, modifier = Modifier.size(36.dp))
                Text(notification.title, style = MaterialTheme.typography.headlineSmall, fontWeight = FontWeight.Bold)
                Text(notification.timeLabel, style = MaterialTheme.typography.labelMedium, color = MaterialTheme.colorScheme.onSurfaceVariant)
                Text(notification.message, style = MaterialTheme.typography.bodyLarge, color = MaterialTheme.colorScheme.onSurfaceVariant)
                Text(localizedUiLabel("Dibaca"), style = MaterialTheme.typography.labelMedium, color = MaterialTheme.colorScheme.primary)
            }
        }
    }
}

@Composable
private fun DestinationTopBar(
    title: String,
    navController: NavHostController,
    actions: @Composable (() -> Unit)? = null
) {
    StudyMateBackHeader(
        title = title,
        onBack = { navController.popBackStack() },
        actions = actions
    )
}

@Composable
internal fun NewsItemCard(news: DashboardNewsItem, onClick: () -> Unit) {
    Card(
        onClick = onClick,
        modifier = Modifier.fillMaxWidth(),
        shape = RoundedCornerShape(15.dp),
        colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surfaceVariant)
    ) {
        Row(modifier = Modifier.padding(12.dp), verticalAlignment = Alignment.CenterVertically) {
            Box(
                modifier = Modifier.width(96.dp).aspectRatio(16f / 9f).clip(RoundedCornerShape(2.dp)).background(MaterialTheme.colorScheme.surface),
                contentAlignment = Alignment.Center
            ) {
                val thumbnailUrl = news.thumbnailUrl
                ThumbnailImage(
                    primaryUrl = thumbnailUrl,
                    contentDescription = news.title,
                    modifier = Modifier.fillMaxSize(),
                    contentScale = ContentScale.Crop
                ) {
                    Icon(Icons.Default.Article, contentDescription = null, tint = MaterialTheme.colorScheme.primary, modifier = Modifier.size(34.dp))
                }
            }
            Spacer(Modifier.width(12.dp))
            Column(Modifier.weight(1f), verticalArrangement = Arrangement.spacedBy(3.dp)) {
                Text(news.title, style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.SemiBold, maxLines = 2, overflow = TextOverflow.Ellipsis)
                Text(news.summary, style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant, maxLines = 2, overflow = TextOverflow.Ellipsis)
                val supportingText = listOfNotNull(news.category, news.publishedAt?.takeIf(String::isNotBlank))
                    .joinToString(" · ")
                Text(supportingText, style = MaterialTheme.typography.labelSmall, color = MaterialTheme.colorScheme.primary, maxLines = 1)
            }
            Icon(
                Icons.Default.ChevronRight,
                contentDescription = localizedUiLabel("Buka berita"),
                tint = MaterialTheme.colorScheme.onSurfaceVariant
            )
        }
    }
}

@Composable
private fun ThumbnailImage(
    primaryUrl: String?,
    fallbackUrl: String? = null,
    contentDescription: String,
    modifier: Modifier,
    contentScale: ContentScale,
    placeholder: @Composable () -> Unit
) {
    var activeUrl by remember(primaryUrl, fallbackUrl) {
        mutableStateOf(primaryUrl?.takeIf(String::isNotBlank) ?: fallbackUrl?.takeIf(String::isNotBlank))
    }
    var failed by remember(primaryUrl, fallbackUrl) { mutableStateOf(false) }

    if (activeUrl != null && !failed) {
        AsyncImage(
            model = activeUrl,
            contentDescription = contentDescription,
            modifier = modifier,
            contentScale = contentScale,
            onError = {
                if (activeUrl == primaryUrl && !fallbackUrl.isNullOrBlank() && fallbackUrl != primaryUrl) {
                    activeUrl = fallbackUrl
                } else {
                    failed = true
                }
            }
        )
    } else {
        placeholder()
    }
}

@Composable
private fun ContentRefreshNotice(message: String, onRetry: () -> Unit) {
    Row(
        modifier = Modifier.fillMaxWidth().padding(horizontal = 16.dp, vertical = 4.dp),
        verticalAlignment = Alignment.CenterVertically
    ) {
        Text(
            text = localizedUiLabel(message),
            modifier = Modifier.weight(1f),
            style = MaterialTheme.typography.labelSmall,
            color = MaterialTheme.colorScheme.onSurfaceVariant
        )
        TextButton(onClick = onRetry) { Text(localizedUiLabel("Coba lagi")) }
    }
}

private fun contentRefreshMessage(hasItems: Boolean, loadedFromApi: Boolean): String = when {
    !hasItems -> "Konten belum dapat dimuat."
    loadedFromApi -> "Refresh gagal; konten terakhir tetap ditampilkan."
    else -> "Server belum tersedia; menampilkan data contoh."
}

@Composable
private fun DetailLine(label: String, value: String) {
    Column(verticalArrangement = Arrangement.spacedBy(3.dp)) {
        Text(localizedUiLabel(label), style = MaterialTheme.typography.labelMedium, color = MaterialTheme.colorScheme.onSurfaceVariant)
        Text(value, style = MaterialTheme.typography.bodyLarge, color = MaterialTheme.colorScheme.onSurface)
    }
}

@Composable
private fun EmptyDestination(title: String, message: String) {
    Column(Modifier.fillMaxWidth().padding(24.dp), horizontalAlignment = Alignment.CenterHorizontally) {
        Text(localizedUiLabel(title), style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.SemiBold, textAlign = TextAlign.Center)
        Text(localizedUiLabel(message), style = MaterialTheme.typography.bodyMedium, color = MaterialTheme.colorScheme.onSurfaceVariant, textAlign = TextAlign.Center, modifier = Modifier.padding(top = 6.dp))
    }
}

private fun isValidHttpUrl(value: String): Boolean =
    runCatching { URI(value).let { it.scheme in setOf("http", "https") && !it.host.isNullOrBlank() } }.getOrDefault(false)
