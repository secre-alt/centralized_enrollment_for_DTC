# Entrance examination tracking fixes

Date: December 14, 2026, Asia/Manila.

Status: proposed implementation plan. This pass changes only this document. No application code, operational settings, database records or deployments are changed.

Implementation follow-up: the engineering fixes and automated verification were subsequently completed in the authorized implementation pass. See the December 14 section of `docs/entrance-examination-implementation-2026-12-08.md` for actual scope, migration requirements, passing checks and remaining operational/policy limits. The planning-only statements below describe the original planning pass.

## Outcome and boundaries

New students can understand their current admission/examination stage, see a trustworthy appointment schedule through authorized access, recover access by email, and receive a booking approval notice. Existing applications, accounts, payments and examination history remain intact.

Use the existing public status and examination pages, admission services, command history and delivery ledger. No new workflow page or dependency is needed. Confirmation remains separate from approval: retain the existing stored application statuses and create an account only after a verified passing result is released.

## 1. Repair intake scope before presentation changes

Reach: `AdmissionSettings`, `AdmissionEligibilityService`, `AdmissionConfirmationService`, Public and Registrar `ApplicationController`, the public application form and Registrar application review/actions.

- Enforce the supplied rule that freshmen/new students require an exam. A missing program/term policy is unresolved configuration, never an exemption or a reason to create an account through ordinary approval.
- Validate coverage when enabling intake against the programs actually selectable by freshmen in the public application form. Reject an incomplete enabling operation with the missing programs identified. Recheck the saved academic term and program eligibility on submission because configuration can change afterward.
- Resolve and validate the intake policy before storing uploaded documents. Return a specific, actionable error and preserve form input if the current policy is unresolved; do not reduce this to the existing generic submission error. Do not silently accept an application without recording its required scope.
- Scope the ordinary approval guard to known admission cases and verified examination-required identities. The global intake flag alone must not block unrelated, legitimately verified non-freshman paths. An applicant-selected classification is not evidence of exemption; ambiguous identities stay in Registrar review.
- Recheck verified classification, application program and immutable case scope in admission confirmation. Preserve existing case requirements when intake is disabled or policies change; no speculative legacy backfill.

Acceptance: complete current-term policy coverage enables intake; incomplete coverage fails clearly; unresolved configuration fails before upload persistence; a scoped freshman cannot bypass through ordinary approval; a verified continuing path still works; disabling intake does not clear existing cases.

## 2. Secure and simplify tracking access

Reach: Public `ApplicationController`, `EntranceExaminationController`, `ApplicantExaminationAccessService`, public routes, `PrivateAdmissionResponse`, status/access templates.

- Treat reference/email lookup as a limited status lookup and recovery entry. Detailed examination schedule and released results require the existing valid email-bound signed status link or matching applicant examination session. Reference/email alone must not authorize examination mutations or reveal private result data.
- Provide a prominent appointment-tracking action when a matching examination session already exists. Otherwise offer the current email recovery action. Do not send a valid-session user through another email exchange unnecessarily.
- Check session ownership against the displayed application, expiry, email and generation; never reuse another applicant's session. Do not turn a status link into unrestricted booking authorization.
- Apply private/no-store and no-referrer responses to both status result entry paths and secret-bearing access pages. Keep recovery responses generic, CSRF-protected and throttled.
- Provide a clear recovery destination when the link is consumed or the session expires. Preserve single-use exchange and invalidation on contact change/renewal.

Acceptance: signed and matching-session access work; manual lookup offers recovery; a foreign, expired or renewed session cannot expose details or book; responses carry privacy headers; recovery confirmation is visible.

## 3. Correct eligibility and delivery lifecycle

Reach: `EntranceExaminationController::requestAccess`, `AdmissionDeliveryService`, `ProcessAdmissionDeliveries`, result revocation, staff delivery list.

- Move recovery intent creation into a locked operation using the established application/case lock order. Recheck current eligibility before creating an intent, as well as when sending it.
- Hide unavailable recovery actions in the UI, while enforcing the same rule server-side. Revoked, cancelled, rejected or otherwise ineligible cases receive no new access intent; the public response remains generic.
- Distinguish a permanently obsolete intent from a transport failure. Mark obsolete intents terminal and exclude them from the worker without deleting their history. Prevent stale activation/access intents from retrying forever after revocation or successful activation.
- Retain the existing lease and crash recovery behavior. Count failed transport attempts, including failures before the current attempt increment, and use bounded retries with increasing delay. Exhausted deliveries remain visible to staff for deliberate retry. Retry count/delay are engineering settings, not admissions policy; choose and document concrete values during implementation review.
- Reuse existing delivery columns for terminal status/attempt tracking where sufficient. If delayed retry requires a new due-time column/index, add a migration rather than editing the historical migration. Existing sent intents must remain sent, and workers must recheck terminal state under lock.

