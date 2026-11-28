# Evidence: P04-WPPLUGIN-CODE-047

- **Date:** 2026-11-28T19:48:23+03:30
- **Task:** `P04-WPPLUGIN-CODE-047` — پنل اپ‌ساز مستقل افزونه روی قالب دیگر
- **Scope:** Plugin-only App Builder admin menu & panel (`includes/class-cb-builder-panel.php`), bootstrap wiring (`carmilla-bridge.php`), and behavioral test (`tests/test-plugin-builder-panel-047.php`) covering Twenty Twenty-Four + Plugin-only and Co-install shared project without duplicate jobs/quota.

## Changed Files
- `wordpress/carmilla-bridge/includes/class-cb-builder-panel.php`
- `wordpress/carmilla-bridge/carmilla-bridge.php`
- `wordpress/carmilla-bridge/tests/test-plugin-builder-panel-047.php`
- `docs/tasks/P04-WPPLUGIN-CODE-047.md`
- `docs/tasks.md`
- `docs/MASTER_IMPLEMENTATION_CHECKLIST_FA.md`

## Automated & Behavioral Verification
1. `docker compose -f tools/test-env/docker-compose.yml config -q` -> exit `0`
2. `bash wordpress/build-bridge-zip.sh /tmp/bridge-047.zip` (SHA-256: `39d8632c968f4e0f9495725875c0c5c3a3b1da2239dd3a8485526c5ae1069ed7`) -> exit `0`
3. PHP syntax lint (`php -l`) inside `test-env-wordpress-test-1`:
   - `includes/class-cb-builder-panel.php`, `carmilla-bridge.php` -> `No syntax errors detected` (exit `0`)
4. Real WordPress Plugin-only + Co-install behavioral test (`test-plugin-builder-panel-047.php`):
   - `P04-WPPLUGIN-CODE-047: 12 passed, 0 failed.` (exit `0`)
   - Verified on Twenty Twenty-Four without Carmilla Theme:
     - Unprivileged subscriber denied (`FORBIDDEN`).
     - Brand config saved and pairing with `fake://runner.local` succeeds.
     - Unentitled `ios` target rejected with actionable Persian error (`BUILDER_TARGET_NOT_ENTITLED`).
     - Entitled `android` target runs full lifecycle (`submit_job` -> `cancel_job` -> `retry_job` -> `mock_complete` -> `get_artifact_download` with `isMock: true`, `commercialReady: false`).
     - Panel HTML renders cleanly on Twenty Twenty-Four.
   - Verified in Co-install (`carmilla-theme` + `carmilla-bridge`):
     - Same `idempotencyKey` submitted from Theme panel after Plugin panel returns `idempotentReplay: true` with the exact same `jobId` and total jobs count `1` (zero duplicate jobs/quota).
5. Master Phase 04 regression (`verify-all-phase04-real-wp.php`) inside `test-env-wordpress-test-1`:
   - `ALL 78 MASTER PHASE 04 REAL WORDPRESS CHECKS PASSED!` (exit `0`)
6. `git diff --check` -> exit `0`

## Scope Boundaries / Limitations
- Mock runner output only (`isMock: true`, `commercialReady: false`).
- Next queued task: `P04-STOREFRONT-CODE-049`.
