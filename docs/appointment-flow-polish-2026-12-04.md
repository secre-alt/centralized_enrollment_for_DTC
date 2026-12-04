# Appointment flow review - December 4, 2026

Reviewed the consultation booking/rescheduling controllers, Registrar transitions, lifecycle replay middleware, cancellation service, portal/Registrar views, PDF fields, role routes and existing workflow tests. This is a focused code and fixture review, not institutional acceptance of every appointment configuration.

| Gap | Change |
| --- | --- |
| Replayed booking/reschedule/cancellation returned to the default booking screen | Consultation replays now retain `section=appointments`. Operation identity and replay protection remain in the lifecycle service. |
| Missing `staff_remarks` could reach an undefined array key | Require the field to be present; explicit null/empty remains allowed for clearing a note. Validation occurs before the transition. |
| Consultation cancellation success described document/payment handling | Use consultation-specific feedback without claiming notification delivery succeeded. |
| Confirm remained available after the start time although the server rejects it | Hide that action using the existing slot helper; retain Details and rejection review with an explanation. No automatic status change. |
| A requester could select a slot they already occupied if spare capacity remained | Exclude their other capacity-occupying bookings from booking/reschedule pickers; retain the current appointment slot and allow cancelled slots to reappear. POST checks still enforce capacity and duplicates under locks. |

Verification:

- `AppointmentFlowRecoveryTest`: 3 tests / 13 assertions passed, using in-memory requests and a mocked lifecycle. Covers consultation replay destinations, missing notes and explicit empty notes; it does not establish database transition behavior.
- Current Blade table fixtures passed at 390, 768 and 1440 pixels in both themes, including future/expired pending actions, long text, row alignment, contrast, overflow and final-action footer clearance. Screenshots were inspected. The fixture uses an archived rendered portal shell with current Blade content and local styles, not a live authenticated page.
- Booking/reschedule picker browser fixtures passed, including restored selection, month/day/time selection, validation, summary and responsive light/dark states.
- Shared confirmation browser checks and the source inventory were run. The queue retains the shared confirmation component and changes only eligibility for showing Confirm.
- PHP syntax and whitespace checks passed. No migration, dependency installation or asset build is required.

Database baseline: the focused workflow run failed before any assertions while migrating `dtc_testing.application_email_changes` (MySQL error 150, incorrectly formed foreign key). The subsequent full-suite attempt stopped at the same migration. The new picker database regression test is present in `ConsultationIntegrityTest`, but database workflow/capacity/concurrency regression acceptance remains unverified until that migration issue is resolved. Production data was not migrated or cleaned up.

Policy boundary: the existing implementation permits staff check-in on the scheduled day and no-show marking after the scheduled end. A stricter late-arrival cutoff or automatic expiry of pending requests needs an approved Registrar rule; this review preserves those policies. Live Student/Alumni/Applicant/Registrar/Admin journeys and production-specific configurations still need manual acceptance.

## Visual follow-up

Consultation summary disclosure: group the heading/subtitle, show an explicit Show summary / Hide summary toggle, and keep the full header keyboard-operable through native details/summary. The neutral bordered container has no shadow. Expanded totals follow existing report filters across all statuses, with aligned numeric counts and a total row. Below 576px the semantic table uses stacked service/status/count rows to avoid breaking short status words into narrow columns. Verification uses the current Blade fixture at seven widths in both themes, including Enter/Space toggling, total calculation, overflow and expanded screenshots; this is not live authenticated acceptance.

Addressed the five visual findings in the Registrar appointment queue:

- Use the existing record-card presentation below 1280px, including tablet widths where the expanded sidebar leaves too little room for six columns. Date/time and status share a row; wider cards place service and purpose beside each other. Actions remain visible without horizontal scrolling.
- Remove the reserved two-action row height. Desktop rows follow their content, with a compact Details eye button and the next workflow action on the same line. The icon retains the requester's accessible label and a visible hover title.
- Confirm, Check in and Complete use the same shared primary button style. Details uses shared DTC focus/hover colors; the confirmation dialog itself is unchanged.
- Keep narrow cards compact by removing the separate status row and repeated Service label. Full purpose and email remain available in Details.
- Quiet the collapsed consultation summary, combine the search hint and date presets on wider screens, hide the hint visually on narrow screens while retaining its accessible description, and remove an extra separator above the table. Result controls and table/footer content use consistent 16px gutters.

The current Blade fixture passed at 320, 390, 768, 1024, 1280 and 1440px in light and dark modes. Checks cover compact desktop rows, horizontal action alignment, tablet/mobile card visibility, no cell/page overflow, readable secondary text, full values in Details, dialog bounds, focus restoration and final controls clearing the fixed footer when scrolled to the end. Screenshots were inspected. Shared modal fixtures (42 cases), confirmation fixtures (12 theme/viewport combinations) and four confirmation contract JavaScript tests also passed; the source confirmation inventory was regenerated. This remains rendered fixture evidence, not live authenticated acceptance. No database behavior, migration or build command changes are required for these visual updates.

The desktop balance follow-up gives Student and Service more column space and uses a 96px minimum cell height so ordinary one/two-line records share a consistent rhythm. Longer content can still expand rows. Workflow button shadows are removed within the consultation table; mobile/tablet cards retain their content-driven height. The browser fixture also covers 1740px and checks ordinary row-height consistency and flat action styling.
