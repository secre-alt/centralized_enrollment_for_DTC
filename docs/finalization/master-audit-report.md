# DTC EMS v1.0.0 baseline audit

<!-- QUALIFIED-20261219-START -->
## Current verification - 19 December 2026

Batch 2b accessibility corrections and SEC-06 notification navigation are locally qualified. The latest qualified complete PHP gate passed **992 tests / 14,492 assertions**; JavaScript **112 passed** and the production build passed. Applicable Cashier, role, examination, public-feedback and shared-modal gates passed. Raw accessibility warnings and incomplete automated observations retain their documented manual-review limits. **16 findings remain open/partial (7 P1, 7 P2, 2 P3).** The Apache access-log correction under SEC-04 passed its fresh local regression (992 tests / 14,492 assertions); other logging layers remain unverified, so the finding stays partial/open. SEC-02 remains an institutional release blocker. Production approval remains withheld. Historical observations below are retained as dated evidence.

[Current findings](findings-closure-register.md), [Batch 2b qualification](evidence/implementation-20261217/batch-2b-local-qualification.json), [SEC-06 qualification](evidence/implementation-20261217/batch-3-sec06-local-qualification.json), [SEC-04 progress](evidence/implementation-20261217/batch-3-sec04-report.md).

<!-- QUALIFIED-20261219-END -->

<!-- IMPLEMENTATION-20261217-START -->
## Current execution - 18 December 2026

**DTC EMS. Batch 2 locally qualified; production approval withheld.** The user authorizes all remaining dependency-ordered batches without routine approval stops. Batch 0 has conditional local acceptance; REL-03 remains historically closed. UI-01's proposed rename is superseded: retain DTC EMS. Earlier NO-GO/status paragraphs below are historical and are superseded only for authorized local corrective work. [Current findings register](findings-closure-register.md).

**Batch 1 local gates passed:** 984 PHP tests / 14,363 assertions, 112 JavaScript tests, production build, financial/migration/concurrency qualification, Cashier 12 width/theme states, six-role 60 checks and original examination 140 checks. SEC-01 and the additional REL-04/FIN-01 are locally closed. REL-01 operational migration and REL-02 actual runtime/staging transition remain partial. Retained startup/interrupted failures have no exclusive causal explanation; neither assertions nor original worker deadlines were relaxed. [Qualification](evidence/implementation-20261217/batch-1-local-qualification.json). Payment rollback must retain the compatible nullable schema **and null-safe callers**; restoring the demonstrated old caller can return HTTP 500. Never invent dates to reinstate NOT NULL. [Rollback limits](evidence/implementation-20261217/batch-1-report.md).

**Batch 2 local gates passed:** targeted **39 tests / 384 assertions**; complete PHP **991 tests / 14,421 assertions**, native **1:23:54.941**, peak **168 MiB**; JavaScript **112**; production build **64 modules**. All 984 prior case identities remain, plus seven explicit feedback cases. Source hashes match and full sampling is uninterrupted (maximum gap 30.334 seconds). Six-role recheck: **60 states/four security boundaries**; examination recheck: **140 original states**, with saved-record assertions. The new actual public-shell gate passes **24 keyboard/resize/backdrop states** and **36 inline/modal/toast states** at all six requested widths in both themes, with **zero violations in 36 raw axe scans**. Minimum measured text contrast is **5.91:1** for inline/modal errors and **6.32:1** for toast text. UX-01, A11Y-01 and A11Y-09 are locally closed. Six existing login assertions retain their fields/messages/limits and now target Laravel's named signin bag. [Root causes, files, red/green evidence and limits](evidence/implementation-20261217/batch-2-report.md), [qualification/preservation](evidence/implementation-20261217/batch-2-local-qualification.json), [case identity proof](evidence/implementation-20261217/batch-2-full-inventory.json).

All 6,954 starting files are accounted for by the final Batch 2 preservation check; existing changes are restricted to the reviewed source/lock/report allowlist, with no missing or unexpected files. Existing entrance-examination UI files and prior raw evidence remain preserved. No operational migration/data repair, infrastructure/credential change, staging deployment, Git staging or commit was performed. The environment hash comparison is to a separately dated later observation, not an invented initial checkpoint.

**23 findings remain open/partial. Batch 2b is next; no later application batch is complete.** SEC-02 remains an institutional release blocker: no approved MFA/recovery policy/provider. Known authenticated accessibility findings, external deployment/data/recovery requirements, remaining corrective batches, final randomized regression, staging, manual assistive-technology checks and institutional acceptance remain outstanding. Passing these scoped local gates establishes neither whole-site WCAG/ASVS conformance nor production readiness.
<!-- IMPLEMENTATION-20261217-END -->

## Additional confirmed findings from target qualification: 17 December 2026

The original 28 outstanding findings retain IDs and priorities. Target qualification discovered these two additional P1 findings; neither is a historical worker-cause claim. Current status: correction implemented, mandatory regression/browser gates pending. Native red runs and exact implementation/rollback limits are in [Batch 1 report](evidence/implementation-20261217/batch-1-report.md).

### REL-04: P1, pending-payment timestamp contract

**Affected roles/pages:** Student/New Applicant GCash submission (`POST /portal/enrollment/{enrollment}/payment/gcash`) and Cashier dashboard. **Source:** `app/Http/Controllers/Student/EnrollmentController.php:981-992` intentionally writes paid_at NULL before verification; original `2026_06_18_043838_create_payments_table.php:22` and `2026_11_19_000001_preserve_payment_collection_timestamp.php:12` impose NOT NULL; `resources/views/cashier/dashboard.blade.php:100` assumes a date object.

**Reproduction/evidence:** use the guarded isolated MySQL 8.4 test config with the pre-correction candidate. Existing `StudentGcashPaymentTest::a_student_can_submit_a_gcash_proof_for_their_own_pending_enrollment` returns HTTP 500 / SQLSTATE 23000 / 1048. First full target run also errors in the existing pending fixture. After nullable upgrade, the original Cashier caller returns 500 when a pending NULL-date record is present. All failures are retained, not skipped or converted to passing expectations.

**Root cause:** schema and view assume every payment attempt already has a collection timestamp, contradicting the existing pending/verified lifecycle. MariaDB legacy TIMESTAMP behavior had masked the MySQL insert failure; the new NULL-sensitive caller failure is independently reproduced.

**Solution/dependencies:** additive nullable/default-NULL migration with no data backfill and no ON UPDATE; null/state-safe display for the existing Cashier table. Existing Student/Cashier processing rules and original migration history remain. Depends on controlled deployment of the reviewed migration; none has run on operational data. Safe application rollback retains the compatible nullable column rather than inventing dates to restore NOT NULL.

**Acceptance:** real GCash POST persists a pending proof with unknown paid_at, ownership/repeat guards preserved, and subsequent Cashier verification records payment timestamps through the existing flow. Exact verified payment fields survive upgrade; refund/unrelated updates cannot rewrite old paid_at; rollback preserves unknown dates/history. Pending/legacy/rejected rows render without 500 or invented date/receipt. Full financial/academic/concurrency and rendered browser gates must pass.

### FIN-01: P1, unverified and wrong-period paid summary

**Affected role/page:** Cashier dashboard. **Source:** `app/Http/Controllers/Cashier/DashboardController.php` original monthly queries filter only month, both method counts use the same query, and totalPaid counts all payment records; `resources/views/cashier/dashboard.blade.php` original non-refund fallback says Paid for every status.

**Reproduction/evidence:** six synthetic records with verified Cash/GCash in the current month, verified records in another month/prior year, and legacy-dated pending/rejected proofs. The original rendered controller returns paidThisMonth = 5 where exactly 2 records meet the verified current-month/year rule. Native new regression fails 5 versus 2. Original row fallback also ignores stored pending/rejected status.

**Root cause:** aggregate queries omit verification, year and method scope; row presentation assumes every non-refund attempt is paid.

