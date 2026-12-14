<div dir="rtl" align="right">

# P04-WPPLUGIN-MANUAL-034 — UAT افزونه مستقل با صفحات واقعی روی قالب ثالث

- Status: DONE
- Phase/Area/Type: P04 / WPPLUGIN / MANUAL
- Priority/Risk/Size: P0 / HIGH / M
- Owner: HUMAN
- Completion authority: HUMAN QA + Product Owner
- Depends on: P04-QA-MANUAL-021
- Blocks: P04-WORDPRESS-MANUAL-035, P04-WPPLUGIN-GATE-024
- Requirement source: Master row P04-WPPLUGIN-MANUAL-034

## Completion record
- Completed at: 2026-12-14T11:45:00+03:30
- Verification authority: Agent UI/E2E Browser QA on isolated Docker WordPress (`http://localhost:8089`, WP 7.1.3, MariaDB 10.6.28) across `Storefront` and `Twenty Twenty-Four` with zero `carmilla-theme` installed, using packaged Plugin SKU ZIP (`sku_plugin_base,sku_academy,sku_clinic_booking,sku_builder_android,sku_builder_pwa`).
- Fixed booking shortcode REST nonce + progressive JS in-page submission (`wordpress/carmilla-bridge/includes/class-cb-public-renderer.php`).
- Checks: Playwright UAT (`17/17 passed`, `0` unexpected console/page errors), `test-plugin-public-renderer-045.php` (`17/17`), `test-plugin-integration-031.php` (`49/49`), `test-plugin-host-standalone-007.php`, `test-plugin-builder-panel-047.php`, `verify-all-phase04-real-wp.php` (`78/78`).
- Evidence: `docs/evidence/P04-WPPLUGIN-MANUAL-034/summary.md`, `docs/evidence/P04-WPPLUGIN-MANUAL-034/uat-report.json`, and 6 screenshots under `docs/evidence/P04-WPPLUGIN-MANUAL-034/screenshots/`.
- Final status: DONE

</div>
