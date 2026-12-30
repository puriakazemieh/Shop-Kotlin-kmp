"""Run with a pinned Linux image containing /bin/sh and standard POSIX tools."""
import secrets
import subprocess
import sys
from concurrent.futures import ThreadPoolExecutor

from runner import _container

image = sys.argv[1]


def probe(_):
    marker = secrets.token_hex(16).encode()
    script = """
    set -eu
    test "$(id -u)" = 65534
    test ! -e /var/run/docker.sock
    test ! -e /work/artifact
    test ! -e /tmp/marker
    test ! -e /sys/class/net/eth0
    ! touch /etc/job 2>/dev/null
    cat >/tmp/marker
    cp /tmp/marker /work/artifact
    sleep 1
    cat /work/artifact
    """
    assert _container(image, "/bin/sh", ["-c", script], marker, 30, 1048576) == marker


with ThreadPoolExecutor(max_workers=2) as pool:
    list(pool.map(probe, range(2)))
probe(3)
try:
    _container(image, "/bin/sh", ["-c", "sleep 60"], b"", 3, 1048576)
except subprocess.TimeoutExpired:
    print("parallel isolation, fresh workspace and timeout OK")
else:
    raise AssertionError("timeout not enforced")
try:
    _container(image, "/bin/sh", ["-c", "printf 123456"], b"", 10, 5)
except ValueError as error:
    assert "oversized" in str(error)
    print("oversized output stopped")
else:
    raise AssertionError("unbounded output")