**Solution/dependencies:** reuse existing Manila PaymentReportFilters for bounded current-month dates; require verified state, filter walk_in for the walk-in count, and keep all attempts separate from verified totals. Render actual unverified status and no confirmed receipt/date; leave all stored records and original/refund financial calculations unchanged. Depends on REL-04 for actual NULL pending records; no institutional financial policy is invented.

**Acceptance:** fixture counts: this month 2, walk-in 1, total verified 4, total attempts 6; prior-year matching months excluded, original refunded verified collections retained. Pending/rejected and legacy timestamp records render without falsely claiming payment/collection time, with exact underlying record preservation. Relevant tests, complete regression and light/dark browser checks required before closure.



<!-- REL03-STATUS-START -->
## Authorized REL-03 prerequisite: review result

**REL-03 (original P2): CLOSED after automated gates. Batch 0 recommendation: NO-GO. Production approval withheld.**

This is the sole application correction authorized ahead of Batch 0 closure. Its session race is distinct from the four historical academic-worker failures, whose cause remains unproven. No other finding or corrective batch is closed by passing REL-03 tests.

Root cause: ordinary session saves age flash and let an older poll overwrite newer form feedback. Only the two named polling routes now load without saving or renewing the session; foreground behavior and downstream security controls remain active. The remember-cookie and legacy idle-marker guards preserve expiration. No operational records, dependency lockfiles or entrance-examination UI files changed.

All 2,529 captured files are accounted for and all 430 prior evidence files remain byte-identical. Detailed commands, counts, failures, memory/time, browser artifacts, before/after proof and modified-file inventory: [regression report](regression-verification-report.md), [results](evidence/phase2/closure/rel03-results.json), [preservation](evidence/phase2/closure/rel03-preservation.json), [architecture](evidence/phase2/closure/rel03-architecture.md).

Four historical worker failure causes remain unproven independently of REL-03. Earlier sections below are historical evidence; this disposition supersedes their REL-03/open-count status. Review this correction and the remaining worker evidence gap before authorizing further work.

<!-- REL03-STATUS-END -->

## Final stabilization update — 16 December 2026

**NO-GO; production approval withheld.** Targeted five-case PHPUnit: 5/119 PASS. Predecessor diagnostic: 49/711 PASS (not a stable-candidate gate). Original browser run 1: 140 checks / 11 PHP assertions PASS; run 2: FAIL, 7 PHP assertions. Passive tracing proves REL-03 consumes validation errors/old input before the examination redirect. The gate sequence stopped; third browser, two full suites and randomized full suite were not executed. Historical four worker failure root causes remain unresolved; historical filter failure overlapped confirmed standby and returned inactivity expiry. Current JavaScript: 112 PASS. Production build: PASS after diagnosed sandbox resolution denial; both attempts retained.

Only test-harness synchronization, passive tracing and audit documentation changed; no application correction or Batch 1 work. All 29 application findings and priorities remain open. Proposed review: separately authorize bringing only REL-03 from Batch 2 forward as a prerequisite to closure; no scope change has been applied. Prior completed axe/dependency verification remains retained. Manual accessibility, staging, recovery and UAT remain unperformed.

See the [current detailed regression report](regression-verification-report.md) for exact root-cause limits, commands, results, preservation and proposed acceptance criteria. Older results below are retained historical evidence and do not supersede this update.

## Prior closure evidence (retained)

> Current Batch 0 closure: **NO-GO**, production approval withheld. Latest full PHPUnit: **FAIL — 958 tests / 14,098 assertions; 5 failures, 0 errors, 0 skips**. Live polling and 12 axe exports are now evidenced; browser reliability is mixed. See [current verification report](regression-verification-report.md). Earlier results below are historical.

Audit dates: **14–15 December 2026, Asia/Manila**. Decision: **release approval withheld; corrective implementation has not started**.

This report describes the local working tree, local application and local database. It is not a production certification. The requested breadth exceeds the evidence available for staging, institutional policy, assistive technology, browser engines and disaster recovery. Those gaps are recorded explicitly rather than counted as passes. Application source, operational records, settings and infrastructure were not changed by this audit. New audit documents, scripts and evidence are under this directory; tests use disposable `dtc_testing` records.

Companion reports: [UI/UX](ui-ux-audit.md), [design system](design-system-audit.md), [accessibility](accessibility-audit.md), [security](security-audit.md), [performance](performance-audit.md) and [data integrity](data-integrity-audit.md). Review records: [implementation plan](implementation-plan.md), [regression matrix](regression-test-matrix.md) and [production checklist](production-readiness-checklist.md). The [evidence guide](evidence/README.md) explains provenance, reproduction and limitations.

## Baseline identity

| Item | Observed value |
| --- | --- |
| Branch / commit | `main` / `337ba62adac40cb09dfa55f6f63f6ae6d506669b` |
| Working tree | Extensive pre-existing tracked and untracked changes, including admission/examination code. Five pre-existing files changed outside this audit between checkpoints; see `evidence/preservation-check.json`. The original December 14 baseline and December 15 continuation are distinct snapshots. The commit alone does not identify either application state. |
| Framework/runtime | Laravel **13.44.1**, PHP CLI/web **8.4.28**, Node **24.21.0**, npm **11.19.0**, Composer **2.8.8**, PHPUnit **12.5.45** |
| PHP dependencies | AdminLTE 3.16.0; Spatie permission 7.4.2; laravel-dompdf 3.1.2; Guzzle 7.17.0; Carbon 3.15.1; masterminds/html5 2.10.1 |
| Frontend tooling | Playwright 1.65.1, axe Playwright 4.14.1, Vite 7.3.8, axios 1.21.1 |
| Local application | `http://127.0.0.1:8000`; local environment, debug false; Manila timezone; file sessions/cache; synchronous queue; SMTP configured. No mail was sent from the live audit. |
| Local database | `dtc_enrollment`, MariaDB **10.4.32**; 58 InnoDB tables, 670 columns, 262 index-column entries, 107 FK-column relationships. Metadata/aggregate reads only. |
| Test database | Actual PDO database checked as **`dtc_testing`**, same MariaDB server; PHPUnit forces host/database/credentials and rejects destructive SQL on another actual database. Tests run sequentially. |
| Browser | Edge/Chromium **159.0.4402.55**, Firefox/Gecko **159.0**, Windows; synthetic tests use a separate local HTTP server/session/upload directory. Firefox coverage is public GET pages only. |
| Performance tool | Lighthouse **13.8.0**, local mobile lab run; CPU calibration warning and competing audit workload. |

The existing Graphify graph was consulted for navigation, without rebuilding it. Its November 30 snapshot predates current changes; findings were checked against current source. Graph LLM token cost was not measured; no semantic extraction was requested. A query-cache stamp written by the CLI was returned to its pre-audit version. No graph conclusions substitute for source evidence.

## Evidence and scope

Evidence status terms used throughout:

- **Confirmed finding:** reproducible observed behavior, data condition, dependency advisory or directly inspectable implementation defect. A confirmed local defect is not a claim about production exposure.
- **Partial verification:** some source/test/browser evidence exists, but the entire requirement, role/process or deployment has not been accepted.
- **Failed requirement:** observed behavior conflicts with the named criterion, within the stated environment.
- **Not tested:** no sufficient execution evidence. This is neither a pass nor a confirmed defect.
- **Historical resolved:** a previously documented concern has a current corrective mechanism; execution status is tied to current logs, not old counts.

