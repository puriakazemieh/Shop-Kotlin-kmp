import hashlib
import json
import unittest
from resources import generate
from rollout import Release, Rollout, rebuild
import test_resources


class RolloutTest(unittest.TestCase):
    def setUp(self):
        f = self.f = test_resources.ResourceTest()
        f.setUp()
        self.addCleanup(f.doCleanups)
        self.db = db = f.fixture.db
        with db:
            db.execute("UPDATE template SET revision=?", ("1"*40,))
            db.execute("UPDATE compatibility SET revision=?", ("1"*40,))
            db.execute("INSERT INTO template SELECT 'web2',target,?,features FROM template", ("2"*40,))
            db.execute("""INSERT INTO compatibility SELECT project,'web2',?,sku,backend,mode,kernel,
                       api,schema_version,runner_target,ceiling FROM compatibility""", ("2"*40,))
        self.owner = ("t","theme","theme","site")
        self.record = f.catalog["theme","web1","r1"]
        self.catalog = {("theme","web1","1"*40): self.record}
        self.raw = json.dumps(self.record,sort_keys=True).encode()
        self.stable, self.new = [Release("web"+n, n*40, "WEB", "sha256:"+n*64,
                                         hashlib.sha256(self.raw).hexdigest()) for n in "12"]

    def test_canary_and_rebuild(self):
        db = self.db
        job, digest = self.f.fixture.submit()
        original = generate(db, "t", "theme", job, self.catalog)
        plan = Rollout(self.stable).canary(db,self.new,10)
        self.assertEqual(plan.select(db,"theme"),plan.select(db,"theme"))
        self.assertEqual(plan.rollback(db).select(db,"theme"),self.stable)
        self.assertRaises(ValueError, plan.promote, db)
        promoted = plan.canary(db,self.new,100).promote(db)
        self.assertEqual(promoted.select(db,"theme"),self.new)
        previous = promoted.rollback(db).select(db,"theme")
        new_job, new_digest = rebuild(db,previous,job,self.owner,"rebuild",self.raw)
        self.assertNotEqual(job,new_job)
        self.assertEqual(digest,new_digest)
        self.assertEqual(original, generate(db,"t","theme",new_job,self.catalog))

    def test_drift_and_revocation(self):
        job,_ = self.f.fixture.submit()
        for raw in (b"other", self.raw):
            if raw == self.raw:
                with self.db:
                    self.db.execute("UPDATE entitlement SET revoked=1")
            self.assertRaises(PermissionError,rebuild,self.db,self.stable,job,self.owner,"r",raw)
        self.assertEqual(self.db.execute("SELECT count(*) FROM job").fetchone()[0],1)
