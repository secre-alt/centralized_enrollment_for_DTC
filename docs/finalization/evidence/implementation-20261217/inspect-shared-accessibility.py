"""Summarize the current authenticated accessibility fixture without touching its database."""
import json
from collections import Counter
from pathlib import Path

root = Path(__file__).resolve().parents[4]
directories = sorted((root/'storage/framework/testing').glob('shared-accessibility-*'), key=lambda p: p.stat().st_mtime)
assert directories, 'No shared accessibility fixture exists.'
directory = directories[-1]
print(directory)
for name in ['browser.err', 'browser.out']:
    file = directory/name
    if file.exists():
        print(name, file.read_text(encoding='utf-8', errors='replace')[-1800:])
file = directory/'results.json'
if file.exists():
    data = json.loads(file.read_text(encoding='utf-8'))
    print(json.dumps({'states': len(data['states']), 'last': data['states'][-1:] ,
        'defect_counts': dict(Counter(d['name'] for d in data['defects'])),
        'errors': data['errors']}, indent=2))
