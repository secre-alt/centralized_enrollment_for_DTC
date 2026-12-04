# DTC EMS repository guidance

## Scope and working practices

This is the existing Danao Technological College Enrollment Management System. Preserve its working Student, Registrar, Cashier, Admin, applicant and alumni flows.

- Inspect `git status`, relevant code, migrations, routes, views and tests before editing. Preserve unrelated local modifications, including untracked files.
- Make focused changes using existing architecture and naming. Do not replace modules, add dependencies or introduce new workflow pages without a concrete need.
- Treat requests to design, mock up, preview, or discuss a UI as design-only. Present a proposal or mockup first without changing application code. Implement only when the user explicitly requests implementation; a request such as "can you design a bottom nav?" does not authorize implementation.
- Do not stage, commit, push, reset, discard changes, delete operational data or run destructive seeders unless explicitly authorized.
- Proceed with authorized inspection, reversible implementation and verification without repeatedly requesting permission. Ask for missing business decisions only when they affect correctness; continue independent work.
- Do not spawn sub-agents unless the user explicitly requests delegation or parallel agent work.
- At the start of every requested change, recommend a currently available model and reasoning effort suited to the task, with one brief reason. Use current official model guidance when the recommendation may have changed; distinguish a recommended model from one actually available in the user's picker. Continue authorized work without waiting for a model switch unless the user asks to pause.

## Stack and implementation conventions

- Laravel 9, PHP compatible with `composer.json` (currently `^8.0.2`), MySQL, Blade, AdminLTE and Spatie roles/permissions.
- Reuse controllers under `app/Http/Controllers`, domain services under `app/Services`, Eloquent models, existing request validation and `routes/web.php` route groups.
- Reuse shared Blade components, responsive styles, notifications and existing portal navigation. Assets include directly served files in `public/css` and `public/js`; inspect whether a change actually uses Vite before rebuilding.
- For active, selected and checked UI states, use the applicable shared DTC color token (such as `--dtc-primary` or a local token derived from it) rather than hard-coded page-specific colors. Preserve accessible contrast and verify the rendered state in a focused UI check when practical.
- Use additive migrations for schema changes. Preserve historical records and avoid guessing ambiguous backfills.
- Read the configured academic year and semester from existing settings. Preserve the distinction between an enrollment's own term and the currently configured term. Use Asia/Manila for user-facing academic/payment dates, following existing storage conventions.
- Render untrusted text with escaped Blade expressions or DOM text APIs. Enforce permissions, ownership, eligibility and state transitions on the server; client-side controls are supplementary.

## UI alignment and layout verification

- For long Instructor/Room lists in timetable modals, reuse `public/js/timetable-picker.js` with `data-timetable-picker`; retain the original select for submission. Verify the opened list, not only the closed control: bounded height, viewport edges, scrolling, search, keyboard selection, Escape, focus, dynamic labels and light/dark behavior. Run `node tests/browser/timetable-dropdown.cjs` when changing these pickers. Do not try to constrain native select popup height using CSS on the select or option elements.

- Place list search and filter controls outside and immediately above the results card, using the shared DTC search toolbar and collapsible filter panel where applicable. Keep search, filter state, reset and pagination consistent with existing list pages.
- Match new and updated record tables to the existing portal table pattern: use semantic table headers and cells, shared DTC status badges and action controls, aligned columns, and the applicable responsive table treatment. Keep expandable record forms accessible and verify light/dark layouts at mobile, tablet and desktop widths.
- Use the shared page container, gutters and layout tokens in `public/css/dtc-layout.css`. Align page headings, navigation actions, cards and form actions to that container; do not add a page-specific width cap unless the requested design calls for a narrower form.
- Standalone detail, profile and account-edit pages must fill the shared container by default. Do not center the entire page in a partial-width Bootstrap column or add an inline `max-width`. Preserve purposeful content/sidebar grids; their combined outer edges must align with the shared container. Use `dtc-page-header` for heading/action rows that must stack on mobile.
- On detail and edit pages, use the existing back-button pattern (left arrow and a clear “Back to …” destination) linking to the relevant list; avoid redundant links to the page already being viewed.
- When reusing modal content on a standalone page, remove modal-only close/dismiss controls and modal height/scroll limits from the standalone presentation. Use the existing `dtc-review-standalone` styles for review/payment content, keeping real modals unchanged. Trace routes and controller responses before claiming a template change affects a live page; unused fallback templates are not live-flow evidence.
- Keep corresponding columns aligned across sections, including record-type options and form fields. Use consistent column gaps, card padding, label spacing and control heights; check row alignment when helper text or validation errors appear.
- Separate peer buttons and filter links with an 8px gap using the existing `u-gap-8` utility and a wrapping flex container. Use the shared 16px/24px spacing scale between control groups and sections; avoid individual button margins or arbitrary spacers. Reserve Bootstrap `btn-group` for an explicitly requested joined segmented control. Preserve each separate button's rounded corners, visible focus state and shared DTC selected color; expose the selected destination with `aria-current`. Check gaps and wrapping at mobile, tablet and desktop widths in both themes.
- Verify UI changes in the full rendered page shell with the actual stylesheet order, navbar, sidebar and footer. Comparing an isolated heading only with its own form is insufficient: compare both edges against their shared parent container, check horizontal overflow, and scroll to the end to confirm the final controls can clear a fixed footer and remain clickable.
- For layout changes, run focused browser checks at narrow mobile, tablet and desktop widths in light/dark modes; include the reported viewport or browser zoom when relevant. Inspect screenshots as well as geometry assertions. State whether evidence comes from a rendered fixture or a live authenticated page, and do not claim live or cross-role acceptance from a fixture alone.

