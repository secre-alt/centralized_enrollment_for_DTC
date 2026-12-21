# DTC EMS: Chapters 1–5 technical alignment

Prepared 20–21 December 2026, Asia/Manila. Scope: the local working candidate based on `e391ff4b9d9403a8f00519263e78390d4ae6db29`, identified by `candidate.patch` and `candidate-source-sha256.json`. Consult `FINAL-REGRESSION-REPORT.md` for this execution's results. Older repository test totals are historical evidence.

## Chapter 1: problem, objectives and scope

Describe a centralized college enrollment management system with public admission, applicant tracking and examination access; student and alumni self-service; Registrar academic and document processing; Cashier collection verification; and administrative configuration and reporting. The implemented system has six roles: Administrator (`admin`), Registrar, Cashier, Student, Alumni and New Applicant (`new_applicant`). Public visitors are an additional unauthenticated access context.

The local development system is separate from the deployed DTC Nexus instance. This assessment does not establish institutional policy approval, production deployment, formal UAT or measured institutional efficiency gains. Keep approved problem/objective wording and numbering; the manuscript itself was not supplied for text-level reconciliation.

## Chapter 2: literature and policy boundaries

Retain verifiable literature and the approved conceptual framework. This engineering exercise supplies implementation evidence, not new literature, stakeholder interviews or institutional validation. Prerequisite mappings, passing grades, unit caps, overload authority, waivers and refund entitlements require approved school sources; their values cannot be inferred from code structure or CHED source categories alone.

## Chapter 3: methodology, requirements and design

### Iterative and Incremental development

The repository supports describing the implemented engineering work as iterative correction and incremental integration. Existing modules were extended through focused changes, tested and revised while preserving other workflows. The recent commit history records postal-code/sitio enhancements, notification corrections and logging corrections. This iteration reproduces a public admission rendering defect, isolates the Blade compiler cause, applies a small correction, adds a regression test and executes qualification gates. This establishes an actual development/test cycle. It does not prove that every historical increment followed a formally approved research protocol or involved stakeholder acceptance.

Suggested method description: establish the current baseline and requirements; design a bounded increment within the existing architecture; implement and integrate; verify functional, security and interface behavior; review failures; refine; and assess readiness against recorded gates. Cite the commit log and current red/green evidence rather than inventing phase dates, participants or sign-offs.

### Implemented functional requirements and traceability

These descriptive IDs are provisional, not replacements for approved manuscript numbering. `REGRESSION-TEST-MATRIX.csv` records actual executed methods and outcomes; locate the named classes there.

| Requirement | Implemented behavior | Primary implementation | Verification classes |
|---|---|---|---|
| FR-AUTH | Role-based access, login/session controls and account setup | `routes/web.php`, `app/Http/Middleware`, auth controllers | `LoginSecurityRemediationTest`, `AccountSessionSecurityTest`, authenticated role browser test |
| FR-ADM | Validated public application, education/address data and review | Public/Registrar `ApplicationController`, `AdmissionValidation`, `PsgcLocationCatalog` | `AdmissionRequirementsTest`, `ApplicationEducationLevelsTest`, `ApplicationLocationPickerTest` |
| FR-EXAM | Controlled applicant access, booking, staff examination processing and results | `ApplicantExaminationAccessService`, examination controllers/models | `EntranceExaminationWorkflowTest`, `EntranceExaminationSecurityTest`, `EntranceExaminationConcurrencyTest`, examination browser test |
| FR-ENR | Term-specific subject and section selection, review and revisions | Enrollment controllers, offering/replacement services and models | `EnrollmentSubjectReplacementWorkflowTest`, `EnrollmentReplacementConcurrencyTest`, `EnrollmentTransitionConcurrencyTest` |
| FR-PAY | Walk-in recording, manual GCash verification, receipts and full-refund reconciliation | Cashier controllers, `Payment`, `TransactionHistory` | `CashierPaymentFlowTest`, `StudentGcashPaymentTest`, refund/replacement cases |
| FR-DOC | Independent document request, assessment, payment, readiness and release | Document controllers/services, `DocumentPaymentIdentity` | `DocumentAssessmentTest`, `DocumentPaymentReceiptTest`, `WalkInDocumentReleaseTest` |
| FR-APT | Independent consultation booking and attendance lifecycle | Appointment controllers/services and slot models | `AppointmentServiceWorkflowTest`, `ConsultationIntegrityTest`, concurrency cases |
| FR-ACA | Academic records, curriculum, timetable/resources and imports | Registrar academic/import controllers; Admin timetable/program controllers | Academic-record, timetable and import test classes |
| FR-REP | Scoped financial history/report exports and authorized PDFs | `Reports/PaymentReportService`, `TransactionHistory`, PDF controllers | `PaymentReportsTest`, `PersonalPaymentHistoryExportTest`, `PdfDownloadsTest` |
| FR-SUP | Notifications, owned profile and administrative settings/audit/backup interfaces | Notification/profile/settings controllers and services | Notification, profile and settings test classes; backup recovery remains separately qualified |

