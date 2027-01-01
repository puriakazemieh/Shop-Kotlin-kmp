# تمرین snapshot مصنوعی Spring · P15-SPRING-DATA-006B

Codex، ۲۰۲۷-۰۱-۰۱، macOS 26.6 arm64، Gradle 9.3.1، Java 17.0.20، Spring Boot 4.0.3 و PostgreSQL 15.20 در Testcontainers. مبنا 7bfd874 در مخزن سرور. فایل local.properties و فایل‌های ازپیش موجود خارج از Git حفظ شدند.

از ریشهٔ مخزن Spring اجرا شد.

```sh
./gradlew --offline --max-workers=2 test --tests '*FlywaySnapshotRestoreTest'
./gradlew --offline --max-workers=2 test
```

- اجرای متمرکز exit 0 در ۳۶ ثانیه. مجموعهٔ کامل exit 0 در ۵۷ ثانیه، ۱۴ آزمون، صفر شکست، خطا و Skip.
- آزمون Flyway ابتدا V1 و V2 را روی کانتینر تازه اجرا کرد و یک ردیف مصنوعی ذخیره شد. `pg_dump --format=custom` از کل پایگاه شامل تاریخچهٔ migration گرفت. V3 روی منبع اعمال شد و اجرای تکراری تغییری نداد.
- پس از درج ردیف دوم روی نسخهٔ ارتقایافته، `pg_restore --exit-on-error --no-owner --no-privileges` snapshot را در پایگاه دوم همین کانتینر بازیابی کرد. تاریخچه همچنان V2 بود، فقط ردیف قبل از snapshot وجود داشت و ارتقای مجدد بدون افت داده انجام شد.
- پایگاه‌های منبع و مقصد مصنوعی و موقت بودند. این نتیجه به تأیید migration دادهٔ محیط هدف، RPO/RTO یا برنامهٔ rollback عملیاتی تعمیم پیدا نمی‌کند. کارت مادر و تأیید مسئول داده بازند. برای بازگشت از تغییر این کارت کافی است آزمون افزوده‌شده revert شود.

تست در کامیت سرور `de9726d` ثبت شد.
