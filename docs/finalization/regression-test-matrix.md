# Regression and verification matrix

<!-- QUALIFIED-20261219-START -->
## Current verification - 19 December 2026

Batch 2b accessibility corrections and SEC-06 notification navigation are locally qualified. The latest qualified complete PHP gate passed **992 tests / 14,492 assertions**; JavaScript **112 passed** and the production build passed. Applicable Cashier, role, examination, public-feedback and shared-modal gates passed. Raw accessibility warnings and incomplete automated observations retain their documented manual-review limits. **16 findings remain open/partial (7 P1, 7 P2, 2 P3).** The Apache access-log correction under SEC-04 passed its fresh local regression (992 tests / 14,492 assertions); other logging layers remain unverified, so the finding stays partial/open. SEC-02 remains an institutional release blocker. Production approval remains withheld. Historical observations below are retained as dated evidence.

[Current findings](findings-closure-register.md), [Batch 2b qualification](evidence/implementation-20261217/batch-2b-local-qualification.json), [SEC-06 qualification](evidence/implementation-20261217/batch-3-sec06-local-qualification.json), [SEC-04 progress](evidence/implementation-20261217/batch-3-sec04-report.md).

<!-- QUALIFIED-20261219-END -->

<!-- IMPLEMENTATION-20261217-START -->
## Current execution - 18 December 2026

**DTC EMS. Batch 2 locally qualified; production approval withheld.** The user authorizes all remaining dependency-ordered batches without routine approval stops. Batch 0 has conditional local acceptance; REL-03 remains historically closed. UI-01's proposed rename is superseded: retain DTC EMS. Earlier NO-GO/status paragraphs below are historical and are superseded only for authorized local corrective work. [Current findings register](findings-closure-register.md).

**Batch 1 local gates passed:** 984 PHP tests / 14,363 assertions, 112 JavaScript tests, production build, financial/migration/concurrency qualification, Cashier 12 width/theme states, six-role 60 checks and original examination 140 checks. SEC-01 and the additional REL-04/FIN-01 are locally closed. REL-01 operational migration and REL-02 actual runtime/staging transition remain partial. Retained startup/interrupted failures have no exclusive causal explanation; neither assertions nor original worker deadlines were relaxed. [Qualification](evidence/implementation-20261217/batch-1-local-qualification.json). Payment rollback must retain the compatible nullable schema **and null-safe callers**; restoring the demonstrated old caller can return HTTP 500. Never invent dates to reinstate NOT NULL. [Rollback limits](evidence/implementation-20261217/batch-1-report.md).

**Batch 2 local gates passed:** targeted **39 tests / 384 assertions**; complete PHP **991 tests / 14,421 assertions**, native **1:23:54.941**, peak **168 MiB**; JavaScript **112**; production build **64 modules**. All 984 prior case identities remain, plus seven explicit feedback cases. Source hashes match and full sampling is uninterrupted (maximum gap 30.334 seconds). Six-role recheck: **60 states/four security boundaries**; examination recheck: **140 original states**, with saved-record assertions. The new actual public-shell gate passes **24 keyboard/resize/backdrop states** and **36 inline/modal/toast states** at all six requested widths in both themes, with **zero violations in 36 raw axe scans**. Minimum measured text contrast is **5.91:1** for inline/modal errors and **6.32:1** for toast text. UX-01, A11Y-01 and A11Y-09 are locally closed. Six existing login assertions retain their fields/messages/limits and now target Laravel's named signin bag. [Root causes, files, red/green evidence and limits](evidence/implementation-20261217/batch-2-report.md), [qualification/preservation](evidence/implementation-20261217/batch-2-local-qualification.json), [case identity proof](evidence/implementation-20261217/batch-2-full-inventory.json).

All 6,954 starting files are accounted for by the final Batch 2 preservation check; existing changes are restricted to the reviewed source/lock/report allowlist, with no missing or unexpected files. Existing entrance-examination UI files and prior raw evidence remain preserved. No operational migration/data repair, infrastructure/credential change, staging deployment, Git staging or commit was performed. The environment hash comparison is to a separately dated later observation, not an invented initial checkpoint.

**23 findings remain open/partial. Batch 2b is next; no later application batch is complete.** SEC-02 remains an institutional release blocker: no approved MFA/recovery policy/provider. Known authenticated accessibility findings, external deployment/data/recovery requirements, remaining corrective batches, final randomized regression, staging, manual assistive-technology checks and institutional acceptance remain outstanding. Passing these scoped local gates establishes neither whole-site WCAG/ASVS conformance nor production readiness.
<!-- IMPLEMENTATION-20261217-END -->

