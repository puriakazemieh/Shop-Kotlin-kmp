# P02-T05-FOLLOWUP-CLINIC — پیگیری ۳۲ یافتهٔ `Plugin Check` در دامنهٔ کلینیک

- **وضعیت:** `DONE`
- **مالک / فاز:** Clinic Domain Owner (`P04` / `P06`)
- **اندازه:** `M`
- **پیش‌نیازها:** `P02-T05-G8E-CLEANUP` (`DONE`, کامیت `acd00aba`)
- **جدول انتقال مرجع:** [handoff-table.md](../evidence/P02-T05-HANDOFF-108-20261226/handoff-table.md)

## دامنه و وضعیت دقیق ۳۲ یافته

1. **`DQ-259` تا `DQ-278` (`20` مورد — `class-cb-clinic-controller.php:246-352`):** اصلاح‌شده در سورس (`acd00aba`) و تأییدشده در اسکن زندهٔ `WordPress Plugin Check` روی PR `#39` (`c544f020`). شواهد: [summary.md](../evidence/P02-T05-G8E-CLEANUP/summary.md).
2. **`DQ-258` (`1` مورد — `class-cb-clinic-controller.php:94`, `NoCaching`):** اصلاح‌شده در PR `#39` (`b271faf0` / مرج‌شده در `db33411c`) با کش `wp_cache_get`/`wp_cache_set` (`carmilla_clinic_slots`, TTL `60s`) و تأییدشده در Docker (`all_pass: true`) و اسکن زندهٔ `WordPress Plugin Check` روی `c544f020` (`0` مورد `NoCaching`).
3. **`DQ-210` تا `DQ-219` (`10` مورد — `AppointmentBookingService.php:232-280`):** استثنای ضروری تراکنشی با شواهد Docker (`87250561`)؛ با تفویض صریح مالک (۲۰۲۶-۱۲-۲۷) تصویب و در گیت قفل شد. شواهد: [decision.md](../evidence/P02-T05-FOLLOWUP-CLINIC-APPROVED-11-20261227/decision.md).
4. **`DQ-257` (`1` مورد — `class-cb-clinic-controller.php:102`, جابه‌جاشده از خط `94`, `DirectQuery`):** استثنای ضروری خواندن جدول اختصاصی `cb_bookings` (همراه با کش `carmilla_clinic_slots`) با شواهد Docker (`f4011114` و PR `#39`)؛ با تفویض صریح مالک (۲۰۲۶-۱۲-۲۷) تصویب و در گیت قفل شد.

## معیار پذیرش

- تأیید اسکن زنده برای `DQ-259..DQ-278` و `DQ-258`، تصویب ۱۱ استثنای ضروری `DQ-210..DQ-219` و `DQ-257`، و قفل SHA-256 در `check_plugin_check_baseline.cjs`.

## سابقهٔ اجرا (Completion record)

- **۲۰۲۶-۱۲-۲۷:**
  - `DQ-258` در PR `#39` (`db33411c`) رفع، در Docker واقعی راستی‌آزمایی و در اسکن زنده تأیید شد.
  - ۱۱ استثنای ضروری باقیمانده (`DQ-210..DQ-219` و `DQ-257` در خط `102`) در [approved-findings.json](../evidence/P02-T05-FOLLOWUP-CLINIC-APPROVED-11-20261227/approved-findings.json) (`SHA-256: b08b04b32d86168da9574d29a3001aac8dc3254430b9a12c959a7554174c0250`) ثبت و به `check_plugin_check_baseline.cjs` متصل شدند.

## بازبینی وضعیت — ۲۷ دسامبر ۲۰۲۶

- وضعیت جاری: `DONE`. اصلاح سطح مخزن در `.gitattributes` (`docs/evidence/*/approved-findings.json text eol=lf` و `docs/evidence/*/ledger.json text eol=lf`) انجام شد.
- تحت `core.autocrlf=true` روی Windows، هش مانیفست ۱۱ موردی کلینیک (`b08b04b3...`) و هر ۳ مانیفست دیگر با قفل SHA-256 تطبیق کامل داشت و `node tools/code-quality/test_plugin_check_baseline.cjs` با خروج `0` (**۱۹/۱۹ پاس**، شامل رد ورودی‌های دست‌کاری‌شده) اجرا شد.
- شواهد: [summary.md](../evidence/P02-T05-FOLLOWUP-CLINIC/summary.md) · اجرای واقعی جدید GitHub Actions پس از push در `P02-CI-CODE-010` پیگیری می‌شود.
