"""Recheck the initial file inventory against the reviewed Batch 1 allowlist."""
import hashlib
import json
from pathlib import Path
from datetime import datetime, timezone

out = Path(__file__).resolve().parent
root = out.parents[3]
destination = out / 'batch-1-expanded-preservation-20261218.json'
assert not destination.exists(), 'Preserve prior observations.'
starting = json.loads((out / 'starting-checkpoint.json').read_text(encoding='utf-8'))
previous = json.loads((out / 'batch-1-preservation-qualified-20261218.json').read_text(encoding='utf-8'))
allowed = set(previous['existing_changes_allowlist']) | {'tests/browser/AdmissionEnrollmentBrowserTest.php'}
changed, missing = [], []
for row in starting['files']:
    path = root / row['path']
    if not path.is_file():
        missing.append(row['path'])
    elif hashlib.sha256(path.read_bytes()).hexdigest() != row['sha256']:
        changed.append(row['path'])
protected = json.loads((out / 'protected-file-observation.json').read_text(encoding='utf-8'))
protected_match = all(hashlib.sha256((root / name).read_bytes()).hexdigest() == value
    for name, value in protected['sha256'].items())
record = dict(recorded_utc=datetime.now(timezone.utc).isoformat(), starting_files=len(starting['files']),
    unchanged_existing_files=len(starting['files']) - len(changed) - len(missing),
    changed_existing_files=sorted(changed), missing_existing_files=missing,
    reviewed_existing_changes_allowlist=sorted(allowed), unexpected_changes=sorted(set(changed) - allowed),
    ignored_environment_files_match_later_observation=protected_match,
    environment_limit='Environment hashes are a later observation, not the initial checkpoint; contents not archived.',
    status='PASS' if not missing and set(changed) == allowed and protected_match else 'FAIL',
    limitation='Existing-file preservation proof, not full regression, staging or acceptance. New source/test inventory is reviewed separately.')
destination.write_text(json.dumps(record, indent=2), encoding='utf-8')
assert record['status'] == 'PASS', 'Unexpected preservation difference; inspect before proceeding.'
print(json.dumps({key:record[key] for key in ['status', 'starting_files', 'unchanged_existing_files', 'missing_existing_files', 'unexpected_changes']}))
