# Accessibility baseline — WCAG 2.2 AA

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

Baseline begun 14 December; continued 15 December 2026, Asia/Manila. **WCAG conformance is not established.** The [55-criterion A/AA matrix](evidence/wcag-2.2-aa-matrix.csv) marks failed, partially verified and untested criteria; it intentionally does not turn automated absence of violations into a whole-criterion pass. Standard: [W3C WCAG 2.2](https://www.w3.org/TR/WCAG22/).

## Executed evidence

Public live HTTP/Blade/assets were rendered in Edge at six widths and two themes, with axe at 320 and 1366 per theme. Primary [results](evidence/browser-live-public-network/audit-results.json) include node selectors, HTML and failure summaries, initial eight-Tab observations, final-control trial clicks, request failures and screenshots. The earlier sandbox-font run is retained separately. Synthetic role results and workflow interactions are summarized in the regression matrix.

**A11Y-01, P1, failed SC 1.4.3:** expired examination recovery error text measures 4.41:1 (`#dc2626` on `#fef2f2`) at normal 13–13.5px. The inline status alert and sign-in modal error are affected in light mode. Reproduce from unauthenticated `/apply/examination`. Source: `signin-modal.css:182`, `application-wizard.css:1860`, `dtc-theme.css:44`, status Blade `:178`. Reproduction, proposed shared-token fix and acceptance are in the [master register](master-audit-report.md#a11y-01--insufficient-error-contrast).

**UX-01:** unrelated sign-in modal interrupts accountless recovery. Its overlay, not a page-width problem, obstructs the status action. Correct error scoping while preserving genuine login errors and accessible focus restoration.

**A11Y-02, P2:** Lighthouse finds no main landmark and an `h2`→`h4` process heading jump on the homepage. These are confirmed semantic best-practice issues. A specific failure of SC 1.3.1/2.4.1 requires review of the complete navigation/bypass mechanism, rather than equating every Lighthouse best-practice warning to a WCAG failure.

The continued **synthetic authenticated** run adds confirmed shared findings, with full reproduction/acceptance in the master register:

- **A11Y-03, P1:** sidebar `role="menu"` conflicts with ordinary list-item children; required-child and list semantics fail. The shared navigation pattern must be corrected, rather than patching each page.
- **A11Y-04, P1:** the Admin dashboard compact Add user link loses its accessible name when its text label is `display:none` at narrow widths.
- **A11Y-05, P1:** informative `.u-muted` text is as low as 2.56:1 on white; other exact failed text pairings are retained by selector/theme in the authenticated results.
- **A11Y-06, P2:** the desktop account-menu button's fixed accessible name excludes its visible name/role label. Decorative avatar-initial warnings remain separate manual-triage candidates.
- **A11Y-07, P1:** shared profile password toggles measure 16×16px with inadequate neighboring-target spacing, failing SC 2.5.8 in the observed state. Avatar obstruction warnings need separate manual review.
- **A11Y-08, P2:** the Admin Programs inline Timetables link lacks non-color distinction and measures only 1.58:1 against surrounding text, failing SC 1.4.1.
- **A11Y-09, P2:** a live public keyboard probe loses focus to the body after closing Sign in from the collapsed mobile navigation. Eight mobile/tablet width/theme cases fail focus return; four desktop cases pass. Open-dialog forward/reverse Tab containment passed all twelve. This is an observed focus-restoration defect, assessed against [W3C modal-dialog guidance](https://www.w3.org/WAI/ARIA/apg/patterns/dialog-modal/), with whole-criterion SC 2.4.3 acceptance still partial.

Firefox 159.0 completed a separate 96-case/32-axe public run with no overflow, page errors or failed requests. It also reproduced the two light-mode contrast scan failures on expired examination recovery. This adds public Gecko evidence; it does not establish authenticated Firefox, Safari/WebKit, real mobile or assistive-technology acceptance.

## Partial positive evidence

Shared controls provide labels/ARIA/focus handling, confirmation trapping/restoration, reduced-motion rules and responsive layouts. Existing JS/feature tests cover form labels, modal focus, notifications, validation and sessions. Public scanned cases did not show horizontal document overflow. These observations are scoped; the complete authenticated processes, all hidden/error states and assistive-technology output still require review.

## Required manual/staging verification

| Area | Required evidence |
| --- | --- |
| Keyboard/focus | Entire six-role journeys; logical order, no traps, fixed footer/header not obscuring focus; nested modal return and Escape; custom pickers opened and scrolled. |
| Screen readers | NVDA/Edge and approved mobile/VoiceOver combinations; landmark/heading/list/table announcements, errors, status/live updates, validation summaries and asynchronous busy states. |
| Reflow/vision | 200/400% zoom, 320 CSS px reflow, text spacing overrides, high contrast/forced colors, orientation, non-text contrast, selected states and all dark-mode errors. |
| Interaction | SC 2.5.7 dragging alternatives, 2.5.8 target size/spacing exceptions, accessible authentication/copy-paste/password managers, redundant entry and consistent help. |
| Timing/motion | Session expiry warning/recovery, auto-updating carousel/notifications, pause controls, reduced motion, time limits and interruption behavior. |
| Documents | Real generated PDFs for reading order, tagging, language, tables, magnification and print; email clients and attachment accessibility. A `%PDF` header test does not establish accessible PDF output. |
| Content/process | Every state of applications, uploads, academic revision, financial confirmation and document release; correction suggestions and error prevention without losing inputs. |

No certificate, all-page AA pass or assistive-technology acceptance is claimed. Correct confirmed issues first, then test complete processes and update the criterion matrix with dated evidence and reviewer identity.