Acceptance: revoked recovery creates no intent; queued obsolete intents stop retrying; transient mail failure retries; exhausted transport failures do not starve later work; concurrent workers respect leases; no raw token, secret URL or transport credentials enter stored errors/audit payloads.

## 4. Make both tracking pages agree

Reach: `Application` progress/description/next-step methods, public controllers, status and examination Blade views, existing shared status badges/styles.

- Derive the applicant-facing stage from application decision, case, current booking, closure and released result. Reuse one small shared presentation mapping in the existing architecture; keep business authorization in eligibility services.
- Show these meaningful stages: under review, corrections required, rejected/cancelled, ready to book, awaiting booking approval, confirmed, checked in, attended/result pending, released pass/failure, and clearance under review/revoked. Unpublished outcomes and staff notes remain private.
- Give terminal decisions and reconciliation precedence over generic booking guidance. Keep the stored `under_review` application status until actual qualification approval, but label the public overall stage accurately after confirmation.
- Check office closure on both pages. A closure warning overrides instructions to attend; a past session must not tell the applicant to arrive or wait indefinitely for approval. Provide Registrar guidance without automatically recording absence or granting a retake.
- Replace the examination sidebar's unconditional “wait for approval” text once a booking is confirmed or completed. Format date/time consistently in Asia/Manila, retain escaped venue/instructions and preserve instruction line breaks.
- Reuse shared DTC badges, tokens, spacing and responsive styles. Keep cards, actions and headings aligned to the public container, with wrapping references, long venue names and mobile-safe buttons.

Acceptance: the same case produces consistent guidance on both pages; closure/past/revoked states do not claim the applicant should attend; failed/unreleased results do not imply activation; correction/rejection/cancellation guidance is not hidden by the examination timeline.

## 5. Notify applicants when a booking is approved

Reach: `EntranceExaminationBookingService::transition`, admission delivery service/worker, one focused email template, existing delivery status rendering.

- Insert a unique approval-notice intent in the same transaction as successful booking confirmation. Replays and repeated clicks must not create duplicate intents.
- Deliver after commit through the existing worker. Include the owned booking reference and Philippine-time schedule, plus a safe tracking/recovery destination. Recheck current booking/case/closure before sending to avoid sending outdated attendance advice.
- Keep this notification separate from issuing an access token: an approval notice must not renew access generation or invalidate an applicant's active examination session.
- A transport failure must not undo approval. Staff can see delivery failure in the existing delivery list.

Acceptance: one committed approval intent; rollback produces none; retry preserves booking/account state; approval notice does not invalidate an active session; actual SMTP acceptance remains a separate operational check.

## 6. Keep policy-dependent actions explicit

Retakes, cancellation/rescheduling cutoffs, staff cancellation/reassignment rules, verified-result corrections and post-activation revocation remain unavailable until institutional rules are supplied. Change guidance to “Contact the Registrar for review; online changes are unavailable” so it does not promise a staff action the system cannot perform.

Do not add guessed transitions, release seats automatically, change results, refund payments or delete historical bookings. These actions require a separate implementation plan once their rules are approved.

## Verification and delivery order

1. Implement scope and recovery/delivery eligibility fixes first, with focused regression coverage. Then update the tracking presentation and approval notice.
2. Extend `PublicApplicationStatusPageTest`, `AdmissionSettingsTest`, `AdmissionCaseTest`, and examination workflow/security tests for the acceptance cases above. Cover manual/signed/session access, mismatched identities, draft-result exclusion, closure and stale delivery handling. Preserve existing concurrency proofs and add coverage for new approval/recovery intent races where they change writes.
3. Verify actual `SELECT DATABASE()` is `dtc_testing` before any database suite. Run shared-database suites sequentially. Run the full PHP regression after focused checks because eligibility/delivery services also touch activation and enrollment boundaries. Record baseline failures separately.
4. Extend the existing examination browser harness to include the application-status route and recovery round trip. Check full public shells at 320/390, 768 and 1440 pixels in light/dark themes; inspect screenshots, long content, keyboard focus, no-JavaScript fallback, overflow and footer clearance. Recheck affected Admin/Registrar actions. Fixture evidence alone is not live role acceptance.
5. Run targeted syntax/formatting and diff checks; run shared confirmation checks only if confirmation behavior changes. Update the implementation report with actual results and any migration/worker requirements.
6. Leave operational enabling and deployment for the existing release process. Preserve all unrelated local changes. This plan does not certify current regression, SMTP, staging or institutional UAT.

No checks were executed by this planning pass. The outstanding institutional rules above remain the limit on implementing appointment changes.
