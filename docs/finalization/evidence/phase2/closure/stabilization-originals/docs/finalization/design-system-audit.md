# Design-system baseline

Baseline begun 14 December; continued 15 December 2026, Asia/Manila. [Master identity/findings](master-audit-report.md); [source inventory](evidence/static-inventory.json).

## Shared foundations present

| Concern | Current implementation |
| --- | --- |
| Color/theme | `public/css/dtc-theme.css:28` defines `--dtc-primary`, semantic surfaces/text/status colors and dark overrides. Theme JS/storage handles explicit and system preferences. |
| Container/gutters | `public/css/dtc-layout.css:58` defines page maximum, gutters and spacing; AdminLTE page override loads it after page styles. |
| Public shell | `resources/views/layouts/public.blade.php`, public navbar/sign-in/footer partials; public page styles precede confirmation styles. |
| Authenticated shell | `resources/views/vendor/adminlte/page.blade.php`; shared navbar/sidebar/content/footer and modal components. |
| Record/search/filter patterns | `public/css/record-lists.css`, list filter scripts, record headers/tabs/status/action conventions. |
| Confirmation | `<x-dtc.confirm-modal />`, `public/css/confirmation-dialogs.css`, `window.dtcConfirm` in `public/js/dtc-feedback.js`; shared geometry and interaction ownership. |
| Timetable choices | `public/js/timetable-picker.js`; enhanced searchable bounded list retains native submission select. |
| Feedback/loading | Shared toast, page preloader/PWA loading, async duplicate-submission and recovery patterns. |

These mechanisms exist and have focused tests. Presence is not proof every page uses them correctly. [Confirmation inventory output](evidence/confirmation-inventory.txt) records the current source scan; it is not cross-role browser acceptance.

The continued source inventory records 53 entry points. The existing browser confirmation journey separately passed 84 representative checks across the six roles and public admission. That supplies actual cross-role evidence for those sampled dialogs, while leaving other inventory entries and states unaccepted.

Representative captured dialogs were visually reviewed for Admin deletion, nested Cashier payment, Registrar review, Student appointment cancellation and Alumni/New Applicant logout, across mobile/tablet/desktop and both themes. The sampled geometry, focus styling, consequence text and shared presentation are coherent. This does not extend to every one of the 53 source entry points or every asynchronous failure state.

## Confirmed issues and implications

**A11Y-01:** shared semantic danger color is used against a pale error background that fails text contrast in the observed public state. Fix the semantic pairing and render affected states, rather than introducing a new page-specific red.

**A11Y-03/04/05/06:** authenticated evidence identifies shared sidebar semantics, compact-header action names, low-contrast secondary text and account-menu label correspondence. `utilities.css:29` hard-codes faint text, while the compact header rule hides action words. Fix their shared owners and caller set; do not produce page-specific copies.

**DES-01:** the main theme contains 7,490 lines and 994 `!important` occurrences; 59 public CSS files were inventoried. This is a concrete maintenance risk, not a reason to replace the CSS architecture or assume every override is harmful. Stylesheet ordering, page-specific rules and dark selectors must be included in changes.

**UI-01:** name ownership is distributed across config, layouts, standalone auth views, manifest and communication/export copy. Approve one visible DTC Nexus identity while preserving historical financial/audit records and compatibility-sensitive storage identifiers.

**UI-02:** the summary-table rule `dashboard-summaries.css:3` permits breaking anywhere in every cell. The Registrar desktop screenshot shows short status/action words splitting. Scope wrapping to content that needs it and preserve shared short-control geometry; a no-overflow result does not establish readable table layout.

## Acceptance for later changes

Use current shared tokens for active/selected/checked states and verify accessible contrast in the rendered state. Maintain 44px practical action controls, visible focus, independent rounded peer buttons, 8px wrapping action gaps and shared container edges. Keep list toolbars immediately above result cards and preserve filters/reset/pagination.

Confirmation changes require the shared inventory, JS contract tests, portal/modal browser checks and actual changed-role scope. Timetable picker changes require the opened list, keyboard/Escape/focus, dynamic labels, bounded scrolling/search and `timetable-dropdown.cjs`. No such source changes were made in this baseline.

Broad token consolidation, font replacement and dashboard redesign are deferred. Any cleanup should follow a demonstrated defect and have full-shell before/after evidence at all six requested widths and both themes.
