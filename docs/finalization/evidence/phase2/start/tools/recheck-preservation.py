"""Compare the captured candidate without writing source or database files."""
import hashlib
import json
from datetime import datetime, timezone
from pathlib import Path
import subprocess
import time

root = Path(__file__).resolve().parents[6]
out = root / 'docs/finalization/evidence/phase2/start'
baseline = json.loads((out / 'working-tree.json').read_text(encoding='utf-8'))
assert len(baseline['files']) == 2529
started = time.monotonic()
changed, missing = [], []
for index, item in enumerate(baseline['files']):
    (out / 'preservation-recheck-stage.json').write_text(json.dumps({
        'checked': index, 'reading': item['path'],
        'elapsed_seconds': round(time.monotonic() - started, 2)
    }), encoding='utf-8')
    path = root / item['path']
    assert path.resolve().is_relative_to(root)
    if not path.is_file():
        missing.append(item['path'])
        continue
    digest = hashlib.sha256()
    with path.open('rb') as handle:
        while chunk := handle.read(1024 * 1024):
            digest.update(chunk)
    if digest.hexdigest() != item['sha256']:
        changed.append(item['path'])
    if index % 250 == 0:
        print(f'Checked {index + 1}/2529: {item["path"]}', flush=True)

registered = subprocess.check_output([
    'git', '-c', 'core.fsmonitor=false', 'ls-files', '--cached', '--others',
    '--exclude-standard', '-z'
], cwd=root, timeout=45).decode().split('\0')
known = {item['path'] for item in baseline['files']}
new = [p for p in registered if p and p not in known
       and not p.startswith('docs/finalization/') and not Path(p).name.startswith('.env')]
unexpected = [p for p in changed if not p.startswith('docs/finalization/')]
branch = subprocess.check_output(['git', 'branch', '--show-current'], cwd=root, timeout=15).decode().strip()
commit = subprocess.check_output(['git', 'rev-parse', 'HEAD'], cwd=root, timeout=15).decode().strip()
status = subprocess.check_output(['git', '-c', 'core.fsmonitor=false', 'status', '--short'],
                                 cwd=root, timeout=30).decode().splitlines()
same_identity = branch == baseline['branch'] and commit == baseline['commit']
same_status = status == baseline['status']
result = {
    'date_utc': datetime.now(timezone.utc).isoformat(),
    'checked_files': len(baseline['files']), 'changed_files': changed,
    'missing_files': missing, 'unexpected_changed_files': unexpected,
    'new_non_audit_files': new, 'elapsed_seconds': round(time.monotonic() - started, 2),
    'branch': branch, 'commit': commit, 'same_branch_and_commit': same_identity,
    'same_git_status': same_status, 'git_status': status,
    'pass': not (missing or unexpected or new) and same_identity and same_status,
    'scope': 'Captured registered source/documents; ignored vendor/runtime files excluded.'
}
(out / 'preservation-recheck.json').write_text(json.dumps(result, indent=2), encoding='utf-8')
print(json.dumps({key: value for key, value in result.items() if key != 'git_status'}, indent=2), flush=True)
assert result['pass'], 'Unexpected candidate changes require investigation; do not restore user files.'
