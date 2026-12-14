package com.example.studymate.network

import com.google.gson.annotations.SerializedName

data class ApiPagination(
    @SerializedName("current_page") val currentPage: Int,
    @SerializedName("last_page") val lastPage: Int,
    @SerializedName("per_page") val perPage: Int,
    val total: Int
)

data class ApiPaginatedResponse<T>(
    val success: Boolean,
    val data: List<T>,
    val pagination: ApiPagination
)

data class NewsApiItem(
    val id: Int,
    val title: String?,
    val summary: String?,
    val category: String?,
    @SerializedName("thumbnail_url") val thumbnailUrl: String?,
    @SerializedName("source_name") val sourceName: String?,
    @SerializedName("source_url") val sourceUrl: String?
)

data class VideoApiItem(
    val id: Int,
    val title: String,
    @SerializedName("youtube_title") val youtubeTitle: String?,
    @SerializedName("youtube_video_id") val youtubeVideoId: String,
    @SerializedName("youtube_url") val youtubeUrl: String,
    @SerializedName("education_level") val educationLevel: String,
    val subject: String?,
    @SerializedName("thumbnail_url") val thumbnailUrl: String?,
    @SerializedName("availability_status") val availabilityStatus: String?
)

data class BimbelApiItem(
    val id: Int,
    val name: String,
    val category: String,
    val description: String?,
    @SerializedName("logo_url") val logoUrl: String?,
    @SerializedName("poster_url") val posterUrl: String?,
    val province: String,
    val city: String,
    val address: String,
    val phone: String?,
    val email: String?,
    @SerializedName("website_url") val websiteUrl: String?,
    @SerializedName("google_maps_url") val googleMapsUrl: String?,
    @SerializedName("minimum_price") val minimumPrice: Long?,
    @SerializedName("maximum_price") val maximumPrice: Long?,
    @SerializedName("education_levels") val educationLevels: List<String>?
)

data class BimbelRegionApiResponse(
    val success: Boolean,
    val data: List<BimbelRegionApiItem>
)

data class BimbelRegionApiItem(
    val code: String,
    val name: String
)
