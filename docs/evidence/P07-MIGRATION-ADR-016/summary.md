# Evidence for P07-MIGRATION-ADR-016

- **Task ID:** `P07-MIGRATION-ADR-016`
- **Date:** `2026-12-20`
- **Branch:** `develop`
- **Baseline HEAD:** `8b1d2a82` (`fix(seed-all): strip UTF-8 BOM from all-fa-v1.json and verify composition (P07-SEED-DATA-015)`)
- **Final Status:** `DONE`

## Changes
- Aligned [ADR-011-MIGRATION-VS-SEED.md](../../architecture/adr/ADR-011-MIGRATION-VS-SEED.md) with the real codebase:
  - Fixed corrupted filename escapes (`ase-fa-v1` → `base-fa-v1`, `ll-fa-v1.json` → `all-fa-v1.json`).
  - Referenced the actual isolated migration module (`wordpress/carmilla-bridge/includes/Migration/`: `Migrator.php`, `Migration_Config.php`, `Migration_Crypto.php`, `Import_Command.php`) vs. shared seed engine (`wordpress/packages/carmilla-core/inc/Import/Carmilla_Importer.php`).
  - Added clear workflow comparison matrix covering **scope**, **consent**, **retention**, **security**, and **rollback**.

## Verification
- Automated tests: N/A (ADR/contract alignment task; verified live file paths exist in repo).
- Scope check: strictly within `docs/**`.

## Rollback
- Revert commit (`git revert <commit>`) or restore `docs/architecture/adr/ADR-011-MIGRATION-VS-SEED.md` from `8b1d2a82`.

## Reviewer
- Reviewer: AI Agent (aligned against live codebase)
- Result: **PASS (`DONE`)**
