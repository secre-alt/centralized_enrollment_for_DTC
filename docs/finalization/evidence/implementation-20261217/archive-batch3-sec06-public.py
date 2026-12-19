"""Preserve completed live UI evidence without copying sessions or credentials."""
import hashlib
import json
from pathlib import Path
import shutil

out = Path(__file__).resolve().parent
root = out.parents[3]
label = 'batch-3-sec06-retry-public-feedback'
gate = json.loads((out / (label + '.json')).read_text(encoding='utf-8'))
assert gate['status'] == 'PASS' and gate['candidate_unchanged_during_execution'] and gate['uninterrupted_sampling']
source = root / 'storage/framework/testing/public-feedback-bd782ea56c27'
results = json.loads((source / 'results.json').read_text(encoding='utf-8'))
assert len(results['keyboard']) == 24 and len(results['feedback']) == 36
assert results['authentication_completed'] and results['errors'] == []
assert all(row['contrast']['ratio'] >= 4.5 for row in results['feedback'])
destination = out / 'browser-artifacts' / label
assert not destination.exists()
destination.mkdir()
files = []
violations = {}
for path in source.iterdir():
    if path.is_file() and (path.suffix == '.png' or path.name.endswith('-axe.json') or path.name in ['results.json', 'browser.out', 'browser.err']):
        data = path.read_bytes()
        shutil.copyfile(path, destination / path.name)
        files.append(dict(file=path.name, bytes=len(data), sha256=hashlib.sha256(data).hexdigest()))
        if path.name.endswith('-axe.json'):
            scan = json.loads(data)
            for rule in scan['violations']:
                violations.setdefault(rule['id'], []).append(path.name)
assert sum(row['file'].endswith('.png') for row in files) == 60
assert sum(row['file'].endswith('-axe.json') for row in files) == 36
record = dict(run=label, files=files, keyboard_states=24, feedback_states=36,
    minimum_contrast_by_surface={surface:min(row['contrast']['ratio'] for row in results['feedback'] if row['surface'] == surface) for surface in ['inline','modal','toast']},
    raw_axe_rule_violations=violations,
    limitation='Actual local HTTP/Edge/synthetic data; all six requested widths and both themes. Unrelated raw axe findings remain open, not a whole-site WCAG, cross-engine or assistive-technology acceptance.',
    excluded='HTTP server logs, session directories, uploads and environment variables.')
(out / (label + '-artifacts.json')).write_text(json.dumps(record, indent=2), encoding='utf-8')
print(json.dumps({key:record[key] for key in ['keyboard_states','feedback_states','minimum_contrast_by_surface','raw_axe_rule_violations']}))
