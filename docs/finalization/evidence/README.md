# Evidence guide

Collected 14–15 December 2026, Asia/Manila. Read [the master report](../master-audit-report.md) and [regression matrix](../regression-test-matrix.md) for conclusions, status and limitations. Raw output is retained even when an audit helper or the execution environment failed. A directory of screenshots is not a conformance certificate.

## Identity and preservation

`repository-inventory.json` contains branch, commit, initial dirty-tree status and hashes of 2,519 pre-existing non-environment files. Do not rerun `inventory.py` over that filename and erase the original checkpoint. `continued-source-checkpoint.json` records the continuation, while `preservation-check.json` compares pre-existing files with the initial snapshot. `final-preservation-summary.json` verifies that all five continuation hashes still match and no new files exist outside the audit directory. The final 2,519-file comparison has only the acknowledged five external differences. Five examination/UI-related files changed outside this audit; the user identified their recent examination UI work. They were preserved. A Graphify query stamp, originally clean, was returned to its exact pre-query bytes; no user modification was reverted.

The commit is an identity anchor, not the complete candidate: uncommitted and untracked implementation files were present. Environment files, credentials and operational student rows were not copied. Runtime/test caches and logs are outside the source-file preservation assertion.

## Evidence map

| Artifacts | Meaning |
| --- | --- |
| `routes.json`, `route-inventory.csv` | Registered routes with middleware/controller/source lines and candidate test references. Reference matching is not execution coverage. |
| `static-inventory.json`, `syntax-checks.json` | Source/config/test inventory and parser checks; no PHPStan/Psalm dataflow certification. |
| `local-runtime-schema.json`, `local-integrity*.json` | Actual local schema, safe configuration flags and read-only aggregate checks. The continued term breakdown qualifies historical DATA-02. |
| `test-runtime-schema-before.json`, `database-*.json` | Dedicated test-schema/environment and process/transaction observations. Operational records are never fixture targets. |
| `phpunit-full.txt`, `phpunit-junit.xml`, `phpunit-failures.*` | Original full run, invalidated by overlapping independent fixture resets; retain as contaminated evidence. |
| `phpunit-clean-full*`, `clean-full-summary.json` | Clean exclusive full run: 958 tests / 14,190 assertions, no errors/failures/skips; identical case identifiers, all 78 original failures pass. Local MariaDB only. |
| `concurrency-results.json` | Forty passing cases / 591 assertions in eight concurrency classes, including actual worker/lock-wait tests. Class membership alone does not mean every case launches two workers. |
| `phpunit-focused*`, `controlled-rerun-summary.json` | Two controlled groups: 157 passing tests / 1,574 assertions; all 78 original failing identifiers matched to passes. This is not a full gate. |
| `javascript-tests.txt`, `database-guard.txt` | Current JavaScript run and destructive-database guard check. |
| `browser-live-public/` | First Edge public run with sandbox font failures; retained diagnostic evidence. |
| `browser-live-public-network/`, `browser-live-firefox/` | Primary public GET browser matrices, each 96 screenshot/geometry cases and 32 axe scans. Protected-page redirects remain redirects. |
| `public-keyboard/`, `public-keyboard.txt` | Twelve live read-only width/theme cases. Tab containment passes; eight mobile focus-return failures are retained as A11Y-09. No mutation attempted. |
| `browser-isolated-33d1118f3d68/` | Synthetic authenticated Edge matrix: 840 cases, 280 axe scans, six roles. `browser-isolated.txt` retains the wrapper failure from treating an expected PDF as HTML. |
| `authenticated-axe-nodes.json`, `browser-summary.json` | Deduplicated nodes and summaries; repeated rule occurrences are not unique defect counts. |
| `browser-workflows*`, `workflow-runs/` | Existing browser workflow execution: nine journeys pass, examination fails its terminal success selector. `browser-workflow-artifacts.json` records originals; `browser-workflow-copies.json` maps copies. The admission-layout folder additionally has 315 current geometry measurements and 24 current screenshots; old step-eight captures were excluded. |
| `examination-probe*`, `workflow-runs/exam-browser-probe-798af64990a2/` | Instrumented copy retains original assertions: 1 test / 11 assertions pass; response, visible feedback and DB persistence proofs. Original failing journey retained separately. Server/session/upload files excluded from copies. |
| `examination-flash*` | 1 test / 13 assertions characterizes REL-03: interleaved poll consumes success, both saves persist. Passing characterization asserts observed defect; not desired regression acceptance. Array-session HTTP kernel, not forced file-session browser. |
| `admin-enrollment-pdf*`, `admin-enrollment-synthetic.pdf` | One synthetic enrollment: student denied, Admin PDF/private/no-store verified by the application HTTP kernel (1 test / 9 assertions). |
| `large-enrollment-pdf*`, `large-pdf-shutdown.json` | Two 2,001-record PDF attempts abort before response; early shutdown diagnostic proves Dompdf memory exhaustion at 512MiB. Pre-request metadata only, empty JUnit outputs, no completed PDF. Not an accepted capacity bound. |
| `composer-audit.json`, `npm-audit.json` | Online advisory responses at the audit date; error files retain earlier sandbox attempts. No package update performed. |
| `composer-validate.txt`, `platform-requirements.txt` | Manifest/platform compatibility checks, not deployed-image acceptance. |
| `http-headers.json`, `event-list.txt` | Local header/cookie-attribute samples and registered event inventory. Cookie values are omitted. |
| `lighthouse-home.json` | One local mobile lab run with a CPU-calibration caveat; no production capacity/SLA claim. |
| `asvs-5.0.0-source.csv`, `asvs-level-2-matrix.csv`, `wcag-2.2-aa-matrix.csv` | Official ASVS source and explicit requirement-status matrices. Untested applicability is not silently N/A. |

