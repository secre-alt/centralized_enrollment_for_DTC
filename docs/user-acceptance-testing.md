# Institutional user acceptance testing

Prepared 2026-11-29. **Execution status: NOT RUN. Institutional acceptance: pending for all six roles.** This is an execution plan, not a record of successful manual testing. Automated results are recorded separately in [the final verification report](final-system-verification-report.md).

## Scope and responsibilities

Institutional representatives for Admin, Registrar, Cashier, Student, Alumni and Applicant execute their own cases with a QA observer. Registrar and Cashier jointly reconcile cross-role academic/financial cases. IT validates the environment and recovery gates in [the production checklist](production-readiness-checklist.md) and [deployment guide](deployment-and-rollback-guide.md). The institutional release authority accepts residual risks and signs the final decision; a developer cannot substitute for these signoffs.

The Applicant application role is `new_applicant`. Admin status does not imply unrestricted access to portal owners' records. Test primary roles separately and include a requester with a secondary staff role. Do not use real payments, real refunds, live student identifiers, production mail recipients or production documents during UAT.

## Prerequisites and controlled data

Use an isolated staging copy with anonymized representative history or synthetic records, the exact candidate artifact and migration ledger, Asia/Manila dates, fenced mail/payment integrations, and approved test recipients. Record the database engine/version and runtime. Never run PHPUnit or reset fixtures against staging institutional records; database suites rebuild only the dedicated `dtc_testing` database.

Record before execution: candidate artifact/hash ___; environment URL ___; database/version ___; migration ledger evidence ___; academic year/semester ___; browser/OS ___; test owner ___; approved UAT window ___; sanitized evidence location ___. Freeze the candidate during a signed execution round; changes require impact analysis and affected-case reruns.

| Data ID | Required fixtures and controls |
| --- | --- |
| D01 | Two distinct active accounts per requester role; one Admin, Registrar and Cashier; locked/inactive account; requester with secondary staff role. Synthetic identities only. |
| D02 | New application for each currently offered applicant type; valid and invalid uploads; duplicate identity candidate; expired and already-used activation links. Keep actual identifiers out of screenshots. |
| D03 | Configured term, published timetable, active/inactive offerings, one last seat, full offering, conflicting schedules, approved directed equivalency and an unapproved lookalike. Preserve original program and curriculum subject IDs. |
| D04 | Unpaid enrollment, approved historical enrollment, paid enrollment returned for revision with two affected subjects, original verified payment/receipt and revision history. |
| D05 | Free and payable document types; saved assessment; separate owners' submitted/ready/released requests; bundle with mixed ready items; restricted staff notes. |
| D06 | Synthetic GCash images, rejected/corrected/pending/verified proofs, walk-in collection, bundle parent/children, unique receipt references, exact full refund awaiting reconciliation. No external money movement. |
| D07 | Active consultation service for each intended requester role, approval-required and automatic services, disabled service, role-ineligible service; published future shared slots, full slot, closure and replacement slot. |
| D08 | Pending, confirmed, checked-in, completed, no-show, cancelled and rejected consultations; historical document/claiming appointments with payments; moved appointment with history on its original slot. |
| D09 | Two controlled sessions/workers competing for a last consultation/academic seat; stale operation/version tokens. Use dedicated test DB for worker fixtures, not institutional staging data. |
| D10 | Student/alumni academic history, import with valid/invalid rows, duplicate row, authorized export, existing portal identity and unprovisioned eligible identity. |
| D11 | Notifications for consultations and legacy appointments; approved sandbox inboxes, retryable mail/outbox item, read/unread records owned by two users. |
| D12 | Representative paginated archive and restricted signed backup with independent manifest; synthetic restore target; redacted baseline counts, financial totals and file hashes. |

Before history-sensitive cases capture IDs/statuses/schedules, decimal amounts as integer centavos, receipt identities, payment verification actors/times, release/claiming records and audit/lifecycle histories. Compare after rejection, replay and successful operations. Do not put raw personal records in this document.

## Execution and acceptance rules

Each row below is one execution record. `NE` means **not executed**, not passed. Populate the actual-result cell with observed behavior and an evidence reference; use `PASS`, `FAIL` or `BLOCKED` with reason, tester and timestamp in the execution register. A blocked or unexecuted case cannot count as acceptance. For parameterized rows record every variant separately.

