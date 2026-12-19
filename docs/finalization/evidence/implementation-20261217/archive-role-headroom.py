"""Archive only inspected public browser artifacts from the completed role gate."""
import hashlib
import json
from pathlib import Path
import shutil

out = Path(__file__).resolve().parent
root = out.parents[3]
label = 'batch-1-roles-headroom-recheck'
gate = json.loads((out / (label + '.json')).read_text(encoding='utf-8'))
assert gate['status'] == 'PASS' and gate['candidate_unchanged_during_execution']
assert gate['uninterrupted_sampling']
source = root / 'storage/framework/testing/browser-flow-7d013c668f0b'
results = json.loads((source / 'role-pages-results.json').read_text(encoding='utf-8'))
assert len(results['results']) == 60 and len(results['boundaries']) == 4
assert {row['role'] for row in results['results']} == {'admin', 'registrar', 'cashier', 'student', 'alumni', 'new_applicant'}
assert results['errors'] == []
assert not [row for row in results['requests'] if not row.get('cancelled')]
destination = out / 'browser-artifacts' / label
assert not destination.exists()
destination.mkdir()
files = []
for path in source.iterdir():
    if path.is_file() and (path.suffix == '.png' or path.name in ['role-pages-results.json', 'browser.out', 'browser.err']):
        data = path.read_bytes()
        shutil.copyfile(path, destination / path.name)
        files.append(dict(file=path.name, bytes=len(data), sha256=hashlib.sha256(data).hexdigest()))
assert sum(row['file'].endswith('.png') for row in files) == 60
(out / (label + '-artifacts.json')).write_text(json.dumps(dict(run=label, files=files,
    coverage='60 local authenticated checks, light 1366px/dark 390px; 1 guest CSRF 419 and 3 portal staff-boundary 403 checks. Not all routes, all widths, cross-browser or institutional UAT.',
    cause_limit='Passing after improved measured headroom does not establish the exclusive cause of either retained startup failure.'), indent=2), encoding='utf-8')
print('PASS: 60 screenshots/checks and four boundaries preserved; sensitive fixture/session files excluded.')
