package com.example.studymate.viewmodel

import androidx.lifecycle.ViewModelStore
import com.example.studymate.model.Note
import com.example.studymate.model.Schedule
import com.example.studymate.network.ApiPaginatedResponse
import com.example.studymate.network.ApiPagination
import com.example.studymate.network.ApiService
import com.example.studymate.network.AuthApiResponse
import com.example.studymate.network.AuthRequest
import com.example.studymate.network.BannerApiItem
import com.example.studymate.network.BannerApiResponse
import com.example.studymate.network.BimbelApiItem
import com.example.studymate.network.BimbelRegionApiItem
import com.example.studymate.network.BimbelRegionApiResponse
import com.example.studymate.network.CaptchaConfigDto
import com.example.studymate.network.NewsApiItem
import com.example.studymate.network.VideoApiItem
import com.google.gson.Gson
import com.google.gson.reflect.TypeToken
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.ExperimentalCoroutinesApi
import kotlinx.coroutines.runBlocking
import kotlinx.coroutines.test.StandardTestDispatcher
import kotlinx.coroutines.test.advanceUntilIdle
import kotlinx.coroutines.test.resetMain
import kotlinx.coroutines.test.runTest
import kotlinx.coroutines.test.setMain
import org.junit.Assert.assertEquals
import org.junit.Assert.assertFalse
import org.junit.Assert.assertNotNull
import org.junit.Assert.assertNull
import org.junit.Assert.assertTrue
import org.junit.Test
import retrofit2.Response
import java.io.IOException

class DashboardApiRepositoryTest {
    @Test
    fun newsResponseParsesSnakeCaseFieldsAndPagination() {
        val json = """
            {
              "success": true,
              "data": [{
                "id": 21,
                "title": "Berita API",
                "summary": "Ringkasan dari API",
                "category": "Pendidikan",
                "thumbnail_url": "https://example.test/news.jpg",
                "source_name": "Sumber",
                "source_url": "https://example.test/article"
              }],
              "pagination": {
                "current_page": 1,
                "last_page": 2,
                "per_page": 100,
                "total": 101
              }
            }
        """.trimIndent()

        val type = object : TypeToken<ApiPaginatedResponse<NewsApiItem>>() {}.type
        val response: ApiPaginatedResponse<NewsApiItem> = Gson().fromJson(json, type)

        assertEquals(21, response.data.single().id)
        assertEquals("https://example.test/news.jpg", response.data.single().thumbnailUrl)
        assertEquals("Sumber", response.data.single().sourceName)
        assertEquals(2, response.pagination.lastPage)
        assertEquals(100, response.pagination.perPage)
    }

    @Test
    fun videoResponseParsesSnakeCaseFieldsAndNullableSubject() {
        val json = """
            {
              "success": true,
              "data": [{
                "id": 31,
                "title": "Materi API",
                "youtube_title": "Judul YouTube",
                "youtube_video_id": "video123456",
                "youtube_url": "https://www.youtube.com/watch?v=video123456",
                "education_level": "Universitas",
                "subject": null,
                "thumbnail_url": "https://example.test/video.jpg",
                "availability_status": "available"
              }],
              "pagination": {
                "current_page": 1,
                "last_page": 1,
                "per_page": 100,
                "total": 1
              }
            }
        """.trimIndent()

        val type = object : TypeToken<ApiPaginatedResponse<VideoApiItem>>() {}.type
        val response: ApiPaginatedResponse<VideoApiItem> = Gson().fromJson(json, type)
        val video = response.data.single()

        assertEquals(31, video.id)
        assertEquals("video123456", video.youtubeVideoId)
        assertEquals("https://example.test/video.jpg", video.thumbnailUrl)
        assertNull(video.subject)
        assertEquals(1, response.pagination.lastPage)
    }

