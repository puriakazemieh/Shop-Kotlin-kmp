# وضعیت مسدود `P02-T05-G2-REVIEW` — 34 هشدار `G2-PAYMENT-RECON`

- **تاریخ:** ۲۶ دسامبر ۲۰۲۶
- **کامیت مورد بررسی (`HEAD`):** `c9fab5cec9e80811c2aea22c7106726efc49c0a3`
- **وضعیت:** **`BLOCKED`** (عدم امکان دانلود `WooCommerce` در شبکهٔ فعلی برای اجرای آزمون واقعی)
- **خطای واقعی آزمون (`wordpress/packages/carmilla-core/tests/test-payment-reconciliation-012.php`):** `FAIL: WooCommerce must be active in test container.`
- **خطای واقعی شبکه (پس از ۴ بار تلاش با retry):** `curl: (35) OpenSSL SSL_connect: SSL_ERROR_SYSCALL in connection to downloads.wordpress.org:443`
- **نکته:** تطبیق خط‌به‌خط تمام 34 ردیف با سورس `HEAD` بدون هیچ اختلاف خط/ستون انجام شد؛ اما طبق قوانین `AGENTS.md` تا زمان اجرای واقعی تست با `WooCommerce` فعال، هیچ موردی `PASS` یا `DONE` اعلام نمی‌شود.
- **گزارش خام:** [docker_test_report.json](docker_test_report.json)

## جدول تطبیق سورس (34 ردیف — منتظر WooCommerce)

| شناسه | فایل:خط:ستون | قاعده | عبارت سورس | وضعیت فعلی |
| :--- | :--- | :--- | :--- | :--- |
| `DQ-081` | `PaymentReconciliationService.php:101:19` | `DirectQuery` | `$exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) );` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-082` | `PaymentReconciliationService.php:101:19` | `NoCaching` | `$exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) );` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-083` | `PaymentReconciliationService.php:159:29` | `DirectQuery` | `$pending_rows = $wpdb->get_results(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-084` | `PaymentReconciliationService.php:159:29` | `NoCaching` | `$pending_rows = $wpdb->get_results(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-085` | `PaymentReconciliationService.php:278:29` | `DirectQuery` | `$wpdb->update(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-086` | `PaymentReconciliationService.php:278:29` | `NoCaching` | `$wpdb->update(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-087` | `PaymentReconciliationService.php:294:25` | `DirectQuery` | `$wpdb->update(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-088` | `PaymentReconciliationService.php:294:25` | `NoCaching` | `$wpdb->update(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-089` | `PaymentReconciliationService.php:310:30` | `DirectQuery` | `$verified_rows = $wpdb->get_results(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-090` | `PaymentReconciliationService.php:310:30` | `NoCaching` | `$verified_rows = $wpdb->get_results(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-091` | `PaymentReconciliationService.php:339:26` | `DirectQuery` | `$dead_rows = $wpdb->get_results(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-092` | `PaymentReconciliationService.php:339:26` | `NoCaching` | `$dead_rows = $wpdb->get_results(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-093` | `PaymentReconciliationService.php:407:24` | `DirectQuery` | `$intents = $wpdb->get_results(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-094` | `PaymentReconciliationService.php:407:24` | `NoCaching` | `$intents = $wpdb->get_results(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-095` | `PaymentReconciliationService.php:526:30` | `DirectQuery` | `$stuck_refunds = $wpdb->get_results(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-096` | `PaymentReconciliationService.php:526:30` | `NoCaching` | `$stuck_refunds = $wpdb->get_results(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-097` | `PaymentReconciliationService.php:580:39` | `DirectQuery` | `$has_intent = $wpdb->get_var(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-098` | `PaymentReconciliationService.php:580:39` | `NoCaching` | `$has_intent = $wpdb->get_var(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-099` | `PaymentReconciliationService.php:644:21` | `DirectQuery` | `$existing = $wpdb->get_row(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-100` | `PaymentReconciliationService.php:644:21` | `NoCaching` | `$existing = $wpdb->get_row(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-101` | `PaymentReconciliationService.php:653:13` | `DirectQuery` | `$wpdb->update(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-102` | `PaymentReconciliationService.php:653:13` | `NoCaching` | `$wpdb->update(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-103` | `PaymentReconciliationService.php:670:9` | `DirectQuery` | `$wpdb->insert(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-104` | `PaymentReconciliationService.php:707:21` | `DirectQuery` | `$rows = $wpdb->get_results(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-105` | `PaymentReconciliationService.php:707:21` | `NoCaching` | `$rows = $wpdb->get_results(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-106` | `PaymentReconciliationService.php:712:21` | `DirectQuery` | `$rows = $wpdb->get_results(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-107` | `PaymentReconciliationService.php:712:21` | `NoCaching` | `$rows = $wpdb->get_results(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-108` | `PaymentReconciliationService.php:761:18` | `DirectQuery` | `$row   = $wpdb->get_row(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-109` | `PaymentReconciliationService.php:761:18` | `NoCaching` | `$row   = $wpdb->get_row(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-110` | `PaymentReconciliationService.php:780:9` | `DirectQuery` | `$wpdb->update(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-111` | `PaymentReconciliationService.php:780:9` | `NoCaching` | `$wpdb->update(` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-112` | `PaymentReconciliationService.php:813:33` | `DirectQuery` | `$open_count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE status = 'OPEN'", $table ) );` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-113` | `PaymentReconciliationService.php:813:33` | `NoCaching` | `$open_count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE status = 'OPEN'", $table ) );` | **مسدود (نیازمند WooCommerce فعال)** |
| `DQ-114` | `PaymentReconciliationService.php:851:9` | `DirectQuery` | `$wpdb->insert(` | **مسدود (نیازمند WooCommerce فعال)** |
