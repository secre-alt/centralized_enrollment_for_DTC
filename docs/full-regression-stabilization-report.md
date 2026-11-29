# Full regression stabilization report

## Executive summary

All 38 original unsuccessful PHP cases and the JavaScript failure have verified current causes and targeted corrections. The final complete PHPUnit suite passed 830 tests / 10,176 assertions, with zero failures, errors or skips; all 97 JavaScript unit tests pass. Additional browser checks identified and corrected hidden-modal, missing-chart and mobile-header defects. All seven authenticated journeys and 15 standalone scripts pass. Existing uncommitted work and appointment integrity fixes are preserved. No dependency, migration, or operational-data change was introduced.

## Environment and safety

- Active executable: `C:\php84\php.exe`, PHP 8.4.28; Laravel 13.44.1; PHPUnit 12.5.45; locked dependencies match Composer requirements (Sanctum 4.4.0, Spatie Permission 7.4.2, AdminLTE 3.16.0).
- `phpunit.xml` forces `APP_ENV=testing`, MySQL at 127.0.0.1, database `dtc_testing`, clears `DATABASE_URL`/socket, and uses test mail/session/queue drivers. No cached `bootstrap/cache/config.php` was present. Database suites run sequentially; worker/harness database guards remain intact.
- The actual MySQL-protocol server reports **MariaDB 10.4.32**, with `REPEATABLE-READ` isolation. These are real InnoDB/process locking tests, not SQLite tests. Results do not establish compatibility with a separately deployed Oracle MySQL version without running the suite there.
- Existing local application-wizard/focus edits and all prior workflow/UI changes were inspected and retained. No staging, commits, seeders or migrations against operational databases.

## Original baseline

- Complete PHP: 829 tests, 9,912 assertions, 37 failures, one error, zero skipped.
- JavaScript: 94 tests, 93 passed, one failed.
- Appointment MySQL concurrency: 11 tests, 150 assertions passed.
- Focused: 114 tests, 1,626 assertions passed; closure-focused: 42 tests, 614 assertions passed.
- Initial logical-group reproduction: 117 tests, 784 assertions, 35 failures and one error. The remaining two baseline failures are the separate real-process claiming concurrency cases.
- Evidence: `storage/framework/testing/appointment-integrity-full-final.xml`, `stabilization-before.xml`, and earlier `office-schedule-suite.txt`.

## Root cause groups

### R1: Outdated test expectation

Historical mutation routes are intentionally retired (HTTP 410).

Assert 410, unchanged records, financial fields, and no new lifecycle/notification effects.

### R2: Invalid or incomplete fixture

A default factory creates a historical document appointment, not a consultation.

Use a catalog-backed consultation for active lifecycle/concurrency coverage; retain stale-version, idempotency and lock-wait assertions.

### R3: Outdated test expectation

Consultations are the default staff workspace; historical visits/payments require kind=historical.

Select the historical workspace explicitly and verify it cannot mutate appointments.

### R4: Outdated test expectation

Document status, payment and preparation now belong to Document Requests; historical visits are read-only.

Assert current history labels and document destinations; verify progress on the document page.

### R5: Invalid or incomplete fixture; confirmed application defect

Dashboard query intentionally selects consultations; fixtures created document visits. Cards additionally render document labels instead of the service name.

Use consultation fixtures for ordering/ownership; render escaped service names on both dashboards; retain legacy label coverage separately.

### R6: Outdated test expectation

The menu assertion expects icon calendar with a top-level URL; navigation now uses a calendar-check submenu separating booking, consultations and history.

Assert the actual document, consultation and historical navigation links while retaining all IDOR checks.

### R7: Outdated test expectation

Applicants share consultation edit/cancel routes. Owned historical records stop at 410; foreign records stop at 403.

Assert the explicit retired-route response, all remaining document denials, and foreign edit/update/cancel ownership checks.

## Complete unsuccessful PHP test inventory

Every row occurred by test name in the earlier baseline. The evidence column compares the actual assertion/exception where verifiable; name overlap alone is not treated as matching cause. Full raw mismatches are retained in the baseline JUnit file. Group descriptions above supply the module-specific root cause and remediation.

The earlier log establishes matching response/assertion signatures where marked; it does not provide an independently executed snapshot of every earlier implementation. Identical historical underlying causes are therefore not claimed beyond the available evidence. Current causes were traced through routes, middleware, controllers, models, views and fixtures, then reproduced in logical groups. No undocumented policy decision was required, and no database/concurrency defect was inferred merely from retired-route workers failing to reach a lock.

