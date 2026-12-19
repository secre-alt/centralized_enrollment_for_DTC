# Decorative-initial warning review

18 December 2026. The raw scans remain unchanged. This review does not claim a clean raw axe report or whole-site WCAG conformance.

The shared avatar component renders visible initials in an `aria-hidden="true"` wrapper. The dashboard avatar is a profile-settings link explicitly named “Open profile settings”; its initials identify the account symbolically rather than spelling that action. The sidebar account button contains the same decorative avatar plus the visible full user name and role. Its corrected `aria-labelledby` references both full-text labels. The control continues to expose its expanded state and associated account panel.

The installed axe `labelContentNameMismatchEvaluate` compares all visible text, including the hidden decorative initials, to the accessible name. It reports both controls because the initials are absent from their functional names. The [W3C Label in Name explanation](https://www.w3.org/WAI/WCAG22/Understanding/label-in-name.html) distinguishes symbolic characters from human-language functional labels. Our manual disposition is that **only this initials-only mismatch is an automated false positive**, provided the real control name contains all functional visible labels and the avatar remains explicitly decorative. No ordinary action text may be excluded by this disposition.

The next fixture revision must preserve every raw axe result and separately record this narrow disposition. It must validate the exact control, its nonempty hidden avatar initials, its accessible name, and the visible full name/role when applicable. Any other mismatched control or rule remains a failing check. This documents a technical correction to a newly introduced indiscriminate zero-warning assertion; it does not remove an existing application regression assertion or disable an axe rule.

Avatar target-size warnings are **not** covered by this disposition. The current 42px mobile avatar link and overlapping photo button leave only 22px of unoccluded width. Increase the shared narrow avatar wrapper to the existing 48px size, then verify actual geometry, safe pointer activation and raw axe at 320/375px. Keep existing profile destination and photo-picker behavior.

Manual screen-reader/speech-input acceptance remains outstanding. The diagnostic documentation and browser accessible-name assertions do not substitute for that acceptance.
