# P10-PWA-BUILD-023 — بیلد تازه `:composeApp:jsBrowserDistribution` پیش از انتشار RC تولیدی

- Status: DONE
- Phase/Area/Type: P10 / PWA / BUILD
- Priority/Risk/Size: P2/MEDIUM / S
- Owner: AI
- Completion authority: BOTH
- Depends on: P09-QA-GATE-018
- Requirement source: منتقل‌شده از `P08-PWA-GATE-019` و `P09-QA-GATE-018`

## هدف قابل اندازه‌گیری
اجرای یک بیلد کامل تازه `:composeApp:jsBrowserDistribution --no-daemon` پس از آخرین تغییر `SideNavRail.kt` (`8a3e62ba`) و `main.kt` (`5082e120`) تا آرتیفکت `composeApp/build/dist/js/productionExecutable/` کاملاً به‌روز باشد.

## پذیرش
- دستور `./gradlew.bat :composeApp:jsBrowserDistribution --no-daemon` با exit code `0` تمام شود.
- Smoke check روی خروجی تازه (`/`، `/offline.html`، `/icon-192.png`، `/app-config-wp.json` و `sw-wp.js`) پاس شود و در `docs/evidence/P10-PWA-BUILD-023/` ثبت شود.

## Completion record
- Fresh `:composeApp:jsBrowserDistribution --no-daemon` passed (`BUILD SUCCESSFUL in 27m 46s`, `368 actionable tasks`).
- Live smoke check in Playwright Firefox `162.0.1` passed all checks including live payment-result URL scrubbing (`/?status=success&paid=true&utm_source=smoke` → `/?utm_source=smoke`), `offline.html` `<main>`, `icon-192.png` (`image/png`), `app-config-wp.json` (`localhost:8080`), and `sw-wp.js?v=14`.
- Evidence: `docs/evidence/P10-PWA-BUILD-023/summary.md`.
- Final status: DONE
