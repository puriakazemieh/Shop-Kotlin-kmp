# Evidence for P07-SEED-ADR-001

- **Task ID:** `P07-SEED-ADR-001`
- **Date:** `2026-12-20`
- **Branch:** `develop`
- **Baseline HEAD:** `83352088` (`docs(messaging-gate): close Phase 06 exit gate PASS (P06-MESSAGE-GATE-016)`)
- **Final Status:** `DONE`

## Changes
- Upgraded [ADR-010-SEED-IMPORT.md](../../architecture/adr/ADR-010-SEED-IMPORT.md) to match `ADR-006`, `INDEPENDENT_PRODUCTS_SPEC_FA.md`, `Carmilla\Core\Import\Carmilla_Importer` (`wordpress/packages/carmilla-core/inc/Import/Carmilla_Importer.php`), and all 6 actual seed packs under `wordpress/carmilla-bridge/seeds/`:
  - Verified pack → feature → schema → dependencies → SKU matrix across `base-fa-v1`, `shop-fa-v1`, `academy-fa-v1`, `clinic-public-fa-v1`, `psych-synthetic-fa-v1`, and `all-fa-v1`.
  - Documented lock (`carmilla_import_lock`), cursor (`carmilla_import_cursor`), state (`carmilla_import_state`), `dry_run`, recursive `includes` cycle guard, and `seed_id` idempotency.
  - Documented absent/unlicensed feature skip and non-destructive toggle-off preservation rule.
  - Documented strict synthetic-data-only policy (zero real PII/PHI/secrets).
  - Flagged real follow-up finding for `P07-SEED-CODE-002`: `carmilla_import_state` currently keys strictly by `$feature`, which collides when one feature spans multiple chunks.

## Verification
- Automated tests: N/A (ADR/contract alignment task; inspected live PHP class and all 6 JSON manifests).
- Manifest inspection: exit `0` via PowerShell `ConvertFrom-Json` on `wordpress/carmilla-bridge/seeds/*.json`.
- Scope check: strictly within `docs/**`.

## Rollback
- Revert the documentation commit (`git revert <commit>`) or restore `docs/architecture/adr/ADR-010-SEED-IMPORT.md` from `83352088`.

## Reviewer
- Reviewer: AI Agent (aligned against live codebase & manifests)
- Result: **PASS (`DONE`)**
