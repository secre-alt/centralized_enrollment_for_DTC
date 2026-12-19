"""Summarize the stopped Batch 0 gates; never mutate application or database files."""
import collections
import hashlib
import json
from pathlib import Path
import re
import subprocess
import shutil
import sys
import xml.etree.ElementTree as ET

root = Path(__file__).resolve().parents[6]
base = root / 'docs/finalization'
out = base / 'evidence/phase2/start'
start = json.loads((out / 'working-tree.json').read_text(encoding='utf-8'))
documents_only = '--documents-only' in sys.argv


def file_hash(path):
    digest = hashlib.sha256()
    with path.open('rb') as handle:
        while chunk := handle.read(1024 * 1024):
            digest.update(chunk)
    return digest.hexdigest()


assert file_hash(root / 'composer.lock') == hashlib.sha256((root / 'composer.lock').read_bytes()).hexdigest()
full = list(ET.parse(out / 'phpunit-batch0-full-junit.xml').getroot().iter('testcase'))
focused = list(ET.parse(out / 'focused-worker-session-rerun-junit.xml').getroot().iter('testcase'))
assert len(full) == 958 and len(focused) == 12
assert sum(c.find('failure') is not None for c in full) == 2
assert sum(c.find('failure') is not None for c in focused) == 1
assert sum(int(c.get('assertions', 0)) for c in full) == 14175
assert sum(int(c.get('assertions', 0)) for c in focused) == 92

existing_changes = []
for number, item in enumerate([] if documents_only else start['files']):
    if number % 250 == 0:
        (out / 'finalizer-stage.txt').write_text('Initial hash checkpoint ' + str(number) + ': ' + item['path'], encoding='utf-8')
    p = root / item['path']
    if not p.is_file() or file_hash(p) != item['sha256']:
        existing_changes.append(item['path'])
unexpected = [p for p in existing_changes if not p.startswith('docs/finalization/')]
assert not unexpected, 'Preserve unexpected external changes: ' + repr(unexpected)

backup = out / 'documents-before-finalization-retry'
backup.mkdir(exist_ok=True)
for document in base.glob('*.md'):
    if not (backup / document.name).exists():
        shutil.copy2(document, backup / document.name)

common = '''15 December 2026, Asia/Manila. Authorized scope: **Batch 0 only**, explicitly selected by the user. **Halted at a failed regression gate; Batch 0 is not accepted and no later batch has started. Production approval remains withheld.**
'''
(out / 'finalizer-stage.txt').write_text('Writing final documentation', encoding='utf-8')

