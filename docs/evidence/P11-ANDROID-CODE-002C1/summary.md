# سربرگ صفحهٔ اصلی در دو برند

۳۰ دسامبر ۲۰۲۶، Codex، شبیه‌ساز مستقل P11Lab، Android 37.1 arm64، 720×1600، macOS. هنگام قطع ارتباط هر دو برنامه عنوان کارمیلا و زیرعنوان پوشاک را نشان دادند. MainGraphScreen از قبل BrandConfig را دریافت می‌کرد ولی HomeTopBar سه متن ثابت داشت. اکنون نام و حرف اول از همان برند و زیرعنوان فقط برای دو شناسهٔ کارمیلا و wp است. ریسک گراف هر دو تابع پایین و مسیر فراخوانی از AppNavHost بود.

| برند | قبل از اصلاح | بعد از اصلاح |
|---|---|---|
| Carmila | [قبل](carmila-before.png) | [بعد](carmila-after.png) |
| Academy | [قبل](academy-before.png) | [بعد](academy-after.png) |

مبنای d1565200، برای بازتولید با backendProfile=WORDPRESS از ریشه دو هدف :androidApp:assembleCarmilaRelease و :androidApp:assembleAcademyRelease را اجرا کنید. ابتدا با اجرای آزمایشی package بدون lintVital و بعد با assemble کامل و lintVital فعال، خروجی‌ها را با apksigner و کلید موقت یکسان امضا، verify و با adb install -r نصب کردیم. با am start -W -n برای com.kazemieh.shop و com.kazemieh.shop.academy و Activity به نام com.kazemieh.shop.MainActivity راه‌اندازی و پس از ۶ ثانیه با screencap -p ثبت شد. هر دو بار Status ok. بازبینی تصویری پس از اصلاح، کارمیلا و ک با زیرعنوان قبلی و آموزشگاه کاظمیه و آ بدون زیرعنوان پوشاک را تأیید کرد. تصویر از دادهٔ محلی است. موفقیت اتصال شبکه، آیکن نصب و امضای انتشار از این آزمون نتیجه نمی‌شوند.
