package com.kazemieh.shop

import com.kazemieh.cart.payment_completed.PaymentIntent
import com.kazemieh.cart.payment_completed.PaymentViewModel
import com.kazemieh.common.AppResult
import com.kazemieh.common.PaymentRedirectLinkParser
import com.kazemieh.config.capabilities.AssetUrlResolver
import com.kazemieh.config.capabilities.BackendKind
import com.kazemieh.config.capabilities.PrivateSessionNamespace
import com.kazemieh.data.di.dataModule
import com.kazemieh.data.di.platformModule
import com.kazemieh.domain.cart.CartRepository
import com.kazemieh.domain.cart.ClearCartUseCase
import com.kazemieh.domain.order.GetOrderUseCase
import com.kazemieh.domain.order.OrderRepository
import com.kazemieh.domain.payment.GetPaymentSessionStatusUseCase
import com.kazemieh.domain.payment.PaymentRepository
import com.kazemieh.domain.payment.RequestPaymentUseCase
import com.kazemieh.network.common.ApiConfig
import com.kazemieh.network.di.networkModule
import com.sun.net.httpserver.HttpExchange
import com.sun.net.httpserver.HttpHandler
import com.sun.net.httpserver.HttpServer
import kotlinx.coroutines.flow.filter
import kotlinx.coroutines.flow.first
import kotlinx.coroutines.runBlocking
import org.junit.After
import org.junit.Assert.assertEquals
import org.junit.Assert.assertFalse
import org.junit.Assert.assertNotNull
import org.junit.Assert.assertNull
import org.junit.Assert.assertTrue
import org.junit.Before
import org.junit.Test
import org.koin.core.Koin
import org.koin.core.KoinApplication
import org.koin.dsl.koinApplication
import org.koin.dsl.module
import java.net.InetSocketAddress

class HostedRedirectOpaqueSessionTest {
    private lateinit var server: HttpServer
    private var activeKoinApp: KoinApplication? = null
    private var originalBaseUrl: String? = null
    private var simulatedStatus = "PENDING_REDIRECT"
    private var simulatedPaid = false
    private var simulatedExpired = false
    private var cartClearCount = 0

    @Before
    fun setup() {
        originalBaseUrl = ApiConfig.baseUrlOverride
        simulatedStatus = "PENDING_REDIRECT"
        simulatedPaid = false
        simulatedExpired = false
        cartClearCount = 0

        server = HttpServer.create(InetSocketAddress(0), 0)
        server.createContext(
            "/",
            HttpHandler { exchange: HttpExchange ->
                val path = exchange.requestURI.path
                val method = exchange.requestMethod

                when {
                    path.startsWith("/api/payments/sessions/") && method == "GET" -> {
                        val token = path.substringAfterLast("/")
                        val json =
                            """
                            {
                              "intentId": "pi_006_test",
                              "sessionToken": "$token",
                              "orderId": 901,
                              "providerId": "zarinpal",
                              "hostMode": "theme",
                              "status": "$simulatedStatus",
                              "paid": $simulatedPaid,
                              "expired": $simulatedExpired,
                              "expiresAt": "2026-12-14 12:00:00"
                            }
                            """.trimIndent()
                        val bytes = json.toByteArray(Charsets.UTF_8)
                        exchange.responseHeaders.set("Content-Type", "application/json; charset=utf-8")
                        exchange.sendResponseHeaders(200, bytes.size.toLong())
                        exchange.responseBody.write(bytes)
                    }

                    path == "/api/cart" && method == "DELETE" -> {
                        cartClearCount += 1
                        exchange.sendResponseHeaders(204, -1)
                    }

                    else -> exchange.sendResponseHeaders(404, -1)
                }
                exchange.close()
            },
        )
        server.start()
        ApiConfig.baseUrlOverride = "http://127.0.0.1:${server.address.port}/"
    }

    @After
    fun tearDown() {
        server.stop(0)
        ApiConfig.baseUrlOverride = originalBaseUrl
        activeKoinApp?.close()
    }

    private fun setupKoin(): Koin {
        activeKoinApp?.close()
        val app =
            koinApplication {
                allowOverride(true)
                modules(
                    networkModule,
                    dataModule,
                    platformModule(),
                    module {
                        single<AssetUrlResolver> {
                            object : AssetUrlResolver {
                                override fun resolve(path: String): String = path
                            }
                        }
                        single {
                            PrivateSessionNamespace(
                                backendKind = BackendKind.WORDPRESS,
                                tenantId = "local-default",
                                origin = ApiConfig.baseUrl,
                            )
                        }
                    },
                )
            }
        activeKoinApp = app
        return app.koin
    }

    @Test
    fun opaqueRedirectLinkParserIgnoresForgedStatusAndAmountParams() {
        val forgedHttps =
            "https://shop.example.ir/wp-json/carmilla/v1/api/payments/result" +
                "?sessionToken=ps_opaque_006&status=success&amount=1&cart=clear&paid=true"
        val parsedHttps = PaymentRedirectLinkParser.parseOpaqueResultUri(forgedHttps)
        assertNotNull(parsedHttps)
        assertEquals("ps_opaque_006", parsedHttps!!.sessionToken)
        assertNull(parsedHttps.token)

        val forgedScheme = "carmilla://payment/result?sessionToken=ps_scheme_006&status=success&success=true"
        val parsedScheme = PaymentRedirectLinkParser.parseOpaqueResultUri(forgedScheme)
        assertNotNull(parsedScheme)
        assertEquals("ps_scheme_006", parsedScheme!!.sessionToken)

        val legacyNumeric = "myapp://payment-result?token=900&status=success"
        val parsedNumeric = PaymentRedirectLinkParser.parseOpaqueResultUri(legacyNumeric)
        assertNotNull(parsedNumeric)
        assertEquals("900", parsedNumeric!!.token)
        assertNull(parsedNumeric.sessionToken)

        assertNull(PaymentRedirectLinkParser.parseOpaqueResultUri("evil://payment-result?sessionToken=ps_x"))
        assertTrue(
            PaymentRedirectLinkParser.isSafeExternalCheckoutUrl(
                "https://sandbox.zarinpal.com/pg/StartPay/A00001",
            ),
        )
        assertFalse(PaymentRedirectLinkParser.isSafeExternalCheckoutUrl("javascript:alert(1)"))
        assertFalse(PaymentRedirectLinkParser.isSafeExternalCheckoutUrl("https://bank.test/pay?merchant_id=secret"))
    }

