# Evidence for P07-SEED-DATA-012

- **Task ID:** `P07-SEED-DATA-012`
- **Date:** `2026-12-20`
- **Branch:** `develop`
- **Baseline HEAD:** `b5bbb9eb` (`fix(seed-shop): strip UTF-8 BOM from shop-fa-v1.json and verify woo gating (P07-SEED-DATA-011)`)
- **Final Status:** `DONE`

## Verification Results (Docker `test-env-wordpress-test-1`)
Added `wordpress/packages/carmilla-core/tests/test-seed-academy-pack-012.php` and verified `wordpress/carmilla-bridge/seeds/academy-fa-v1.json`:
- Valid UTF-8 JSON (no BOM) with `pack_id = academy-fa-v1`.
- Courses: `2` free + `2` paid.
- `academy_sections`: `10`, `academy_lessons`: `10`, `academy_quizzes`: `5`, `academy_certificates`: `2`, `academy_entitlements`: `2`.
- All 6 chunks declare `dependencies: ["academy.core"]`.
- `Carmilla_Importer::process_import(true)` dry-run:
  - `academy.core` inactive → `create=0, update=0, skip=6, conflict=0`.
  - `academy.core` active → `create=6, update=0, skip=0, conflict=0`.

| Check | Result | Exit Code |
| --- | --- | --- |
| `wordpress/packages/carmilla-core/tests/test-seed-academy-pack-012.php` | **10 passed, 0 failed** | `0` |

## Note
- Earlier `docs/evidence/P07-SEED-DATA-012/summary.md` had mojibake UTF-8 encoding; replaced cleanly with UTF-8 Markdown.

## Rollback
- Revert commit (`git revert <commit>`) to remove `test-seed-academy-pack-012.php` and doc updates. Zero runtime or DB schema changes.

## Reviewer
- Reviewer: AI Agent (verified live in Docker WordPress container)
- Result: **PASS (`DONE`)**
