"""Private delivery API behind an authenticated HTTPS gateway. No ticket in URLs."""
import hashlib
import json
import re
import secrets
import time

from artifacts import read_verified
from jobs import _authorize


def issue(db, account, principal, artifact):
    if not account:
        raise PermissionError
    with db:
        db.execute("BEGIN IMMEDIATE")
        now = int(time.time())
        row = db.execute("""SELECT j.*,a.sha256,a.bytes,a.expires,s.sbom_hash FROM job j
            JOIN project p ON j.project=p.id JOIN artifact a ON j.id=a.job
            JOIN stored_object s ON a.id=s.id AND s.job=j.id AND s.sha256=a.sha256
            WHERE p.tenant=? AND p.id=? AND p.source=? AND p.site=? AND a.id=?
            AND j.state='SUCCEEDED' AND a.expires>?""", (*principal, artifact, now)).fetchone()
        if not row:
            raise PermissionError
        _authorize(db, row, now)
        token = secrets.token_urlsafe(32)
        expires = min(row["expires"], now + 120)
        db.execute("DELETE FROM download_ticket WHERE expires<=?", (now,))
        db.execute("INSERT INTO download_ticket(digest,artifact,owner,expires) VALUES(?,?,?,?)",
                   (hashlib.sha256(token.encode()).hexdigest(), artifact, account, expires))
        db.execute("INSERT INTO audit(job,event,created) VALUES(?,'ticket_issued',?)", (row["id"], now))
        return dict(ticket=token, expiresAt=expires, sha256=row["sha256"], bytes=row["bytes"],
                    sbomSha256=row["sbom_hash"], path="/v1/downloads")


def redeem(db, account, principal, token):
    if not account or not isinstance(token, str) or not re.fullmatch("[A-Za-z0-9_-]{43}", token):
        raise PermissionError
    digest = hashlib.sha256(token.encode()).hexdigest()
    with db:
        db.execute("BEGIN IMMEDIATE")
        now = int(time.time())
        row = db.execute("""SELECT artifact FROM download_ticket
            WHERE digest=? AND owner=? AND expires>? AND redeemed IS NULL""", (digest, account, now)).fetchone()
        if not row:
            raise PermissionError
        data, _ = read_verified(db, principal, row["artifact"])
        db.execute("UPDATE download_ticket SET redeemed=? WHERE digest=?", (now, digest))
        return data


def endpoint(database, authenticate):
    """authenticate must validate credentials and derive (opaque account ID, scoped principal)."""
    def handle(env, respond):
        headers = [("Cache-Control", "private, no-store"), ("X-Content-Type-Options", "nosniff"),
                   ("Referrer-Policy", "no-referrer")]
        if (env.get("wsgi.url_scheme") != "https" or env.get("REQUEST_METHOD") != "POST"
                or env.get("QUERY_STRING") or env.get("CONTENT_TYPE") != "application/json"
                or env.get("HTTP_SEC_FETCH_SITE", "same-origin") not in ("same-origin", "none")):
            respond("400 Bad Request", headers)
            return [b""]
        try:
            account, principal = authenticate(env)
            size = int(env.get("CONTENT_LENGTH") or 0)
            if not 0 < size <= 2048:
                raise ValueError
            body = json.loads(env["wsgi.input"].read(size))
            path = env["PATH_INFO"]
            match = re.fullmatch(r"/v1/artifacts/([a-f0-9]{48})/tickets", path)
            db = database()
            try:
                if match and body == {}:
                    data = json.dumps(issue(db, account, principal, match[1])).encode()
                    headers.append(("Content-Type", "application/json"))
                elif path == "/v1/downloads" and isinstance(body, dict) and body.keys() == {"ticket"}:
                    data = redeem(db, account, principal, body["ticket"])
                    headers.extend([("Content-Type", "application/octet-stream"),
                                    ("Content-Disposition", 'attachment; filename="release.bin"')])
                else:
                    raise ValueError
            finally:
                db.close()
        except (PermissionError, ValueError, TypeError, KeyError):
            respond("403 Forbidden", headers)
            return [b""]
        respond("200 OK", headers + [("Content-Length", str(len(data)))])
        return [data]
    return handle
