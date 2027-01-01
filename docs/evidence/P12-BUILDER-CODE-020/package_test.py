from pathlib import Path
import json
import sys
import zipfile

from web import package

directory = Path(sys.argv[1])
root = directory / "src"
spec = dict(specVersion=1, brandId="blue", sku="theme-sku", features=["content.blog"],
            tenant="t", backend="WORDPRESS", target="PWA")
for key, value in [("tenant", "wrong"), ("backend", "SPRING"), ("features", ["other"]), ("target", "IOS")]:
    try:
        package(root, dict(spec, **{key: value}), directory / "rejected.zip")
    except ValueError:
        continue
    raise AssertionError(key)
for name in ("WEB", "PWA", "repeat"):
    path = directory / (name + ".zip")
    checksum = package(root, dict(spec, target="WEB" if name == "WEB" else "PWA"), path)
    print(name, checksum)
    if name == "PWA":
        first = checksum
    if name == "repeat":
        assert first == checksum
    with zipfile.ZipFile(path) as z:
        assert z.testzip() is None and not any(x.endswith(".map") for x in z.namelist())
        assert ("sw-wp.js" in z.namelist()) == (name != "WEB")
        assert json.loads(z.read("app-config-wp.json"))["tenantId"] == "t"
        z.extractall(directory / name)
