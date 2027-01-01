import unittest
from audit import check, io, ZipFile


class Boundary(unittest.TestCase):
    def test_forbidden(self):
        for path, data in [('upload.JKS', b''), ('key.properties', b''),
                           ('renamed', bytes.fromhex('feedfeed')),
                           ('out.log', b'STORE_PASSWORD=' + b'example'),
                           ('site.php', b'-----BEGIN RSA ' + b'PRIVATE KEY-----')]:
            with self.subTest(path=path), self.assertRaises(ValueError):
                check(path, data)

    def test_nested(self):
        contents = b''
        for name in ['signing.p12', 'plugin.zip']:
            buffer = io.BytesIO()
            with ZipFile(buffer, 'w') as archive:
                archive.writestr(name, contents)
            contents = buffer.getvalue()
        with self.assertRaises(ValueError):
            check('wrapper.zip', contents)

    def test_safe(self):
        check('public.txt', b'cert-sha256 and build reference only')
