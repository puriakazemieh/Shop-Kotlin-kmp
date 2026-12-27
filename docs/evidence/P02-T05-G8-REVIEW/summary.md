# شواهد بازبینی موردی `P02-T05-G8-REVIEW` — ۴۲ هشدار `G8-CLINIC-BOOKING-LOCK`

- **تاریخ:** ۲۶ دسامبر ۲۰۲۶
- **کامیت مورد بررسی (`HEAD`):** `c9fab5cec9e80811c2aea22c7106726efc49c0a3`
- **فایل‌های سورس (تطبیق بدون اختلاف خط/ستون):**
  - `wordpress/packages/carmilla-core/inc/Clinic/AppointmentBookingService.php` (۲۰ مورد)
  - `wordpress/carmilla-bridge/includes/class-cb-clinic-controller.php` (۲۲ مورد)
- **محیط Docker دورریختنی:** `WordPress 6.4.3` | `PHP 8.1.27` | `MariaDB 10.6.28-MariaDB-ubu2204` | پیشوند `qa_c9dc6aa01a24_`
- **بستهٔ ZIP:** `PACKED=164` | **`SHA-256`:** `87aab64278cfaf45d1b02dad5211ed427a1e7e862ee0763dc539301ce35539e6`
- **پاک‌سازی:** `{"wp":0,"db":0}`
- **گزارش خام ماشین‌خوان:** [docker_test_report.json](docker_test_report.json)

---

## ۱. نتیجهٔ تست واقعی در Docker

1. **`smoke-booking-atomic-real-wp.php` (نسخهٔ اصلی مخزن):** `exitCode=1` — **`4 passed, 3 failed`**
   - موارد پاس‌شده: `engine_unreadable (503)`، `engine_unsupported (503)`، `healthy (201)`، `duplicate slot (409)`.
   - علت دقیق `injected=no` در ۳ مورد (`post_insert`، `meta_insert`، `booking_update`): متد `AppointmentBookingService::book()` از `%i` در `$wpdb->prepare()` استفاده می‌کند که نام جدول را داخل backtick قرار می‌دهد (`INSERT IGNORE INTO `qa_..._cb_bookings``)؛ اما خط ۳۹ تست قدیمی رشتهٔ بدون backtick (`INSERT IGNORE INTO $table`) را بررسی می‌کرد.
2. **پروب backtick-aware در `/tmp/` (بدون تغییر سورس تولیدی یا تست مخزن):** `exitCode=0` — **`7 passed, 0 failed`**
   - تمام شاخه‌های واقعی `ROLLBACK` داخل MariaDB اثبات شدند: `post_insert (503, lock=0, posts=0, meta=0)`، `meta_insert (503, lock=0, posts=0, meta=0)`، `booking_update (503, lock=0, posts=0, meta=0)`، `healthy (201, lock=1)` و `duplicate slot (409, rows=1)`.

---

## ۲. جدول خط‌به‌خط ۴۲ هشدار

