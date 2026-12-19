# Batch 2b shared accessibility correction proposal

**Proposal only, prepared while Batch 2 regression runs. No Batch 2b application edits or acceptance yet.** Existing authorization permits implementation after Batch 2 gates pass.

Preserve the current page layouts, navigation, role permissions, payment records and examination UI. Reconcile each owner against the final Batch 2 candidate before editing.

| Finding | Proposed focused treatment | Rendered acceptance |
| --- | --- | --- |
| A11Y-03 | Remove the inappropriate menu role from the shared ordinary navigation list, retaining AdminLTE's treeview data attributes, list structure and existing toggles. | Six-role sidebar native list semantics, expanded/collapsed groups, keyboard navigation and axe checks. |
| A11Y-04 | Give the three affected dashboard actions explicit accessible names using their existing translation keys. The other four header-label call sites already have names or retain visible labels. Preserve compact visual treatment and existing label-display exceptions. | Narrow Admin Add user, Registrar Manage slots and Cashier Process payments retain names; visible labels remain included in names on desktop. |
| A11Y-05 | Reuse semantic text tokens for muted utilities and dark text. Candidate muted colors: #5B6B80 light / #94A3B8 dark. Use a distinct link foreground where confirmed inline primary-colored text fails on dark surfaces; retain primary action backgrounds. Darken the light success foreground to #15803D where the existing token causes confirmed failures. | Scan actual shared shell, representative populated/empty dashboard/table/profile states, both themes and all requested widths. Check actual backgrounds and opacity; calculations alone close nothing. |
| A11Y-06 | Label the shared account-menu control from its visible user name and role; retain expansion, controls and menu behavior. | Accessible name contains visible name/role across all six roles; menu opens/closes by keyboard with correct focus. |
| A11Y-07 | Expand the existing profile password-toggle hit area to 44px using its current positioned wrapper; reserve input text space and retain focus styles, visibility toggling and field validation. | Each toggle is reachable, has an adequate actual hit area, does not overlap adjacent controls or input text, works by keyboard and remains usable at narrow widths in both themes. |
| A11Y-08 | Apply a reusable inline-link underline to the actual Programs Timetables link; retain destination and existing typography. | Non-color distinction remains visible in both themes, with suitable contrast and keyboard focus. |

[Candidate color calculations](batch-2b-color-proposal.json) show the proposed muted pairing exceeds 5:1 on the current light backgrounds and 5.7:1 on the listed dark surfaces. Success #15803D exceeds 4.75:1 on white/light-success surfaces. These are design calculations, not rendered evidence.

Inspected owners include the shared AdminLTE sidebar, `dtc-theme.css`, `utilities.css`, `profile.css`, existing dashboard action labels and Programs header. The existing Cashier raw scans independently confirm light account-role text 4.48:1, green amounts 3.29:1, dark muted text 3.78:1 and inline primary links 2.59:1. Original authenticated scans remain the broader finding evidence. Avoid a blanket primary-color change that would unintentionally alter action backgrounds.

Acceptance requires targeted regressions, actual authenticated role/profile/program browser evidence, raw axe output, screenshot inspection, full PHP/JavaScript/build gates and preservation review. Separate avatar obstruction or unmeasured issues require actual reproduction before being called confirmed defects. This proposal does not establish whole-site WCAG or institutional acceptance.


## Broader historical reconciliation prepared during the full gate

The [qualified historical inventory](batch-2b-historical-contrast-qualified.json) extracts **988 failing node observations / 26 color pairings** from the original 840-state authenticated audit. That original artifact stores summarized nodes in failureSummary, rather than full axe any/check structures; an initial empty derived extraction is retained and explicitly disqualified by the corrected inventory. Current Batch 1 Cashier scans independently reproduce the shared failures. Historical observations still require current rendered reconciliation before any fix is declared complete.

Additional confirmed owners to inspect include Bootstrap outline/link/muted styles, the Timetables code sample, informative alert links, Registrar import template/file-input colors, profile badges and enrollment status/eyebrow foregrounds. Representative original outline links are active anchors, not disabled-control contrast exceptions. Preserve existing action backgrounds and examination markup; correct text at its semantic/shared owner. The broader existing audit tool already clears all three theme classes and now handles the enrollment endpoint as an expected PDF download. Reuse that coverage without removing the report endpoint; do not treat the historical wrapper download mismatch as an application defect.
