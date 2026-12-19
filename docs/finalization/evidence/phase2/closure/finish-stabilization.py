"""Retain prior reports and publish the stopped Batch 0 gate disposition."""
from collections import Counter
from datetime import datetime, timezone
import hashlib
import json
from pathlib import Path
import re
import shutil
import subprocess
import xml.etree.ElementTree as ET

out = Path(__file__).resolve().parent
root = out.parents[4]
docs = root/'docs/finalization'
checkpoint = json.loads((out/'stabilization-checkpoint.json').read_text())
changed = [
    'tests/Feature/EnrollmentReplacementConcurrencyTest.php',
    'tests/Feature/EnrollmentTransitionConcurrencyTest.php',
    'tests/Support/enrollment-replacement-worker.php',
    'tests/Support/enrollment-transition-worker.php',
    'tests/Support/browser-testing-router.php',
    'tests/browser/EntranceExaminationBrowserTest.php',
    'tests/browser/entrance-examination.cjs',
]
new = ['tests/Support/ConcurrencyTrace.php','tests/Support/BrowserSessionTrace.php']
def sha(path):
    with path.open('rb') as stream:
        return hashlib.file_digest(stream,'sha256').hexdigest()
def write(name, value):
    (out/name).write_text(json.dumps(value,indent=2),encoding='utf-8')
def git(*args):
    return subprocess.check_output(['git',*args],cwd=root,text=True).rstrip('\r\n')

# Preserve the immediate pre-stabilization versions, without replacing earlier snapshots.
backup = out/'stabilization-originals/docs/finalization'
backup.mkdir(parents=True,exist_ok=True)
for name, expected in checkpoint['prior_report_hashes'].items():
    name = Path(name).name
    target = backup/name
    if not target.exists():
        assert sha(docs/name) == expected, name
        shutil.copyfile(docs/name,target)

labels = ['stabilization-predecessors','stabilization-targeted',
          'stabilization-browser-1','stabilization-browser-2',
          'stabilization-javascript','stabilization-build','stabilization-build-permitted']
runs = []
for label in labels:
    record = json.loads((out/(label+'.json')).read_text())
    junit = out/(label+'-junit.xml')
    counts = {}
    if junit.exists():
        suites = ET.parse(junit).getroot()
        suite = suites if suites.tag == 'testsuite' else suites.find('testsuite')
        counts = {key:int(suite.get(key,0)) for key in ['tests','assertions','failures','errors','skipped']}
        record['junit_counts'] = counts
        event_path = out/(label+'-events.txt')
        if event_path.exists():
            event_text = event_path.read_text(encoding='utf-8',errors='replace')
            record['event_issue_counts'] = {name:sum(token in line for line in event_text.splitlines())
                for name, token in [('warnings','Warning Triggered'),('risky','Test Considered Risky'),
                                    ('incomplete','Test Marked Incomplete'),('skipped','Test Skipped')]}
        else:
            record['event_issue_counts'] = 'Not separately exported for predecessor diagnostic; native log retained.'
    log = (out/(label+'.txt')).read_text(encoding='utf-8',errors='replace')
    record['phpunit_memory'] = re.findall(r'Memory: ([^\r\n]+)',log)
    if 'javascript' in label:
        record['javascript_counts'] = {'tests':112,'passed':112,'failures':0,'skipped':0,'todo':0,'cancelled':0}
    record['warning_risky_incomplete_status'] = ('Zero: strict fail-on-warning/risky/skipped/incomplete enabled and exit 0.'
        if junit.exists() and record['status']=='PASS' and '--fail-on-warning' in record['command'] else
        'Inspect retained PHPUnit event stream and log; failing execution is not accepted.' if junit.exists() else
        'PHPUnit counters not applicable; inspect native log.')
    samples = record.get('samples',[])
    record['resources_summary'] = {
        'minimum_available_mib':min((s['available_physical_mib'] for s in samples if 'available_physical_mib' in s),default=None),
        'maximum_memory_load_percent':max((s['memory_load_percent'] for s in samples if 'memory_load_percent' in s),default=None),
        'maximum_sampled_cpu_percent':max((s['host_cpu_percent_since_previous_sample'] for s in samples
                                         if s.get('host_cpu_percent_since_previous_sample') is not None),default=None)}
    runs.append(record)

