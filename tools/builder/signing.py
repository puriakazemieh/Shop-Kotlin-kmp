"""Trusted signing broker policy. The external signer holds all private material."""
import hashlib
import json
import re
import time

from jobs import _authorize


def _digest(value):
    return isinstance(value, str) and bool(re.fullmatch("[0-9a-f]{64}", value))


def rotate(db, project, channel, application, version, certificate):
    """Provisioning role only. App identity and certificate changes need separate review."""
    if (not _digest(certificate) or type(version) is not int or version < 1
            or not re.fullmatch(r"[A-Za-z]\w*(\.[A-Za-z]\w*)+", application, re.ASCII)):
        raise ValueError("policy metadata")
    with db:
        db.execute("BEGIN IMMEDIATE")
        previous = db.execute("SELECT * FROM signing_policy WHERE project=? AND channel=?",
                              (project, channel)).fetchone()
        if previous and (previous["version"] >= version or previous["application"] != application
                         or previous["certificate"] != certificate):
            raise PermissionError("rotation")
        db.execute("INSERT OR REPLACE INTO signing_policy VALUES(?,?,?,?,?,1)",
                   (project, channel, application, version, certificate))
        db.execute("INSERT INTO signing_event(created,project,channel,version,event) VALUES(?,?,?,?,'rotate')",
                   (int(time.time()), project, channel, version))


def disable(db, project, channel):
    with db:
        db.execute("UPDATE signing_policy SET active=0 WHERE project=? AND channel=?", (project, channel))
        db.execute("""INSERT INTO signing_event(created,project,channel,version,event)
                      SELECT ?,project,channel,version,'disable' FROM signing_policy WHERE project=? AND channel=?""",
                   (int(time.time()), project, channel))


def sign(db, signer, tenant, project, job, lease, application, version, digest):
    """Only the authenticated broker may call this with a verified artifact digest."""
    with db:
        db.execute("BEGIN IMMEDIATE")
        now = int(time.time())
        row = db.execute("""SELECT j.*,a.number,a.deadline FROM job j JOIN attempt a ON j.id=a.job
            JOIN project p ON p.id=j.project WHERE j.id=? AND j.project=? AND p.tenant=? AND j.target='ANDROID'
            AND j.state='RUNNING' AND a.outcome IS NULL AND a.deadline>? AND a.lease_hash=?
            AND NOT EXISTS(SELECT 1 FROM signing_event WHERE job=j.id AND attempt=a.number AND event='authorize')""",
            (job, project, tenant, now, hashlib.sha256(lease.encode()).hexdigest())).fetchone()
        if row:
            try:
                _authorize(db, row, now)
            except PermissionError:
                row = None
        if row:
            channel = json.loads(row["snapshot"])["channel"]
            policy = db.execute("""SELECT * FROM signing_policy WHERE project=? AND channel=?
                AND application=? AND version=? AND active=1""", (project, channel, application, version)).fetchone()
        if not row or not policy or type(version) is not int or not _digest(digest):
            db.execute("INSERT INTO signing_event(created,event) VALUES(?,'deny')", (now,))
            allowed = False
        else:
            fields = (project, channel, version, job, row["number"], digest)
            sql = """INSERT INTO signing_event(created,project,channel,version,job,attempt,digest,event)
                     VALUES(?,?,?,?,?,?,?,?)"""
            db.execute(sql, (now, *fields, "authorize"))
            allowed = True
    if not allowed:
        raise PermissionError("signing denied")
    success = False
    try:
        success = signer(project, channel, application, version, policy["certificate"], digest,
                         min(now + 60, row["deadline"])) is True
    except Exception:
        # Vendor errors can contain credentials. Never chain them into public exceptions.
        pass
    with db:
        db.execute(sql, (int(time.time()), *fields, "signed" if success else "failed"))
    if not success:
        raise RuntimeError("signer unavailable")
