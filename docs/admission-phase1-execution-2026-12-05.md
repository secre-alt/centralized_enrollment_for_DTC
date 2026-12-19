# Conditional execution: database baseline, semester readiness and examination architecture

Later checkpoint: see the [existing-system stabilization report](regression-stabilization-2026-12-05.md) for subsequent application fixes, fresh verification and second-semester readiness. This document retains its original audit-stage findings.

December 5, 2026, Asia/Manila. This follows the conditional approval of the [initial audit](admission-entrance-examination-audit-2026-12-05.md). Production deployment, operational settings changes and examination activation remain unauthorized.

## Execution scope

Stage 1 infrastructure diagnosis and test reliability work is authorized. Stages 2 and 3 are assessments. Admission/appointment implementation must wait for the baseline and architecture gate; unresolved institutional rules must not be invented. The existing `docs/design-system.md` edit is unrelated and preserved.

No admission, appointment, enrollment, payment or authentication application code has been changed by this execution. No operational database, semester, account, payment, receipt, private upload or academic record has been modified. No dependency or historical migration has been changed. Nothing was staged, committed, pushed or deployed.

## 1. Database blocker: evidence and resolution

### Observed cause

The failure was a **schema-local orphaned InnoDB foreign-key dictionary entry**, not a proven Laravel migration ordering, signedness, primary-index or engine mismatch:

- `information_schema.INNODB_SYS_FOREIGN` contained `dtc_testing/application_email_changes_application_id_foreign`, with `FOR_NAME=dtc_testing/application_email_changes` and `REF_NAME=dtc_testing/applications`.
- The child did not exist in SQL `information_schema.TABLES` or InnoDB `INNODB_SYS_TABLES`. The dictionary entry therefore referred to an absent child table.
- Both parent `users.id` and `applications.id` were unsigned BIGINT primary keys, and both parent tables were InnoDB. Default engine was InnoDB; FK checks were enabled; lower_case_table_names was 1; server was MariaDB 10.4.32, REPEATABLE-READ.
- The immediate prior failure identified that same constraint while Laravel executed the child CREATE. Parent DDL, indexes and migration order were inspected; applications precedes application_email_changes. The exact historical event that left the orphan entry was not established. Do not claim a crash, server bug or interrupted reset as its proven origin.

### Controlled comparison

Created `dtc_testing_probe_20261205_002455_d4deb8`, a unique disposable schema, without changing PHPUnit or the operational connection. Every probe mutation checked the actual selected schema. A minimal unsigned-BIGINT parent/child InnoDB FK succeeded and rejected a non-existent parent with errno 1452. All **71 unchanged migrations** then completed on that schema, including both email-change FKs, the appointment catalog/lifecycle migration and cohort tracking. The probe remains available for inspection; it contains only synthetic migration/minimal-probe data.

This establishes that the unchanged migration set works on this server in a clean schema. It does not establish compatibility with a different production server version or full existing-data upgrade acceptance.

### Guarded repair

Before SQL recreation, verified `APP_ENV=testing`, no cached Laravel configuration, `SELECT DATABASE()=dtc_testing`, no other sessions using that schema, and no InnoDB cross-schema references into it. Captured the orphan dictionary entry. Dropped and recreated **only `dtc_testing`**, using SQL; no MariaDB files, services or operational schemas were touched.

The recreation command's subsequent PHP guard initially referenced the disconnected pre-purge connection and stopped before migrations. A fresh process explicitly reconnected, rechecked the actual database, confirmed the orphan entry was gone, and migrated successfully. All **71 migrations** passed. No historical migration workaround or FK-check suppression was introduced.

Then reran `AppointmentLifecycleMigrationTest`: **1 test, 12 assertions, passed**, including its existing disposable fresh rebuilds and historical-record preservation checks. This demonstrates the original blocker was cleared and repeated migration worked at that checkpoint; the full baseline below determines wider stability.

### Test safety change

`tests/CreatesApplication.php` now checks `SELECT DATABASE()` through the actual PDO connection before each DROP, TRUNCATE, DELETE or ALTER on the primary Laravel test connection, rejecting anything except `dtc_testing`. This supplements the forced PHPUnit environment and existing per-worker guards; it is not a general SQL firewall. `tests/Feature/TestDatabaseGuardTest.php` switches the selected schema to read-only metadata while retaining the configured test name and verifies a destructive statement is rejected before execution, then restores the test selection. No metadata schema table is altered.