## Confirmation dialogs

- Reuse `<x-dtc.confirm-modal />`, `public/css/confirmation-dialogs.css` and `window.dtcConfirm` in `public/js/dtc-feedback.js` for every confirmation on public pages and authenticated portals. Do not add page-specific confirmation markup, geometry, button sizing or CSS overrides.
- Keep dialog sizing and actions consistent: the shared component owns the 400px maximum width, 12px radius, 24px padding, equal action columns, 44px minimum action height, narrow-screen stacking, dark-mode treatment and reduced-motion behavior.
- Use only the supported tones: `neutral`, `success`, `warning`, `danger` and `info` (`informational` remains a legacy alias). Choose the tone for the consequence; keep payment, refund, permanent-deletion and academic warnings explicit.
- Write titles and action labels in sentence case. Prefer a concise specific primary action such as Delete, Approve, Reject, Submit, Reset, Remove, Verify or Record. Preserve meaningful exceptions where the alternatives clarify the outcome, including Keep appointment / Cancel appointment, Save photo, Mark no-show, Create backup and appointment Confirm.
- Use a message for the affected record and consequence. Do not repeat the title or replace an action-specific warning with a generic confirmation. Insert dynamic dialog text with the component/controller DOM-text paths, never HTML.
- Preserve native validation, asynchronous loading, duplicate-submission prevention and failure handling. Promise-returning actions must remain busy until they settle; failures must restore the action and announce the error.
- Preserve accessible behavior: the dialog needs its existing ARIA labels, focus trap, background inerting, Escape behavior, and focus restoration. A nested confirmation must restore focus to its visible underlying modal or trigger.
- Reuse the shared preview flow for profile-photo confirmation; cancellation must clear the preview and not upload the photo. Do not reintroduce a separate avatar confirmation modal.
- When changing confirmation behavior or styling, update the source inventory and run the relevant checks: `node tests/browser/confirmation-inventory.cjs`, `node tests/browser/portal-modals.cjs`, `node tests/browser/confirmation-dialogs.cjs`, relevant `node --test tests/js/*.test.cjs`, and role browser checks when a real portal flow is affected. Do not claim cross-role consistency without browser evidence for the changed scope.

## References

Read the relevant documents before changing their workflows:

- `docs/paid-enrollment-subject-replacement-plan.md`
- `docs/enrollment-workflow-acceptance.md`
- `docs/payment-history-enhancements.md`
- `docs/payment-reports.md`
- `docs/personal-payment-history-exports.md`

Treat these as implementation context, not evidence that every acceptance requirement is complete. Verify the actual code. Resolve conflicts with the user's current specification explicitly and update documentation when behavior changes.

## Academic workflow invariants

- A returned paid enrollment remains attached to its original verified payments. Subject replacement is not automatic rejection, cancellation or refund.
- Reuse the existing enrollment and revision records. Preserve unaffected selections and the student's official `program_id`; a class's hosting program is a separate concept.
- `subject_ids` retains curriculum identity. Section assignments map those subjects to actual offerings. Equivalencies are directed, explicitly approved records; similar names or matching units alone do not establish equivalency.
- Approved historical enrollments are immutable through the ordinary revision endpoints.
- Validate the complete final load: subject identity, directed equivalency, credits, duplicates, schedules, term, section activity and capacity. Reject the recorded unavailable section even in a crafted POST.
- Calculate Regular/Irregular status from all current assignments and equivalencies plus the preserved baseline. A section change alone does not imply Irregular, and revising one subject must not clear treatment required by another.
- Capacity belongs to an offering. Follow the documented pending/approved occupancy rule; exclude inactive academic states. Missing capacity or unknown active section assignments must not imply available seats.
- Serialize critical seat changes with transactions and offering locks. Count current committed occupancy after acquiring the lock; an earlier MySQL repeatable-read snapshot can overbook a section. Preserve bounded deadlock retries and keep notifications outside retried transactions where appropriate.
- Retain revision actors, reasons, original/new choices, timestamps and state history. Guard repeated and conflicting submissions; require explicit student revision/refund confirmation.

