# شواهد بازبینی موردی `P02-T05-G8D-LEGACY-CTRL` — ۲۰ هشدار `DQ-259` تا `DQ-278`

- **تاریخ:** ۲۶ دسامبر ۲۰۲۶
- **کامیت مورد بررسی (`HEAD`):** `f4011114159b4e79fc77efa6c80724d559bf1d54`
- **فایل سورس:** `wordpress/carmilla-bridge/includes/class-cb-clinic-controller.php` (خطوط `246-296` در `book()` و `325-352` در `cancel()`)
- **محیط Docker دورریختنی:** `WordPress 6.4.3` | `PHP 8.1.27` | `MariaDB 10.6.28-MariaDB-ubu2204` | پیشوند `qa_94a7a99f7ef7_`
- **بستهٔ ZIP:** `PACKED=164` (`SHA-256: 87aab64278cfaf45d1b02dad5211ed427a1e7e862ee0763dc539301ce35539e6`)
- **پاک‌سازی محیط:** `{"wp":0,"db":0}` | **کد خروج:** **`0`** (`all_pass: true`)
- **گزارش خام ماشین‌خوان:** [docker_test_report.json](docker_test_report.json)

---

## ۱. وضعیت واقعی ثبت مسیرها در رجیستری REST و اجرای HTTP

- **`legacy_controller_registered_for_book_or_cancel`:** **`false`**
- **`AppointmentBookingRestController` و `AppointmentBookingService`:** هر دو **`true`** (فعال)
- در `class-cb-clinic-controller.php:36-41` حتی در غیاب Shared Core نیز `book()` و `cancel()` ثبت نمی‌شوند و فقط `disabled_feature` (`403 FEATURE_DISABLED`) ثبت می‌گردد.
- در `book():213-225` و `cancel():307-313` نیز پیش از رسیدن به خطوط `246-352`، درخواست به `AppointmentBookingService` تفویض می‌شود.

| عملیات | مسیر REST | Callback واقعی اجراشده | `HTTP` | وضعیت قفل / رکورد |
| :--- | :--- | :--- | :---: | :--- |
| **رزرو** | `POST /carmilla/v1/api/clinic/appointments` | `Carmilla\Core\Clinic\AppointmentBookingRestController::book` | **`201`** | `before_lock=0 → after_lock=1` (`appointment_id=6`) |
| **لغو** | `POST /carmilla/v1/api/clinic/appointments/6/cancel` | `Carmilla\Core\Clinic\AppointmentBookingRestController::cancel` | **`200`** | `after_lock=0`, `status=CANCELLED` |
| **تکرار لغو** | `POST /carmilla/v1/api/clinic/appointments/6/cancel` | `Carmilla\Core\Clinic\AppointmentBookingRestController::cancel` | **`200`** | `after_lock=0`, `status=CANCELLED` |

---

## ۲. جدول تصمیم ۲۰ هشدار (`DQ-259` .. `DQ-278`)

