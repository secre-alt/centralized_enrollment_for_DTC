# DTC EMS end-to-end test plan

## Baseline and scope

The audit found separate PHPUnit Unit and Feature suites, Node tests under both tests/js and tests/JavaScript, and PHP-driven browser tests outside phpunit.xml. The existing role script pairs desktop light with mobile dark. Several standalone scripts render local fixtures. The new Playwright projects exercise both themes at each viewport on real local HTTP pages. No application route, business rule or operational schema change is needed.

Use the repository's installed Playwright Test, PHP dependencies, local Edge and an existing disposable MySQL-compatible database named dtc_testing on 127.0.0.1. Read phpunit.xml before running. The database is rebuilt repeatedly. Never share it with another suite, developer session or institutional data. Use an isolated .env.testing and uncached Laravel configuration. Mail must resolve to the array transport. Browser proofs, accounts, amounts and receipts are synthetic. No external financial service or actual delivery is part of this plan.

## Phases

The npm QA commands share an operating-system file lock and reject overlapping runs before changing reports or fixtures. Use these commands to retain that protection. Direct PHPUnit commands and direct invocation of run.cjs bypass this lock. The existing photo confirmation journey needs network access to its Cropper.js CDN asset.

1. Run `npm run qa:all` from the repository root for the sequential evidence run. It archives the previous qa folder, runs Node tests, Unit and Feature tests including the multi-process MySQL tests, Playwright, then the existing PHPUnit browser journeys. A failure in a phase leaves the final exit status nonzero. Standalone browser scripts remain separate. Never point ui-ux-baseline or other standalone scripts at a live site.
2. For a focused Playwright run use `npm run qa:e2e`. The PHP host seeds random credentials, starts the guarded loopback server, runs the four projects with one worker and tears down the server and database fixtures. No manual login or existing application server is needed. A focused run replaces the latest Playwright results. Archive evidence before rerunning. For discovery use `node node_modules/playwright/cli.js test --list --reporter=line`.
3. Review `storage/framework/testing/qa/index.html` after a full run. Rebuild it with `php tests/e2e/report.php`. Open the Playwright report with `node node_modules/playwright/cli.js show-report storage/framework/testing/qa/html`. The host saves additional server and browser logs under storage/framework/testing/browser-flow-*.
4. Reconcile cases.csv with inventory.csv. The UAT links in tests/e2e/uat.csv identify related methods and broader regression classes. The current functional requirement CSV supplies exact method references. The inventory checks all 58 UAT IDs and 16 provisional FR IDs. Related counts overlap and cannot certify every variant. Keep institutional results in docs/user-acceptance-testing.md unchanged until signed execution.

## Coverage

| Area | Evidence |
| --- | --- |
| Authentication, profiles, help, navigation, notifications, administration, settings, audit and backup access | Browser sessions for Admin, Registrar, Cashier, Student, Alumni and New Applicant. Check permitted pages, forbidden requests, theme, overflow, logout and protected re-entry. |
| Applications, examinations, activation, academic records, imports, promotion, curricula and timetables | PHPUnit domain tests and authenticated page checks. Existing browser journeys exercise admission and examination flows. |
| Enrollment, COR, payments, revisions, refunds, history and reports | Existing guarded enrollment journeys, ownership and PDF tests, payment preservation assertions and concurrent seat workers. |
| Documents and collections | Browser login and logout with HTTP submissions using the page session. Missing purpose, replay, unique Registrar queue entry, assessment, denied Registrar verification, short payment, simulated exact payment, duplicate denial and receipt display. |
| Consultations, closures, legacy claiming, delivery and releases | Service and slot pages, PHPUnit lifecycle and multi-process races, notification retries and history checks. |

Classify reproducible violations of a documented rule as application defects. Record invalid selectors, fixtures or incorrect assumptions as test defects. Record absent prerequisites or incompatible runtimes as environment blockers. Leave unsupported or unexecuted cases untested. Retain the original failure with its project, test, timestamp and evidence before retesting. Do not weaken an assertion, skip a failure or change business code to obtain a pass.

## Microsoft Playwright Test Agents for Codex

The planner, generator and healer definitions were initialized with the installed Playwright CLI for Codex. Preserve the local session launcher and healer restrictions when upgrading. Agent use requires explicit delegation. For an interactive session run the following in a separate PowerShell terminal and wait for the ready message before starting the agent.

```powershell
$env:DTC_AGENT_SESSION = '1'
try { npm run qa:e2e } finally { Remove-Item Env:DTC_AGENT_SESSION }
```

Use playwright_test_planner to write plans under specs, playwright_test_generator to add tests under tests/e2e, and playwright_test_healer only for demonstrated automation defects. Start at tests/e2e/seed.spec.js. Import test and expect from ./fixture and use relative URLs. Include the applicable UAT and FR IDs as separate words in test titles. Avoid destructive backup actions and external URLs. The local MCP launcher requires the PHP host process. Close the agents and press Enter in the terminal to stop. An agent session alone produces no acceptance evidence.

Keep the ignored testing folder private. Traces, screenshots, HTML, session files and logs may contain synthetic passwords, CSRF tokens, cookies or proof images. Share only reviewed and redacted copies. Manual screen reader, 200% zoom, staging security, sandbox delivery, load, restore, rollback and institutional sign-off require separate evidence.