session_path = out/'browser-artifacts/stabilization-browser-2/session-events.jsonl'
events = [json.loads(line) for line in session_path.read_text().splitlines()]
post = [e for e in events if e['method']=='POST' and e['path']=='staff/entrance-examinations/sessions'
        and e['phase']=='before-session-save'][-1]
following = [e for e in events if e['time']>post['time'] and e['session_hash']==post['session_hash']]
poll = next(e for e in following if e['path']=='notifications/poll' and e['phase']=='before-session-save')
page = next(e for e in following if e['path']=='staff/entrance-examinations' and e['phase']=='after-session-read')
assert post['errors_present'] and poll['errors_present'] and not page['errors_present']
assert post['old_input_present'] and poll['old_input_present'] and not page['old_input_present']
assert post['time'] < poll['time'] < page['time']
write('stabilization-browser-cause.json',{
    'finding':'REL-03','classification':'Confirmed application defect; mandatory original browser gate blocked.',
    'failure':'Original JS line 271: validation panel absent after invalid past-date session submission.',
    'ordered_session_events':[post,poll,page],
    'timestamps_utc':[datetime.fromtimestamp(e['time'],timezone.utc).isoformat() for e in [post,poll,page]],
    'historical_limit':'Same failure signature reproduced with causally complete current trace; exact earlier untraced interleaving remains unprovable.',
    'disposition':'Stop gate sequence. No browser-3 or full/random reruns. Request narrow REL-03 roadmap exception; do not suppress polling.'})

write('stabilization-results.json',{
    'verdict':'NO-GO','date_utc':datetime.now(timezone.utc).isoformat(),'runs':runs,
    'not_executed':['Third original browser journey','Two consecutive full PHPUnit runs','Seeded randomized full PHPUnit'],
    'reason':'Original browser run 2 failed due to confirmed REL-03; stop-on-failure respected.',
    'seed_planned':20261216,'seed_executed':None,
    'predecessor_limit':'49-case diagnostic overlaps harness editing; not a qualified stable-candidate regression gate.',
    'axe':'Not rescanned: no application markup, CSS, JS or accessibility behavior changed; prior 12 exports retained.'})

rows = []
for r in runs:
    c = r.get('junit_counts',{})
    counts = f"{c.get('tests')} / {c.get('assertions')}; F{c.get('failures')} E{c.get('errors')} S{c.get('skipped')}" if c else ('112 / N/A; F0 S0' if 'javascript' in r['label'] else 'N/A')
    resource = r['resources_summary']
    measured = (f"{resource['minimum_available_mib']} MiB / {resource['maximum_sampled_cpu_percent']}%"
                if resource['minimum_available_mib'] is not None else 'Not sampled')
    rows.append(f"| `{r['label']}` | {r['status']} | {counts} | {r.get('duration_seconds','see raw log')}s | {measured} |")

