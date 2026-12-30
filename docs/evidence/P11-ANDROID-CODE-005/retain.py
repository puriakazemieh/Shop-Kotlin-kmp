"""Retain mapping privately for the exact signed APK and AAB of a single build."""
import argparse
from hashlib import sha256
import json
import os
from pathlib import Path
from tempfile import TemporaryDirectory
from zipfile import ZipFile
import subprocess


def retain(mapping, apk, bundle, store):
    if store.resolve().is_relative_to(Path.cwd().resolve()):
        raise ValueError('Store must be outside the working tree')
    if not store.is_dir() or store.is_symlink() or store.stat().st_mode & 0o077:
        raise ValueError('Provide an owner-only directory')
    symbols = mapping.read_bytes()
    if b'# compiler: R8' not in symbols or b'com.kazemieh.shop.MainActivity -> ' not in symbols:
        raise ValueError('No application symbols')
    subprocess.run(['apksigner','verify',apk], check=True, stdout=subprocess.DEVNULL)
    subprocess.run(['jarsigner','-verify',bundle], check=True, stdout=subprocess.DEVNULL)
    with ZipFile(bundle) as z, ZipFile(apk) as a:
        if not any(n.startswith('META-INF/') and n.endswith(('.RSA','.DSA','.EC')) for n in z.namelist()):
            raise ValueError('Unsigned bundle')
        if z.read('BUNDLE-METADATA/com.android.tools.build.obfuscation/proguard.map') != symbols:
            raise ValueError('Bundle mapping mismatch')
        dex = sorted(n for n in a.namelist() if n.startswith('classes') and n.endswith('.dex'))
        if not dex or sorted('base/dex/'+n for n in dex) != sorted(n for n in z.namelist() if n.startswith('base/dex/') and n.endswith('.dex')):
            raise ValueError('Different DEX sets')
        for n in dex:
            if a.read(n) != z.read('base/dex/'+n):
                raise ValueError('Different DEX content')
        for ext in ('prof','profm'):
            if not a.read('assets/dexopt/baseline.'+ext):
                raise ValueError('Missing baseline profile')
    hashes = {label:sha256(p.read_bytes()).hexdigest() for label,p in
              [('apk',apk), ('aab',bundle), ('mapping',mapping)]}
    destination = store / hashes['aab']
    with TemporaryDirectory(dir=store) as tmp:
        stage=Path(tmp)
        (stage/'mapping.txt').write_bytes(symbols)
        (stage/'checksums.json').write_text(json.dumps(hashes,indent=2)+'\n')
        stage.rename(destination)
    print(json.dumps(hashes))


if __name__=='__main__':
    os.umask(0o077)
    parser=argparse.ArgumentParser()
    for name in ['mapping','apk','bundle','store']:
        parser.add_argument(name,type=Path)
    retain(**vars(parser.parse_args()))
