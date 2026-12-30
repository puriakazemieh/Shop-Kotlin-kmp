# Evidence for P10-PWA-A11Y-022 — Compose Web Semantics & Screen-Reader Investigation (`DEF-017-01`)

- **Task ID:** `P10-PWA-A11Y-022`
- **Date:** `2026-12-21`
- **Branch:** `develop`
- **Status:** `AWAITING_MANUAL_QA` *(technical baseline documented; real NVDA/TalkBack/VoiceOver auditory verification required)*

## Stack & Current State
- **Kotlin:** `2.3.0` | **Compose Multiplatform:** `1.10.0` (`gradle/libs.versions.toml`)
- **Entrypoint:** `composeApp/src/webMain/kotlin/com/kazemieh/shop/main.kt` (`ComposeViewport { App() }`)
- **Observed DOM / Focus Behavior (from `P08-QA-MANUAL-017`):**
  - `/` renders via canvas inside Compose Web with `semanticOrInteractiveDomNodes=1`, `bodyTextLen=0`, and pressing `Tab` 4× leaves `document.activeElement` on `BODY`.
  - `/offline.html` is plain semantic HTML: `lang="fa"`, `dir="rtl"`, `<main>`, `<h1>شما آفلاین هستید</h1>`, `Tab` focuses `<a>تلاش مجدد</a>` (`outline: auto 1px`), `Enter` navigates back to `/`.
  - `SideNavRail.kt` supports `.verticalScroll(rememberScrollState())` on short/zoom-200% viewports (`8a3e62ba`, included in fresh `jsBrowserDistribution` `4be27f43`).

## Recommended Next Action
1. Verify with a real screen reader (**NVDA** on Windows Firefox/Edge, **TalkBack** on Chrome Android, or **VoiceOver** on Safari iOS) whether Compose Multiplatform `1.10.0` emits accessible semantics when a screen reader is active (Compose Web activates its DOM accessibility bridge lazily on assistive-tech detection in some versions).
2. If focus remains trapped on `BODY` even with NVDA active, evaluate upgrading Compose Multiplatform Web or adding an explicit keyboard/accessibility bridge note for screen-reader users.

## بررسی ۲۰۲۶-۱۲-۳۰ · P10-PWA-A11Y-022 · AWAITING_MANUAL_QA

مرجع مخزن هنگام ثبت `fbff8772` روی macOS. بررسی محلی توسط Codex.

[آزمون فنی 4578ebea](../AUDIT-P10-NAV-A11Y/summary.md) در دو اندازه نام هر سه دکمه، نشانگر فوکوس و فعال شدن جستجو با Enter را تأیید کرد. درخت دسترس‌پذیری Chrome در دسترس بود. عنصر فعال سند BODY و عنصر فعال Shadow DOM همان CANVAS است. تمرکز مستقیم DOM روی دکمه و خواندن نام‌ها با صفحه‌خوان تأیید نشده‌اند.

در مرورگر روی صفحهٔ اصلی با VoiceOver یا NVDA، گزینه‌های خانه، جستجو و پروفایل را جلو و عقب طی کنید. نام و نقش هر کنترل باید به ترتیب خوانده شود، کادر فوکوس دیده شود و Enter کنترل جاری را فعال کند. مقایسهٔ canvas و صفحهٔ آفلاین باید بدون تلهٔ فوکوس باشد. گزارش دستگاه و نسخهٔ مرورگر بدون دادهٔ حساب ثبت شود.
