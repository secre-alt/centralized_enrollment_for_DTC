"""Require every qualified Batch 2 case and review assertion-count changes explicitly."""
import json
import xml.etree.ElementTree as ET
from pathlib import Path

out = Path(__file__).resolve().parent
target = out/'batch-2b-retry5-full-inventory.json'
assert not target.exists()

def cases(label):
    tree = ET.parse(out/(label+'-junit.xml'))
    suite = tree.getroot().find('testsuite')
    assert suite is not None
    assert all(int(suite.get(k, '0')) == 0 for k in ['errors','failures','skipped'])
    nodes = tree.findall('.//testcase')
    result = {(n.get('classname'),n.get('name')):int(n.get('assertions')) for n in nodes}
    assert len(nodes) == len(result) == int(suite.get('tests')) and all(not list(n) for n in nodes)
    return result, int(suite.get('assertions'))

before, previous_assertions = cases('batch-2-full')
after, assertions = cases('batch-2b-retry5-full')
assert before.keys() == after.keys() and len(after) == 991
changes = []
for identity, count in after.items():
    delta = count-before[identity]
    if delta:
        changes.append({'class':identity[0],'case':identity[1],'before':before[identity],'after':count,'delta':delta})
sidebar = [r for r in changes if r['class'] == 'Tests.Feature.SidebarNavigationTest']
assert len(sidebar) == 4 and all(r['delta'] == 6 and r['case'].startswith('test_sidebar_icon_structure_and_unread_counts') for r in sidebar)
other = [r for r in changes if r not in sidebar]
record = {'status':'PASS' if not other else 'REVIEW REQUIRED - retained case identities; additional assertion differences need explanation',
    'retained_cases':991,'before_assertions':previous_assertions,'current_assertions':assertions,
    'added_sidebar_assertions':24,'assertion_changes':changes,'additional_differences':other,
    'scope':'Browser gates are separately executed outside the default Unit/Feature suite. No case removed, skipped or replaced.'}
target.write_text(json.dumps(record,indent=2),encoding='utf-8')
print(json.dumps(record,indent=2))
