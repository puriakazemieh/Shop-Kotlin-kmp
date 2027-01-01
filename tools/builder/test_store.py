import json
import sqlite3
import unittest
from store import connect, enqueue


class StoreTest(unittest.TestCase):
    def setUp(self):
        self.db = db = connect(":memory:")
        self.addCleanup(db.close)
        self.request = dict(specVersion=1, target="WEB", templateId="web1",
                            features=["course"], channel="web", brandId="blue")
        with db:
            db.execute("INSERT INTO tenant VALUES('t')")
            db.execute("""INSERT INTO template VALUES('web1','WEB','r1','["course","shop"]')""")
            for source in ("theme", "plugin", "independent"):
                site = "" if source == "independent" else "site"
                backend = "WORDPRESS" if site else "SPRING"
                db.execute("INSERT INTO project VALUES(?,'t',?,?,?,?,'blue')",
                           (source, source, site, source + "-sku", backend))
                if site:
                    db.execute("INSERT INTO pairing VALUES(?,'t',?,'site','https://store.example.org',?,4102444800)",
                               (source, source, source))
                db.execute("INSERT INTO compatibility VALUES(?,'web1','r1',?,?,?,?,1,1,'WEB',?)",
                           (source, source + "-sku", backend, source, "1.0.0" if site else None,
                            json.dumps(["course","shop","content.blog"])))
                for kind, value in (("build", "builder"), ("target", "WEB"), ("feature", "course")):
                    db.execute("INSERT INTO entitlement VALUES(?,'t',?,?,?,?,?,4102444800,0)",
                               (source, source, site, source + "-sku", kind, value))

    def submit(self, source="theme", **changes):
        return enqueue(self.db, "t", source, source, "" if source == "independent" else "site",
                       dict(self.request, **changes), "first")

    def test_provenance(self):
        for source in ("theme", "plugin", "independent"):
            job, digest = self.submit(source)
            spec = json.loads(self.db.execute("SELECT snapshot FROM job WHERE id=?", (job,)).fetchone()[0])
            self.assertEqual(spec["sku"], source + "-sku")
            self.assertEqual(spec["backend"], "SPRING" if source == "independent" else "WORDPRESS")
            self.assertEqual(len(digest), 64)
        self.assertEqual(self.db.execute("SELECT count(*) FROM job").fetchone()[0], 3)

    def test_replay_and_conflict(self):
        self.assertEqual(self.submit(), self.submit())
        self.assertRaisesRegex(ValueError, "conflict", self.submit, features=[])
        self.assertEqual([r[0] for r in self.db.execute("SELECT event FROM audit ORDER BY seq")],
                         ["queued", "replay"])
        with self.assertRaises(sqlite3.IntegrityError), self.db:
            self.db.execute("UPDATE job SET snapshot='{}'")

    def test_binding(self):
        for tenant, source, site in [("x", "theme", "site"), ("t", "plugin", "site"), ("t", "theme", "x")]:
            self.assertRaises(PermissionError, enqueue, self.db, tenant, "theme", source, site, self.request, "k")
        with self.assertRaises(sqlite3.IntegrityError), self.db:
            self.db.execute("UPDATE entitlement SET sku='plugin-sku' WHERE project='theme'")

    def test_no_grant_inheritance_when_both_installed(self):
        for kind in ("build", "target", "feature"):
            with self.db:
                self.db.execute("UPDATE entitlement SET revoked=(kind=?) WHERE project='theme'", (kind,))
            self.assertRaisesRegex(PermissionError, "entitlement", self.submit)
            self.submit("plugin")

    def test_recheck_expiry_before_replay(self):
        self.submit()
        with self.db:
            self.db.execute("UPDATE entitlement SET expires=0")
        self.assertRaises(PermissionError, self.submit)

    def test_request_is_not_authority(self):
        for changes in (dict(features=["shop"]), dict(target="IOS"), dict(brandId="red"), dict(channel="play")):
            self.assertRaises(PermissionError, self.submit, **changes)
        for changes in (dict(sku="other"), dict(build=True), dict(specVersion=True), dict(features=["a","a"])):
            self.assertRaises(ValueError, self.submit, **changes)