section = '''## Final regression stabilization — 16 December 2026

**Current recommendation: NO-GO.** This section supersedes earlier current-status summaries below; earlier results remain historical evidence. Batch 1 has not begun. All 29 application findings retain their IDs/priorities (14 P1, 13 P2, 2 P3). Production approval remains withheld.

The original examination journey passed once (140 checks, 11 PHP assertions), then failed on run 2 (7 PHP assertions; missing validation panel at `tests/browser/entrance-examination.cjs:271`). The new passive session trace proves **REL-03** consumed validation feedback: invalid past-date POST saved `errors` and `_old_input`; the same-session notification poll read them next; the redirected staff page then read neither. The application ages flash data when each web request saves its session. A DOM wait cannot restore data already removed by the server. Polling stayed enabled; assertions, authentication, CSRF, idle controls, business invariants and worker deadlines were retained.

The gate sequence stopped at that failure. Browser run 3, both complete PHPUnit runs and the seeded randomized run were **NOT EXECUTED**, rather than silently retried. The last complete PHPUnit result remains the historical failed 958-test / 14,098-assertion run. No current complete-suite acceptance is claimed. The earlier untraced browser failure has the same missing-panel signature; its exact historical request order cannot be recovered. The current reproduction establishes this cause for run 2, not retroactive certainty for every prior failure.

### Executed verification

| Execution | Result | Tests / assertions; failures, errors, skips | Elapsed | Minimum free RAM / peak sampled host CPU |
| --- | --- | --- | --- | --- |
'''+ '\n'.join(rows)+'''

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

'''
report = docs/'regression-verification-report.md'
original = (backup/report.name).read_text(encoding='utf-8')
title, body = original.split('\n',1)
report.write_text(title+'\n\n'+section+'## Prior closure evidence (retained)\n'+body,encoding='utf-8')
for name in ['implementation-progress.md','change-log.md','remaining-findings.md','regression-test-matrix.md',
             'master-audit-report.md','production-readiness-checklist.md']:
    original = (backup/name).read_text(encoding='utf-8')
    title, body = original.split('\n',1)
    update = '''
## Final stabilization update — 16 December 2026

**NO-GO; production approval withheld.** Targeted five-case PHPUnit: 5/119 PASS. Predecessor diagnostic: 49/711 PASS (not a stable-candidate gate). Original browser run 1: 140 checks / 11 PHP assertions PASS; run 2: FAIL, 7 PHP assertions. Passive tracing proves REL-03 consumes validation errors/old input before the examination redirect. The gate sequence stopped; third browser, two full suites and randomized full suite were not executed. Historical four worker failure root causes remain unresolved; historical filter failure overlapped confirmed standby and returned inactivity expiry. Current JavaScript: 112 PASS. Production build: PASS after diagnosed sandbox resolution denial; both attempts retained.

Only test-harness synchronization, passive tracing and audit documentation changed; no application correction or Batch 1 work. All 29 application findings and priorities remain open. Proposed review: separately authorize bringing only REL-03 from Batch 2 forward as a prerequisite to closure; no scope change has been applied. Prior completed axe/dependency verification remains retained. Manual accessibility, staging, recovery and UAT remain unperformed.

See the [current detailed regression report](regression-verification-report.md) for exact root-cause limits, commands, results, preservation and proposed acceptance criteria. Older results below are retained historical evidence and do not supersede this update.

'''
    (docs/name).write_text(title+'\n'+update+'## Prior closure evidence (retained)\n'+body,encoding='utf-8')

actual_changes, unexpected = [], []
updated_reports = ['regression-verification-report.md','implementation-progress.md','change-log.md',
                   'remaining-findings.md','regression-test-matrix.md','master-audit-report.md',
                   'production-readiness-checklist.md']
allowed_changes = changed + ['docs/finalization/'+name for name in updated_reports]
for item in checkpoint['files']:
    p = root/item['path']
    if not p.is_file() or sha(p) != item['sha256']:
        actual_changes.append(item['path'])
        if item['path'] not in allowed_changes:
            unexpected.append(item['path'])
assert not unexpected, unexpected
assert set(changed).issubset(actual_changes), actual_changes
assert git('branch','--show-current') == checkpoint['branch']
assert git('rev-parse','HEAD') == checkpoint['commit']
assert all(sha(root/p)==digest for p,digest in checkpoint['lockfiles'].items())
status = git('status','--short').splitlines()
before = set(checkpoint['status'])
removed = before-set(status)
added = set(status)-before
expected_added = {' M '+p for p in changed if not any(line[3:]==p for line in before)} | {'?? '+p for p in new}
assert not removed and added == expected_added, (removed,added,expected_added)
old_manifest = json.loads((out/'file-manifest.json').read_text())
for item in old_manifest['evidence_files']:
    assert sha(root/item['path']) == item['sha256'], item['path']
assertion_counts = {}
for name in changed:
    original = out/'stabilization-originals'/name
    if not original.exists():
        continue
    def assertions(path):
        return Counter(line.strip() for line in path.read_text(encoding='utf-8').splitlines()
                       if re.search(r'\bassert\.|\bexpect\(|\$this->assert',line))
    assert assertions(original) == assertions(root/name), name
    assertion_counts[name] = sum(assertions(original).values())
