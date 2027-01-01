# P11-ANDROID-CODE-009

Codex، macOS، ۲۰۲۶/۱۲/۳۰، مبنای 06da2fec. PaymentPolicyRouter وجود داشت ولی در checkout فراخوانی نمی‌شد. نوع سطر را در DTO اختیاری، mapper و CartItem نگه داشتیم. تولید GeneratedProductSpecs با ورودی Gradle و تزریق کانال در Koin انجام می‌شود. هر دو عمل پرداخت در CheckoutViewModel قبل از ثبت سفارش یا استفاده از سفارش قبلی سیاست را اعمال می‌کنند.

برای عرضه مستقیم مقدار پیش‌فرض direct حفظ شده است. **خروجی Play باید با ‎-PandroidDistribution=play ساخته شود**. در Play کالای ناشناخته یا live مبهم رد می‌شود. فقط خدمت یک‌به‌یک فاقد بازپخش با طبقه‌بندی صریح live_1to1_no_replay مجاز است. محتوای دیجیتال فقط مصرفی و سبد ترکیبی نیازمند تفکیک است. هیچ گزینه‌ای از انتخاب‌های مشتری برای اثبات نوع استفاده نمی‌شود. [سیاست پرداخت](https://support.google.com/googleplay/android-developer/answer/9858738) و [شرط خدمات زنده](https://support.google.com/googleplay/android-developer/answer/10281818) بررسی شدند.

روی مبنا compileKotlinJvm و PaymentPolicyRouterTest موفق. AndroidCheckoutTest پیش از پیاده‌سازی نماد تابع را نیافت. اجرای زیر با آینه‌های محلی Gradle آنلاین‌نشده برای هر دو مقدار مستقیم و Play خروجی صفر داشت. مقدار تولیدی به ترتیب false و true بود. generateProductSpecs با ‎-PandroidDistribution=typo مطابق انتظار رد شد.

    ./gradlew :core:domain:jvmTest :core:data:jvmTest :composeApp:compileKotlinJvm :composeApp:jvmTest --tests '*HostedRedirectOpaqueSessionTest' --tests '*FoundationSmokeRealAdapterTest' :composeApp:compileKotlinJs :androidApp:compileCarmilaDebugKotlin

۱۱ تست دامنه، ۲۴ داده و ۱۱ یکپارچگی JVM موفق. در اجرای مستقیم، HTTP مصنوعی افزودن سطر فیزیکی و پاسخ قدیمی فاقد نوع بعد از تغییر تعداد را هم بررسی کردیم. ماتریس دو کانال، سبد ترکیبی، ناشناخته، زنده، فیزیکی، دیجیتال و COD در AndroidCheckoutTest است. بدون تغییر چیدمان، مهاجرت، داده مشتری یا تراکنش واقعی.

این کارت فقط مسیر کلاینت را پوشش می‌دهد. ارسال نوع توسط ووکامرس در 009B است. Spring فعلاً نوع ندارد و در Play تا تکمیل قرارداد نباید برای خرید فعال شود. آزمون نصب و پرداخت روی هاست و ارزیابی دسترسی‌پذیری در 016 و 017 باقی می‌مانند. بازگشت با revert همین کامیت.
