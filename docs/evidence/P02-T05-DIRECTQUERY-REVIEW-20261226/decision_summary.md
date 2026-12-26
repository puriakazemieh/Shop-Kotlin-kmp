# خلاصهٔ تصمیم مالک — بازبینی موردی `DirectQuery` و `NoCaching` (مرحلهٔ اول)

- **شناسهٔ بازبینی:** `P02-T05-DIRECTQUERY-REVIEW-20261226`
- **کامیت سورس (`HEAD`):** `4e2396d385f15923a9d048854e78af4995148246` (درخت سورس یکسان با `6d0e476403ea57d96422fa85bea9c2922349b8e6`)
- **سیاست مرجع فعال:** `59f4b4fb:tools/code-quality/check_plugin_check_baseline.cjs` (`git diff 59f4b4fb` خالی — هیچ استثنای جدیدی در گیت فعال نیست)
- **PR `#37`:** `open`، ادغام‌نشده، `head_sha=6d0e476403ea57d96422fa85bea9c2922349b8e6`
- **گزارش خام مرجع (SHA-256):** `5545a2c61762086b2c15490094685dcbecb4f8e451ede84e1069417ac9f9cb56` (`docs/evidence/P02-T05-ARCH-DISPOSITIONS-20261222/plugin-check-current.txt.gz`)
- **جدول تک‌تک مصداق‌ها (SHA-256):** `dbab5e5827bfac1182c2a4f17ad250288f40cada7fe39c1e2658e528e2cbc66e` ([directquery_review_table.json](directquery_review_table.json))
- **محدودیت محیطی این نوبت:** سرویس Docker Desktop در دسترس نبود (`npipe:////./pipe/dockerDesktopLinuxEngine` یافت نشد)، بنابراین اسکن مجدد و اجرای محلی تست‌های PHP داخل کانتینر در این نوبت انجام نشد.

---

## ۱. شمارش کل یافته‌های خارج از سیاست `59f4b4fb`

- **کل یافته‌های خارج از سیاست `59f4b4fb`:** **`323`** (`ERROR=0`، `WARNING=323`)
  - بخش **`DirectQuery` / `NoCaching` / `SchemaChange`:** **`284`** (`DQ-001` تا `DQ-284`)
  - بخش **سایر موارد (جدا از `DirectQuery`):** **`39`** (`OTHER-001` تا `OTHER-039`)
- **موارد منطبق با `allow` تاریخی `59f4b4fb`:** **`73`** (`CHANGED=0`، `MUST_DISAPPEAR=0`)
- **تفکیک پیشنهادی:**
  - **استثنای ضروری پیشنهادی (جداول تراکنشی/اتمیک):** **`247`** (که از این تعداد، **`17`** مورد در `G9-USER-INTEGRITY-DELETION` دارای اجرای سبز واقعی در CI `6d0e4764` هستند و **`230`** مورد منتظر اجرای محلی تست‌ها پس از روشن‌شدن Docker هستند)
  - **شواهد ناکافی / تصمیم باز:** **`76`** (`29` `G10` + `8` `G11` + `35` `OTHER-META-QUERY` + `2` `OTHER-I18N` + `2` `OTHER-CONST`)

---

## ۲. گروه‌های استثنای پیشنهادی (`DQ-001` .. `DQ-284`)