| Test file | Method | Expected / actual mismatch | Group | Earlier cause evidence |
| --- | --- | --- | --- | --- |
| `AppointmentFlowTest.php` | `cashier_can_reconcile_a_gcash_bundle_after_the_appointment_is_cancelled` | Expected response status code [201, 301, 302, 303, 307, 308] but received 410. | R1 | Same 410 mismatch verified. |
| `AppointmentFlowTest.php` | `confirming_a_new_document_appointment_takes_registrar_to_the_request_for_processing` | Expected response status code [201, 301, 302, 303, 307, 308] but received 410. | R1 | Same 410 mismatch verified. |
| `AppointmentFlowTest.php` | `student_can_cancel_their_own_pending_appointment` | Expected response status code [201, 301, 302, 303, 307, 308] but received 410. | R2 | Same 410 mismatch verified. |
| `AppointmentFlowTest.php` | `cancelling_an_appointment_cancels_only_a_submitted_linked_request_and_preserves_payment_history` | Expected response status code [201, 301, 302, 303, 307, 308] but received 410. | R1 | Same 410 mismatch verified. |
| `AppointmentFlowTest.php` | `student_history_keeps_active_document_requests_visible_when_pickup_appointment_is_cancelled` | Expected rendered The pickup appointment was cancelled, but your document request remains active.; absent. | R4 | Same missing expected text verified. |
| `AppointmentFlowTest.php` | `student_history_places_cancelled_document_requests_in_cancelled_filter` | Expected rendered Cancelled by requester.; absent. | R4 | Same missing expected text verified. |
| `AppointmentFlowTest.php` | `registrar_cancellation_preserves_processing_ready_and_released_linked_requests` | Expected response status code [201, 301, 302, 303, 307, 308] but received 410. | R1 | Same 410 mismatch verified. |
| `AppointmentFlowTest.php` | `repeated_appointment_cancellation_does_not_create_duplicate_staff_or_cashier_notices` | Failed asserting that 0 is identical to 1. | R1 | Name present; identical cause not established from earlier log. |
| `AppointmentFlowTest.php` | `student_cannot_cancel_a_confirmed_appointment` | Session is missing expected key [errors].; Failed asserting that false is true. | R1 | Name present; identical cause not established from earlier log. |
| `AppointmentFlowTest.php` | `student_cannot_see_or_submit_cancel_for_released_document_requests` | Session is missing expected key [errors].; Failed asserting that false is true. | R1 | Name present; identical cause not established from earlier log. |
| `AppointmentFlowTest.php` | `registrar_can_confirm_a_pending_appointment` | Expected response status code [201, 301, 302, 303, 307, 308] but received 410. | R2 | Same 410 mismatch verified. |
| `AppointmentFlowTest.php` | `registrar_index_hides_confirm_action_for_past_slot_bookings` | Expected rendered Unavailable; absent. | R3 | Same missing expected text verified. |
| `AppointmentFlowTest.php` | `registrar_index_hides_confirm_action_when_linked_pickup_payment_is_unpaid` | Expected rendered Unavailable; absent. | R3 | Same missing expected text verified. |
| `AppointmentFlowTest.php` | `confirming_a_document_pickup_tells_the_alumnus_what_to_do_next` | Expected response status code [201, 301, 302, 303, 307, 308] but received 410. | R1 | Same 410 mismatch verified. |
| `AppointmentFlowTest.php` | `confirming_a_legacy_booking_links_the_single_matching_ready_request` | Expected response status code [201, 301, 302, 303, 307, 308] but received 410. | R1 | Same 410 mismatch verified. |
| `AppointmentFlowTest.php` | `registrar_can_cancel_an_appointment_with_a_reason` | Expected response status code [201, 301, 302, 303, 307, 308] but received 410. | R2 | Same 410 mismatch verified. |
| `AppointmentFlowTest.php` | `cancelling_an_appointment_requires_a_reason` | Session is missing expected key [errors].; Failed asserting that false is true. | R2 | Name present; identical cause not established from earlier log. |
| `AppointmentFlowTest.php` | `registrar_index_shows_pending_appointments_by_default` | Expected rendered Esmeralda Jones; absent. | R3 | Name present; identical cause not established from earlier log. |
| `AppointmentFlowTest.php` | `registrar_index_shows_pending_gcash_payments_requiring_verification` | Expected rendered 0827150473; absent. | R3 | Name present; identical cause not established from earlier log. |
| `AppointmentFlowTest.php` | `registrar_index_marks_bundle_gcash_as_waiting_for_cashier_without_blocking_processing_confirmation` | Expected rendered Awaiting Cashier; absent. | R3 | Same missing expected text verified. |
| `AppointmentFlowTest.php` | `registrar_index_can_filter_by_confirmed_status` | Expected rendered Kirk Lebsack; absent. | R3 | Name present; identical cause not established from earlier log. |
| `AppointmentLifecycleIntegrityTest.php` | `test_edit_confirmation_and_supported_cancellation_increment_once_and_reject_stale_commands` | Failed asserting that 0 is identical to 1. | R2 | Name present; identical cause not established from earlier log. |
| `ClaimingAppointmentConcurrencyTest.php` | `test_competing_confirmations_have_one_versioned_outcome` | Expected both workers in MySQL LOCK WAIT and one commit; workers exit with retired-route HttpException. | R2 | Same retired-route exception verified. |
| `ClaimingAppointmentConcurrencyTest.php` | `test_edit_competing_with_confirmation_rejects_the_stale_command` | Expected both workers in MySQL LOCK WAIT and one commit; workers exit with retired-route HttpException. | R2 | Same retired-route exception verified. |
| `ClaimingAppointmentTest.php` | `test_claiming_cannot_enter_legacy_edit_cancellation_confirmation_or_payment_paths` | Expected response status code [422] but received 410. | R1 | Same 410 mismatch verified. |
| `DocumentRequestRemediationTest.php` | `test_applicant_is_denied_all_document_entry_points_even_for_owned_historical_records` | Expected response status code [403] but received 410. | R7 | Same 410 mismatch verified. |
| `DocumentRequestRemediationTest.php` | `test_a_document_type_edit_cannot_silently_move_between_free_and_payable_workflows` | Session is missing expected key [errors].; Failed asserting that false is true. | R1 | Name present; identical cause not established from earlier log. |
| `DocumentRequestUiTest.php` | `test_charter_guidance_and_next_actions_are_visible_to_both_requester_roles` | Expected rendered No appointment records; absent. | R4 | Same missing expected text verified. |
| `DocumentRequestUiTest.php` | `test_staff_pages_explain_document_and_visit_responsibilities` | Expected rendered Scheduled visits; absent. | R4 | Same missing expected text verified. |
| `DocumentRequestUiTest.php` | `test_both_roles_have_independent_navigation_and_owner_scoped_history` | Expected menu entry; ErrorException: array offset on null at test line 100. | R6 | Same null access verified. |
| `PrecommitFlowRegressionTest.php` | `test_only_linked_requests_show_document_preparation_tracker` | Expected rendered · Confirmed; absent. | R4 | Name present; identical cause not established from earlier log. |
| `RegistrarWorkspaceLayoutTest.php` | `test_appointment_search_keeps_status_scope_and_row_limit` | Failed asserting that the value at [appointments] fulfills the expectations defined by the closure.; Failed asserting that false is true. | R3 | Name present; identical cause not established from earlier log. |
| `UpcomingAppointmentDashboardTest.php` | `test_student_dashboard_selects_the_nearest_confirmed_appointment_by_slot_time` | Expected rendered Transcript of Records; absent. | R5 | Same missing expected text verified. |
| `UpcomingAppointmentDashboardTest.php` | `test_appointment_that_started_earlier_today_is_not_upcoming_but_a_later_one_is` | Expected rendered Certification; absent. | R5 | Same missing expected text verified. |
| `UpcomingAppointmentDashboardTest.php` | `test_future_date_appointment_is_upcoming_when_no_appointment_remains_today` | Expected rendered Upcoming Appointment; absent. | R5 | Same missing expected text verified. |
| `UpcomingAppointmentDashboardTest.php` | `test_bundle_shows_all_unique_linked_document_names` | Expected rendered Transcript of Records, Diploma, Certification; absent. | R5 | Same missing expected text verified. |
| `UpcomingAppointmentDashboardTest.php` | `test_legacy_single_document_appointment_keeps_a_human_readable_label` | Expected rendered Transcript of Records; absent. | R5 | Same missing expected text verified. |
| `UpcomingAppointmentDashboardTest.php` | `test_student_and_alumni_dashboards_only_show_their_own_appointments` | Expected rendered Transcript of Records; absent. | R5 | Same missing expected text verified. |

