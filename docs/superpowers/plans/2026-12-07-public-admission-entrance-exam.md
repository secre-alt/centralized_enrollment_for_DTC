# Public admission and entrance examination implementation plan

> **For execution:** Use `superpowers:executing-plans` task by task in the existing repository. Work directly without sub-agents, as required by repository guidance. Do not stage, commit, push or deploy without explicit authorization. Checkboxes below describe future work; none is marked implemented by this plan.

**Goal:** Let a confirmed applicant book and attend a physical entrance examination without a portal account, then receive account activation only after a passing result is verified and officially released.

**Architecture:** Extend the existing public application and status pages. Use dedicated exam sessions and applicant-owned bookings, with one capacity ledger per exam session, as selected in the phase-one architecture assessment. Reuse existing authentication, password broker, mail infrastructure, closure rules, audit patterns and DTC components through focused integration points.

**Tech stack:** Installed Laravel 13 / PHP 8.4 application, MariaDB/MySQL, Blade/AdminLTE, Spatie permissions, directly served public assets and existing PHPUnit/Playwright tools. Inspect installed versions at execution; do not downgrade to stale Laravel 9 guidance or add dependencies for this feature.

**Spec and precedence:** [Initial workflow proposal](../../admission-entrance-examination-audit-2026-12-05.md), [phase-one architecture decision and user-supplied responsibilities](../../admission-phase1-execution-2026-12-05.md), [later stabilization evidence](../../regression-stabilization-2026-12-05.md). The phase-one **Option B** decision supersedes the initial proposal to add applicant owners to ordinary appointments. The later stabilization report supersedes earlier regression failures, but does not establish examination readiness.

**Status, December 7, 2026:** Planning only. The current source has public applications and authenticated consultations, but no examination implementation. This plan adds no application code, migrations, permissions or operational settings. Production opening and feature activation remain separate decisions.

## Constraints

- Preserve the existing working tree, especially `docs/design-system.md` and stabilization changes.
- Use additive migrations; preserve ordinary `appointments.user_id`, consultation capacity and historical records.
- Exam intake starts disabled. A persisted examination requirement continues to apply when intake is disabled or policy configuration changes.
- Snapshot the case's approved academic year, semester, program, verified classification and policy version. Do not select a case from an unrelated term/program or automatically advance year level.
- No user, student number or StudentProfile is created by submission, confirmation, booking or attendance.
- A released verified pass may create one **pending** `new_applicant` account; eligible password setup activates it. Student promotion and official profile creation remain at existing enrollment completion.
- Do not merge identities by email. Existing-account conflicts require audited reconciliation.
- Keep financial arithmetic, original collections, refunds, receipts, curriculum identity and historical COR access intact.
- Physical examination only. No question bank, online test, automatic grading, new examination fee, guessed passing score, default retake entitlement or speculative legacy backfill.
- Run destructive fixtures only after verifying actual connection identity is `dtc_testing`. Database suites run sequentially.

## Applicant and staff journeys

1. Applicant submits through `/apply` and receives the existing reference/status instructions.
2. Registrar reviews documents and verifies the applicable classification, program and admission term.
3. Registrar confirms the admission case. The application remains under review until qualification; confirmation sends a secure exam-access email and creates no portal account.
4. Applicant follows the email link, establishes limited applicant access, and books an available exam session from the public status flow.
5. Public confirmation shows reference, date/time, venue, instructions and booking status. Permitted cancellation/rescheduling remains in this public flow.
6. Staff record attendance. Examination staff record the externally determined result. Attendance/completion alone never means passed.
7. Registrar verifies and releases the result. Applicants see only released outcomes; draft scores, staff notes and other candidates stay private.
8. A released verified pass triggers durable account provisioning and activation delivery. Failed/pending/unreleased results keep activation and new enrollment blocked.
9. After eligible activation, the applicant enters the existing limited portal enrollment and payment workflow. Student access follows existing final approval rules.

The exam-access link and the portal-activation link have different purposes. Neither should require signing out an unrelated staff account, and that existing staff session must never determine which applicant owns a public action.

