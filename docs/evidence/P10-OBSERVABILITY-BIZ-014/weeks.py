"""Summarize exactly four consecutive Monday cohorts per sales channel, without identifiers."""
import csv
import sys
from collections import defaultdict
from datetime import date, timedelta

FIELDS = 'channel week sold activated refunded tickets revenue refunds fees support delivery'.split()


def review(rows):
    groups = defaultdict(dict)
    for row in rows:
        if set(row) != set(FIELDS):
            raise ValueError('Provide only aggregate columns')
        channel = row['channel'].strip()
        week = date.fromisoformat(row['week'])
        if not channel or week.weekday() or week in groups[channel]:
            raise ValueError('Use one row per channel and Monday')
        values = {k: int(row[k]) for k in FIELDS[2:]}
        if min(values.values()) < 0 or max(values['activated'], values['refunded']) > values['sold']:
            raise ValueError('Invalid cohort totals')
        groups[channel][week] = values
    if not groups:
        raise ValueError('No observations')
    for channel, weeks in groups.items():
        if len(weeks) != 4 or max(weeks) - min(weeks) != timedelta(days=21):
            raise ValueError('Four consecutive weeks required for each channel')
        totals = {k: sum(w[k] for w in weeks.values()) for k in FIELDS[2:]}
        for k in ('activated', 'refunded', 'tickets'):
            totals[k + '_per_sale'] = totals[k] / totals['sold'] if totals['sold'] else None
        net = totals['revenue'] - sum(totals[k] for k in ('refunds','fees','support','delivery'))
        totals.update(contribution=net, margin=net / totals['revenue'] if totals['revenue'] else None)
        yield channel, totals


if __name__ == '__main__':
    if len(sys.argv) > 1:
        with open(sys.argv[1], newline='', encoding='utf-8-sig') as source:
            report = list(review(csv.DictReader(source)))
        for channel, totals in report:
            print(channel, totals)
    else:
        samples = [dict(zip(FIELDS, ['demo', f'2026-12-{day:02d}', 10, 7, 1, 4, 100, 10, 20, 5, 15]))
                   for day in (7, 14, 21, 28)]
        result = dict(review(samples))['demo']
        assert result['margin'] == .5 and result['activated_per_sale'] == .7
        assert result['refunded_per_sale'] == .1 and result['tickets_per_sale'] == .4
        for invalid in [[], samples[:3], samples + samples, [dict(s, activated=20) for s in samples]]:
            try:
                list(review(invalid))
            except ValueError:
                continue
            raise AssertionError('Invalid input accepted')
        print('Synthetic cohort checks passed')