## JavaScript failure

`tests/js/list-filters.test.cjs::application AJAX URLs retain both date filters when changing pages`: `ReferenceError: duplicateReviewSelect is not defined`. Classification: invalid/incomplete fixture. The actual Blade template renders the select, declares the variable and registers its change handler. The test extracts only `buildUrl()` and omitted that dependency. The corrected sandbox supplies it and asserts both pending-review and cleared filters as well as original date/page/search/program parameters. Production JavaScript needs no fallback for a missing element in this template. Reproduced before correction; both focused tests passed afterward.

## Corrections and modified files

Application changes are limited to `app/Http/Controllers/PortalDashboardController.php` and `resources/views/portal/student/dashboard.blade.php`, `resources/views/portal/alumni/dashboard.blade.php`: eager-load the service and display its escaped name instead of document labels. Consultation selection remains owner-scoped, confirmed-only and ordered by future slot start. No authorization, payment, capacity, cancellation, closure or historical-slot mutation rules were changed.

Test corrections:

- `AppointmentFlowTest.php`: active requester cancellation, staff confirmation/cancellation and reason validation now use catalog-backed consultation fixtures. Confirmation creates no document request; cancellation records `cancellation_reason`. Historical confirmation/cancellation asserts 410 and preserved state/payments rather than enabling retired mutations. The Cashier scenario seeds an already-cancelled historical record before reconciling its existing bundle. History checks follow current labels and document destinations. Registrar historical queues explicitly request `kind=historical`; no confirmation action is expected there. Cashier financial review remains independently asserted.
- `AppointmentLifecycleIntegrityTest.php`: use a consultation for edit/confirm/cancel replay and stale-version checks; its separate document remains submitted after consultation cancellation. Versions still increment exactly once per accepted operation.
- `ClaimingAppointmentConcurrencyTest.php`: the two confirmation/edit races use consultation fixtures, the supported endpoints. Both workers must still enter MySQL LOCK WAIT, exactly one command commits, the loser rejects its stale version, and no document request is created. All other claiming, release, payment and idempotency races remain intact.
- `ClaimingAppointmentTest.php`: retired edit/update/cancel/confirm responses are 410 instead of 422. Consultation-incompatible payment remains 422. Claim reservation, financial and document-preservation assertions remain.
- `DocumentRequestRemediationTest.php`: owned historical applicant mutation routes return 410; document endpoints still return 403. JSON mutation fixtures supply required operation keys/versions. Added foreign edit/update/cancel 403 checks. Historical type edits return 410 and preserve the original free document rather than returning a field-level edit error.
- `DocumentRequestUiTest.php`: current empty-state and separation copy replaces obsolete labels. Assert rendered document, consultation and history links instead of a removed top-level calendar menu URL. Ownership, confidential-note, payment-proof and receipt assertions remain.
- `PrecommitFlowRegressionTest.php`: assert the status badge without obsolete punctuation. Preparation appears on Document Requests, not historical appointments; both destinations are checked.
- `RegistrarWorkspaceLayoutTest.php`: historical search fixtures explicitly select their workspace; pagination, status scope, name/email/document/purpose search checks remain.
- `UpcomingAppointmentDashboardTest.php`: catalog-backed fixtures retain time boundaries, missing-slot safety and student/alumni ownership. Historical bundle names and legacy human-readable labels remain tested separately from upcoming consultations. Added service-name escaping checks for both dashboards.
- `tests/js/list-filters.test.cjs`: complete the extracted function's sandbox and assert duplicate-review filter retention and clearing alongside existing URL assertions.