    @Test
    fun bimbelResponseParsesNullableFieldsAndEducationLevels() {
        val json = """
            {
              "success": true,
              "data": [{
                "id": 41,
                "name": "Bimbel API",
                "category": "hybrid",
                "description": "Deskripsi dari API",
                "logo_url": "https://example.test/logo.jpg",
                "poster_url": null,
                "province": "Jawa Barat",
                "city": "Bandung",
                "address": "Alamat API",
                "phone": null,
                "email": null,
                "website_url": null,
                "google_maps_url": null,
                "minimum_price": null,
                "maximum_price": 250,
                "education_levels": ["Universitas", "SMA"]
              }],
              "pagination": {
                "current_page": 1,
                "last_page": 1,
                "per_page": 100,
                "total": 1
              }
            }
        """.trimIndent()

        val type = object : TypeToken<ApiPaginatedResponse<BimbelApiItem>>() {}.type
        val response: ApiPaginatedResponse<BimbelApiItem> = Gson().fromJson(json, type)
        val bimbel = response.data.single().toTutoringCenter()

        assertEquals(41, bimbel.id)
        assertEquals("hybrid", bimbel.modality)
        assertEquals("Kuliah/SMA", bimbel.educationLevel)
        assertEquals("Hingga Rp250.000", bimbel.sampleFee)
        assertNull(bimbel.contactNumber)
        assertNull(bimbel.posterUrl)
    }

    @Test
    fun bimbelPricesAreConvertedFromThousandsAndFormattedWithIndonesianSeparators() {
        assertEquals("Rp20.000", bimbelItem(1, "SD", 20, 20).toTutoringCenter().sampleFee)
        assertEquals("Rp55.000 – Rp100.000", bimbelItem(2, "SMP", 55, 100).toTutoringCenter().sampleFee)
        assertEquals("Mulai Rp100.000", bimbelItem(3, "SMA", 100, null).toTutoringCenter().sampleFee)
        assertEquals("Hingga Rp150.000", bimbelItem(4, "SMK", null, 150).toTutoringCenter().sampleFee)
        assertEquals("Rp0", bimbelItem(5, "SD", 0, 0).toTutoringCenter().sampleFee)
        assertEquals(
            "Rp55.000 – Rp100.000",
            bimbelItem(6, "SD", 100, 55).toTutoringCenter().sampleFee
        )
        assertNull(bimbelItem(7, "SD").toTutoringCenter().sampleFee)
    }

    @Test
    fun repositoryAggregatesServerPagesAndMapsVideoNullablesAndEducationLevel() = runBlocking {
        val api = FakeApiService(
            newsPages = mapOf(
                1 to newsPage(1, 2, listOf(newsItem(1))),
                2 to newsPage(2, 2, listOf(newsItem(2)))
            ),
            videoPages = mapOf(
                1 to videoPage(
                    1,
                    1,
                    listOf(
                        VideoApiItem(
                            id = 31,
                            title = "Video API",
                            youtubeTitle = "Judul YouTube",
                            youtubeVideoId = "video123456",
                            youtubeUrl = "https://www.youtube.com/watch?v=video123456",
                            educationLevel = "Universitas",
                            subject = null,
                            thumbnailUrl = "https://example.test/video.jpg",
                            availabilityStatus = "available"
                        )
                    )
                )
            )
        )
        val repository = ApiDashboardRepository(api)

        val news = repository.fetchNews()
        val videos = repository.fetchLearningVideos()
        val video = videos.single()

        assertEquals(listOf(1, 2), news.map { it.id })
        assertEquals(listOf(1, 2), api.requestedNewsPages)
        assertEquals(listOf(100, 100), api.requestedNewsPageSizes)
        assertNull(news.first().content)
        assertNull(news.first().publishedAt)
        assertEquals("Kuliah", video.educationLevel)
        assertNull(video.subject)
        assertEquals("https://example.test/video.jpg", video.thumbnailUrl)
        assertEquals("https://www.youtube.com/watch?v=video123456", video.videoUrl)
        assertEquals("Judul YouTube", video.title)
        assertNull(video.duration)
        assertNull(video.description)
    }

    @Test
    fun videoMapperDoesNotUseInternalTitleWhenYoutubeTitleIsBlank() {
        val video = videoItem(31).copy(title = "Nama internal", youtubeTitle = "  ")
            .toDashboardLearningVideo()

        assertEquals("Judul video belum tersedia", video.title)
    }

