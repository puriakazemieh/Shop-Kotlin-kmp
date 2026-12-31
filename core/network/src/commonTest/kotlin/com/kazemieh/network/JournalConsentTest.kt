package com.kazemieh.network

import com.kazemieh.network.clinic.dto.JournalEntryRequestDto
import kotlinx.serialization.json.Json
import kotlinx.serialization.json.JsonPrimitive
import kotlinx.serialization.json.encodeToJsonElement
import kotlinx.serialization.json.jsonObject
import kotlin.test.Test
import kotlin.test.assertEquals
import kotlin.test.assertNotEquals

class JournalConsentTest {
    @Test
    fun privateEntryNeverGrantsConsent() {
        val body = Json.encodeToJsonElement(JournalEntryRequestDto("private")).jsonObject
        assertNotEquals(JsonPrimitive(true), body["shareConsent"])
    }

    @Test
    fun explicitRecipientIncludesConsentEvenWhenDefaultsAreOmitted() {
        val body = Json.encodeToJsonElement(JournalEntryRequestDto("shared", 31L)).jsonObject
        assertEquals(JsonPrimitive(31L), body["sharedWithTherapistId"])
        assertEquals(JsonPrimitive(true), body["shareConsent"])
    }
}
