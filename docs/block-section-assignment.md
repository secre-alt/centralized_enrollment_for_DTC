# Block section assignment

## Phase 1: Academic rules

Policy revised by the user on December 4, 2026; this supersedes the December 3 decision to preserve the existing reduced-load classification:

- Regular enrollment requires every prescribed subject for the student's program, year level and semester. Selecting only some prescribed subjects must not pass as Regular. Existing additional Irregular treatment from approved equivalencies or other recorded rules must not be cleared just because the subject set is complete.
- Prioritize a continuing student's original cohort across terms and years, but do not enforce permanent membership through graduation. The user's observations at DTC include continuing students reassigned to other blocks, particularly in programs with multiple sections.
- An initial assignment may choose an available complete block. Continuing assignment should first consider the original cohort. If that cohort cannot accommodate the complete load, retain the existing assignment hold for Registrar resolution rather than automatically transfer the student.
- Allow the Registrar to reassign a student to another complete section when necessary, subject to subject requirements, capacity and schedule-conflict validation. Reassignment alone must not change Regular/Irregular classification.
- Audit every reassignment with the enrollment and term, original/new block and offering assignments, actor, timestamp and reason. Exact institutional reassignment rules remain pending formal Registrar confirmation; do not invent or automatically enforce eligibility, permanent membership or transfer restrictions.

Treatment of credited subjects, approved curriculum substitutions and progression after failure/leave needs explicit policy before adding exceptions. Registrar reassignment is an authorized workflow requirement, not evidence of formally confirmed institutional reassignment criteria. No prerequisite mapping, overload limit or seat expiry is inferred.

## December 4 implementation

- Regular submission compares the entire selected subject set with the configured program/year/semester curriculum. The form selects and requires every subject. Each new enrollment stores `prescribed_subject_ids`; later catalog edits do not silently change that enrollment's required set. Approval validates that set again. Legacy records without a snapshot use the configured curriculum; approved historical records are not rewritten. This is an enrollment-level snapshot, not a new institution-wide curriculum-versioning system.
- The additive migration `2026_12_04_000001_add_enrollment_cohort_tracking.php` adds timetable `cohort_origin_id`, enrollment `original_cohort_id`, and the prescribed-load snapshot. The first timetable identifies a cohort; later timetables link explicitly to it through **Cohort continuity** in the existing timetable page. Origins include program, school year and semester, so reused section letters do not merge batches. Only one continuation timetable may link to an origin per term. Recorded origins cannot be deleted or relinked after use.
- A continuing enrollment inherits its earliest explicitly recorded approved cohort in the same program. Automatic assignment tries only that cohort's matching published timetable. Missing/full/conflicting offerings retain the existing prepayment hold. Historical students without an explicit cohort wait for Registrar placement; no labels or historical memberships are guessed or bulk-backfilled.
- The existing Registrar review now has **Assign or reassign a complete block**, with published timetable previews and a required reason. It supports pending unpaid enrollments without payment or replacement records. The complete move runs inside the existing transaction with bounded retries, current seat counts and complete-load validation. Failure restores previous assignments; identical repeat submissions are rejected. Original cohort, curriculum identity and classification are preserved when only the block changes. Every move records old/new offering and timetable IDs, original cohort, actor, timestamp, term and reason.
- Manual prepayment assignment of a Regular load cannot split subjects across blocks. A different complete block requires a reason. Student self-service cannot use unchanged Regular subjects to bypass Registrar block placement; explicit subject revisions retain their existing consent and classification treatment.
- Paid changes continue through existing student-consent and Registrar replacement flows. This feature does not introduce a direct paid/approved block-transfer endpoint or change payment/refund records. Approved enrollments remain immutable. Exact institutional transfer criteria remain pending Registrar confirmation.

### Rollout

Run `php artisan migrate` against the intended deployment database after review; this command has **not** been run on operational data. Deploy the schema before serving the updated views. Link future-term timetables explicitly before enrolling continuing students. Existing unlinked records require Registrar review; the migration performs no historical backfill.

### Current verification

- `PrescribedEnrollmentLoadTest`: passed, one test and seven assertions (complete set, order, omission, extra subjects, duplicates and empty load).
- PHP syntax checks passed for changed controllers, services, models, migration and tests. All four changed Blade templates compiled and passed PHP syntax checks. `git diff --check` passed.
- Added feature coverage for full-load rejection/snapshot, cohort continuity, required reassignment reasons, authorization, rollback, preserved classification/origin, duplicate submissions, audit history and immutable approved records. Added a real two-worker block last-seat case to the existing concurrency harness.
- Baseline feature run stops before assertions with MySQL errno 150 on `academic_import_batches.imported_by` referencing `users.id`. This is an existing migration, before the new cohort migration. The earlier December 3 error was in `application_email_changes`.
- Full suite attempted with `--stop-on-error`: 20 tests, 2,832 assertions, one migration error. Focused concurrency setup also fails before workers run. Authenticated `hold` browser setup fails after three setup assertions, before rendering.
- Database behavior, new migration execution, concurrency and full-shell mobile/tablet/desktop light/dark acceptance remain unverified. After repairing the dedicated `dtc_testing` environment, run all enrollment feature/concurrency suites sequentially, the full suite, and live role/browser checks. Do not treat syntax or unit success as rollout acceptance.

## Revised implementation phases

