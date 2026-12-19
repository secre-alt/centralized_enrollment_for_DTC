# Batch 0 closure regression verification

<!-- SEC04-IN-PROGRESS-START -->
## SEC-04 Apache access log ? local regression qualified, 20 December 2026

The repository Apache access format omits paths, queries and referrers. A separate Apache fixture reproduced three synthetic canary leaks before the change and none afterward, while retaining diagnostic fields. The fresh full gate passed **992 tests / 14,492 assertions**; JavaScript **112 passed**, production build **64 modules**, and Cashier, role, examination, public-feedback and shared-modal gates passed with unchanged candidate hashes. The earlier interrupted attempt remains documented. SEC-04 stays **partial/open** because application, worker, proxy/error, monitoring and operational retention controls remain unverified. No production settings or records changed. [Evidence](evidence/implementation-20261217/batch-3-sec04-report.md).

<!-- SEC04-IN-PROGRESS-END -->

<!-- SEC06-IN-PROGRESS-START -->
## SEC-06 locally qualified - 19 December 2026

Legacy notification GET/HEAD navigation preserves read state, ownership, and safe destinations; explicit read changes remain CSRF-protected POST operations. The red reproduction, 28-test focused gate, complete PHP gate (992 tests / 14,492 assertions), 112 JavaScript tests, production build and role/examination/public-feedback/browser checks are retained. The initial sandboxed build failure and passing retry remain documented. SEC-06 is locally closed; staging and production acceptance remain outstanding. [Evidence](evidence/implementation-20261217/batch-3-sec06-report.md).

<!-- SEC06-IN-PROGRESS-END -->

<!-- BATCH2B-IN-PROGRESS-START -->
## Batch 2b locally qualified - 19 December 2026

A11Y-03/04/05/06/07/08 and supplemental A11Y-10 are locally closed within the scopes in the [Batch 2b report](evidence/implementation-20261217/batch-2b-report.md). PHP: 991 tests / 14,475 assertions with uninterrupted sampling; JavaScript: 112 passed; production build: 64 modules. The role, examination, public-feedback, Cashier and shared-modal gates passed. Prior failures and interruptions are retained. The 280 full raw axe exports retain symbolic-initial warnings and incomplete rule observations for manual review. Whole-site WCAG, assistive-technology, staging and institutional acceptance remain outstanding. **Production approval remains withheld.** SEC-02 remains an institutional release blocker. [Qualification](evidence/implementation-20261217/batch-2b-local-qualification.json), [remaining findings](findings-closure-register.md).

<!-- BATCH2B-IN-PROGRESS-END -->

<!-- IMPLEMENTATION-20261217-START -->
## Current execution - 18 December 2026

**DTC EMS. Batch 2 locally qualified; production approval withheld.** The user authorizes all remaining dependency-ordered batches without routine approval stops. Batch 0 has conditional local acceptance; REL-03 remains historically closed. UI-01's proposed rename is superseded: retain DTC EMS. Earlier NO-GO/status paragraphs below are historical and are superseded only for authorized local corrective work. [Current findings register](findings-closure-register.md).

**Batch 1 local gates passed:** 984 PHP tests / 14,363 assertions, 112 JavaScript tests, production build, financial/migration/concurrency qualification, Cashier 12 width/theme states, six-role 60 checks and original examination 140 checks. SEC-01 and the additional REL-04/FIN-01 are locally closed. REL-01 operational migration and REL-02 actual runtime/staging transition remain partial. Retained startup/interrupted failures have no exclusive causal explanation; neither assertions nor original worker deadlines were relaxed. [Qualification](evidence/implementation-20261217/batch-1-local-qualification.json). Payment rollback must retain the compatible nullable schema **and null-safe callers**; restoring the demonstrated old caller can return HTTP 500. Never invent dates to reinstate NOT NULL. [Rollback limits](evidence/implementation-20261217/batch-1-report.md).

**Batch 2 local gates passed:** targeted **39 tests / 384 assertions**; complete PHP **991 tests / 14,421 assertions**, native **1:23:54.941**, peak **168 MiB**; JavaScript **112**; production build **64 modules**. All 984 prior case identities remain, plus seven explicit feedback cases. Source hashes match and full sampling is uninterrupted (maximum gap 30.334 seconds). Six-role recheck: **60 states/four security boundaries**; examination recheck: **140 original states**, with saved-record assertions. The new actual public-shell gate passes **24 keyboard/resize/backdrop states** and **36 inline/modal/toast states** at all six requested widths in both themes, with **zero violations in 36 raw axe scans**. Minimum measured text contrast is **5.91:1** for inline/modal errors and **6.32:1** for toast text. UX-01, A11Y-01 and A11Y-09 are locally closed. Six existing login assertions retain their fields/messages/limits and now target Laravel's named signin bag. [Root causes, files, red/green evidence and limits](evidence/implementation-20261217/batch-2-report.md), [qualification/preservation](evidence/implementation-20261217/batch-2-local-qualification.json), [case identity proof](evidence/implementation-20261217/batch-2-full-inventory.json).

All 6,954 starting files are accounted for by the final Batch 2 preservation check; existing changes are restricted to the reviewed source/lock/report allowlist, with no missing or unexpected files. Existing entrance-examination UI files and prior raw evidence remain preserved. No operational migration/data repair, infrastructure/credential change, staging deployment, Git staging or commit was performed. The environment hash comparison is to a separately dated later observation, not an invented initial checkpoint.

