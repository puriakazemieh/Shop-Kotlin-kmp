# وضعیت iOS در ۲۰۲۷/۰۱/۰۱

Codex، سورس a3f4cec1، macOS arm64، Xcode 26.6 (17F113)، SDK شبیه‌ساز 26.5، iPhone 17 Pro تازه و حداقل هدف 18.2. هیچ حساب توسعه‌دهنده و گواهی توزیع به کار نرفت.

- افزونهٔ قرارداد مشترک در build-logic/convention/src/main/kotlin/carmilla.kmp.library.gradle.kts هدف‌های iosArm64 و iosSimulatorArm64 و iosX64 را دارد. در core/network موتور Ktor Darwin و در ContentView.swift پل UIViewControllerRepresentable به ComposeApp و ورودی لینک عمیق به handleDeepLink وصل است. مقدار ثابت carmila و apiOverride برابر nil مانع تأیید دو برند و اتصال واقعی هستند.
- مطابق [روش تهیه کش محلی](../P16-IOS-BIZ-001/summary.md) با آینهٔ موقت Maven و دو worker، embedAndSignAppleFrameworkForXcode در Debug برای معماری arm64 و SDK_NAME=iphonesimulator26.5 با ۴۲۹ وظیفه با کد صفر تمام شد. خود مرحلهٔ امضای چارچوب SKIPPED بود. در DerivedData موقت و با TARGET_BUILD_DIR و BUILT_PRODUCTS_DIR برابر مسیر Build/Products/Debug-iphonesimulator، مسیر منابع kmp-shop.app و Frameworks داخل آن، ابتدا build عمومی با CODE_SIGNING_ALLOWED=NO موفق شد ولی اجرای مستقیم دو بار با SBMainWorkspace رد شد.
- با امضای محلی شبیه‌ساز، نصب و اجرای مجدد کد صفر داد. برای تکرار، base همان مسیر DerivedData و sim شناسهٔ شبیه‌ساز روشن است.

```sh
xcodebuild -project iosApp/iosApp.xcodeproj -scheme iosApp -configuration Debug -sdk iphonesimulator -destination "id=$sim" -derivedDataPath "$base" OVERRIDE_KOTLIN_BUILD_IDE_SUPPORTED=YES CODE_SIGN_IDENTITY=- build
xcrun simctl install "$sim" "$base/Build/Products/Debug-iphonesimulator/kmp-shop.app"
xcrun simctl launch "$sim" com.kazemieh.shop.kmpShop
for mode in light dark; do
  xcrun simctl ui "$sim" appearance "$mode"
  sleep 3
  xcrun simctl io "$sim" screenshot "$mode.png"
done
```

[روشن](light.png)، [تاریک](dark.png) و [خطای نهایی](late.png) بررسی شدند. نوار وضعیت تغییر کرد اما زمینهٔ اصلی روشن ماند. پیام تنظیمات ناموجود فارسی و خطای ورود و بخشی از ناوبری انگلیسی بود. حساب و دادهٔ واقعی استفاده نشد. وضعیت خطا اثبات پذیرش فروشگاه نیست. شبیه‌ساز موقت حذف شد.

برای بازبینی 002، مسئول iOS نسخه‌ها و اجرا را روی همان SHA تطبیق دهد و نتیجه را ثبت کند. پیکربندی مستقل، اتصال واقعی، زبان و رنگ، آزمون دستگاه و تحویل امضاشده در کارت‌های بعدی بازند. تغییری در محصول داده نشد.

<a id="review-20270101"></a>

## بازبینی ۲۰۲۷/۰۱/۰۱

**نتیجهٔ بازبینی baseline برابر PASS.** مبنای `b1b6825e`، macOS arm64، Xcode 26.6 (17F113)، SDK شبیه‌ساز iOS 26.5، هدف حداقل پروژه iOS 18.2. کار Gradle `:composeApp:embedAndSignAppleFrameworkForXcode` با آینهٔ محلی و تنظیم Debug/arm64 موفق بود. با Xcode و امضای محلی شبیه‌ساز، نسخهٔ Debug روی یک iPhone 17 Pro موقت نصب شد و `simctl launch` برای `com.kazemieh.shop.kmpShop` موفق بود.

[تصویر اجرای فعلی](review-20270101.png) حالت امن در نبود پیکربندی راه دور و ناهمسانی برچسب Home در رابط فارسی را نشان می‌دهد. پل Swift هنوز `carmila` و `apiOverride: nil` را می‌فرستد. فهرست blockers حفظ شد. آزمون در شبیه‌ساز به‌عنوان baseline ساخت انجام شد. اتصال واقعی، دستگاه فیزیکی، دو هویت و امضای توزیع در گیت‌های مرتبط بررسی می‌شوند. دستور تکرار همان دستور Xcode و simctl بالای این گزارش است. بازگشت فقط revert مستند و تصویر است.