Use this register for each ID/variant: date/time and timezone ___; role/account alias ___; artifact ___; precondition evidence ___; actual steps/deviations ___; actual result ___; status ___; screenshot/log/query evidence ___; defect ID/severity ___; tester ___; institutional reviewer ___; retest evidence ___. Evidence must be access-controlled and redact proofs, tokens, personal data and credentials.

All expected results below are required for a pass, including preservation checks. Denials must leave records unchanged and disclose no foreign data. UI-disabled actions must also reject a crafted HTTP request. Test HTTP denials with authorized QA tooling without retaining session secrets in the report. Restore/reset only disposable UAT fixtures with the environment owner's approval.

## Six-role workflow matrix

Types: P positive; N negative; B boundary; A authorization; X cross-role. Actual results begin as NE for every case.

| ID | Role / type / data | Prerequisite and execution steps | Expected result / acceptance criteria | Actual result |
| --- | --- | --- | --- | --- |
| U01 | All / P / D01 | Sign in with each role; open dashboard, profile and permitted navigation; sign out, then revisit protected URL. | Correct role workspace; no unrelated actions; logout invalidates protected access. | NE |
| U02 | All / N,A / D01 | Try invalid password and locked/inactive account; submit forged role/staff URL; inspect response. | Safe feedback, configured throttling/account controls; no login or privilege escalation; no sensitive exception output. | NE |
| U03 | All / A / D01 | In requester context use another owner's enrollment, payment, receipt, proof, document, appointment and export IDs; repeat with secondary staff role. | Ownership and context restrictions hold on reads and mutations; foreign financial records remain inaccessible. | NE |
| U04 | Applicant / P / D02 | Complete every offered applicant-type wizard, save required documents and submit; follow sandbox activation link. | Required steps/validation correct; reference recorded once; intended activation/provisioning state and destination. | NE |
| U05 | Applicant / N,B / D02 | Omit required fields, submit invalid/oversized upload, navigate back, retry duplicate submission, use expired/used activation link. | Validation preserves safe entered data; no unsafe file accepted or duplicate active identity; expired/replayed links rejected. | NE |
| U06 | Registrar + Applicant / X / D02 | Review a duplicate candidate, request correction using existing controls, complete applicable approved admission decision; applicant refreshes status. | Current documented state transitions, scoped notifications and review history; no silent duplicate approval. | NE |
| U07 | Applicant + Registrar / N,X / D02 | Request application cancellation; process authorized decision; replay and try after a disallowed state. | Existing cancellation state rules and actor/reason history hold; no unauthorized academic or financial deletion. | NE |
| U08 | Registrar / P,N / D10 | Provision eligible portal identity; repeat; try ineligible/foreign identity; open delivered invitation in sandbox. | Single correctly linked account, eligibility enforced and auditable invitation; no duplicate or mismatched owner. | NE |
| U09 | Admin / P,A / D01 | Use existing user/role controls; try self-deletion and deletion of a user with recorded activity; lock account instead. | Permissions enforced; self/history deletion rejected; lock behavior and audit preserved. | NE |
| U10 | Admin / P,N / D03 | Review current academic settings and authorized configuration; submit invalid values; confirm existing enrollment's original term. | Validation and role guards hold; old enrollments retain their term; no speculative policy values introduced. | NE |
| U11 | Student + Registrar / P,X / D03 | Select curriculum subjects with published compatible offering; submit enrollment; Registrar reviews assignment. | Correct curriculum identity/term/program and complete load; assignment uses actual offering; current occupancy enforced. | NE |
| U12 | Student / B,N / D03 | Submit when no usable published timetable or a full/inactive offering exists; craft POST for unavailable section. | Unpaid hold or explicit rejection per existing path; no fabricated available seat; payment blocked until valid assignment. | NE |
| U13 | Student / N / D03 | Submit duplicate/conflicting subjects and unapproved equivalency; test approved directed equivalency separately. | Complete final load validated; only approved direction works; similar title/units alone never substitutes. | NE |
| U14 | Student + Registrar / X,B / D03,D09 | Run guarded two-worker academic last-seat test on candidate DB engine; review both lock waits and resulting assignments. | At most one last seat allocated; loser safely rejects; pending/approved occupancy and bounded retries hold. | NE |
| U15 | Student + Registrar / P,X / D04 | Return paid enrollment; student revises one then both affected subjects, keeping valid unaffected choices. | Same enrollment/revision records, original verified payments/receipts and program preserved; complete final load recalculated. | NE |
| U16 | Student / N,B / D04 | Reject required revision confirmation, replay stale revision, try approved historical enrollment mutation, submit incomplete replacement. | No partial revision; explicit confirmation required; history immutable; no automatic refund or new fee. | NE |
| U17 | Student + Cashier / X / D04,D06 | Choose supported refund path with explicit confirmation; Cashier records exact full reconciliation reference; replay. | Academic and refund statuses distinct; original collection remains verified; confirmer/time/reference recorded once; no simulated external refund. | NE |
| U18 | Registrar / P,N / D10 | Import valid academic rows, preview invalid/duplicate rows, commit permitted set and inspect audit; try malformed file. | Existing import validation/authorization and row feedback hold; no silent corrupt/duplicate grades or foreign linkage. | NE |
| U19 | Student + Alumni / P,A / D10 | View own records/COR and permitted exports; request other owner export and historical update. | Correct term/identity, accurate owned records; foreign reads and ordinary historical mutation rejected. | NE |
| U20 | Student + Alumni / P,X / D05 | Submit free and payable document requests without choosing appointment; Registrar opens requests. | Independent document submission succeeds; no consultation or claiming appointment required or created. | NE |
| U21 | Applicant / A / D05 | Open student/alumni document submission and foreign historical document endpoints directly. | Role/ownership denial per existing routes; applicant consultation eligibility does not confer document access. | NE |
| U22 | Registrar / P,N / D05 | Assess one free and one payable request with saved rates; submit invalid amount; requester refreshes. | Saved assessment governs collection; free remains zero; validation prevents invalid charges; no appointment linkage required. | NE |
| U23 | Student + Alumni + Cashier / X / D05,D06 | Upload GCash proof, Cashier rejects with reason, requester corrects, Cashier verifies. | Appropriate pending/rejected/verified states, scoped proof access and notifications; single correct financial identity/receipt. | NE |
| U24 | Cashier / P,B / D06 | Collect walk-in payment and verify bundle; retry double-click and repeat request; reconcile history totals. | Exactly one collection/revenue identity and receipt per intended transaction; no duplicate child revenue; centavo totals agree. | NE |
| U25 | All / N,A / D06 | Try payment verification as requester/Registrar; request foreign proof/receipt; attempt stale/repeated verification. | Staff and ownership boundaries enforced; no proof leak, duplicate receipt or verified-payment downgrade. | NE |
| U26 | Cashier + Student + Alumni / P,X / D06 | Compare personal history, staff reports, CSV/PDF and receipts across date/term/status filters, bundle and refund. | Scoped rows and totals agree; original collection distinguished from confirmed refund; private/no-store financial responses. | NE |
| U27 | Registrar + Cashier / N,X / D05,D06 | Try release while unpaid, not ready or without required handover confirmation; select ineligible item in crafted POST. | All release prerequisites checked server-side; no claiming record or status change on rejection. | NE |
| U28 | Registrar + Student + Alumni / P,B,X / D05,D06 | Mark eligible items ready; release selected paid/free items as walk-in, then remaining items; replay release. | No appointment requirement; partial release preserved; only selected eligible items released once; receiver/time/audit retained. | NE |
| U29 | Registrar + Cashier / B,N / D08 | Open historical document/claiming appointment and linked payments; call retired edit/update/cancel/confirm; try new incompatible payment. | Owned retired mutation returns 410; incompatible payment 422; foreign ownership 403 where applicable; all history and existing payment/claiming records unchanged. | NE |
| U30 | Registrar / P,N / D07 | Create/disable consultation service and configure explicit requester eligibility/approval; inspect requester catalog. | Catalog reflects active eligibility; consultations remain free and separate from document assessment/payment. | NE |
| U31 | Student + Alumni + eligible Applicant / P / D07 | Book allowed consultation in future available slot; repeat for approval-required and automatic service. | Correct pending/confirmed state and service name; one capacity reservation; intended notification, no document/payment created. | NE |
| U32 | Requesters / N,A / D07 | POST disabled/ineligible service, past/closed/full slot or forged owner; try applicant service without applicant eligibility. | Server rejects every bypass with clear validation; unchanged capacity/history and no unrelated record creation. | NE |
| U33 | Requesters + Registrar / B / D07,D08 | Fill slot with checked-in and completed visits; try additional booking and lower capacity; try duplicate with checked-in visit. | Occupied/consumed seats remain counted; capacity reduction and applicable duplicate rejected. | NE |
| U34 | Requesters / P / D07,D08 | Reschedule permitted owned visit to another available slot; inspect current approval requirement and histories. | Source/target reservations update atomically; current service approval applied; auditable event and notification once. | NE |
| U35 | Requesters / N,A / D07,D08 | Reschedule after service disable/eligibility removal, into closure/full slot, with stale status/version or foreign ID. | All mutable checks revalidated in transaction; original reservation/status intact on failure. | NE |
| U36 | Registrar / N,B / D08 | Try moving/deleting slots with any appointment history, including cancelled/completed and empty original slot after reschedule. | Date/start/end edits and destructive deletion rejected clearly; historical reporting schedule unchanged; replacement slot allowed. | NE |
| U37 | Registrar / P,N / D07 | Create replacement slot; attempt capacity below occupied count; race slot modification with booking using guarded harness. | Authorized valid replacement works; serialized mutation/booking preserves schedule and capacity; no historical schedule move. | NE |
| U38 | Requesters / B,N / D08 | On controlled clock cancel pending/confirmed just before end, exactly at end, and after end in Asia/Manila. | Before-end permitted case succeeds; at/after end reject without freeing capacity improperly; audit correct. | NE |
| U39 | Requesters + Registrar / N,X / D08 | Requester attempts checked-in/completed/no-show cancellation, including secondary staff role; staff performs permitted overdue administrative cancellation with reason. | Portal restrictions hold; authorized staff action uses staff policy and audit; no unauthorized state reversal. | NE |
| U40 | Registrar / B,X / D09 | Run two-process booking, rescheduling, check-in/cancellation and slot-edit/booking tests against candidate engine; inspect evidence. | Lock waits demonstrated; no overbooking, mixed attendance state, lost original reservation or schedule corruption. | NE |
| U41 | Registrar + all eligible requesters / X / D07,D11 | Confirm closure intersecting consultations, retry closure handling; follow notices as Student, Alumni and eligible Applicant. | Consultation notice opens authorized My Appointments destination; no duplicate notice; capacity/status effects follow existing disruption rules. | NE |
| U42 | Registrar + legacy requesters / X / D08,D11 | Apply closure to historical document appointments; follow Student/Alumni/Applicant destinations. | Legacy history destinations retained; historical applicant destination accessible; payments and schedules unchanged by notification routing. | NE |
| U43 | All / P,A / D11 | Open own notification, change read state, try another user's ID; deliver/retry approved sandbox email. | Owned read state only; correct recipients/link, no duplicate workflow notification; failure visible and retry recoverable. | NE |
| U44 | Registrar + Admin / P,A / D12 | Search/filter/page archive, change page size, export permitted report; forge unpermitted filters/record IDs. | Scope and filters persist; configured pagination options enforced; no hidden confidential notes or unauthorized exports. | NE |
| U45 | Admin + IT / A,N / D12 | Open backup interface with allowed/forbidden roles; attempt uploaded SQL restore with harmless fixture. | Unauthorized access denied; web restore rejected; no SQL executed; restricted backup/download audit retained. | NE |
| U46 | IT + institutional data owners / X / D12 | Execute isolated signed-backup restore/recovery drill from deployment guide; compare baseline before reopening test service. | Proven provenance, measured approved recovery objectives and complete DB/private files/key recovery; financial/history reconciliation signed. | NE |

