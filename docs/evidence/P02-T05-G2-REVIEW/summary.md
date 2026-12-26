# شواهد بازبینی موردی `P02-T05-G2-REVIEW` — 34 هشدار `G2-PAYMENT-RECON`

- **تاریخ:** ۲۶ دسامبر ۲۰۲۶
- **کامیت مورد بررسی (`HEAD`):** `178c0fc474aa9187f680405b3861a118c9ff129b`
- **محیط Docker دورریختنی:** `WordPress 7.1.3` | `PHP 8.3.35` | `MariaDB 10.6.28-MariaDB-ubu2204` | `WooCommerce 11.4.1`
- **بستهٔ `WooCommerce` محلی:** `D:\woocommerce.11.4.1.zip` (`SHA-256: 6070f03b539574e8f74e1fecbe46f310f8319bdc5b75e67f2c080c1f0834b478`)
- **بستهٔ `carmilla-bridge`:** `PACKED=164` (`SHA-256: 87aab64278cfaf45d1b02dad5211ed427a1e7e862ee0763dc539301ce35539e6`)
- **تست واقعی اجراشده:** `wordpress/packages/carmilla-core/tests/test-payment-reconciliation-012.php`
- **نتیجه:** **`exitCode=0` — `17 passed, 0 failed`** (`3720ms`)
- **گزارش خام ماشین‌خوان:** [docker_test_report.json](docker_test_report.json)

---

## ۱. خلاصهٔ پوشش
- آشتی مالی روزانه و صف `mismatch` روی جداول اختصاصی پرداخت با خواندن تازهٔ DB
- **ملاحظهٔ شفافیت:** این تست‌ها نتیجهٔ رفتاری کل مسیر سرویس را در محیط واقعی WordPress/WooCommerce/MariaDB اثبات می‌کنند؛ در صورت نیاز به تفکیک تست هم‌زمانی یا شاخهٔ خطای موردی برای هر تک‌خط در مرحلهٔ سیاست‌گذاری مالک، همان ردیف می‌تواند جداگانه پروب شود.

---

## ۲. جدول خط‌به‌خط 34 هشدار

| شناسه | فایل:خط:ستون | قاعده | عبارت سورس | دلیل نیاز | شاهد تست | تصمیم |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `DQ-081` | `PaymentReconciliationService.php:101:19` | `DirectQuery` | `$exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) );` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `17/17 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-082` | `PaymentReconciliationService.php:101:19` | `NoCaching` | `$exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) );` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `17/17 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-083` | `PaymentReconciliationService.php:159:29` | `DirectQuery` | `$pending_rows = $wpdb->get_results(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `17/17 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-084` | `PaymentReconciliationService.php:159:29` | `NoCaching` | `$pending_rows = $wpdb->get_results(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `17/17 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-085` | `PaymentReconciliationService.php:278:29` | `DirectQuery` | `$wpdb->update(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `17/17 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-086` | `PaymentReconciliationService.php:278:29` | `NoCaching` | `$wpdb->update(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `17/17 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-087` | `PaymentReconciliationService.php:294:25` | `DirectQuery` | `$wpdb->update(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `17/17 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-088` | `PaymentReconciliationService.php:294:25` | `NoCaching` | `$wpdb->update(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `17/17 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-089` | `PaymentReconciliationService.php:310:30` | `DirectQuery` | `$verified_rows = $wpdb->get_results(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `17/17 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-090` | `PaymentReconciliationService.php:310:30` | `NoCaching` | `$verified_rows = $wpdb->get_results(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `17/17 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-091` | `PaymentReconciliationService.php:339:26` | `DirectQuery` | `$dead_rows = $wpdb->get_results(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `17/17 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-092` | `PaymentReconciliationService.php:339:26` | `NoCaching` | `$dead_rows = $wpdb->get_results(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `17/17 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-093` | `PaymentReconciliationService.php:407:24` | `DirectQuery` | `$intents = $wpdb->get_results(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `17/17 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-094` | `PaymentReconciliationService.php:407:24` | `NoCaching` | `$intents = $wpdb->get_results(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `17/17 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-095` | `PaymentReconciliationService.php:526:30` | `DirectQuery` | `$stuck_refunds = $wpdb->get_results(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `17/17 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-096` | `PaymentReconciliationService.php:526:30` | `NoCaching` | `$stuck_refunds = $wpdb->get_results(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `17/17 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-097` | `PaymentReconciliationService.php:580:39` | `DirectQuery` | `$has_intent = $wpdb->get_var(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `17/17 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-098` | `PaymentReconciliationService.php:580:39` | `NoCaching` | `$has_intent = $wpdb->get_var(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `17/17 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-099` | `PaymentReconciliationService.php:644:21` | `DirectQuery` | `$existing = $wpdb->get_row(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `17/17 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-100` | `PaymentReconciliationService.php:644:21` | `NoCaching` | `$existing = $wpdb->get_row(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `17/17 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-101` | `PaymentReconciliationService.php:653:13` | `DirectQuery` | `$wpdb->update(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `17/17 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-102` | `PaymentReconciliationService.php:653:13` | `NoCaching` | `$wpdb->update(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `17/17 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-103` | `PaymentReconciliationService.php:670:9` | `DirectQuery` | `$wpdb->insert(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `17/17 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-104` | `PaymentReconciliationService.php:707:21` | `DirectQuery` | `$rows = $wpdb->get_results(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `17/17 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-105` | `PaymentReconciliationService.php:707:21` | `NoCaching` | `$rows = $wpdb->get_results(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `17/17 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-106` | `PaymentReconciliationService.php:712:21` | `DirectQuery` | `$rows = $wpdb->get_results(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `17/17 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-107` | `PaymentReconciliationService.php:712:21` | `NoCaching` | `$rows = $wpdb->get_results(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `17/17 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-108` | `PaymentReconciliationService.php:761:18` | `DirectQuery` | `$row   = $wpdb->get_row(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `17/17 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-109` | `PaymentReconciliationService.php:761:18` | `NoCaching` | `$row   = $wpdb->get_row(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `17/17 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-110` | `PaymentReconciliationService.php:780:9` | `DirectQuery` | `$wpdb->update(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `17/17 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-111` | `PaymentReconciliationService.php:780:9` | `NoCaching` | `$wpdb->update(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `17/17 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-112` | `PaymentReconciliationService.php:813:33` | `DirectQuery` | `$open_count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE status = 'OPEN'", $table ) );` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `17/17 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-113` | `PaymentReconciliationService.php:813:33` | `NoCaching` | `$open_count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM %i WHERE status = 'OPEN'", $table ) );` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `17/17 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-114` | `PaymentReconciliationService.php:851:9` | `DirectQuery` | `$wpdb->insert(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `17/17 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |

---

## ۳. جمع‌بندی
- **پیشنهاد استثنای ضروری:** **`34` مورد**
- **پیشنهاد اصلاح سورس:** **`0`** | **شواهد ناکافی:** **`0`**
- **موارد دست‌نخورده:** کد تولیدی، تست‌های مخزن، گیت `check_plugin_check_baseline.cjs`، `allowlist`، تیک باز `P02-T05`، `ruleset` و PR `#37`.
