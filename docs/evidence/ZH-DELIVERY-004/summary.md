# تحویل محلی فارسی

۳۰ دسامبر ۲۰۲۶ · Codex، macOS arm64 با Chrome، Playwright، zip و Poppler. [قالب نسخه ۱٫۵](https://ircdn.zhaket.com/public/other/seller/Submit-Help-Theme-v1.5.pdf) و [افزونه نسخه ۱٫۴](https://ircdn.zhaket.com/public/other/seller/Submit-Help-Plugin-v1.4.pdf) از پیوندهای راهنمای ارسال فروشنده بررسی شدند. جست‌وجوی عمومی نام فارسی و Carmilla در مسیر web ژاکت نتیجه‌ای نداد. رزرو یا یکتا بودن نام اثبات نشد.

از ریشه مخزن پس از ساخت و تطبیق [دو ZIP مستقل](../ZH-QA-003/summary.md) اجرا شد.

    node docs/business/zhaket/guides/build.cjs .artifacts/zhaket/ea918305
    cd .artifacts/zhaket/ea918305
    for i in theme bridge; do pdfinfo $i-Help.pdf; pdftoppm -png -scale-to 620 $i-Help.pdf /tmp/check-$i; unzip -Z1 draft-$i.zip; done

هر دو خروجی با سه ورودی مجاز ساخته شدند. فایل نصب پوسته در 2- Themes و افزونه در 1- Plugin بود. راهنمای آفلاین در پوشه Documentation به ترتیب ۵ و ۳ و Help.pdf در ریشه بود. تست خرابی آرشیو، برابری بایتی هر سه ورودی با مبدأ و کنترل SHA-256 فایل نصب موفق بودند. برای تغییر نسخه، ابتدا سناریوی نصب را از نو اجرا و فقط پس از تأیید شناسه‌های جدید را به سازنده بدهید. در بازبینی رندر اولیه، راهنمای افزونه سه صفحه و پاصفحه پوسته متداخل بود. پس از اصلاح هر کدام دو صفحه A4 با متن راست‌به‌چپ و پاصفحه مجزا داشتند.

این بسته‌ها پیش‌نویس‌اند. افزونه همراه، پوسته فرزند و بسته داده اختیاری تعبیه نشده‌اند. آرشیو Duplicator و installer.php پوسته بدون دموی نهایی همسان ساخته نشدند. از تحویل نسخه آزمایشی خودداری کنید. [الزامات ارسال](../../business/zhaket/launch.md) و [مانع سیاست](../ZH-README-003A/summary.md) برقرارند.