<!-- REL03-STATUS-START -->
## Authorized REL-03 prerequisite: review result

**REL-03 (original P2): CLOSED after automated gates. Batch 0 recommendation: NO-GO. Production approval withheld.**

Gate A covers the original five failures plus notification/authentication/examination and new session tests. Gate B retains all original 140 identities in each of three journeys. Gate C requires two consecutive full runs, one seeded random run, 112 JavaScript cases, a production build and 60 authenticated role/page/theme checks. Gate D compares every captured source and prior evidence hash.

Root cause: ordinary session saves age flash and let an older poll overwrite newer form feedback. Only the two named polling routes now load without saving or renewing the session; foreground behavior and downstream security controls remain active. The remember-cookie and legacy idle-marker guards preserve expiration. No operational records, dependency lockfiles or entrance-examination UI files changed.

All 2,529 captured files are accounted for and all 430 prior evidence files remain byte-identical. Detailed commands, counts, failures, memory/time, browser artifacts, before/after proof and modified-file inventory: [regression report](regression-verification-report.md), [results](evidence/phase2/closure/rel03-results.json), [preservation](evidence/phase2/closure/rel03-preservation.json), [architecture](evidence/phase2/closure/rel03-architecture.md).

Four historical worker failure causes remain unproven independently of REL-03. Earlier sections below are historical evidence; this disposition supersedes their REL-03/open-count status. Review this correction and the remaining worker evidence gap before authorizing further work.

<!-- REL03-STATUS-END -->

## Final stabilization update — 16 December 2026

**NO-GO; production approval withheld.** Targeted five-case PHPUnit: 5/119 PASS. Predecessor diagnostic: 49/711 PASS (not a stable-candidate gate). Original browser run 1: 140 checks / 11 PHP assertions PASS; run 2: FAIL, 7 PHP assertions. Passive tracing proves REL-03 consumes validation errors/old input before the examination redirect. The gate sequence stopped; third browser, two full suites and randomized full suite were not executed. Historical four worker failure root causes remain unresolved; historical filter failure overlapped confirmed standby and returned inactivity expiry. Current JavaScript: 112 PASS. Production build: PASS after diagnosed sandbox resolution denial; both attempts retained.

Only test-harness synchronization, passive tracing and audit documentation changed; no application correction or Batch 1 work. All 29 application findings and priorities remain open. Proposed review: separately authorize bringing only REL-03 from Batch 2 forward as a prerequisite to closure; no scope change has been applied. Prior completed axe/dependency verification remains retained. Manual accessibility, staging, recovery and UAT remain unperformed.

See the [current detailed regression report](regression-verification-report.md) for exact root-cause limits, commands, results, preservation and proposed acceptance criteria. Older results below are retained historical evidence and do not supersede this update.

## Prior closure evidence (retained)

> Current Batch 0 closure: **NO-GO**, production approval withheld. Latest full PHPUnit: **FAIL — 958 tests / 14,098 assertions; 5 failures, 0 errors, 0 skips**. Live polling and 12 axe exports are now evidenced; browser reliability is mixed. See [current verification report](regression-verification-report.md). Earlier results below are historical.

Baseline begun 14 December; continued 15 December 2026, Asia/Manila. This file records **fresh baseline evidence**, not historical test counts. No tests or application source were modified to obtain a passing result. All DB suites run sequentially on verified `dtc_testing`; operational database queries are metadata/aggregate reads only.

## Commands and outcomes