| شناسهٔ گروه | تعداد | وضعیت پیشنهاد | تست پشتیبان | وضعیت اجرای تست | مالک فنی | شرط بازبینی |
| :--- | :---: | :---: | :--- | :--- | :--- | :--- |
| **`G9-USER-INTEGRITY-DELETION`** | ۱۷ | **استثنای ضروری پیشنهادی (دارای تست سبز CI)** | `smoke-managed-user-deletion-real-wp.php` | **پاس‌شده روی CI `6d0e4764`** (`PR Gate 51098211552` — ۲۷/۲۷) | Identity & Security Owner | تغییر سیاست حذف کاربر |
| **`G1-PAYMENT-LOCK`** | ۲۳ | استثنای ضروری پیشنهادی (نیازمند اجرای تست محلی) | `test-payment-core-002.php` | اجرا نشده در این نوبت (Docker متوقف) | Payment Platform Owner | تغییر state machine پرداخت |
| **`G2-PAYMENT-RECON`** | ۳۴ | استثنای ضروری پیشنهادی (نیازمند اجرای تست محلی) | `test-payment-reconciliation-012.php` | اجرا نشده در این نوبت (Docker متوقف) | Payment Platform Owner | تغییر کرون آشتی مالی |
| **`G3-PAYMENT-OUTBOX`** | ۳۲ | استثنای ضروری پیشنهادی (نیازمند اجرای تست محلی) | `test-payment-regression-matrix-021.php` | اجرا نشده در این نوبت (Docker متوقف) | Payment Platform Owner | تغییر الگوی Outbox |
| **`G4-PAYMENT-REFUND`** | ۲۸ | استثنای ضروری پیشنهادی (نیازمند اجرای تست محلی) | `test-zarinpal-refund-reverse-011.php` | اجرا نشده در این نوبت (Docker متوقف) | Payment Platform Owner | تغییر جریان استرداد |
| **`G5-PAYMENT-SETTLEMENT`** | ۱۶ | استثنای ضروری پیشنهادی (نیازمند اجرای تست محلی) | `test-settlement-ledger-013.php` | اجرا نشده در این نوبت (Docker متوقف) | Payment Platform Owner | تغییر ساختار دفتر کل |
| **`G6-PAYMENT-CHECKOUT-CALLBACK`** | ۳۴ | استثنای ضروری پیشنهادی (نیازمند اجرای تست محلی) | `test-payment-security-sec-023.php` | اجرا نشده در این نوبت (Docker متوقف) | Payment Platform Owner | تغییر قرارداد callback |
| **`G7-PAYMENT-SCHEMA-DDL`** | ۲۱ | استثنای ضروری پیشنهادی (نیازمند اجرای تست محلی) | `test-payment-schema-003.php` | اجرا نشده در این نوبت (Docker متوقف) | Database/Migration Owner | تغییر نسخهٔ schema |
| **`G8-CLINIC-BOOKING-LOCK`** | ۴۲ | استثنای ضروری پیشنهادی (نیازمند اجرای تست محلی) | `smoke-booking-atomic-real-wp.php` | اجرا نشده در این نوبت (Docker متوقف) | Clinic Domain Owner | تغییر منطق قفل اسلات |
| **`G10-OWNERSHIP-INDEX-MIGRATION`** | ۲۹ | **شواهد ناکافی / تصمیم باز** | `test-seed-importer-002.php` | اجرا نشده در این نوبت (Docker متوقف) | Core Platform Owner | بررسی کش کوتاه‌مدت در فاز ۰۴ |
| **`G11-OTHER-DIRECTQUERY`** | ۸ | **شواهد ناکافی / تصمیم باز** | `N/A` | اجرا نشده | WordPress Core Maintainer | بررسی موردی |

---

## ۳. موارد غیر `DirectQuery` خارج از سیاست `59f4b4fb` (`OTHER-001` .. `OTHER-039`)

| شناسهٔ گروه | تعداد | وضعیت | علت / شرط حذف |
| :--- | :---: | :---: | :--- |
| **`OTHER-META-QUERY`** | ۳۵ | شواهد ناکافی / تصمیم باز | کوئری‌های محدود `meta_key`/`meta_value`/`meta_query`/`post__not_in`/`exclude` — فاز ۰۴ |
| **`OTHER-I18N`** | ۲ | شواهد ناکافی / تصمیم باز | `load_plugin_textdomainFound` — تا ارتقای `Requires at least` به `6.7+` |
| **`OTHER-CONST`** | ۲ | شواهد ناکافی / تصمیم باز | ثابت‌های عمومی `CB_REST_NAMESPACE` و `CB_VERSION` |

---

## ۴. سؤال تأیید صریح مالک

> **«کدام شناسه‌ها یا گروه‌های مشخص از این نسخهٔ فهرست (`SHA-256: dbab5e5827bfac1182c2a4f17ad250288f40cada7fe39c1e2658e528e2cbc66e`) را تأیید می‌کنید؟»**

**محدودیت وضعیت در این مرحله:** هیچ استثنای جدیدی وارد `tools/code-quality/check_plugin_check_baseline.cjs` نشده است و **`P02-T05`** همچنان **باز (`[ ]`)** است.
