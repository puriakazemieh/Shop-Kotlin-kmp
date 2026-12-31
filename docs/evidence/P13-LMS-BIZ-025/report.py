"""Aggregate anonymized academy pilot counts, never individual records."""
import csv
import json
import sys
from pathlib import Path


def summarize(lines):
    reader = csv.DictReader(lines)
    header = Path(__file__).with_name("pilot.csv").read_text().strip().split(",")
    if reader.fieldnames != header:
        raise ValueError("Unexpected columns")
    rows = list(reader)
    if len(rows) not in (2, 3) or len({r["site"] for r in rows}) != len(rows):
        raise ValueError("Two or three distinct sites required")
    totals = [0] * 5
    for row in rows:
        if (None in row or row["site"] not in ("A", "B", "C")
                or row["host"] not in ("theme", "bridge", "client")
                or row["will_pay"] not in ("yes", "no", "undecided")):
            raise ValueError("Use only anonymous codes and valid choices")
        values = [row[name] for name in header[2:8]]
        if not all(v and v.isascii() and v.isdigit() for v in values):
            raise ValueError("Nonnegative whole numbers required")
        enrolled, completed, tickets, paid, refunds, offer = map(int, values)
        if not offer or not enrolled or completed > enrolled or refunds > paid:
            raise ValueError("Invalid denominator, count or price")
        totals = [a + b for a, b in zip(totals, (enrolled, completed, tickets, paid, refunds))]
    enrolled, completed, tickets, paid, refunds = totals
    return dict(sites=len(rows), enrolled=enrolled, completion_pct=round(100*completed/enrolled, 2),
                tickets=tickets, paid_orders=paid, refund_pct=round(100*refunds/paid, 2) if paid else None,
                willingness={v:sum(r["will_pay"] == v for r in rows) for v in ("yes","no","undecided")})


if __name__ == "__main__":
    with open(sys.argv[1], encoding="utf-8-sig", newline="") as source:
        print(json.dumps(summarize(source)))
