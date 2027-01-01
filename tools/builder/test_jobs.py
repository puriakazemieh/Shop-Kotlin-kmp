from concurrent.futures import ThreadPoolExecutor
from pathlib import Path
import sqlite3
from tempfile import TemporaryDirectory
import unittest
from unittest.mock import patch

import hashlib
from artifacts import stage
from jobs import claim, control, finish, recover
from store import connect, enqueue
import test_store


class JobTest(unittest.TestCase):
    def setUp(self):
        fixture = test_store.StoreTest()
        fixture.setUp()
        self.addCleanup(fixture.doCleanups)
        self.db = fixture.db
        self.request = fixture.request
        self.job, _ = fixture.submit("independent")
        self.receipt = dict(id="file", bytes=24, sha256="a"*64, expires=4102444800)

    def action(self, op):
        control(self.db, "t", "independent", self.job, op)

    def test_timeout_and_late_worker(self):
        with patch("jobs.time.time", return_value=2000000000):
            job, old, _ = claim(self.db, "WEB", 5)
        with patch("jobs.time.time", return_value=2000000005):
            self.assertEqual(recover(self.db), 1)
            self.assertEqual(recover(self.db), 0)
            self.action("retry")
            _, token, _ = claim(self.db, "WEB")
            self.assertFalse(finish(self.db, job, old, self.receipt))
            self.receipt = stage(self.db, job, token, b"output", hashlib.sha256(b"output").hexdigest(),
                                 b'{"bomFormat":"CycloneDX","components":[{"name":"demo"}]}', lambda _: True, 600)
            self.assertTrue(finish(self.db, job, token, self.receipt))
            self.assertFalse(finish(self.db, job, token, self.receipt))
            self.assertRaises(ValueError, self.action, "retry")
        self.assertEqual([r[0] for r in self.db.execute("SELECT outcome FROM attempt ORDER BY number")],
                         ["TIMED_OUT", "SUCCEEDED"])

    def test_ownership_and_cancel(self):
        self.assertIsNone(claim(self.db, "ANDROID"))
        job, token, _ = claim(self.db, "WEB")
        self.assertRaises(PermissionError, control, self.db, "other", "independent", job, "cancel")
        self.assertRaises(PermissionError, control, self.db, "t", "theme", job, "cancel")
        self.action("cancel")
        self.assertFalse(finish(self.db, job, token, self.receipt))
        self.assertIsNone(claim(self.db, "WEB"))

    def test_revoke_before_claim_and_retry(self):
        with self.db:
            self.db.execute("UPDATE entitlement SET revoked=1")
        self.assertIsNone(claim(self.db, "WEB"))
        self.assertRaises(PermissionError, self.action, "retry")

    def test_receipt_rollback(self):
        job, token, _ = claim(self.db, "WEB")
        self.assertRaises(sqlite3.IntegrityError, finish, self.db, job, token, dict(self.receipt, bytes=0))
        self.assertTrue(finish(self.db, job, token))
        self.action("retry")
        self.action("cancel")
        self.assertIsNone(claim(self.db, "WEB"))

    def test_concurrent_requests_and_claims(self):
        with TemporaryDirectory() as tmp:
            path = Path(tmp) / "queue.sqlite"
            db = connect(path)
            self.db.backup(db)
            db.close()

            def worker(index):
                other = connect(path)
                try:
                    job, _ = enqueue(other, "t", "independent", "independent", "", self.request, "first")
                    return job, claim(other, "WEB")
                finally:
                    other.close()

            with ThreadPoolExecutor(max_workers=8) as pool:
                results = list(pool.map(worker, range(16)))
            self.assertEqual({r[0] for r in results}, {self.job})
            self.assertEqual(sum(bool(r[1]) for r in results), 1)
