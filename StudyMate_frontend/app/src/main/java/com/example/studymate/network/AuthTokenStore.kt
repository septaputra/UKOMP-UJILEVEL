package com.example.studymate.network

import android.content.Context
import androidx.security.crypto.EncryptedSharedPreferences
import androidx.security.crypto.MasterKeys
import kotlinx.coroutines.channels.BufferOverflow
import kotlinx.coroutines.flow.MutableSharedFlow
import kotlinx.coroutines.flow.asSharedFlow

object AuthTokenStore {
    private const val PREFERENCES_NAME = "studymate_auth_session"
    private const val TOKEN_KEY = "access_token"

    @Volatile
    private var preferences: android.content.SharedPreferences? = null
    private val _unauthorizedEvents = MutableSharedFlow<Unit>(
        extraBufferCapacity = 1,
        onBufferOverflow = BufferOverflow.DROP_OLDEST
    )
    val unauthorizedEvents = _unauthorizedEvents.asSharedFlow()

    fun initialize(context: Context) {
        if (preferences != null) return

        synchronized(this) {
            if (preferences != null) return
            val appContext = context.applicationContext
            val masterKeyAlias = MasterKeys.getOrCreate(MasterKeys.AES256_GCM_SPEC)
            preferences = EncryptedSharedPreferences.create(
                PREFERENCES_NAME,
                masterKeyAlias,
                appContext,
                EncryptedSharedPreferences.PrefKeyEncryptionScheme.AES256_SIV,
                EncryptedSharedPreferences.PrefValueEncryptionScheme.AES256_GCM
            )
        }
    }

    @Synchronized
    fun token(): String? = preferences?.getString(TOKEN_KEY, null)

    @Synchronized
    fun save(token: String) {
        checkNotNull(preferences) { "Secure session storage has not been initialized." }
            .edit()
            .putString(TOKEN_KEY, token)
            .apply()
    }

    @Synchronized
    fun clear() {
        checkNotNull(preferences) { "Secure session storage has not been initialized." }
            .edit()
            .remove(TOKEN_KEY)
            .apply()
    }

    @Synchronized
    fun clearIfMatches(token: String) {
        if (this.token() == token) clear()
    }

    @Synchronized
    fun invalidateIfMatches(token: String) {
        if (this.token() != token) return
        clear()
        _unauthorizedEvents.tryEmit(Unit)
    }
}
