"""Two loopback-only AVD endpoints. Only the WP manifest is relayed, no credentials."""
import datetime
import json
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from pathlib import Path
import ssl
import subprocess
import sys
import threading

container, folder = sys.argv[1:]
base = Path(folder)
context = ssl.SSLContext(ssl.PROTOCOL_TLS_SERVER)
context.load_cert_chain(base / "loopback.pem", base / "loopback.key")


class Manifest(BaseHTTPRequestHandler):
    def log_message(self, *args):
        pass

    def do_GET(self):
        path = self.path.partition("?")[0]
        if self.server.server_port == 47950 and path == "/wp-json/carmilla/v1/client-manifest":
            payload = json.loads(subprocess.check_output([
                "docker", "exec", container, "curl", "-sf",
                "http://127.0.0.1/?rest_route=/carmilla/v1/client-manifest"
            ], timeout=12))
            assert payload["tenantId"] == "device-store-a"
        elif self.server.server_port == 47951 and path == "/api/v1/manifest":
            now = datetime.datetime.now(datetime.timezone.utc).replace(microsecond=0)
            payload = dict(schemaVersion=1, manifestVersion="2026.12.1", tenantId="device-school-b",
                           backendProfile="SPRING", minimumAppVersion="1.0.0", issuedAt=now.isoformat(),
                           expiresAt=(now+datetime.timedelta(hours=1)).isoformat(),
                           features={"content.blog":True, "academy.core":False, "commerce.core":True})
        else:
            self.send_error(404)
            return
        if (base / "wrong-tenant").exists():
            payload["tenantId"] = "different-account"
        print(payload["tenantId"],payload.get("hostMode","spring-fixture"),flush=True)
        data = json.dumps(payload).encode()
        self.send_response(200)
        self.send_header("Content-Type", "application/json")
        self.send_header("Content-Length", str(len(data)))
        self.end_headers()
        self.wfile.write(data)


servers = []
for port in (47950,47951):
    server = ThreadingHTTPServer(("127.0.0.1",port),Manifest)
    server.socket = context.wrap_socket(server.socket,server_side=True)
    servers.append(server)
threading.Thread(target=servers[0].serve_forever,daemon=True).start()
servers[1].serve_forever()
