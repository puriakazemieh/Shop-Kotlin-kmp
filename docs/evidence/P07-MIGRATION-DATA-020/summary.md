# Evidence for P07-MIGRATION-DATA-020

- **Task ID:** `P07-MIGRATION-DATA-020`
- **Date:** `2026-12-20`
- **Branch:** `develop`
- **Baseline HEAD:** `91754ee1` (`test(migration-delta): verify delta import, record_hash, and URL rewrite (P07-MIGRATION-CODE-019)`)
- **Final Status:** `DONE`

## Verification Results (Docker `test-env-wordpress-test-1`)
Added `wordpress/carmilla-bridge/tests/test-export-overlay-020.php` verifying `Export_Overlay_Command` (`wp carmilla export-overlay`):
1. Unmodified seeded post (`post_modified_gmt <= s.created_at`) is **excluded** from the overlay.
2. Customer-modified seeded post (`post_modified_gmt > s.created_at`) is **included** with `is_overlay=true`.
3. Purely customer-created post (`s.id IS NULL`) is **included** with `is_overlay=true`.
4. Output file `customer-overlay.enc` is encrypted via `Migration_Crypto::encrypt_payload()` (requires raw 32-byte key; no plaintext leaked) and decrypts cleanly.

| Check | Result | Exit Code |
| --- | --- | --- |
| `php -l Export_Overlay_Command.php` | `No syntax errors detected` | `0` |
| `test-export-overlay-020.php` | **6 passed, 0 failed** | `0` |

## Rollback
- Revert commit (`git revert <commit>`) to remove `test-export-overlay-020.php` and doc updates. Zero runtime or DB schema changes.

## Reviewer
- Reviewer: AI Agent (verified live in Docker WordPress container)
- Result: **PASS (`DONE`)**
