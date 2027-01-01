"""Summarize Playwright JSON reports in chronological order, without payloads."""
import json
import sys
from pathlib import Path


def tests(suite):
    for spec in suite.get('specs', []):
        for test in spec['tests']:
            yield Path(spec['file']).name, spec['title'], test
    for child in suite.get('suites', []):
        yield from tests(child)


print('## PWA fixture regression')
print('Owner for retry failures: PWA maintainers (P09-QA-AUTO-002)')
failed = False
previous = None
for path in sys.argv[1:]:
    report = json.loads(Path(path).read_text())
    rows = list(tests(report))
    counts = {key: sum(test['status'] == key for _, _, test in rows)
              for key in ('expected', 'unexpected', 'flaky', 'skipped')}
    print(Path(path).name, counts)
    if previous:
        print('Change in unexpected outcomes:', counts['unexpected'] - previous['unexpected'])
    for file, title, test in rows:
        if test['status'] in ('flaky', 'unexpected'):
            print('-', file, test['projectName'], title, 'attempts', len(test['results']))
    failed |= bool(report.get('errors') or counts['unexpected'] or not counts['expected'])
    previous = counts
sys.exit(1 if failed or previous is None else 0)
