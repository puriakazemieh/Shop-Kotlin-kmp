# ارزیابی خروجی بهینه اندروید

۳۰ دسامبر ۲۰۲۶ · Codex · 84aa0c99 · macOS arm64، AGP 8.11.2 و Kotlin 2.3.0. در شروع minify خاموش بود و mapping وجود نداشت. فایل APK شامل baseline.prof و baseline.profm کتابخانه‌ها بود. ورودی جدید androidOptimizeRelease به صورت پیش‌فرض غیرفعال است. تنظیم true برای آزمون هم‌زمان R8 و کاهش منابع استفاده می‌شود. در بازگشت این ورودی را حذف و خروجی را بازسازی کنید.

    ./gradlew --offline --max-workers=2 -I "$INIT" -Dorg.gradle.jvmargs="-Xmx4g -XX:ActiveProcessorCount=3" :composeApp:compileKotlinJvm :androidApp:assembleCarmilaRelease :androidApp:bundleCarmilaRelease -PandroidOptimizeRelease=true
    python3 docs/evidence/P11-ANDROID-CODE-005/retain.py "$MAP" "$SIGNED_APK" "$SIGNED_AAB" "$PRIVATE_DIR"

INIT همان آینه محلی کارت 003 است. برای Compose mapping فایل‌های Kotlin stdlib 2.1.21 و ASM و ASM Tree 9.7 در آینه کامل شدند. JARها با SHA-256 مخزن تطبیق دارند. APK حدود ۲۱ به ۴٫۸ مگابایت رسید. با کلید محلی دو روزه بیرون از مخزن روی کپی، apksigner برای APK و jarsigner برای AAB اجرا شد. bundletool 1.18.1 از classpath پلاگین با validate و build-apks --mode=universal و aapt2 از build-tools 36.0.0 و همان کلید اجرا شد. [APK مستقیم](shrunk.png) و [خروجی AAB](from-aab.png) روی AVD آزمایشی 37.1 با adb install -r و am start -W -n com.kazemieh.shop/com.kazemieh.shop.MainActivity هر دو Success، Status ok و پردازه زنده داشتند. صفحه برند و خطای تنظیمات سرور مشاهده شد.

MAP فایل androidApp/build/outputs/mapping/carmilaRelease/mapping.txt است. PRIVATE_DIR پوشه بیرون مخزن با دسترسی 0700 است. نگهداری برای هر نسخه تا پایان پشتیبانی و رسیدگی به خطاها در محل خصوصی الزامی است. ابزار، محتویات DEX هر دو خروجی، پروفایل و mapping داخل AAB را تطبیق داد و با شناسه SHA-256 بسته، نسخه مستقل mapping را ذخیره کرد. [هش‌ها](checksums.json) مربوط به نمونه‌های امضاشده آزمایشی هستند. اجرای com.android.tools.r8.retrace.Retrace با فایل نگهداری‌شده و فریم ساختگی R7.a.&lt;init&gt;(SourceFile:1) مسیر AndroidProductConfig.kt:8 را بازیابی کرد. ابزار، مالکیت گواهی تولید را تأیید نمی‌کند.

مانع واقعی انتشار بهینه [حداقل R8 برای Kotlin 2.3](https://developer.android.com/build/kotlin-support) است. نسخه 8.11.26 هنگام خواندن metadata هشدار داد. نسخه 8.13.19 یا سازگارتر لازم است. این کارت اجازه ارتقای وابستگی را نمی‌دهد. پس از ارتقای مستقل زنجیره ساخت، همین آزمایش‌ها باید بدون هشدار metadata تکرار شوند. تا آن زمان برای انتشار از خروجی این آزمایش استفاده نشود.
