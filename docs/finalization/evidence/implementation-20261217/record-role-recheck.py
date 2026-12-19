"""Preserve the inspected second failure and update its current disposition."""
import hashlib
import json
from pathlib import Path
import shutil

out = Path(__file__).resolve().parent
root = out.parents[3]
source = root / 'storage/framework/testing/browser-flow-cd498e5b949b'
destination = out / 'browser-artifacts/batch-1-roles-runtime-recheck'
assert not destination.exists(), 'Keep previous evidence immutable.'
gate = json.loads((out / 'batch-1-roles-runtime-recheck.json').read_text(encoding='utf-8'))
assert gate['status'] == 'FAIL' and gate['candidate_unchanged_during_execution']
results = json.loads((source / 'role-pages-results.json').read_text(encoding='utf-8'))
assert results['results'] == [] and results['boundaries'] == [] and results['requests'] == []
assert 'Maximum execution time of 60 seconds exceeded' in (source / 'server.err').read_text()
destination.mkdir()
files = []
for name in ['browser.out', 'browser.err', 'server.out', 'server.err', 'role-pages-results.json']:
    data = (source / name).read_bytes()
    shutil.copyfile(source / name, destination / name)
    files.append(dict(file=name, bytes=len(data), sha256=hashlib.sha256(data).hexdigest()))
record = dict(run='batch-1-roles-runtime-recheck', status='FAIL', php_tests=1,
    php_assertions=8, browser_checks_completed=0, native_duration='20:12.581',
    php_peak_mib=56, duration_seconds=gate['duration_seconds'],
    maximum_sampling_gap_seconds=gate['maximum_sampling_gap_seconds'],
    candidate_unchanged=True, files=files,
    confirmed_error='HTTP server exceeded explicit 60-second cap during framework bootstrap; original 330-second browser watchdog expired.',
    causality_limit='Severe host resource pressure observed; exclusive cause of bootstrap slowness unestablished.',
    user_response='User will free workstation memory; no applications closed or settings changed by audit.')
(out / 'roles-runtime-recheck-artifacts.json').write_text(json.dumps(record, indent=2), encoding='utf-8')
text = ('The controlled role retry also failed: **1 PHP test / 8 assertions**, native 20:12.581, '
    '56 MiB PHP peak, zero page/boundary checks. The explicit 60-second cap took effect, but '
    'framework bootstrap exceeded it; the original 330-second watchdog expired. Source hashes '
    'matched; sampling stayed uninterrupted (maximum gap 50.569 seconds). '
    '[Archived second failure](evidence/implementation-20261217/roles-runtime-recheck-artifacts.json). '
    'The user has offered to free workstation memory. Fresh readings now show 935-1,075 MiB '
    'available physical memory and 10-16% sampled CPU, a material change from the failed runs. '
    'A fresh role retry will retain the same limits and assertions. Both failures remain evidence; '
    'exclusive causality is unestablished. Batch 1 browser acceptance remains pending; no later '
    'application batch has started. The helper database, user applications and operational settings '
    'have not been restarted or changed by this audit.')
for name in ['master-audit-report.md', 'implementation-plan.md', 'regression-test-matrix.md',
    'production-readiness-checklist.md', 'implementation-progress.md', 'change-log.md',
    'regression-verification-report.md', 'remaining-findings.md']:
    path = root / 'docs/finalization' / name
    original = path.read_text(encoding='utf-8')
    marker = '<!-- IMPLEMENTATION-20261217-END -->'
    assert original.count(marker) == 1
    path.write_text(original.replace(marker, text + '\n\n' + marker), encoding='utf-8')
local = text.replace('evidence/implementation-20261217/', '')
for name in ['batch-1-report.md', 'browser-environment-blocker.md']:
    with (out / name).open('a', encoding='utf-8') as stream:
        stream.write('\n\n## Second role failure and improved observed headroom\n\n' + local + '\n')
print('Archived five inspected files; current reports retain both failures and pending browser acceptance.')
