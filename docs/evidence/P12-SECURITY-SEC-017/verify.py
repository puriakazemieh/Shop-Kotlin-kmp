"""Read-only packaging check. Never print file contents or entry names."""
import hashlib
from pathlib import Path, PurePosixPath
import stat
import sys
import zipfile


def audit(source):
    seen = set()
    with zipfile.ZipFile(source) as archive:
        for entry in archive.infolist():
            name = entry.filename
            path = PurePosixPath(name)
            normalized = path.as_posix()
            # AAPT short resource names are case sensitive inside Android packages.
            if Path(source).suffix.lower() not in {".apk", ".aab"}:
                normalized = normalized.casefold()
            if (path.is_absolute() or '..' in path.parts or '\\' in name or ':' in name
                    or normalized in seen or stat.S_ISLNK(entry.external_attr >> 16)):
                raise ValueError("invalid package path")
            seen.add(normalized)
            if (path.name.lower() in {'.env', 'local.properties', 'key.properties'}
                    or path.suffix.lower() in {'.jks', '.keystore', '.key', '.p12', '.pfx'}):
                raise ValueError("private input in release")
            with archive.open(entry) as payload:
                tail = b''
                while chunk := payload.read(65536):
                    data = tail + chunk
                    if any(b'-----BEGIN ' + label + b'PRIVATE KEY-----' in data
                           for label in (b'', b'RSA ', b'EC ', b'ENCRYPTED ', b'OPENSSH ')):
                        raise ValueError("private key header")
                    tail = data[-64:]
    if not seen:
        raise ValueError("empty archive")
    return len(seen)


if __name__ == '__main__':
    if len(sys.argv) < 2:
        raise SystemExit('provide local packages')
    for arg in sys.argv[1:]:
        print(audit(arg), hashlib.sha256(Path(arg).read_bytes()).hexdigest())
