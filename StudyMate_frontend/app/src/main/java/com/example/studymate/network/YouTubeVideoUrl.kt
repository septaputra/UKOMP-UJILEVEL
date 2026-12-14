package com.example.studymate.network

import java.net.URI
import java.net.URLDecoder
import java.nio.charset.StandardCharsets

private val youtubeHosts = setOf(
    "youtube.com",
    "www.youtube.com",
    "m.youtube.com",
    "music.youtube.com",
    "youtube-nocookie.com",
    "www.youtube-nocookie.com",
    "youtu.be",
    "www.youtu.be"
)

fun youtubeVideoId(url: String?): String? {
    val uri = runCatching { URI(url?.trim().orEmpty()) }.getOrNull() ?: return null
    if (uri.scheme != "https") return null
    val host = uri.host?.lowercase() ?: return null
    if (host !in youtubeHosts) return null

    val segments = uri.path.orEmpty().split('/').filter(String::isNotBlank)
    val candidate = when {
        host == "youtu.be" || host == "www.youtu.be" -> segments.firstOrNull()
        segments.firstOrNull() == "watch" -> uri.rawQuery
            .orEmpty()
            .split('&')
            .firstNotNullOfOrNull { parameter ->
                val parts = parameter.split('=', limit = 2)
                if (parts.firstOrNull() == "v") {
                    runCatching {
                        URLDecoder.decode(parts.getOrElse(1) { "" }, StandardCharsets.UTF_8.name())
                    }.getOrNull()
                } else {
                    null
                }
            }
        segments.firstOrNull() in setOf("embed", "shorts", "live") -> segments.getOrNull(1)
        else -> null
    }

    return candidate?.takeIf { it.matches(Regex("[A-Za-z0-9_-]{11}")) }
}

fun isValidYouTubeUrl(url: String?): Boolean = youtubeVideoId(url) != null
