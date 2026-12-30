import contextlib
import io
import secrets
import traceback
import unittest
from unittest.mock import Mock

from jobs import claim
from signing import rotate, disable, sign
from store import enqueue
import test_store


class SigningTest(unittest.TestCase):
    def setUp(self):
        fixture = test_store.StoreTest()
        fixture.setUp()
        self.addCleanup(fixture.doCleanups)
        self.db = db = fixture.db
        with db:
            db.execute("INSERT INTO template VALUES('apk','ANDROID','r1','[]')")
            db.execute("""INSERT INTO compatibility VALUES('independent','apk','r1','independent-sku',
                          'SPRING','independent',NULL,1,1,'ANDROID','[]')""")
            db.execute("""INSERT INTO entitlement SELECT id,tenant,source,site,sku,'target','ANDROID',4102444800,0
                          FROM project WHERE id='independent'""")
        spec = dict(fixture.request, target="ANDROID", templateId="apk", channel="direct", features=[])
        enqueue(db, "t", "independent", "independent", "", spec, "test")
        job, lease, _ = claim(db, "ANDROID")
        self.args = dict(tenant="t", project="independent", job=job, lease=lease, application="org.example.app",
                         version=1, digest="a"*64)
        self.policy = (db, "independent", "direct", "org.example.app")
        rotate(*self.policy, 1, "b"*64)

    def test_binding_rotation_and_replay(self):
        signer = Mock(return_value=True)
        for change in (dict(tenant="other"), dict(project="theme"), dict(application="org.other.app"),
                       dict(version=2), dict(lease="invalid"), dict(digest="invalid")):
            self.assertRaises(PermissionError, sign, self.db, signer, **dict(self.args, **change))
        self.assertRaises(PermissionError, rotate, *self.policy, 2, "c"*64)
        rotate(*self.policy, 2, "b"*64)
        self.assertRaises(PermissionError, sign, self.db, signer, **self.args)
        signer.assert_not_called()
        self.args["version"] = 2
        sign(self.db, signer, **self.args)
        self.assertRaises(PermissionError, sign, self.db, signer, **self.args)
        signer.assert_called_once()

    def test_disable(self):
        disable(self.db, "independent", "direct")
        self.assertRaises(PermissionError, sign, self.db, Mock(), **self.args)
        self.assertEqual([r[0] for r in self.db.execute("SELECT event FROM signing_event ORDER BY id")],
                         ["rotate", "disable", "deny"])

    def test_no_plaintext_in_database_or_error(self):
        marker = secrets.token_hex(32)
        trace = io.StringIO()
        with contextlib.redirect_stderr(trace), contextlib.redirect_stdout(trace):
            try:
                sign(self.db, Mock(side_effect=RuntimeError(marker)), **self.args)
            except RuntimeError:
                traceback.print_exc()
            else:
                self.fail("unexpected success")
        self.assertIn("signer unavailable", trace.getvalue())
        for private in (marker, self.args["lease"]):
            self.assertNotIn(private, trace.getvalue() + "".join(self.db.iterdump()))
        self.assertEqual([r[0] for r in self.db.execute("SELECT event FROM signing_event ORDER BY id")],
                         ["rotate", "authorize", "failed"])