1. **Full prescribed load:** compare the complete submitted curriculum subject set against the approved program/year/semester set on the server. Update Regular-mode selection and guidance, and cover omitted, duplicate, extra and wrong-term subjects. Apply the rule at submission and relevant revision/approval boundaries; preserve historical approved enrollments and existing additional Irregular treatment. Establish the curriculum version used by each cohort so later catalog edits cannot silently change its requirements.
2. **Cohort identity and assignment history:** record program and intake/batch, the original cohort, term-specific assignments and linked timetables. Membership must be reassignable by the Registrar, with history preserved. Use additive migrations where needed. Link successive term groups explicitly rather than infer continuity from section letters. Do not guess historical memberships; provide Registrar reconciliation through existing management flows.
3. **Continuing assignment:** first attempt the original cohort's linked published timetable for the full prescribed load. If unavailable, preserve the hold pending Registrar resolution. Allow an authorized Registrar to select another complete section with a required reason. Validate and replace the complete assignment atomically, preserving offering locks, current occupancy counts, overlap checks and bounded retries. Failed reassignment must retain the previous assignments. Do not alter classification solely because the block changed, or silently replace the recorded original cohort.
4. **Student and staff UX:** show original cohort, current term's section, complete prescribed load and schedule. Explain any hold before payment. Reuse existing Registrar flows for complete-block reassignment, showing the original/new schedule and required reason. Keep individual subject changes and irregular/revision workflows distinct from complete-block reassignment. Do not describe permanent cohort membership as DTC policy.
5. **Paid and historical safeguards:** retain verified payments, revision consent, directed-equivalency checks and audit history. Audit every reassignment with original/new choices, actor, time and reason. Do not bypass existing immutable approved-enrollment protections or invent a post-approval amendment policy. Do not infer graduation solely from year level.
6. **Acceptance:** test original-cohort priority, semester/year progression, separate intake batches sharing an A label, missing/full/inactive cohort offerings, authorized complete-block reassignment, missing reasons, unchanged classification, rollback and audit history. Include simultaneous last-seat assignment, incomplete loads, unauthorized/crafted transfers and payment preservation. Verify student, Registrar, Cashier and Admin flows and responsive layouts. Resolve the test-database blocker below before claiming acceptance.

The sections below are the historical December 3 implementation record. The December 4 implementation and verification status above supersede conflicting descriptions, including the former mixed-block exception and absence of a schema migration.

## Phases 2 and 3: Eligibility and atomic assignment

`EnrollmentSectionAssignmentService::assignPublishedGroup` reuses published timetables and offering assignments. For a new regular enrollment it considers matching program, year and enrollment term, in ascending timetable ID order. Drafts and demos are excluded.

The service locks curriculum, published groups and selected offerings before checking group membership. Every selected subject must have exactly one offering in the group, with the group's section code and hosting program. Automatic assignment skips offerings marked as requiring Irregular treatment for a regular enrollment. The existing complete-load validator checks activity, term, capacity, duplicates and conflicts before writing assignments. It counts committed occupancy with locking reads. An invalid candidate leaves no partial assignments; the next group is tried. Outer transactions retain three deadlock attempts.

## Phase 4: Waiting and Registrar exceptions

If no complete group fits, the student returns to enrollment status with unchanged subjects and the existing section hold. Existing portal and Cashier guards block payment. Availability of a different subject no longer triggers an automatic redirect to subject changes.

Registrar Quick assign retries the block service. Staff may keep the hold while resolving the timetable, or manually assign a validated load. A manual assignment outside one published group requires a reason, recorded with actor, timestamp and final assignments in the reconciliation audit. Missing reasons roll back assignments and preserve the hold. Section assignment does not approve enrollment or verify payment.

The existing student subject-change page remains an explicit optional path, with confirmation and Registrar review before approval. Status-page text warns that this choice may affect classification or classmates.

## Phase 5: Existing records

Paid replacement consent, directed equivalencies, immutable approved enrollments, original payments and refund reconciliation retain their existing workflows. This change creates no replacement, payment or refund automatically. No schema migration, backfill or new page is required.

## Phase 6: Verification and rollout

Added regression cases for mismatched group members, Irregular-marked offerings, conflicts, manual exception rollback/audit and Registrar Quick assign. Retained the complete-group fallback test and corrected its fixture to submit a regular enrollment. Updated the browser journey to expect the waiting status page. Existing concurrent seat tests remain, with a reason added to the standalone manual-assignment fixture.

December 3 verification:

- Changed PHP files passed syntax checks. Both changed Blade templates compiled and passed PHP syntax checks. Browser journey JavaScript syntax and `git diff --check` passed.
- Baseline feature test failed before assertions: MySQL errno 150 creating `dtc_testing.application_email_changes`, referencing `applications.id`.
- Full suite attempted with `--stop-on-error`: 19 tests, 2,825 assertions, one migration error. This is not full regression acceptance.
- Focused concurrency suite stopped at the same migration error before workers ran. No new concurrency acceptance is claimed.
- Authenticated `hold` browser setup stopped at the same migration error after three setup assertions. No browser rendered. Mobile/tablet/desktop light/dark and role acceptance remain pending.

Before rollout, repair the dedicated test database environment, then run the automatic-section, replacement, transition-concurrency and full PHPUnit suites sequentially. Run the `hold` and `full-subject` browser journeys. Inspect Registrar exception validation and student status at 375px, 768px and 1440px in both themes, including final controls clearing the footer. Do not reset or migrate the operational database for these checks.
