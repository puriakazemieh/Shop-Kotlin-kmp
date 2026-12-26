# P02-T05-FOLLOWUP-WP-COMPAT-I18N — پیگیری ۱۲ یافتهٔ `G11`، `OTHER-I18N` و `OTHER-CONST`

- **وضعیت:** `TODO`
- **مالک / فاز:** WordPress Core Maintainer / Release Compatibility (`P04` / `P10`)
- **اندازه:** `S`
- **پیش‌نیازها:** `—` (بدون پیش‌نیاز اجرایی در صف)
- **مرجع سیاست و شواهد:** [owner-decision.md](../evidence/P02-T05-OWNER-APPROVED-215-20261226/owner-decision.md) *(شناسهٔ شواهد تصمیم مالک، نه کارت اجرایی)*
- **جدول انتقال مرجع:** [handoff-table.md](../evidence/P02-T05-HANDOFF-108-20261226/handoff-table.md)

## دامنه

- **`G11-OTHER-DIRECTQUERY` (`8` مورد):** `Export_Command.php` (`4`)، `Export_Overlay_Command.php` (`2`)، `class-cb-admin-content-controller.php` (`2`).
- **`OTHER-I18N` (`2` مورد):** `carmilla-bridge.php` (`load_plugin_textdomainFound`).
- **`OTHER-CONST` (`2` مورد):** `class-cb-standalone-boot.php` (`CB_REST_NAMESPACE` و `CB_VERSION`).

## معیار پذیرش

- تعیین تکلیف سازگاری `Requires at least` برای `load_plugin_textdomain`، پیشوند ثابت‌های عمومی و ۸ کوئری باقی‌ماندهٔ `G11` با آزمون و تصمیم مالک.