### Screens and routes

Extend `resources/views/public/application/status.blade.php` with exam progress and a secure entry action. Add one public exam view under `resources/views/public/application/examination.blade.php`, using `layouts.public`; it can render available sessions, the owned booking and released outcome in place. Add one staff exam workspace with session, roster and result sections under `resources/views/registrar/entrance-examinations/`. These additions are justified by applicant access and distinct result permissions.

Proposed routes, names finalized consistently at implementation:

| Route | Purpose and authorization |
| --- | --- |
| `GET /apply/examination/access/{token}` | Validate an expiring grant and show a Continue form; GET does not consume it or book anything. |
| `POST /apply/examination/access` | CSRF-protected, throttled exchange into a scoped applicant session; consume the grant atomically. |
| `POST /apply/examination/access/request` | Generic-response recovery sent to the stored verified contact; never accept an arbitrary delivery address. |
| `GET /apply/examination` | Scoped public page with available sessions, owned booking and released result. |
| `POST /apply/examination/bookings` | Book for the server-resolved case; submitted owner IDs have no authority. |
| `POST /apply/examination/bookings/{booking}/cancel` | Owned, versioned cancellation when permitted. |
| `POST /apply/examination/bookings/{booking}/reschedule` | Owned, versioned atomic seat transfer when permitted. |
| `POST /registrar/applications/{application}/confirm-admission` | Confirm the case with `admissions.confirm`. Existing scoped Approve action delegates to this transition and cannot provision. |
| `/staff/entrance-examinations/...` | Authenticated session/attendance/result commands with individual permissions; not enclosed in the existing Registrar-only route group. |

Session management, result recording, verification, release and revocation use separate POST/PATCH actions. Never bind authority to a posted status or role. Slot/session APIs return only bookable public fields; staff roster identity is permission-protected. Plain reference/email lookup remains a tracking path and never grants exam mutations or reveals private exam results.

Reuse shared headers, badges, spacing, theme tokens and `<x-dtc.confirm-modal />`. Destructive/qualification actions identify the affected applicant and consequence. Public pages distinguish application reference, booking reference and account activation. Validate full shells at mobile/tablet/desktop, both themes, keyboard/focus, overflow and footer clearance; no new navigation redesign is included.

## Responsibilities and unresolved decisions

| Actor | Established responsibility | Planned permission |
| --- | --- | --- |
| Registrar admission reviewer | Confirm reviewed admission | `admissions.confirm` (assignment requires approval) |
| Examination staff | Record exam results | `entrance-exams.record-results` |
| Registrar | Verify and officially release results | `entrance-exams.verify-results`, `entrance-exams.release-results` |
| Authorized Registrar/Admin | Revoke with a valid reason | `entrance-exams.revoke-results` on specifically authorized accounts |
| System | Deliver activation after verified, released pass | Internal service/job, no human release bypass |
| Cashier | No result management | No exam result write permissions |
| Assigned schedule/attendance operators | Not yet assigned | `entrance-exams.manage-schedules`, `entrance-exams.record-attendance` |

Use individual permissions at service and route boundaries. Do not grant result release automatically to Admin or every staff account. A dedicated exam staff role needs compatible login landing, account creation, navigation and session handling; existing role-only routes do not provide that access automatically. Prefer direct permissions on approved existing staff accounts where that meets the institution's staffing requirements. Decide the account arrangement before Task 2; do not assign a Registrar role merely to let examination staff log in.

The following are required decisions, not defaults supplied by this plan:

| Decision | Needed before | Owner |
| --- | --- | --- |
| Exact intake AY/semester/programs/classifications, cutoff and already-submitted cases | Enabling intake or backfilling a case | Registrar |
| Evidence for continuing/prior qualification, returning/transferee/shifter/cross-enrollee cases, validity across terms/programs | Eligibility configuration | Registrar |
| Documentary confirmation checklist and authorized reversal | Confirmation enabled | Registrar |
| Named staff accounts, account arrangement, separation between recorder/verifier and verifier/releaser | Staff execution enabled | Institution/IT |
| Session venue/capacity, booking approval mode, attendance timing, cancellation/reschedule rules, closure disposition | Booking enabled | Exam authority/Registrar |
| Whether exam and consultation sessions share any physical capacity pool | Session implementation acceptance | Exam authority; Option B assumes independent pools |
| Failure, retakes, correction authority, optional score retention/display | Result workflow enabled | Exam authority/Registrar |
| Revocation consequences before/after activation, payment and final approval | Revocation enabled | Registrar and authorized academic/financial authority |
| Applicant-link/session lifetimes, renewal and delivery operators | Public capability enabled | IT/Registrar |

