# Wireframe document review — December 1, 2026

Input: `C:\Users\JEREMY\Downloads\DTC_Wireframes_3.15_updated.docx`.
Output: `DTC_Wireframes_3.15_reviewed.docx` in this directory. The input was preserved.

## Changes

- Reviewed drawings 2, 3, 6, 7, 9 and 13. Preserved all drawings: they remain schematic summaries rather than exact screenshots. Updated their annotations where the source establishes conditional behavior or validation omitted from the earlier text.
- Dashboard: noted the live current-semester card omitted from the schematic. Removed the claim that a dedicated retry message and placeholder loading cards are verified implementation.
- Document submission: clarified three separate stages, purpose length, per-document records and conditional availability of GCash when the official QR is configured.
- Enrollment status: separated read-only viewing from revision-page inputs; documented complete-load checks, payment/program preservation, immutable approved history and refund reconciliation. Unconfigured academic policies are not described as enforced.
- Consultation: clarified active-service eligibility, duplicate-booking checks and server-side capacity rechecks.
- Document tracking: clarified conditional assessment milestones, free-document timeline and receipt eligibility. Preserved the existing mixed pickup/collection wording.
- Slot management: added future-start, overlap, closure and capacity checks; protected history from schedule changes/deletion; described the existing preview/confirmation cleanup for unused past slots.
- Filled Related FR IDs in all 15 tables using `docs/capstone-evidence/09-documentation/requirements-traceability-matrix.csv`. Every mapping is explicitly provisional. The repository says the approved manuscript is unavailable, so these are review mappings, not approved requirement assignments.
- Replaced the introduction's implied implementation/validation claims with the review scope and limits.

## Source evidence

| Wireframe | Main implementation evidence |
| --- | --- |
| 2 | `resources/views/portal/student/dashboard.blade.php`, `app/Http/Controllers/PortalDashboardController.php` |
| 3 | `resources/views/portal/partials/document-submission.blade.php`, `app/Http/Controllers/Alumni/DocumentRequestController.php` |
| 6 | `resources/views/student/enrollment/index.blade.php`, `_status-card.blade.php`, `revise.blade.php`; enrollment workflow and replacement documents |
| 7 | `resources/views/student/appointments/advising.blade.php`, `app/Http/Controllers/Student/AppointmentController.php` |
| 9 | `resources/views/alumni/requests/index.blade.php`, `_timeline.blade.php`, `app/Services/TransactionHistory.php`; payment-history documentation |
| 13 | `resources/views/registrar/appointments/slots.blade.php`, `app/Http/Controllers/Registrar/AppointmentController.php` |

Routes were traced in `routes/web.php`. The legacy pickup URL still exists; its existence alone does not establish an active pickup-booking UI. New document submission and current tracking screens direct users to walk-in collection.

## Verification and limits

- Visually inspected a contact sheet of all 15 embedded drawings; no new raster drawings were required.
- Package checks: 16 tables, 15 populated provisional FR rows. Only `word/document.xml` changes; embedded images, relationships and all other package entries remain byte-identical to the input.
- Microsoft Word opened and repaginated the revised copy, reporting **16 pages**, and produced `DTC_Wireframes_3.15_reviewed.pdf`. The automation session ended with an RPC error afterward; the PDF has an end-of-file marker, but its pages have not been visually inspected. No full-page visual acceptance is claimed. Check the longer annotation cells in Word before submission.
- `git diff --check` passed. No application code, dependencies, migrations or operational data changed. No application tests or authenticated portal checks were run for this document-only revision.
- Wireframes outside the six selected screens were not comprehensively re-audited; their FR rows were populated from the provisional matrix, while their existing drawings and other annotations were preserved.
