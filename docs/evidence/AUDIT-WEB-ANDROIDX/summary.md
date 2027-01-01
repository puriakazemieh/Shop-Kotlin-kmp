# رفع وابستگی‌های وب روی macOS

۳۰ دسامبر ۲۰۲۶، Gradle 8.14.3، Kotlin 2.3.0، Node 26.5.1. کش محلی افزونه‌های Gradle از قبل موجود بود. دریافت مستقیم از JVM در این محیط شکست خورد. برای Compose Runtime 1.10.0، فایل module در مخزن Google موجود بود، حتی وقتی درخواست POM موفق نمی‌شد. برای Kotlin stdlib common 1.9.24 نیز module مسیر صحیح به stdlib را تعیین می‌کند. در components-resources-js نام منطقی library-js با نشانی واقعی فایل فرق دارد.

## بازتولید

از ریشه پروژه، با Python 3.10+ و curl و کش قبلی Gradle اجرا کنید. اسکریپت یک پوشه موقت جدید ایجاد می‌کند. اگر متغیر WEB_MAVEN_CACHE به مخزن Maven محلی مورد اعتماد اشاره کند، اسکریپت برای کسری‌های کش فقط از آن استفاده می‌کند. در اجرای محلی از همین حالت پس از دریافت بسته‌ها با curl استفاده شد. حالت شبکه از Google و Maven Central استفاده می‌کند. خطای نبود بعضی POMها به تنهایی پایان کار نیست. ملاک پذیرش اجرای Gradle است.

```sh
init=$(python3 docs/evidence/AUDIT-WEB-ANDROIDX/prepare.py | tail -1)
./gradlew --offline -I "$init" -Pkotlin.js.yarn=false :rootPackageJson :composeApp:compileKotlinJs --max-workers=2
```

کنترل مستقل SHA-256 روی ۱۱۶ فایل klib مربوط به JS در مخزن موقت شامل ۱۴ فایل AndroidX مطابق verification-metadata.xml بود. بررسی باینری Gradle فعال ماند. تنظیم پروژه برای بررسی هش metadata غیرفعال است. برای بازگشت، گزینه init را کنار بگذارید. هیچ نسخه یا قفل وابستگی تغییر نکرده است.

این آزمون به JS اختصاص دارد. در حالت آفلاین گزارش‌های حل نشدن وابستگی‌های Android، JVM و iOS نیز دیده شد. اجرای npm، webpack و مرورگر جداگانه در AUDIT-WEB-DIST بررسی می‌شود.

اجرای مجدد از مخزن موقت تازه با اسکریپت بالا موفق شد. Gradle در ۳۰ ثانیه از ۳۰۶ کار، ۱۲۰ مورد را اجرا کرد و ۱۸۶ مورد به‌روز بودند. در اجرای قبل، compileKotlinJs برای composeApp واقعاً اجرا شده بود.
