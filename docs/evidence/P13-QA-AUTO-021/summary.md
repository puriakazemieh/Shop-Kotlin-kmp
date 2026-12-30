# ۰۲۱ · تطبیق آموزش · BLOCKED

Codex، ۲۰۲۶/۱۲/۳۱، KMP 6ef1afa1 و Spring c9c09be. در ریشه KMP با Gradle آفلاین و مخزن محلی Android، :composeApp:compileKotlinJvm و :composeApp:compileKotlinJs و jvmTest در core:config:capabilities و core:navigation و core:network موفق بودند. اجرای :core:data:jvmTest --tests '*AcademyOperationalGuardTest' پنج قبولی بدون پرش داشت. این تست سقف کلاینت است.

WordPress آزمایشی 7.2، PHP 8.3، Woo 8.5.2، دو ZIP پس از ۰۱۹، داده مصنوعی. در هر سه وضعیت پوسته، افزونه با قالب ثالث و هم‌نصب، به ترتیب روی محیط دورریختنی ۰۰۶ با router وردپرس ۸۱۹۰ و متغیر CARMILLA_009B_DISPOSABLE=yes، فایل‌های زیر را به tmp داخل کانتینر کپی و با php از خط فرمان اجرا کردیم. هر فرمان خروجی صفر داشت.

- [http.php](../P13-LMS-CODE-006/http.php) جمعاً ۴۸ بررسی HTTP در چهار وضعیت فعال، غیرفعال، پایه و بدون مجوز.
- [enrollment.php](../P13-LMS-CODE-007/enrollment.php) ثبت‌نام رایگان، خرید، انقضا، لغو و استرداد. [race.php](../P13-LMS-DATA-010/race.php) سه بار برای هر میزبان، مجموعاً ۹ رقابت با حفظ پیشرفت.
- [quiz.php](../P13-LMS-CODE-011/quiz.php) با نام test11.php و اجرای [private.php](../P13-LMS-SEC-012/private.php) برای پاسخ دانشجو و محاسبه سمت سرور. [notices.php](../P13-LMS-CODE-016/notices.php) برای رضایت، لغو و تلاش مجدد با مهار ارسال.
- [deny.php](deny.php) در هر میزبان پس از آزمون موفق، فراخوانی همان اعلان فقط یک بار به فیلتر ایمیل رسید. هر ۹ ارسال HTTP نمره در سه حالت غیرمجاز با ۴۰۳ رد شد. تنظیمات بازگردانده شد.

بررسی ایستای Spring در academy/application نشان داد QuizService.submit ثبت‌نام را بررسی و نمره را از گزینه‌ها محاسبه می‌کند. CourseRefundService هنگام پذیرش، اعتبار کیف پول می‌دهد و ثبت‌نام را حذف می‌کند. CourseService.updateLessonProgress مقدار false و موقعیت کمتر را می‌پذیرد. مغایرت پیشرفت به 021A منتقل شد. پذیرش دو backend تا رفع و تأیید رفتار واقعی باز است. برای بازگشت محیط مصنوعی را حذف کنید، این کارت کد محصول را تغییر نمی‌دهد.
