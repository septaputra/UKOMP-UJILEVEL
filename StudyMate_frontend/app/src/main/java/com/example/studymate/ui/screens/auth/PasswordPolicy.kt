package com.example.studymate.ui.screens.auth

data class PasswordRequirements(
    val minLength: Boolean,
    val uppercase: Boolean,
    val lowercase: Boolean,
    val digit: Boolean,
    val symbol: Boolean
) {
    val isValid: Boolean
        get() = minLength && uppercase && lowercase && digit && symbol
}

fun passwordRequirements(password: String): PasswordRequirements = PasswordRequirements(
    minLength = password.length >= 8,
    uppercase = password.any { it in 'A'..'Z' },
    lowercase = password.any { it in 'a'..'z' },
    digit = password.any { it in '0'..'9' },
    symbol = password.any { !it.isLetterOrDigit() && !it.isWhitespace() }
)

fun isValidStudyMateEmail(email: String): Boolean {
    val normalized = email.trim()
    return STUDYMATE_EMAIL_REGEX.matches(normalized)
}

private val STUDYMATE_EMAIL_REGEX = Regex(
    """^[A-Za-z0-9.!#$%&'*+/=?^_`{|}~-]+@[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?(?:\.[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?)+$"""
)
