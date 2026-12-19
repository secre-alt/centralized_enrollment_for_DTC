"""Preserve synthetic browser evidence and executed probe sources; never copy sessions."""
import argparse
import collections
from datetime import datetime, timezone
import hashlib
import json
from pathlib import Path
import re
import shutil

args = argparse.ArgumentParser()
args.add_argument('source')
args.add_argument('name')
args.add_argument('--snapshot-probe', action='store_true')
options = args.parse_args()
root = Path(__file__).resolve().parents[6]
out = root / 'docs/finalization/evidence/phase2/start'
source = (root / options.source).resolve()
assert source.is_relative_to(root / 'storage/framework/testing') and source.is_dir()
assert re.fullmatch(r'[a-z0-9-]+', options.name)
target = (out / 'browser-artifacts' / options.name).resolve()
assert target.is_relative_to(out)
target.mkdir(parents=True, exist_ok=True)

def digest(path):
    return hashlib.sha256(path.read_bytes()).hexdigest()

copied = []
def copy(path, destination):
    if destination.exists():
        assert digest(destination) == digest(path), f'Preserve differing existing evidence: {destination}'
    else:
        shutil.copy2(path, destination)
    copied.append({'file': destination.name, 'bytes': path.stat().st_size, 'sha256': digest(destination)})

names = {'browser.out', 'browser.err', 'results.json', 'viewport-results.json',
         'browser-environment.json', 'accessibility-results.json', 'interleaved-poll.json',
         'feedback-proof.json', 'database-proof.json'}
for path in source.iterdir():
    if path.is_file() and (path.suffix == '.png' or path.name in names):
        copy(path, target / path.name)
assert (target / 'browser.out').is_file()
assert (target / 'browser.err').is_file()

assertion_lines = {}
if options.snapshot_probe:
    snapshot = target / 'executed-sources'
    snapshot.mkdir(exist_ok=True)
    for original, probe in [
        (root / 'tests/browser/entrance-examination.cjs', out / 'tools/examination-poll-probe.cjs'),
        (root / 'tests/browser/EntranceExaminationBrowserTest.php', out / 'tools/Batch0ExaminationPollProbeTest.php')
    ]:
        def assertions(path):
            return collections.Counter(line.strip() for line in path.read_text(encoding='utf-8').splitlines()
                                       if 'assert.' in line or 'expect(' in line or '$this->assert' in line)
        missing = assertions(original) - assertions(probe)
        assert not missing, missing
        assertion_lines[original.name] = {'source_lines_retained': True,
            'limit': 'Source-line presence is not runtime branch coverage; focused transport mode omits the duplicate viewport loop.'}
        copy(probe, snapshot / probe.name)

geometry = target / 'results.json'
if not geometry.exists():
    geometry = target / 'viewport-results.json'
states = json.loads(geometry.read_text()) if geometry.exists() else []
axe = target / 'accessibility-results.json'
scans = json.loads(axe.read_text()) if axe.exists() else []
result = {'date_utc': datetime.now(timezone.utc).isoformat(), 'source': str(source.relative_to(root)),
          'archive': str(target.relative_to(root)), 'files': copied,
          'png_count': sum(p['file'].endswith('.png') for p in copied),
          'viewport_results': len(states), 'exported_axe_scans': len(scans),
          'axe_rule_occurrences': dict(collections.Counter(v['id'] for s in scans for v in s['violations'])),
          'copied_assertion_lines': assertion_lines,
          'excluded': 'Session files, credentials, uploads, and server request logs.'}
(target / 'artifact-manifest.json').write_text(json.dumps(result, indent=2), encoding='utf-8')
print(json.dumps({k: v for k, v in result.items() if k != 'files'}, indent=2))
