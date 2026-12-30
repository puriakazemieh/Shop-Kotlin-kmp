"""Run from the repo root. Never print key material, aliases or matched lines."""
import argparse
import io
from pathlib import Path
import re
import subprocess
from zipfile import ZipFile

STORE = re.compile(r'(?i)(?:\.(?:jks|p12|pfx|keystore|bks)|(?:^|/)key\.properties)$')
PASSWORD = re.compile(rb'''(?im)^\s*(?:android\.injected\.signing\.|[\w.]*[_.-])?(?:store|key)[_.-]?password\s*(?:=|:)\s*(?:["'][^"'\r\n]+["']|[\w.+/-]+)\s*$''')
PEM = re.compile(rb'-----BEGIN (?:[A-Z0-9]+ )*PRIVATE KEY-----')


def check(name, data, depth=0):
    if STORE.search(name) or data.startswith(bytes.fromhex('feedfeed')):
        raise ValueError('signing store')
    if PEM.search(data) or PASSWORD.search(data):
        raise ValueError('signing material')
    if name.lower().endswith(('.apk', '.aab', '.zip', '.aar', '.jar')):
        if depth > 3:
            raise ValueError('unexpected archive depth')
        with ZipFile(io.BytesIO(data)) as archive:
            if sum(i.file_size for i in archive.infolist()) > 512 * 1024**2:
                raise ValueError('oversized archive')
            for member in archive.infolist():
                if not member.is_dir():
                    check(member.filename, archive.read(member), depth+1)


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument('extra', nargs='+', type=Path, help='build logs and delivery ZIPs')
    paths = parser.parse_args().extra
    tracked = subprocess.check_output(['git', 'ls-files', '-z']).decode().split('\0')[:-1]
    if not tracked:
        raise SystemExit('No Git index')
    count = 0
    for path in [Path(n) for n in tracked] + paths:
        if path.is_symlink() or not path.is_file():
            raise SystemExit('Missing or indirect input')
        try:
            check(str(path), path.read_bytes())
        except ValueError as error:
            print(path, error)
            count += 1
    print(len(tracked), 'tracked files,', len(paths), 'extra inputs,', count, 'alerts')
    return int(bool(count))


if __name__ == '__main__':
    raise SystemExit(main())
