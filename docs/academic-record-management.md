# Academic record management and imports

The Registrar and Admin role group can manage academic-only student/alumni records at `/registrar/students` and upload CSV files at `/registrar/imports`. Academic records do not create, activate, or link portal accounts. Existing linked profiles remain linked; existing records are matched by student number and skipped rather than overwritten.

## Record detail layout

The existing record detail page shows academic details beside portal-account status on desktop and stacks them on mobile. The header includes the record name/number and Edit record / Back to records actions. Enrollment and document-request histories remain visible with explicit empty messages. History tables reuse shared status badges and responsive table styling. Existing provisioning, invitation confirmations and Registrar/Admin access rules are retained.

## Editing existing records

The edit heading, form cards and actions use the shared page container width and gutters. Record-type choices and form fields share the same column gap. Back to record and Cancel return to the existing record; creation still returns to the selected record list. Program and status align in two columns on desktop and stack on narrow screens.

For linked legacy profiles, missing structured name parts are offered from the latest approved application without overwriting existing parts or splitting the portal full name. These defaults are persisted only when saved. Missing first/last names on legacy linked profiles may remain blank so unrelated corrections are not blocked; populated names and new academic-only records still require first/last names. Newly enrollment-created profiles copy structured names from the approved application. Academic-name edits do not rename the portal account.

Linked contact email and academic status are read-only in this form, with existing server restrictions retained. Graduation uses the established promotion workflow. The portal email is shown separately for reference. Profile year level is labeled explicitly: saving it does not revise enrollment year level, which the overview prefers when available. A populated linked original enrollment school year cannot be overwritten through this endpoint; academic-only records retain their existing correction behavior. Update audits include changed fields with before/after values within the same transaction.

Automated checks: `php vendor/phpunit/phpunit/phpunit --filter=AcademicRecordManagementTest --no-coverage`, `node --test tests/js/academic-record-form.test.cjs`, and `node tests/browser/academic-record-edit.cjs` (run PHP first to render its disposable Blade fixture). The browser fixture retains the full page shell and local stylesheet order, checking shared-container edges, corresponding columns, protected controls and clickable Save clearance above the fixed footer at 320/768/1280/1600px in light/dark modes. Startup scripts, remote fonts and images are omitted and the startup preloader is removed to inspect the settled layout; this does not replace authenticated institutional acceptance.

## Import format and limits

The import center provides header-only CSV templates. Student rows use `Student ID no., First Name, Middle Name, Last Name, Suffix, Email, Program, Year Level, School Year`. Alumni rows use `Student ID no., First Name, Middle Name, Last Name, Suffix, Email, Program Completed, Graduation Year, Graduation Date`. Student ID no. and first/last names are required. Program must exactly identify one existing program when provided. School year is `YYYY-YYYY`; graduation date is `YYYY-MM-DD`.

Uploads default to 5 MB and 1,000 data rows and are kept on the private local disk under `storage/app/private/academic-imports`. Set `ACADEMIC_IMPORT_MAX_KB`, `ACADEMIC_IMPORT_MAX_ROWS`, and `ACADEMIC_IMPORT_PREVIEW_TTL_HOURS` in the runtime environment to change those limits. Preview data defaults to 24 hours. Configure Laravel's scheduler on the host to run `php artisan schedule:run` every minute so `academic-imports:cleanup` removes expired upload and report files. A confirmed import keeps only a row-number/error report; it deletes the source file. The report route remains behind the Registrar/Admin middleware.

XLSX is deliberately rejected because the installed Composer dependencies do not include a spreadsheet reader compatible with this project. CSV values are parsed as text; formulas/macros are not executed. No additional package or framework upgrade was introduced.

## Schema and rollback

Migration `2026_10_20_000002_create_academic_record_management_tables` makes `student_profiles.user_id` nullable and changes its foreign key to `ON DELETE SET NULL`, allowing historical academic records to survive account deletion. It adds optional identity/contact/academic fields and indexes for academic status and graduation year. Student ID no. remains uniquely constrained. `academic_import_batches` stores references, counts, source hashes, private file paths, status, timestamps, and the initiating account; it does not store raw row values.

The migration's `down()` refuses to run while import history, account-free records, or populated new academic fields exist. Archive required import history and academic-only data before intentionally removing this feature. It does not delete or transform payments, applications, enrollment transactions, certificate requests, or portal accounts.