Browser runner corrections: `tests/browser/enrollment-revision.cjs`, `walk-in-release.cjs`, `timetables.cjs`, `portal-modals.cjs`, `toasts.cjs`, and `list-filters.cjs` now drive the same local fixture through installed Playwright/Edge instead of synchronous Edge `--dump-dom` subprocesses. These six original runners timed out; removing the GPU flag alone still failed. Running the revision fixture through Playwright passed without changing its checks; the same change resolved the other five. Classification: test environment/runner issue. Existing JavaScript assertions, viewport/theme matrices, screenshots, payment selection, required handover confirmation, safe text rendering, and cleanup remain. No dependency was added. Original failure and successful retry logs are retained under `storage/framework/testing/stabilization-browser-*`.

`docs/full-regression-stabilization-report.md` is new. Prior uncommitted application, stylesheet, workflow and test edits remain in place. Renamed tests describe their current scope; no test was skipped, deleted or disabled to obtain passing results.

Historical visit filters now describe the visit's state, so a cancelled visit uses the cancelled group even when a separate document is processing. Its current card does not mirror remarks, document preparation trackers or payment controls. Updated assertions check the cancelled visit, linked document labels and document-page destination; preparation/payment assertions remain in the document/Cashier workflows. Old public-remarks and mixed progress-group selectors are not restored to historical appointment cards.