## Shared usability, accessibility and operational cases

Execute each applicable UI row across all six role workspaces, including forms, tables, dialogs, notifications and exports. Use desktop and 320/375/768/1024/1440px layouts, light/dark themes, supported institutional browsers and mobile devices; record actual versions. Browser automation is supplementary to keyboard, screen-reader and human comprehension checks.

| ID | Type / prerequisites | Steps | Expected result / acceptance criteria | Actual result |
| --- | --- | --- | --- | --- |
| U47 | P,B / each role | Navigate dashboard/sidebar/mobile menu, long lists and multi-step forms at listed widths; rotate mobile device. | No inaccessible controls or page-level horizontal overflow; necessary table scroll labelled/usable; correct active navigation. | NE |
| U48 | P / keyboard only | Tab through actions; open/close dialogs; submit validation errors; use Escape where supported and return to trigger. | Visible logical focus, no trap outside modal, labelled buttons/fields, correct dialog focus restoration; no hidden overlay intercepting input. | NE |
| U49 | P / screen reader | Read headings, form labels/errors, required controls, table headers, status/notification changes and dialog title. | Meaningful names/order and accessible feedback; errors linked to controls; status not conveyed by color alone. Record reader/version. | NE |
| U50 | B / theme + zoom | Switch light/dark theme, increase text/zoom to 200%, test high contrast/reduced motion; measure contrast of text/focus/errors. | WCAG 2.2 AA target reviewed: normal text 4.5:1, large text 3:1 and applicable non-text 3:1; content/actions remain usable; reduced motion respected. No conformance claim until evaluated. | NE |
| U51 | N,B / forms | Submit errors at top/bottom, long names/remarks, slow/double submission, back/refresh and expired session. | Clear actionable validation, safe preserved input, no duplicate records, no hidden busy state; reauthentication preserves integrity. | NE |
| U52 | N / CDN outage | Disable approved chart CDN in staging; inspect dashboards/reports, then restore CDN access. | Numeric summaries remain and explanatory fallback works without JS errors; successful chart rendering separately verified online. | NE |
| U53 | A / staging web server | Directly request `.env`, logs, backups, private proofs and source paths; check another owner's signed/protected URL; inspect cache headers. | No secrets/private documents exposed; public root is `public/`; private responses not stored by shared cache; no directory listing. | NE |
| U54 | N,B / deployment rehearsal | Test HTTPS redirect, trusted host/proxy, cookies, CSRF denial, logout/session invalidation and expired invitation using approved host. | Secure transport/session controls work behind actual proxy; no mixed content, forged-host links or authentication bypass. | NE |
| U55 | X / sandbox integrations | Pause approved worker in rehearsal, create notification work, resume; exercise scheduled outbox processing and retry. | Durable backlog drains once with observed failures/retries; approved mail delivery confirmed; no external production message. | NE |
| U56 | B,X / representative data | Run approved ramp/steady/burst workload and last-seat races; observe response percentiles, DB locks/errors, queue age and consistency. | Meets institution-approved load/SLO with no capacity/payment/history violation; report measurements rather than extrapolating test-suite runtime. | NE |
| U57 | X / history baseline | Compare document/payment/receipt/release, academic and appointment history before/after accepted UAT and upgrade rehearsal. | Every intended transition explained by audit; immutable values/relationships and monetary reconciliation preserved. | NE |
| U58 | X / rollback rehearsal | Deploy prior compatible immutable artifact in isolated rehearsal, verify caches/workers/assets and smoke tests; simulate restore decision separately. | Code rollback and data recovery paths independently demonstrated; no lost post-cutover transactions without explicit reconciliation decision. | NE |