**23 findings remain open/partial. Batch 2b is next; no later application batch is complete.** SEC-02 remains an institutional release blocker: no approved MFA/recovery policy/provider. Known authenticated accessibility findings, external deployment/data/recovery requirements, remaining corrective batches, final randomized regression, staging, manual assistive-technology checks and institutional acceptance remain outstanding. Passing these scoped local gates establishes neither whole-site WCAG/ASVS conformance nor production readiness.
<!-- IMPLEMENTATION-20261217-END -->

<!-- REL03-STATUS-START -->
## Authorized REL-03 prerequisite — review result

**REL-03 (original P2): CLOSED after automated gates. Batch 0 recommendation: NO-GO. Production approval withheld.** The user authorized only this prerequisite from Batch 2. No other corrective batch began. Four historical worker failures still have no proven underlying cause; current passing executions cannot explain them retroactively.

Verification recorded UTC 2026-12-17T01:58:36.917967+00:00, branch `main`, commit `337ba62adac40cb09dfa55f6f63f6ae6d506669b`, with the existing dirty working tree preserved. Native runs use PHP 8.4.28 / PHPUnit 12.5.45; refreshed runtime evidence records Laravel 13.44.1, Node 24.21.0 and npm 11.19.0. Real browser checks use Edge 159.0.4402.55. Database fixtures are explicitly guarded to disposable `dtc_testing`; exact environment records are [current runtime](evidence/phase2/closure/rel03-qualified-runtime.json) and [database/framework baseline](evidence/phase2/closure/rel03-runtime.json).

Affected roles: Admin and Registrar examination feedback; Cashier polling and pending feedback; Student, Alumni and New Applicant shared notification/session behavior. Guest requests remain unauthorized. Role checks are representative authenticated journeys, not institutional acceptance of every role workflow.

The root cause was ordinary Laravel session saving on background polling: it ages flash data, and an older poll can overwrite a later form's saved session or recreate a destroyed session. The route-scoped `App\Http\Middleware\StartSession` retains normal session loading, garbage collection, downstream authentication/account/idle/CSRF controls, and optional session-blocking support. Only the two named polling routes omit save, previous-URL updates and session-cookie renewal. Other requests delegate to Laravel unchanged. Handler destruction on expiry/revocation remains active. `Handler::$dontFlash` also excludes `_token` and `token`, alongside the existing password fields, so this correction preserves permitted input without retaining those credentials.

Application inventory: `app/Http/Kernel.php` (one middleware registration), new `app/Http/Middleware/StartSession.php`, `app/Exceptions/Handler.php` (credential exclusions), and `app/Http/Middleware/EnforceAccountSession.php` (legacy-session expiry guard and matching comment). Regression inventory: new `tests/Unit/NotificationPollingSessionTest.php` and `tests/Feature/NotificationFeedbackSessionTest.php`. Original browser and worker assertions remain unchanged. No migration, dependency, deployment setting or operational-record change is required.

The selected architecture and rejected alternatives are in [architecture evidence](evidence/phase2/closure/rel03-architecture.md). Before-fix controlled session tests: 8 cases, 6 expected failures, demonstrating stale overwrite/resurrection and unwanted polling cookies. After-fix coverage includes 13 session cases plus 5 authenticated feature cases: successful examination persistence, rejected input with no records/events, validation/error/old-input retention, all feedback tones, normal one-navigation expiration, both poll names, cross-session privacy, storage expiry, invalidation and existing blocking. The legacy case first reproduced an unsafe successful poll; the final guard rejects stored authenticated polling sessions missing an inactivity marker through the existing expiry path. Ordinary login initializes its marker and foreground legacy initialization is unchanged. A credentialed remember-cookie probe also reproduced background authentication without an established session. Polling now resolves identity with the recaller temporarily absent; an established identity retains its cookie for normal logout cleanup. A request without a live login leaves the client remember cookie intact for foreground restoration. The permanent credentialed regression covers foreground restoration, subsequent normal polling and idle expiry with cookie deletion. The first JSON probe omitted cookie transmission and is explicitly invalid as evidence; the corrected probe returned 200 where 401 was required before this correction. The real HTTP proof exercises separate PHP processes sharing file sessions, held poll reads before form saves, one/three polls before redirect, slowed network, valid/failed/stale/blank examination actions and profile-language feedback. The [before/after comparison](evidence/phase2/closure/rel03-before-after.json) retains the same 15 scenarios with ten corrected feedback fields. Earlier harness construction and fixture errors are retained and separately diagnosed; they are not hidden or classified as application defects.

Earlier candidates passed three original journeys and complete 974-case and 975-case suites respectively. Those runs remain preliminary evidence, not qualification of the later remember-cookie correction. The 974-case candidate's second full suite stopped updating and its processes disappeared; `rel03-interruption.json` explicitly marks it INCOMPLETE without rewriting its raw RUNNING record. Last samples show 98% memory use and roughly 100 MiB available. Read-only Windows events show intervening standby transitions; the exact process-termination cause remains unproven. The later 975-case sequence was deliberately paused before its second full run to address the remember-cookie gap; that planned pause is not a failed or completed suite. Final qualification uses separate `rel03-qualified-*` labels. No incomplete run is counted as uninterrupted success.

