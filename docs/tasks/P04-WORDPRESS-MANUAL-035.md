<div dir="rtl" align="right">

# P04-WORDPRESS-MANUAL-035 — UAT نصب هم‌زمان پوسته و افزونه Carmilla (Co-install)

- Status: DONE
- Phase/Area/Type: P04 / WORDPRESS / MANUAL
- Priority/Risk/Size: P0 / HIGH / M
- Owner: HUMAN
- Completion authority: HUMAN QA + Product Owner
- Depends on: P04-WPPLUGIN-MANUAL-034
- Blocks: P04-QA-MANUAL-022, P04-WORDPRESS-GATE-037
- Requirement source: Master row P04-WORDPRESS-MANUAL-035

## Completion record
- Completed at: 2026-12-14T12:15:00+03:30
- Verification authority: Agent UI/E2E Browser QA on isolated Docker WordPress Co-Install (`http://localhost:8090`, WP 7.1.3, MariaDB 10.6.28) with mismatched SKU ZIPs (`carmilla-theme-booking-android.zip` + `carmilla-bridge-academy-pwa.zip`).
- Fixed multi-SKU co-install optional vertical loading (`Carmilla_Kernel.php`) and active-compatible ceiling merge (`FeatureLifecycleService.php`).
- Checks: Playwright Co-Install UAT (`11/11 passed`, `0` console/page errors), plus Core/Host/Arbitration regression suites (`032` 10/10, `050` 12/12, `020` 10/10, `verify-all-phase04` 78/78, `042` 11/11, `044` 12/12, `048` 23/23, `006` 68/68, `041` 24/24, `043` 14/14, `046` 11/11, `047` 12/12, `031` 49/49, `051` 20/20).
- Evidence: `docs/evidence/P04-WORDPRESS-MANUAL-035/summary.md`, `docs/evidence/P04-WORDPRESS-MANUAL-035/uat-report.json`, and 6 screenshots under `docs/evidence/P04-WORDPRESS-MANUAL-035/screenshots/`.
- Final status: DONE

</div>
