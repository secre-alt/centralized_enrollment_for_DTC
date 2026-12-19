# Existing-system stabilization and second-semester readiness

Audit started December 5, 2026; final verification continued December 6, 2026, Asia/Manila. Scope: local existing-system remediation and verification. **Production opening remains NO-GO.** Entrance-examination implementation is deferred. No operational term/open setting, academic/financial record, migration, dependency or deployed artifact was changed. No commit, push or deployment was made. The pre-existing `docs/design-system.md` edit is preserved.

This report follows [the phase-one checkpoint](admission-phase1-execution-2026-12-05.md); its historical red baseline remains valid for that earlier checkout. The new evidence below is separate. All database tests are sequential and use the guarded disposable `dtc_testing`; the operational inventory uses a read-only consistent snapshot of local `dtc_enrollment`. Neither is evidence about a remote deployment.

## Confirmed application defects and minimal fixes

1. **Closed enrollment accepted a new submission.** `Student\EnrollmentController::create/store` previously ignored `enrollment_open`. A focused regression reproduced the closed form returning 200; submission also had no backend opening check. The form now redirects and the create transaction rejects a closed/missing opening setting. A secondary Admin role and posted `enrollment_open=1` cannot override the server setting. Existing duplicate and paid-rejection recovery checks remain before the new-create gate.
2. **Academic settings could change partially or race term-sensitive writes.** `Admin\SettingsController::updateAcademic` formerly performed six independent writes followed by its audit. It now locks sorted academic setting rows and commits settings plus audit in one retried transaction. `Setting::academicSettings` reads the paired values in one query; a shared locking read is held through enrollment creation and timetable writes. Timetable creation, manual offerings and bulk import apply use that current snapshot. Bulk apply rechecks its preview term inside the transaction. Injected audit failure and independent-process lock-wait tests cover rollback and stale submissions.

3. **Historical CORs borrowed the current academic year when their own year was missing.** A read-only in-memory PDF fixture rendered `2026-2027` for a null-year record, and the new HTML regression failed before the fix. Both existing COR templates now display `Not recorded` for null/empty years and retain recorded years; the heading refers to the selected enrollment. Registrar must reconcile missing academic data rather than the renderer guessing it. This display-only fix followed the full-suite checkpoint and has separate focused verification.

These are newly reproduced/inspected application defects, separate from the original failing-test inventory. No financial arithmetic, refund policy, eligibility role, curriculum equivalency rule or historical migration was rewritten. The final COR display-only correction is described separately.

Lock order: new enrollment takes academic setting shared locks, then user, selected curriculum rows and existing assignment/offering locks. Timetable changes retain the scheduling mutex first, then academic shared locks and existing subject/offering locks. Academic-settings update takes only sorted academic setting locks before writing settings/audit. Critical transactions retain three attempts. A close waits for a previously authorized in-flight create to commit; requests waiting behind a committed close see closed state. This is a transaction boundary, not cancellation of previously accepted work. Direct database edits or ad hoc multi-key `Setting::set` calls are not the administrative cutover API.

## Original 96 outcomes: traceable root causes

[The classification CSV](regression-root-causes-2026-12-05.csv) contains one row for every original outcome, including the risky outcome overlapping a failed test. It preserves the original class, test and observed signature, and adds cause, source, impact, remediation and fresh verification reference. No original test was skipped or removed. Current document submission and walk-in release endpoints are exercised instead of restoring retired appointment operations.

The December 4 transition in `docs/advising-appointments.md` and current routes/controllers establish the changed contract: old document/claiming GETs redirect, old mutations return 410, consultation appointments remain supported, and Registrar walk-in handover reconciles legacy claim records. A redirect alone is not proof of destination behavior; applicable ownership, payment and control assertions run on the supported destination.