Independent-process workers keep their existing explicit actual-database checks. Database suites run sequentially; JavaScript unit tests may run independently because they do not access the database. Existing fresh-test internals use their normal schema teardown machinery; no constraint validation is bypassed to make migration or integrity assertions pass.

Evidence under ignored `storage/framework/testing/`:

- `admission-stage1-orphan-before.json`: exact orphan entry before repair.
- `admission-stage1-probe.json`: unique probe name and successful migration count.
- `admission-stage1-baseline.txt` and `.xml`: full PHP baseline execution.
- `admission-stage1-javascript.txt`: initial JS baseline.
- `admission-stage1-javascript-after.txt`: JS after justified fixture/expectation corrections.
- `admission-stage1-final-integrity.json`: after the completed sequential suites, actual `dtc_testing`, 71 recorded migrations, FK checks enabled and zero orphan dictionary constraints.
- `admission-stage2-readonly-summary.json`: aggregate local readiness observations, without applicant/student names, emails or IDs.

## 2. Existing-system regression baseline

Complete PHP baseline: **908 tests, 12,813 assertions, 86 failures, 9 errors, 1 risky test, zero skipped**, exit code 2. JUnit elapsed time was 1,452.134 seconds (about 24 minutes). This was a completed run, not an aborted migration baseline. The new actual-database guard passed with four assertions; the migration-preservation case passed with twelve assertions. No recurrence of the original errno 150 was reported in this run.

The [per-case failure inventory](admission-phase1-failures-2026-12-05.csv) contains all **95 failure/error cases** with file/method/line, observed signature, classification and status, plus a separate row for the risky handler-cleanup finding (which overlaps a failed test). It is a conservative triage inventory, not a claim that all causes have been resolved:

| Classification | Cases | Evidence / status |
| --- | --- | --- |
| Application/test contract mismatch, unresolved | 75 | Rendering, redirects, validation or lifecycle expectations differ; preserve assertions until each is traced. Do not classify these collectively as application bugs or obsolete tests. |
| Retired-route HTTP 410 mismatch | 7 | Response is 410; review each intended route and ownership order before changing expectations. |
| Confirmed test route/precondition defect | 6 | Test posts to retired student `portal.appointments.store`, then queries documents that were never created; `Student\AppointmentController::store` returns 410. Model-not-found/array-key exceptions arise in the test afterward. |
| Confirmed snapshot assertion defect | 1 | Paid irregular resubmission compares an unrefreshed model against stored decimal/default/null/key representation. The printed diff does not establish a payment value mutation. A corrected test should compare persisted snapshots before and after; no financial invariant was relaxed here. |
| Confirmed equivalency fixture defect | 1 | Duplicate-target test omits required `course_subject_equivalencies.requires_irregular`, producing errno 1364 before exercising its intended guard. No production default or policy was added. |
| Confirmed concurrency caller defect | 3 | Transition worker supplies three arguments to the current four-argument Registrar approve method, exits with ArgumentCountError before the required lock wait. Worker call corrected without changing application code or assertions; focused rerun below. |
| Test dereference error, saved-data contract unresolved | 2 | Timetable tests dereference absent room/proposal data; underlying persistence/preview behavior still needs tracing. |
| Risky cleanup finding | 1 overlapping failed case | DocumentRequestPaymentTrackingTest leaves error/exception handlers installed according to PHPUnit. Not suppressed. |

This distinguishes the repaired **infrastructure** defect, confirmed **test/harness** defects and unresolved application/test behavior. Separately, Stage 2 identifies source-verified **application** defects in enrollment-close enforcement and atomic term configuration. Do not interpret a schema-success result or a test-fixture failure as proof of financial corruption or production safety.

Existing independent-process appointment/claiming/consultation, automatic enrollment assignment, paid replacement and timetable-publication concurrency cases ran in this full baseline. Three enrollment transition cases failed at the stale worker call, so they did not prove their intended locking behavior at that checkpoint. None of these tests exercises the unimplemented examination workflow.

After correcting only that test worker's missing service argument, the sequential focused `EnrollmentTransitionConcurrencyTest` rerun **passed all 7 tests / 132 assertions** in 94.044 seconds. Its existing independent-process lock-wait assertions were retained. Evidence: `storage/framework/testing/admission-stage1-transition-after.txt` and `.xml`. This resolves the identified caller defect and verifies those existing transition scenarios; the remaining full-baseline cases were not silently marked resolved.

