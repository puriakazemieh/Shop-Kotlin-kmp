"""Make a one-brand disposable Android project with synthetic grants."""
import hashlib
import io
import json
from pathlib import Path
import sys
import zipfile

from store import connect, enqueue
from resources import generate

root = Path(sys.argv[1]).resolve()
version = int(sys.argv[2])
revision = sys.argv[3]
if (root / ".git").exists() or not (root / "gradlew").is_file():
    raise SystemExit("use a disposable archive")
db = connect(":memory:")
with db:
    db.execute("INSERT INTO tenant VALUES('demo-store')")
    db.execute("INSERT INTO project VALUES('demo','demo-store','theme','site','demo-sku','WORDPRESS','carmila')")
    db.execute("INSERT INTO template VALUES('apk','ANDROID',?,'[\"content.blog\"]')", (revision,))
    db.execute("INSERT INTO pairing VALUES('demo','demo-store','theme','site','https://store.example.org','theme',4102444800)")
    db.execute("""INSERT INTO compatibility SELECT 'demo',id,revision,'demo-sku','WORDPRESS','theme','1.0.0',
                  1,1,target,features FROM template""")
    for kind, value in (("build","builder"),("target","ANDROID"),("feature","content.blog")):
        db.execute("INSERT INTO entitlement VALUES('demo','demo-store','theme','site','demo-sku',?,?,4102444800,0)",
                   (kind, value))
request = dict(specVersion=1, templateId="apk", target="ANDROID", channel="direct",
               features=["content.blog"], brandId="carmila")
job, digest = enqueue(db, "demo-store", "demo", "theme", "site", request, "synthetic")
catalog = {("demo","apk",revision): dict(tenant="demo-store", backend="WORDPRESS", brandId="carmila",
            sku="demo-sku", target="ANDROID", applicationId="org.example.shop12", color="#285DA1",
            label="Shop Twelve", versionName=f"1.0.{version}", versionCode=version,
            origin="https://store.example.org", compiled=["content.blog"])}
with zipfile.ZipFile(io.BytesIO(generate(db,"demo-store","demo",job,catalog))) as z:
    z.extractall(root)
(root.parent / "snapshot.json").write_text(db.execute("SELECT snapshot FROM job").fetchone()[0])
print(digest, hashlib.sha256((root/"tools/build-config/products.json").read_bytes()).hexdigest())
