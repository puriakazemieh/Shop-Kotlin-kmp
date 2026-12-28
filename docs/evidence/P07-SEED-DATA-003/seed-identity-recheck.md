<div dir="rtl" align="right">

# کلید یکتای رجیستری Seed در schema 1.0.5

آزمونگر Codex، مبنا ZIPهای `416cc719`، WordPress `6.4.3`، PHP `8.1.27`، WooCommerce `8.9.3` و MariaDB `10.6.28`. خط مبنا روی نصب واقعی دو ردیف با هویت یکسان را پذیرفت. [خروجی مبنا](identity-before.json)

روی نصب تازهٔ Theme-only کلید یکتای `(pack_id, wp_entity_type, seed_entity_id)` نصب شد. نوشتن دوبارهٔ همان هویت در MariaDB رد شد و تغییر pack، نوع و شناسهٔ موجودیت به‌صورت مستقل پذیرفته شد. جداسازی site از تصمیم قبلی پیروی می‌کند. تعریف و اعتبارسنجی کلید فقط روی جدول `$wpdb->prefix . 'carmilla_seed_objects'` اعمال می‌شوند. میزبان‌های Bridge-only و co-install روی همان پایگاه آزمایشی schema و ردیف‌ها را حفظ کردند. این اجرای جدید سه حالت میزبانی روی یک site را اندازه گرفت. [تصمیم Multisite](summary.md) · [ماتریس واقعی](identity-after.json)

با بازگرداندن schema آزمایشی به `1.0.4` و ساخت تعارض، درخواست واقعی HTTP هیچ ردیفی را حذف نکرد و شمارهٔ نسخه و checkpoint را جلو نبرد. پس از رفع تعارض فقط در دادهٔ مصنوعی، درخواست بعدی مهاجرت را کامل و چهار ردیف دیگر را حفظ کرد. برای محیط مشتری ابتدا snapshot از دیتابیس بگیرید و مالک محتوا تعارض را بررسی کند. امکان حفظ دادهٔ موجود و اجرای مجدد migration تمرین شد.

```powershell
node docs/evidence/P07-SEED-DATA-003/verify-seed-identity.cjs .artifacts/P06-MESSAGE-CODE-005 --baseline
node docs/evidence/P07-SEED-DATA-003/verify-seed-identity.cjs .artifacts/P07-SEED-DATA-003
node docs/evidence/P04-WPPLUGIN-CODE-003/verify-import-regressions.cjs .artifacts/P07-SEED-DATA-003
```

فرمان مبنا exit `1`، دو فرمان بعدی exit `0`. آزمون import ۱۰/۱۰، rollback ‏۱۰/۱۰ و denylist ‏۸/۸ پاس شدند. lint PHP و تست runner نیز پاس شدند. گیت Plugin Check 2.1.0 روی ZIP نهایی ۳۷۵ مورد پذیرفته‌شده و صفر مورد خارج از سیاست داشت. تغییر با `dbDelta` انجام شد و فهرست و سیاست استثناها حفظ شدند. GitNexus برای `run_migrations` و `migrate_up` ریسک `CRITICAL` و ۱۴۱ جریان نمایه‌شده گزارش کرد. [آزمون PHP](php.txt) · [رگرسیون](import-regressions.txt) · [Plugin Check](plugin-check-baseline.txt)

</div>
