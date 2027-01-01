# بررسی JDK برای بسته‌بندی دسکتاپ

Codex · adb85c68 · macOS 26.6 arm64 · Gradle 8.14.3 · ۲۰۲۶-۱۲-۳۰

ابتدا فایل از کش آفلاین غایب بود. بعد از دریافت، checkRuntime با خروجی ۱ به دلیل فقدان هش همین JAR شکست خورد. GitNexus برای XML ریسک نامشخص گزارش داد. کنترل سراسری Gradle و .github/workflows/security.yml بررسی شد. هیچ استثنایی اضافه نشده است.

    path=org/jetbrains/compose/gradle-plugin-internal-jdk-version-probe/1.10.0/gradle-plugin-internal-jdk-version-probe-1.10.0
    curl -fsSL "https://repo.maven.apache.org/maven2/$path.jar.sha256"
    curl -fsSL "https://repo.maven.apache.org/maven2/$path.module" | grep sha256
    for repo in https://repo.maven.apache.org/maven2 https://maven.aliyun.com/repository/central
    do
        curl -fsSL "$repo/$path.jar" | shasum -a 256
    done

نتیجه یکسان برای هر دو فایل، هش منتشرشده و رکورد فایل در module برابر c49a31d7a014945d41cda63cce97dbbdb9fe14e3d271a4ca7da96684a9620d36 بود. فقط همین مقدار ثبت شد.

    ./gradlew --offline --max-workers=2 -I "$INIT" --dependency-verification strict :composeApp:checkRuntime

با آینه موقت محلی خروجی ۰ در ۵ ثانیه، یک وظیفه اجرا و ۹ وظیفه به‌روز بود. این بررسی شامل امضای انتشار نیست.
