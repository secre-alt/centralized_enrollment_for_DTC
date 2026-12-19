"""Verify both checkpoints; report unexpected changes without restoring anything."""
import hashlib
import json
import subprocess
from datetime import datetime, timezone
from pathlib import Path

out = Path(__file__).resolve().parent
root = out.parents[4]
def git(*args):
    return subprocess.check_output(['git','-c','core.fsmonitor=false',*args],cwd=root,timeout=60)
current = json.loads((out/'checkpoint.json').read_text(encoding='utf-8'))
original = json.loads((out.parent/'start/working-tree.json').read_text(encoding='utf-8'))
digests, missing = {}, []
for item in current['files']:
    p = root / item['path']
    if not p.is_file(): missing.append(item['path']); continue
    with p.open('rb') as handle: digests[item['path']] = hashlib.file_digest(handle,'sha256').hexdigest()
def differences(baseline):
    return [p['path'] for p in baseline['files'] if digests.get(p['path']) != p['sha256']]
closure_diff, original_diff = differences(current), differences(original)
unexpected = [p for p in set(closure_diff+original_diff) if not p.startswith('docs/finalization/')]
registered = git('ls-files','--cached','--others','--exclude-standard','-z').decode().split('\0')
known = {p['path'] for p in current['files']}
new = [p for p in registered if p and p not in known and not p.startswith('docs/finalization/') and not Path(p).name.startswith('.env')]
status = git('status','--short').decode().splitlines()
branch, commit = git('branch','--show-current').decode().strip(), git('rev-parse','HEAD').decode().strip()
locks = {}
for p, expected in current['lockfiles'].items():
    with (root/p).open('rb') as handle: locks[p] = hashlib.file_digest(handle,'sha256').hexdigest()
result = {'date_utc':datetime.now(timezone.utc).isoformat(),'checked_files':len(current['files']),
    'changed_since_closure_checkpoint':closure_diff,'changed_since_original_capture':original_diff,
    'missing':missing,'unexpected_application_changes':unexpected,'new_non_audit_files':new,
    'same_git_status':status == current['status'] == original['status'],
    'same_branch_commit':branch == current['branch'] == original['branch'] and commit == current['commit'] == original['commit'],
    'lockfiles_unchanged':locks == current['lockfiles'],'staged_patch_bytes':(out/'staged.patch').stat().st_size,
    'scope':'2,529 captured source/documents plus Git identity/status and four dependency manifests/locks; ignored vendor has a separate fresh-install comparison.'}
result['pass'] = not (missing or unexpected or new) and all(result[k] for k in ['same_git_status','same_branch_commit','lockfiles_unchanged'])
(out/'preservation-final.json').write_text(json.dumps(result,indent=2),encoding='utf-8')
print(json.dumps(result,indent=2))
assert result['pass'], 'Investigate user changes; never reset or restore them.'