Empty policy must produce “configuration/review required,” not an exemption. Foundation work can use explicit test-only policies while operational intake stays disabled. Do not interpret the December 7 date as authority to enable the feature. Continuing students and legacy accounts need the approved compatibility policy; no bulk account revocation is planned.

## Data and invariants

Proposed additive migration: `database/migrations/2026_12_07_000001_create_admission_examination_workflow.php` (choose the next unused timestamp at execution). The minimum records are:

| Record | Important fields and database guarantees |
| --- | --- |
| `admission_cases` / `AdmissionCase` | Unique application FK; immutable term/program and policy snapshot; verified classification/evidence; confirmation actor/time; qualification/reconciliation state; version; current access hash/expiry/generation. No speculative legacy rows. |
| `entrance_examination_sessions` / `EntranceExaminationSession` | Date/start/end, venue, instructions, capacity, admission scope, draft/published/closed state and version. Capacity is positive; reduce only when committed occupancy fits. Referenced sessions are retained. |
| `entrance_examination_bookings` / `EntranceExaminationBooking` | Case/session FKs, unique reference, pending/confirmed/checked_in/completed/cancelled/no_show status, version and actor/timing history. Generated nullable active-case key has a unique index for pending/confirmed/checked_in bookings. Prove generated-key support on the deployment engine; do not substitute an application-only check. |
| `entrance_examination_attempts` / `EntranceExaminationAttempt` | Unique booking FK and unique case/attempt number; outcome pending/passed/failed; separate recorder, verifier, releaser, revocation fields and timestamps; version. No derived passing score. |
| `entrance_examination_events` / `EntranceExaminationEvent` | Append-only command/result history, unique operation UUID, action, canonical payload fingerprint, previous/new versions, reason, staff-user or applicant-case actor (exactly one), case/booking/attempt references. No raw tokens or secret-bearing URLs. |
| `admission_deliveries` / `AdmissionDelivery` | Unique case/event/channel intent, recipient generation, message kind, pending/sending/sent/failed status, lease, attempts and sanitized failure metadata. Queue payload contains the delivery ID, never a raw access/setup token. |
| `entrance_examination_locks` | One migration-created row used as the schedule/closure read-write guard; reuse the existing timetable mutex pattern without coupling exam operations to timetable capacity. |

Pending, confirmed, checked-in and completed bookings consume their session seat. The unique *active* booking constraint has a different purpose: completed attempts remain history, and another booking still requires an explicitly permitted attempt. Cancellation/no-show does not automatically grant a retake. History records and referenced sessions/cases are not hard-deleted through normal actions.

Check-in creates the attempt record once under the case/booking locks; rescheduling before attendance retains the reservation history and does not fabricate an attempt. The first attempt and any later attempt must satisfy the approved eligibility policy. Result recording requires the approved attendance evidence, and release rechecks that evidence. A cancelled booking without attendance has no examination result.

Scope, FK, unique, actor and status constraints must be verified against the actual MariaDB/MySQL engine. Upgrade tests preserve existing rows and financial hashes. Migration rollback must refuse to drop populated exam/history tables; application rollback retains compatible case guards.

### Locking and delivery contracts

Booking/changes acquire the exam schedule guard in shared mode, then application, case, linked user if needed, session IDs in ascending order, booking/attempt rows, and event/delivery rows. Resolve candidate IDs before the transaction and recheck identity/version after locks. Take the existing academic-setting lock first when a transition also resolves the current academic term. Preserve existing user-before-enrollment/payment and offering lock orders after the admission check; no call may acquire a case lock after holding its user lock.

