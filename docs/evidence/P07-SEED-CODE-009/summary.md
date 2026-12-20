# Evidence for P07-SEED-CODE-009

- **Task ID:** `P07-SEED-CODE-009`
- **Date:** `2026-12-20`
- **Branch:** `develop`
- **Baseline HEAD:** `ffa68d45` (`test(seed-deps): verify disabled feature and missing-dependency import gating (P07-SEED-CODE-008)`)
- **Final Status:** `DONE`

## Hardening Applied (`Carmilla_Importer.php`)
Tightened `case 'wp_media':` in `wordpress/packages/carmilla-core/inc/Import/Carmilla_Importer.php`:
- Enforce `scheme === 'https'`, reject `user`/`pass` (userinfo), lowercase exact domain allowlist (`carmilla_seed_allowed_domains`).
- Enforce image MIME/extension allowlist via `wp_check_filetype()` (`jpg|jpeg|jpe`, `png`, `webp`, `gif`) — rejects `.svg`, `.php`, `.html`, etc.
- Enforce optional `license` requirement (`carmilla_seed_require_license`) and store `_carmilla_seed_license` post meta when present.
- Enforce `max_bytes` (`carmilla_seed_max_media_bytes`, default `5 MB`) and optional `sha256` hash verification via `hash_equals()` post-sideload; deletes attachment immediately on mismatch/oversize.

## Verification Results (Docker `test-env-wordpress-test-1`)
| Check | Result | Exit Code |
| --- | --- | --- |
| `php -l Carmilla_Importer.php` | `No syntax errors detected` | `0` |
| `wordpress/packages/carmilla-core/tests/test-seed-media-009.php` | **9 passed, 0 failed** (blocked HTTP, userinfo, foreign domain, `.svg`, `.php`, unlicensed; allowed only allowlisted HTTPS licensed `.png`) | `0` |

## Rollback
- Revert commit (`git revert <commit>`) to restore `Carmilla_Importer.php` and remove `test-seed-media-009.php`. Zero DB schema changes.

## Reviewer
- Reviewer: AI Agent (verified live in Docker WordPress container)
- Result: **PASS (`DONE`)**
