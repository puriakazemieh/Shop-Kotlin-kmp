"""Control plane only. The external signer resolves the non-exportable key."""
import hashlib
import json
import zipfile

from signing import sign


def authorize_candidate(db, provider, principal, job, lease, version, archive, expected):
    """Expected identity and catalog digest must come from trusted provisioning."""
    tenant, project, source, site = principal
    row = db.execute("SELECT snapshot FROM job WHERE id=? AND project=? AND target='ANDROID'",
                     (job, project)).fetchone()
    if not row:
        raise PermissionError("unknown job")
    spec = json.loads(row["snapshot"])
    if (spec["tenant"], spec["source"], spec["site"]) != (tenant, source, site):
        raise PermissionError("principal")
    digest = hashlib.sha256(archive.read_bytes()).hexdigest()
    with zipfile.ZipFile(archive) as z:
        names = z.namelist()
        if (len(names) != 3 or len(set(names)) != 3 or "candidate.json" not in names
                or z.getinfo("candidate.json").file_size > 8192
                or any("/" in name or "\\" in name or z.getinfo(name).file_size > 512 * 1024**2 for name in names)):
            raise ValueError("candidate layout")
        receipt = json.loads(z.read("candidate.json"))
        files = set(names) - {"candidate.json"}
        if ({name.rsplit(".", 1)[-1] for name in files} != {"apk", "aab"}
                or receipt["files"] != {name: hashlib.sha256(z.read(name)).hexdigest() for name in files}):
            raise ValueError("candidate content")
        required = dict(status="UNSIGNED", target="ANDROID", template=spec["revision"], sku=spec["sku"],
                        brand=spec["brandId"], channel=spec["channel"], application=expected["applicationId"],
                        version=expected["versionCode"], catalog=expected["catalog"])
        if any(receipt.get(key) != value for key, value in required.items()):
            raise PermissionError("candidate identity")
    # The signer retrieves this exact digest from immutable storage and inspects the
    # embedded manifest again. It must never load a mutable path from the requester.
    sign(db, provider, tenant, project, job, lease, expected["applicationId"], version, digest)
