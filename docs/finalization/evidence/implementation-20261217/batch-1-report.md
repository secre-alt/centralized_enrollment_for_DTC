# Batch 1: dependency and database prerequisite verification

17 December 2026, Asia/Manila. Status: **IN PROGRESS; mandatory PHP/browser gates pending. Production approval withheld.**

## SEC-01 (P1)

The fresh online audit returned 42 advisory records affecting 10 locked packages, expanding the historical 16-record/four-package scope. Package vulnerability data establishes affected versions, not exploitability of each application entry point. The original sandbox network failure, successful online audit and complete advisory records are retained separately.

Applied a scoped lockfile update: eleven package upgrades and one required Symfony polyfill. Existing package constraints, PHP requirement, all existing Symfony 7.4 release lines and all unrelated locked packages are preserved. No dependency removed. [Exact before/after versions](dependency-diff.json). Laravel 13.44.1 -> 13.48.0; Guzzle 7.17.0 -> 7.19.1. No Composer application scripts/plugins or forced asset-publication hooks ran. Global Composer remains unchanged; its outdated-tool warning is retained as an operator prerequisite.

Independent online Composer audit: zero advisories/abandoned packages, native exit 0. npm audit: zero vulnerabilities, native exit 0. Strict Composer validation and platform checks: exit 0. Existing JavaScript: 112 passed, zero failed/skipped. Vite production build: passed, 64 modules, 132.27 kB / 48.98 kB gzip. First build sandbox directory-resolution denial remains evidence; qualified build uses required filesystem access and separate audit output. These results do not yet close SEC-01: PHP, proxy/validation/PDF/outbox/concurrency and browser regression gates remain mandatory.

## REL-01 (P1)

Existing additive migration and retry service/command/schedule were reviewed. No duplicate migration or speculative application rewrite added. New `tests/Feature/AdmissionRetryMigrationTest.php` rehearses upgrading a populated pre-retry schema and compares persisted delivery/payment rows exactly, including a verified payment, nullable due time and due-status index. Existing tests cover retry delay, exhaustion, authorized retry, stale lease and two-process delivery serialization. Operational migration/permission/scheduler/mail acceptance remains unperformed and requires controlled deployment; operational data/settings are untouched.

The first new regression failed because it compared factory in-memory attributes with a reloaded persisted row, whose defaults/decimal representation differ. Correction: reload the BEFORE snapshot as well. The full persisted-row equality assertion is retained. This is a test setup correction, not an application change or weakened business expectation. Original failure/JUnit/source hashes are retained; qualified rerun: 3 tests / 19 assertions PASS, including both existing migration/guard cases.

## REL-02 (P2)

Oracle MySQL 8.4.11 Windows archive downloaded over HTTPS and matched Oracle's independently published download-page checksum. SHA-256/size/source recorded in [package provenance](mysql-package.json); signature verification was not performed. Portable binaries/data remain under workspace `tmp/finalization-mysql-20261217/`. No service installed, system PATH changed, existing server replaced or operational schema touched.

A new isolated server binds only 127.0.0.1:3307. PHP verifies version, port AND resolved workspace data directory before creating only `dtc_testing`. [Actual identity](mysql-identity.txt). [Opt-in PHPUnit configuration](phpunit-mysql84.xml) preserves the application's schema guard and forces the new test port. Original `phpunit.xml` remains unchanged. No target SQL mode, foreign-key restriction, lock assertion or worker deadline was relaxed. Production engine/topology and Linux image remain separate staging acceptance requirements.

## Gate status

See raw per-execution JSON, logs and JUnit in this directory. Database suites remain sequential. Test resource samples record continuing host CPU/memory pressure; no causal claim about historical failures is inferred from that pressure. Candidate source hashes are frozen during every execution. Initial migration gate: 3 tests / 18 assertions, one new-test setup failure; two existing tests passed. Qualified migration gate: 3 tests / 19 assertions PASS, 109.041 seconds native runtime, 74 MiB PHP peak. Expanded targeted regression is running; full suite and browser regression remain pending.

## External acceptance boundaries

