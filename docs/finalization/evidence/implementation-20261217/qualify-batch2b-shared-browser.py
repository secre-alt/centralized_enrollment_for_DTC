"""Qualify only the complete shared-browser gate, never whole-site or production acceptance."""
import hashlib
import json
import sys
from collections import Counter
from pathlib import Path

out = Path(__file__).resolve().parent
root = out.parents[3]
label = sys.argv[1] if len(sys.argv) > 1 else 'batch-2b-accessibility-target-4'
gate = json.loads((out/(label+'.json')).read_text(encoding='utf-8'))
assert gate['status'] == 'PASS' and gate['candidate_unchanged_during_execution'] and gate['uninterrupted_sampling']
for name, digest in gate['source_hashes_after'].items():
    assert hashlib.sha256((root/name).read_bytes()).hexdigest() == digest, name
archive = out/'browser-artifacts'/label
data = json.loads((archive/'results.json').read_text(encoding='utf-8'))
assert len(data['states']) == 240 and data['defects'] == data['errors'] == []
identities = {(s['role'],s['url'],s['theme'],s['width']) for s in data['states']}
assert len(identities) == 240
roles = Counter(s['role'] for s in data['states'])
assert roles == {'admin':60,'registrar':84,'cashier':24,'student':24,'alumni':24,'new_applicant':24}
assert {s['width'] for s in data['states']} == {320,375,430,768,1366,1920}
assert {s['theme'] for s in data['states']} == {'light','dark'}
checks = Counter()
for state in data['states']:
    assert state['unresolvedAxeViolations'] == 0
    for check in state['checks']:
        assert check['pass'], (state,check)
        checks[check['name']] += 1
    for disposition in state['manualDispositions']:
        assert disposition['rule'] == 'label-content-name-mismatch'
        assert disposition['target'] in ['#dtcSidebarProfileToggle','.dtc-welcome-avatar-link']
assert checks['password-toggle-target'] == checks['password-text-clearance'] == 216
assert checks['account-visible-label-reference'] == checks['avatar-controls-pointer-clearance'] == 72
record = {'status':'PASS - scoped actual authenticated browser and synthetic record-preservation gate',
    'gate':label,'states':240,'role_states':dict(roles),'passed_check_counts':dict(checks),
    'raw_scans_with_warnings':sum(s['axeViolations'] > 0 for s in data['states']),
    'raw_rule_observations':sum(s['axeViolations'] for s in data['states']),
    'manually_dispositioned_initial_symbol_nodes':sum(len(s['manualDispositions']) for s in data['states']),
    'unresolved_violations':0,'javascript_errors':0,'source_hashes_match':True,
    'limits':['Raw axe warnings remain archived; narrow symbolic-initial review is explicit.',
              'Not whole-site WCAG, screen-reader, cross-browser, staging or institutional acceptance.',
              'Full PHP and remaining regression gates must pass before Batch 2b qualification.']}
target = out/('batch-2b-shared-browser-qualification.json' if len(sys.argv) == 1 else label+'-qualification.json')
assert not target.exists()
target.write_text(json.dumps(record,indent=2),encoding='utf-8')
print(json.dumps(record,indent=2))
