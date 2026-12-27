# شواهد بازبینی موردی `P02-T05-G3-REVIEW` — 32 هشدار `G3-PAYMENT-OUTBOX`

- **تاریخ:** ۲۶ دسامبر ۲۰۲۶
- **کامیت مورد بررسی (`HEAD`):** `178c0fc474aa9187f680405b3861a118c9ff129b`
- **محیط Docker دورریختنی:** `WordPress 7.1.3` | `PHP 8.3.35` | `MariaDB 10.6.28-MariaDB-ubu2204` | `WooCommerce 11.4.1`
- **بستهٔ `WooCommerce` محلی:** `D:\woocommerce.11.4.1.zip` (`SHA-256: 6070f03b539574e8f74e1fecbe46f310f8319bdc5b75e67f2c080c1f0834b478`)
- **بستهٔ `carmilla-bridge`:** `PACKED=164` (`SHA-256: 87aab64278cfaf45d1b02dad5211ed427a1e7e862ee0763dc539301ce35539e6`)
- **تست واقعی اجراشده:** `wordpress/packages/carmilla-core/tests/test-payment-regression-matrix-021.php`
- **نتیجه:** **`exitCode=0` — `45 passed, 0 failed`** (`5434ms`)
- **گزارش خام ماشین‌خوان:** [docker_test_report.json](docker_test_report.json)

---

## ۱. خلاصهٔ پوشش
- ماتریس ۳ میزبان (`theme`/`plugin`/`co-install`) شامل جلوگیری از ثبت تکراری و `outbox single-grant` (با آماده‌سازی schema پیش از اجرای تکی)
- **ملاحظهٔ شفافیت:** این تست‌ها نتیجهٔ رفتاری کل مسیر سرویس را در محیط واقعی WordPress/WooCommerce/MariaDB اثبات می‌کنند؛ در صورت نیاز به تفکیک تست هم‌زمانی یا شاخهٔ خطای موردی برای هر تک‌خط در مرحلهٔ سیاست‌گذاری مالک، همان ردیف می‌تواند جداگانه پروب شود.

---

## ۲. جدول خط‌به‌خط 32 هشدار

| شناسه | فایل:خط:ستون | قاعده | عبارت سورس | دلیل نیاز | شاهد تست | تصمیم |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `DQ-115` | `OutboxFulfillmentService.php:52:19` | `DirectQuery` | `$intent = $wpdb->get_row(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `45/45 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-116` | `OutboxFulfillmentService.php:52:19` | `NoCaching` | `$intent = $wpdb->get_row(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `45/45 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-117` | `OutboxFulfillmentService.php:61:23` | `DirectQuery` | `$existing   = $wpdb->get_row(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `45/45 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-118` | `OutboxFulfillmentService.php:61:23` | `NoCaching` | `$existing   = $wpdb->get_row(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `45/45 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-119` | `OutboxFulfillmentService.php:79:21` | `DirectQuery` | `$inserted = $wpdb->insert(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `45/45 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-120` | `OutboxFulfillmentService.php:95:22` | `DirectQuery` | `$raced = $wpdb->get_row(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `45/45 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-121` | `OutboxFulfillmentService.php:95:22` | `NoCaching` | `$raced = $wpdb->get_row(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `45/45 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-122` | `OutboxFulfillmentService.php:118:19` | `DirectQuery` | `$intent = $wpdb->get_row(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `45/45 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-123` | `OutboxFulfillmentService.php:118:19` | `NoCaching` | `$intent = $wpdb->get_row(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `45/45 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-124` | `OutboxFulfillmentService.php:127:23` | `DirectQuery` | `$existing   = $wpdb->get_row(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `45/45 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-125` | `OutboxFulfillmentService.php:127:23` | `NoCaching` | `$existing   = $wpdb->get_row(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `45/45 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-126` | `OutboxFulfillmentService.php:143:9` | `DirectQuery` | `$wpdb->insert(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `45/45 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-127` | `OutboxFulfillmentService.php:170:19` | `DirectQuery` | `$rows   = $wpdb->get_results(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `45/45 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-128` | `OutboxFulfillmentService.php:170:19` | `NoCaching` | `$rows   = $wpdb->get_results(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `45/45 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-129` | `OutboxFulfillmentService.php:206:19` | `DirectQuery` | `$rows   = $wpdb->get_results(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `45/45 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-130` | `OutboxFulfillmentService.php:206:19` | `NoCaching` | `$rows   = $wpdb->get_results(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `45/45 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-131` | `OutboxFulfillmentService.php:271:18` | `DirectQuery` | `$fresh = $wpdb->get_row(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `45/45 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-132` | `OutboxFulfillmentService.php:271:18` | `NoCaching` | `$fresh = $wpdb->get_row(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `45/45 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-133` | `OutboxFulfillmentService.php:279:19` | `DirectQuery` | `$intent = $wpdb->get_row(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `45/45 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-134` | `OutboxFulfillmentService.php:279:19` | `NoCaching` | `$intent = $wpdb->get_row(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `45/45 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-135` | `OutboxFulfillmentService.php:288:9` | `DirectQuery` | `$wpdb->update(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `45/45 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-136` | `OutboxFulfillmentService.php:288:9` | `NoCaching` | `$wpdb->update(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `45/45 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-137` | `OutboxFulfillmentService.php:311:21` | `DirectQuery` | `$wpdb->update(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `45/45 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-138` | `OutboxFulfillmentService.php:311:21` | `NoCaching` | `$wpdb->update(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `45/45 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-139` | `OutboxFulfillmentService.php:324:17` | `DirectQuery` | `$wpdb->update(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `45/45 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-140` | `OutboxFulfillmentService.php:324:17` | `NoCaching` | `$wpdb->update(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `45/45 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-141` | `OutboxFulfillmentService.php:336:9` | `DirectQuery` | `$wpdb->update(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `45/45 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-142` | `OutboxFulfillmentService.php:336:9` | `NoCaching` | `$wpdb->update(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `45/45 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-143` | `OutboxFulfillmentService.php:447:13` | `DirectQuery` | `$wpdb->update(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `45/45 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-144` | `OutboxFulfillmentService.php:447:13` | `NoCaching` | `$wpdb->update(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `45/45 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-145` | `OutboxFulfillmentService.php:454:13` | `DirectQuery` | `$wpdb->insert(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `45/45 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-146` | `OutboxFulfillmentService.php:531:9` | `DirectQuery` | `$wpdb->insert(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `45/45 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |

---

## ۳. جمع‌بندی
- **پیشنهاد استثنای ضروری:** **`32` مورد**
- **پیشنهاد اصلاح سورس:** **`0`** | **شواهد ناکافی:** **`0`**
- **موارد دست‌نخورده:** کد تولیدی، تست‌های مخزن، گیت `check_plugin_check_baseline.cjs`، `allowlist`، تیک باز `P02-T05`، `ruleset` و PR `#37`.
