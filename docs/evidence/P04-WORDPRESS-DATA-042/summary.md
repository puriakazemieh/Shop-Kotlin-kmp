# Evidence: P04-WORDPRESS-DATA-042

- **Task ID**: `P04-WORDPRESS-DATA-042`
- **Status**: `DONE`
- **Date**: `2026-11-28`
- **Repository**: `d:\Android\AndroidStudioProjects\kmp-shop` (`develop`)

## Changes Implemented

1. **Host Adoption & Authority Transfer Service** (`wordpress/packages/carmilla-core/inc/Lifecycle/HostAdoptionService.php`):
   - `adopt_existing_site_state()`: adopts existing site metadata, manifest version, and schema state for `theme`, `plugin`, or `co-install` without duplicating any domain records; rejects incompatible schema downgrades fail-closed (`INCOMPATIBLE_SCHEMA_DOWNGRADE`, 409) without writes.
   - `transfer_host_authority()`: records explicit host authority transitions (`carmilla_host_authority_history`) and validates explicit license transfers via `EntitlementResolver::validate_license()` (rejecting foreign-domain/invalid claims with `INVALID_LICENSE_TRANSFER`, 403).
   - `compute_domain_snapshot()`: computes deterministic counts, IDs, and SHA-256 checksum across `cb_course`, `cb_therapist`, `cb_appointment`, `cb_psychtest`, and `{prefix}cb_bookings`.
2. **Kernel Wiring** (`wordpress/packages/carmilla-core/Carmilla_Kernel.php`):
   - Loaded `HostAdoptionService.php`.
3. **Real WordPress Adoption & Recovery Test** (`wordpress/packages/carmilla-core/tests/test-host-adoption-042.php`):
   - Verifies `Theme -> Co-install -> Plugin -> Co-install -> Theme` transitions with identical ID/count/SHA-256 checksum, foreign-site license transfer rejection, schema downgrade rejection, mid-migration fault & resumable recovery (zero duplicate rows), and `halted_no_active_host` data preservation when the last active host is deactivated.

## Verification & Results (Real WordPress 7.1.3 / MariaDB 10.6.28 Docker)

- **`docker compose -f tools/test-env/docker-compose.yml config -q`**: exit code `0`.
- **`php -l` (`HostAdoptionService.php`, `Carmilla_Kernel.php`)**: 0 syntax errors.
- **`test-host-adoption-042.php`**: `11 passed, 0 failed.`
- **`verify-all-phase04-real-wp.php`**: `ALL 78 MASTER PHASE 04 REAL WORDPRESS CHECKS PASSED!`
- **`git diff --check`**: exit code `0`.
