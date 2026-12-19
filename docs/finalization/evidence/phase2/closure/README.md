# Batch 0 verification closure evidence

16 December 2026, Asia/Manila. This directory contains verification tooling and synthetic evidence, not application corrections or authorization for Batch 1. The candidate remains `main` / `337ba62adac40cb09dfa55f6f63f6ae6d506669b` plus the preserved dirty tree.

## Preservation

`checkpoint.json` contains 2,529 SHA-256 file entries, branch/commit/status and four dependency manifest/lock hashes. `staged.patch`, `unstaged.patch` and `untracked.txt` capture Git state. `prior-reports/` preserves the 14 reports before closure updates. Runtime, ignored vendor files and secrets are outside the original 2,529-file source capture.

## Live polling

`poll-1*` is a failed harness attempt: the fixture did not configure an examination policy and the save was rejected. Its browser also encountered denied external font requests. It is not a successful-save feedback reproduction.

`poll-2*`, `poll-3*`, `poll-4*` are successful characterizations. [Polling summary](polling-summary.json) validates three core repetitions and two expanded-control repetitions. Their screenshots, request/session events, database proofs and executed sources are under `browser-artifacts/`. These assert observed defective behavior, not a fix.

Reproduction:

1. Use the guarded fixture to create synthetic Admin/Registrar users, current-term examination policy, three sessions and a completed booking with an unrecorded attempt in actual `dtc_testing`.
2. Start ephemeral PHP HTTP servers with isolated **file** sessions, real application middleware/authentication/CSRF and array mail. The operational application server is not changed.
3. Sign in using Edge. Observe the unchanged navbar polling JavaScript completing requests. Submit an examination session through a browser POST navigation; hold its 302 response before delivering it to the browser.
4. Control: deliver the redirect immediately. The GET contains “Examination session saved.”
5. Interleaving: complete one or three authenticated `/notifications/poll` requests with the same cookie jar before delivering the redirect. The GET lacks success feedback, while the session record and creation event remain saved.
6. Concurrent case: a second PHP process pauses a poll **after its real session read**; let the first process finish the save, then release the poll before the redirect GET. The stale poll store overwrites the new flash. The trace proves distinct processes, the same hashed session ID and read/save ordering.
7. Repeat using invalid session input, successful passed/failed draft results, a stale-version rejected command, blank required evidence, and profile-language feedback. Controls retain feedback; interleaved polls remove feedback and validation old input. CDP network emulation adds 750ms latency and bounded throughput for the slow-network case.

The observer is audit-only middleware appended after the existing web/session/authentication stack. It logs flash key names/presence and hashed session identity, never cookie values or CSRF tokens. The concurrent barrier has a bounded deadline; it does not replace the file session handler or bypass authorization. Request completion/barriers establish order; fixed sleeps do not establish correctness. Polling remains enabled.

Root cause references: `Staff/EntranceExaminationController::createSession/result` flashes feedback; the examination Blade template consumes it; `NotificationController::poll` runs in the web session lifecycle; Laravel `Session/Store::save/ageFlashData` ages flash on every request. Concurrent file stores also allow a stale poll write to replace newer flash. **REL-03 remains open in Batch 2.** No application correction belongs to this baseline-only execution.

## Accessibility

[Consolidated axe summary](accessibility-summary.md) links all 12 full raw exports: Registrar examination page, editor open, 320/375/430/768/1366/1920px, light/dark. Raw JSON retains rules/tags, severity, affected markup/selectors, passes, inapplicable and incomplete checks. Export completeness is separate from accessibility correctness. Existing A11Y-03/05/06 findings remain; manual WCAG verification is not replaced by axe.

## Browser timing

`journey*` is the first audit-derived original journey: a result-validation focus assertion failed because its error panel was absent. It did not finish the 140 checks. Its exact request interleaving was not traced, so the specific cause must not be claimed as proven.

`journey-traced*` adds passive tracing and incremental viewport output. It passed all 140 checks and the original 11 PHP assertions. The original registered PHP/JavaScript files are untouched. The audit copy replaces only the 450ms settling delay with fonts-ready plus bounded stable geometry across animation frames; every original assertion line is preserved. No polling suppression, widened deadlines or retry-until-green loop is used. One diagnostic pass does not erase the earlier failure or establish reliability.

## Dependencies

`composer-validate.txt`, `platform-current.json`, `runtime.json`, and `vendor-comparison.json` record the current environment. A separate installation under ignored `storage/framework/testing/finalization-closure-vendor` used the existing lock with scripts/plugins disabled. All **125** package identities and **12,222** package file bytes match the active installation. Generated Composer autoload metadata and bin launchers are outside package roots and are not byte-compared to a different installation path. The active vendor directory was not overwritten. Historical vendor bytes remain uncertifiable without an original checksum; this current comparison establishes present reproducibility, not historical provenance. Known SEC-01 advisories remain assigned to Batch 1.

## Gates and limits

`gates.json` retains the sequence stopped at the first journey failure. `post-browser-gates.json` records subsequent sequential diagnostics after inspection. Native test logs and JUnit files are authoritative. The complete JavaScript command includes both `tests/js/*.test.cjs`, `tests/JavaScript/*.test.cjs`, and `tests/js/*.test.js`: **112 passed**. Earlier 110/111 runs were incomplete file selections; broad root discovery was interrupted before output and is not acceptance evidence. The production build passed into the new audit-only `frontend-build/`, leaving `public/build` unchanged.

The shared local MariaDB is 10.4.32, not the planned target runtime. Host sample: 97.85% CPU, 456.4MiB available physical memory, 94% memory load. These limits do not prove failure causation. Only `dtc_testing` is migrated/refreshed, suites run sequentially, and intentional two-process lock workers remain intact. No operational data, settings, infrastructure, release approval, staging acceptance or institutional UAT is changed by these checks.