| Evidence | Scope and limitation |
| --- | --- |
| [Repository inventory](evidence/repository-inventory.json), [static inventory](evidence/static-inventory.json) | 2,519 non-environment files hashed; 897 relevant source/test/config files inventoried. Pattern matches are review candidates, not vulnerabilities. Not a manual line-by-line certification of every file. |
| [Routes](evidence/route-inventory.csv) | All 290 registered local routes; method, middleware, controller source/line and candidate test references. A test mentioning a route is not per-route coverage proof. |
| [Schema](evidence/local-runtime-schema.json), [integrity checks](evidence/local-integrity.json) | Actual schema and aggregate data; no student rows, proof paths, credentials or secret values exported. Counts reflect this local dataset only. |
| [Clean PHP suite](evidence/phpunit-clean-full.txt), [JUnit](evidence/phpunit-clean-full-junit.xml) | **958 tests / 14,190 assertions passed**, zero errors/failures/skips. All 958 identifiers match the original contaminated run; all 78 original failures now pass. Original output and 157 targeted rerun cases are retained separately. No existing tests changed to obtain a pass. Local MariaDB only. |
| [JavaScript suite](evidence/javascript-tests.txt) | 112 tests passed. [Syntax checks](evidence/syntax-checks.json): 511 PHP and 125 JS files passed. This is parsing, not PHPStan/Psalm type analysis. |
| [Composer audit](evidence/composer-audit.json), [npm audit](evidence/npm-audit.json) | Online registry results, including production PHP packages. Composer has 16 advisory records across four packages; npm returned zero advisories. No dependency update performed. |
| [Live public browser evidence](evidence/browser-live-public-network/audit-results.json) | 8 requested paths × 6 widths × 2 themes = 96 cases; 32 axe scans. Some paths redirect: `/help` to login and unauthenticated examination to status. These do not establish authenticated help or successful examination acceptance. |
| Synthetic authenticated browser evidence | See the regression matrix for actual completed runs. Uses existing disposable fixtures with real HTTP/login/Blade/assets; it is not institutional staging or live-account acceptance. |
| [HTTP headers](evidence/http-headers.json) | Four live public response samples, with cookie attributes only; cookie values omitted. |
| [Lighthouse](evidence/lighthouse-home.json) | One local homepage run; performance 60, accessibility 97, best practices 100, SEO 92. No field Core Web Vitals, load capacity or all-page accessibility claim. |
| [ASVS matrix](evidence/asvs-level-2-matrix.csv), [WCAG matrix](evidence/wcag-2.2-aa-matrix.csv) | All 253 ASVS L1/L2 and 55 WCAG A/AA identifiers have a status. No overall conformance claim; untested applicability remains untested, not automatically N/A. |

Both themes were rendered at **320, 375, 430, 768, 1366 and 1920 CSS pixels**, height 900, browser zoom default. Axe ran at 320 and 1366 for each theme. Screenshots accompany geometry checks. Initial keyboard traversal and final-control pointer checks are limited probes, not complete keyboard-only journeys. The first sandboxed public run is retained separately because Google Fonts was blocked; the network-enabled rerun is the primary public visual evidence.

## Prioritized findings

No P0 exploit or irreversible data-loss event was demonstrated. This does not establish that P0 defects are absent. P1 items and unfulfilled release gates prevent release approval.

QA-01 is retained as a **historical P1 test-infrastructure incident, closed for the local configured PHP suite** by the clean full run. It is not an open application defect. Other findings and unperformed deployment/institutional gates are unaffected by that pass. The register contains 29 current items (14 P1, 13 P2 and 2 P3) plus this closed historical incident. Priority does not turn a maintenance observation or partial verification into a proven exploit.

| ID | Priority | Confirmed condition | Affected scope |
| --- | --- | --- | --- |
| SEC-01 | P1 | Locked production PHP packages have current advisories | All roles/framework/PDF integrations |
| REL-01 | P1 | Admission retry code and local schema disagree | Applicant, Admin, Registrar, scheduler |
| REL-02 | P2 | Local/test MariaDB 10.4 is past maintenance and differs from the declared target | Engineering/DBA; actual production engine unknown |
| REL-03 | P2 | Background notification poll consumes redirected success feedback | Registrar examination session save; broader callers unverified |
| UX-01 | P1 | Accountless examination error opens unrelated sign-in dialog | Public applicant recovery |
| A11Y-01 | P1 | Error text fails WCAG 1.4.3 contrast | Public status/sign-in error state |
| A11Y-03 | P1 | Sidebar ARIA menu/list structure is invalid | Authenticated role shell |
| A11Y-04 | P1 | Compact action links lose their accessible names | Admin and other affected narrow-screen actions |
| A11Y-05 | P1 | Shared muted/secondary text fails contrast | Affected authenticated pages/themes |
| A11Y-06 | P2 | Account-menu accessible name excludes its visible label | Authenticated role shell |
| A11Y-07 | P1 | Password visibility controls have 16px targets without adequate spacing | Shared profile/password form |
| A11Y-08 | P2 | Inline timetable link relies on insufficient color distinction | Admin program list |
| A11Y-09 | P2 | Mobile sign-in dialog loses its focus-return destination | Public keyboard users |
| QA-01 | P1 | Historical: contaminated original run; clean local full gate now passes | Local incident closed; target-engine/staging gates remain separate |
| DATA-01 | P1 | Four verified collections lack verification dates | Cashier/Admin financial reporting, local data |
| DATA-02 | P2 | Historical active records lack offerings; nine also lack a school year | Registrar historical data reconciliation, local data |
| REC-01 | P1 | Web SQL export is not a consistent complete recovery backup | Admin/DBA |
| SEC-02 | P1 | Password-only access and no common/breached-password screening | All authenticated roles; ASVS L2 |
| SEC-03 | P1 | Global browser security headers absent in local samples/config | Public and portal deployment configuration |
| SEC-04 | P1 | Docker combined access log records capability URLs | Applicants, password recovery/activation |
| SEC-07 | P1 | Authentication outcome and authorization-denial audit gaps | Security operations/all roles |
| SEC-05 | P2 | Session cookie lacks required host prefix for ASVS L2 | Authenticated browsers |
| SEC-06 | P2 | Legacy GET notification action changes read state | All authenticated roles |
| UI-01 | P2 | Visible product identity still uses DTC EMS | Public, portals, PWA, communications |
| UI-02 | P2 | Desktop dashboard status/action words split mid-word | Registrar recent enrollment table |
| A11Y-02 | P2 | Homepage lacks main landmark and skips heading levels | Public visitors/assistive technology |
| PERF-01 | P2 | Slow local mobile lab paint; production capacity unknown | Public landing page |
| PERF-02 | P2 | Enrollment PDF loads the complete archive without a bound | Admin enrollment report |
| DES-01 | P3 | Large cascade with many override declarations | Shared design-system maintenance |
| DOC-01 | P3 | Repository stack guidance contradicts actual runtime | Engineering/deployment documentation |

### SEC-01 — affected locked dependencies

**Evidence/source:** `composer.lock`; online `evidence/composer-audit.json`. Sixteen advisory records: Guzzle 2 (low), Laravel 10 (medium), html5 2 (medium), Carbon 2 (medium). Advisory records may overlap related fixes; this is not sixteen demonstrated application exploits.

**Reproduce/root cause:** run `composer audit --locked --format=json`; current versions fall in affected ranges. Exact titles, IDs, ranges and upstream URLs are retained in JSON. Exploitability of every vulnerable API and production topology was not demonstrated.

**Proposed solution/dependencies:** review scoped lockfile upgrades for these four packages and required transitive dependencies, using upstream fixed ranges and the existing PHP constraint. Laravel advisories require at least the applicable 13.46 fixes in this snapshot. Review proxy/header, validation, HTTP client and PDF behavior. No framework rewrite.

**Acceptance:** supported patched lockfile; fresh online advisory check with no unresolved applicable advisory; platform check; full PHP/JS regression and HTTP/proxy/PDF tests on the built staging artifact. Document any formally approved exception without claiming the vulnerability fixed.

### REL-01 — pending admission retry migration

**Roles/page/source:** applicant examination delivery/recovery, staff delivery retry, scheduler; `app/Console/Commands/ProcessAdmissionDeliveries.php:19`, `app/Services/AdmissionDeliveryService.php`, `database/migrations/2026_12_14_000001_add_admission_delivery_retry_schedule.php:11`.

**Reproduce/root cause:** read migration ledger and columns; the December 14 migration is absent. A read-only `SELECT next_attempt_at FROM admission_deliveries LIMIT 0` returned SQLSTATE `42S22`, driver error `1054`. Retry code references this column. The operational scheduler/retry action was not executed to provoke a write/failure.

**Proposed solution/dependencies:** include the already-existing additive migration in the reviewed candidate and rehearse it on the target engine. Verify intended admission permissions and scheduler setup separately; do not run broad operational seeders.