| Execution | Status | Tests / assertions; failures, errors, skips | Wall seconds | Min free MiB / max CPU % |
| --- | --- | --- | --- | --- |
| `rel03-red` | FAIL | 8 / 0; F0 E8 S0 | 3.011 | 702.93 / 76.81 |
| `rel03-red-corrected-harness` | FAIL | 8 / 0; F0 E8 S0 | 1.203 | 739.19 / 55.19 |
| `rel03-red-final` | FAIL | 8 / 0; F0 E8 S0 | 1.381 | 698.91 / 63.49 |
| `rel03-red-behavior` | FAIL | 8 / 14; F6 E0 S0 | 2.115 | 710.89 / 73.24 |
| `rel03-green-unit` | PASS | 8 / 50; F0 E0 S0 | 3.212 | 660.93 / 61.45 |
| `rel03-feature` | FAIL | 3 / 26; F1 E0 S0 | 18.437 | 762.5 / 79.8 |
| `rel03-gate-a` | FAIL | 74 / 780; F0 E2 S0 | 186.956 | 396.35 / 74.06 |
| `rel03-fixture-check` | FAIL | 16 / 67; F0 E2 S0 | 15.084 | 592.15 / 82.65 |
| `rel03-fixture-verified` | PASS | 16 / 95; F0 E0 S0 | 12.992 | 754.16 / 45.31 |
| `rel03-gate-a-verified` | PASS | 75 / 812; F0 E0 S0 | 240.484 | 380.45 / 90.96 |
| `rel03-http` | PASS | 1 / 15; F0 E0 S0 | 126.917 | 470.49 / 88.44 |
| `rel03-browser-1` | PASS | 1 / 11; F0 E0 S0 | 260.088 | 386.31 / 94.73 |
| `rel03-browser-2` | PASS | 1 / 11; F0 E0 S0 | 216.435 | 317.61 / 83.89 |
| `rel03-browser-3` | PASS | 1 / 11; F0 E0 S0 | 239.181 | 230.25 / 97.17 |
| `rel03-full-1` | PASS | 974 / 14287; F0 E0 S0 | 2938.267 | 7.25 / 100.0 |
| `rel03-full-2` | INCOMPLETE | N/A | None | 5.66 / 99.99 |
| `rel03-legacy-red` | FAIL | 1 / 4; F1 E0 S0 | 11.184 | 825.28 / 41.0 |
| `rel03-legacy-green` | PASS | 42 / 485; F0 E0 S0 | 24.54 | 790.04 / 52.45 |
| `rel03-final-gate-a` | PASS | 76 / 818; F0 E0 S0 | 157.319 | 597.21 / 59.06 |
| `rel03-final-http` | PASS | 1 / 15; F0 E0 S0 | 100.252 | 270.18 / 63.64 |
| `rel03-final-browser-1` | PASS | 1 / 11; F0 E0 S0 | 184.448 | 342.19 / 83.32 |
| `rel03-final-browser-2` | PASS | 1 / 11; F0 E0 S0 | 138.164 | 660.37 / 59.9 |
| `rel03-final-browser-3` | PASS | 1 / 11; F0 E0 S0 | 142.832 | 744.02 / 65.32 |
| `rel03-final-full-1` | PASS | 975 / 14293; F0 E0 S0 | 2142.344 | 129.32 / 96.51 |
| `rel03-remember-red` | PASS | 1 / 10; F0 E0 S0; INVALID cookie diagnostic | 42.904 | 625.34 / 54.04 |
| `rel03-remember-red-cookies` | FAIL | 1 / 1; F1 E0 S0 | 17.868 | 716.39 / 69.67 |
| `rel03-remember-green` | PASS | 43 / 495; F0 E0 S0 | 31.054 | 809.27 / 39.53 |
| `rel03-remember-expiry` | PASS | 1 / 14; F0 E0 S0 | 20.817 | 574.89 / 67.4 |
| `rel03-qualified-gate-a` | PASS | 77 / 832; F0 E0 S0 | 324.988 | 582.21 / 87.32 |
| `rel03-qualified-http` | PASS | 1 / 15; F0 E0 S0 | 201.694 | 458.59 / 93.78 |
| `rel03-qualified-browser-1` | PASS | 1 / 11; F0 E0 S0 | 312.835 | 431.33 / 67.56 |
| `rel03-qualified-browser-2` | PASS | 1 / 11; F0 E0 S0 | 348.389 | 240.21 / 100.0 |
| `rel03-qualified-browser-3` | PASS | 1 / 11; F0 E0 S0 | 253.253 | 464.68 / 99.84 |
| `rel03-qualified-full-1` | PASS | 976 / 14304; F0 E0 S0 | 2321.318 | 12.54 / 100.0 |
| `rel03-qualified-full-2` | PASS | 976 / 14307; F0 E0 S0 | 1776.193 | 583.25 / 86.97 |
| `rel03-qualified-random` | PASS | 976 / 14307; F0 E0 S0 | 2015.484 | 478.12 / 99.92 |
| `rel03-qualified-javascript` | PASS | {'tests': 112, 'pass': 112, 'fail': 0, 'skipped': 0, 'cancelled': 0, 'todo': 0} | 1.969 | 978.88 / 91.34 |
| `rel03-qualified-build` | PASS | N/A | 3.143 | 991.64 / 50.44 |
| `rel03-qualified-roles` | PASS | 1 / 9; F0 E0 S0 | 106.489 | 760.37 / 91.56 |

