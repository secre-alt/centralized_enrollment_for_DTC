"""Compare test identities and legitimate race branches without altering expectations."""
import json
import re
import xml.etree.ElementTree as ET
from collections import Counter
from pathlib import Path

out = Path(__file__).resolve().parent
root = out.parents[4]
def cases(path):
    return {(c.get('classname'),c.get('name')):c for c in ET.parse(path).getroot().iter('testcase')}
def metrics(path):
    values = cases(path)
    return {'tests':len(values),'assertions':sum(int(c.get('assertions',0)) for c in values.values()),
        'failures':sum(c.find('failure') is not None for c in values.values()),
        'errors':sum(c.find('error') is not None for c in values.values()),
        'skipped':sum(c.find('skipped') is not None for c in values.values()),
        'seconds':round(sum(float(c.get('time',0)) for c in values.values()),3)}
reference = cases(root / 'docs/finalization/evidence/phpunit-clean-full-junit.xml')
actual = cases(out / 'phpunit-full-junit.xml')
assert len(reference) == 958 and set(actual) == set(reference)
diffs = []
race = 'test_recovery_and_refund_confirmation_cannot_both_commit'
for key, case in actual.items():
    before, after = int(reference[key].get('assertions',0)), int(case.get('assertions',0))
    if before != after:
        diffs.append({'class':key[0],'test':key[1],'before':before,'after':after})
        diffs[-1]['valid_race_branch_difference'] = key[1] == race and {before,after} == {23,26}
def js_names(path):
    return Counter(re.findall(r'^[✔✖] (.+?) \([\d.]+ms\)', path.read_text(encoding='utf-8-sig'),re.M))
js_before = js_names(root / 'docs/finalization/evidence/phase2/start/javascript-tests.txt')
js_after = js_names(out / 'javascript-final.txt')
assert sum(js_before.values()) == sum(js_after.values()) == 112
assert js_before == js_after
before_views = json.loads((root / 'docs/finalization/evidence/phase2/start/browser-artifacts/control/results.json').read_text())
after_views = json.loads((out / 'browser-artifacts/journey-traced/results.json').read_text())
view_keys = lambda values: Counter((v['surface'],v['theme'],v['width']) for v in values)
assert len(before_views) == len(after_views) == 140 and view_keys(before_views) == view_keys(after_views)
assertions = lambda text: Counter(line.strip() for line in text.splitlines() if 'assert.' in line or 'await expect(' in line)
assert assertions((root / 'tests/browser/entrance-examination.cjs').read_text()) == assertions((out / 'browser-artifacts/journey-traced/journey.cjs').read_text())
focused = []
for n in range(1,4):
    path = out / f'concurrency-{n}-junit.xml'
    result = metrics(path)
    result['race_assertions'] = next(int(c.get('assertions')) for k,c in cases(path).items() if k[1] == race)
    assert result['tests'] == 13 and result['race_assertions'] in [23,26]
    focused.append(result)
result = {'same_958_php_identifiers':True,'full_php':metrics(out/'phpunit-full-junit.xml'),
    'failed_cases':[{'class':key[0],'test':key[1],'failure':c.find('failure').text if c.find('failure') is not None else c.find('error').text}
        for key,c in actual.items() if c.find('failure') is not None or c.find('error') is not None],
    'assertion_differences':diffs,'same_112_js_identifiers':True,'same_140_viewport_identifiers':True,
    'browser_assertion_lines_preserved':True,'focused_repetitions':focused,
    'original_journey_attempt':metrics(out/'journey-junit.xml'),
    'traced_journey':metrics(out/'journey-traced-junit.xml'),
    'limits':'A later successful journey does not erase the earlier missing-error-panel failure or establish reliability. Race assertions follow existing branches; no expectations changed.'}
(out / 'regression-comparison.json').write_text(json.dumps(result,indent=2),encoding='utf-8')
print(json.dumps(result,indent=2))
assert not any(result['full_php'][key] for key in ['failures','errors','skipped'])
assert all(not any(r[key] for key in ['failures','errors','skipped']) for r in focused)
