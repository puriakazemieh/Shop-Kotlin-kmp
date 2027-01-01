"""Check the two independent commerce candidates, never a general release approval."""
import hashlib
import json
from pathlib import Path, PurePosixPath
import re
import sys
import zipfile


def verify(folder, host, product, header):
    archive = folder / (product + '.zip')
    inventory = json.loads(Path(str(archive) + '.inventory.json').read_text())
    sha = hashlib.sha256(archive.read_bytes()).hexdigest()
    if (inventory['zipSha256'], inventory['product'], inventory['zipFile']) != (sha, product, archive.name):
        raise ValueError('Inventory mismatch')
    if sorted(inventory['skus']) != sorted(['sku_' + host + '_base', 'sku_commerce']):
        raise ValueError('Unexpected SKU')
    with zipfile.ZipFile(archive) as z:
        names = z.namelist()
        if len(set(names)) != len(names) or z.testzip():
            raise ValueError('Duplicate or corrupt member')
        for name in names:
            if (not name.startswith(product + '/') or '..' in PurePosixPath(name).parts or
                    '\\' in name or re.search(r'/(\.env[^/]*|\.git|node_modules|tests|wp-config.php)(/|$)|\.(key|pem|sql|zip)$', name, re.I)):
                raise ValueError('Unexpected member: ' + name)
        def read(member):
            return z.read(product + '/' + member).decode('utf-8')
        ceiling = json.loads(read('packages/carmilla-core/packaging-ceiling.json'))
        expected = sorted([host + '.base', 'content.core', 'commerce.core', 'commerce.catalog',
                           'commerce.cart', 'commerce.checkout', 'commerce.orders'])
        if (ceiling['host'] != host or sorted(ceiling['features']) != expected or
                sorted(inventory['features']) != expected or ceiling['builders'] != inventory['builders']
                or any(ceiling['builders'].values())):
            raise ValueError('Unexpected package capabilities')
        intro = read(header).split('*/', 1)[0]
        if re.search(r'Version:\s*([^\s]+)', intro)[1] != inventory['version']:
            raise ValueError('Unexpected version')
        readme = read('readme.txt')
        if host == 'plugin' and ('guide-fa.txt' not in readme or 'WooCommerce' not in readme):
            raise ValueError('Missing guide reference or prerequisite')
        for text in (intro, read('guide-fa.txt') if host == 'plugin' else readme):
            if 'ووکامرس' not in text or re.search(r'clinic|academy|آکادمی|مشاوره|کلینیک', text, re.I):
                raise ValueError('Inaccurate storefront metadata: ' + product)
        print(product, inventory['version'], len(names), sha)


if __name__ == '__main__':
    verify(Path(sys.argv[1]), 'theme', 'carmilla-theme', 'style.css')
    verify(Path(sys.argv[1]), 'plugin', 'carmilla-bridge', 'carmilla-bridge.php')
