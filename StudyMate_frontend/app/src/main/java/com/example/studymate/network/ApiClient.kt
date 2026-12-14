package com.example.studymate.network

import com.example.studymate.BuildConfig
import okhttp3.OkHttpClient
import retrofit2.Retrofit
import retrofit2.converter.gson.GsonConverterFactory

// Singleton object providing a configured Retrofit instance and ApiService
object ApiClient {
    private val retrofit: Retrofit = Retrofit.Builder()
        .baseUrl(BuildConfig.API_BASE_URL)
        .client(
            OkHttpClient.Builder()
                .addInterceptor { chain ->
                    val token = AuthTokenStore.token()
                    val request = chain.request().newBuilder().apply {
                        if (!token.isNullOrBlank() && chain.request().header("Authorization") == null) {
                            header("Authorization", "Bearer $token")
                        }
                    }.build()
                    val response = chain.proceed(request)
                    if (response.code == 401 && !token.isNullOrBlank()) {
                        AuthTokenStore.invalidateIfMatches(token)
                    }
                    response
                }
                .build()
        )
        .addConverterFactory(GsonConverterFactory.create())
        .build()

    // Expose the ApiService for the app to use
    val apiService: ApiService = retrofit.create(ApiService::class.java)
}
