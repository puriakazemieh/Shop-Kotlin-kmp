import json
import unittest
import test_store
from events import follow, progress
from jobs import claim, control


class EventTest(unittest.TestCase):
    def setUp(self):
        fixture = test_store.StoreTest()
        fixture.setUp()
        self.addCleanup(fixture.doCleanups)
        self.db = fixture.db
        self.job, _ = fixture.submit("independent")
        self.principal = ("t", "independent", "independent", "")

    def test_live_changes_and_resume(self):
        stream = follow(self.db, self.principal, self.job)
        queued = next(stream)
        self.assertEqual(queued["event"], "QUEUED")
        claim(self.db, "WEB")
        self.assertEqual(next(stream)["event"], "RUNNING")
        control(self.db, "t", "independent", self.job, "cancel")
        self.assertEqual([e["event"] for e in stream], ["CANCELLED"])
        resumed = progress(self.db, self.principal, self.job, queued["cursor"])
        self.assertEqual([e["event"] for e in resumed], ["RUNNING", "CANCELLED"])

    def test_no_raw_source_or_secret(self):
        marker = "source.kt build failed /private/demo person@example.invalid Authorization: synthetic"
        with self.db:
            self.db.execute("INSERT INTO audit(job,event,created) VALUES(?,?,?)", (self.job, marker, marker))
            self.db.execute("INSERT INTO audit(job,event,created) VALUES(?,'scan_denied',1)", (self.job,))
        batch = progress(self.db, self.principal, self.job)
        self.assertEqual(batch[1]["event"], "REDACTED")
        self.assertEqual(batch[2]["error"], "ARTIFACT_SCAN")
        self.assertNotIn("example.invalid", json.dumps(batch))
        self.assertNotIn("source.kt", json.dumps(batch))
        self.assertNotIn("synthetic", json.dumps(batch))

    def test_binding_and_revocation(self):
        self.assertRaises(PermissionError, progress, self.db, ("t","theme","theme","site"), self.job)
        self.assertRaises(ValueError, progress, self.db, self.principal, self.job, -1)
        with self.db:
            self.db.execute("UPDATE entitlement SET revoked=1")
        self.assertRaises(PermissionError, progress, self.db, self.principal, self.job)
