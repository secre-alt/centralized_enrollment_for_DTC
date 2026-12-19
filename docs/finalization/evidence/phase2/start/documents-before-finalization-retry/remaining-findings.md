# Remaining audit findings

15 December 2026. Batch 0 only; all 29 current findings remain open. Withdrawn Batch 1 changes are not fixes.

| ID | Priority | Finding | Status / batch |
| --- | --- | --- | --- |
| SEC-01 | P1 | Locked production PHP packages have current advisories | Open; batch 1 deferred |
| REL-01 | P1 | Admission retry code and local schema disagree | Open; batch 1 deferred |
| REL-02 | P2 | Local/test MariaDB 10.4 is past maintenance and differs from the declared target | Open; batch 1 deferred |
| REL-03 | P2 | Background notification poll consumes redirected success feedback | Open; batch 2 deferred |
| UX-01 | P1 | Accountless examination error opens unrelated sign-in dialog | Open; batch 2 deferred |
| A11Y-01 | P1 | Error text fails WCAG 1.4.3 contrast | Open; batch 2 deferred |
| A11Y-03 | P1 | Sidebar ARIA menu/list structure is invalid | Open; batch see roadmap deferred |
| A11Y-04 | P1 | Compact action links lose their accessible names | Open; batch see roadmap deferred |
| A11Y-05 | P1 | Shared muted/secondary text fails contrast | Open; batch see roadmap deferred |
| A11Y-06 | P2 | Account-menu accessible name excludes its visible label | Open; batch see roadmap deferred |
| A11Y-07 | P1 | Password visibility controls have 16px targets without adequate spacing | Open; batch see roadmap deferred |
| A11Y-08 | P2 | Inline timetable link relies on insufficient color distinction | Open; batch see roadmap deferred |
| A11Y-09 | P2 | Mobile sign-in dialog loses its focus-return destination | Open; batch 2 deferred |
| DATA-01 | P1 | Four verified collections lack verification dates | Open; batch see roadmap deferred |
| DATA-02 | P2 | Historical active records lack offerings; nine also lack a school year | Open; batch see roadmap deferred |
| REC-01 | P1 | Web SQL export is not a consistent complete recovery backup | Open; batch see roadmap deferred |
| SEC-02 | P1 | Password-only access and no common/breached-password screening | Open; batch see roadmap deferred |
| SEC-03 | P1 | Global browser security headers absent in local samples/config | Open; batch see roadmap deferred |
| SEC-04 | P1 | Docker combined access log records capability URLs | Open; batch see roadmap deferred |
| SEC-07 | P1 | Authentication outcome and authorization-denial audit gaps | Open; batch see roadmap deferred |
| SEC-05 | P2 | Session cookie lacks required host prefix for ASVS L2 | Open; batch see roadmap deferred |
| SEC-06 | P2 | Legacy GET notification action changes read state | Open; batch see roadmap deferred |
| UI-01 | P2 | Visible product identity still uses DTC EMS | Open; batch see roadmap deferred |
| UI-02 | P2 | Desktop dashboard status/action words split mid-word | Open; batch see roadmap deferred |
| A11Y-02 | P2 | Homepage lacks main landmark and skips heading levels | Open; batch see roadmap deferred |
| PERF-01 | P2 | Slow local mobile lab paint; production capacity unknown | Open; batch 7 deferred |
| PERF-02 | P2 | Enrollment PDF loads the complete archive without a bound | Open; batch 7 deferred |
| DES-01 | P3 | Large cascade with many override declarations | Open; batch see roadmap deferred |
| DOC-01 | P3 | Repository stack guidance contradicts actual runtime | Open; batch see roadmap deferred |

QA-01 remains a closed historical contamination incident; it is excluded from the 29 current items. Finding definitions, roles, reproduction, dependencies and acceptance remain in the [master register](master-audit-report.md). No production approval is granted.
