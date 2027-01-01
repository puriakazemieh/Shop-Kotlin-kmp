"""Verify decision and audit using a real candidate and a mock signing endpoint."""
import hashlib
import json
from pathlib import Path
import sys
from unittest.mock import Mock

from android_broker import authorize_candidate
from jobs import claim
from signing import rotate
from store import connect, enqueue

d = Path(sys.argv[1])
spec = json.loads((d/"snapshot.json").read_bytes())
db = connect(":memory:")
with db:
    db.execute("INSERT INTO tenant VALUES('demo-store')")
    db.execute("INSERT INTO project VALUES('demo','demo-store','theme','site','demo-sku','WORDPRESS','carmila')")
    db.execute("INSERT INTO template VALUES('apk','ANDROID',?,'[\"content.blog\"]')", (spec["revision"],))
    db.execute("INSERT INTO pairing VALUES('demo','demo-store','theme','site','https://store.example.org','theme',4102444800)")
    db.execute("""INSERT INTO compatibility SELECT 'demo',id,revision,'demo-sku','WORDPRESS','theme','1.0.0',
                  1,1,target,features FROM template""")
    for kind, value in (("build","builder"),("target","ANDROID"),("feature","content.blog")):
        db.execute("INSERT INTO entitlement VALUES('demo','demo-store','theme','site','demo-sku',?,?,4102444800,0)",
                   (kind, value))
identity = ("demo-store", "demo", "theme", "site")
request = {k: spec[k] for k in ("specVersion","brandId","target","channel","features","templateId")}
enqueue(db,*identity,request,"broker")
job,lease,_ = claim(db,"ANDROID")
cert = (d/"public.sha256").read_text().strip()
rotate(db,"demo","direct","org.example.shop12",1,cert)
provider = Mock(return_value=True)
expected = dict(applicationId="org.example.shop12",versionCode=2,
                catalog=hashlib.sha256((d/"android/tools/build-config/products.json").read_bytes()).hexdigest())
for version in (1,2,2):
    before = provider.call_count
    try:
        authorize_candidate(db,provider,identity,job,lease,1,d/f"candidate{version}.zip",expected)
    except PermissionError:
        assert version == 1 or before == 1
    else:
        assert version == 2 and before == 0
provider.assert_called_once()
assert provider.call_args.args[:5] == ("demo","direct","org.example.shop12",1,cert)
print("previous version rejected, active attempt authorized once, replay denied")
db.close()
