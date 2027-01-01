"""Build unsigned release candidates for a separate trusted signing broker."""
import argparse
import hashlib
import json
from pathlib import Path
import re
import subprocess
import zipfile

from web import validate_features


def plan(root, spec):
    if (spec["target"] != "ANDROID" or spec["specVersion"] != 1 or spec["channel"] not in ("direct", "play")
            or spec["backend"] not in ("WORDPRESS", "SPRING") or not re.fullmatch("[0-9a-f]{40}", spec["revision"])):
        raise ValueError("invalid Android contract")
    brand = spec["brandId"]
    if not re.fullmatch("[a-z][a-z0-9]{0,31}", brand):
        raise ValueError("invalid flavor")
    catalog = (root / "tools/build-config/products.json").read_bytes()
    products = json.loads(catalog)
    identities = json.loads((root / "build-logic/android-identities.json").read_bytes())
    if set(products) != {brand} or set(identities) != {brand}:
        raise ValueError("unexpected flavor")
    product = products[brand]
    validate_features(root, spec["features"])
    if (product["compiledFeatureIds"] != spec["features"] or product["sku"] != spec["sku"]
            or product["branding"]["id"] != brand or product["tenant"]["id"] != spec["tenant"]
            or product["backendProfile"]["kind"] != spec["backend"] or product["platform"] != "ANDROID"
            or spec["tenant"] in ("local-default", "test")
            or not all(product["backendProfile"][k].startswith("https://") for k in ("apiRoot", "assetRoot"))):
        raise ValueError("mismatched provisioning")
    tasks = [":androidApp:" + task + brand.capitalize() + "Release" for task in ("assemble", "bundle")]
    flags = ["-PandroidTemplateRevision=" + spec["revision"], "-PbackendProfile=" + spec["backend"],
             "-PandroidDistribution=" + spec["channel"]]
    return tasks + flags, hashlib.sha256(catalog).hexdigest(), identities[brand]


def collect(root, spec, output):
    _, catalog, identity = plan(root, spec)
    brand = spec["brandId"]
    base = root / "androidApp/build/outputs"
    apk, = (base / "apk" / brand / "release").glob("*-release-unsigned.apk")
    bundle, = (base / "bundle" / (brand + "Release")).glob("*-release.aab")
    xml = subprocess.check_output(["aapt", "dump", "xmltree", apk, "AndroidManifest.xml"], text=True)
    expected = f'v1:{spec["revision"]}:{catalog}:{spec["backend"]}:{spec["channel"]}:spec'
    badging = subprocess.check_output(["aapt", "dump", "badging", apk], text=True)
    package = "package: name='{applicationId}' versionCode='{versionCode}' versionName='{versionName}'".format(**identity)
    if (expected not in xml or not badging.startswith(package) or "application-debuggable" in badging
            or "application-label:'" + identity["label"] + "'" not in badging):
        raise ValueError("release identity mismatch")
    receipt = dict(status="UNSIGNED", catalog=catalog, template=spec["revision"], target="ANDROID",
                   application=identity["applicationId"], version=identity["versionCode"],
                   channel=spec["channel"], brand=brand, sku=spec["sku"], files={})
    for path in (apk, bundle):
        with zipfile.ZipFile(path) as archive:
            if archive.testzip() or any(n.lower().endswith((".jks", ".keystore", ".p12", ".pem", ".key"))
                                        for n in archive.namelist()):
                raise ValueError("invalid release candidate")
        receipt["files"][path.name] = hashlib.sha256(path.read_bytes()).hexdigest()
    with zipfile.ZipFile(output, "x") as archive:
        for path in (apk, bundle):
            archive.write(path, path.name)
        archive.writestr("candidate.json", json.dumps(receipt, sort_keys=True))
    return receipt


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("spec", type=Path)
    parser.add_argument("output", type=Path)
    parser.add_argument("--digest", required=True)
    args = parser.parse_args()
    root = Path.cwd()
    raw = args.spec.read_bytes()
    if ((root / ".git").exists() or (root / "androidApp/build/outputs").exists()
            or hashlib.sha256(raw).hexdigest() != args.digest or args.output.suffix != ".zip"):
        parser.error("clean worker and matching job required")
    spec = json.loads(raw)
    tasks, _, _ = plan(root, spec)
    subprocess.run(["./gradlew", "--offline", "--no-daemon", *tasks], timeout=3600, check=True)
    collect(root, spec, args.output)
    with args.output.with_suffix(".zip.sha256").open("x") as receipt:
        receipt.write(f"{hashlib.sha256(args.output.read_bytes()).hexdigest()}  {args.output.name}\n")