Initial JavaScript baseline: **110 tests, 103 passed, 7 failed**. Five timetable-review cases stopped at a fixture `ReferenceError: location is not defined`; the fixture also returned unrelated controls for every DOM selector and omitted `editor.dataset`. Updated only the fake browser environment and selector mapping, preserving all publication/import assertions. The other two tests expected partial/empty Regular load restoration, contradicting the already documented complete-Regular-load requirement in `docs/block-section-assignment.md`, the current rendered `checked required` inputs and backend full-load validation. Updated those cases to require every Regular subject and explicitly assert required controls; Irregular selection restoration still tests the submitted subset. No application behavior or valid safety assertion was relaxed.

After those test-only corrections: **110 tests passed, zero failed/skipped/cancelled**. This does not establish browser, database or enrollment acceptance.

The complete PHP suite was not rerun after the narrowly corrected concurrency worker. Its completed baseline counts remain above; the separate focused result must not be subtracted from that historical run to invent a new full-suite pass count.

## 3. Second-semester readiness assessment

All operational observations below are read-only snapshots of local `dtc_enrollment`, not a remote deployed system. No automatic term transition was found.

| Area | Verified behavior / local data | Readiness implication |
| --- | --- | --- |
| Term settings | AY 2026–2027, `1st`, enrollment open, semester dates July 29–December 3, 2026 | Second-semester settings/dates have not been prepared; no settings changed. |
| Open/closed control | `Admin\SettingsController::updateAcademic`, `app/Http/Controllers/Admin/SettingsController.php:149` saves `enrollment_open`; source search found no enrollment consumer of that key | **Release blocker:** the checkbox cannot be relied on to stop new enrollment writes. A crafted POST still reaches the current store logic. Backend enforcement needs a focused fix and tests before relying on this control. This is source tracing, not a live closed-enrollment browser test. |
| Atomic term switch | Same method writes academic year, semester, dates and open state through separate `updateOrCreate` calls; `Setting::get`, `app/Models/Setting.php:17`, reads keys individually | No atomic term snapshot/transition lock; drain enrollment writers during an authorized switch until hardened. Do not switch while submissions are active. |
| Enrollment identity | Student `EnrollmentController::store`, `:144`, uses configured term and serializes by user; duplicate active query includes school_year/semester | An old known-term enrollment does not inherently block a new term; preserve term fields on old records. Current-term duplicate prevention remains required. |
| Previous terms | 13 approved/paid AY 2026–2027 semester-1 records; two pending/unpaid; five rejected, four paid | New term does not erase review, refunds or receipts from semester 1. |
| Ambiguous legacy term | Nine approved/paid and two rejected records have NULL school_year. Seven approved/paid rows belong to one same-user/semester group with unknown year | This is unresolved historical term identity, not proof that seven enrollments occurred in the same actual term. Registrar reconciliation required; no guessed backfill or deletion. No duplicate active group with a known school_year was found in that aggregate check. |
| Continuing records | 15 active profiles, all linked to accounts and programs; 13 lack year_level | Role/profile existence alone cannot certify academic progression/exemption. Resolve year/advising from authoritative records. |
| Year progression | Store accepts year_level 1–5 from the request; UI offers 1–4 and defaults first year (`resources/views/student/enrollment/create.blade.php:88`). No verified passing-grade/prerequisite/progression engine was found in this path | Do not auto-promote year level when moving semester. Returning/transferee/reduced-load progression requires approved Registrar determination. |
| Curriculum | Semester-2 subjects exist for four program IDs, years 1–4, with 3–7 subjects per combination | Presence is not curriculum approval, completeness or per-student eligibility acceptance. |
| Timetables / offerings | **Zero semester-2 timetable drafts of any year; zero AY 2026–2027 semester-2 offerings** | **Release blocker:** automatic assignment cannot place second-semester Regular loads. Do not open collection on unassigned Regular enrollments. |
| Creation of future timetables | `Admin\TimetableController::store`, `app/Http/Controllers/Admin/TimetableController.php:353`, reads current settings; import preview/save binds to configured current term | Current UI does not independently stage semester-2 drafts while semester 1 remains configured. Prepare in staging; use a controlled protected transition for operational publication, or separately approve a narrowly scoped future-term preparation enhancement. |
| Cohorts | All 13 approved known-term semester-1 enrollments have no original_cohort_id | `EnrollmentSectionAssignmentService::assignPublishedGroup`, `:24`, deliberately holds historical continuing students without explicit origins. Registrar placement/reason is needed; do not infer cohort from section letters. |
| Regular load | `Enrollment::hasFullPrescribedLoad`, `app/Models/Enrollment.php:80`, and submission compare full prescribed curriculum; assignment validates complete block | Preserve curriculum snapshot/classification; full/inactive/conflicting/missing offerings must not become automatic availability. |
| Irregular / transferee / returning | Irregular subject query can show all curriculum groups; term-specific offering and complete-load validators still control assignment/approval | No automatic equivalency, retake, prerequisite waiver, overload or year advancement is inferred. Registrar must approve supported load/equivalencies; user classification is not institutional proof. |
| Refunds / outstanding payments | Two verified semester-1 payments have pending refunds. `Payment::outstandingForTerm`, `app/Models/Payment.php:74`, scopes conflicts by user/year/semester | These are not completed refunds. No approved cross-term debt/refund policy was found; retain reconciliation and do not silently add or remove a cross-term block. |
| Historical COR | `Portal\CorController::resolveActiveEnrollment`, `:28`, supports owned approved+paid explicit enrollment ID; default selection prefers academic year then latest | Preserve explicit old COR access; do not claim default selection is semester-specific. Verify both terms after transition. |
| Staff term filters | Registrar EnrollmentController `index`, `:34`, and Cashier PaymentController `index`, `:26`, filter stored school_year and numeric semester | Old records remain filterable; reset stale list URLs/filters for opening-day operational checks without changing old enrollment terms. |

