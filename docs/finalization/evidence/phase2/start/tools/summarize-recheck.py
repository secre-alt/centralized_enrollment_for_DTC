"""Compare fresh results with preserved evidence; never alter tests or expectations."""
from datetime import datetime, timezone
import json
from pathlib import Path
import xml.etree.ElementTree as ET

root = Path(__file__).resolve().parents[6]
out = root / 'docs/finalization/evidence/phase2/start'
reference = root / 'docs/finalization/evidence/phpunit-clean-full-junit.xml'

def cases(path):
    return {(c.get('classname'), c.get('name')): c
            for c in ET.parse(path).getroot().iter('testcase')}

def metrics(path):
    values = cases(path)
    return {'tests': len(values),
            'assertions': sum(int(c.get('assertions', 0)) for c in values.values()),
            'failures': [dict(classname=c.get('classname'), name=c.get('name'),
                              message=c.find('failure').text)
                         for c in values.values() if c.find('failure') is not None],
            'errors': sum(c.find('error') is not None for c in values.values()),
            'skipped': sum(c.find('skipped') is not None for c in values.values())}

before = cases(reference)
full_path = out / 'phpunit-batch0-recheck-junit.xml'
current = cases(full_path)
assert len(before) == 958 and set(current) == set(before), 'Candidate test identifiers differ.'
differences = [{'classname': key[0], 'name': key[1],
                'reference_assertions': int(before[key].get('assertions', 0)),
                'current_assertions': int(current[key].get('assertions', 0))}
               for key in current if before[key].get('assertions') != current[key].get('assertions')]
lock = json.loads((root / 'composer.lock').read_text(encoding='utf-8'))
installed = json.loads((root / 'vendor/composer/installed.json').read_text(encoding='utf-8'))
locked = {p['name']: p for p in lock['packages'] + lock['packages-dev']}
actual = {p['name']: p for p in installed['packages']}
assert len(locked) == 125 and set(actual) == set(locked)
assert all(actual[name]['version'] == p['version'] and
           actual[name].get('source', {}).get('reference') == p.get('source', {}).get('reference')
           for name, p in locked.items()), 'Installed package identity differs.'
result = {'date_utc': datetime.now(timezone.utc).isoformat(),
          'same_958_identifiers': True, 'reference': metrics(reference),
          'earlier_failed_full': metrics(out / 'phpunit-batch0-full-junit.xml'),
          'earlier_failed_focused': metrics(out / 'focused-worker-session-rerun-junit.xml'),
          'standalone_enrollment': metrics(out / 'enrollment-startup-retry-junit.xml'),
          'focused_recheck': metrics(out / 'focused-worker-session-recheck-junit.xml'),
          'full_recheck': metrics(full_path), 'assertion_differences': differences,
          'installed_locked_versions_and_source_refs_match': 125,
          'limits': 'A passing rerun does not establish the precise cause of prior timing failures; original vendor byte hashes unavailable.'}
(out / 'recheck-comparison.json').write_text(json.dumps(result, indent=2), encoding='utf-8')
print(json.dumps(result, indent=2))