**Acceptance:** reviewed migration ledger and index/column present in staging; existing delivery retry, exhaustion, lease and concurrency tests pass; previously pending messages follow bounded retries without raw-token persistence. Production application requires a separately approved deployment step.

### REL-02 — unsupported local database baseline

**Roles/page/source:** engineering/DBA and every database-backed workflow; actual `SELECT VERSION()` in `evidence/local-runtime-schema.json` and `test-runtime-schema-before.json`; declared target `compose.yaml:66`.

**Reproduce/root cause:** both local and test connections report MariaDB 10.4.32, while Compose declares MySQL 8.4. MariaDB's published maintenance table places the 10.4 community end date at June 18, 2024. [Official MariaDB lifecycle](https://mariadb.org/about/). The local server has not moved to a maintained baseline; no actual production server version was inspected. No specific engine exploit or data corruption was demonstrated.

**Proposed solution/dependencies:** establish the institution's actual supported deployment engine/version, provision a separate matching test/staging instance and rehearse migration/restore there. Preserve the existing local database and keys. Changing the shared local server is outside this read-only audit and needs a separate controlled migration/recovery plan.

**Acceptance:** record maintained engine/version, SQL mode/isolation, runtime identities and artifact provenance; pass fresh/upgrade migrations, full PHP/browser and real two-process concurrency gates on that target. Verify restored academic/financial/file consistency. Local MariaDB passes alone cannot approve a MySQL deployment.

### REL-03 — background poll consumes flash feedback

**Roles/page/source:** Registrar, POST `/staff/entrance-examinations/sessions` then examination list; `routes/web.php:147`, `resources/views/partials/navbar.blade.php:185`, `public/js/cashier-notification-polling.js:169`, `app/Http/Middleware/EnforceAccountSession.php:47`; framework session aging at `vendor/laravel/framework/src/Illuminate/Session/Store.php:183` and `:233`.

**Reproduce:** the guarded synthetic HTTP-kernel test saves a session, requests `notifications.poll`, then follows the redirected list. The success message is absent; the identical sequence without the poll renders it. Both sessions and creation events persist. See `evidence/examination-flash-interleaving.json` and `examination-flash-test.txt` (1 test / 13 assertions). This characterization deliberately asserts the observed defect, not desired regression behavior.

**Root cause:** the poll uses the ordinary session middleware and ages flash data before the destination consumes it. The inactivity middleware exempts polling from activity renewal, but does not preserve flash feedback. This is confirmed with PHPUnit's array session. Forced file-session/browser interleaving remains untested. The original examination browser's absent success selector is consistent with this mechanism; its network order was not captured, so that specific failure's cause is not proven.

**Solution/dependencies:** preserve navigation-bound feedback across background requests in the shared session/request handling, following existing Laravel conventions. Inventory notification poll callers, validation/error/old-input flash, redirected commands, toast delivery and session concurrency; retain idle expiry, authorization and duplicate-command protection.

**Acceptance:** interleaved poll requests cannot consume success/error feedback or old input before the intended navigation; feedback appears once, saves/events remain unique, polling does not renew idle deadlines or expose another user's data. Add desired-behavior HTTP tests and forced file-session browser interleavings; rerun the unchanged examination journey and shared session/notification regression.

### UX-01 — unrelated sign-in dialog interrupts applicant recovery

**Roles/page/source:** unauthenticated applicant, `/apply/examination` → `/apply/status`; `resources/views/partials/signin-modal.blade.php:51`, `public/js/signin-modal.js:55`, `app/Http/Middleware/ApplicantExaminationAccess.php:22`.

**Reproduce:** open `/apply/examination` in a fresh unauthenticated browser. The expired/unavailable session message redirects to status, but a sign-in modal opens over the accountless status form; screenshots at 320/375 show the interruption. The last status action fails pointer clearance while the overlay is present.

**Root cause/solution:** the shared sign-in partial treats any session error or validation bag as an authentication failure, and JavaScript opens whenever that error node exists. Scope login errors/open intent to the login flow; preserve status and examination recovery messages on their own page. Reuse the existing dialog and error mechanisms.

**Dependencies/acceptance:** coordinate error scopes with all public forms. Invalid examination session and invalid status input must leave accountless recovery usable; failed login must still reopen the sign-in dialog. Verify keyboard focus, Escape, both themes/all six widths and repeated redirects in isolated HTTP tests/browser checks.

### A11Y-01 — insufficient error contrast

**Roles/page/source:** public applicant error state; `public/css/signin-modal.css:182`, `public/css/application-wizard.css:1860`, `public/css/dtc-theme.css:44`, `resources/views/public/application/status.blade.php:178`.

**Reproduce/root cause:** visit the examination recovery path above in light mode; axe reports `#dc2626` on `#fef2f2`, **4.41:1**, with 13–13.5px normal text, below WCAG 2.2 SC 1.4.3's 4.5:1 minimum. Both inline and modal error text are affected. The network-enabled screenshots confirm the rendered state.

**Solution/dependencies:** fix the applicable shared semantic danger foreground/background pairing, after checking every affected error state; avoid page-only overrides. Coordinate with UX-01 so the remaining error presentation is tested.

**Acceptance:** rendered error text meets required contrast in both themes, with no regression in borders/focus/status distinctions; axe and visual checks cover inline, modal and toast states. A clean automated scan alone is not whole-site WCAG acceptance.

### A11Y-03 — invalid sidebar menu semantics

**Roles/page/source:** authenticated shell; repeated across all six roles in the synthetic Edge matrix. `resources/views/vendor/adminlte/partials/sidebar/left-sidebar.blade.php:15`, sidebar `menu-item-link.blade.php:1` and menu headers/treeviews.

**Reproduce/root cause:** load a tested portal page with axe at 320/1366 in either theme. The sidebar `<ul role="menu">` contains ordinary `<li>` children without the required menu-item structure. Axe reports `aria-required-children` and `listitem`. The role replaces native list semantics without implementing a complete ARIA menu pattern.

**Solution/dependencies:** choose appropriate navigation semantics centrally, usually the existing native list/links within navigation, and preserve tree expansion/selected destinations. Do not add a full application-menu interaction model without a concrete need. Check all sidebar item types and collapsed/mobile states.

**Acceptance:** semantic required-child/list failures disappear across all six roles; screen-reader navigation and keyboard expansion/selection remain correct. Include visible and collapsed/off-canvas states and name/role/value review (WCAG 1.3.1/4.1.2). No route permissions change.

### A11Y-04 — unnamed compact actions

**Roles/page/source:** Admin dashboard Add user link, plus any other links found by the final node inventory; `resources/views/admin/dashboard.blade.php:15`, `public/css/dtc-theme.css:2478`.

**Reproduce/root cause:** render Admin dashboard at 320px. Responsive CSS sets `.dtc-header-btn-label` to `display:none`; the remaining icon is decorative and the link has no accessible text, label or title. Axe reports `link-name`. This is a rendered name/role/value failure, not merely an icon preference.

**Solution/dependencies:** retain an accessible action name through the compact presentation using the existing label/visually-hidden or label pattern. Search every caller of the shared compact-header rule before changing it; preserve visible text at larger widths and translations.

**Acceptance:** every affected compact action has a specific programmatic name at each breakpoint, keyboard focus remains visible, speech/AT can identify the action, and layout still fits. Recheck WCAG 4.1.2 and label-in-name where visible words exist.

### A11Y-05 — low-contrast portal text

**Roles/page/source:** affected authenticated pages in the final browser node inventory; initial reproduction on Admin dashboard empty activity/appointment panels. `public/css/utilities.css:29` (`.u-muted`), shared theme/page text rules.

**Reproduce/root cause:** light-mode Admin dashboard with the synthetic empty panels: 13px `#94a3b8` on white measures **2.56:1**, below 4.5:1. Additional `color-contrast` instances are retained with exact computed colors/theme/selector in browser results; do not assume all have the same CSS declaration. These are informative visible text, not exempt decorative graphics.

