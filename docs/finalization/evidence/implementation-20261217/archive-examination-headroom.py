"""Preserve redacted examination evidence; never copy access URLs or sessions."""
import hashlib
import json
from pathlib import Path
import shutil

out = Path(__file__).resolve().parent
root = out.parents[3]
label = 'batch-1-examination-browser-headroom'
gate = json.loads((out / (label + '.json')).read_text(encoding='utf-8'))
assert gate['status'] == 'PASS' and gate['candidate_unchanged_during_execution'] and gate['uninterrupted_sampling']
source = root / 'storage/framework/testing/exam-browser-1d4d14d47ae6'
results = json.loads((source / 'results.json').read_text(encoding='utf-8'))
assert len(results) == 140
destination = out / 'browser-artifacts' / label
assert not destination.exists()
destination.mkdir()
files = []
allowed = {'results.json', 'viewport-progress.json', 'browser-events.jsonl', 'session-events.jsonl', 'browser.out', 'browser.err'}
for path in source.iterdir():
    if path.is_file() and (path.suffix == '.png' or path.name in allowed):
        data = path.read_bytes()
        shutil.copyfile(path, destination / path.name)
        files.append(dict(file=path.name, bytes=len(data), sha256=hashlib.sha256(data).hexdigest()))
assert sum(row['file'].endswith('.png') for row in files) == 140
(out / (label + '-artifacts.json')).write_text(json.dumps(dict(run=label, files=files,
    coverage='Original 140 full-shell viewport/theme checks, public booking, staff approval, validation, settings, Registrar session save, Escape/focus and saved-record assertions.',
    limits='Original widths 320/390/768/1440 with additional 1545/1562 states; not the final six-width matrix, WCAG conformance, cross-browser acceptance or institutional UAT.',
    privacy='Session directories, uploads, HTTP server logs and environment variables excluded; trace sources redact access tokens and omit query strings.'), indent=2), encoding='utf-8')
print('PASS: 140 original examination checks/screenshots archived with redacted traces.')
