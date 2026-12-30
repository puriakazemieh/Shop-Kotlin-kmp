import json
from pathlib import Path
import sqlite3
import subprocess
import sys
from tempfile import TemporaryDirectory
import time
import unittest
from unittest.mock import patch

from jobs import claim, finish
from monitor import sample
import test_store


class MonitorTest(unittest.TestCase):
    def setUp(self):
        self.f = test_store.StoreTest()
        self.f.setUp()
        self.addCleanup(self.f.doCleanups)
        self.db = self.f.db
        self.now = int(time.time())

    def test_queue_and_cost(self):
        with patch("store.time.time",return_value=self.now):
            self.f.submit()
        self.assertEqual(sample(self.db,self.now+300,2)["alerts"], [])
        self.assertEqual(sample(self.db,self.now+301,2)["alerts"], ["QUEUE_DELAY"])
        with patch("jobs.time.time",return_value=self.now+301):
            claim(self.db,"WEB",30)
        report = sample(self.db,self.now+331,2)
        self.assertEqual(report["computeCost15m"],60)
        self.assertEqual(report["alerts"],["EXPIRED_LEASE"])

    def test_failed_job_alert_cli(self):
        self.f.submit()
        job, token, _ = claim(self.db,"WEB")
        finish(self.db,job,token)
        with TemporaryDirectory() as tmp:
            path = Path(tmp)/"probe.sqlite"
            db = sqlite3.connect(path)
            self.db.backup(db)
            db.close()
            result = subprocess.run([sys.executable,Path(__file__).with_name("monitor.py"),path,
                                     "--cost-per-second","2"],capture_output=True,text=True)
            self.assertEqual(result.returncode,2)
            self.assertEqual(json.loads(result.stdout)["alerts"],["BUILD_FAILURE"])
            self.assertNotIn(job,result.stdout)
            self.assertNotIn(token,result.stdout)
        self.assertEqual(sample(self.db,self.now+1000,2)["alerts"],[])