    @Test
    fun forgedUnpaidSessionDoesNotClearCartUntilServerVerifies() =
        runBlocking {
            val koin = setupKoin()
            val paymentRepo = koin.get<PaymentRepository>()
            val orderRepo = koin.get<OrderRepository>()
            val cartRepo = koin.get<CartRepository>()

            val parsed =
                PaymentRedirectLinkParser.parseOpaqueResultUri(
                    "https://shop.example.ir/wp-json/carmilla/v1/api/payments/result" +
                        "?sessionToken=ps_forged_006&status=success&amount=1",
                )!!

            // 1. Server says PENDING_REDIRECT / paid=false -> cart MUST NOT clear despite status=success in URL
            simulatedStatus = "PENDING_REDIRECT"
            simulatedPaid = false
            simulatedExpired = false

            val vmUnpaid =
                PaymentViewModel(
                    GetOrderUseCase(orderRepo),
                    ClearCartUseCase(cartRepo),
                    GetPaymentSessionStatusUseCase(paymentRepo),
                )
            vmUnpaid.handleIntent(PaymentIntent.VerifyPayment(orderId = null, sessionToken = parsed.sessionToken))
            val unpaidState = vmUnpaid.state.filter { it.result !is AppResult.Loading }.first()
            assertTrue("Unpaid session must stay AppResult.Error", unpaidState.result is AppResult.Error)
            assertEquals("Cart must NOT be cleared on forged unpaid redirect", 0, cartClearCount)

            // 2. Expired session -> cart MUST NOT clear
            simulatedExpired = true
            val vmExpired =
                PaymentViewModel(
                    GetOrderUseCase(orderRepo),
                    ClearCartUseCase(cartRepo),
                    GetPaymentSessionStatusUseCase(paymentRepo),
                )
            vmExpired.handleIntent(PaymentIntent.VerifyPayment(orderId = null, sessionToken = parsed.sessionToken))
            val expiredState = vmExpired.state.filter { it.result !is AppResult.Loading }.first()
            assertTrue("Expired session must fail closed", expiredState.result is AppResult.Error)
            assertEquals("Cart must NOT be cleared on expired session", 0, cartClearCount)

            // 3. Authoritative server confirmation (VERIFIED + paid=true) -> cart IS cleared
            simulatedStatus = "VERIFIED"
            simulatedPaid = true
            simulatedExpired = false

            val vmPaid =
                PaymentViewModel(
                    GetOrderUseCase(orderRepo),
                    ClearCartUseCase(cartRepo),
                    GetPaymentSessionStatusUseCase(paymentRepo),
                )
            vmPaid.handleIntent(PaymentIntent.VerifyPayment(orderId = null, sessionToken = parsed.sessionToken))
            val paidState = vmPaid.state.filter { it.result !is AppResult.Loading }.first()
            assertTrue("Authoritative VERIFIED session must succeed", paidState.result is AppResult.Success)
            assertEquals("Cart must be cleared once after authoritative verify", 1, cartClearCount)
        }
    @Test
    fun hostedRequestOnlyAcceptsSupportedProviderDestinations() = runBlocking {
        val request = RequestPaymentUseCase(setupKoin().get())
        val destination = java.util.concurrent.atomic.AtomicReference("")
        val bodies = java.util.concurrent.ConcurrentLinkedQueue<String>()
        server.createContext("/api/payment/request") { exchange ->
            exchange.use {
                bodies.add(it.requestMethod + ":" + it.requestBody.bufferedReader().readText())
                val url = destination.get()
                val bytes = """{"paymentUrl":"$url"}""".toByteArray()
                it.responseHeaders.set("Content-Type", "application/json")
                it.sendResponseHeaders(if (url.isEmpty()) 403 else 200, bytes.size.toLong())
                it.responseBody.write(bytes)
            }
        }
        for (host in listOf("sandbox", "payment", "www")) {
            destination.set("https://$host.zarinpal.com/pg/StartPay/Test_123")
            assertEquals(AppResult.Success(destination.get()), request(901))
        }
        for (host in listOf("payment.zarinpal.com.evil.test", "payment.zarinpal.com@evil.test", "evil.test")) {
            destination.set("https://$host/pg/StartPay/Test_123")
            assertTrue(request(901) is AppResult.Error)
        }
        for (url in listOf("", "http://payment.zarinpal.com/pg/StartPay/Test_123",
            "https://payment.zarinpal.com/pg/StartPay/../redirect",
            "https://payment.zarinpal.com/pg/StartPay/Test?next=evil")) {
            destination.set(url)
            assertTrue(request(901) is AppResult.Error)
        }
        assertTrue(request(0) is AppResult.Error)
        assertEquals(10, bodies.size)
        assertTrue(bodies.all { it.startsWith("POST:") && it.contains("901") && !it.contains("merchant", true) })
    }
}
