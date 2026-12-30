import hashlib
import sqlite3
import unittest
from unittest.mock import Mock, patch

from artifacts import stage, purge, read_verified
from jobs import claim, finish
import test_store


class ArtifactTest(unittest.TestCase):
    def setUp(self):
        f = test_store.StoreTest()
        f.setUp()
        self.addCleanup(f.doCleanups)
        self.db = f.db
        self.owner = ("t", "independent", "independent", "")
        f.submit("independent")
        self.job, self.token, _ = claim(self.db, "WEB")
        self.payload = b"payload"
        self.inventory = b'{"bomFormat":"CycloneDX","components":[{"name":"fixture"}]}'

    def upload(self, scanner=lambda _: True):
        return stage(self.db, self.job, self.token, self.payload, hashlib.sha256(self.payload).hexdigest(),
                     self.inventory, scanner, 180)

    def publish(self):
        receipt = self.upload()
        self.assertRaises(PermissionError, read_verified, self.db, self.owner, receipt["id"])
        self.assertRaises(sqlite3.IntegrityError, finish, self.db, self.job, self.token,
                          dict(receipt, sha256="a"*64))
        self.assertTrue(finish(self.db, self.job, self.token, receipt))
        return receipt["id"]

    def test_access_and_expiry(self):
        key = self.publish()
        with self.db:
            self.assertEqual(read_verified(self.db, self.owner, key), (self.payload, self.inventory))
        self.assertRaises(PermissionError, read_verified, self.db, ("t","theme","theme","site"), key)
        self.assertRaises(PermissionError, read_verified, self.db, ("other", *self.owner[1:]), key)
        expiry = self.db.execute("SELECT expires FROM artifact").fetchone()[0]
        with patch("artifacts.time.time", return_value=expiry):
            self.assertRaises(PermissionError, read_verified, self.db, self.owner, key)
            self.assertEqual(purge(self.db), 1)
            self.assertEqual(purge(self.db), 0)

    def test_tampering(self):
        key = self.publish()
        with self.db:
            self.db.execute("UPDATE stored_object SET body=?", (b"changed",))
        self.assertRaises(PermissionError, read_verified, self.db, self.owner, key)
        with self.db:
            self.db.execute("UPDATE stored_object SET body=?,sbom=?", (self.payload,b"{}"))
        self.assertRaises(PermissionError, read_verified, self.db, self.owner, key)

    def test_no_scanner_no_release(self):
        for scanner in (None, lambda _: False, Mock(side_effect=TimeoutError)):
            self.assertRaises(PermissionError, self.upload, scanner)
        self.inventory = b"{}"
        self.assertRaises(ValueError, self.upload)
        self.assertEqual(self.db.execute("SELECT count(*) FROM stored_object").fetchone()[0], 0)
