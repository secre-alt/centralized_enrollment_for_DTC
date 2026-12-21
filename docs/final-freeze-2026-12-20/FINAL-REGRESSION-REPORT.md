# Final regression report — DTC EMS

Verification began 20 December 2026; report generated 2026-12-21T19:04:48.410498+08:00 (Asia/Manila). **Verdict: NO-GO — local system freeze not approved.** Automated gates contain failures; retained security/recovery findings and qualification limits are detailed in the assessment. No deployment, release tag, commit, push or formal UAT was performed.

## Candidate and environment

Branch `main`, commit `e391ff4b9d9403a8f00519263e78390d4ae6db29`, committed `2026-12-20T08:21:28+08:00`. The tested candidate includes the uncommitted `candidate.patch`; it is not the pristine audited commit. `candidate-source-sha256.json` identifies the runtime source, and `candidate-stability.json` checks its preservation. Initial working tree: clean. Concurrent edits appeared later and were preserved, not discarded. The supplied ZIP is reference evidence; its own SHA-256 manifest was checked in `supplied-archive-review.json`.

During qualification, address layout/messaging edits appeared in `public/css/application-wizard.css`, `public/js/admission-location.js`, `public/js/application-wizard.js`, `resources/views/public/application/create.blade.php` and `tests/browser/admission-layout.cjs`. They were not authored by this regression task. The hash check detected the changed candidate and incomplete runs were stopped. Further changes and a confirmed overnight Windows sleep/resume invalidated the next attempt. On 21 December, the user confirmed that editing was finished and explicitly included the current files; the tree was re-snapshotted for the complete acceptance repetitions. The separate admission-location hint edit had by then been reverted by its author. `original-admission-fix.patch`, `original-candidate-source-sha256.json`, `candidate-change-detected*.json`, and the pre-overnight snapshots retain the earlier boundaries. No partial/interrupted run is counted as a complete gate. The final runner requests temporary system wakefulness, restores it on exit, and rejects a run if Windows records a resume event during that gate.

Runtime: PHP 8.4.28 (cli) (built: Nov 18 2026 00:57:45) (NTS Visual C++ 2022 x64); Node v24.21.0; npm 11.19.0; Composer 2.8.8; Laravel v13.48.0; PHPUnit 12.5.45; database 8.4.11 through the MySQL driver. Installed PHP/Node package versions are in `FINAL-SYSTEM-BASELINE.json` and raw package inventories. The current checkout uses Laravel 13/PHP 8.4, despite older repository stack prose. No dependencies were changed.

## Defect and correction

All five previously reported methods were independently reproduced: the two AdmissionRequirements cases, the ApplicationEducationLevels case and the two ApplicationLocationPicker rendering cases. Each failed with HTTP 500 and the same compiled Blade `Unclosed '[' does not match ')'` error. The dedicated baseline run completed 11 tests with five failures; this is fresh reproduction, separate from the supplied historical 89/999 and interrupted diagnostic.

`resources/views/public/application/create.blade.php`: create `$locationPayload` in the existing PHP block, then call `@json($locationPayload)`. Regions, provinces/independent cities, municipalities, barangays, sitios, postal codes and international behavior retain their existing catalog/validation paths. The locked compiler splits comma-separated directive expressions, so passing the array inline generated invalid PHP. The single variable retains safe HEX encoding.

`tests/Feature/ApplicationLocationPickerTest.php`: one new rendered HTTP regression checks valid JSON, hierarchy entries and script-markup escaping. The raw Blade compilation fails before and passes after. No new migration, workflow page, dependency, validation bypass or weakened assertion was introduced. Evidence scripts/reports are under this directory; `candidate.patch` records the application/test diff.

## Fresh results

| Gate | Tests | Assertions | Failures | Errors | Skipped | Exit | Result |
|---|---:|---:|---:|---:|---:|---:|---|
| admission-reproduced | 11 | 80 | 5 | 0 | 0 | 1 | FAIL |
| admission-after | 123 | 4760 | 0 | 0 | 0 | 0 | PASS |
| phpunit-mariadb-diagnostic | 1000 | 17681 | 1 | 0 | 0 | 1 | FAIL |
| mysql84-focused | 13 | 258 | 0 | 0 | 0 | 0 | PASS |
| phpunit-full-1 | 1000 | 17690 | 0 | 0 | 0 | 0 | PASS |
| phpunit-full-2 | 1000 | 17690 | 0 | 0 | 0 | 0 | PASS |
| phpunit-random | 1000 | 17693 | 0 | 0 | 0 | 0 | PASS |
| browser-authenticated | 13 | 174 | 2 | 0 | 0 | 1 | FAIL |
| browser-refund-retry | 1 | 24 | 0 | 0 | 0 | 0 | PASS |
| browser-confirmations-retry | 1 | 9 | 1 | 0 | 0 | 1 | FAIL |
| browser-confirmations-network-retry | 1 | 13 | 0 | 0 | 0 | 0 | PASS |

