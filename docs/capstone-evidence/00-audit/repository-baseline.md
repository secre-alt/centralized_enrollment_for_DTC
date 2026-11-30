# Repository and environment baseline

Date: 2026-11-30 (Asia/Manila). Branch: main. Commit: af2691c617fc8539736bede239df73275abd408c. Initial tracked/untracked working tree: clean. Evidence creation makes the working tree dirty; application business logic is unchanged.

Previous reference: 9d39bf3e3270c8543383fe609bc695b1c53761b5. Git diff shows 10 files changed: seven Blade icon loaders, bundled Lucide JS/license and its browser regression. See changes-since-reference.txt. The named Word manuscript is absent from the repository; content comparison is unavailable.

Verified runtime: PHP 8.4.28 CLI, Laravel 13.44.1, Node v24.21.0. composer.json requires PHP ~8.4.28 and Laravel ^13.0; Laravel 9/PHP 8.0 guidance is historical. Locked Composer/npm advisory audits are separate artifacts.

Database guard: phpunit.xml forces testing + mysql + dtc_testing and clears DATABASE_URL/socket; no bootstrap/cache/config.php. Effective SELECT DATABASE() returned dtc_testing; server 10.4.32-MariaDB; isolation REPEATABLE-READ. Test mail is array; real external mail/payment/refund is not authorized or exercised. Browser harness checks the database before migrating and runs isolated uploads/sessions. Database suites run sequentially.

Implemented paths: routes/web.php; app/Http/Controllers/{Registrar,Cashier,Student}; app/Services/EnrollmentSectionAssignmentService.php, EnrollmentSubjectReplacementService.php, DocumentSubmissionService.php, DocumentAssessmentService.php, WalkInDocumentReleaseService.php, DocumentPaymentIdentity.php and TransactionHistory.php. Appointment services and consultation lifecycle are separate from document submission/assessment/payment/release. Original historical links remain in the schema. PDF routes use the existing Dompdf integration.

Active reCAPTCHA search: no matches in app/routes/config/resources or manifests; implemented admission controls include throttling and session-bound submission tokens. routes.json records current middleware/routes.

Historical evidence: docs/full-regression-stabilization-report.md records 830 tests / 10,176 assertions and 97 JS tests on November 29. Those counts are not current results. Existing storage/framework/testing fixtures, screenshots and logs have incomplete independent provenance; none are silently relabeled fresh authenticated evidence.

Hardware is recorded via Node os APIs in 06-local-implementation/hardware.json. CIM queries were denied; no administrative hardware probing was used. Source fixtures and disposable tools remain in ignored storage/framework/testing/capstone-tools. No operational records were exported.


## Later working-tree drift

The checkout was clean at the start of the full 857-test run. During collection, unrelated edits appeared in AGENTS.md, resources/views/registrar/appointments/slots.blade.php, tests/Feature/AppointmentSlotManagementTest.php and tests/browser/appointment-slot-buttons.cjs. They were preserved without modification. See working-tree-final.txt. The earlier full-suite result does not validate those later local edits. The package identifies the commit and evidence timing; it is not an immutable build of the final dirty working tree.
