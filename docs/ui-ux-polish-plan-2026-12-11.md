# DTC EMS UI/UX polish plan

Date: December 11, 2026, Asia/Manila. Status: proposed; design and planning only.

Implementation follow-up: the user subsequently authorized implementation. Admission/examination polish and the exact verification scope are tracked in [the remediation record](ui-ux-remediation.md). The proposal below remains the scope reference; its acceptance checklist is not a claim that every state or role has been verified.

## Scope and direction

Polish the existing system in small, reviewable phases. Start with the recently implemented public admission/examination journey and Admin/Registrar examination workspace, then verify shared patterns across Student, Cashier, Registrar, Admin and Alumni screens. Preserve the DTC visual identity, current shells and backend workflow rules. This plan does not authorize deployment or enable examination intake.

The intended experience is straightforward: applicants can identify their current status, next action, appointment details and released result; staff can identify the applicant and perform the correct next action without losing context. Use existing components before adding CSS or JavaScript. No new dashboard, wizard, dependency, animation system or workflow page is needed.

## Evidence and limits

- Reviewed `ui-ux-audit.md`, `ui-ux-remediation.md`, `design-system.md`, current public examination and staff workspace templates, the staff index query and public status placement.
- The earlier public audit reports 60 final renders and zero axe violations for six public routes. Some earlier sections still describe the intermediate carousel failure; the final remediation record supersedes those statements for that run. Those results are historical, not fresh verification.
- Existing examination evidence is in `storage/framework/testing/exam-browser-00ad080b892f/`. This planning pass visually inspected the confirmed public page at 768px dark and pending staff page at 390px light. These are saved local application screenshots using disposable test records, not production evidence.
- The public screenshot shows a heading close to the navbar and compressed appointment metadata. The staff mobile screenshot shows a horizontally scrolled table with applicant identity outside the visible area while actions are visible.
- The staff controller paginates session options at 15, but the view renders no session pagination. Most session form fields do not restore `old()` values; errors display only the first message above a collapsible form. Confirmation text is shared across actions with different consequences.
- Remote assets were blocked in the earlier public audit. Verify loaded styles, fonts and icons before attributing every visual discrepancy to application CSS. Do not add an additional framework stylesheet to compensate.
- Remaining role pages and result/error states need a fresh visual baseline. This plan does not assign invented scores or claim a system-wide audit.

## Prioritized work

| Priority | Change | Completion criteria |
| --- | --- | --- |
| P0 | Make each applicant state explain the next step | Pending booking clearly says approval is required before attendance; confirmed booking emphasizes date, time, venue and instructions; unreleased results disclose no draft outcome; released failure promises no retake; released pass explains email activation without claiming delivery succeeded. |
| P0 | Recover gracefully from form errors | Preserve non-secret submitted values, reopen the relevant session/result form, associate field errors with inputs and focus the error summary or first invalid field. A result error must not expand unrelated rows. No duplicate submission on retry. |
| P0 | Make confirmations action-specific | Booking approval, check-in, completion, result recording, verification, release and revocation have distinct titles and consequences. Release describes activation only when applicable. Reuse the shared confirmation component, validation, busy state and focus restoration. |
| P0 | Keep applicant identity beside mobile actions | Apply the existing responsive record-list treatment to examination bookings. A user can see applicant name/reference, appointment status and the next permitted action together at 320–390px without horizontal scrolling between them. Keep desktop semantic tables. |
| P0 | Make all relevant sessions filterable | Replace the inaccessible first-15-options behavior with the smallest existing bounded filter/pagination pattern that can reach older sessions. Preserve the selected session, reset and booking pagination query. Do not introduce a new search service. |
| P1 | Improve public page hierarchy and spacing | Use the shared container, 16/24px section spacing and readable label/value groups. Align navbar, heading and card edges; give the heading breathing room. Show human-readable semester and Philippine date/time consistently, without changing stored values. |
| P1 | Unify statuses and action controls | Reuse shared status badges, buttons and DTC selected-color tokens. Status always has text, not color alone. Check normal, hover, focus, disabled and busy states in both themes. Preserve separate rounded buttons with 8px gaps. |
| P1 | Improve staff scanning and navigation | Keep filters immediately above results, compact on desktop and stacked on mobile. Keep creation as secondary expandable content. Use clear Back to applications navigation and a permission-aware entrance-examination entry using the existing navigation pattern. |
| P1 | Make delivery information recognizable | Replace a case ID as the only identity with an authorized applicant/reference label or existing application link. Explain pending/sent/failed accurately; do not display secret tokens, raw transport errors or add unsupported retry controls. |
| P1 | Make empty and unavailable states actionable | Distinguish no published sessions, no bookings, no filter matches, expired access and no released result. Explain an available recovery action; use configured contact information only. Avoid exposing eligibility through public recovery responses. |
| P2 | Extend verified consistency across roles | Inspect representative enrollment, payment, document, appointment, record and settings pages. Apply only reproduced shared spacing, table, form, navigation or accessibility fixes. Keep a per-role findings/evidence list before expanding the change. |

## Proposed page organization

**Applicant status:** page heading and application identity → current status/next step → progress → relevant details and recovery actions. Move examination access recovery beneath the main heading into the relevant next-step area. Keep its generic response and existing authorization boundary; reference/email lookup is not booking authentication.

