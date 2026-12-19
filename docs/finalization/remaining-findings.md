# Remaining findings after Batch 0 closure verification

<!-- SEC04-IN-PROGRESS-START -->
## SEC-04 Apache access log ? local regression qualified, 20 December 2026

The repository Apache access format omits paths, queries and referrers. A separate Apache fixture reproduced three synthetic canary leaks before the change and none afterward, while retaining diagnostic fields. The fresh full gate passed **992 tests / 14,492 assertions**; JavaScript **112 passed**, production build **64 modules**, and Cashier, role, examination, public-feedback and shared-modal gates passed with unchanged candidate hashes. The earlier interrupted attempt remains documented. SEC-04 stays **partial/open** because application, worker, proxy/error, monitoring and operational retention controls remain unverified. No production settings or records changed. [Evidence](evidence/implementation-20261217/batch-3-sec04-report.md).

<!-- SEC04-IN-PROGRESS-END -->

<!-- SEC06-IN-PROGRESS-START -->
## SEC-06 locally qualified - 19 December 2026

Legacy notification GET/HEAD navigation preserves read state, ownership, and safe destinations; explicit read changes remain CSRF-protected POST operations. The red reproduction, 28-test focused gate, complete PHP gate (992 tests / 14,492 assertions), 112 JavaScript tests, production build and role/examination/public-feedback/browser checks are retained. The initial sandboxed build failure and passing retry remain documented. SEC-06 is locally closed; staging and production acceptance remain outstanding. [Evidence](evidence/implementation-20261217/batch-3-sec06-report.md).

<!-- SEC06-IN-PROGRESS-END -->

<!-- BATCH2B-IN-PROGRESS-START -->
## Batch 2b locally qualified - 19 December 2026

A11Y-03/04/05/06/07/08 and supplemental A11Y-10 are locally closed within the scopes in the [Batch 2b report](evidence/implementation-20261217/batch-2b-report.md). PHP: 991 tests / 14,475 assertions with uninterrupted sampling; JavaScript: 112 passed; production build: 64 modules. The role, examination, public-feedback, Cashier and shared-modal gates passed. Prior failures and interruptions are retained. The 280 full raw axe exports retain symbolic-initial warnings and incomplete rule observations for manual review. Whole-site WCAG, assistive-technology, staging and institutional acceptance remain outstanding. **Production approval remains withheld.** SEC-02 remains an institutional release blocker. [Qualification](evidence/implementation-20261217/batch-2b-local-qualification.json), [remaining findings](findings-closure-register.md).

<!-- BATCH2B-IN-PROGRESS-END -->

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

28 findings remain open: 14 P1, 12 P2 and 2 P3. REL-03 retains its P2 history as closed.

Root cause: ordinary session saves age flash and let an older poll overwrite newer form feedback. Only the two named polling routes now load without saving or renewing the session; foreground behavior and downstream security controls remain active. The remember-cookie and legacy idle-marker guards preserve expiration. No operational records, dependency lockfiles or entrance-examination UI files changed.

All 2,529 captured files are accounted for and all 430 prior evidence files remain byte-identical. Detailed commands, counts, failures, memory/time, browser artifacts, before/after proof and modified-file inventory: [regression report](regression-verification-report.md), [results](evidence/phase2/closure/rel03-results.json), [preservation](evidence/phase2/closure/rel03-preservation.json), [architecture](evidence/phase2/closure/rel03-architecture.md).

Four historical worker failure causes remain unproven independently of REL-03. Earlier sections below are historical evidence; this disposition supersedes their REL-03/open-count status. Review this correction and the remaining worker evidence gap before authorizing further work.

<!-- REL03-STATUS-END -->

## Final stabilization update — 16 December 2026

**NO-GO; production approval withheld.** Targeted five-case PHPUnit: 5/119 PASS. Predecessor diagnostic: 49/711 PASS (not a stable-candidate gate). Original browser run 1: 140 checks / 11 PHP assertions PASS; run 2: FAIL, 7 PHP assertions. Passive tracing proves REL-03 consumes validation errors/old input before the examination redirect. The gate sequence stopped; third browser, two full suites and randomized full suite were not executed. Historical four worker failure root causes remain unresolved; historical filter failure overlapped confirmed standby and returned inactivity expiry. Current JavaScript: 112 PASS. Production build: PASS after diagnosed sandbox resolution denial; both attempts retained.

Only test-harness synchronization, passive tracing and audit documentation changed; no application correction or Batch 1 work. All 29 application findings and priorities remain open. Proposed review: separately authorize bringing only REL-03 from Batch 2 forward as a prerequisite to closure; no scope change has been applied. Prior completed axe/dependency verification remains retained. Manual accessibility, staging, recovery and UAT remain unperformed.

See the [current detailed regression report](regression-verification-report.md) for exact root-cause limits, commands, results, preservation and proposed acceptance criteria. Older results below are retained historical evidence and do not supersede this update.

