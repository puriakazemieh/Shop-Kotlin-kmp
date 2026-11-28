# Evidence: P04-WPPLUGIN-CODE-033

- **Date:** 2026-11-28T19:26:25+03:30
- **Task:** `P04-WPPLUGIN-CODE-033` — قرارداد shared site identity، App Builder pairing و fake runner برای Theme-only و Plugin-only
- **Scope:** Shared kernel `BuilderPairingService`, REST controller `BuilderPairingRestController`, kernel/REST bootstrap wiring, and behavioral tests on real WordPress Docker (`test-env-wordpress-test-1`).

## Changed Files
- `wordpress/packages/carmilla-core/inc/Builder/BuilderPairingService.php`
- `wordpress/packages/carmilla-core/inc/Builder/BuilderPairingRestController.php`
- `wordpress/packages/carmilla-core/Carmilla_Kernel.php`
- `wordpress/packages/carmilla-core/inc/Rest/RestInfrastructure.php`
- `wordpress/packages/carmilla-core/tests/test-builder-pairing-033.php`
- `docs/tasks/P04-WPPLUGIN-CODE-033.md`
- `docs/tasks.md`
- `docs/MASTER_IMPLEMENTATION_CHECKLIST_FA.md`

## Automated & Behavioral Verification
1. `docker compose -f tools/test-env/docker-compose.yml config -q` -> exit `0`
2. `bash wordpress/build-bridge-zip.sh /tmp/bridge-033.zip && sha256sum /tmp/bridge-033.zip && rm -f /tmp/bridge-033.zip` -> exit `0`, SHA-256: `8b6f8b9109db93cf49851b1b7181a2973a3f3d320ca4a490b4ed42d3261e41e7`
3. PHP syntax lint (`php -l`) inside `test-env-wordpress-test-1`:
   - `BuilderPairingService.php` -> `No syntax errors detected` (exit `0`)
   - `BuilderPairingRestController.php` -> `No syntax errors detected` (exit `0`)
   - `Carmilla_Kernel.php` -> `No syntax errors detected` (exit `0`)
   - `RestInfrastructure.php` -> `No syntax errors detected` (exit `0`)
4. Real WordPress behavioral test (`test-builder-pairing-033.php`) inside `test-env-wordpress-test-1`:
   - `P04-WPPLUGIN-CODE-033: 17 passed, 0 failed.` (exit `0`)
   - Verified:
     - Unprivileged subscriber receives `403` on `/carmilla/v1/api/builder/identity`, `/pair`, `/rotate`, `/revoke`.
     - Independent builder target entitlement (`android` entitled vs `ios` rejected with `403 BUILDER_TARGET_NOT_ENTITLED`).
     - SSRF / untrusted origin rejection (`http://169.254.169.254/latest/meta-data`, `http://10.0.0.5:8080`, `https://evil.example.com`).
     - Theme-only mode (`carmilla-bridge` deactivated): pairing succeeds with `fake://runner.local`, `host_provenance = theme_only`, raw pairing token is never returned by `/identity` (stored as SHA-256 hash).
     - Anti-replay nonce enforcement: first `/verify` succeeds, replayed nonce returns `409 TOKEN_REPLAY_REJECTED`.
     - Cross-site rejection (`403 CROSS_SITE_REJECTED`) and origin mismatch (`403 ORIGIN_MISMATCH`).
     - Plugin-only mode (`twentytwentyfour` + `carmilla-bridge`): `host_provenance = plugin_only`, token rotation invalidates previous token (`401 INVALID_PAIRING_TOKEN`) and accepts rotated token.
     - Revocation invalidates active pairing token (`401 INVALID_PAIRING_TOKEN`).
5. Master Phase 04 regression (`verify-all-phase04-real-wp.php`) inside `test-env-wordpress-test-1`:
   - `ALL 78 MASTER PHASE 04 REAL WORDPRESS CHECKS PASSED!` (exit `0`)
6. `git diff --check` -> exit `0`

## Scope Boundaries / Limitations
- Covers only site identity, pairing, origin/SSRF allowlist, token hashing/anti-replay/rotation/revocation, and builder target entitlement checks.
- Build job request/status/cancel/download (`P04-WORDPRESS-CODE-033A`), Theme App Builder UI (`046`), Plugin App Builder UI (`047`), and real native build/signing keys are out of scope.
- Fake runner (`fake://runner.local`) is a contract placeholder only and does not produce commercial build artifacts.
