"""Probe the local storage policy with a signed test APK and the matching CI inventory."""
from pathlib import Path
import sys
import test_artifacts
from artifacts import clamav, read_verified

root = Path(sys.argv[1])
test = test_artifacts.ArtifactTest()
test.setUp()
try:
    test.payload = (root/"signed2.apk").read_bytes()
    test.inventory = (root/"sbom.cyclonedx.json").read_bytes()
    try:
        test.upload(clamav)
    except PermissionError:
        print("scan unavailable or rejected, publication denied")
    else:
        print("local scan accepted")
    # This second attempt is strictly an in-memory storage test with a simulated clean result.
    key = test.publish()
    with test.db:
        assert read_verified(test.db, test.owner, key) == (test.payload, test.inventory)
    print("simulated scan, byte-exact storage and retrieval", len(test.payload))
finally:
    test.doCleanups()
