"""Archive allowlisted synthetic browser evidence, excluding sessions, uploads and HTTP logs."""
import hashlib
import json
import re
import shutil
import sys
from pathlib import Path

out = Path(__file__).resolve().parent
root = out.parents[3]
label, name = sys.argv[1:]
assert re.fullmatch(r'[a-z0-9-]+', label)
assert re.fullmatch(r'shared-accessibility-[a-f0-9]+', name)
gate = json.loads((out/(label+'.json')).read_text(encoding='utf-8'))
assert gate['status'] != 'RUNNING' and gate['candidate_unchanged_during_execution']
source = root/'storage/framework/testing'/name
results = json.loads((source/'results.json').read_text(encoding='utf-8'))
destination = out/'browser-artifacts'/label
assert not destination.exists()
destination.mkdir(parents=True)
manifest = []
for file in source.iterdir():
    if file.is_file() and (file.suffix == '.png' or file.name.endswith('-axe.json') or file.name in ['results.json', 'browser.out', 'browser.err']):
        shutil.copyfile(file, destination/file.name)
        manifest.append({'file': file.name, 'sha256': hashlib.sha256(file.read_bytes()).hexdigest(), 'bytes': file.stat().st_size})
png = sum(item['file'].endswith('.png') for item in manifest)
axe = sum(item['file'].endswith('-axe.json') for item in manifest)
assert png == axe == len(results['states'])
record = {'label': label, 'fixture': name, 'states': len(results['states']), 'defects': len(results['defects']),
          'screenshots': png, 'raw_axe_scans': axe, 'excluded': ['sessions', 'uploads', 'server.out', 'server.err'], 'files': manifest}
(out/(label+'-artifacts.json')).write_text(json.dumps(record, indent=2), encoding='utf-8')
print(json.dumps({k:v for k,v in record.items() if k != 'files'}, indent=2))
