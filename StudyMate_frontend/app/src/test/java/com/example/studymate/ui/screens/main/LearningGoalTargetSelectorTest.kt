package com.example.studymate.ui.screens.main

import org.junit.Assert.assertEquals
import org.junit.Test

class LearningGoalTargetSelectorTest {
    @Test
    fun countTargetsIncreaseByOneAndCannotGoBelowOne() {
        assertEquals(1, adjustLearningGoalTarget(null, step = 1, minimum = 1, increase = true))
        assertEquals(6, adjustLearningGoalTarget(5, step = 1, minimum = 1, increase = true))
        assertEquals(1, adjustLearningGoalTarget(1, step = 1, minimum = 1, increase = false))
    }

    @Test
    fun durationTargetsIncreaseAndDecreaseByFifteenWithMinimumOfFifteen() {
        assertEquals(15, adjustLearningGoalTarget(null, step = 15, minimum = 15, increase = true))
        assertEquals(75, adjustLearningGoalTarget(60, step = 15, minimum = 15, increase = true))
        assertEquals(60, adjustLearningGoalTarget(75, step = 15, minimum = 15, increase = false))
        assertEquals(15, adjustLearningGoalTarget(15, step = 15, minimum = 15, increase = false))
    }

    @Test
    fun incrementDoesNotOverflowTheStoredIntegerValue() {
        assertEquals(
            Int.MAX_VALUE,
            adjustLearningGoalTarget(Int.MAX_VALUE, step = 15, minimum = 15, increase = true)
        )
    }
}