Missing required executions: none. Failed required executions: none. Exact commands, environment, event issue counts, native PHPUnit memory/time, peak sampled resource limits and unchanged-candidate checks are in [results](evidence/phase2/closure/rel03-results.json). Assertion counts may differ by three for the documented valid recovery/refund winner branch; the baseline case IDs and business assertions must remain intact. Three original browser journeys are accepted only with all 140 original check identities in each run, enabled polling and separate artifacts.

Preservation accounts for all 2,529 captured files, all 2,536 starting source files and 430 prior evidence files; permitted differences are explicit in [preservation](evidence/phase2/closure/rel03-preservation.json). Existing entrance-examination UI and unrelated user changes remain intact. No UI markup/style changed, so no new axe conformance claim or unnecessary rescan is made. The retained 12 scans retain their original findings and manual-review limits.

Historical worker investigation: the original lock-wait and completion assertions failed, not a demonstrated seat/payment invariant. The original four failures precede the long standby affecting the filter request. Ready-file IDs, empty worker logs and prior host pressure do not establish a root cause. The worker scripts call academic services directly without notification HTTP/session polling; REL-03 cannot be their explanation. Controlled predecessor and current traced gates provide bounded isolation/locking evidence, not retrospective certainty. No worker deadline was widened, assertion removed or application logic changed outside REL-03.

Dependency order: this authorized prerequisite → Batch 0 closure review → original Batch 1 only after separate review. Batch 2 references REL-03's disposition and must not count or implement it twice. 28 application findings remain open; REL-03 keeps its original P2 history.

Limitations: file and array session drivers are exercised; database/Redis/cookie handler bypass was evaluated from framework code but not runtime-qualified. Existing authenticated sessions retain their inactivity deadline; a stored legacy login missing its marker must sign in again if it polls before foreground initialization. No expiry control was weakened. Manual accessibility/assistive technology, institutional cross-browser acceptance, staging, recovery drills and UAT remain unperformed. Recommended next action: review this scoped correction and resolve the historical worker evidence gap; do not automatically start another batch.

<!-- REL03-STATUS-END -->

## Final regression stabilization — 16 December 2026

**Current recommendation: NO-GO.** This section supersedes earlier current-status summaries below; earlier results remain historical evidence. Batch 1 has not begun. All 29 application findings retain their IDs/priorities (14 P1, 13 P2, 2 P3). Production approval remains withheld.

The original examination journey passed once (140 checks, 11 PHP assertions), then failed on run 2 (7 PHP assertions; missing validation panel at `tests/browser/entrance-examination.cjs:271`). The new passive session trace proves **REL-03** consumed validation feedback: invalid past-date POST saved `errors` and `_old_input`; the same-session notification poll read them next; the redirected staff page then read neither. The application ages flash data when each web request saves its session. A DOM wait cannot restore data already removed by the server. Polling stayed enabled; assertions, authentication, CSRF, idle controls, business invariants and worker deadlines were retained.

The gate sequence stopped at that failure. Browser run 3, both complete PHPUnit runs and the seeded randomized run were **NOT EXECUTED**, rather than silently retried. The last complete PHPUnit result remains the historical failed 958-test / 14,098-assertion run. No current complete-suite acceptance is claimed. The earlier untraced browser failure has the same missing-panel signature; its exact historical request order cannot be recovered. The current reproduction establishes this cause for run 2, not retroactive certainty for every prior failure.

### Executed verification

| Execution | Result | Tests / assertions; failures, errors, skips | Elapsed | Minimum free RAM / peak sampled host CPU |
| --- | --- | --- | --- | --- |
| `stabilization-predecessors` | PASS | 49 / 711; F0 E0 S0 | 401.813s | Not sampled |
| `stabilization-targeted` | PASS | 5 / 119; F0 E0 S0 | 121.859s | 726.67 MiB / 85.94% |
| `stabilization-browser-1` | PASS | 1 / 11; F0 E0 S0 | 166.978s | 551.92 MiB / 63.69% |
| `stabilization-browser-2` | FAIL | 1 / 7; F1 E0 S0 | 132.239s | 346.36 MiB / 77.3% |
| `stabilization-javascript` | PASS | 112 / N/A; F0 S0 | 3.248s | 506.75 MiB / 94.3% |
| `stabilization-build` | FAIL | N/A | 3.99s | 419.07 MiB / 93.77% |
| `stabilization-build-permitted` | PASS | N/A | 4.282s | 958.27 MiB / 50.97% |

The 49-case predecessor diagnostic passed (711 assertions) but overlapped harness editing and is not a qualified stable-candidate gate. The five-case targeted run passed with unchanged candidate hashes and 119 assertions. Its four real two-worker lock-wait proofs took 0.577–2.135s; post-commit completion took 0.320–0.680s. These observations do not prove the historical full-suite failures were caused by load. Strict PHPUnit warning/risky/skipped/incomplete failure flags were enabled; exact event streams, native memory summaries, commands, timing, environment and resource samples are retained in the linked results. JavaScript assertions are not counted by Node; build test counters are not applicable.

The first build attempt failed because the filesystem sandbox denied esbuild parent-directory resolution. The permitted execution passed (64 modules, 2.06s); its output stays under audit evidence, with no `public/build` changes. This is a diagnosed tooling failure, retained separately. The current 112-test JavaScript suite passed. No accessibility rescan was needed for test-only changes; all 12 earlier raw axe exports remain evidence, with their prior limitations.

