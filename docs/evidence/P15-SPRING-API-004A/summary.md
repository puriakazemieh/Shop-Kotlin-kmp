# P15-SPRING-API-004A — قرارداد JSON خطا

Codex، ۲۰۲۷-۰۱-۰۱. مبنای KMP برابر 34197424 و مبنای Spring برابر de9726d. محیط آزمون macOS 26.6 arm64، Gradle سرور 9.3.1 و Java 17.0.20، Spring Boot 4.0.3، Tomcat محلی و PostgreSQL 15.20 در Testcontainers.

- قبل از تغییر، آزمون HTTP با `./gradlew --offline --max-workers=2 test --tests '*ClinicMessagePageHttpTest*numeric*'` در بررسی عددی بودن status شکست خورد. پاسخ واقعی HTTP با status عددی در خط وضعیت و مقدار enum رشته‌ای در JSON دریافت می‌شد.
- schema مستند پیش از تغییر زیر AdminUpdateOrderStatusRequest قرار داشت. بررسی YAML نشان داد مرجع `#/components/schemas/ApiError` به هیچ schemaای در مسیر اعلام‌شده نمی‌رسید. پس از تغییر بررسی مسیر دقیق و نوع integer برای status و code و string برای errorCode با Ruby YAML موفق بود.
- سه مسیر تولید مدل خطا در Spring شامل advice کنترلر، پاسخ ورود لازم و منع نقش هستند. مدل مشترک status را از همان وضعیت HTTP به عدد تبدیل می‌کند و code و errorCode حفظ می‌شوند. آزمون واقعی سه سناریو را روی سرویس با حساب مصنوعی و PostgreSQL موقت اجرا می‌کند.
- GitNexus سازندگان مستقیم ApiError را به سه مسیر بالا محدود کرد. بررسی متنی ارجاع‌های مدل و OpenAPI را تأیید کرد. استقرار، کاربر واقعی و تراکنش پرداخت در کار نبودند.

```sh
# Spring
./gradlew --offline --max-workers=2 test
# KMP
./gradlew --offline --max-workers=2 -I "$INIT" --dependency-verification strict :core:network:jvmTest --tests '*ApiErrorContractJvmTest'
```

مقایسهٔ کامل مسیرها و آزمون سه حالت وردپرس در کارت مادر باقی است. برای بازگشت، revert کامیت سرور همین کارت کافی است. parser کلاینت در دورهٔ گذار هر دو قالب را همچنان می‌پذیرد.

نتیجه پس از اصلاح در کامیت سرور `7cc7572`: ۱۵ آزمون Spring و دو آزمون سازگاری KMP، صفر شکست، خطا و Skip. پاسخ‌های ۴۰۰، ۴۰۱ و ۴۰۳ از Tomcat واقعی با status و code عددی و errorCode مورد انتظار عبور کردند.
