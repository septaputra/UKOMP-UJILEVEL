package com.example.studymate.network

import com.example.studymate.model.User
import com.google.gson.Gson
import com.google.gson.JsonParseException
import retrofit2.Response

interface AuthRepository {
    suspend fun captchaConfig(): CaptchaConfigDto
    suspend fun restoreSession(): User?
    suspend fun login(email: String, password: String, captchaToken: String?): User
    suspend fun loginWithGoogle(idToken: String, captchaToken: String?): User
    suspend fun loginWithFacebook(accessToken: String, captchaToken: String?): User
    suspend fun requestRegistrationOtp(
        name: String,
        email: String,
        educationLevel: String,
        gender: String,
        password: String,
        confirmation: String,
        captchaToken: String?
    ): AuthOperationResult
    suspend fun verifyRegistrationOtp(email: String, code: String): AuthOperationResult
    suspend fun requestPasswordResetOtp(email: String, captchaToken: String?): AuthOperationResult
    suspend fun verifyPasswordResetOtp(email: String, code: String): AuthOperationResult
    suspend fun resetPassword(email: String, code: String, password: String, confirmation: String): AuthOperationResult
    suspend fun logout()
}

class RemoteAuthRepository(
    private val api: ApiService = ApiClient.apiService
) : AuthRepository {
    override suspend fun captchaConfig(): CaptchaConfigDto =
        api.getCaptchaConfig().let { response ->
            if (!response.isSuccessful) {
                val detail = try {
                    response.errorBody()?.string()?.let { Gson().fromJson(it, AuthApiError::class.java) }
                } catch (_: JsonParseException) {
                    null
                }
                throw AuthApiException(
                    if (response.code() >= 500 && response.code() != 503) {
                        "Terjadi kesalahan pada server. Coba lagi nanti."
                    } else {
                        detail?.message ?: "Server tidak dapat memuat konfigurasi CAPTCHA (HTTP ${response.code()})."
                    },
                    response.code()
                )
            }
            response.body() ?: throw AuthApiException("Respons konfigurasi CAPTCHA kosong.", response.code())
        }

    override suspend fun restoreSession(): User? {
        if (AuthTokenStore.token().isNullOrBlank()) return null

        val response = api.currentUser()
        if (response.code() == 401) {
            AuthTokenStore.clear()
            return null
        }

        val body = response.requireBody()
        return body.user?.toUser()
            ?: throw AuthApiException("Respons akun dari server tidak lengkap.")
    }

    override suspend fun login(email: String, password: String, captchaToken: String?): User {
        val response = api.login(
            AuthRequest(email = email, password = password, captchaToken = captchaToken)
        )
        return acceptLoginResponse(response)
    }

    override suspend fun loginWithGoogle(idToken: String, captchaToken: String?): User =
        acceptLoginResponse(
            api.loginWithGoogle(AuthRequest(email = "", idToken = idToken, captchaToken = captchaToken))
        )

    override suspend fun loginWithFacebook(accessToken: String, captchaToken: String?): User =
        acceptLoginResponse(
            api.loginWithFacebook(
                AuthRequest(email = "", accessToken = accessToken, captchaToken = captchaToken)
            )
        )

    private fun acceptLoginResponse(response: Response<AuthApiResponse>): User {
        val body = response.requireBody()
        val token = body.token?.takeIf(String::isNotBlank)
            ?: throw AuthApiException("Server tidak mengembalikan token sesi.")
        val user = body.user?.toUser()
            ?: throw AuthApiException("Respons akun dari server tidak lengkap.")

        AuthTokenStore.save(token)
        return user
    }

    override suspend fun requestRegistrationOtp(
        name: String,
        email: String,
        educationLevel: String,
        gender: String,
        password: String,
        confirmation: String,
        captchaToken: String?
    ): AuthOperationResult = api.requestRegistrationOtp(
        AuthRequest(
            fullName = name.trim(),
            email = email.trim(),
            educationLevel = educationLevel,
            gender = gender,
            password = password,
            passwordConfirmation = confirmation,
            captchaToken = captchaToken
        )
    ).requireBody().toOperationResult()

    override suspend fun verifyRegistrationOtp(email: String, code: String): AuthOperationResult =
        api.verifyRegistrationOtp(AuthRequest(email = email.trim(), code = code.trim()))
            .requireBody().toOperationResult()

    override suspend fun requestPasswordResetOtp(email: String, captchaToken: String?): AuthOperationResult =
        api.requestPasswordResetOtp(
            AuthRequest(email = email.trim(), captchaToken = captchaToken)
        ).requireBody().toOperationResult()

    override suspend fun verifyPasswordResetOtp(email: String, code: String): AuthOperationResult =
        api.verifyPasswordResetOtp(AuthRequest(email = email.trim(), code = code.trim()))
            .requireBody().toOperationResult()

    override suspend fun resetPassword(
        email: String,
        code: String,
        password: String,
        confirmation: String
    ): AuthOperationResult = api.resetPassword(
        AuthRequest(
            email = email.trim(),
            code = code.trim(),
            password = password,
            passwordConfirmation = confirmation
        )
    ).requireBody().toOperationResult()

    override suspend fun logout() {
        val token = AuthTokenStore.token() ?: return
        try {
            api.logout("Bearer $token").requireBody()
        } finally {
            AuthTokenStore.clearIfMatches(token)
        }
    }

    private fun AuthUserDto.toUser(): User = User(
        id = id.toString(),
        name = fullName,
        email = email,
        fullName = fullName
    )

    private fun AuthApiResponse.toOperationResult() = AuthOperationResult(
        message = message.orEmpty(),
        resendAfterSeconds = resendAfterSeconds ?: 0
    )

    private fun Response<AuthApiResponse>.requireBody(): AuthApiResponse {
        if (!isSuccessful) {
            val detail = try {
                errorBody()?.string()?.let { Gson().fromJson(it, AuthApiError::class.java) }
            } catch (_: JsonParseException) {
                null
            }
            val message = when {
                code() >= 500 && code() != 503 -> "Terjadi kesalahan pada server. Coba lagi nanti."
                else -> detail?.errors?.values?.firstOrNull()?.firstOrNull()
                    ?: detail?.message
                    ?: "Permintaan gagal. Coba lagi."
            }
            throw AuthApiException(
                if (message == "Verifikasi CAPTCHA gagal. Coba lagi.") {
                    "Verifikasi keamanan diperlukan atau belum valid. Selesaikan CAPTCHA jika diminta, lalu coba lagi."
                } else {
                    message
                },
                code(),
                detail?.resendAfterSeconds ?: detail?.retryAfterSeconds
            )
        }

        return body() ?: throw AuthApiException("Server mengembalikan respons kosong.", code())
    }
}

class AuthApiException(
    message: String,
    val statusCode: Int? = null,
    val retryAfterSeconds: Int? = null
) : Exception(message)
