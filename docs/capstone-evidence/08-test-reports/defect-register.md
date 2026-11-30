# Evidence collection defects and limitations

|ID|Classification|Observation|Disposition|
|---|---|---|---|
|EVID-001|Fixture issue|pdf-downloads.cjs adds a second summary-PDF link into an already updated saved shell; Playwright strict selector finds two.|Reproduced, logged; remediation separate; no expectation changed.|
|EVID-002|Environment issue|Windows sandbox process creation began failing with CreateProcessWithLogonW 1909.|Approved external-sandbox commands continued collection; original suite completed.|
|EVID-003|Environment issue|Composer/npm initially could not contact advisory registries; npm.ps1 execution policy blocked npm wrapper.|Retried through approved network access and npm.cmd; both audits completed successfully.|

No product defect is inferred solely from a fixture/environment failure. Inspect browser and capture reports for further failed scopes.

EVID-004 (fixture issue): two added tests initially compared an unsaved-default model snapshot with a later database-loaded record. Rerun compares database-loaded state on both sides; 4 tests / 26 assertions passed. Initial XML/log retained.

EVID-005 (capture fixture issue): initial Cashier values used unsupported gcash/pending document fields, then the first correction lacked a private proof. The original image and first follow-up failure are retained. The final capture uses supported gcash_qr/pending_verification plus a disposable image explicitly labeled SYNTHETIC TEST IMAGE - NOT A REAL PAYMENT. No verification/rejection confirmation was submitted; no real transfer occurred.

EVID-006 (unresolved fixture/application handling): authenticated GET /admin/programs?timetable=1 returned HTTP 500 for the minimal synthetic published BROWSER 1A draft (configuration=[], no generated proposals, one subject/section). The existing /admin/programs list route passed separately. Capture-results.json preserves the blocked selected-draft attempt; timetable-capture-initial.* records the enclosing harness. That harness returning exit 0 does not make the blocked individual capture pass. No business-logic remediation or product-wide defect claim was made. Reproduce with the recorded minimal fixture on dtc_testing before classifying root cause.
