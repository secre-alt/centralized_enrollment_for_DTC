"""Publish the evidence-based closure review; preserve finding IDs and historical reports."""
import json
import re
import xml.etree.ElementTree as ET
from pathlib import Path

out = Path(__file__).resolve().parent
base = out.parents[2]
proof = json.loads((out/'regression-comparison.json').read_text(encoding='utf-8'))
poll = json.loads((out/'polling-summary.json').read_text(encoding='utf-8'))
vendor = json.loads((out/'vendor-comparison.json').read_text(encoding='utf-8'))
axe = json.loads((out/'accessibility-summary.json').read_text(encoding='utf-8'))
assert poll['core_repetitions'] == 3 and vendor['package_bytes_match'] and axe['scan_count'] == 12
assert proof['same_958_php_identifiers'] and proof['same_112_js_identifiers'] and proof['same_140_viewport_identifiers']
php = proof['full_php']
investigation_cases = list(ET.parse(out/'failure-investigation-junit.xml').getroot().iter('testcase'))
assert len(investigation_cases) == 5
investigation = {'tests':5,'assertions':sum(int(c.get('assertions',0)) for c in investigation_cases),
    'failures':sum(c.find('failure') is not None for c in investigation_cases),
    'errors':sum(c.find('error') is not None for c in investigation_cases),
    'skipped':sum(c.find('skipped') is not None for c in investigation_cases)}
investigation_text = f"One bounded isolated rerun of the five exact failures: {investigation['tests']} tests / {investigation['assertions']} assertions, {investigation['failures']} failures, {investigation['errors']} errors, {investigation['skipped']} skips. Source assertions, deadlines, session inactivity enforcement and lock-wait proofs were unchanged. This diagnostic does not replace the failed complete gate or establish the precise worker-failure cause. Evidence: `failure-investigation.txt` and JUnit."
evidence = 'evidence/phase2/closure/'
full = f"{php['tests']} tests / {php['assertions']:,} assertions; {php['failures']} failures, {php['errors']} errors, {php['skipped']} skips"
php_status = 'FAIL' if php['failures'] or php['errors'] or php['skipped'] else 'PASS'
intro = '**Batch 0 verification closure only. Recommendation: NO-GO. Production approval remains withheld.** No application corrections, subsequent batches, operational settings or operational data changes are included.'
gate_table = f'''| Requirement | Status | Current evidence and limits |
| --- | --- | --- |
| Candidate / user UI preservation | PASS, subject to final comparison | 2,529-file closure checkpoint; final `preservation-final.json`; unchanged application source, registered tests and lockfiles required. |
| Live polling reproduction | PASS verification; FAIL application behavior | Three core runs, two expanded-control runs; real file-session HTTP, enabled navbar polling, distinct PHP processes sharing a session; REL-03 remains Batch 2. |
| Saved records / synthetic financial boundaries | PASS | Eight sessions, result version 3 / failed draft, seven events; zero payments and student profiles in each completed poll fixture. |
| Accessibility export completeness | PASS | 12/12 raw axe exports at all requested widths/themes, Registrar examination editor; four violated rule categories, incomplete contrast review retained. |
| Accessibility correctness / full WCAG conformance | FAIL known findings / PARTIAL verification | A11Y-03/05/06 corroborated; automated scans do not establish WCAG 2.2 AA. Manual assistive-technology checks NOT TESTED here. |
| Browser journey | PARTIAL / reliability FAIL | First attempt failed missing result-validation panel; traced diagnostic passed all original 140 checks / 11 PHP assertions. Cause of the specific first failure not proven; no silent retry acceptance. |
| Existing worker/session scenarios | PASS, three repetitions | 13 tests each; 122 / 125 / 122 assertions. Real lock-wait proofs and deadlines unchanged. This is bounded repetition, not universal reliability proof. |
| Complete PHPUnit | {php_status} | {full}. Same 958 identifiers as established baseline. See exact failures below. |
| Complete JavaScript | PASS | 112 tests, zero failures/skips; all original identifiers retained; `javascript-final.txt`. |
| Production frontend build | PASS | Vite 7.3.8, 64 modules, 2.91s; audit-only output, `public/build` unchanged. |
| Present dependency reproducibility | PASS | 125 locked identities and 12,222 package files match separate install; Composer validation and all platform requirements pass. Active vendor untouched. |
| Historical dependency byte provenance | PARTIAL | No original vendor checksum exists. Historical byte equality cannot be reconstructed; this is not evidence of a current mismatch. |
| Timing reliability overall | PARTIAL / mandatory gate unsatisfied | Focused workers pass three times; browser is mixed; full-suite failures must be dispositioned. Resource samples are not proof of causation. |
| Staging / recovery drills / institutional UAT | NOT TESTED | Deferred production acceptance requirements, not substitutes for current gates. |
'''
failures = []
for item in proof['failed_cases']:
    failures.append(f"- `{item['class']}::{item['test']}`\n\n```text\n{item['failure'].strip()}\n```\n")
