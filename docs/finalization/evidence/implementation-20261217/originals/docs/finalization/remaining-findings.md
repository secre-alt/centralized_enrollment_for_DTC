# Remaining findings after Batch 0 closure verification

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
