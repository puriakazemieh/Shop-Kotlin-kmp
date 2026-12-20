# Evidence for P07-MIGRATION-SEC-CODE-028

- **Task ID:** `P07-MIGRATION-SEC-CODE-028`
- **Date:** `2026-12-20`
- **Branch:** `develop`
- **Baseline HEAD:** `7d07aa3b` (`docs(seed-gate): close Gate A Seed/Import Core PASS (P07-SEED-GATE-026)`)
- **Final Status:** `DONE`

## Hardening Applied
Replaced string-interpolated `esc_sql()` post-type exclusion lists with `$wpdb->prepare()` `%s` value placeholders (plus safe empty-denylist fallback) in:
- `wordpress/carmilla-bridge/includes/Migration/Export_Command.php`
- `wordpress/carmilla-bridge/includes/Migration/Export_Overlay_Command.php`

Trusted table identifiers (`$wpdb->posts`, `{$wpdb->prefix}carmilla_seed_objects`) remain separate from prepared value parameters.

## Verification Results (Docker `test-env-wordpress-test-1`)
| Check | Result | Exit Code |
| --- | --- | --- |
| `php -l Export_Command.php` | `No syntax errors detected` | `0` |
| `php -l Export_Overlay_Command.php` | `No syntax errors detected` | `0` |
| `test-migration-prepare-028.php` | **5 passed, 0 failed** (prepared placeholders, zero `esc_sql`, adversarial post-type quoting, encrypted legacy export excludes `shop_order`) | `0` |
| `smoke-migration-export-no-plaintext.php` (regression) | **3/3 PASS** | `0` |
| `test-export-overlay-020.php` (regression) | **6 passed, 0 failed** | `0` |
| `test-migration-denylist-022.php` (regression) | **8 passed, 0 failed** | `0` |

## Rollback
- Revert commit (`git revert <commit>`) to restore prior `Export_Command.php` & `Export_Overlay_Command.php`. Zero DB schema changes.

## Reviewer
- Reviewer: AI Agent (verified live in Docker WordPress container)
- Result: **PASS (`DONE`)**