### Five historical PHPUnit failures: disposition

| Cases / expected invariant | Observed failure / investigation | Classification and remaining proof |
| --- | --- | --- |
| Replacement simultaneous last seat: both workers must actually wait on the offering lock; one seat cannot be overbooked. | Offering-lock assertion false; historical worker readiness did not establish simultaneous LOCK WAIT. Prior refund tests and isolated fresh schema reviewed. Current targeted trace proves both workers waiting. | Historical root cause **unresolved**. Resource pressure is correlation only; no demonstrated application overbooking. |
| Manual and complete-block assignments: serialize seat allocation. | Two enrollment-worker lock assertions false; ready IDs existed, worker output empty. Predecessor subject-replacement/transition cases and fixture cleanup reviewed. Current controlled predecessor sequence and targeted cases pass. | Historical root causes **unresolved**; do not classify proven test isolation or infrastructure defects from passing reruns. |
| Duplicate approval: exactly one commit, original verified payment preserved. | Worker completion exceeded original 20s deadline; no deadline widened. Current trace completes within original deadline and all payment assertions remain. | Historical timeout mechanism known, underlying scheduling/database cause **unresolved**. |
| Combined examination filters: valid authenticated request returns 200 with mutually exclusive stages. | Actual 302 with inactivity-expiry message; case spans standby/hibernate confirmed by retained Windows power events. | Confirmed wall-clock interruption affected this request; no reason to weaken application expiry. Process-scoped system-awake requests mitigate automatic sleep during current gates, and are released without changing power settings. |

Laravel teardown clears the application/container, facade state and mocked clocks; concurrency fixtures rebuild only guarded `dtc_testing`, reset migration state and disconnect on cleanup. Relevant preceding classes, direct DB-backed settings, role seeding, caches, file fixtures and sessions were inspected. No shared-state leak was demonstrated. No competing suite ran against this database. The four historical worker failures precede the long standby; standby is not asserted as their cause. Seed `20261216` was planned and supported but not executed after the browser blocker.

### Changes and preservation

Seven existing test/harness files changed: `tests/Feature/EnrollmentReplacementConcurrencyTest.php`, `tests/Feature/EnrollmentTransitionConcurrencyTest.php`, both corresponding `tests/Support/*-worker.php` files, `tests/Support/browser-testing-router.php`, `tests/browser/EntranceExaminationBrowserTest.php`, and `tests/browser/entrance-examination.cjs`. Two test-only helpers were added: `tests/Support/ConcurrencyTrace.php` and `tests/Support/BrowserSessionTrace.php`.

Changes add opt-in worker phases, privacy-limited passive session/browser tracing and progress artifacts. The browser's fixed 450ms screenshot sleep now waits for fonts and three stable geometry frames, bounded at 5s. No workflow request is intercepted, suppressed or reordered. Original assertion lines and check identities are preserved; the failed run correctly stops before completing all 140 checks. Pre-change user bytes are retained in `stabilization-originals/`; final preservation accounts for authorized test-only differences explicitly. Application UI, domain code, runtime configuration, dependency manifests/locks and operational records were not modified.

### Required review before further implementation

**Proposed narrow roadmap adjustment, not implemented:** bring only REL-03's shared background-session/feedback correction forward from Batch 2 as a separately reviewed prerequisite to Batch 0 closure. It must cover success/error/validation/old-input, true overlapping requests, saved examination records, other flash workflows, existing polling behavior and idle/authentication controls. Keep the other Batch 1/2 work deferred. Do not grant an exception that disables polling or removes the failing validation assertion. After approval and correction, repeat all mandatory original browser and full-suite gates, and investigate the four unresolved worker failures with the new traces. Alternatively retain the present NO-GO pending the existing Batch 2 schedule; neither option is accepted automatically.

Staging, manual keyboard/assistive-technology acceptance, supported-browser institutional acceptance, recovery drills and UAT remain unperformed. Application findings, including the large-PDF memory defect in Batch 7, remain open.

Evidence: [execution results and commands](evidence/phase2/closure/stabilization-results.json), [ordered REL-03 trace](evidence/phase2/closure/stabilization-browser-cause.json), [targeted lock timings](evidence/phase2/closure/stabilization-targeted-timings.json), [checkpoint](evidence/phase2/closure/stabilization-checkpoint.json), [final preservation](evidence/phase2/closure/stabilization-preservation.json), [final manifest](evidence/phase2/closure/stabilization-manifest.json). Raw JUnit/event streams, browser artifacts, native logs and all previous evidence remain under the same closure directory.

## Prior closure evidence (retained)

16 December 2026, Asia/Manila. **Batch 0 verification closure only. Recommendation: NO-GO. Production approval remains withheld.** No application corrections, subsequent batches, operational settings or operational data changes are included.

Candidate: `main`, commit `337ba62adac40cb09dfa55f6f63f6ae6d506669b`, plus the preserved dirty tree: 72 tracked modifications and 58 untracked status entries, 2,529 previously captured files. Original snapshots are under `evidence/phase2/start/`; this execution is under `evidence/phase2/closure/`. Prior versions of all 14 reports are preserved in `evidence/phase2/closure/prior-reports/`.