## Payments, refunds and access

- Never delete, rewrite or downgrade an original verified payment, receipt, GCash verification or Cashier audit record to implement an academic revision.
- A valid fixed-fee revision does not create another payment or revenue collection. Keep financial refund status separate from academic enrollment status.
- Reuse existing Cashier reconciliation. Pending refunds are not completed refunds. Do not issue, simulate or automatically confirm external GCash refunds.
- The current reconciliation path supports an exact full refund with a required reference and recorded confirmer/time. Do not invent partial-refund, denial or adjustment rules. Extend financial behavior only against approved policy and preserve duplicate/over-refund protections.
- Apply ownership to every portal enrollment, revision, payment, export and receipt endpoint. Secondary staff roles must never widen a portal request to other users' financial records.
- Reuse `DocumentPaymentIdentity` for mirrored document/bundle identity and `TransactionHistory` for scoped history. Do not introduce fuzzy/global reference deduplication or duplicate child receipts.
- Monetary totals should use integer centavos from stored decimal values. Keep refunded original collections distinct from separately confirmed refunds. Preserve private/no-store behavior for financial responses.

## Institutional policy boundaries

Use the authorities identified by the user: approved curricula/catalogs and Registrar rules for prerequisites; school academic-load rules and applicable CHED program standards for unit limits/overloads; enrollment, leave, withdrawal and scholarship policies for reduced load/deferral; published school refund schedules and applicable rules for refunds.

These source categories do not supply actual prerequisite mappings, passing grades, unit caps, waiver authority, refund percentages or effective dates. Do not infer those values or claim automated enforcement where no approved rules are configured. Implement clearly supported behavior, expose accurate limitations, and document the decision needed. Do not invent seat-expiry durations, refund entitlements or equivalency permissions.

## Verification and database safety

- PHPUnit is configured in `phpunit.xml` to use MySQL database `dtc_testing`. Verify that configuration before database tests or fixture scripts. Never point tests, `migrate:fresh`, rollback or destructive fixtures at the operational database.
- Run database suites sequentially when they share `dtc_testing`. Independent concurrency-test workers are intentional; do not run another database suite alongside them.
- Run focused tests during implementation. For changes spanning enrollment, payments, shared services or authorization, run the full suite before claiming regression acceptance. Record baseline failures separately from new failures.
- Test critical behavior: ownership and role boundaries, invalid transitions, multiple affected subjects, repeated revisions, rollback, payment preservation, refund state, schedule/capacity checks and duplicate submissions.
- A sequential last-seat test does not establish concurrency safety. Preserve the actual two-process MySQL test and its proof that both workers wait on the offering lock.
- Use targeted formatting and syntax checks; avoid formatting unrelated files. Do not run destructive migrations against the main application merely to verify a change.

Common commands, from the repository root:

```text
php vendor/phpunit/phpunit/phpunit --filter=EnrollmentSubjectReplacementWorkflowTest --no-coverage
php vendor/phpunit/phpunit/phpunit --filter=EnrollmentReplacementConcurrencyTest --no-coverage
php vendor/phpunit/phpunit/phpunit --no-coverage
php vendor/bin/pint path/to/changed.php
php -l path/to/changed.php
node --check public/js/enrollment-revision.js
node tests/browser/enrollment-revision.cjs
git diff --check
```

The Edge browser fixture uses disposable local HTML and supports `EDGE_BINARY`. It checks revision JavaScript, not every authenticated portal. Report browser/environment limitations honestly; do not substitute fixture success for manual role acceptance. The per-role checklist is in `docs/enrollment-workflow-acceptance.md`.

## Delivery

Report the actual behavior changed, relevant files, migrations/commands required, tests run and their outcomes, and remaining policy or environment limits. Distinguish implemented functionality, automated verification and unperformed manual checks. Do not claim full-spec completion from a passing targeted suite, and do not present historical test counts as current results.
