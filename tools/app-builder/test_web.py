from pathlib import Path
import unittest

from web import validate_features


class CatalogTest(unittest.TestCase):
    def test_client_catalog(self):
        root = Path(__file__).resolve().parents[2]
        validate_features(root, ["academy.core", "content.blog"])
        for bad in (["course"], ["academy.core"], ["content.blog", "content.blog"], ["wallet"]):
            self.assertRaises(ValueError, validate_features, root, bad)
