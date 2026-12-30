"""Package a fresh, isolated, single-product Gradle distribution."""
import argparse
import hashlib
import html
import json
from pathlib import Path
import re
import subprocess
from urllib.parse import urlsplit
import zipfile


def encode(obj):
    return json.dumps(obj, sort_keys=True, ensure_ascii=False, separators=(",", ":")).encode()


def validate_features(root, features):
    """Read the catalog from the same pinned template used for compilation."""
    source = root / "core/config/capabilities/src/commonMain/kotlin/com/kazemieh/config/capabilities/FeatureCatalog.kt"
    declarations = source.read_text().split("val v1Definitions = listOf(", 1)[1].split("\n        )", 1)[0]
    dependencies = {}
    for line in declarations.strip().splitlines():
        match = re.fullmatch(r'FeatureDefinition\("([a-z.]+)"(?:, setOf\(([^)]*)\))?\),?', line.strip())
        if not match:
            raise ValueError("unrecognized feature catalog")
        dependencies[match[1]] = set(re.findall(r'"([a-z.]+)"', match[2] or ""))
    if (not isinstance(features, list) or any(not isinstance(f, str) or f not in dependencies for f in features)
            or len(features) != len(set(features)) or any(not dependencies[f] <= set(features) for f in features)):
        raise ValueError("unknown or incomplete capabilities")


def package(root, spec, output):
    validate_features(root, spec["features"])
    target = spec["target"]
    if target not in ("WEB", "PWA") or spec["specVersion"] != 1:
        raise ValueError("target")
    products = json.loads((root / "tools/build-config/products.json").read_bytes())
    identities = json.loads((root / "build-logic/android-identities.json").read_bytes())
    brand = spec["brandId"]
    if set(products) != {brand} or set(identities) != {brand}:
        raise ValueError("expected one product")
    product = products[brand]
    identity = identities[brand]
    backend = product["backendProfile"]
    kind = backend["kind"]
    profile = {"SPRING": "spring", "WORDPRESS": "wp"}[kind]
    if (product["tenant"]["id"] != spec["tenant"] or product["sku"] != spec["sku"]
            or product["compiledFeatureIds"] != spec["features"] or kind != spec["backend"]
            or product["platform"] != "WEB" or product["branding"]["id"] != brand):
        raise ValueError("product mismatch")
    dist = root / "composeApp/build/dist/js/productionExecutable"
    files = {}
    for path in sorted(dist.rglob("*")):
        if path.is_symlink():
            raise ValueError("unexpected symlink")
        if path.is_file() and path.suffix != ".map" and "webpack.config.d" not in path.parts:
            files[path.relative_to(dist).as_posix()] = path.read_bytes()
    if not files.get("composeApp.js") or b"dataset?.backend" not in files.get("pwa-bootstrap.js", b""):
        raise ValueError("missing runtime")
    # Reject stale output from an unrelated template before sealing a customer archive.
    if backend["apiRoot"].encode() not in files["composeApp.js"]:
        raise ValueError("compiled backend does not match the provisioned origin")
    other = "spring" if profile == "wp" else "wp"
    config = json.loads(files[f"app-config-{profile}.json"])
    endpoint = backend["apiRoot"].rstrip("/") + ("/wp-json/carmilla/v1/" if profile == "wp" else "")
    host = urlsplit(endpoint).hostname
    if (not host or not re.fullmatch(r"[a-z0-9.-]+\.[a-z]{2,63}", host)
            or urlsplit(endpoint).scheme != "https" or urlsplit(endpoint).netloc != host
            or config["sku"] != brand or config["tenantId"] != spec["tenant"]
            or config["features"] != spec["features"] or config["backend"]["kind"] != kind
            or config["backend"]["allowedAuthHosts"] != [host] or config["backend"]["apiRoot"] != endpoint
            or f"app-config-{other}.json" in files):
        raise ValueError("distribution mismatch")
    index = files["index.html"].decode()
    for before, after in [
        ("http://localhost:* http://127.0.0.1:*", "https://" + host),
        ("<title>kmp-shop</title>", "<title>" + html.escape(identity["label"]) + "</title>"),
        ('<script src="./pwa-bootstrap.js', f'<script data-target="{target}" data-backend="{kind}" src="./pwa-bootstrap.js'),
    ]:
        if index.count(before) != 1:
            raise ValueError("template drift")
        index = index.replace(before, after)
    files["index.html"] = index.encode()
    files.pop("sw.js", None)
    manifest = f"manifest-{profile}.json"
    worker = f"sw-{profile}.js"
    if target == "WEB":
        del files[manifest], files[worker]
    else:
        data = json.loads(files[manifest])
        data.update(name=identity["label"], short_name=identity["label"], theme_color=identity["primary"],
                    id="./" + identity["applicationId"], start_url="./", scope="./")
        files[manifest] = encode(data)
        fingerprint = hashlib.sha256()
        for name, content in sorted(files.items()):
            fingerprint.update(encode([name, hashlib.sha256(content).hexdigest()]))
        text, count = re.subn(r"const CACHE_NAME = CACHE_PREFIX \+ 'v[0-9]+';",
                              f"const CACHE_NAME = CACHE_PREFIX + '{fingerprint.hexdigest()}';",
                              files[worker].decode())
        if count != 1:
            raise ValueError("worker drift")
        files[worker] = text.encode()
    with zipfile.ZipFile(output, "x") as archive:
        for name, content in sorted(files.items()):
            member = zipfile.ZipInfo(name)
            member.create_system = 3
            member.external_attr = 0o100644 << 16
            archive.writestr(member, content, compress_type=zipfile.ZIP_DEFLATED)
    return hashlib.sha256(output.read_bytes()).hexdigest()


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("spec", type=Path)
    parser.add_argument("output", type=Path)
    parser.add_argument("--digest", required=True, help="Expected snapshot SHA-256 from the leased job")
    args = parser.parse_args()
    root = Path.cwd()
    if (root / ".git").exists() or (root / "composeApp/build/dist").exists() or args.output.suffix != ".zip":
        parser.error("requires a clean worker copy")
    spec = json.loads(args.spec.read_bytes())
    if hashlib.sha256(json.dumps(spec, sort_keys=True, separators=(",", ":")).encode()).hexdigest() != args.digest or spec.get("target") not in ("WEB", "PWA"):
        parser.error("worker job mismatch")
    validate_features(root, spec["features"])
    subprocess.run(["./gradlew", "--offline", "--no-daemon", "-Pkotlin.js.yarn=false",
                    ":composeApp:jsBrowserDistribution"], check=True, timeout=3600)
    checksum = package(root, spec, args.output)
    with args.output.with_suffix(".zip.sha256").open("x") as receipt:
        receipt.write(f"{checksum}  {args.output.name}\n")
