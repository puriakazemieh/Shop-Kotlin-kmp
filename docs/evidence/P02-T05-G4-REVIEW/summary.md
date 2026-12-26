# شواهد بازبینی موردی `P02-T05-G4-REVIEW` — 28 هشدار `G4-PAYMENT-REFUND`

- **تاریخ:** ۲۶ دسامبر ۲۰۲۶
- **کامیت مورد بررسی (`HEAD`):** `178c0fc474aa9187f680405b3861a118c9ff129b`
- **محیط Docker دورریختنی:** `WordPress 7.1.3` | `PHP 8.3.35` | `MariaDB 10.6.28-MariaDB-ubu2204` | `WooCommerce 11.4.1`
- **بستهٔ `WooCommerce` محلی:** `D:\woocommerce.11.4.1.zip` (`SHA-256: 6070f03b539574e8f74e1fecbe46f310f8319bdc5b75e67f2c080c1f0834b478`)
- **بستهٔ `carmilla-bridge`:** `PACKED=164` (`SHA-256: 87aab64278cfaf45d1b02dad5211ed427a1e7e862ee0763dc539301ce35539e6`)
- **تست واقعی اجراشده:** `wordpress/packages/carmilla-core/tests/test-zarinpal-refund-reverse-011.php`
- **نتیجه:** **`exitCode=0` — `28 passed, 0 failed`** (`4681ms`)
- **گزارش خام ماشین‌خوان:** [docker_test_report.json](docker_test_report.json)

---

## ۱. خلاصهٔ پوشش
- استرداد/برگشت زرین‌پال با idempotency، قفل و کنترل تراکنش روی جداول اختصاصی پرداخت/استرداد
- **ملاحظهٔ شفافیت:** این تست‌ها نتیجهٔ رفتاری کل مسیر سرویس را در محیط واقعی WordPress/WooCommerce/MariaDB اثبات می‌کنند؛ در صورت نیاز به تفکیک تست هم‌زمانی یا شاخهٔ خطای موردی برای هر تک‌خط در مرحلهٔ سیاست‌گذاری مالک، همان ردیف می‌تواند جداگانه پروب شود.

---

## ۲. جدول خط‌به‌خط 28 هشدار

| شناسه | فایل:خط:ستون | قاعده | عبارت سورس | دلیل نیاز | شاهد تست | تصمیم |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `DQ-147` | `ZarinPalRefundWorkflowService.php:144:29` | `DirectQuery` | `$existing = $wpdb->get_row(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `28/28 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-148` | `ZarinPalRefundWorkflowService.php:144:29` | `NoCaching` | `$existing = $wpdb->get_row(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `28/28 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-149` | `ZarinPalRefundWorkflowService.php:187:21` | `DirectQuery` | `$wpdb->insert(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `28/28 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-150` | `ZarinPalRefundWorkflowService.php:212:25` | `DirectQuery` | `$wpdb->update(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `28/28 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-151` | `ZarinPalRefundWorkflowService.php:212:25` | `NoCaching` | `$wpdb->update(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `28/28 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-152` | `ZarinPalRefundWorkflowService.php:222:25` | `DirectQuery` | `$wpdb->update(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `28/28 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-153` | `ZarinPalRefundWorkflowService.php:222:25` | `NoCaching` | `$wpdb->update(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `28/28 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-154` | `ZarinPalRefundWorkflowService.php:284:17` | `DirectQuery` | `$wpdb->update(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `28/28 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-155` | `ZarinPalRefundWorkflowService.php:284:17` | `NoCaching` | `$wpdb->update(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `28/28 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-156` | `ZarinPalRefundWorkflowService.php:295:21` | `DirectQuery` | `$wpdb->update(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `28/28 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-157` | `ZarinPalRefundWorkflowService.php:295:21` | `NoCaching` | `$wpdb->update(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `28/28 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-158` | `ZarinPalRefundWorkflowService.php:368:20` | `DirectQuery` | `$row_pre = $wpdb->get_row(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `28/28 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-159` | `ZarinPalRefundWorkflowService.php:368:20` | `NoCaching` | `$row_pre = $wpdb->get_row(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `28/28 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-160` | `ZarinPalRefundWorkflowService.php:383:27` | `DirectQuery` | `$refund = $wpdb->get_row(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `28/28 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-161` | `ZarinPalRefundWorkflowService.php:383:27` | `NoCaching` | `$refund = $wpdb->get_row(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `28/28 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-162` | `ZarinPalRefundWorkflowService.php:441:17` | `DirectQuery` | `$wpdb->update(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `28/28 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-163` | `ZarinPalRefundWorkflowService.php:441:17` | `NoCaching` | `$wpdb->update(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `28/28 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-164` | `ZarinPalRefundWorkflowService.php:452:17` | `DirectQuery` | `$wpdb->update(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `28/28 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-165` | `ZarinPalRefundWorkflowService.php:452:17` | `NoCaching` | `$wpdb->update(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `28/28 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-166` | `ZarinPalRefundWorkflowService.php:519:19` | `DirectQuery` | `$rows   = $wpdb->get_results(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `28/28 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-167` | `ZarinPalRefundWorkflowService.php:519:19` | `NoCaching` | `$rows   = $wpdb->get_results(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `28/28 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-168` | `ZarinPalRefundWorkflowService.php:577:19` | `DirectQuery` | `$rows   = $wpdb->get_results(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `28/28 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-169` | `ZarinPalRefundWorkflowService.php:577:19` | `NoCaching` | `$rows   = $wpdb->get_results(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `28/28 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-170` | `ZarinPalRefundWorkflowService.php:605:23` | `DirectQuery` | `$ts_str = $wpdb->get_var(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `28/28 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-171` | `ZarinPalRefundWorkflowService.php:605:23` | `NoCaching` | `$ts_str = $wpdb->get_var(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `28/28 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-172` | `ZarinPalRefundWorkflowService.php:649:19` | `DirectQuery` | `$row    = $wpdb->get_row(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `28/28 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-173` | `ZarinPalRefundWorkflowService.php:649:19` | `NoCaching` | `$row    = $wpdb->get_row(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `28/28 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-174` | `ZarinPalRefundWorkflowService.php:670:9` | `DirectQuery` | `$wpdb->insert(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `28/28 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |

---

## ۳. جمع‌بندی
- **پیشنهاد استثنای ضروری:** **`28` مورد**
- **پیشنهاد اصلاح سورس:** **`0`** | **شواهد ناکافی:** **`0`**
- **موارد دست‌نخورده:** کد تولیدی، تست‌های مخزن، گیت `check_plugin_check_baseline.cjs`، `allowlist`، تیک باز `P02-T05`، `ruleset` و PR `#37`.
