# ارزیابی Spring · ۲۰۲۷/۰۱/۰۱

Codex، macOS arm64، مخزن KMP در a3f4cec1 و سرور در 3e3d528. بررسی بدون استقرار و بدون داده مشتری. [فهرست بر اساس دامنه، وابستگی و نسخه‌های طرح‌واره](inventory.txt) را از مخزن KMP بازسازی کنید

```sh
python3 docs/evidence/P15-SPRING-DISC-002/inventory.py ../Shop-Kotlin-Spring-Boot 3e3d528
cd ../Shop-Kotlin-Spring-Boot
./gradlew --offline --max-workers=2 compileKotlin --rerun-tasks
./gradlew --offline --max-workers=2 test --rerun-tasks
SPRING_JPA_HIBERNATE_DDL_AUTO=validate ./gradlew --offline --max-workers=2 test --tests '*ShopApplicationTests' --rerun-tasks
```

- فهرست بازتولید شد و مقایسهٔ بایتی با cmp گذشت. ۳۸۲ فایل Kotlin، ۶۲ اعلان کنترلر، ۷۵ اعلان Entity، ۲۸۸ متد نگاشت HTTP با پنج annotation متداول و ۷۷ دستور ساخت جدول در V1. شمارش ایستا معادل قرارداد همهٔ مسیرها نیست. تطبیق DTO و رفتار با وردپرس در 004 باقی است.
- Kotlin 2.2.21، Spring Boot 4.0.3، Gradle 9.3.1، PostgreSQL 15-alpine در Testcontainers. کامپایل اجباری و هر ده تست در هفت کلاس با خروج صفر، شامل دو تست بارگذاری و نشست و آزمون پایگاه آموزش. تست عادی با Hibernate update جدول‌های ساخته‌نشده را پنهان می‌کرد.
- روی پایگاه تازه در حالت validate دستور آخر کد ۱ داد و اعتبارسنجی جدول addresses شکست خورد. با افزودن موقت spring-boot-starter-flyway هم‌نسخه، V1 و V2 اعمال و دستور آخر با کد صفر تمام شد. رفع پایدار و آزمون ارتقای نسخه از این فهرست جداست.
- بازبینی مستقل لازم است. روی همان SHA فهرست را با cmp و خروجی ساخت و هر دو حالت Hibernate مقایسه و نتیجه را در کارت ثبت کنید. تغییری در UI، شبکه عملیاتی یا پایگاه مشتری انجام نشد. بازگشت با حذف گزارش ممکن است.
