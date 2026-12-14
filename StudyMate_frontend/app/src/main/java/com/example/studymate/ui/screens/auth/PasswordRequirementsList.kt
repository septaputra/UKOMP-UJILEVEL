package com.example.studymate.ui.screens.auth

import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.CheckCircle
import androidx.compose.material.icons.outlined.RadioButtonUnchecked
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.Alignment
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.Modifier
import androidx.compose.ui.unit.dp

@Composable
fun PasswordRequirementsList(password: String) {
    val requirements = passwordRequirements(password)
    Surface(
        modifier = Modifier.fillMaxWidth().padding(horizontal = 16.dp, vertical = 8.dp),
        shape = RoundedCornerShape(16.dp),
        color = Color(0xFFF8F9FC)
    ) {
        Column(
            modifier = Modifier.padding(horizontal = 14.dp, vertical = 12.dp),
            verticalArrangement = Arrangement.spacedBy(8.dp)
        ) {
            Text(
                "Persyaratan password",
                style = MaterialTheme.typography.labelLarge,
                color = Color(0xFF424A5C)
            )
            Row(Modifier.fillMaxWidth()) {
                Column(Modifier.weight(1f), verticalArrangement = Arrangement.spacedBy(7.dp)) {
                    RequirementRow(requirements.minLength, "8 karakter")
                    RequirementRow(requirements.lowercase, "Huruf kecil")
                    RequirementRow(requirements.symbol, "Simbol khusus")
                }
                Column(Modifier.weight(1f), verticalArrangement = Arrangement.spacedBy(7.dp)) {
                    RequirementRow(requirements.uppercase, "Huruf kapital")
                    RequirementRow(requirements.digit, "Satu angka")
                }
            }
        }
    }
}

@Composable
private fun RequirementRow(isMet: Boolean, label: String) {
    Row(verticalAlignment = Alignment.CenterVertically) {
        Icon(
            imageVector = if (isMet) Icons.Filled.CheckCircle else Icons.Outlined.RadioButtonUnchecked,
            contentDescription = if (isMet) "Terpenuhi" else "Belum terpenuhi",
            tint = if (isMet) Color(0xFF249362) else Color(0xFFA8AEBB)
        )
        Spacer(modifier = Modifier.width(8.dp))
        Text(
            text = label,
            color = if (isMet) Color(0xFF24734B) else Color(0xFF72798A),
            style = MaterialTheme.typography.bodySmall
        )
    }
}
