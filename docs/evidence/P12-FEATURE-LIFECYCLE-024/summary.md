# چرخهٔ قابلیت در دو ویرایش بسته

۳۱ دسامبر ۲۰۲۶، Codex، 4699e581. در وردپرس دورریختنی ۷٫۲ با PHP 8.3 و MariaDB 10.11 مطابق [محیط 003](../P12-BUILDER-CODE-003/summary.md)، کد هر محصول از ZIP خودش بارگذاری شد. روی نصب کامل test-feature-lifecycle-050.php دوازده قبولی داشت.

برای هر کدام از theme و bridge فرمان زیر را با H نام محصول و OUT مسیر خروجی اجرا کنید. برای نسخهٔ دوم به انتهای فهرست ,content.support بیفزایید. در هر چهار بسته مسیر inc/Academy و کنترلر افزونهٔ آن غایب بود.

    CARMILLA_PACKAGED_FEATURES='theme.base,plugin.base,content.core' bash wordpress/build-$H-zip.sh "$OUT"
    # SHA-256
    e00842f822f5be0e0a9c73745f31ade5fb62247798635a08df7bfae5418f4e18  lite/bridge.zip
    5050ffd1e6d9b7493f76b5dfd2920e4768a1b8f373027e94aa6b8a26d1664bf5  lite/theme.zip
    a5f83eb7869d603d5ed6ff1894ccbe5ed7f46c1693e9dfa5c3d705bbfc49647b  plus/bridge.zip
    b16906c69ed8e1aab47b79efdc3c557709467eb81a1e1fea0ab2dcc8c23abfc3  plus/theme.zip

در نصب جدا ZIPهای اول را باز و switch.php و check.php را به /tmp منتقل کنید. برای MODE از theme، plugin و both به‌ترتیب استفاده کنید.

    docker exec "$CONTAINER" php /tmp/switch.php "$MODE"
    docker exec "$CONTAINER" php /tmp/check.php "$MODE"

ابتدا خاموش‌کردن والد به تنهایی INVALID_DEPENDENCIES داد. تست اکنون ترکیب نامعتبر را رد و سپس همهٔ فرزندها را خاموش می‌کند. سه اجرا موفق، سپس جایگزینی کامل هر دو پوشه با بستهٔ دوم در همان پایگاه، مشاهدهٔ content.support در سقف جدید و تطبیق هر شش شناسه و عنوان QA24 قبلی موفق بود. هر سه اجرای مجدد با کد صفر گذشت. بررسی مجوز مدیر، nonce، خاموش و روشن شدن content.core و منع academy.core با سقف واقعی در پنج سطح انجام شد. جایگزینی بسته هم‌نسخه بود. برگشت با بازیابی دو پوشهٔ قبلی و حذف محیط موقت انجام می‌شود.

تست در سطح سرویس بود. پذیرش باز شامل UI واقعی مدیر، widget و menu و فراخوانی شبکه و اجرای job فروشگاهی است. در هر سه نصب با SKU فروشگاه، پیش و پس از خاموشی همان رکورد را بخوانید. هنگام خاموشی نمایش و ثبت جدید باید متوقف و پس از فعال‌سازی دادهٔ قبلی بازیابی شود. این گزارش مجوز عرضهٔ Academy یا Clinic نیست.
