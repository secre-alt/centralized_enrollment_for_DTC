# Admission and physical entrance examination: audit and implementation proposal

Later checkpoint: see the [existing-system stabilization report](regression-stabilization-2026-12-05.md) for subsequent application fixes, fresh verification and second-semester readiness. This document retains its original audit-stage findings.

Audit date: December 5, 2026, Asia/Manila. Requested opening: December 7, 2026, AY 2026–2027, second semester.

Follow-up: the [conditional execution report](admission-phase1-execution-2026-12-05.md) records the later database repair, current regression evidence, semester-readiness findings and revised Option B architecture decision. Findings below describe the initial audit checkpoint; its unresolved database state and Option A proposal are superseded by that report.

Status: **planning only; NO-GO for production rollout of the proposed examination workflow**. No application source, migration, operational data, or settings were changed. This document is a proposal, not implementation or institutional acceptance evidence. The existing local modification to `docs/design-system.md` was preserved.

## 1. Executive summary

The application already provides public admissions, applicant password setup, imported-record invitations, transactional appointment capacity, enrollment assignment, payment verification, final Registrar approval, and COR generation. Extend those paths instead of replacing them.

The examination requirement does not exist in the inspected source. Application approval currently creates an active `new_applicant` account and a password-broker setup token. It does not wait for examination clearance. Existing appointment booking requires an authenticated user; lifecycle replay and audit actors also assume users. A catalog entry alone cannot provide secure pre-account examination booking.

The most urgent verified blockers are:

1. A fresh test schema fails with MariaDB foreign-key errno 150 before workflow assertions. This was reproduced in this audit; historical passing reports cannot establish current regression acceptance.
2. Local academic settings are AY `2026-2027`, semester `1st`, enrollment open. They do not match the requested second semester. No automatic December 7 cutover was established.
3. Admission/exemption rules, result authority, retakes, cancellation/rescheduling rules, legacy reconciliation, and revocation decisions remain unapproved.
4. No staging deployment, representative data upgrade, recovery rehearsal, actual activation delivery, or stakeholder UAT was performed.

Recommendation: repair and establish the existing release baseline first. Implement an inactive, term-scoped extension only after approval of this plan. Do not enable it merely to meet the date. Retaining the existing release is itself conditional on fresh regression and operational acceptance; this audit does not certify it. Any interim manual admission clearance must be approved by the institution, retain examination requirements, record actors/evidence, and avoid silently activating applicants through ordinary approval.

## 2. Verified current system architecture

### Repository and installed runtime

| Item | Observed value |
| --- | --- |
| Branch | `main` |
| Commit | `337ba62adac40cb09dfa55f6f63f6ae6d506669b` |
| Initial working tree | Modified `docs/design-system.md`; no other short-status entries |
| PHP CLI | 8.4.28 |
| Laravel | 13.44.1 |
| Composer requirements | PHP `~8.4.28`, Laravel `^13.0` |
| Installed packages | AdminLTE 3.16.0; Sanctum 4.4.0; Spatie Permission 7.4.2; PHPUnit 12.5.45; Pint 1.32.3 |
| Frontend | Blade, AdminLTE; Node 24.21.0; installed Vite 7.3.8, Playwright 1.65.1, Axios 1.21.1 |
| Assets | `config/adminlte.php:286` disables Laravel asset bundling; existing public CSS/JS are directly served. `vite.config.js` exists but does not establish that a proposed Blade/public-asset change needs rebuilding. |
| Local database server | MariaDB 10.4.32, through the MySQL driver |
| Test isolation | `REPEATABLE-READ`; `phpunit.xml` forces `dtc_testing`, host, port, credentials, empty socket/URL, testing mail/session/queue |

The Laravel 9 / PHP ^8.0.2 statements in repository guidance are stale relative to both `composer.json` and the installed runtime. Do not downgrade dependencies or rewrite bootstrap architecture to match that prose.

The project retains explicit HTTP/console kernels in `bootstrap/app.php`, controllers and services, Eloquent models, role middleware, Blade, and shared DTC components. `app/Http/Kernel.php` registers session enforcement, CSRF, role and permission middleware. `app/Providers/AuthServiceProvider.php:17` has no mapped model policies; current authorization primarily lives in routes/controllers/services. `routes/api.php` exposes an authenticated `/user` route, not an alternative enrollment API.

### Database observations and deployment limits

Read-only checks against the locally configured application connection returned database `dtc_enrollment`, no pending checkout migrations, `current_school_year=2026-2027`, `current_semester=1st`, and `enrollment_open=1`. This is local evidence, not evidence about a remote deployed system. No remote artifact, commit, server version, settings, mail configuration, or production migration state was verified.

Before the guarded test run, `dtc_testing` had 49 tables and four pending migrations:

- `2026_11_28_000001_create_application_email_changes_table`
- `2026_11_28_000001_create_appointment_services_and_consultation_lifecycle`
- `2026_11_28_000002_add_duplicate_review_fields_to_applications`
- `2026_12_04_000001_add_enrollment_cohort_tracking`

Application references, user emails, student numbers/profile user links, invitation profile/user links, appointment references, and lifecycle operation keys already have relevant unique constraints in their migrations. Application status/email, invitation token hash, and lifecycle relationships have indexes. Existing application foreign keys link programs, reviewers and optional users; appointments link mandatory users and slots; imported-record invitations link mandatory academic profiles and users. None of these establishes an examination identity or result model.

The schema observed before testing is not the final test schema: the existing migration test intentionally rebuilds **only the verified disposable `dtc_testing`** and stopped partway through migration. Treat that database as incomplete until repaired and successfully rebuilt. Operational schema/data were not migrated.

## 3. Current application-to-enrollment workflow and file-level evidence

Paths below are relative to the repository root; line numbers refer to the audited checkout. Public and Registrar classes named `ApplicationController` and Student/Registrar classes named `EnrollmentController` are distinguished by namespace/path.

