# Evidence for P07-MIGRATION-PERF-REVIEW-029

- **Task ID:** `P07-MIGRATION-PERF-REVIEW-029`
- **Date:** `2026-12-20`
- **Branch:** `develop`
- **Baseline HEAD:** `0a547d75` (`fix(migration-sql): use wpdb::prepare placeholders for post-type exclusions (P07-MIGRATION-SEC-CODE-028)`)
- **Final Status:** `DONE`

## Live Benchmark Results (Docker `test-env-wordpress-test-1`, `SAVEQUERIES = true`)
Executed `wordpress/carmilla-bridge/tests/probe-migration-perf-029.php` (baseline: `posts=35`, `attachments=1`; synthetic posts had 3 meta keys each, cleaned up automatically in `finally`):

| Scenario | Queries | Elapsed (ms) | Mem Delta (KB) | Peak Mem (MB) | Encrypted Output (bytes) |
| --- | --- | --- | --- | --- | --- |
| `Export_Command` (`+20` posts) | `40` | `12.80` | `0.0` | `97.00` | `61,612` (`posts.enc`) |
| `Export_Overlay_Command` (`+20` posts) | `38` | `7.02` | `0.0` | `97.00` | `62,888` (`customer-overlay.enc`) |
| `Export_Command` (`+250` posts) | `269` | `30.66` | `0.0` | `101.00` | `230,028` (`posts.enc`) |
| `Export_Overlay_Command` (`+250` posts) | `268` | `32.00` | `0.0` | `101.00` | `238,668` (`customer-overlay.enc`) |

## Analysis & Recommendation
1. **Uncached direct reads justified:** One-shot WP-CLI migration snapshots intentionally read live DB state directly (bypassing object caches avoids exporting stale/partial records).
2. **Current resource profile is healthy for SMB sites (`≤ ~1,000` posts):** Adding `230` posts increased peak memory by only `4 MB` and runtime to `~31 ms`.
3. **Identified scaling characteristic (non-blocking follow-up note):** Both commands exhibit linear `O(N)` query growth (`queries ≈ N + 19`) from per-post `exportable_meta()` queries and buffer the full NDJSON payload in memory prior to `Migration_Crypto::encrypt_payload()`. For very large sites (`10,000+` posts), a future optimization should batch `postmeta` reads (`post_id IN (...)`) and adopt chunked AEAD streaming. WPCS direct-query warnings are explicitly **not** blindly waived — they are documented with measured evidence here.

## Rollback
- Revert commit (`git revert <commit>`) to remove `probe-migration-perf-029.php` and doc updates. Zero runtime or DB schema changes.

## Reviewer
- Reviewer: AI Agent (measured live in Docker WordPress container)
- Result: **PASS (`DONE`)**