    @Test
    fun repositoryAggregatesBimbelPagesAndMapsApiFields() = runBlocking {
        val api = FakeApiService(
            bimbelPages = mapOf(
                1 to bimbelPage(1, 2, listOf(bimbelItem(41, "Universitas"))),
                2 to bimbelPage(2, 2, listOf(bimbelItem(42, "SMA")))
            )
        )

        val centers = ApiDashboardRepository(api).fetchTutoringCenters()

        assertEquals(listOf(41, 42), centers.map { it.id })
        assertEquals(listOf(1, 2), api.requestedBimbelPages)
        assertEquals("Kuliah", centers.first().educationLevel)
        assertEquals("Online", centers.first().categoryLabel)
        assertEquals("https://example.test/poster.jpg", centers.first().posterUrl)
        assertEquals("https://maps.google.test/place", centers.first().googleMapsUrl)
    }

    @Test
    fun repositoryLoadsProvincesAndProvinceSpecificCitiesFromBackend() = runBlocking {
        val api = FakeApiService(
            provinces = BimbelRegionApiResponse(
                success = true,
                data = listOf(
                    BimbelRegionApiItem("32", "Jawa Barat"),
                    BimbelRegionApiItem("35", "Jawa Timur")
                )
            ),
            regencies = mapOf(
                "32" to BimbelRegionApiResponse(
                    success = true,
                    data = listOf(BimbelRegionApiItem("3204", "Kabupaten Bandung"))
                )
            )
        )
        val repository = ApiDashboardRepository(api)

        assertEquals(
            listOf(TutoringProvince("32", "Jawa Barat"), TutoringProvince("35", "Jawa Timur")),
            repository.fetchTutoringProvinces()
        )
        assertEquals(listOf("Kabupaten Bandung"), repository.fetchTutoringCities("32"))
        assertEquals(listOf("32"), api.requestedRegencyProvinceCodes)
    }

    @Test
    fun repositoryPreservesBannerOrderingAndTargets() = runBlocking {
        val api = FakeApiService(
            banners = BannerApiResponse(
                success = true,
                banners = listOf(
                    bannerItem(id = 9, position = "popup", displayOrder = 2, targetType = "external"),
                    bannerItem(id = 4, position = "home", displayOrder = 1, targetType = "news", targetId = 42)
                )
            )
        )

        val banners = ApiDashboardRepository(api).fetchBanners()

        assertEquals(listOf(4, 9), banners.map { it.id })
        assertEquals("news_detail/42", banners.first().destination)
        assertEquals("popup", banners.last().position)
    }

    @OptIn(ExperimentalCoroutinesApi::class)
    @Test
    fun refreshFailureRetainsLastSuccessfulContentAndEmptySuccessReplacesSamples() = runTest {
        Dispatchers.setMain(StandardTestDispatcher(testScheduler))
        val store = ViewModelStore()
        try {
            val api = FakeApiService(
                newsPages = mapOf(1 to newsPage(1, 1, listOf(newsItem(21)))),
                videoPages = mapOf(1 to videoPage(1, 1, listOf(videoItem(31)))),
                bimbelPages = mapOf(1 to bimbelPage(1, 1, listOf(bimbelItem(41, "SMA"))))
            )
            val viewModel = DashboardViewModel(ApiDashboardRepository(api))
            store.put("dashboard", viewModel)
            advanceUntilIdle()

            assertEquals(listOf(21), viewModel.news.map { it.id })
            assertTrue(viewModel.newsState.value.loadedFromApi)
            assertEquals(listOf(31), viewModel.learningVideos.map { it.id })
            assertEquals(listOf(41), viewModel.tutoringCenters.map { it.id })
            assertTrue(viewModel.tutoringCentersState.value.loadedFromApi)

            api.newsFailurePage = 1
            viewModel.refreshPublicContent()
            advanceUntilIdle()

            assertEquals(listOf(21), viewModel.newsState.value.items.map { it.id })
            assertNotNull(viewModel.newsState.value.errorMessage)
            assertFalse(viewModel.newsState.value.isLoading)

            api.bimbelFailurePage = 1
            viewModel.refreshPublicContent()
            advanceUntilIdle()

            assertEquals(listOf(41), viewModel.tutoringCentersState.value.items.map { it.id })
            assertNotNull(viewModel.tutoringCentersState.value.errorMessage)

            api.bimbelFailurePage = null
            api.newsFailurePage = null
            api.newsPages = mapOf(1 to newsPage(1, 1, emptyList()))
            viewModel.refreshPublicContent()
            advanceUntilIdle()

            assertTrue(viewModel.newsState.value.items.isEmpty())
            assertTrue(viewModel.newsState.value.loadedFromApi)
            assertNull(viewModel.newsState.value.errorMessage)
        } finally {
            store.clear()
            Dispatchers.resetMain()
        }
    }