| Step / finding | Class, method, source location | Verified behavior |
| --- | --- | --- |
| Public submission | `Public\ApplicationController::store`, `app/Http/Controllers/Public/ApplicationController.php:118`, creation at `:612` | Session submission token, validated applicant classification/contact/education/documents, transactional application creation; status submitted; hashed confirmation capability with seven-day expiry; no user created here. |
| Input rules | `AdmissionValidation`, `app/Support/AdmissionValidation.php:5` | Field/age/education validation, not a configured admission/examination exemption engine. |
| Public tracking | `Public\ApplicationController::statusFromEmail`, `:831`; `status`, `:979`; `showApplicationStatus`, `:1017` | Signed email-bound status link; manual reference/email lookup. Lookup alone does not establish a reusable authorization context for future mutations. |
| Progress | `Application::getProgressTimeline`, `app/Models/Application.php:272` | Existing submitted/review/corrections/decision/enrollment timeline describes approved applicants as eligible; it has no examination stages. |
| Review | `Registrar\ApplicationController::startReview`, `app/Http/Controllers/Registrar/ApplicationController.php:194` | Locks application; submitted to under_review; pending cancellation blocks review transition. |
| Approval and account creation | Same controller `approve`, `:227`, locked write `:248`, user creation `:261`, token `:279`, mail `:300` | Creates active user with random password and `new_applicant` role; links approved application; creates broker token; sends activation email after transaction. No StudentProfile is created here. |
| Rejection/revision | Same controller `reject`, `:358`; `revision`, `:385`; `transitionApplication`, `:516` | Review transitions and notices exist; review metadata is overwritten on later transitions, so it is not by itself an immutable decision history. |
| Cancellation | `ApplicationCancellationService::requestUsingConfirmationToken`, `app/Services/ApplicationCancellationService.php:17`; `resolve`, `:88` | Locks application; records requests and audit events; only submitted/under_review/revision_required and no linked account. New confirmed/examination states require deliberate compatibility handling. |
| Email correction | `Public\ApplicationController::requestEmailCorrection`, `:842`; `completeEmailCorrection`, `:904` | Signed, token-verified correction on revision-required applications without users; state returns to submitted. Capability invalidation must follow authorized email changes. |
| Applicant activation | `PasswordSetupController::store`, `app/Http/Controllers/PasswordSetupController.php:49`; `attemptResend`, `:128` | Uses password broker, sets password and verification time; resend finds approved linked unactivated application. No examination eligibility check. |
| Password recovery | `Auth\ForgotPasswordController::sendResetLinkEmail`, `app/Http/Controllers/Auth/ForgotPasswordController.php:24`; `ResetPasswordController::reset`, adjacent file `:31` | Same broker is also reachable through ordinary password recovery; reset sets password, not admission clearance. Must be covered by the new eligibility boundary. |
| Existing academic-record invitations | `PortalAccountProvisioningService::provision`, `app/Services/PortalAccountProvisioningService.php:20`; `activate`, `:205` | Requires an existing StudentProfile and student number; creates pending student/alumni user, secure hashed invitation, delivery/failure/revoke/consume states. Rejects email identity conflicts. This cannot be called for a new applicant without prematurely creating an official academic record. |
| Login/session access | `AuthController::login`, `app/Http/Controllers/AuthController.php:25`; `EnforceAccountSession::handle`, `app/Http/Middleware/EnforceAccountSession.php:11` | Pending/locked login rejection; active status/session enforcement, forced password changes, conditional email-verification enforcement. No examination qualification gate. |
| Enrollment entry | `Student\EnrollmentController::create`, `app/Http/Controllers/Student/EnrollmentController.php:31`; `store`, `:144`; term resolver `:358` | New-applicant check is approved application/program; other roles use existing profile/program handling. User lock serializes creation. Current term comes from settings. Full Regular load, assignment/hold and duplicate checks exist. |
| Subject revision | Same controller `saveUnpaidSubjects`, `:395`; `requestRejectedPaidSubjectChoices`, `:504`; `submitReplacement`, `:689`; Registrar `acceptRejectedSubjectChoices`, `:480` | Multiple resubmission paths exist and need the centralized gate; their payment/consent/assignment semantics must be preserved. |
| GCash submission | Student controller `submitGcash`, `:914` | Ownership, transaction, payment/academic-state checks; no examination clearance check. |
| Cashier | `Cashier\PaymentController::store`, `app/Http/Controllers/Cashier/PaymentController.php:154`; `verify`, `:266` | Serializes user/enrollment/payment; verified collection marks paid. Legacy already-approved records may be promoted/profile-created here, but pending enrollments wait for Registrar. |
| Final approval | `Registrar\EnrollmentController::approve`, `app/Http/Controllers/Registrar/EnrollmentController.php:201`, qualification check `:323`, profile creation `:347` | Verified payment and load validation required for final approval; prepayment section recording remains a separate branch. Approved application is checked for new_applicant role only; final approval promotes student and creates missing profile. |
| Academic identity | `StudentProfile::createForEnrollmentIfMissing`, `app/Models/StudentProfile.php:85` | Existing profile retained; missing profile created with official identifier and enrollment program. Unique user/profile and student-number constraints help, but concurrent identifier generation across different users needs regression coverage. |
| COR | `Portal\CorController::resolveActiveEnrollment`, `app/Http/Controllers/Portal/CorController.php:28`; Registrar `showCor`, `:151`, `downloadCor`, `:178` | Owned approved+paid selection in portal; Registrar also requires approved+paid. These readers rely on stored paid state; they do not independently establish a new examination requirement. Preserve historical access. |

## 4. Gap analysis and bypass inventory

