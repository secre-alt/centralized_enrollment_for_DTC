"""Archive allowlisted synthetic evidence, excluding cookies, session files and request logs."""
import hashlib
import json
import shutil
import sys
from pathlib import Path

out = Path(__file__).resolve().parent
root = out.parents[4]
mode, label = sys.argv[1:]
source = Path(json.loads((out / f'latest-{mode}.json').read_text())['directory']).resolve()
assert source.is_relative_to(root / 'storage/framework/testing')
target = out / 'browser-artifacts' / label
assert not target.exists(), 'Never overwrite evidence from an earlier attempt.'
target.mkdir(parents=True)
allowed = {'probe-results.json','session-events.jsonl','database-proof.json','results.json','viewport-progress.json','browser.out','browser.err'}
for p in source.iterdir():
    if p.is_file() and (p.name in allowed or p.suffix == '.png' or (p.name.startswith('axe-') and p.suffix == '.json')):
        shutil.copyfile(p,target / p.name)
for name in ['ClosureBrowserTest.php','router.php','journey.cjs' if mode == 'journey' else 'probe.cjs']:
    original = source / ('executed-fixture.php' if name == 'ClosureBrowserTest.php' else 'executed-probe.cjs')
    if label == 'poll-1-invalid' and name != 'router.php' and original.is_file():
        shutil.copyfile(original, target / name)
    else:
        shutil.copyfile(out / name,target / name)
manifest = []
for p in target.iterdir():
    with p.open('rb') as handle:
        manifest.append({'file':p.name,'bytes':p.stat().st_size,'sha256':hashlib.file_digest(handle,'sha256').hexdigest()})
(target / 'manifest.json').write_text(json.dumps({'source':str(source),'files':manifest,'excluded':'sessions, uploads, tokens, raw server request logs'},indent=2))
print(f'Archived {len(manifest)} evidence files in {label}.')
