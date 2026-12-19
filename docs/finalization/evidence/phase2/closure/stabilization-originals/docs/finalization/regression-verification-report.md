# Batch 0 closure regression verification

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
