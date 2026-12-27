# P02-T05-FOLLOWUP-WP-COMPAT-I18N — پیگیری ۱۲ یافتهٔ `G11`، `OTHER-I18N` و `OTHER-CONST`

- **وضعیت:** `DONE`
- **مالک / فاز:** WordPress Core Maintainer / Release Compatibility (`P04` / `P10`)
- **اندازه:** `S`
- **پیش‌نیازها:** `P02-T05-FOLLOWUP-CLINIC` (برای رفع ریشه‌ای `.gitattributes` در سطح مخزن)
- **مرجع سیاست و شواهد:** [decision.md](../evidence/P02-T05-FOLLOWUP-WP-COMPAT-I18N-APPROVED-12-20261227/decision.md)
- **جدول انتقال مرجع:** [handoff-table.md](../evidence/P02-T05-HANDOFF-108-20261226/handoff-table.md)

## دامنه و وضعیت

- **`G11-OTHER-DIRECTQUERY` (`8` مورد):** `Export_Command.php` (`4`)، `Export_Overlay_Command.php` (`2`)، `class-cb-admin-content-controller.php` (`2`).
- **`OTHER-I18N` (`2` مورد):** `carmilla-bridge.php` (`load_plugin_textdomainFound`).
- **`OTHER-CONST` (`2` مورد):** `class-cb-standalone-boot.php` (`CB_REST_NAMESPACE` و `CB_VERSION`).

## سابقهٔ اجرا (Completion record)

- **۲۰۲۶-۱۲-۲۷:** هر ۱۲ یافته با تفویض صریح مالک بررسی و در [approved-findings.json](../evidence/P02-T05-FOLLOWUP-WP-COMPAT-I18N-APPROVED-12-20261227/approved-findings.json) (`SHA-256: a9df12f1b3862e4330c8730f18cb874b5f27dc3644dbf3180dd58dcb9256b56f`) ثبت و در `check_plugin_check_baseline.cjs` قفل شدند.

## بازبینی وضعیت — ۲۷ دسامبر ۲۰۲۶

- وضعیت جاری: `DONE`. روی کامیت `5b6d21a5` تحت `core.autocrlf=true`، مانیفست ۱۲ موردی با `i/lf w/lf attr/text eol=lf` و هش دقیق `a9df12f1b3862e4330c8730f18cb874b5f27dc3644dbf3180dd58dcb9256b56f` تأیید شد و `node tools/code-quality/test_plugin_check_baseline.cjs` با خروج `0` (**۱۹/۱۹ پاس**) اجرا گردید.
- شواهد: [summary.md](../evidence/P02-T05-FOLLOWUP-WP-COMPAT-I18N/summary.md)
