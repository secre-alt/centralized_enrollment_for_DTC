# Examination accessibility exports

Live synthetic Registrar examination page with session editor open; six widths, both themes, Edge only. Original 140-check journey is separate. Not every application page or role.

Export completeness: **PASS — 12/12**. WCAG 2.2 AA conformance is **not established**. Known application findings remain open. Incomplete axe checks require manual review.

| Theme | Width | Violated rules | Affected nodes | Incomplete rules | Passed rules | Raw export |
| --- | ---: | ---: | ---: | ---: | ---: | --- |
| light | 320 | 3 | 15 | 1 | 31 | [axe-light-320.json](browser-artifacts/axe/axe-light-320.json) |
| light | 375 | 3 | 15 | 1 | 31 | [axe-light-375.json](browser-artifacts/axe/axe-light-375.json) |
| light | 430 | 3 | 15 | 1 | 31 | [axe-light-430.json](browser-artifacts/axe/axe-light-430.json) |
| light | 768 | 3 | 15 | 1 | 33 | [axe-light-768.json](browser-artifacts/axe/axe-light-768.json) |
| light | 1366 | 4 | 17 | 1 | 33 | [axe-light-1366.json](browser-artifacts/axe/axe-light-1366.json) |
| light | 1920 | 4 | 17 | 1 | 33 | [axe-light-1920.json](browser-artifacts/axe/axe-light-1920.json) |
| dark | 320 | 3 | 17 | 1 | 31 | [axe-dark-320.json](browser-artifacts/axe/axe-dark-320.json) |
| dark | 375 | 3 | 17 | 1 | 31 | [axe-dark-375.json](browser-artifacts/axe/axe-dark-375.json) |
| dark | 430 | 3 | 17 | 1 | 31 | [axe-dark-430.json](browser-artifacts/axe/axe-dark-430.json) |
| dark | 768 | 3 | 18 | 1 | 33 | [axe-dark-768.json](browser-artifacts/axe/axe-dark-768.json) |
| dark | 1366 | 4 | 22 | 1 | 33 | [axe-dark-1366.json](browser-artifacts/axe/axe-dark-1366.json) |
| dark | 1920 | 4 | 22 | 1 | 33 | [axe-dark-1920.json](browser-artifacts/axe/axe-dark-1920.json) |

Repeated elements across widths/themes are occurrences, not distinct defects. Raw JSON retains the rule tags, selectors, affected markup, checks, severity and manual-review results.

## Violated rules

- `aria-required-children` (critical): Certain ARIA roles must contain particular children; 12 scan occurrences. See [machine-readable summary](accessibility-summary.json) for elements.
- `color-contrast` (serious): Elements must meet minimum color contrast ratio thresholds; 12 scan occurrences. See [machine-readable summary](accessibility-summary.json) for elements.
- `listitem` (serious): <li> elements must be contained in a <ul> or <ol>; 12 scan occurrences. See [machine-readable summary](accessibility-summary.json) for elements.
- `label-content-name-mismatch` (serious): Elements must have their visible text as part of their accessible name; 4 scan occurrences. See [machine-readable summary](accessibility-summary.json) for elements.

## Manual review required

- `color-contrast`: Elements must meet minimum color contrast ratio thresholds; 12 scan occurrences.

Keyboard, screen-reader behavior, reading order, reflow at zoom, error recovery and full WCAG applicability still need manual institutional acceptance. No scan or rule was disabled to remove a finding.
