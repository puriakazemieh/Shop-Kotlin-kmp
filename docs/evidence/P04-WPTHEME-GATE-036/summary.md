# Gate Evidence: P04-WPTHEME-GATE-036

- **Gate:** `P04-WPTHEME-GATE-036` — Gate زیرساخت پوسته مستقل و بسته‌های انتخابی
- **Reviewed at:** `2026-12-14T12:10:00+03:30`
- **Decision:** `PASS`
- **Reviewers / Authority:**
  - **Product Owner:** Explicit approval in conversation (`"بله من موافق هستم و همه رو دان کن"`, `2026-12-14`)
  - **Technical Verifier:** Agent Gate Review at repository HEAD `9516e425`

## Verified Packaged Artifacts & Checksums
- `carmilla-theme-booking-android-pwa.zip` (`P04-QA-MANUAL-021`): `zipSha256` `0029bcec2b6c7f4b1f8e4eb66083d62528f53dce5d1dbeb713211413a1b6c90d`
- `carmilla-theme-booking-android.zip` (`P04-QA-MANUAL-022`): `zipSha256` `f3e12676ac80c26db700fcd7ef90b1cb1645948c59151d4d2cc3dd4d11724fb3`

## Linked Verified Reports (HEAD `9516e425` + Direct UATs)
- Standalone Theme UAT: `docs/evidence/P04-QA-MANUAL-021/summary.md` (`18/18` Playwright checks passed, `0` `carmilla-bridge`, zero removed modules)
- UI/Grace/RBAC/a11y Review: `docs/evidence/P04-QA-MANUAL-022/summary.md` (`7/7` Playwright checks passed, 200% zoom `640px` zero overflow, `:focus-visible`, 14-day grace & post-grace zero data loss)
- Packaging 16-Combo Matrix & Determinism: `assemble-sku-zip.cjs --verify-matrix` (`16/16` theme), `test-sku-packager.cjs` (`14/14` passed)
- Theme Hierarchy & Responsive (`016`: `42/42`), Theme Accessibility (`017`: `22/22`), Page/Elementor Layouts (`025`: `71/71`), Privacy Export/Erase (`013`: `21/21`), Woo HPOS/Blocks (`015`: `14/14`), Theme App Builder Panel (`046`: `11/11`), Master Real WP Suite (`78/78`)

## Security, Privacy & Open Risk Register
- Open P0 defects: `0`. Zero Bridge dependency confirmed. Data preserved across theme switches and expired licenses.
- **Explicit Scope Boundary (Non-blocking for P04 Gate):**
  - App Builder runs strictly in `MOCK_RUNNER` contract mode (`P12`/`P16`/`P17` required before commercial native/PWA distribution).
  - Official WordPress.org repository submission (if pursued) requires a dedicated UI-only channel package respecting WordPress.org plugin-territory rules (`INDEPENDENT_PRODUCTS_SPEC_FA.md` §12).