### Non-functional requirements and limits

| Requirement | Implemented mechanism or verification | Limit on the claim |
|---|---|---|
| Authorization and confidentiality | Server role/ownership checks, scoped queries, private financial responses, authorized downloads | Passing cases do not establish exhaustive security assurance or ASVS conformance |
| Integrity and repeatability | Validation, submission tokens, transactions, row locks, lifecycle versioning and duplicate-command handling | Concurrency tests cover controlled interleavings, not every possible schedule |
| Accessibility and responsiveness | Shared shells/components, focused keyboard checks, responsive browser states and axe scans | Report the actual browser gate outcomes; no whole-site WCAG certification or manual assistive-technology acceptance |
| Maintainability | Existing Laravel layers, small correction, locked dependencies and regression coverage | No new dependency or architecture replacement was needed |
| Performance and recoverability | Existing load-test/backup facilities | No new representative load benchmark, recovery drill or production availability result was established by these regressions |

### BPMN 2.0 TO-BE descriptions

These are process descriptions using BPMN concepts, not institutionally approved diagrams. Use message flows between participants and sequence flows inside pools; use exclusive gateways for decisions, and label unsuccessful paths. Technical validation errors return to the relevant task rather than representing approvals.

1. **Admission and examination.** Applicant pool: start event → complete public application → confirm and submit → receive reference/status access. DTC pool: validate input and one-time submission token → exclusive gateway, valid? Invalid returns correction feedback; valid persists application and notification intent. Registrar lane reviews the application and requests corrections or proceeds through the configured examination/admission rules. Applicant examination access uses the controlled link/session exchange, selects an available eligible session and submits booking. Staff process the examination attempt/results through authorized transitions. The approval/account-provisioning gateway follows the configured admission/examination state; a failed result does not imply admission. End events distinguish pending, revision required, rejected and approved/account activation states.
2. **Enrollment and payment.** Student lane selects an eligible term/load; system validates curriculum identity, directed equivalencies, schedules, active offerings and capacity. Gateway: complete assignable load? If unavailable, preserve the pending hold for Registrar assignment; do not invent a reservation expiry. Cashier lane records walk-in collection or manually verifies uploaded GCash proof. Registrar reviews the paid enrollment. Approval retains the enrollment's own school year/semester. A returned paid enrollment stays attached to its original verified payment and enters the existing revision/consent flow. Refund requests proceed to separate Cashier reconciliation; a request is not a completed external refund.
3. **Independent document request.** Student/alumni submits an owned request → Registrar assesses purpose, requirements and applicable fee → gateway, payment required? Cashier verifies payment when required; the free branch follows recorded assessment → Registrar prepares and marks ready → records walk-in handover/release. New document requests do not require a consultation appointment. Historical appointment/document/payment links remain available for reconciliation.
4. **Independent consultation.** Student/alumni chooses an eligible active service and available slot → system validates capacity and command identity → pending request → Registrar confirms/rejects or manages permitted rescheduling/cancellation → check-in → completion/no-show according to allowed transitions. Gateway failures preserve the existing reservation where required. Consultations and document requests remain separate processes.
5. **Financial reporting.** Authorized staff selects filters → system scopes records and distinguishes original collections from separately confirmed refunds → present totals/history → gateway, authorized export/download? Generate the permitted report/receipt/PDF or deny access. Portal users remain restricted to owned records even with secondary staff roles.