(base / 'implementation-progress.md').write_text('''# Batch 0 implementation progress

''' + common + '''
The original reference remains 958 passing PHP tests / 14,190 assertions and 112 passing JavaScript tests. Current results are separate and must not be presented as that passing reference.

- Reviewed all ten reports, current source and the dirty working tree. The starting inventory records **72 tracked modifications and 58 untracked entries**, with **2,529 existing source/document hashes** and the pre-existing tracked patch. See `evidence/phase2/start/preexisting-changes.csv` and `working-tree.json`.
- Retained application/controller/service/migration/view/CSS/JavaScript/test changes: **none**. The last completed interim comparison checked all 2,529 captured files and found only the roadmap documentation changed. Final end-of-execution comparison is incomplete because the checker/command runner stalled; no final full-file preservation certification is claimed. Only audit/roadmap/tracking documents and diagnostic evidence are intentionally retained.
- An early scope mistake began Batch 1 while the numbering question was pending. It was withdrawn after the user's answer: exact original lock bytes restored; all **125 installed package versions/source references** match the original lock; the agent's draft upgrade test removed; temporary MySQL stopped and its newly downloaded binaries/data removed. Global Composer, shared MariaDB, operational schema, records and settings were unchanged. `batch1-withdrawal.json` and `withdrawn-batch1/` retain the evidence. Ignored vendor files had no original byte-hash checkpoint, so undocumented vendor customizations cannot be certified byte for byte.
- Full PHP rerun completed **958 tests / 14,175 assertions, 2 failures, zero errors/skips**, in 57m56s. All 958 identifiers match the passing reference. Failures concern consultation lock-wait observation and automatic-section worker completion deadlines.
- Focused worker/session rerun completed **12 tests / 92 assertions, 1 failure**, in 14m36s. Consultation, account-session, notification inactivity and actual-database guard cases pass. Automatic-section workers did not create ready markers within the unchanged 25-second lock-wait deadline. No overbooking result was demonstrated; the intended postcondition assertions were not reached in that failed case.
- Resource observation: about **91.7% CPU and 735 MB available memory**. Command execution also stalled. This supports an environment/worker-startup investigation, not a proven sole cause or an accepted application fix. No deadline or lock-wait proof was relaxed.
- JavaScript **112 pass**, no failures/skips. Frontend build passes on the controlled rerun (Vite 7.3.8, 64 modules, 132.27kB JS / 48.98kB gzip), writing to audit output and preserving the public build. Initial sandbox access failure is retained separately.
- Fresh Playwright and axe execution **stopped before launch** because the focused DB gate still fails. An audit-only forced file-session polling copy is prepared, retains all original assertion lines, and is explicitly **unrun**. Earlier baseline browser results remain historical evidence, not a new pass.

No finding is newly resolved. The 29 current items remain open (14 P1, 13 P2, 2 P3); QA-01 remains a closed historical incident. The new failed verification is not classified as confirmed academic data corruption.

Next work remains Batch 0: diagnose worker readiness/startup under a responsive, controlled environment, rerun affected cases and the complete PHP gate without weakening checks, then run the unchanged examination journey, applicable accessibility checks and prepared polling reproduction. Only after passing gates and review should Batch 1 be considered. REL-03 correction stays in Batch 2; PERF-02 profiling/correction stays in Batch 7.

See [verification](regression-verification-report.md), [change log](change-log.md), [remaining findings](remaining-findings.md) and [roadmap](implementation-plan.md).
''', encoding='utf-8')

