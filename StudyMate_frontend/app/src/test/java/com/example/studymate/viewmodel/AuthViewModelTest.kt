package com.example.studymate.viewmodel

import com.example.studymate.model.User
import com.example.studymate.network.AuthApiException
import com.example.studymate.network.AuthOperationResult
import com.example.studymate.network.AuthRepository
import com.example.studymate.network.CaptchaConfigDto
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.ExperimentalCoroutinesApi
import kotlinx.coroutines.test.StandardTestDispatcher
import kotlinx.coroutines.test.advanceUntilIdle
import kotlinx.coroutines.test.resetMain
import kotlinx.coroutines.test.runTest
import kotlinx.coroutines.test.setMain
import org.junit.After
import org.junit.Assert.assertEquals
import org.junit.Assert.assertNull
import org.junit.Assert.assertTrue
import org.junit.Before
import org.junit.Test

@OptIn(ExperimentalCoroutinesApi::class)
class AuthViewModelTest {
    private val dispatcher = StandardTestDispatcher()

    @Before
    fun setUp() {
        Dispatchers.setMain(dispatcher)
    }

    @After
    fun tearDown() {
        Dispatchers.resetMain()
    }

    @Test
    fun loginAuthenticatesOnlyAfterRepositoryAcceptsCredentials() = runTest(dispatcher) {
        val viewModel = AuthViewModel(FakeAuthRepository())
        advanceUntilIdle()
        assertTrue(viewModel.authState.value is AuthState.NotAuthenticated)

        viewModel.login("student@example.com", "wrong-password", null)
        advanceUntilIdle()
        assertTrue(viewModel.authState.value is AuthState.NotAuthenticated)
        assertEquals("Email atau password tidak valid.", viewModel.authUiState.value.error)

        viewModel.login("student@example.com", "correct-password", null)
        advanceUntilIdle()
        assertTrue(viewModel.authState.value is AuthState.Authenticated)
        assertEquals("student@example.com", viewModel.currentUser.value?.email)
        assertNull(viewModel.authUiState.value.error)
    }

    @Test
    fun registrationRequestIncludesProfileChoicesAndIgnoresDuplicateSubmission() = runTest(dispatcher) {
        val repository = FakeAuthRepository()
        val viewModel = AuthViewModel(repository)
        advanceUntilIdle()

        viewModel.requestRegistrationOtp(
            "Student",
            "student@example.com",
            "SMA/SMK",
            "female",
            "Strong@Pass1",
            "Strong@Pass1",
            null
        )
        viewModel.requestRegistrationOtp(
            "Student",
            "student@example.com",
            "SMA/SMK",
            "female",
            "Strong@Pass1",
            "Strong@Pass1",
            null
        )

        assertTrue(viewModel.authUiState.value.isLoading)
        advanceUntilIdle()
        assertEquals(1, repository.registrationRequestCount)
        assertEquals("SMA/SMK" to "female", repository.registrationProfileChoices)
    }

    private class FakeAuthRepository : AuthRepository {
        var registrationRequestCount = 0
        var registrationProfileChoices: Pair<String, String>? = null

        override suspend fun captchaConfig(): CaptchaConfigDto =
            CaptchaConfigDto(enabled = false, configured = false)

        override suspend fun restoreSession(): User? = null

        override suspend fun login(email: String, password: String, captchaToken: String?): User {
            if (password != "correct-password") {
                throw AuthApiException("Email atau password tidak valid.", 401)
            }
            return User(id = "7", name = "Student", email = email, fullName = "Student")
        }

        override suspend fun requestRegistrationOtp(
            name: String,
            email: String,
            educationLevel: String,
            gender: String,
            password: String,
            confirmation: String,
            captchaToken: String?
        ): AuthOperationResult {
            registrationRequestCount++
            registrationProfileChoices = educationLevel to gender
            return AuthOperationResult("Kode terkirim.", 60)
        }

        override suspend fun loginWithGoogle(idToken: String, captchaToken: String?): User =
            User(id = "7", name = "Student", email = "student@example.com", fullName = "Student")

        override suspend fun loginWithFacebook(accessToken: String, captchaToken: String?): User =
            User(id = "7", name = "Student", email = "student@example.com", fullName = "Student")

        override suspend fun verifyRegistrationOtp(email: String, code: String): AuthOperationResult =
            AuthOperationResult("Terverifikasi.", 0)

        override suspend fun requestPasswordResetOtp(email: String, captchaToken: String?): AuthOperationResult =
            AuthOperationResult("Kode reset terkirim.", 60)

        override suspend fun verifyPasswordResetOtp(email: String, code: String): AuthOperationResult =
            AuthOperationResult("Kode terverifikasi.", 0)

        override suspend fun resetPassword(
            email: String,
            code: String,
            password: String,
            confirmation: String
        ): AuthOperationResult = AuthOperationResult("Password diperbarui.", 0)

        override suspend fun logout() = Unit
    }
}
