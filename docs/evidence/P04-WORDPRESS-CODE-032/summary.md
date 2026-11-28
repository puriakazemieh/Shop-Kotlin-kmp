# Evidence: P04-WORDPRESS-CODE-032

- **Task ID**: `P04-WORDPRESS-CODE-032`
- **Status**: `DONE`
- **Date**: `2026-11-28`
- **Repository**: `d:\Android\AndroidStudioProjects\kmp-shop` (`develop`)

## Changes Implemented

1. **Co-Install Bootstrap Arbitrator & Compatibility Matrix** (`wordpress/packages/carmilla-core/inc/Lifecycle/KernelArbitrator.php`):
   - `register_candidate()` & `evaluate_compatibility()`: checks kernel major version, API version (`SUPPORTED_API_VERSION = 1`), and DB schema version (`SchemaRunner::get_current_schema_version()`).
   - `recompute_authority()`: deterministic, load-order-independent selection (`version_compare` on `kernel_version`, deterministic `plugin` > `theme` tie-break).
   - Fail-closed mismatch handling with actionable `admin_notices` (`carmilla-arbitration-notice`).
2. **Kernel Integration** (`wordpress/packages/carmilla-core/Carmilla_Kernel.php`):
   - `boot()` registers candidate via `KernelArbitrator::register_candidate()` and halts fail-closed on incompatible mismatches before `init_core()`.
   - Added `get_arbitration_report()` and `KernelArbitrator::reset()` inside `reset_state()`.
3. **Behavioral Verification** (`wordpress/packages/carmilla-core/tests/test-kernel-arbitration-032.php`):
   - Verifies singular routes in co-install, order-independent authority (`theme->plugin` vs `plugin->theme`), higher compatible minor kernel win (`1.2.0 > 1.0.0`), fail-closed `INCOMPATIBLE_KERNEL_MAJOR`, `INCOMPATIBLE_API_VERSION`, `INCOMPATIBLE_SCHEMA_VERSION`, and actionable admin notice rendering.

## Verification & Results (Real WordPress 7.1.3 / MariaDB 10.6.28 Docker)

- **`docker compose -f tools/test-env/docker-compose.yml config -q`**: exit code `0`.
- **`bash wordpress/build-theme-zip.sh /tmp/theme-032.zip`**: exit code `0`, SHA-256 `575106ec0c6b77a62f33043fac0a5dfa3b61acc7896dbf73d28ed16b370f43b8`.
- **`bash wordpress/build-bridge-zip.sh /tmp/bridge-032.zip`**: exit code `0`, SHA-256 `faf549bf9937dc44343906d0579592c8413f5108af4509a8f95597531d7d8b27`.
- **`php -l` (`KernelArbitrator.php`, `Carmilla_Kernel.php`)**: 0 syntax errors.
- **`test-kernel-arbitration-032.php`**: `10 passed, 0 failed.`
- **`verify-all-phase04-real-wp.php`**: `ALL 78 MASTER PHASE 04 REAL WORDPRESS CHECKS PASSED!`
- **`git diff --check`**: exit code `0`.
