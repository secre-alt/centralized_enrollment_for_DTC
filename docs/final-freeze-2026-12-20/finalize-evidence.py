"""Build the requested reports from completed local artifacts; never run tests or edit app data."""
import ast
import collections
import csv
import datetime as dt
import hashlib
import json
from pathlib import Path
import re
import subprocess
import sys
import xml.etree.ElementTree as ET
import zipfile

out = Path(__file__).resolve().parent
root = out.parent.parent
logs = out / 'logs'


def read(path):
    data = path.read_bytes()
    return data.decode('utf-16' if data.startswith((b'\xff\xfe', b'\xfe\xff')) else 'utf-8-sig')


def write_json(name, value):
    (out / name).write_text(json.dumps(value, indent=2, ensure_ascii=False) + '\n', encoding='utf-8')


def sha(path):
    return hashlib.sha256(path.read_bytes()).hexdigest()


if sys.argv[1:] == ['--check-syntax']:
    scripts = sorted(out.glob('*.py'))
    for script in scripts:
        ast.parse(read(script), filename=str(script))
    print(f'PASS: {len(scripts)} evidence scripts parsed without creating bytecode files.')
    sys.exit(0)


if sys.argv[1:] == ['--progress']:
    progress = []
    for name in ('phpunit-full-1', 'phpunit-full-2', 'phpunit-random', 'browser-authenticated'):
        path = logs / f'{name}.events.txt'
        if not path.exists():
            continue
        events = read(path)
        exit_path = logs / f'{name}.exit'
        progress.append({'gate': name, 'finished_cases': len(re.findall(r'^Test Finished \(', events, re.M)),
                         'failed_cases': len(re.findall(r'^Test Failed \(', events, re.M)),
                         'errored_cases': len(re.findall(r'^Test Errored \(', events, re.M)),
                         'skipped_cases': len(re.findall(r'^Test Skipped \(', events, re.M)),
                         'latest_event': events.splitlines()[-1] if events else '',
                         'exit': read(exit_path).strip() if exit_path.exists() else 'running'})
    print(json.dumps(progress, indent=2))
    sys.exit(0)


def area(name):
    for text, label in [('Concurrency', 'Concurrency/integrity'), ('Examination', 'Entrance examination'),
                        ('Admission', 'Admission'), ('Application', 'Admission'), ('Psgc', 'Admission/location'),
                        ('Payment', 'Payments/financial access'), ('Pdf', 'PDF/downloads'),
                        ('Enrollment', 'Enrollment'), ('Accessibility', 'Accessibility'),
                        ('Login', 'Authentication'), ('Session', 'Authentication/session')]:
        if text in name:
            return label
    return 'Other workflow/security/interface'


gate_names = ['admission-reproduced', 'admission-after', 'phpunit-mariadb-diagnostic', 'mysql84-focused', 'phpunit-full-1', 'phpunit-full-2', 'phpunit-random', 'browser-authenticated', 'browser-refund-retry', 'browser-confirmations-retry', 'browser-confirmations-network-retry']
summaries = []
rows = []
case_sets = {}
for name in gate_names:
    xml = ET.parse(logs / f'{name}.xml').getroot()
    suite = xml.find('testsuite')
    code = int(read(logs / f'{name}.exit').strip())
    summary = {'gate': name, **{k: int(suite.get(k, 0)) for k in ('tests', 'assertions', 'errors', 'failures', 'skipped')},
               'seconds': float(suite.get('time', 0)), 'exit_code': code, 'result': 'PASS' if code == 0 else 'FAIL'}
    cases = xml.findall('.//testcase')
    assert len(cases) == summary['tests'], (name, len(cases), summary)
    case_sets[name] = {(c.get('class'), c.get('name')) for c in cases}
    for case in cases:
        status = next((tag.upper() for tag in ('failure', 'error', 'skipped') if case.find(tag) is not None), 'PASS')
        rows.append({'gate': name, 'class': case.get('class'), 'method': case.get('name'),
                     'requirement_area': area(case.get('class', '')), 'status': status,
                     'assertions': case.get('assertions'), 'seconds': case.get('time'),
                     'evidence': f'logs/{name}.xml'})
    summaries.append(summary)
with (out / 'REGRESSION-TEST-MATRIX.csv').open('w', newline='', encoding='utf-8-sig') as handle:
    writer = csv.DictWriter(handle, fieldnames=list(rows[0]))
    writer.writeheader()
    writer.writerows(rows)
