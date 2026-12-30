# Offline Web and PWA worker

Provision an immutable, single-job image outside WordPress. Include Python 3, JDK 17, Gradle 8.14.3, compatible Node and npm, the offline dependency cache and the approved source revision. Pin the image by content ID in the operator registry. Never put a token, private key, customer upload or writable shared cache in the image.

1. Resolve the project with the authenticated tenant, check the current grants and lease, and materialize the two JSON inputs from tools/builder/resources.py into a clean archive under /opt/template/src. Reject untrusted sources, symlinks outside the image template and unexpected generated files. Preload Gradle and npm for offline use.
2. Place the stored snapshot digest in /opt/template/authorized.sha256. Install build-v1 at /opt/carmilla/build-v1. Keep the image private and remove its customer-specific layers after use.
3. Call tools/builder/runner.py run with the selected Worker, resolved snapshot and digest. A single target is allowed per job. The entrypoint accepts no shell command or URL from the caller. Only the ZIP is written to stdout after the Gradle and checksum checks succeed.
4. Compute the storage receipt over the returned bytes and pass it through artifact review before delivery. Treat a timeout, missing receipt, wrong digest or nonzero exit as failure. A valid archive alone does not authorize download.

For local verification on a disposable copy, run python3 tools/app-builder/web.py /path/to/snapshot.json /path/to/result.zip --digest EXPECTED_SHA256 from the copy root. Do not use the development catalog of multiple products for customer delivery.
