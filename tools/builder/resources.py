"""Generate the two existing Gradle inputs from one authorized job, in memory only."""
import hashlib
import io
import json
import re
import time
from urllib.parse import urlsplit
import zipfile

from jobs import _authorize


def _encoded(value):
    return (json.dumps(value, sort_keys=True, ensure_ascii=False, separators=(",", ":")) + "\n").encode()


def _text(value, pattern):
    if not isinstance(value, str) or not re.fullmatch(pattern, value):
        raise ValueError("invalid resource")
    return value


def generate(db, tenant, project, job, catalog):
    """Catalog is immutable operator data keyed by project and template revision."""
    row = db.execute("""SELECT j.* FROM job j JOIN project p ON p.id=j.project
                        WHERE j.id=? AND p.id=? AND p.tenant=? AND j.state IN ('RUNNING','QUEUED')""",
                     (job, project, tenant)).fetchone()
    if not row or hashlib.sha256(row["snapshot"].encode()).hexdigest() != row["digest"]:
        raise PermissionError("job")
    if tenant in ("local-default", "test"):
        raise ValueError("release tenant")
    _authorize(db, row, int(time.time()))
    spec = json.loads(row["snapshot"])
    approved = catalog[(project, spec["templateId"], spec["revision"])]
    if any(spec[key] != approved[key] for key in ("tenant", "backend", "brandId", "sku", "target")):
        raise PermissionError("catalog")
    features = spec["features"]
    if not set(features) <= set(approved["compiled"]):
        raise PermissionError("ceiling")
    if any(f.startswith("commerce.") for f in features) and "commerce.core" not in features:
        raise ValueError("commerce prerequisite")
    for feature in features:
        _text(feature, r"[a-z][a-z0-9._-]{0,95}")
    brand = _text(spec["brandId"], r"[a-z][a-z0-9]{0,31}")
    name = _text(approved["label"], r"[\w .\-\u200c]{1,64}").strip()
    if not name or type(approved["versionCode"]) is not int or not 1 <= approved["versionCode"] <= 2100000000:
        raise ValueError("identity")
    identity = dict(label=name, primary=_text(approved["color"], "#[A-F0-9]{6}"),
                    applicationId=_text(approved["applicationId"], r"[a-zA-Z][A-Za-z0-9_]*(\.[A-Za-z][A-Za-z0-9_]*)+"),
                    versionName=_text(approved["versionName"], r"[a-zA-Z0-9._-]{1,64}"),
                    versionCode=approved["versionCode"])
    root = _text(approved["origin"], r"https://[a-z0-9.-]+\.[a-z]{2,63}(/[A-Za-z0-9_-]+)*")
    host = urlsplit(root).hostname
    wp = spec["backend"] == "WORDPRESS"
    backend = dict(kind=spec["backend"], apiRoot=root, assetRoot=root, allowedAuthHosts=[host],
                   contractVersion=1, manifestPath="/wp-json/carmilla/v1/client-manifest" if wp else "/api/v1/manifest")
    mapping = dict(contentBlog="content.blog", commerceCore="commerce.core",
                   commercePhysical="commerce.physical", commerceDigital="commerce.digital")
    product = dict(productKind="APP", sku=_text(spec["sku"], r"[A-Za-z0-9._-]{1,64}"),
                   platform="ANDROID" if spec["target"] == "ANDROID" else "WEB",
                   tenant=dict(id=_text(tenant, r"[A-Za-z0-9_-]{1,64}")),
                   branding=dict(id=brand, displayName=name, currency="IRR"),
                   backendProfile=backend, compiledFeatureIds=features,
                   localFeatures={key: value in features for key, value in mapping.items()})
    data = io.BytesIO()
    with zipfile.ZipFile(data, "w") as archive:
        for path, content in (("build-logic/android-identities.json", identity),
                              ("tools/build-config/products.json", product)):
            member = zipfile.ZipInfo(path, date_time=(1980, 1, 1, 0, 0, 0))
            member.create_system = 3
            member.external_attr = 0o100600 << 16
            archive.writestr(member, _encoded({brand: content}))
    return data.getvalue()