(base / 'regression-verification-report.md').write_text('''# Batch 0 regression verification

''' + common + '''
| Gate | Current result | Evidence / limitation |
| --- | --- | --- |
| Candidate preservation | Last completed 2,529-file interim check: only roadmap changed. Final comparison incomplete | Original lock restored byte for byte; no stage/commit/reset. Vendor verification is by 125 locked versions/references, not an unavailable original vendor byte snapshot. No final full-file certification. |
| Full configured PHP | **FAILED: 958 tests / 14,175 assertions; 956 pass, 2 fail; zero errors/skips** | `evidence/phase2/start/phpunit-batch0-full.txt`, JUnit and `full-suite-comparison.json`. Same exact 958 identifiers, 57m56.609s, 166MiB. |
| Targeted workers/session safeguards | **FAILED: 12 tests / 92 assertions; 11 pass, 1 fail** | `focused-worker-session-rerun.txt` and JUnit; 14m35.973s, 86MiB. Consultation passes; automatic-section readiness still fails. |
| Complete JavaScript | **PASSED: 112**, zero failures/skips | `javascript-tests.txt`; source and JS lockfile unchanged. |
| Frontend build | **PASSED controlled rerun** | `frontend-build-rerun.txt`, isolated `frontend-build/`; Vite 7.3.8, 64 modules. Original sandbox esbuild access failure retained in `frontend-build.txt`. Not a Docker/staging build acceptance. |
| Dependency security | **Known baseline failure: 16 advisories / 4 packages** | `composer-audit-restored.json`; original lock restored. Withdrawn zero-advisory result is not this candidate. npm response has zero advisories; excludes CDN assets. |
| Confirmation inventory | Completed, source-only | `confirmation-inventory.txt`; not fresh role/browser acceptance. |
| Playwright / axe | **NOT RUN in this execution** after the failed DB gate | Original audit browser logs remain historical. Prepared poll probe and four planned Registrar scans were not executed. No new cross-role or accessibility acceptance claimed. |
| Staging / AT / restore / institutional UAT | **NOT RUN** | Release approval remains withheld. |

## Failure diagnosis and acceptance

1. `ConsultationConcurrencyTest::test_waiting_bookings_and_reschedules_see_committed_closures` failed its 20-second observation requirement at `tests/Feature/ConsultationConcurrencyTest.php:221`. Its focused rerun passes. The fixture freezes the clock at 08:00; simple wall-time expiry does not explain it.
2. `EnrollmentAutomaticSectionsConcurrencyTest::test_two_students_competing_for_last_group_seat_leave_one_on_prepayment_hold` failed its worker-completion requirement at `tests/Feature/EnrollmentAutomaticSectionsConcurrencyTest.php:100`. In the focused run it failed earlier at `:93`: neither worker produced a ready marker within 25 seconds; captured stdout/stderr were empty. The failure occurs before seat/financial postconditions are established.

Observed CPU/memory pressure and command stalls are recorded in `environment-slow-run.json`. Precise OS/bootstrap delay versus another cause remains unresolved. No original assertion, worker deadline, test expectation, role boundary or business rule was changed. No passing full gate is inferred from focused results.

The 15-assertion difference is accounted for in `assertion-count-comparison.json`: each failed case stops six assertions early (12 total). A passing recovery/refund race takes the valid recovery-wins branch, which has three fewer assertions than its refund-wins branch (`tests/Feature/EnrollmentTransitionConcurrencyTest.php:124`). No case or assertion was removed. This explains the count difference; it does not make the gate pass.

## Stop and resume conditions

Batch 0 is halted at the failed gate. Establish responsive test conditions and capture worker startup/readiness/lock timing without relaxing proof. Reproduce/resolve the verification failure, then rerun focused and full PHP/JS/build/security gates as appropriate and the examination browser baseline. The prepared file-session probe holds POST redirect delivery while the same cookie jar polls; it is a planned interleaving, not proof of simultaneous session-write safety. Failed/validation-rejected and other-workflow flash overlap checks remain Batch 2 requirements.

The original 958 / 14,190 passing reference, this failed full run, focused rerun and withdrawn early Batch 1 outputs remain separate. Do not add their assertions together or relabel them as one passing regression run.
''', encoding='utf-8')

(base / 'change-log.md').write_text('''# Batch 0 change log

''' + common + '''
| Scope | Retained change / evidence | Verification status |
| --- | --- | --- |
| Candidate identity | Captured current source/document hashes, 130 dirty-tree entries and original tracked patch. | Source preservation checked separately from gate acceptance. No version-control mutation. |
| Audit/roadmap | Clarified Batch 0-only authorization; expanded Batch 2 success/failure/validation/other-workflow flash and concurrent-write acceptance; expanded Batch 7 retrieval/hydration/Blade/PDF profiling, completeness/totals/format/filter/authorization and bounded-memory alternatives. | Proposal requirements only; no corrective behavior implemented. |
| Verification | Fresh full/focused PHP, complete JS, security advisory check, source inventory and isolated frontend build evidence. | PHP gate fails; JS/build pass; known advisories remain. |
| Browser reproduction | Audit-only copies of the current examination fixture/journey, original assertion lines retained, with a held-redirect file-session poll and four planned axe scans. | Prepared, **not executed** because the DB gate remains failed. Original tests unchanged. |
| Withdrawn scope error | Temporary five-package update, own draft upgrade test and separate portable MySQL. | Exact original lock bytes and 125 installed package versions/references restored; own new test removed; MySQL stopped and owned binaries/data removed. Logs archived under `withdrawn-batch1/`; not corrected-finding evidence. |

Application source files modified: **none retained**. No migration/commands are required for application behavior from this batch. No operational migration, seeder, delivery, data repair, real mail, refund, deployment or infrastructure change occurred.

The withdrawn draft upgrade test failed because it compared an unrefreshed Eloquent attribute array against a refreshed database row. It was removed with the unauthorized early Batch 1 work, not by weakening an established baseline test. That output is not an application data-loss finding.

**Findings resolved: none.** REL-03 (P2) and PERF-02 (P2) remain open with their original roots/evidence and expanded future acceptance. SEC-01/REL-01/REL-02 remain deferred Batch 1 findings. For every current finding, authoritative role/source/reproduction/root/dependencies/acceptance remain in the [master register](master-audit-report.md).

Before/after: the initial passing reference remains 958 / 14,190 and JS 112. Current full gate is 958 / 14,175 with two worker-timing failures; focused is 12 / 92 with one readiness failure. New evidence does not establish current regression acceptance or production readiness. See [verification](regression-verification-report.md) and `evidence/phase2/start/` for exact logs and preservation records.
''', encoding='utf-8')