## Defect handling and institutional signoff

Block release for unauthorized access/disclosure, lost history, incorrect money, duplicate collection/release, overbooking, invalid state transition, failed recovery or inaccessible essential workflow. For other findings, record impact, owner, workaround and accepted deadline; the institution decides severity and residual-risk acceptance. An undocumented policy (grades/prerequisites/unit caps/refund entitlement, for example) is a decision request, not permission to invent behavior.

| Signatory | Required evidence | Decision / name / date |
| --- | --- | --- |
| Admin representative | U01–03, U09–10, U43–45; applicable shared cases | Pending |
| Registrar representative | Admission, records/imports, enrollment/revision, documents/release, consultations/closures/history; shared cases | Pending |
| Cashier representative | U17, U23–28, U43; original/confirmed-refund reconciliation; shared cases | Pending |
| Student representative | Own admission-to-enrollment/revision/payment/documents/consultations/history; shared cases | Pending |
| Alumni representative | Own records/documents/payment/consultations/history; shared cases | Pending |
| Applicant representative | U04–08, U21, eligible U30–42; shared cases | Pending |
| IT/security/DBA | Deployment checklist, recovery, private storage, workload/engine evidence | Pending |
| Institutional release authority | All required cases executed, blockers resolved and residual risks explicitly accepted | Pending |

Reference behavior: [advising](advising-appointments.md), [document remediation](document-request-final-remediation-2026-10-28.md), [enrollment acceptance](enrollment-workflow-acceptance.md), [paid replacement](paid-enrollment-subject-replacement-plan.md), [academic records](academic-record-management.md), [payment history](payment-history-enhancements.md), [payment reports](payment-reports.md), [personal exports](personal-payment-history-exports.md), [session security](session-security-hardening.md).
