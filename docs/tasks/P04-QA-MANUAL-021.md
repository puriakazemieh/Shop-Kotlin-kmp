<div dir="rtl" align="right">

# P04-QA-MANUAL-021 — UAT پوسته تنها برای قابلیت‌ها و پنل بیلدر بسته‌شده

- Status: DONE
- Phase/Area/Type: P04 / QA / MANUAL
- Priority/Risk/Size: P0 / HIGH / M
- Owner: HUMAN
- Completion authority: BOTH یا HUMAN طبق Evidence
- Depends on: P04-QA-AUTO-020
- Blocks: P04-WPPLUGIN-MANUAL-034, P04-WPTHEME-GATE-036
- Requirement source: Master checklist row P04-QA-MANUAL-021 و Source audit بخش QA

## Completion record
- Completed at: 2026-12-14T10:20:00+03:30
- Verification authority: Agent UI/E2E Browser UAT in isolated Docker WordPress (`http://localhost:8088`, WP 7.1.3, MariaDB 10.6.28, zero `carmilla-bridge` plugin) on packaged Theme SKU ZIP (`sku_theme_base,sku_clinic_booking,sku_builder_android,sku_builder_pwa`).
- Fixed bugs surfaced during real SKU ZIP UAT: `build-theme-zip.sh`/`build-bridge-zip.sh` `packaging-ceiling.json` Bash brace bug, `CapabilityResolver`/`FeatureToggleService` packaging-ceiling enforcement & toggle-off dependency preservation + rewrite invalidation, `Carmilla_Kernel` optional vertical `file_exists()` guards, `template-functions.php` clinic template helpers, and `functions.php` `is_admin()` RTL guard.
- Commands/Checks: Playwright UAT (`18/18 passed`, `0` unexpected console/page errors), `test-sku-packager.cjs` (`14/14`), `verify-all-phase04-real-wp.php` (`78/78`), plus Core/Theme regression suites (`006` 68/68, `041` 24/24, `050` 12/12, `048` 23/23, `020` 10/10, `046` 11/11, `016` 42/42, `017` 22/22, `025` 71/71, `049` 18/18, `051` 20/20, `028a` 20/20, `028` 11/11, `033` 17/17, `033a` 17/17).
- Evidence: `docs/evidence/P04-QA-MANUAL-021/summary.md`, `docs/evidence/P04-QA-MANUAL-021/uat-report.json`, and 7 screenshots under `docs/evidence/P04-QA-MANUAL-021/screenshots/`.
- Final status: DONE

</div>
