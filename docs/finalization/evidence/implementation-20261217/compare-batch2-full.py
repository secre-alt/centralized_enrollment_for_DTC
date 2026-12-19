"""Verify all Batch 1 test identities survive with the seven explicit new cases."""
import json
from pathlib import Path
import xml.etree.ElementTree as ET

out = Path(__file__).resolve().parent
destination = out / 'batch-2-full-inventory.json'
assert not destination.exists()

def cases(name):
    tree = ET.parse(out / (name + '-junit.xml'))
    suite = tree.getroot().find('testsuite')
    assert suite is not None
    assert all(int(suite.get(key, '0')) == 0 for key in ['errors', 'failures', 'skipped'])
    nodes = tree.findall('.//testcase')
    identities = {(node.get('classname'), node.get('name')) for node in nodes}
    assert len(identities) == len(nodes) == int(suite.get('tests'))
    assert all(not list(node) for node in nodes)
    return identities, int(suite.get('assertions'))

before, _ = cases('batch-1-full-target-4')
after, assertions = cases('batch-2-full')
assert len(before) == 984 and before <= after
added = after - before
assert len(after) == 991 and len(added) == 7
assert {name for name, _ in added} == {'Tests.Feature.PublicSignInFeedbackTest'}
record = dict(status='PASS', retained_batch1_cases=len(before), current_cases=len(after),
    current_assertions=assertions, added_case_ids=sorted(added),
    original_958_and_rel03_976='Retained through the qualified Batch 1 identity proof.',
    assertion_change_review='Six existing login assertions specify the intended named bag; field/message/limit assertions and case identities retained. No test skipped or removed.')
destination.write_text(json.dumps(record, indent=2), encoding='utf-8')
print(json.dumps({key:value for key,value in record.items() if key != 'added_case_ids'}))
