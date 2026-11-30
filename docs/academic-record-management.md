# Academic record management and imports

The Registrar and Admin role group can manage academic-only student/alumni records at `/registrar/students` and upload CSV files at `/registrar/imports`. Academic records do not create, activate, or link portal accounts. Existing linked profiles remain linked; existing records are matched by student number and skipped rather than overwritten.

## Record detail layout

The existing record detail page shows academic details beside portal-account status on desktop and stacks them on mobile. The header includes the record name/number and Edit record / Back to records actions. Enrollment and document-request histories remain visible with explicit empty messages. History tables reuse shared status badges and responsive table styling. Existing provisioning, invitation confirmations and Registrar/Admin access rules are retained.

## Editing existing records

The record header offers **Download summary PDF** to Registrar/Admin users. It exports the stored institutional name, student number, official profile program, profile year level, first enrollment school year and academic/graduation status. It does not infer a current term, curriculum completion or grades, and is explicitly not an official transcript, grade certification or graduation clearance. The response is private/no-store and does not update records or invitations.

The edit heading, form cards and actions use the shared page container width and gutters. Record-type choices and form fields share the same column gap. Back to record and Cancel return to the existing record; creation still returns to the selected record list. Program and status align in two columns on desktop and stack on narrow screens.

For linked legacy profiles, missing structured name parts are offered from the latest approved application without overwriting existing parts or splitting the portal full name. These defaults are persisted only when saved. Missing first/last names on legacy linked profiles may remain blank so unrelated corrections are not blocked; populated names and new academic-only records still require first/last names. Newly enrollment-created profiles copy structured names from the approved application. Academic-name edits do not rename the portal account.

Linked contact email and academic status are read-only in this form, with existing server restrictions retained. Graduation uses the established promotion workflow. The portal email is shown separately for reference. Profile year level is labeled explicitly: saving it does not revise enrollment year level, which the overview prefers when available. A populated linked original enrollment school year cannot be overwritten through this endpoint; academic-only records retain their existing correction behavior. Update audits include changed fields with before/after values within the same transaction.

Automated checks: `php vendor/phpunit/phpunit/phpunit --filter=AcademicRecordManagementTest --no-coverage`, `node --test tests/js/academic-record-form.test.cjs`, and `node tests/browser/academic-record-edit.cjs` (run PHP first to render its disposable Blade fixture). The browser fixture retains the full page shell and local stylesheet order, checking shared-container edges, corresponding columns, protected controls and clickable Save clearance above the fixed footer at 320/768/1280/1600px in light/dark modes. Startup scripts, remote fonts and images are omitted and the startup preloader is removed to inspect the settled layout; this does not replace authenticated institutional acceptance.

## Alumni promotion review

The Students directory's Alumni promotion filter uses **For review** rather than claiming graduation eligibility. It selects linked accounts with the student role, no alumni role, a non-alumni profile and at least one approved, paid enrollment. Review promotion opens the newest enrollment matching those conditions; it is not restricted to the configured current term. School year in this directory filters the profile's original enrollment year, not the candidate enrollment term.

The promotion endpoint rechecks these conditions under user/profile/enrollment locks. It requires the existing profile, swaps only the student role to alumni while preserving unrelated roles, records graduation year/status and an actor-linked before/after audit in one transaction, and sends the notification after commit. Repeated promotion is rejected. Original enrollment/payment records are not rewritten.

An approved, paid enrollment is only a technical prerequisite for the existing Registrar review workflow. Curriculum completion, grades, clearance and institutional graduation requirements are not configured eligibility rules; the Registrar must verify them before confirming promotion. The system does not infer readiness from year level, payment or subject names.

The directory filters use responsive columns with aligned 44px controls and a separate Apply/Clear row. `node tests/browser/registrar-record-filters.cjs` uses full Blade shell fixtures generated by `RegistrarWorkspaceLayoutTest` and checks students/alumni layouts at four widths in light/dark modes. It does not establish live authenticated acceptance.

### Promotion review presentation and return navigation

Review promotion opens the existing enrollment show route with `promotion=1`; normal enrollment review retains its existing presentation. The promotion context highlights Students & Alumni, leads with student number and the profile's official program, and puts graduation review and its year field before collapsed supporting enrollment details. The supporting section names the enrollment's own term and explains that its selected subjects do not assess curriculum completion.

The directory calls filtered results review candidates, shows Graduation year only on the Alumni tab, and labels the original-year filter First enrollment year. Back to candidates and Cancel preserve the allowlisted search/filter/page values. Return routes are generated locally; arbitrary return URLs and nested values are ignored. Per-tab browser storage restores scroll and keyboard focus when returning; if the promoted record has disappeared, focus returns to the result count. Navigation still works when storage is unavailable.

Review promotion validates the required year before opening the shared DTC confirmation. The confirmation includes the selected year and explains the portal-role consequence. Cancel retains the selection; submission disables the trigger and prevents a second POST, with normal server error re-rendering and back/forward-cache restoration. Successful promotion opens the existing alumni academic record with its graduation year, actual alumni portal role and Back to candidates link. No automatic academic eligibility assessment was added.

Verification commands: `php vendor/phpunit/phpunit/phpunit --filter='PromotionReviewFlowTest|PromoteToAlumniTest|AcademicRecordManagementTest|RegistrarWorkspaceLayoutTest' --no-coverage`, followed by `node tests/browser/promotion-review.cjs`. The browser check uses rendered Admin and Registrar fixtures, not live authenticated sessions. Shared confirmation checks and the source inventory remain required when changing the confirmation path.

## Import format and limits

The import center provides header-only CSV templates. Student rows use `Student ID no., First Name, Middle Name, Last Name, Suffix, Email, Program, Year Level, School Year`. Alumni rows use `Student ID no., First Name, Middle Name, Last Name, Suffix, Email, Program Completed, Graduation Year, Graduation Date`. Student ID no. and first/last names are required. Program must exactly identify one existing program when provided. School year is `YYYY-YYYY`; graduation date is `YYYY-MM-DD`.

Uploads default to 5 MB and 1,000 data rows and are kept on the private local disk under `storage/app/private/academic-imports`. Set `ACADEMIC_IMPORT_MAX_KB`, `ACADEMIC_IMPORT_MAX_ROWS`, and `ACADEMIC_IMPORT_PREVIEW_TTL_HOURS` in the runtime environment to change those limits. Preview data defaults to 24 hours. Configure Laravel's scheduler on the host to run `php artisan schedule:run` every minute so `academic-imports:cleanup` removes expired upload and report files. A confirmed import keeps only a row-number/error report; it deletes the source file. The report route remains behind the Registrar/Admin middleware.

XLSX is deliberately rejected because the installed Composer dependencies do not include a spreadsheet reader compatible with this project. CSV values are parsed as text; formulas/macros are not executed. No additional package or framework upgrade was introduced.

## Schema and rollback

Migration `2026_10_20_000002_create_academic_record_management_tables` makes `student_profiles.user_id` nullable and changes its foreign key to `ON DELETE SET NULL`, allowing historical academic records to survive account deletion. It adds optional identity/contact/academic fields and indexes for academic status and graduation year. Student ID no. remains uniquely constrained. `academic_import_batches` stores references, counts, source hashes, private file paths, status, timestamps, and the initiating account; it does not store raw row values.

The migration's `down()` refuses to run while import history, account-free records, or populated new academic fields exist. Archive required import history and academic-only data before intentionally removing this feature. It does not delete or transform payments, applications, enrollment transactions, certificate requests, or portal accounts.