Runtime: Laravel 13.44.1, PHP 8.4.28, PHPUnit 12.5.45, Node 24.21.0, npm 11.19, Composer 2.8.8, Edge 159.0.4402.55. Windows; local MariaDB 10.4.32 / MySQL driver. Database suites run sequentially on actual `dtc_testing`, with array mail and no operational seeders/migrations. Browser fixtures use file sessions, ephemeral localhost servers, normal production middleware/authentication/CSRF and isolated uploads. Neither target MySQL 8.4 nor staging was tested.

| Requirement | Status | Current evidence and limits |
| --- | --- | --- |
| Candidate / user UI preservation | PASS | Final `preservation-final.json`: all 2,529 files accounted for, no unexpected changes, identical branch/commit/status and manifest/lock hashes. |
| Live polling reproduction | PASS verification; FAIL application behavior | Three core runs, two expanded-control runs; real file-session HTTP, enabled navbar polling, distinct PHP processes sharing a session; REL-03 remains Batch 2. |
| Saved records / synthetic financial boundaries | PASS | Eight sessions, result version 3 / failed draft, seven events; zero payments and student profiles in each completed poll fixture. |
| Accessibility export completeness | PASS | 12/12 raw axe exports at all requested widths/themes, Registrar examination editor; four violated rule categories, incomplete contrast review retained. |
| Accessibility correctness / full WCAG conformance | FAIL known findings / PARTIAL verification | A11Y-03/05/06 corroborated; automated scans do not establish WCAG 2.2 AA. Manual assistive-technology checks NOT TESTED here. |
| Browser journey | PARTIAL / reliability FAIL | First attempt failed missing result-validation panel; traced diagnostic passed all original 140 checks / 11 PHP assertions. Cause of the specific first failure not proven; no silent retry acceptance. |
| Existing worker/session scenarios | PASS, three repetitions | 13 tests each; 122 / 125 / 122 assertions. Real lock-wait proofs and deadlines unchanged. This is bounded repetition, not universal reliability proof. |
| Complete PHPUnit | FAIL | 958 tests / 14,098 assertions; 5 failures, 0 errors, 0 skips. Same 958 identifiers as established baseline. See exact failures below. |
| Complete JavaScript | PASS | 112 tests, zero failures/skips; all original identifiers retained; `javascript-final.txt`. |
| Production frontend build | PASS | Vite 7.3.8, 64 modules, 2.91s; audit-only output, `public/build` unchanged. |
| Present dependency reproducibility | PASS | 125 locked identities and 12,222 package files match separate install; Composer validation and all platform requirements pass. Active vendor untouched. |
| Historical dependency byte provenance | PARTIAL | No original vendor checksum exists. Historical byte equality cannot be reconstructed; this is not evidence of a current mismatch. |
| Timing reliability overall | PARTIAL / mandatory gate unsatisfied | Focused workers pass three times; browser is mixed; full-suite failures must be dispositioned. Resource samples are not proof of causation. |
| Staging / recovery drills / institutional UAT | NOT TESTED | Deferred production acceptance requirements, not substitutes for current gates. |

## Full-suite failures and investigation

- `Tests.Feature.EnrollmentReplacementConcurrencyTest::test_simultaneous_submissions_cannot_overbook_the_last_seat`

```text
Tests\Feature\EnrollmentReplacementConcurrencyTest::test_simultaneous_submissions_cannot_overbook_the_last_seat

Both workers must be waiting concurrently on the offering row lock.
Failed asserting that false is true.


C:\Users\JEREMY\centralized_enrollment_for_DTC\tests\Feature\EnrollmentReplacementConcurrencyTest.php:92
```

- `Tests.Feature.EnrollmentTransitionConcurrencyTest::test_manual_section_assignments_compete_for_one_seat`

```text
Tests\Feature\EnrollmentTransitionConcurrencyTest::test_manual_section_assignments_compete_for_one_seat

Both enrollment workers must reach a controlled lock wait. {"0.err":"","0.job":"{\"action\":\"approve\",\"actor\":4,\"enrollment\":1,\"payload\":{\"record_sections\":\"1\",\"section_choices\":{\"1\":1},\"section_exception_reason\":\"Reviewed standalone offering for this selected load.\"}}","0.out":"","0.ready":"21160","1.err":"","1.job":"{\"action\":\"approve\",\"actor\":4,\"enrollment\":2,\"payload\":{\"record_sections\":\"1\",\"section_choices\":{\"1\":1},\"section_exception_reason\":\"Reviewed standalone offering for this selected load.\"}}","1.out":"","1.ready":"21161"}
Failed asserting that false is true.


C:\Users\JEREMY\centralized_enrollment_for_DTC\tests\Feature\EnrollmentTransitionConcurrencyTest.php:278
C:\Users\JEREMY\centralized_enrollment_for_DTC\tests\Feature\EnrollmentTransitionConcurrencyTest.php:67
```

- `Tests.Feature.EnrollmentTransitionConcurrencyTest::test_complete_block_assignments_compete_for_one_seat`

```text
Tests\Feature\EnrollmentTransitionConcurrencyTest::test_complete_block_assignments_compete_for_one_seat

Both enrollment workers must reach a controlled lock wait. {"0.err":"","0.job":"{\"action\":\"approve\",\"actor\":4,\"enrollment\":1,\"payload\":{\"record_sections\":\"1\",\"target_group_id\":1,\"section_exception_reason\":\"Registrar reviewed complete block placement.\"}}","0.out":"","0.ready":"21166","1.err":"","1.job":"{\"action\":\"approve\",\"actor\":4,\"enrollment\":2,\"payload\":{\"record_sections\":\"1\",\"target_group_id\":1,\"section_exception_reason\":\"Registrar reviewed complete block placement.\"}}","1.out":"","1.ready":"21165"}
Failed asserting that false is true.


C:\Users\JEREMY\centralized_enrollment_for_DTC\tests\Feature\EnrollmentTransitionConcurrencyTest.php:278
C:\Users\JEREMY\centralized_enrollment_for_DTC\tests\Feature\EnrollmentTransitionConcurrencyTest.php:85
```

