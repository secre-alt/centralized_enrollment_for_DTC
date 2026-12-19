"""Capture this closure's input without changing application files."""
import hashlib
import json
import subprocess
from datetime import datetime, timezone
from pathlib import Path

root = Path(__file__).resolve().parents[5]
out = Path(__file__).resolve().parent
start = out.parent / 'start'
def git(*args):
    return subprocess.check_output(['git', '-c', 'core.fsmonitor=false', *args], cwd=root)
def sha(path):
    with path.open('rb') as handle:
        return hashlib.file_digest(handle, 'sha256').hexdigest()

original = json.loads((start / 'working-tree.json').read_text(encoding='utf-8'))
files = [{'path': item['path'], 'sha256': sha(root / item['path'])} for item in original['files']]
differences = [item['path'] for item, old in zip(files, original['files']) if item['sha256'] != old['sha256']]
assert len(files) == 2529
assert all(p.startswith('docs/finalization/') for p in differences), differences
checkpoint = dict(date_utc=datetime.now(timezone.utc).isoformat(),
    branch=git('branch', '--show-current').decode().strip(), commit=git('rev-parse', 'HEAD').decode().strip(),
    status=git('status', '--short').decode().splitlines(), files=files,
    original_capture_differences=differences,
    lockfiles={p: sha(root / p) for p in ['composer.json','composer.lock','package.json','package-lock.json']})
target = out / 'checkpoint.json'
assert not target.exists(), 'Do not overwrite the closure checkpoint.'
target.write_text(json.dumps(checkpoint, indent=2), encoding='utf-8')
(out / 'staged.patch').write_bytes(git('diff', '--cached', '--binary'))
(out / 'unstaged.patch').write_bytes(git('diff', '--binary'))
(out / 'untracked.txt').write_bytes(git('ls-files', '--others', '--exclude-standard'))
print(json.dumps({k:v for k,v in checkpoint.items() if k not in ['files','status']}, indent=2))
