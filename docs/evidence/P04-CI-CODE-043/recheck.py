"""From repository root, build both hosts with each target mask twice."""
import hashlib
import json
from pathlib import Path
import subprocess
import tempfile
from zipfile import ZipFile

targets = ('android','ios','desktop','pwa')
with tempfile.TemporaryDirectory() as work:
    for host, product in [('theme','carmilla-theme'),('plugin','carmilla-bridge')]:
        for mask in range(16):
            selected = [k for bit,k in enumerate(targets) if mask & (1 << bit)]
            skus = ['sku_'+host+'_base'] + ['sku_builder_'+k for k in selected]
            digests = []
            for run in range(2):
                out = Path(work) / f'{host}-{run}.zip'
                inv = json.loads(subprocess.check_output([
                    'node','tools/wordpress-packaging/assemble-sku-zip.cjs','--host',host,
                    '--skus',','.join(skus),'--out',str(out)]))
                sha = hashlib.sha256(out.read_bytes()).hexdigest()
                assert inv['zipSha256'] == sha and inv['product'] == product
                assert sorted(skus) == inv['skus']
                digests.append(sha)
            assert digests[0] == digests[1]
            with ZipFile(out) as z:
                assert z.testzip() is None
                files = z.namelist()
                assert all(f.startswith(product+'/') for f in files)
                core = product+'/packages/carmilla-core/'
                ceiling = json.loads(z.read(core+'packaging-ceiling.json'))
                assert ceiling['host'] == host and ceiling['features'] == inv['features']
                assert ceiling['builders'] == {k:k in selected for k in targets}
                assert core+'inc/Builder/BuilderPairingService.php' in files
                assert (core+'inc/Builder/BuilderJobService.php' in files) == bool(mask)
                for module in ('Payment','Commerce','Academy','Clinic','Psych'):
                    assert not any(f.startswith(core+'inc/'+module+'/') for f in files)
            print(host, mask, digests[0], flush=True)
