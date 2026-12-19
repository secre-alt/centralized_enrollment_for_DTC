# Design-system baseline

<!-- QUALIFIED-20261219-START -->
## Current verification - 19 December 2026

Batch 2b accessibility corrections and SEC-06 notification navigation are locally qualified. The latest qualified complete PHP gate passed **992 tests / 14,492 assertions**; JavaScript **112 passed** and the production build passed. Applicable Cashier, role, examination, public-feedback and shared-modal gates passed. Raw accessibility warnings and incomplete automated observations retain their documented manual-review limits. **16 findings remain open/partial (7 P1, 7 P2, 2 P3).** The Apache access-log correction under SEC-04 passed its fresh local regression (992 tests / 14,492 assertions); other logging layers remain unverified, so the finding stays partial/open. SEC-02 remains an institutional release blocker. Production approval remains withheld. Historical observations below are retained as dated evidence.

[Current findings](findings-closure-register.md), [Batch 2b qualification](evidence/implementation-20261217/batch-2b-local-qualification.json), [SEC-06 qualification](evidence/implementation-20261217/batch-3-sec06-local-qualification.json), [SEC-04 progress](evidence/implementation-20261217/batch-3-sec04-report.md).

<!-- QUALIFIED-20261219-END -->

<!-- IMPLEMENTATION-20261217-START -->
## Current execution - 18 December 2026

**DTC EMS. Batch 2 locally qualified; production approval withheld.** The user authorizes all remaining dependency-ordered batches without routine approval stops. Batch 0 has conditional local acceptance; REL-03 remains historically closed. UI-01's proposed rename is superseded: retain DTC EMS. Earlier NO-GO/status paragraphs below are historical and are superseded only for authorized local corrective work. [Current findings register](findings-closure-register.md).

**Batch 1 local gates passed:** 984 PHP tests / 14,363 assertions, 112 JavaScript tests, production build, financial/migration/concurrency qualification, Cashier 12 width/theme states, six-role 60 checks and original examination 140 checks. SEC-01 and the additional REL-04/FIN-01 are locally closed. REL-01 operational migration and REL-02 actual runtime/staging transition remain partial. Retained startup/interrupted failures have no exclusive causal explanation; neither assertions nor original worker deadlines were relaxed. [Qualification](evidence/implementation-20261217/batch-1-local-qualification.json). Payment rollback must retain the compatible nullable schema **and null-safe callers**; restoring the demonstrated old caller can return HTTP 500. Never invent dates to reinstate NOT NULL. [Rollback limits](evidence/implementation-20261217/batch-1-report.md).

**Batch 2 local gates passed:** targeted **39 tests / 384 assertions**; complete PHP **991 tests / 14,421 assertions**, native **1:23:54.941**, peak **168 MiB**; JavaScript **112**; production build **64 modules**. All 984 prior case identities remain, plus seven explicit feedback cases. Source hashes match and full sampling is uninterrupted (maximum gap 30.334 seconds). Six-role recheck: **60 states/four security boundaries**; examination recheck: **140 original states**, with saved-record assertions. The new actual public-shell gate passes **24 keyboard/resize/backdrop states** and **36 inline/modal/toast states** at all six requested widths in both themes, with **zero violations in 36 raw axe scans**. Minimum measured text contrast is **5.91:1** for inline/modal errors and **6.32:1** for toast text. UX-01, A11Y-01 and A11Y-09 are locally closed. Six existing login assertions retain their fields/messages/limits and now target Laravel's named signin bag. [Root causes, files, red/green evidence and limits](evidence/implementation-20261217/batch-2-report.md), [qualification/preservation](evidence/implementation-20261217/batch-2-local-qualification.json), [case identity proof](evidence/implementation-20261217/batch-2-full-inventory.json).

All 6,954 starting files are accounted for by the final Batch 2 preservation check; existing changes are restricted to the reviewed source/lock/report allowlist, with no missing or unexpected files. Existing entrance-examination UI files and prior raw evidence remain preserved. No operational migration/data repair, infrastructure/credential change, staging deployment, Git staging or commit was performed. The environment hash comparison is to a separately dated later observation, not an invented initial checkpoint.

**23 findings remain open/partial. Batch 2b is next; no later application batch is complete.** SEC-02 remains an institutional release blocker: no approved MFA/recovery policy/provider. Known authenticated accessibility findings, external deployment/data/recovery requirements, remaining corrective batches, final randomized regression, staging, manual assistive-technology checks and institutional acceptance remain outstanding. Passing these scoped local gates establishes neither whole-site WCAG/ASVS conformance nor production readiness.
<!-- IMPLEMENTATION-20261217-END -->

Current scoped corrections: UX-01, A11Y-01 and A11Y-09 are locally qualified. Shared error tokens are --dtc-error-text / --dtc-error-surface: light #B91C1C / #FEF2F2, dark #FCA5A5 / #1C0A0A. Existing sign-in geometry and examination UI remain. Actual status/landing keyboard tests cover all six requested widths and both themes; 36 feedback scans have zero axe violations. The original authenticated contrast/structure/control findings remain open for Batch 2b. Whole-site WCAG conformance, manual AT and institutional acceptance are not established. [Exact changed files, tests, source archives and acceptance limits](evidence/implementation-20261217/batch-2-report.md).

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
