# Chapter 4 replacement draft

Insert only after reconciling the approved manuscript and evidence index. All figure/requirement numbers remain provisional where noted.

## 4.1 Introduction

This chapter describes the locally implemented DTC EMS and the evidence collected from its current source, disposable testing database and executed tests. The collection identifies the tested commit and separates source inspection, fresh execution, historical evaluation and missing evidence.

Evidence: evidence-index.csv; verify applicable artifact status before final insertion.

## 4.2 Final implemented system overview

DTC EMS supports admission, account activation, enrollment, academic records, consultation appointments, independent document requests and financial record review. Public users submit and track applications. Students and alumni use owned portal records; Registrar, Cashier and Admin workspaces have different responsibilities. This implementation runs locally.

Evidence: evidence-index.csv; verify applicable artifact status before final insertion.

## 4.3 Implemented modules and major functions

Admission records application requirements and review decisions. Academic modules retain curriculum identity, enrollment term and section assignments. Payment functions record and manually verify collections, preserve receipts and reconcile confirmed full refunds. Document functions support assessment, preparation and walk-in release. Consultation functions manage eligible services, slots and attendance states. Reporting, authorized downloads, audit logging and notifications support these processes.

Evidence: evidence-index.csv; verify applicable artifact status before final insertion.

## 4.4 Final TO-BE business process

The implemented document process begins with independent submission, followed by Registrar assessment, applicable payment verification, preparation, readiness and walk-in release. It requires no new appointment. Consultation begins with an eligible service and available slot and proceeds through the configured approval and attendance lifecycle. Historical appointment-document-payment links remain available for reconciliation. “Final” here describes the software baseline, not institutional validation of policy.

Evidence: evidence-index.csv; verify applicable artifact status before final insertion.

## 4.5 Actual system architecture and local implementation

Browser requests enter Laravel routes and middleware, then controllers and services, Eloquent models and MariaDB. The verified stack is PHP 8.4.28 and Laravel 13.44.1 on Windows, with MariaDB 10.4.32. The evidence harness uses local HTTP and an isolated test schema. Dompdf supplies document downloads. GCash transfers occur outside the system and are manually verified. No cloud deployment or production HTTPS was established.

Evidence: evidence-index.csv; verify applicable artifact status before final insertion.

## 4.6 Actual database implementation

The schema artifacts were extracted read-only from the migrated dtc_testing database. The table inventory, dictionary, DDL and diagrams identify actual physical keys and indexes. They do not represent an operational database export. Application-level JSON or polymorphic associations are distinguished from database-enforced foreign keys. Historical financial and appointment relationships remain represented.

Evidence: 05-database/database-table-inventory.md.

## 4.7 Implemented user interfaces and workflows

The required interface register and provisional figure captions accompany original screenshots in 01-implemented-interfaces. Capture results identify the role, route, viewport, theme and outcome. Captures show synthetic local application states; missing or unsuitable views are explicitly listed for follow-up. Final figure numbers require the manuscript's existing sequence.

Evidence: 09-documentation/figure-captions-and-discussions.md.

## 4.8 Integration implementation

Domain services coordinate academic assignment, payment identity, document assessment/release and consultation lifecycle operations. Transactions and offering/slot locks protect tested state changes. Notification handling is checked by regression assertions, while actual external email delivery remains unverified. Integration mappings identify the exact methods and limits of each claim.

Evidence: evidence-index.csv; verify applicable artifact status before final insertion.

## 4.9 Security and privacy controls implemented

The application uses role and ownership checks, CSRF protection, validated input and uploads, private financial files, password hashing, expiring links, session controls, rate limiting and submission replay protection. Searches found no reCAPTCHA in active application paths. Security controls must not be interpreted as exhaustive security assurance; deployment settings were not verified on a production host.

Evidence: evidence-index.csv; verify applicable artifact status before final insertion.

## 4.10 Functional testing results

The fresh default PHPUnit run executed 857 tests with 10619 assertions. 857 passed; 0 failed; 0 errors; 0 skipped. The functional matrix relates exact methods to provisional TC/FR mappings. Cases without established scenario-specific evidence remain unverified. JavaScript execution is reported separately and overlapping test counts are not added together.

