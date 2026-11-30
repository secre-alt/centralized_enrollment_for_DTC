# DTC EMS confirmation dialog standardization

Date: November 29, 2026, Asia/Manila.

Public pages and authenticated portals now share the existing `x-dtc.confirm-modal` Blade component, `public/css/confirmation-dialogs.css`, and the `window.dtcConfirm` controller in `public/js/dtc-feedback.js`. The dashboard photo preview also uses this component. This work changes confirmation presentation and client interaction only. Controllers, authorization, routes, database schema, payment calculations and academic state transitions were not changed.

## Inventory and resolved differences

The source inventory covers declarative `data-dtc-confirm` controls, runtime logo/favicon attributes, automatic DELETE-form confirmations, legacy `data-confirm` handling, programmatic callers and photo previews. It contains 42 entry points before and after consolidation. Entry points include shared handlers and hidden form targets; this is not a claim of 42 distinct visible dialogs. The existing 42 browser fixtures are a separate count.

See [the complete inventory](confirmation-dialog-inventory.md). Machine-readable source snapshots and before/after inventory JSON are retained in `storage/framework/testing/confirmation-standardization/`.

| Inconsistency | Resolution |
| --- | --- |
| Public styling differed from authenticated portal overrides | Both layouts load the same confirmation stylesheet after their page and framework styles |
| Multiple generations of confirmation rules in `dtc-theme.css` | Removed obsolete confirmation and avatar-confirmation blocks |
| Portal, profile and application wizard maintained separate confirmation rules | Removed those rules, including the wizard's 46px button minimum and unused submit-confirmation styles |
| Global focus styling produced a second button ring on public pages | The shared stylesheet owns the visible outline and suppresses the competing shadow |
| Cached scripts could refer to the old photo-confirmation markup | Applied the existing filemtime version pattern to feedback and dashboard-avatar script references in both layouts and every dashboard |
| Dashboard photo confirmation used a separate Bootstrap modal | Shared component accepts the cropped preview and preserves the crop/upload workflow and cleanup |
| Warning silently became neutral; info lacked confirmation support | Neutral, success, warning, danger and info have distinct icons and semantic styling; `informational` aliases `info` |
| CDN failures left confirmation icons empty | The shared Blade component contains inline SVG glyphs; confirmation icons no longer need Lucide or a network request |
| Labels repeated the title or used title case | Shortened Delete, Remove, Return, Reject, Record and Reset labels; normalized Log out, photo-removal translations and alumni title |
| Repeated questions and descriptions | Removed repeated questions from appointment, media, program, subject and backup confirmation descriptions, retaining the consequences and permanent-deletion warnings |
| Promise-returning actions closed immediately | Dialog remains busy until settlement; repeated clicks and dismissal are blocked while pending; failures restore the action and show an alert |
| Close timers could hide a quickly reopened dialog | Clear the previous timer and guard deferred visibility changes |
| Keyboard access relied mainly on Tab boundaries | Background regions become inert, focus stays inside the dialog, Escape respects pending actions, and dismissal restores the opener or underlying modal |

## Shared component contract

Include `<x-dtc.confirm-modal />` once per layout. The public layout and `adminlte::page` already do this. Keep confirmation geometry in `confirmation-dialogs.css`; general task/review modal styling remains in `portal-modals.css`.

Existing declarative attributes remain supported: `data-dtc-confirm-title`, `-message`, `-subject`, `-ok`, `-cancel`, `-tone`, `-form` and `-href`. `data-dtc-confirm-type` remains a legacy tone alias. The programmatic `dtcConfirm.open(options)` API retains `title`, `message`, `subject`, `okLabel`, `cancelLabel`, `tone`, `trigger` and `onConfirm`.

`onConfirm` may return a promise. During settlement, the dialog exposes `aria-busy`, disables both actions, shows “Processing…” and blocks duplicate clicks. A rejection restores the action and announces an inline error. Laravel 422 responses retain their first validation message. Existing caller-specific asynchronous handling continues to run. Synchronous navigation/form callbacks retain their existing submission paths.

Photo confirmation uses `previewSrc` and `onClose` to show the cropped image and release its object URL. No photo is uploaded by cancellation. Supported built-in icon names are `help-circle`, `check-circle`, `alert-triangle`, `x-circle` and `info`; unknown icon names fall back to the tone glyph.

Text uses DOM text nodes, including names inserted into `{subject}`. No confirmation message or backend error is inserted as HTML. Existing native form validation runs before a declarative dialog opens. Client controls supplement the unchanged server validation and integrity checks.

## Design tokens and conventions

