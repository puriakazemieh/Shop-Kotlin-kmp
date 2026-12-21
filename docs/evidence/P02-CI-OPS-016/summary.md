# Evidence Summary: P02-CI-OPS-016

- **Task**: P02-CI-OPS-016 — release artifact workflow از debug build جدا شود
- **Date**: 2026-12-21
- **Status**: DONE
- **Allowed Scope**: `.github/**`, `gradle/**`, `build-logic/**`, `tools/**`, `docs/**`
- **Verified Commit (disposable ref `ci-verify/p02-ci-ops-016`)**: `ae512a38`
- **Real GitHub Actions Run**: `https://github.com/puriakazemieh/Shop-Kotlin-kmp/actions/runs/50786211491` (`Release Artifacts #5`, **Success**, `25m 48s`)

---

## 1. Measurable Objective & Expected Outcome
- **Objective**: Decouple release artifact workflow from debug builds, enforce mandatory product artifact presence, generate versioned metadata + SHA-256 checksums + CycloneDX 1.5 / SPDX 2.3 SBOMs, and apply 90-day retention.
- **Expected Outcome**:
  - Release workflow fails if any selected product output is missing or if `dist/` has no product artifacts.
  - Real `workflow_dispatch` execution on a disposable ref produces versioned product artifacts, verified checksums, SBOMs, and 90-day retention without creating a production GitHub Release.

---

