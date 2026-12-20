# Evidence for P07-MIGRATION-DATA-017

- **Task ID:** `P07-MIGRATION-DATA-017`
- **Date:** `2026-12-20`
- **Branch:** `develop`
- **Baseline HEAD:** `fca83b4f` (`docs(migration-adr): align ADR-011 with Migration module and Carmilla_Importer (P07-MIGRATION-ADR-016)`)
- **Final Status:** `DONE`

## Verification Results (Docker `test-env-wordpress-test-1`)
Inspected `wordpress/carmilla-bridge/includes/Migration/Export_Command.php`:
- Registers `wp carmilla export-legacy` WP-CLI command.
- Uses pure NDJSON (`wp_json_encode`) with zero PHP `serialize`/`unserialize` (prevents PHP Object Injection).
- Exports media URLs and `md5_file()` checksums.
- Encrypts both payloads via `Migration_Crypto::encrypt_payload()`, writes atomically via `.tmp` rename with `finally` cleanup, enforces `Migration_Config::get_denied_post_types()` / `is_denied_meta_key()`, and rejects pre-existing legacy plaintext exports (`posts.ndjson` / `media.ndjson`).

| Check | Result | Exit Code |
| --- | --- | --- |
| `php -l Export_Command.php` | `No syntax errors detected` | `0` |
| `smoke-migration-export-no-plaintext.php` | **3/3 PASS** (`encrypted export and decrypt`, `write failure cleans encrypted temp without plaintext`, `legacy plaintext requires operator cleanup`) | `0` |

## Rollback
- Documentation-only update (`git revert <commit>`). Zero runtime or DB schema changes.

## Reviewer
- Reviewer: AI Agent (verified live in Docker WordPress container)
- Result: **PASS (`DONE`)**
