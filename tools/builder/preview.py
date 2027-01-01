"""Trusted local operator preview. Never expose the DB or identity arguments to HTTP."""
import argparse
import hashlib
import json
from pathlib import Path
import sqlite3
import time

from pairing import principal
from store import resolve_spec


def preview(db, account, project, request, price=None, credits=None):
    row = db.execute("SELECT source,site FROM project WHERE tenant=? AND id=?", (account, project)).fetchone()
    if not row or row["source"] != "independent":
        raise PermissionError("independent project required")
    identity = principal(db, account, project, row["source"], row["site"])
    spec = resolve_spec(db, *identity, request, int(time.time()))
    raw = json.dumps(spec, sort_keys=True, separators=(",", ":"))
    return dict(spec=spec, digest=hashlib.sha256(raw.encode()).hexdigest(),
                cost=price, balance=credits, available=False, mode="PREVIEW_ONLY")


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("database", type=Path)
    parser.add_argument("account")
    parser.add_argument("project")
    parser.add_argument("request", type=Path)
    args = parser.parse_args()
    db = sqlite3.connect(args.database.resolve().as_uri() + "?mode=ro", uri=True)
    db.row_factory = sqlite3.Row
    try:
        print(json.dumps(preview(db, args.account, args.project, json.loads(args.request.read_text())),
                         indent=2, ensure_ascii=False))
    except (ValueError, PermissionError) as exc:
        parser.error(str(exc))
    finally:
        db.close()