Additional gates: JavaScript **112 passed, 0 failed, 0 skipped** (`javascript-final.tap`); Vite production build **64 modules** (`build-final.log`); shared modal fixture **64 states** (`portal-modals.log`). See exit files for gate acceptance. The complete PHP inventory is identical across the two consecutive runs and randomized seed **20261220**. Focused/full/repeated counts overlap and must not be summed as unique coverage. The method-level CSV contains every executed JUnit case, including red reproduction.

The full default suite includes real independent-process database concurrency cases, entrance-examination workflow/security, Cashier payment verification, ownership/role checks and PDF generation/download checks. PDF tests assert content type, `%PDF-` bytes and private/no-store headers. Offering/slot concurrency cases retain assertions that both workers reach lock wait before release; a simple sequential last-seat test is not substituted. Default-suite coverage by descriptive area: `{'Concurrency/integrity': 42, 'Other workflow/security/interface': 535, 'Authentication/session': 27, 'PDF/downloads': 7, 'Enrollment': 136, 'Admission/location': 7, 'Admission': 104, 'Payments/financial access': 107, 'Entrance examination': 29, 'Authentication': 6}`. These are test classifications, not formal institutional requirement IDs.

The completed MariaDB diagnostic is deliberately retained as a FAIL: 1,000 tests / 17,681 assertions / one failure in PaymentTimestampMigrationTest, where information_schema returned the string `'NULL'` instead of SQL null. No assertion or financial migration was changed. The focused reproduction and all acceptance repetitions use the available MySQL 8.4.11 engine. The interrupted MariaDB repeat is not counted as a completed run. This is an environment/test-metadata disposition, not a claim that MariaDB passed qualification.

Authenticated automation is separate from standalone fixtures. `browser-authenticated.xml`, browser logs, `browser-evidence-index.json` and copied results/screenshots identify the actual executed scope. The PHP browser harness uses real HTTP middleware, synthetic accounts for all six roles and the isolated database. Its router checks the resolved dtc_testing identity before enabling production middleware behavior for request processing; this fixture configuration is not a deployment. It does not establish production, other-browser/device, manual assistive-technology or institutional acceptance. Raw axe warnings/incomplete observations retain their manual-review limits.

The original 13-case browser suite failed two cases (11 passed). The refund journey exceeded its five-minute watchdog without a browser error and passed a targeted retry (1 test, 24 assertions); the cause of the timeout was not established. The profile-photo crop dialog failed twice while the sandbox could not reach the application's existing Cropper CDN; the targeted network-enabled retry passed (1 test, 13 assertions). These retries do not turn the original suite into a clean run. The first retry selection matched no tests and is retained as an invalid attempt. CDN availability remains a runtime dependency.

Visual inspection of all six admission address screenshots found that the dark images show a white header with pale navigation text. That address fixture toggles the body class without the document-element class, so it does not establish whether the same contrast occurs through the actual theme control. Full-shell dark-theme verification remains open; the layout assertions alone do not establish visual acceptance.

Fresh browser result-array counts (states/checks may overlap and are not additional PHPUnit cases):

- `browser/admission-layout/dark.json`: {'records': 7}
- `browser/admission-layout/expanded.json`: {'records': 4}
- `browser/admission-layout/functional.json`: {'checks': 7}
- `browser/admission-layout/measurements.json`: {'records': 315}
- `browser/browser-flow-06a7642f6132/confirmation-role-results.json`: {'results': 12, 'errors': 0}
- `browser/browser-flow-231a997ca427/confirmation-role-results.json`: {'results': 84, 'errors': 0}
- `browser/browser-flow-8f10d575a975/confirmation-role-results.json`: {'results': 12, 'errors': 0}
- `browser/browser-flow-df8cbb9bbb40/role-pages-results.json`: {'results': 60, 'boundaries': 4, 'errors': 0, 'consoleErrors': 122, 'requests': 125}
- `browser/cashier-dashboard-b2909d1b6332/results.json`: {'results': 12, 'errors': 0}
- `browser/exam-browser-e595373efd66/results.json`: {'records': 140}
- `browser/public-feedback-9f745c24940f/results.json`: {'keyboard': 24, 'feedback': 36, 'errors': 0}
- `browser/shared-accessibility-1ea28f05f761/results.json`: {'states': 240, 'defects': 0, 'errors': 0}

