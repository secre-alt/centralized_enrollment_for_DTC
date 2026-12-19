# DTC EMS findings closure register

18 December 2026. **Batches 1 and 2 locally qualified; production approval withheld.** Original finding IDs/priorities are retained. REL-03 remains historically closed; SEC-01, REL-04/FIN-01 and UX-01/A11Y-01/A11Y-09 are locally closed. UI-01 is superseded (retain DTC EMS). **16 findings remain open/partial**, including external deployment/institutional requirements. Batch 2b is locally qualified; manual and staging acceptance remain.

| Finding | Priority | Batch | Current status | Evidence |
| --- | --- | --- | --- | --- |
| SEC-01 | P1 | 1 | CLOSED: patched lock and qualified local regression; deployed dependency audit pending | [qualification](evidence/implementation-20261217/batch-1-local-qualification.json) |
| REL-01 | P1 | 1 | PARTIAL: isolated upgrade and regression qualified; operational deployment not performed | [qualification](evidence/implementation-20261217/batch-1-local-qualification.json) |
| REL-02 | P2 | 1 | PARTIAL: MySQL 8.4 local regression qualified; actual runtime/staging transition pending | [qualification](evidence/implementation-20261217/batch-1-local-qualification.json) |
| REL-03 | P2 | Authorized prerequisite | CLOSED: qualified automated correction | [evidence](evidence/phase2/closure/rel03-results.json) |
| UX-01 | P1 | 2 | CLOSED: named sign-in feedback and accountless recovery separation; local regression qualified | [Batch 2 evidence](evidence/implementation-20261217/batch-2-report.md) |
| A11Y-01 | P1 | 2 | CLOSED: scoped inline/modal/toast contrast qualified; other SC 1.4.3 failures remain under A11Y-05 | [Batch 2 evidence](evidence/implementation-20261217/batch-2-report.md) |
| A11Y-03 | P1 | 2b | CLOSED: scoped local regression; manual and staging acceptance remain | [Batch 2b evidence](evidence/implementation-20261217/batch-2b-report.md) |
| A11Y-04 | P1 | 2b | CLOSED: scoped local regression; manual and staging acceptance remain | [Batch 2b evidence](evidence/implementation-20261217/batch-2b-report.md) |
| A11Y-05 | P1 | 2b | CLOSED: scoped local regression; manual and staging acceptance remain | [Batch 2b evidence](evidence/implementation-20261217/batch-2b-report.md) |
| A11Y-06 | P2 | 2b | CLOSED: scoped local regression; manual and staging acceptance remain | [Batch 2b evidence](evidence/implementation-20261217/batch-2b-report.md) |
| A11Y-07 | P1 | 2b | CLOSED: scoped local regression; manual and staging acceptance remain | [Batch 2b evidence](evidence/implementation-20261217/batch-2b-report.md) |
| A11Y-08 | P2 | 2b | CLOSED: scoped local regression; manual and staging acceptance remain | [Batch 2b evidence](evidence/implementation-20261217/batch-2b-report.md) |
| A11Y-10 | P2 | 2b | CLOSED: mobile avatar target scoped local regression | [Batch 2b evidence](evidence/implementation-20261217/batch-2b-report.md) |
| A11Y-09 | P2 | 2 | CLOSED: live status/landing focus restoration, trap, resize and backdrop checks qualified | [Batch 2 evidence](evidence/implementation-20261217/batch-2-report.md) |
| DATA-01 | P1 | 5 | OPEN | [definition](master-audit-report.md) |
| DATA-02 | P2 | 5 | OPEN | [definition](master-audit-report.md) |
| REC-01 | P1 | 5 | OPEN | [definition](master-audit-report.md) |
| SEC-02 | P1 | 4 | OPEN: institutional release blocker | [evidence](evidence/implementation-20261217/institutional-decisions.json) |
| SEC-03 | P1 | 3 | OPEN | [definition](master-audit-report.md) |
| SEC-04 | P1 | 3 | OPEN | [definition](master-audit-report.md) |
| SEC-07 | P1 | 3 | OPEN | [definition](master-audit-report.md) |
| SEC-05 | P2 | 3 | OPEN | [definition](master-audit-report.md) |
| SEC-06 | P2 | 3 | CLOSED: local GET/HEAD and explicit POST regression qualified | [SEC-06 evidence](evidence/implementation-20261217/batch-3-sec06-report.md) |
| UI-01 | P2 | 6 | SUPERSEDED: retain DTC EMS per explicit user decision | [evidence](evidence/implementation-20261217/batch-0-decision.md) |
| UI-02 | P2 | 6 | OPEN | [definition](master-audit-report.md) |
| A11Y-02 | P2 | 6 | OPEN | [definition](master-audit-report.md) |
| PERF-01 | P2 | 7 | OPEN | [definition](master-audit-report.md) |
| PERF-02 | P2 | 7 | OPEN | [definition](master-audit-report.md) |
| DES-01 | P3 | 6 | OPEN | [definition](master-audit-report.md) |
| DOC-01 | P3 | 6 | OPEN | [definition](master-audit-report.md) |
| REL-04 | P1 | 1: confirmed target-engine prerequisite | CLOSED: local timestamp/schema/caller regression qualified; deployment migration pending | [qualification](evidence/implementation-20261217/batch-1-local-qualification.json) |
| FIN-01 | P1 | 1: required Cashier caller correction | CLOSED: local verified/date/method summary and rendered regression qualified | [qualification](evidence/implementation-20261217/batch-1-local-qualification.json) |

Affected roles/pages, reproduction, root causes, dependencies and acceptance criteria are in the master audit. A local correction or external disposition is not production acceptance. SEC-02 remains an institutional release blocker by explicit user decision. Target deployment, data reconciliation, recovery, accessibility and UAT require their real verification evidence.
