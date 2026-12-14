package com.example.studymate.ui.screens.auth

import android.app.Activity
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.padding
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.unit.dp
import com.example.studymate.BuildConfig
import com.example.studymate.ui.components.StudyMateButton
import com.example.studymate.ui.components.StudyMateTextField
import com.example.studymate.viewmodel.AuthState
import com.example.studymate.viewmodel.AuthViewModel
import kotlinx.coroutines.launch

@Composable
fun LoginScreen(
    onNavigateToRegister: () -> Unit,
    onNavigateToForgot: () -> Unit,
    onLoginSuccess: () -> Unit,
    authViewModel: AuthViewModel
) {
    var email by remember { mutableStateOf("") }
    var password by remember { mutableStateOf("") }
    var captchaToken by remember { mutableStateOf<String?>(null) }
    var captchaResetKey by remember { mutableIntStateOf(0) }
    val authState by authViewModel.authState.collectAsState()
    val uiState by authViewModel.authUiState.collectAsState()
    val activity = LocalContext.current as? Activity
    val scope = rememberCoroutineScope()
    val emailValid = isValidStudyMateEmail(email)
    val captchaReady = !uiState.captchaEnabled || !captchaToken.isNullOrBlank()
    val googleConfigured = uiState.googleLoginEnabled ||
        (uiState.captchaConfigError != null && BuildConfig.GOOGLE_SERVER_CLIENT_ID.isNotBlank())
    val facebookConfigured = uiState.facebookLoginEnabled ||
        (uiState.captchaConfigError != null && BuildConfig.FACEBOOK_APP_ID.isNotBlank())

    LaunchedEffect(authState) {
        if (authState is AuthState.Authenticated) onLoginSuccess()
    }

    AuthPage(
        title = "Selamat datang kembali",
        description = "Masuk untuk melanjutkan perjalanan belajarmu."
    ) {
        StudyMateTextField(
            value = email,
            onValueChange = { email = it },
            label = "Email",
            isError = email.isNotBlank() && !emailValid,
            errorMessage = if (email.isNotBlank() && !emailValid) "Periksa kembali alamat email." else null,
            keyboardType = KeyboardType.Email,
            singleLine = true,
            modifier = Modifier.padding(bottom = 8.dp)
        )
        StudyMateTextField(
            value = password,
            onValueChange = { password = it },
            label = "Password",
            isPassword = true,
            singleLine = true,
            modifier = Modifier.padding(bottom = 2.dp)
        )
        TextButton(
            onClick = onNavigateToForgot,
            modifier = Modifier.align(Alignment.End).padding(end = 16.dp)
        ) {
            Text("Lupa password?", color = Color(0xFFE95E34))
        }

        if (uiState.captchaEnabled) {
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
        uiState.error?.let { AuthMessage(it, isError = true) }

        StudyMateButton(
            text = if (uiState.isLoading) "Memeriksa..." else "Masuk",
            onClick = {
                val token = captchaToken
                captchaToken = null
                captchaResetKey++
                authViewModel.login(email.trim(), password, token)
            },
            enabled = !uiState.isLoading && emailValid && password.isNotBlank() && captchaReady,
            modifier = Modifier.padding(top = 8.dp, bottom = 8.dp)
        )
        if (uiState.isLoading) {
            CircularProgressIndicator(
                modifier = Modifier.padding(vertical = 8.dp),
                color = MaterialTheme.colorScheme.primary
            )
        }

        Row(
            modifier = Modifier.fillMaxWidth().padding(horizontal = 20.dp, vertical = 4.dp),
            verticalAlignment = Alignment.CenterVertically
        ) {
            androidx.compose.material3.HorizontalDivider(Modifier.weight(1f), color = Color(0xFFE6E8EE))
            Text(
                "  atau lanjutkan dengan  ",
                style = MaterialTheme.typography.bodySmall,
                color = Color(0xFF81889A)
            )
            androidx.compose.material3.HorizontalDivider(Modifier.weight(1f), color = Color(0xFFE6E8EE))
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
                            authViewModel.showExternalAuthError("Login Google dibatalkan atau gagal.")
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
            enabled = !uiState.isLoading &&
                (!uiState.captchaEnabled || !captchaToken.isNullOrBlank()) &&
                googleConfigured && BuildConfig.GOOGLE_SERVER_CLIENT_ID.isNotBlank(),
            modifier = Modifier.fillMaxWidth().padding(horizontal = 16.dp, vertical = 4.dp)
        ) {
            Text("Masuk dengan Google")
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
            enabled = !uiState.isLoading &&
                (!uiState.captchaEnabled || !captchaToken.isNullOrBlank()) &&
                facebookConfigured && BuildConfig.FACEBOOK_APP_ID.isNotBlank(),
            modifier = Modifier.fillMaxWidth().padding(horizontal = 16.dp, vertical = 4.dp)
        ) {
            Text("Masuk dengan Facebook")
        }
        Row(
            modifier = Modifier.padding(top = 12.dp),
            horizontalArrangement = Arrangement.Center,
            verticalAlignment = Alignment.CenterVertically
        ) {
            Text("Belum punya akun? ", color = Color(0xFF545B6D))
            TextButton(onClick = onNavigateToRegister) {
                Text("Daftar", color = Color(0xFFE95E34), fontWeight = FontWeight.SemiBold)
            }
        }
    }
}