| Requirement | Current gap | Proposed handling |
| --- | --- | --- |
| Confirmation separate from qualification | Approval creates account/token immediately | Separate confirmed admission case for scoped applicants; keep legacy statuses meaningful. |
| Term/program/classification policy | Application has classification/program but no admission term/policy snapshot | Persist explicit case scope and approved policy snapshot at entry. Never use self-declared classification as proof of exemption. |
| Public examination booking | Authenticated user and role required | Applicant-bound capability, application ownership and dedicated public endpoints; no temporary Student account. |
| Dedicated exam schedules | Slots have date/time/capacity, no service/venue scope | Add explicit exam service assignment and venue/instructions for designated slots. Existing generic schedules remain unchanged. |
| Attendance/results/release | Consultation attendance only; no examination result model | Separate attempt outcome, verification, publication and revocation. Completion alone never changes qualification. |
| Provisioning/retry | Applicant broker path has no durable delivery status; profile invitations are a different identity path | Extract current applicant provisioning into a service; reuse broker/mail and persist delivery attempt status, idempotency and retry. |
| Eligibility | Checks scattered and often conditional on new_applicant role | One backend eligibility service keyed to verified identity, admission case, term/program and operation. |
| Restrictions before enrollment | new_applicant already has reduced access, but advising is available | Preserve enrollment/account access; resolve whether advising is necessary under approved policy. Do not grant student/document privileges on pass. |
| Explicit result permissions | Existing staff routes mostly broad roles | Add separate record, verify, release, revoke and schedule permissions; no automatic grant to every staff user. |
| Rollout safety | No admission examination feature flag/policy model found | Default-off new intake flag plus persisted case obligations; disable intake without exempting existing cases. |
| Decision history | Reviewer/time/status fields insufficient for repeated corrections | Append audited old/new decision versions, actors/reasons and relevant scope to existing audit infrastructure. |

Every backend surface requiring review: application approve and decision resend; applicant activation show/store/resend; forgot/reset password; login/session access; imported/profile-based provisioning and activation; Registrar record creation/import and account linkage; Admin account status/password reset; enrollment create/store, unpaid edits, paid revisions/reopen acceptance; GCash initiation; Cashier cash recording/verification; Registrar prepayment section assignment and final approval. Exports, receipts, refunds and historical COR reads must retain scoped access and financial history even when new enrollment is blocked.

Only one ordinary `Enrollment::create` call was found in application source, in Student EnrollmentController. No separate staff-assisted enrollment creation endpoint was found. The service boundary must also govern any future staff-assisted entry; do not invent a new workflow page for it. Admin user creation already limits new accounts to staff roles (`Admin\UserController::store`, `app/Http/Controllers/Admin/UserController.php:65`). Updating status/resetting an existing portal password still requires review for scoped pending applicants.

## 5. Existing reusable components and protected scope

- Public form validation, private document handling, tracking links and cancellation/email-change capabilities.
- Password broker configuration (`config/auth.php:90`), applicant setup views, `ApplicationApproved` mail, generic throttled resend response.
- Existing academic-record provisioning: retain its identity-conflict checks and invitation lifecycle; share appropriate primitives without making applicants academic records.
- `AppointmentSlot`, `AppointmentService`, `AppointmentScheduleService` closure logic; `Appointment::CAPACITY_STATUSES` includes pending, confirmed, checked_in and completed (`app/Models/Appointment.php:15`). Completed attendance consumes its seat.
- `AppointmentLifecycle::run` (`app/Services/AppointmentLifecycle.php:38`) locks sorted slots, current occupancy, version and idempotency state with three transaction attempts. It currently assumes `request()->user()` in replay/audit (`:25`, `:126`); extend explicitly, not by fabricating an authenticated user.
- `WorkflowCommandFingerprint` and `AppointmentLifecycleCommand` retain replay protections. Public capabilities/tokens must be excluded from persisted command material and bound to a server-resolved applicant actor.
- `NotificationService::dispatchWorkflowEmail` (`app/Services/NotificationService.php:126`) has after-commit dispatch; existing workflow retry and document-payment outbox supply patterns. User notifications cannot directly notify an applicant with no user; use the existing mail/queue infrastructure with an applicant delivery record.
- DTC public/portal shells, status badges, empty states, page headers, search/filter toolbar, shared confirmation modal and feedback JS. Reuse shared brand tokens, spacing, mobile/tablet/desktop and light/dark checks.

Preserve curriculum identity, Regular/Irregular classification, cohort/section assignment, published schedules, offering locks/capacity, paid replacement/consent, refunds, receipts, GCash evidence, transaction identity and ownership, official identifiers, progression and historical CORs. Do not rewrite the financial services, timetable engine or document workflows to add this feature.

Relevant workflow references read: `docs/paid-enrollment-subject-replacement-plan.md`, `docs/enrollment-workflow-acceptance.md`, `docs/payment-history-enhancements.md`, `docs/payment-reports.md`, `docs/personal-payment-history-exports.md`, `docs/block-section-assignment.md`, `docs/advising-appointments.md`, `docs/appointment-flow-polish-2026-12-04.md`, `docs/design-system.md`, and existing database/deployment audit reports. Their historical results were not counted as current verification.

## 6. Proposed target architecture

All names and schema below are proposals, subject to implementation review and policy approval.

1. `AdmissionEligibilityService`: resolves a verified subject and persisted case for the relevant program/term; returns an actionable decision and checks it inside critical write transactions. It evaluates confirmation, required exam and released verified pass, account status, legacy evidence and operation context. Existing academic/load/payment services remain responsible for their own checks.
2. `AdmissionCase`: one scoped admission obligation per application initially; stores academic term, program, Registrar-verified classification, policy identifier/version and requirement snapshot, confirmation actors/time, reconciliation/revocation state, and activation delivery metadata. It does not create StudentProfile or replace the application.
3. `EntranceExaminationBookingService`: uses shared appointments, slots, closure rules and lifecycle/version machinery with an applicant principal. Public controllers resolve identity from a scoped capability; callers never supply authoritative owner IDs.
4. `EntranceExaminationResultService`: owns attempt recording, verification, release/revoke and optimistic version checks; checks explicit permissions and immutable audit history.
5. `ApplicantAccountProvisioningService`: extracts application account creation from Registrar approval; released verified pass calls it idempotently in the qualification transaction. Reuses the applicant password broker, setup form and mail. Persist a pending delivery record before commit and dispatch afterward; scheduled retry must recover a crash between commit and dispatch.