| Group | Outcomes | Classification | Root cause and remediation |
| --- | ---: | --- | --- |
| R1 | 26 | Outdated test expectation | Retired document appointment GET now redirects to document requests; navigation targets consultation history. Assert redirect and supported destination/ownership; retain immutable historical records. |
| R2 | 22 | Outdated test expectation | Retired document/claiming mutations and PDFs return 410 before old validation/replay. Assert retired endpoints reject without writes; exercise supported walk-in release or consultation routes for rollback, idempotency, capacity, ownership and PDFs. |
| R3 | 24 | Outdated test expectation | Tests submit through retired appointment endpoint/legacy document field names; no standalone request is created. Use portal.documents.store for both roles with canonical document codes/payment fields; retain owner, pricing, proof, duplicate, retry and financial assertions. |
| R4 | 7 | Invalid or incomplete test fixture | Fixture expects processing/review/mail for an unpaid record; payment gate rejects before intended action. Risky Mail expectation follows same early rejection. Provide verified payment for success scenarios; explicitly assert unpaid processing is blocked and verify via Cashier before progressing. Do not disable handlers or payment checks. |
| R5 | 3 | Invalid or incomplete test fixture | Document booking is absent from consultation list; sole available slot is already occupied by the requesting owner. Seed catalog-backed consultations and a second available slot; retain filtering and picker assertions. |
| R6 | 1 | Invalid or incomplete test fixture | After adding a second prescribed subject, reduced Regular load fails subject_ids before section rewrite validation. Mark intentionally reduced fixture Irregular before testing rewrite rejection; keep full/conflict/rollback checks. |
| R7 | 4 | Outdated test expectation | Current wording differs; sidebar display caps at 9+ while accessible label retains actual count. Match current wording and capped display; retain fields, accessible count and schedule identity checks. |
| R8 | 1 | Invalid or incomplete test fixture | Submitting when one recoverable paid rejection exists resumes that record instead of creating a second held enrollment. Seed an explicit existing held record and a refund-requested case for reconciliation visibility; separately test paid-resume behavior and no new collection. |
| R9 | 1 | Invalid or incomplete test fixture | Unrefreshed model attributes differ from persisted decimal/null defaults and key ordering. Snapshot freshly hydrated attributes before and after; preserve exact all-field comparison. |
| R10 | 1 | Invalid or incomplete test fixture | Equivalency insert omits required requires_irregular decision. Set explicit approved fixture treatment; keep duplicate-target rejection. |
| R11 | 3 | Invalid or incomplete test fixture | Worker calls approve with three arguments; current controller requires section-assignment service fourth argument. Pass required installed service; keep independent workers, observed lock waits and exact winner checks. Distinguish a resume redirect from a committed new enrollment. |
| R12 | 1 | Outdated test expectation | Optional nullable room_id may be omitted from saved incomplete draft row. Use null-coalescing when inspecting optional field; assert incomplete issues/TBA remain. |
| R13 | 1 | Test isolation or shared-state defect | Next GET consumes flashed old input before test inspects it. Capture flashed rows before navigating; retain explicit apply and saved schedule assertions. |
| R14 | 1 | Outdated test expectation | Published timetable CSV preview is now allowed, with explicit apply required. Assert preview is present and published row remains unchanged until apply. |

Reproduction artifacts: `storage/framework/testing/admission-stage1-baseline.txt/.xml`, `stabilization-availability-before.txt`, `stabilization-focused-before.txt/.xml`, and `stabilization-round2/round3/round4.txt/.xml`. These local ignored artifacts may include rendered fixtures; they are not deployable production data. The supported-flow tests retain owner/role checks, duplicate protection, exact persisted payment comparison, rollback after injected failures, and actual concurrent lock waits. The worker now distinguishes redirecting to the same paid rejection from creating a new enrollment; one active enrollment and one original payment remain mandatory.

## Verification results

The complete PHP run below passed. A subsequently identified COR display correction has separate focused verification. All six selected authenticated browser journeys now have passing evidence; manual institutional acceptance remains pending.

