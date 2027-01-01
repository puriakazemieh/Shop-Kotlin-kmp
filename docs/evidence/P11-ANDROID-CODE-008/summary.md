# P11-ANDROID-CODE-008

۲۰۲۶/۱۲/۳۰، Codex روی macOS، مبنای 515666f9. مسیر فعلی CheckoutViewModel فقط زرین‌پال و پرداخت در محل دارد. Bridge در class-cb-payment-controller.php مالک نشست را به HostedRedirectService می‌دهد. آنجا قبل از صدور نشانی، ProviderCapabilityRegistry غیرفعال بودن روش را با 403 رد می‌کند. Spring و وردپرس به ترتیب www و payment و هر دو sandbox را برای StartPay می‌سازند. این بررسی کد سرور است.

RequestPaymentUseCase حالا فقط شناسه مثبت و نشانی دقیق همین سه مقصد با یک قطعهٔ authority را قبول می‌کند. خطا نشانی را بازتاب نمی‌دهد. در feature/cart و بسته‌های پرداخت data، network و domain هیچ WebView، merchantId، merchantKey، cardNumber یا cvv یافت نشد. CheckoutScreen همچنان مرورگر بیرونی را با UriHandler باز می‌کند. برای ارائه‌دهندهٔ بعدی قرارداد جدا لازم است.

روی مبنا compileKotlinJvm و HostedRedirectOpaqueSessionTest موفق بود. تست جدید ابتدا در خط 249 با پذیرش دامنهٔ جعلی شکست خورد. سپس با آینهٔ محلی تأییدشده و Gradle آفلاین فرمان زیر با خروجی ۰ تمام شد.

    ./gradlew :composeApp:compileKotlinJvm :composeApp:jvmTest --tests '*HostedRedirectOpaqueSessionTest' :composeApp:compileKotlinJs :androidApp:compileCarmilaDebugKotlin

سه تست موفق. ده POST واقعی loopback با دادهٔ مصنوعی از مسیر Koin تا HTTP شامل سه مقصد مجاز، دامنهٔ مشابه، userinfo، دامنهٔ دیگر، 403، HTTP، مسیر اضافی و query. سفارش صفر درخواست نفرستاد. آزمون‌های قبلی برگشت جعلی و سبد هم گذشتند. فقط اعتبارسنجی دامنه تغییر کرده و تغییری در UI، شبکه یا ذخیره‌سازی نداریم. پرداخت زنده یا تأیید دامنهٔ بازگشت پوشش داده نشده و همچنان تحت گیت‌های مستقل است. بازگشت با revert همین کامیت.
