"""Customer progress is projected from state changes, never build stdout or stderr."""
import time

from jobs import _authorize


EVENTS = {
    "queued": ("QUEUED", None),
    "QUEUED": ("RETRY_QUEUED", None),
    "RUNNING": ("RUNNING", None),
    "TIMED_OUT": ("FAILED", "TIMEOUT"),
    "CANCELLED": ("CANCELLED", None),
    "FAILED": ("FAILED", "BUILD"),
    "SUCCEEDED": ("SUCCEEDED", None),
    "scan_clean": ("SCANNED", None),
    "scan_denied": ("BLOCKED", "ARTIFACT_SCAN"),
    "download": ("DOWNLOADED", None),
    "replay": ("REPLAY", None),
}


def progress(db, principal, job, after=0):
    """One bounded polling page. Always recheck authorization, including reconnects."""
    if type(after) is not int or not 0 <= after < 2**63:
        raise ValueError("cursor")
    row = db.execute("""SELECT j.* FROM job j JOIN project p ON j.project=p.id
                        WHERE j.id=? AND p.tenant=? AND p.id=? AND p.source=? AND p.site=?""",
                     (job, *principal)).fetchone()
    if not row:
        raise PermissionError("job")
    _authorize(db, row, int(time.time()))
    records = db.execute("SELECT seq,event,created FROM audit WHERE job=? AND seq>? ORDER BY seq LIMIT 100",
                         (job, after))
    result = []
    for record in records:
        code, category = EVENTS.get(record["event"], ("REDACTED", "UNKNOWN"))
        created = record["created"]
        result.append(dict(cursor=record["seq"], event=code, error=category,
                           timestamp=created if type(created) is int else None))
    return result


def follow(db, principal, job, after=0, seconds=30):
    """Bound the stream lifetime so the caller can renew authentication."""
    if type(seconds) is not int or not 1 <= seconds <= 60:
        raise ValueError("window")
    deadline = time.monotonic() + seconds
    while time.monotonic() < deadline:
        batch = progress(db, principal, job, after)
        for item in batch:
            after = item["cursor"]
            yield item
            if item["event"] in ("SUCCEEDED", "CANCELLED", "FAILED"):
                return
        if len(batch) < 100:
            time.sleep(0.25)