Use the shared appointment ledger rather than a second capacity ledger. Add an optional `application_id` owner and allow `user_id` to be null only for applicant-owned examination records. Enforce exactly one owner with a database check verified on the target engine plus server validation. Keep historical user-owned appointments unchanged. Applicant-owned rows remain linked to their application after account activation; do not populate both owner fields.

This extension is justified but cross-cutting: every appointment reader, PDF, closure/disruption handler, notification, reporting query, cancellation, staff action and lifecycle snapshot must tolerate or deliberately exclude applicant-owned examination records. Add explicit service/visit-kind scopes so existing consultation/document pages cannot accidentally manage exams. No general polymorphic identity framework is proposed.

## 7. Proposed business state transitions and permissions

Keep existing application review/reject/revision/cancel meanings. A new scoped admission case records confirmation independently; do not relabel legacy approved records as merely confirmed. For an examination-required case, confirmation can coexist with application under_review; existing approval endpoint delegates to confirmation and must not provision. Existing review/reject/cancel/revision routes need a case-aware guard so they cannot contradict a confirmed/qualified case. On qualified release, the application may transition to approved with its linked applicant account, preserving existing approved-application consumers.

| Domain | Allowed proposed transition | Guard/effect |
| --- | --- | --- |
| Admission | awaiting_confirmation → confirmed | Requirements reviewed, scope/classification verified, permission, no pending cancellation. No user/token/profile. |
| Admission | confirmed → review_required / rejected / cancelled | Audited reason and authorized operation; cancel active booking atomically where appropriate; no silent historical erasure. |
| Appointment | none → pending/confirmed | Confirmed case, valid capability, designated service/slot, future/open/not closed, capacity, no duplicate active exam. Exact approval mode follows approved policy. |
| Attendance | confirmed → checked_in → completed; permitted no_show/cancel states | Staff permission and valid timing/state; never writes pass. Reschedule retains lifecycle history and atomically transfers seat. |
| Result | pending → passed/failed draft → verified → released | Authorized record/verify/release actors; attempt ownership and attendance evidence. Whether recorder and verifier must differ requires policy. |
| Qualification | required → cleared | Only released, verified passed result for matching case scope. Failure/pending/unreleased remains blocked. |
| Provisioning | absent → pending applicant account + delivery pending | Same transaction as qualification/provision intent; unique account linkage; no email-only merge. |
| Activation | pending → active | Valid broker token, current eligibility, correct linked account/email, atomic token consumption and role checks. |
| Enrollment | eligible → pending → paid → approved | Existing assignment/load rules; Cashier verification; final Registrar approval; only then create/link official profile and grant student access. |
| Revocation | released clearance → revoked/reconciliation_required | Reason and authority; block unused activation/new enrollment. Existing paid/approved history requires reconciliation; never auto-refund/delete. |

Proposed least-privilege permissions: `admissions.confirm`, `entrance-exams.manage-schedules`, `entrance-exams.record-attendance`, `entrance-exams.record-results`, `entrance-exams.verify-results`, `entrance-exams.release-results`, `entrance-exams.revoke-results`. Exact assignees must be approved. Registrar admission authority does not implicitly confer result-release authority; Cashier receives no result-write permission. Applicants see only their released outcome and booking details, not staff notes, other candidates or unpublished scores. No examination-personnel role currently exists in the inspected role routes; add an approved role only if existing permission assignments cannot serve those staff.

## 8. File-by-file implementation plan

| Files | Action and required reach |
| --- | --- |
| `config/admission.php` (new) | Default-off intake; exact term/program/classification rules only after approval. Empty policy means unresolved, not exempt. |
| New additive migration(s); `app/Models/AdmissionCase.php`, `EntranceExaminationAttempt.php` | Two domain tables and relationships; unique identity/attempt indexes, actor FKs, immutable scope. |
| `app/Models/Application.php`, `User.php` | Case relationships and truthful tracker/next steps. Role does not establish exemption. |
| `app/Services/AdmissionEligibilityService.php` (new) | Shared operation-specific gate; unit/feature tests for scope, legacy and flags. |
| `app/Http/Controllers/Public/ApplicationController.php` | Snapshot approved policy scope on new intake; tracking data and capability exchange/recovery; preserve submission, cancellation and correction behavior. |
| `app/Http/Controllers/Registrar/ApplicationController.php` | Scoped confirmation; extract provisioning; case-aware reject/revision/cancel/resend checks and decision audit. |
| `app/Services/ApplicationCancellationService.php` | Confirmed-case cancellation semantics and booking/result constraints, while preserving existing request history. |
| `app/Services/EntranceExaminationBookingService.php`, `app/Http/Controllers/Public/EntranceExaminationController.php` (new) | Secure available slots, book/cancel/reschedule endpoints; ownership, policy and atomic seat handling. |
| `app/Models/Appointment.php`, `AppointmentSlot.php`, `AppointmentService.php`; additive appointment migration | Applicant ownership, dedicated exam slot metadata, service/kind scopes, database owner constraints and active-booking uniqueness. |
| `app/Services/AppointmentLifecycle.php`, `app/Http/Middleware/AppointmentLifecycleCommand.php`, `app/Support/WorkflowCommandFingerprint.php` | Explicit applicant actor support, no token persistence, replay binding, version and lock order. Preserve all current authenticated behavior. |
| `app/Services/AppointmentScheduleService.php`, Registrar `AppointmentController.php`, `AppointmentScheduleController.php`, `AppointmentServiceController.php` | Dedicated service scheduling/venue; exam closure/disruption handling; existing slot/history protection. |
| Appointment cancellation/release services, appointment PDFs/views, dashboards, reports and notification callers | Audit all user dereferences and service/kind queries. Render applicant identity only with permission; keep exam records out of unrelated document/payment/consultation actions. |
| `app/Services/EntranceExaminationResultService.php`, Registrar `EntranceExaminationController.php` (new) | Record/verify/release/revoke, attempt version, audit; small exam management workspace justified by distinct result permissions. |
| `app/Services/ApplicantAccountProvisioningService.php` (new), `app/Mail/ApplicationApproved.php` and email view | Extract existing broker-based applicant path; qualified wording, idempotent pending account and durable delivery/failure handling. Add a focused queued job/retry command only as needed for durable recovery. |
| `app/Http/Controllers/PasswordSetupController.php`, Auth `ForgotPasswordController.php`, `ResetPasswordController.php`, `AuthController.php`, session middleware | Gate all activation/recovery/login paths for scoped cases; protect password-reset behavior of legitimate existing users; pending-to-active only through eligible setup. |
| `app/Services/PortalAccountProvisioningService.php`, Registrar record/import controllers and `Admin/UserController.php` | Prevent manufactured/imported profile or status/password edits from bypassing a known examination case. Preserve verified continuing/alumni provisioning. |
| Student `EnrollmentController.php` | Gate create/store, unpaid changes, paid resubmissions, replacement submission and relevant payment initiation. Historical/refund reads remain available. |
| Registrar `EnrollmentController.php`, Cashier `PaymentController.php` | Gate staff writes against enrollment's own scope under locks, including reopen, final approval and relevant payment transitions; preserve original collections and legacy paid completion. |
| `routes/web.php`, applicable role/permission setup | Public capability/throttle/CSRF routes and explicit staff permissions. No new enrollment API needed. |
| Public status and Registrar application/appointment Blade views; new compact exam view/JS only where needed | Eight-stage applicant tracker, instructions, released outcome, attendance/result actions and delivery status; shared DTC components. |
| `tests/Feature`, `tests/Unit`, `tests/browser`, existing concurrency harnesses/factories | New workflow/security/concurrency tests plus changed callers/fixtures. No weakened assertions. |
| Workflow specification, state/permission/schema docs, UAT/traceability, testing/security/deployment reports | Distinguish proposed/implemented/tested/accepted on every release gate; update existing inventories if confirmations change. |

