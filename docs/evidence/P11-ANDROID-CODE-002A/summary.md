# انتخاب پروفایل Android در ۳۰ دسامبر ۲۰۲۶

Codex، macOS arm64، Gradle 8.14.3، مبنا c4be3c65. در شروع، BuildConfig فیلد BACKEND_PROFILE داشت ولی ShopApplication آن را نمی‌خواند. در نبود ورودی صریح مقدار خالی اکنون انتخاب پیش‌فرض خود SKU را نگه می‌دارد. انتخاب صریح برای همان مستأجر، API، دارایی‌ها و میزبان‌های مجاز فقط با قرارداد یکتای تولیدشده پذیرفته می‌شود. در نبود تطابق، اجرا رد می‌شود. مانیفست محلی و namespace هم از همان انتخاب می‌آیند. بازگشت نیازمند برگرداندن تغییر هر سه فایل ورودی و انتخابگر با هم است.

با آینهٔ Maven محلی در INIT و حالت offline از ریشه اجرا شد.

    ./gradlew --offline -I "$INIT" :composeApp:compileKotlinJvm
    ./gradlew --offline -I "$INIT" -I docs/evidence/P11-ANDROID-CODE-002A/logic-tests.gradle :composeApp:jvmTest --tests '*GeneratedProductSpecsTest' --tests '*AndroidProfileSelectionTest'
    ./gradlew --offline -I "$INIT" -PbackendProfile=SPRING :androidApp:generateCarmilaReleaseBuildConfig :androidApp:generateAcademyReleaseBuildConfig

کامپایل JVM موفق بود. ابتدا وابستگی native مربوط به Skiko برای اجرای تست در کش نبود. اسکریپت پیوست فقط برای تست منطق JVM آن را کنار گذاشت. آزمون جدید پیش از افزودن انتخابگر با خطای نماد حل‌نشده شکست خورد، سپس ۲ آزمون جدید و ۷ آزمون قبلی بدون شکست یا skip گذشتند. تولید Release BuildConfig با SPRING و سپس WORDPRESS موفق بود. در هر دو فایل Java مقدار BACKEND_PROFILE برابر ورودی و BRAND به ترتیب carmila و academy باقی ماند. مقدار UNKNOWN در پیکربندی Gradle رد شد. کامپایل JS با آینهٔ وب، kotlin.js.yarn=false و ۱۸۴ تسک موفق بود.

گراف برای initKoin و ShopApplication قطعیت نداشت. ورودی Manifest و فراخوانی‌های چهار پلتفرم با کد تطبیق داده شدند. این اجرا شامل ساخت APK یا نصب روی دستگاه نیست. جداسازی داده و آزمون Release در B و C هستند.