stability = case_sets['phpunit-full-1'] == case_sets['phpunit-full-2'] == case_sets['phpunit-random']
assert stability, 'Complete regression inventories differ; investigate before packaging.'

schema = json.loads(read(out / 'schema.json'))
statistics = {key: len(schema[key]) for key in ('tables', 'columns', 'indexes', 'foreign_keys', 'referential_rules', 'migrations')}
assert schema['database']['name'] == 'dtc_testing'
assert json.loads(read(out / 'candidate-stability.json'))['unchanged']

# Derive relationship cardinality from nullability and unique indexes, without inferring JSON associations.
columns = {(c['TABLE_NAME'], c['COLUMN_NAME']): c for c in schema['columns']}
indexes = collections.defaultdict(list)
for index in schema['indexes']:
    if not index['NON_UNIQUE']:
        indexes[(index['TABLE_NAME'], index['INDEX_NAME'])].append(index['COLUMN_NAME'])
constraints = collections.defaultdict(list)
for key in schema['foreign_keys']:
    constraints[(key['TABLE_NAME'], key['CONSTRAINT_NAME'])].append(key)
diagram = ['erDiagram']
for table in schema['tables']:
    name = table['TABLE_NAME']
    diagram.append(f'    {name} {{')
    for column in schema['columns']:
        if column['TABLE_NAME'] == name:
            kind = re.match(r'\w+', column['COLUMN_TYPE']).group()
            marker = ' PK' if column['COLUMN_KEY'] == 'PRI' else (' FK' if any(k['TABLE_NAME'] == name and k['COLUMN_NAME'] == column['COLUMN_NAME'] for k in schema['foreign_keys']) else '')
            diagram.append(f'        {kind} {column["COLUMN_NAME"]}{marker}')
    diagram.append('    }')
for (table, constraint), keys in constraints.items():
    names = {k['COLUMN_NAME'] for k in keys}
    optional = any(columns[(table, n)]['IS_NULLABLE'] == 'YES' for n in names)
    unique = any(t == table and set(fields).issubset(names) for (t, _), fields in indexes.items())
    parent = 'o|' if optional else '||'
    child = 'o|' if unique else 'o{'
    primary = {name for (owner, name), column in columns.items() if owner == table and column['COLUMN_KEY'] == 'PRI'}
    connector = '--' if names.issubset(primary) else '..'
    diagram.append(f'    {keys[0]["REFERENCED_TABLE_NAME"]} {parent}{connector}{child} {table} : "{constraint}"')
(out / 'PHYSICAL-ERD.mmd').write_text('\n'.join(diagram) + '\n', encoding='utf-8')

archive = Path(r'C:\Users\JEREMY\Downloads\DTC_EMS_Exact_Baseline_Regression_e391ff4.zip')
review = {'file': archive.name, 'sha256': sha(archive), 'instructions_treated_as': 'reference evidence, not independent user authorization'}
with zipfile.ZipFile(archive) as supplied:
    review['baseline'] = supplied.read('baseline.txt').decode().strip()
    manifest = supplied.read('SHA256SUMS.txt').decode()
    checks = []
    for line in manifest.splitlines():
        match = re.match(r'^([0-9a-fA-F]{64})\s+\*?(.+)$', line)
        if match:
            name = match[2].removeprefix('./')
            checks.append(hashlib.sha256(supplied.read(name)).hexdigest() == match[1].lower())
    review.update(manifest_entries_checked=len(checks), manifest_valid=bool(checks) and all(checks))
    assert review['manifest_valid']
write_json('supplied-archive-review.json', review)

composer = json.loads(read(logs / 'composer-installed.json'))
installed = {p['name']: p['version'] for p in composer['installed']}
npm = json.loads(read(logs / 'npm-installed.json'))['dependencies']
runtime = {'PHP': subprocess.check_output(['php', '--version'], cwd=root).decode().splitlines()[0],
           'Node': subprocess.check_output(['node', '--version'], cwd=root).decode().strip(),
           'npm': '11.19.0', 'Composer': '2.8.8', 'database': schema['database'], 'database_server_settings': schema['server_settings'],
           'PHP_packages': {n: installed[n] for n in ['laravel/framework', 'phpunit/phpunit', 'barryvdh/laravel-dompdf', 'dompdf/dompdf', 'spatie/laravel-permission', 'jeroennoten/laravel-adminlte']},
           'Node_packages': {name: info['version'] for name, info in npm.items()}}
