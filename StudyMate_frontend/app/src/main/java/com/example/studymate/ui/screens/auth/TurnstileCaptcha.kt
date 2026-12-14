package com.example.studymate.ui.screens.auth

import android.annotation.SuppressLint
import android.webkit.JavascriptInterface
import android.webkit.WebChromeClient
import android.webkit.WebView
import android.webkit.WebViewClient
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.DisposableEffect
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberUpdatedState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.setValue
import androidx.compose.ui.Modifier
import androidx.compose.ui.viewinterop.AndroidView
import androidx.compose.ui.unit.dp

@SuppressLint("SetJavaScriptEnabled")
@Composable
fun TurnstileCaptcha(
    siteKey: String,
    origin: String,
    resetKey: Int,
    onToken: (String?) -> Unit,
    modifier: Modifier = Modifier
) {
    val safeSiteKey = siteKey.takeIf { it.matches(Regex("^[A-Za-z0-9_-]{10,}$")) }
    val safeOrigin = origin.takeIf { it.matches(Regex("^https://[A-Za-z0-9.-]+/$")) }
    if (safeSiteKey == null || safeOrigin == null) {
        Text(
            text = "Konfigurasi CAPTCHA tidak valid.",
            color = MaterialTheme.colorScheme.error,
            modifier = modifier
        )
        return
    }

    var captchaView by remember { mutableStateOf<WebView?>(null) }
    val currentOnToken by rememberUpdatedState(onToken)
    DisposableEffect(Unit) {
        onDispose {
            captchaView?.let { webView ->
                webView.removeJavascriptInterface("StudyMateCaptcha")
                webView.stopLoading()
                webView.destroy()
            }
        }
    }

    AndroidView(
        modifier = modifier
            .fillMaxWidth()
            .height(100.dp),
        factory = { context ->
            WebView(context).apply {
                captchaView = this
                settings.javaScriptEnabled = true
                settings.domStorageEnabled = false
                settings.allowFileAccess = false
                settings.allowContentAccess = false
                settings.javaScriptCanOpenWindowsAutomatically = false
                settings.setSupportMultipleWindows(false)
                webChromeClient = WebChromeClient()
                webViewClient = WebViewClient()
                addJavascriptInterface(object {
                    @JavascriptInterface
                    fun onToken(token: String) {
                        post {
                            currentOnToken(token.takeIf { it.length in 1..4096 })
                        }
                    }

                    @JavascriptInterface
                    fun onExpired() {
                        post { currentOnToken(null) }
                    }
                }, "StudyMateCaptcha")
                tag = resetKey
                loadDataWithBaseURL(
                    safeOrigin,
                    turnstileHtml(safeSiteKey),
                    "text/html",
                    "UTF-8",
                    null
                )
            }
        },
        update = { webView ->
            if (webView.tag != resetKey) {
                webView.tag = resetKey
                webView.loadDataWithBaseURL(
                    safeOrigin,
                    turnstileHtml(safeSiteKey),
                    "text/html",
                    "UTF-8",
                    null
                )
            }
        },
    )
}

private fun turnstileHtml(siteKey: String): String = """
    <!doctype html>
    <html>
      <head>
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
        <style>body{margin:0;background:transparent;display:flex;justify-content:center}</style>
      </head>
      <body>
        <div class="cf-turnstile"
          data-sitekey="$siteKey"
          data-callback="turnstileSuccess"
          data-expired-callback="turnstileExpired"
          data-error-callback="turnstileExpired"></div>
        <script>
          function turnstileSuccess(token) { StudyMateCaptcha.onToken(token); }
          function turnstileExpired() { StudyMateCaptcha.onExpired(); }
        </script>
      </body>
    </html>
""".trimIndent()
