"""Qualify completed Batch 1 local gates; retain deployment and institutional blockers."""
from datetime import datetime, timezone
import hashlib
import json
from pathlib import Path
import shutil

out = Path(__file__).resolve().parent
root = out.parents[3]
target = out / 'batch-1-local-qualification.json'
assert not target.exists()
labels = ['batch-1-full-target-4', 'batch-1-final-javascript', 'batch-1-final-build',
    'batch-1-roles-headroom-recheck', 'batch-1-examination-browser-headroom', 'batch-1-gcash-browser-headroom']
gates = {label:json.loads((out / (label + '.json')).read_text(encoding='utf-8')) for label in labels}
assert all(gate['status'] == 'PASS' for gate in gates.values())
full = gates['batch-1-full-target-4']
fixture = 'tests/browser/AdmissionEnrollmentBrowserTest.php'
for name, digest in full['source_hashes_after'].items():
    if name != fixture:
        assert hashlib.sha256((root / name).read_bytes()).hexdigest() == digest, name
correction = json.loads((out / 'role-fixture-correction.json').read_text(encoding='utf-8'))
assert hashlib.sha256((root / fixture).read_bytes()).hexdigest() == correction['after_sha256']
for label in ['batch-1-final-javascript', 'batch-1-final-build']:
    for name, digest in gates[label]['source_hashes_after'].items():
        if name.startswith(('public/', 'resources/', 'app/', 'database/', 'config/', 'routes/')) or name in ['composer.lock', 'package-lock.json']:
            assert hashlib.sha256((root / name).read_bytes()).hexdigest() == digest, (label, name)
preservation = json.loads((out / 'batch-1-expanded-preservation-20261218.json').read_text(encoding='utf-8'))
assert preservation['status'] == 'PASS'
source = root / 'storage/framework/testing/browser-flow-13b52e25f68f'
destination = out / 'browser-artifacts/batch-1-gcash-browser-headroom'
assert not destination.exists()
assert 'PASS: GCash proof rejection, corrected resubmission, verification and final approval' in (source / 'browser.out').read_text()
assert (source / 'browser.err').stat().st_size == 0
destination.mkdir()
files = []
for name in ['browser.out', 'browser.err', 'gcash-rejected-resubmit-mobile.png']:
    data = (source / name).read_bytes()
    shutil.copyfile(source / name, destination / name)
    files.append(dict(file=name, sha256=hashlib.sha256(data).hexdigest(), bytes=len(data)))
record = dict(date_utc=datetime.now(timezone.utc).isoformat(), status='PASS - local Batch 1 gates',
    production_approval=False, full_tests=984, full_assertions=14363, javascript_tests=112,
    role_checks=60, role_security_boundaries=4, examination_checks=140, gcash_php_assertions=17,
    source_scope='All full-gate hashed inputs unchanged except the separately qualified standalone browser fixture. Existing JS/build application and asset inputs still match current hashes.',
    preservation='6954 starting files: 6936 unchanged, 18 reviewed modifications, none missing or unexpected. Ignored environment files match their separately dated later observation.',
    failed_runs_retained=['batch-1-roles-target', 'batch-1-roles-runtime-recheck', 'batch-1-full-target-3'],
    causality_limit='Two startup failures preceded measured headroom recovery; passing retry does not establish exclusive causality.',
    gcash_artifacts=files,
    remaining='REL-01 operational migration and REL-02 actual runtime/staging transition remain external deployment prerequisites. SEC-02 institutional MFA/recovery decision remains a release blocker. Accessibility, remaining corrective batches, final random/full, staging and UAT remain incomplete.')
target.write_text(json.dumps(record, indent=2), encoding='utf-8')
statuses = {'SEC-01':'CLOSED: patched lock and qualified local regression; deployed dependency audit pending',
    'REL-01':'PARTIAL: isolated upgrade and regression qualified; operational deployment not performed',
    'REL-02':'PARTIAL: MySQL 8.4 local regression qualified; actual runtime/staging transition pending',
    'REL-04':'CLOSED: local timestamp/schema/caller regression qualified; deployment migration pending',
    'FIN-01':'CLOSED: local verified/date/method summary and rendered regression qualified'}