Do not edit historical deployed migrations merely to bypass the observed test error. Do not modify protected financial arithmetic, curriculum engines or COR history without a reproduced need. The current task implements none of the rows above.

## 9. Database migration strategy and proposed ERD

Minimum proposed domain additions:

- `admission_cases`: unique `application_id`; term/program and verified classification; policy version/requirement snapshot; confirmation/status/reconciliation metadata; pending activation delivery/version/attempt/failure metadata. Existing cases retain obligations when intake flags change. No speculative legacy backfill.
- `entrance_examination_attempts`: case, unique appointment, attempt number unique within case; pending/passed/failed outcome; recorder/verifier/releaser and timestamps; version, revocation and reason metadata. AuditLog preserves every mutation's old/new values. No passing-score calculation or default retake entitlement.
- `appointments`: nullable application FK and nullable existing user FK, owner/kind check; index applicant/kind/status. Enforce one active examination booking per case using an engine-supported nullable generated unique key or a unique active-appointment pointer on the locked case. Final choice must be proved on MariaDB and deployment DB; application check alone is insufficient.
- `appointment_slots`: optional dedicated service/venue/instructions metadata and relevant service/date/status index. Preserve generic slots and existing capacity semantics. A designated exam slot cannot be selected by consultation booking.
- Lifecycle events: optional applicant actor identity, nullable staff actor only for authenticated applicant-capability actions, enforced actor check, same unique operation key and version history. Keep authenticated user actor semantics unchanged.

```mermaid
erDiagram
    APPLICATIONS ||--o| ADMISSION_CASES : scopes
    ADMISSION_CASES ||--o{ ENTRANCE_EXAMINATION_ATTEMPTS : retains
    APPLICATIONS ||--o{ APPOINTMENTS : applicant_owner
    APPOINTMENT_SLOTS ||--o{ APPOINTMENTS : reserves
    APPOINTMENT_SERVICES ||--o{ APPOINTMENT_SLOTS : optionally_designates
    APPOINTMENTS ||--o| ENTRANCE_EXAMINATION_ATTEMPTS : physical_attempt
    APPOINTMENTS ||--o{ APPOINTMENT_LIFECYCLE_EVENTS : audits
    APPLICATIONS }o--o| USERS : provisions_after_clearance
    USERS ||--o{ ENROLLMENTS : submits
    ENROLLMENTS ||--o{ PAYMENTS : preserves
    USERS ||--o| STUDENT_PROFILES : official_identity
```

This ERD is proposed; it is not the observed current schema. Applicant/user appointment ownership is exclusive, not two simultaneous owners.

First repair test reliability: reproduce minimal parent/child DDL in the guarded disposable environment, capture the immediate InnoDB FK error and SHOW CREATE/INDEX, inspect constraint names/order and engine dictionary consistency, compare fresh-process and existing-connection behavior, then repeat on an approved maintained server matching deployment. During this audit both referenced parent IDs were unsigned BIGINT, both parent tables were InnoDB and had primary ID indexes; default engine was InnoDB and FK checks were enabled. No active test transaction was observed before the run. These facts do not prove dictionary corruption or a framework defect. An absent parent, signedness mismatch or missing primary index was not established as root cause.

Do not disable FKs to obtain green tests, delete server files, restart the shared server, or change operational constraints as an audit shortcut. Any server repair requiring interruption is a separate approved operation. After baseline repair, verify fresh migration and a representative existing-data upgrade, row/financial hashes, indexes/FKs and lock behavior. Rehearse restore on a separate approved disposable host. Rollback must refuse to drop populated examination/history columns/tables; prefer compatible application rollback with new operations suspended and data retained.

## 10. Authentication and activation integration

Reuse the **applicant password-broker path**; the imported-record invitation service requires a StudentProfile and is not the correct entry point for new applicants. Do not introduce another token algorithm or create an academic profile to satisfy that service.