User confirms SEC-02 has no approved stronger-auth/recovery policy: institutional release blocker recorded in [decision](institutional-decisions.json). This does not block independent fixes. No real mail, production TLS/cookies, institutional recovery target, financial/academic reconciliation or UAT approval is inferred from these local checks.

## Expanded-gate failure disposition

The completed first expanded target-engine run: 137 tests / 1,194 assertions; 4 errors, 1 failure, no skips. All four errors occur before worker launch because the pre-existing trace helper only accepts the historical `phase2/closure` evidence directory. The settings failure is exclusively MySQL native JSON object-key ordering, confirmed by the native diff and a read-only JSON diagnostic. No application value/type/list-order difference appears in that diff. Neither issue is classified as an application academic/financial defect or as the cause of the four different historical timing failures.

Focused corrections, with original source bytes saved: `tests/Support/ConcurrencyTrace.php` now validates canonical containment within the audit evidence root, rather than one dated subdirectory. Two new `tests/Unit/ConcurrencyTraceTest.php` cases verify append/event content and rejection without file creation outside evidence. `tests/Feature/AdmissionSettingsTest.php` normalizes only object keys before its two unchanged strict snapshot comparisons; nested program lists, values and types retain exact assertions. This technical expectation adjustment is necessary for MySQL JSON normalization, documented in [Oracle's JSON reference](https://dev.mysql.com/doc/refman/8.4/en/json.html) and [local diagnostic](json-order-diagnostic.txt). No existing test ID, business assertion, worker lock proof or deadline removed/relaxed.

Four PHP syntax checks and focused Pint verification pass. The gate runner additionally freezes the opt-in test configuration. Repair-focused rerun is in progress, with stop-on-defect enabled. Full/role/examination browser acceptance remains pending; no subsequent application batch has started.

## Repair qualification and full gate

Repair-focused MySQL 8.4.11 gate: **9 tests / 103 assertions PASS**, native runtime 249.871 seconds, PHP peak 84 MiB. All four historical case identities now pass current strict worker-wait/completion assertions; this does not retroactively establish their old failure causes. Two trace guard regressions and all three existing admission-settings cases pass. Source/configuration hashes remain unchanged during the qualified execution.

The complete target-engine PHPUnit suite has started sequentially after that pass, with stop-on-defect, fail-on-all-issues and existing no-skip/no-incomplete gates. No full-suite pass or later-batch acceptance is claimed until it completes. Original case identities will be compared against the preserved 976-case candidate and the original 958-case baseline.

## New target-engine blocker within REL-02

First complete-suite attempt stopped on its first defect: **37 tests / 2,905 assertions, one error**, native 47.283 seconds, 88 MiB PHP peak. MySQL 8.4 rejects the existing pending-GCash fixture with SQLSTATE 23000 / 1048 because `payments.paid_at` is NOT NULL. The original payment migration and timestamp-preservation migration impose this constraint, while the real Student GCash controller also explicitly writes paid_at = NULL for an unverified proof. This is a confirmed target schema/contract incompatibility, not a reason to give an unverified payment an invented collection time or weaken SQL mode. Existing timestamp auto-update protection and all verified historical rows must remain intact.

The actual submission regression is being run before correction. A separate additive nullable timestamp migration will be rehearsed only in isolated dtc_testing; no operational migration/backfill is authorized or executed. Target schema qualification and full suite remain failed/pending until corrected and reverified. This new concrete prerequisite is recorded under REL-02 rather than rewriting its original P2 history or silently changing a payment fixture to hide the defect.

Oracle's mysqld.exe Authenticode signature also verified **Valid**, signed by Oracle America, Inc.; see mysql-authenticode.json. GPG verification was not performed. The executable's publisher verification supplements the independent HTTPS archive checksum.

## Confirmed payment-contract correction

Actual Student GCash POST before correction: **1 test / 2 assertions FAIL**, HTTP 500 / SQLSTATE 23000 / 1048. The real controller deliberately writes NULL paid_at until Cashier verification. After adding the nullable migration to the isolated candidate, new caller characterization: **2 tests / 3 assertions FAIL**. Cashier dashboard dereferences a NULL paid_at, and its month count returns 5 instead of the 2 verified current-year collections in the fixture. Both red executions, native exceptions and source freezes are retained. These are new confirmed findings REL-04 (P1, pending-payment schema/caller compatibility) and FIN-01 (P1, paid summary/status correctness); original IDs/priorities remain unchanged.

New additive `2026_12_17_000001_allow_pending_payment_collection_timestamp.php` changes only paid_at nullability/default, without updating financial rows or enabling ON UPDATE. Existing migration files and payment factory remain unchanged. The migration's down() deliberately retains the backward-compatible nullable column, following the prior timestamp-protection migration's safe rollback pattern: application rollback must leave the compatible schema in place. No pending dates may be invented to reinstate an old NOT NULL constraint. A deliberate constraint downgrade requires a separately reviewed DBA procedure, not an automatic historical-data rewrite. No operational migration has run.

New PaymentTimestampMigrationTest compares every persisted verified-payment field across the upgrade, checks NULL/default/no-automatic-update metadata, accepts an unknown pending collection date, verifies unrelated updates cannot rewrite the old collection time, and checks safe rollback leaves pending/verified history intact.

The Cashier dashboard keeps all recent payment attempts but shows actual unverified status and no official receipt/collection date until verification. Legacy stored unverified timestamps are preserved, not presented as confirmed collection dates. Monthly paid counts require verified status and the current Manila calendar month/year, reusing PaymentReportFilters; walk-in counts also require the recorded walk_in method. Total paid counts only verified records; total transactions still includes all attempts, and separately refunded verified collections remain counted. Enrollment/receipt/payment processing, amounts and monetary/refund calculations are unchanged.

Existing Cashier controller/Blade originals were saved before editing. New CashierDashboardPaymentStateTest now includes NULL pending, legacy-populated pending and rejected dates plus mixed status/year/method count fixtures; original red-test source is archived. Source syntax checks pass. Targeted Pint initially reported formatting issues, then corrected only the changed controller/new test. Diff whitespace check passes. Qualified payment/academic/refund/concurrency regression is running. Full suite and browser acceptance remain pending; no next batch has started.

## Qualified payment correction result

Payment/academic/refund/concurrency gate: **48 tests / 300 assertions PASS**, native 175.368 seconds, 92 MiB PHP peak, unchanged source/config hashes, no skips or incomplete cases. Existing Student GCash POST now succeeds, existing Cashier verification/academic/refund cases pass, the new nullable upgrade preserves all verified payment fields and automatic-update protection, and all new dashboard state/count cases pass. This supersedes the earlier failing candidate only; red evidence remains retained.

Added focused browser coverage in `tests/browser/CashierDashboardBrowserTest.php` and `tests/browser/cashier-dashboard.cjs`, using the existing guarded production-like HTTP router and synthetic file-session pattern. It checks NULL pending, legacy-dated pending and rejected rows in the actual Cashier shell at six requested widths/both themes, verifies receipt/date/status text and footer-clear trial interaction, saves raw axe exports without treating pre-existing violations as passes, and compares all payment rows exactly after the read-only browser run. No new dependency or application workflow page was introduced. Syntax and targeted formatting pass. Browser gate in progress; full/role/examination gates remain pending.

The read-only runtime comparison records MariaDB explicit timestamp defaults disabled and MySQL enabled, confirming the differing engine contract. Its sql_mode fields are native PDO session defaults, not a claim that Laravel's configured strict mode is disabled. No global/server/session compatibility setting was weakened to bypass the target failure.

## Final pre-full gates and visual review

Focused live Cashier browser: **1 test / 11 PHP assertions PASS**, 12 width/theme checks (320/375/430/768/1366/1920 in light/dark), three unverified payment states in every case, exact unchanged payment rows. Native runtime 106.626 seconds, 56 MiB PHP peak. [Archived screenshots/raw axe](browser-artifacts/batch-1-cashier/results.json), [artifact manifest](cashier-browser-artifacts.json). Narrow light and desktop dark full-shell captures visually inspected: truthful Pending/Rejected badges, no fabricated receipt/date, readable rows, heading/card container alignment preserved. Full-page footer stitching is not treated as an overlap defect; actual final-action trial clicks pass after scrolling in every case.

All 12 axe exports are retained. They report 4-6 rule violations per scanned state, including existing shared accessibility findings. This browser functional/layout pass is **not** an accessibility conformance pass or closure of later A11Y findings. No assistive-technology acceptance is claimed.

After all Batch 1 source additions, complete JavaScript requalification: **112 PASS**, zero failed/skipped. Fresh production build passes into a distinct audit directory. Final full target-engine regression has started only after all preceding qualified gates pass; all source and opt-in configuration hashes are frozen. Original full target attempt remains failed evidence, not a completed full-suite result.

## Further full-run JSON portability correction

The next full attempt stopped after **46 tests / 2,932 assertions, one failure**, native 31.267 seconds, 92 MiB PHP peak. AcademicRecordManagementTest's before/after audit-map assertion differs only in key order: identical before=NULL and after=2. No application record/value/type difference is shown. Original source bytes were saved. The test now sorts only that map's keys and retains a strict equality check of the complete two-field map; following Registrar guards and all test IDs remain unchanged. No global assertion override, loose comparison or list canonicalization was introduced. Focused rerun pending; full acceptance remains pending. The prior completed JS/build/live Cashier gates exercise unchanged application/frontend code; this correction changes only the confirmed test map-order assumption.

The focused academic audit rerun passes **1 test / 23 assertions**, native 21.880 seconds, 80 MiB PHP peak, unchanged source/config hashes. It continues through the original year/status/email guards after the strictly normalized audit-map comparison. The full target suite has restarted with unchanged stop/fail gates; no completed full pass is claimed yet.

Primary reference for the timestamp behavior: [Oracle MySQL 8.4 TIMESTAMP initialization](https://dev.mysql.com/doc/refman/8.4/en/timestamp-initialization.html). The documented disabled-explicit-defaults NULL-to-current-time behavior agrees with the recorded engine settings and explains why permitting NULL explicitly is required; no compatibility switch was changed to conceal the defect.

## Current claiming-worker readiness failure and bounded investigation

Full target attempt `batch-1-full-target-2` stopped after **280 tests / 5,115 assertions, one failure**, native 768.759 seconds, 158 MiB PHP peak. `ClaimingAppointmentConcurrencyTest::test_two_registrars_cannot_release_the_same_document_twice` did not receive either ready marker within its unchanged 20-second wait. Captured diagnostics contain both jobs and empty stdout/stderr, no ready/result files. This fails current qualification but does not demonstrate duplicate release: outcome assertions were not reached. It is separate from the four original enrollment-worker historical failures.

Post-run server status: connection high-water 3 versus cap 30; zero connection-cap, internal-connection or aborted-connect errors. This does not indicate test-server connection exhaustion and does not establish a cause for missing worker readiness. Host pressure alone is not asserted as the cause.

Added passive phases before/after worker autoload/bootstrap/auth/snapshot/readiness and around parent spawning, resource lock, actual worker-wait proof and commit. Opt-in tracing now retains claiming job/ready/result artifacts in the owned synthetic test directory. Existing no-trace cleanup remains. [Exact diff](claiming-passive-trace-diff.patch). Automated source comparison confirms **all original assertion statements and both 20-second deadlines are unchanged**; no domain service changed. PHP syntax passes. A single focused traced reproduction is running before another full gate; no later batch has started and no causal fix is claimed.

Focused claiming reproduction: **1 test / 16 assertions PASS**, native 72.793 seconds, 72 MiB PHP peak, unchanged source/config hashes. Both ready markers at 1.700 seconds, actual simultaneous lock waits at 3.262 seconds, completion at 1.125/7.633 seconds after parent commit. Original exactly-once release/document/audit assertions pass. [Trace disposition and retained artifacts](claiming-traced-disposition.json). Earlier readiness failure remains undetermined/unreproduced; neither host pressure nor application corruption is asserted as its cause. The full original-order target suite has restarted with passive tracing and identical fail/deadline gates; no full pass is yet claimed.


## 18 December continuation: interrupted full gate

Latest full target run stopped at **530 tests / 8,090 assertions, one failure**, 158 MiB PHP peak. The unchanged-source examination concurrency test failed its original both-workers-lock-wait assertion in its first race. The entire native run took 09:20:58.790; that case spanned 27,969.400 seconds. Four resource-sampling gaps exceed 90 seconds, the largest 14,063.866 seconds. Kernel-Power events confirm Modern Standby and sleep/resume during the run, including power-button and battery-budget reasons. This is a failed, interrupted execution and cannot satisfy regression acceptance. Source/config hashes matched throughout; no timeout/assertion relaxation or skip was introduced. [Machine-readable disposition](full-target-3-disposition.json), [system power evidence](full-target-3-kernel-power-events.json).

All 15 claiming concurrency cases completed successfully in this full attempt, including the earlier readiness-timeout identity. This does not retroactively prove its earlier cause. The examination harness cleaned its temporary job/ready/result files, so its exact worker state is unavailable; no application booking/activation defect or exclusive causal explanation is established from this interrupted run. A bounded focused examination rerun with the same source, deadlines, lock proof and assertions is in progress before another full gate. Production approval remains withheld; no subsequent application batch has started.


Unchanged examination concurrency recheck: **1 test / 40 assertions PASS**, native 105.409 seconds, 72 MiB PHP peak, matching source/config hashes and maximum sampling gap 30.093 seconds. All seven existing races pass without changing examination source, deadlines or assertions. This does not prove the interrupted workers' exact prior state. Preservation recheck accounts for all 6,954 starting files: 6,937 unchanged, 17 reviewed source/lock/report changes, none missing. Entrance-examination UI and historical evidence remain unchanged. A new full gate starts only after these checks.


## Qualified full target-engine result - 18 December

**984 tests / 14,363 assertions PASS**, zero failures/errors/skips/incomplete cases, native 1:34:40.980, 168 MiB PHP peak. Source/config hashes match before/after; maximum resource sampling gap 31.763 seconds, so this execution is uninterrupted under the recorded gate. [Full result](batch-1-full-target-4.json), [native output](batch-1-full-target-4.txt), [JUnit](batch-1-full-target-4-junit.xml). All **958 original cases** and **976 REL-03 baseline cases** are retained, with eight new cases across admission retry upgrade, payment timestamp upgrade, Cashier state/count and trace-directory guards. [Exact identity comparison](batch-1-full-target-4-inventory.json). This is one completed candidate full pass; it is not two consecutive passes or the final randomized gate.

All 15 claiming, eight consultation, two automatic-section, subject-replacement last-seat, nine enrollment transition, examination and timetable publishing concurrency cases pass in this run with their original lock proof/deadlines/assertions. The interrupted predecessor remains failed evidence and does not establish an application examination defect or the prior workers' exact state. Severe workstation pressure, including near-total CPU and very low free physical memory, is recorded in the full resource samples; elapsed time is not an institutional throughput/capacity measurement.

A fresh paid_at caller inventory confirms pending submission intentionally stores NULL, both Cashier collection/verification paths record now(), aggregate date comparisons exclude NULL and the existing receipt template already renders unknown dates safely. Configured application timezone is Asia/Manila. [Source references and hashes](paid-at-caller-review.json). No additional unsafe dereference was found in the inspected callers; no universal financial-data certification is inferred.

Six-role and original examination browser gates are next and run sequentially on the same isolated MySQL target. Batch 1 acceptance and all later implementation remain pending; production approval remains withheld.


## Role browser gate failure and isolated runtime calibration

The completed six-role attempt fails **1 PHP test / 8 assertions**, native 37:10.628, 56 MiB peak; zero role-page or boundary checks completed. Source/config hashes remained unchanged and sampling uninterrupted (maximum gap 44.951 seconds). The 330-second watchdog expires. Browser results show the first /login returns HTTP 500; the inspected server log records two 30-second execution-limit fatals during Composer ClassLoader bootstrap. [Inspected archived artifacts](browser-artifacts/batch-1-roles-red/role-pages-results.json), [server error](browser-artifacts/batch-1-roles-red/server.err), [manifest/disposition](roles-red-artifacts.json). Resource pressure is confirmed, but an exclusive cause of autoload slowness is not established. The later read-only MySQL snapshot was during cleanup: active commit, no pending metadata locks/open transactions at that point; it does not diagnose the earlier HTTP timeout.

The repository Docker runtime explicitly sets max_execution_time=60, whereas this standalone role server inherited 30. The existing examination fixture already passes an explicit server limit. The role fixture now explicitly matches the configured Docker **60-second** cap. **Navigation timeout remains 60 seconds; whole-flow watchdog remains 330 seconds; every assertion, expectation and other byte remains unchanged.** No application/global PHP/operational setting changes. Original starting bytes are archived and match the initial checkpoint. [Exact technical justification and hashes](role-fixture-correction.json). This is fixture-runtime alignment, not a fix or acceptance of application startup performance or workstation capacity.

The full 984-case result remains evidence for identical application/configuration/database/routes/resources/public/Unit/Feature/Support inputs: only this standalone browser fixture outside the configured full suite changes. A controlled live browser retry is mandatory; no later implementation batch starts before qualification. Severe environment limitations and the pending resource-assistance question remain recorded. No real institutional data, user applications or production infrastructure was changed.


## Second role failure and improved observed headroom

The controlled role retry also failed: **1 PHP test / 8 assertions**, native 20:12.581, 56 MiB PHP peak, zero page/boundary checks. The explicit 60-second cap took effect, but framework bootstrap exceeded it; the original 330-second watchdog expired. Source hashes matched; sampling stayed uninterrupted (maximum gap 50.569 seconds). [Archived second failure](roles-runtime-recheck-artifacts.json). The user has offered to free workstation memory. Fresh readings now show 935-1,075 MiB available physical memory and 10-16% sampled CPU, a material change from the failed runs. A fresh role retry will retain the same limits and assertions. Both failures remain evidence; exclusive causality is unestablished. Batch 1 browser acceptance remains pending; no later application batch has started. The helper database, user applications and operational settings have not been restarted or changed by this audit.


## Local Batch 1 acceptance

**Batch 1 locally qualified on 18 December 2026.** Full PHPUnit **984/14,363**, JavaScript **112**, production build, targeted migration/financial/concurrency tests, Cashier 12 width/theme states with raw axe, six-role **60 checks/four security boundaries**, original examination **140 checks** and GCash rejection/resubmission/verification/approval **1 PHP test/17 assertions** pass. [Qualification and exact scope](batch-1-local-qualification.json). Two role startup failures and the interrupted earlier full run remain preserved; successful retry followed measured host headroom recovery, without further limit changes or an exclusive causal claim. The standalone role server now explicitly matches the repository Docker 60-second cap; all original assertions and navigation/whole-flow deadlines remain. All configured full-suite inputs remain identical; only that separately qualified browser fixture differs. The expanded preservation check accounts for all **6,954** starting files: **6,936 unchanged, 18 reviewed modifications, none missing/unexpected**. [Preservation](batch-1-expanded-preservation-20261218.json). Existing examination UI, payment/history records and operational settings are preserved. SEC-01, REL-04 and FIN-01 are locally closed; REL-01 operational migration and REL-02 actual target-runtime/staging deployment remain partial. No operational database migration or infrastructure change ran. Batch 2 is next under the existing authorization. **Production approval remains withheld**: SEC-02 institutional MFA/recovery policy, other open findings, final regression, staging and institutional acceptance remain outstanding. Cashier axe violations remain open for their accessibility batches; functional browser passes do not establish WCAG conformance.


## Explicit application rollback compatibility constraint

Rollback must retain the null/state-safe Cashier caller compatibility. The retained pre-correction caller regression already returned HTTP 500 for a pending NULL paid_at; restoring that original view after the nullable upgrade or after new pending rows exist is not a safe application rollback. Keep the compatible nullable column and null guards, or roll forward to a verified compatible build. Never fabricate dates to restore NOT NULL. A real deployment/rollback rehearsal is still required on staging; no operational migration or rollback has run.
