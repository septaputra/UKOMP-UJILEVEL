package com.example.studymate.ui.screens.auth

import org.junit.Assert.assertFalse
import org.junit.Assert.assertTrue
import org.junit.Test

class PasswordPolicyTest {
    @Test
    fun passwordMustMeetAllRequirements() {
        assertTrue(passwordRequirements("StudyMate@2026").isValid)
        assertFalse(passwordRequirements("studymate123").isValid)
        assertFalse(passwordRequirements("StudyMate").isValid)
        assertFalse(passwordRequirements("STUDYMATE@123").isValid)
        assertFalse(passwordRequirements("Study@2").isValid)
    }

    @Test
    fun emailRequiresValidAddressAndDottedDomain() {
        assertTrue(isValidStudyMateEmail("student+tag@example.co.id"))
        assertFalse(isValidStudyMateEmail("septa"))
        assertFalse(isValidStudyMateEmail("septa@gmail"))
        assertFalse(isValidStudyMateEmail("student @example.com"))
        assertFalse(isValidStudyMateEmail("student@example..com"))
    }
}
