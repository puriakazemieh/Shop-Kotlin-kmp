# وضعیت مسدود `P02-T05-G6-REVIEW` — 34 هشدار `G6-PAYMENT-CHECKOUT-CALLBACK`

- **تاریخ:** ۲۶ دسامبر ۲۰۲۶
- **کامیت مورد بررسی (`HEAD`):** `c9fab5cec9e80811c2aea22c7106726efc49c0a3`
- **وضعیت:** **`BLOCKED`** (عدم امکان دانلود `WooCommerce` در شبکهٔ فعلی برای اجرای آزمون واقعی)
- **خطای واقعی آزمون (`wordpress/packages/carmilla-core/tests/test-payment-security-sec-023.php`):** `Class "WC_Product_Simple" not found`
- **خطای واقعی شبکه (پس از ۴ بار تلاش با retry):** `curl: (35) OpenSSL SSL_connect: SSL_ERROR_SYSCALL in connection to downloads.wordpress.org:443`
- **نکته:** تطبیق خط‌به‌خط تمام 34 ردیف با سورس `HEAD` بدون هیچ اختلاف خط/ستون انجام شد؛ اما طبق قوانین `AGENTS.md` تا زمان اجرای واقعی تست با `WooCommerce` فعال، هیچ موردی `PASS` یا `DONE` اعلام نمی‌شود.
- **گزارش خام:** [docker_test_report.json](docker_test_report.json)

## جدول تطبیق سورس (34 ردیف — منتظر WooCommerce)

| شناسه | فایل:خط:ستون | قاعده | عبارت سورس | وضعیت فعلی |
| :--- | :--- | :--- | :--- | :--- |
| `DQ-001` | `PaymentRestController.php:328:23` | `DirectQuery` | `$row    = $wpdb->get_row(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-002` | `PaymentRestController.php:328:23` | `NoCaching` | `$row    = $wpdb->get_row(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-003` | `CheckoutSessionService.php:137:21` | `DirectQuery` | `$inserted = $wpdb->insert(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-004` | `CheckoutSessionService.php:184:19` | `DirectQuery` | `$row    = $wpdb->get_row(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-005` | `CheckoutSessionService.php:184:19` | `NoCaching` | `$row    = $wpdb->get_row(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-006` | `CheckoutSessionService.php:355:19` | `DirectQuery` | `$row    = $wpdb->get_row(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-007` | `CheckoutSessionService.php:355:19` | `NoCaching` | `$row    = $wpdb->get_row(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-008` | `CheckoutSessionService.php:376:9` | `DirectQuery` | `$wpdb->insert(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-009` | `WC_Gateway_Carmilla_DigiPay.php:103:19` | `DirectQuery` | `$intent = $wpdb->get_row(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-010` | `WC_Gateway_Carmilla_DigiPay.php:103:19` | `NoCaching` | `$intent = $wpdb->get_row(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-027` | `HostedRedirectService.php:134:13` | `DirectQuery` | `$wpdb->update(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-028` | `HostedRedirectService.php:134:13` | `NoCaching` | `$wpdb->update(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-029` | `HostedRedirectService.php:144:13` | `DirectQuery` | `$wpdb->insert(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-030` | `HostedRedirectService.php:186:13` | `DirectQuery` | `$wpdb->update(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-031` | `HostedRedirectService.php:186:13` | `NoCaching` | `$wpdb->update(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-032` | `HostedRedirectService.php:222:13` | `DirectQuery` | `$wpdb->update(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-033` | `HostedRedirectService.php:222:13` | `NoCaching` | `$wpdb->update(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-034` | `HostedRedirectService.php:267:13` | `DirectQuery` | `$wpdb->update(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-035` | `HostedRedirectService.php:267:13` | `NoCaching` | `$wpdb->update(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-036` | `HostedRedirectService.php:293:13` | `DirectQuery` | `$wpdb->update(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-037` | `HostedRedirectService.php:293:13` | `NoCaching` | `$wpdb->update(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-038` | `HostedRedirectService.php:450:19` | `DirectQuery` | `$row    = $wpdb->get_row(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-039` | `HostedRedirectService.php:450:19` | `NoCaching` | `$row    = $wpdb->get_row(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-049` | `CallbackVerifierService.php:186:27` | `DirectQuery` | `$intent = $wpdb->get_row(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-050` | `CallbackVerifierService.php:186:27` | `NoCaching` | `$intent = $wpdb->get_row(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-051` | `CallbackVerifierService.php:414:20` | `DirectQuery` | `$updated = $wpdb->update(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-052` | `CallbackVerifierService.php:414:20` | `NoCaching` | `$updated = $wpdb->update(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-053` | `CallbackVerifierService.php:529:13` | `DirectQuery` | `$wpdb->update(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-054` | `CallbackVerifierService.php:529:13` | `NoCaching` | `$wpdb->update(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-055` | `CallbackVerifierService.php:560:9` | `DirectQuery` | `$wpdb->insert(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-056` | `CallbackVerifierService.php:585:19` | `DirectQuery` | `$row    = $wpdb->get_row(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-057` | `CallbackVerifierService.php:585:19` | `NoCaching` | `$row    = $wpdb->get_row(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-175` | `WC_Gateway_Carmilla_SnappPay.php:103:19` | `DirectQuery` | `$intent = $wpdb->get_row(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-176` | `WC_Gateway_Carmilla_SnappPay.php:103:19` | `NoCaching` | `$intent = $wpdb->get_row(` | **مسدود (نیازمند WooCommerce فعال)** |
