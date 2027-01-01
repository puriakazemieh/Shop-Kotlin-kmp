import hashlib
import json
import unittest
from unittest.mock import patch

from runner import Worker, run


class RunnerTest(unittest.TestCase):
    def setUp(self):
        self.spec = dict(specVersion=1, target="WEB", revision="r1")
        self.digest = hashlib.sha256(json.dumps(self.spec, sort_keys=True, separators=(",", ":")).encode()).hexdigest()
        self.image = "sha256:" + "a" * 64

    def test_no_unpinned_or_incompatible_image(self):
        for worker in (Worker("jdk:latest", "WEB", "r1"), Worker(self.image, "PWA", "r1"),
                       Worker(self.image, "WEB", "old"), Worker(self.image, "WEB", "r1", timeout=0)):
            self.assertRaises(ValueError, run, worker, self.spec, self.digest)

    @patch("runner._container")
    def test_fixed_entrypoint_no_request_command(self, container):
        worker = Worker(self.image, "WEB", "r1")
        self.assertRaises(ValueError, run, worker, dict(self.spec, target="ANDROID"), self.digest)
        container.assert_not_called()
        run(worker, self.spec, self.digest)
        self.assertEqual(container.call_args.args[:3], (self.image, "/opt/carmilla/build-v1", ["WEB"]))
