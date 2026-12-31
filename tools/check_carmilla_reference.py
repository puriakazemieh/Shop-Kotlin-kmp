"""Validate the unified execution reference from the KMP repository root."""
import re
from collections import Counter
from pathlib import Path
from urllib.parse import unquote

docs = Path("docs")
source = (docs / "tasks.md").read_text(encoding="utf-8")
queue, rest = source.split('<a id="acceptance"></a>')
criteria, manual = rest.split('<a id="manual"></a>')
anchors = re.findall(r'<a id="([^"]+)"></a>', source)
assert len(anchors) == len(set(anchors))
for prefix, end in [('queue', 19), ('criteria', 19), ('manual', 11)]:
    for i in range(end):
        assert f'{prefix}-{i:02}' in anchors
for url in re.findall(r'\]\(([^)]+)\)', source):
    if url.startswith(('tasks/', 'evidence/', 'business/', 'operations/', 'architecture/')):
        assert (docs / unquote(url.split('#')[0])).exists(), url
    if url.startswith(('#queue', '#criteria', '#manual', '#acceptance', '#controls')):
        assert url[1:] in anchors, url

rows = re.findall(r'^\| (\w+) +\| (P\d\d-[A-Z0-9-]+) \|[^\n]*', queue, re.M)
states = {key: status for status, key in rows}
assert len(states) == len(rows) and rows
for key in states:
    assert (docs / 'tasks' / (key + '.md')).is_file(), key
checks = re.findall(r'^\|\s*\[([ xX])\]\s*\|\s*\[?`(P\d\d-[A-Z0-9-]+)`', criteria, re.M)
assert checks
for mark, key in checks:
    keys = [key + suffix for suffix in 'ABCDEF'] if key == 'P08-QA-AUTO-015' else [key]
    assert all(item in states for item in keys), key
    assert (mark.lower() == 'x') == all(states[item] == 'DONE' for item in keys), key
print(len(rows), "phase IDs including audit additions", dict(Counter(states.values())))
print(len(checks), "acceptance marks checked", len(anchors), "anchors")
