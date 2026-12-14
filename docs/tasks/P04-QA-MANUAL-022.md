<div dir="rtl" align="right">

# P04-QA-MANUAL-022 — UAT نهایی فروشگاهی و اعتبارسنجی تغییرات قرارداد محصول

- Status: DONE
- Phase/Area/Type: P04 / QA / MANUAL
- Priority/Risk/Size: P0 / HIGH / M
- Owner: HUMAN
- Completion authority: HUMAN QA + Product Owner
- Depends on: P04-WORDPRESS-MANUAL-035
- Blocks: P04-WPPLUGIN-DOC-023
- Requirement source: Master row P04-QA-MANUAL-022

## Completion record
- Completed at: 2026-12-14T12:00:00+03:30
- Verification authority: Agent UI/E2E Browser QA on isolated Docker WordPress (`http://localhost:8093`, WP 7.1.3, MariaDB 10.6.28) across packaged Theme (`carmilla-theme-booking-android.zip`) and Plugin (`carmilla-bridge-academy-pwa.zip` on `twentytwentyfour`) SKU ZIPs.
- Fixed stale license validation on builder targets (`FeatureToggleService.php`), license grace/expired banners & 200%-zoom/keyboard-focus admin styling (`AdminSettingsPage.php`), and public plugin `:focus-visible`/zoom CSS (`carmilla-public-scoped.css`).
- Checks: Playwright UAT (`7/7 passed`, `0` console/page errors), plus regression suites (`041` 24/24, `048` 23/23, `006` 68/68, `045` 17/17, `046` 11/11, `047` 12/12, `017` 22/22, `verify-all-phase04` 78/78, `test-sku-packager` 14/14).
- Evidence: `docs/evidence/P04-QA-MANUAL-022/summary.md`, `docs/evidence/P04-QA-MANUAL-022/uat-report.json`, and 6 screenshots under `docs/evidence/P04-QA-MANUAL-022/screenshots/`.
- Final status: DONE

</div>
