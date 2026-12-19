# Batch 0 regression verification

15 December 2026. Authorized scope: reproducibility and browser baseline only. Production approval withheld.

Reference baseline: 958 configured PHP tests / 14,190 assertions; 112 JavaScript tests. New execution evidence is separate from the original audit logs.

| Gate | Current result |
| --- | --- |
| Preservation | 2,529-file start checkpoint and original tracked patch captured; final comparison pending. |
| Original lock/vendor | Lock restored byte for byte; all 125 locked package versions/source references restored and verified. Withdrawn patched-candidate results cannot certify the baseline. |
| Full configured PHPUnit | Completed: **958 tests / 14,175 assertions, 2 failures, zero skips**, 57m56s / 166MiB. Same exact 958 identifiers. Consultation lock-wait observation deadline and automatic-section worker-finish deadline failed. Current full gate is not accepted; focused diagnosis pending. |
| Full JavaScript | 112 passed, zero failures/skips. No JS/package-manifest changes. `evidence/phase2/start/javascript-tests.txt`. |
| Playwright/examination feedback | Pending. Original failure and diagnostic pass remain separate historical results. |
| Security | Original lock retains 16 advisory records across four packages. Withdrawn update's zero-advisory response is not the current candidate. |
| Frontend build | Passed controlled rerun: Vite 7.3.8, 64 modules, 132.27kB JS / 48.98kB gzip; isolated output, original public build preserved. Sandbox failure retained separately. |
| Diff/document checks | Pending final comparison. |

The early draft upgrade test failed because it compared an unrefreshed Eloquent attribute array with a refreshed DB row; it was withdrawn with Batch 1. It is not an original-suite failure or a data-loss finding. Any remaining product/browser failure must stay visible; no test assertion or security control will be weakened. No later batch begins from this execution.

Environment observation during the run: approximately 91.7% CPU and 735 MB available memory (`evidence/phase2/start/environment-slow-run.json`). This may influence timing but does not establish the failures' root cause. Assertions and worker lock-wait requirements remain unchanged.

The 15-assertion difference is accounted for in `evidence/phase2/start/assertion-count-comparison.json`: each failed concurrency case stopped six assertions early (12 total). A passing recovery/refund race executed its valid recovery-wins branch, which contains three fewer assertions than the refund-wins branch (`tests/Feature/EnrollmentTransitionConcurrencyTest.php:124`). No original assertion was removed or changed, and no case identifier is missing. This explains the count difference; it does not make the failed full gate pass.
