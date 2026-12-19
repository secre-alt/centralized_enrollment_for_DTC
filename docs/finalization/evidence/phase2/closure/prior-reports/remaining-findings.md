# Remaining findings after Batch 0 verification

15–16 December 2026, Asia/Manila. **Batch 0 only. Review package updated; Batch 0 is not accepted because verification gaps remain. Production approval is withheld.** No later batch is authorized or ongoing; the premature Batch 1 work was withdrawn.

No corrective application finding is closed. The original **29 current findings: 14 P1, 13 P2, 2 P3** remain open. Roles, pages, exact source, reproduction, roots, dependencies and acceptance criteria remain in the [master register](master-audit-report.md).

| ID | Priority | Finding | Next corrective batch |
| --- | --- | --- | --- |
| SEC-01 | P1 | Locked production PHP packages have current advisories | 1 — deferred |
| REL-01 | P1 | Admission retry code and local schema disagree | 1 — deferred |
| REL-02 | P2 | Local/test MariaDB 10.4 is past maintenance and differs from the declared target | 1 — deferred |
| REL-03 | P2 | Background notification poll consumes redirected success feedback | 2 — deferred |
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

QA-01 remains a closed historical shared-fixture contamination incident. Initial worker-timing failures, browser watchdog/navigation failures and incomplete axe export are **verification blockers/limits**, not confirmed new academic data corruption or proof of old contamination. Current full PHP and the unchanged browser control pass; their passing reruns do not establish the precise cause of those intermittent failures.

REL-03 remains confirmed and uncorrected. The current kernel/file-session characterization preserves both records and proves sequential poll-related feedback loss; live forced-browser ordering and simultaneous writes remain unverified. Successful, failed and validation-rejected action overlap plus non-examination feedback remain future Batch 2 requirements. PERF-02 remains uncorrected; Batch 7 must reproduce/profile retrieval, hydration, Blade and PDF separately, preserve complete records/totals/format/filter/authorization, evaluate bounded-memory or an agreed complete alternative and measure peak/time/output. A memory-limit increase or truncation is not its correction.

Next authorized work remains closure/review of Batch 0's verification gaps on a responsive, controlled runner: repeat the real HTTP forced-poll case, export all 12 Registrar axe states, and establish worker/startup/navigation reliability. The next roadmap implementation batch is **Batch 1** (SEC-01 / REL-01 / REL-02), only after Batch 0 gates and review. No later batch was continued. REL-03 correction remains Batch 2; PERF-02 profiling/correction remains Batch 7.

Staging, real assistive technology, recovery drills and institutional acceptance remain outstanding. See [progress](implementation-progress.md), [verification](regression-verification-report.md) and [roadmap](implementation-plan.md).
