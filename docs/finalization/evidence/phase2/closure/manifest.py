"""Enumerate the closed evidence package and changed reports; verify every recorded digest."""
import hashlib
import json
from pathlib import Path

out = Path(__file__).resolve().parent
base = out.parents[2]
root = out.parents[4]
target = out/'file-manifest.json'
def item(p):
    with p.open('rb') as handle: digest = hashlib.file_digest(handle,'sha256').hexdigest()
    return {'path':p.relative_to(root).as_posix(),'bytes':p.stat().st_size,'sha256':digest}
changed_reports = []
for previous in (out/'prior-reports').glob('*.md'):
    current = base/previous.name
    if item(current)['sha256'] != item(previous)['sha256']: changed_reports.append(current)
assert {p.name for p in changed_reports} == {
    'implementation-progress.md','regression-verification-report.md','change-log.md',
    'remaining-findings.md','regression-test-matrix.md','master-audit-report.md',
    'production-readiness-checklist.md'}
files = [p for p in out.rglob('*') if p.is_file() and p != target]
result = {'scope':'Closure files except this manifest itself, plus seven reports changed since prior-report snapshot. Ignored disposable dependency/runtime directories excluded.',
    'changed_reports':[item(p) for p in sorted(changed_reports)],
    'evidence_files':[item(p) for p in sorted(files)]}
target.write_text(json.dumps(result,indent=2),encoding='utf-8')
for record in result['changed_reports'] + result['evidence_files']:
    assert item(root/record['path']) == record, record['path']
print(json.dumps({'changed_reports':len(changed_reports),'evidence_files':len(files),'all_digests_verified':True}))
