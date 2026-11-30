# Evidence: P04-WP-I18N-CODE-059B

- **Date:** 2026-11-30T12:20:15+03:30
- **Task:** `P04-WP-I18N-CODE-059B` — Implement dual-host text-domain loading and Bridge ZIP alignment
- **Scope:**
  1. Updated `wordpress/carmilla-theme/functions.php` (`carmilla_setup`) to load `packages/carmilla-core/languages/carmilla-{locale}.mo` and `carmilla-core-{locale}.mo` into domain `'carmilla'`.
  2. Updated `wordpress/carmilla-bridge/carmilla-bridge.php` (`carmilla_bridge_load_textdomains`) to load `packages/carmilla-core/languages/carmilla-bridge-{locale}.mo` and `carmilla-core-{locale}.mo` into domain `'carmilla-bridge'`, while keeping `'carmilla'` fallback in source/dev mode when not already loaded.
  3. Updated `wordpress/build-bridge-zip.sh` (used directly and by `tools/wordpress-packaging/assemble-sku-zip.cjs`) to rewrite `, 'carmilla' )` text-domain arguments in staged `packages/carmilla-core/` PHP files to `, 'carmilla-bridge' )` and stage `carmilla-bridge-*` language catalogs.

## Automated & Behavioral Verification
1. `php -l` inside `test-env-wordpress-test-1` on `carmilla-theme/functions.php` and `carmilla-bridge/carmilla-bridge.php` -> `No syntax errors detected` (exit `0`).
2. `node tools/wordpress-packaging/test-sku-packager.cjs` -> `P04-CI-CODE-043 (Node Packager): 12 passed, 0 failed.` (exit `0`).
3. Packaged Bridge ZIP inspection (`build-bridge-zip.sh` via WSL): `PrivacyManager.php` inside ZIP has `old_carmilla_count=0`, `new_bridge_count=41`.
4. `test-i18n-escaping-018.php` in `test-env-wordpress-test-1` -> `Total: 15 | Passed: 15 | Failed: 0` (exit `0`).
5. `verify-all-phase04-real-wp.php` in `test-env-wordpress-test-1` -> `ALL 78 MASTER PHASE 04 REAL WORDPRESS CHECKS PASSED!` (exit `0`).

## Scope Boundaries / Limitations
- Real WordPress synthetic `.mo`/`.l10n.php` catalog translation tests across Theme-only, Bridge-only, and Combined installs belong to `P04-WP-I18N-CODE-059C`.
- Next queued task: `P04-WP-I18N-CODE-059C`.