**Solution/dependencies:** use the applicable shared text/semantic tokens with sufficient contrast and fix other confirmed pairings at their actual shared owner. Preserve hierarchy without relying on faintness alone. Coordinate with A11Y-01 rather than adding page-specific colors.

**Acceptance:** every confirmed text pairing meets its font-size/weight threshold in both themes, including empty states, helper text, badges and selected controls. Axe node inventory plus visual checks across roles; no blanket pass from one dashboard fix.

### A11Y-06 — account-menu label mismatch

**Roles/page/source:** authenticated account-menu button at desktop widths; `resources/views/vendor/adminlte/partials/sidebar/left-sidebar.blade.php:42`.

**Reproduce/root cause:** the button visibly contains the synthetic user's name and role, while `aria-label="Open account menu"` replaces them. Axe reports `label-content-name-mismatch` for `#dtcSidebarProfileToggle` at 1366px. The separate avatar-initials warning is retained as a triage candidate because decorative initials require manual interpretation; it is not automatically another confirmed defect.

**Solution/dependencies:** construct a translated accessible name that includes the visible label and purpose, using escaped/DOM-text paths. Preserve expanded/controls relationships, privacy and profile/menu behavior.

**Acceptance:** speech input can identify the button by its visible label, screen readers announce its purpose/state, and long names/locales fit at all widths. Review WCAG 2.5.3 manually; do not weaken other ARIA behavior to silence axe.

### A11Y-07 — insufficient password-toggle targets

**Roles/page/source:** shared staff/portal profile password controls, observed first at Admin `/profile`; `public/css/profile.css:93`, `resources/views/portal/profile/show.blade.php:327` and the corresponding new/confirmation fields.

**Reproduce/root cause:** at 320px, axe measures the password visibility buttons as **16×16px**, with only a 16px safe-click diameter near neighboring targets. They lack the size or spacing needed for WCAG 2.2 SC 2.5.8; these are separate controls, not inline-text exceptions. Other avatar target warnings are retained separately for manual obstruction/geometry review.

**Solution/dependencies:** give the existing visibility toggle adequate hit area/spacing using shared profile control styles; keep the visual icon, label, input padding and toggle behavior. Reuse the repository's practical 44px action pattern where appropriate.

**Acceptance:** actual button hit areas and neighboring-target spacing satisfy SC 2.5.8 at all breakpoints, password text remains readable/uncovered, keyboard focus and field-specific announcements work, and visibility never changes submitted password values. Verify every shared-profile role and both themes.

### A11Y-08 — inline link identified only by color

**Roles/page/source:** Admin `/admin/programs` introductory text; `resources/views/admin/programs/index.blade.php:11`, effective shared link styling.

**Reproduce/root cause:** the inline Timetables link has no persistent non-color distinction from surrounding prose. Axe measures only **1.58:1** between the link color `#007bff` and neighboring `#526174` text, below the color-only distinction allowance. This fails SC 1.4.1 in the observed light-mode state; it is separate from text/background contrast.

**Solution/dependencies:** reuse an appropriate visible in-text link treatment, such as a persistent underline, without applying navigation-link decoration globally. Check hover/focus and other actual inline-link callers.

**Acceptance:** the destination is distinguishable without color in both themes, focus remains visible, link/text/background contrast is sufficient, and its purpose remains clear to assistive technology. Recheck the source page and any shared rule callers.

### A11Y-09 — mobile sign-in loses focus after closing

**Roles/page/source:** public applicant/visitor, `/apply/status` and shared public sign-in navigation; `resources/views/partials/public-navbar.blade.php:110`, `public/js/signin-modal.js:117`, `:143`.

**Reproduce:** in a fresh browser at 320px, use Tab to reach the mobile menu, Enter to open it, Tab to Sign in, Enter to open the dialog, then Escape. Focus ends on `BODY`; the original Sign in button is hidden inside the closed menu. The [keyboard results](evidence/public-keyboard/results.json) reproduce this at 320/375/430/768 in both themes (eight failures); 1366/1920 restore focus correctly in both themes. Twenty forward and twenty reverse Tab presses stayed within the open dialog in all twelve cases. No mutation request was attempted.

**Root cause:** the mobile-menu click handler closes the menu before the delegated sign-in handler captures `document.activeElement`. The sign-in close path focuses the stored element without a visible logical fallback. The opener can already be hidden or focus can already have fallen to the body.

**Proposed solution/dependencies:** coordinate opener capture and mobile-menu dismissal, and choose an existing visible navigation control when the initiating control is hidden. Preserve the current dialog, menu behavior, focus trap and genuine login-error handling. Check keyboard/click triggers and viewport changes while open.

**Acceptance:** Escape, Close and backdrop dismissal return focus to a visible logical control at all six widths and both themes; Tab can continue without losing navigation position. Keep the menu's expanded state and focus-trap behavior consistent. This is a confirmed focus-restoration defect against the [W3C modal-dialog guidance](https://www.w3.org/WAI/ARIA/apg/patterns/dialog-modal/); it is not, alone, an entire WCAG 2.4.3 failure determination.

### QA-01 — contaminated baseline; clean local gate verified

**Roles/page/source:** regression infrastructure and later public/Registrar/dashboard/timetable/history tests; `phpunit.xml`, `tests/CreatesApplication.php`, affected cases enumerated in `evidence/phpunit-failures.csv` with detailed messages in JSON/JUnit.

**Reproduce:** fresh configured full suite completed **958 tests, 13,548 assertions, 46 errors, 32 failures, zero skipped**, about 1,793 seconds. Early failures include missing `dtc_testing.roles`; later symptoms include missing tables/columns, deadlocks and differing workflow text/state/side effects. This audit did not change application/existing test source or run a competing DB suite. External fixture work was subsequently corroborated as described below.

**Root cause status:** overlapping independent fixture work contaminated this run. The separate `exam-browser-e5148319a41f` artifacts were created at 22:56 on December 14, inside the full suite's 22:31–23:01 window; its existing harness resets `dtc_testing`, and `docs/ui-ux-remediation.md:124` independently records the overlap/table disappearance. These facts corroborate the observed schema errors. All 78 originally failing class/test identifiers pass the controlled reruns (157 tests / 1,574 assertions), without application fixes or weakened existing tests. The user confirmed no other database tests were running during the continuation and identified their intervening examination UI edits. Do not classify the original 78 outcomes as independent product defects or use the contaminated run for regression acceptance. See the regression matrix for the final full-gate status.

**Solution/dependencies:** exclusive test-schema ownership and controlled reruns were applied without changing application/existing test source. Continue that ownership discipline for future gates; independent workers inside a concurrency test remain intentional. Preserve the other session's source changes. Correct actual defects or invalid fixtures only with business-rule evidence; never weaken assertions to obtain green output.

**Local acceptance achieved:** **958 tests / 14,190 assertions, zero errors/failures/skips**, about 29m51s, with all 958 identifiers matching the original suite and all 78 original failures passing. `clean-full-summary.json` also confirms the continued source checkpoint did not change. The original output remains available. **Still required:** target MySQL/staging and browser/institutional acceptance; this local pass closes the contaminated-PHP-run uncertainty, not those separate gates.

### DATA-01 — undated verified collections

**Roles/page/source:** Cashier/Admin payment reports and payer history; aggregate query in `evidence/tools/integrity-probe.php`; `app/Services/Reports/PaymentReportService.php:78`.

**Reproduce/root cause:** count local `payments` with `status='verified'`, positive amount and null `verified_at`: **4**. Date-scoped reporting uses `verified_at`, so these collections cannot be assigned reliably to a period. The reporting service already warns about undated events; it does not invent dates. Provenance of these local rows, including whether they are demonstrations, was not established.

**Solution/dependencies:** Cashier/DBA review authoritative collection evidence in a private reconciliation process. Preserve original verified payments, receipt identity and audit records; never substitute creation dates or current time. Separate disposable demo data from migration data through approved policy.

**Acceptance:** release dataset has no unexplained undated collections; each correction has approved evidence and audit history, or a documented unresolved reconciliation entry remains explicitly excluded/warned. Recheck gross/refund/net totals against authoritative records. No repair is authorized by this audit.