## Final code and security review

Additional authenticated-browser findings: the shared confirmation modal on the public application page depended on Bootstrap CSS to hide it. The public layout does not load that rule, so its opacity-zero overlay intercepted pointer events. `public/css/dtc-theme.css` now explicitly hides `.dtc-confirm-modal[aria-hidden="true"]`. `tests/browser/toast-countdown.cjs` reproduces the public no-Bootstrap case and asserts background interaction; it failed before and passed after the rule. Existing confirmation triggers, required approvals and JavaScript transitions are retained.

The admission layout journey also reproduced 35 horizontal-overflow cases at 320px (five applicant types across seven steps). Added element diagnostics in `tests/browser/admission-layout.cjs` identified the public navbar toggle beyond the viewport. The shared `.public-brand` had `flex-shrink:0`, leaving insufficient room for the theme/menu controls. `public/css/public-navbar.css` now lets the brand shrink and its text wrap within the mobile header, with `min-width:0`; controls remain available. Layout assertions are retained, including the complete 315-case matrix.

Admin/Cashier charts used the configured external Chart.js CDN without checking library availability. Browser journeys completed their business checks but failed on `Chart is not defined` when the CDN did not load. Following the existing Payment Reports fallback pattern, `resources/views/admin/dashboard.blade.php` and `resources/views/cashier/dashboard.blade.php` replace unavailable canvases with a plain explanation while preserving existing numeric summaries. `tests/js/dashboard-chart-fallback.test.cjs` adds two red/green missing-library regressions. The harness's uncaught-error assertion is retained. No CDN responses are mocked and no chart dependency is added. Complete JavaScript results after these checks: **97 tests passed, zero failures/skips**.

Reviewed all stabilization application-file changes and changed tests/runners. Escaped Blade output handles service names, including script-like strings. The existing dashboard query still filters `appointments.user_id`, confirmed state and strictly future starts. Both role dashboards retain their layout and theme classes. The mobile header fix permits text wrapping; it does not hide controls or mask page overflow. No routes, middleware, permission rules, monetary fields, payment identity, receipts, release records or lifecycle writes changed in this phase. The appointment integrity implementation remains intact. Tests continue to exercise foreign record denial, secondary staff-role boundaries, operation identity/version validation, rollback, historical state preservation and real MySQL lock waits. This is a scoped code review and automated evidence, not a claim of exhaustive penetration testing or every production interleaving.

## Verification results

| Run | Result | Evidence under `storage/framework/testing` |
| --- | --- | --- |
| Original unsuccessful logical groups | 117 tests / 784 assertions; 35 failures, one error | `stabilization-before.txt`, `.xml` |
| Corrected fixtures before dashboard fix | 117 tests / 998 assertions; six failures, including four service-name regressions | `stabilization-corrected-fixtures.txt`, `.xml` |
| Focused corrected workflows and appointment integrity | 129 tests / 1,232 assertions passed | `stabilization-focused.txt`, `.xml` |
| Claiming/lifecycle concurrency class | 15 tests / 187 assertions passed | Class result in `stabilization-concurrency-fixtures.xml` |
| Module-level workflows on final application code | 255 tests / 2,354 assertions passed | `stabilization-modules.txt`, `.xml` |
| Complete PHPUnit suite before additional browser fixes | 830 tests / 10,176 assertions passed; zero failures, errors or skips | `stabilization-full-final.txt`, `.xml`; terminal exit 0; 1,227.16 seconds |
| Complete PHPUnit suite after all corrections | **830 tests / 10,176 assertions passed; zero failures, errors or skips** | `stabilization-release-final.txt`, `.xml`; terminal exit 0; 4,301.55 seconds including an environment pause |
| Dedicated final appointment concurrency | **11 tests / 150 assertions passed** | `stabilization-appointment-concurrency-final.txt`, `.xml`; 140.67 seconds |
| Complete JavaScript unit directory after all fixes | **97 tests passed; zero failures, skips or cancellations** | `stabilization-javascript-final.txt` |
| Authenticated Playwright/CDP journeys after browser fixes | **7 tests / 108 assertions passed; zero failures, errors or skips** | `stabilization-authenticated-browser-final.txt`, `.xml`; 432.83 seconds |
| Standalone browser fixtures | All 15 scripts passed, using original successful results plus successful retries for the six repaired runners | `stabilization-browser-results.json`, `stabilization-browser-retry-results.json`, individual logs |
| Standalone fixtures repeated after all shared-style fixes | **15 scripts passed; zero failures** | `stabilization-browser-release-results.json` and `stabilization-browser-*-release.txt` |
| PHP and JavaScript syntax; targeted Pint; whitespace | Passed | `stabilization-formatting-final.txt`; direct syntax and diff checks |

