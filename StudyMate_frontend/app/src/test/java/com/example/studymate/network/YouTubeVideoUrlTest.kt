package com.example.studymate.network

import org.junit.Assert.assertEquals
import org.junit.Assert.assertNull
import org.junit.Test

class YouTubeVideoUrlTest {
    private val videoId = "dQw4w9WgXcQ"

    @Test
    fun parsesSupportedYoutubeUrlFormsAndExtraParameters() {
        listOf(
            "https://www.youtube.com/watch?v=$videoId&list=PL123",
            "https://youtu.be/$videoId?t=42",
            "https://www.youtube.com/embed/$videoId",
            "https://m.youtube.com/shorts/$videoId",
            "https://www.youtube-nocookie.com/embed/$videoId"
        ).forEach { url ->
            assertEquals(videoId, youtubeVideoId(url))
        }
    }

    @Test
    fun rejectsInvalidOrNonYoutubeUrls() {
        listOf(
            null,
            "not a URL",
            "http://www.youtube.com/watch?v=$videoId",
            "https://youtube.com.evil.example/watch?v=$videoId",
            "https://www.youtube.com/watch?v=short"
        ).forEach { url ->
            assertNull(youtubeVideoId(url))
        }
    }
}
