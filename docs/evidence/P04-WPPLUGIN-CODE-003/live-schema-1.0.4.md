<div dir="rtl" align="right">

# ترمیم schema رجیستری Seed روی WordPress واقعی

مبنا `00b505ee`، آزمونگر Codex، WordPress `6.4.3`، PHP `8.1.27`، WooCommerce `8.9.3` و MariaDB `10.6.28`. آزمون روی دو ZIP بسته‌بندی‌شده و دیتابیس‌های یک‌بارمصرف با دادهٔ مصنوعی اجرا شد.

در نسخهٔ پایه، نصب Theme-only نسخهٔ `1.0.3` را ثبت کرد، ولی `created_at` و index ستون `wp_entity_id` حاضر نبودند. `dbDelta` نام جدول را از بخش بلافاصله بعد از `CREATE TABLE` می‌خواند. نسخهٔ `1.0.4` همان تعریف جدول را در قالب سازگار با `dbDelta` اعمال و قبل از ثبت checkpoint، وجود ستون و index را از دیتابیس بررسی می‌کند. شاخهٔ migration داده‌های موجود را حذف نمی‌کند. [مرجع WordPress برای dbDelta](https://developer.wordpress.org/reference/functions/dbdelta/) · [نتیجهٔ پایه](schema-before.json)

| سناریو | نتیجه |
| --- | --- |
| نصب تازهٔ Theme-only، Bridge-only و co-install | هر سه روی HTTP واقعی Manifest درست دادند و schema به `1.0.4` رسید. اجرای دوباره schema و رجیستری را تغییر نداد. |
| ارتقا از `1.0.3` با توقف مصنوعی تغییر schema | نسخه روی `1.0.3` ماند. checkpoint جدید ثبت نشد و رکورد رجیستری باقی ماند. |
| بازیابی پس از برداشتن مانع | دو درخواست HTTP هم‌پوشان موفق شدند. schema اصلاح شد و دقیقاً همان یک رکورد اولیه باقی ماند. درخواست بعدی بی‌اثر بود. |
| رگرسیون ZIP | import و ثبت یکتا ۱۰/۱۰، rollback با حفظ تغییر مشتری مصنوعی ۱۰/۱۰ و denylist Overlay ‏۸/۸ پاس شدند. lint، تست runner، entitlement و smoke PHP هم موفق بودند. |

[نتیجهٔ نصب و ارتقا](schema-after.json) · [رگرسیون](import-regressions.txt) · [کنترل Plugin Check](plugin-check-baseline.txt)

ریسک کلاس `SchemaRunner` در GitNexus برابر `CRITICAL` بود و ۱۳۱ جریان نمایه‌شده گزارش شد. تغییر به DDL افزایشی و تأیید checkpoint محدود شد. استثناهای فعلی import دوباره با import تکراری و rollback سنجیده شدند. Plugin Check با نسخهٔ `2.1.0` روی ZIP نهایی، ۳۷۵ یافتهٔ پذیرفته‌شده و صفر یافتهٔ خارج از خط مبنا گزارش کرد. سیاست گیت و manifest استثنا تغییر نکرد.

فرمان‌های زیر از ریشهٔ مخزن اجرا شدند. بستهٔ مبنا از 029B و بستهٔ اصلاح‌شده از `build-bridge-zip.sh` و `build-theme-zip.sh` معمول مخزن تهیه شدند.

```powershell
node docs/evidence/P04-WPPLUGIN-CODE-003/verify-live-schema.cjs .artifacts/P03-MANIFEST-CODE-029B --baseline
node docs/evidence/P04-WPPLUGIN-CODE-003/verify-live-schema.cjs .artifacts/P04-WPPLUGIN-CODE-003
node docs/evidence/P04-WPPLUGIN-CODE-003/verify-import-regressions.cjs .artifacts/P04-WPPLUGIN-CODE-003
```

فرمان مبنا exit `1` داشت و هر دو فرمان اصلاح‌شده با exit `0` تمام شدند. برای محیطی که schema آن به `1.0.4` رسیده، بازگشت نسخه باید با بستهٔ سازگار با همان schema یا با بازیابی snapshot پیش از ارتقا تمرین شود. برگرداندن دستی شمارهٔ schema جای آن را نمی‌گیرد.

</div>
