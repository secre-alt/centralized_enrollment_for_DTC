# UI and UX baseline

<!-- REL03-STATUS-START -->
## Authorized REL-03 prerequisite: review result

**REL-03 (original P2): CLOSED after automated gates. Batch 0 recommendation: NO-GO. Production approval withheld.**

Validation errors, permitted old input and success/warning/error feedback survive background polling while ordinary foreground navigation still consumes flash once. Existing examination UI, themes, layouts and original browser sources remain unchanged. This correction does not close existing contrast or other design findings.

Root cause: ordinary session saves age flash and let an older poll overwrite newer form feedback. Only the two named polling routes now load without saving or renewing the session; foreground behavior and downstream security controls remain active. The remember-cookie and legacy idle-marker guards preserve expiration. No operational records, dependency lockfiles or entrance-examination UI files changed.

All 2,529 captured files are accounted for and all 430 prior evidence files remain byte-identical. Detailed commands, counts, failures, memory/time, browser artifacts, before/after proof and modified-file inventory: [regression report](regression-verification-report.md), [results](evidence/phase2/closure/rel03-results.json), [preservation](evidence/phase2/closure/rel03-preservation.json), [architecture](evidence/phase2/closure/rel03-architecture.md).

Four historical worker failure causes remain unproven independently of REL-03. Earlier sections below are historical evidence; this disposition supersedes their REL-03/open-count status. Review this correction and the remaining worker evidence gap before authorizing further work.

<!-- REL03-STATUS-END -->

Baseline begun 14 December; continued 15 December 2026, Asia/Manila. Scope, build identity and full finding records: [master report](master-audit-report.md). This is design/audit work only; no UI implementation was changed by this audit. The user's intervening examination UI edits were preserved and checked separately.

## Existing architecture

The public landing/login uses `resources/views/auth/welcome.blade.php`; admission pages use `layouts/public.blade.php` and shared navbar/sign-in partials. Authenticated pages use the overridden AdminLTE master/page shell, shared sidebar/navbar/footer and directly served DTC styles. `resources/views/vendor/adminlte/page.blade.php:8` loads layout rules after page styles, then portal and confirmation styles. Isolated heading comparisons would miss this cascade.

Search/filter, record lists, payment review, timetables, confirmation dialogs, toast feedback and theme handling already have shared implementations. Reuse them. A new layout framework, workflow page or replacement module is not justified by this audit.

## Current public evidence

Primary evidence: [network-enabled results](evidence/browser-live-public-network/audit-results.json) and sibling PNGs. Eight requested paths were rendered at 320/375/430/768/1366/1920 × light/dark. There was no document-level horizontal overflow in those 96 cases. `/help` resolved to login; unauthenticated examination resolved to status. Neither redirect counts as successful access to the protected workflow.

Screenshots were inspected for the public homepage and the expired-session overlay at narrow/mobile and desktop widths. A fixed footer appears within full-page captures at its viewport location; its presence in the middle of a tall screenshot is not itself an overlap defect. Last-control trial clicks and scroll checks are included in JSON, with the overlay obstruction recorded separately.

Confirmed findings:

- **UX-01 (P1):** a non-login examination error opens sign-in over the accountless recovery form. Preserve login validation while scoping its automatic open behavior.
- **A11Y-01 (P1):** the rendered recovery error pairing fails contrast in light mode.
- **UI-01 (P2):** current product headings/titles still say DTC EMS.
- **A11Y-02 (P2):** homepage landmarks/heading hierarchy need semantic review; Lighthouse marks them as best-practice issues.
- **A11Y-09 (P2):** keyboard dismissal of mobile-menu Sign in loses its visible focus-return destination; the twelve-case keyboard probe preserves forward/reverse Tab containment evidence separately from eight failed mobile focus returns.

Each finding's role, source line, reproduction, cause, solution, dependencies and acceptance criteria are in the master register.

## Role/workflow coverage

The [regression matrix](regression-test-matrix.md) identifies completed synthetic authenticated runs and their limitations. The audit browser covers dashboard/list/create/settings/help/profile surfaces for Admin, Registrar, Cashier, Student, Alumni and New Applicant. Source-derived paths that redirect or deny access are retained as such, rather than counted as positive role-page acceptance. Parameterized detail/review/proof/export pages and stateful admission/payment/revision/refund journeys depend on their specific fixtures and existing workflow tests.

Inspecting a route or a fixture is not institutional acceptance. Remaining full-process checks include long real-world names/labels, field errors/helper-text alignment, empty and large archives, every expandable row/modal, repeated submissions, deep links, browser history, 200/400% zoom, real touch devices and complete keyboard-only navigation. UI acceptance must include both container edges, actual stylesheet order, footer clearance, focus and selected-state token use.

## Recommended design scope

First fix the observed recovery/error defects. Review a concrete naming/error proposal before implementing visual changes. Keep the current container, 8px peer-action gaps, 16/24px group spacing, responsive record treatment and shared confirmation geometry. Do not redesign functioning role dashboards to address a specific recovery defect.

[Firefox public results](evidence/browser-live-firefox/audit-results.json) add 96 cases/32 axe scans on Gecko 159.0, with zero document overflow, page errors or request failures and the same expired-session contrast failure. Authenticated Firefox, actual Safari/mobile and institutional manual role acceptance remain untested. Shared authenticated findings A11Y-03/04/05/06/07/08 are recorded in the master report, with synthetic Edge evidence rather than live institutional accounts.

Selected full-shell screenshots were visually inspected for every role: Admin dashboard/mobile and timetable/desktop; Registrar dashboard/dark desktop; Cashier dashboard/light mobile; Student dashboard/light narrow mobile; Alumni document request/light mobile; New Applicant application/dark tablet. This is representative review, not manual approval of all 840 authenticated screenshots. **UI-02 (P2)** records mid-word Pending/Review wrapping in the Registrar desktop summary table, caused by inherited cell wrapping and constrained column space. See the master reproduction and acceptance criteria.

The continuation also ran the user's current examination browser test and inspected its available-booking/light 320px and staff-workspace/dark 1440px screenshots. Its 140 captures and earlier geometry/keyboard/validation checks completed before the final Save session success-message assertion failed. The final save/persistence acceptance remains separate; the layout evidence cannot turn that journey into a pass. See the regression matrix and diagnostic evidence.

## Background feedback reliability

**REL-03 (P2):** a notification poll between Registrar examination-session Save and the redirected list consumes the flash success message. The controlled array-session HTTP-kernel reproduction preserves both records/events; this is a feedback defect, not demonstrated data loss. The instrumented browser rerun passes with visible success when the poll follows navigation. Forced file-session interleaving and the original failure's precise cause remain unverified. See the master report for root cause, acceptance and shared-session scope.
