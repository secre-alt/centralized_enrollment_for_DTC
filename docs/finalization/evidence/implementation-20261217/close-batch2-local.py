"""Qualify Batch 2 from retained results and preserve the initial file inventory."""
from datetime import datetime, timezone
import hashlib
import json
from pathlib import Path
import subprocess

out = Path(__file__).resolve().parent
root = out.parents[3]
destination = out / 'batch-2-local-qualification.json'
assert not destination.exists()
labels = ['batch-2-feedback-targeted', 'batch-2-full', 'batch-2-javascript', 'batch-2-build',
    'batch-2-public-browser', 'batch-2-roles', 'batch-2-examination']
gates = {label:json.loads((out / (label + '.json')).read_text(encoding='utf-8')) for label in labels}
for label, gate in gates.items():
    assert gate['status'] == 'PASS' and gate['candidate_unchanged_during_execution'] and gate['uninterrupted_sampling'], label
    for name, digest in gate['source_hashes_after'].items():
        assert hashlib.sha256((root / name).read_bytes()).hexdigest() == digest, (label, name)
full = gates['batch-2-full']['source_hashes_after']
for base in ['app','config','database','routes','resources','public/css','public/js','tests']:
    for path in (root / base).rglob('*'):
        if path.is_file():
            assert path.relative_to(root).as_posix() in full, 'Uncaptured source added after full gate'
inventory = json.loads((out / 'batch-2-full-inventory.json').read_text(encoding='utf-8'))
assert inventory['status'] == 'PASS' and inventory['current_cases'] == 991 and inventory['current_assertions'] == 14421
starting = json.loads((out / 'starting-checkpoint.json').read_text(encoding='utf-8'))
initial = {row['path']:row for row in starting['files']}
new_reports = ['accessibility-audit.md','design-system-audit.md','ui-ux-audit.md']
for name in new_reports:
    path = 'docs/finalization/' + name
    assert hashlib.sha256((root / path).read_bytes()).hexdigest() == initial[path]['sha256'], path
    assert hashlib.sha256((out / 'originals' / path).read_bytes()).hexdigest() == initial[path]['sha256']
status_path = out / 'finding-status.json'
status = json.loads(status_path.read_text(encoding='utf-8'))
assert len(status['findings']) == 31
updates = {
    'UX-01':'CLOSED: named sign-in feedback and accountless recovery separation; local regression qualified',
    'A11Y-01':'CLOSED: scoped inline/modal/toast contrast qualified; other SC 1.4.3 failures remain under A11Y-05',
    'A11Y-09':'CLOSED: live status/landing focus restoration, trap, resize and backdrop checks qualified',
}
for row in status['findings']:
    if row['id'] in updates:
        row['status'] = updates[row['id']]
        row['evidence'] = 'implementation-20261217/batch-2-report.md'
