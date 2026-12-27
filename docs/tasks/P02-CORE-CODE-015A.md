# P02-CORE-CODE-015A — تست‌های معماری برای جلوگیری از import معکوس بین ماژول‌های Feature

## Prompt اجرای همین Task

```text
نقش تو Implementer و Verifier فقط همین Task است.

Repository:
D:\Android\AndroidStudioProjects\kmp-shop

Master checklist:
D:\Android\AndroidStudioProjects\kmp-shop\docs\MASTER_IMPLEMENTATION_CHECKLIST_FA.md

Source audit:
D:\Android\AndroidStudioProjects\kmp-shop\docs\PROJECT_AUDIT_AND_PUBLICATION_PLAN_FA.md

Task ID:
P02-CORE-CODE-015A

قبل از تغییر:
1. AGENTS.md و هر دستور ارجاع‌شده‌ای که واقعاً وجود دارد را بخوان.
2. Task، dependency، scope، acceptance و source reference را کامل بخوان.
3. git status را بررسی و تغییرات موجود کاربر را حفظ کن.
4. baseline test مشخص‌شده را اجرا کن.

قواعد:
- فقط همین Task را انجام بده.
- کمترین diff لازم را بساز.
- خارج از Allowed scope تغییر نده.
- dependency upgrade،refactor جانبی یا تغییر API contract انجام نده.
- secret یا داده واقعی ایجاد/ثبت نکن.

شرایط توقف:
- تداخل با تغییرات حل‌نشده کاربر

پاسخ نهایی: Outcome،Changed files،Automated tests،Manual test status،Acceptance Criteria،Evidence paths،Checklist status change،Remaining risks/blockers و Rollback instructions.
```

- Status: DONE
- Phase/Area/Type: P02 / CORE / CODE
- Priority/Risk/Size: P1/MEDIUM / S
- Owner: AI
- Completion authority: BOTH
- Depends on: P02-ARCH-CODE-014
- Blocks: P02-CORE-CODE-015B
- Requirement source: شکستن تسک P02-CORE-CODE-015 به زیرتسک‌ها

## هدف قابل اندازه‌گیری
ایجاد تست معماری (با استفاده از ابزاری مثل Konsist یا یک اسکریپت بیلد/تست ساده) که تضمین کند ماژول‌های Feature (به‌خصوص profile و admin) به یکدیگر وابستگی ندارند (import معکوس یا حلقوی).

## خروجی مورد انتظار
اجرای موفقیت آمیز تست‌ها (و در صورت وجود تخلفات فعلی، ثبت آن‌ها در یک Baseline یا Exclude موقت تا در تسک بعدی برطرف شوند).

## خارج از محدوده
- حل وابستگی‌های فعلی در profile و admin (این موارد در 015B حل می‌شوند).

## Allowed files/directories
- build-logic/**
- core/**
- docs/**
- architecture-check.gradle.kts
- build.gradle.kts
- .github/workflows/pr-gate.yml

## Evidence
- مسیر: docs/evidence/P02-CORE-CODE-015A/

## Completion record
- Started at: 2026-08-26T11:47:00+03:30
- Completed at: 2026-08-26T11:51:00+03:30
- Changed files: architecture-check.gradle.kts, build.gradle.kts
- Commands and exit codes: `./gradlew.bat architectureCheck` (0)
- Manual tester/date/result: N/A
- Evidence paths: docs/evidence/P02-CORE-CODE-015A/EVIDENCE.md
- Remaining risks/blockers: None
- Final status: DONE

## بازبینی وضعیت — ۲۷ دسامبر ۲۰۲۶

- وضعیت جاری: `DONE`. `architectureCheck` در `architecture-check.gradle.kts` به وظایف `check`، `lint`، `test` و `assembleDebug` تمام `subprojects` متصل شد و گام صریح `Run Architecture Check` در `.github/workflows/pr-gate.yml` اضافه شد.
- جفت آزمون منفی/مثبت روی مسیر عادی `:androidApp:assembleDebug` (خروج `1` با تزریق `:feature:profile -> :feature:cart` و خروج `0` بدون آن، با حفظ ۴ استثنای مصوب) و حضور `:architectureCheck` در گراف dry-run مسیر PR ثبت شد.
- شواهد: [summary.md](../evidence/P02-CORE-CODE-015A/summary.md) · [گزارش ممیزی](../evidence/P02-STATUS-AUDIT-20261227/summary.md)
