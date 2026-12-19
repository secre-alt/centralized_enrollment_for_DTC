"""Review scoped source deltas against the exact pre-batch bytes, including dirty user files."""
import difflib
import hashlib
import json
import sys
from pathlib import Path

out = Path(__file__).resolve().parent
root = out.parents[3]
label = sys.argv[1]
assert label.replace('-', '').isalnum()
destination = out/(label+'-source-review.json')
assert not destination.exists()
originals = out/'batch-2b-originals'
index = json.loads((out/'batch-2b-starting-files.json').read_text(encoding='utf-8'))['files']
index.update(json.loads((out/'batch-2b-additional-originals.json').read_text(encoding='utf-8')))
changes, patch = [], []
for name, metadata in index.items():
    before = (originals/name).read_bytes()
    after = (root/name).read_bytes()
    assert hashlib.sha256(before).hexdigest() == metadata['sha256'], name
    if before != after:
        changes.append({'file': name, 'before_sha256': metadata['sha256'],
            'after_sha256': hashlib.sha256(after).hexdigest()})
        patch.extend(difflib.unified_diff(before.decode('utf-8').splitlines(keepends=True),
            after.decode('utf-8').splitlines(keepends=True), fromfile='before/'+name, tofile='after/'+name))
(out/(label+'-source-review.patch')).write_text(''.join(patch), encoding='utf-8')
destination.write_text(json.dumps({'compared_owners': len(index), 'changed': changes,
    'unchanged_owners': len(index)-len(changes)}, indent=2), encoding='utf-8')
print(json.dumps({'compared_owners': len(index), 'changed': [row['file'] for row in changes]}, indent=2))
