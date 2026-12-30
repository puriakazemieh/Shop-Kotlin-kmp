import hashlib
import hmac
import json
import secrets
import unittest
from unittest.mock import patch

from pairing import challenge, verify, public_site, principal
from store import connect


def public(*args):
    return [(0, 0, 0, "", ("93.184.216.34", 443))]


class PairingTest(unittest.TestCase):
    def setUp(self):
        self.db = connect(":memory:")
        self.addCleanup(self.db.close)
        with self.db:
            self.db.execute("INSERT INTO tenant VALUES('a')")
            self.db.execute("INSERT INTO project VALUES('p','a','theme','s','sku','WORDPRESS','b')")
            self.db.execute("INSERT INTO project VALUES('q','a','independent','','sku','SPRING','b')")
        self.key = secrets.token_bytes(32)
        self.url = "https://shop.example.org"
        self.nonce = challenge(self.db, "a", "p")

    def pair(self, tenant="a", site="s", mode="theme", key=None):
        body = json.dumps(["builder/v1/pair", "p", "theme", site, self.url, mode, self.nonce])
        mac = hmac.new(key or self.key, body.encode(), hashlib.sha256).hexdigest()
        verify(self.db, tenant, "p", self.url, self.key, dict(body=body, mac=mac), public)

    def test_binding_and_replay(self):
        for args in [dict(tenant="b"), dict(site="other"), dict(mode="plugin"), dict(key=secrets.token_bytes(32))]:
            self.assertRaises(PermissionError, self.pair, **args)
        self.pair(mode="co-install")
        self.assertRaises(PermissionError, self.pair)
        principal(self.db, "a", "p", "theme", "s", self.url)
        self.assertRaises(PermissionError, principal, self.db, "a", "p", "theme", "s", "https://other.example.org")
        with patch("pairing.time.time", return_value=4102444800):
            self.assertRaises(PermissionError, principal, self.db, "a", "p", "theme", "s", self.url)

    def test_expiry(self):
        with patch("pairing.time.time", return_value=4102444800):
            self.assertRaises(PermissionError, self.pair)

    def test_independent_identity(self):
        principal(self.db, "a", "q", "independent", "")
        self.assertRaises(PermissionError, challenge, self.db, "a", "q")
        self.assertRaises(PermissionError, principal, self.db, "b", "q", "independent", "")
        self.assertRaises(PermissionError, principal, self.db, "a", "p", "theme", "s", self.url)

    def test_origin(self):
        for url in ("http://example.org", "https://127.0.0.1", "https://user@example.org",
                    "https://example.org:8080", "https://example.org/path?redirect=1"):
            self.assertRaises(PermissionError, public_site, url, public)
        for ip in ("::1", "10.0.0.1", "169.254.169.254", "fc00::1"):
            self.assertRaises(PermissionError, public_site, self.url,
                              lambda *_: public() + [(0, 0, 0, "", (ip, 443))])
