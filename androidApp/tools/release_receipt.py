"""Check a signed APK against the trusted local spec. Requires Android Build Tools on PATH."""
import argparse
import hashlib
import json
from pathlib import Path
import re
import subprocess
from urllib.parse import urlsplit

ROOT = Path(__file__).resolve().parents[2]


def require(condition, error):
    if not condition:
        raise SystemExit(error)


def inspect_apk(apk, sku, expected_cert, fixture, brand=None):
    def run(*args):
        return subprocess.check_output(args, text=True, stderr=subprocess.DEVNULL)

    before = hashlib.sha256(apk.read_bytes()).hexdigest()
    certs = re.findall(r"^Signer #\d+ certificate SHA-256 digest: ([a-f0-9]{64})$",
                       run("apksigner", "verify", "--print-certs", str(apk)), re.M)
    require(certs == [expected_cert], "Unexpected signer")
    ids = json.loads((ROOT / "build-logic/android-identities.json").read_text())
    products = (ROOT / "tools/build-config/products.json").read_bytes()
    key = sku if brand is None else brand
    spec = json.loads(products).get(key)
    require(spec and key in ids and spec["sku"] == sku and spec["branding"]["id"] == key, "Unknown SKU or brand")
    identity = ids[key]
    badging = run("aapt", "dump", "badging", str(apk))
    package = re.match(r"package: name='([^']+)' versionCode='(\d+)' versionName='([^']+)'", badging)
    require(package and package.groups() == (identity["applicationId"], str(identity["versionCode"]),
                                              identity["versionName"]), "SKU or version mismatch")
    require("application-debuggable" not in badging, "Debug artifact")
    xml = run("aapt", "dump", "xmltree", str(apk), "AndroidManifest.xml")
    marker = 'android:name(0x01010003)="com.kazemieh.shop.BUILD_RECEIPT"'
    require(xml.count(marker) == 1, "Build receipt missing")
    line = xml.split(marker)[1].splitlines()[1]
    receipt = re.search(r'="v1:(local|[a-f0-9]{40}):([a-f0-9]{64}):(default|SPRING|WORDPRESS):(direct|play):spec"', line)
    require(receipt, "Malformed receipt or runtime API override")
    revision, digest, backend, channel = receipt.groups()
    require(digest == hashlib.sha256(products).hexdigest(), "Catalog mismatch")
    profile = spec["backendProfile"]
    if backend == "default":
        backend = profile["kind"]
    require(backend == profile["kind"], "Build with the exact selected SKU profile")
    tenant = spec["tenant"]["id"]
    require(re.fullmatch(r"[A-Za-z0-9._-]{1,100}", tenant), "Invalid tenant")
    if not fixture:
        require(revision == run("git", "-C", str(ROOT), "rev-parse", "HEAD").strip(), "Template mismatch")
        require(not run("git", "-C", str(ROOT), "status", "--porcelain", "--untracked-files=no"), "Dirty template")
        require(tenant not in {"local-default", "test"} and spec["productKind"] == "APP"
                and spec["platform"] == "ANDROID", "Development or non-Android profile")
        for key in ["apiRoot", "assetRoot"]:
            url = urlsplit(profile[key])
            require(url.scheme == "https" and url.hostname and not url.username and not url.password
                    and not url.query and not url.fragment, "Invalid release origin")
            if key == "apiRoot":
                require(url.hostname in profile["allowedAuthHosts"], "Untrusted API host")
    require(before == hashlib.sha256(apk.read_bytes()).hexdigest(), "Artifact changed")
    return {"sku": sku, "tenant": tenant, "backend": backend, "template": revision,
            "distribution": channel, "catalogSha256": digest, "artifactSha256": before,
            "signingReference": "cert-sha256:" + expected_cert, "fixture": fixture,
            **{key: identity[key] for key in ["applicationId", "versionCode", "versionName"]}}


if __name__ == "__main__":
    parser = argparse.ArgumentParser()
    parser.add_argument("apk", type=Path)
    parser.add_argument("sku")
    parser.add_argument("--certificate-sha256", required=True)
    parser.add_argument("--brand", help="Explicit build flavor when distinct from the product SKU")
    parser.add_argument("--fixture", action="store_true")
    args = parser.parse_args()
    print(json.dumps(inspect_apk(args.apk, args.sku, args.certificate_sha256, args.fixture, args.brand), sort_keys=True))
