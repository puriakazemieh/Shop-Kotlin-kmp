# P02-T05-FOLLOWUP-CLINIC — پیگیری ۳۲ یافتهٔ `Plugin Check` در دامنهٔ کلینیک

- **وضعیت:** `TODO`
- **مالک / فاز:** Clinic Domain Owner (`P04` / `P06`)
- **اندازه:** `M`
- **پیش‌نیازها:** `P02-T05-G8E-CLEANUP` (`DONE`, کامیت `acd00aba`)
- **جدول انتقال مرجع:** [handoff-table.md](../evidence/P02-T05-HANDOFF-108-20261226/handoff-table.md)

## دامنه و وضعیت دقیق ۳۲ یافته

1. **`DQ-259` تا `DQ-278` (`20` مورد — `class-cb-clinic-controller.php:246-352`):** اصلاح‌شده در سورس (`acd00aba`)؛ منتظر تأیید اسکن زندهٔ `WordPress Plugin Check 2.1.0` روی PR `#37`. شواهد: [summary.md](../evidence/P02-T05-G8E-CLEANUP/summary.md).
2. **`DQ-210` تا `DQ-219` (`10` مورد — `AppointmentBookingService.php:232-280`):** پیشنهاد استثنای ضروری با شواهد Docker (`87250561`)؛ منتظر تأیید صریح مالک. شواهد: [summary.md](../evidence/P02-T05-G8B-CANCEL/summary.md).
3. **`DQ-257` (`1` مورد — `class-cb-clinic-controller.php:94`, `DirectQuery`):** پیشنهاد استثنای ضروری با شواهد Docker (`f4011114`)؛ منتظر تأیید صریح مالک. شواهد: [summary.md](../evidence/P02-T05-G8C-SLOTS/summary.md).
4. **`DQ-258` (`1` مورد — `class-cb-clinic-controller.php:94`, `NoCaching`):** پیشنهاد اصلاح سورس (`wp_cache_get`/`wp_cache_set` با ابطال موجود `booked_slots_<tid>`)؛ منتظر اجرا. شواهد: [summary.md](../evidence/P02-T05-G8C-SLOTS/summary.md).

## معیار پذیرش

- تأیید اسکن زنده برای `DQ-259..DQ-278`، تصمیم صریح مالک روی `DQ-210..DQ-219` و `DQ-257`، و پیاده‌سازی/آزمون کش برای `DQ-258`.
