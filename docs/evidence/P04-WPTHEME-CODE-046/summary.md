# Evidence: P04-WPTHEME-CODE-046

- **Date:** 2026-11-28T19:41:33+03:30
- **Task:** `P04-WPTHEME-CODE-046` — پنل اپ‌ساز مستقل در پوسته
- **Scope:** Theme-only App Builder admin menu & panel (`inc/builder-panel.php`), dashboard shortcut (`inc/admin-page.php`), `functions.php` include, and Theme-only behavioral test (`tests/test-theme-builder-panel-046.php`) on real WordPress Docker (`test-env-wordpress-test-1`).

## Changed Files
- `wordpress/carmilla-theme/inc/builder-panel.php`
- `wordpress/carmilla-theme/inc/admin-page.php`
- `wordpress/carmilla-theme/functions.php`
- `wordpress/carmilla-theme/tests/test-theme-builder-panel-046.php`
- `docs/tasks/P04-WPTHEME-CODE-046.md`
- `docs/tasks.md`
- `docs/MASTER_IMPLEMENTATION_CHECKLIST_FA.md`

## Automated & Behavioral Verification
1. `docker compose -f tools/test-env/docker-compose.yml config -q` -> exit `0`
2. `bash wordpress/build-theme-zip.sh /tmp/theme-046.zip` (SHA-256: `710056b321b30eec6e11854c73d01793bbfd15f26a3deaa7dbfd263f6d1875a9`) -> exit `0`
3. PHP syntax lint (`php -l`) inside `test-env-wordpress-test-1`:
   - `inc/builder-panel.php`, `inc/admin-page.php`, `functions.php` -> `No syntax errors detected` (exit `0`)
4. Real WordPress Theme-only behavioral test (`test-theme-builder-panel-046.php`, Bridge deactivated):
   - `P04-WPTHEME-CODE-046: 11 passed, 0 failed.` (exit `0`)
   - Verified:
     - Unprivileged subscriber denied (`FORBIDDEN`).
     - Brand config (`appName`, `bundleId`, `primaryColor`) saved cleanly.
     - Theme-only pairing with `fake://runner.local` succeeds without Bridge installed.
     - Unentitled `ios` target cannot be built (`BUILDER_TARGET_NOT_ENTITLED`).
     - Entitled `android` target executes full fake runner flow (`submit_job` -> `cancel_job` -> `retry_job` -> `mock_complete` -> `get_artifact_download` with `isMock: true`, `commercialReady: false`).
     - Admin panel HTML renders in Theme-only mode with job table and mock notice.
     - Pairing revocation succeeds (`REVOKED`).
5. Master Phase 04 regression (`verify-all-phase04-real-wp.php`) inside `test-env-wordpress-test-1`:
   - `ALL 78 MASTER PHASE 04 REAL WORDPRESS CHECKS PASSED!` (exit `0`)
6. `git diff --check` -> exit `0`

## Scope Boundaries / Limitations
- Theme-only / co-install Theme panel only; Plugin-only panel is deferred to `P04-WPPLUGIN-CODE-047`.
- Mock runner output only (`isMock: true`, `commercialReady: false`).