| شناسه | قاعده | محل سورس | عبارت واقعی | وضعیت دسترسی / عملیات | دلیل فنی | پیوند شاهد | تصمیم |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `DQ-259` | `DirectQuery` | `class-cb-clinic-controller.php:246:20` | `$engines = $wpdb->get_results( $wpdb->prepare(` | رزرو (legacy) — غیرقابل‌دسترس (book() legacy branch) | کد غیرقابل‌دسترس (dead/legacy)؛ حتی `register_routes()` این متدها را ثبت نمی‌کند (`disabled_feature`) | [docker_test_report.json](docker_test_report.json) | **پیشنهاد اصلاح سورس** |
| `DQ-260` | `NoCaching` | `class-cb-clinic-controller.php:246:20` | `$engines = $wpdb->get_results( $wpdb->prepare(` | رزرو (legacy) — غیرقابل‌دسترس (book() legacy branch) | کد غیرقابل‌دسترس (dead/legacy) پس از early-return به `AppointmentBookingService`؛ در مسیرهای پشتیبانی‌شده اجرا نمی‌شود | [docker_test_report.json](docker_test_report.json) | **پیشنهاد اصلاح سورس** |
| `DQ-261` | `DirectQuery` | `class-cb-clinic-controller.php:258:14` | `if ( $wpdb->query( 'START TRANSACTION' ) === false ) {` | رزرو (legacy) — غیرقابل‌دسترس (book() legacy branch) | کد غیرقابل‌دسترس (dead/legacy)؛ حتی `register_routes()` این متدها را ثبت نمی‌کند (`disabled_feature`) | [docker_test_report.json](docker_test_report.json) | **پیشنهاد اصلاح سورس** |
| `DQ-262` | `DirectQuery` | `class-cb-clinic-controller.php:264:25` | `$inserted = $wpdb->query( $wpdb->prepare(` | رزرو (legacy) — غیرقابل‌دسترس (book() legacy branch) | کد غیرقابل‌دسترس (dead/legacy)؛ حتی `register_routes()` این متدها را ثبت نمی‌کند (`disabled_feature`) | [docker_test_report.json](docker_test_report.json) | **پیشنهاد اصلاح سورس** |
| `DQ-263` | `DirectQuery` | `class-cb-clinic-controller.php:269:17` | `$wpdb->query( 'ROLLBACK' );` | رزرو (legacy) — غیرقابل‌دسترس (book() legacy branch) | کد غیرقابل‌دسترس (dead/legacy)؛ حتی `register_routes()` این متدها را ثبت نمی‌کند (`disabled_feature`) | [docker_test_report.json](docker_test_report.json) | **پیشنهاد اصلاح سورس** |
| `DQ-264` | `DirectQuery` | `class-cb-clinic-controller.php:287:18` | `if ( $wpdb->update( $table, array( 'appointment_id' => $appt_id ), array( 'id' => $booking_id )` | رزرو (legacy) — غیرقابل‌دسترس (book() legacy branch) | کد غیرقابل‌دسترس (dead/legacy)؛ حتی `register_routes()` این متدها را ثبت نمی‌کند (`disabled_feature`) | [docker_test_report.json](docker_test_report.json) | **پیشنهاد اصلاح سورس** |
| `DQ-265` | `DirectQuery` | `class-cb-clinic-controller.php:288:23` | `$linked = $wpdb->get_var( $wpdb->prepare( 'SELECT appointment_id FROM %i WHERE id=%d AND therap` | رزرو (legacy) — غیرقابل‌دسترس (book() legacy branch) | کد غیرقابل‌دسترس (dead/legacy)؛ حتی `register_routes()` این متدها را ثبت نمی‌کند (`disabled_feature`) | [docker_test_report.json](docker_test_report.json) | **پیشنهاد اصلاح سورس** |
| `DQ-266` | `NoCaching` | `class-cb-clinic-controller.php:288:23` | `$linked = $wpdb->get_var( $wpdb->prepare( 'SELECT appointment_id FROM %i WHERE id=%d AND therap` | رزرو (legacy) — غیرقابل‌دسترس (book() legacy branch) | کد غیرقابل‌دسترس (dead/legacy) پس از early-return به `AppointmentBookingService`؛ در مسیرهای پشتیبانی‌شده اجرا نمی‌شود | [docker_test_report.json](docker_test_report.json) | **پیشنهاد اصلاح سورس** |
| `DQ-267` | `DirectQuery` | `class-cb-clinic-controller.php:293:18` | `if ( $wpdb->query( 'COMMIT' ) === false ) { throw new RuntimeException( 'booking_commit' ); }` | رزرو (legacy) — غیرقابل‌دسترس (book() legacy branch) | کد غیرقابل‌دسترس (dead/legacy)؛ حتی `register_routes()` این متدها را ثبت نمی‌کند (`disabled_feature`) | [docker_test_report.json](docker_test_report.json) | **پیشنهاد اصلاح سورس** |
| `DQ-268` | `DirectQuery` | `class-cb-clinic-controller.php:296:13` | `$wpdb->query( 'ROLLBACK' );` | رزرو (legacy) — غیرقابل‌دسترس (book() legacy branch) | کد غیرقابل‌دسترس (dead/legacy)؛ حتی `register_routes()` این متدها را ثبت نمی‌کند (`disabled_feature`) | [docker_test_report.json](docker_test_report.json) | **پیشنهاد اصلاح سورس** |
| `DQ-269` | `DirectQuery` | `class-cb-clinic-controller.php:325:20` | `$engines = $wpdb->get_results( $wpdb->prepare(` | لغو (legacy) — غیرقابل‌دسترس (cancel() legacy branch) | کد غیرقابل‌دسترس (dead/legacy)؛ حتی `register_routes()` این متدها را ثبت نمی‌کند (`disabled_feature`) | [docker_test_report.json](docker_test_report.json) | **پیشنهاد اصلاح سورس** |
| `DQ-270` | `NoCaching` | `class-cb-clinic-controller.php:325:20` | `$engines = $wpdb->get_results( $wpdb->prepare(` | لغو (legacy) — غیرقابل‌دسترس (cancel() legacy branch) | کد غیرقابل‌دسترس (dead/legacy) پس از early-return به `AppointmentBookingService`؛ در مسیرهای پشتیبانی‌شده اجرا نمی‌شود | [docker_test_report.json](docker_test_report.json) | **پیشنهاد اصلاح سورس** |
| `DQ-271` | `DirectQuery` | `class-cb-clinic-controller.php:337:14` | `if ( $wpdb->query( 'START TRANSACTION' ) === false ) {` | لغو (legacy) — غیرقابل‌دسترس (cancel() legacy branch) | کد غیرقابل‌دسترس (dead/legacy)؛ حتی `register_routes()` این متدها را ثبت نمی‌کند (`disabled_feature`) | [docker_test_report.json](docker_test_report.json) | **پیشنهاد اصلاح سورس** |
| `DQ-272` | `DirectQuery` | `class-cb-clinic-controller.php:342:21` | `$lock = $wpdb->get_row( $wpdb->prepare( 'SELECT id,appointment_id FROM %i WHERE therapist_id=%d` | لغو (legacy) — غیرقابل‌دسترس (cancel() legacy branch) | کد غیرقابل‌دسترس (dead/legacy)؛ حتی `register_routes()` این متدها را ثبت نمی‌کند (`disabled_feature`) | [docker_test_report.json](docker_test_report.json) | **پیشنهاد اصلاح سورس** |
| `DQ-273` | `NoCaching` | `class-cb-clinic-controller.php:342:21` | `$lock = $wpdb->get_row( $wpdb->prepare( 'SELECT id,appointment_id FROM %i WHERE therapist_id=%d` | لغو (legacy) — غیرقابل‌دسترس (cancel() legacy branch) | کد غیرقابل‌دسترس (dead/legacy) پس از early-return به `AppointmentBookingService`؛ در مسیرهای پشتیبانی‌شده اجرا نمی‌شود | [docker_test_report.json](docker_test_report.json) | **پیشنهاد اصلاح سورس** |
| `DQ-274` | `DirectQuery` | `class-cb-clinic-controller.php:345:23` | `$status = $wpdb->get_var( $wpdb->prepare( "SELECT meta_value FROM {$wpdb->postmeta} WHERE post_` | لغو (legacy) — غیرقابل‌دسترس (cancel() legacy branch) | کد غیرقابل‌دسترس (dead/legacy)؛ حتی `register_routes()` این متدها را ثبت نمی‌کند (`disabled_feature`) | [docker_test_report.json](docker_test_report.json) | **پیشنهاد اصلاح سورس** |
| `DQ-275` | `NoCaching` | `class-cb-clinic-controller.php:345:23` | `$status = $wpdb->get_var( $wpdb->prepare( "SELECT meta_value FROM {$wpdb->postmeta} WHERE post_` | لغو (legacy) — غیرقابل‌دسترس (cancel() legacy branch) | کد غیرقابل‌دسترس (dead/legacy) پس از early-return به `AppointmentBookingService`؛ در مسیرهای پشتیبانی‌شده اجرا نمی‌شود | [docker_test_report.json](docker_test_report.json) | **پیشنهاد اصلاح سورس** |
| `DQ-276` | `DirectQuery` | `class-cb-clinic-controller.php:348:27` | `if ( $lock && $wpdb->delete( $table, array( 'id' => (int) $lock['id'] ), array( '%d' ) ) !== 1 ` | لغو (legacy) — غیرقابل‌دسترس (cancel() legacy branch) | کد غیرقابل‌دسترس (dead/legacy)؛ حتی `register_routes()` این متدها را ثبت نمی‌کند (`disabled_feature`) | [docker_test_report.json](docker_test_report.json) | **پیشنهاد اصلاح سورس** |
| `DQ-277` | `DirectQuery` | `class-cb-clinic-controller.php:349:18` | `if ( $wpdb->query( 'COMMIT' ) === false ) { throw new RuntimeException( 'cancel_commit' ); }` | لغو (legacy) — غیرقابل‌دسترس (cancel() legacy branch) | کد غیرقابل‌دسترس (dead/legacy)؛ حتی `register_routes()` این متدها را ثبت نمی‌کند (`disabled_feature`) | [docker_test_report.json](docker_test_report.json) | **پیشنهاد اصلاح سورس** |
| `DQ-278` | `DirectQuery` | `class-cb-clinic-controller.php:352:13` | `$wpdb->query( 'ROLLBACK' );` | لغو (legacy) — غیرقابل‌دسترس (cancel() legacy branch) | کد غیرقابل‌دسترس (dead/legacy)؛ حتی `register_routes()` این متدها را ثبت نمی‌کند (`disabled_feature`) | [docker_test_report.json](docker_test_report.json) | **پیشنهاد اصلاح سورس** |

---

## ۳. جمع‌بندی

- **پیشنهاد اصلاح سورس (حذف کد غیرقابل‌دسترس/تکراری پس از بررسی سازگاری تست‌های دودی):** **`20` مورد** (`DQ-259` تا `DQ-278`)
- **پیشنهاد استثنای ضروری:** **`0`** | **شواهد ناکافی:** **`0`**
- **نکتهٔ سازگاری:** تنها فراخوانی‌کننده‌های `->book()`/`->cancel()` روی کنترلر در مخزن، دو تست دودی `smoke-booking-atomic-real-wp.php` و `smoke-booking-cancel-atomic-real-wp.php` هستند که خودشان هم در حضور Shared Core به `AppointmentBookingService` تفویض می‌شوند.
- **موارد دست‌نخورده:** کد تولیدی، گیت `check_plugin_check_baseline.cjs`، `allowlist`، تیک باز `P02-T05` (`[ ]`)، `ruleset` و PR `#37`.
