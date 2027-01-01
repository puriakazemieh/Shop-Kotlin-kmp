"""Select an approved immutable release before requesting a preview."""
from dataclasses import dataclass, replace
import hashlib
import re
import json

from store import enqueue


@dataclass(frozen=True)
class Release:
    template: str
    revision: str
    target: str
    image: str
    catalog_hash: str

    def check(self, db):
        row = db.execute("SELECT revision,target FROM template WHERE id=?", (self.template,)).fetchone()
        if (not row or tuple(row) != (self.revision, self.target)
                or not re.fullmatch(r"sha256:[a-f0-9]{64}", self.image)
                or not re.fullmatch(r"[a-f0-9]{64}", self.catalog_hash)
                or not re.fullmatch(r"[a-f0-9]{40}", self.revision)):
            raise ValueError("unverified template")
        return self


@dataclass(frozen=True)
class Rollout:
    stable: Release
    candidate: Release = None
    percent: int = 0
    previous: Release = None

    def canary(self, db, release, percent):
        self.stable.check(db)
        release.check(db)
        if (release.target != self.stable.target or release.template == self.stable.template
                or type(percent) is not int or not 1 <= percent <= 100):
            raise ValueError("invalid rollout")
        return replace(self, candidate=release, percent=percent)

    def select(self, db, project):
        bucket = int.from_bytes(hashlib.sha256(project.encode()).digest()[:4], "big") % 100
        chosen = self.candidate if self.candidate and bucket < self.percent else self.stable
        chosen.check(db)
        if not db.execute("SELECT 1 FROM compatibility WHERE project=? AND template=? AND revision=? "
                          "AND runner_target=?", (project, chosen.template, chosen.revision, chosen.target)).fetchone():
            raise PermissionError("project not provisioned")
        return chosen

    def promote(self, db):
        if not self.candidate or self.percent != 100:
            raise ValueError("incomplete canary")
        return Rollout(self.candidate.check(db), previous=self.stable.check(db))

    def rollback(self, db):
        if self.candidate:
            return replace(self, candidate=None, percent=0)
        if not self.previous:
            raise ValueError("no prior release")
        return Rollout(self.previous.check(db))


def rebuild(db, release, previous_job, principal, new_key, catalog_bytes):
    """Replay the same inputs as a new authorized job. Never mutate a past snapshot."""
    release.check(db)
    tenant, project, source, site = principal
    old = db.execute("SELECT snapshot,request_key,digest FROM job WHERE id=? AND project=? AND template=?",
                     (previous_job, project, release.template)).fetchone()
    if not old or hashlib.sha256(catalog_bytes).hexdigest() != release.catalog_hash:
        raise PermissionError("unavailable inputs")
    spec = json.loads(old["snapshot"])
    if (spec["revision"] != release.revision or spec["tenant"] != tenant or spec["source"] != source
            or spec["site"] != site or new_key == old["request_key"]):
        raise PermissionError("rebuild denied")
    request = {k: spec[k] for k in ("specVersion","templateId","brandId","target","features","channel")}
    return enqueue(db, *principal, request, new_key, expected_digest=old["digest"])
