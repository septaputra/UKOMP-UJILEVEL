package com.example.studymate.ui.screens.auth

import android.app.Activity
import android.content.Intent
import androidx.activity.result.ActivityResultRegistryOwner
import androidx.credentials.CredentialManager
import androidx.credentials.GetCredentialRequest
import com.example.studymate.BuildConfig
import com.facebook.CallbackManager
import com.facebook.FacebookCallback
import com.facebook.FacebookException
import com.facebook.login.LoginManager
import com.facebook.login.LoginResult
import com.google.android.libraries.identity.googleid.GetGoogleIdOption
import com.google.android.libraries.identity.googleid.GoogleIdTokenCredential

object GoogleSignInManager {
    suspend fun signIn(activity: Activity): String {
        check(BuildConfig.GOOGLE_SERVER_CLIENT_ID.isNotBlank()) {
            "Google Sign-In belum dikonfigurasi pada aplikasi."
        }

        val option = GetGoogleIdOption.Builder()
            .setServerClientId(BuildConfig.GOOGLE_SERVER_CLIENT_ID)
            .setFilterByAuthorizedAccounts(false)
            .setAutoSelectEnabled(false)
            .build()
        val request = GetCredentialRequest.Builder()
            .addCredentialOption(option)
            .build()
        val result = CredentialManager.create(activity).getCredential(activity, request)
        val credential = result.credential

        check(credential is androidx.credentials.CustomCredential &&
            credential.type == GoogleIdTokenCredential.TYPE_GOOGLE_ID_TOKEN_CREDENTIAL) {
            "Kredensial Google tidak dikenali."
        }

        return GoogleIdTokenCredential.createFrom(credential.data).idToken
    }
}

object FacebookSignInManager {
    private var callbackManager: CallbackManager? = null

    fun signIn(
        activity: Activity,
        onToken: (String) -> Unit,
        onError: (String) -> Unit
    ) {
        if (BuildConfig.FACEBOOK_APP_ID.isBlank()) {
            onError("Facebook Login belum dikonfigurasi pada aplikasi.")
            return
        }

        val manager = callbackManager ?: CallbackManager.Factory.create().also {
            callbackManager = it
        }
        val activityResultRegistryOwner = activity as? ActivityResultRegistryOwner
        if (activityResultRegistryOwner == null) {
            onError("Facebook Login tidak tersedia pada perangkat ini.")
            return
        }
        val reportError = onError
        LoginManager.getInstance().registerCallback(manager, object : FacebookCallback<LoginResult> {
            override fun onSuccess(result: LoginResult) {
                onToken(result.accessToken.token)
            }

            override fun onCancel() {
                reportError("Login Facebook dibatalkan.")
            }

            override fun onError(error: FacebookException) {
                reportError("Login Facebook gagal. Silakan coba lagi.")
            }
        })
        LoginManager.getInstance().logInWithReadPermissions(
            activityResultRegistryOwner,
            manager,
            listOf("email", "public_profile")
        )
    }

    fun onActivityResult(requestCode: Int, resultCode: Int, data: Intent?) {
        callbackManager?.onActivityResult(requestCode, resultCode, data)
    }
}
