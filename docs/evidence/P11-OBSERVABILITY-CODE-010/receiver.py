"""Synthetic loopback only. Do not retain request contents or headers."""
from http.server import BaseHTTPRequestHandler, HTTPServer
import json

class Receiver(BaseHTTPRequestHandler):
    def log_message(self, *args):
        pass

    def do_POST(self):
        if not self.path.endswith("/telemetry/events"):
            self.send_error(404)
            return
        event = json.loads(self.rfile.read(int(self.headers["Content-Length"])))
        assert not self.headers.get("Authorization") and not self.headers.get("Cookie")
        assert set(event) == {"name", "tenantId", "client", "consent"}
        assert event["client"] == "android" and event["consent"] is True
        assert event["name"] in {"app_error", "app_activated"}
        print(event["name"], flush=True)
        self.send_response(204)
        self.end_headers()

HTTPServer(("127.0.0.1", 47895), Receiver).serve_forever()
