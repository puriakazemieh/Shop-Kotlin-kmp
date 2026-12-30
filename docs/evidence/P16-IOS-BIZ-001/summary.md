# P16-IOS-BIZ-001 · پیش‌نویس ۱ · ۲۰۲۶-۱۲-۳۰

Codex · f7344381 · macOS 26.6 arm64، Xcode 26.6 (17F113)، حداقل نسخه در پروژه 18.2. وضعیت اولیه فقط graphify-out/ خارج از Git بود. هدف مستقل iOS حفظ می‌شود. در ContentView.swift هنوز SKU برابر carmila است.

## آزمون محلی

۱. xcodebuild -list -project iosApp/iosApp.xcodeproj و xcrun simctl list runtimes پروژه iosApp و iOS 26.5 را نشان دادند.
۲. کش آفلاین ابتدا فاقد فراداده Kermit، Compose و Ktor Darwin بود. در مخزن موقت Maven، POM و Gradle module نسخه‌های قفل‌شده را بازیابی کردم و نام فایل‌های klib کش را پس از تطبیق SHA-256 با URL داخل module پیوند دادم. قفل و سیاست اعتبارسنجی دست‌نخورده‌اند. روی محیط پاک تکرار نشده است.
۳. با ./gradlew --offline --max-workers=2 -I "$INIT" به ترتیب :composeApp:compileKotlinIosSimulatorArm64 و :composeApp:linkDebugFrameworkIosSimulatorArm64 با کد ۰ گذشتند. هشدار شناسه پیش‌فرض ComposeApp برای فریم‌ورک باز است.
۴. با مقادیر Debug، SDK_NAME=iphonesimulator26.5 و ARCHS=arm64 و مسیر محصولات Debug-iphonesimulator در DerivedData موقت، :composeApp:embedAndSignAppleFrameworkForXcode را جدا اجرا کردم. assemble و همگام‌سازی منابع موفق بود. مرحله امضا برای فریم‌ورک استاتیک رد شد. سپس دستور زیر با خروجی ۰ گذشت.

    xcodebuild -project iosApp/iosApp.xcodeproj -scheme iosApp -configuration Debug -sdk iphonesimulator -destination 'generic/platform=iOS Simulator' -derivedDataPath "$base" OVERRIDE_KOTLIN_BUILD_IDE_SUPPORTED=YES CODE_SIGNING_ALLOWED=NO build

۵. مرحلهٔ ساخت بدون امضا موفق بود، اما اجرای فوری رد شد. پس از [اصلاح شناسه](../P16-IOS-CODE-001A/summary.md) و [اصلاح حاشیه امن](../P16-IOS-CODE-001B/summary.md)، در 07da609a ساخت را با CODE_SIGNING_ALLOWED=YES و CODE_SIGN_IDENTITY=- تکرار کردم. نصب و اجرا در شبیه‌ساز موفق بود. پیام حالت امن در غیاب تنظیمات راه دور نمایش داده شد. دستگاه واقعی، امضای توزیع یا backend زنده آزموده نشد.

## برنامه پیشنهادی برای تأیید مالک

- پیش از اولین ساخت دستگاه، مالک محصول حساب سازمان و دارنده مجاز کلید را تعیین کند. مسئول انتشار دسترسی محدود، بازیابی، تمدید و ابطال را مستند کند. اطلاعات ورود و خود کلید وارد مستندات نشوند.
- تیم کلاینت بعد از تأیید شناسه و پروفایل، یک نصب روی دستگاه حداقل نسخه و یک نصب روی نسخه جاری انجام دهد. سپس QA ورود، خروج، لینک عمیق، قطع شبکه و ارتقا را برای هر SKU و backend منتخب بسنجد. پشتیبانی اولیه پیشنهادی از iOS 18.2 تا نسخه جاری مشروط به این ماتریس است.
- زمان تحویل داخلی پس از موفقیت تست دستگاه تعیین شود. تاریخ ارائه عمومی مشروط به تصمیم جداگانه انتشار باشد. برای برآورد سال اول هزینه تهیه یا سهم استفاده از مک، دستگاه‌های QA، حساب، CI، ساعات توسعه، پشتیبانی، تست ارتقا و تمدید با نرخ و ارز یکسان ثبت شود. موجود بودن مک محلی مبنای هزینه صفر نیست.
- مالک محصول و مسئول انتشار، مرجع حساب و کلید، تیم و ظرفیت، برآورد عددی، بازه تحویل و تعهد پشتیبانی را با تاریخ و نسخه ثبت کنند. چنین تأییدی در این آزمون به دست نیامده است. AWAITING_MANUAL_QA.