Changing configuration does not itself rewrite existing enrollment terms, payments or profiles. That is a useful preservation property, not sufficient evidence that transition is ready. The unenforced close switch, concurrent term settings, missing offering/cohort preparation and unverified academic progression make an unprotected switch unsafe.

## 4. Exact semester-transition procedure — not executed

1. Obtain Registrar-approved opening time/timezone, AY 2026–2027 semester 2, semester start/end dates, continuing/advising rules and authorized operators. Keep existing identifiers and old enrollment terms unchanged.
2. Establish passing regression/security/concurrency evidence on the candidate release and approved target engine. Correct and test the ineffective backend enrollment-close control before relying on it. Keep ordinary historical payment/refund/review work available according to approved operating rules.
3. Reconcile unknown-year records, missing year-level evidence, cohort origins, outstanding refund/debt handling and approved program changes with Registrar/Cashier; record decisions. Never fill these values from guesses or role labels.
4. Verify approved semester-2 curriculum and full program/year load, directed equivalencies and any supported irregular selections. Do not change curriculum merely to fit seats.
5. In staging, prepare/publish real semester-2 blocks with explicit room/instructor assignments, active offerings, valid positive capacities, no timetable conflicts and explicit cohort continuation. Demonstrate assignment/hold, Registrar reassignment, payment verification, approval and COR for representative continuing and new students.
6. Take paired verified database/private-file backups and rehearse restore. Record counts/hashes for historical enrollments/payments/receipts/COR identity, along with release artifact and DB engine/version.
7. During an approved cutover window, prevent and drain new enrollment/term-dependent writes using a verified mechanism. The current enrollment checkbox alone is insufficient. Pause appropriate jobs/import writers under the existing deployment procedure; do not indiscriminately stop financial operations or services.
8. Authorized administrator updates academic settings to `current_school_year=2026-2027`, `current_semester=2nd`, approved semester dates and enrollment closed. Read back all settings from the actual intended connection before allowing writers. No CLI setting change is prescribed or executed by this audit.
9. Because current timetable creation is tied to configured term, create/import and publish approved semester-2 operational timetables while enrollment writes remain protected. Record cohort links and Registrar placement decisions. Verify offering counts, complete-load coverage and available capacities against approved rosters; no invented opening-day seat expiry.
10. On a disposable staging copy, verify same-year semester-1 and semester-2 coexistence, stale-form rejection, repeated/concurrent enrollment prevention, first-term receipt/COR access, current-term dashboard/filter accuracy, held-load payment rejection and paid replacement/refund preservation. Execute live authorized smoke checks without fake operational payments or applicants.
11. At the approved December 7 opening time, the authorized operator opens enrollment through the fixed, verified control. Confirm actual direct-request behavior, workers, audit trail and list filters. The entrance examination flag remains disabled unless its separate gates and deployment authorization are complete.
12. Monitor failed submissions, held loads, unknown cohorts, seat contention, mail failures and outstanding reconciliation. Keep a named Registrar/Cashier/IT incident owner. On failure, stop new affected writes and preserve committed history; do not globally relabel or delete second-semester enrollments to simulate rollback.

