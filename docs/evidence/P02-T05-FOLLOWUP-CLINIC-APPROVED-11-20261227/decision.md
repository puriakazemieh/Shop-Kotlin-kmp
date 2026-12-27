# تصمیم و بستن کارت `P02-T05-FOLLOWUP-CLINIC` — ۱۱ استثنای ضروری مصوب کلینیک

- **تاریخ:** ۲۷ دسامبر ۲۰۲۶
- **کامیت پایه (`origin/develop`):** `db33411c3b582523835755094ba7092402cf923c` (پس از مرج PR `#39`)
- **مجوز تصمیم:** تفویض صریح مالک در چت برای تعیین تکلیف و بستن کارت اول (`P02-T05-FOLLOWUP-CLINIC`).
- **مانیفست قفل‌شده با SHA-256:** [approved-findings.json](approved-findings.json)

## جمع‌بندی کامل ۳۲ یافتهٔ کارت `P02-T05-FOLLOWUP-CLINIC`

1. **`DQ-259` تا `DQ-278` (`20` مورد):** در کامیت `acd00aba` حذف شدند و نبود آن‌ها در اسکن زندهٔ `WordPress Plugin Check` روی PR `#39` (`c544f020`) تأیید شد.
2. **`DQ-258` (`1` مورد — `NoCaching` در `booked_slot_times()`):** در PR `#39` (`b271faf0` / مرج‌شده در `db33411c`) با کش `wp_cache_get`/`wp_cache_set` (`carmilla_clinic_slots`, TTL `60s`) و fail-closed در خطای DB رفع و در اسکن زنده و Docker (`all_pass: true`) تأیید شد.
3. **`DQ-210` تا `DQ-219` (`10` مورد — `AppointmentBookingService.php:232-280`):** به‌عنوان استثنای ضروری تراکنشی (`START TRANSACTION`، `FOR UPDATE`، `DELETE`، `COMMIT`، `ROLLBACK`) با شواهد Docker (`87250561`، [summary.md](../P02-T05-G8B-CANCEL/summary.md)) تأیید و در گیت `check_plugin_check_baseline.cjs` قفل شدند.
4. **`DQ-257` (`1` مورد — `class-cb-clinic-controller.php:102:18`، جابه‌جاشده از خط `94`):** به‌عنوان استثنای ضروری خواندن جدول اختصاصی `cb_bookings` (مجهز به کش و ابطال در رزرو/لغو) با شواهد Docker (`f4011114`، [summary.md](../P02-T05-G8C-SLOTS/summary.md) و PR `#39`) تأیید و در گیت قفل شد.

## شرط بازنگری

هرگونه تغییر در منطق تراکنش رزرو/لغو، ساختار جدول `cb_bookings`، سیاست کش `carmilla_clinic_slots` یا جایگزینی جدول اختصاصی، نیازمند بازنگری مجدد این استثناها است.
