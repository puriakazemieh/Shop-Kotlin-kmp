/**
 * Isolated Negative Tests for P02-T06 (runs inside D:\Temp\p02-clean-95fd1443\repo — NEVER touches main repo!)
 *   1. Tampered SHA-256 checksum in gradle/verification-metadata.xml
 *   2. Tampered version in gradle/dependency-locks/core-common.lockfile
 */
const { spawnSync } = require('child_process');
const fs = require('fs');
const path = require('path');

const CLONE = 'D:\\Temp\\p02-clean-95fd1443\\repo';
const OUT = path.join(__dirname, 't06_negative_tests.json');
const report = { date: new Date().toISOString(), clone: CLONE, note: 'Runs inside isolated clone using existing host GRADLE_USER_HOME because empty GRADLE_USER_HOME could not download gradle-8.14.3-all.zip (redirect stall). Main repo files untouched.', tests: {} };

function runGradle(args) {
  const res = spawnSync('.\\gradlew.bat', args, { cwd: CLONE, encoding: 'utf-8', shell: true, maxBuffer: 64 * 1024 * 1024 });
  return { status: res.status, output: ((res.stdout || '') + '\n' + (res.stderr || '')).trim() };
}

// Test A: Tampered verification-metadata.xml checksum
{
  const xmlPath = path.join(CLONE, 'gradle', 'verification-metadata.xml');
  const orig = fs.readFileSync(xmlPath, 'utf-8');
  const target = '5ca175b38df331fd64155b35cd8cae1251fa9ee369709b36d42e0a288ccce3fd';
  const tampered = '0000000000000000000000000000000000000000000000000000000000000000';
  try {
    fs.writeFileSync(xmlPath, orig.replace(target, tampered), 'utf-8');
    const r = runGradle(['--offline', ':core:common:compileKotlinJvm', '--no-daemon']);
    const matched = r.output.includes('Dependency verification failed') || r.output.includes('failed verification');
    report.tests.negativeVerificationMetadata = {
      exitCode: r.status,
      detectedExplicitError: matched,
      pass: r.status !== 0 && matched,
      snippet: r.output.split(/\r?\n/).filter(l => /verification|checksum|FAILED|expected/i.test(l)).slice(0, 15).join('\n')
    };
    console.log(`[${report.tests.negativeVerificationMetadata.pass ? 'PASS' : 'FAIL'}] negativeVerificationMetadata (exit=${r.status}, matched=${matched})`);
  } finally {
    fs.writeFileSync(xmlPath, orig, 'utf-8');
  }
}

// Test B: Tampered lockfile version
{
  const lockPath = path.join(CLONE, 'gradle', 'dependency-locks', 'core-common.lockfile');
  const orig = fs.readFileSync(lockPath, 'utf-8');
  const target = 'androidx.compose.runtime:runtime-desktop:1.10.0=jvmCompileClasspath';
  const tampered = 'androidx.compose.runtime:runtime-desktop:99.99.99=jvmCompileClasspath';
  try {
    fs.writeFileSync(lockPath, orig.replace(target, tampered), 'utf-8');
    const r = runGradle(['--offline', ':core:common:compileKotlinJvm', '--no-daemon']);
    const matched = /lock state out of date|Dependency lock state|Did not resolve|lockfile/i.test(r.output);
    report.tests.negativeLockfile = {
      exitCode: r.status,
      detectedExplicitError: matched,
      pass: r.status !== 0 && matched,
      snippet: r.output.split(/\r?\n/).filter(l => /lock|resolve|FAILED|99\.99\.99/i.test(l)).slice(0, 15).join('\n')
    };
    console.log(`[${report.tests.negativeLockfile.pass ? 'PASS' : 'FAIL'}] negativeLockfile (exit=${r.status}, matched=${matched})`);
  } finally {
    fs.writeFileSync(lockPath, orig, 'utf-8');
  }
}

fs.writeFileSync(OUT, JSON.stringify(report, null, 2), 'utf-8');
console.log('Saved:', OUT);
const ok = report.tests.negativeVerificationMetadata.pass && report.tests.negativeLockfile.pass;
process.exit(ok ? 0 : 1);
