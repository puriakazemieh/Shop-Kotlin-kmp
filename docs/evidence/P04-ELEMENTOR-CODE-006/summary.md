# fallback مگامنو

۳۰ دسامبر، e12d6abd، WordPress 6.4.3 و Elementor 3.25.11 و PHP 8.1.27 روی Docker محلی. با هر دو میزبان و صفحهٔ ۵، elementor_experiment-nested-elements به ترتیب inactive و active شد. در درخواست تازه is_feature_active برای nested-elements ابتدا ۰ و سپس ۱ بود. در هر دو وضعیت اجرای [آزمون منوی واقعی](../P04-ELEMENTOR-CODE-005/check.cjs) در Chrome 159 هر دو اندازهٔ ۳۹۰ و ۱۲۸۰ را با لمس، باز شدن با Enter، دسترسی سه سطح با Tab، RTL و لینک نهایی پاس کرد. گزینهٔ آزمایشی از محیط موقت حذف شد.

ویجت [Menu](https://elementor.com/help/the-menu-widget/) در نصب Free وجود ندارد. برای تأیید Pro در محیط دارای مجوز، یک الگوی Menu با محتوای تو در تو در هدر فعال کنید. در موبایل لمس و در دسکتاپ Tab و Enter و Escape، جهت RTL، برگشت focus، دسترسی به آخرین پیوند و عدم تداخل با منوی پوسته را تست کنید. با غیرفعال‌سازی الگو باید منوی جایگزین برگردد. پذیرش این بخش BLOCKED است.