## Prior closure evidence (retained)

16 December 2026, Asia/Manila. **Batch 0 verification closure only. Recommendation: NO-GO. Production approval remains withheld.** No application corrections, subsequent batches, operational settings or operational data changes are included.

All original **29 findings remain open: 14 P1, 13 P2, 2 P3**. IDs/priorities and dependencies are preserved. Full reproduction/root/acceptance definitions remain in the [master register](master-audit-report.md).

| ID | Priority | Finding | Next corrective batch |
| --- | --- | --- | --- |
| SEC-01 | P1 | Locked production PHP packages have current advisories | 1 — deferred |
| REL-01 | P1 | Admission retry code and local schema disagree | 1 — deferred |
| REL-02 | P2 | Local/test MariaDB 10.4 is past maintenance and differs from the declared target | 1 — deferred |
| REL-03 | P2 | Background notification poll consumes redirected success feedback | CLOSED — authorized prerequisite; original Batch 2 history retained |
| UX-01 | P1 | Accountless examination error opens unrelated sign-in dialog | 2 — deferred |
| A11Y-01 | P1 | Error text fails WCAG 1.4.3 contrast | 2 — deferred |
| A11Y-03 | P1 | Sidebar ARIA menu/list structure is invalid | 2b — deferred |
| A11Y-04 | P1 | Compact action links lose their accessible names | 2b — deferred |
| A11Y-05 | P1 | Shared muted/secondary text fails contrast | 2b — deferred |
| A11Y-06 | P2 | Account-menu accessible name excludes its visible label | 2b — deferred |
| A11Y-07 | P1 | Password visibility controls have 16px targets without adequate spacing | 2b — deferred |
| A11Y-08 | P2 | Inline timetable link relies on insufficient color distinction | 2b — deferred |
| A11Y-09 | P2 | Mobile sign-in dialog loses its focus-return destination | 2 — deferred |
| DATA-01 | P1 | Four verified collections lack verification dates | 5 — deferred |
| DATA-02 | P2 | Historical active records lack offerings; nine also lack a school year | 5 — deferred |
| REC-01 | P1 | Web SQL export is not a consistent complete recovery backup | 5 — deferred |
| SEC-02 | P1 | Password-only access and no common/breached-password screening | 4 — deferred |
| SEC-03 | P1 | Global browser security headers absent in local samples/config | 3 — deferred |
| SEC-04 | P1 | Docker combined access log records capability URLs | 3 — deferred |
| SEC-07 | P1 | Authentication outcome and authorization-denial audit gaps | 3 — deferred |
| SEC-05 | P2 | Session cookie lacks required host prefix for ASVS L2 | 3 — deferred |
| SEC-06 | P2 | Legacy GET notification action changes read state | 3 — deferred |
| UI-01 | P2 | Visible product identity still uses DTC EMS | 6 — deferred |
| UI-02 | P2 | Desktop dashboard status/action words split mid-word | 6 — deferred |
| A11Y-02 | P2 | Homepage lacks main landmark and skips heading levels | 6 — deferred |
| PERF-01 | P2 | Slow local mobile lab paint; production capacity unknown | 7 — deferred |
| PERF-02 | P2 | Enrollment PDF loads the complete archive without a bound | 7 — deferred |
| DES-01 | P3 | Large cascade with many override declarations | 6 — deferred |
| DOC-01 | P3 | Repository stack guidance contradicts actual runtime | 6 — deferred |

REL-03 now has three live core reproductions and two expanded-control runs, including actual concurrent same-session file writes in distinct PHP processes, preserved saved records, validation old input, rejected actions and profile feedback. Correction remains Batch 2. See [polling summary](evidence/phase2/closure/polling-summary.json). The 12 current axe exports corroborate A11Y-03/05/06; manual checks remain outstanding. PERF-02 remains unchanged and assigned Batch 7, including complete 2,001-record output and separate retrieval/hydration/Blade/PDF profiling.

QA-01 remains historically closed. New full-suite/browser failures are verification blockers until their precise causes are dispositioned; they do not alone prove academic data corruption or fixture contamination. Full suite: **FAIL — 958 tests / 14,098 assertions; 5 failures, 0 errors, 0 skips**. The traced 140-check journey passed after the first missing-validation-panel failure; reliability remains mixed. [Regression report](regression-verification-report.md) retains exact evidence.

Present package reproducibility passes 125 identities / 12,222 files against a separate lock install. Historical vendor-byte provenance cannot be reconstructed; no current mismatch was found. This does not close SEC-01 security advisories.

**Next: close Batch 0 regression/reliability blockers and review.** No corrective batch is authorized by this closure report. Batch 1 is the next implementation batch only after baseline gates and review. Production remains withheld pending correction, staging, manual accessibility, recovery drills and institutional UAT.
