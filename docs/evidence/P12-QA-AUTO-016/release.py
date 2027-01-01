"""Verify the archived device evidence, actual signed bytes and browser deployment separately."""
import argparse
import hashlib
import json
import re
import ssl
from pathlib import Path
import subprocess
import zipfile

evidence = Path(__file__).resolve().parent.parent


def verify_android(root):
    cert = (root/"public.sha256").read_text().strip()
    records = (evidence/"P12-BUILDER-CODE-021/results.txt").read_text().splitlines()
    assert records.count("foreground OK") == records.count("Status: ok") == 2
    for version in (1, 2):
        receipt = json.loads((root/f"receipt{version}").read_bytes())
        apk = root/f"signed{version}.apk"
        aab = root/f"signed{version}.aab"
        assert receipt["versionCode"] == version and receipt["applicationId"] == "org.example.shop12"
        assert receipt["sku"] == "demo-sku" and receipt["tenant"] == "demo-store"
        assert receipt["signingReference"] == "cert-sha256:" + cert
        assert hashlib.sha256(apk.read_bytes()).hexdigest() == receipt["artifactSha256"]
        for path, member in ((apk,"AndroidManifest.xml"), (aab,"base/manifest/AndroidManifest.xml")):
            with zipfile.ZipFile(path) as archive:
                assert member in archive.namelist() and archive.testzip() is None
            fingerprint = hashlib.sha256(path.read_bytes()).hexdigest()
            assert fingerprint in records
            print(path.name, fingerprint)
        result = subprocess.check_output(["apksigner","verify","--print-certs",apk],text=True)
        assert "certificate SHA-256 digest: " + cert in result
        subprocess.run(["jarsigner","-verify",aab],check=True,stdout=subprocess.DEVNULL)
        exported = subprocess.check_output(["keytool","-printcert","-jarfile",aab,"-rfc"])
        pem, = re.findall("-----BEGIN CERTIFICATE-----.*?-----END CERTIFICATE-----", exported.decode(), re.S)
        assert hashlib.sha256(ssl.PEM_cert_to_DER_cert(pem)).hexdigest() == cert


def verify_web(root):
    for name in ("WEB","PWA"):
        path = root/(name+".zip")
        with zipfile.ZipFile(path) as archive:
            assert archive.testzip() is None
            assert {"index.html","composeApp.js","app-config-wp.json"} <= set(archive.namelist())
            assert all(not x.endswith((".map",".mock.json")) for x in archive.namelist())
            assert ("sw-wp.js" in archive.namelist()) == (name == "PWA")
            for member in archive.namelist():
                relative = Path(member)
                assert ".." not in relative.parts and not relative.is_absolute()
                assert archive.read(member) == (root/name/relative).read_bytes()
        print(name, hashlib.sha256(path.read_bytes()).hexdigest())
    subprocess.run(["node",evidence/"P12-BUILDER-CODE-020/browser.cjs",root],check=True,timeout=240)


if __name__ == "__main__":
    if not __debug__:
        raise SystemExit("assertions required")
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("root",type=Path)
    parser.add_argument("target",choices=("android","web"))
    args = parser.parse_args()
    (verify_android if args.target=="android" else verify_web)(args.root)
