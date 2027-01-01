"""Builder-side challenge verification. This module never fetches a supplied URL."""
import hashlib
import hmac
import ipaddress
import json
import re
import secrets
import socket
import time
from urllib.parse import urlsplit


def public_site(url, resolve=socket.getaddrinfo):
    parts = urlsplit(url)
    host = parts.hostname
    if (not host or parts.scheme != "https" or parts.netloc != host
            or not re.fullmatch(r"[a-z0-9.-]+[.][a-z]{2,63}", host)
            or not re.fullmatch(r"(/[a-zA-Z0-9_-]+)*", parts.path)
            or url != "https://" + host + parts.path):
        raise PermissionError("origin")
    addresses = [ipaddress.ip_address(a[4][0]) for a in resolve(host, 443)]
    if not addresses or any(not ip.is_global or ip.is_multicast for ip in addresses):
        raise PermissionError("destination")


def challenge(db, tenant, project):
    with db:
        nonce = secrets.token_hex(32)
        now = int(time.time())
        db.execute("DELETE FROM challenge WHERE expires<=?", (now,))
        if not db.execute("""INSERT INTO challenge SELECT ?,id,tenant,? FROM project
                WHERE id=? AND tenant=? AND source IN ('theme','plugin')""",
                          (nonce, now + 120, project, tenant)).rowcount:
            raise PermissionError("project")
        return nonce


def verify(db, tenant, project, registered_url, secret, proof, resolve=socket.getaddrinfo):
    """Caller supplies registered URL and secret from trusted project provisioning only."""
    body, mac = proof["body"], proof["mac"]
    if (len(secret) < 32 or not isinstance(body, str) or len(body) > 2048
            or not isinstance(mac, str) or not re.fullmatch("[a-f0-9]{64}", mac)
            or not hmac.compare_digest(hmac.new(secret, body.encode(), hashlib.sha256).hexdigest(), mac)):
        raise PermissionError("signature")
    purpose, subject, source, site, url, mode, nonce = json.loads(body)
    if (purpose != "builder/v1/pair" or subject != project or source not in ("theme", "plugin")
            or mode not in (source, "co-install") or url != registered_url):
        raise PermissionError("scope")
    public_site(registered_url, resolve)
    with db:
        db.execute("BEGIN IMMEDIATE")
        if not db.execute("""DELETE FROM challenge WHERE nonce=? AND project=? AND tenant=? AND expires>?
                AND EXISTS(SELECT 1 FROM project WHERE id=? AND tenant=? AND source=? AND site=?)""",
                          (nonce, project, tenant, int(time.time()), project, tenant, source, site)).rowcount:
            raise PermissionError("invalid challenge")
        db.execute("INSERT OR REPLACE INTO pairing VALUES(?,?,?,?,?,?,?)",
                   (project, tenant, source, site, url, mode, int(time.time()) + 86400))
        return mode


def principal(db, tenant, project, source, site, registered_url=None):
    """Scope an already authenticated account. Independent clients bypass WP pairing only."""
    if not db.execute("SELECT 1 FROM project WHERE id=? AND tenant=? AND source=? AND site=?",
                      (project, tenant, source, site)).fetchone():
        raise PermissionError("project")
    if source != "independent" and not db.execute(
            "SELECT 1 FROM pairing WHERE project=? AND tenant=? AND source=? AND site=? AND url=? AND expires>?",
            (project, tenant, source, site, registered_url, int(time.time()))).fetchone():
        raise PermissionError("pairing")
    return tenant, project, source, site
