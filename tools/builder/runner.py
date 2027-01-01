"""Ephemeral offline workers. Image and capabilities are operator configuration only."""
from dataclasses import dataclass
import hashlib
import json
import re
import secrets
import selectors
import time
import os
import subprocess
import tempfile


@dataclass(frozen=True)
class Worker:
    image: str
    target: str
    revision: str
    timeout: int = 900


def _container(image, entrypoint, args, payload, timeout, limit):
    if not re.fullmatch(r"sha256:[0-9a-f]{64}", image):
        raise ValueError("immutable image ID required")
    if type(timeout) is not int or not 1 <= timeout <= 7200:
        raise ValueError("timeout")
    name = "carmilla-job-" + secrets.token_hex(16)
    command = [
        "docker", "run", "--pull=never", "--name", name, "--rm", "-i",
        "--network=none", "--read-only", "--user=65534:65534", "--cap-drop=ALL",
        "--security-opt=no-new-privileges", "--pids-limit=512", "--memory=5g", "--cpus=2",
        "--log-driver=none", "--ulimit", "core=0", "--ulimit", f"fsize={limit}:{limit}",
        "--tmpfs", "/tmp:rw,nosuid,nodev,size=256m,mode=1777",
        "--tmpfs", "/work:rw,nosuid,nodev,size=2g,mode=700,uid=65534,gid=65534",
        "--workdir=/work", "-e", "HOME=/work", "-e", "GRADLE_USER_HOME=/work/gradle",
        "-e", "GRADLE_RO_DEP_CACHE=/opt/cache", "--entrypoint", entrypoint, image, *args,
    ]
    with tempfile.TemporaryFile() as source, selectors.DefaultSelector() as selector:
        source.write(payload)
        source.seek(0)
        try:
            deadline = time.monotonic() + timeout
            with subprocess.Popen(command, stdin=source, stdout=subprocess.PIPE, stderr=subprocess.DEVNULL) as proc:
                try:
                    selector.register(proc.stdout, selectors.EVENT_READ)
                    data = bytearray()
                    while True:
                        remaining = deadline - time.monotonic()
                        if remaining <= 0 or not selector.select(remaining):
                            raise subprocess.TimeoutExpired(command, timeout)
                        block = os.read(proc.stdout.fileno(), 65536)
                        if not block:
                            break
                        if len(data) + len(block) > limit:
                            raise ValueError("oversized worker output")
                        data.extend(block)
                    if proc.wait(timeout=max(0, deadline - time.monotonic())) or not data:
                        raise RuntimeError("worker failed")
                    return bytes(data)
                finally:
                    if proc.poll() is None:
                        proc.kill()
        finally:
            # A killed Docker client does not guarantee the worker stopped.
            subprocess.run(["docker", "rm", "--force", name], stdout=subprocess.DEVNULL,
                           stderr=subprocess.DEVNULL, timeout=30, check=False)
            remaining = subprocess.check_output(
                ["docker", "ps", "-aq", "--filter", "name=^/" + name + "$"], timeout=30)
            if remaining.strip():
                raise RuntimeError("worker cleanup failed")


def run(worker, spec, digest):
    """Only accept snapshots already resolved by the control plane, never shell input."""
    payload = json.dumps(spec, sort_keys=True, separators=(",", ":")).encode()
    if len(payload) > 65536 or hashlib.sha256(payload).hexdigest() != digest:
        raise ValueError("snapshot")
    if (worker.target not in ("ANDROID", "WEB", "PWA") or spec.get("target") != worker.target
            or spec.get("revision") != worker.revision or spec.get("specVersion") != 1):
        raise ValueError("worker capability")
    return _container(worker.image, "/opt/carmilla/build-v1", [worker.target],
                      payload, worker.timeout, 512 * 1024 * 1024)
