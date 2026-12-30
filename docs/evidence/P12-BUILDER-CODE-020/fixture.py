"""Materialize a disposable catalog with a real Kotlin capability ID."""
import io
import json
from pathlib import Path
import sys
import zipfile
from test_resources import ResourceTest

root = Path(sys.argv[1]).resolve()
if (root / ".git").exists() or not (root / "gradlew").is_file():
    raise SystemExit("Use a disposable archive")
case = ResourceTest()
case.setUp()
try:
    with case.fixture.db as db:
        db.execute("UPDATE template SET features=?", (json.dumps(["content.blog"]),))
        db.execute("UPDATE entitlement SET value='content.blog' WHERE kind='feature'")
    case.fixture.request["features"] = ["content.blog"]
    case.catalog["theme", "web1", "r1"]["compiled"] = ["content.blog"]
    with zipfile.ZipFile(io.BytesIO(case.build("theme"))) as z:
        z.extractall(root)
finally:
    case.doCleanups()