| Check | Actual result / evidence |
| --- | --- |
| Historical full baseline | 908 tests, 12,813 assertions; 86 failures, 9 errors, 1 risky outcome; earlier checkpoint only |
| Closed-enrollment reproduction | 3 tests, 16 assertions, 1 failure before the fix |
| Intermediate broad regression | Round 3: 320 tests, 3,746 assertions, 6 failures, no errors; subsequently diagnosed, not a final pass |
| JavaScript | Fresh `node --test tests/js/*.test.cjs`: 110 passed, 0 failed/skipped; `stabilization-js.txt` |
| Full PHPUnit checkpoint | **917 tests, 13,807 assertions passed**, no failures/errors/risky/skipped; `stabilization-full.txt/.xml`. This run precedes the final COR display-only fix; its focused verification is reported separately. |
| Independent-process concurrency | **39 tests, 548 assertions passed** across appointment slots, legacy claiming, consultations, automatic sections, replacements, transitions and timetable publishing, included in the full run. Enrollment transition tests: 9/161, including close/term-switch lock waits. |
| Fresh migrations | Migration-preservation tests (2/21) and repeated guarded fresh migrations in concurrency/browser suites passed; 71 migrations unchanged. Final read-only scan of rebuilt `dtc_testing`: 90 foreign keys, no orphan violations, foreign_key_checks=1; `stabilization-integrity.json`. This empty post-fixture schema scan does not establish representative-data upgrade acceptance. |
| Final COR display regression | **14 tests, 116 assertions passed** after the display-only correction; `stabilization-cor-after.txt/.xml`. Red test: 1/2, one expected failure before the fix; null/empty and recorded years covered through portal/Registrar HTML and PDF. |
| Authenticated browser journeys | **All six selected journeys passed across the recorded runs:** full-subject, GCash, replacement and refund (4/80) in `stabilization-browser.xml`; corrected hold and roles (2/26) in `stabilization-browser-final.txt/.xml`. Final role run: 60 page/viewport checks across six roles, no JavaScript errors; missing-CSRF POST returned 419 and three portal roles received 403 on Admin access. Earlier failed runs remain recorded below. |
| Syntax/diff and operational hash comparison | `git diff --check` passed. Read-only before/after hashes match for enrollments (31), payments (26), profiles (16), appointment payments (6), document requests (17); academic settings unchanged after final browser tests on December 6. PHP syntax passed for all 40 changed/new PHP files, including both COR views and the browser state helper. Browser journey JavaScript syntax passed. |

Browser failures were investigated separately from the original 96 outcomes. The hold script first waited for navigation after native required-subject validation correctly prevented submission; it now asserts the invalid field and absence of an enrollment. Its next failure expected a standalone section to release a Regular enrollment. The current complete-published-block rule correctly rejects that choice. The script retains both full-section and standalone-section rejection, adds a valid published-block fixture only after those checks, and then verifies assignment without payment, approval or profile creation. This fixture setup does not certify the timetable publishing UI. Earlier role runs exceeded the harness deadline during wall-clock interruptions; they remain failed runs in `stabilization-browser.txt/.xml` and `stabilization-browser-recheck.txt/.xml`.

Browser evidence comes from real authenticated HTTP pages on the guarded local test server with production-like CSRF/session middleware and disposable records. Screenshot inspection includes the full-subject COR and payment hold, mobile payment-disabled/enabled screens, dark mobile Admin settings and Student profile. Final hold screenshots are in `storage/framework/testing/browser-flow-04be7581998d`; role results/screenshots are in `browser-flow-383c023fa0d4` under that same directory. Role coverage checks desktop light (1366x900) and mobile dark (390x844); it does not establish the full tablet/theme/keyboard/manual-UAT matrix. Mail uses the test array transport and no external refund is issued.

## Enrollment opening/closing boundary

