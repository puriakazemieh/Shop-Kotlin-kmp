import io
import hashlib
from pathlib import Path
import sys
import zipfile
from test_resources import ResourceTest

root = Path(sys.argv[1]).resolve()
if (root / ".git").exists() or not (root / "gradlew").is_file():
    raise SystemExit("Use a disposable git archive")
case = ResourceTest()
case.setUp()
try:
    data = case.build("theme")
    with zipfile.ZipFile(io.BytesIO(data)) as z:
        z.extractall(root)
    print(hashlib.sha256(data).hexdigest())
finally:
    case.doCleanups()