path = out / 'finding-status.json'
status = json.loads(path.read_text(encoding='utf-8'))
for row in status['findings']:
    if row['id'] in statuses:
        row['status'] = statuses[row['id']]
path.write_text(json.dumps(status, indent=2), encoding='utf-8')
path = root / 'docs/finalization/findings-closure-register.md'
lines = path.read_text(encoding='utf-8').splitlines()
for index, line in enumerate(lines):
    if line.startswith('| ') and line.split('|')[1].strip() in statuses:
        fields = line.split('|')
        fields[4] = ' ' + statuses[fields[1].strip()] + ' '
        fields[5] = ' [qualification](evidence/implementation-20261217/batch-1-local-qualification.json) '
        lines[index] = '|'.join(fields)
lines[2] = ('18 December 2026. **Batch 1 locally qualified; production approval withheld.** '
    'SEC-01 and the additional REL-04/FIN-01 are locally corrected and verified; REL-01/REL-02 remain partial for external deployment/staging. '
    'Of 28 original outstanding findings, one is superseded (retain DTC EMS), one locally closed and 26 still open/partial. '
    'REL-03 remains historically closed. Batch 2 follows under existing authorization; no later batch is complete.')
path.write_text('\n'.join(lines) + '\n', encoding='utf-8')
summary = ('**Batch 1 locally qualified on 18 December 2026.** Full PHPUnit **984/14,363**, JavaScript **112**, production build, '
    'targeted migration/financial/concurrency tests, Cashier 12 width/theme states with raw axe, six-role **60 checks/four security boundaries**, '
    'original examination **140 checks** and GCash rejection/resubmission/verification/approval **1 PHP test/17 assertions** pass. '
    '[Qualification and exact scope](evidence/implementation-20261217/batch-1-local-qualification.json). '
    'Two role startup failures and the interrupted earlier full run remain preserved; successful retry followed measured host headroom recovery, '
    'without further limit changes or an exclusive causal claim. The standalone role server now explicitly matches the repository Docker 60-second cap; '
    'all original assertions and navigation/whole-flow deadlines remain. All configured full-suite inputs remain identical; only that separately qualified browser fixture differs. '
    'The expanded preservation check accounts for all **6,954** starting files: **6,936 unchanged, 18 reviewed modifications, none missing/unexpected**. '
    '[Preservation](evidence/implementation-20261217/batch-1-expanded-preservation-20261218.json). '
    'Existing examination UI, payment/history records and operational settings are preserved. SEC-01, REL-04 and FIN-01 are locally closed; '
    'REL-01 operational migration and REL-02 actual target-runtime/staging deployment remain partial. No operational database migration or infrastructure change ran. '
    'Batch 2 is next under the existing authorization. **Production approval remains withheld**: SEC-02 institutional MFA/recovery policy, other open findings, '
    'final regression, staging and institutional acceptance remain outstanding. Cashier axe violations remain open for their accessibility batches; functional browser passes do not establish WCAG conformance.')
for name in ['master-audit-report.md', 'implementation-plan.md', 'regression-test-matrix.md', 'production-readiness-checklist.md',
    'implementation-progress.md', 'change-log.md', 'regression-verification-report.md', 'remaining-findings.md']:
    path = root / 'docs/finalization' / name
    content = path.read_text(encoding='utf-8')
    marker = '<!-- IMPLEMENTATION-20261217-END -->'
    assert content.count(marker) == 1
    path.write_text(content.replace(marker, summary + '\n\n' + marker), encoding='utf-8')
for name in ['batch-1-report.md', 'browser-environment-blocker.md']:
    with (out / name).open('a', encoding='utf-8') as stream:
        stream.write('\n\n## Local Batch 1 acceptance\n\n' + summary.replace('evidence/implementation-20261217/', '') + '\n')
print('PASS: Batch 1 locally qualified; external prerequisites remain explicit. Batch 2 authorized next.')