failure_section = '\n'.join(failures) if failures else 'No failures in this full run. The earlier browser failure and remaining reliability limit are still retained.'
verification = f'''# Batch 0 closure regression verification

16 December 2026, Asia/Manila. {intro}

Candidate: `main`, commit `337ba62adac40cb09dfa55f6f63f6ae6d506669b`, plus the preserved dirty tree: 72 tracked modifications and 58 untracked status entries, 2,529 previously captured files. Original snapshots are under `evidence/phase2/start/`; this execution is under `{evidence}`. Prior versions of all 14 reports are preserved in `{evidence}prior-reports/`.

Runtime: Laravel 13.44.1, PHP 8.4.28, PHPUnit 12.5.45, Node 24.21.0, npm 11.19, Composer 2.8.8, Edge 159.0.4402.55. Windows; local MariaDB 10.4.32 / MySQL driver. Database suites run sequentially on actual `dtc_testing`, with array mail and no operational seeders/migrations. Browser fixtures use file sessions, ephemeral localhost servers, normal production middleware/authentication/CSRF and isolated uploads. Neither target MySQL 8.4 nor staging was tested.

{gate_table}
## Full-suite failures and investigation

{failure_section}

The final full result supersedes historical passing counts for this execution. Earlier failures are not converted to application defects solely because a test failed. Do not widen deadlines, skip tests, remove assertions or modify business expectations to obtain acceptance. Investigation and any focused rerun evidence are recorded separately; a targeted pass cannot substitute for a passing full gate.

The same 958 identifiers remain. Compared with 14,190 baseline assertions, the current 14,098 total is 92 lower: 89 assertions were not reached after the five failures (5 replacement-race, 10 manual-placement, 10 block-placement, 8 duplicate-approval, 56 filter assertions), plus the existing valid recovery-wins branch's three-assertion difference. No source assertion was removed. Approximate cumulative JUnit timing places the filter test across the recorded standby/hibernate interval; its actual rejection message is session inactivity. The four worker failures precede that long interval in the approximate reconstruction, so standby must not be claimed as their proven cause. See `{evidence}failure-timing-correlation.json`; runner overhead makes those boundaries approximate.

{investigation_text}

## Live polling evidence and reproducibility

See [validated polling summary]({evidence}polling-summary.json), [reproduction instructions]({evidence}README.md), and the three `browser-artifacts/poll-*` sets. Control save and passed-result feedback are present in server HTML and rendered screenshots. Completing one or three polls before the redirect removes success/errors/old input. A second PHP process held after reading the same session overwrites newer flash after a save; hashed session identity, distinct PIDs and before/after events prove that order. Slow-network navigation uses CDP 750ms latency and bounded throughput. No polling script was disabled. Navbar requests returned normal JSON; navigation-aborted polls are retained in network evidence, not hidden.

Expanded controls distinguish a failed official outcome from a failed command: the failed outcome saves as a draft; stale version and blank evidence reject without overwriting the draft. Their feedback disappears with polling. Profile-language success feedback reproduces the same cross-workflow issue. Eight saved sessions, five creation events, two result-record events, final attempt version 3 / failed, zero payments and zero student profiles are verified. Records are preserved even when feedback is lost.

The first closure probe was invalid because its synthetic fixture had no approved examination policy. It reached validation rejection before the intended save. That source/log is retained as `poll-1-invalid`; it is a harness failure, not a successful-save defect proof. The fixed fixture configures policy only in `dtc_testing`. The first ordinary journey's missing error panel has no exact session-order proof; it is compatible with REL-03 but its specific cause remains unproven.

Source: `app/Http/Controllers/Staff/EntranceExaminationController.php` createSession/result; `resources/views/registrar/entrance-examinations/index.blade.php:18`; `resources/views/partials/examination-errors.blade.php`; `app/Http/Controllers/NotificationController.php:46`; `app/Http/Middleware/EnforceAccountSession.php:47`; Laravel `Session/Store::save/ageFlashData`. Sequential polls age unrelated flash; concurrent file-session saves can replace newer flash with a stale store. Poll activity markers remain unchanged in trace and the existing idle-session tests pass. **REL-03 / P2 remains open in Batch 2**, including once-only delivery and idle/security invariants. No fix was implemented.

## Accessibility exports

[Consolidated summary]({evidence}accessibility-summary.md) and [full machine-readable mapping]({evidence}accessibility-summary.json) link all 12 raw scans: `/staff/entrance-examinations`, Registrar, session editor open, 320/375/430/768/1366/1920px × light/dark, axe 4.14.1 / Edge. Applicable tags are WCAG2 A/AA, WCAG2.1 A/AA and WCAG2.2 AA. Each export retains affected selectors/markup, severity, pass/inapplicable results and incomplete checks. Violated categories: `aria-required-children`, `listitem` (A11Y-03), `color-contrast` (A11Y-05), `label-content-name-mismatch` (A11Y-06). Incomplete contrast checks remain manual work. Do not treat repeat occurrences across widths as new findings or equate axe impact “critical” with P0.

The separate original journey retains all 140 viewport/theme identities and every assertion line. The audit copy replaces its 450ms settling delay with fonts-ready and bounded stable geometry across animation frames. Registered source remains untouched. Three screenshots were visually inspected: dark 375px editor, normal-save feedback and interleaved-save missing feedback. The fixed footer appears within full-page captures; that image artifact alone is not proof of inaccessible controls. Full journey trial-click assertions establish only their exercised scope.

## Timing and race outcomes

Original concurrency tests already synchronize against actual MySQL LOCK WAIT rows and worker result files with bounded deadlines. Their 100ms polling intervals check observable state; they are not assumptions that a transaction finished. No deadline, worker, offering-lock proof or assertion was changed. Three focused repetitions passed: 13/122, 13/125, 13/122, exercising both race outcomes. The initial browser sequence stopped on failure; the subsequent traced run is diagnostic, not an unlimited retry.

`EnrollmentTransitionConcurrencyTest::test_recovery_and_refund_confirmation_cannot_both_commit`, lines 114–139: both branches require exactly one commit and one rejected transition, preserve original verified payment status/amount/receipt/date/actors/enrollment identity, and retain exactly one payment. Recovery wins: pending academic enrollment, refund not required, null refund reference, one open revision (23 assertions). Refund wins: rejected enrollment, separately recorded exact refund reference/confirmer/time, no revision (26 assertions). The three extra assertions verify the additional refund metadata. These are valid existing branches, not removed assertions; no test expectation changed. A passing nondeterministic race does not prove every possible schedule, but both valid branches executed in the three repetitions.

Host samples: 97.85% CPU / 456.4MiB available / 94% memory load at closure; continuation 81.84% / 522.77MiB / 93%. User reports no other heavy workload. Read-only Windows events in `{evidence}power-observation.json` confirm Modern Standby/hibernate/resume during this full run; Power-Troubleshooter records low-power time 02:49:57Z to wake 08:24:42Z on 16 December. Native elapsed totals include that interruption and must not be reported as uninterrupted execution performance. This is not proof of the precise cause of every failure. No power setting, unrelated process or operational server was changed. The full suite remained the only database suite; browser and worker fixtures were sequential.

## Dependency integrity assessment

Composer validation and current platform checks pass. [Package comparison]({evidence}vendor-comparison.json): all 125 installed package versions/source references match the unchanged lock; all 12,222 package files match a separate lockfile installation with plugins/scripts disabled. Active vendor was not overwritten. Generated autoload metadata and bin launchers vary with install paths and are outside package-root byte comparison. Original lock SHA-256: `e3391e9fb7082f889ffee08382cd7e80c9f560a79ec4e04ba21820176210aa08`; all four manifest/lock hashes are in the checkpoint and final preservation result.

The separate current install resolves the practical package-byte uncertainty for present reproducibility. Historical vendor bytes cannot be certified without an original hash/backup; that provenance limit alone does not indicate current corruption or require an unrelated dependency upgrade during Batch 0. SEC-01's 16 known Composer advisories across four packages remain a Batch 1 correction; the withdrawn zero-advisory package resolution is not this candidate.

## Acceptance and remaining work

**NO-GO:** mandatory complete regression and browser/timing reliability acceptance are unsatisfied or mixed. The later passing diagnostic is not sufficient to erase a prior unexplained failure. Preserve the current candidate and close exact full-suite causes on an exclusive, responsive test environment; repeat affected scenarios and the full gate without weakening meaningful checks. No Batch 1 work begins automatically.

All original 29 application findings remain open: 14 P1, 13 P2, 2 P3. QA-01 stays historically closed; do not call timing failures proof of old fixture contamination without evidence. REL-03 is assigned Batch 2; PERF-02's complete 2,001-record report profiling/correction remains Batch 7. Unrelated findings need not be fixed to accept a baseline-only batch, but required verification gates still must be satisfied.

Production remains withheld pending corrective implementation, staging acceptance, manual accessibility verification, backup/restore drills and institutional UAT. Final file preservation and local documentation validation are in `{evidence}preservation-final.json` and `{evidence}document-validation.json`. No staging, commit, push, reset, active vendor overwrite or operational records change was performed.
'''
(base/'regression-verification-report.md').write_text(verification,encoding='utf-8')
progress = f'''# Batch 0 verification closure review

16 December 2026, Asia/Manila. {intro}

## Executive summary

Live polling and missing axe exports are now evidenced. Three successful real-HTTP characterizations prove feedback/old-input loss while retaining saved records. All 12 requested Registrar axe states exported. Present dependencies reproduce exactly at package-file level. The first ordinary browser journey failed; its traced diagnostic passed all 140 checks. Three focused concurrency/session repetitions passed both valid race branches. Latest full PHPUnit: **{php_status} — {full}**. JavaScript: **112 passed**. Production build: **PASS**.

## Verification gaps and resolutions

{gate_table}
## Evidence and affected modules

REL-03 (P2), Registrar examination/session/result and staff profile feedback: web-session flash ages on poll requests and stale concurrent file stores can overwrite new flash. This verification-only execution changes no controller, session middleware, Blade, CSS, JavaScript application asset or registered test. Guarded audit fixtures add passive traces, two-process barriers and exact reproduction. [Polling evidence]({evidence}polling-summary.json), [accessibility exports]({evidence}accessibility-summary.md), and [regression details](regression-verification-report.md) contain scopes, source references, checks and risks.

## Working tree and dependency checkpoint

Branch `main`, commit `337ba62adac40cb09dfa55f6f63f6ae6d506669b`, dirty tree 72 tracked / 58 untracked status entries. All 2,529 prior source/document entries captured before execution. Existing entrance-examination UI and every unrelated local file are preserved; the final hash/Git comparison must pass before delivery. All four dependency manifests/locks are unchanged. All 125 package identities / 12,222 package files match a separate locked install; historical vendor provenance remains unprovable without a prior checksum.

## Remaining findings and blockers

No application finding was corrected. The original 29 remain: 14 P1, 13 P2, 2 P3. REL-03 is now reliably documented, assigned Batch 2; accessibility evidence corroborates A11Y-03/05/06, assigned Batch 2b. SEC-01/REL-01/REL-02 remain deferred Batch 1 prerequisites. PERF-02 stays Batch 7; large PDF generation was not changed or rerun here. Exact latest failures and browser mixed results remain mandatory acceptance blockers, not an excuse to implement unrelated fixes.

## Files modified

Closure updates: `implementation-progress.md`, `regression-verification-report.md`, `change-log.md`, `remaining-findings.md`, `regression-test-matrix.md`, `master-audit-report.md`, `production-readiness-checklist.md`. New audit-only tooling, raw JSON/PNG/logs/JUnit, lock hashes, manifests and prior-report snapshots are under `{evidence}`; the final manifest enumerates these files. The separate dependency installation lives in ignored disposable testing storage. No application source, dependency lock, registered test, operational setting or database record is modified.

## Recommendation

Retain **NO-GO** and finish only the outstanding Batch 0 gate investigation. A passing full regression and a documented browser reliability disposition are required before recommending acceptance. Then present the result for review; Batch 1 must not begin automatically. Production approval remains withheld for correction, staging, manual accessibility, recovery drills and institutional UAT.
'''
(base/'implementation-progress.md').write_text(progress,encoding='utf-8')

