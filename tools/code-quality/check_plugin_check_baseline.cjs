#!/usr/bin/env node
/** Exact shipped-file Plugin Check baseline; no code or severity is globally waived. */
const fs = require('node:fs');
const path = require('node:path');
const zlib = require('node:zlib');
const crypto = require('node:crypto');
const root = process.env.CARMILLA_PLUGIN_CHECK_FIXTURE_ROOT ? path.resolve(process.env.CARMILLA_PLUGIN_CHECK_FIXTURE_ROOT) : path.resolve(__dirname, '../..');
const baselinePath = path.join(__dirname, 'plugin-check-baseline.json');
const pinnedPath = path.join(root, 'docs/evidence/P02-CI-CODE-010C3A1/plugin-check-results.txt.gz');
const reportSha256 = '50f0c694447c4b9aab40b1d66c4091cecdad0614ba18c8f70208c3f2b36fd0bd';
const currentLedgerId = 'P02-CI-CODE-010C3C4D';
const currentReportSha256 = '3c45375b51d1c525be3accd509ddc5f6d11e7c37fc27c5f6974cf2465c2fecbb';
const currentLedgerSha256 = '35275460c102242c4a47c58247d4c3af44c775ab442f24b588f880cf914937cc';
const ownerApproved215Id = 'P02-T05-OWNER-APPROVED-215-20261226';
const ownerApproved215Sha256 = '81436f6aa9fed054d45e56ddc2358291aad73ae88c357103e5d8c8fd626b07c0';
const ownerApproved215RefTableSha256 = 'dbab5e5827bfac1182c2a4f17ad250288f40cada7fe39c1e2658e528e2cbc66e';
const ownerApproved215RawReportSha256 = '5545a2c61762086b2c15490094685dcbecb4f8e451ede84e1069417ac9f9cb56';
const ownerApproved215GroupCounts = {
  'G9-USER-INTEGRITY-DELETION': 17,
  'G1-PAYMENT-LOCK': 23,
  'G5-PAYMENT-SETTLEMENT': 16,
  'G7-PAYMENT-SCHEMA-DDL': 21,
  'G4-PAYMENT-REFUND': 28,
  'G3-PAYMENT-OUTBOX': 32,
  'G2-PAYMENT-RECON': 34,
  'G6-PAYMENT-CHECKOUT-CALLBACK': 34,
  'G8-CLINIC-BOOKING-LOCK': 10,
};
const clinicApproved11Id = 'P02-T05-FOLLOWUP-CLINIC-APPROVED-11-20261227';
const clinicApproved11Sha256 = 'b08b04b32d86168da9574d29a3001aac8dc3254430b9a12c959a7554174c0250';
const clinicApproved11GroupCounts = {
  'G8-CLINIC-CANCEL-LOCK': 10,
  'G8-CLINIC-SLOTS-CACHED': 1,
};
const migApproved29Id = 'P02-T05-FOLLOWUP-MIGRATION-IMPORT-APPROVED-29-20261227';
const migApproved29Sha256 = 'a234247a54b52ef5e5f9c8376bd91f6c14023fc77103d684a91c719298e21130';
const migApproved29GroupCounts = {
  'G10-OWNERSHIP-INDEX': 18,
  'G10-SEED-IMPORTER': 11,
};
const wpCompatApproved12Id = 'P02-T05-FOLLOWUP-WP-COMPAT-I18N-APPROVED-12-20261227';
const wpCompatApproved12Sha256 = 'a9df12f1b3862e4330c8730f18cb874b5f27dc3644dbf3180dd58dcb9256b56f';
const wpCompatApproved12GroupCounts = {
  'G11-OTHER-DIRECTQUERY': 8,
  'OTHER-I18N': 2,
  'OTHER-CONST': 2,
};
const slowQueryApproved35Id = 'P02-T05-FOLLOWUP-SLOW-QUERIES-APPROVED-35-20261227';
const slowQueryApproved35Sha256 = '95b51f3d402fc47d0c578ebd70ce28eb4726c60d613be45db143b39a3987af8b';
const slowQueryApproved35GroupCounts = {
  'SLOW-QUERY-PAYMENT': 6,
  'SLOW-QUERY-CLINIC': 8,
  'SLOW-QUERY-DOMAIN': 21,
};
const scannerVersion = '2.1.0';
const actionRef = '10857da14b6c2246d15402b3e69f777edcf8c12e';
const wpVersion = '6.4.3';
const ids = [
  ...['A1','A2','B','C','D'].map(x => `P02-CI-CODE-010C3B1${x}`),
  ...['A1','A2','B','C','D','E','F','G1','G2'].map(x => `P02-CI-CODE-010C3B2${x}`),
  ...['A1','A2','B','C','D'].map(x => `P02-CI-CODE-010C3B3${x}`),
];
const sha = data => crypto.createHash('sha256').update(data).digest('hex');
const decode = value => value.replace(/&#039;/g, "'").replace(/&quot;/g, '"').replace(/&gt;/g, '>').replace(/&lt;/g, '<').replace(/&amp;/g, '&');
const fail = message => { throw new Error(message); };
const own = (obj, key) => Object.prototype.hasOwnProperty.call(obj, key);
const key = x => `${x.path}\u0000${x.line}\u0000${x.column}\u0000${x.code}`;
function parseReport(data) {
  const rows = [];
  let file = null, headers = 0;
  for (const line of data.toString('utf8').split(/\r?\n/)) {
    if (line === '') continue;
    if (line.startsWith('FILE: ')) {
      file = line.slice(6); headers++;
      if (!file || file.includes('\\') || file.startsWith('/') || file.includes('..') || /(^|\/)tests?\//.test(file)) fail(`Invalid shipped path: ${file}`);
      continue;
    }
    if (!line.startsWith('[') || !file) fail('Malformed Plugin Check report');
    let block;
    try { block = JSON.parse(line); } catch { fail('Malformed Plugin Check JSON'); }
    if (!Array.isArray(block)) fail('Plugin Check block is not an array');
    for (const x of block) {
      if (!x || !Number.isInteger(x.line) || x.line < 0 || !Number.isInteger(x.column) || x.column < 0 || typeof x.code !== 'string' || !x.code || typeof x.message !== 'string' || !['ERROR','WARNING'].includes(x.type)) fail('Malformed Plugin Check finding');
      rows.push({path:file,line:x.line,column:x.column,code:x.code,message:x.message,severity:x.type});
    }
  }
  if (!headers) fail('Missing Plugin Check file headers');
  const seen = new Set();
  for (const row of rows) { const k=key(row); if (seen.has(k)) fail(`Duplicate report finding: ${k}`); seen.add(k); }
  return rows;
}
function ledgerRows() {
  const rows=[], hashes={};
  for (const id of ids) {
    const filename=path.join(root, 'docs/evidence', id, 'ledger.json');
    const bytes=fs.readFileSync(filename);
    hashes[id]=sha(bytes);
    const ledger=JSON.parse(bytes);
    if (ledger.schema!==1 || ledger.taskId!==id || (ledger.reportSha256||ledger.pluginCheckReportSha256)!==reportSha256 || !Number.isInteger(ledger.count) || !Array.isArray(ledger.findings) || ledger.count!==ledger.findings.length) fail(`Malformed ledger: ${id}`);
    for (const f of ledger.findings) {
      const source=f.reason||f.dataOriginAndRisk||f.variableOriginAndGuard||f.sqlOriginAndRisk||f.sqlOriginAndGuard||f.sourceAndRisk||f.risk;
      if (!f || typeof f.path!=='string' || !Number.isInteger(f.line) || !Number.isInteger(f.column) || typeof f.code!=='string' || typeof f.message!=='string' || !['ERROR','WARNING'].includes(f.severity) || !f.disposition || !f.sourceTrace || !source || f.verificationTaskId!==id) fail(`Incomplete ledger finding: ${id}`);
      if (f.fixTaskId && !fs.existsSync(path.join(root,'docs/tasks',f.fixTaskId+'.md'))) fail(`Missing fix owner: ${f.fixTaskId}`);
      if ((f.disposition.startsWith('deferred') || f.disposition.startsWith('fix_required')) && !f.fixTaskId) fail(`Unowned finding: ${id}`);
      const shipped=f.shippedZipPath||f.path.replace(/^wordpress\/carmilla-bridge\//,'').replace(/^wordpress\//,'');
      if (!shipped || shipped.includes('\\') || shipped.startsWith('/') || /(^|\/)tests?\//.test(shipped)) fail(`Invalid ledger path: ${id}`);
      rows.push({path:shipped,line:f.line,column:f.column,code:f.code,message:f.message,severity:f.severity,
        disposition:f.disposition,fixTaskId:f.fixTaskId||null,sourceTrace:f.sourceTrace,
        policy:f.fixTaskId&&f.fixTaskId.startsWith('P02-')?'must_disappear':'allow'});
    }
  }
  if (rows.length!==315) fail(`Expected 315 reviewed findings, found ${rows.length}`);
  const seen=new Set();for(const row of rows){const k=key(row);if(seen.has(k))fail(`Duplicate ledger finding: ${k}`);seen.add(k);}
  return {rows:rows.sort((a,b)=>key(a).localeCompare(key(b))),hashes};
}
function comparePinned(ledger) {
  const raw=zlib.gunzipSync(fs.readFileSync(pinnedPath));
  if (sha(raw)!==reportSha256) fail('Pinned report changed');
  const pinned=parseReport(raw);
  if (pinned.length!==315) fail('Pinned report count changed');
  const map=new Map(pinned.map(x=>[key(x),x]));
  for(const row of ledger){const original=map.get(key(row));if(!original||decode(original.message)!==decode(row.message)||original.severity!==row.severity)fail(`Ledger/pinned mismatch: ${key(row)}`);}
  return map;
}
function currentApprovedRows() {
  const evidenceDir=path.join(root,'docs/evidence',currentLedgerId);
  const ledgerBytes=fs.readFileSync(path.join(evidenceDir,'ledger.json'));
  if(sha(ledgerBytes)!==currentLedgerSha256)fail('Current reviewed ledger hash drift');
  const ledger=JSON.parse(ledgerBytes);
  if(ledger.schema!==1||ledger.taskId!==currentLedgerId||ledger.reportSha256!==currentReportSha256||ledger.count!==3||!Array.isArray(ledger.findings)||ledger.findings.length!==3)fail('Malformed current reviewed ledger');
  const raw=zlib.gunzipSync(fs.readFileSync(path.join(evidenceDir,'plugin-check-current.txt.gz')));
  if(sha(raw)!==currentReportSha256)fail('Current reviewed report changed');
  const report=new Map(parseReport(raw).map(x=>[key(x),x]));
  const columns=new Set([30,59,109]), seen=new Set(), rows=[];
  for(const f of ledger.findings){
    if(f.path!=='wordpress/carmilla-bridge/includes/class-cb-integrations-controller.php'||f.shippedZipPath!=='includes/class-cb-integrations-controller.php'||f.line!==78||!columns.has(f.column)||seen.has(f.column)||f.code!=='WordPress.Security.NonceVerification.Recommended'||f.severity!=='WARNING'||f.disposition!=='context_justified_read_only_tab_navigation'||f.fixTaskId!==null||f.verificationTaskId!==currentLedgerId||typeof f.message!=='string'||!f.sourceTrace||!f.sourceAndRisk)fail('Unreviewed current finding');
    seen.add(f.column);
    const row={path:f.shippedZipPath,line:f.line,column:f.column,code:f.code,message:f.message,severity:f.severity,policy:'allow'};
    const original=report.get(key(row));
    if(!original||original.message!==row.message||original.severity!==row.severity)fail(`Current ledger/report mismatch: ${key(row)}`);
    rows.push(row);
  }
  return rows;
}
function ownerApproved215Rows() {
  const manifestPath = path.join(root, 'docs/evidence', ownerApproved215Id, 'approved-findings.json');
  const bytes = fs.readFileSync(manifestPath);
  if (sha(bytes) !== ownerApproved215Sha256) fail('Owner-approved 215 manifest hash drift');
  const manifest = JSON.parse(bytes.toString('utf8'));
  if (
    manifest.schema !== 1 ||
    manifest.approvalId !== ownerApproved215Id ||
    manifest.referenceTableSha256 !== ownerApproved215RefTableSha256 ||
    manifest.rawReportSha256 !== ownerApproved215RawReportSha256 ||
    manifest.count !== 215 ||
    !Array.isArray(manifest.findings) ||
    manifest.findings.length !== 215
  ) fail('Malformed owner-approved 215 manifest');
  const seenIds = new Set();
  const seenKeys = new Set();
  const counts = {};
  const rows = [];
  for (const f of manifest.findings) {
    if (
      !f ||
      typeof f.id !== 'string' || !f.id ||
      typeof f.groupId !== 'string' || !own(ownerApproved215GroupCounts, f.groupId) ||
      typeof f.path !== 'string' || !f.path || f.path.includes('\\') || f.path.startsWith('/') || f.path.includes('..') || /(^|\/)tests?\//.test(f.path) ||
      !Number.isInteger(f.line) || f.line < 0 ||
      !Number.isInteger(f.column) || f.column < 0 ||
      typeof f.code !== 'string' || !f.code ||
      typeof f.message !== 'string' || !f.message ||
      !['ERROR', 'WARNING'].includes(f.severity) ||
      f.policy !== 'allow' ||
      typeof f.sourcePath !== 'string' || !f.sourcePath ||
      typeof f.reason !== 'string' || !f.reason ||
      typeof f.evidenceLink !== 'string' || !f.evidenceLink
    ) fail(`Malformed owner-approved finding: ${f && f.id}`);
    if (seenIds.has(f.id)) fail(`Duplicate owner-approved id: ${f.id}`);
    seenIds.add(f.id);
    const k = key(f);
    if (seenKeys.has(k)) fail(`Duplicate owner-approved key: ${k}`);
    seenKeys.add(k);
    counts[f.groupId] = (counts[f.groupId] || 0) + 1;
    rows.push({ path: f.path, line: f.line, column: f.column, code: f.code, message: f.message, severity: f.severity, policy: 'allow' });
  }
  for (const [grp, expected] of Object.entries(ownerApproved215GroupCounts)) {
    if ((counts[grp] || 0) !== expected) fail(`Owner-approved group count mismatch: ${grp}`);
  }
  return rows;
}
function loadApprovedManifest(approvalId, expectedSha256, expectedCount, groupCounts, label) {
  const manifestPath = path.join(root, 'docs/evidence', approvalId, 'approved-findings.json');
  const bytes = fs.readFileSync(manifestPath);
  if (sha(bytes) !== expectedSha256) fail(`${label} manifest hash drift`);
  const manifest = JSON.parse(bytes.toString('utf8'));
  if (
    manifest.schema !== 1 ||
    manifest.approvalId !== approvalId ||
    manifest.count !== expectedCount ||
    !Array.isArray(manifest.findings) ||
    manifest.findings.length !== expectedCount
  ) fail(`Malformed ${label} manifest`);
  const seenIds = new Set();
  const seenKeys = new Set();
  const counts = {};
  const rows = [];
  for (const f of manifest.findings) {
    if (
      !f ||
      typeof f.id !== 'string' || !f.id ||
      typeof f.groupId !== 'string' || !own(groupCounts, f.groupId) ||
      typeof f.path !== 'string' || !f.path || f.path.includes('\\') || f.path.startsWith('/') || f.path.includes('..') || /(^|\/)tests?\//.test(f.path) ||
      !Number.isInteger(f.line) || f.line < 0 ||
      !Number.isInteger(f.column) || f.column < 0 ||
      typeof f.code !== 'string' || !f.code ||
      typeof f.message !== 'string' || !f.message ||
      !['ERROR', 'WARNING'].includes(f.severity) ||
      f.policy !== 'allow' ||
      typeof f.sourcePath !== 'string' || !f.sourcePath ||
      typeof f.reason !== 'string' || !f.reason ||
      typeof f.evidenceLink !== 'string' || !f.evidenceLink
    ) fail(`Malformed ${label} finding: ${f && f.id}`);
    if (seenIds.has(f.id)) fail(`Duplicate ${label} id: ${f.id}`);
    seenIds.add(f.id);
    const k = key(f);
    if (seenKeys.has(k)) fail(`Duplicate ${label} key: ${k}`);
    seenKeys.add(k);
    counts[f.groupId] = (counts[f.groupId] || 0) + 1;
    rows.push({ path: f.path, line: f.line, column: f.column, code: f.code, message: f.message, severity: f.severity, policy: 'allow' });
  }
  for (const [grp, expected] of Object.entries(groupCounts)) {
    if ((counts[grp] || 0) !== expected) fail(`${label} group count mismatch: ${grp}`);
  }
  return rows;
}
function clinicApproved11Rows() {
  return loadApprovedManifest(clinicApproved11Id, clinicApproved11Sha256, 11, clinicApproved11GroupCounts, 'Clinic-approved 11');
}
function migApproved29Rows() {
  return loadApprovedManifest(migApproved29Id, migApproved29Sha256, 29, migApproved29GroupCounts, 'Migration-approved 29');
}
function wpCompatApproved12Rows() {
  return loadApprovedManifest(wpCompatApproved12Id, wpCompatApproved12Sha256, 12, wpCompatApproved12GroupCounts, 'WP-compat-approved 12');
}
function slowQueryApproved35Rows() {
  return loadApprovedManifest(slowQueryApproved35Id, slowQueryApproved35Sha256, 35, slowQueryApproved35GroupCounts, 'SlowQuery-approved 35');
}
function args(argv){const out={};for(let i=0;i<argv.length;i++){const a=argv[i];if(a==='--generate'){out.generate=true;continue;}if(!['--report','--scanner-version','--action-ref','--wp-version','--baseline'].includes(a)||!argv[i+1])fail(`Unknown or missing argument: ${a}`);out[a.slice(2)]=argv[++i];}return out;}
function main(){
  const opts=args(process.argv.slice(2));
  const {rows,hashes}=ledgerRows();
  const pinned=comparePinned(rows);
  const currentApproved=currentApprovedRows();
  const ownerApproved=ownerApproved215Rows();
  const clinicApproved=clinicApproved11Rows();
  const migApproved=migApproved29Rows();
  const wpCompatApproved=wpCompatApproved12Rows();
  const slowQueryApproved=slowQueryApproved35Rows();
  if(opts.generate){
    if(Object.keys(opts).length!==1)fail('Generate takes no other arguments');
    const baseline={schema:1,scannerVersion,actionRef,wpVersion,pinnedReportSha256:reportSha256,ledgerHashes:hashes,
      findings:rows.map(row=>({...row,message:pinned.get(key(row)).message}))};
    fs.writeFileSync(baselinePath,JSON.stringify(baseline,null,2)+'\n');
    console.log(`Generated exact baseline: ${rows.length} reviewed, ${rows.filter(x=>x.policy==='must_disappear').length} must disappear`);
    return;
  }
  if(!opts.report||!opts['scanner-version']||!opts['action-ref']||!opts['wp-version'])fail('Report and pinned scanner/action/WP versions are required');
  const baseline=JSON.parse(fs.readFileSync(opts.baseline||baselinePath));
  if(baseline.schema!==1||baseline.scannerVersion!==scannerVersion||baseline.actionRef!==actionRef||baseline.wpVersion!==wpVersion||baseline.pinnedReportSha256!==reportSha256||!Array.isArray(baseline.findings)||baseline.findings.length!==315)fail('Malformed or drifted baseline');
  if(opts['scanner-version']!==scannerVersion||opts['action-ref']!==actionRef||opts['wp-version']!==wpVersion)fail('Scanner/action/WordPress version drift');
  if(JSON.stringify(baseline.ledgerHashes)!==JSON.stringify(hashes))fail('Ledger hash drift');
  const canonical=rows.map(row=>({...row,message:pinned.get(key(row)).message}));
  if(JSON.stringify(baseline.findings)!==JSON.stringify(canonical))fail('Baseline/ledger drift');
  const data=fs.readFileSync(opts.report);
  if(!data.length)fail('Empty Plugin Check report');
  const actual=parseReport(data);
  const historicalKeys=new Set(baseline.findings.map(x=>key(x)));
  const currentKeys=new Set(currentApproved.map(x=>key(x)));
  const ownerKeys=new Set(ownerApproved.map(x=>key(x)));
  const clinicKeys=new Set(clinicApproved.map(x=>key(x)));
  const migKeys=new Set(migApproved.map(x=>key(x)));
  const wpCompatKeys=new Set(wpCompatApproved.map(x=>key(x)));
  const slowQueryKeys=new Set(slowQueryApproved.map(x=>key(x)));
  const allowed=new Map(baseline.findings.map(x=>[key(x),x]));
  for(const row of currentApproved){if(allowed.has(key(row)))fail(`Duplicate reviewed finding: ${key(row)}`);allowed.set(key(row),row);}
  for(const row of ownerApproved){if(allowed.has(key(row)))fail(`Duplicate owner-approved finding: ${key(row)}`);allowed.set(key(row),row);}
  for(const row of clinicApproved){if(allowed.has(key(row)))fail(`Duplicate clinic-approved finding: ${key(row)}`);allowed.set(key(row),row);}
  for(const row of migApproved){if(allowed.has(key(row)))fail(`Duplicate migration-approved finding: ${key(row)}`);allowed.set(key(row),row);}
  for(const row of wpCompatApproved){if(allowed.has(key(row)))fail(`Duplicate wp-compat-approved finding: ${key(row)}`);allowed.set(key(row),row);}
  for(const row of slowQueryApproved){if(allowed.has(key(row)))fail(`Duplicate slow-query-approved finding: ${key(row)}`);allowed.set(key(row),row);}
  const problems=[];
  let matchedHistorical=0, matchedCurrent=0, matchedOwner=0, matchedClinic=0, matchedMig=0, matchedWpCompat=0, matchedSlowQuery=0;
  for(const row of actual){
    const k=key(row);
    const known=allowed.get(k);
    if(!known)problems.push(`New finding: ${k}`);
    else if(known.message!==row.message||known.severity!==row.severity)problems.push(`Changed finding: ${k}`);
    else if(known.policy!=='allow')problems.push(`Previously fixed finding remains: ${k}`);
    else if(historicalKeys.has(k))matchedHistorical++;
    else if(currentKeys.has(k))matchedCurrent++;
    else if(ownerKeys.has(k))matchedOwner++;
    else if(clinicKeys.has(k))matchedClinic++;
    else if(migKeys.has(k))matchedMig++;
    else if(wpCompatKeys.has(k))matchedWpCompat++;
    else if(slowQueryKeys.has(k))matchedSlowQuery++;
  }
  if(problems.length)fail(`outOfPolicy=${problems.length} (matchedHistorical=${matchedHistorical}, matchedCurrent=${matchedCurrent}, matchedOwner215=${matchedOwner}, matchedClinic11=${matchedClinic}, matchedMig29=${matchedMig}, matchedWpCompat12=${matchedWpCompat}, matchedSlowQuery35=${matchedSlowQuery})\n`+problems.slice(0,20).join('\n')+(problems.length>20?`\n... ${problems.length-20} more`:''));
  const totalReviewed=rows.length+currentApproved.length+ownerApproved.length+clinicApproved.length+migApproved.length+wpCompatApproved.length+slowQueryApproved.length;
  console.log(`PASS Plugin Check exact baseline: actual=${actual.length} reviewed=${totalReviewed} historical=${matchedHistorical} current=${matchedCurrent} owner215=${matchedOwner} clinic11=${matchedClinic} mig29=${matchedMig} wpCompat12=${matchedWpCompat} slowQuery35=${matchedSlowQuery} resolved=${totalReviewed-actual.length}`);
}
try{main();}catch(error){console.error(`FAIL Plugin Check baseline: ${error.message}`);process.exitCode=1;}
