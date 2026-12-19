# Batch 2 concrete UI correction proposal

Prepared during the Batch 1 full gate; **proposal only, no Batch 2 application source changed yet**. The latest user authorization already covers implementing confirmed findings after dependency gates; this document is a reviewable design record, not another approval request.

Keep the existing DTC EMS layout, navigation, sign-in dialog geometry, examination UI, controls and business flows. Make three focused changes in their shared owners:

1. **UX-01:** distinguish an authentication-feedback intent from accountless application/examination errors. Only genuine sign-in failures reopen the existing sign-in dialog. Keep lookup/examination feedback beside its recovery form. Preserve validation, permitted old email input and password/token exclusions; successful login clears the intent. The dialog's view-local error scope must not consume or hide the parent recovery page's errors.
2. **A11Y-01:** centralize readable error foreground/surface tokens and apply them to the existing inline and modal owners. Preserve layout and status meanings; target at least 4.5:1 for normal-size error text in actual light/dark rendered states. Keep unrelated action backgrounds and selected-state colors intact.
3. **A11Y-09:** retain the actual opener, then restore focus to a visible logical navigation control if that opener is hidden after the mobile menu closes or a resize. Preserve existing forward/reverse Tab containment, Escape, backdrop dismissal and repeated open/close behavior.

| Scenario | Required outcome |
| --- | --- |
| Expired accountless examination session | Inline recovery message; no unrelated sign-in overlay. |
| Invalid application lookup | Visible associated lookup feedback; no sign-in error treatment. |
| Invalid sign-in initiated from a recovery page | Existing sign-in dialog reopens with authentication feedback and permitted email; no password retained. |
| Successful sign-in | Existing role/intended destination; no stale auto-open feedback on later navigation. |
| Mobile/tablet open, Escape/backdrop close, resize while open | Focus returns to a visible, logical control; keyboard remains contained while dialog is open. |
| All six widths and both themes | Existing full-shell container/footer behavior retained; readable error colors and raw axe/keyboard evidence. |

Affected owners to reconcile immediately before implementation: AuthController login feedback, shared sign-in partial/JavaScript, public navbar interaction, public status feedback conditions and semantic theme/error CSS. Reuse existing Laravel session feedback and DTC components; no new workflow page, dependency, confirmation variant or page redesign. REL-03 polling correction remains in force and must not be reimplemented or weakened.

Acceptance requires targeted PHP/JS tests, rendered local HTTP keyboard/error journeys, screenshots/axe at 320/375/430/768/1366/1920 in light/dark, shared feedback/session regression, full mandatory gates and source preservation. This proposal alone closes no finding and does not establish WCAG conformance.