## 5. Appointment architecture reassessment and decision

**Select Option B: dedicated applicant examination booking and examination-session models, with one capacity ledger per examination session.** This revises the initial Option A recommendation; neither option has been implemented.

| Criterion | A — extend existing ledger | B — dedicated examination sessions/bookings |
| --- | --- | --- |
| Migration risk | Alter mandatory appointments.user_id, add application owner, change actor identity and ownership checks | Add isolated tables and FKs; preserve existing appointment ownership/schema |
| Existing assumptions | Lifecycle replay/audit calls request.user; cancellation requires User; service presence means consultation; staff confirms with User::findOrFail | Applicant identity is explicit; existing user-based services retain their contracts |
| Affected reach | Existing models, lifecycle/middleware, cancel/closure, staff/student controllers, dashboards, PDFs, reports and notifications | New exam models/services/controllers/views/tests plus narrow shared closure impact hooks, admission/activation and eligibility integrations needed in either option |
| Authorization | Two owner types across old APIs; every old action must distinguish them | Applicant capability resolves application/case; staff exam permissions only; no fake or early user |
| Capacity | Existing ledger machinery reusable, but nullable owners and kind filtering affect all consumers | One exam session row locked, one booking table counted by locking reads; ordinary appointment capacity remains independent |
| Duplicate booking | New case lock and DB uniqueness still needed; slot lock alone insufficient | Same case lock/unique active-booking requirement, isolated from portal user constraints |
| Concurrency | Wider lock graph across documents, appointments, slots, cases and actors | Case then ordered examination-session locks, then bookings; dedicated event/version lock order. Closure/schedule changes must participate in a documented compatible lock protocol |
| Consultation compatibility | Requires proof every reader/action tolerates/excludes applicants | No applicant rows inserted into appointments; existing consultation capacity and read APIs preserved |
| Reporting/PDFs | Existing user-shaped exports need conditional identity and permissions | Purpose-built exam roster/confirmation; existing exports stay user-shaped |
| Notifications | Existing user notifications cannot send to accountless applicants regardless of table reuse | Applicant-addressed delivery state/mail using existing infrastructure; no premature Student role |
| Tests | Existing appointment matrix plus all nullable-owner permutations | Existing appointment regression plus dedicated exam capability/state/capacity/closure tests and common integration coverage |
| Maintainability | Fewer new tables, much broader semantic change to a mature domain | More additive domain tables, smaller existing-domain change; share appropriate primitives without a general polymorphic framework |
| Rollback | Data populated under nullable owner may be unreadable by older release | Ordinary appointment tables unchanged; stop exam operations and preserve new tables; old admission approval still requires a compatibility guard |

Concrete assumptions reviewed: `AppointmentLifecycle::replay/run` (`app/Services/AppointmentLifecycle.php:25`, `:38`); `AppointmentCancellationService::cancel` (`app/Services/AppointmentCancellationService.php:21`); Student AppointmentController `bookAdvising` (`:50`); Registrar AppointmentController `index/confirm` (`:202`, `:278`); AppointmentScheduleController closure preview/store (`:66`, `:95`); `AppointmentSlot::availableSlots` (`app/Models/AppointmentSlot.php:54`); Student appointment PDF and Registrar appointment list. A targeted owner/service-query search matched 20 mixed files, including some unrelated financial/enrollment files; that search is evidence of reach, not an exact complete affected-file count.

### Capacity ownership and reuse boundary

An examination session is represented **only** in `entrance_examination_sessions`. Its reservations are represented **only** in `entrance_examination_bookings`. Do not also create an ordinary appointment_slot/appointment for that session, mirror its capacity, or let generic consultation booking address an exam session. No shared physical examination slot has two capacity ledgers. If the institution requires a combined exam/consultation capacity pool, this isolated design is insufficient: resolve that resource requirement before implementation rather than adding cross-table occupancy sums later.

