"""Rebuild a temporary Maven view of a warm Gradle cache. Run from repo root."""
import hashlib
import os
import json
from pathlib import Path
import subprocess
import tempfile
import xml.etree.ElementTree as ET
from concurrent.futures import ThreadPoolExecutor

repo = Path(tempfile.mkdtemp(prefix="web-maven-"))
cache = Path(os.getenv("GRADLE_USER_HOME", Path.home()/".gradle"))/"caches/modules-2/files-2.1"
assert cache.is_dir(), cache
checks = {}
jobs = {}
for component in ET.parse("gradle/verification-metadata.xml").iterfind(".//{*}component"):
    group, name, version = (component.attrib[k] for k in ("group", "name", "version"))
    folder = Path(group.replace(".", "/"))/name/version
    google = group.startswith("androidx.")
    needed = name.endswith("-js") or name in {"kotlinx-atomicfu-runtime", "skiko-js-wasm-runtime", "kotlin-dom-api-compat"}
    if google and name in {"runtime", "runtime-retain", "runtime-saveable", "runtime-annotation", "navigationevent"}:
        needed = True
    if group == "org.jetbrains.kotlin" and version == "2.3.0" and name in {
        "kotlin-compose-compiler-plugin-embeddable", "kotlin-serialization-compiler-plugin-embeddable",
        "kotlin-compiler-embeddable", "kotlin-daemon-embeddable", "kotlin-script-runtime",
    }:
        jobs[folder/f"{name}-{version}.pom"] = False
    for artifact in component.iterfind("{*}artifact"):
        key = folder/artifact.attrib["name"]
        checks[key] = {s.attrib["value"] for s in artifact.iterfind("{*}sha256")}
        if needed and key.suffix in {".klib", ".jar"} and checks[key]:
            jobs[key] = google
    if needed:
        for suffix in ("module", "pom"):
            jobs[folder/f"{name}-{version}.{suffix}"] = google

for name, version in (("kotlin-build-tools-impl", "2.0.21"), ("abi-tools", "2.3.0"), ("kotlin-stdlib-common", "1.9.24")):
    jobs[Path(f"org/jetbrains/kotlin/{name}/{version}/{name}-{version}.pom")] = False

# Older Compose icons reference this redirect. Its module selects stdlib without a legacy jar.
jobs[Path("org/jetbrains/kotlin/kotlin-stdlib-common/1.9.24/kotlin-stdlib-common-1.9.24.module")] = False

for source in cache.glob("*/*/*/*/*"):
    group, name, version, digest, filename = source.relative_to(cache).parts
    key = Path(group.replace(".", "/"))/name/version/filename
    dest = repo/key
    if not source.is_file() or dest.exists():
        continue
    if checks.get(key) and hashlib.sha256(source.read_bytes()).hexdigest() not in checks[key]:
        continue
    dest.parent.mkdir(parents=True, exist_ok=True)
    dest.symlink_to(source.resolve())


mirror = os.getenv("WEB_MAVEN_CACHE")


def download(item):
    key, google = item
    dest = repo/key
    if dest.exists():
        return
    if mirror:
        cached = Path(mirror).resolve()/key
        if cached.is_file():
            if checks.get(key) and hashlib.sha256(cached.read_bytes()).hexdigest() not in checks[key]:
                raise ValueError(f"SHA-256 mismatch for {key}")
            dest.parent.mkdir(parents=True, exist_ok=True)
            dest.symlink_to(cached)
        return
    base = "https://dl.google.com/android/maven2/" if google else "https://repo.maven.apache.org/maven2/"
    result = subprocess.run(["curl", "-fsSL", "--proto", "=https", "--retry", "2",
                             "--max-time", "180", base + key.as_posix()], stdout=subprocess.PIPE)
    if result.returncode:
        print("Unavailable", key)
        return
    if checks.get(key) and hashlib.sha256(result.stdout).hexdigest() not in checks[key]:
        raise ValueError(f"SHA-256 mismatch for {key}")
    dest.parent.mkdir(parents=True, exist_ok=True)
    dest.write_bytes(result.stdout)


with ThreadPoolExecutor(6) as pool:
    list(pool.map(download, jobs.items()))
    parents = {}
    for module in repo.rglob("*-js-*.module"):
        component = json.loads(module.read_text())["component"]
        if "url" not in component:
            continue
        parent = (module.parent/component["url"]).resolve()
        if parent.is_relative_to(repo.resolve()):
            for path in (parent, parent.with_suffix(".pom")):
                parents[path.relative_to(repo.resolve())] = component["group"].startswith("androidx.")
    list(pool.map(download, parents.items()))

for module in repo.rglob("*-js-*.module"):
    for variant in json.loads(module.read_text()).get("variants", []):
        for item in variant.get("files", []):
            name, url = item["name"], item["url"]
            if name == url or Path(url).name != url or Path(name).name != name:
                continue
            src, dest = module.parent/name, module.parent/url
            if src.is_file() and not dest.exists() and hashlib.sha256(src.read_bytes()).hexdigest() == item.get("sha256"):
                dest.symlink_to(src)

init = repo/"web.gradle"
init.write_text("""
beforeSettings { s ->
    [s.pluginManagement.repositories, s.dependencyResolutionManagement.repositories].each { repos ->
        repos.maven { metadataSources { gradleMetadata(); mavenPom() }; url = uri('REPO_URI') }
    }
}
beforeProject { p ->
    p.buildscript.repositories.maven { metadataSources { gradleMetadata(); mavenPom() }; url = uri('REPO_URI') }
}
projectsEvaluated {
    def node = rootProject.extensions.findByName('kotlinNodeJs')
    if (node != null) node.download = false
}
""".replace("REPO_URI", repo.as_uri()))
print(init)