remaining = (base/'remaining-findings.md').read_text(encoding='utf-8')
table_start = remaining.index('| ID | Priority |')
table_end = remaining.index('\n\n',table_start)
table = remaining[table_start:table_end]
assert len(re.findall(r'^\| [A-Z][A-Z0-9]*-\d+ \|',table,re.M)) == 29
(base/'remaining-findings.md').write_text(f'''# Remaining findings after Batch 0 closure verification

16 December 2026, Asia/Manila. {intro}

All original **29 findings remain open: 14 P1, 13 P2, 2 P3**. IDs/priorities and dependencies are preserved. Full reproduction/root/acceptance definitions remain in the [master register](master-audit-report.md).

{table}

REL-03 now has three live core reproductions and two expanded-control runs, including actual concurrent same-session file writes in distinct PHP processes, preserved saved records, validation old input, rejected actions and profile feedback. Correction remains Batch 2. See [polling summary]({evidence}polling-summary.json). The 12 current axe exports corroborate A11Y-03/05/06; manual checks remain outstanding. PERF-02 remains unchanged and assigned Batch 7, including complete 2,001-record output and separate retrieval/hydration/Blade/PDF profiling.

QA-01 remains historically closed. New full-suite/browser failures are verification blockers until their precise causes are dispositioned; they do not alone prove academic data corruption or fixture contamination. Full suite: **{php_status} — {full}**. The traced 140-check journey passed after the first missing-validation-panel failure; reliability remains mixed. [Regression report](regression-verification-report.md) retains exact evidence.

Present package reproducibility passes 125 identities / 12,222 files against a separate lock install. Historical vendor-byte provenance cannot be reconstructed; no current mismatch was found. This does not close SEC-01 security advisories.

**Next: close Batch 0 regression/reliability blockers and review.** No corrective batch is authorized by this closure report. Batch 1 is the next implementation batch only after baseline gates and review. Production remains withheld pending correction, staging, manual accessibility, recovery drills and institutional UAT.
''',encoding='utf-8')

