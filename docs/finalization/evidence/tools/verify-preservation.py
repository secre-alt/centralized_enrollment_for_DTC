"""Compare pre-existing files with the audit snapshot; never restore user files."""
import hashlib
import json
import pathlib
import subprocess

root=pathlib.Path(__file__).resolve().parents[4]
out=root/'docs/finalization/evidence'
baseline=json.loads((out/'repository-inventory.json').read_text(encoding='utf-8'))
changed=[]
for item in baseline['files']:
    path=root/item['path']
    if item['path']=='graphify-out/cache/last_query_stamp':
        # This was clean in the initial git-status output, before Graphify wrote it.
        expected=subprocess.check_output(['git','show','HEAD:graphify-out/cache/last_query_stamp'],cwd=root)
        if path.read_bytes()!=expected:changed.append({'path':item['path'],'status':'query stamp differs from pre-query clean version'})
        continue
    if not path.is_file():changed.append({'path':item['path'],'status':'missing'})
    elif hashlib.sha256(path.read_bytes()).hexdigest()!=item['sha256']:
        changed.append({'path':item['path'],'status':'content changed since snapshot; audit must not overwrite it'})
result={'checked_pre_existing_files':len(baseline['files']),'changed':changed,
        'note':'Environment files were not hashed; operational settings were read only. Runtime/test cache/log output is outside this source-file preservation assertion.'}
(out/'preservation-check.json').write_text(json.dumps(result,indent=2),encoding='utf-8')
print(json.dumps(result))