| شناسه | فایل:خط:ستون | قاعده | عبارت سورس | شاهد تست واقعی | تصمیم |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `DQ-200` | `AppointmentBookingService.php:123:20` | `DirectQuery` | `$engines = $wpdb->get_results( $wpdb->prepare(` | backtickRollbackProbe: 7/7 PASS (`engine/post/meta/booking_update/healthy/dup 409`) | **پیشنهاد استثنای ضروری** |
| `DQ-201` | `AppointmentBookingService.php:123:20` | `NoCaching` | `$engines = $wpdb->get_results( $wpdb->prepare(` | backtickRollbackProbe: 7/7 PASS (`engine/post/meta/booking_update/healthy/dup 409`) | **پیشنهاد استثنای ضروری** |
| `DQ-202` | `AppointmentBookingService.php:136:14` | `DirectQuery` | `if ( $wpdb->query( 'START TRANSACTION' ) === false ) {` | backtickRollbackProbe: 7/7 PASS (`engine/post/meta/booking_update/healthy/dup 409`) | **پیشنهاد استثنای ضروری** |
| `DQ-203` | `AppointmentBookingService.php:143:25` | `DirectQuery` | `$inserted = $wpdb->query( $wpdb->prepare(` | backtickRollbackProbe: 7/7 PASS (`engine/post/meta/booking_update/healthy/dup 409`) | **پیشنهاد استثنای ضروری** |
| `DQ-204` | `AppointmentBookingService.php:148:17` | `DirectQuery` | `$wpdb->query( 'ROLLBACK' );` | backtickRollbackProbe: 7/7 PASS (`engine/post/meta/booking_update/healthy/dup 409`) | **پیشنهاد استثنای ضروری** |
| `DQ-205` | `AppointmentBookingService.php:176:18` | `DirectQuery` | `if ( $wpdb->update( $table, [ 'appointment_id' => $appt_id ], [ 'id' => $booking_id ], [ '%d' ], [ '%d' ] ) !== 1 ) {` | backtickRollbackProbe: 7/7 PASS (`engine/post/meta/booking_update/healthy/dup 409`) | **پیشنهاد استثنای ضروری** |
| `DQ-206` | `AppointmentBookingService.php:179:23` | `DirectQuery` | `$linked = $wpdb->get_var( $wpdb->prepare(` | backtickRollbackProbe: 7/7 PASS (`engine/post/meta/booking_update/healthy/dup 409`) | **پیشنهاد استثنای ضروری** |
| `DQ-207` | `AppointmentBookingService.php:179:23` | `NoCaching` | `$linked = $wpdb->get_var( $wpdb->prepare(` | backtickRollbackProbe: 7/7 PASS (`engine/post/meta/booking_update/healthy/dup 409`) | **پیشنهاد استثنای ضروری** |
| `DQ-208` | `AppointmentBookingService.php:191:18` | `DirectQuery` | `if ( $wpdb->query( 'COMMIT' ) === false ) {` | backtickRollbackProbe: 7/7 PASS (`engine/post/meta/booking_update/healthy/dup 409`) | **پیشنهاد استثنای ضروری** |
| `DQ-209` | `AppointmentBookingService.php:199:13` | `DirectQuery` | `$wpdb->query( 'ROLLBACK' );` | backtickRollbackProbe: 7/7 PASS (`engine/post/meta/booking_update/healthy/dup 409`) | **پیشنهاد استثنای ضروری** |
| `DQ-210` | `AppointmentBookingService.php:232:20` | `DirectQuery` | `$engines = $wpdb->get_results( $wpdb->prepare(` | تطبیق خط‌به‌خط سورس؛ خارج از مسیر `book()` (نیازمند پروب جداگانه) | **شواهد ناکافی** |
| `DQ-211` | `AppointmentBookingService.php:232:20` | `NoCaching` | `$engines = $wpdb->get_results( $wpdb->prepare(` | تطبیق خط‌به‌خط سورس؛ خارج از مسیر `book()` (نیازمند پروب جداگانه) | **شواهد ناکافی** |
| `DQ-212` | `AppointmentBookingService.php:245:14` | `DirectQuery` | `if ( $wpdb->query( 'START TRANSACTION' ) === false ) {` | تطبیق خط‌به‌خط سورس؛ خارج از مسیر `book()` (نیازمند پروب جداگانه) | **شواهد ناکافی** |
| `DQ-213` | `AppointmentBookingService.php:251:21` | `DirectQuery` | `$lock = $wpdb->get_row( $wpdb->prepare(` | تطبیق خط‌به‌خط سورس؛ خارج از مسیر `book()` (نیازمند پروب جداگانه) | **شواهد ناکافی** |
| `DQ-214` | `AppointmentBookingService.php:251:21` | `NoCaching` | `$lock = $wpdb->get_row( $wpdb->prepare(` | تطبیق خط‌به‌خط سورس؛ خارج از مسیر `book()` (نیازمند پروب جداگانه) | **شواهد ناکافی** |
| `DQ-215` | `AppointmentBookingService.php:259:23` | `DirectQuery` | `$status = $wpdb->get_var( $wpdb->prepare(` | تطبیق خط‌به‌خط سورس؛ خارج از مسیر `book()` (نیازمند پروب جداگانه) | **شواهد ناکافی** |
| `DQ-216` | `AppointmentBookingService.php:259:23` | `NoCaching` | `$status = $wpdb->get_var( $wpdb->prepare(` | تطبیق خط‌به‌خط سورس؛ خارج از مسیر `book()` (نیازمند پروب جداگانه) | **شواهد ناکافی** |
| `DQ-217` | `AppointmentBookingService.php:269:27` | `DirectQuery` | `if ( $lock && $wpdb->delete( $table, [ 'id' => (int) $lock['id'] ], [ '%d' ] ) !== 1 ) {` | تطبیق خط‌به‌خط سورس؛ خارج از مسیر `book()` (نیازمند پروب جداگانه) | **شواهد ناکافی** |
| `DQ-218` | `AppointmentBookingService.php:272:18` | `DirectQuery` | `if ( $wpdb->query( 'COMMIT' ) === false ) {` | تطبیق خط‌به‌خط سورس؛ خارج از مسیر `book()` (نیازمند پروب جداگانه) | **شواهد ناکافی** |
| `DQ-219` | `AppointmentBookingService.php:280:13` | `DirectQuery` | `$wpdb->query( 'ROLLBACK' );` | تطبیق خط‌به‌خط سورس؛ خارج از مسیر `book()` (نیازمند پروب جداگانه) | **شواهد ناکافی** |
| `DQ-257` | `class-cb-clinic-controller.php:94:18` | `DirectQuery` | `$rows  = $wpdb->get_col( $wpdb->prepare( 'SELECT slot_time FROM %i WHERE therapist_id = %d', $table, $tid ) );` | تطبیق خط‌به‌خط سورس؛ خارج از مسیر `book()` (نیازمند پروب جداگانه) | **شواهد ناکافی** |
| `DQ-258` | `class-cb-clinic-controller.php:94:18` | `NoCaching` | `$rows  = $wpdb->get_col( $wpdb->prepare( 'SELECT slot_time FROM %i WHERE therapist_id = %d', $table, $tid ) );` | تطبیق خط‌به‌خط سورس؛ خارج از مسیر `book()` (نیازمند پروب جداگانه) | **شواهد ناکافی** |
| `DQ-259` | `class-cb-clinic-controller.php:246:20` | `DirectQuery` | `$engines = $wpdb->get_results( $wpdb->prepare(` | تطبیق خط‌به‌خط سورس؛ خارج از مسیر `book()` (نیازمند پروب جداگانه) | **شواهد ناکافی** |
| `DQ-260` | `class-cb-clinic-controller.php:246:20` | `NoCaching` | `$engines = $wpdb->get_results( $wpdb->prepare(` | تطبیق خط‌به‌خط سورس؛ خارج از مسیر `book()` (نیازمند پروب جداگانه) | **شواهد ناکافی** |
| `DQ-261` | `class-cb-clinic-controller.php:258:14` | `DirectQuery` | `if ( $wpdb->query( 'START TRANSACTION' ) === false ) {` | تطبیق خط‌به‌خط سورس؛ خارج از مسیر `book()` (نیازمند پروب جداگانه) | **شواهد ناکافی** |
| `DQ-262` | `class-cb-clinic-controller.php:264:25` | `DirectQuery` | `$inserted = $wpdb->query( $wpdb->prepare(` | تطبیق خط‌به‌خط سورس؛ خارج از مسیر `book()` (نیازمند پروب جداگانه) | **شواهد ناکافی** |
| `DQ-263` | `class-cb-clinic-controller.php:269:17` | `DirectQuery` | `$wpdb->query( 'ROLLBACK' );` | تطبیق خط‌به‌خط سورس؛ خارج از مسیر `book()` (نیازمند پروب جداگانه) | **شواهد ناکافی** |
| `DQ-264` | `class-cb-clinic-controller.php:287:18` | `DirectQuery` | `if ( $wpdb->update( $table, array( 'appointment_id' => $appt_id ), array( 'id' => $booking_id ), array( '%d' ), array( '` | تطبیق خط‌به‌خط سورس؛ خارج از مسیر `book()` (نیازمند پروب جداگانه) | **شواهد ناکافی** |
| `DQ-265` | `class-cb-clinic-controller.php:288:23` | `DirectQuery` | `$linked = $wpdb->get_var( $wpdb->prepare( 'SELECT appointment_id FROM %i WHERE id=%d AND therapist_id=%d AND user_id=%d'` | تطبیق خط‌به‌خط سورس؛ خارج از مسیر `book()` (نیازمند پروب جداگانه) | **شواهد ناکافی** |
| `DQ-266` | `class-cb-clinic-controller.php:288:23` | `NoCaching` | `$linked = $wpdb->get_var( $wpdb->prepare( 'SELECT appointment_id FROM %i WHERE id=%d AND therapist_id=%d AND user_id=%d'` | تطبیق خط‌به‌خط سورس؛ خارج از مسیر `book()` (نیازمند پروب جداگانه) | **شواهد ناکافی** |
| `DQ-267` | `class-cb-clinic-controller.php:293:18` | `DirectQuery` | `if ( $wpdb->query( 'COMMIT' ) === false ) { throw new RuntimeException( 'booking_commit' ); }` | تطبیق خط‌به‌خط سورس؛ خارج از مسیر `book()` (نیازمند پروب جداگانه) | **شواهد ناکافی** |
| `DQ-268` | `class-cb-clinic-controller.php:296:13` | `DirectQuery` | `$wpdb->query( 'ROLLBACK' );` | تطبیق خط‌به‌خط سورس؛ خارج از مسیر `book()` (نیازمند پروب جداگانه) | **شواهد ناکافی** |
| `DQ-269` | `class-cb-clinic-controller.php:325:20` | `DirectQuery` | `$engines = $wpdb->get_results( $wpdb->prepare(` | تطبیق خط‌به‌خط سورس؛ خارج از مسیر `book()` (نیازمند پروب جداگانه) | **شواهد ناکافی** |
| `DQ-270` | `class-cb-clinic-controller.php:325:20` | `NoCaching` | `$engines = $wpdb->get_results( $wpdb->prepare(` | تطبیق خط‌به‌خط سورس؛ خارج از مسیر `book()` (نیازمند پروب جداگانه) | **شواهد ناکافی** |
| `DQ-271` | `class-cb-clinic-controller.php:337:14` | `DirectQuery` | `if ( $wpdb->query( 'START TRANSACTION' ) === false ) {` | تطبیق خط‌به‌خط سورس؛ خارج از مسیر `book()` (نیازمند پروب جداگانه) | **شواهد ناکافی** |
| `DQ-272` | `class-cb-clinic-controller.php:342:21` | `DirectQuery` | `$lock = $wpdb->get_row( $wpdb->prepare( 'SELECT id,appointment_id FROM %i WHERE therapist_id=%d AND slot_time=%s FOR UPD` | تطبیق خط‌به‌خط سورس؛ خارج از مسیر `book()` (نیازمند پروب جداگانه) | **شواهد ناکافی** |
| `DQ-273` | `class-cb-clinic-controller.php:342:21` | `NoCaching` | `$lock = $wpdb->get_row( $wpdb->prepare( 'SELECT id,appointment_id FROM %i WHERE therapist_id=%d AND slot_time=%s FOR UPD` | تطبیق خط‌به‌خط سورس؛ خارج از مسیر `book()` (نیازمند پروب جداگانه) | **شواهد ناکافی** |
| `DQ-274` | `class-cb-clinic-controller.php:345:23` | `DirectQuery` | `$status = $wpdb->get_var( $wpdb->prepare( "SELECT meta_value FROM {$wpdb->postmeta} WHERE post_id=%d AND meta_key='cb_st` | تطبیق خط‌به‌خط سورس؛ خارج از مسیر `book()` (نیازمند پروب جداگانه) | **شواهد ناکافی** |
| `DQ-275` | `class-cb-clinic-controller.php:345:23` | `NoCaching` | `$status = $wpdb->get_var( $wpdb->prepare( "SELECT meta_value FROM {$wpdb->postmeta} WHERE post_id=%d AND meta_key='cb_st` | تطبیق خط‌به‌خط سورس؛ خارج از مسیر `book()` (نیازمند پروب جداگانه) | **شواهد ناکافی** |
| `DQ-276` | `class-cb-clinic-controller.php:348:27` | `DirectQuery` | `if ( $lock && $wpdb->delete( $table, array( 'id' => (int) $lock['id'] ), array( '%d' ) ) !== 1 ) { throw new RuntimeExce` | تطبیق خط‌به‌خط سورس؛ خارج از مسیر `book()` (نیازمند پروب جداگانه) | **شواهد ناکافی** |
| `DQ-277` | `class-cb-clinic-controller.php:349:18` | `DirectQuery` | `if ( $wpdb->query( 'COMMIT' ) === false ) { throw new RuntimeException( 'cancel_commit' ); }` | تطبیق خط‌به‌خط سورس؛ خارج از مسیر `book()` (نیازمند پروب جداگانه) | **شواهد ناکافی** |
| `DQ-278` | `class-cb-clinic-controller.php:352:13` | `DirectQuery` | `$wpdb->query( 'ROLLBACK' );` | تطبیق خط‌به‌خط سورس؛ خارج از مسیر `book()` (نیازمند پروب جداگانه) | **شواهد ناکافی** |

---

## ۳. جمع‌بندی صادقانه

- **پیشنهاد استثنای ضروری (اثبات‌شده در مسیر `book()` با پروب 7/7):** **`10` مورد**
- **شواهد ناکافی (مسیرهای خارج از `book()` نیازمند پروب جداگانه):** **`32` مورد**
- **پیشنهاد اصلاح سورس:** **`0`** *(توصیهٔ جداگانه: به‌روزرسانی خط ۳۹ تست `smoke-booking-atomic-real-wp.php` برای تطبیق با backtick ناشی از `%i`)*
- **موارد دست‌نخورده:** کد تولیدی، تست‌های مخزن، گیت `check_plugin_check_baseline.cjs`، `allowlist`، تیک باز `P02-T05`، `ruleset` و PR `#37`.
