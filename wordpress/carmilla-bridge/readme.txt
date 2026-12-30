=== Carmilla Bridge ===
Contributors: carmilla
Tags: e-commerce, rest-api, woocommerce, headless, kmp
Requires at least: 6.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

افزونه مستقل کارمیلا برای دسترسی به محتوای وردپرس از طریق REST. قابلیت‌های فروشگاهی به بسته فروشگاهی و ووکامرس نیاز دارند.

== Description ==

کارمیلا بریج رابط REST محتوای وردپرس را فراهم می‌کند و برای نصب به پوسته کارمیلا نیاز ندارد. برای امکانات فروشگاهی باید بسته دارای این امکانات را تهیه و ووکامرس را نصب و فعال کنید.

== Installation ==

۱. پیش از تغییر از سایت و پایگاه داده نسخه پشتیبان بگیرید. ابتدا در محیط آزمایشی نصب کنید.
۲. در بخش افزونه‌ها، افزودن و بارگذاری افزونه، فایل carmilla-bridge.zip را انتخاب، نصب و فعال کنید.
۳. برای ورود مبتنی بر توکن، مدیر سرور باید مقدار تصادفی محرمانه و یکتای CB_JWT_SECRET را در wp-config.php تعریف کند. کلید را در تیکت یا فایل عمومی درج نکنید. برای ارتباط کلاینت از HTTPS استفاده کنید.
۴. برای بازگشت، افزونه را غیرفعال و وضعیت صفحات سایت را کنترل کنید. غیرفعال‌سازی اتصال کلاینت‌های وابسته را قطع می‌کند.

== Frequently Asked Questions ==

= آیا خرید افزونه شامل اپلیکیشن است؟ =
خیر. این فایل افزونه وردپرس است. ساخت اپلیکیشن و خدمات انتشار در این بسته نیست.

== Copyright ==

Carmilla Bridge, Copyright 2026 Carmilla Team
Distributed under the terms of the GNU GPL version 2 or later.

== Changelog ==

= 1.0.0 =
* Initial commercial release with independent carmilla-core kernel and REST API endpoints.