changelog = f'''# Batch 0 verification change log

16 December 2026, Asia/Manila. {intro}

Prior report versions and the earlier withdrawn Batch 1 disclosure are preserved under `{evidence}prior-reports/` and `evidence/phase2/start/`. Nothing in this closure reinstates withdrawn dependency/schema/runtime changes.

| Finding / requirement | Work performed | Verification / status | Remaining risk |
| --- | --- | --- | --- |
| REL-03 / P2 | Audit-only actual HTTP/session tracing and two-server read/write barrier; existing application routes/middleware/file driver reused. | Three core / two expanded-control repetitions PASS as defect characterizations. Records/events retained, no financial/account creation. | Application defect remains; Batch 2 must preserve once-only feedback, validation, idle and concurrency behavior. |
| A11Y-03/05/06 | Twelve raw axe scans and screenshots with complete violations/incomplete data. | Export PASS; known application behavior FAIL. | Manual WCAG/assistive-technology acceptance not performed. |
| Browser baseline | Audit copy replaces one 450ms settling delay with fonts/stable-frame geometry, every original assertion retained; passive traced diagnostic added. | First journey FAIL missing result error panel; diagnostic PASS 140 checks / 11 PHP assertions. | Specific first failure cause unproven; reliability gate not accepted. |
| Concurrency / race assertion delta | Existing lock-wait tests unchanged; three sequential repetitions. | 13/122, 13/125, 13/122 PASS; both valid branches exercised. | Limited repetition does not prove all schedules; full gate remains authoritative. |
| Dependency integrity | Separate lock installation with scripts/plugins off; no active vendor overwrite. | PASS 125 package identities / 12,222 current files and platform checks. | Historical vendor bytes unavailable; SEC-01 advisories remain. |
| Regression | Complete PHP, 112 JS, isolated production build. | PHP {php_status}: {full}; JS/build PASS. | See exact failures and mandatory blockers in regression report. |
| Preservation | Closure SHA/Git snapshots plus prior reports and final comparison. | Final machine evidence required; no application edits authorized/performed. | Ignored runtime and historical vendor are outside original source capture. |

Modified documentation: the five requested tracking reports plus current closure pointers in master audit and production checklist. All new files belong to the closure evidence directory; generated build output is audit-only. No migrations, commands, seeders or deployments are required against the operational application.
'''
(base/'change-log.md').write_text(changelog,encoding='utf-8')