### DATA-02 — unresolved active offering assignments

**Roles/page/source:** Student/Registrar enrollment and seat availability; `app/Services/EnrollmentSubjectReplacementService.php:155`, `:280`; aggregate evidence `local-integrity.json`.

**Reproduce/root cause:** active (`pending`/`approved`) enrollments without any offering assignment total **19**: eighteen approved/paid and one pending/unpaid; all have `requires_section_assignment=0`. These are not the explicit unpaid holds excluded from occupancy. Their historical origin and complete curriculum mapping require institutional review. No currently assigned offering was over capacity in the aggregate check.

**Term qualification:** the continued checkpoint configures 2026–2027/2nd semester. All nineteen unassigned records are semester 1: nine approved with null school year, nine approved in 2026–2027, and one pending in 2026–2027; all retain curriculum subjects. **No current-second-semester capacity blockage was demonstrated.** This is a P2 historical reconciliation condition, not a confirmed current-term enrollment outage. See `local-integrity-continued.json`; do not infer missing school years from the current setting.

**Solution/dependencies:** Registrar reconciles against actual original subjects, term and class rosters. Existing unknown-assignment guards correctly prevent guessing available seats. Preserve historical enrollment immutability; any approved reconciliation must use the documented controlled path and leave history intact.

**Acceptance:** release dataset has documented assignments or explicit reviewed reconciliation blockers; no guessed offering/backfill, invented equivalency, program change or capacity bypass. Verify seat previews and real locked submissions against the reconciled dataset. Do not relax the current guard to make a test pass.

### REC-01 — web export cannot establish recoverability

**Roles/page/source:** Admin backup page; `app/Http/Controllers/Admin/BackupController.php:20`, `:79`; `docs/deployment-and-rollback-guide.md` already documents this limit.

**Reproduce/root cause:** inspect `generateSqlDump`: sequential `get()` of every table without a consistent snapshot, whole-dump buffering and `addslashes` serialization. Export excludes private files and encryption keys. Concurrent writers can make a cross-table inconsistent export. No destructive restore or operational backup was run to demonstrate data loss.

**Solution/dependencies:** retain web export as an explicitly limited convenience; DBA establishes an engine-compatible, consistent DB/files recovery point, encrypted independent storage, integrity/provenance and key escrow. Test serialization/SQL-mode compatibility during isolated restore. Avoid replacing the module before an approved backup policy exists.

**Acceptance:** signed/integrity-verified DB+files recovery set restored into an isolated target, academic/payment/file reconciliation passes, measured RPO/RTO meet institution-approved targets, and rollback is rehearsed. A successful SQL download is insufficient.

### SEC-02 — ASVS authentication requirements unmet

**Roles/page/source:** every password registration/setup/reset/login path; `app/Http/Controllers/AuthController.php:21`, `app/Support/SecuritySettings.php:16`, `app/Providers/EventServiceProvider.php:30`.

**Reproduce/root cause:** ordinary login accepts a password and creates the authenticated session without another factor. Shared password rules enforce minimum length and optional symbols, with no common/breached-password screening. Local configured minimum is 8 and symbols are off. ASVS 5.0.0 `V6.3.3`, `V6.2.4`, `V6.2.12` are not met; optional mandatory symbols would also conflict with `V6.2.5` if enabled. This is a stated-assurance gap, not proof that an account was compromised.

**Solution/dependencies:** security/institution owners select a supported stronger-authentication approach and recovery policy, or document the standard's permitted rationale and comprehensive compensating controls. Add privacy-preserving/common-password checks centrally across all lifecycle paths, including failure/unavailable-provider behavior. Do not invent enrollment policy or send credentials to third parties.

**Acceptance:** chosen authentication and recovery controls satisfy the mapped requirements, remain accessible, resist replay/lockout abuse and have lifecycle tests. Rate limits, account revocation, staff/requester boundaries and existing account activation must remain intact. Institutional security approval is required for a risk exception.

### SEC-03 — browser header coverage gap

**Roles/page/source:** public/portal HTTP boundary; `app/Http/Kernel.php:16`, `docker/apache.conf`, `docker/Caddyfile`; `evidence/http-headers.json`.

**Reproduce/root cause:** HEAD the homepage, status, forgot-password and unknown page; sampled responses lack CSP and `nosniff`, and HTML has no `frame-ancestors` policy. No common policy is present in inspected application/Docker proxy configuration. Some financial exports set `nosniff` individually. HTTPS/HSTS cannot be accepted from local HTTP; actual deployed proxy settings are unknown.

**Solution/dependencies:** define and test shared response/proxy policy for CSP, framing, MIME handling, referrers and HTTPS transport. Inventory existing inline scripts/CDN assets before introducing CSP; use a staged report/review process without disabling controls to silence violations.

**Acceptance:** HTML, redirects, errors, protected downloads and assets have appropriate headers in staging; approved embedded/payment/browser flows work, unauthorized framing fails, and sensitive capability paths cannot leak referrers. Validate actual TLS/HSTS topology separately. Map to ASVS V3.4 explicitly.

### SEC-04 — sensitive capability URLs in access logs

**Roles/page/source:** applicant examination access, activation and password reset; capability routes in `routes/web.php`, `docker/apache.conf:28`.

**Reproduce/root cause:** Docker Apache uses the standard `combined` request log, which includes the request target. Capability tokens occur in route paths and account email can occur in query strings. `PrivateAdmissionResponse` suppresses referrers but does not redact Apache's request line. Production log access and actual leaked-token incidents were not inspected.

**Solution/dependencies:** redact capability path segments and sensitive query fields at every request-log/error-tracking layer while retaining safe correlation metadata; document log access/retention. Do not remove required security audit events or persist raw tokens to improve retry diagnostics.

**Acceptance:** synthetic activation/reset/examination requests leave no reusable tokens or applicant emails in proxy, web, app, worker or monitoring logs; operational diagnosis and incident correlation still work. Include failure/retry paths. ASVS `V16.2.5` remains failed for this repository configuration until demonstrated.

### SEC-07 — authentication and denied-access audit gaps

**Roles/page/source:** security operations/all roles; `app/Http/Controllers/AuthController.php`, `app/Providers/EventServiceProvider.php:30`, `app/Http/Middleware/RoleMiddleware.php`; `evidence/event-list.txt`.

**Reproduce/root cause:** successful Login has only a session-initialization listener; no failed-login audit listener is registered. Login branches return errors without recording a structured outcome, and role denial directly aborts. Existing business `AuditLog` rows do not establish coverage of these events. An external SIEM/identity-proxy implementation was not supplied.

**Solution/dependencies:** define a security event inventory and central listeners/denial logging, with approved retention, safe actor/outcome/correlation metadata, bounded volume and secret redaction. Coordinate with SEC-04 and production alerting.

**Acceptance:** successful/failed authentication, throttling and authorization denials produce restricted, searchable, tamper-protected events and tested alerts without passwords, tokens or student data. Validate ASVS `V16.3.1`/`V16.3.2` at every relevant entry point and deployed collector.

### SEC-05 — session cookie assurance gap

**Roles/page/source:** authenticated browser sessions; `config/session.php:132`; sanitized cookie evidence in `http-headers.json`.

**Reproduce/root cause:** local session cookie is `dtc_enrollment_session`, Secure/HttpOnly/SameSite=Lax, host-only path `/`, but without `__Host-`. Repository default has the same naming pattern; no explicit shared-host requirement is documented. This fails the stated ASVS `V3.3.3` requirement in the sampled environment; it is not evidence of stolen sessions.

**Solution/dependencies:** decide intended host/domain topology, then configure the required prefix and flags consistently. Account for an intentional session-name transition and logouts, local HTTP test differences, and multi-node storage.

**Acceptance:** staging HTTPS cookie attributes/prefix match the approved topology, browser enforcement is verified, login/logout/recovery and concurrent sessions work. Do not change live cookie settings during this audit.

### SEC-06 — state-changing legacy GET

