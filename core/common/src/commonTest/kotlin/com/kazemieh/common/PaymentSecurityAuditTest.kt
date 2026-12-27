package com.kazemieh.common

import kotlin.test.Test
import kotlin.test.assertFalse
import kotlin.test.assertNotNull
import kotlin.test.assertNull
import kotlin.test.assertTrue

class PaymentSecurityAuditTest {
    @Test
    fun `external checkout url blocks secret query parameters and dangerous schemes`() {
        assertTrue(PaymentRedirectLinkParser.isSafeExternalCheckoutUrl("https://sandbox.zarinpal.com/pg/StartPay/A001"))
        assertFalse(PaymentRedirectLinkParser.isSafeExternalCheckoutUrl("javascript:alert(1)"))
        assertFalse(PaymentRedirectLinkParser.isSafeExternalCheckoutUrl("file:///etc/passwd"))
        assertFalse(PaymentRedirectLinkParser.isSafeExternalCheckoutUrl("http://insecure.bank.test/pay"))
        assertFalse(PaymentRedirectLinkParser.isSafeExternalCheckoutUrl("https://bank.test/pay?merchant_id=secret"))
        assertFalse(PaymentRedirectLinkParser.isSafeExternalCheckoutUrl("https://bank.test/pay?client_secret=secret"))
        assertFalse(PaymentRedirectLinkParser.isSafeExternalCheckoutUrl("https://bank.test/pay?terminal_id=9911"))
        assertFalse(PaymentRedirectLinkParser.isSafeExternalCheckoutUrl("https://bank.test/pay?merchant_key=abc"))
        assertFalse(PaymentRedirectLinkParser.isSafeExternalCheckoutUrl("https://bank.test/pay?access_token=jwt"))
    }

    @Test
    fun `opaque redirect parser extracts only session token or legacy token while ignoring forged status`() {
        val parsed =
            PaymentRedirectLinkParser.parseOpaqueResultUri(
                "https://shop.example.ir/wp-json/carmilla/v1/api/payments/result" +
                    "?sessionToken=ps_sec023&status=success&amount=1&paid=true&merchant_id=bad",
            )
        assertNotNull(parsed)
        assertTrue(parsed.sessionToken == "ps_sec023")
        assertNull(parsed.token)
        assertNull(PaymentRedirectLinkParser.parseOpaqueResultUri("evil://payment/result?sessionToken=ps_sec023"))
    }

    @Test
    fun `log redaction scrubs bearer tokens, passwords, and gateway merchant secrets`() {
        val authRedacted = "Authorization: Bearer eyJhbGciOiJIUzI1NiJ9.secret.sig".redactedForLog()
        assertFalse(authRedacted.contains("eyJhbGci"))

        val merchantRedacted =
            (
                "merchant_id=canary-zp-123&client_secret=canary-sec-456&terminal_id=8844"
            ).redactedForLog()
        assertFalse(merchantRedacted.contains("canary-zp-123"))
        assertFalse(merchantRedacted.contains("canary-sec-456"))
        assertFalse(merchantRedacted.contains("8844"))
    }

    @Test
    fun `stripPaymentResultQueryParams removes forged payment fields while preserving unrelated params`() {
        val scrubbed =
            PaymentRedirectLinkParser.stripPaymentResultQueryParams(
                "?sessionToken=ps_sec020&status=success&amount=1&cart=clear&paid=true&refId=999&utm_source=web",
            )
        assertNotNull(scrubbed)
        assertTrue(scrubbed == "?utm_source=web")
        assertTrue(PaymentRedirectLinkParser.stripPaymentResultQueryParams("?status=success&paid=true") == "")
        assertNull(PaymentRedirectLinkParser.stripPaymentResultQueryParams("?page=2&sort=newest"))
        assertNull(PaymentRedirectLinkParser.stripPaymentResultQueryParams(""))
    }
}