master = (base / 'master-audit-report.md').read_text(encoding='utf-8')
rows = re.findall(r'^\| ([A-Z][A-Z0-9]+-\d+) \| (P[0-3]) \| ([^|]+) \| ([^|]+) \|$', master, re.M)
batch = {'SEC-01': '1', 'REL-01': '1', 'REL-02': '1', 'REL-03': '2', 'UX-01': '2', 'A11Y-01': '2', 'A11Y-09': '2', 'SEC-02': '4', 'DATA-01': '5', 'DATA-02': '5', 'REC-01': '5', 'PERF-01': '7', 'PERF-02': '7'}
lines = ['# Remaining findings after stopped Batch 0', '', common, 'No corrective finding is closed. The original 29 current items remain open.', '', '| ID | Priority | Finding | Next corrective batch |', '| --- | --- | --- | --- |']
priorities = collections.Counter()
for ident, priority, title, _ in rows:
    if ident == 'QA-01':
        continue
    priorities[priority] += 1
    value = batch.get(ident, '2b' if ident in {'A11Y-03', 'A11Y-04', 'A11Y-05', 'A11Y-06', 'A11Y-07', 'A11Y-08'} else '3' if ident.startswith('SEC-') else '6')
    lines.append(f'| {ident} | {priority} | {title.strip()} | {value} — deferred |')
assert priorities == {'P1': 14, 'P2': 13, 'P3': 2}, priorities
lines += ['', 'QA-01 remains a closed historical shared-fixture contamination incident. The new failed worker-timing/readiness gates are a **verification blocker under investigation**, not a confirmed new application data-integrity defect or proof that the old contamination recurred.', '', 'Next authorized work is to finish Batch 0 verification under responsive conditions. Recommended subsequent implementation remains Batch 1, only after Batch 0 gates pass and results are reviewed. No later batch is started. Staging, assistive technology, recovery drills and institutional UAT remain outstanding.', '', 'See [progress](implementation-progress.md), [verification](regression-verification-report.md), [roadmap](implementation-plan.md) and [full finding definitions](master-audit-report.md).']
(base / 'remaining-findings.md').write_text('\n'.join(lines) + '\n', encoding='utf-8')

followup = '''
## Phase 2 — stopped Batch 0 follow-up

The user explicitly selected Batch 0 only. [Progress](implementation-progress.md), [change log](change-log.md), [current verification](regression-verification-report.md) and [remaining findings](remaining-findings.md) record the execution separately from this historical baseline. No corrective application change is retained. The new full run has 958 tests / 14,175 assertions with two worker-timing failures; focused 12 / 92 still has one readiness failure. Batch 0 is not accepted; no subsequent batch starts. Fresh browser/axe checks were stopped before launch. All 29 current findings remain open; no production approval is granted.
'''
if '## Phase 2 — stopped Batch 0 follow-up' not in master:
    (base / 'master-audit-report.md').write_text(master + followup, encoding='utf-8')
p = base / 'regression-test-matrix.md'
if '## Phase 2 — stopped Batch 0 follow-up' not in p.read_text(encoding='utf-8'):
    p.write_text(p.read_text(encoding='utf-8') + followup.replace('this historical baseline', 'the original passing baseline') + '\nCurrent logs: `evidence/phase2/start/phpunit-batch0-full*`, `focused-worker-session-rerun*`, `full-suite-comparison.json`, `assertion-count-comparison.json`, `javascript-tests.txt` and `frontend-build-rerun.txt`. No original test or assertion was altered.\n', encoding='utf-8')