**Roles/page/source:** all authenticated roles, `/notifications/{notification}/read`; `routes/web.php:149`, `app/Http/Controllers/NotificationController.php:97`.

**Reproduce/root cause:** the GET route invokes `markAsRead()`. Ownership is checked, but GET bypasses CSRF enforcement. The newer nonmutating `open` and POST `state` endpoints already exist. Marking notification state is the demonstrated effect; no financial or academic mutation is implied.

**Solution/dependencies:** migrate legacy callers to the existing POST state command; keep navigation GETs nonmutating and preserve existing email/deep links through an appropriate compatibility response. Inventory serialized poll `read_url` and old templates before removal.

**Acceptance:** GET/HEAD never changes `read_at`; owner-only POST is idempotent and requires CSRF; legacy links still reach an authorized destination. Test all role dropdown/page callers and stale links. ASVS `V3.5.3` is the relevant requirement.

### UI-01 — DTC Nexus identity not yet applied

**Disposition, 17 December 2026: SUPERSEDED by the explicit user instruction to retain DTC EMS. Original P2 definition and proposed acceptance below are historical; no rebrand is required.**

**Roles/page/source:** public/portal/PWA/email/export surfaces; `resources/views/auth/welcome.blade.php:7`, `resources/views/layouts/public.blade.php:10`, `config/adminlte.php:17`, `public/manifest.webmanifest:4`, email/notification/export strings in static inventory.

**Reproduce/root cause:** rendered headings and document titles say DTC EMS; PWA short name also says DTC EMS. Existing branding is distributed through views/config/content. The new product name in the request has not been applied.

**Solution/dependencies:** approve the visible name/short name and update user-facing identity consistently using existing shared layout/config conventions. Preserve historical receipts and audit text; service-worker/session/storage identifiers need compatibility analysis rather than an automatic rename.

**Acceptance:** approved DTC Nexus naming across current public/role pages, emails, generated documents and PWA metadata; no broken offline/cache/install behavior or rewritten historical records. Screenshot and content checks across roles/languages.

### UI-02 — desktop dashboard breaks short control words

**Roles/page/source:** Registrar, `/registrar/dashboard`; `resources/views/registrar/dashboard.blade.php:67`, `:101`, `:105`; `public/css/dashboard-summaries.css:3`; `public/css/dtc-theme.css:4038`, `:4459`.

**Reproduce:** open the synthetic Registrar dashboard at 1366px in dark mode with the seeded pending enrollment. In [the captured page](evidence/browser-isolated-33d1118f3d68/registrar-_registrar_dashboard-dark-1366.png), the recent-enrollment row renders “Pendin” / “g” and “Revie” / “w”. The complete page has no horizontal overflow, so the overflow assertion alone misses this readability defect.

**Root cause:** the five-column table occupies a seven-column dashboard card, and `overflow-wrap:anywhere` is inherited from every summary cell. The status badge and Review control have no intrinsic minimum width or no-wrap rule to protect their short words. This observation is specific to the captured row/viewport; it is not a claim that every dashboard table is broken.

**Proposed solution/dependencies:** preserve the current summary/mobile-record pattern and allow identity text to wrap while protecting short status/action labels. Check the shared summary CSS callers and card grid before selecting a scoped rule; retain the existing status and Review components.

**Acceptance:** pending/approved/rejected status labels and Review remain legible without mid-word splits at all six widths in both themes, with long synthetic names and populated rows. The table or mobile record treatment stays within its shared container, headers remain associated, actions retain their names/focus and there is no document overflow.

### A11Y-02 — homepage structure needs review

**Roles/page/source:** public homepage; `resources/views/auth/welcome.blade.php:32`, `:300`; Lighthouse `heading-order` and `landmark-one-main` node evidence.

**Reproduce/root cause:** inspect landmark/heading navigation: content is not contained in a main landmark; process `h4` headings follow an `h2`. Lighthouse flags both as accessibility best practices. These findings alone do not prove a specific WCAG failure across every bypass/navigation mechanism.

**Solution/dependencies:** identify the main content region and correct semantic heading hierarchy without changing visual typography; preserve navbar/footer and duplicate decorative preview semantics.

**Acceptance:** one clear main region, logical accessible heading hierarchy, effective bypass/landmark navigation with screen reader and keyboard; recheck all homepage breakpoints/themes. Link WCAG 1.3.1/2.4.1 conclusions only after manual review.

### PERF-01 — local mobile paint measurement

**Roles/page/source:** homepage; `evidence/lighthouse-home.json`, shared direct CSS/JS and `resources/views/auth/welcome.blade.php`.

**Reproduce/root cause:** Lighthouse mobile lab run reports performance 60, FCP 5.8s, LCP 6.3s, TBT 180ms, CLS 0; root response about 1.28s. Tool estimates unused CSS and unminified assets, but CPU calibration warning, PHP development server and concurrent audit work limit attribution. No production SLA failure is asserted.

**Solution/dependencies:** repeat under a controlled build/staging environment; measure server/query time and actual asset waterfalls before trimming/minifying the directly served assets. Do not assume a Vite rebuild changes all public assets or add speculative indexes.

**Acceptance:** repeated representative measurements, median/range and network/CPU profile recorded; institution-approved performance budgets met at expected load with large synthetic data; no UI, export or accessibility regressions. This audit has no field INP/LCP distribution.

### PERF-02 — unbounded enrollment PDF

**Roles/page/source:** Admin, GET `/admin/reports/enrollment`; `app/Http/Controllers/Admin/ReportController.php:13`.

**Reproduce/root cause:** source/endpoint inspection shows `Enrollment::with('user','program')->latest()->get()` loads the complete archive, then Dompdf renders it in memory. Unlike current payment/personal-history PDFs, this endpoint has no row-limit/filter guard. The initial browser page navigation encountered the expected download, not a broken HTML page. A one-record application-kernel check passes (1 test / 9 assertions, including student denial and private/no-store PDF). With 2,001 synthetic rejected/unpaid enrollments, the actual endpoint terminated before producing a response in two attempts under the configured 512MiB test limit. An early shutdown probe captured `Allowed memory size of 536870912 bytes exhausted` in `vendor/dompdf/dompdf/src/Css/Style.php:1856`; see `evidence/large-pdf-shutdown.json` and `large-enrollment-pdf-diagnostic.txt`. This proves failure at the stated synthetic profile, not the production memory limit, institutional capacity or a general 2,000-row safety threshold. The aborted JUnit files contain no completed test result and are not passes.

**Solution/dependencies:** reuse the existing bounded-PDF/report patterns and an explicit actionable limit/filter response; assess actual archive size and peak memory before selecting an approved technical bound. Keep ownership/staff authorization, no-store responses and academic history intact; avoid a new reporting framework.

**Acceptance:** small report remains correct; large synthetic input produces the documented response without unbounded hydration/rendering or silent truncation. Measure query count/peak memory and verify PDF content, dates, permission denial and download caching. Record the chosen bound and UX, rather than claiming all historical rows will fit in memory.

### DES-01 — shared stylesheet maintenance risk

**Roles/page/source:** all portal/public themes; `public/css/dtc-theme.css` (7,490 lines, 994 `!important` occurrences), 59 inventoried public CSS files.

**Reproduce/root cause:** source inventory shows a large accumulated override cascade alongside functional shared tokens/components. Size/override count alone does not establish a rendered defect.

**Solution/dependencies:** document cascade ownership and only consolidate rules implicated by an accepted fix, with screenshots and stylesheet-order coverage. Reuse existing DTC tokens and shared components. No broad redesign or framework replacement is justified.

**Acceptance:** future changes have a clear owner/token path and focused regression coverage; any removed override has demonstrated equivalent output across roles/themes/widths. No blanket rewrite required for v1.

### DOC-01 — stack guidance mismatch

**Roles/page/source:** engineering/deployment guidance; `AGENTS.md:17` says Laravel 9/PHP `^8.0.2`; `composer.json` and lock/runtime require Laravel 13/PHP `~8.4.28`.