| Check | Fresh outcome | Evidence / limit |
| --- | --- | --- |
| Dedicated database guard | Passed: 1 test, 4 assertions | `database-guard.txt`; verifies actual DB identity rather than configuration alone. |
| Full configured PHP suite | Completed: 958 tests, 13,548 assertions, 46 errors, 32 failures, zero skipped; **contaminated by another session's fixture reset, invalid for regression acceptance** | `phpunit-full.txt`, `phpunit-junit.xml`, `phpunit-failures.csv`; Unit + Feature as defined by `phpunit.xml`, browser PHP tests are outside these directories. |
| Clean exclusive full PHP rerun | **Passed: 958 tests / 14,190 assertions, zero errors/failures/skips** | `phpunit-clean-full.txt`, `phpunit-clean-full-junit.xml`, `clean-full-summary.json`; ~29m51s, 166MiB suite peak. Same 958 identifiers; all original failures pass. Local MariaDB, not target-engine/staging or browser acceptance. |
| Concurrency classes within clean full run | Passed: 40 tests / 591 assertions across eight classes | `concurrency-results.json`; includes actual independent-worker lock-wait tests, not forty identically structured worker tests or exhaustive interleavings. Offering-lock proof is detailed in the data-integrity audit. |
| JavaScript | Passed: 112 tests, zero failures/skips | `node --test tests/js/*.test.cjs tests/js/*.test.js tests/JavaScript/*.test.cjs`; `javascript-tests.txt`. |
| Focused contaminated-group rerun, first set | Passed: 110 tests, 1,192 assertions | `phpunit-focused.txt`, `phpunit-focused-junit.xml`; public validation, Registrar decision mail, Student dashboard, timetable draft, transaction history and upcoming appointments. Known schema complete; no competing connection observed before run. |
| Focused contaminated-group rerun, remaining set | Passed: 47 tests, 382 assertions | `phpunit-focused-remaining.txt`, `phpunit-focused-remaining-junit.xml`; remaining Registrar application/filter/layout, security remediation and timetable publication concurrency classes. |
| PHP/JS parsing | Passed: 511 PHP, 125 JS | `syntax-checks.json`; no type/dataflow static analyzer installed/run. |
| Composer manifest/platform | Passed | `composer-validate.txt`, `platform-requirements.txt`; no install/update/build modification. |
| Composer online advisory audit | Failed advisory gate: 16 records across 4 production packages | `composer-audit.json`; application exploitability per advisory not proven. |
| npm online advisory audit | Zero advisories returned | `npm-audit.json`; excludes separately served vendor/CDN assets. |
| Confirmation source inventory | Completed, including continuation: 53 entry points | `confirmation-inventory.txt`, `confirmation-inventory-continued.txt`; source scan, not role-browser acceptance. |
| Live public Edge | Completed: 96 geometry/screenshot cases, 32 axe scans | `browser-live-public-network/audit-results.json`; 8 paths × 6 widths × 2 themes. No horizontal overflow; contrast failure and accountless error overlay confirmed. Redirects recorded as redirects. |
| Public keyboard dialog | 12 width/theme cases completed; eight failed focus return | `public-keyboard/results.json`, `public-keyboard.txt`; 20 forward/reverse Tabs each stayed within the dialog; Escape returns to body for four mobile widths in both themes. Desktop passes. No mutation attempted. A11Y-09. |
| Lighthouse homepage | Completed, one local mobile lab run | 60 performance / 97 accessibility / 100 best practices / 92 SEO; calibration/load caveat in performance audit. |
| Authenticated synthetic Edge | Completed 840 geometry/screenshots and 280 axe scans across 70 role/path combinations; wrapper ended with 1 harness failure | `browser-isolated-33d1118f3d68/audit-results.json`, `browser-isolated.txt`; wrapper wrongly treated expected enrollment-report PDF download as HTML. Not an application failure or an all-accessibility pass. |
| Existing browser journeys | 10 tests / 150 assertions; 9 passed, examination browser failed | `browser-workflows.txt`, `browser-workflows-junit.xml`; independent isolated run. Final examination success selector failed, not a missing-schema error. Detailed scope below. |
| Instrumented examination rerun | Passed: 1 test / 11 assertions | `examination-probe.txt`, JUnit and `examination-probe-artifacts.json`; original assertions retained, save 302 to 200 with visible success and persisted session/event/booking. Does not erase the original failure. |
| Notification flash characterization | Passed characterization: 1 test / 13 assertions; **defect reproduced** | `examination-flash-interleaving.json`: interleaved poll removes success, both saves persist. Array-session HTTP kernel; forced file-session browser interleaving untested. REL-03. |
| Enrollment report PDF diagnostic | Passed: 1 test / 9 assertions | `admin-enrollment-pdf-test.txt`, `admin-enrollment-pdf.json`, synthetic PDF; actual application HTTP kernel, student 403 and Admin PDF/private/no-store. Not a rendered browser or accessible/large-report acceptance test. |
| Enrollment PDF scale characterization | **Failed: no completed response**, two process terminations with 2,001 synthetic records | `large-enrollment-pdf-test.txt`, `large-enrollment-pdf-diagnostic.txt`, `large-pdf-shutdown.json`: diagnostic proves 512MiB memory exhaustion in Dompdf. Empty JUnit files are not passes. PERF-02; actual test DB guarded, no operational records used. |
| Firefox public / remaining engines and AT | Public Gecko completed: 96 cases, 32 axe scans; broader acceptance not established | `browser-live-firefox/audit-results.json`: zero overflow/page errors/request failures, same expired-session contrast failure. Authenticated Firefox, Safari/WebKit, real devices and AT/UAT remain untested. |
| Staging/load/restore/monitoring | Not tested | No deployment, operational load generation, backup/restore or alert drill. |

