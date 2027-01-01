"""Compare synthetic REST captures after normalizing only test fixture identity and timestamp."""
import json
import sys
from pathlib import Path

def normalized(path):
    rows = Path(path).read_text().splitlines()
    assert len(rows) == 4 and rows[-1].startswith('19 draft, validation and scoring HTTP checks OK')
    receipt, detail, result = map(json.loads, rows[:3])
    assert detail['id'] == result['testId']
    assert detail['title'] == result['testTitle'] and detail['title'].startswith('Synthetic ')
    detail.update(id=1, title='Synthetic', slug='synthetic')
    result.update(testId=1, testTitle='Synthetic', completedAt='2026-12-31T00:00:00+00:00')
    return [receipt, detail, result]

assert len(sys.argv) == 4
theme, plugin, both = map(normalized, sys.argv[1:])
assert theme == plugin == both
fixture = Path('core/network/src/jvmTest/resources/psych-014.jsonl')
assert list(map(json.loads, fixture.read_text().splitlines())) == theme
print('Three hosts match the JVM contract fixture')
