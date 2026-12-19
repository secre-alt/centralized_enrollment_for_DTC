# Data integrity and concurrency baseline

<!-- QUALIFIED-20261219-START -->
## Current verification - 19 December 2026

Batch 2b accessibility corrections and SEC-06 notification navigation are locally qualified. The latest qualified complete PHP gate passed **992 tests / 14,492 assertions**; JavaScript **112 passed** and the production build passed. Applicable Cashier, role, examination, public-feedback and shared-modal gates passed. Raw accessibility warnings and incomplete automated observations retain their documented manual-review limits. **16 findings remain open/partial (7 P1, 7 P2, 2 P3).** The Apache access-log correction under SEC-04 passed its fresh local regression (992 tests / 14,492 assertions); other logging layers remain unverified, so the finding stays partial/open. SEC-02 remains an institutional release blocker. Production approval remains withheld. Historical observations below are retained as dated evidence.

[Current findings](findings-closure-register.md), [Batch 2b qualification](evidence/implementation-20261217/batch-2b-local-qualification.json), [SEC-06 qualification](evidence/implementation-20261217/batch-3-sec06-local-qualification.json), [SEC-04 progress](evidence/implementation-20261217/batch-3-sec04-report.md).

<!-- QUALIFIED-20261219-END -->

Baseline begun 14 December; continued 15 December 2026, Asia/Manila. **Operational database access was read-only.** PDO connections set session transactions read-only; metadata and aggregate counts were collected without exporting student rows. No migration, data repair, reset, restore or operational seeder was executed.

## Actual local schema/data

Sources: [schema](evidence/local-runtime-schema.json), [aggregate checks](evidence/local-integrity.json), [test database before run](evidence/test-runtime-schema-before.json). Local/test server is MariaDB 10.4.32; Docker proposes MySQL 8.4. Passing MariaDB tests is not target-engine acceptance.

**REL-02 (P2):** this local/test MariaDB series is also past its published maintenance end, June 18, 2024. [Official lifecycle](https://mariadb.org/about/). The actual production engine is unverified. Provision a separate maintained target-matching environment and rehearse migrations/recovery; do not upgrade or replace the operational local database during this audit.

| Check | Local result | Interpretation |
| --- | --- | --- |
| Tables/engines | 58, all InnoDB | Transactional engine present; no claim that every business write is transactional. |
| Orphan enrollment users/payment enrollments/offering assignments | 0 in each sampled join | These specific relationships are clean; not every FK/JSON/history relation was exhaustively checked. |
| Verified positive payments without `verified_at` | 4 | **DATA-01**: authoritative date reconciliation needed; reporting already warns/excludes undated events. |
| Confirmed refunds missing actor/time/reference | 0 | Sampled audit-field check only. |
| Confirmed refunds exceeding original amount | 0 | Does not establish every financial policy or receipt reconciliation. |
| Assigned active offerings over capacity | 0 | Current aggregate snapshot; not a proof of concurrent request safety. |
| Assigned active offerings with null/zero capacity | 0 | Does not license treating unknown capacities as available. |
| Active enrollments with no assignments | 19 | **DATA-02**: 18 approved/paid, 1 pending/unpaid, all assignment-hold flag false. Not the explicit unpaid-hold exception. |
| Pending migration | `2026_12_14_000001_add_admission_delivery_retry_schedule` | **REL-01**; retry column SELECT returns `42S22`/1054. No operational retry execution attempted. |

Counts refer to this local dataset, whose real/demo provenance was not established. They must not be described as production corruption. No dates, subject mappings, equivalencies or amounts were guessed or backfilled.

The continued read-only term breakdown in `local-integrity-continued.json` qualifies DATA-02: current configuration is 2026–2027/2nd semester, while all nineteen unassigned records are semester 1. Nine approved records have null school year; the remaining nine approved and one pending use 2026–2027. All retain curriculum subjects. This is a **P2 historical reconciliation** finding; a current-second-semester seat blockage was not demonstrated. Preserve historical records and do not copy the current year into null history.

## Academic/financial invariants inspected

The enrollment retains curriculum `subject_ids`, with actual offerings recorded separately. Directed approved equivalencies are explicit records. `EnrollmentSubjectReplacementService` rejects recorded unavailable offerings, validates the full load and current capacity, preserves regular/irregular baseline, and uses joined current locking reads after offering locks rather than an old repeatable-read snapshot. Missing capacity/unknown active assignments block availability. Explicit unpaid holds reserve no seats; assigned pending/approved enrollments occupy seats.

Student/Registrar/Cashier controller transactions lock relevant users/enrollments/payments and guard state transitions; bounded retries are present. Original verified collections, receipts and collection timestamps remain separate from academic revisions and confirmed refund events. Fixed-fee revision does not create a second revenue collection. Exact full refunds require the existing reference/actor/time reconciliation; no partial/denial/external-refund policy was introduced.

`DocumentPaymentIdentity` handles authoritative bundles/mirrored children, and `TransactionHistory` scopes by owner/context. Monetary reports/exports convert stored decimals to integer centavos. These controls have scoped automated tests; see the fresh regression outcome rather than historical reports.

Prerequisites, passing grades, unit caps, overload/waiver authority, reduced load/deferral/withdrawal and refund entitlements require approved institutional sources. Their absence from automation is a policy boundary, not permission to invent defaults or claim enforcement. Entrance-examination result qualification is an explicit staff command, with configured policy snapshot/permissions; institutional policy acceptance remains required.

## Concurrency evidence and limits

Real independent PHP workers exist for enrollment replacement, automatic assignment, transitions, timetable publication, appointment/consultation/claiming and examination commands. The critical tests inspect worker connection IDs in `information_schema.innodb_trx` for `LOCK WAIT` before releasing parent-held locks. A sequential last-seat test is not being substituted for this evidence. The regression matrix records which fresh test cases passed/failed; it does not prove every interleaving.

The clean full run passed **40 tests / 591 assertions across eight concurrency classes**; [case-level evidence](evidence/concurrency-results.json) retains names and source files. These are class-group totals, not a claim that each case launches two workers. In particular, `EnrollmentReplacementConcurrencyTest.php:86` counts both worker IDs in `LOCK WAIT`, `:92` requires both to be waiting concurrently, and `:102`–`:105` require exactly one successful submission and one committed offering assignment. That real last-seat test passed in the clean run. This is local MariaDB proof, not MySQL 8.4 or every crash/deadlock/interleaving acceptance.

Outstanding: fresh target-MySQL migration/rehearsal, deployed isolation/SQL mode and least privilege, committed occupancy under realistic load, deadlock/replay/crash tests, private file/DB reference reconciliation, historical data provenance, controlled financial/academic reconciliation and institutional acceptance. Preserve existing history and reconciliation guards during any correction.