write('stabilization-preservation.json',{
    'pass':True,'branch':checkpoint['branch'],'commit':checkpoint['commit'],
    'captured_files_accounted_for':len(checkpoint['files']),'byte_identical':len(checkpoint['files'])-len(actual_changes),
    'authorized_test_harness_differences':changed,'updated_reports':updated_reports,
    'all_authorized_captured_differences':actual_changes,'new_test_helpers':new,
    'unexpected_captured_changes':unexpected,'manifests_and_locks_unchanged':True,
    'status_before':checkpoint['status'],'status_after':status,'added_status_entries':sorted(added),
    'removed_status_entries':sorted(removed),'operational_database':'Not modified; all test operations guarded to actual dtc_testing.',
    'prior_evidence_files_byte_verified':len(old_manifest['evidence_files']),
    'original_assertion_line_counts_preserved':assertion_counts,
    'prior_evidence_manifest_retained':sha(out/'file-manifest.json')})

def finding_ids(path):
    return dict(re.findall(r'^\| ([A-Z][A-Z0-9]*-\d+) \| (P[0-3]) \|',path.read_text(encoding='utf-8'),re.M))
assert finding_ids(docs/'remaining-findings.md') == finding_ids(backup/'remaining-findings.md')
assert Counter(finding_ids(docs/'remaining-findings.md').values()) == {'P1':14,'P2':13,'P3':2}
missing = []
for p in docs.glob('*.md'):
    for target in re.findall(r'\[[^\]]*\]\(([^)]+)\)',p.read_text(encoding='utf-8')):
        if re.match(r'^[a-zA-Z][\w+.-]*:',target) or target.startswith('#'): continue
        target = target.split('#',1)[0].strip('<>')
        if target and not (p.parent/target).exists() and not target.endswith('stabilization-manifest.json'):
            missing.append((p.name,target))
assert not missing, missing
# New browser artifact file digests are retained separately per execution.
artifact_count = 0
for record in runs:
    archive = record.get('browser_artifacts',{})
    for item in archive.get('files',[]):
        assert sha(Path(archive['archived_directory'])/item['file']) == item['sha256']
        artifact_count += 1
def viewport_ids(path):
    return {(row['surface'],row['theme'],row['width']) for row in json.loads(path.read_text())}
original_ids = viewport_ids(out/'browser-artifacts/journey-traced/results.json')
current_ids = viewport_ids(out/'browser-artifacts/stabilization-browser-1/results.json')
assert original_ids == current_ids and len(current_ids) == 140
write('stabilization-validation.json',{'pass':True,'reports':14,'broken_links':missing,
    'finding_ids_priorities_unchanged':True,'new_browser_artifacts_hash_verified':artifact_count,
    'prior_evidence_files_byte_verified':len(old_manifest['evidence_files']),
    'original_assertions_preserved':assertion_counts,
    'original_browser_viewport_ids_preserved':len(current_ids),
    'screenshots_inspected':['browser-artifacts/stabilization-browser-1/staff-session-empty-light-320.png',
                             'browser-artifacts/stabilization-browser-1/staff-session-empty-dark-1440.png'],
    'visual_scope':'Real authenticated isolated HTTP fixture using production middleware and full shell; no cross-role or manual accessibility acceptance.'})
files = list(out.rglob('stabilization*')) + list((out/'browser-artifacts').glob('stabilization-browser-*/*'))
files += [root/p for p in changed+new] + list(docs.glob('*.md'))
files += list((out/'stabilization-originals').rglob('*'))
entries = [{'path':p.relative_to(root).as_posix(),'bytes':p.stat().st_size,'sha256':sha(p)}
           for p in sorted(set(files)) if p.is_file() and p.name!='stabilization-manifest.json']
write('stabilization-manifest.json',{'files':entries,'scope':'Current stabilization evidence, sources and reports; prior file-manifest.json retained unchanged.'})
print(json.dumps({'verdict':'NO-GO','preserved':len(checkpoint['files']),
    'authorized_existing_test_changes':len(changed),'new_test_helpers':len(new),
    'new_browser_artifacts_verified':artifact_count,'manifest_files':len(entries)},indent=2))
