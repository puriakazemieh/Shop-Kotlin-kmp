PRAGMA foreign_keys=ON;
CREATE TABLE IF NOT EXISTS tenant(id TEXT PRIMARY KEY NOT NULL);
CREATE TABLE IF NOT EXISTS project(
 id TEXT PRIMARY KEY NOT NULL, tenant TEXT NOT NULL REFERENCES tenant,
 source TEXT NOT NULL CHECK(source IN ('theme','plugin','independent')),
 site TEXT NOT NULL, sku TEXT NOT NULL, backend TEXT NOT NULL CHECK(backend IN ('WORDPRESS','SPRING')),
 brand TEXT NOT NULL,
 CHECK((source='independent' AND site='') OR (source!='independent' AND length(site)>0 AND backend='WORDPRESS')),
 UNIQUE(id,tenant,source,site,sku)
);
CREATE TABLE IF NOT EXISTS entitlement(
 project TEXT NOT NULL, tenant TEXT NOT NULL, source TEXT NOT NULL, site TEXT NOT NULL, sku TEXT NOT NULL,
 kind TEXT NOT NULL CHECK(kind IN ('build','target','feature')), value TEXT NOT NULL,
 expires INTEGER NOT NULL CHECK(typeof(expires)='integer'), revoked INTEGER NOT NULL DEFAULT 0 CHECK(revoked IN (0,1)),
 PRIMARY KEY(project,kind,value),
 FOREIGN KEY(project,tenant,source,site,sku) REFERENCES project(id,tenant,source,site,sku)
);
CREATE TABLE IF NOT EXISTS template(
 id TEXT PRIMARY KEY NOT NULL, target TEXT NOT NULL CHECK(target IN ('ANDROID','WEB','PWA')),
 revision TEXT NOT NULL, features TEXT NOT NULL, UNIQUE(id,target)
);
CREATE TABLE IF NOT EXISTS job(
 id TEXT PRIMARY KEY NOT NULL, project TEXT NOT NULL REFERENCES project, request_key TEXT NOT NULL,
 template TEXT NOT NULL, target TEXT NOT NULL, spec_version INTEGER NOT NULL CHECK(spec_version=1),
 snapshot TEXT NOT NULL, digest TEXT NOT NULL, state TEXT NOT NULL DEFAULT 'QUEUED'
 CHECK(state IN ('QUEUED','RUNNING','SUCCEEDED','FAILED','TIMED_OUT','CANCELLED')),
 FOREIGN KEY(template,target) REFERENCES template(id,target), UNIQUE(project,request_key)
);
CREATE TRIGGER IF NOT EXISTS frozen_job BEFORE UPDATE OF id,project,request_key,template,target,spec_version,snapshot,digest ON job
BEGIN SELECT RAISE(ABORT,'immutable job'); END;
CREATE TABLE IF NOT EXISTS artifact(
 id TEXT PRIMARY KEY NOT NULL, job TEXT NOT NULL REFERENCES job, sha256 TEXT NOT NULL
 CHECK(length(sha256)=64 AND sha256 NOT GLOB '*[^0-9a-f]*'), bytes INTEGER NOT NULL CHECK(bytes>0), expires INTEGER NOT NULL
);
CREATE TABLE IF NOT EXISTS audit(
 seq INTEGER PRIMARY KEY, job TEXT NOT NULL REFERENCES job, event TEXT NOT NULL, created INTEGER NOT NULL
);
CREATE TABLE IF NOT EXISTS challenge(
 nonce TEXT PRIMARY KEY, project TEXT NOT NULL REFERENCES project,
 tenant TEXT NOT NULL, expires INTEGER NOT NULL);
CREATE TABLE IF NOT EXISTS pairing(project TEXT PRIMARY KEY REFERENCES project,
 tenant TEXT NOT NULL, source TEXT NOT NULL, site TEXT NOT NULL, url TEXT NOT NULL,
 mode TEXT NOT NULL, expires INTEGER NOT NULL);
CREATE TABLE IF NOT EXISTS attempt(
 job TEXT NOT NULL REFERENCES job, number INTEGER NOT NULL CHECK(number>0),
 lease_hash TEXT NOT NULL UNIQUE, deadline INTEGER NOT NULL,
 outcome TEXT CHECK(outcome IN ('SUCCEEDED','FAILED','CANCELLED','TIMED_OUT')),
 PRIMARY KEY(job, number)
);
CREATE UNIQUE INDEX IF NOT EXISTS one_active_attempt ON attempt(job) WHERE outcome IS NULL;
CREATE TABLE IF NOT EXISTS signing_policy(
 project TEXT NOT NULL REFERENCES project, channel TEXT NOT NULL CHECK(channel IN ('direct','play')),
 application TEXT NOT NULL, version INTEGER NOT NULL CHECK(version>0),
 certificate TEXT NOT NULL, active INTEGER NOT NULL CHECK(active IN (0,1)),
 PRIMARY KEY(project,channel)
);
CREATE TABLE IF NOT EXISTS signing_event(
 id INTEGER PRIMARY KEY, created INTEGER NOT NULL, project TEXT REFERENCES project,
 channel TEXT, version INTEGER, job TEXT REFERENCES job, attempt INTEGER,
 digest TEXT, event TEXT NOT NULL CHECK(event IN ('rotate','disable','deny','authorize','signed','failed'))
);
CREATE UNIQUE INDEX IF NOT EXISTS one_signature ON signing_event(job,attempt) WHERE event='authorize';
CREATE TABLE IF NOT EXISTS stored_object(
 id TEXT PRIMARY KEY NOT NULL, job TEXT NOT NULL REFERENCES job,
 attempt INTEGER NOT NULL, body BLOB NOT NULL, sbom BLOB NOT NULL, sbom_hash TEXT NOT NULL,
 sha256 TEXT NOT NULL, expires INTEGER NOT NULL
);
CREATE TRIGGER IF NOT EXISTS verified_storage BEFORE INSERT ON artifact
WHEN NOT EXISTS (
 SELECT 1 FROM stored_object s JOIN attempt a ON s.job=a.job AND s.attempt=a.number
 WHERE s.id=NEW.id AND s.job=NEW.job AND s.sha256=NEW.sha256 AND length(s.body)=NEW.bytes
 AND s.expires=NEW.expires AND a.outcome IS NULL
)
BEGIN SELECT RAISE(ABORT,'unverified artifact'); END;
CREATE TABLE IF NOT EXISTS download_ticket(
 digest TEXT PRIMARY KEY NOT NULL, artifact TEXT NOT NULL REFERENCES artifact,
 owner TEXT NOT NULL, expires INTEGER NOT NULL, redeemed INTEGER
);
CREATE TABLE IF NOT EXISTS compatibility(
 project TEXT NOT NULL REFERENCES project, template TEXT NOT NULL REFERENCES template,
 revision TEXT NOT NULL, sku TEXT NOT NULL, backend TEXT NOT NULL, mode TEXT NOT NULL,
 kernel TEXT, api INTEGER NOT NULL, schema_version INTEGER NOT NULL,
 runner_target TEXT NOT NULL, ceiling TEXT NOT NULL,
 PRIMARY KEY(project,template)
);