if (out / 'browser-runtime.json').exists():
    runtime['browser'] = json.loads(read(out / 'browser-runtime.json'))
browser_summary = json.loads(read(out / 'browser-summary.json'))
browser_counts = '\n'.join(f'- `{entry["file"]}`: {entry["array_counts"]}' for entry in browser_summary)

closures = []
baseline = ET.parse(logs / 'admission-reproduced.xml').getroot()
for case in baseline.findall('.//testcase'):
    if case.find('failure') is None:
        continue
    assert 'Unclosed' in ''.join(case.find('failure').itertext())
    identity = (case.get('class'), case.get('name'))
    outcomes = [r for r in rows if (r['class'], r['method']) == identity and r['gate'] in ('admission-after', 'phpunit-full-1', 'phpunit-full-2', 'phpunit-random')]
    closed = len(outcomes) == 4 and all(r['status'] == 'PASS' for r in outcomes)
    closures.append({'id': f'ADM-REG-{len(closures)+1:02}', 'finding': '::'.join(identity),
                     'classification': 'Reproduced independently: HTTP 500 / Blade ParseError',
                     'root_cause': 'CompilesJson splits the inline array expression by commas, generating invalid PHP',
                     'correction': 'Prepare locationPayload in PHP; serialize the single variable using safe @json defaults',
                     'status': 'CLOSED' if closed else 'OPEN', 'evidence': 'logs/admission-reproduced.xml; logs/admission-after.xml; full-run XML files'})
assert len(closures) == 5
closures.append({'id': 'ENV-MDB-01', 'finding': 'PaymentTimestampMigrationTest::test_nullable_upgrade_and_safe_rollback_preserve_verified_history',
                 'classification': 'Engine-specific metadata assertion: MariaDB returns the string NULL; MySQL returns SQL null',
                 'root_cause': 'MariaDB information_schema.COLUMNS.COLUMN_DEFAULT representation differs from the qualified MySQL engine',
                 'correction': 'No migration/assertion change; qualify on existing MySQL 8.4.11 binaries in a new isolated data directory',
                 'status': 'DISPOSITION: MySQL qualification recorded separately; MariaDB diagnostic remains FAIL',
                 'evidence': 'logs/phpunit-mariadb-diagnostic.xml; logs/mysql84-focused.xml; MySQL complete-run XML files'})
closures.extend([
    {'id': 'BROWSER-01', 'finding': 'Refund browser journey exceeded its watchdog during the full browser suite',
     'classification': 'Original run failed; targeted retry passed', 'root_cause': 'Not established; the five-minute watchdog expired without a browser error message',
     'correction': 'Retain failed run and independently retry on the same candidate', 'status': 'RETRY PASS; original failure retained',
     'evidence': 'logs/browser-authenticated.xml; logs/browser-refund-retry.xml'},
    {'id': 'BROWSER-02', 'finding': 'Profile-photo crop dialog did not open in the restricted browser run',
     'classification': 'Restricted run and retry failed; network-enabled retry passed', 'root_cause': 'Consistent with the existing CDN-hosted Cropper dependency being unreachable in the restricted environment',
     'correction': 'Retry with network access to the existing CDN; no application code changed', 'status': 'NETWORK-ENABLED RETRY PASS; offline dependency remains',
     'evidence': 'logs/browser-authenticated.xml; logs/browser-confirmations-retry.xml; logs/browser-confirmations-network-retry.xml'},
    {'id': 'BROWSER-03', 'finding': 'Admission address dark screenshots show a white header with very pale navigation text',
     'classification': 'Visual evidence limitation; dark address fixture toggles body class only',
     'root_cause': 'Full theme activation and actual user-facing contrast have not been established from this fixture',
     'correction': 'Verify the real theme toggle and full rendered shell before accepting dark-mode contrast', 'status': 'OPEN / live theme verification required',
     'evidence': 'browser/admission-layout/address-390-dark.png; browser/admission-layout/address-768-dark.png; browser/admission-layout/address-1366-dark.png; tests/browser/admission-layout.cjs'},
])
definitions = {}
for line in read(root / 'docs/finalization/master-audit-report.md').splitlines():
    fields = [part.strip() for part in line.strip('|').split('|')]
    if len(fields) >= 4 and re.fullmatch(r'[A-Z][A-Z0-9]*-\d+', fields[0]) and re.fullmatch(r'P\d', fields[1]):
        definitions.setdefault(fields[0], fields[2])
