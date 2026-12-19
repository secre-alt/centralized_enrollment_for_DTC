# Batch 2: public feedback and keyboard recovery

18 December 2026. **Implementation and targeted verification in progress; not accepted yet.** Batch 1 local gates passed; its external deployment prerequisites remain open. No operational database, configuration or infrastructure changes are authorized or performed.

## Findings and implementation

| Finding | Priority | Root cause | Focused correction |
| --- | --- | --- | --- |
| UX-01 | P1 | The shared sign-in partial treats every default validation error and generic session error as authentication feedback. Its JavaScript opens whenever that error block exists, interrupting accountless recovery. | AuthController uses Laravel's named `signin` bag for invalid credentials, validation, throttling and locked/pending-account feedback. The partial reads that bag; existing default-bag session-revocation feedback is supported only on the login route. Lookup/examination default errors stay with the parent form. |
| A11Y-01 | P1 | Normal error text uses #DC2626 against #FEF2F2 (about 4.41:1). | Shared `--dtc-error-text` and `--dtc-error-surface` tokens supply #B91C1C/#FEF2F2 in light mode and #FCA5A5/#1C0A0A in dark mode. Existing alert, sign-in and wizard field-error owners consume the tokens. Action/selected colors, geometry and confirmation dialogs remain unchanged. |
| A11Y-09 | P2 | Mobile navigation hides the sign-in opener before the delegated modal handler captures focus; close then attempts to focus a hidden destination. | Pass the actual trigger to the shared opener, retain it across duplicate open calls and restore focus to a connected visible opener or visible navigation control after Escape/backdrop/resize. Existing trap and close animation remain. |

Affected roles: unauthenticated visitor/applicant, all users signing in; shared alert colors also reach authenticated pages. No academic or financial state transition changes.

Existing modified files: `app/Http/Controllers/AuthController.php`, `resources/views/partials/signin-modal.blade.php`, `public/js/signin-modal.js`, `public/css/dtc-theme.css`, `public/css/signin-modal.css`, `public/css/application-wizard.css`, `tests/Feature/LoginSecurityRemediationTest.php`, `tests/Feature/AuditFixesTest.php`. [Exact pre-change archives/hashes](batch-2-starting-files.json). Existing uncommitted wizard styling is retained around the focused declaration change.

New tests: `tests/Feature/PublicSignInFeedbackTest.php` (seven cases), `tests/browser/PublicFeedbackBrowserTest.php` and `tests/browser/public-feedback.cjs`. The live browser harness reuses the existing guarded synthetic database, HTTP router, file sessions, installed Playwright/axe and Edge patterns. It requests no new application dependency, page or workflow.

## Regression expectation justification

Six existing login assertions now target the `signin` bag instead of `default`. Field/message checks, rate-limit values, authentication/guest checks, case names and assertion counts are retained. This records the intended separation that fixes UX-01; it does not weaken the security expectation or alter middleware's existing revocation errors. New tests explicitly reject leaked lookup errors inside sign-in and leaked authentication errors inside lookup. Password input is never retained.

## Evidence so far

- [Red regression](batch-2-feedback-red.json): original expired examination recovery renders the unrelated modal error; 1 test / 6 assertions fails at the precise non-leakage assertion. No baseline test was removed or skipped.
- [Targeted corrected gate](batch-2-feedback-targeted.json): **39 tests / 384 assertions PASS**, including all seven new feedback cases, existing login security, account/session security, settings enforcement and notification-feedback lifecycle tests. Source hashes match; sampling is uninterrupted. Native 40.533 seconds, PHP peak 72 MiB.
- PHP syntax and JavaScript parse checks pass for changed controller/new browser harness/script. The live browser gate is pending, with 24 planned keyboard/resize/backdrop states across both actual public shells and 36 inline/modal/toast contrast/axe states at 320/375/430/768/1366/1920, light/dark. Planned coverage is not a result.

## Gates and limits still pending

Complete live browser results, screenshot inspection, relevant security/accessibility results, complete PHP and JavaScript suites, production build, final preservation/diff checks and finding-register updates are required before local Batch 2 acceptance. No later application batch has started. Existing unrelated axe findings remain open for their dependency-ordered batches; neither targeted contrast calculations nor a functional browser pass establish whole-site WCAG conformance. Assistive-technology/manual institutional acceptance and staging remain unperformed.


## Completed live browser evidence

[Gate](batch-2-public-browser.json): **1 PHP test / 15 assertions PASS**, native 2:13.685, 54 MiB PHP peak; unchanged captured source and uninterrupted sampling (maximum gap 30.020 seconds). **24** actual status/landing keyboard states pass 20 forward and 20 reverse Tab presses, Escape, backdrop dismissal and resize while open. **36** inline/modal/toast states cover 320/375/430/768/1366/1920 in light/dark; minimum rendered text contrast is **5.9146 / 5.9146 / 6.3237** respectively. All **36 raw axe scans record zero violations** in those tested feedback states. Incorrect and validation-rejected credentials show only sign-in feedback; valid login and real-CSRF logout complete. No synthetic payment/application record is created. [60 screenshots, 36 raw scans and hash inventory](batch-2-public-browser-artifacts.json), [seven visually inspected samples](batch-2-visual-inspection.json). This is Edge/local synthetic evidence, not universal WCAG, screen-reader, cross-engine, staging or institutional acceptance. The full 991-case suite, JavaScript/build, applicable role/examination gates and final preservation remain pending.


## Local Batch 2 acceptance

**PASS:** complete PHP 991/14,421, all prior 984 identities retained; JavaScript 112, build, role 60/four boundaries, examination 140 and public 24 keyboard/36 feedback states. All captured source hashes remain unchanged; full sampling maximum gap 30.334 seconds. Initial preservation: 6954 files, 6925 unchanged, 29 reviewed modifications, none missing/unexpected. Git diff --check passes. [Qualification and exact allowlist](batch-2-local-qualification.json). UX-01/A11Y-01/A11Y-09 are locally closed; 23 findings remain open/partial. Batch 2b is authorized next. Production approval remains withheld.


A final PowerShell redirect wrapper reported exit 1 because Git LF/CRLF warnings were converted to NativeCommandError records. The retained log contains no whitespace defect. The same native git diff --check invocation through cmd.exe exits **0**, with existing line-ending warnings retained in batch-2-final-native-diff-check.txt. No Git configuration or source normalization was applied. This is a wrapper result, not a failing application test or a waived whitespace check.
