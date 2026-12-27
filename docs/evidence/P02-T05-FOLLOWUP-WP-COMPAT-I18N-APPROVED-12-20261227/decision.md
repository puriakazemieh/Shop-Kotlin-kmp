# تصمیم و بستن کارت `P02-T05-FOLLOWUP-WP-COMPAT-I18N` — ۱۲ استثنای مصوب سازگاری وردپرس، ترجمه و ثابت‌ها

- **تاریخ:** ۲۷ دسامبر ۲۰۲۶
- **کامیت پایه (`origin/develop`):** `d924c7acabb577fe9bcb9df86d59bce11cfd8a9d` (پس از مرج PR `#41`)
- **مجوز تصمیم:** تفویض صریح مالک در چت برای تعیین تکلیف استثناها.
- **مانیفست قفل‌شده با SHA-256:** [approved-findings.json](approved-findings.json) (`a9df12f1b3862e4330c8730f18cb874b5f27dc3644dbf3180dd58dcb9256b56f`)

## بررسی فنی ۱۲ یافته

1. **`G11-OTHER-DIRECTQUERY` (`8` مورد — `DQ-255..DQ-256` و `DQ-279..DQ-284`):**
   - `Export_Command.php:63,116` (`4` مورد) و `Export_Overlay_Command.php:78` (`2` مورد): کوئری‌های یک‌بارهٔ WP-CLI برای export رمزنگاری‌شده با فیلتر `Migration_Config::is_denied_meta_key()`.
   - `class-cb-admin-content-controller.php:483` (`2` مورد): خواندن زندهٔ جدول اختصاصی `cb_bookings` برای پنل ادمین با fail-closed (`503`).
2. **`OTHER-I18N` (`2` مورد — `OTHER-001..OTHER-002`):**
   - `carmilla-bridge.php:58,60` (`load_plugin_textdomainFound`): پلاگین self-hosted خارج از WordPress.org است (`Requires at least: 6.3`)؛ بنابراین بارگذاری مستقیم `/languages/*.mo` برای ترجمه‌ها ضروری است.
3. **`OTHER-CONST` (`2` مورد — `OTHER-038..OTHER-039`):**
   - `class-cb-standalone-boot.php:113,116` (`CB_REST_NAMESPACE` و `CB_VERSION`): ثابت‌های عمومی سازگاری عقب‌رو در بوت مستقل و کنترلرها.

## شرط بازنگری

انتشار پلاگین در WordPress.org، تغییر `Requires at least`، تغییر نام ثابت‌های `CB_*` یا تغییر منطق export/admin slots نیازمند بازنگری مجدد این استثناها است.
