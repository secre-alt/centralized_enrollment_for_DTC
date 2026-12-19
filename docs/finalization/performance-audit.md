# Performance baseline

<!-- QUALIFIED-20261219-START -->
## Current verification - 19 December 2026

Batch 2b accessibility corrections and SEC-06 notification navigation are locally qualified. The latest qualified complete PHP gate passed **992 tests / 14,492 assertions**; JavaScript **112 passed** and the production build passed. Applicable Cashier, role, examination, public-feedback and shared-modal gates passed. Raw accessibility warnings and incomplete automated observations retain their documented manual-review limits. **16 findings remain open/partial (7 P1, 7 P2, 2 P3).** The Apache access-log correction under SEC-04 passed its fresh local regression (992 tests / 14,492 assertions); other logging layers remain unverified, so the finding stays partial/open. SEC-02 remains an institutional release blocker. Production approval remains withheld. Historical observations below are retained as dated evidence.

[Current findings](findings-closure-register.md), [Batch 2b qualification](evidence/implementation-20261217/batch-2b-local-qualification.json), [SEC-06 qualification](evidence/implementation-20261217/batch-3-sec06-local-qualification.json), [SEC-04 progress](evidence/implementation-20261217/batch-3-sec04-report.md).

<!-- QUALIFIED-20261219-END -->

Baseline begun 14 December; continued 15 December 2026, Asia/Manila. [Master environment](master-audit-report.md). **Production capacity and response-time acceptance are not established.**

## Measurements

| Measurement | Observed result | Limitation |
| --- | --- | --- |
| Lighthouse 13.8.0, homepage | Performance 60; FCP 5.8s; LCP 6.3s; speed index 5.8s; TBT 180ms; CLS 0 | One mobile lab run, local PHP development server, concurrent audit work and explicit slow-CPU calibration warning. |
| Root server response in Lighthouse | About 1.28s | Local sample, not p95 or isolated server benchmark. |
| Lighthouse asset estimates | Unminified CSS ~109KiB, JS ~28KiB; unused CSS ~281KiB, JS ~20KiB | Tool estimates, not measured savings from a proposed patch. CSS may be required by other pages/states. |
| Public browser timings | Per-page cold-navigation/load/TTFB entries in browser results | Sequential local observations; fonts/CDN caches and viewport changes differ. No statistical SLA conclusion. |
| Enrollment PDF scale | 2,001 synthetic records: process abort; diagnostic proves Dompdf memory exhaustion at configured 512MiB | Actual isolated application-kernel request, no response/PDF completed. Not load/soak or production capacity acceptance. |
| Aggregate integrity SELECTs | Timing and result counts in `local-integrity.json` | Small local dataset, not representative reporting workload. |

Raw evidence: [Lighthouse](evidence/lighthouse-home.json), [public browser results](evidence/browser-live-public-network/audit-results.json). **PERF-01 (P2)** records the measured concern and controlled remeasurement criteria. It does not assert a production SLA violation.

## Source/schema observations

Payment reports use a union of enrollment, appointment and standalone-document collections/refunds, filtered by event dates and aggregated in integer centavos. Personal CSV uses 500-row lazy batches; payment/personal-history PDFs have an explicit 2,000-record limit and a notice rather than silent truncation. Limit-path tests include mocks and scoped fixtures; they do not prove large-data throughput or memory behavior.

**PERF-02 (P2):** Admin `ReportController::enrollmentReport` loads the complete enrollment archive with `get()` and renders an in-memory PDF without a corresponding bound. The actual endpoint succeeds for one synthetic enrollment, but two attempts with 2,001 synthetic rejected/unpaid enrollments terminate before a PDF response under the configured 512MiB test limit. An early shutdown probe proves memory exhaustion in Dompdf `Css/Style.php:1856` (`large-pdf-shutdown.json`); the initial PHPUnit premature-exit message alone did not identify the reason. The diagnostic reports peak allocated memory of 538,968,064 bytes, including its reserved diagnostic buffer. No response time, query count or completed PDF/page count was obtained. `large-enrollment-pdf.json` is pre-request fixture metadata, not successful request metrics; empty JUnit output is not acceptance. Reuse an explicit bounded-report response; see the master finding for acceptance and dependencies. This is a local synthetic failure, not an accepted production capacity limit or proof that 2,000 rows is safe.

Actual local index metadata is retained in `local-runtime-schema.json`. Offering occupancy has `(class_schedule_id,enrollment_id)` and enrollment/curriculum uniqueness. Local payments/appointment payments have FK/receipt indexes but no event-date/status composite indexes in this schema. That is an investigation candidate, not proof an index should be added: measure the actual union/query plan, selectivity and write cost first. No `EXPLAIN ANALYZE`, production query logging or operational index change was run.

Shared CSS is directly served and large; Vite also exists, but rebuilding Vite alone will not optimize every `public/css`/`public/js` file. The public shell fetches fonts/Bootstrap externally; the first sandbox run blocked Google Fonts, and the network-enabled rerun is primary evidence. Asset failure is not automatically a production outage.

Web SQL backup buffers every table and the entire dump in memory (REC-01); large backups need a DBA-managed mechanism, not merely a PHP memory-limit increase.

## Required staging work

Use an immutable production build and approved synthetic scale/traffic mix. Run controlled repeated mobile/desktop lab measurements and record median/range; inspect slow requests, query counts/plans, export/PDF peak memory and worker durations. Exercise reports, global search, archives/pagination, academic import, notifications/polling, timetable publication and concurrent seat changes. Verify OPcache, asset compression/cache policy, queue/scheduler contention and DB connection limits on the actual topology.

`load-tests/` contains k6 scripts, some hard-coded to the local homepage. They were not run as operational load tests. Do not interpret them as full authenticated workload coverage. PHPStan/Psalm, k6, sustained load/soak/failover, production-scale data, field INP and Core Web Vitals distributions remain not tested. Agree institutional budgets and traffic targets before calling the measurements acceptable.
