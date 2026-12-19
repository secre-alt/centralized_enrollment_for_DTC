"""Run the authorized Batch 2b gates sequentially; stop at the first failed gate."""
import hashlib
import json
import subprocess
import sys
from pathlib import Path

out = Path(__file__).resolve().parent
root = out.parents[3]
browser = json.loads((out/'batch-2b-theme-contrast-green.json').read_text(encoding='utf-8'))
assert browser['status'] == 'PASS' and browser['candidate_unchanged_during_execution'] and browser['uninterrupted_sampling']
for name, digest in browser['source_hashes_after'].items():
    assert hashlib.sha256((root/name).read_bytes()).hexdigest() == digest, name
config = str((out/'phpunit-mysql84.xml').relative_to(root)).replace('\\', '/')
assert 'value="3307"' in (out/'phpunit-mysql84.xml').read_text(encoding='utf-8')
assert 'value="dtc_testing"' in (out/'phpunit-mysql84.xml').read_text(encoding='utf-8')
prefix = ['C:/php84/php.exe', 'vendor/phpunit/phpunit/phpunit', '--configuration', config,
    '--no-coverage', '--do-not-cache-result', '--stop-on-defect', '--fail-on-all-issues',
    '--fail-on-skipped', '--fail-on-incomplete']
gates = [
    ('batch-2b-retry2-full', prefix),
    ('batch-2b-retry2-cashier-dashboard', prefix + ['tests/browser/CashierDashboardBrowserTest.php']),
    ('batch-2b-retry2-roles', prefix + ['tests/browser/AdmissionEnrollmentBrowserTest.php', '--filter=roles']),
    ('batch-2b-retry2-examination', prefix + ['tests/browser/EntranceExaminationBrowserTest.php']),
    ('batch-2b-retry2-public-feedback', prefix + ['tests/browser/PublicFeedbackBrowserTest.php']),
    ('batch-2b-retry2-portal-modals', ['node', 'tests/browser/portal-modals.cjs']),
]
record_path = out/'batch-2b-retry2-sequence.json'
assert not record_path.exists(), 'Never overwrite a regression sequence.'
record = {'status': 'RUNNING', 'completed': [], 'current': None,
          'database': 'Only guarded synthetic dtc_testing on loopback 3307; gates strictly sequential.'}
for label, command in gates:
    assert not (out/(label+'.json')).exists(), label
    record['current'] = label
    record_path.write_text(json.dumps(record, indent=2), encoding='utf-8')
    if command[0].endswith('php.exe'):
        command += ['--log-junit', str((out/(label+'-junit.xml')).relative_to(root)),
                    '--log-events-text', str((out/(label+'-events.txt')).relative_to(root))]
    with (out/(label+'-wrapper.txt')).open('xb') as log:
        finished = subprocess.run([sys.executable, str(out/'run-gate.py'), label, *command],
                                  cwd=root, stdout=log, stderr=subprocess.STDOUT)
    gate = json.loads((out/(label+'.json')).read_text(encoding='utf-8'))
    if finished.returncode or gate['status'] != 'PASS':
        record['status'] = 'FAIL'
        record_path.write_text(json.dumps(record, indent=2), encoding='utf-8')
        sys.exit(finished.returncode or 1)
    record['completed'].append(label)
record.update(status='PASS', current=None)
record_path.write_text(json.dumps(record, indent=2), encoding='utf-8')
print('PASS: remaining six sequential Batch 2b regression gates. Artifact review and qualification remain separate.')
