# PHP & WordPress Development Guide | راهنمای توسعه وردپرس و PHP

This guide explains how to use the Docker-based environment for PHP and WordPress testing within the Carmilla project.
این راهنما نحوه استفاده از محیط مبتنی بر Docker برای تست PHP و وردپرس در پروژه کارمیلا را توضیح می‌دهد.

---

## English Version

### Prerequisites
- Install **Docker Desktop** on Windows.
- Ensure the Docker daemon is running.

### Environment Configuration
The configuration is located at `tools/test-env/docker-compose.yml`. It defines three services:
1. **php-test**: For running PHP CLI commands (linting, scripts).
2. **wordpress-test**: A live WordPress instance mapped to your local source code.
3. **db**: A MariaDB database for WordPress.

### 1. Running PHP CLI Commands
To check for syntax errors (linting) in a PHP file without installing PHP locally:
```powershell
docker-compose -f tools/test-env/docker-compose.yml run --rm php-test php -l path/to/your/file.php
```

### 2. Running the Full WordPress Site
To start the WordPress site connected to your local `carmilla-theme` and `carmilla-bridge`:
```powershell
docker-compose -f tools/test-env/docker-compose.yml up -d wordpress-test db
```
- **Access**: The site will be available at `http://localhost:8080`.
- **Live Sync**: Any changes you make in the `wordpress/` directory are immediately reflected in the container.

### 3. Stopping the Environment
```powershell
docker-compose -f tools/test-env/docker-compose.yml down
```

---

## نسخه فارسی

### پیش‌نیازها
- نصب برنامه **Docker Desktop** روی ویندوز.
- اطمینان از اینکه سرویس Docker در حال اجرا (Running) است.

### تنظیمات محیط
تنظیمات در فایل `tools/test-env/docker-compose.yml` قرار دارد و شامل سه سرویس است:
۱. **php-test**: برای اجرای دستورات خط فرمان PHP (مانند بررسی خطاهای نگارشی).
۲. **wordpress-test**: یک نمونه زنده وردپرس که به کد منبع محلی شما متصل است.
۳. **db**: دیتابیس MariaDB برای وردپرس.

### ۱. اجرای دستورات PHP (بررسی خطا)
برای چک کردن فایل‌های PHP بدون نیاز به نصب PHP روی سیستم خودتان:
```powershell
docker-compose -f tools/test-env/docker-compose.yml run --rm php-test php -l path/to/your/file.php
```

### ۲. اجرای سایت وردپرس بصورت کامل
برای بالا آوردن سایت وردپرس متصل به پوسته (`carmilla-theme`) و افزونه (`carmilla-bridge`) پروژه:
```powershell
docker-compose -f tools/test-env/docker-compose.yml up -d wordpress-test db
```
- **دسترسی**: سایت از طریق آدرس `http://localhost:8080` در دسترس خواهد بود.
- **همگام‌سازی زنده**: هر تغییری در پوشه `wordpress/` بدهید، بلافاصله در سایت داخل کانتینر اعمال می‌شود.

### ۳. متوقف کردن محیط
```powershell
docker-compose -f tools/test-env/docker-compose.yml down
```

### Plugin Check

فهرست مصوب شامل ۸۷ استثنای موردی در چهار گروه زیر است. هنگام تغییر کدی که به یکی از این موارد مربوط است، تغییر شرایطی که بر اساس آن استثنا پذیرفته شده، یا شکست `Plugin Check`، همان گروه و شواهد تصمیم را بررسی کنید.

| گروه | شرط بازنگری و راستی‌آزمایی |
| --- | --- |
| کلینیک — ۱۱ مورد | اگر منطق رزرو یا لغو، جدول `cb_bookings` یا کش `carmilla_clinic_slots` تغییر کرد، رزرو و لغو هم‌زمان، برگشت تراکنش و ابطال کش را بررسی کنید. خواندن زیر قفل باید تازه از پایگاه‌داده انجام شود. [رکورد تصمیم کلینیک](../evidence/P02-T05-FOLLOWUP-CLINIC-APPROVED-11-20261227/decision.md) |
| مهاجرت و مالکیت — ۲۹ مورد | اگر جدول‌های `carmilla_admin_item_ownership` یا `carmilla_seed_objects`، تشخیص مالکیت، واردسازی یا بازگشت از خطا تغییر کرد، تغییر و حذف مالکیت، اجرای تکراری واردسازی و حفظ داده در صورت خطا را آزمون کنید. اثر کش بر تازگی مالکیت را پیش از افزودن آن بررسی کنید. [رکورد تصمیم مهاجرت و مالکیت](../evidence/P02-T05-FOLLOWUP-MIGRATION-IMPORT-APPROVED-29-20261227/decision.md) |
| سازگاری و ترجمه — ۱۲ مورد | اگر مقصد انتشار به `WordPress.org` تغییر کرد، حداقل نسخهٔ وردپرس عوض شد، ثابت‌های `CB_*` تغییر کردند یا مسیرهای خروجی و اسلات‌های مدیریت دست خوردند، ترجمه و مسیرهای درگیر را روی ZIP مستقل و نسخه‌های پشتیبانی‌شده آزمون کنید. [رکورد تصمیم سازگاری](../evidence/P02-T05-FOLLOWUP-WP-COMPAT-I18N-APPROVED-12-20261227/decision.md) |
| کارایی کوئری‌ها — ۳۵ مورد | اگر کوئری مرتبط تغییر کرد، حجم داده رشد کرد یا زمان پاسخ مسیرهای پرداخت، کلینیک، کاتالوگ یا محتوا افت کرد، کوئری‌های درگیر را با دادهٔ نماینده اندازه‌گیری کنید. تغییر کوئری، ایندکس یا کش باید بهبود قابل‌اندازه‌گیری و حفظ رفتار را نشان دهد. [رکورد تصمیم کارایی](../evidence/P02-T05-FOLLOWUP-SLOW-QUERIES-APPROVED-35-20261227/decision.md) |

1. یافته را با فایل، قاعده، متن هشدار و قطعه‌کد تطبیق دهید. شمارهٔ خط ممکن است پس از ویرایش جابه‌جا شود. برای شمارش موارد خارج از سیاست، گزارش کامل اسکن نسخهٔ تثبیت‌شدهٔ CI و نتیجهٔ [گیت اجرای خط مبنا](../../.github/workflows/code-quality.yml) را بررسی کنید.
2. اگر فرض استثنا هنوز برقرار است، دلیل و نتیجهٔ بررسی را در شواهد همان کار ثبت کنید. اگر نقص قابل بازتولید است و رفع آن در محدودهٔ کار جاری مجاز است، اصلاح و تست مرتبط را انجام دهید. مورد خارج از محدوده را برای پیگیری در صف گزارش کنید.
3. اگر یک شرط بازنگری فعال شد، رفتار مرتبط را با دادهٔ آزمایشی بررسی کنید. پس از تغییر سورس یا سیاست، اسکن بستهٔ واقعی را روی همان کامیت اجرا و نتیجه را ثبت کنید. تغییر فهرست استثناها یا قواعد گیت تابع مجوز و شواهد موجود پروژه است.
