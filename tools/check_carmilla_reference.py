"""Validate the unified execution reference from the KMP repository root."""
import argparse
import re
from collections import Counter
from pathlib import Path
from urllib.parse import unquote

parser = argparse.ArgumentParser(description=__doc__)
parser.add_argument("--refresh", action="store_true", help="Refresh only the 19 phase totals")
args = parser.parse_args()
docs = Path("docs")
retired = ("MASTER_IMPLEMENTATION_CHECKLIST_FA.md", "راهنمای جامع تست دستی فازهای ۰۰ تا ۱۰.md")
for name in retired:
    assert not (docs / name).exists(), f"Duplicate reference: {name}"
source = (docs / "tasks.md").read_text(encoding="utf-8")
queue, rest = source.split('<a id="acceptance"></a>')
criteria, manual = rest.split('<a id="manual"></a>')
anchors = re.findall(r'<a id="([^"]+)"></a>', source)
assert len(anchors) == len(set(anchors))
for prefix, end in [('queue', 19), ('criteria', 19), ('manual', 11)]:
    for i in range(end):
        assert f'{prefix}-{i:02}' in anchors
for url in re.findall(r'\]\(([^)]+)\)', source):
    if not url.startswith(('#', 'https://', 'http://')):
        assert (docs / unquote(url.split('#')[0])).exists(), url
    if url.startswith(('#queue', '#criteria', '#manual', '#acceptance', '#controls')):
        assert url[1:] in anchors, url

states = {}
status_field = re.compile(r"^(?:- )?(?:\*\*)?(?:Status|وضعیت):(?:\*\*)?\s*`?([A-Z_]+)", re.M)
controls = re.findall(r"^- (\w+) — \[([A-Z0-9-]+)\]\((tasks/C[TB]-[^)]+)\)", queue, re.M)
lines = queue.splitlines() + [
    f"| {state} | {key} | [{key}]({target}) |" for state, key, target in controls
]
for line in lines:
    if not re.search(r"^\|[^|]*\|\s*(?:P\d\d|AUDIT|ZH|C[TB])-", line):
        continue
    _, status, key, *_ = [part.strip() for part in line.split("|")]
    assert status in {"READY", "DONE", "TODO", "IN_REVIEW", "AWAITING_MANUAL_QA", "BLOCKED"}, line
    assert key not in states, f"Duplicate card: {key}"
    states[key] = status
    relative = f"tasks/{key}.md"
    assert f"({relative})" in line, key
    card = (docs / relative).read_text(encoding="utf-8")
    match = status_field.search(card)
    assert match and match[1] == status, f"Card status mismatch: {key}"
    instructions = card.partition("## Completion record")[0]
    assert all(name not in instructions for name in retired), f"Retired reference: {key}"
    if status == "DONE":
        links = re.findall(r"\]\(([^)]+)\)", line)
        assert len(links) >= 2, f"Missing evidence link: {key}"
        for url in links[1:]:
            target = docs / unquote(url.split("#")[0])
            assert target.is_file() and target.stat().st_size, f"Empty evidence: {key} {url}"
assert states
cards = {card.stem for card in (docs / "tasks").glob("*.md")}
assert cards == set(states), f"Unindexed cards: {cards ^ set(states)}"
checks = re.findall(r'^\|\s*\[([ xX])\]\s*\|\s*\[?`(P\d\d-[A-Z0-9-]+)`', criteria, re.M)
assert checks
for mark, key in checks:
    keys = [key + suffix for suffix in 'ABCDEF'] if key == 'P08-QA-AUTO-015' else [key]
    assert all(item in states for item in keys), key
    assert (mark.lower() == 'x') == all(states[item] == 'DONE' for item in keys), key
phase = {key: value for key, value in states.items() if re.match(r"P\d\d-", key)}
digits = str.maketrans("0123456789", "۰۱۲۳۴۵۶۷۸۹")
updated = source
for index in range(19):
    prefix = f"P{index:02}-"
    counts = Counter(v for k, v in phase.items() if k.startswith(prefix))
    assert counts, prefix
    done, pending = counts["DONE"], sum(counts.values()) - counts["DONE"]
    pattern = rf"^(\| [^|]+ \| \[صف\]\(#queue-{index:02}\) \| [^|]+ \| [^|]+ \|)(?: [۰-۹]+ \| [۰-۹]+ \|)?$"
    suffix = f" {done} | {pending} |".translate(digits)
    updated, changed = re.subn(pattern, lambda m: m[1] + suffix, updated, flags=re.M)
    assert changed == 1, f"Missing or duplicate overview row: {prefix}"
if updated != source:
    if not args.refresh:
        raise SystemExit("Stale phase totals. Run python3 tools/check_carmilla_reference.py --refresh")
    (docs / "tasks.md").write_text(updated, encoding="utf-8")

print(len(states), "cards checked,", len(controls), "standing controls")
print(len(phase), "phase IDs including audit additions", dict(Counter(phase.values())))
print(len(checks), "acceptance marks checked", len(anchors), "anchors")
