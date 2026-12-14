package com.example.studymate.network

import com.example.studymate.model.Schedule
import com.example.studymate.model.Note
import retrofit2.Response
import retrofit2.http.GET
import retrofit2.http.Body
import retrofit2.http.Header
import retrofit2.http.POST
import retrofit2.http.Path
import retrofit2.http.Query

// Retrofit interface defining API endpoints.
// Uses suspend functions so callers can use Kotlin coroutines.
interface ApiService {
    @GET("auth/captcha/config")
    suspend fun getCaptchaConfig(): Response<CaptchaConfigDto>

    @POST("auth/register/request-otp")
    suspend fun requestRegistrationOtp(@Body request: AuthRequest): Response<AuthApiResponse>

    @POST("auth/register/verify-otp")
    suspend fun verifyRegistrationOtp(@Body request: AuthRequest): Response<AuthApiResponse>

    @POST("auth/login")
    suspend fun login(@Body request: AuthRequest): Response<AuthApiResponse>

    @POST("auth/google")
    suspend fun loginWithGoogle(@Body request: AuthRequest): Response<AuthApiResponse>

    @POST("auth/facebook")
    suspend fun loginWithFacebook(@Body request: AuthRequest): Response<AuthApiResponse>

    @POST("auth/password/request-otp")
    suspend fun requestPasswordResetOtp(@Body request: AuthRequest): Response<AuthApiResponse>

    @POST("auth/password/verify-otp")
    suspend fun verifyPasswordResetOtp(@Body request: AuthRequest): Response<AuthApiResponse>

    @POST("auth/password/reset")
    suspend fun resetPassword(@Body request: AuthRequest): Response<AuthApiResponse>

    @GET("auth/me")
    suspend fun currentUser(): Response<AuthApiResponse>

    @POST("auth/logout")
    suspend fun logout(@Header("Authorization") authorization: String): Response<AuthApiResponse>

    // GET /api/schedules -> returns a Response-wrapped list of Schedule objects
    @GET("schedules")
    suspend fun getSchedules(): Response<List<Schedule>>

    // GET /api/notes -> returns a list of Note objects directly.
    // Note: this endpoint returns the JSON array body and will throw
    // an exception for non-2xx responses which is handled by the ViewModel.
    @GET("notes")
    suspend fun getNotes(): List<Note>

    @GET("banners")
    suspend fun getBanners(): BannerApiResponse

    @GET("news")
    suspend fun getNews(
        @Query("page") page: Int,
        @Query("per_page") perPage: Int
    ): ApiPaginatedResponse<NewsApiItem>

    @GET("videos")
    suspend fun getVideos(
        @Query("page") page: Int,
        @Query("per_page") perPage: Int
    ): ApiPaginatedResponse<VideoApiItem>

    @GET("bimbels")
    suspend fun getBimbels(
        @Query("page") page: Int,
        @Query("per_page") perPage: Int
    ): ApiPaginatedResponse<BimbelApiItem>

    @GET("bimbel-regions/provinces")
    suspend fun getBimbelProvinces(): BimbelRegionApiResponse

    @GET("bimbel-regions/provinces/{provinceCode}/regencies")
    suspend fun getBimbelRegencies(
        @Path("provinceCode") provinceCode: String
    ): BimbelRegionApiResponse
}

data class BannerApiResponse(
    val success: Boolean,
    val banners: List<BannerApiItem>
)

data class BannerApiItem(
    val id: Int,
    val title: String,
    val image_url: String?,
    val position: String,
    val display_order: Int,
    val target_type: String?,
    val target_id: Int?,
    val target_url: String?
)
