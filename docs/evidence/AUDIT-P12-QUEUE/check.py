"""Run from the repository root with Python 3.9+."""
from collections import Counter
from graphlib import TopologicalSorter
from pathlib import Path
import re

docs = Path("docs")
rows = re.findall(r"^\|\s*(\w+)\s*\|\s*(P(?:0\d|1[0-8])-[-A-Z0-9]+)\s*\|\s*[^|]+\|\s*([^|]*)\|",
                  (docs / "tasks.md").read_text(), re.M)
states = {key: status for status, key, _ in rows}
assert rows and len(rows) == len(states), "Empty or duplicate queue"
graph = {}
errors = []
for state, key, deps in rows:
    if int(key[1:3]) < 11:
        continue
    text = (docs / "tasks" / (key + ".md")).read_text()
    for field, value in (("Status", state), ("Depends on", deps.strip())):
        match = re.search(r"^- " + field + r": (.*)$", text, re.M)
        if not match or match[1].strip() != value:
            errors.append((key, field, value))
    graph[key] = re.findall(r"P\d\d-[\w-]+", deps)
    assert all(dep in states for dep in graph[key]), key
    if state == "READY":
        assert all(states[dep] == "DONE" for dep in graph[key]), key
    if state == "TODO" and all(states[dep] == "DONE" for dep in graph[key]):
        print("Eligible", key)
for phase in range(11, 19):
    counts = Counter(states[k] for k in graph if k.startswith(f"P{phase}-"))
    assert counts, phase
    print(phase, dict(counts))
list(TopologicalSorter(graph).static_order())
print(len(graph), "cards, acyclic, discrepancies", errors)
if errors:
    raise SystemExit(1)
