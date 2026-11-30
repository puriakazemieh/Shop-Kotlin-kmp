# Evidence: P04-WP-README-CODE-060

- **Date:** 2026-11-30T13:30:00+03:30
- **Task:** `P04-WP-README-CODE-060` — Prepare channel-specific plugin readme
- **Scope:**
  1. Created `wordpress/carmilla-bridge/readme.txt` with standard WordPress.org plugin headers:
     - Plugin Name: `Carmilla Bridge`
     - Stable Tag: `1.0.0`
     - Tested up to: `6.4`
     - Requires at least: `6.3`
     - Requires PHP: `7.4`
     - License: `GPLv2 or later` (`https://www.gnu.org/licenses/gpl-2.0.html`)
     - Standard English Short Description (<= 150 chars, no trademarked terms): `REST API bridge connecting WordPress and WooCommerce content to Carmilla native apps and headless clients.`
     - Complete English Description, Installation, FAQ, Copyright, and Changelog sections.
  2. Updated `wordpress/carmilla-bridge/README.md`:
     - Changed main header from `# Carmilla Bridge (WordPress plugin)` to `# Carmilla Bridge` (removing restricted term `(WordPress plugin)` to match plugin header).
     - Added standard English metadata header block while preserving full Persian developer and operator installation instructions.
  3. Verified ZIP packaging via `assemble-sku-zip.cjs` ensuring both `carmilla-bridge/readme.txt` and `carmilla-bridge/README.md` are present in packaged output.

## Automated & Behavioral Verification
1. `node tools/wordpress-packaging/test-sku-packager.cjs` -> `P04-CI-CODE-043 (Node Packager): 12 passed, 0 failed.` (exit `0`).
2. `node tools/code-quality/test_plugin_check_baseline.cjs` -> `PASS all baseline scenarios` (exit `0`).
3. Packaging verification: `tar -tf dist/test-bridge.zip` contains both `carmilla-bridge/readme.txt` and `carmilla-bridge/README.md`.

## Conclusion
- All eight `README.md` Plugin Check findings (`missing_readme_header_tested`, `no_license`, `no_stable_tag`, `readme_short_description_non_official_language`, `readme_description_non_official_language`, `mismatched_plugin_name`, `readme_parser_warnings_trimmed_short_description`, `trademarked_term`) resolved under WordPress plugin standards and dual channel publication requirements.
- `P04-WP-README-CODE-060` completed and marked DONE.
