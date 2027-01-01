# پیش‌نویس کلاینت

بر مبنای 28faf43a در ریشه KMP با Gradle آفلاین و SDK محلی، :composeApp:compileKotlinJs و :composeApp:compileKotlinJvm و jvmTest ماژول‌های config/capabilities، network و navigation زیر core و :core:data:jvmTest --tests '*PsychTestOperationalGuardTest' اجرا شد. خروج موفق در ۳۰ ثانیه، ۶۷ و ۱۹ و ۲۳ و ۴ تست بدون خطا یا رد شدن.

در HTTP محلی وقتی psych.tests خاموش است ذخیره هیچ درخواست شبکه‌ای نمی‌فرستد. پاسخ نمونه با draftAnswers شامل انتخاب صفر و گزینه نامعتبر فقط انتخاب صفر را بازیابی کرد و POST پیش‌نویس با رسید saved=true موفق بود. در مسیر Ktor لاگ درخواست‌های psych-tests کنار گذاشته شد. در رابط، دکمه فقط با پشتیبانی صریح سرور و تلاش باز موجود است. هنگام ذخیره و ارسال، ویرایش متوقف می‌شود. سرور قدیمی بدون draftAnswers جریان قبلی را دارد.

این تست آزمون اتصال KMP نصب‌شده به وردپرس یا پیمایش دستی Compose نیست. برای بازگشت، کلاینت قبلی بدون پشتیبانی پیش‌نویس قابل نصب است. پاسخ‌های ذخیره‌شده روی سرور باقی می‌مانند.