    @Test
    fun invalidPaginationStopsBeforeRequestingAnUnboundedNumberOfPages() = runBlocking {
        val api = FakeApiService(
            newsPages = mapOf(1 to newsPage(1, 1_001, listOf(newsItem(1))))
        )
        var failed = false
        try {
            ApiDashboardRepository(api).fetchNews()
        } catch (_: IllegalStateException) {
            failed = true
        }

        assertTrue(failed)
        assertEquals(listOf(1), api.requestedNewsPages)
    }

    private class FakeApiService(
        var banners: BannerApiResponse = BannerApiResponse(true, emptyList()),
        var newsPages: Map<Int, ApiPaginatedResponse<NewsApiItem>> = emptyMap(),
        var videoPages: Map<Int, ApiPaginatedResponse<VideoApiItem>> = emptyMap(),
        var bimbelPages: Map<Int, ApiPaginatedResponse<BimbelApiItem>> =
            mapOf(1 to ApiPaginatedResponse(true, emptyList(), ApiPagination(1, 1, 100, 0))),
        var provinces: BimbelRegionApiResponse = BimbelRegionApiResponse(true, emptyList()),
        var regencies: Map<String, BimbelRegionApiResponse> = emptyMap()
    ) : ApiService {
        val requestedNewsPages = mutableListOf<Int>()
        val requestedNewsPageSizes = mutableListOf<Int>()
        val requestedBimbelPages = mutableListOf<Int>()
        val requestedRegencyProvinceCodes = mutableListOf<String>()
        var newsFailurePage: Int? = null
        var bimbelFailurePage: Int? = null

        override suspend fun getCaptchaConfig(): Response<CaptchaConfigDto> =
            error("Auth endpoints are not used in dashboard tests.")

        override suspend fun requestRegistrationOtp(request: AuthRequest): Response<AuthApiResponse> =
            error("Auth endpoints are not used in dashboard tests.")

        override suspend fun verifyRegistrationOtp(request: AuthRequest): Response<AuthApiResponse> =
            error("Auth endpoints are not used in dashboard tests.")

        override suspend fun login(request: AuthRequest): Response<AuthApiResponse> =
            error("Auth endpoints are not used in dashboard tests.")

        override suspend fun loginWithGoogle(request: AuthRequest): Response<AuthApiResponse> =
            error("Auth endpoints are not used in dashboard tests.")

        override suspend fun loginWithFacebook(request: AuthRequest): Response<AuthApiResponse> =
            error("Auth endpoints are not used in dashboard tests.")

        override suspend fun requestPasswordResetOtp(request: AuthRequest): Response<AuthApiResponse> =
            error("Auth endpoints are not used in dashboard tests.")

        override suspend fun verifyPasswordResetOtp(request: AuthRequest): Response<AuthApiResponse> =
            error("Auth endpoints are not used in dashboard tests.")

        override suspend fun resetPassword(request: AuthRequest): Response<AuthApiResponse> =
            error("Auth endpoints are not used in dashboard tests.")

        override suspend fun currentUser(): Response<AuthApiResponse> =
            error("Auth endpoints are not used in dashboard tests.")

        override suspend fun logout(authorization: String): Response<AuthApiResponse> =
            error("Auth endpoints are not used in dashboard tests.")

        override suspend fun getSchedules(): Response<List<Schedule>> = Response.success(emptyList())

        override suspend fun getNotes(): List<Note> = emptyList()

        override suspend fun getBanners(): BannerApiResponse = banners

        override suspend fun getNews(page: Int, perPage: Int): ApiPaginatedResponse<NewsApiItem> {
            requestedNewsPages += page
            requestedNewsPageSizes += perPage
            if (newsFailurePage == page) throw IOException("fixture network error")
            return newsPages[page] ?: error("No news fixture for page $page")
        }

        override suspend fun getVideos(page: Int, perPage: Int): ApiPaginatedResponse<VideoApiItem> =
            videoPages[page] ?: error("No video fixture for page $page")

        override suspend fun getBimbels(page: Int, perPage: Int): ApiPaginatedResponse<BimbelApiItem> {
            requestedBimbelPages += page
            if (bimbelFailurePage == page) throw IOException("fixture network error")
            return bimbelPages[page] ?: error("No Bimbel fixture for page $page")
        }

        override suspend fun getBimbelProvinces(): BimbelRegionApiResponse = provinces

        override suspend fun getBimbelRegencies(provinceCode: String): BimbelRegionApiResponse {
            requestedRegencyProvinceCodes += provinceCode
            return regencies[provinceCode] ?: error("No region fixture for province $provinceCode")
        }
    }

