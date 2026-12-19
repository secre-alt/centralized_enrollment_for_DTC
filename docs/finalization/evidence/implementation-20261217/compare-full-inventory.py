"""Verify complete, passing candidate JUnit against retained baseline identities."""
import json
import sys
import xml.etree.ElementTree as ET
from pathlib import Path

out = Path(__file__).resolve().parent
closure = out.parent / 'phase2' / 'closure'
label = sys.argv[1]
assert label.replace('-', '').isalnum()
destination = out / (label + '-inventory.json')
assert not destination.exists(), 'Do not overwrite evidence.'

def cases(path):
    tree = ET.parse(path)
    suite = tree.getroot().find('testsuite')
    assert suite is not None
    assert all(int(suite.get(key, '0')) == 0 for key in ['errors', 'failures', 'skipped'])
    nodes = tree.findall('.//testcase')
    identities = {(node.get('classname'), node.get('name')) for node in nodes}
    assert len(identities) == len(nodes) == int(suite.get('tests'))
    assert all(not list(node) for node in nodes), 'Unexpected non-passing case content.'
    return identities, int(suite.get('assertions'))

baseline, _ = cases(closure / 'rel03-qualified-full-2-junit.xml')
assert len(baseline) == 976
historical = json.loads((closure / 'rel03-results.json').read_text(encoding='utf-8'))
added_rel03 = {tuple(case) for case in historical['baseline_comparison'][0]['added_case_ids']}
assert len(added_rel03) == 18 and added_rel03 <= baseline
original = baseline - added_rel03
assert len(original) == 958
current, assertions = cases(out / (label + '-junit.xml'))
assert baseline <= current, sorted(baseline - current)
expected_additions = {
    'Tests.Feature.AdmissionRetryMigrationTest': 1,
    'Tests.Feature.PaymentTimestampMigrationTest': 1,
    'Tests.Feature.CashierDashboardPaymentStateTest': 4,
    'Tests.Unit.ConcurrencyTraceTest': 2,
}
added = current - baseline
actual_additions = {name: sum(case[0] == name for case in added) for name in {case[0] for case in added}}
assert actual_additions == expected_additions, actual_additions
assert len(current) == 984
record = {'run': label, 'status': 'PASS', 'original_cases_retained': len(original & current),
          'rel03_cases_retained': len(baseline & current), 'current_cases': len(current),
          'current_assertions': assertions, 'new_case_ids': sorted(added),
          'new_cases_by_class': actual_additions,
          'limitation': 'Case identity preservation does not replace review of assertion/source changes.'}
destination.write_text(json.dumps(record, indent=2) + '\n', encoding='utf-8')
print(json.dumps({key: value for key, value in record.items() if key not in ['new_case_ids', 'new_cases_by_class']}))
