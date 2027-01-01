# مرز اجرای موقت

Codex، macOS arm64، Docker Linux aarch64، ۳۱ دسامبر ۲۰۲۶، مبنا 866bb79e. پیش از تغییر مدل کار worker نداشت. tools/builder/runner.py فقط شناسهٔ ثابت محلی تصویر، هدف و revision ثبت‌شده را می‌پذیرد. ورودی snapshot با کنترل digest از stdin و خروجی باینری محدود از stdout است. دسترسی شبکه، mount میزبان و Docker socket وجود ندارد. تصویر باید ابزار، template و کش فقط‌خواندنی /opt/cache را با نسخه‌های ثابت حمل کند. محل نوشتن gradle و فایل‌های هر کار در tmpfs تازه است. فرمان ثابت /opt/carmilla/build-v1 فقط هدف ثبت‌شده را می‌گیرد. افزودن adapter دیگر به همین کنترل نیاز دارد.

    python3 -B -m unittest discover -s tools/builder
    PYTHONPATH=tools/builder python3 -B docs/evidence/P12-BUILDER-OPS-006/isolation.py sha256:620a6b9f4d4feef2210026172570465e9d0c1de79766418d3affd09190a7fda5

۱۸ تست و اجرای واقعی پنج کانتینر با exit 0. تصویر محلی php:7.4-cli صرفاً برای shell آزمایشی به کار رفت. دو job موازی در مسیرهای یکسان دادهٔ متفاوت خود را خواندند. کار سوم فضای خالی داشت. زمان اجرای sleep شصت ثانیه به سه ثانیه محدود شد. ارسال شش بایت با سقف پنج بایت رد شد. پس از آزمون docker ps -a با فیلتر نام carmilla-job خالی بود.

تصویر نهایی Android/Web/PWA و اجرای پنل تا تحویل هنوز تأیید نشده‌اند. پذیرش 022 نیازمند اجرای همین محدودیت‌ها با template و toolchain واقعی در 020 و 021 و مقایسهٔ checksum فایل نهایی است. تصویر با برچسب متغیر پذیرفته نمی‌شود. در بازگشت تخصیص worker را متوقف و کامیت را revert کنید.
