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
    ('batch-2b-retry-accessibility', prefix + ['tests/browser/SharedAccessibilityBrowserTest.php']),
    ('batch-2b-retry-broad-browser', prefix + ['docs/finalization/evidence/implementation-20261217/broad-browser/FinalizationBrowserTest.php']),
    ('batch-2b-retry-sidebar', prefix + ['tests/Feature/SidebarNavigationTest.php']),
    ('batch-2b-retry-javascript', ['node', '--test', 'tests/js/*.test.cjs', 'tests/js/*.test.js', 'tests/JavaScript/*.test.cjs']),
    ('batch-2b-retry-build', ['npm.cmd', 'run', 'build', '--', '--outDir', str(out/'batch-2b-retry-build')]),
    ('batch-2b-retry-full', prefix),
    ('batch-2b-retry-cashier-dashboard', prefix + ['tests/browser/CashierDashboardBrowserTest.php']),
    ('batch-2b-retry-roles', prefix + ['tests/browser/AdmissionEnrollmentBrowserTest.php', '--filter=roles']),
    ('batch-2b-retry-examination', prefix + ['tests/browser/EntranceExaminationBrowserTest.php']),
    ('batch-2b-retry-public-feedback', prefix + ['tests/browser/PublicFeedbackBrowserTest.php']),
    ('batch-2b-retry-portal-modals', ['node', 'tests/browser/portal-modals.cjs']),
]
record_path = out/'batch-2b-retry-sequence.json'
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
    if label == 'batch-2b-retry-broad-browser':
        # The legacy fixture records axe results; its native exit alone does not qualify them.
        current = sorted((root/'docs/finalization/evidence').glob('browser-isolated-*'), key=lambda p:p.stat().st_mtime)[-1]
        audit = json.loads((current/'audit-results.json').read_text(encoding='utf-8'))
        assert len(audit['records']) == 840 and audit['failures'] == []
        assert all(s['documentWidth'] <= s['viewport'] and not s['errors'] for s in audit['records'])
        for state in audit['records']:
            for rule in state.get('axe', {}).get('violations', []):
                assert rule['id'] == 'label-content-name-mismatch', rule['id']
                assert all(n['target'] in [['#dtcSidebarProfileToggle'],['.dtc-welcome-avatar-link']] for n in rule['nodes'])
    record['completed'].append(label)
record.update(status='PASS', current=None)
record_path.write_text(json.dumps(record, indent=2), encoding='utf-8')
print('PASS: all eleven sequential Batch 2b regression gates. Artifact review and qualification remain separate.')