Synthetic browser folders may contain disposable session/upload files and token-bearing local request logs. They are test evidence, not production data or reusable credentials. Apply the institution's restricted evidence-retention procedure before sharing an archive externally.

## Reproduction and safety

Run database checks **sequentially** and establish that no other session owns `dtc_testing`. Confirm `phpunit.xml` still forces the dedicated MySQL database, and retain `tests/CreatesApplication.php`'s actual-PDO database guard. Do not copy testing commands into an operational deployment shell. Do not run application migrations, fixture seeders or restore commands against the operational database as an audit step.

Representative repository-root commands used:

```text
php vendor/phpunit/phpunit/phpunit --filter=TestDatabaseGuardTest --no-coverage --do-not-cache-result
php vendor/phpunit/phpunit/phpunit --no-coverage --do-not-cache-result --log-junit <new-evidence-path>
node --test tests/js/*.test.cjs tests/js/*.test.js tests/JavaScript/*.test.cjs
php vendor/phpunit/phpunit/phpunit tests/browser --no-coverage --do-not-cache-result --log-junit <new-browser-evidence-path>
php vendor/phpunit/phpunit/phpunit docs/finalization/evidence/tools/FinalizationBrowserTest.php --no-coverage --do-not-cache-result
composer validate --no-check-publish
composer check-platform-reqs
composer audit --locked --format=json
npm.cmd audit --json
node tests/browser/confirmation-inventory.cjs
python docs/finalization/evidence/tools/static_scan.py
python docs/finalization/evidence/tools/build-matrices.py
python docs/finalization/evidence/tools/verify-preservation.py
```

Choose new evidence paths to preserve prior runs. The browser harness creates its own synthetic accounts/server/files and guards the actual database. Public-only `tools/browser-audit.cjs` allows GET/HEAD requests, uses `http://127.0.0.1:8000`, and accepts `BROWSER_AUDIT_OUTPUT`; `BROWSER_ENGINE=firefox` selects Gecko. Its default is Edge. Browser binaries and transient Lighthouse tooling were downloaded into audit-specific `tmp/` directories, then moved to Windows temporary storage after use. Exact source/destination paths are in `temporary-tool-relocations.json`; these directories were untracked, not ignored. For Firefox reuse, point `PLAYWRIGHT_BROWSERS_PATH` at the recorded browser-tools destination. Project dependencies/lockfiles were not changed. Full network access was used for normal web fonts and registry advisory responses after sandbox attempts failed.

The completed authenticated matrix predates two audit-helper corrections: recognizing the enrollment PDF download and excluding `.sr-only`/disabled final-control probe targets. Its raw evidence was retained. The five invalid target timeouts do not establish broken footer clearance, and the corrected helper alone is not a new passing execution. Neither helper changes nor existing test passes are corrective application implementation.

No staging deployment, real payment/refund, real mail delivery, operational data repair, backup/restore drill, sustained load generation or institutional acceptance occurred. The isolated 2,001-record PDF request is a bounded scale characterization, not a load/soak test. See the release checklist for required acceptance evidence.
