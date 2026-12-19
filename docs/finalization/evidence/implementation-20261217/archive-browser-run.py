"""Archive the two existing workflow harness formats without session material."""
import hashlib
import json
from pathlib import Path
import shutil
import sys

out = Path(__file__).resolve().parent
root = out.parents[3]
label, directory, kind = sys.argv[1:]
assert label.replace('-', '').isalnum()
assert kind in ['roles', 'examination']
gate = json.loads((out / (label + '.json')).read_text(encoding='utf-8'))
assert gate['status'] == 'PASS' and gate['candidate_unchanged_during_execution'] and gate['uninterrupted_sampling']
source = root / 'storage/framework/testing' / directory
assert source.resolve().parent == (root / 'storage/framework/testing').resolve()
assert directory.startswith('browser-flow-' if kind == 'roles' else 'exam-browser-')
allowed = {'browser.out', 'browser.err'}
if kind == 'roles':
    results = json.loads((source / 'role-pages-results.json').read_text(encoding='utf-8'))
    assert len(results['results']) == 60 and len(results['boundaries']) == 4 and results['errors'] == []
    assert {row['role'] for row in results['results']} == {'admin','registrar','cashier','student','alumni','new_applicant'}
    assert sorted(row['status'] for row in results['boundaries']) == [403,403,403,419]
    allowed.add('role-pages-results.json')
    count = 60
    coverage = 'Six roles, five pages each, light 1366px/dark 390px; guest CSRF and three portal/staff denials. Not all routes or all widths.'
else:
    results = json.loads((source / 'results.json').read_text(encoding='utf-8'))
    assert len(results) == 140
    allowed |= {'results.json','viewport-progress.json','browser-events.jsonl','session-events.jsonl'}
    count = 140
    coverage = 'Original booking/approval/validation/settings/Registrar-save/keyboard journey; widths 320/390/768/1440 with extra 1545/1562 cases. Not the final six-width matrix.'
destination = out / 'browser-artifacts' / label
assert not destination.exists()
destination.mkdir()
files = []
for path in source.iterdir():
    if path.is_file() and (path.suffix == '.png' or path.name in allowed):
        data = path.read_bytes()
        shutil.copyfile(path, destination / path.name)
        files.append(dict(file=path.name, bytes=len(data), sha256=hashlib.sha256(data).hexdigest()))
assert sum(row['file'].endswith('.png') for row in files) == count
record = dict(run=label, kind=kind, checks=count, files=files, coverage=coverage,
    privacy='HTTP server logs, sessions, uploads and environment variables excluded. Examination trace sources redact access tokens and omit query strings.',
    limits='Synthetic local HTTP/Edge evidence, not staging, whole-site accessibility, cross-engine or institutional acceptance.')
destination = out / (label + '-artifacts.json')
assert not destination.exists()
destination.write_text(json.dumps(record, indent=2), encoding='utf-8')
print(f'PASS: {count} {kind} screenshots/checks archived with hashes.')