## Database and environment controls

PHPUnit forces MySQL driver/loopback/database `dtc_testing` and clears DATABASE_URL. Tests guard the resolved database before destructive work; browser/concurrency workers retain their guards. Suites ran sequentially. Fresh verification executed **75 migrations**, producing **58 tables**, **672 columns**, **107 foreign-key constraints** (107 participating column rows) and **264 index-column entries**. No application migration was added or run against operational data. `schema.json` and `PHYSICAL-ERD.mmd` describe the freshly migrated testing schema, not operational records.

System metadata reads use information_schema, as required for lock-wait proof and schema export. `TestDatabaseGuardTest` deliberately switches to information_schema to verify that the destructive-query guard rejects the attempted DROP, then restores dtc_testing; this is not a fixture operation on another application database.

Initial database connections were refused and two admission attempts were stopped before assertions; their logs are retained as environment attempts. An initial database server startup resolved the XAMPP default data directory before explicit isolation was verified; it was stopped before any test/migration, and restarted with `--no-defaults` plus an explicit workspace datadir. The first isolated engine was MariaDB 10.4.32; its diagnostic metadata failure led to final qualification on existing MySQL 8.4.11 binaries with a separate new workspace datadir. Both instances were bound to loopback, and the MariaDB test instance was stopped before MySQL qualification. No Windows/Linux or other-engine equivalence is claimed. A read-only process check confirmed the remaining PHP processes belonged to the user's development server; they were preserved. The initial JavaScript helper attempted its configured settings read while the database was unavailable. A preliminary 112-case pass on dtc_testing overlapped the focused PHP run; it is retained separately, and the final JavaScript gate ran serially after the PHP/database gates with PHPUnit's testing configuration. Restricted Vite/esbuild directory access failed, and the approved unrestricted retry passed. Prior failed attempts are not reported as application failures or gate passes.

The final isolated MySQL fixture uses the existing local harness settings: binary logging disabled, 64 MiB buffer pool and redo capacity, and 30 maximum connections. Strict SQL mode, `innodb_flush_log_at_trx_commit=1` and `sync_binlog=1` remain enabled; `schema.json` records the resolved settings. An earlier incomplete default-binary-log run was stopped before these final repetitions. A restart attempted before shutdown completed failed to open `ibdata1`; after confirmed shutdown, startup succeeded without data repair. The first schema-helper connection failure misleadingly returned process exit 0 through Laravel's console exception handling; that attempt is retained as failed, and the helper now fails closed and records explicit migration exit status. The successful fresh schema export was independently checked before the final runner started. Windows script execution policy also rejected a direct script invocation before any suite started; the runner was then invoked with a process-scoped policy bypass for the reviewed evidence script.

## Evidence and limits

`FINAL-SYSTEM-BASELINE.json` records actual identity/runtime/results; `REGRESSION-TEST-MATRIX.csv` records per-method outcomes; `FAILURE-CLOSURE-REGISTER.csv` closes only independently verified admission failures and retains inherited findings. `CAPSTONE-MANUSCRIPT-ALIGNMENT.md` supplies implementation/methodology/BPMN/architecture/requirements guidance and the historical evaluation boundary. The original Word manuscript was not edited or supplied for final text/figure reconciliation.

`SHA256SUMS.txt` hashes the evidence files. `DTC_EMS_Final_Freeze_Evidence.zip` packages this directory, excluding itself and hash sidecars; its external `.sha256` verifies the archive without a circular manifest. No database files, credentials, session stores or operational dumps are included. Browser server/session/activation-link logs are excluded from the copied browser artifacts.

Remaining limits: retained local P1 security/audit/recovery findings; institutional MFA/recovery decision; operational historical-data reconciliation; deployment qualification; manual accessibility, formal UAT, recovery drills and representative load acceptance. MariaDB qualification failed as detailed above. No October survey result is attributed to this December candidate. See `SYSTEM-FREEZE-ASSESSMENT.md` for the explicit decision.