Session creation/publication/date/capacity edits and office closure changes take the schedule guard exclusively before any legacy slot or exam locks. This also serializes creation of an overlapping session while a closure is being confirmed. Closure preview includes exam booking identities/versions; confirmation rereads current impact, rejects stale previews and retains existing bookings/history. An affected booking cannot proceed as though its session remains available. The approved closure disposition controls rescheduling/cancellation; delivery intents are durable after commit. Closure deactivation does not silently rebook or reopen anything.

Document each modified caller's lock order before coding, especially imported-profile provisioning, which currently locks profile before user. For known exam cases, acquire application/case before entering profile/user work and recheck linkage under locks. Do not retrofit a guard inside a transaction after it already acquired locks in reverse order. Use bounded transaction retries and put transport outside retried transactions.

Count occupancy using current locking reads after acquiring the session lock. Two concurrent requests for different sessions must also serialize on the same case. Identical command retries return the recorded result; reused keys with another actor/action/input fail. Use explicit allowlisted command data for fingerprints: the existing `WorkflowCommandFingerprint` reads request input and is not safe to reuse unchanged for secret-bearing applicant requests.

The delivery worker claims an intent with a bounded lease, rechecks current eligibility/contact generation, mints the existing broker token or applicant grant in memory, stores only its hash and sends mail outside the transaction. Commit-before-dispatch crashes are recovered by a scheduler polling pending/expired leases. Retry may replace an earlier token; duplicate transport delivery is possible, duplicate accounts or released qualification effects are not. Mail failure must never undo a valid released result.

## Review focus

- An email scanner visits the access URL: no booking, token consumption or account activation on GET. Covered by Task 3.
- A staff browser opens someone else's applicant link: the applicant principal controls ownership; staff login grants no additional public authority. Covered by Task 3.
- One case books different sessions concurrently or a closure races session creation: database constraints and shared lock protocol prevent duplicate bookings/missed impact. Covered by Tasks 4 and 8.
- An approved case changes email, is cancelled or loses released clearance while a link/session/job is live: versions/generations and current eligibility invalidate the affected action. Covered by Tasks 3, 5 and 6.
- A scoped applicant acquires another role/profile or uses forgot-password/Admin activation: role changes do not bypass known case requirements, and legitimate historical access survives. Covered by Tasks 6 and 7.

## Implementation tasks

Each task follows a focused failing-test, implementation and passing-test cycle. Test names and assertions below are acceptance specifications, not claims of current coverage. Finish the task's checks and review its diff before proceeding. Existing workflow documents listed in AGENTS.md remain required context for any changed payment/enrollment boundary.

### Task 1: Scope, additive records and persistent eligibility

**Create:** migration above; models listed in the data table; `config/admission.php`; `app/Services/AdmissionEligibilityService.php`; `tests/Feature/AdmissionCaseTest.php`; `tests/Feature/EntranceExaminationMigrationTest.php`.

**Modify:** `app/Models/Application.php`, `app/Models/User.php` for relationships only at this stage.

**Interfaces:** `AdmissionEligibilityService::assertCaseOperation(AdmissionCase $case, string $operation): void`; `assertUserOperation(User $user, string $operation, string $schoolYear, int $semester, int $programId): void`. Denials use actionable validation errors; authorization failures use the existing authorization mechanism. Both recheck persisted scope and approved evidence rather than trusting roles. Critical callers invoke them after the prescribed locks.

- [ ] Write `test_disabling_intake_does_not_clear_existing_requirement`: a confirmed required case without a released pass remains blocked after flag/config changes.
- [ ] Write scope tests: unrelated term/program pass is rejected; missing policy does not mean exempt; known case is enforced for a user with a secondary role; verified legacy compatibility uses explicit evidence.
- [ ] Run `php vendor/phpunit/phpunit/phpunit --filter='AdmissionCaseTest|EntranceExaminationMigrationTest' --no-coverage`; expect missing feature failures before implementation.
- [ ] Add default-off policy resolution, additive schema/constraints and immutable case scope. Establish the lock-order contract and reject missing mutex rows safely.
- [ ] Rerun the same tests; require passing fresh and existing-data migration fixtures, foreign-key/unique checks, unchanged ordinary appointment ownership and rollback refusal with populated history.