| Property | Standard |
| --- | --- |
| Maximum width | 400px; 16px outer margins on narrow screens |
| Corners | `--dtc-radius-lg`, currently 12px |
| Content padding | 24px |
| Tone icon | 32px container, 18px SVG; 16px below |
| Typography | Existing Poppins family; heading 18px/1.4, body 14px/1.6, actions 14px/20px |
| Action layout | Equal grid columns, stretched to matching heights, 8px gap, 24px above |
| Minimum action height | 44px |
| Very narrow screens | At 360px and below, equal-height stacked actions in DOM/keyboard order |
| Neutral, success and info primary action | Nexus `--dtc-primary` / `--dtc-primary-hover`, white text |
| Warning action | Nexus gold `--dtc-accent`, dark text for contrast |
| Destructive action | Dark red `#b91c1c`, white text; hover `#991b1b` |
| Surfaces and text | Existing `--dtc-surface`, `--dtc-surface-soft`, `--dtc-text`, `--dtc-text-secondary`, `--dtc-border` |
| Dark theme | Existing theme tokens plus contrasting tone icon colors; no card shadow |
| Motion | Reduced-motion preference disables dialog transitions |

Use sentence case and a question for a decision title. Preserve proper names and abbreviations such as GCash. Put the affected record and important consequence in the message; use a concise action verb on the primary button. Do not shorten away payment verification, refund reconciliation, permanent deletion or academic consequences.

Intentional exceptions are **Keep appointment / Cancel appointment**, **Save photo**, **Mark no-show**, **Create backup**, and the appointment **Confirm** action. Cash collection uses **Record** because its purpose is to record received funds. Names, references and essential warnings remain in their existing workflows.

## Verification

Verification results are recorded below after the final runs. The original broad PHP run was interrupted before completion and is not a baseline pass. Earlier browser failures are retained separately: the test initially did not open the account menu, used the wrong advising URL, and then omitted the appointments-history query parameter. The nested-modal keyboard fixture also initially lacked the display state of an open Bootstrap modal. Assertions were retained while correcting these test setups.

| Check | Result |
| --- | --- |
| Existing 42 modal fixtures | Passed after moving photo preview to the shared component |
| Extended public/portal fixtures | Passed 12 surface/theme/viewport combinations and 72 tone-input checks, including inline glyphs, axe contrast/name checks, long labels, loading, validation, nested focus restoration, preview cleanup and reduced motion |
| JavaScript suites | 103 tests passed, including native cropped-file transfer before preview cleanup and cancellation without upload |
| Authenticated and public browser checks | Passed 84 actual dialog/theme/viewport checks; PHP harness passed 1 test and 13 assertions |
| Toast regressions | Four toast variants and incoming updates passed in both themes at 320px/768px; perimeter countdown, hidden-dialog behavior, dismissal and reduced-motion checks passed |
| PHPUnit | Passed 830 tests and 10,210 assertions in the full suite (23m 58s) |
| Syntax and whitespace | PHP/JavaScript syntax and diff whitespace passed; Pint reports the same pre-existing fixer categories as untouched baseline copies |

Commands:

```text
node tests/browser/confirmation-inventory.cjs
node tests/browser/portal-modals.cjs
node tests/browser/confirmation-dialogs.cjs
node --test tests/js/*.test.cjs
php vendor/phpunit/phpunit/phpunit tests/browser/AdmissionEnrollmentBrowserTest.php --filter=confirmations --no-coverage
php vendor/phpunit/phpunit/phpunit --no-coverage
```

PHPUnit forces MySQL `dtc_testing`; the browser harness additionally verifies the actual database name, uses real HTTP login and application routes, and resets only that disposable database. Database suites run sequentially. Destructive dialog actions are opened and cancelled in the role check; no external payment/refund is performed.

## Screenshot evidence

Representative fixture screenshots and result JSON live in `storage/framework/testing/confirmation-standardization/`:

- `before-public-light-768.png` and `after-public-light-768.png` show the public dialog before and after consolidation.
- `portal-modals-before.png` retains the original 42-fixture overview.
- `after-warning-portal-dark-768.png` checks the long-label warning layout.
- `after-loading.png` shows a pending asynchronous action.
- `after-photo-preview.png` shows the shared image-preview variant.

The final actual browser run is retained in `storage/framework/testing/browser-flow-3f6f8a987f7d/`, including `confirmation-role-results.json` with 84 successful checks and no JavaScript page errors. It ran with network access so the existing Poppins and Cropper resources could load. Initial sandbox runs could not load those CDN resources and stopped at the real crop interaction. Inline confirmation icons no longer depend on a CDN in either environment. Final command logs are `confirmation-standardization/phpunit-final.log`, `authenticated-expanded.log`, `javascript-final.log` and `fixture-final.log` under the same testing storage directory.