| Operation | Verified implementation boundary / expected behavior |
| --- | --- |
| New applicant or continuing-student enrollment | `create/store` uses server opening state. Direct POST and secondary staff role cannot create while closed. Current term is resolved under the shared setting lock. Existing application/program/profile/load gates remain. |
| Duplicate submission | Existing user lock and term-scoped lookup remain; a retry does not create another active enrollment. |
| Unpaid held-load revision | Existing owned `saveUnpaidSubjects` path retains its enrollment's own term and assignment checks. No new blanket close restriction was introduced without institutional policy. |
| Rejected unpaid submission | A genuinely new enrollment must pass the new-create gate. |
| Rejected paid recovery | The existing recovery/subject-selection path retains the original verified payment; closed intake does not create a new collection or erase that obligation. |
| Existing payment/GCash and Cashier verification | Existing owned enrollment/payment rules continue; no automatic invalidation on closing. A new focused case verifies old-term GCash verification remains possible. |
| Registrar section assignment/final approval | Uses the enrollment's stored scope, verified payment and existing complete-load/assignment checks; no automatic term rewrite. |
| Paid replacement and refunds | Existing explicit consent, reconciliation and exact-full-refund rules remain; no automatic refund or second collection. |
| Historical receipt/COR/profile access | Continues under existing ownership and stored academic/financial state; no closure-based revocation. |

`semester_starts_on/semester_ends_on` are academic dates. No approved mapping from these dates to admission opening/closing time was supplied, and no automatic December 7 switch was found. The explicit `enrollment_open` setting is the enforced intake control. Registrar must approve the opening instant and any separate rules for closing existing revisions/payment obligations.

**Policy dependency:** the documented Irregular path permits payment/final approval before all sections are assigned, with TBA on the COR. Regular enrollment requires the full prescribed load and complete assigned sections before collection. Changing the Irregular rule requires institutional approval; a question was sent, and no new restriction is inferred. Therefore this report cannot certify that every Irregular load has available offerings before payment. No rule is relaxed by these changes.

## Academic term transition assessment

New enrollment snapshots the configured academic year/semester at creation. The submitted semester is rechecked after waiting on settings locks. Required curriculum is selected for program/year/current semester; no semester change increments year level or changes the student's official program. Existing enrollments, payments and revisions continue using their own stored scope. Manual offerings and timetable bulk apply now share the same coherent setting transaction boundary.

The focused transition test creates semester-two curriculum and verifies full-load selection, a missing-offering hold, term-scoped duplicates and exact old-enrollment/payment attributes. Additional cases cover closed intake, paid resumption, first-semester COR HTML/PDF and unchanged profile/year. Existing `AcademicIdentityTest`, `PortalCorEnrollmentSelectionTest`, `CashierPaymentFiltersTest`, Regular/Irregular, cohort, replacement and enrollment transition tests remain required in the full run. Registrar/Cashier filters use explicit stored enrollment scope; null legacy years must not be silently backfilled.

No representative production-data upgrade, deployment-engine comparison or restore rehearsal was performed. There is no new schema migration in this patch. Fresh-schema tests do not substitute for those operational acceptance gates.

## Read-only second-semester inventory

Snapshot: 2026-12-05T09:31:48+08:00. Settings were AY `2026-2027`, semester `1st`, enrollment open `1`; academic dates July 29 to December 3. These settings were not changed.

| Finding | Actual local inventory | Required owner/action |
| --- | --- | --- |
| Programs | BSIS, BSCRIM, BSTM, BTVTEd-FSM | Registrar/program heads confirm active intake; Program schema has no active flag, so existence is not proof of authorization. |
| Semester-two curriculum | 79 subjects across catalog program/year combinations | Confirm approved catalog, applicability, prerequisites and load rules; do not infer policy from names/units. |
| Published groups / active offerings | 0 term-two groups and 0 offerings | Authorized timetable staff publish complete approved blocks and offerings. |
| Capacity/instructors/rooms | No term-two assignments; 16 instructor and 18 room resource records exist | Assign real capacity, active resources and availability. Resource existence alone is not schedule readiness. |
| Conflicts | Not assessable without term-two schedules | Validate room/instructor/student-load conflicts before publishing; absence of rows is not conflict-free acceptance. |
| Profiles | 16 total: 15 active, 1 alumni; 13 lack year level | Registrar verifies placement from academic evidence; do not auto-promote or infer year. |
| Cohort identity | All 31 local enrollments lack original_cohort_id, including 13 approved first-semester AY 2026-2027 records | Registrar reconciles original cohorts from evidence before relying on continuity; no automatic backfill. |
| Historical scope | 11 enrollments have null academic year | Registrar reconciles ambiguous legacy records using evidence; no blanket backfill or exemption. |
| Current first-semester obligations | 2 pending, 13 approved, 5 rejected in AY 2026-2027; 4 of those rejected are paid | Cashier/Registrar retain original scope and reconcile paid obligations explicitly. |