### Task 2: Admission confirmation and staff permission boundary

**Create:** `app/Services/AdmissionConfirmationService.php`, `database/seeders/EntranceExaminationPermissionSeeder.php`, `tests/Feature/AdmissionConfirmationTest.php`.

**Modify:** `app/Http/Controllers/Registrar/ApplicationController.php`, `app/Http/Controllers/Public/ApplicationController.php`, `app/Services/ApplicationCancellationService.php`, `app/Models/Application.php`, `routes/web.php`, Registrar application views. If approved staffing requires a new role, also modify `AuthController.php`, `Admin/UserController.php`, `config/adminlte.php` and existing role/navigation setup after tracing their role checks.

**Interface:** `AdmissionConfirmationService::confirm(Application $application, User $actor, array $verifiedScope, string $operationKey): AdmissionCase`. Scope is validated against approved policy, not accepted merely because it was posted. Creates the access-delivery intent, not a user.

- [ ] Write `test_confirming_required_case_creates_no_user_or_profile_or_password_token`; assert audited confirmation and one access-delivery intent.
- [ ] Add tests for pending cancellation, duplicate/conflicting confirmation, forged classification and unauthorized/secondary-role staff actions.
- [ ] Run `php vendor/phpunit/phpunit/phpunit --filter=AdmissionConfirmationTest --no-coverage`; confirm failures.
- [ ] Snapshot approved scope on new scoped intake; implement confirmation and guarded reverse transitions. Route scoped ordinary approval to confirmation so it cannot provision early. Do not silently convert legacy approved applications.
- [ ] Seed permission definitions idempotently without demo users or automatic broad grants; test the approved staff account arrangement and service-level permission checks.
- [ ] Rerun confirmation tests; require truthful status timeline and case-aware rejection/revision/cancellation. Keep verification and official result release distinct from admission confirmation.

### Task 3: Applicant access outside the portal

**Create:** `app/Services/ApplicantExaminationAccessService.php`, `app/Http/Middleware/RequireApplicantExaminationAccess.php`, `app/Http/Controllers/Public/EntranceExaminationController.php`, public exam view, `app/Mail/AdmissionExaminationAccess.php`, corresponding mail view, `tests/Feature/ApplicantExaminationAccessTest.php`.

**Modify:** `routes/web.php`, `app/Http/Kernel.php`, existing public status view, approved email-change/cancellation integration points.

**Interfaces:** `exchange(Request $request, string $token): AdmissionCase`; `resolve(Request $request): AdmissionCase`; `revoke(AdmissionCase $case): void`. These methods belong to `ApplicantExaminationAccessService`. The middleware attaches only the server-resolved case to request attributes; it does not replace the authenticated User.

- [ ] Write scanner/CSRF tests: GET leaves grant unused; valid POST exchanges once; expired/replayed grant and missing CSRF fail.
- [ ] Add tests for foreign booking ID, forged case ID, reference/email lookup without a grant, unrelated logged-in staff account, session fixation, expired applicant session and rotation after authorized email correction/cancellation.
- [ ] Run `php vendor/phpunit/phpunit/phpunit --filter=ApplicantExaminationAccessTest --no-coverage`; confirm failures.
- [ ] Reuse the project's cryptographic random-token/hash and session patterns; use policy-configured lifetimes, regenerate session ID on exchange and bind the session to case/contact generation and expiry. Rotate access on recovery; renewal responses remain generic and throttled.
- [ ] Apply private/no-store/no-referrer protections to the public exam/access responses; exclude tokens from logs, audit/fingerprints, queued payloads and cross-origin requests. A forged public session cannot act merely because a staff user is logged in.
- [ ] Rerun the focused suite; require that public outcome/booking data is scoped and staff notes/unreleased results never appear.

### Task 4: Sessions, booking and office closures