- `Tests.Feature.EnrollmentTransitionConcurrencyTest::test_duplicate_approval_commits_once_and_preserves_payment`

```text
Tests\Feature\EnrollmentTransitionConcurrencyTest::test_duplicate_approval_commits_once_and_preserves_payment

Enrollment worker timed out.
Failed asserting that true is false.


C:\Users\JEREMY\centralized_enrollment_for_DTC\tests\Feature\EnrollmentTransitionConcurrencyTest.php:285
C:\Users\JEREMY\centralized_enrollment_for_DTC\tests\Feature\EnrollmentTransitionConcurrencyTest.php:100
```

- `Tests.Feature.EntranceExaminationFiltersTest::test_filters_combine_and_result_stages_are_exclusive`

```text
Tests\Feature\EntranceExaminationFiltersTest::test_filters_combine_and_result_stages_are_exclusive

Expected response status code [200] but received 302.
Failed asserting that 302 is identical to 200.



The following errors occurred during the last request:

Your session expired due to inactivity. Please sign in again.


C:\Users\JEREMY\centralized_enrollment_for_DTC\vendor\laravel\framework\src\Illuminate\Testing\TestResponseAssert.php:46
C:\Users\JEREMY\centralized_enrollment_for_DTC\vendor\laravel\framework\src\Illuminate\Testing\TestResponse.php:183
C:\Users\JEREMY\centralized_enrollment_for_DTC\vendor\laravel\framework\src\Illuminate\Testing\Concerns\AssertsStatusCodes.php:16
C:\Users\JEREMY\centralized_enrollment_for_DTC\tests\Feature\EntranceExaminationFiltersTest.php:42
C:\Users\JEREMY\centralized_enrollment_for_DTC\tests\Feature\EntranceExaminationFiltersTest.php:49
```


The final full result supersedes historical passing counts for this execution. Earlier failures are not converted to application defects solely because a test failed. Do not widen deadlines, skip tests, remove assertions or modify business expectations to obtain acceptance. Investigation and any focused rerun evidence are recorded separately; a targeted pass cannot substitute for a passing full gate.

The same 958 identifiers remain. Compared with 14,190 baseline assertions, the current 14,098 total is 92 lower: 89 assertions were not reached after the five failures (5 replacement-race, 10 manual-placement, 10 block-placement, 8 duplicate-approval, 56 filter assertions), plus the existing valid recovery-wins branch's three-assertion difference. No source assertion was removed. Approximate cumulative JUnit timing places the filter test across the recorded standby/hibernate interval; its actual rejection message is session inactivity. The four worker failures precede that long interval in the approximate reconstruction, so standby must not be claimed as their proven cause. See `evidence/phase2/closure/failure-timing-correlation.json`; runner overhead makes those boundaries approximate.

One bounded isolated rerun of the five exact failures: 5 tests / 119 assertions, 0 failures, 0 errors, 0 skips. Source assertions, deadlines, session inactivity enforcement and lock-wait proofs were unchanged. This diagnostic does not replace the failed complete gate or establish the precise worker-failure cause. Evidence: `failure-investigation.txt` and JUnit.

## Live polling evidence and reproducibility

See [validated polling summary](evidence/phase2/closure/polling-summary.json), [reproduction instructions](evidence/phase2/closure/README.md), and the three `browser-artifacts/poll-*` sets. Control save and passed-result feedback are present in server HTML and rendered screenshots. Completing one or three polls before the redirect removes success/errors/old input. A second PHP process held after reading the same session overwrites newer flash after a save; hashed session identity, distinct PIDs and before/after events prove that order. Slow-network navigation uses CDP 750ms latency and bounded throughput. No polling script was disabled. Navbar requests returned normal JSON; navigation-aborted polls are retained in network evidence, not hidden.

Expanded controls distinguish a failed official outcome from a failed command: the failed outcome saves as a draft; stale version and blank evidence reject without overwriting the draft. Their feedback disappears with polling. Profile-language success feedback reproduces the same cross-workflow issue. Eight saved sessions, five creation events, two result-record events, final attempt version 3 / failed, zero payments and zero student profiles are verified. Records are preserved even when feedback is lost.

The first closure probe was invalid because its synthetic fixture had no approved examination policy. It reached validation rejection before the intended save. That source/log is retained as `poll-1-invalid`; it is a harness failure, not a successful-save defect proof. The fixed fixture configures policy only in `dtc_testing`. The first ordinary journey's missing error panel has no exact session-order proof; it is compatible with REL-03 but its specific cause remains unproven.

Source: `app/Http/Controllers/Staff/EntranceExaminationController.php` createSession/result; `resources/views/registrar/entrance-examinations/index.blade.php:18`; `resources/views/partials/examination-errors.blade.php`; `app/Http/Controllers/NotificationController.php:46`; `app/Http/Middleware/EnforceAccountSession.php:47`; Laravel `Session/Store::save/ageFlashData`. Sequential polls age unrelated flash; concurrent file-session saves can replace newer flash with a stale store. Poll activity markers remain unchanged in trace and the existing idle-session tests pass. **REL-03 / P2 remains open in Batch 2**, including once-only delivery and idle/security invariants. No fix was implemented.

