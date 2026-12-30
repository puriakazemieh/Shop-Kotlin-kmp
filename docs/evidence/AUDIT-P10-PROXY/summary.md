# CSP روی پراکسی معکوس HTTPS محلی

۳۰ دسامبر ۲۰۲۶ روی macOS با Docker و Chrome واقعی. از ریشه پس از jsBrowserDistribution با Playwright و Docker اجرا شد.

    bash docs/evidence/AUDIT-P10-PROXY/check.sh

[خروجی](result.txt) و تطابق بایت‌به‌بایت index.html تأیید شدند. Apache ورودی TLS را به HTTP داخلی منتقل کرد. کلید موقت داخل کانتینر ماند. curl گواهی موقت را با CA محدود به همین دستور و Chrome با پین همان کلید پذیرفت. آزمون Chrome تنها سند را بارگذاری می‌کند. برای هر مبدأ یک والد هم‌مبدأ ساختیم. بدون هدر، عنوان سند داخل iframe قابل خواندن بود. با هدر، باز کردن مستقیم موفق شد، بارگذاری داخل iframe شکست خورد و DevTools نقض frame-ancestors را ثبت کرد. هشدار meta روی سند اصلی دیده نشد.

این آزمون به پیکربندی نمونه محدود است. برای [پذیرش استقرار](../../tasks/P10-PWA-SEC-024.md) همچنان باید روی هر دو دامنهٔ واقعی staging و production هدر پاسخ نهایی و منع iframe بررسی شوند.