append = f'''
## Batch 0 closure review — 16 December 2026

**Current recommendation: NO-GO; production approval withheld.** This closure supersedes earlier verification-gap status, not the original finding register. Live file-session polling verification now passes as a three-run defect characterization (REL-03 remains Batch 2); all 12 Registrar axe exports exist, corroborating A11Y-03/05/06; present 125-package / 12,222-file dependency reproducibility passes. Three focused concurrency/session repetitions pass, exercising both valid race branches. Full PHPUnit: **{php_status} — {full}**. Complete JavaScript **112 PASS**, production build **PASS**. First journey failed a missing-validation-panel assertion; traced diagnostic passed the same 140 checks / 11 assertions. Mandatory complete regression/browser reliability acceptance remains unsatisfied; no Batch 1 begins.

See [current regression report](regression-verification-report.md), [closure evidence]({evidence}README.md), [axe summary]({evidence}accessibility-summary.md), and final preservation comparison under `{evidence}`. All 29 application findings retain their IDs/priorities. Historical vendor checksums, target-runtime/staging, manual accessibility, recovery and institutional UAT remain outside verified scope.
'''
for name in ['regression-test-matrix.md','master-audit-report.md','production-readiness-checklist.md']:
    path = base/name
    text = path.read_text(encoding='utf-8')
    assert '## Batch 0 closure review — 16 December 2026' not in text, 'Do not append duplicate closure.'
    first, rest = text.split('\n',1)
    banner = f'\n> Current Batch 0 closure: **NO-GO**, production approval withheld. Latest full PHPUnit: **{php_status} — {full}**. Live polling and 12 axe exports are now evidenced; browser reliability is mixed. See [current verification report](regression-verification-report.md). Earlier results below are historical.\n'
    path.write_text(first+'\n'+banner+rest.rstrip()+'\n'+append,encoding='utf-8')

summary = {'scope':'Batch 0 only','recommendation':'NO-GO','production_approval':'WITHHELD',
    'full_php':php,'polling_reproduction':'PASS; REL-03 application remains FAIL in Batch 2',
    'axe_exports':12,'javascript':112,'frontend_build':'PASS','dependency_identities':125,
    'dependency_files_matching':12222,'focused_repetitions':proof['focused_repetitions'],
    'browser_first':'FAIL','browser_traced':'PASS 140 checks / 11 PHP assertions',
    'application_findings_open':{'P1':14,'P2':13,'P3':2},'application_files_modified':[],
    'isolated_failure_investigation':investigation,
    'preservation':'See preservation-final.json; required before delivery',
    'blockers':['Mandatory regression acceptance requires a passing full gate and exact failure disposition.','Ordinary journey reliability is mixed; specific first missing-panel cause unproven.']}
(out/'review-summary.json').write_text(json.dumps(summary,indent=2),encoding='utf-8')
print('Updated seven finalization reports with current evidence and NO-GO verdict.')