p = base / 'production-readiness-checklist.md'
t = p.read_text(encoding='utf-8')
t = re.sub(r'^\| Regression \|.*$', '| Regression | Original reference passes; current Batch 0 full/focused worker gates fail | QA diagnoses and resolves readiness/deadline failures without weakened assertions, reruns full gates and examination browser checks, then submits Batch 0 for review. Current evidence is in regression-verification-report.md. |', t, flags=re.M)
if 'Batch 0 follow-up:' not in t:
    t += '\nBatch 0 follow-up: [current verification](regression-verification-report.md) is **not accepted**. No current finding, deployment gate or institutional acceptance is closed by this execution.\n'
p.write_text(t, encoding='utf-8')

if documents_only:
    result = {'authorized_batch': 0, 'acceptance': 'halted; full and focused PHP gates fail',
              'documentation': 'Four required tracking reports finalized; audit cross-links updated',
              'last_completed_preservation': 'interim-preservation.json: 2529 files; only roadmap changed',
              'final_preservation': 'incomplete; helper stalled and was stopped',
              'retained_application_changes_known': [], 'browser_execution': 'not started after failed PHP gate',
              'full_tests': 958, 'full_assertions': 14175, 'full_failures': 2,
              'focused_tests': 12, 'focused_assertions': 92, 'focused_failures': 1,
              'findings_open': dict(priorities)}
    (out / 'documentation-finalization.json').write_text(json.dumps(result, indent=2), encoding='utf-8')
    (out / 'run-state.json').write_text(json.dumps(result, indent=2), encoding='utf-8')
    (out / 'finalizer-stage.txt').write_text('Documentation complete; final preservation incomplete', encoding='utf-8')
    print(json.dumps(result, indent=2))
    sys.exit(0)

changed = []
for number, item in enumerate(start['files']):
    if number % 250 == 0:
        (out / 'finalizer-stage.txt').write_text('Final hash checkpoint ' + str(number) + ': ' + item['path'], encoding='utf-8')
    p = root / item['path']
    if not p.is_file() or file_hash(p) != item['sha256']:
        changed.append(item['path'])
assert all(p.startswith('docs/finalization/') for p in changed), changed
known = {p['path'] for p in start['files']}
(out / 'finalizer-stage.txt').write_text('Checking registered file inventory', encoding='utf-8')
registered = subprocess.check_output(['git', '-c', 'core.fsmonitor=false', 'ls-files', '--cached', '--others', '--exclude-standard', '-z'], cwd=root, timeout=45).decode().split('\0')
new_outside = [p for p in registered if p and p not in known and not p.startswith('docs/finalization/') and not Path(p).name.startswith('.env')]
assert not new_outside, new_outside
result = {'authorized_batch': 0, 'acceptance': 'halted; full and focused PHP gates fail', 'checked_existing_files': len(start['files']), 'changed_existing_files': changed, 'new_non_audit_files': new_outside, 'retained_application_changes': [], 'branch': subprocess.check_output(['git', 'branch', '--show-current'], cwd=root).decode().strip(), 'commit': subprocess.check_output(['git', 'rev-parse', 'HEAD'], cwd=root).decode().strip(), 'findings_open': dict(priorities), 'browser_execution': 'not started after failed PHP gate'}
(out / 'final-batch0-summary.json').write_text(json.dumps(result, indent=2), encoding='utf-8')
(out / 'run-state.json').write_text(json.dumps({'authorized_batch': 0, 'status': 'halted at failed gate; no active database suite', 'full_tests': 958, 'full_assertions': 14175, 'full_failures': 2, 'focused_tests': 12, 'focused_assertions': 92, 'focused_failures': 1, 'browsers': 'prepared but not executed', 'retained_application_changes': []}, indent=2), encoding='utf-8')
print(json.dumps(result, indent=2))
(out / 'finalizer-stage.txt').write_text('Completed', encoding='utf-8')
