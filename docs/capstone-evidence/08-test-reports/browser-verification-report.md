# Browser verification

Existing authenticated harness: 8 PHP journey cases, 121 assertions, 0 failures, 0 errors. These counts are separate from the 857 default-suite tests. See authenticated-browser.txt/XML; sub-scenario counts are not unique PHPUnit tests. Runs include actual HTTP middleware and synthetic dtc_testing records. Browser output with per-page/theme/viewport results is retained where available.

Standalone/source checks: 27/28 passed. pdf-downloads failed. PDF layout failure is a fixture issue: saved HTML already contains the summary link and the script inserts another, producing a strict-locator ambiguity. No test or application code was rewritten to obtain a pass.

Additional interface collection: 40 screenshots (15/15 required), plus 4 actual PDF downloads. These are real authenticated/local pages, light theme at 1366×768. Capture result and original files are retained. Synthetic fixture states are not proof of the corresponding completed business transition.

Missing/blocked captures: SUP-selected-timetable-draft-blocked: Expected values to be strictly equal:

500 !== 200
. Additional requested supplementary states not listed in capture-results remain outstanding.