### Architecture and physical data model

```mermaid
flowchart LR
    B[Public and six-role browser interfaces] --> R[Laravel routes and middleware]
    R --> C[Controllers and request validation]
    C --> S[Domain services and authorization]
    S --> E[Eloquent models and transactions]
    E --> D[(Configured MySQL application database)]
    C --> V[Blade / AdminLTE / shared CSS and JavaScript]
    V --> B
    C --> P[Dompdf downloads and private files]
    S --> N[Notifications / queued delivery intent]
    S -. external manual activity .-> G[GCash transfer and Cashier reconciliation]
```

Qualification used the isolated `dtc_testing` database; the diagram describes application layers and does not establish the deployed configuration. Use the installed runtime versions in `FINAL-SYSTEM-BASELINE.json`; do not repeat the older Laravel 9/PHP 8.0 repository guidance as the current stack. `schema.json` is the freshly migrated testing schema, with physical tables, columns and foreign keys; `PHYSICAL-ERD.mmd` is derived from those actual keys. The schema contains no operational record export. JSON selections, directed equivalency semantics and polymorphic role associations must be described separately from database-enforced foreign keys. Existing older ERD images are historical until compared with this schema.

Core relationships include optional application-to-user links; user-owned enrollments, appointments and document requests; program curriculum subjects; term offerings; enrollment-to-curriculum/offering assignments; enrollment payments; replacement requests/items; directed subject equivalencies; admission cases, examination sessions/bookings/attempts/events; document payment proofs; and audit/lifecycle history. Consult the complete physical metadata for nullable keys, deletion rules and legacy links rather than assuming a one-to-one relationship.

### Security implementations

The source implements password hashing, session controls, CSRF middleware, throttling, signed or controlled access links, server-side roles/permissions/ownership, escaped Blade text, upload validation, private file access and replay/duplicate protections. Admission location JSON retains Blade's `JSON_HEX_TAG`, `JSON_HEX_APOS`, `JSON_HEX_AMP` and `JSON_HEX_QUOT` encoding. This iteration adds explicit HTTP/JSON/script-escaping coverage. Global browser security headers, complete logging/audit coverage, institution-approved MFA/recovery and operational deployment controls remain subject to the existing findings register. No active reCAPTCHA, automatic external GCash refund or automatic name-based subject equivalency should be claimed.

## Chapter 4: results and evidence

Insert current results from `FINAL-REGRESSION-REPORT.md` and the method-level CSV, including failed, skipped and unexecuted gates. Keep PHPUnit, JavaScript, browser states and assertion counts separate; overlapping focused/full runs are not additional unique coverage. State that authenticated automation uses real Laravel HTTP pages and synthetic accounts on a disposable local database. Standalone modal fixtures are a different evidence class.

The **20 October 2026 evaluation of 261 students concerns the earlier deployed system**, as specified by the requester. It is not validation of this December local candidate. Retain that date/version boundary in tables, discussion and conclusions. This work supplies no new survey responses, institution-approved interpretation scale, formal UAT, stakeholder signature or production deployment evidence.

## Chapter 5: conclusions and recommendations

Conclude only to the extent of implemented behavior and completed verification. The admission rendering regression is a technical correction; readiness follows the explicit verdict in `SYSTEM-FREEZE-ASSESSMENT.md`. A technical local freeze is separate from institutional acceptance and production approval.

Recommend resolving unclosed local security/recovery findings, reconciling historical operational data under approved policy, qualifying the intended runtime and deployment configuration, completing recovery and representative performance exercises, conducting manual accessibility and institutional UAT, and reconciling approved requirements/figure numbering with the actual manuscript. Do not assert that a regression pass alone satisfies those activities.
