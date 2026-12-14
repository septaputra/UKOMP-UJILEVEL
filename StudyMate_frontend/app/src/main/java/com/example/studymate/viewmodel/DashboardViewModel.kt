package com.example.studymate.viewmodel

import android.util.Log
import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.example.studymate.network.ApiClient
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.CancellationException
import kotlinx.coroutines.Job
import kotlinx.coroutines.async
import kotlinx.coroutines.coroutineScope
import kotlinx.coroutines.launch
import kotlinx.coroutines.sync.Mutex
import retrofit2.HttpException
import java.io.IOException
import java.util.Locale

data class DashboardContentState<T>(
    val items: List<T>,
    val isLoading: Boolean = false,
    val errorMessage: String? = null,
    val loadedFromApi: Boolean = false
)

data class TutoringCitiesState(
    val provinceCode: String? = null,
    val items: List<String> = emptyList(),
    val isLoading: Boolean = false,
    val errorMessage: String? = null,
    val loadedFromApi: Boolean = false
)

data class DashboardData(
    val scheduleCount: Int = 3,
    val unfinishedTasksCount: Int = 5,
    val notesCount: Int = 12,
    val completedTasks: Int = 4,
    val totalTasks: Int = 10
) {
    val progressPercentage: Float
        get() = if (totalTasks > 0) completedTasks.toFloat() / totalTasks.toFloat() else 0f
}

