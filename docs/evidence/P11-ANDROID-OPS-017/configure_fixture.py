"""Prepare a disposable git archive only. Never change the developer checkout or public builds."""
import json
from pathlib import Path
import shutil
import sys

root = Path.cwd().resolve()
assert not (root / ".git").exists() and root.name == "v2" and (root.parent / "Shop11.ini").exists()
android = root / "androidApp/src/main"
revision = int(sys.argv[1])
assert revision in {3, 4}
if revision == 3:
    (android / "res/raw").mkdir(exist_ok=True)
    shutil.copyfile(root.parent / "loopback.pem", android / "res/raw/qa.pem")
    (android / "res/xml/qa_network.xml").write_text(
        '<network-security-config><domain-config cleartextTrafficPermitted="false">'
        '<domain includeSubdomains="false">10.0.2.2</domain><trust-anchors><certificates src="@raw/qa"/>'
        '</trust-anchors></domain-config></network-security-config>\n'
    )
    manifest = android / "AndroidManifest.xml"
    original = manifest.read_text()
    assert "networkSecurityConfig" not in original
    manifest.write_text(original.replace("<application\n", '<application\n        android:networkSecurityConfig="@xml/qa_network"\n'))
products = root / "tools/build-config/products.json"
identity = root / "build-logic/android-identities.json"
specs, identities = json.loads(products.read_text()), json.loads(identity.read_text())
for index, (sku, tenant) in enumerate([("carmila", "device-store-a"), ("academy", "device-school-b")]):
    endpoint = f"https://10.0.2.2:{47950+index}"
    if revision == 3:
        specs[sku]["tenant"]["id"] = tenant
        specs[sku]["backendProfile"].update(apiRoot=endpoint, assetRoot=endpoint)
    identities[sku].update(versionCode=revision, versionName=f"1.0.{revision}-{sku}")
if revision == 4:
    assert specs["carmila"]["tenant"]["id"] == "device-store-a"
    for key in ("tenant","backendProfile"):
        specs["carmila"][key], specs["academy"][key] = specs["academy"][key], specs["carmila"][key]
products.write_text(json.dumps(specs, indent=2))
identity.write_text(json.dumps(identities, indent=2))
