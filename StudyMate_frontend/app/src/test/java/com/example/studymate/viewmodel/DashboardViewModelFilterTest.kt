package com.example.studymate.viewmodel

import androidx.lifecycle.ViewModelStore
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.ExperimentalCoroutinesApi
import kotlinx.coroutines.test.StandardTestDispatcher
import kotlinx.coroutines.test.TestDispatcher
import kotlinx.coroutines.test.resetMain
import kotlinx.coroutines.test.setMain
import org.junit.Assert.assertEquals
import org.junit.After
import org.junit.Before
import org.junit.Test

@OptIn(ExperimentalCoroutinesApi::class)
class DashboardViewModelFilterTest {
    private lateinit var viewModel: DashboardViewModel
    private lateinit var viewModelStore: ViewModelStore
    private lateinit var testDispatcher: TestDispatcher

    @Before
    fun setUp() {
        testDispatcher = StandardTestDispatcher()
        Dispatchers.setMain(testDispatcher)
        viewModelStore = ViewModelStore()
        viewModel = DashboardViewModel(InMemoryDashboardRepository())
        viewModelStore.put("dashboard", viewModel)
    }

    @After
    fun tearDown() {
        viewModelStore.clear()
        Dispatchers.resetMain()
    }

    @Test
    fun learningVideoSearchAndFiltersAreCombined() {
        val result = viewModel.filterLearningVideos(
            query = "Integral",
            educationLevel = "SMA",
            subject = "Matematika"
        )

        assertEquals(listOf(1), result.map { it.id })
        assertEquals(
            emptyList<Int>(),
            viewModel.filterLearningVideos("Integral", "SMA", "Fisika dan Kimia").map { it.id }
        )
    }

    @Test
    fun learningVideoLevelMatchesCombinedLevelValues() {
        val result = viewModel.filterLearningVideos(
            query = "",
            educationLevel = "SMP",
            subject = "Bahasa Inggris"
        )

        assertEquals(listOf(4), result.map { it.id })
    }

    @Test
    fun learningVideoMultiSelectMatchesAnySelectedSubject() {
        val result = viewModel.filterLearningVideos(
            query = "",
            educationLevel = "SMA",
            subjects = setOf("Matematika", "Fisika")
        )

        assertEquals(listOf(1, 2), result.map { it.id })
    }

    @Test
    fun manuallyEnteredSubjectMatchesPartialSubjectName() {
        val result = viewModel.filterLearningVideos(
            query = "",
            educationLevel = "SMA",
            subjects = setOf("biol")
        )

        assertEquals(listOf(3), result.map { it.id })
    }

    @Test
    fun tutoringFiltersCombineQueryProvinceLocationAndEducationLevel() {
        val centers = listOf(
            TutoringCenter(
                id = 10,
                name = "Bimbel Bandung",
                category = "",
                location = "Kota Bandung, Jawa Barat",
                description = "Bimbingan sekolah",
                province = "Jawa Barat",
                city = "Kota Bandung",
                educationLevel = "SD/SMP/SMA"
            ),
            TutoringCenter(
                id = 11,
                name = "Bimbel Sidoarjo",
                category = "",
                location = "Kabupaten Sidoarjo, Jawa Timur",
                description = "Bimbingan sekolah",
                province = "Jawa Timur",
                city = "Kabupaten Sidoarjo",
                educationLevel = "SD/SMP"
            )
        )
        val filteredViewModel = DashboardViewModel(
            object : DashboardRepository by InMemoryDashboardRepository() {
                override val tutoringCenters = centers
                override suspend fun fetchTutoringCenters() = centers
            }
        )
        viewModelStore.put("tutoring-filters", filteredViewModel)

        val result = filteredViewModel.filterTutoringCenters(
            query = "Ruang",
            location = "Kota Bandung",
            province = "Jawa Barat",
            educationLevel = "SMA"
        )

        assertEquals(emptyList<Int>(), result.map { it.id })
        assertEquals(
            listOf(10),
            filteredViewModel.filterTutoringCenters(
                query = "Bimbel",
                location = "Kota Bandung",
                province = "Jawa Barat",
                educationLevel = "SMA"
            ).map { it.id }
        )
        assertEquals(
            listOf(11),
            filteredViewModel.filterTutoringCenters(
                query = "",
                location = "Kabupaten Sidoarjo",
                province = "Jawa Timur",
                educationLevel = "SMP"
            ).map { it.id }
        )
        assertEquals(
            emptyList<Int>(),
            filteredViewModel.filterTutoringCenters(
                query = "",
                location = "Semua",
                province = "Semua Provinsi",
                educationLevel = "SMK"
            ).map { it.id }
        )
    }

    @Test
    fun universalSearchIncludesAllVideosForMaterialAlias() {
        val result = viewModel.searchContent("  MATERI   ")

        assertEquals(
            viewModel.learningVideos.map { it.id },
            result.filter { it.type == DashboardResultType.Video }.map { it.id }
        )
    }

    @Test
    fun universalSearchFindsMultipleContentTypesAndBannerDestinations() {
        val mathResults = viewModel.searchContent("matematika")
        val cityResults = viewModel.searchContent("jakarta selatan")
        val newsResults = viewModel.searchContent("berita")
        val bannerResults = viewModel.searchContent("tips belajar")
        val featureResults = viewModel.searchContent("progress belajar")

        assertEquals(listOf(1), mathResults.filter { it.type == DashboardResultType.Video }.map { it.id })
        assertEquals(listOf(1), mathResults.filter { it.type == DashboardResultType.Tutoring }.map { it.id })
        assertEquals(listOf(1), cityResults.filter { it.type == DashboardResultType.Tutoring }.map { it.id })
        assertEquals(viewModel.news.map { it.id }, newsResults.filter { it.type == DashboardResultType.News }.map { it.id })
        assertEquals("news_detail/1", bannerResults.single { it.type == DashboardResultType.Banner }.destination)
        assertEquals("progress", featureResults.single { it.type == DashboardResultType.Feature }.destination)
    }

    @Test
    fun newsSearchMatchesCategoryTitleAndDescriptionWithAllQueryTerms() {
        assertEquals(
            listOf(2),
            viewModel.filterNews("  PERGURUAN   tinggi ").map { it.id }
        )
        assertEquals(
            listOf(1),
            viewModel.filterNews("target kecil").map { it.id }
        )
        assertEquals(viewModel.news, viewModel.filterNews("  "))
        assertEquals(emptyList<Int>(), viewModel.filterNews("tidak ada berita ini").map { it.id })
    }
}
