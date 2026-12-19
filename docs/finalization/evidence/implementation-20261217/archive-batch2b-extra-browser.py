"""Retain allowlisted synthetic browser evidence and review its bounded claims."""
import hashlib
import json
import re
import shutil
import sys
from collections import Counter
from pathlib import Path

out = Path(__file__).resolve().parent
root = out.parents[3]
label, directory, kind = sys.argv[1:]
assert re.fullmatch(r'[a-z0-9-]+', label)
assert re.fullmatch(r'browser-isolated-[a-f0-9]+', directory)
assert kind in ['broad', 'profile', 'raw']
gate = json.loads((out/(label+'.json')).read_text())
assert gate['status'] != 'RUNNING' and gate['candidate_unchanged_during_execution']
source = root/'docs/finalization/evidence'/directory
result_name = 'profile-errors-results.json' if kind == 'profile' else 'audit-results.json'
data = json.loads((source/result_name).read_text())
states = data['states'] if kind == 'profile' else data['records']
assert len(states) == {'broad':840,'profile':72,'raw':280}[kind]
destination = out/'browser-artifacts'/label
assert not destination.exists()
destination.mkdir(parents=True)
manifest = []
for file in source.iterdir():
    if file.is_file() and (file.suffix == '.png' or file.name.endswith('-axe.json') or file.name in [result_name,'browser.out','browser.err']):
        shutil.copyfile(file, destination/file.name)
        manifest.append({'file':file.name,'sha256':hashlib.sha256(file.read_bytes()).hexdigest(),'bytes':file.stat().st_size})
assert sum(x['file'].endswith('.png') for x in manifest) == len(states)
record = {'label':label,'fixture':directory,'kind':kind,'native_status':gate['status'],
          'states':len(states),'excluded':['sessions','uploads','server.out','server.err'],'files':manifest}
if kind != 'profile':
    assert gate['status'] == 'PASS' and data['failures'] == []
    assert all(s['status'] == 200 and s['documentWidth'] <= s['viewport'] and not s['errors'] and not s.get('axeError') for s in states)
    assert not any(i.get('result') == 'fail' for i in data['interactions'])
    nodes = Counter()
    unresolved = []
    scans = 0
    for state in states:
        if 'axe' not in state:
            continue
        scans += 1
        for rule in state['axe']['violations']:
            for node in rule['nodes']:
                if rule['id'] == 'label-content-name-mismatch' and node['target'] in [['#dtcSidebarProfileToggle'],['.dtc-welcome-avatar-link']]:
                    nodes[node['target'][0]] += 1
                else:
                    unresolved.append({'role':state['role'],'url':state['url'],'theme':state['theme'],'width':state['width'],'rule':rule['id'],'node':node})
    assert scans == 280
    if kind == 'raw':
        assert sum(x['file'].endswith('-axe.json') for x in manifest) == 280
    assert len(data['boundaries']) == 24
    incomplete = Counter(n['id'] for s in states for n in s.get('axe', {}).get('incomplete', []))
    record.update(raw_axe_scans=scans, manual_symbol_nodes=dict(nodes), boundaries=data['boundaries'],
        review_status='FAIL - unresolved axe results retained' if unresolved else 'PASS - bounded automated-result review; manual requirements remain',
        unresolved_nodes=unresolved,
        incomplete_rule_observations=dict(incomplete),
        limits=['Symbolic-initial disposition relies on the separately asserted visible functional names; raw warnings retained.',
                'Incomplete automated rules remain manual verification requirements; no whole-site WCAG claim.',
                'Offline fallback content was not captured: interrupted-network acceptance remains partial.',
                'Small synthetic PDF is not the 2001-record memory acceptance gate.'])
else:
    assert not data['errors']
    record.update(defect_states=len(data['defects']),raw_axe_scans=sum(x['file'].endswith('-axe.json') for x in manifest),
        limits=['Axe scope is the actual rejected password form and alert; not whole-page or manual AT acceptance.'])
target = out/(label+'-artifacts.json')
assert not target.exists()
target.write_text(json.dumps(record,indent=2),encoding='utf-8')
print(json.dumps({k:v for k,v in record.items() if k not in ['files','boundaries']},indent=2))