Online audits initially failed in the sandbox and were rerun with network access. Google Fonts was blocked in the first public browser pass; its separate evidence is retained, and the network-enabled rerun is primary. PowerShell blocks the npm `.ps1` shim; `npm.cmd` worked. These are environment observations, not application defects.

## Workflow coverage and required gates

| Scope / roles | Current automated evidence | Required next acceptance |
| --- | --- | --- |
| Public/application/recovery | Validation, submission/rate limits, uploads, status/secret links/correction/cancellation tests; live GET UI matrix | Resolve actual failing tests and UX-01/A11Y-01; full no-JS/invalid/duplicate/expired/recovery journey. |
| Admin | Users, programs/subjects, settings, timetables, reports, backup access and role tests; synthetic page matrix | Real role/permission setup, all record/modal states, denied requests, staging configuration and signed Admin UAT. |
| Registrar | Application decisions, academic records/imports, enrollment load/state, consultation/document/claiming and timetable tests | Actual approved academic policies, full reconciliation, every detail/action, institutional Registrar acceptance. |
| Cashier | Cash/GCash verification/rejection, proof/receipt, refund, bundle identities, reports/history/export tests | Original collection preservation and institutional cash/refund reconciliation; no external GCash action simulated as accepted. |
| Student | Current/historical COR, enrollment/hold/subject choices/revision/refund, owner-only financial/docs/profile/session tests | Multiple affected subjects, repeated transitions, complete keyboard/mobile/dark/empty/large states, signed requester UAT. |
| Alumni | Document requests, assessment/payment/readiness/claiming, transactions/export/profile and role-denial tests | Historical identity/academic data, collection/release and payment owner isolation on staging. |
| New Applicant | Portal availability/activation/application plus accountless examination tests | Distinguish accountless examination from provisioned portal applicant; expired/used links, staff/result/retry permissions and complete admission UAT. |
| Real concurrency | Independent worker tests for replacement, automatic assignment, transitions, timetable, consultation/claiming/examination | Preserve real `LOCK WAIT` proof; rerun against target deployment engine/isolation; crash/deadlock/failover cases remain incomplete. |
| Documents/comms | PDF signature/header/presentation/authorization tests; CSV protections; mail-array/template/outbox tests | Accessible PDF/print/email-client review, real provider/delivery/bounce, deployed cache/storage behavior. |
| Failure/recovery | Invalid-state/rollback/duplicate tests, async JS recovery and isolated offline navigation probes | Full interrupted upload/payment request/reconnect/crash replay, session expiry and backend/integration outages across roles. |

The [route inventory](evidence/route-inventory.csv) covers all 290 registered routes with source references and candidate test-file matches. It is not a coverage percentage. Dynamic endpoints need their correct state/ownership fixture; a route with no matching literal test name is not automatically untested, and a literal match is not automatically covered.

Large PDF limit guards, pagination and small synthetic fixtures do not establish production-scale datasets. Initial Tab probes do not establish complete keyboard-only workflows. Geometry and axe are supplemented by selected screenshot inspection; not every screenshot was manually reviewed.

`tests/TestCase.php:11` enriches selected appointment/document fixture POST/PUT requests with operation keys and current lifecycle versions unless supplied explicitly. This existing helper was preserved. A passing PHP fixture therefore does not by itself prove the rendered form sends the required command metadata; actual HTTP browser submissions and explicit missing/stale/repeated-command tests are separate evidence.

## Baseline failure triage and final executions

The original full run lasted about 1,793 seconds, December 14 approximately 22:31–23:01 Manila. Another session's `storage/framework/testing/exam-browser-e5148319a41f/` was created at 22:56 and has errors through 22:57. Its existing harness runs `migrate:fresh` on the same verified test schema. The independently updated `docs/ui-ux-remediation.md:124` records the overlap and table disappearance. Consequently the raw 46 errors/32 failures are retained as **contaminated run outcomes**, not 78 independently confirmed application defects.

