"""Audit unsigned, local Android release artifacts. Run at repo root with aapt on PATH."""
import hashlib
from pathlib import Path
import re
import subprocess

files = sorted(Path("androidApp/build/outputs/apk").glob("*/release/*-release-unsigned.apk"))
assert {p.parents[1].name for p in files} == {"academy","atris","carmila","chronos","psych","wp"}
assert len(files) == 6
for apk in files:
    raw = subprocess.check_output(["aapt", "dump", "permissions", apk], text=True)
    package = re.search(r"^package: (\S+)", raw)[1]
    permissions = set(re.findall(r"uses-permission[^:]*: name='([^']+)'", raw))
    assert permissions == {"android.permission.INTERNET", "android.permission.ACCESS_NETWORK_STATE",
                           package + ".DYNAMIC_RECEIVER_NOT_EXPORTED_PERMISSION"}, package
    xml = subprocess.check_output(["aapt", "dump", "xmltree", apk, "AndroidManifest.xml"], text=True)
    for flag in ["allowBackup","usesCleartextTraffic"]:
        assert re.search("android." + flag + r".*?=\(type 0x12\)0x0$", xml, re.M), flag
    print(package, hashlib.sha256(apk.read_bytes()).hexdigest())
