import unittest
import test_store


class CompatibilityTest(unittest.TestCase):
    def setUp(self):
        self.f = test_store.StoreTest()
        self.f.setUp()
        self.addCleanup(self.f.doCleanups)
        self.db = self.f.db

    def test_reject_before_enqueue(self):
        for field, value in (("revision","r2"),("sku","plugin-sku"),("backend","SPRING"),("mode","plugin"),
                             ("kernel","0.9"),("api",2),("schema_version",0),("runner_target","ANDROID"),
                             ("ceiling","[]")):
            with self.subTest(field=field):
                old = self.db.execute(f"SELECT {field} FROM compatibility WHERE project='theme'").fetchone()[0]
                with self.db:
                    self.db.execute(f"UPDATE compatibility SET {field}=? WHERE project='theme'", (value,))
                self.assertRaises(PermissionError, self.f.submit)
                with self.db:
                    self.db.execute(f"UPDATE compatibility SET {field}=? WHERE project='theme'", (old,))
        self.assertEqual(self.db.execute("SELECT count(*) FROM job").fetchone()[0], 0)

    def test_current_host_required_for_both_sources(self):
        with self.db:
            self.db.execute("UPDATE compatibility SET mode='co-install' WHERE backend='WORDPRESS'")
        self.assertRaises(PermissionError, self.f.submit)
        with self.db:
            self.db.execute("UPDATE pairing SET mode='co-install'")
        self.f.submit("theme")
        self.f.submit("plugin")
        with self.db:
            self.db.execute("DELETE FROM pairing")
        self.f.submit("independent")
        self.assertRaises(PermissionError, self.f.submit, "plugin")

    def test_missing_matrix_and_spring_kernel(self):
        with self.db:
            self.db.execute("DELETE FROM compatibility WHERE project='plugin'")
            self.db.execute("UPDATE compatibility SET kernel='1.0.0' WHERE backend='SPRING'")
        self.assertRaises(PermissionError, self.f.submit, "plugin")
        self.assertRaises(PermissionError, self.f.submit, "independent")