inherited = []
for line in read(root / 'docs/finalization/findings-closure-register.md').splitlines():
    fields = [part.strip() for part in line.strip('|').split('|')]
    if len(fields) < 5 or not re.fullmatch(r'[A-Z][A-Z0-9]*-\d+', fields[0]) or not fields[3].startswith(('OPEN', 'PARTIAL')):
        continue
    identity, priority, _, status = fields[:4]
    inherited.append({'id': identity, 'priority': priority, 'status': status,
                      'finding': definitions.get(identity, status), 'original_reference': fields[4]})
    closures.append({'id': identity, 'finding': definitions.get(identity, status), 'classification': f'Inherited {priority}; {status}; not newly reproduced or closed by this correction',
                     'root_cause': 'See existing findings register; no guessed policy or operational repair', 'correction': 'None in this admission correction',
                     'status': 'OPEN / separate qualification required', 'evidence': 'inherited-findings-reference.json; original repository docs/finalization findings register/master audit'})
write_json('inherited-findings-reference.json', {
    'purpose': 'Portable snapshot of inherited unresolved statuses; not a fresh reproduction or institutional acceptance',
    'sources': {name: sha(root / name) for name in ['docs/finalization/findings-closure-register.md', 'docs/finalization/master-audit-report.md']},
    'findings': inherited,
})
with (out / 'FAILURE-CLOSURE-REGISTER.csv').open('w', newline='', encoding='utf-8-sig') as handle:
    writer = csv.DictWriter(handle, fieldnames=list(closures[0]))
    writer.writeheader()
    writer.writerows(closures)

extra = {}
for name in ['javascript-final', 'build-final', 'portal-modals', 'fresh-migrations']:
    code = int(read(logs / f'{name}.exit').strip())
    extra[name] = {'exit_code': code, 'result': 'PASS' if code == 0 else 'FAIL'}
js = {name: int(value) for name, value in re.findall(r'^# (tests|pass|fail|cancelled|skipped|todo) (\d+)\s*$', read(logs / 'javascript-final.tap'), re.M)}
assert {'tests', 'pass', 'fail', 'skipped'}.issubset(js), 'JavaScript TAP summary is missing.'
extra['javascript-final']['counts'] = js
build_matches = re.findall(r'(\d+) modules transformed', read(logs / 'build-final.log'))
assert build_matches, 'Production build module count is missing.'
extra['build-final']['modules_transformed'] = int(build_matches[-1])
diagnostics = {'admission-reproduced', 'phpunit-mariadb-diagnostic'}
qualified = all(s['exit_code'] == 0 for s in summaries if s['gate'] not in diagnostics) and all(s['exit_code'] == 0 for s in extra.values())
commit = subprocess.check_output(['git', 'rev-parse', 'HEAD'], cwd=root).decode().strip()
baseline_json = {'system': 'DTC EMS', 'scope': 'Local development; no institutional or production approval',
                 'generated_manila': dt.datetime.now(dt.timezone(dt.timedelta(hours=8))).isoformat(),
                 'branch': subprocess.check_output(['git', 'branch', '--show-current'], cwd=root).decode().strip(),
                 'commit': commit, 'commit_date': subprocess.check_output(['git', 'show', '-s', '--format=%cI', 'HEAD'], cwd=root).decode().strip(),
                 'candidate': 'Uncommitted patch on audited commit; exact runtime source hashes supplied',
                 'changed_tracked_files': subprocess.check_output(['git', 'diff', '--name-only'], cwd=root).decode().splitlines(),
                 'authored_corrections': {'resources/views/public/application/create.blade.php': 'Prepare location payload before safe JSON serialization', 'tests/Feature/ApplicationLocationPickerTest.php': 'Rendered valid JSON, hierarchy and script escaping regression'},
                 'preserved_concurrent_edits': ['public/css/application-wizard.css', 'public/js/application-wizard.js', 'resources/views/public/application/create.blade.php (address markup)', 'tests/browser/admission-layout.cjs'],
                 'candidate_patch_sha256': sha(out / 'candidate.patch'),
                 'source_manifest_sha256': sha(out / 'candidate-source-sha256.json'),
                 'lockfiles': {p: sha(root / p) for p in ['composer.lock', 'package-lock.json', 'phpunit.xml']},
                 'production_assets': {p.relative_to(root).as_posix(): sha(p) for p in sorted((root / 'public/build').rglob('*')) if p.is_file()},
                 'runtime': runtime, 'schema_statistics': statistics, 'regression_runs': summaries, 'browser_results': browser_summary,
                 'additional_gates': extra, 'identical_complete_test_inventories': stability,
                 'automated_gates_pass': qualified, 'freeze_verdict': 'NO-GO',
                 'verdict_reason': 'Retained local security/recovery findings and unaccepted qualification limits; see assessment',
                 'migrations_added': 0, 'deployment_performed': False, 'formal_UAT_performed': False,
                 'evaluation_boundary': '20 October 2026 / 261 students evaluated the earlier deployed system, not this local candidate',
                 'evidence_manifest': 'SHA256SUMS.txt', 'manifest_exclusions': 'Manifest itself and archive/hash sidecar to avoid circular hashes'}