Grouped symptoms are in `phpunit-failures.csv` and detailed synthetic messages in JSON/JUnit: missing tables/columns, transaction/deadlock errors and workflow/text/side-effect mismatches. Controlled focused reruns and browser output locations are appended below. Corrective implementation remains deferred; focused passes must not erase the contaminated original or substitute for a clean exclusive full gate.

### Authenticated browser execution details

All six roles completed the page matrix: Admin 228 cases, Registrar 192, Cashier 84, Student 156, Alumni 108 and New Applicant 72. This is 70 rendered role/path combinations × 12 width/theme cases. A seventy-first path is the intentional Admin enrollment PDF download and was not an HTML viewport surface. No rendered case returned non-200 after redirects, and no document overflow or page JavaScript error was recorded. Retired appointment/claiming routes redirect to document workflows; those are recorded as redirects, not falsely counted as distinct successful legacy pages.

Shared axe rule occurrences (not separate defect counts): required-menu children 280, list-item semantics 280, contrast 237, visible-label/name mismatch 152, link name 6, target size 30 and in-text link distinction 4. The deduplicated node inventory is `authenticated-axe-nodes.json`; master findings group actual shared causes, and decorative-avatar warnings remain candidates for manual review.

The wrapper's one failure was `page.goto: Download is starting` for `/admin/reports/enrollment`; source confirms that endpoint returns a PDF. The audit helper was corrected for future runs to inspect PDF responses, without changing application/test source or erasing the original result. Five final-control timeouts targeted `.sr-only` search submits or intentionally disabled closure/no-times actions. These are **invalid probe targets**, not demonstrated footer/clickability defects; the helper now excludes them. No all-control footer acceptance is claimed. One aborted background notification poll was recorded during navigation; no other request failure appeared.

### Controlled focused PHP reruns

The controlled reruns passed **157 tests / 1,574 assertions** across fifteen affected classes. Matching exact JUnit class/test identifiers confirms that **all 78 originally failing cases passed** in these reruns; see `controlled-rerun-summary.json`. No failing case was silently omitted. This supports fixture interference as the original cause without establishing whole-suite acceptance. The user confirmed that no other database suite was running during the continuation and identified the intervening examination UI edits as their own. Existing browser workflow results are recorded separately. The audit did not change application logic or existing test expectations.

The subsequent **clean full sequential run passed 958 tests / 14,190 assertions**, with zero errors/failures/skips and the same exact 958 test identifiers. It completed in 29m51s. The five-file continued source checkpoint remained unchanged. This closes QA-01's local configured-PHP-suite uncertainty. The separate examination browser failure and unperformed target-engine/staging gates remain separate. `clean-full-summary.json` retains the comparison; the contaminated original was not overwritten.

Sampled four-route role-boundary requests returned the expected staff/portal permissions for the synthetic accounts. This is not all 290 endpoints × every role/method/ownership state. Offline navigation returned without throwing (consistent with the public PWA fallback), and reconnecting to Help returned 200 for every role; offline content and interrupted POST replay were not asserted by that probe.

### Existing browser workflows

The independent existing browser suite completed **10 tests / 150 PHP assertions**, with **nine passing journeys and one failure**, in about 989 seconds. Admission, unpaid hold/full-section rejection, full-subject replacement, GCash rejection/corrected proof/verification, paid subject revision, exact full refund, role pages, layout and confirmations passed. The real refund journey rejected a wrong amount and preserved original receipt fields; it did not issue an external refund.

The role test adds 60 actual page/theme/viewport checks. The confirmation test adds 84 representative dialog/theme/viewport checks across six roles and public admission; it cancelled dialogs and did not submit destructive confirmations. The admission layout test passed 315 geometry cases (five applicant classifications × seven steps × nine viewport/height combinations), with additional expanded-personal-field and dark-review checks. Its 24 current screenshots and measurements are in `workflow-runs/admission-layout`; historical step-eight captures were excluded. These tests do not cover every inventoried confirmation entry point or every institutional workflow.

