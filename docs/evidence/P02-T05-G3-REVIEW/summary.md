# وضعیت مسدود `P02-T05-G3-REVIEW` — 32 هشدار `G3-PAYMENT-OUTBOX`

- **تاریخ:** ۲۶ دسامبر ۲۰۲۶
- **کامیت مورد بررسی (`HEAD`):** `c9fab5cec9e80811c2aea22c7106726efc49c0a3`
- **وضعیت:** **`BLOCKED`** (عدم امکان دانلود `WooCommerce` در شبکهٔ فعلی برای اجرای آزمون واقعی)
- **خطای واقعی آزمون (`wordpress/packages/carmilla-core/tests/test-payment-regression-matrix-021.php`):** `Call to undefined function wc_create_order()`
- **خطای واقعی شبکه (پس از ۴ بار تلاش با retry):** `curl: (35) OpenSSL SSL_connect: SSL_ERROR_SYSCALL in connection to downloads.wordpress.org:443`
- **نکته:** تطبیق خط‌به‌خط تمام 32 ردیف با سورس `HEAD` بدون هیچ اختلاف خط/ستون انجام شد؛ اما طبق قوانین `AGENTS.md` تا زمان اجرای واقعی تست با `WooCommerce` فعال، هیچ موردی `PASS` یا `DONE` اعلام نمی‌شود.
- **گزارش خام:** [docker_test_report.json](docker_test_report.json)

## جدول تطبیق سورس (32 ردیف — منتظر WooCommerce)

| شناسه | فایل:خط:ستون | قاعده | عبارت سورس | وضعیت فعلی |
| :--- | :--- | :--- | :--- | :--- |
| `DQ-115` | `OutboxFulfillmentService.php:52:19` | `DirectQuery` | `$intent = $wpdb->get_row(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-116` | `OutboxFulfillmentService.php:52:19` | `NoCaching` | `$intent = $wpdb->get_row(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-117` | `OutboxFulfillmentService.php:61:23` | `DirectQuery` | `$existing   = $wpdb->get_row(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-118` | `OutboxFulfillmentService.php:61:23` | `NoCaching` | `$existing   = $wpdb->get_row(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-119` | `OutboxFulfillmentService.php:79:21` | `DirectQuery` | `$inserted = $wpdb->insert(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-120` | `OutboxFulfillmentService.php:95:22` | `DirectQuery` | `$raced = $wpdb->get_row(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-121` | `OutboxFulfillmentService.php:95:22` | `NoCaching` | `$raced = $wpdb->get_row(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-122` | `OutboxFulfillmentService.php:118:19` | `DirectQuery` | `$intent = $wpdb->get_row(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-123` | `OutboxFulfillmentService.php:118:19` | `NoCaching` | `$intent = $wpdb->get_row(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-124` | `OutboxFulfillmentService.php:127:23` | `DirectQuery` | `$existing   = $wpdb->get_row(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-125` | `OutboxFulfillmentService.php:127:23` | `NoCaching` | `$existing   = $wpdb->get_row(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-126` | `OutboxFulfillmentService.php:143:9` | `DirectQuery` | `$wpdb->insert(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-127` | `OutboxFulfillmentService.php:170:19` | `DirectQuery` | `$rows   = $wpdb->get_results(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-128` | `OutboxFulfillmentService.php:170:19` | `NoCaching` | `$rows   = $wpdb->get_results(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-129` | `OutboxFulfillmentService.php:206:19` | `DirectQuery` | `$rows   = $wpdb->get_results(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-130` | `OutboxFulfillmentService.php:206:19` | `NoCaching` | `$rows   = $wpdb->get_results(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-131` | `OutboxFulfillmentService.php:271:18` | `DirectQuery` | `$fresh = $wpdb->get_row(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-132` | `OutboxFulfillmentService.php:271:18` | `NoCaching` | `$fresh = $wpdb->get_row(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-133` | `OutboxFulfillmentService.php:279:19` | `DirectQuery` | `$intent = $wpdb->get_row(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-134` | `OutboxFulfillmentService.php:279:19` | `NoCaching` | `$intent = $wpdb->get_row(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-135` | `OutboxFulfillmentService.php:288:9` | `DirectQuery` | `$wpdb->update(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-136` | `OutboxFulfillmentService.php:288:9` | `NoCaching` | `$wpdb->update(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-137` | `OutboxFulfillmentService.php:311:21` | `DirectQuery` | `$wpdb->update(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-138` | `OutboxFulfillmentService.php:311:21` | `NoCaching` | `$wpdb->update(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-139` | `OutboxFulfillmentService.php:324:17` | `DirectQuery` | `$wpdb->update(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-140` | `OutboxFulfillmentService.php:324:17` | `NoCaching` | `$wpdb->update(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-141` | `OutboxFulfillmentService.php:336:9` | `DirectQuery` | `$wpdb->update(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-142` | `OutboxFulfillmentService.php:336:9` | `NoCaching` | `$wpdb->update(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-143` | `OutboxFulfillmentService.php:447:13` | `DirectQuery` | `$wpdb->update(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-144` | `OutboxFulfillmentService.php:447:13` | `NoCaching` | `$wpdb->update(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-145` | `OutboxFulfillmentService.php:454:13` | `DirectQuery` | `$wpdb->insert(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-146` | `OutboxFulfillmentService.php:531:9` | `DirectQuery` | `$wpdb->insert(` | **مسدود (نیازمند WooCommerce فعال)** |