Reuse `AppointmentScheduleService::isClosed` for confirmed closure overlap, established Asia/Manila timing, Laravel transactions with bounded retries, current locking-read capacity principles, canonical fingerprints where secrets are excluded, shared DTC controls, existing mail/queue/audit infrastructure and the applicant password broker. Do not directly reuse `AppointmentLifecycle::run`, `AppointmentSlot::availableSlots` or User-typed cancellation as though they were owner-neutral APIs. A small exam-specific transition service is safer than changing their contracts or inheriting from them.

Minimum new domain records: admission case, exam session, exam booking, exam attempt/result; durable lifecycle/command history must have a unique operation identity and versioned snapshots, using a focused exam event table if existing audit storage cannot enforce that uniqueness. This is a justified additive domain, not duplication of an existing exam ledger (none exists). Count pending/confirmed/checked-in/completed against session capacity; released/cancelled seat semantics must follow the approved exam policy. Do not infer retake rights from cancelled/no-show/completed state.

For closure changes, reusing the read-only overlap predicate alone is insufficient: the closure preview/confirmation must include exam impact or the exam workspace must implement an explicitly authorized closure workflow. Lock relevant exam sessions and reread committed booking impact before recording closure; preserve history and send applicant schedule-change notices durably after commit. This narrow shared integration is mandatory, not deferred behind a claim of complete isolation.

## 6. Implementation and release gates

Stage 4 remains gated by the completed reliable baseline, resolution of release-critical defects and approved rules needed for safe behavior. The workflow approval in principle does not supply exemption criteria, pass scores, retakes, fees, result authority, correction/revocation policy or academic progression. Default-off configuration prevents production activation; it does not replace missing institutional decisions or authorize guessed rules.

At this checkpoint the following remain unperformed: examination application implementation, its additive migrations, new workflow concurrency/security/browser acceptance, representative production-like upgrade, backup restore, operational term transition, UAT and deployment. Existing tests executed during the baseline are reported as existing-system evidence only, not new examination acceptance.

## 7. Updated UAT and rollout/rollback checklist

All manual rows remain **not executed / pending**, evidence none, named tester unassigned. Retain U01–U16 from the initial audit. Add:

| ID | Preconditions and steps | Expected result | Responsible role |
| --- | --- | --- | --- |
| T01 | Fixed close control; attempt form and direct POST while closed | New submissions blocked, permitted existing-record work preserved | Registrar + IT |
| T02 | Staging copy with semester-1 history; switch to semester 2 under drained writes | New rows use second semester; old enrollments/payment/refund/COR identity unchanged | Registrar + DBA |
| T03 | Continuing profile with verified year/cohort; publish semester-2 continuation | Correct full-load placement or explicit hold; no guessed cohort or automatic year promotion | Registrar + continuing student |
| T04 | Legacy NULL-year/missing-profile-year and pending refund cases | Audited reconciliation; no silent backfill, waiver, payment reversal or arbitrary cross-term debt rule | Registrar + Cashier |
| T05 | Two fresh enrollment requests and stale semester-1 form | At most one active second-term enrollment; stale form rejected; first-term history retained | IT + student |
| T06 | Exam session + ordinary consultation slot, then office closure | Separate single ledgers; correct combined closure-impact review, no overbooking, notices/history retained | Examination authority + Registrar |
| T07 | Wrong-schema test connection with test-name configuration | Guard rejects destructive command before execution | IT |

Do not deploy or enable examination intake until applicable automated, real-process, mail, responsive browser, security, UAT, recovery and policy gates pass and deployment authority approves. Preserve APP_KEY, credentials and private files. Rollback suspends new affected writes and retains all domain/financial records; an old approval path that bypasses examination cases is not a safe rollback. Reverting academic settings after second-term writes requires authorized reconciliation, not relabeling rows or restoring an older financial snapshot.

## 8. Outstanding institutional decisions

The user supplied the following responsibility split during execution:

| Actor | User-specified responsibility |
| --- | --- |
| Examination staff | Record examination results |
| Registrar | Verify and officially release results |
| Authorized Registrar/Admin | Revoke results with a valid reason |
| System | Send account activation email only after the passing result is verified and released |
| Cashier | No examination-result management permission |

Use explicit permissions implementing this split; do not automatically grant result recording to every staff role or result release to Admin. Exact authorized accounts and assignment controls still need to be supplied. The user did not specify whether one person may record and verify, or whether different Registrar users must verify and release. No separation rule is inferred merely from the role descriptions.

