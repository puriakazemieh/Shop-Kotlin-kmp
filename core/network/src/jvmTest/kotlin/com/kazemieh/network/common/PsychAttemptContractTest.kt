package com.kazemieh.network.common

import com.kazemieh.network.psychtest.dto.DraftReceipt
import com.kazemieh.network.psychtest.dto.PsychTestDetailResponse
import com.kazemieh.network.psychtest.dto.UserPsychTestResponse
import kotlinx.serialization.json.Json
import kotlin.test.Test
import kotlin.test.assertEquals
import kotlin.test.assertTrue

class PsychAttemptContractTest {
    @Test
    fun wordpressDraftPreservesZeroAndHidesWeights() {
        val json = Json { ignoreUnknownKeys = true }
        val lines = requireNotNull(javaClass.getResourceAsStream("/psych-014.jsonl"))
            .bufferedReader().use { it.readLines() }
        assertTrue(json.decodeFromString<DraftReceipt>(lines[0]).saved)
        val detail = json.decodeFromString<PsychTestDetailResponse>(lines[1])
        assertEquals(mapOf(0 to 0), detail.draftAnswers)
        assertEquals(2, detail.questions.size)
        assertTrue(detail.questions.all { question -> question.options.all { it.score == null } })
        val result = json.decodeFromString<UserPsychTestResponse>(lines[2])
        assertEquals(detail.id, result.testId)
        assertEquals(-3, result.totalScore)
    }
}
