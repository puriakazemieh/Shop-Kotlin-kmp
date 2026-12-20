# Evidence for P07-SEED-DATA-003

- **Task ID:** `P07-SEED-DATA-003`
- **Date:** `2026-12-20`
- **Branch:** `develop`
- **Baseline HEAD:** `737b4601` (`fix(seed-importer): prevent multi-chunk checksum collisions and guarantee lock release (P07-SEED-CODE-002)`)
- **Final Status:** `DONE`

## Schema & Multisite Decision Verified
- Verified `wordpress/packages/carmilla-core/inc/Migration/SchemaRunner.php`:
  - `CURRENT_SCHEMA_VERSION = '1.0.3'`
  - `migrate_to_1_0_1()` creates `{$wpdb->prefix}carmilla_seed_runs` (`id`, `pack_id`, `checksum`, `run_date`, `KEY pack_id`) and `{$wpdb->prefix}carmilla_seed_objects` (`id`, `pack_id`, `feature`, `wp_entity_type`, `wp_entity_id`, `seed_entity_id`, `KEY pack_feature`, `KEY seed_entity`).
  - `migrate_to_1_0_2()` upgrades `carmilla_seed_objects` with `created_at` and `KEY wp_entity_id`.
  - **Multisite Decision:** **Per-site isolation** via `$wpdb->prefix` (no `$wpdb->base_prefix`), so each WordPress multisite subsite tracks its own seed runs and imported object IDs independently without cross-site collision or cross-site rollback risk.
  - Downgrade protection fails closed (`incompatible_downgrade_rejected`).

## Automated Verification (Docker `test-env-wordpress-test-1`)
| Test | Result | Exit Code |
| --- | --- | --- |
| `wordpress/packages/carmilla-core/tests/test-seed-registry-003.php` | **9 passed, 0 failed** | `0` |

## Rollback
- Revert commit (`git revert <commit>`) to remove the verification test and doc updates. Zero destructive migration or database changes performed.

## Reviewer
- Reviewer: AI Agent (verified live against Docker MariaDB + WordPress)
- Result: **PASS (`DONE`)**