**Reproduce/root cause:** compare repository guidance against manifest and measured runtime. README already describes Laravel 13, so this is a specific stale guidance location, not a claim that every deployment document is outdated.

**Solution/dependencies:** after review, update the stack guidance and version-source convention. Keep architectural/business invariants intact.

**Acceptance:** onboarding/deployment instructions agree with manifest, lockfile and built runtime; no command targets an obsolete PHP runtime. Documentation-only change needs link/content checks, not new application tests.

## Historical findings with corrective mechanisms present

These are not newly rediscovered open defects. Fresh regression outcomes are listed in the matrix; historical numbers are not reused.

| Historical concern | Current source/test evidence | Remaining acceptance |
| --- | --- | --- |
| Missing-schema/deadlock/workflow symptoms in the overlapping full run | QA-01: targeted reruns plus clean full 958 tests / 14,190 assertions; identical test identifiers, no weakened existing assertions. | Keep test-schema ownership exclusive; target-engine and browser gates remain separate. |
| Uploaded SQL restore execution | `BackupController::restore` rejects uploads; `SecurityAuditRemediationTest` covers rejection/authorization. | Actual independent offline recovery drill remains unperformed; REC-01 is a different limitation. |
| Verified payment collection timestamps changed by updates | `2026_11_19_000001_preserve_payment_collection_timestamp.php`; transition/payment preservation tests. | Review local pre-existing anomalies without guessing dates. |
| Last-seat overbooking from stale snapshots | Offering locks/current joined locking reads, bounded retries; real two-process enrollment/timetable tests require worker lock waits. | Target deployment-engine and staging concurrency validation. |
| Financial mirror duplication/foreign-owner exports | `DocumentPaymentIdentity`, scoped `TransactionHistory`, centavo calculations, ownership/export tests. | Live proxy/cache/download and institutional financial reconciliation. |
| Unsafe open notification destinations / auto-read on ordinary open | `safeDestination`, nonmutating `open`, POST state command and notification security tests. | Legacy `read` GET remains separately open as SEC-06. |
| Session invalidation/inactivity and background polling | `EnforceAccountSession`, User credential/status token rotation, account/session tests. | Deployed session/cache topology and real browser acceptance. |
| Private portal data cached by PWA | `public/sw.js` caches only public offline notice; JS tests exercise this contract. | Installed-browser/offline/failover validation on deployment origin. |
| Admission result/retry/idempotency work | Existing uncommitted services, command history and current tests include directed permissions, result stages, leases and bounded delivery retries. | REL-01 migration and actual deployed scheduler/mail/permission acceptance; no real email or external refund simulated. |

## Coverage across the requested eighteen areas

| Area | Baseline conclusion |
| --- | --- |
| UI consistency/design system | Shared components/tokens and full-shell samples inspected; UX-01/A11Y-01/UI-01/DES-01. All individual dynamic states are not certified. |
| UX/workflows | Actual routes/services/tests inspected; accountless recovery defect confirmed. Institution-signed full-process acceptance pending. |
| Responsiveness/cross-browser | Six widths/two themes in Edge and public Firefox evidence; authenticated Firefox, Safari, real devices and zoom acceptance remain gates. UI-02 shows why overflow alone is insufficient. |
| Light/dark | Both themes rendered; public contrast finding and authenticated results in UI audit. No blanket consistency claim. |
| WCAG 2.2 AA | Failed contrast requirement and explicit 55-criterion matrix; manual AT and full processes incomplete. |
| ASVS 5.0 L2 | 253-row matrix; dependency/auth/header/logging/cookie gaps; no certification. |
| AuthN/AuthZ | Middleware, ownership, role/permission/state tests; stronger-auth and audit gaps. |
| Database/concurrency | Actual metadata, read-only aggregates and real-worker test design; target MySQL deployment acceptance missing. |
| Student privacy | Protected local uploads, scoped downloads, no-store patterns; capability-log gap and untested deployed retention/access. |
| Performance | Local lab plus source/index inventory; no representative production capacity claim. |
| Error/recovery | Failure tests/outboxes/handlers inspected; accountless error defect and untested full integration outages. |
| Localization/content | Manila timezone and locale middleware/catalogs exist; Nexus branding incomplete; full bilingual content/process review pending. |
| Quality/maintainability | Parsing checks pass; accumulated cascade/controller complexity noted; PHPStan/Psalm not installed/run. |
| Regression | Fresh runs and exceptions recorded in regression matrix; no historical pass counts substituted. |
| Deployment | Docker/proxy/queue/scheduler/runbooks inspected; immutable candidate/staging/effective production proof absent. |
| Academic correctness | Payment preservation, immutable history, directed equivalency, locks/current occupancy validated in code/tests; no institutional prerequisite/unit/refund policy invented. |
| PDFs/email/exports | Existing automated tests exercise output/ownership/identity; real delivery, AT/tagged-PDF/printed/signature acceptance pending. |
| Backup/DR/monitoring | Web restore rejection present; REC-01 and SEC-04/07; no verified restore/alert/RPO/RTO evidence. |

## Review and next action

Review [implementation plan](implementation-plan.md) before any correction. The [production checklist](production-readiness-checklist.md) separates repository work from staging/operational/institutional gates. No corrective application patch, operational migration/seeder/data or setting change, deployment, commit or publication was performed. Test-harness migrations, seeders and synthetic settings were confined to the verified disposable `dtc_testing` database.

## Phase 2 — initial stopped attempt (historical)

The user explicitly selected Batch 0 only. [Progress](implementation-progress.md), [change log](change-log.md), [current verification](regression-verification-report.md) and [remaining findings](remaining-findings.md) record the execution separately from this historical baseline. No corrective application change is retained. The new full run has 958 tests / 14,175 assertions with two worker-timing failures; focused 12 / 92 still has one readiness failure. Batch 0 is not accepted; no subsequent batch starts. Fresh browser/axe checks were stopped before launch. All 29 current findings remain open; no production approval is granted.

## Phase 2 — latest Batch 0 review (16 December 2026)

Current full PHP **958 / 14,187 pass**, JS **112 pass**, isolated build pass, unchanged examination browser **1 / 11 pass with 140 viewport/theme checks**. All 958 identifiers match; the three-assertion difference is the existing recovery/refund race's valid alternate branch. File-session kernel characterization **1 / 20** confirms feedback loss while both sessions/events persist; it is not a fix or live/concurrent HTTP proof. Two real-HTTP diagnostic attempts failed execution, so complete 12-state axe export and forced-browser ordering remain unverified. Earlier failed and withdrawn evidence remains separate. **Batch 0 not accepted; all 29 findings remain open; no later batch proceeds.**

See [progress](implementation-progress.md), [verification](regression-verification-report.md), [change log](change-log.md) and [remaining findings](remaining-findings.md). Source/identity and document check results are under `evidence/phase2/start/`; the original examination control and incomplete diagnostic artifacts have individual manifests and source snapshots.

## Batch 0 closure review — 16 December 2026

**Current recommendation: NO-GO; production approval withheld.** This closure supersedes earlier verification-gap status, not the original finding register. Live file-session polling verification now passes as a three-run defect characterization (REL-03 remains Batch 2); all 12 Registrar axe exports exist, corroborating A11Y-03/05/06; present 125-package / 12,222-file dependency reproducibility passes. Three focused concurrency/session repetitions pass, exercising both valid race branches. Full PHPUnit: **FAIL — 958 tests / 14,098 assertions; 5 failures, 0 errors, 0 skips**. Complete JavaScript **112 PASS**, production build **PASS**. First journey failed a missing-validation-panel assertion; traced diagnostic passed the same 140 checks / 11 assertions. Mandatory complete regression/browser reliability acceptance remains unsatisfied; no Batch 1 begins.

See [current regression report](regression-verification-report.md), [closure evidence](evidence/phase2/closure/README.md), [axe summary](evidence/phase2/closure/accessibility-summary.md), and final preservation comparison under `evidence/phase2/closure/`. All 29 application findings retain their IDs/priorities. Historical vendor checksums, target-runtime/staging, manual accessibility, recovery and institutional UAT remain outside verified scope.
