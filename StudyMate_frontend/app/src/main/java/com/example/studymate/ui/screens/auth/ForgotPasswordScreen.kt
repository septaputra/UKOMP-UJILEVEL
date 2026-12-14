package com.example.studymate.ui.screens.auth

import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import androidx.navigation.NavController
import com.example.studymate.ui.components.StudyMateButton
import com.example.studymate.ui.components.StudyMateTextField
import com.example.studymate.viewmodel.AuthViewModel
import kotlinx.coroutines.delay

@Composable
fun ForgotPasswordScreen(
    navController: NavController,
    authViewModel: AuthViewModel
) {
    var email by remember { mutableStateOf("") }
    var code by remember { mutableStateOf("") }
    var password by remember { mutableStateOf("") }
    var confirmation by remember { mutableStateOf("") }
    var captchaToken by remember { mutableStateOf<String?>(null) }
    var captchaResetKey by remember { mutableIntStateOf(0) }
    var resendCountdown by remember { mutableIntStateOf(0) }
    val uiState by authViewModel.authUiState.collectAsState()
    val waitingForCode = uiState.passwordResetOtpSent &&
        !uiState.passwordResetOtpVerified && !uiState.passwordReset
    val resettingPassword = uiState.passwordResetOtpVerified && !uiState.passwordReset
    val captchaReady = !uiState.captchaConfigIncomplete &&
        (!uiState.captchaEnabled || !captchaToken.isNullOrBlank())

    LaunchedEffect(waitingForCode, uiState.resendAfterSeconds) {
        if (waitingForCode && uiState.resendAfterSeconds > 0) {
            resendCountdown = uiState.resendAfterSeconds
            while (resendCountdown > 0) {
                delay(1_000)
                resendCountdown--
            }
        }
    }

    LaunchedEffect(uiState.passwordReset) {
        if (uiState.passwordReset) {
            authViewModel.clearAuthMessage()
            navController.navigateUp()
        }
    }

    AuthPage(
        title = when {
            waitingForCode -> "Verifikasi Email"
            resettingPassword -> "Buat password baru"
            else -> "Lupa password?"
        },
        description = when {
            waitingForCode -> "Masukkan kode enam digit yang dikirim ke email terdaftar."
            resettingPassword -> "Kode telah diverifikasi. Pilih password baru yang kuat."
            else -> "Kami akan mengirim kode pemulihan ke email akunmu."
        }
    ) {
        TextButton(
            onClick = { navController.navigateUp() },
            modifier = Modifier.align(Alignment.Start).padding(start = 8.dp, bottom = 4.dp)
        ) {
            Icon(Icons.AutoMirrored.Filled.ArrowBack, contentDescription = null)
            Text("Kembali", modifier = Modifier.padding(start = 6.dp))
        }

        if (!waitingForCode && !resettingPassword) {
            StudyMateTextField(
                value = email,
                onValueChange = { email = it },
                label = "Email akun",
                isError = email.isNotBlank() && !isValidStudyMateEmail(email),
                errorMessage = if (email.isNotBlank() && !isValidStudyMateEmail(email)) {
                    "Periksa kembali alamat email."
                } else null,
                keyboardType = KeyboardType.Email,
                singleLine = true,
                modifier = Modifier.padding(bottom = 8.dp)
            )
        } else {
            Text(
                email,
                style = MaterialTheme.typography.titleSmall,
                color = Color(0xFF424A5C),
                fontWeight = FontWeight.SemiBold,
                textAlign = TextAlign.Center,
                modifier = Modifier.fillMaxWidth().padding(horizontal = 16.dp, vertical = 6.dp)
            )
        }

        if (waitingForCode) {
            StudyMateTextField(
                value = code,
                onValueChange = { code = it.filter(Char::isDigit).take(6) },
                label = "Kode OTP 6 digit",
                keyboardType = KeyboardType.NumberPassword,
                singleLine = true,
                modifier = Modifier.padding(bottom = 8.dp)
            )
        }

        if (resettingPassword) {
            StudyMateTextField(
                value = password,
                onValueChange = { password = it },
                label = "Password baru",
                isPassword = true,
                singleLine = true,
                modifier = Modifier.padding(bottom = 6.dp)
            )
            StudyMateTextField(
                value = confirmation,
                onValueChange = { confirmation = it },
                label = "Konfirmasi password",
                isPassword = true,
                singleLine = true,
                isError = confirmation.isNotBlank() && password != confirmation,
                errorMessage = if (confirmation.isNotBlank() && password != confirmation) {
                    "Password tidak sama."
                } else null,
                modifier = Modifier.padding(bottom = 4.dp)
            )
            PasswordRequirementsList(password)
        }

        if (!waitingForCode && !resettingPassword && uiState.captchaEnabled) {
            uiState.captchaSiteKey?.let { siteKey ->
                TurnstileCaptcha(
                    siteKey = siteKey,
                    origin = uiState.captchaOrigin.orEmpty(),
                    resetKey = captchaResetKey,
                    onToken = { captchaToken = it },
                    modifier = Modifier.padding(vertical = 6.dp)
                )
            }
        }
        if (uiState.captchaConfigIncomplete && !waitingForCode && !resettingPassword) {
            AuthMessage(
                "CAPTCHA belum dikonfigurasi lengkap di server. Hubungi pengelola aplikasi.",
                isError = true
            )
        } else if (uiState.captchaUnavailable && !waitingForCode && !resettingPassword) {
            Text(
                "CAPTCHA belum diaktifkan. Pengelola dapat mengatur Site Key, Secret Key, dan Hostname Turnstile di Laravel.",
                style = MaterialTheme.typography.bodySmall,
                color = Color(0xFF72798A),
                modifier = Modifier.padding(horizontal = 20.dp, vertical = 4.dp)
            )
        }
        if (uiState.captchaConfigError != null && !uiState.captchaConfigIncomplete &&
            !waitingForCode && !resettingPassword
        ) {
            Text(
                "Konfigurasi CAPTCHA tidak dapat diperiksa. Server tetap memvalidasi permintaan ini.",
                style = MaterialTheme.typography.bodySmall,
                color = Color(0xFF72798A),
                modifier = Modifier.padding(horizontal = 20.dp, vertical = 4.dp)
            )
        }
        uiState.error?.let { AuthMessage(it, isError = true) }
        uiState.message?.let { AuthMessage(it, isError = false) }

        StudyMateButton(
            text = when {
                uiState.isLoading -> "Memproses..."
                waitingForCode -> "Verifikasi kode"
                resettingPassword -> "Simpan password baru"
                else -> "Kirim kode reset"
            },
            onClick = {
                when {
                    waitingForCode -> authViewModel.verifyPasswordResetOtp(email, code)
                    resettingPassword -> authViewModel.resetPassword(email, code, password, confirmation)
                    else -> {
                        val token = captchaToken
                        captchaToken = null
                        captchaResetKey++
                        authViewModel.requestPasswordResetOtp(email, token)
                    }
                }
            },
            enabled = !uiState.isLoading && when {
                waitingForCode -> code.length == 6
                resettingPassword -> passwordRequirements(password).isValid &&
                    password == confirmation && confirmation.isNotEmpty()
                else -> captchaReady && isValidStudyMateEmail(email)
            },
            modifier = Modifier.padding(top = 8.dp, bottom = 4.dp)
        )
        if (uiState.isLoading) {
            CircularProgressIndicator(
                modifier = Modifier.padding(vertical = 8.dp),
                color = MaterialTheme.colorScheme.primary
            )
        }

        if (waitingForCode) {
            TextButton(
                onClick = {
                    val token = captchaToken
                    captchaToken = null
                    captchaResetKey++
                    authViewModel.requestPasswordResetOtp(email, token)
                },
                enabled = !uiState.isLoading && resendCountdown == 0 && captchaReady
            ) {
                Text(if (resendCountdown > 0) "Kirim ulang dalam $resendCountdown detik" else "Kirim ulang kode")
            }
        }
    }
}