## Accessibility exports

[Consolidated summary](evidence/phase2/closure/accessibility-summary.md) and [full machine-readable mapping](evidence/phase2/closure/accessibility-summary.json) link all 12 raw scans: `/staff/entrance-examinations`, Registrar, session editor open, 320/375/430/768/1366/1920px × light/dark, axe 4.14.1 / Edge. Applicable tags are WCAG2 A/AA, WCAG2.1 A/AA and WCAG2.2 AA. Each export retains affected selectors/markup, severity, pass/inapplicable results and incomplete checks. Violated categories: `aria-required-children`, `listitem` (A11Y-03), `color-contrast` (A11Y-05), `label-content-name-mismatch` (A11Y-06). Incomplete contrast checks remain manual work. Do not treat repeat occurrences across widths as new findings or equate axe impact “critical” with P0.

The separate original journey retains all 140 viewport/theme identities and every assertion line. The audit copy replaces its 450ms settling delay with fonts-ready and bounded stable geometry across animation frames. Registered source remains untouched. Three screenshots were visually inspected: dark 375px editor, normal-save feedback and interleaved-save missing feedback. The fixed footer appears within full-page captures; that image artifact alone is not proof of inaccessible controls. Full journey trial-click assertions establish only their exercised scope.

## Timing and race outcomes

Original concurrency tests already synchronize against actual MySQL LOCK WAIT rows and worker result files with bounded deadlines. Their 100ms polling intervals check observable state; they are not assumptions that a transaction finished. No deadline, worker, offering-lock proof or assertion was changed. Three focused repetitions passed: 13/122, 13/125, 13/122, exercising both race outcomes. The initial browser sequence stopped on failure; the subsequent traced run is diagnostic, not an unlimited retry.

`EnrollmentTransitionConcurrencyTest::test_recovery_and_refund_confirmation_cannot_both_commit`, lines 114–139: both branches require exactly one commit and one rejected transition, preserve original verified payment status/amount/receipt/date/actors/enrollment identity, and retain exactly one payment. Recovery wins: pending academic enrollment, refund not required, null refund reference, one open revision (23 assertions). Refund wins: rejected enrollment, separately recorded exact refund reference/confirmer/time, no revision (26 assertions). The three extra assertions verify the additional refund metadata. These are valid existing branches, not removed assertions; no test expectation changed. A passing nondeterministic race does not prove every possible schedule, but both valid branches executed in the three repetitions.

Host samples: 97.85% CPU / 456.4MiB available / 94% memory load at closure; continuation 81.84% / 522.77MiB / 93%. User reports no other heavy workload. Read-only Windows events in `evidence/phase2/closure/power-observation.json` confirm Modern Standby/hibernate/resume during this full run; Power-Troubleshooter records low-power time 02:49:57Z to wake 08:24:42Z on 16 December. Native elapsed totals include that interruption and must not be reported as uninterrupted execution performance. This is not proof of the precise cause of every failure. No power setting, unrelated process or operational server was changed. The full suite remained the only database suite; browser and worker fixtures were sequential.

## Dependency integrity assessment

Composer validation and current platform checks pass. [Package comparison](evidence/phase2/closure/vendor-comparison.json): all 125 installed package versions/source references match the unchanged lock; all 12,222 package files match a separate lockfile installation with plugins/scripts disabled. Active vendor was not overwritten. Generated autoload metadata and bin launchers vary with install paths and are outside package-root byte comparison. Original lock SHA-256: `e3391e9fb7082f889ffee08382cd7e80c9f560a79ec4e04ba21820176210aa08`; all four manifest/lock hashes are in the checkpoint and final preservation result.

The separate current install resolves the practical package-byte uncertainty for present reproducibility. Historical vendor bytes cannot be certified without an original hash/backup; that provenance limit alone does not indicate current corruption or require an unrelated dependency upgrade during Batch 0. SEC-01's 16 known Composer advisories across four packages remain a Batch 1 correction; the withdrawn zero-advisory package resolution is not this candidate.

## Acceptance and remaining work

**NO-GO:** mandatory complete regression and browser/timing reliability acceptance are unsatisfied or mixed. The later passing diagnostic is not sufficient to erase a prior unexplained failure. Preserve the current candidate and close exact full-suite causes on an exclusive, responsive test environment; repeat affected scenarios and the full gate without weakening meaningful checks. No Batch 1 work begins automatically.

All original 29 application findings remain open: 14 P1, 13 P2, 2 P3. QA-01 stays historically closed; do not call timing failures proof of old fixture contamination without evidence. REL-03 is assigned Batch 2; PERF-02's complete 2,001-record report profiling/correction remains Batch 7. Unrelated findings need not be fixed to accept a baseline-only batch, but required verification gates still must be satisfied.

Production remains withheld pending corrective implementation, staging acceptance, manual accessibility verification, backup/restore drills and institutional UAT. Final file preservation and local documentation validation are in `evidence/phase2/closure/preservation-final.json` and `evidence/phase2/closure/document-validation.json`. No staging, commit, push, reset, active vendor overwrite or operational records change was performed.