class DashboardViewModel(
    private val repository: DashboardRepository = ApiDashboardRepository(ApiClient.apiService)
) : ViewModel() {
    private val _dashboardData = MutableStateFlow(DashboardData())
    val dashboardData: StateFlow<DashboardData> = _dashboardData.asStateFlow()
    private val _banners = MutableStateFlow(repository.banners.filter { it.position == "home" })
    val banners: StateFlow<List<DashboardBanner>> = _banners.asStateFlow()
    private val _popupBanners = MutableStateFlow(repository.banners.filter { it.position == "popup" })
    val popupBanners: StateFlow<List<DashboardBanner>> = _popupBanners.asStateFlow()
    private val _bannerError = MutableStateFlow<String?>(null)
    val bannerError: StateFlow<String?> = _bannerError.asStateFlow()
    private val _bannerLoading = MutableStateFlow(true)
    val bannerLoading: StateFlow<Boolean> = _bannerLoading.asStateFlow()
    private val _newsState = MutableStateFlow(
        DashboardContentState(items = repository.news, isLoading = true)
    )
    val newsState: StateFlow<DashboardContentState<DashboardNewsItem>> = _newsState.asStateFlow()
    private val _learningVideosState = MutableStateFlow(
        DashboardContentState(items = repository.learningVideos, isLoading = true)
    )
    val learningVideosState: StateFlow<DashboardContentState<LearningVideo>> = _learningVideosState.asStateFlow()
    private val _tutoringCentersState = MutableStateFlow(
        DashboardContentState(items = repository.tutoringCenters, isLoading = true)
    )
    val tutoringCentersState: StateFlow<DashboardContentState<TutoringCenter>> =
        _tutoringCentersState.asStateFlow()
    private val _tutoringProvincesState = MutableStateFlow(
        DashboardContentState<TutoringProvince>(items = emptyList(), isLoading = true)
    )
    val tutoringProvincesState: StateFlow<DashboardContentState<TutoringProvince>> =
        _tutoringProvincesState.asStateFlow()
    private val _tutoringCitiesState = MutableStateFlow(TutoringCitiesState())
    val tutoringCitiesState: StateFlow<TutoringCitiesState> = _tutoringCitiesState.asStateFlow()
    private val bannerRefreshMutex = Mutex()
    private val newsRefreshMutex = Mutex()
    private val videosRefreshMutex = Mutex()
    private val tutoringRefreshMutex = Mutex()
    private val tutoringProvincesRefreshMutex = Mutex()
    private var tutoringCitiesJob: Job? = null

    val news: List<DashboardNewsItem>
        get() = _newsState.value.items
    val tutoringCenters: List<TutoringCenter>
        get() = _tutoringCentersState.value.items
    val learningVideos: List<LearningVideo>
        get() = _learningVideosState.value.items
    val notifications = repository.notifications

    init {
        refreshPublicContent()
    }

    fun refreshPublicContent(): Job = viewModelScope.launch {
        coroutineScope {
            val banners = async { refreshBannersContent() }
            val news = async { refreshNewsContent() }
            val videos = async { refreshVideosContent() }
            val tutoring = async { refreshTutoringCentersContent() }
            val provinces = async { refreshTutoringProvincesContent() }
            banners.await()
            news.await()
            videos.await()
            tutoring.await()
            provinces.await()
        }
    }

    fun refreshNews() {
        viewModelScope.launch { refreshNewsContent() }
    }

    fun refreshLearningVideos() {
        viewModelScope.launch { refreshVideosContent() }
    }

    fun refreshTutoringCenters() {
        viewModelScope.launch { refreshTutoringCentersContent() }
    }

    fun refreshTutoringCities(provinceCode: String) {
        if (provinceCode.isBlank()) {
            tutoringCitiesJob?.cancel()
            _tutoringCitiesState.value = TutoringCitiesState()
            return
        }

        val current = _tutoringCitiesState.value
        if (current.provinceCode == provinceCode && (current.isLoading || current.loadedFromApi)) return

        tutoringCitiesJob?.cancel()
        tutoringCitiesJob = viewModelScope.launch {
            _tutoringCitiesState.value = TutoringCitiesState(
                provinceCode = provinceCode,
                isLoading = true
            )
            try {
                _tutoringCitiesState.value = TutoringCitiesState(
                    provinceCode = provinceCode,
                    items = repository.fetchTutoringCities(provinceCode),
                    loadedFromApi = true
                )
            } catch (exception: CancellationException) {
                throw exception
            } catch (exception: Exception) {
                _tutoringCitiesState.value = TutoringCitiesState(
                    provinceCode = provinceCode,
                    errorMessage = exception.localizedMessage ?: "Kota/kabupaten tidak dapat dimuat."
                )
            }
        }
    }

    private suspend fun refreshTutoringProvincesContent() {
        if (!tutoringProvincesRefreshMutex.tryLock()) return
        _tutoringProvincesState.value = _tutoringProvincesState.value.copy(
            isLoading = true,
            errorMessage = null
        )
        try {
            _tutoringProvincesState.value = DashboardContentState(
                items = repository.fetchTutoringProvinces(),
                loadedFromApi = true
            )
        } catch (exception: CancellationException) {
            throw exception
        } catch (exception: Exception) {
            _tutoringProvincesState.value = _tutoringProvincesState.value.copy(
                isLoading = false,
                errorMessage = exception.localizedMessage ?: "Daftar provinsi tidak dapat dimuat."
            )
        } finally {
            tutoringProvincesRefreshMutex.unlock()
        }
    }

    private suspend fun refreshBannersContent() {
        if (!bannerRefreshMutex.tryLock()) return
        _bannerLoading.value = true
        _bannerError.value = null
        try {
            val fetched = repository.fetchBanners()
            _banners.value = fetched.filter { it.position == "home" }
            _popupBanners.value = fetched.filter { it.position == "popup" }
        } catch (exception: CancellationException) {
            throw exception
        } catch (exception: Exception) {
            _bannerError.value = exception.localizedMessage ?: "Banner tidak dapat dimuat."
        } finally {
            _bannerLoading.value = false
            bannerRefreshMutex.unlock()
        }
    }

    private suspend fun refreshNewsContent() {
        if (!newsRefreshMutex.tryLock()) return
        _newsState.value = _newsState.value.copy(isLoading = true, errorMessage = null)
        try {
            _newsState.value = DashboardContentState(
                items = repository.fetchNews(),
                loadedFromApi = true
            )
        } catch (exception: CancellationException) {
            throw exception
        } catch (exception: Exception) {
            logPublicContentFetchFailure("/api/news", exception)
            _newsState.value = _newsState.value.copy(
                isLoading = false,
                errorMessage = exception.localizedMessage ?: "Berita tidak dapat dimuat."
            )
        } finally {
            newsRefreshMutex.unlock()
        }
    }

    private suspend fun refreshVideosContent() {
        if (!videosRefreshMutex.tryLock()) return
        _learningVideosState.value = _learningVideosState.value.copy(isLoading = true, errorMessage = null)
        try {
            _learningVideosState.value = DashboardContentState(
                items = repository.fetchLearningVideos(),
                loadedFromApi = true
            )
        } catch (exception: CancellationException) {
            throw exception
        } catch (exception: Exception) {
            logPublicContentFetchFailure("/api/videos", exception)
            _learningVideosState.value = _learningVideosState.value.copy(
                isLoading = false,
                errorMessage = exception.localizedMessage ?: "Materi video tidak dapat dimuat."
            )
        } finally {
            videosRefreshMutex.unlock()
        }
    }

    private suspend fun refreshTutoringCentersContent() {
        if (!tutoringRefreshMutex.tryLock()) return
        _tutoringCentersState.value = _tutoringCentersState.value.copy(isLoading = true, errorMessage = null)
        try {
            _tutoringCentersState.value = DashboardContentState(
                items = repository.fetchTutoringCenters(),
                loadedFromApi = true
            )
        } catch (exception: CancellationException) {
            throw exception
        } catch (exception: Exception) {
            logPublicContentFetchFailure("/api/bimbels", exception)
            _tutoringCentersState.value = _tutoringCentersState.value.copy(
                isLoading = false,
                errorMessage = exception.localizedMessage ?: "Info bimbel tidak dapat dimuat."
            )
        } finally {
            tutoringRefreshMutex.unlock()
        }
    }

    private val PUBLIC_CONTENT_DIAGNOSTIC_TAG = "PublicContentFetch"
    private val MAX_DIAGNOSTIC_BODY_LENGTH = 1_000
    private val sensitiveJsonValuePattern = Regex(
        """(?i)("(?:password|token|secret|authorization|cookie|email|phone|mobile|user_id|api_key|access_token)"\s*:\s*)("(?:\\.|[^"\\])*"|[^,}\]]*)"""
    )
    private val bearerTokenPattern = Regex("""(?i)\bBearer\s+\S+""")
    private val emailPattern = Regex("""[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}""", RegexOption.IGNORE_CASE)
    private val phoneNumberPattern = Regex("""(?<!\w)\+?\d[\d\s().-]{6,}\d(?!\w)""")

    // TEMPORARY DIAGNOSTIC: remove after the device fetch failure is identified.
    private fun logPublicContentFetchFailure(endpoint: String, exception: Exception) {
        val httpException = exception as? HttpException
        val httpDetails = httpException?.let {
            "; HTTP status=${it.code()}; errorBody=${safeDiagnosticErrorBody(it)}"
        }.orEmpty()
        Log.e(
            PUBLIC_CONTENT_DIAGNOSTIC_TAG,
            "TEMPORARY: GET $endpoint failed; exception=${exception.javaClass.name}; " +
                "message=${exception.message ?: "<none>"}$httpDetails",
            exception
        )
    }

    private fun safeDiagnosticErrorBody(exception: HttpException): String {
        val body = exception.response()?.errorBody() ?: return "<empty>"
        val contentType = body.contentType()?.toString().orEmpty()
        if (!contentType.contains("json", ignoreCase = true)) {
            return "<omitted non-JSON body; content-type=${contentType.ifBlank { "unknown" }}>"
        }

        val rawBody = try {
            body.string()
        } catch (exception: IOException) {
            return "<unreadable body: ${exception.javaClass.simpleName}>"
        }
        if (rawBody.isBlank()) return "<empty>"

        val sanitized = rawBody
            .replace(sensitiveJsonValuePattern, "$1\"[REDACTED]\"")
            .replace(bearerTokenPattern, "Bearer [REDACTED]")
            .replace(emailPattern, "[REDACTED_EMAIL]")
            .replace(phoneNumberPattern, "[REDACTED_PHONE]")
        return if (sanitized.length > MAX_DIAGNOSTIC_BODY_LENGTH) {
            sanitized.take(MAX_DIAGNOSTIC_BODY_LENGTH) + "...[truncated]"
        } else {
            sanitized
        }
    }

    fun findNews(id: Int): DashboardNewsItem? = news.find { it.id == id }

    fun findTutoringCenter(id: Int): TutoringCenter? = tutoringCenters.find { it.id == id }

    fun findLearningVideo(id: Int): LearningVideo? = learningVideos.find { it.id == id }

    fun findNotification(id: Int): StudyNotification? = repository.findNotification(id)

    fun filterLearningVideos(query: String, educationLevel: String, subject: String): List<LearningVideo> =
        filterLearningVideos(
            query = query,
            educationLevel = educationLevel,
            subjects = if (subject == "Semua" || subject.isBlank()) emptySet() else setOf(subject)
        )

    fun filterLearningVideos(
        query: String,
        educationLevel: String,
        subjects: Set<String>
    ): List<LearningVideo> {
        val term = query.trim()
        return learningVideos.filter { video ->
            val matchesQuery = term.isBlank() || listOf(
                video.title,
                video.subject.orEmpty(),
                video.educationLevel,
                video.description.orEmpty()
            ).any { it.contains(term, ignoreCase = true) }
            val matchesLevel = educationLevel == "Semua" ||
                video.educationLevel.split('/').any { it.trim().equals(educationLevel, ignoreCase = true) }
            val matchesSubject = subjects.isEmpty() || subjects.any { subject ->
                when (subject) {
                    "Fisika dan Kimia" -> video.subject.orEmpty().equals("Fisika", ignoreCase = true) ||
                        video.subject.orEmpty().equals("Kimia", ignoreCase = true) ||
                        video.subject.orEmpty().equals("Fisika dan Kimia", ignoreCase = true)
                    else -> matchesVideoSubject(video.subject.orEmpty(), subject)
                }
            }
            matchesQuery && matchesLevel && matchesSubject
        }
    }

    private fun matchesVideoSubject(videoSubject: String, filterSubject: String): Boolean {
        val aliases = when (filterSubject) {
            "Pendidikan Agama dan Budi Pekerti" -> listOf("Agama")
            "PJOK" -> listOf("Pendidikan Jasmani")
            else -> emptyList()
        }
        val terms = filterSubject.split('/').toMutableList()
        Regex("\\(([^)]+)\\)").findAll(filterSubject).forEach { match ->
            terms += match.groupValues[1]
        }
        terms += aliases
        return terms.any { it.isNotBlank() && videoSubject.contains(it.trim(), ignoreCase = true) }
    }

    fun filterTutoringCenters(
        query: String,
        location: String,
        province: String = "Semua Provinsi",
        educationLevel: String = "Semua"
    ): List<TutoringCenter> {
        val term = query.trim()
        return tutoringCenters.filter { center ->
            val matchesQuery = term.isBlank() || listOf(
                center.name,
                center.category,
                center.modality.orEmpty(),
                center.location,
                center.description,
                center.address.orEmpty(),
                center.province.orEmpty(),
                center.city.orEmpty(),
                center.educationLevel.orEmpty(),
                center.contactNumber.orEmpty(),
                center.website.orEmpty()
            ).any { it.contains(term, ignoreCase = true) }
            val matchesLocation = location == "Semua" || (center.city?.takeIf(String::isNotBlank) ?: center.location) == location
            val matchesProvince = province == "Semua Provinsi" || center.province == province
            val matchesEducation = educationLevel == "Semua" ||
                center.educationLevel.orEmpty().split(Regex("[/,–-]"))
                    .any { it.trim().equals(educationLevel, ignoreCase = true) }
            matchesQuery && matchesLocation && matchesProvince && matchesEducation
        }
    }

    fun markNotificationRead(id: Int) = repository.markNotificationRead(id)

    fun markAllNotificationsRead() = repository.markAllNotificationsRead()

    fun filterNews(query: String): List<DashboardNewsItem> {
        val terms = searchTerms(query)
        if (terms.isEmpty()) return news

        return news.filter { item ->
            matchesAllTerms(
                terms,
                item.title,
                item.category,
                item.summary,
                item.content.orEmpty(),
                item.sourceName.orEmpty(),
                "berita berita pendidikan"
            )
        }
    }

    fun searchContent(query: String): List<DashboardSearchResult> {
        val terms = searchTerms(query)
        if (terms.isEmpty()) return emptyList()

        return buildList {
            if (matchesAllTerms(terms, "Progress Belajar Fitur Utama StudyMate")) {
                add(DashboardSearchResult(1, "Progress Belajar", "Fitur StudyMate", DashboardResultType.Feature, "progress"))
            }

            _banners.value.filter { banner ->
                matchesAllTerms(
                    terms,
                    banner.title,
                    banner.subtitle,
                    banner.actionText,
                    banner.destination,
                    "banner promosi informasi"
                )
            }.forEach {
                add(DashboardSearchResult(it.id, it.title, it.subtitle, DashboardResultType.Banner, it.destination))
            }

            tutoringCenters.filter { center ->
                matchesAllTerms(
                    terms,
                    center.name,
                    center.category,
                    center.modality.orEmpty(),
                    center.location,
                    center.description,
                    center.sampleFee.orEmpty(),
                    center.address.orEmpty(),
                    center.province.orEmpty(),
                    center.city.orEmpty(),
                    center.educationLevel.orEmpty(),
                    center.contactNumber.orEmpty(),
                    center.website.orEmpty(),
                    "bimbel info bimbel tempat lembaga layanan"
                )
            }.forEach {
                add(DashboardSearchResult(it.id, it.name, "${it.categoryLabel} · ${it.location}", DashboardResultType.Tutoring))
            }

            learningVideos.filter { video ->
                matchesAllTerms(
                    terms,
                    video.title,
                    video.subject.orEmpty(),
                    video.educationLevel,
                    video.description.orEmpty(),
                    video.sourceName.orEmpty(),
                    video.duration.orEmpty(),
                    "materi materi video video pembelajaran pelajaran pendidikan"
                )
            }.forEach {
                val supportingText = listOfNotNull(it.subject?.takeIf(String::isNotBlank), it.educationLevel)
                    .joinToString(" · ")
                add(DashboardSearchResult(it.id, it.title, supportingText, DashboardResultType.Video))
            }

            news.filter { item ->
                matchesAllTerms(
                    terms,
                    item.title,
                    item.category,
                    item.summary,
                    item.content.orEmpty(),
                    item.sourceName.orEmpty(),
                    "berita berita pendidikan"
                )
            }.forEach {
                add(DashboardSearchResult(it.id, it.title, it.category, DashboardResultType.News))
            }
        }
    }

    private fun searchTerms(query: String): List<String> =
        query.trim().lowercase(Locale.ROOT).split(Regex("\\s+")).filter(String::isNotBlank)

    private fun matchesAllTerms(terms: List<String>, vararg fields: String): Boolean {
        val searchableText = fields.joinToString(" ").lowercase(Locale.ROOT)
        return terms.all(searchableText::contains)
    }

    // Methods to update data (would be connected to actual data source in real app)
    fun updateScheduleCount(count: Int) {
        _dashboardData.value = _dashboardData.value.copy(scheduleCount = count)
    }

    fun updateUnfinishedTasksCount(count: Int) {
        _dashboardData.value = _dashboardData.value.copy(unfinishedTasksCount = count)
    }

    fun updateNotesCount(count: Int) {
        _dashboardData.value = _dashboardData.value.copy(notesCount = count)
    }

    fun updateCompletedTasks(count: Int) {
        _dashboardData.value = _dashboardData.value.copy(completedTasks = count)
    }

    fun updateTotalTasks(count: Int) {
        _dashboardData.value = _dashboardData.value.copy(totalTasks = count)
    }
}