Still confirm exact applicant/program/term scope, verified continuing/prior-qualification evidence, named authorized personnel and separation of duties, attendance and cancellation/reschedule rules, failure/retake/alternative qualification, revocation before/after activation/payment/final approval, academic progression/advising, cross-term outstanding-payment handling, exam venue/resource sharing and approved semester dates/opening time. No values were invented.

## 9. Final evidence and decision

**NO-GO for second-semester operational cutover or production examination rollout on the inspected evidence. Stage 4 was not started.** The user requires an existing-system baseline before admission/appointment implementation and instructs stopping when critical integrity, architecture or institutional-policy dependencies prevent safe implementation. The red regression baseline, ineffective enrollment-close control, non-atomic term switch, missing semester-2 offerings/cohort preparation and unresolved eligibility scope prevent claiming safe readiness. This is an explicit stop at the conditional gate, not a request for deployment approval.

Database testing can now reproduce real application/test results; that infrastructure repair is complete at this checkpoint. Existing application/test mismatches must be triaged and corrected without weakening valid assertions before a passing candidate baseline is claimed. Further application fixes and examination work remain gated; no feature flag, examination tables or application endpoints were introduced.

Later read-only checks returned unchanged operational academic settings and unchanged enrollment aggregates against the earlier readiness snapshot, and no orphaned operational InnoDB dictionary entries. These aggregate checks supplement the actual test-connection isolation; they are not a full row-by-row production integrity or backup-restoration rehearsal.

Final PHP/JavaScript syntax checks on changed test files and `git diff --check` passed. The post-suite disposable schema still records 71 migrations, enabled foreign-key checks and zero orphan dictionary constraints.

### Changed-file inventory

| File | Actual change |
| --- | --- |
| `tests/CreatesApplication.php` | Actual-PDO database guard before destructive primary-test statements |
| `tests/Feature/TestDatabaseGuardTest.php` | Negative test proving a configured test name cannot hide a different actual selected schema; passed in the full suite |
| `tests/Support/enrollment-transition-worker.php` | Pass the existing required section-assignment service to Registrar approve; no lock-wait assertion removed |
| `tests/js/timetable-review.test.cjs` | Complete fake browser location/dataset and correctly scoped DOM selector responses |
| `tests/js/regular-enrollment-auto-selection.test.cjs` | Match the already documented complete-Regular-load rule while retaining Irregular choice checks and adding required-field assertions |
| `docs/admission-entrance-examination-audit-2026-12-05.md` | Link initial checkpoint to this later evidence and revised architecture |
| This report and `docs/admission-phase1-failures-2026-12-05.csv` | Root cause, baseline, every unsuccessful case, readiness, architecture, manual checklist, transition/recovery procedure and policies |

`docs/design-system.md` remains the user's original unrelated modification. No application source or deployed migration changed. No operational migration, asset build or dependency installation is required for these test/documentation changes. The unique probe schema and ignored local evidence remain for review.

### Deliverable status

| Requested deliverable | Actual status |
| --- | --- |
| Database root cause / resolution | Orphan metadata demonstrated; only disposable schema recreated; 71 unchanged migrations and migration-preservation case passed |
| Existing regression baseline | Completed and red; exact counts and complete failure inventory above |
| Semester readiness / transition | Read-only assessment and exact unexecuted cutover checklist above; current settings retained |
| Appointment architecture | Option B selected with single-ledger and closure integration requirements; not implemented |
| Implementation summary / changed files | Test safety, fixture/caller repairs and documentation only; no examination application implementation |
| Migration / integrity | Clean disposable migrations verified; no new feature migration; representative existing-data upgrade and restore remain unperformed |
| Security / concurrency | Actual database guard verified; existing concurrency evidence only; new exam boundaries unimplemented/unverified |
| Automated results | Completed PHP and JS baselines plus separately identified focused checks; no fabricated aggregate pass |
| Manual UAT | Initial U01–U16 retained; T01–T07 added; all manual execution still pending |
| Deployment / rollback | Procedure documented; no deployment or operational cutover executed/authorized |
| Policy decisions | User's staff responsibility matrix captured; remaining decisions explicitly listed |
| Final release decision | NO-GO; stop before Stage 4 and retain records/settings |

Final limitations: no live authenticated cross-role/browser/responsive acceptance, new examination concurrency/security tests, real activation email delivery, target-host verification, representative upgrade, backup restoration or stakeholder UAT was performed. Unit/fixture/concurrency results from existing domains cannot certify the proposed examination domain.
