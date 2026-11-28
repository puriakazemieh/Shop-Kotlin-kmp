# Evidence: P04-WORDPRESS-CODE-033A

- **Date:** 2026-11-28T19:34:42+03:30
- **Task:** `P04-WORDPRESS-CODE-033A` — چرخه درخواست ساخت مشترک با runner آزمایشی
- **Scope:** Shared `BuilderJobService`, `BuilderJobRestController`, kernel/REST bootstrap wiring, and behavioral tests on real WordPress Docker (`test-env-wordpress-test-1`).

## Changed Files
- `wordpress/packages/carmilla-core/inc/Builder/BuilderJobService.php`
- `wordpress/packages/carmilla-core/inc/Builder/BuilderJobRestController.php`
- `wordpress/packages/carmilla-core/Carmilla_Kernel.php`
- `wordpress/packages/carmilla-core/inc/Rest/RestInfrastructure.php`
- `wordpress/packages/carmilla-core/tests/test-builder-jobs-033a.php`
- `docs/tasks/P04-WORDPRESS-CODE-033A.md`
- `docs/tasks.md`
- `docs/MASTER_IMPLEMENTATION_CHECKLIST_FA.md`

## Automated & Behavioral Verification
1. `docker compose -f tools/test-env/docker-compose.yml config -q` -> exit `0`
2. `bash wordpress/build-theme-zip.sh /tmp/theme-033a.zip` (SHA-256: `eb1179033f5e6188c184975667643374b52349b53817b90c991f833be80fa284`) -> exit `0`
3. `bash wordpress/build-bridge-zip.sh /tmp/bridge-033a.zip` (SHA-256: `f802d3c8eec2b4cddfd2fe9e8e75e24ed9c126846ffab50b70b2b7e1c2982bd8`) -> exit `0`
4. PHP syntax lint (`php -l`) inside `test-env-wordpress-test-1`:
   - `BuilderJobService.php`, `BuilderJobRestController.php`, `Carmilla_Kernel.php`, `RestInfrastructure.php` -> `No syntax errors detected` (exit `0`)
5. Real WordPress behavioral test (`test-builder-jobs-033a.php`) inside `test-env-wordpress-test-1`:
   - `P04-WORDPRESS-CODE-033A: 17 passed, 0 failed.` (exit `0`)
   - Verified:
     - Static safety check: zero shell execution (`exec`/`shell_exec`/`proc_open`/`passthru`/`system`) or signing keys in WP builder code.
     - Unprivileged subscriber receives `403` on `/carmilla/v1/api/builder/jobs`.
     - Unpaired host rejects job submission with `409 BUILDER_NOT_PAIRED`.
     - Unentitled `ios` target rejected with `403 BUILDER_TARGET_NOT_ENTITLED` before enqueue (even when admin toggle is `true`).
     - Cross-panel idempotency: submitting same `idempotencyKey` from `theme-panel` and `plugin-panel` creates only 1 job (`idempotentReplay: true` on second).
     - Jobs explicitly marked `isMock: true`, `executionMode: MOCK_RUNNER`, `commercialReady: false`.
     - Cross-site job access rejected with `403 CROSS_SITE_REJECTED`.
     - Cancel & retry lifecycle (`QUEUED` -> `CANCELLED` -> `retry` -> `attempt: 2`, `QUEUED`), and cancelling `SUCCEEDED` job rejected with `409 JOB_ALREADY_COMPLETED`.
     - Valid mock artifact metadata/link download succeeds; expired link rejected with `410 ARTIFACT_LINK_EXPIRED`.
     - Works in both Theme-only (`carmilla-bridge` deactivated) and Plugin-only (`twentytwentyfour` + `carmilla-bridge`) modes.
6. Regression tests inside `test-env-wordpress-test-1`:
   - `test-builder-pairing-033.php` -> `P04-WPPLUGIN-CODE-033: 17 passed, 0 failed.` (exit `0`)
   - `verify-all-phase04-real-wp.php` -> `ALL 78 MASTER PHASE 04 REAL WORDPRESS CHECKS PASSED!` (exit `0`)
7. `git diff --check` -> exit `0`

## Scope Boundaries / Limitations
- Mock runner output only (`isMock: true`, `commercialReady: false`). No native build tools or signing keys exist in WordPress.
- Theme App Builder panel (`P04-WPTHEME-CODE-046`) and Plugin App Builder panel (`P04-WPPLUGIN-CODE-047`) are separate downstream tasks.