**Create:** `app/Services/EntranceExaminationBookingService.php`, `app/Services/EntranceExaminationScheduleService.php`, `app/Http/Controllers/Staff/EntranceExaminationController.php`, staff workspace, `tests/Feature/EntranceExaminationBookingTest.php`, `tests/Feature/EntranceExaminationClosureTest.php`.

**Modify:** public exam controller/view; `app/Http/Controllers/Registrar/AppointmentScheduleController.php` closure preview/store/deactivate, related closure view/JS identified by route tracing, and routes. Ordinary appointment capacities remain separate.

**Interfaces:** Booking service `book(AdmissionCase $case, int $sessionId, string $operationKey): EntranceExaminationBooking`, `cancel(AdmissionCase $case, EntranceExaminationBooking $booking, int $version, string $reason, string $operationKey): EntranceExaminationBooking`, `reschedule(AdmissionCase $case, EntranceExaminationBooking $booking, int $sessionId, int $version, string $operationKey): EntranceExaminationBooking`. Schedule service owns session publishing and the shared/exclusive schedule guard; it is the only path for schedule mutations.

- [ ] Write tests for unconfirmed/rejected/cancelled cases; wrong policy scope; past/closed/full/unpublished sessions; duplicate active case; stale version; idempotent replay; wrong actor reuse; unauthorized staff writes.
- [ ] Add closure tests for stale impact preview, applicant notice intent, retained history, blocked affected booking and no automatic reopen on deactivation.
- [ ] Run `php vendor/phpunit/phpunit/phpunit --filter='EntranceExaminationBookingTest|EntranceExaminationClosureTest' --no-coverage`; confirm failures.
- [ ] Implement the dedicated ledger, database active-case uniqueness, locked current occupancy and atomic old/new session transfer. Apply the approved booking/cancellation/attendance timing rules; absent rules do not unlock the action.
- [ ] Extend shared office-closure impact and confirmation using the schedule guard before existing legacy slot locks. Recheck both ledgers, without adding their capacities together or exposing private applicant details to unauthorized roles.
- [ ] Rerun focused suites plus existing appointment/consultation closure regressions; require unchanged ordinary booking behavior and durable exam schedule-change delivery intents.

### Task 5: Attendance, verified results and controlled revocation

**Create:** `app/Services/EntranceExaminationResultService.php`, `tests/Feature/EntranceExaminationResultTest.php`.

**Modify:** staff controller/workspace, public exam/status presentation, routes and relevant case transition guards.

**Interfaces:** `EntranceExaminationBookingService::recordAttendance(EntranceExaminationBooking $booking, User $actor, string $transition, int $version, string $operationKey): EntranceExaminationBooking` checks attendance permission and approved transitions. Result service methods are `record(EntranceExaminationAttempt $attempt, User $actor, string $outcome, int $version, string $operationKey): EntranceExaminationAttempt`, `verify(EntranceExaminationAttempt $attempt, User $actor, int $version, string $operationKey): EntranceExaminationAttempt`, `release(EntranceExaminationAttempt $attempt, User $actor, int $version, string $operationKey): EntranceExaminationAttempt`, and `revoke(EntranceExaminationAttempt $attempt, User $actor, int $version, string $reason, string $operationKey): EntranceExaminationAttempt`.

- [ ] Write tests proving attendance without pass cannot provision; recorded/verified but unreleased pass remains private and blocked; unauthorized recorder/verifier/releaser/revoker and Cashier calls fail.
- [ ] Test correction/version conflicts, approved actor-separation rule, repeated release, and revocation before activation versus after payment/final approval.
- [ ] Run `php vendor/phpunit/phpunit/phpunit --filter=EntranceExaminationResultTest --no-coverage`; confirm failures.
- [ ] Implement separate draft outcome, verification, publication and revocation with append-only events. Only the matching confirmed case's released verified pass clears the obligation. No automatic new attempt or score threshold.
- [ ] Require authorized correction to invalidate prior verification. A released result cannot be overwritten by the recording endpoint; it requires the approved revoke/correct/reverify/release process, retaining all prior values and actors.
- [ ] On release call Task 6 provisioning inside the qualification transaction. Before Task 6 lands, any release path must remain unavailable; do not leave an intermediate release endpoint that clears qualification without its required delivery/account effects.
- [ ] Rerun focused tests; require that revocation invalidates unused grants/setup tokens, records a reason and blocks applicable future operations. Paid/approved records enter the approved reconciliation process with original history retained.

