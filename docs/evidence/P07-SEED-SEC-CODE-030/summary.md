# Evidence for P07-SEED-SEC-CODE-030

- **Task ID:** `P07-SEED-SEC-CODE-030`
- **Date:** `2026-12-20`
- **Branch:** `develop`
- **Baseline HEAD:** `59217d1e` (`test(migration-denylist): verify sensitive CPT/meta denylist and export privacy (P07-MIGRATION-SEC-022)`)
- **Final Status:** `DONE`

## Hardening Applied (`Carmilla_Importer.php`)
- Extracted `is_safe_media_url(string $url, array $allowed_domains): bool`:
  - Enforces `scheme === 'https'`, rejects `user`/`pass`, strips trailing dot on host.
  - Blocks `localhost`, `*.local`, `metadata.google.internal`, `metadata.goog`.
  - Rejects private/loopback/link-local/reserved IPv4 & IPv6 literals via `FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE` even if filter-allowlisted.
  - Enforces lowercase exact allowlist membership.
- Scoped a `http_request_args` filter tightly around `media_sideload_image()` (`try { ... } finally { remove_filter(...); }`) forcing:
  - `redirection => 0` (prevents 301/302 redirect pivot to internal/metadata endpoints).
  - `reject_unsafe_urls => true` (WordPress core DNS/IP SSRF validation).

## Verification Results (Docker `test-env-wordpress-test-1`)
| Check | Result | Exit Code |
| --- | --- | --- |
| `php -l Carmilla_Importer.php` | `No syntax errors detected` | `0` |
| `test-seed-media-ssrf-030.php` | **5 passed, 0 failed** (blocked loopback/metadata/localhost/`.local` even when allowlisted; forced `redirection=0` & `reject_unsafe_urls=true`; 302 metadata pivot not followed) | `0` |
| `test-seed-media-009.php` (regression) | **9 passed, 0 failed** | `0` |

## Rollback
- Revert commit (`git revert <commit>`) to restore `Carmilla_Importer.php` and remove `test-seed-media-ssrf-030.php`. Zero DB schema changes.

## Reviewer
- Reviewer: AI Agent (verified live in Docker WordPress container)
- Result: **PASS (`DONE`)**
