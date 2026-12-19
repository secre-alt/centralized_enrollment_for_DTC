"""Account for all starting files and the narrowly reviewed Batch 2b source changes."""
import hashlib
import json
from datetime import datetime, timezone
from pathlib import Path

out = Path(__file__).resolve().parent
root = out.parents[3]
target = out/'batch-2b-candidate-preservation.json'
assert not target.exists()
starting = json.loads((out/'starting-checkpoint.json').read_text(encoding='utf-8'))
previous = json.loads((out/'batch-2-local-qualification.json').read_text(encoding='utf-8'))
allowed = set(previous['preservation']['reviewed_changed_existing_files'])
review = json.loads((out/'batch-2b-final-candidate-source-review.json').read_text(encoding='utf-8'))
allowed.update(row['file'] for row in review['changed'])
changed, missing, unexpected = [], [], []
for row in starting['files']:
    path = root/row['path']
    if not path.is_file():
        missing.append(row['path'])
    elif hashlib.sha256(path.read_bytes()).hexdigest() != row['sha256']:
        changed.append(row['path'])
        if row['path'] not in allowed:
            unexpected.append(row['path'])
protected = json.loads((out/'protected-file-observation.json').read_text(encoding='utf-8'))
environment_matches = all(hashlib.sha256((root/name).read_bytes()).hexdigest() == digest
                          for name, digest in protected['sha256'].items())
record = {'utc': datetime.now(timezone.utc).isoformat(), 'starting_files': len(starting['files']),
    'unchanged_files': len(starting['files'])-len(changed)-len(missing),
    'reviewed_changed_existing_files': changed, 'missing_files': missing, 'unexpected_changes': unexpected,
    'environment_matches_later_observation': environment_matches,
    'limit': 'Preservation check only; not regression acceptance or an invented initial environment checkpoint.'}
target.write_text(json.dumps(record, indent=2), encoding='utf-8')
assert not missing and not unexpected and environment_matches, record
print(json.dumps({k:v for k,v in record.items() if k != 'reviewed_changed_existing_files'}, indent=2))
