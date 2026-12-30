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

class PaymentReturnRouteTest {
    private val host = "checkout.example.test"
    private val path = "/wp-json/carmilla/v1/api/payments/result"

    @Test
    fun onlyLookupHandleSurvives() {
        for (base in listOf("https://$host$path", "carmilla://payment/result", "myapp://payment-result")) {
            assertEquals(
                PaymentResult(null, "ps_demo"),
                paymentReturn("$base?sessionToken=ps_demo&status=success&success=true&cart=clear&amount=1", host),
            )
            assertNull(paymentReturn("$base?status=success", host))
            assertNull(paymentReturn("$base?token=1&token=2", host))
            assertNull(paymentReturn("$base?sessionToken=ps_demo&token=2", host))
        }
        assertEquals(PaymentResult("900"), paymentReturn("myapp://payment-result?token=900", host))
    }

    @Test
    fun rejectsWrongOriginPathAndMalformedHandles() {
        val base = "https://$host$path"
        assertNull(paymentReturn("$base?sessionToken=abc", ""))
        for (wrong in listOf("http://$host$path", "https://$host.evil$path", "https://user@$host$path",
            "https://$host:123$path", "$base/extra", "carmilla://payment/other", "myapp://payment-result.evil")) {
            assertNull(paymentReturn("$wrong?sessionToken=abc", host))
        }
        for (bad in listOf("a", "a/b", "a".repeat(129), "a%20b", "a#fragment", "abc&%74oken=4")) {
            assertNull(paymentReturn("$base?sessionToken=$bad", host))
        }
    }
}
