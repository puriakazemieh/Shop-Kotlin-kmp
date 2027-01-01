"""Cross-check the archived device run. This does not reinstall the APKs."""
from pathlib import Path
import re

root = Path(__file__).resolve().parent.parent / 'P11-ANDROID-OPS-017'
lines = iter((root / 'results.txt').read_text().splitlines())
artifacts = iter((root / 'artifacts.txt').read_text().splitlines())
digests = set()
for version in (3, 4):
    run = f'u{version + 14}'
    for brand, suffix in [('academy', '.academy'), ('carmila', '')]:
        assert next(lines) == 'Success'
        assert next(artifacts) == (f"package: name='com.kazemieh.shop{suffix}' "
                                   f"versionCode='{version}' versionName='1.0.{version}-{brand}'")
        digest, apk = next(artifacts).split()
        assert apk == f'{run}-{brand}.apk' and re.fullmatch('[a-f0-9]{64}', digest)
        digests.add(digest)
    for case in ('theme', 'plugin', 'both', 'spring', 'wrong', 'recovery'):
        if case in ('theme', 'plugin', 'both'):
            host = 'co-install' if case == 'both' else case
            assert next(lines) == f'Verified {host} 1.0.0'
            if version == 4:
                assert next(lines) == 'Course route denied with 403'
        assert next(lines) == case and next(lines) == 'Status: ok'
        assert re.fullmatch(fr"safe {case == 'wrong'} nodes [1-9]\d*", next(lines))
        assert (root / f'{run}-{case}.png').read_bytes().startswith(b'\x89PNG\r\n\x1a\n')
assert len(digests) == 4 and not list(artifacts)
assert list(lines) == ['device-store-a theme', 'device-store-a plugin', 'device-store-a co-install',
                       'device-school-b spring-fixture', 'different-account spring-fixture',
                       'device-school-b spring-fixture'] * 2
print('4 installs, 12 launches, 2 tenant mismatches rejected, 2 recoveries')
