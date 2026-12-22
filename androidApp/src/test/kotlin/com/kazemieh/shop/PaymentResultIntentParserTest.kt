package com.kazemieh.shop

import com.kazemieh.common.PaymentResult
import org.junit.Assert.assertEquals
import org.junit.Assert.assertNull
import org.junit.Test

class PaymentResultIntentParserTest {
    @Test
    fun parsesValidPaymentResultDeepLink() {
        val result =
            parsePaymentResultToken(
                scheme = "myapp",
                host = "payment-result",
                token = "900",
            )
        assertEquals(PaymentResult("900"), result)
    }

    @Test
    fun trimsWhitespaceAroundToken() {
        val result =
            parsePaymentResultToken(
                scheme = "myapp",
                host = "payment-result",
                token = "  901  ",
            )
        assertEquals(PaymentResult("901"), result)
    }

    @Test
    fun rejectsUnexpectedScheme() {
        assertNull(
            parsePaymentResultToken(
                scheme = "https",
                host = "payment-result",
                token = "900",
            ),
        )
    }

    @Test
    fun rejectsUnexpectedHost() {
        assertNull(
            parsePaymentResultToken(
                scheme = "myapp",
                host = "other-host",
                token = "900",
            ),
        )
    }

    @Test
    fun rejectsNullOrBlankToken() {
        assertNull(parsePaymentResultToken(scheme = "myapp", host = "payment-result", token = null))
        assertNull(parsePaymentResultToken(scheme = "myapp", host = "payment-result", token = ""))
        assertNull(parsePaymentResultToken(scheme = "myapp", host = "payment-result", token = "   "))
    }
}
