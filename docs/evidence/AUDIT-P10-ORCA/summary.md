# آزمون صفحه‌خوان Orca، ۳۰ دسامبر ۲۰۲۶

مبنا 79b0f501. توزیع cb8aefc1 با worker جدید 277e8b96، Debian 12 arm64 در کانتینر موقت، Xvfb با 1280×960، Chromium 156.0.8078.159، Orca 43.1، Speech Dispatcher 0.11.4، eSpeak NG و AT-SPI. فقط دادهٔ مصنوعی. لاگ SPEECH OUTPUT صفحه‌خوان و focus سیستم ثبت شدند. خروجی صوتی به ALSA فایل محلی فرستاده شد. ارزیابی از روی متن تولید شده توسط خود صفحه‌خوان است.

[نتیجه قبل از اصلاح](before.txt). Orca تیتر آفلاین و پس از بارگذاری صفحه اصلی سه نام خانه، جستجو و پروفایل را خواند. پس از سه Tab فقط tab را گفت و در AT-SPI هیچ رویداد فوکوس روی دکمه‌ها نرسید. کادر بصری روی جستجو بود و Enter صفحه جستجو را باز کرد. بنابراین چک accessibility tree به تنهایی برای پذیرش کافی نبود.

## روش بازتولید

در کانتینر Debian دورریختنی با dbus و dbus-x11، Xvfb، Chromium، Openbox، Orca، xdotool، speech-dispatcher-espeak-ng، python3-pyatspi و fonts-dejavu-core، پس از نصب بسته‌ها شبکه را جدا کنید. هیچ داده، کوکی یا پروفایل شخصی در این محیط نباشد. session.sh مرورگر بدون sandbox داخلی فقط برای این کانتینر بدون شبکه است. خروجی وب را در /var/www/html و فایل‌های این پوشه را در /tmp/reader کپی کنید. با کاربر غیرریشه با HOME=/tmp/qa، پوشه runtime زیر آن با مجوز 700، dbus سیستمی فعال و تنظیمات صدای ALSA آزمایشی، dbus-run-session -- bash /tmp/reader/session.sh را اجرا کنید. سرویس backend.py برای manifest پاسخ ۲۰۰ و برای عملیات نیازمند حساب پاسخ ۴۰۱ می‌دهد.

در همان نشست از /tmp/qa با source session.env متغیرها را بگیرید. وضعیت ScreenReaderEnabled سرویس org.a11y.Bus باید true باشد. در صورت نیاز orca -r --debug --debug-file /tmp/qa/active.log --enable speech --disable braille را اجرا کنید. python3 /tmp/reader/events.py تغییرات فوکوس را ثبت می‌کند. در مرورگر آفلاین و سپس ریشهٔ http://127.0.0.1:18771/ را باز کنید. بعد از بارگذاری با xdotool key Tab و فاصله یک ثانیه سه بار پیش بروید، خروجی گفتار را با کادر بصری مقایسه و Return را بزنید. این نتیجه به NVDA، TalkBack و VoiceOver تعمیم داده نمی‌شود.