Representative actual screenshots, visually inspected:

- [Admin deletion at desktop width](../storage/framework/testing/browser-flow-a186cf2d6905/confirmation-admin-delete-user-light-1366.png).
- [Cashier nested payment confirmation on a dark phone layout](../storage/framework/testing/browser-flow-3f6f8a987f7d/confirmation-cashier-record-payment-nested-dark-390.png).
- [Public submission at tablet width](../storage/framework/testing/browser-flow-a186cf2d6905/confirmation-public-submit-application-light-768.png).
- [Admin photo preview](../storage/framework/testing/browser-flow-3f6f8a987f7d/confirmation-admin-photo-preview.png).
- [Alumni photo preview](../storage/framework/testing/browser-flow-a186cf2d6905/confirmation-alumni-photo-preview.png).

Before screenshots are representative local markup fixtures, not authenticated before-state captures. [Public before](../storage/framework/testing/confirmation-standardization/before-public-light-768.png) and [public after](../storage/framework/testing/confirmation-standardization/after-public-light-768.png) provide a comparable local-style reference. These files and logs are retained locally in ignored testing storage, not published evidence.

Actual browser coverage includes logout for each of the six roles in both themes at 390px, 768px and 1366px; Admin deletion; Registrar review and appointment confirmation; Cashier cash-recording confirmation both on its page and inside the real Bootstrap payment-review modal; Student keep/cancel appointment choices; and public wizard submission confirmation at the same theme/width combinations. Escaping the nested confirmation preserves the underlying payment review and restores its trigger focus. All six roles also completed real crop-to-preview interactions and cancelled the shared photo dialog. Native photo submission and cleanup ordering are covered by JavaScript tests; this browser run did not save an avatar.

## Files changed

| Area | Files |
| --- | --- |
| Shared component and assets | `resources/views/components/dtc/confirm-modal.blade.php`, `public/css/confirmation-dialogs.css`, `public/js/dtc-feedback.js` |
| Layout integration | `resources/views/layouts/public.blade.php`, `resources/views/vendor/adminlte/page.blade.php`, `resources/views/vendor/adminlte/master.blade.php` |
| Removed competing styles | `public/css/dtc-theme.css`, `public/css/portal-modals.css`, `public/css/profile.css`, `public/css/application-wizard.css` |
| Photo preview integration | `public/js/dashboard-avatar.js`, `resources/views/portal/partials/dashboard-avatar-modals.blade.php`; versioned script references in `resources/views/portal/student/dashboard.blade.php`, `resources/views/portal/alumni/dashboard.blade.php`, `resources/views/portal/new-applicant/dashboard.blade.php`, `resources/views/partials/staff-dashboard-welcome.blade.php` |
| Admin labels and copy | `resources/views/admin/programs/index.blade.php`, `subjects.blade.php`, `partials/subjects-card.blade.php`; `resources/views/admin/settings/backup.blade.php`, `general.blade.php` |
| Registrar labels and copy | `resources/views/registrar/appointments/index.blade.php`, `slots.blade.php`, `claiming.blade.php`; `resources/views/registrar/enrollments/_review-content.blade.php` |
| Other action labels | `resources/views/cashier/payments/_payment-content.blade.php`, `resources/views/vendor/adminlte/partials/sidebar/left-sidebar.blade.php`, `public/js/password-guidance.js`, `lang/en/ui.php`, `lang/fil/ui.php` |
| Browser coverage | `tests/browser/confirmation-dialogs.cjs`, `confirmation-inventory.cjs`, `confirmation-role-pages.cjs`, `portal-modals.cjs`, `toast-countdown.cjs`, `AdmissionEnrollmentBrowserTest.php`, `admission-enrollment.cjs`, `enrollment-journeys.cjs` |
| Regression coverage | `tests/js/confirmation-contract.test.cjs`, `tests/js/dashboard-avatar-confirmation.test.cjs`, `tests/js/dynamic-icons.test.cjs`, `tests/Feature/StudentDashboardEnrollmentStatusTest.php` |
| Documentation | This report and `docs/confirmation-dialog-inventory.md` |

Some changes were captured by an external repository commit while implementation was in progress. The file list describes the whole task, including those changes, rather than only the final unstaged diff. This task did not stage, commit, reset or discard files.

## Limits

Shared architecture and representative browser evidence do not establish every action, permission combination, record state, translated message or physical device. Role browser checks cover the listed controls only. The tests do not replace institutional role acceptance, screen-reader testing, real GCash verification/refunds or external email delivery. No new dependency, migration, operational seeder or Vite build is required; deploy the served CSS/JavaScript and Blade changes together.
