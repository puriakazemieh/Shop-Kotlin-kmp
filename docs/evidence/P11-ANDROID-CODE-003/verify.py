"""Run with build-tools 36 aapt on PATH from repository root."""
from pathlib import Path
from subprocess import check_output
import re
expected = dict(carmila="Carmila Shop", academy="Academy", wp="WordPress Theme",
                atris="Atris", chronos="Chronos", psych="Psych")
colors = set()
for brand, title in expected.items():
    apk, = Path('androidApp/build/outputs/apk', brand, 'release').glob('*.apk')
    def dump(mode):
        return check_output(['aapt', 'dump', mode, apk], text=True)
    badge = dump('badging')
    assert f"application-label:'{title}'" in badge, brand
    suffix = '' if brand=='carmila' else '.'+brand
    assert f"name='com.kazemieh.shop{suffix}' versionCode='1' versionName='1.0{suffix.replace('.', '-')}'" in badge
    resources = dump('resources')
    assert 'style/BrandTheme' in resources
    color, = set(re.findall(r'color/brand_primary:.*?d=0x(ff[0-9a-f]{6})', resources))
    assert color not in colors
    colors.add(color)
    print(brand,title,color)
