"""Private storage. Nothing is downloadable until jobs.finish accepts a live lease."""
import hashlib
import json
import secrets
import subprocess
import time

from jobs import _authorize


def _sha(data):
    return hashlib.sha256(data).hexdigest()


def stage(db, job, lease, body, expected, sbom, scanner, ttl):
    """The trusted release verifier supplies expected. Scan the exact bytes stored."""
    if (type(body) is not bytes or not 0 < len(body) <= 512 * 1024**2 or _sha(body) != expected
            or type(ttl) is not int or not 1 <= ttl <= 90 * 86400):
        raise ValueError("invalid artifact")
    if type(sbom) is not bytes or not 0 < len(sbom) <= 8 * 1024**2:
        raise ValueError("missing inventory")
    bom = json.loads(sbom)
    if (bom.get("bomFormat") != "CycloneDX" or not isinstance(bom.get("components"), list)
            or not bom["components"] or any(not isinstance(x, dict) or not x.get("name") for x in bom["components"])):
        raise ValueError("invalid inventory")
    if not _active(db, job, lease):
        raise PermissionError("lease")
    try:
        clean = scanner(body) is True
    except Exception:
        clean = False
    with db:
        db.execute("BEGIN IMMEDIATE")
        active = _active(db, job, lease)
        if not active:
            raise PermissionError("lease")
        now = int(time.time())
        if clean:
            _authorize(db, active, now)
            key = secrets.token_hex(24)
            db.execute("INSERT INTO stored_object VALUES(?,?,?,?,?,?,?,?)",
                       (key, job, active["number"], body, sbom, _sha(sbom), expected, now + ttl))
        db.execute("INSERT INTO audit(job,event,created) VALUES(?,?,?)",
                   (job, "scan_clean" if clean else "scan_denied", now))
    if not clean:
        raise PermissionError("scan")
    return dict(id=key, sha256=expected, bytes=len(body), expires=now + ttl)


def _active(db, job, lease):
    return db.execute("""SELECT j.*,a.number FROM job j JOIN attempt a ON a.job=j.id
        WHERE j.id=? AND j.state='RUNNING' AND a.outcome IS NULL AND a.lease_hash=? AND a.deadline>?""",
        (job, _sha(lease.encode()), int(time.time()))).fetchone()


def read_verified(db, principal, key):
    """Called inside a transaction by an authenticated delivery endpoint."""
    tenant, project, source, site = principal
    now = int(time.time())
    row = db.execute("""SELECT j.*,s.body,s.sbom,s.sbom_hash,a.sha256,a.bytes
        FROM artifact a JOIN job j ON a.job=j.id JOIN project p ON j.project=p.id
        JOIN stored_object s ON s.id=a.id AND s.job=j.id AND s.sha256=a.sha256 AND s.expires=a.expires
        WHERE a.id=? AND p.tenant=? AND p.id=? AND p.source=? AND p.site=?
        AND j.state='SUCCEEDED' AND a.expires>?""", (key, tenant, project, source, site, now)).fetchone()
    if not row:
        raise PermissionError("unavailable")
    _authorize(db, row, now)
    if (_sha(row["body"]) != row["sha256"] or len(row["body"]) != row["bytes"]
            or _sha(row["sbom"]) != row["sbom_hash"]):
        raise PermissionError("integrity")
    db.execute("INSERT INTO audit(job,event,created) VALUES(?,'download',?)", (row["id"], now))
    return row["body"], row["sbom"]


def purge(db):
    with db:
        return db.execute("DELETE FROM stored_object WHERE expires<=?", (int(time.time()),)).rowcount

def clamav(body):
    """Trusted operator PATH. Missing executable, stale definitions and limits must fail closed."""
    return subprocess.run(
        ["clamscan", "--no-summary", "--alert-exceeds-max=yes", "--fail-if-cvd-older-than=3", "-"],
        input=body, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL, timeout=120, check=False
    ).returncode == 0
