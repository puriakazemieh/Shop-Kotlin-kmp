# Offline Web and PWA worker

Provision an immutable, single-job image outside WordPress. Include Python 3, JDK 17, Gradle 8.14.3, compatible Node and npm, the offline dependency cache and the approved source revision. Pin the image by content ID in the operator registry. Never put a token, private key, customer upload or writable shared cache in the image.

1. Resolve the project with the authenticated tenant, check the current grants and lease, and materialize the two JSON inputs from tools/builder/resources.py into a clean archive under /opt/template/src. Reject untrusted sources, symlinks outside the image template and unexpected generated files. Preload Gradle and npm for offline use.
2. Place the stored snapshot digest in /opt/template/authorized.sha256. Install build-v1 at /opt/carmilla/build-v1. Keep the image private and remove its customer-specific layers after use.
3. Call tools/builder/runner.py run with the selected Worker, resolved snapshot and digest. A single target is allowed per job. The entrypoint accepts no shell command or URL from the caller. Only the ZIP is written to stdout after the Gradle and checksum checks succeed.
4. Compute the storage receipt over the returned bytes and pass it through artifact review before delivery. Treat a timeout, missing receipt, wrong digest or nonzero exit as failure. A valid archive alone does not authorize download.

For local verification on a disposable copy, run python3 tools/app-builder/web.py /path/to/snapshot.json /path/to/result.zip --digest EXPECTED_SHA256 from the copy root. Do not use the development catalog of multiple products for customer delivery.

# Android release candidates

Use the same single-job image contract with the Android SDK 36, Build Tools 36.0.0 on PATH and a matching pinned template. Provision a separate brand identity for each product, even when the SKU differs from the Gradle flavor. The adapter requires an ANDROID snapshot, direct or play channel, the full approved revision and a validated capability set. It builds the release APK and bundle and checks the APK manifest against the product catalog.

The ZIP contains **unsigned candidates only**. Never serve this ZIP as a release. The broker must verify the candidate digest and identity, check the active attempt, and select the authorized signing service by project, application ID, channel and policy version. No key or vault token is passed to Gradle. After signing, verify the APK with androidApp/tools/release_receipt.py using the product SKU and explicit --brand when different. Production verification needs the trusted clean revision. Verify AAB signatures and test installation and upgrade before delivery.