**Public examination:** heading and application reference → current appointment status → date/time, venue and instructions → next available action → released result. Before booking, the appointment section contains the existing session selector and one Request appointment action. After booking, replace selection with the appointment summary. Keep results in a separate section so attendance and qualification cannot be confused.

**Staff workspace:** heading/navigation → operational notice when relevant → expandable session creation → session filter/reset → bookings with attendance/result actions → recent email delivery. Keep the current page and permission checks. On small screens, each record groups identity, appointment details, state and actions using the established record-list pattern.

Use progressive disclosure for result evidence/reasons. Keep staff-only draft, verification and release labels explicit. The UI must not create new retake, cancellation, reschedule or revocation rules.

## Implementation reach

| Area | Files/patterns to inspect and change only as needed |
| --- | --- |
| Public journey | `resources/views/public/application/status.blade.php`, `examination-access.blade.php`, `examination.blade.php`; existing public shell and `public/css/application-wizard.css` |
| Staff admission and exams | `resources/views/registrar/applications/index.blade.php`, `show.blade.php`, `resources/views/registrar/entrance-examinations/index.blade.php`; `app/Http/Controllers/Staff/EntranceExaminationController.php` for session filter data and delivery identity |
| Shared presentation | `resources/views/components/dtc/`, `public/css/dtc-layout.css`, `dtc-theme.css`, `record-lists.css`, existing navigation configuration and `public/js/dtc-filters.js`; inspect all consumers before shared edits |
| Confirmations | Shared `<x-dtc.confirm-modal />`, `public/js/dtc-feedback.js`, `public/css/confirmation-dialogs.css`; prefer changing action data in views, not dialog geometry |
| Verification | `tests/browser/entrance-examination.cjs`, `EntranceExaminationBrowserTest.php`, existing public baseline and record-list harnesses; focused feature assertions for filter reach, permissions and validation recovery |
| Documentation | Update `docs/confirmation-dialog-inventory.md` if confirmations change; append actual evidence to `ui-ux-remediation.md`; reconcile stale audit summaries while retaining historical outcomes |

No schema migration, financial calculation, export format, academic assignment rule or authentication redesign is expected. If shared CSS affects print, PDF, modal or other page consumers, include those consumers in the check. Recheck whether edited assets are served directly before running a build.

## Execution sequence

1. Capture a small current baseline with assets verified: applicant unbooked/pending/confirmed and staff booking/result forms. Inventory the exact components and route responses involved.
2. Implement P0 recovery, action wording and filter reach; verify backend permission and state behavior remains unchanged.
3. Implement public hierarchy and responsive staff records using shared styles. Inspect screenshots before expanding to other pages.
4. Finish P1 statuses, navigation, empty states and delivery readability. Exercise both Admin and Registrar and denied Cashier access.
5. Audit representative pages for each remaining role. Fix only demonstrated inconsistencies; record untested areas instead of declaring global consistency.
6. Update evidence and documentation. Present the resulting screens and remaining limitations for review; production activation remains a separate workflow decision.

## Acceptance checks

- Full page shells at 320/390px mobile, 768px tablet and 1440px desktop, light/dark. Check both container edges, horizontal overflow, long names/references, expanded forms and final controls clearing the fixed footer. Inspect screenshots as well as geometry assertions.
- Keyboard traversal, visible focus, native select navigation, details expansion, confirmation Escape/cancel/focus restoration, error announcements, 200% text zoom and contrast. Aim for WCAG AA text contrast and existing 44px primary action sizing; automated axe checks supplement manual inspection.
- Applicant states: no session, available session, invalid submission, pending approval, confirmed, closure affected, completed/unreleased, released pass, released failure, revoked result, expired access and generic recovery response.
- Staff states: no bookings, no filter matches, older selected session, more than 15 sessions, invalid session form, expanded result form, stale-version conflict, successful transition and delivery failure. Confirm hidden/denied actions stay permission controlled.
- Use the existing guarded disposable test environment for stateful checks; verify the actual database and isolated mail/storage before fixtures. Do not reuse the older unrestricted UI-audit environment for writes without resolving its documented isolation limits. Run database suites sequentially.
- Run the examination browser harness and relevant PHP feature tests. If a controller/shared authorization path changes, run full PHPUnit before claiming regression acceptance. Keep baseline failures separate from new failures.
- When confirmations change, run confirmation inventory, portal modal and confirmation-dialog browser checks plus relevant JavaScript tests. Run the public baseline when shared public styles change and representative role browser checks when shared portal styles change.
- Record commands, actual outcomes, screenshot paths and whether evidence is a fixture or authenticated local journey. Historical green results cannot certify this future polish.

## Boundaries and review

Both Admin and Registrar may record, verify and release results; booking remains pending until their approval. Only confirmed, scoped new-student cases enter this flow. A verified released pass permits account activation; attendance alone does not. Preserve backend enforcement, public capability secrecy, unpublished-result privacy, existing financial/academic history and default-off intake.

No passing score, retake entitlement, cancellation cutoff, policy scope or delivery guarantee is introduced by copy changes. Institution-dependent actions remain unavailable until supported. Existing production-readiness blockers remain separate from UI acceptance.

This planning pass adds only this document. Application code and operational settings were not changed, and no new browser or database test run was performed.
