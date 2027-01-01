"""Internal queue. Each operation owns one short transaction, never a build."""
import hashlib
import json
import secrets
import time

from store import resolve_spec


def _state(db, job, state, now):
    db.execute("UPDATE job SET state=? WHERE id=?", (state, job))
    if state not in ("RUNNING", "QUEUED"):
        db.execute("UPDATE attempt SET outcome=? WHERE job=? AND outcome IS NULL", (state, job))
    db.execute("INSERT INTO audit(job,event,created) VALUES(?,?,?)", (job, state, now))


def _authorize(db, row, now):
    spec = json.loads(row["snapshot"])
    request = {k: spec[k] for k in ("templateId", "specVersion", "features", "brandId", "channel", "target")}
    resolved = resolve_spec(db, spec["tenant"], row["project"], spec["source"], spec["site"], request, now)
    if spec != resolved:
        raise PermissionError("changed project or template")


def _recover(db, now):
    expired = db.execute("SELECT job FROM attempt WHERE outcome IS NULL AND deadline<=?", (now,)).fetchall()
    for row in expired:
        _state(db, row["job"], "TIMED_OUT", now)
    return len(expired)


def recover(db):
    with db:
        db.execute("BEGIN IMMEDIATE")
        return _recover(db, int(time.time()))


def claim(db, target, ttl=900):
    if type(ttl) is not int or not 1 <= ttl <= 7200:
        raise ValueError("lease duration")
    with db:
        db.execute("BEGIN IMMEDIATE")
        now = int(time.time())
        _recover(db, now)
        while True:
            row = db.execute("SELECT * FROM job WHERE state='QUEUED' AND target=? ORDER BY rowid LIMIT 1",
                             (target,)).fetchone()
            if not row:
                return None
            try:
                _authorize(db, row, now)
            except PermissionError:
                _state(db, row["id"], "FAILED", now)
                continue
            job = row["id"]
            token = secrets.token_hex(32)
            db.execute("""INSERT INTO attempt(job,number,lease_hash,deadline)
                       SELECT ?,count(*)+1,?,? FROM attempt WHERE job=?""",
                       (job, hashlib.sha256(token.encode()).hexdigest(), now + ttl, job))
            _state(db, job, "RUNNING", now)
            return job, token, json.loads(row["snapshot"])


def control(db, tenant, project, job, action):
    """Tenant and project come from the authenticated principal."""
    with db:
        db.execute("BEGIN IMMEDIATE")
        now = int(time.time())
        _recover(db, now)
        row = db.execute("""SELECT j.* FROM job j JOIN project p ON p.id=j.project
                          WHERE j.id=? AND p.id=? AND p.tenant=?""", (job, project, tenant)).fetchone()
        if not row:
            raise PermissionError("job")
        if action == "cancel" and row["state"] in ("RUNNING", "QUEUED"):
            _state(db, job, "CANCELLED", now)
        elif action == "retry" and row["state"] in ("FAILED", "TIMED_OUT"):
            _authorize(db, row, now)
            _state(db, job, "QUEUED", now)
        else:
            raise ValueError("state conflict")


def finish(db, job, token, artifact=None):
    """Only the trusted storage adapter may supply a verified artifact receipt."""
    with db:
        db.execute("BEGIN IMMEDIATE")
        now = int(time.time())
        _recover(db, now)
        row = db.execute("""SELECT j.* FROM job j JOIN attempt a ON j.id=a.job
                          WHERE j.id=? AND j.state='RUNNING' AND a.outcome IS NULL AND a.lease_hash=?""",
                         (job, hashlib.sha256(token.encode()).hexdigest())).fetchone()
        if not row:
            return False
        if artifact is None:
            _state(db, job, "FAILED", now)
            return True
        _authorize(db, row, now)
        if artifact["expires"] <= now:
            raise ValueError("expired receipt")
        db.execute("INSERT INTO artifact(id,job,sha256,bytes,expires) VALUES(?,?,?,?,?)",
                   (artifact["id"], job, artifact["sha256"], artifact["bytes"], artifact["expires"]))
        _state(db, job, "SUCCEEDED", now)
        return True
