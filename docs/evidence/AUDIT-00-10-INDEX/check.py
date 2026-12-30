"""Run from the KMP repository root with Python 3."""
import re
from collections import Counter
from pathlib import Path
from urllib.parse import unquote

docs = Path("docs")
queue = docs / "tasks.md"
master = docs / "MASTER_IMPLEMENTATION_CHECKLIST_FA.md"
guide = docs / "راهنمای جامع تست دستی فازهای ۰۰ تا ۱۰.md"
rows = re.findall(r"^\| (\w+) +\| (P(?:0\d|10)-[\w-]+) \| [^|]+ \| ([^|]*) \|", queue.read_text().split("## Taskهای فازی", 1)[1], re.M)
states = {task: state for state, task, _ in rows}
assert rows and len(states) == len(rows), "Empty queue or duplicate IDs"
print(len(states), dict(Counter(states.values())))
for phase in range(11):
    prefix = f"P{phase:02}-"
    print(prefix, dict(Counter(state for task, state in states.items() if task.startswith(prefix))))
for state, task, deps in rows:
    card = docs / "tasks" / (task + ".md")
    if not card.is_file():
        print("Missing card", task)
        continue
    text = card.read_text()
    if state == "DONE" and not any(p.is_file() for p in (docs / "evidence" / task).rglob("*")):
        print("Check alternate evidence", task)
    for dep in re.findall(r"P\d\d-[A-Z0-9-]+", deps):
        if state == "DONE" and states.get(dep) != "DONE":
            print("Check dependency", task, dep, states.get(dep))
    status = re.search(r"^- (?:Status|وضعیت): [`*]*(\w+)", text, re.M)
    if status and status[1] in {"DONE","TODO","BLOCKED","READY","AWAITING_MANUAL_QA"} and status[1] != state:
        print("Check card", task, status[1], state)
for path in (queue, master, guide):
    lines = path.read_text().splitlines()
    print(path.name, len(lines), "lines")
    for n, line in enumerate(lines, 1):
        for link in re.findall(r"\]\(([^)#]+)", line):
            if link.startswith(("tasks/", "evidence/")) and not (docs / unquote(link)).exists():
                print("Missing link", n, link)
        match = re.match(r"^\|\s*\[([ xX])\]\s*\|\s*`?(P(?:0\d|10)-[\w-]+)`?\s*\|", line)
        if match and match[2] == "P08-QA-AUTO-015":
            children = [states[match[2] + suffix] for suffix in "ABCDEF"]
            assert (match[1] != " ") == all(state == "DONE" for state in children)
            continue
        if match and (match[2] not in states or (match[1] != " ") != (states[match[2]] == "DONE")):
            print("Check row", n, match[2], match[1], states.get(match[2]))
        phase = re.match(r"^\| (P(?:0\d|10)) \| ([۰-۹]+) `DONE`", line)
        if path == guide and phase:
            count = sum(s == "DONE" and i.startswith(phase[1] + "-") for i, s in states.items())
            if int(phase[2]) != count:
                print("Guide count", phase[1], phase[2], count)