The current JavaScript directory includes the user's existing untracked `application-focus.test.cjs`, explaining 95 tests versus the earlier 94-test baseline; two additional missing-chart tests bring the final count to 97. This stabilization also adds URL assertions within the existing filter test. One dashboard escaping test was added to PHP. An intermediate 24-test run had one error in that new fixture: both role services reused a unique name. Distinct role-specific names corrected the fixture; both role checks passed in the 255-test module run. This error was not an application uniqueness defect.

Standalone scripts: advising slot picker, assessment, document history, document picker, document request UI, document release modal, Registrar document cards, walk-in release, enrollment revision, timetables, portal modals, toasts, toast countdown, list filters, and office schedule. The tests check current assets, form behavior, responsive dimensions and themes; they do not establish full authenticated acceptance.

The complete run includes all concurrency classes, including eight consultation, three document-slot and 15 claiming/lifecycle races. Authenticated browser verification covers admission/activation, last-seat hold and payment blocking, GCash correction/verification, paid replacement, refund preservation, 60 role/page/viewport checks with recorded access-denial boundaries, and a 315-case admission layout matrix. The first browser harness run completed seven tests / 78 assertions with five failures (overlay, missing Chart.js and mobile navbar); it was not a passing run. The diagnostic layout rerun also failed before the navbar correction. The final seven-journey rerun passed. No assertions were bypassed, browser errors suppressed or routes mocked to obtain that result.

The final complete PHPUnit rerun after the additional Blade/CSS browser fixes completed successfully. Its elapsed duration includes an environment pause; the process remained active and resumed without restart. No stabilization test run was skipped or represented as successful when incomplete. Red/green reproductions and the unsuccessful first browser harness run remain recorded separately from successful final runs.

## Remaining issues and release verdict

**Automated regression acceptance is satisfied on this environment.** There are no unexplained or remaining failures/errors in the complete PHP/JavaScript suites, final appointment concurrency checks, authenticated browser harness or standalone fixtures. All original unsuccessful cases were corrected without restoring retired workflows or weakening access and integrity rules. No undocumented business-policy decision remains for this stabilization scope.

**Ready for staging/user acceptance; production release remains conditional.** Institutional/manual acceptance across all six roles, a read-only production historical-data inventory, deployment backup/rollback validation, and production-scale contention testing were not performed. Actual concurrency evidence is from MariaDB 10.4.32; run these tests on the deployment's database engine/version if different. Charts still depend on the configured CDN: missing libraries now produce an explanation with numeric summaries, but successful CDN chart rendering was not established by the missing-library tests. Automated coverage is substantial but does not prove every production interleaving or exhaust all penetration-test scenarios. No operational database was migrated or rewritten.

## Six-role acceptance prerequisites

Use isolated non-production accounts for Student, Alumni, New Applicant, Registrar, Cashier and Admin, with ownership-separated records, configured service eligibility, active academic term, test GCash proofs and verified historical receipts. Exercise desktop/mobile and light/dark themes. Automated browser fixtures do not replace institutional/manual acceptance. Follow the per-role checklist in [advising-appointments.md](advising-appointments.md#manual-acceptance-checklist). Verify both portal and staff contexts for dual-role accounts. No external payment or refund should be issued during acceptance.
