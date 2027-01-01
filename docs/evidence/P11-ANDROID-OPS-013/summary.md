# P11-ANDROID-OPS-013

۳۱ دسامبر ۲۰۲۶، Codex، مبنای 291e81c3. [راهنمای اپراتور](../../engineering/ANDROID_OPERATOR_FA.md) و شش رسید محلی fixtures.jsonl. منبع مشترک شناسه و نسخهٔ Android در build-logic اکنون به Gradle و GeneratedProductSpecs داده می‌شود. قبلاً تست Atris شناسهٔ کارمیلا را برمی‌گرداند. مشخصات SKU وب wp همچنان برای تحویل اندروید مجاز نیست. فیلد manifest به کاتالوگ و نسخهٔ الگو و کانال متصل است. هیچ کلید خصوصی در خروجی نیست.

در macOS با آینهٔ محلی، پس از خطای اولیهٔ تست هویت و اجرای میانی هم‌زمان با تغییر placeholder، اجرای نهایی زیر با خروجی ۰ و ۱۲۵۴ task انجام شد.

    ./gradlew :composeApp:compileKotlinJvm :composeApp:jvmTest --tests '*AndroidIdentityTest' --tests '*AndroidProfileSelectionTest' :composeApp:compileKotlinJs :androidApp:assembleRelease

APK هر شش flavor با کلید یک‌بارمصرف بیرون پروژه امضا و با release_receipt.py طبق راهنما در حالت fixture بررسی شد. SKU اشتباه، اثر گواهی اشتباه و پذیرش نسخهٔ local بدون fixture رد شدند. دو نسخهٔ release با backend پیش‌فرض WordPress و Spring روی Shop11 API 37 نصب و با am start -W از حالت توقف کامل با Status ok اجرا شدند. گواهی آزمایشی مجوز تحویل نیست. تغییر در فهرست استثناها یا ارسال به سرور انجام نشد.

AWAITING_MANUAL_QA چون tenant همهٔ رکوردها local-default است. روی دو tenant دارای پیکربندی مستقل با دامنه‌های واقعی، خروجی امضاشده را در سه ترکیب WordPress و پروفایل صریح Spring نصب کنید. در هر حالت manifest همان فروشگاه، تراکنش تستی، هویت برنامه و رسید را تطبیق دهید و شواهد بدون دادهٔ حساس ثبت کنید. این گیت و بررسی signing سازمانی مستقل از regression محلی حفظ شد. بازگشت با revert کل کامیت و بازسازی خروجی‌ها.

[بازآزمون محلی ۱ ژانویهٔ ۲۰۲۷ و معیار باقی‌مانده](../P11-ANDROID-OPS-017/recheck-20270101/summary.md).
