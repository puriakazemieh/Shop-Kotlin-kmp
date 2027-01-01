import io
import json
import unittest
import zipfile
import test_store
from resources import generate


class ResourceTest(unittest.TestCase):
    def setUp(self):
        fixture = self.fixture = test_store.StoreTest()
        fixture.setUp()
        self.addCleanup(fixture.doCleanups)
        self.catalog = {}
        for source in ("theme", "plugin", "independent"):
            self.catalog[source, "web1", "r1"] = dict(
                tenant="t", sku=source + "-sku", target="WEB", brandId="blue", label="فروشگاه آبی",
                backend="SPRING" if source == "independent" else "WORDPRESS", compiled=["course"],
                versionName="1.0.3", versionCode=3, applicationId="org.example.store",
                color="#237FAB", origin="https://store.example.org")

    def build(self, source):
        job, _ = self.fixture.submit(source)
        return generate(self.fixture.db, "t", source, job, self.catalog)

    def test_reproducible_inputs(self):
        for source in ("theme", "plugin", "independent"):
            data = self.build(source)
            self.assertEqual(data, self.build(source))
            with zipfile.ZipFile(io.BytesIO(data)) as z:
                product = json.loads(z.read("tools/build-config/products.json"))["blue"]
                self.assertEqual(product["compiledFeatureIds"], ["course"])
                self.assertEqual(product["backendProfile"]["kind"],
                                 "SPRING" if source == "independent" else "WORDPRESS")
                self.assertEqual(product["sku"], source + "-sku")
                self.assertNotIn("shop", product["compiledFeatureIds"])

    def test_provisioning_boundaries(self):
        base = self.catalog["theme", "web1", "r1"]
        for change in (dict(backend="SPRING"), dict(compiled=[]), dict(brandId="other"),
                       dict(tenant="other"), dict(label='$injection'), dict(origin="http://example.org")):
            self.catalog["theme", "web1", "r1"] = dict(base, **change)
            self.assertRaises((ValueError, PermissionError), self.build, "theme")