For scoped cases, confirmation creates no user. A transactionally released verified pass locks the case and result, rechecks term/program/confirmation, resolves existing application linkage, checks unique email conflicts and expected role, creates at most one pending `new_applicant` user and a delivery intent. Existing conflicting accounts enter reconciliation; never merge by email. Repeated releases return the recorded outcome; conflicting versions fail.

Mail occurs after commit. Reuse cryptographic broker tokens, hashing, configured expiry and setup views, with durable delivery leases/attempt state and safe retry modeled on existing invitation/outbox code. Do not store plaintext tokens in audit logs or delivery payload snapshots. A retry may mint a replacement token and invalidate the previous one; duplicate transport delivery cannot be universally prevented, but duplicate accounts/qualification side effects must be prevented. Confirm broker consumption is atomic under concurrent setup requests; add locking around scoped setup rather than assuming sequential token deletion proves replay safety.

Activation show/store and all resend/password-recovery paths recheck current case eligibility and account/email linkage. Setup sets active/verified only for a valid eligible applicant. Pending status prevents an ordinary password reset from unlocking admission. Admin password reset or status activation must not override known unresolved qualification. Preserve continuing/alumni credential recovery. A pre-activation revocation invalidates outstanding broker tokens and restricts the pending account. Revocation after activation/payment/approval requires approved reconciliation rules, not global deletion or automatic financial reversal.

Keep generic public resend responses, configured throttles and no-store/no-referrer protection on secret-bearing pages; redact tokens/query strings at application and proxy logging boundaries. Real SMTP and failure/retry behavior remain acceptance requirements.

## 11. Security and concurrency assessment

| Risk | Required control / proof |
| --- | --- |
| Public IDOR or reference/email treated as authentication | Email-bound signed capability exchanged for scoped session/action authorization; opaque capability hash/expiry and recovery; every mutation checks case/booking ownership, CSRF and throttles. No raw application-ID authorization. |
| Forged classification or role bypass | Registrar-verified policy scope and academic evidence; persisted case checked regardless of current role or secondary staff roles. |
| Unpublished result exposure/manipulation | Explicit permissions at service/write boundary; allowlisted validated fields; escaped output; pending/draft excluded from applicant responses; audit versions/reasons. |
| Same applicant books different slots concurrently | Serialize on admission case as well as slot, and database unique active-booking protection. Slot lock alone only serializes the same slot. |
| Last seat / closure / reschedule race | Lock old/new slots in ascending order, then current occupying rows; closure/service checks under established locking protocol; atomic move and rollback. Count current locking reads after waits under REPEATABLE-READ. |
| Cross-workflow deadlocks | Document global order before coding. Existing lifecycle starts with slots; adapt applicant case acquisition consistently before entering lifecycle and ensure closure/staff paths follow compatible order. Result/enrollment/account paths also need one documented subject/case lock order, not ad hoc inversions. Bounded retries and after-commit effects. |
| Duplicate release/account/email | Case and attempt version locks, unique users.email/linkage and delivery event identity; idempotent released result. Real two-process tests for release and activation. |
| Flag disabled or policy edited | Existing persisted requirements survive; stop new intake or suspend operations; never treat disabled feature as cleared. |
| Lost email after successful qualification | Durable committed delivery intent, after-commit dispatch, lease recovery/retry; qualification survives transport failure. |
| Nullable appointment owner regression | Full reader/action inventory, kind scopes, DB checks and cross-role tests, including closures/PDFs/dashboards. |
| Revocation damages finances/history | Suspend only applicable future transitions; retain payments/receipts/COR and require reconciliation for paid or approved cases. |

No online examination, question bank, auto-grading, proctoring, fee, passing score, expiry of reserved academic seats or automatic retake policy is proposed.

## 12. Backward compatibility strategy

Scope new intake to the explicitly approved term/program/classifications and retain immutable case requirements. Do not bulk attach requirements to previously approved applications or invalidate existing accounts/payments/enrollments. Also do not automatically declare every unmatched legacy record exempt: identify ambiguous records, preserve existing legitimate access and history, and require an audited institutional determination before a new scoped enrollment decision.

Continuing status must derive from linked, verified institutional academic records and approved policy, not Student role alone. Imported active profiles currently support account provisioning, but the inspected schema does not itself prove a formal verification/exemption decision for every historical row. Define the evidence and actor needed for those decisions. Returning/transferee/shifter/cross-enrollee and previously qualified applicants need explicit handling. A new case must not be selected from an unrelated historical term/program.

Keep existing student/alumni document access boundaries, account management, historical receipts and CORs. New applicants keep the existing limited role through enrollment/payment. Student promotion/profile creation remains at final completion, including safe legacy approved-then-paid handling in Cashier code.

## 13. Automated and manual testing strategy

### Executed during this audit

| Check | Actual outcome |
| --- | --- |
| Runtime/package/Git inspection | Values above verified; original design-system edit preserved. |
| Database safety | PHPUnit forced configuration read; no cached `bootstrap/cache/config.php`; actual `SELECT DATABASE()` verified `dtc_testing` before database testing. |
| Read-only schema/engine/index/isolation inspection | MariaDB 10.4.32, REPEATABLE-READ; local operational migration status and term settings inspected without writes. |
| `php vendor/phpunit/phpunit/phpunit --filter='AppointmentLifecycleMigrationTest\|PortalAccountProvisioningTest\|SecurityAuditRemediationTest\|EnrollmentCashierFirstFlowTest' --no-coverage --stop-on-error` | **Stopped with 1 test, 1 assertion, 1 error.** `AppointmentLifecycleMigrationTest.php:16` calls its guarded disposable fresh migration; migration `2026_11_28_000001_create_application_email_changes_table.php:11` fails with SQLSTATE HY000/1005, errno 150. Remaining selected classes did not run. |
| Immediate InnoDB diagnostic | Names `application_email_changes_application_id_foreign` referencing `applications.id`; generic index/type/nullability diagnostic. Root cause not proven. |
| `php vendor/phpunit/phpunit/phpunit --testsuite=Unit --no-coverage` | **Passed: 19 tests, 2,832 assertions.** Does not verify new examination workflow or database behavior. |
| `git diff --check` before report | Passed. No application code edits. |