remaining = [row for row in status['findings'] if not row['status'].startswith(('CLOSED','SUPERSEDED'))]
assert len(remaining) == 23
summary = '''<!-- IMPLEMENTATION-20261217-START -->
## Current execution - 18 December 2026

**DTC EMS. Batch 2 locally qualified; production approval withheld.** The user authorizes all remaining dependency-ordered batches without routine approval stops. Batch 0 has conditional local acceptance; REL-03 remains historically closed. UI-01's proposed rename is superseded: retain DTC EMS. Earlier NO-GO/status paragraphs below are historical and are superseded only for authorized local corrective work. [Current findings register](findings-closure-register.md).

**Batch 1 local gates passed:** 984 PHP tests / 14,363 assertions, 112 JavaScript tests, production build, financial/migration/concurrency qualification, Cashier 12 width/theme states, six-role 60 checks and original examination 140 checks. SEC-01 and the additional REL-04/FIN-01 are locally closed. REL-01 operational migration and REL-02 actual runtime/staging transition remain partial. Retained startup/interrupted failures have no exclusive causal explanation; neither assertions nor original worker deadlines were relaxed. [Qualification](evidence/implementation-20261217/batch-1-local-qualification.json). Payment rollback must retain the compatible nullable schema **and null-safe callers**; restoring the demonstrated old caller can return HTTP 500. Never invent dates to reinstate NOT NULL. [Rollback limits](evidence/implementation-20261217/batch-1-report.md).

**Batch 2 local gates passed:** targeted **39 tests / 384 assertions**; complete PHP **991 tests / 14,421 assertions**, native **1:23:54.941**, peak **168 MiB**; JavaScript **112**; production build **64 modules**. All 984 prior case identities remain, plus seven explicit feedback cases. Source hashes match and full sampling is uninterrupted (maximum gap 30.334 seconds). Six-role recheck: **60 states/four security boundaries**; examination recheck: **140 original states**, with saved-record assertions. The new actual public-shell gate passes **24 keyboard/resize/backdrop states** and **36 inline/modal/toast states** at all six requested widths in both themes, with **zero violations in 36 raw axe scans**. Minimum measured text contrast is **5.91:1** for inline/modal errors and **6.32:1** for toast text. UX-01, A11Y-01 and A11Y-09 are locally closed. Six existing login assertions retain their fields/messages/limits and now target Laravel's named signin bag. [Root causes, files, red/green evidence and limits](evidence/implementation-20261217/batch-2-report.md), [qualification/preservation](evidence/implementation-20261217/batch-2-local-qualification.json), [case identity proof](evidence/implementation-20261217/batch-2-full-inventory.json).

All 6,954 starting files are accounted for by the final Batch 2 preservation check; existing changes are restricted to the reviewed source/lock/report allowlist, with no missing or unexpected files. Existing entrance-examination UI files and prior raw evidence remain preserved. No operational migration/data repair, infrastructure/credential change, staging deployment, Git staging or commit was performed. The environment hash comparison is to a separately dated later observation, not an invented initial checkpoint.

**23 findings remain open/partial. Batch 2b is next; no later application batch is complete.** SEC-02 remains an institutional release blocker: no approved MFA/recovery policy/provider. Known authenticated accessibility findings, external deployment/data/recovery requirements, remaining corrective batches, final randomized regression, staging, manual assistive-technology checks and institutional acceptance remain outstanding. Passing these scoped local gates establishes neither whole-site WCAG/ASVS conformance nor production readiness.
<!-- IMPLEMENTATION-20261217-END -->'''
common = ['master-audit-report.md','implementation-plan.md','regression-test-matrix.md','production-readiness-checklist.md',
    'implementation-progress.md','change-log.md','regression-verification-report.md','remaining-findings.md','security-audit.md']
for name in common:
    path = root / 'docs/finalization' / name
    text = path.read_text(encoding='utf-8')
    begin, end = '<!-- IMPLEMENTATION-20261217-START -->', '<!-- IMPLEMENTATION-20261217-END -->'
    assert text.count(begin) == text.count(end) == 1
    block = summary
    if name == 'security-audit.md':
        policy = text[text.index('**SEC-02 (P1)'):].split('\n\n', 1)[0]
        block = block.replace(end, policy + '\n\n' + end)
    path.write_text(text[:text.index(begin)] + block + text[text.index(end)+len(end):], encoding='utf-8')
for name in new_reports:
    path = root / 'docs/finalization' / name
    text = path.read_text(encoding='utf-8')
    title, remainder = text.split('\n', 1)
    detail = ('Current scoped corrections: UX-01, A11Y-01 and A11Y-09 are locally qualified. '
        'Shared error tokens are --dtc-error-text / --dtc-error-surface: light #B91C1C / #FEF2F2, dark #FCA5A5 / #1C0A0A. '
        'Existing sign-in geometry and examination UI remain. Actual status/landing keyboard tests cover all six requested widths and both themes; '
        '36 feedback scans have zero axe violations. The original authenticated contrast/structure/control findings remain open for Batch 2b. '
        'Whole-site WCAG conformance, manual AT and institutional acceptance are not established. '
        '[Exact changed files, tests, source archives and acceptance limits](evidence/implementation-20261217/batch-2-report.md).')
    path.write_text(title + '\n\n' + summary + '\n\n' + detail + '\n' + remainder, encoding='utf-8')
status_path.write_text(json.dumps(status, indent=2), encoding='utf-8')
register = root / 'docs/finalization/findings-closure-register.md'
lines = register.read_text(encoding='utf-8').splitlines()
for index, line in enumerate(lines):
    if line.startswith('| ') and line.split('|')[1].strip() in updates:
        fields = line.split('|')
        fields[4] = ' ' + updates[fields[1].strip()] + ' '
        fields[5] = ' [Batch 2 evidence](evidence/implementation-20261217/batch-2-report.md) '
        lines[index] = '|'.join(fields)