[The subject-level inventory](second-semester-offerings-2026-12-05.csv) identifies all 79 missing subject offerings, program/year, units, exact subject ID/code, action and responsible roles. `Eligible offerings = 0` is conclusive here because no term-two offerings exist; the inventory query is not a replacement for full runtime offering eligibility checks when rows are later added.

Active profile IDs 10 (BSTM year 3) and 13 (BSTM year 4) have recorded year placement but no term-two offerings. Active profiles 1-8, 11-12 and 14-16 lack year placement, so their exact required load cannot yet be assigned; their programs likewise have no term-two offerings. Profile 9 is alumni and is not treated as an incoming continuing student. These IDs are local reconciliation references; no names/emails are included. All affected entrants require timetable readiness, with Registrar evidence before selecting a year-level load.

## Registrar cutover and manual UAT checklist

All rows below are **pending manual acceptance**, with tester and evidence unassigned. Automated fixtures do not sign these off.

| ID | Owner | Action / acceptance evidence |
| --- | --- | --- |
| S01 | Registrar + program heads | Approve exact AY/semester, opening instant, active programs, curricula, student year placement, and Irregular/closure continuation rules. |
| S02 | Timetable staff | Complete all inventory rows; publish non-demo blocks with capacities, instructor/room availability and conflict-free schedules. Confirm full Regular coverage and cohort continuity. |
| S03 | Registrar + Cashier | Reconcile null-year records, paid rejected applications, pending payments/refunds and legacy cohort identity without rewriting verified collections. |
| S04 | IT/DBA | Identify target commit/runtime/DB engine; run representative upgrade, backup+private-file restore and compatible rollback rehearsal on an approved disposable host. |
| S05 | Registrar + student | In staging, close intake; test form and direct POST; retain authorized existing revision/payment/history paths. Verify secondary roles do not bypass ownership. |
| S06 | Registrar + IT | In an approved cutover window, save coherent AY/semester/open settings; verify stale semester forms fail and new forms resolve second-semester curriculum. Do not assume a timer. |
| S07 | Registrar + continuing student | Check account/profile/year/program unchanged; prior COR/receipt retained; new Regular block, cohort and full load correct; duplicate submission creates one enrollment. |
| S08 | Registrar + Irregular student | Exercise approved load/section policy, unavailable offerings, crafted POST, equivalencies and TBA limitations. Record explicit policy acceptance. |
| S09 | Cashier + Registrar | Verify cash/GCash once, receipt/history totals, final approval/profile linking, paid replacement and full-refund reconciliation without changing original collection. |
| S10 | Applicant/alumni + IT | Verify admission/activation recovery and document submission/payment/walk-in handover, legacy URLs and real notification delivery. |
| S11 | IT/security + stakeholders | Review authorization, logs, concurrent last-seat results and production performance; execute mobile/tablet/desktop, both themes and accessibility checks on actual role journeys. |
| S12 | Release authority | Review fresh regression, policy, timetable, security/UAT and recovery evidence; explicitly approve deployment and opening. Maintain NO-GO until complete. |

## Security, deployment and remaining limits

Backend role/ownership, CSRF and original state/payment validation remain. Opening state is never read from the applicant payload. Missing opening state fails closed for new intake. Secret-bearing production authentication, actual SMTP and restored backups have not been exercised here. All schema resets belong to guarded disposable tests; no foreign-key disabling was added to conceal failures. Existing Laravel fresh-migration behavior was not rewritten.