The examination test reached `tests/browser/entrance-examination.cjs:328` after its booking, approval, keyboard/Escape/focus, validation, no-JS tracking, settings and session-form captures. It failed because `.alert-success` containing “Examination session saved.” was absent after Registrar Save session. Final PHP database assertions were not reached. **The missing selector alone does not establish whether persistence failed.** The 140 screenshots are partial execution evidence, not a passing final journey. This is separate from the original contaminated full PHP run. Instrumented audit copies retain the original assertions to investigate response/feedback/database state; their execution is recorded separately.

Screenshots and browser stdout/stderr were copied into `evidence/workflow-runs/`; `browser-workflow-copies.json` records original and copied locations. Session/upload files and web-server logs were not copied from these existing workflow directories.

## Examination feedback follow-up

The instrumented copy completed **1 test / 11 assertions**, retaining the original browser/PHP assertions. Its POST returned 302, redirected GET returned 200 with visible success, and actual `dtc_testing` counts confirmed one saved session, one creation event and one confirmed booking. The next notification poll began after the destination GET. The original nine-pass/one-failure suite remains separately recorded; a diagnostic pass is not a replacement full browser gate.

A controlled HTTP-kernel interleaving then reproduced REL-03: POST, poll, GET loses flash success while POST, GET preserves it; both commands persist. The 13-assertion characterization passes because it asserts the observed defect. It is not a desired-behavior regression gate or proof of the original failure's precise network ordering. A forced browser/file-session case and correction remain required.

## Phase 2 — initial stopped attempt (historical)

The user explicitly selected Batch 0 only. [Progress](implementation-progress.md), [change log](change-log.md), [current verification](regression-verification-report.md) and [remaining findings](remaining-findings.md) record the execution separately from the original passing baseline. No corrective application change is retained. The new full run has 958 tests / 14,175 assertions with two worker-timing failures; focused 12 / 92 still has one readiness failure. Batch 0 is not accepted; no subsequent batch starts. Fresh browser/axe checks were stopped before launch. All 29 current findings remain open; no production approval is granted.

Current logs: `evidence/phase2/start/phpunit-batch0-full*`, `focused-worker-session-rerun*`, `full-suite-comparison.json`, `assertion-count-comparison.json`, `javascript-tests.txt` and `frontend-build-rerun.txt`. No original test or assertion was altered.

## Phase 2 — latest Batch 0 review (16 December 2026)

Current full PHP **958 / 14,187 pass**, JS **112 pass**, isolated build pass, unchanged examination browser **1 / 11 pass with 140 viewport/theme checks**. All 958 identifiers match; the three-assertion difference is the existing recovery/refund race's valid alternate branch. File-session kernel characterization **1 / 20** confirms feedback loss while both sessions/events persist; it is not a fix or live/concurrent HTTP proof. Two real-HTTP diagnostic attempts failed execution, so complete 12-state axe export and forced-browser ordering remain unverified. Earlier failed and withdrawn evidence remains separate. **Batch 0 not accepted; all 29 findings remain open; no later batch proceeds.**

See [progress](implementation-progress.md), [verification](regression-verification-report.md), [change log](change-log.md) and [remaining findings](remaining-findings.md). Source/identity and document check results are under `evidence/phase2/start/`; the original examination control and incomplete diagnostic artifacts have individual manifests and source snapshots.

## Batch 0 closure review — 16 December 2026

**Current recommendation: NO-GO; production approval withheld.** This closure supersedes earlier verification-gap status, not the original finding register. Live file-session polling verification now passes as a three-run defect characterization (REL-03 remains Batch 2); all 12 Registrar axe exports exist, corroborating A11Y-03/05/06; present 125-package / 12,222-file dependency reproducibility passes. Three focused concurrency/session repetitions pass, exercising both valid race branches. Full PHPUnit: **FAIL — 958 tests / 14,098 assertions; 5 failures, 0 errors, 0 skips**. Complete JavaScript **112 PASS**, production build **PASS**. First journey failed a missing-validation-panel assertion; traced diagnostic passed the same 140 checks / 11 assertions. Mandatory complete regression/browser reliability acceptance remains unsatisfied; no Batch 1 begins.

See [current regression report](regression-verification-report.md), [closure evidence](evidence/phase2/closure/README.md), [axe summary](evidence/phase2/closure/accessibility-summary.md), and final preservation comparison under `evidence/phase2/closure/`. All 29 application findings retain their IDs/priorities. Historical vendor checksums, target-runtime/staging, manual accessibility, recovery and institutional UAT remain outside verified scope.
