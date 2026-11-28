# Evidence: P04-FEATURE-CODE-050

- **Date:** 2026-11-28T20:04:47+03:30
- **Task:** `P04-FEATURE-CODE-050` — چرخهٔ دو لایهٔ قابلیت در Theme و Plugin
- **Scope:** Two-gate feature lifecycle (`FeatureLifecycleService`), immutable build-time ZIP ceiling (`packaging-ceiling.json` + `CARMILLA_PACKAGED_FEATURES` in `build-theme-zip.sh` / `build-bridge-zip.sh`), kernel wiring (`Carmilla_Kernel.php`), and behavioral/packaging verification (`test-feature-lifecycle-050.php`).

## Changed Files
- `wordpress/packages/carmilla-core/inc/Entitlement/FeatureLifecycleService.php`
- `wordpress/packages/carmilla-core/Carmilla_Kernel.php`
- `wordpress/build-theme-zip.sh`
- `wordpress/build-bridge-zip.sh`
- `wordpress/packages/carmilla-core/tests/test-feature-lifecycle-050.php`
- `docs/tasks/P04-FEATURE-CODE-050.md`
- `docs/tasks.md`
- `docs/MASTER_IMPLEMENTATION_CHECKLIST_FA.md`

## Automated & Behavioral Verification
1. `docker compose -f tools/test-env/docker-compose.yml config -q` -> exit `0`
2. Restricted vs Full ZIP packaging (`CARMILLA_PACKAGED_FEATURES`):
   - `CARMILLA_PACKAGED_FEATURES='theme.base,content.core' bash wordpress/build-theme-zip.sh /tmp/theme-no-acad.zip` -> exit `0`, SHA-256: `ec5b4cc396c3f5607e9254d1c91c6f15e1d334db562b07d557f88d595b6dc5ab`, verified `packaging-ceiling.json` contains only `["theme.base","content.core"]` and `inc/Academy/` is physically excluded.
   - `CARMILLA_PACKAGED_FEATURES='theme.base,content.core,academy.core' bash wordpress/build-theme-zip.sh /tmp/theme-with-acad.zip` -> exit `0`, SHA-256: `0659e034c062f26806028f7116a6883d75208625722b43cc50646c7a97a5ee62`, verified `inc/Academy/` is included.
   - `bash wordpress/build-bridge-zip.sh /tmp/bridge-050.zip` -> exit `0`, SHA-256: `d02db454491c02a7208b180efe4ebdbc8ccefc33efea61a61e893c7cce67827c`.
3. PHP syntax lint (`php -l`) inside `test-env-wordpress-test-1` -> `No syntax errors detected` (exit `0`).
4. Real WordPress behavioral test (`test-feature-lifecycle-050.php`):
   - `P04-FEATURE-CODE-050: 12 passed, 0 failed.` (exit `0`)
   - Verified:
     - Ceiling excluding `academy.core` blocks UI, route, API, write, and job (`FEATURE_NOT_IN_ARTIFACT`), even with license + toggle.
     - Unreleased vertical (`clinic.consultation`) cannot bypass release gate (`RELEASE_GATE_RESTRICTED`).
     - With ceiling + entitlement, toggling ON/OFF allows/denies all 5 surfaces (`ui`, `route`, `api`, `write`, `job`) uniformly and preserves existing site data (`publish` post intact).
     - Shared registry works identically in Theme-only (`carmilla-bridge` deactivated) and Plugin-only (`twentytwentyfour` + `carmilla-bridge`) modes.
5. Master Phase 04 regression (`verify-all-phase04-real-wp.php`) inside `test-env-wordpress-test-1`:
   - `ALL 78 MASTER PHASE 04 REAL WORDPRESS CHECKS PASSED!` (exit `0`)
6. `git diff --check` -> exit `0`

## Scope Boundaries / Limitations
- Next queued task: `P04-WORDPRESS-CODE-051`.
