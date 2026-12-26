# شواهد بازبینی موردی `P02-T05-G8C-SLOTS` — ۲ هشدار `DQ-257` و `DQ-258`

- **تاریخ:** ۲۶ دسامبر ۲۰۲۶
- **کامیت مورد بررسی (`HEAD`):** `87250561f9b0d84b6408004331b0f57d6cb2ae46`
- **فایل سورس:** `wordpress/carmilla-bridge/includes/class-cb-clinic-controller.php:94:18` (`Carmilla_Bridge_Clinic_Controller::booked_slot_times()`)
- **مسیر HTTP و سطح دسترسی:** `GET /carmilla/v1/api/therapists` و `GET /carmilla/v1/api/therapists/(?P<slug>...)` با `permission_callback = __return_true` *(وقتی `TherapistCatalogRestController` بارگذاری باشد، مسیر HTTP زنده به کنترلر `carmilla-core` می‌رود؛ در این محیط `core_therapist_catalog_controller_active=true` بود)*
- **محیط Docker دورریختنی:** `WordPress 6.4.3` | `PHP 8.1.27` | `MariaDB 10.6.28-MariaDB-ubu2204` | پیشوند `qa_8c7c7fa57478_` | `persistent_object_cache=null` (بدون کش پایدار)
- **بستهٔ ZIP:** `PACKED=164` (`SHA-256`: `87aab64278cfaf45d1b02dad5211ed427a1e7e862ee0763dc539301ce35539e6`)
- **پاک‌سازی محیط:** `{"wp":0,"db":0}` (کاملاً حذف شده)
- **گزارش خام ماشین‌خوان:** [docker_test_report.json](docker_test_report.json)

---

## ۱. نتیجهٔ آزمون سه‌مرحله‌ای در Docker (`therapist_id=5`, `slot_id=500000`, `slug=qa-g8c-4938d13d`)

> هیچ کشی بین مراحل به‌صورت دستی خالی نشد، TTL منتظر نماند و پارامتر درخواست تغییر نکرد.

| مرحله | عملیات | `HTTP` | کنترلر `CB_Clinic_Controller` (`slot_count` / `present`) | مسیر زندهٔ REST (`slot_count` / `present`) |
| :--- | :--- | :---: | :---: | :---: |
| **۱. قبل از رزرو (اول)** | `GET /api/therapists/qa-g8c-4938d13d` | `200` | `1` / **`true`** | `1` / **`true`** |
| **۱. قبل از رزرو (تکراری)** | `GET /api/therapists/qa-g8c-4938d13d` | `200` | `1` / **`true`** | `1` / **`true`** |
| **رزرو واقعی** | `POST /api/clinic/appointments` (`slotId=500000`) | **`201`** | `appointment_id=6` | — |
| **۲. بلافاصله بعد از رزرو** | `GET /api/therapists/qa-g8c-4938d13d` | `200` | `0` / **`false`** | `0` / **`false`** |
| **لغو واقعی** | `POST /api/clinic/appointments/6/cancel` | **`200`** | — | — |
| **۳. بلافاصله بعد از لغو** | `GET /api/therapists/qa-g8c-4938d13d` | `200` | `1` / **`true`** | `1` / **`true`** |

---

## ۲. جدول تصمیم مستقل ۲ هشدار

| شناسه | قاعده | عبارت سورس (`line 94:18`) | نقش در پاسخ | بررسی جایگزین و شاهد | تصمیم |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **`DQ-257`** | `DirectQuery` | `$rows = $wpdb->get_col( $wpdb->prepare( 'SELECT slot_time FROM %i WHERE therapist_id = %d', $table, $tid ) );` | خواندن زمان‌های رزروشده از جدول اختصاصی `cb_bookings` برای حذف آن‌ها از فهرست اسلات‌های آزاد | APIهای استاندارد وردپرس (`WP_Query` / `get_posts` / `get_post_meta`) جدول اختصاصی `cb_bookings` را پشتیبانی نمی‌کنند — [docker_test_report.json](docker_test_report.json) | **پیشنهاد استثنای ضروری** |
| **`DQ-258`** | `NoCaching` | همان `SELECT slot_time` بدون `wp_cache_get()` / `wp_cache_set()` | جلوگیری از نمایش اسلات رزروشده به‌عنوان آزاد | `AppointmentBookingService::book()` و `cancel()` **از قبل** پس از `COMMIT` کلید `wp_cache_delete('booked_slots_' . $tid, 'carmilla_clinic_slots')` را ابطال می‌کنند؛ بنابراین امکان کش‌کردن با ابطال قابل اتکا در تمام مسیرهای نوشتن `cb_bookings` وجود دارد. *(تغییر تازه در این آزمون بدون کش پایدار `persistent_object_cache=null` ثبت شد)* — [docker_test_report.json](docker_test_report.json) | **پیشنهاد اصلاح سورس** |

---

## ۳. جمع‌بندی
- **پیشنهاد استثنای ضروری:** **`1` مورد** (`DQ-257`)
- **پیشنهاد اصلاح سورس:** **`1` مورد** (`DQ-258` — افزودن `wp_cache_get`/`wp_cache_set` روی گروه `carmilla_clinic_slots` با ابطال در تمام مسیرهای نوشتن `cb_bookings`، همراه با توجه به اینکه در حالت فعلی `TherapistCatalogRestController` مسیر زندهٔ HTTP را در دست دارد)
- **شواهد ناکافی:** **`0`**
- **موارد دست‌نخورده:** کد تولیدی، گیت `check_plugin_check_baseline.cjs`، `allowlist`، تیک باز `P02-T05` (`[ ]`)، `ruleset` و PR `#37`.