lines[2] = ('18 December 2026. **Batches 1 and 2 locally qualified; production approval withheld.** '
    'Original finding IDs/priorities are retained. REL-03 remains historically closed; SEC-01, REL-04/FIN-01 and UX-01/A11Y-01/A11Y-09 are locally closed. '
    'UI-01 is superseded (retain DTC EMS). **23 findings remain open/partial**, including external deployment/institutional requirements. Batch 2b follows under existing authorization.')
register.write_text('\n'.join(lines) + '\n', encoding='utf-8')
before = json.loads((out / 'batch-1-expanded-preservation-20261218.json').read_text(encoding='utf-8'))
allowed = set(before['reviewed_existing_changes_allowlist'])
changed_source = json.loads((out / 'batch-2-starting-files.json').read_text(encoding='utf-8-sig'))
allowed |= {row['path'] for row in changed_source}
allowed |= {'docs/finalization/' + name for name in new_reports}
if 'docs/finalization/findings-closure-register.md' in initial:
    allowed.add('docs/finalization/findings-closure-register.md')
changed, missing = [], []
for name, row in initial.items():
    path = root / name
    if not path.is_file():
        missing.append(name)
    elif hashlib.sha256(path.read_bytes()).hexdigest() != row['sha256']:
        changed.append(name)
protected = json.loads((out / 'protected-file-observation.json').read_text(encoding='utf-8'))
environment_match = all(hashlib.sha256((root / name).read_bytes()).hexdigest() == digest for name,digest in protected['sha256'].items())
preservation = dict(starting_files=len(initial), unchanged_files=len(initial)-len(changed)-len(missing),
    reviewed_changed_existing_files=sorted(changed), reviewed_allowlist=sorted(allowed), missing_files=missing,
    unexpected_changes=sorted(set(changed)-allowed), environment_matches_later_observation=environment_match)
assert not missing and set(changed) == allowed and environment_match, preservation
git = lambda *args: subprocess.check_output(['git',*args], cwd=root, text=True).strip()
record = dict(date_utc=datetime.now(timezone.utc).isoformat(), status='PASS - local Batch 2 gates',
    production_approval=False, branch=git('branch','--show-current'), commit=git('rev-parse','HEAD'),
    full_tests=991, full_assertions=14421, prior_984_cases_retained=True, javascript_tests=112,
    production_build='PASS, 64 modules; directly served public CSS/JS also verified by browser',
    role_checks=60, security_boundaries=4, examination_checks=140, keyboard_states=24,
    feedback_states=36, raw_axe_scans=36, raw_axe_violations=0, preservation=preservation,
    new_source_since_full_gate=[], findings_locally_closed=list(updates), remaining_findings=len(remaining),
    remaining_priority_counts={priority:sum(row['priority']==priority for row in remaining) for priority in ['P1','P2','P3']},
    remaining_limits='Institutional MFA/recovery policy, operational migration/target deployment, data reconciliation, recovery/staging/manual AT/UAT and remaining batches. No production readiness or final randomized gate claimed.')
destination.write_text(json.dumps(record, indent=2), encoding='utf-8')
with (out / 'batch-2-report.md').open('a', encoding='utf-8') as stream:
    stream.write('\n\n## Local Batch 2 acceptance\n\n**PASS:** complete PHP 991/14,421, all prior 984 identities retained; JavaScript 112, build, role 60/four boundaries, examination 140 and public 24 keyboard/36 feedback states. '
        'All captured source hashes remain unchanged; full sampling maximum gap 30.334 seconds. '
        f'Initial preservation: {len(initial)} files, {preservation["unchanged_files"]} unchanged, {len(changed)} reviewed modifications, none missing/unexpected. '
        'Git diff --check passes. [Qualification and exact allowlist](batch-2-local-qualification.json). '
        'UX-01/A11Y-01/A11Y-09 are locally closed; 23 findings remain open/partial. Batch 2b is authorized next. Production approval remains withheld.\n')
print(json.dumps(dict(status=record['status'], tests=991, assertions=14421, unchanged=preservation['unchanged_files'], reviewed_modifications=len(changed), remaining_findings=len(remaining))))