The selected migration test resets disposable test data as part of its existing implementation. No operational destructive command was run. The requested test-database repair is a proposed next implementation/infrastructure task; this planning pass has reproduced and investigated the blocker, not resolved it.

### Required after approval

Run database suites sequentially. First restore reliable migrations, then establish the entire existing suite baseline. Cover: confirmed/unconfirmed/rejected/cancelled booking, capability expiry/replay/email change/foreign ownership, designated versus generic slots, duplicate bookings on same and different slots, expiry/closure/capacity/atomic cancel-reschedule/history, attendance without pass, permission boundaries, pending/failed/unreleased/verified/released results, correction/revoke/version conflicts, idempotent and concurrent release/provisioning, mail failures/commit-dispatch crash/retry, token expiry/reuse/concurrent consumption/revocation, existing-account conflicts and secondary roles.

Exercise activation and forgot/reset/admin/import paths, direct enrollment POSTs and every revision/reopen/payment/final-approval boundary. Preserve verified continuing enrollment, full Regular and Irregular loads, offering/curriculum identity, schedules, last seats, original cohorts, paid replacement, duplicate payment/refund protections, official identifier uniqueness, profile linking and historical CORs. Preserve existing `EnrollmentReplacementConcurrencyTest`, `EnrollmentAutomaticSectionsConcurrencyTest`, `EnrollmentTransitionConcurrencyTest`, appointment/claiming concurrency suites and their actual lock-wait proof. New exam and release tests require independent committed workers, a start barrier and observed lock waits, not sequential requests.

After focused checks, run full PHPUnit, relevant JS tests, confirmation inventory/modal/dialog checks when confirmations change, and authenticated role/browser journeys. New UI checks must use full shells at mobile/tablet/desktop in both themes, inspect screenshots and geometry, opened pickers where used, focus/keyboard/Escape, overflow and footer clearance. A rendered fixture cannot certify live cross-role behavior. Include fresh and upgraded schema, safe flag combinations, performance on representative data, backup restore and compatible rollback rehearsal on the approved target engine.

### Proposed UAT matrix — all unexecuted

Each row requires actual result, pass/fail, evidence path and named responsible tester to be filled during execution. Current actual result is **not executed**, status **pending**, evidence **none**, named tester **unassigned**. Suggested responsible roles below are not sign-off.

| ID / stakeholder | Preconditions | Steps | Expected result | Suggested tester |
| --- | --- | --- | --- | --- |
| U01 New applicant | Scoped unconfirmed application | Open tracking; attempt direct booking | No booking; clear review instructions; no account | Applicant representative |
| U02 New applicant | Confirmed case and open exam slot | Follow email capability; book; refresh/retry | One owned booking/reference, venue/instructions; no account | Applicant + Registrar |
| U03 New applicant | Two applicants, active booking | Attempt other booking ID; cancel/reschedule own | Foreign access blocked; approved changes preserve history/capacity | Security tester |
| U04 Registrar | Submitted application with documents | Review, request correction, confirm; try pending-cancellation case | Audited transitions, booking unlock only when eligible, no activation | Registrar |
| U05 Examination staff | Confirmed appointment, assigned permissions | Check in and complete; record failed or draft pass | Attendance retained, no activation or enrollment | Examination lead |
| U06 Examination staff | Verified draft passing result | Release twice; unauthorized staff also attempts | One qualification/account intent; unauthorized denied | Examination lead + security tester |
| U07 Applicant / IT | Released pass; mail transport available | Receive setup; activate; reuse/expire/revoke token | Secure eligible activation once; replay/invalid link rejected | Applicant + IT |
| U08 IT / Registrar | Mail unavailable | Release pass, inspect failure, restore mail, retry | Qualification retained; delivery recoverable; no duplicate account | IT + Registrar |
| U09 Qualified applicant | Activated new_applicant | Select subjects/sections, inspect document routes | Enrollment/payment/account features; no unrestricted student services | Applicant representative |
| U10 Continuing student | Verified record; approved exemption policy | Enroll in configured second semester | Existing permitted path works without repeated admission exam | Student + Registrar |
| U11 Cashier | Eligible pending enrollment, assigned load | Record cash; separately verify GCash; repeat payment | Verified payment retained once; final approval still pending | Cashier |
| U12 Registrar / student | Verified payment and valid final load | Approve; reload; view/download COR | Correct profile linked once, student access and correct COR | Registrar + student |
| U13 Registrar / Cashier | Qualification revoked after payment/approval | Attempt new transitions, inspect old receipt/COR | Reconciliation required; original financial/academic history retained | Registrar + Cashier |
| U14 Administrator | Existing scoped case and intake flag on | Disable intake; alter policy/config term in staging | Existing requirement remains; no silent bypass; authorized settings only | Administrator |
| U15 Alumni | Existing legitimate alumni account/requests | Login, request/claim documents, view owned history | Existing authorization and service flow preserved | Alumni representative |
| U16 IT / DBA | Representative staged database and recovery copies | Upgrade, concurrent booking/release, restore and rollback rehearsal | No overbooking/data loss; financial hashes and FK integrity retained | DBA + IT |

### Requirements traceability

| Brief sections | Planned implementation / acceptance evidence |
| --- | --- |
| 2, 4 admission lifecycle | AdmissionCase, Registrar transitions; U01/U04; confirmation/rejection/cancel feature tests |
| 5 physical appointment | Shared ledger extension, applicant booking, dedicated slots; U02/U03/U05; capacity/closure two-worker tests |
| 6 results | Attempt/result service and explicit permissions; U05/U06/U13; draft/release/revoke/version tests |
| 7 activation | Applicant provisioning/broker/delivery state; U07/U08; token/concurrency/conflict/recovery tests |
| 8 eligibility | Central service and complete backend boundary inventory; U01/U09/U12/U14; crafted-request tests |
| 9 continuing compatibility | Verified-record policy + legacy reconciliation; U10/U15; existing account/import/portal regression |
| 10 financial/academic invariants | Existing services preserved, scoped guards only; U11/U12/U13; full enrollment/payment/refund/COR regression |
| 11 migration safety | Additive schema, baseline repair, fresh/upgrade/restore proof; U16 |
| 12 security | Capability/permission/escaping/CSRF/throttle/locking review; U03/U06/U07 and security suite |
| 13 UI | Shared components and full-shell responsive/accessibility checks; applicant/staff role journeys |
| 14 flags | Default-off intake plus persistent obligations; U14; exact scope/disable tests |
| 15–20 release/docs | Current test report, pending UAT, deployment gates and approval; no unperformed result marked passed |

