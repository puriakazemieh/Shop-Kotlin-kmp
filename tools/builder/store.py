"""Private builder database. Only trusted provisioning writes projects and grants."""
import hashlib
import json
from pathlib import Path
import sqlite3
import time
import uuid


def connect(path):
    db = sqlite3.connect(path)
    db.row_factory = sqlite3.Row
    db.executescript(Path(__file__).with_name("schema.sql").read_text())
    return db


def resolve_spec(db, tenant, project, source, site, request, now):
    """Identity comes from the authenticated principal, never the request JSON."""
    row = db.execute("SELECT * FROM project WHERE id=? AND tenant=? AND source=? AND site=?",
                     (project, tenant, source, site)).fetchone()
    if not row:
        raise PermissionError("project")
    fields = {"specVersion", "templateId", "target", "features", "channel", "brandId"}
    if (not isinstance(request, dict) or request.keys() != fields
            or type(request["specVersion"]) is not int or request["specVersion"] != 1
            or not all(isinstance(request[k], str) and request[k] for k in fields - {"specVersion", "features"})):
        raise ValueError("schema")
    features = request["features"]
    if (not isinstance(features, list) or not all(isinstance(x, str) and x for x in features)
            or len(features) != len(set(features))):
        raise ValueError("features")
    target = request["target"]
    template = db.execute("SELECT * FROM template WHERE id=? AND target=?",
                          (request["templateId"], target)).fetchone()
    channels = ("direct", "play") if target == "ANDROID" else ("web",)
    if (not template or request["brandId"] != row["brand"] or request["channel"] not in channels
            or not set(features).issubset(json.loads(template["features"]))):
        raise PermissionError("template")
    profile = db.execute("SELECT * FROM compatibility WHERE project=? AND template=?",
                         (project, template["id"])).fetchone()
    if (not profile or profile["revision"] != template["revision"] or profile["sku"] != row["sku"]
            or profile["backend"] != row["backend"] or profile["runner_target"] != target
            or profile["api"] != 1 or profile["schema_version"] != request["specVersion"]):
        raise PermissionError("incompatible release")
    ceiling = json.loads(profile["ceiling"])
    if not isinstance(ceiling, list) or not set(features) <= set(ceiling):
        raise PermissionError("client ceiling")
    if profile["backend"] == "SPRING":
        if source != "independent" or profile["mode"] != "independent" or profile["kernel"] is not None:
            raise PermissionError("Spring binding")
    else:
        allowed = ("theme", "plugin", "co-install") if source == "independent" else (source, "co-install")
        if profile["mode"] not in allowed or profile["kernel"] != "1.0.0":
            raise PermissionError("WordPress host")
        if source != "independent" and not db.execute(
                "SELECT 1 FROM pairing WHERE project=? AND tenant=? AND source=? AND site=? AND mode=? AND expires>?",
                (project, tenant, source, site, profile["mode"], now)).fetchone():
            raise PermissionError("unpaired host")
    grants = {tuple(g) for g in db.execute(
        "SELECT kind,value FROM entitlement WHERE project=? AND revoked=0 AND expires>?", (project, now))}
    required = {("build", "builder"), ("target", target)} | {("feature", f) for f in features}
    if not required <= grants:
        raise PermissionError("entitlement")
    return dict(request, features=sorted(features), project=project, tenant=tenant, source=source,
                site=site, sku=row["sku"], backend=row["backend"], revision=template["revision"],
                apiVersion=profile["api"], kernel=profile["kernel"], hostMode=profile["mode"])


def enqueue(db, tenant, project, source, site, request, key, *, expected_digest=None):
    """Internal operation after quote validation. Owns its transaction."""
    if not isinstance(key, str) or not key.strip() or len(key) > 128:
        raise ValueError("request key")
    with db:
        db.execute("BEGIN IMMEDIATE")
        now = int(time.time())
        spec = resolve_spec(db, tenant, project, source, site, request, now)
        snapshot = json.dumps(spec, sort_keys=True, separators=(",", ":"))
        digest = hashlib.sha256(snapshot.encode()).hexdigest()
        if expected_digest is not None and digest != expected_digest:
            raise PermissionError("snapshot drift")
        old = db.execute("SELECT id,digest FROM job WHERE project=? AND request_key=?", (project, key)).fetchone()
        if old and old["digest"] != digest:
            raise ValueError("conflict")
        job = old["id"] if old else uuid.uuid4().hex
        if not old:
            db.execute("INSERT INTO job(id,project,request_key,template,target,spec_version,snapshot,digest) "
                       "VALUES(?,?,?,?,?,?,?,?)", (job, project, key, spec["templateId"], spec["target"],
                                                  spec["specVersion"], snapshot, digest))
        db.execute("INSERT INTO audit(job,event,created) VALUES(?,?,?)",
                   (job, "replay" if old else "queued", now))
        return job, digest
