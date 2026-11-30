# UI-13 recapture

Recaptured 2026-11-30T08:16:28.833Z from the real authenticated Registrar appointment-slot page, using synthetic dtc_testing records. Viewport: 1366 × 768; light mode. Current uncommitted slot-interface changes are included; the earlier complete regression was not repeated.

Fresh image: 01-implemented-interfaces/required/UI-13-appointment-slot-management.png

Preserved original: 01-implemented-interfaces/supplementary/UI-13-before-recapture-20261130T064836028Z.png

Verification: HTTP 200, skeleton hidden, fonts settled, Upcoming selected with aria-current and three separate period buttons with at least the shared 8px gap (0.5px tolerance). Full-shell screenshot visually inspected. Capture harness passed 1 test / 9 assertions; browser assertions are additional checks, not separate PHPUnit cases. No slot action was submitted; no application code changed.

Logs: 08-test-reports/ui13-recapture.txt and ui13-recapture.xml. Initial runner failed before tests because PowerShell emitted a UTF-8 BOM before the PHP namespace; corrected runner passed. Original failure log is retained.
