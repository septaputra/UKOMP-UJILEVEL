package com.example.studymate.network

import com.google.gson.annotations.SerializedName

data class AuthRequest(
    val email: String,
    val password: String? = null,
    @SerializedName("full_name") val fullName: String? = null,
    @SerializedName("education_level") val educationLevel: String? = null,
    val gender: String? = null,
    @SerializedName("password_confirmation") val passwordConfirmation: String? = null,
    val code: String? = null,
    @SerializedName("captcha_token") val captchaToken: String? = null,
    @SerializedName("id_token") val idToken: String? = null,
    @SerializedName("access_token") val accessToken: String? = null
)

data class AuthApiResponse(
    val message: String? = null,
    val token: String? = null,
    val token_type: String? = null,
    val expires_at: String? = null,
    @SerializedName("resend_after_seconds") val resendAfterSeconds: Int? = null,
    val user: AuthUserDto? = null
)

data class AuthUserDto(
    val id: Long,
    @SerializedName("full_name") val fullName: String,
    val email: String,
    val role: String,
    val status: String,
    @SerializedName("email_verified_at") val emailVerifiedAt: String? = null
)

data class AuthApiError(
    val message: String? = null,
    val errors: Map<String, List<String>>? = null,
    @SerializedName("retry_after_seconds") val retryAfterSeconds: Int? = null,
    @SerializedName("resend_after_seconds") val resendAfterSeconds: Int? = null
)

data class CaptchaConfigDto(
    val enabled: Boolean = false,
    val configured: Boolean = false,
    val provider: String? = null,
    @SerializedName("site_key") val siteKey: String? = null,
    val origin: String? = null,
    @SerializedName("google_enabled") val googleEnabled: Boolean = false,
    @SerializedName("facebook_enabled") val facebookEnabled: Boolean = false
)

data class AuthOperationResult(
    val message: String,
    val resendAfterSeconds: Int
)
