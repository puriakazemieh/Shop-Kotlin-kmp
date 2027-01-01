from concurrent.futures import ThreadPoolExecutor
import http.client
import json
from pathlib import Path
import secrets
import ssl
import subprocess
import tempfile
import threading
import unittest
from unittest.mock import patch
from wsgiref.simple_server import make_server, WSGIRequestHandler

from delivery import endpoint, issue, redeem
from store import connect
import test_artifacts


class DeliveryTest(unittest.TestCase):
    def setUp(self):
        f = test_artifacts.ArtifactTest()
        f.setUp()
        self.addCleanup(f.doCleanups)
        self.fixture = f
        self.key = f.publish()
        self.db = f.db
        self.owner = f.owner
        self.tmp = tempfile.TemporaryDirectory()
        self.addCleanup(self.tmp.cleanup)
        self.root = Path(self.tmp.name)
        self.path = self.root / "private.db"

    def persist(self):
        db = connect(self.path)
        self.db.backup(db)
        db.close()

    def test_expiry_and_revoke(self):
        ticket = issue(self.db, "A", self.owner, self.key)
        token = ticket["ticket"]
        self.assertNotIn(token, "".join(self.db.iterdump()))
        with patch("delivery.time.time", return_value=ticket["expiresAt"]):
            self.assertRaises(PermissionError, redeem, self.db, "A", self.owner, token)
        with self.db:
            self.db.execute("UPDATE entitlement SET revoked=1")
        self.assertRaises(PermissionError, redeem, self.db, "A", self.owner, token)

    def test_only_one_consumer(self):
        token = issue(self.db, "A", self.owner, self.key)["ticket"]
        self.persist()

        def consume(_):
            db = connect(self.path)
            try:
                return redeem(db, "A", self.owner, token)
            except PermissionError:
                return None
            finally:
                db.close()

        with ThreadPoolExecutor(max_workers=4) as pool:
            outcomes = list(pool.map(consume, range(8)))
        self.assertEqual(outcomes.count(self.fixture.payload), 1)
        self.assertEqual(outcomes.count(None), 7)

    def test_https(self):
        self.persist()
        keys = {secrets.token_hex(24): name for name in ("A","B")}
        first, other = keys

        class Handler(WSGIRequestHandler):
            def get_environ(self):
                result = super().get_environ()
                result["HTTPS"] = "on"
                return result

            def log_message(self, *args):
                pass

        def auth(env):
            return keys[env["HTTP_AUTHORIZATION"]], self.owner

        cert, private = self.root/"cert", self.root/"key"
        subprocess.run(["openssl","req","-x509","-newkey","rsa:2048","-nodes","-days","1",
                        "-subj","/CN=localhost","-addext","subjectAltName=IP:127.0.0.1",
                        "-keyout",private,"-out",cert],check=True,stderr=subprocess.DEVNULL)
        app = endpoint(lambda: connect(self.path), auth)
        server = make_server("127.0.0.1", 0, app, handler_class=Handler)
        self.addCleanup(server.server_close)
        tls = ssl.SSLContext(ssl.PROTOCOL_TLS_SERVER)
        tls.load_cert_chain(cert, private)
        server.socket = tls.wrap_socket(server.socket, server_side=True)
        thread = threading.Thread(target=server.serve_forever, daemon=True)
        thread.start()
        self.addCleanup(thread.join)
        self.addCleanup(server.shutdown)

        def post(path, key, data, status):
            conn = http.client.HTTPSConnection("127.0.0.1", server.server_port,
                    context=ssl.create_default_context(cafile=str(cert)),timeout=5)
            try:
                conn.request("POST", path, json.dumps(data), {"Authorization":key,"Content-Type":"application/json"})
                response = conn.getresponse()
                self.assertEqual(response.status, status)
                self.assertIn("no-store",response.getheader("Cache-Control"))
                return response.read()
            finally:
                conn.close()

        route = "/v1/artifacts/" + self.key + "/tickets"
        post(route, "invalid", {}, 403)
        ticket = json.loads(post(route, first, {}, 200))
        data = {"ticket":ticket["ticket"]}
        post(ticket["path"]+"?ticket=forbidden",first,data,400)
        post(ticket["path"], other, data,403)
        self.assertEqual(post(ticket["path"], first, data,200), self.fixture.payload)
        post(ticket["path"], first, data,403)
        db = connect(self.path)
        self.addCleanup(db.close)
        self.assertEqual([r[0] for r in db.execute("SELECT event FROM audit ORDER BY seq DESC LIMIT 2")],
                         ["download","ticket_issued"])