### Task 6: Durable activation and credential-path protection

**Create:** `app/Services/ApplicantAccountProvisioningService.php`, `app/Jobs/SendAdmissionDelivery.php`, `app/Console/Commands/ProcessAdmissionDeliveries.php`, `tests/Feature/ApplicantExaminationActivationTest.php`, `tests/Feature/AdmissionDeliveryTest.php`.

**Modify:** `app/Console/Kernel.php`, `app/Mail/ApplicationApproved.php` and its view, `PasswordSetupController.php`, Auth forgot/reset controllers, `AuthController.php`, `EnforceAccountSession.php`; extract the existing applicant approval provisioning carefully. Use the imported-record service only for its existing eligible profiles.

**Interfaces:** Provisioning service `provisionQualified(AdmissionCase $case): User` runs inside the caller's locked transaction and is idempotent; case/application linkage is authoritative. Delivery job takes `AdmissionDelivery` ID only. Existing controllers use Task 1 eligibility checks before credential/account state changes.

- [ ] Write tests for one pending account/no profile, duplicate release, unique-email conflict requiring reconciliation, transport failure, commit-before-dispatch crash and lease recovery.
- [ ] Add activation tests for expired/reused tokens, two simultaneous setup requests, contact-generation changes, revoked clearance, forgot/reset bypass and legitimate existing-user recovery.
- [ ] Run `php vendor/phpunit/phpunit/phpunit --filter='ApplicantExaminationActivationTest|AdmissionDeliveryTest' --no-coverage`; confirm failures.
- [ ] Reuse the applicant password broker and setup form; create pending `new_applicant` plus durable delivery intent only after qualified release. Password setup atomically rechecks eligibility and consumes the token before activating the linked account.
- [ ] Implement durable delivery/retry for exam access, booking/closure notices, result release and activation. Exclude private staff details; generate secrets only during delivery and sanitize errors.
- [ ] Rerun focused suites and existing password/provisioning regressions. Require that ordinary password reset or an active secondary role cannot unlock a pending/unqualified scoped account.

Tasks 5 and 6 form one end-to-end release milestone; neither is enabled independently.

### Task 7: Enrollment, account-linking and legacy compatibility gates

**Modify:** `app/Http/Controllers/Student/EnrollmentController.php`, `app/Http/Controllers/Registrar/EnrollmentController.php`, `app/Http/Controllers/Cashier/PaymentController.php`, `app/Http/Controllers/Admin/UserController.php`, `app/Http/Controllers/Registrar/AcademicRecordController.php`, `app/Http/Controllers/Registrar/AcademicImportController.php`, `app/Services/AcademicRecordImportService.php`, `app/Services/PortalAccountProvisioningService.php`, and any account-linking caller found during the execution inventory.

**Create:** `tests/Feature/AdmissionEligibilityBoundaryTest.php`.

**Interface:** Use `AdmissionEligibilityService::assertUserOperation` with the enrollment's own stored term/program for existing records and the coherent configured scope for new enrollment. Declare each operation name centrally in the service to avoid divergent string checks.

- [ ] Write a route/service matrix for new enrollment, unpaid edits, paid subject choices/reopen/replacement acceptance, GCash initiation, cash recording/verification, prepayment section assignment and final approval.
- [ ] Add crafted-request tests for each boundary; assert role/profile/import/Admin status/password changes cannot bypass a known unresolved case. Cover approved continuing-student evidence, unactivated legacy approvals and identity conflicts separately.
- [ ] Run `php vendor/phpunit/phpunit/phpunit --filter=AdmissionEligibilityBoundaryTest --no-coverage`; confirm failures.
- [ ] Place scoped eligibility checks inside critical transactions using the documented lock order, before account/enrollment/payment mutations. Preserve existing academic/load/payment checks and the approved paid-case reconciliation policy.
- [ ] Rerun boundary tests plus existing enrollment/payment/replacement/provisioning suites. Require exact original payment attributes, unchanged official program/year, original-term receipts/COR access and no automatic refunds or duplicate student profiles.

