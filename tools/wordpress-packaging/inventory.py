"""Generate a file-level CycloneDX inventory for a local Carmilla WordPress SKU ZIP."""
import hashlib
import json
import re
import sys
from pathlib import Path
from zipfile import ZipFile


def inventory(archive):
    manifest = json.loads(Path(str(archive) + '.inventory.json').read_text())
    digest = hashlib.sha256(archive.read_bytes()).hexdigest()
    if digest != manifest['zipSha256'] or archive.name != manifest['zipFile']:
        raise ValueError('Archive differs from build inventory')
    product, header = {
        'theme': ('carmilla-theme', 'style.css'),
        'plugin': ('carmilla-bridge', 'carmilla-bridge.php'),
    }[manifest['host']]
    files = []
    with ZipFile(archive) as source:
        metadata = source.read(product + '/' + header).decode('utf-8')
        version = re.search(r'(?m)^\s*\*?\s*Version:\s*([0-9.]+)', metadata)
        if not version or version[1] != manifest['version'] or product != manifest['product']:
            raise ValueError('Header or product mismatch')
        if not re.search(r'(?m)^\s*\*?\s*License:\s*GPL-2.0-or-later\s*$', metadata):
            raise ValueError('Review product license')
        ceiling = json.loads(source.read(product + '/packages/carmilla-core/packaging-ceiling.json'))
        for key in ('host', 'features', 'builders'):
            if ceiling[key] != manifest[key]:
                raise ValueError('Packaged ceiling differs from inventory')
        names = source.namelist()
        if len(set(names)) != len(names):
            raise ValueError('Duplicate file in archive')
        for name in sorted(names):
            if not name.startswith(product + '/') or '..' in name.split('/'):
                raise ValueError('Invalid package layout')
            entry = {'type':'file', 'name':name, 'hashes':[
                {'alg':'SHA-256', 'content':hashlib.sha256(source.read(name)).hexdigest()}
            ]}
            if '/assets/fonts/vazirmatn-' in name:
                if b'SIL OPEN FONT LICENSE' not in source.read(product+'/assets/fonts/OFL.txt'):
                    raise ValueError('Missing font attribution')
                entry['licenses'] = [{'license':{'id':'OFL-1.1'}}]
            files.append(entry)
    return {
        'bomFormat':'CycloneDX', 'specVersion':'1.5', 'version':1,
        'metadata':{'component':{
            'type':'application', 'name':product, 'version':version[1],
            'hashes':[{'alg':'SHA-256', 'content':digest}],
            'licenses':[{'license':{'id':'GPL-2.0-or-later'}}],
            'properties':[{'name':'carmilla:sku', 'value':sku} for sku in manifest['skus']],
        }},
        'components':files,
    }


if __name__ == '__main__':
    if len(sys.argv) < 2:
        raise SystemExit('Pass one or more WordPress SKU ZIP paths')
    for argument in sys.argv[1:]:
        archive = Path(argument)
        result = inventory(archive)
        Path(argument+'.cdx.json').write_text(json.dumps(result, indent=2)+'\n')
        print(archive.name, len(result['components']), result['metadata']['component']['hashes'][0]['content'])