## 14. Deployment and rollback strategy

No deployment is authorized by this plan. Before any release: confirm exact target artifact/engine/settings, policy versions and authorized operators; rehearse schema upgrade and recovery with representative private data; obtain UAT/security/regression sign-off and explicit deployment approval. Reuse `docs/deployment-and-rollback-guide.md` and `docs/security/backup-restore.md`.

Prepare paired database/private-file recovery copies, retain APP_KEY and credentials, validate restore, pause writers and drain queues only in an approved window. Deploy reviewed additive schema before dependent code, initially with exam intake disabled. Smoke-test continuing and applicant flows, monitor failed delivery/locks/unauthorized requests, then enable only the approved AY/semester/program/classifications under explicit authorization. Do not change the currently observed first-semester setting during this audit.

Rollback disables new intake and safely suspends affected writes while retaining case requirements and records. **Do not revert to old approval code that creates accounts without inspecting new cases.** Keep a compatible guard/release available; older application artifacts are not automatically safe after examination cases exist. Do not drop populated tables/columns or restore an old database over intervening collections. Recovery after writes requires controlled reconciliation, not automatic destructive rollback.

## 15. Prioritized sequence before December 7

Dates are proposed work ordering, not a promise that release gates can be completed in two days.

1. **December 5, P0:** settle scope/policy owners; repair disposable DB baseline without modifying operational records; verify target/staging engine and code; run existing complete regression. Resolve first-/second-semester and opening settings with Registrar authority.
2. **After baseline and approval, P0:** additive case/attempt/ownership schema and feature flag; eligibility service and bypass tests; confirmation without account; public booking and actual concurrent last-seat proof.
3. **P0:** attendance/result verification/release, idempotent applicant provisioning, after-commit durable delivery, secure activation/recovery/revocation boundaries; continuing/legacy compatibility tests.
4. **P0 acceptance:** complete enrollment/payment/refund/COR regression, staging upgrade/performance/security and backup/rollback rehearsal, actual mail delivery, cross-role UAT. No calendar deadline overrides a failed gate.
5. **P1:** richer delivery monitoring, schedule/result notifications and staff usability. Minimum attendance, audit and safe delivery retry required for correctness belong in P0 even if the brief lists broader operational improvements under P1.
6. **P2:** analytics, bulk processing, advanced reporting/scheduling and nonessential UI. Explicitly deferred; not needed for the minimum complete workflow.

If P0 gates remain open on December 7: do not enable the new workflow. Retain only a separately verified existing release and obtain a documented institutional manual admission/exam-clearance procedure. Do not use a feature flag or ordinary approval to silently waive exams.

## 16. Unconfirmed institutional decisions requiring approval

| Decision | Required authority / effect |
| --- | --- |
| Applicable term, programs and classifications | Registrar-approved admission policy; exact second-semester rollout and December 7 opening time. Local current settings differ. |
| Continuing / prior qualification evidence | Registrar; what verified records establish exemption, qualification validity across terms/programs, imported-record acceptance and ambiguous legacy reconciliation. |
| Confirmation checklist and reversals | Registrar; required physical documentary confirmation, actor, correction/cancellation after confirmation and effect on booking. |
| Examination scheduling | Examination/Registrar authority; venue, schedule, capacity, booking approval, attendance/completion timing, cancellation/reschedule cutoff and closures. No invented cutoff. |
| Result authority and verification | Institution; recorder/verifier/releaser permissions, whether two different people are required, source of pass/fail decision, permitted score retention/display and correction approval. |
| Failure / retake / alternative qualification | Institution; whether retakes exist, eligibility and attempt rules. No passing score, fee or retake allowance assumed. |
| Revocation and reconciliation | Registrar + authorized financial/academic authority; pre/post activation, paid and approved consequences; historical record protection and approved access restrictions. |
| Legacy approved accounts/applications | Registrar; activated/unactivated approvals, pending applications at cutover, controlled identity conflict resolution. No bulk revoke or automatic exemption. |
| Access before official enrollment | Institution; whether current advising services remain necessary for enrollment; keep document privileges restricted. |
| Activation recovery and operations | IT/Registrar; delivery retry/resend operators, deployment worker/scheduler, capability renewal and real mail acceptance. Reuse current token expiry until an approved change. |

These decisions cannot be inferred from CHED standards, classification labels or existing UI text. Prerequisites, academic loads, refunds and scholarships continue to require their actual approved institutional sources; this feature creates none of those policies.

## 17. Current blockers and preliminary GO/NO-GO

**GO for the next controlled engineering stage only after plan approval:** repair/verify disposable testing infrastructure, establish the existing baseline, then implement the approved default-off extension in focused steps.

**NO-GO for production examination rollout:** schema baseline fails; no examination implementation exists; critical policy scope/authority decisions are open; configured local semester differs; new security/concurrency/mail behavior is untested; staging/restore/rollback/UAT/deployment authorization are absent. No production readiness or cross-role acceptance is claimed.

Only this planning document was added by the audit. No application code/migration/dependency/operational setting was changed, staged, committed, pushed or deployed. The scoped unit success does not override the reproduced migration blocker.

Approval requested: proceed first with disposable database diagnosis/repair and baseline verification, then the default-off P0 implementation described above, subject to the institutional decisions that affect correctness. Production rollout remains a separate approval after all release gates.
