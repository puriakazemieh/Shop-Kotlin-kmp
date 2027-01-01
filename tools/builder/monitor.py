"""Read-only queue monitor. Exit 2 signals a threshold violation."""
import argparse
import json
from pathlib import Path
import sqlite3
import time


def sample(db, now, unit_rate):
    if type(unit_rate) is not int or unit_rate < 0:
        raise ValueError("nonnegative cost per worker second required")
    since = now - 900
    queued, oldest = db.execute("""SELECT count(*),min(entered) FROM (
        SELECT j.id,max(a.created) entered FROM job j JOIN audit a ON j.id=a.job
        WHERE j.state='QUEUED' AND a.event IN ('queued','QUEUED') GROUP BY j.id)""").fetchone()
    running, stale = db.execute("""SELECT count(*), count(CASE WHEN deadline<=? THEN 1 END)
        FROM attempt WHERE outcome IS NULL""", (now,)).fetchone()
    failures = db.execute("""SELECT count(*) FROM audit WHERE created>? AND created<=?
        AND event IN ('FAILED','TIMED_OUT','scan_denied')""", (since,now)).fetchone()[0]
    seconds = db.execute("""WITH transitions AS (
        SELECT event,created,lead(created,1,?) OVER(PARTITION BY job ORDER BY seq) AS stop
        FROM audit WHERE event IN ('RUNNING','FAILED','CANCELLED','SUCCEEDED','TIMED_OUT'))
        SELECT coalesce(sum(max(0,min(stop,?)-max(created,?))),0)
        FROM transitions WHERE event='RUNNING' AND stop>?""",(now,now,since,since)).fetchone()[0]
    storage = db.execute("SELECT coalesce(sum(length(body)+length(sbom)),0) FROM stored_object").fetchone()[0]
    age = max(0,now-oldest) if oldest is not None else 0
    alerts = []
    if failures:
        alerts.append("BUILD_FAILURE")
    if age > 300:
        alerts.append("QUEUE_DELAY")
    if stale:
        alerts.append("EXPIRED_LEASE")
    return dict(queued=queued, oldestSeconds=age, running=running, expired=stale, failures15m=failures,
                workerSeconds15m=seconds, computeCost15m=seconds*unit_rate, storedBytes=storage, alerts=alerts)


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("database", type=Path)
    parser.add_argument("--cost-per-second", required=True, type=int)
    args = parser.parse_args()
    db = sqlite3.connect(args.database.resolve().as_uri()+"?mode=ro", uri=True)
    db.execute("BEGIN")
    report = sample(db, int(time.time()), args.cost_per_second)
    db.close()
    print(json.dumps(report, sort_keys=True))
    raise SystemExit(2 if report["alerts"] else 0)
