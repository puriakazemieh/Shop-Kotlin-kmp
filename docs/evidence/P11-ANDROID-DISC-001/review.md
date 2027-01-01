# موجودی نهایی شناسه‌ها در ۳۰ دسامبر ۲۰۲۶

Codex روی macOS، مبنای b2a234e0. [گزارش مهر](summary.md) پیش از [تأیید صریح مالک در ۲۷ دسامبر](../P03-MIGRATION-DATA-018/summary-20261227.md) بود. طبق آن تأیید، هر شش شناسه فقط داخلی‌اند و هیچ نسخهٔ منتشرشده یا زنجیرهٔ امضای مارکت برای ارتقا گزارش نشده است. از آن مبنا فقط فیلد انتخاب backend به Android Gradle افزوده شد. دسترسی مستقیم به Play Console یا خزانه انجام نشد.

    ./gradlew --offline -I "$LOCAL_INIT" -I docs/evidence/P11-ANDROID-DISC-001/inventory.gradle :androidApp:checkLegacyIds
    git diff ba7adfd2 -- androidApp/build.gradle.kts
    for apk in androidApp/build/outputs/apk/*/debug/*.apk; do aapt dump badging "$apk" | head -1; done

با کش Gradle و آینهٔ Maven محلی، دستور اول پس از تصحیح selector در اسکریپت با کد صفر [۱۲ ردیف](variants.txt) تولید کرد. aapt نسخه 36.0.0 روی شش APK قبلی همان شناسه‌ها و نسخه‌های Debug را خواند. صفر تغییر شناسه، شش شناسه متمایز، کد نسخهٔ همه ۱. امضای Release پیکربندی نشده است. این آزمون مالکیت کلید جدید یا آمادگی فروش را اثبات نمی‌کند. پیش از اولین انتشار، مسئول انتشار باید شناسه و کلید همان برند را در کانال و خزانه ثبت کند و در ارتقا کد نسخه را افزایش دهد.

ساخت جداگانه assembleAcademyDebug در حالت offline به دلیل metadata ناقص از جمله activity-compose 1.12.2 و ui-tooling 1.10.0 به خروجی جدید نرسید. اتصال مستقیم Google Maven و آینه نیز timeout داشت. این مورد در کارت ساخت پیگیری می‌شود. هیچ فایلی از محصول تغییر نکرد. بازگشت فقط حذف بررسی مستند است.