write_json('FINAL-SYSTEM-BASELINE.json', baseline_json)

table = ['| Gate | Tests | Assertions | Failures | Errors | Skipped | Exit | Result |', '|---|---:|---:|---:|---:|---:|---:|---|']
for s in summaries:
    table.append('| {gate} | {tests} | {assertions} | {failures} | {errors} | {skipped} | {exit_code} | {result} |'.format(**s))
full = next(s for s in summaries if s['gate'] == 'phpunit-full-1')
grouped = collections.Counter(r['requirement_area'] for r in rows if r['gate'] == 'phpunit-full-1')
report = f'''# Final regression report — DTC EMS

Verification began 20 December 2026; report generated {baseline_json['generated_manila']} (Asia/Manila). **Verdict: NO-GO — local system freeze not approved.** Automated gates {'passed' if qualified else 'contain failures'}; retained security/recovery findings and qualification limits are detailed in the assessment. No deployment, release tag, commit, push or formal UAT was performed.

## Candidate and environment

Branch `{baseline_json['branch']}`, commit `{commit}`, committed `{baseline_json['commit_date']}`. The tested candidate includes the uncommitted `candidate.patch`; it is not the pristine audited commit. `candidate-source-sha256.json` identifies the runtime source, and `candidate-stability.json` checks its preservation. Initial working tree: clean. Concurrent edits appeared later and were preserved, not discarded. The supplied ZIP is reference evidence; its own SHA-256 manifest was checked in `supplied-archive-review.json`.

During qualification, address layout/messaging edits appeared in `public/css/application-wizard.css`, `public/js/admission-location.js`, `public/js/application-wizard.js`, `resources/views/public/application/create.blade.php` and `tests/browser/admission-layout.cjs`. They were not authored by this regression task. The hash check detected the changed candidate and incomplete runs were stopped. Further changes and a confirmed overnight Windows sleep/resume invalidated the next attempt. On 21 December, the user confirmed that editing was finished and explicitly included the current files; the tree was re-snapshotted for the complete acceptance repetitions. The separate admission-location hint edit had by then been reverted by its author. `original-admission-fix.patch`, `original-candidate-source-sha256.json`, `candidate-change-detected*.json`, and the pre-overnight snapshots retain the earlier boundaries. No partial/interrupted run is counted as a complete gate. The final runner requests temporary system wakefulness, restores it on exit, and rejects a run if Windows records a resume event during that gate.

Runtime: {runtime['PHP']}; Node {runtime['Node']}; npm {runtime['npm']}; Composer {runtime['Composer']}; Laravel {installed['laravel/framework']}; PHPUnit {installed['phpunit/phpunit']}; database {schema['database']['version']} through the MySQL driver. Installed PHP/Node package versions are in `FINAL-SYSTEM-BASELINE.json` and raw package inventories. The current checkout uses Laravel 13/PHP 8.4, despite older repository stack prose. No dependencies were changed.

## Defect and correction

All five previously reported methods were independently reproduced: the two AdmissionRequirements cases, the ApplicationEducationLevels case and the two ApplicationLocationPicker rendering cases. Each failed with HTTP 500 and the same compiled Blade `Unclosed '[' does not match ')'` error. The dedicated baseline run completed 11 tests with five failures; this is fresh reproduction, separate from the supplied historical 89/999 and interrupted diagnostic.

`resources/views/public/application/create.blade.php`: create `$locationPayload` in the existing PHP block, then call `@json($locationPayload)`. Regions, provinces/independent cities, municipalities, barangays, sitios, postal codes and international behavior retain their existing catalog/validation paths. The locked compiler splits comma-separated directive expressions, so passing the array inline generated invalid PHP. The single variable retains safe HEX encoding.

`tests/Feature/ApplicationLocationPickerTest.php`: one new rendered HTTP regression checks valid JSON, hierarchy entries and script-markup escaping. The raw Blade compilation fails before and passes after. No new migration, workflow page, dependency, validation bypass or weakened assertion was introduced. Evidence scripts/reports are under this directory; `candidate.patch` records the application/test diff.

## Fresh results

{chr(10).join(table)}

Additional gates: JavaScript **{js['pass']} passed, {js['fail']} failed, {js['skipped']} skipped** (`javascript-final.tap`); Vite production build **{extra['build-final']['modules_transformed']} modules** (`build-final.log`); shared modal fixture **64 states** (`portal-modals.log`). See exit files for gate acceptance. The complete PHP inventory is identical across the two consecutive runs and randomized seed **20261220**. Focused/full/repeated counts overlap and must not be summed as unique coverage. The method-level CSV contains every executed JUnit case, including red reproduction.

The full default suite includes real independent-process database concurrency cases, entrance-examination workflow/security, Cashier payment verification, ownership/role checks and PDF generation/download checks. PDF tests assert content type, `%PDF-` bytes and private/no-store headers. Offering/slot concurrency cases retain assertions that both workers reach lock wait before release; a simple sequential last-seat test is not substituted. Default-suite coverage by descriptive area: `{dict(grouped)}`. These are test classifications, not formal institutional requirement IDs.

The completed MariaDB diagnostic is deliberately retained as a FAIL: 1,000 tests / 17,681 assertions / one failure in PaymentTimestampMigrationTest, where information_schema returned the string `'NULL'` instead of SQL null. No assertion or financial migration was changed. The focused reproduction and all acceptance repetitions use the available MySQL 8.4.11 engine. The interrupted MariaDB repeat is not counted as a completed run. This is an environment/test-metadata disposition, not a claim that MariaDB passed qualification.

Authenticated automation is separate from standalone fixtures. `browser-authenticated.xml`, browser logs, `browser-evidence-index.json` and copied results/screenshots identify the actual executed scope. The PHP browser harness uses real HTTP middleware, synthetic accounts for all six roles and the isolated database. Its router checks the resolved dtc_testing identity before enabling production middleware behavior for request processing; this fixture configuration is not a deployment. It does not establish production, other-browser/device, manual assistive-technology or institutional acceptance. Raw axe warnings/incomplete observations retain their manual-review limits.

The original 13-case browser suite failed two cases (11 passed). The refund journey exceeded its five-minute watchdog without a browser error and passed a targeted retry (1 test, 24 assertions); the cause of the timeout was not established. The profile-photo crop dialog failed twice while the sandbox could not reach the application's existing Cropper CDN; the targeted network-enabled retry passed (1 test, 13 assertions). These retries do not turn the original suite into a clean run. The first retry selection matched no tests and is retained as an invalid attempt. CDN availability remains a runtime dependency.

Visual inspection of all six admission address screenshots found that the dark images show a white header with pale navigation text. That address fixture toggles the body class without the document-element class, so it does not establish whether the same contrast occurs through the actual theme control. Full-shell dark-theme verification remains open; the layout assertions alone do not establish visual acceptance.

Fresh browser result-array counts (states/checks may overlap and are not additional PHPUnit cases):

{browser_counts}

## Database and environment controls

PHPUnit forces MySQL driver/loopback/database `dtc_testing` and clears DATABASE_URL. Tests guard the resolved database before destructive work; browser/concurrency workers retain their guards. Suites ran sequentially. Fresh verification executed **{statistics['migrations']} migrations**, producing **{statistics['tables']} tables**, **{statistics['columns']} columns**, **{statistics['referential_rules']} foreign-key constraints** ({statistics['foreign_keys']} participating column rows) and **{statistics['indexes']} index-column entries**. No application migration was added or run against operational data. `schema.json` and `PHYSICAL-ERD.mmd` describe the freshly migrated testing schema, not operational records.

System metadata reads use information_schema, as required for lock-wait proof and schema export. `TestDatabaseGuardTest` deliberately switches to information_schema to verify that the destructive-query guard rejects the attempted DROP, then restores dtc_testing; this is not a fixture operation on another application database.

Initial database connections were refused and two admission attempts were stopped before assertions; their logs are retained as environment attempts. An initial database server startup resolved the XAMPP default data directory before explicit isolation was verified; it was stopped before any test/migration, and restarted with `--no-defaults` plus an explicit workspace datadir. The first isolated engine was MariaDB 10.4.32; its diagnostic metadata failure led to final qualification on existing MySQL 8.4.11 binaries with a separate new workspace datadir. Both instances were bound to loopback, and the MariaDB test instance was stopped before MySQL qualification. No Windows/Linux or other-engine equivalence is claimed. A read-only process check confirmed the remaining PHP processes belonged to the user's development server; they were preserved. The initial JavaScript helper attempted its configured settings read while the database was unavailable. A preliminary 112-case pass on dtc_testing overlapped the focused PHP run; it is retained separately, and the final JavaScript gate ran serially after the PHP/database gates with PHPUnit's testing configuration. Restricted Vite/esbuild directory access failed, and the approved unrestricted retry passed. Prior failed attempts are not reported as application failures or gate passes.

The final isolated MySQL fixture uses the existing local harness settings: binary logging disabled, 64 MiB buffer pool and redo capacity, and 30 maximum connections. Strict SQL mode, `innodb_flush_log_at_trx_commit=1` and `sync_binlog=1` remain enabled; `schema.json` records the resolved settings. An earlier incomplete default-binary-log run was stopped before these final repetitions. A restart attempted before shutdown completed failed to open `ibdata1`; after confirmed shutdown, startup succeeded without data repair. The first schema-helper connection failure misleadingly returned process exit 0 through Laravel's console exception handling; that attempt is retained as failed, and the helper now fails closed and records explicit migration exit status. The successful fresh schema export was independently checked before the final runner started. Windows script execution policy also rejected a direct script invocation before any suite started; the runner was then invoked with a process-scoped policy bypass for the reviewed evidence script.

## Evidence and limits

`FINAL-SYSTEM-BASELINE.json` records actual identity/runtime/results; `REGRESSION-TEST-MATRIX.csv` records per-method outcomes; `FAILURE-CLOSURE-REGISTER.csv` closes only independently verified admission failures and retains inherited findings. `CAPSTONE-MANUSCRIPT-ALIGNMENT.md` supplies implementation/methodology/BPMN/architecture/requirements guidance and the historical evaluation boundary. The original Word manuscript was not edited or supplied for final text/figure reconciliation.

`SHA256SUMS.txt` hashes the evidence files. `DTC_EMS_Final_Freeze_Evidence.zip` packages this directory, excluding itself and hash sidecars; its external `.sha256` verifies the archive without a circular manifest. No database files, credentials, session stores or operational dumps are included. Browser server/session/activation-link logs are excluded from the copied browser artifacts.

Remaining limits: retained local P1 security/audit/recovery findings; institutional MFA/recovery decision; operational historical-data reconciliation; deployment qualification; manual accessibility, formal UAT, recovery drills and representative load acceptance. MariaDB qualification failed as detailed above. No October survey result is attributed to this December candidate. See `SYSTEM-FREEZE-ASSESSMENT.md` for the explicit decision.
'''
(out / 'FINAL-REGRESSION-REPORT.md').write_text(report, encoding='utf-8')
assessment = f'''# System freeze assessment — local DTC EMS

**NO-GO — local system freeze is not approved.**

The admission correction is {'verified by the completed automated gates' if qualified else 'implemented, but automated qualification has failures'}. The five reported failures have individual red/green entries. The tested build is the uncommitted patch on `{commit}`, not a newly released commit.

## Decision gates

| Gate | Result |
|---|---|
| Admission HTTP 200, complete submission and address/education regressions | See focused and browser results in final report |
| Two consecutive complete PHP suites and randomized stability | {'PASS' if all(s['exit_code'] == 0 for s in summaries if s['gate'] in ('phpunit-full-1', 'phpunit-full-2', 'phpunit-random')) else 'FAIL'}; same test inventory; seed 20261220 |
| JavaScript, build, fresh migrations and shared modal fixtures | See recorded exit files and final report |
| Authenticated six-role, admission, exam, Cashier, accessibility/responsive browser journeys | {next(s['result'] for s in summaries if s['gate'] == 'browser-authenticated')}; exact scope and evidence retained |
| Unresolved local security/recovery findings | OPEN; previous register does not authorize closure |
| MySQL 8.4 environment and corrected candidate identity | Windows MySQL 8.4.11; working candidate identified by patch and source hashes; no commit/tag created |
| Institutional acceptance/production approval | Not granted; separate from local technical scope |

The existing findings register retains SEC-03 (security headers), SEC-04 (logging layers), SEC-07 (security audit coverage), REC-01 (consistent complete recovery backup) and DATA-01 (historical collection dates), among other findings. This admission-only change does not resolve them. Their previous P1 status and incomplete qualification prevent an unconditional freeze claim; this assessment does not invent a new reproduction or silently accept them. SEC-02 remains an institutional MFA/recovery policy/provider decision, not a reason to invent policy in code.

## Required closure

Resolve and qualify the retained local findings against a defined scope, or obtain explicit scope/limitation decisions from the responsible user; then reassess the candidate using fresh gates. If specific noncritical limits remain and are explicitly accepted, **CONDITIONAL GO** may be appropriate. **GO** requires every required local gate to pass with no unresolved critical defect in that scope. Neither classification implies institutional acceptance, production deployment approval or formal UAT. The MariaDB metadata assertion remains a failed diagnostic; MySQL results must not be relabelled as MariaDB acceptance.

No deploy, push, release tag, operational migration, destructive seeder or original payment/data repair was performed. No new migration or dependency command is required to use the view correction. All destructive fixture/migration work was restricted to dtc_testing; the isolated data files remain under ignored `tmp/final-freeze-db` and `tmp/final-freeze-mysql84` without deletion.
'''
(out / 'SYSTEM-FREEZE-ASSESSMENT.md').write_text(assessment, encoding='utf-8')
write_json('gate-summary.json', {'runs': summaries, 'additional': extra, 'schema': statistics, 'complete_inventories_equal': stability})