### Task 8: Concurrency, browser acceptance and release evidence

**Create:** `tests/Feature/EntranceExaminationConcurrencyTest.php`, `tests/Support/entrance-examination-worker.php`, `tests/Browser/EntranceExaminationBrowserTest.php`, `tests/browser/entrance-examination.cjs`, `docs/entrance-examination-acceptance.md`.

**Modify:** confirmation inventory if new actions are added; workflow/permission documentation and deployment/rollback instructions with actual results.

- [ ] Add independent-worker tests with committed fixtures, start barriers and observed lock waits for last seat, same case/different sessions, reschedule rollback, closure versus booking/session creation, release versus revoke, duplicate provisioning and concurrent token consumption.
- [ ] Run `php vendor/phpunit/phpunit/phpunit --filter=EntranceExaminationConcurrencyTest --no-coverage`; require actual overlapping workers and database wait evidence, not sequential request success.
- [ ] Add browser journeys: accountless confirmed applicant books; a foreign/expired grant fails; staff attendance/result permissions; draft stays hidden; released pass reaches activation; failed result stays blocked; existing student/alumni consultations remain usable.
- [ ] Run `php vendor/phpunit/phpunit/phpunit tests/Browser/EntranceExaminationBrowserTest.php --no-coverage` against guarded test fixtures. Inspect screenshots and full-shell geometry at mobile/tablet/desktop in light/dark, plus shared modal keyboard/focus behavior. Record fixture/local authenticated evidence separately from staging UAT.
- [ ] Run full `php vendor/phpunit/phpunit/phpunit --no-coverage`, `node --test tests/js/*.test.cjs`, relevant confirmation inventory/modal/browser checks, targeted syntax checks and `git diff --check`. Record new baseline failures honestly; do not copy earlier test counts as current results.
- [ ] Rehearse representative schema upgrade, restore and compatible application rollback on an approved disposable staging host. Verify real mail delivery and pending-intent recovery with authorized recipients, named operator accounts and the actual worker/scheduler configuration.
- [ ] Obtain institutional UAT for applicant, exam staff, Registrar, Cashier and existing student/alumni journeys. Every row records tester, actual result, date and evidence; no generated fixture signs off policy or production readiness.

## Delivery milestones and release decision

| Milestone | Reviewable outcome | Dependency |
| --- | --- | --- |
| A | Case scope, confirmation, explicit staff permissions and secure public access | Tasks 1-3; approved scope/access/account decisions |
| B | Complete public exam booking with session capacity, cancellation/reschedule and office closures | Task 4; approved scheduling rules |
| C | Attendance/results, official release, durable activation and complete bypass guards | Tasks 5-7; result/reconciliation policy |
| D | Concurrency/browser/regression, staging upgrade/recovery, mail and institutional acceptance | Task 8; actual target environment and stakeholders |

These are review checkpoints for a disabled feature, not permission to activate a partial workflow. Milestone B alone must not be advertised as implementing examination clearance or safe portal activation.

Enable only the approved intake after all applicable gates pass, with explicit deployment/activation authorization. Existing term settings, published second-semester offerings, year/cohort reconciliation and the outstanding Irregular/closing-continuation decisions remain separate readiness requirements from the stabilization report. Their December 5/6 observations must be rechecked before a release decision.

Rollback stops new intake and affected writes while retaining cases, requirements, bookings, results, deliveries, financial history and compatible eligibility guards. Do not deploy an older ordinary approval path over existing exam cases, drop populated tables, or restore an old database over intervening collections.

**Planning completion check:** the plan maps public identity, confirmation, capacity/closures, result authority, activation/recovery, enrollment/account bypasses, legacy access and release evidence to explicit tasks. Implementation, automated examination tests, live mail, staging and institutional UAT remain unperformed.