Evidence: 02-functional-testing/functional-test-matrix.csv.

## 4.11 Integration testing results

Integration evidence includes independent consultation/document behavior, payment identity and academic/financial preservation assertions. The fourteen-workflow matrix records actual method outcomes and unresolved mappings. Existing real-process concurrency tests are part of the full suite; sequential seat tests alone are not presented as concurrency proof. Browser results are a separate evidence class.

Evidence: 03-integration-testing/integration-test-matrix.csv.

## 4.12 User acceptance testing

Formal User Acceptance Testing was not conducted. No completed UAT forms, participant signatures, institutional acceptance results or operational sign-off are available. Developer regression and browser automation do not substitute for formal UAT.

Evidence: 07-student-evaluation/student-evaluation.md (UAT absence is requester supplied).

## 4.13 Usability evaluation

The supplied student evaluation involved 261 respondents. Reported positive responses were 96.93% for ease of use and 96.17% for ease of booking certificate appointments and enrolling online. Reported means were 4.48 for enrollment information submission, 4.42 for certificate appointment scheduling, 4.44 for payment proof submission, 4.48 for transaction status checking and 4.49 for overall performance and usability. The supplied grand weighted mean was 4.46. The proposed Excellent interpretation requires approved intervals. Part I Question 3 and open-ended frequencies require reconciliation; the date, sampling method and evaluated version remain unconfirmed. Preserve the original instrument wording. These historical certificate-appointment responses cannot be attributed automatically to the latest independent consultation workflow.

Evidence: 07-student-evaluation/student-evaluation.md.

## 4.14 Performance testing

Controlled local read-only workload results, where executed, are reported in performance-report.md with raw k6 summaries. They measure the isolated PHP development server and synthetic database. They do not establish an approved service threshold, authenticated workflow capacity or production capacity. Unexecuted workload levels remain unverified.

Evidence: evidence-index.csv; verify applicable artifact status before final insertion.

## 4.15 Security testing

Security regression results and dependency audit outputs accompany the security matrix. Locked Composer and npm audits reported no advisories on the collection date. Copied assets, external dependencies outside lockfiles and exhaustive penetration testing were outside that result. Unmapped negative cases and operational privacy controls require follow-up.

Evidence: 04-security-testing/security-test-matrix.csv.

## 4.16 Local implementation results

The system and evidence harness were exercised on localhost with synthetic records. Runtime and hardware artifacts identify the environment. No institutional turnover, personnel training, production hosting, recovery rehearsal or operational acceptance was established. The backup procedure requires independent verification rather than trusting an uploaded SQL file.

Evidence: evidence-index.csv; verify applicable artifact status before final insertion.

## 4.17 Requirements compliance and final working RTM

The working RTM preserves FR-01–FR-16, NFR-01–NFR-08, OBJ-01–OBJ-05 and P-01–P-05 identifiers. Approved wording for NFRs, objectives and problems was unavailable and is not invented. FR-07 describes independent document requests and their associated payment/processing records. Consultation requirements refer to independent Registrar services. Compliance cannot be finalized until the manuscript mappings and open evidence items are reconciled.

Evidence: evidence-index.csv; verify applicable artifact status before final insertion.

## 4.18 Achievement of project objectives

Objective achievement must be evaluated against the approved objective statements, which were not available in this collection. The package supplies implementation references, executed test evidence and remaining limitations for that comparison. It does not assign completion percentages or claim all objectives achieved.

Evidence: evidence-index.csv; verify applicable artifact status before final insertion.

## 4.19 Discussion of results and process impact

The implementation separates consultation scheduling from document processing and preserves historical collection identity during supported academic and document workflows. Fresh regression evidence supports the explicit tested behaviors. The student questionnaire supplies historical usability findings with unresolved verification items. No measured reduction in processing time, workload, cost or institutional error rate is available; such organizational effects require a defined comparative study.

Evidence: evidence-index.csv; verify applicable artifact status before final insertion.