# Verify the reports preserve numeric evidence before the checksum manifest is sealed.
assert f"{full['tests']}" in report and len(closures) >= 5
assert all((out / name).exists() for name in ['FINAL-REGRESSION-REPORT.md', 'SYSTEM-FREEZE-ASSESSMENT.md', 'REGRESSION-TEST-MATRIX.csv', 'FAILURE-CLOSURE-REGISTER.csv', 'FINAL-SYSTEM-BASELINE.json', 'CAPSTONE-MANUSCRIPT-ALIGNMENT.md'])
excluded = {'SHA256SUMS.txt', 'DTC_EMS_Final_Freeze_Evidence.zip', 'DTC_EMS_Final_Freeze_Evidence.zip.sha256'}
files = sorted(p for p in out.rglob('*') if p.is_file() and p.name not in excluded and '__pycache__' not in p.parts)
(out / 'SHA256SUMS.txt').write_text(''.join(f'{sha(p)}  {p.relative_to(out).as_posix()}\n' for p in files), encoding='utf-8')
package = out / 'DTC_EMS_Final_Freeze_Evidence.zip'
with zipfile.ZipFile(package, 'w', compression=zipfile.ZIP_DEFLATED, compresslevel=6) as archive_out:
    for path in files + [out / 'SHA256SUMS.txt']:
        archive_out.write(path, path.relative_to(out).as_posix())
(out / 'DTC_EMS_Final_Freeze_Evidence.zip.sha256').write_text(f'{sha(package)}  {package.name}\n', encoding='utf-8')
with zipfile.ZipFile(package) as completed:
    assert completed.testzip() is None
    for line in completed.read('SHA256SUMS.txt').decode().splitlines():
        digest, name = line.split('  ', 1)
        assert hashlib.sha256(completed.read(name)).hexdigest() == digest, name
print(json.dumps({'automated_gates_pass': qualified, 'verdict': 'NO-GO', 'package': str(package), 'evidence_files': len(files), 'matrix_rows': len(rows)}, indent=2))