    private fun newsPage(
        currentPage: Int,
        lastPage: Int,
        items: List<NewsApiItem>
    ) = ApiPaginatedResponse(
        success = true,
        data = items,
        pagination = ApiPagination(currentPage, lastPage, 100, items.size)
    )

    private fun videoPage(
        currentPage: Int,
        lastPage: Int,
        items: List<VideoApiItem>
    ) = ApiPaginatedResponse(
        success = true,
        data = items,
        pagination = ApiPagination(currentPage, lastPage, 100, items.size)
    )

    private fun bimbelPage(
        currentPage: Int,
        lastPage: Int,
        items: List<BimbelApiItem>
    ) = ApiPaginatedResponse(
        success = true,
        data = items,
        pagination = ApiPagination(currentPage, lastPage, 100, items.size)
    )

    private fun newsItem(id: Int) = NewsApiItem(
        id = id,
        title = "Berita $id",
        summary = "Ringkasan $id",
        category = "Pendidikan",
        thumbnailUrl = null,
        sourceName = null,
        sourceUrl = null
    )

    private fun videoItem(id: Int) = VideoApiItem(
        id = id,
        title = "Video $id",
        youtubeTitle = null,
        youtubeVideoId = "youtube$id",
        youtubeUrl = "https://www.youtube.com/watch?v=youtube$id",
        educationLevel = "SMA",
        subject = "Matematika",
        thumbnailUrl = null,
        availabilityStatus = "available"
    )

    private fun bimbelItem(
        id: Int,
        educationLevel: String,
        minimumPrice: Long? = null,
        maximumPrice: Long? = null
    ) = BimbelApiItem(
        id = id,
        name = "Bimbel $id",
        category = "online",
        description = "Deskripsi $id",
        logoUrl = "https://example.test/logo$id.jpg",
        posterUrl = "https://example.test/poster.jpg",
        province = "Jawa Barat",
        city = "Bandung",
        address = "Alamat $id",
        phone = null,
        email = null,
        websiteUrl = null,
        googleMapsUrl = "https://maps.google.test/place",
        minimumPrice = minimumPrice,
        maximumPrice = maximumPrice,
        educationLevels = listOf(educationLevel)
    )

    private fun bannerItem(
        id: Int,
        position: String,
        displayOrder: Int,
        targetType: String,
        targetId: Int? = null
    ) = BannerApiItem(
        id = id,
        title = "Banner $id",
        image_url = null,
        position = position,
        display_order = displayOrder,
        target_type = targetType,
        target_id = targetId,
        target_url = null
    )
}
