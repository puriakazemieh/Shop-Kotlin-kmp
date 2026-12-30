# آزمون نصب دو برند و دو بک‌اند روی Android

۳۰ دسامبر ۲۰۲۶، کد 28487591، macOS arm64، Gradle 8.14.3، SDK 36، شبیه‌ساز ایزوله Android 37.1، Codex. [هش خروجی‌های بدون امضا](sha256.txt) و [اجرای نهایی](launch.txt). ساخت اولیه به متادیتای ناقص وابستگی‌های AndroidX و ابزار lint برخورد. متادیتای Google Maven و Maven Central با آینهٔ محلی تکمیل و فایل‌های دارای نام جایگزین با SHA-256 موجود در ماژول تطبیق داده شدند. برای فایل‌های اجرایی دریافت‌شده هش مخزن هم بررسی شد. قفل و سیاست اعتبارسنجی Gradle تغییر نکردند. در بررسی مقدماتی برای نصب آزمایشی فقط package بدون lintVital اجرا شد. سپس بعد از دریافت intellij-core و kotlin-compiler نسخهٔ 31.11.2 هر دو ساخت کامل زیر با lintVital فعال موفق شدند. INIT مسیر init script آینهٔ محلی است.

    for profile in SPRING WORDPRESS; do
      ./gradlew --offline --max-workers=2 --console=plain -I "$INIT" :androidApp:assembleCarmilaRelease :androidApp:assembleAcademyRelease -PbackendProfile="$profile"
      # Copy both unsigned APKs before selecting the next profile.
    done

نسخه‌های نهایی از پوشهٔ androidApp/build/outputs/apk در .artifacts/android/P11-002 جدا شده‌اند. با apksigner نسخه 36.0.0 روی کپی آزمایشی از هر چهار فایل امضا و verify انجام شد. پس از adb install -r، با force-stop و am start -W -n روی هر دو بسته، مقدار Status ok، وجود پردازه و نمایش درست نام برند بررسی شد. [وردپرس](../P11-ANDROID-CODE-002C1/summary.md)، [آموزشگاه Spring](academy-SPRING.png) و [کارمیلا Spring](carmila-SPRING.png). شبیه‌ساز و کلید موقت حذف شدند. اجرای سرد بین ۶ تا ۳۱ ثانیه طول کشید. این نتایج معیار عملکرد دستگاه واقعی نیستند.

## مانع پذیرش کامل

هر چهار اجرا وارد حالت امن عدم دریافت تنظیمات شدند. tools/build-config/products.json فقط local-default و مبدأ محلی HTTP دارد. مانیفست Release ارتباط cleartext را نمی‌پذیرد و validateForRelease به مستأجر معتبر و HTTPS نیاز دارد. مجوز HTTP اضافه نشد. هیچ جفت مستأجر و مبدأ مجاز HTTPS برای آزمون کامل در این پیکربندی وجود ندارد. این آزمایش گواه ارتباط با Spring عملیاتی یا سه نصب واقعی وردپرس نیست.

پس از فراهم شدن دو BuildSpec آزمایشی معتبر، همان ماتریس را برای Theme-only، Plugin-only، co-install و Spring مستقل اجرا کنید. مانیفست باید هویت درست داشته باشد، حالت امن رفع شود و پس از تغییر محیط، نشست و کش قبلی غیرقابل استفاده باشند. تا آن زمان کارت والد و تحویل فروشگاهی باز می‌مانند.
