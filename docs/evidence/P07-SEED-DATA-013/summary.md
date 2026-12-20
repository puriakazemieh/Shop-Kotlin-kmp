# Evidence for P07-SEED-DATA-013

- **Task ID:** `P07-SEED-DATA-013`
- **Date:** `2026-12-20`
- **Branch:** `develop`
- **Baseline HEAD:** `1ad84cc7` (`test(seed-academy): verify academy-fa-v1 pack structure and gating (P07-SEED-DATA-012)`)
- **Final Status:** `DONE`

## Verification Results (Docker `test-env-wordpress-test-1`)
Added `wordpress/packages/carmilla-core/tests/test-seed-clinic-pack-013.php` and verified `wordpress/carmilla-bridge/seeds/clinic-public-fa-v1.json`:
- Valid UTF-8 JSON (no BOM) with `pack_id = clinic-public-fa-v1`.
- `clinic_specialists`: `4`, `clinic_services`: `6`, `clinic_specialist_services`: `9`, `clinic_time_slots`: `10`.
- **Strictly 0 patient/appointment chunks and 0 real phone/email PII**.
- All 4 chunks declare `dependencies: ["clinic.booking"]`.
- `Carmilla_Importer::process_import(true)` dry-run:
  - `clinic.booking` inactive → `create=0, update=0, skip=4, conflict=0`.
  - `clinic.booking` active → `create=4, update=0, skip=0, conflict=0`.

| Check | Result | Exit Code |
| --- | --- | --- |
| `wordpress/packages/carmilla-core/tests/test-seed-clinic-pack-013.php` | **10 passed, 0 failed** | `0` |

## Rollback
- Revert commit (`git revert <commit>`) to remove `test-seed-clinic-pack-013.php` and doc updates. Zero runtime or DB schema changes.

## Reviewer
- Reviewer: AI Agent (verified live in Docker WordPress container)
- Result: **PASS (`DONE`)**
