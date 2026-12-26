# وضعیت مسدود `P02-T05-G4-REVIEW` — 28 هشدار `G4-PAYMENT-REFUND`

- **تاریخ:** ۲۶ دسامبر ۲۰۲۶
- **کامیت مورد بررسی (`HEAD`):** `c9fab5cec9e80811c2aea22c7106726efc49c0a3`
- **وضعیت:** **`BLOCKED`** (عدم امکان دانلود `WooCommerce` در شبکهٔ فعلی برای اجرای آزمون واقعی)
- **خطای واقعی آزمون (`wordpress/packages/carmilla-core/tests/test-zarinpal-refund-reverse-011.php`):** `FAIL: WooCommerce must be active in test container.`
- **خطای واقعی شبکه (پس از ۴ بار تلاش با retry):** `curl: (35) OpenSSL SSL_connect: SSL_ERROR_SYSCALL in connection to downloads.wordpress.org:443`
- **نکته:** تطبیق خط‌به‌خط تمام 28 ردیف با سورس `HEAD` بدون هیچ اختلاف خط/ستون انجام شد؛ اما طبق قوانین `AGENTS.md` تا زمان اجرای واقعی تست با `WooCommerce` فعال، هیچ موردی `PASS` یا `DONE` اعلام نمی‌شود.
- **گزارش خام:** [docker_test_report.json](docker_test_report.json)

## جدول تطبیق سورس (28 ردیف — منتظر WooCommerce)

| شناسه | فایل:خط:ستون | قاعده | عبارت سورس | وضعیت فعلی |
| :--- | :--- | :--- | :--- | :--- |
| `DQ-147` | `ZarinPalRefundWorkflowService.php:144:29` | `DirectQuery` | `$existing = $wpdb->get_row(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-148` | `ZarinPalRefundWorkflowService.php:144:29` | `NoCaching` | `$existing = $wpdb->get_row(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-149` | `ZarinPalRefundWorkflowService.php:187:21` | `DirectQuery` | `$wpdb->insert(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-150` | `ZarinPalRefundWorkflowService.php:212:25` | `DirectQuery` | `$wpdb->update(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-151` | `ZarinPalRefundWorkflowService.php:212:25` | `NoCaching` | `$wpdb->update(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-152` | `ZarinPalRefundWorkflowService.php:222:25` | `DirectQuery` | `$wpdb->update(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-153` | `ZarinPalRefundWorkflowService.php:222:25` | `NoCaching` | `$wpdb->update(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-154` | `ZarinPalRefundWorkflowService.php:284:17` | `DirectQuery` | `$wpdb->update(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-155` | `ZarinPalRefundWorkflowService.php:284:17` | `NoCaching` | `$wpdb->update(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-156` | `ZarinPalRefundWorkflowService.php:295:21` | `DirectQuery` | `$wpdb->update(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-157` | `ZarinPalRefundWorkflowService.php:295:21` | `NoCaching` | `$wpdb->update(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-158` | `ZarinPalRefundWorkflowService.php:368:20` | `DirectQuery` | `$row_pre = $wpdb->get_row(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-159` | `ZarinPalRefundWorkflowService.php:368:20` | `NoCaching` | `$row_pre = $wpdb->get_row(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-160` | `ZarinPalRefundWorkflowService.php:383:27` | `DirectQuery` | `$refund = $wpdb->get_row(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-161` | `ZarinPalRefundWorkflowService.php:383:27` | `NoCaching` | `$refund = $wpdb->get_row(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-162` | `ZarinPalRefundWorkflowService.php:441:17` | `DirectQuery` | `$wpdb->update(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-163` | `ZarinPalRefundWorkflowService.php:441:17` | `NoCaching` | `$wpdb->update(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-164` | `ZarinPalRefundWorkflowService.php:452:17` | `DirectQuery` | `$wpdb->update(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-165` | `ZarinPalRefundWorkflowService.php:452:17` | `NoCaching` | `$wpdb->update(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-166` | `ZarinPalRefundWorkflowService.php:519:19` | `DirectQuery` | `$rows   = $wpdb->get_results(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-167` | `ZarinPalRefundWorkflowService.php:519:19` | `NoCaching` | `$rows   = $wpdb->get_results(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-168` | `ZarinPalRefundWorkflowService.php:577:19` | `DirectQuery` | `$rows   = $wpdb->get_results(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-169` | `ZarinPalRefundWorkflowService.php:577:19` | `NoCaching` | `$rows   = $wpdb->get_results(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-170` | `ZarinPalRefundWorkflowService.php:605:23` | `DirectQuery` | `$ts_str = $wpdb->get_var(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-171` | `ZarinPalRefundWorkflowService.php:605:23` | `NoCaching` | `$ts_str = $wpdb->get_var(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-172` | `ZarinPalRefundWorkflowService.php:649:19` | `DirectQuery` | `$row    = $wpdb->get_row(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-173` | `ZarinPalRefundWorkflowService.php:649:19` | `NoCaching` | `$row    = $wpdb->get_row(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-174` | `ZarinPalRefundWorkflowService.php:670:9` | `DirectQuery` | `$wpdb->insert(` | **مسدود (نیازمند WooCommerce فعال)** |
