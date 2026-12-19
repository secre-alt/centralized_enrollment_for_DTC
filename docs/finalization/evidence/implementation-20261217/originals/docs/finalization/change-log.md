# Batch 0 verification change log

<!-- REL03-STATUS-START -->
## Authorized REL-03 prerequisite: review result

**REL-03 (original P2): CLOSED after automated gates. Batch 0 recommendation: NO-GO. Production approval withheld.**

Changed four application files and added two regression files: Kernel registration, route-scoped StartSession, credential exclusions in Handler, and the legacy inactivity guard in EnforceAccountSession. No migration or deployment command is required.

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

Prior report versions and the earlier withdrawn Batch 1 disclosure are preserved under `evidence/phase2/closure/prior-reports/` and `evidence/phase2/start/`. Nothing in this closure reinstates withdrawn dependency/schema/runtime changes.

| Finding / requirement | Work performed | Verification / status | Remaining risk |
| --- | --- | --- | --- |
| REL-03 / P2 | Audit-only actual HTTP/session tracing and two-server read/write barrier; existing application routes/middleware/file driver reused. | Three core / two expanded-control repetitions PASS as defect characterizations. Records/events retained, no financial/account creation. | Application defect remains; Batch 2 must preserve once-only feedback, validation, idle and concurrency behavior. |
| A11Y-03/05/06 | Twelve raw axe scans and screenshots with complete violations/incomplete data. | Export PASS; known application behavior FAIL. | Manual WCAG/assistive-technology acceptance not performed. |
| Browser baseline | Audit copy replaces one 450ms settling delay with fonts/stable-frame geometry, every original assertion retained; passive traced diagnostic added. | First journey FAIL missing result error panel; diagnostic PASS 140 checks / 11 PHP assertions. | Specific first failure cause unproven; reliability gate not accepted. |
| Concurrency / race assertion delta | Existing lock-wait tests unchanged; three sequential repetitions. | 13/122, 13/125, 13/122 PASS; both valid branches exercised. | Limited repetition does not prove all schedules; full gate remains authoritative. |
| Dependency integrity | Separate lock installation with scripts/plugins off; no active vendor overwrite. | PASS 125 package identities / 12,222 current files and platform checks. | Historical vendor bytes unavailable; SEC-01 advisories remain. |
| Regression | Complete PHP, 112 JS, isolated production build. | PHP FAIL: 958 tests / 14,098 assertions; 5 failures, 0 errors, 0 skips; JS/build PASS. | See exact failures and mandatory blockers in regression report. |
| Preservation | Closure SHA/Git snapshots plus prior reports and final comparison. | PASS: 2,529 files, no unexpected/missing application files, identical branch/commit/status/lock hashes; no application edits performed. | Ignored runtime and historical vendor are outside original source capture. |

Modified documentation: the five requested tracking reports plus current closure pointers in master audit and production checklist. All new files belong to the closure evidence directory; generated build output is audit-only. No migrations, commands, seeders or deployments are required against the operational application.