## 2. Real Cross-OS CI Fixes Discovered During Live Runs
Running the workflow for real on GitHub Actions (`ubuntu-latest`) surfaced and resolved 3 real cross-platform issues (all strictly inside Allowed scope):
1. **`97495120`** (after Run #1 `50775281190` failed on missing `aapt2-8.11.2-12782657-linux.jar`): Added official Google Maven/Maven Central SHA-256 checksums for `aapt2-8.11.2-12782657-linux.jar` and `skiko-awt-runtime-linux-x64` (`0.9.22.2` & `0.9.37.3`) to `gradle/verification-metadata.xml`.
2. **`5b7c06df`** (after Run #2 `50777589349` failed on `:core:common:lintVitalAnalyzeAndroidMain`): Added official SHA-256 checksums for all 11 Android Lint jars to `gradle/verification-metadata.xml`.
3. **`dccf6753`** (after Run #3 `50780335728` succeeded Android APK but failed Desktop on `desktop-jvm-windows-x64` vs `desktop-jvm-linux-x64`): Added `ignoredDependencies` for host-OS-specific `desktop-jvm-*` and `skiko-awt-runtime-*` variants in `carmilla.kmp.library.gradle.kts` and `carmilla.compose.application.gradle.kts`, and removed the single Windows-only line from `gradle/dependency-locks/composeApp.lockfile`. (Artifact SHA-256 verification remains enforced in `gradle/verification-metadata.xml`.)
4. **`ae512a38`** (after Run #4 `50783777936` succeeded Android + Desktop but failed Web on `node-24.9.0-linux-x64.tar.gz`): Added official `nodejs.org/dist/v24.9.0/SHASUMS256.txt` checksum to `gradle/verification-metadata.xml`.

Plus earlier commit **`6a9f8215`** hardened `.github/workflows/release-artifact.yml` with `(cd dist && sha256sum -c SHA256SUMS.txt)` and `safe_ref` artifact name sanitization.

---

## 3. Live GitHub Actions Run #5 Verification (`50786211491`)
- **Event**: `workflow_dispatch` on disposable branch `ci-verify/p02-ci-ops-016` (no `v*` tag pushed)
- **Inputs**: `flavor=carmila`, `build_android=true`, `build_desktop=true`, `build_web=true`, `build_wordpress=true`, `retention_days=90`
- **Job `Build & Package Release Artifacts`**: **Success** (`25m 40s`)
  - `Build Android Release APK(s)`: **Succeeded** (`4m 40s`)
  - `Build Desktop Release UberJar`: **Succeeded** (`1m 49s`)
  - `Build Web Release Distribution`: **Succeeded** (`18m 32s`)
  - `Package WordPress Release Zips`: **Succeeded** (`0s`)
  - `Validate Release Product Artifact Inventory`: **Succeeded** (`Found 5 product release artifact(s)`)
  - `Generate SBOM (CycloneDX & SPDX), Checksums & Release Metadata`: **Succeeded** (`1s`)
  - `Upload Release Artifacts`: **Succeeded** (`3s`)
  - `Create GitHub Release`: **Skipped** (`0s`)

### Uploaded Artifact
- **Name**: `release-artifacts-ci-verify-p02-ci-ops-016` (Artifact ID `17431979484`, 9 files from `dist/*`)
- **Size**: `120 MB` (`125445246` bytes finalized ZIP)
- **Digest**: `sha256:f02dff2dc4e2942c3ba82a822e23ac3464bbdcf36c65b214af7997f87987eb9a`
- **Retention**: `90 days` confirmed in both `Upload Release Artifacts` (`retention-days: 90`) and `release-metadata.json` (`"retentionPolicyDays": 90`).

### Verified Product Artifacts & `sha256sum -c SHA256SUMS.txt`
```text
androidApp-carmila-release-unsigned.apk: OK
carmilla-bridge-v1.0.0-release.zip: OK
carmilla-theme-v0.8.0-release.zip: OK
carmilla-web-release.zip: OK
com.kazemieh.shop-linux-x64-1.0.0.jar: OK
```

- `androidApp-carmila-release-unsigned.apk`: `22004102` bytes (`d528b4fa2a328bf78a4cd85900539c022367729c9cf92eaaeab7a0f8961e4666`)
- `carmilla-bridge-v1.0.0-release.zip`: `487978` bytes (`ff548fa31dcc31961e0d65c564ef6389ab974e2c3096843121f056a7fe1abdb4`)
- `carmilla-theme-v0.8.0-release.zip`: `574381` bytes (`5919d03b73529fd6eb4fb3c58905cfdab4da7234987ff6b7f99ea20bbb6b48c0`)
- `carmilla-web-release.zip`: `13812415` bytes (`56ef126650522f6bf304ae7739849221db7f1d2b5814661befdfc18053106ca7`)
- `com.kazemieh.shop-linux-x64-1.0.0.jar`: `94560918` bytes (`d541df9f3f5bdce212c6dbb8048cfc5f51a85b761e8bdaeb37e8a5daaa11720d`)

### SBOM & Metadata
- `sbom.cyclonedx.json`: CycloneDX 1.5 JSON (52 dependencies parsed from `gradle/libs.versions.toml`)
- `sbom.spdx.json`: SPDX 2.3 JSON
- `release-metadata.json`: `"version": "ci-verify/p02-ci-ops-016"`, `"generatedAt": "2026-12-21T11:28:17.173Z"`, `"retentionPolicyDays": 90`, `"artifactType": "release"`

---

## 4. Local Automated Verification (`node tools/ci/verify_release_workflow.cjs`)
- Earlier run on 2026-12-21: **exit 0** (`6/6 PASSED` in 27s) — decoupling, mandatory artifact/inventory gate, 90-day retention, negative empty-payload rejection, SBOM/checksum generation, and KMP compilation.

---

## 5. Acceptance Criteria Verification
- [x] Release workflow is decoupled from debug builds and fails on missing product outputs.
- [x] Scope stayed strictly within Allowed files/directories (`.github/**`, `gradle/**`, `build-logic/**`, `tools/**`, `docs/**`).
- [x] Local verifier passed `6/6` including negative empty-payload rejection.
- [x] Real `workflow_dispatch` execution on disposable ref `ci-verify/p02-ci-ops-016` succeeded end-to-end (`50786211491`), verified 5 real product artifacts, 5/5 `sha256sum -c` OK, CycloneDX/SPDX SBOMs, 90-day retention, and `Create GitHub Release` skipped.
- [x] Non-blocking note: GitHub Actions annotations showed 2 deprecation warnings (`Node.js 20` and `setup-java@v4`); tracked as minor future maintenance.
