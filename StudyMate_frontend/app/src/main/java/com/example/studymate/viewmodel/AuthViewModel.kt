package com.example.studymate.viewmodel

import android.util.Log
import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.example.studymate.model.User
import com.example.studymate.network.AuthApiException
import com.example.studymate.network.AuthOperationResult
import com.example.studymate.network.AuthRepository
import com.example.studymate.network.RemoteAuthRepository
import com.example.studymate.network.AuthTokenStore
import com.google.gson.JsonParseException
import java.io.IOException
import java.net.ConnectException
import java.net.SocketTimeoutException
import java.net.UnknownHostException
import java.security.GeneralSecurityException
import kotlinx.coroutines.CancellationException
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.collect
import kotlinx.coroutines.launch

class AuthViewModel @JvmOverloads constructor(
    private val repository: AuthRepository = RemoteAuthRepository()
) : ViewModel() {

    private val _authState = MutableStateFlow<AuthState>(AuthState.Checking)
    val authState: StateFlow<AuthState> = _authState

    private val _currentUser = MutableStateFlow<User?>(null)
    val currentUser: StateFlow<User?> = _currentUser

    private val _authUiState = MutableStateFlow(AuthUiState())
    val authUiState: StateFlow<AuthUiState> = _authUiState

    init {
        viewModelScope.launch {
            try {
                val user = repository.restoreSession()
                _currentUser.value = user
                _authState.value = if (user == null) AuthState.NotAuthenticated else AuthState.Authenticated
            } catch (exception: AuthApiException) {
                finishRestoreWithError(exception.message ?: NETWORK_ERROR)
            } catch (exception: IOException) {
                finishRestoreWithError(networkError(exception))
            } catch (exception: GeneralSecurityException) {
                finishRestoreWithError(SECURE_STORAGE_ERROR)
            } catch (exception: SecurityException) {
                finishRestoreWithError(SECURE_STORAGE_ERROR)
            } catch (exception: IllegalStateException) {
                finishRestoreWithError(SECURE_STORAGE_ERROR)
            } catch (exception: JsonParseException) {
                finishRestoreWithError(SERVER_RESPONSE_ERROR)
            }
        }
        viewModelScope.launch {
            AuthTokenStore.unauthorizedEvents.collect {
                _currentUser.value = null
                _authState.value = AuthState.NotAuthenticated
                _authUiState.value = _authUiState.value.copy(
                    error = "Sesi telah berakhir. Silakan masuk kembali."
                )
            }
        }
        viewModelScope.launch {
            try {
                val config = repository.captchaConfig()
                _authUiState.value = _authUiState.value.copy(
                    captchaConfigLoaded = true,
                    captchaEnabled = config.enabled && config.configured,
                    captchaSiteKey = config.siteKey,
                    captchaOrigin = config.origin,
                    googleLoginEnabled = config.googleEnabled,
                    facebookLoginEnabled = config.facebookEnabled,
                    captchaUnavailable = !config.enabled && !config.configured,
                    captchaConfigIncomplete = config.enabled && !config.configured,
                    captchaConfigError = if (config.enabled && !config.configured) {
                        "CAPTCHA belum dikonfigurasi lengkap di server."
                    } else {
                        null
                    }
                )
            } catch (exception: AuthApiException) {
                Log.w(AUTH_CONFIG_TAG, "CAPTCHA config request failed with HTTP ${exception.statusCode ?: "unknown"}.")
                _authUiState.value = _authUiState.value.copy(
                    captchaConfigLoaded = true,
                    captchaConfigError = when (exception.statusCode) {
                        404 -> "Endpoint konfigurasi keamanan tidak ditemukan."
                        null -> "Server mengembalikan kesalahan saat memuat konfigurasi keamanan."
                        else -> "Server menolak permintaan konfigurasi keamanan (HTTP ${exception.statusCode})."
                    }
                )
            } catch (exception: IOException) {
                Log.w(AUTH_CONFIG_TAG, "CAPTCHA config request failed: ${exception::class.java.simpleName}.")
                _authUiState.value = _authUiState.value.copy(
                    captchaConfigLoaded = true,
                    captchaConfigError = NETWORK_CONFIG_ERROR
                )
            } catch (exception: JsonParseException) {
                Log.w(AUTH_CONFIG_TAG, "CAPTCHA config response could not be parsed.")
                _authUiState.value = _authUiState.value.copy(
                    captchaConfigLoaded = true,
                    captchaConfigError = CONFIG_RESPONSE_ERROR
                )
            }
        }
    }

    fun login(email: String, password: String, captchaToken: String?) {
        launchOperation(
            operation = { repository.login(email.trim(), password, captchaToken) },
            onSuccess = { user ->
                clearAuthMessage()
                _currentUser.value = user
                _authState.value = AuthState.Authenticated
            }
        )
    }

    fun loginWithGoogle(idToken: String, captchaToken: String?) {
        loginUsingProvider { repository.loginWithGoogle(idToken, captchaToken) }
    }

    fun loginWithFacebook(accessToken: String, captchaToken: String?) {
        loginUsingProvider { repository.loginWithFacebook(accessToken, captchaToken) }
    }

    fun requestRegistrationOtp(
        name: String,
        email: String,
        educationLevel: String,
        gender: String,
        password: String,
        confirmation: String,
        captchaToken: String?
    ) {
        launchMessageOperation(registrationOtpSent = true) {
            repository.requestRegistrationOtp(
                name,
                email,
                educationLevel,
                gender,
                password,
                confirmation,
                captchaToken
            )
        }
    }

    fun verifyRegistrationOtp(email: String, code: String) {
        launchMessageOperation(registrationVerified = true) {
            repository.verifyRegistrationOtp(email, code)
        }
    }

    fun requestPasswordResetOtp(email: String, captchaToken: String?) {
        launchMessageOperation(passwordResetOtpSent = true) {
            repository.requestPasswordResetOtp(email, captchaToken)
        }
    }

    fun verifyPasswordResetOtp(email: String, code: String) {
        launchMessageOperation(passwordResetOtpVerified = true) {
            repository.verifyPasswordResetOtp(email, code)
        }
    }

    fun resetPassword(email: String, code: String, password: String, confirmation: String) {
        launchMessageOperation(passwordReset = true) {
            repository.resetPassword(email, code, password, confirmation)
        }
    }

    fun clearAuthMessage() {
        val current = _authUiState.value
        _authUiState.value = AuthUiState(
            captchaConfigLoaded = current.captchaConfigLoaded,
            captchaEnabled = current.captchaEnabled,
            captchaSiteKey = current.captchaSiteKey,
            captchaOrigin = current.captchaOrigin,
            captchaConfigError = current.captchaConfigError,
            captchaUnavailable = current.captchaUnavailable,
            captchaConfigIncomplete = current.captchaConfigIncomplete,
            googleLoginEnabled = current.googleLoginEnabled,
            facebookLoginEnabled = current.facebookLoginEnabled
        )
    }

    fun showExternalAuthError(message: String) {
        _authUiState.value = _authUiState.value.copy(error = message)
    }

    fun updateProfileName(name: String): Boolean {
        val user = _currentUser.value ?: return false
        val normalizedName = name.trim()
        if (normalizedName.isBlank()) return false
        _currentUser.value = user.copy(name = normalizedName, fullName = normalizedName)
        return true
    }

    fun updateProfileImage(uri: String?): Boolean {
        val user = _currentUser.value ?: return false
        _currentUser.value = user.copy(profileImageUri = uri)
        return true
    }

    fun updateProfile(
        name: String,
        fullName: String,
        bio: String,
        educationLevel: String,
        school: String,
        gradeOrSemester: String,
        imageUri: String?
    ): Boolean {
        val user = _currentUser.value ?: return false
        val normalizedName = name.trim()
        if (normalizedName.isBlank() || normalizedName.length > 80) return false
        _currentUser.value = user.copy(
            name = normalizedName,
            fullName = fullName.trim(),
            bio = bio.trim(),
            educationLevel = educationLevel.trim(),
            school = school.trim(),
            gradeOrSemester = gradeOrSemester.trim(),
            profileImageUri = imageUri
        )
        return true
    }

    fun logout() {
        _currentUser.value = null
        _authState.value = AuthState.NotAuthenticated
        viewModelScope.launch {
            try {
                repository.logout()
                clearAuthMessage()
            } catch (exception: AuthApiException) {
                _authUiState.value = AuthUiState(error = exception.message ?: NETWORK_ERROR)
            } catch (exception: IOException) {
                _authUiState.value = AuthUiState(error = NETWORK_ERROR)
            } catch (exception: GeneralSecurityException) {
                _authUiState.value = AuthUiState(error = SECURE_STORAGE_ERROR)
            } catch (exception: SecurityException) {
                _authUiState.value = AuthUiState(error = SECURE_STORAGE_ERROR)
            } catch (exception: IllegalStateException) {
                _authUiState.value = AuthUiState(error = SECURE_STORAGE_ERROR)
            }
        }
    }

    private fun launchMessageOperation(
        registrationOtpSent: Boolean = false,
        registrationVerified: Boolean = false,
        passwordResetOtpSent: Boolean = false,
        passwordResetOtpVerified: Boolean = false,
        passwordReset: Boolean = false,
        operation: suspend () -> AuthOperationResult
    ) {
        launchOperation(
            operation = operation,
            onSuccess = { message ->
                _authUiState.value = _authUiState.value.copy(
                    message = message.message,
                    error = null,
                    isLoading = false,
                    registrationOtpSent = registrationOtpSent,
                    registrationVerified = registrationVerified,
                    passwordResetOtpSent = passwordResetOtpSent,
                    passwordResetOtpVerified = passwordResetOtpVerified,
                    passwordReset = passwordReset,
                    resendAfterSeconds = message.resendAfterSeconds
                )
            }
        )
    }

    private fun loginUsingProvider(operation: suspend () -> User) {
        launchOperation(
            operation = operation,
            onSuccess = { user ->
                clearAuthMessage()
                _currentUser.value = user
                _authState.value = AuthState.Authenticated
            }
        )
    }

    private fun <T> launchOperation(operation: suspend () -> T, onSuccess: (T) -> Unit) {
        if (_authUiState.value.isLoading) return
        _authUiState.value = _authUiState.value.copy(isLoading = true, error = null, message = null)

        viewModelScope.launch {
            try {
                onSuccess(operation())
            } catch (exception: CancellationException) {
                throw exception
            } catch (exception: AuthApiException) {
                _authUiState.value = _authUiState.value.copy(
                    error = exception.message ?: NETWORK_ERROR,
                    resendAfterSeconds = exception.retryAfterSeconds ?: _authUiState.value.resendAfterSeconds
                )
            } catch (exception: IOException) {
                _authUiState.value = _authUiState.value.copy(error = networkError(exception))
            } catch (exception: GeneralSecurityException) {
                _authUiState.value = _authUiState.value.copy(error = SECURE_STORAGE_ERROR)
            } catch (exception: SecurityException) {
                _authUiState.value = _authUiState.value.copy(error = SECURE_STORAGE_ERROR)
            } catch (exception: IllegalStateException) {
                _authUiState.value = _authUiState.value.copy(error = SECURE_STORAGE_ERROR)
            } catch (exception: JsonParseException) {
                _authUiState.value = _authUiState.value.copy(error = SERVER_RESPONSE_ERROR)
            } finally {
                if (_authUiState.value.isLoading) {
                    _authUiState.value = _authUiState.value.copy(isLoading = false)
                }
            }
        }
    }

    private fun networkError(exception: IOException): String {
        Log.w(AUTH_NETWORK_TAG, "Auth request failed: ${exception::class.java.simpleName}.")
        return when (exception) {
            is SocketTimeoutException -> "Server terlalu lama merespons. Coba lagi."
            is UnknownHostException -> "Alamat server tidak ditemukan. Periksa konfigurasi API."
            is ConnectException -> "Server tidak dapat dijangkau. Pastikan Laravel berjalan dan alamat API benar."
            else -> NETWORK_ERROR
        }
    }

    private fun finishRestoreWithError(message: String) {
        _currentUser.value = null
        _authState.value = AuthState.NotAuthenticated
        val current = _authUiState.value
        _authUiState.value = current.copy(error = message)
    }

    private companion object {
        const val NETWORK_ERROR = "Tidak dapat terhubung ke server. Periksa koneksi internet."
        const val SECURE_STORAGE_ERROR = "Penyimpanan sesi aman tidak dapat digunakan."
        const val SERVER_RESPONSE_ERROR = "Respons server tidak dapat dibaca."
        const val NETWORK_CONFIG_ERROR = "Server tidak dapat dihubungi. Periksa alamat API dan koneksi internet."
        const val CONFIG_RESPONSE_ERROR = "Format konfigurasi keamanan dari server tidak valid."
        const val AUTH_CONFIG_TAG = "MobileAuthConfig"
        const val AUTH_NETWORK_TAG = "MobileAuthNetwork"
    }
}

data class AuthUiState(
    val isLoading: Boolean = false,
    val error: String? = null,
    val message: String? = null,
    val registrationOtpSent: Boolean = false,
    val registrationVerified: Boolean = false,
    val passwordResetOtpSent: Boolean = false,
    val passwordResetOtpVerified: Boolean = false,
    val passwordReset: Boolean = false,
    val resendAfterSeconds: Int = 0,
    val captchaConfigLoaded: Boolean = false,
    val captchaEnabled: Boolean = false,
    val captchaSiteKey: String? = null,
    val captchaOrigin: String? = null,
    val captchaConfigError: String? = null,
    val captchaUnavailable: Boolean = false,
    val captchaConfigIncomplete: Boolean = false,
    val googleLoginEnabled: Boolean = false,
    val facebookLoginEnabled: Boolean = false
)

sealed class AuthState {
    object Checking : AuthState()
    object NotAuthenticated : AuthState()
    object Authenticated : AuthState()
}