No migration, seeder, asset build, dependency installation or operational command is required by this patch. Deployment and academic cutover remain separate authorized operations. Before deployment, retain compatible application artifacts and verified backups; after writers resume, do not restore an old database over intervening collections. Reverting the new guards would reintroduce the reproduced closed-intake defect.

**NO-GO for December 7 opening:** term-two offerings are absent, local settings still identify the first semester, student/legacy placement requires reconciliation, Irregular and closing-continuation policy acceptance is outstanding, and staging/recovery/manual sign-off is incomplete. Passing local tests alone cannot resolve these blockers. Entrance-examination implementation remains deferred.

## Changed-file inventory

Application files:

- `app/Models/Setting.php`: coherent academic snapshot and optional shared lock.
- `app/Http/Controllers/Admin/SettingsController.php`: atomic settings/audit update.
- `app/Http/Controllers/Student/EnrollmentController.php`: new-intake gate and locked current term.
- `app/Services/TimetableService.php`: academic lock inside existing scheduling transaction.
- `app/Http/Controllers/Admin/TimetableController.php`: coherent create/preview/apply scope.
- `app/Http/Controllers/Admin/ProgramController.php`: coherent manual-offering scope.
- `resources/views/student/cor/show.blade.php` and `pdf.blade.php`: truthful missing-year display without changing stored history.

Test/fixture files changed or added (including earlier phase-one repairs retained in this working tree):

- `tests/CreatesApplication.php`
- `tests/Feature/AppointmentEditingSafetyTest.php`
- `tests/Feature/AppointmentFlowTest.php`
- `tests/Feature/AppointmentFreeSubmissionTest.php`
- `tests/Feature/AppointmentLifecycleIntegrityTest.php`
- `tests/Feature/AppointmentSchedulingTest.php`
- `tests/Feature/AppointmentServiceWorkflowTest.php`
- `tests/Feature/ClaimingAppointmentTest.php`
- `tests/Feature/ClaimingReleaseTest.php`
- `tests/Feature/ConsultationIntegrityTest.php`
- `tests/Feature/DocumentAssessmentTest.php`
- `tests/Feature/DocumentIntegrityTest.php`
- `tests/Feature/DocumentRequestPaymentTrackingTest.php`
- `tests/Feature/DocumentRequestRemediationTest.php`
- `tests/Feature/DocumentRequestUiTest.php`
- `tests/Feature/EnrollmentApprovalLoadTest.php`
- `tests/Feature/EnrollmentAutomaticSectionsTest.php`
- `tests/Feature/EnrollmentAvailabilityTest.php`
- `tests/Feature/EnrollmentNotificationRoutingTest.php`
- `tests/Feature/EnrollmentSubjectReplacementWorkflowTest.php`
- `tests/Feature/EnrollmentTransitionConcurrencyTest.php`
- `tests/Feature/PdfDownloadsTest.php`
- `tests/Feature/PortalCorEnrollmentSelectionTest.php`
- `tests/Feature/PrecommitFlowRegressionTest.php`
- `tests/Feature/SidebarNavigationTest.php`
- `tests/Feature/SubmissionAppointmentTest.php`
- `tests/Feature/TestDatabaseGuardTest.php`
- `tests/Feature/TimetableDraftTest.php`
- `tests/Feature/UpcomingAppointmentDashboardTest.php`
- `tests/Feature/WalkInDocumentReleaseTest.php`
- `tests/Support/enrollment-transition-worker.php`
- `tests/Support/browser-testing-state.php`: guarded disposable fixture adds a complete published block after the hold and standalone-section rejection have been verified; this does not certify timetable publication through the UI.
- `tests/browser/enrollment-journeys.cjs`: assert native required-subject validation and no enrollment creation before continuing the hold journey.
- `tests/js/regular-enrollment-auto-selection.test.cjs`
- `tests/js/timetable-review.test.cjs`

New deliverables: this report, `regression-root-causes-2026-12-05.csv`, and `second-semester-offerings-2026-12-05.csv`. Earlier audit/phase-one documents remain historical checkpoints. `docs/design-system.md` is unrelated user work and is excluded from remediation.
