"""Reproducible inventory of tracked Spring source. No application properties or credentials emitted."""
from pathlib import Path
import re,sys,subprocess,collections
root=Path(sys.argv[1])
def git(*args):
    return subprocess.check_output(['git','-C',str(root),*args],text=True).strip()
ref=git('rev-parse',sys.argv[2] if len(sys.argv)>2 else 'HEAD')
def source(p):
    return git('show',ref+':'+p)
print('revision',ref)
paths=git('ls-tree','-r','--name-only',ref).splitlines()
files=sorted(p for p in paths if p.startswith('src/main/kotlin/') and p.endswith('.kt'))
print('Kotlin sources',len(files))
print('domain\tfiles\tcontrollers\tentities\thandlers')
rows=collections.defaultdict(collections.Counter)
for p in files:
    body=source(p)
    part=p.split('/shop/')[-1].split('/')[0]
    row=rows[part]
    row.update(files=1,controllers=len(re.findall(r'(?m)^\s*@(?:Rest)?Controller\b',body)),
               entities=len(re.findall(r'(?m)^\s*@Entity\b',body)),
               handlers=len(re.findall(r'(?m)^\s*@(?:Get|Post|Put|Patch|Delete)Mapping\b',body)))
for part,row in sorted(rows.items()):
    print(part,*row.values(),sep='\t')
print('total',*[sum(v[k] for v in rows.values()) for k in ['files','controllers','entities','handlers']],sep='\t')
for p in sorted(paths):
    if p.startswith('src/main/resources/db/migration/') and p.endswith('.sql'):
        s=source(p)
        print(p,'create table statements',len(re.findall(r'(?im)^\s*create\s+table\b',s)))
print('Declared dependencies')
for line in source('build.gradle.kts').splitlines():
    if re.match(r'\s*(implementation|runtimeOnly|testImplementation|testRuntimeOnly)\(',line):
        print(line.strip())
