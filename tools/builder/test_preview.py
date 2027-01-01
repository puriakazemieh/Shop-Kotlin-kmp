import unittest
from preview import preview
import test_store


class PreviewTest(unittest.TestCase):
    def test_read_only_independent_preview(self):
        fixture = test_store.StoreTest()
        fixture.setUp()
        self.addCleanup(fixture.doCleanups)
        db, request = fixture.db, fixture.request
        quote = preview(db, "t", "independent", request, price=4, credits=7)
        self.assertFalse(quote["available"])
        self.assertEqual((quote["cost"], quote["balance"]), (4, 7))
        self.assertRaises(PermissionError, preview, db, "t", "theme", request)
        self.assertRaises(PermissionError, preview, db, "t", "independent", dict(request, target="IOS"))
        self.assertRaises(PermissionError, preview, db, "t", "independent", dict(request, features=["shop"]))
        self.assertEqual(db.execute("SELECT count(*) FROM job").fetchone()[0], 0)
        self.assertEqual(fixture.submit("independent")[1], quote["digest"])
