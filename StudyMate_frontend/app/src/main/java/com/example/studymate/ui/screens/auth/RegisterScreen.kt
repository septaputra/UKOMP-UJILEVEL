package com.example.studymate.ui.screens.auth

import android.app.Activity
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.width
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.ArrowDropDown
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.DropdownMenu
import androidx.compose.material3.DropdownMenuItem
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.RadioButton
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
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.sp
import com.example.studymate.BuildConfig
import com.example.studymate.ui.components.StudyMateButton
import com.example.studymate.ui.components.StudyMateTextField
import com.example.studymate.viewmodel.AuthState
import com.example.studymate.viewmodel.AuthViewModel
import kotlinx.coroutines.delay
import kotlinx.coroutines.launch

@Composable
fun RegisterScreen(
    onNavigateToLogin: () -> Unit,
    onRegisterSuccess: () -> Unit,
    onSocialRegisterSuccess: () -> Unit,
    authViewModel: AuthViewModel
) {
    var name by remember { mutableStateOf("") }
    var email by remember { mutableStateOf("") }
    var educationLevel by remember { mutableStateOf<String?>(null) }
    var gender by remember { mutableStateOf<String?>(null) }
    var educationMenuExpanded by remember { mutableStateOf(false) }
    var password by remember { mutableStateOf("") }
    var confirmPassword by remember { mutableStateOf("") }
    var code by remember { mutableStateOf("") }
    var captchaToken by remember { mutableStateOf<String?>(null) }
    var captchaResetKey by remember { mutableIntStateOf(0) }
    var resendCountdown by remember { mutableIntStateOf(0) }
    val uiState by authViewModel.authUiState.collectAsState()
    val authState by authViewModel.authState.collectAsState()
    val activity = LocalContext.current as? Activity
    val scope = rememberCoroutineScope()
    val waitingForCode = uiState.registrationOtpSent && !uiState.registrationVerified
    val captchaReady = !uiState.captchaConfigIncomplete &&
        (!uiState.captchaEnabled || !captchaToken.isNullOrBlank())
    val googleConfigured = uiState.googleLoginEnabled && BuildConfig.GOOGLE_SERVER_CLIENT_ID.isNotBlank()
    val facebookConfigured = uiState.facebookLoginEnabled && BuildConfig.FACEBOOK_APP_ID.isNotBlank()

    LaunchedEffect(waitingForCode, uiState.resendAfterSeconds) {
        if (waitingForCode && uiState.resendAfterSeconds > 0) {
            resendCountdown = uiState.resendAfterSeconds
            while (resendCountdown > 0) {
                delay(1_000)
                resendCountdown--
            }
        }
    }

    LaunchedEffect(uiState.registrationVerified) {
        if (uiState.registrationVerified) {
            authViewModel.clearAuthMessage()
            onRegisterSuccess()
        }
    }

    LaunchedEffect(authState) {
        if (authState is AuthState.Authenticated) {
            onSocialRegisterSuccess()
        }
    }

    AuthPage(
        title = if (waitingForCode) "Verifikasi Email" else "Buat akun baru",
        description = if (waitingForCode) {
            "Masukkan kode enam digit yang kami kirim ke alamat email berikut."
        } else {
            "Daftar dan mulai belajar lebih terarah bersama StudyMate."
        }
    ) {
        if (!waitingForCode) {
            StudyMateTextField(
                value = name,
                onValueChange = { name = it },
                label = "Nama lengkap",
                singleLine = true,
                modifier = Modifier.padding(bottom = 6.dp)
            )
            StudyMateTextField(
                value = email,
                onValueChange = { email = it },
                label = "Email",
                isError = email.isNotBlank() && !isValidStudyMateEmail(email),
                errorMessage = if (email.isNotBlank() && !isValidStudyMateEmail(email)) {
                    "Periksa kembali alamat email."
                } else null,
                keyboardType = KeyboardType.Email,
                singleLine = true,
                modifier = Modifier.padding(bottom = 6.dp)
            )
            Box(
                modifier = Modifier
                    .fillMaxWidth()
                    .padding(horizontal = 16.dp, vertical = 4.dp)
            ) {
                OutlinedButton(
                    onClick = { educationMenuExpanded = true },
                    modifier = Modifier.fillMaxWidth().height(56.dp)
                ) {
                    Text(
                        educationLevel ?: "Jenjang pendidikan",
                        modifier = Modifier.weight(1f),
                        textAlign = TextAlign.Start,
                        color = if (educationLevel == null) Color(0xFF72798A) else Color(0xFF20283D),
                        maxLines = 1,
                        overflow = TextOverflow.Ellipsis
                    )
                    Icon(Icons.Filled.ArrowDropDown, contentDescription = "Pilih jenjang pendidikan")
                }
                DropdownMenu(
                    expanded = educationMenuExpanded,
                    onDismissRequest = { educationMenuExpanded = false },
                    modifier = Modifier.width(280.dp)
                ) {
                    listOf("SD", "SMP", "SMA/SMK", "Kuliah").forEach { level ->
                        DropdownMenuItem(
                            text = { Text(level) },
                            onClick = {
                                educationLevel = level
                                educationMenuExpanded = false
                            }
                        )
                    }
                }
            }
            Text(
                text = if (educationLevel == null) "Wajib dipilih" else " ",
                style = MaterialTheme.typography.bodySmall,
                color = if (educationLevel == null) Color(0xFF72798A) else Color.Transparent,
                modifier = Modifier.align(Alignment.Start).padding(start = 22.dp, bottom = 4.dp)
            )
            Text(
                "Jenis kelamin",
                style = MaterialTheme.typography.labelLarge,
                color = Color(0xFF424A5C),
                modifier = Modifier.align(Alignment.Start).padding(start = 20.dp, top = 2.dp)
            )
            Row(
                modifier = Modifier.fillMaxWidth().padding(horizontal = 12.dp),
                verticalAlignment = Alignment.CenterVertically
            ) {
                listOf("male" to "Laki-laki", "female" to "Perempuan").forEach { (value, label) ->
                    Row(
                        modifier = Modifier.weight(1f).clickable { gender = value },
                        verticalAlignment = Alignment.CenterVertically
                    ) {
                        RadioButton(selected = gender == value, onClick = { gender = value })
                        Text(label, color = Color(0xFF424A5C), fontSize = 14.sp)
                    }
                }
            }
            StudyMateTextField(
                value = password,
                onValueChange = { password = it },
                label = "Password",
                isPassword = true,
                singleLine = true,
                modifier = Modifier.padding(bottom = 6.dp)
            )
            StudyMateTextField(
                value = confirmPassword,
                onValueChange = { confirmPassword = it },
                label = "Konfirmasi password",
                isPassword = true,
                singleLine = true,
                isError = confirmPassword.isNotBlank() && password != confirmPassword,
                errorMessage = if (confirmPassword.isNotBlank() && password != confirmPassword) {
                    "Password tidak sama."
                } else null,
                modifier = Modifier.padding(bottom = 4.dp)
            )
            PasswordRequirementsList(password)
        } else {
            Text(
                text = email,
                style = MaterialTheme.typography.titleSmall,
                fontWeight = FontWeight.SemiBold,
                color = Color(0xFF424A5C),
                textAlign = TextAlign.Center,
                modifier = Modifier.fillMaxWidth().padding(horizontal = 16.dp, vertical = 6.dp)
            )
            StudyMateTextField(
                value = code,
                onValueChange = { code = it.filter(Char::isDigit).take(6) },
                label = "Kode OTP 6 digit",
                keyboardType = KeyboardType.NumberPassword,
                singleLine = true,
                modifier = Modifier.padding(bottom = 8.dp)
            )
        }

        if (uiState.captchaEnabled && (!waitingForCode || resendCountdown == 0)) {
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
        if (uiState.captchaConfigIncomplete) {
            AuthMessage(
                "CAPTCHA belum dikonfigurasi lengkap di server. Hubungi pengelola aplikasi.",
                isError = true
            )
        } else if (uiState.captchaUnavailable) {
            Text(
                "CAPTCHA belum diaktifkan. Pengelola dapat mengatur Site Key, Secret Key, dan Hostname Turnstile di Laravel.",
                style = MaterialTheme.typography.bodySmall,
                color = Color(0xFF72798A),
                modifier = Modifier.padding(horizontal = 20.dp, vertical = 4.dp)
            )
        } else if (uiState.captchaConfigError != null && !uiState.captchaEnabled) {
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
                waitingForCode -> "Verifikasi email"
                else -> "Daftar"
            },
            onClick = {
                if (waitingForCode) {
                    authViewModel.verifyRegistrationOtp(email, code)
                } else {
                    val token = captchaToken
                    captchaToken = null
                    captchaResetKey++
                    authViewModel.requestRegistrationOtp(
                        name,
                        email,
                        educationLevel.orEmpty(),
                        gender.orEmpty(),
                        password,
                        confirmPassword,
                        token
                    )
                }
            },
            enabled = !uiState.isLoading && (if (waitingForCode) {
                code.length == 6
            } else {
                captchaReady &&
                    name.isNotBlank() &&
                    isValidStudyMateEmail(email) &&
                    educationLevel != null &&
                    gender != null &&
                    passwordRequirements(password).isValid &&
                    password == confirmPassword
            }),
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
                    authViewModel.requestRegistrationOtp(
                        name,
                        email,
                        educationLevel.orEmpty(),
                        gender.orEmpty(),
                        password,
                        confirmPassword,
                        token
                    )
                },
                enabled = !uiState.isLoading && resendCountdown == 0 && captchaReady
            ) {
                Text(
                    if (resendCountdown > 0) "Kirim ulang dalam $resendCountdown detik"
                    else "Kirim ulang kode"
                )
            }
        } else {
            Row(
                modifier = Modifier.fillMaxWidth().padding(start = 16.dp, top = 8.dp, end = 16.dp),
                verticalAlignment = Alignment.CenterVertically
            ) {
                androidx.compose.material3.HorizontalDivider(
                    Modifier.weight(1f),
                    color = Color(0xFFE6E8EE)
                )
                Text(
                    "  atau daftar dengan  ",
                    style = MaterialTheme.typography.bodySmall,
                    color = Color(0xFF81889A)
                )
                androidx.compose.material3.HorizontalDivider(
                    Modifier.weight(1f),
                    color = Color(0xFFE6E8EE)
                )
            }
            OutlinedButton(
                onClick = {
                    val token = captchaToken
                    captchaToken = null
                    captchaResetKey++
                    if (activity == null) {
                        authViewModel.showExternalAuthError("Google Sign-In tidak tersedia pada perangkat ini.")
                    } else {
                        scope.launch {
                            try {
                                val idToken = GoogleSignInManager.signIn(activity)
                                authViewModel.loginWithGoogle(idToken, token)
                            } catch (exception: androidx.credentials.exceptions.GetCredentialException) {
                                authViewModel.showExternalAuthError("Pendaftaran Google dibatalkan atau gagal.")
                            } catch (exception: IllegalStateException) {
                                authViewModel.showExternalAuthError(
                                    exception.message ?: "Konfigurasi Google Sign-In belum lengkap."
                                )
                            } catch (exception: SecurityException) {
                                authViewModel.showExternalAuthError(
                                    "Google Sign-In tidak dapat dijalankan pada perangkat ini."
                                )
                            }
                        }
                    }
                },
                enabled = !uiState.isLoading && captchaReady && googleConfigured,
                modifier = Modifier.fillMaxWidth().padding(horizontal = 16.dp, vertical = 4.dp)
            ) {
                Text("Daftar dengan Google")
            }
            OutlinedButton(
                onClick = {
                    val token = captchaToken
                    captchaToken = null
                    captchaResetKey++
                    if (activity == null) {
                        authViewModel.showExternalAuthError("Facebook Login tidak tersedia pada perangkat ini.")
                    } else {
                        FacebookSignInManager.signIn(
                            activity,
                            onToken = { accessToken -> authViewModel.loginWithFacebook(accessToken, token) },
                            onError = authViewModel::showExternalAuthError
                        )
                    }
                },
                enabled = !uiState.isLoading && captchaReady && facebookConfigured,
                modifier = Modifier.fillMaxWidth().padding(horizontal = 16.dp, vertical = 4.dp)
            ) {
                Text("Daftar dengan Facebook")
            }
            if (uiState.captchaConfigLoaded && !googleConfigured) {
                Text(
                    when {
                        BuildConfig.GOOGLE_SERVER_CLIENT_ID.isBlank() ->
                            "Google Sign-In belum dikonfigurasi pada aplikasi."
                        uiState.captchaConfigError != null ->
                            "Konfigurasi Google belum dapat diperiksa dari server."
                        else -> "Google Sign-In belum dikonfigurasi pada server."
                    },
                    style = MaterialTheme.typography.bodySmall,
                    color = Color(0xFF72798A),
                    modifier = Modifier.padding(horizontal = 20.dp, vertical = 2.dp)
                )
            }
            if (uiState.captchaConfigLoaded && !facebookConfigured) {
                Text(
                    when {
                        BuildConfig.FACEBOOK_APP_ID.isBlank() ->
                            "Facebook Login belum dikonfigurasi pada aplikasi."
                        uiState.captchaConfigError != null ->
                            "Konfigurasi Facebook belum dapat diperiksa dari server."
                        else -> "Facebook Login belum dikonfigurasi pada server."
                    },
                    style = MaterialTheme.typography.bodySmall,
                    color = Color(0xFF72798A),
                    modifier = Modifier.padding(horizontal = 20.dp, vertical = 2.dp)
                )
            }
            Row(
                modifier = Modifier.padding(top = 8.dp),
                verticalAlignment = Alignment.CenterVertically
            ) {
                Text("Sudah punya akun? ", color = Color(0xFF545B6D))
                TextButton(onClick = onNavigateToLogin) {
                    Text("Masuk", color = Color(0xFFE95E34), fontWeight = FontWeight.SemiBold)
                }
            }
        }
    }
}
