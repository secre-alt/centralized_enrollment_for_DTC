"""Read bounded gate status/log tails without loading the full event log."""
import json
import sys
from pathlib import Path

out = Path(__file__).resolve().parent
label = sys.argv[1]
assert label.replace('-', '').isalnum()
record = json.loads((out / (label + '.json')).read_text(encoding='utf-8'))
keys = ['status', 'exit_code', 'duration_seconds', 'candidate_unchanged_during_execution',
        'maximum_sampling_gap_seconds', 'uninterrupted_sampling']
print(json.dumps({key: record.get(key) for key in keys}))
print(json.dumps(record['samples'][-1]))
for suffix in ['.txt', '-events.txt']:
    path = out / (label + suffix)
    if path.is_file():
        print(path.name)
        with path.open('rb') as stream:
            stream.seek(max(0, stream.seek(0, 2) - 1800))
            print(stream.read().decode('utf-8', errors='replace'))
