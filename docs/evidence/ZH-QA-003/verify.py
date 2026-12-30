"""Verify responses captured by setup.sh and api.sh for a disposable fixture."""
import json
import sys
import re
from pathlib import Path


def verify(prefix, host):
    def read(name):
        return Path(prefix + host + '-' + name).read_text()

    for name, commerce in [('manifest', False), ('commerce', True)]:
        data = json.loads(read(name))
        assert data['hostMode'] == host and data['backendProfile'] == 'WORDPRESS'
        assert data['features']['commerce.core'] is commerce
        assert data['features'][host + '.base']
        assert not data['features'].get('academy.core')
        assert not data['features'].get('clinic.booking')
    for name in ('base', 'home', 'product', 'cart'):
        page = read(name)
        assert re.search(r'''<html[^>]*dir=["']rtl["']''', page, re.I), name
        assert 'Fatal error' not in page
    assert 'QA-Carmilla-457' in read('product')
    assert 'QA-Carmilla-457' in read('cart')
    assert 'have been added to your cart' not in read('cart')
    assert 'end.setHours(23,59,59' not in read('home')
    assert json.loads(read('admin'))['data']['status'] in (401, 403)
    assert json.loads(read('blogs'))['content']
    item = next(p for p in json.loads(read('products'))['content'] if p['title'] == 'QA-Carmilla-457')
    assert (item['minPrice'], item['minDiscountedPrice']) == (32.75, 22.35)
    print(host, 'RTL, standalone manifest, WooCommerce, blog, product prices, guest denial OK')


for mode in ('theme', 'plugin'):
    verify(sys.argv[1], mode)
