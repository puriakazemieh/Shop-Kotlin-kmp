# شواهد بازبینی موردی `P02-T05-G6-REVIEW` — 34 هشدار `G6-PAYMENT-CHECKOUT-CALLBACK`

- **تاریخ:** ۲۶ دسامبر ۲۰۲۶
- **کامیت مورد بررسی (`HEAD`):** `178c0fc474aa9187f680405b3861a118c9ff129b`
- **محیط Docker دورریختنی:** `WordPress 7.1.3` | `PHP 8.3.35` | `MariaDB 10.6.28-MariaDB-ubu2204` | `WooCommerce 11.4.1`
- **بستهٔ `WooCommerce` محلی:** `D:\woocommerce.11.4.1.zip` (`SHA-256: 6070f03b539574e8f74e1fecbe46f310f8319bdc5b75e67f2c080c1f0834b478`)
- **بستهٔ `carmilla-bridge`:** `PACKED=164` (`SHA-256: 87aab64278cfaf45d1b02dad5211ed427a1e7e862ee0763dc539301ce35539e6`)
- **تست واقعی اجراشده:** `wordpress/packages/carmilla-core/tests/test-payment-security-sec-023.php`
- **نتیجه:** **`exitCode=0` — `42 passed, 0 failed`** (`1922ms`)
- **گزارش خام ماشین‌خوان:** [docker_test_report.json](docker_test_report.json)

---

## ۱. خلاصهٔ پوشش
- ممیزی امنیتی پرداخت شامل BOLA/IDOR، HMAC، جلوگیری از replay و تطبیق ۳ میزبان
- **ملاحظهٔ شفافیت:** این تست‌ها نتیجهٔ رفتاری کل مسیر سرویس را در محیط واقعی WordPress/WooCommerce/MariaDB اثبات می‌کنند؛ در صورت نیاز به تفکیک تست هم‌زمانی یا شاخهٔ خطای موردی برای هر تک‌خط در مرحلهٔ سیاست‌گذاری مالک، همان ردیف می‌تواند جداگانه پروب شود.

---

## ۲. جدول خط‌به‌خط 34 هشدار

| شناسه | فایل:خط:ستون | قاعده | عبارت سورس | دلیل نیاز | شاهد تست | تصمیم |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `DQ-001` | `PaymentRestController.php:328:23` | `DirectQuery` | `$row    = $wpdb->get_row(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `42/42 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-002` | `PaymentRestController.php:328:23` | `NoCaching` | `$row    = $wpdb->get_row(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `42/42 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-003` | `CheckoutSessionService.php:137:21` | `DirectQuery` | `$inserted = $wpdb->insert(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `42/42 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-004` | `CheckoutSessionService.php:184:19` | `DirectQuery` | `$row    = $wpdb->get_row(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `42/42 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-005` | `CheckoutSessionService.php:184:19` | `NoCaching` | `$row    = $wpdb->get_row(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `42/42 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-006` | `CheckoutSessionService.php:355:19` | `DirectQuery` | `$row    = $wpdb->get_row(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `42/42 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-007` | `CheckoutSessionService.php:355:19` | `NoCaching` | `$row    = $wpdb->get_row(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `42/42 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-008` | `CheckoutSessionService.php:376:9` | `DirectQuery` | `$wpdb->insert(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `42/42 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-009` | `WC_Gateway_Carmilla_DigiPay.php:103:19` | `DirectQuery` | `$intent = $wpdb->get_row(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `42/42 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-010` | `WC_Gateway_Carmilla_DigiPay.php:103:19` | `NoCaching` | `$intent = $wpdb->get_row(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `42/42 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-027` | `HostedRedirectService.php:134:13` | `DirectQuery` | `$wpdb->update(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `42/42 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-028` | `HostedRedirectService.php:134:13` | `NoCaching` | `$wpdb->update(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `42/42 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-029` | `HostedRedirectService.php:144:13` | `DirectQuery` | `$wpdb->insert(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `42/42 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-030` | `HostedRedirectService.php:186:13` | `DirectQuery` | `$wpdb->update(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `42/42 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-031` | `HostedRedirectService.php:186:13` | `NoCaching` | `$wpdb->update(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `42/42 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-032` | `HostedRedirectService.php:222:13` | `DirectQuery` | `$wpdb->update(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `42/42 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-033` | `HostedRedirectService.php:222:13` | `NoCaching` | `$wpdb->update(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `42/42 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-034` | `HostedRedirectService.php:267:13` | `DirectQuery` | `$wpdb->update(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `42/42 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-035` | `HostedRedirectService.php:267:13` | `NoCaching` | `$wpdb->update(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `42/42 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-036` | `HostedRedirectService.php:293:13` | `DirectQuery` | `$wpdb->update(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `42/42 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-037` | `HostedRedirectService.php:293:13` | `NoCaching` | `$wpdb->update(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `42/42 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-038` | `HostedRedirectService.php:450:19` | `DirectQuery` | `$row    = $wpdb->get_row(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `42/42 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-039` | `HostedRedirectService.php:450:19` | `NoCaching` | `$row    = $wpdb->get_row(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `42/42 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-049` | `CallbackVerifierService.php:186:27` | `DirectQuery` | `$intent = $wpdb->get_row(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `42/42 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-050` | `CallbackVerifierService.php:186:27` | `NoCaching` | `$intent = $wpdb->get_row(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `42/42 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-051` | `CallbackVerifierService.php:414:20` | `DirectQuery` | `$updated = $wpdb->update(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `42/42 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-052` | `CallbackVerifierService.php:414:20` | `NoCaching` | `$updated = $wpdb->update(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `42/42 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-053` | `CallbackVerifierService.php:529:13` | `DirectQuery` | `$wpdb->update(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `42/42 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-054` | `CallbackVerifierService.php:529:13` | `NoCaching` | `$wpdb->update(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `42/42 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-055` | `CallbackVerifierService.php:560:9` | `DirectQuery` | `$wpdb->insert(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `42/42 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-056` | `CallbackVerifierService.php:585:19` | `DirectQuery` | `$row    = $wpdb->get_row(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `42/42 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-057` | `CallbackVerifierService.php:585:19` | `NoCaching` | `$row    = $wpdb->get_row(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `42/42 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-175` | `WC_Gateway_Carmilla_SnappPay.php:103:19` | `DirectQuery` | `$intent = $wpdb->get_row(` | جدول اختصاصی تراکنشی پرداخت خارج از `WP_Query` | `42/42 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |
| `DQ-176` | `WC_Gateway_Carmilla_SnappPay.php:103:19` | `NoCaching` | `$intent = $wpdb->get_row(` | خواندن/تراکنش تازهٔ مالی زیر قفل یا مسیر تایید؛ کش ممکن است دادهٔ کهنه بسازد | `42/42 PASS` (`exit=0`) | **پیشنهاد استثنای ضروری** |

---

## ۳. جمع‌بندی
- **پیشنهاد استثنای ضروری:** **`34` مورد**
- **پیشنهاد اصلاح سورس:** **`0`** | **شواهد ناکافی:** **`0`**
- **موارد دست‌نخورده:** کد تولیدی، تست‌های مخزن، گیت `check_plugin_check_baseline.cjs`، `allowlist`، تیک باز `P02-T05`، `ruleset` و PR `#37`.
