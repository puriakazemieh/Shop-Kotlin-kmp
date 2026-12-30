"""Fixture for the isolated screen-reader lab. Bind exclusively to loopback."""
from http.server import BaseHTTPRequestHandler, HTTPServer
import json

class Handler(BaseHTTPRequestHandler):
    def headers_for_test(self, status):
        self.send_response(status)
        self.send_header('Access-Control-Allow-Origin','http://127.0.0.1:18771')
        self.send_header('Access-Control-Allow-Credentials','true')
        self.send_header('Access-Control-Allow-Headers',self.headers.get('Access-Control-Request-Headers','content-type, authorization'))
        self.send_header('Content-Type','application/json')
        self.end_headers()

    def do_GET(self):
        ok=self.path.endswith('client-manifest')
        self.headers_for_test(200 if ok else 401)
        if ok:
            self.wfile.write(json.dumps(dict(schemaVersion=1, manifestVersion='1.0.1',
                tenantId='local-default', backendProfile='WORDPRESS',
                features={'commerce.core':False,'commerce.physical':False,'content.blog':True})).encode())

    def do_POST(self):
        self.headers_for_test(401)
        self.wfile.write(b'{}')

    def do_OPTIONS(self):
        self.headers_for_test(204)

HTTPServer(('127.0.0.1',8080), Handler).serve_forever()
