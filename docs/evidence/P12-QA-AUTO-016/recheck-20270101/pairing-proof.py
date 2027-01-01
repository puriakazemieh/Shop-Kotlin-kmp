"""Use only with an isolated WordPress container and synthetic administrator."""
import json
import secrets
import subprocess
import sys
from store import connect
from pairing import challenge, verify, principal
from test_pairing import public

container = sys.argv[1]


def php(code, data=None):
    guard = """if (getenv('CARMILLA_009B_DISPOSABLE')!=='yes') exit(1);
    $_SERVER["HTTPS"]="on"; require "wp-load.php"; wp_set_current_user(1); add_filter("pre_option_siteurl", static function () { return "https://shop.example.org"; });"""
    return subprocess.check_output(["docker", "exec", "-i", container, "php", "-d", "zend.exception_ignore_args=1", "-r", guard + code],
                                   input=json.dumps(data).encode()).decode()


for mode, source in [("theme", "theme"), ("plugin", "plugin"), ("both", "theme"), ("both", "plugin")]:
    subprocess.run(["docker", "exec", container, "php", "/tmp/switch.php", mode], check=True)
    site = php(r"echo Carmilla\Core\Builder\BuilderPairingService::get_site_identity()['siteId'];")
    db = connect(":memory:")
    with db:
        db.execute("INSERT INTO tenant VALUES('a')")
        db.execute("INSERT INTO project VALUES('p','a',?,?,'sku','WORDPRESS','b')", (source, site))
    secret = secrets.token_hex(32)
    proof = json.loads(php(r"""
    $source=json_decode(stream_get_contents(STDIN),true);
    $root='theme' === $source[1] ? '/var/www/html/wp-content/themes/carmilla-theme' : '/var/www/html/wp-content/plugins/carmilla-bridge';
    require_once $root . '/packages/carmilla-core/inc/Builder/BuilderPairingProof.php';
    echo json_encode(Carmilla\Core\Builder\BuilderPairingProof::sign(...$source));
    """, ["p", source, challenge(db, "a", "p"), secret]))
    url = "https://shop.example.org"
    actual = verify(db, "a", "p", url, secret.encode(), proof, public)
    assert actual == ("co-install" if mode == "both" else mode)
    principal(db, "a", "p", source, site, url)
    print(actual, source, "verified")
    db.close()
