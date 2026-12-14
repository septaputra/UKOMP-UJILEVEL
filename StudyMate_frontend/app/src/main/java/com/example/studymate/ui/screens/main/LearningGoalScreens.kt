package com.example.studymate.ui.screens.main

import android.app.DatePickerDialog
import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.imePadding
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.statusBarsPadding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.Add
import androidx.compose.material.icons.filled.ArrowBack
import androidx.compose.material.icons.filled.CalendarMonth
import androidx.compose.material.icons.filled.KeyboardArrowDown
import androidx.compose.material.icons.filled.Lightbulb
import androidx.compose.material.icons.filled.Remove
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.Button
import androidx.compose.material3.DropdownMenu
import androidx.compose.material3.DropdownMenuItem
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.*
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.Alignment
import androidx.compose.ui.semantics.Role
import androidx.compose.ui.unit.dp
import androidx.navigation.NavHostController
import java.text.SimpleDateFormat
import java.util.Calendar
import java.util.Date
import java.util.Locale
import com.example.studymate.ui.localization.LocalAppLanguage
import com.example.studymate.ui.localization.localizedUiLabel

@Composable
internal fun AddLearningGoalScreen(
    navController: NavHostController,
    goalsViewModel: LearningGoalsViewModel,
    goalId: String? = null
) {
    val existingGoal = remember(goalId) { goalId?.let(goalsViewModel::getGoal) }
    LaunchedEffect(goalId, existingGoal) {
        if (goalId != null && existingGoal == null) navController.popBackStack()
    }
    var name by remember(goalId) { mutableStateOf(existingGoal?.name.orEmpty()) }
    var selectedType by remember(goalId) { mutableStateOf(existingGoal?.type ?: LearningGoalType.LEARNING_ACTIVITIES) }
    var target by remember(goalId) { mutableStateOf(existingGoal?.targetValue) }
    var description by remember(goalId) { mutableStateOf(existingGoal?.description.orEmpty()) }
    var deadlineMillis by remember(goalId) { mutableStateOf(existingGoal?.deadlineMillis) }
    var typeExpanded by remember { mutableStateOf(false) }
    var error by remember { mutableStateOf<String?>(null) }
    var isSaving by remember(goalId) { mutableStateOf(false) }
    val context = LocalContext.current
    val language = LocalAppLanguage.current
    val dateFormat = remember(language) { SimpleDateFormat("d MMM yyyy", Locale.forLanguageTag(language)) }

    val isEdit = existingGoal != null
    val unitLabel = localizedUiLabel(selectedType.unit)
        .replaceFirstChar { it.titlecase(Locale.forLanguageTag(language)) }
    val isDurationTarget = selectedType == LearningGoalType.FOCUS_MINUTES
    val targetStep = if (isDurationTarget) 15 else 1
    val minimumTarget = targetStep
    val presets = if (isDurationTarget) listOf(30, 45, 60, 90, 120, 180) else listOf(3, 5, 10, 15, 20, 25)
    val chooseDeadline = {
        val now = Calendar.getInstance()
        DatePickerDialog(
            context,
            { _, year, month, day ->
                deadlineMillis = Calendar.getInstance().apply {
                    set(year, month, day, 23, 59, 59)
                    set(Calendar.MILLISECOND, 999)
                }.timeInMillis
            },
            now.get(Calendar.YEAR),
            now.get(Calendar.MONTH),
            now.get(Calendar.DAY_OF_MONTH)
        ).show()
    }

    Column(modifier = Modifier.fillMaxSize().imePadding()) {
        Row(
            modifier = Modifier
                .fillMaxWidth()
                .statusBarsPadding()
                .padding(start = 8.dp, top = 8.dp, end = 16.dp, bottom = 8.dp),
            verticalAlignment = Alignment.CenterVertically
        ) {
            IconButton(
                onClick = { navController.popBackStack() },
                modifier = Modifier.size(48.dp)
            ) {
                Icon(Icons.Default.ArrowBack, contentDescription = localizedUiLabel("Kembali"))
            }
            Column(modifier = Modifier.weight(1f).padding(start = 4.dp)) {
                Text(
                    text = localizedUiLabel(if (isEdit) "Edit Target Belajar" else "Buat Target Belajar"),
                    style = MaterialTheme.typography.titleLarge,
                    fontWeight = FontWeight.SemiBold
                )
                Text(
                    text = localizedUiLabel("Rencanakan pencapaian belajarmu"),
                    style = MaterialTheme.typography.bodySmall,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
            }
        }

        Column(
            modifier = Modifier
                .weight(1f)
                .fillMaxWidth()
                .verticalScroll(rememberScrollState())
                .padding(horizontal = 16.dp, vertical = 8.dp),
            verticalArrangement = Arrangement.spacedBy(16.dp)
        ) {
            Card(
                modifier = Modifier.fillMaxWidth(),
                shape = RoundedCornerShape(16.dp),
                colors = CardDefaults.cardColors(
                    containerColor = MaterialTheme.colorScheme.primary.copy(alpha = if (MaterialTheme.colorScheme.surface == MaterialTheme.colorScheme.background) 0.10f else 0.12f)
                )
            ) {
                Row(
                    modifier = Modifier.padding(14.dp),
                    horizontalArrangement = Arrangement.spacedBy(12.dp),
                    verticalAlignment = Alignment.Top
                ) {
                    Surface(
                        modifier = Modifier.size(38.dp),
                        shape = RoundedCornerShape(12.dp),
                        color = MaterialTheme.colorScheme.primary.copy(alpha = 0.14f)
                    ) {
                        Box(contentAlignment = Alignment.Center) {
                            Icon(
                                Icons.Default.Lightbulb,
                                contentDescription = null,
                                tint = MaterialTheme.colorScheme.primary,
                                modifier = Modifier.size(20.dp)
                            )
                        }
                    }
                    Column(modifier = Modifier.weight(1f), verticalArrangement = Arrangement.spacedBy(3.dp)) {
                        Text(
                            localizedUiLabel("Mulai dari tujuan kecil"),
                            style = MaterialTheme.typography.titleSmall,
                            fontWeight = FontWeight.SemiBold
                        )
                        Text(
                            localizedUiLabel("Tentukan target yang ingin kamu capai. StudyMate akan membantu memantau perkembangannya."),
                            style = MaterialTheme.typography.bodySmall,
                            color = MaterialTheme.colorScheme.onSurfaceVariant
                        )
                    }
                }
            }

            Text(
                localizedUiLabel("Informasi Target"),
                style = MaterialTheme.typography.titleMedium,
                fontWeight = FontWeight.SemiBold
            )

            Column(verticalArrangement = Arrangement.spacedBy(6.dp)) {
                Text(
                    localizedUiLabel("Nama target *"),
                    style = MaterialTheme.typography.labelLarge,
                    fontWeight = FontWeight.Medium
                )
                OutlinedTextField(
                    value = name,
                    onValueChange = { name = it.take(80); error = null },
                    modifier = Modifier.fillMaxWidth(),
                    placeholder = { Text(localizedUiLabel("Menyelesaikan tugas sekolah")) },
                    singleLine = true,
                    shape = RoundedCornerShape(14.dp)
                )
            }

            Column(verticalArrangement = Arrangement.spacedBy(6.dp)) {
                Text(
                    localizedUiLabel("Jenis target *"),
                    style = MaterialTheme.typography.labelLarge,
                    fontWeight = FontWeight.Medium
                )
                Box(modifier = Modifier.fillMaxWidth()) {
                    OutlinedTextField(
                        value = localizedUiLabel(selectedType.label),
                        onValueChange = {},
                        modifier = Modifier
                            .fillMaxWidth()
                            .clickable { typeExpanded = true },
                        readOnly = true,
                        trailingIcon = {
                            IconButton(onClick = { typeExpanded = true }) {
                                Icon(Icons.Default.KeyboardArrowDown, contentDescription = localizedUiLabel("Pilih"))
                            }
                        },
                        shape = RoundedCornerShape(14.dp)
                    )
                    DropdownMenu(
                        expanded = typeExpanded,
                        onDismissRequest = { typeExpanded = false },
                        modifier = Modifier.fillMaxWidth(0.88f)
                    ) {
                        LearningGoalType.entries.forEach { type ->
                            DropdownMenuItem(
                                text = {
                                    Text(
                                        localizedUiLabel(type.label),
                                        fontWeight = if (type == selectedType) FontWeight.SemiBold else FontWeight.Normal
                                    )
                                },
                                onClick = {
                                    if (type != selectedType) {
                                        selectedType = type
                                        target = null
                                    }
                                    typeExpanded = false
                                    error = null
                                }
                            )
                        }
                    }
                }
                Text(
                    localizedUiLabel("Pilih aktivitas yang ingin kamu tingkatkan."),
                    style = MaterialTheme.typography.bodySmall,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
            }

            Column(verticalArrangement = Arrangement.spacedBy(6.dp)) {
                Text(
                    localizedUiLabel("Nilai target *"),
                    style = MaterialTheme.typography.labelLarge,
                    fontWeight = FontWeight.Medium
                )
                Text(
                    localizedUiLabel("Pilih nilai target menggunakan preset atau tombol tambah/kurang."),
                    style = MaterialTheme.typography.bodySmall,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
                Surface(
                    modifier = Modifier.fillMaxWidth().height(60.dp),
                    shape = RoundedCornerShape(14.dp),
                    color = MaterialTheme.colorScheme.surface,
                    border = BorderStroke(1.dp, MaterialTheme.colorScheme.outlineVariant)
                ) {
                    Row(
                        modifier = Modifier.fillMaxSize().padding(horizontal = 14.dp),
                        verticalAlignment = Alignment.CenterVertically
                    ) {
                        Text(
                            text = target?.toString()
                                ?: localizedUiLabel(if (isDurationTarget) "Pilih durasi target" else "Pilih jumlah target"),
                            modifier = Modifier.weight(1f),
                            style = if (target == null) MaterialTheme.typography.bodyMedium else MaterialTheme.typography.titleLarge,
                            fontWeight = if (target == null) FontWeight.Normal else FontWeight.SemiBold,
                            color = if (target == null) MaterialTheme.colorScheme.onSurfaceVariant else MaterialTheme.colorScheme.onSurface,
                            maxLines = 1
                        )
                        Box(
                            modifier = Modifier
                                .padding(horizontal = 12.dp)
                                .width(1.dp)
                                .height(28.dp)
                                .background(MaterialTheme.colorScheme.outlineVariant)
                        )
                        Text(
                            text = unitLabel,
                            style = MaterialTheme.typography.bodyMedium,
                            fontWeight = FontWeight.Medium,
                            color = MaterialTheme.colorScheme.onSurfaceVariant
                        )
                    }
                }
                Text(
                    localizedUiLabel("Pilihan cepat"),
                    style = MaterialTheme.typography.labelLarge,
                    fontWeight = FontWeight.Medium
                )
                presets.chunked(3).forEach { presetRow ->
                    Row(
                        modifier = Modifier.fillMaxWidth(),
                        horizontalArrangement = Arrangement.spacedBy(8.dp)
                    ) {
                        presetRow.forEach { preset ->
                            val selected = target == preset
                            Surface(
                                modifier = Modifier
                                    .weight(1f)
                                    .height(48.dp)
                                    .clickable(role = Role.Button) {
                                        target = preset
                                        error = null
                                    },
                                shape = RoundedCornerShape(12.dp),
                                color = if (selected) MaterialTheme.colorScheme.primary.copy(alpha = 0.12f)
                                else MaterialTheme.colorScheme.surface,
                                border = BorderStroke(
                                    1.dp,
                                    if (selected) MaterialTheme.colorScheme.primary
                                    else MaterialTheme.colorScheme.outlineVariant
                                )
                            ) {
                                Box(
                                    modifier = Modifier.fillMaxSize(),
                                    contentAlignment = Alignment.Center
                                ) {
                                    Text(
                                        text = if (isDurationTarget) "$preset ${localizedUiLabel(selectedType.unit)}" else preset.toString(),
                                        style = MaterialTheme.typography.labelMedium,
                                        fontWeight = if (selected) FontWeight.SemiBold else FontWeight.Medium,
                                        color = if (selected) MaterialTheme.colorScheme.primary
                                        else MaterialTheme.colorScheme.onSurface,
                                        maxLines = 1
                                    )
                                }
                            }
                        }
                    }
                }
                Text(
                    localizedUiLabel(if (isDurationTarget) "Atur durasi" else "Atur jumlah target"),
                    style = MaterialTheme.typography.labelLarge,
                    fontWeight = FontWeight.Medium
                )
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.spacedBy(12.dp),
                    verticalAlignment = Alignment.CenterVertically
                ) {
                    Surface(
                        shape = RoundedCornerShape(12.dp),
                        color = MaterialTheme.colorScheme.surfaceVariant
                    ) {
                        IconButton(
                            onClick = {
                                target = adjustLearningGoalTarget(target, targetStep, minimumTarget, increase = false)
                                error = null
                            },
                            enabled = target?.let { it > minimumTarget } == true,
                            modifier = Modifier.size(48.dp)
                        ) {
                            Icon(Icons.Default.Remove, contentDescription = localizedUiLabel("Kurangi"))
                        }
                    }
                    Text(
                        text = target?.toString() ?: "—",
                        modifier = Modifier.weight(1f),
                        style = MaterialTheme.typography.titleMedium,
                        fontWeight = FontWeight.SemiBold,
                        color = if (target == null) MaterialTheme.colorScheme.onSurfaceVariant else MaterialTheme.colorScheme.onSurface,
                        textAlign = TextAlign.Center
                    )
                    Surface(
                        shape = RoundedCornerShape(12.dp),
                        color = MaterialTheme.colorScheme.surfaceVariant
                    ) {
                        IconButton(
                            onClick = {
                                target = adjustLearningGoalTarget(target, targetStep, minimumTarget, increase = true)
                                error = null
                            },
                            modifier = Modifier.size(48.dp)
                        ) {
                            Icon(Icons.Default.Add, contentDescription = localizedUiLabel("Tambahkan"))
                        }
                    }
                }
            }

            Column(verticalArrangement = Arrangement.spacedBy(6.dp)) {
                Row(verticalAlignment = Alignment.CenterVertically) {
                    Text(
                        localizedUiLabel("Deskripsi"),
                        style = MaterialTheme.typography.labelLarge,
                        fontWeight = FontWeight.Medium
                    )
                    Spacer(Modifier.weight(1f))
                    Text(
                        localizedUiLabel("Opsional"),
                        style = MaterialTheme.typography.bodySmall,
                        color = MaterialTheme.colorScheme.onSurfaceVariant
                    )
                }
                OutlinedTextField(
                    value = description,
                    onValueChange = { description = it.take(240) },
                    modifier = Modifier.fillMaxWidth(),
                    placeholder = { Text(localizedUiLabel("Ceritakan tujuan belajarmu...")) },
                    minLines = 3,
                    maxLines = 4,
                    shape = RoundedCornerShape(14.dp)
                )
            }

            Column(verticalArrangement = Arrangement.spacedBy(6.dp)) {
                Row(verticalAlignment = Alignment.CenterVertically) {
                    Text(
                        localizedUiLabel("Tenggat waktu"),
                        style = MaterialTheme.typography.labelLarge,
                        fontWeight = FontWeight.Medium
                    )
                    Spacer(Modifier.weight(1f))
                    Text(
                        localizedUiLabel("Opsional"),
                        style = MaterialTheme.typography.bodySmall,
                        color = MaterialTheme.colorScheme.onSurfaceVariant
                    )
                }
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.spacedBy(8.dp),
                    verticalAlignment = Alignment.CenterVertically
                ) {
                    Surface(
                        modifier = Modifier
                            .weight(1f)
                            .height(50.dp)
                            .clickable(role = Role.Button, onClick = chooseDeadline),
                        shape = RoundedCornerShape(14.dp),
                        color = MaterialTheme.colorScheme.surface,
                        border = BorderStroke(1.dp, MaterialTheme.colorScheme.outlineVariant)
                    ) {
                        Row(
                            modifier = Modifier
                                .fillMaxSize()
                                .padding(horizontal = 14.dp),
                            horizontalArrangement = Arrangement.spacedBy(10.dp),
                            verticalAlignment = Alignment.CenterVertically
                        ) {
                            Icon(
                                Icons.Default.CalendarMonth,
                                contentDescription = null,
                                tint = MaterialTheme.colorScheme.primary,
                                modifier = Modifier.size(19.dp)
                            )
                            Text(
                                deadlineMillis?.let { dateFormat.format(Date(it)) } ?: localizedUiLabel("Pilih tanggal"),
                                style = MaterialTheme.typography.bodyMedium,
                                color = MaterialTheme.colorScheme.onSurface,
                                maxLines = 1
                            )
                        }
                    }
                    if (deadlineMillis != null) {
                        TextButton(onClick = { deadlineMillis = null }) {
                            Text(localizedUiLabel("Hapus"))
                        }
                    }
                }
            }

            error?.let {
                Text(
                    localizedUiLabel(it),
                    color = MaterialTheme.colorScheme.error,
                    style = MaterialTheme.typography.bodySmall
                )
            }
            Spacer(Modifier.height(4.dp))
        }

        Surface(
            modifier = Modifier.fillMaxWidth(),
            color = MaterialTheme.colorScheme.surface
        ) {
            Row(
                modifier = Modifier
                    .fillMaxWidth()
                    .padding(horizontal = 16.dp, vertical = 8.dp),
                horizontalArrangement = Arrangement.spacedBy(12.dp)
            ) {
                OutlinedButton(
                    onClick = { navController.popBackStack() },
                    modifier = Modifier.weight(0.40f).height(52.dp),
                    shape = RoundedCornerShape(14.dp),
                    border = BorderStroke(1.dp, MaterialTheme.colorScheme.outlineVariant)
                ) {
                    Text(localizedUiLabel("Batal"), fontWeight = FontWeight.Medium)
                }
                Button(
                    enabled = !isSaving,
                    onClick = {
                        val targetValue = target
                        val unchangedExistingValue = existingGoal?.let {
                            selectedType == it.type && targetValue == it.targetValue
                        } == true
                        when {
                            name.isBlank() -> error = "Nama target wajib diisi."
                            targetValue == null ||
                                (targetValue < minimumTarget && !(unchangedExistingValue && targetValue > 0)) ->
                                error = "Pilih nilai target sebelum menyimpan."
                            else -> {
                                isSaving = true
                                if (!isEdit) {
                                    goalsViewModel.addGoal(name, selectedType, targetValue, deadlineMillis, description)
                                } else {
                                    goalsViewModel.updateGoal(existingGoal.id, name, selectedType, targetValue, deadlineMillis, description)
                                }
                                navController.popBackStack()
                            }
                        }
                    },
                    modifier = Modifier.weight(0.60f).height(52.dp),
                    shape = RoundedCornerShape(14.dp)
                ) {
                    Text(
                        localizedUiLabel(if (isEdit) "Simpan Perubahan" else "Simpan Target"),
                        maxLines = 2,
                        textAlign = TextAlign.Center,
                        fontWeight = FontWeight.SemiBold
                    )
                }
            }
        }
    }

}

internal fun adjustLearningGoalTarget(
    currentValue: Int?,
    step: Int,
    minimum: Int,
    increase: Boolean
): Int {
    if (currentValue == null) return minimum
    val adjustedValue = if (increase) {
        currentValue.toLong() + step
    } else {
        currentValue.toLong() - step
    }
    return adjustedValue.coerceIn(minimum.toLong(), Int.MAX_VALUE.toLong()).toInt()
}
