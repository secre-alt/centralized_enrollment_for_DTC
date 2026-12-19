"""Publish REL-03 evidence and account for every pre-existing source/evidence file."""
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
checkpoint = json.loads((out/'rel03-checkpoint.json').read_text())
reports = ['implementation-progress.md','change-log.md','regression-verification-report.md',
           'remaining-findings.md','regression-test-matrix.md','master-audit-report.md',
           'production-readiness-checklist.md','implementation-plan.md','ui-ux-audit.md','security-audit.md']
source_changes = ['app/Http/Kernel.php','app/Exceptions/Handler.php','app/Http/Middleware/EnforceAccountSession.php']
new_sources = ['app/Http/Middleware/StartSession.php','tests/Unit/NotificationPollingSessionTest.php',
               'tests/Feature/NotificationFeedbackSessionTest.php']
def sha(p):
    with p.open('rb') as f:
        return hashlib.file_digest(f,'sha256').hexdigest()
def write(name, data):
    (out/name).write_text(json.dumps(data,indent=2),encoding='utf-8')
def git(*args):
    return subprocess.check_output(['git',*args],cwd=root,text=True).rstrip('\r\n')

runs = []
for p in out.glob('rel03-*.json'):
    record = json.loads(p.read_text())
    if not isinstance(record,dict) or 'command' not in record or 'label' not in record:
        continue
    if record['status']=='RUNNING' and record['label']=='rel03-full-2':
        record = dict(record, status='INCOMPLETE', interruption_record='rel03-interruption.json')
    else:
        assert record['status'] != 'RUNNING', p.name
    label = record['label']
    if label=='rel03-remember-red':
        record['evidence_validity']='INVALID authentication diagnostic: JSON test did not transmit cookies; superseded by credentialed red/green proofs.'
    elif label=='rel03-final-full-1':
        record['evidence_validity']='Preliminary 975-case candidate before the final remember-cookie correction; not a final qualification gate.'
    elif label=='rel03-full-1':
        record['evidence_validity']='Preliminary 974-case candidate before the legacy/remember corrections; not a final qualification gate.'
    junit = out/(label+'-junit.xml')
    if junit.exists() and junit.stat().st_size:
        try:
            top = ET.parse(junit).getroot()
        except ET.ParseError:
            assert record['status']=='INCOMPLETE', label
            top = None
    else:
        top = None
    if top is not None:
        suite = top if top.tag=='testsuite' else top.find('testsuite')
        record['counts'] = {k:int(suite.get(k,0)) for k in ['tests','assertions','failures','errors','skipped']}
    log = (out/(label+'.txt')).read_text(encoding='utf-8',errors='replace')
    record['native_phpunit_time_memory'] = re.findall(r'Time: ([^\r\n]+)',log)
    events = out/(label+'-events.txt')
    if events.exists():
        text = events.read_text(encoding='utf-8',errors='replace')
        headers = [line.split(' (',1)[0] for line in text.splitlines()]
        record['issue_events'] = {key:sum(value in line for line in headers) for key,value in [
            ('warnings','Warning'),('risky','Test Considered Risky'),
            ('incomplete','Test Marked Incomplete'),('skipped','Test Skipped'),
            ('deprecations','Deprecation'),('notices','Notice')]}
    else:
        record['issue_events'] = 'See native log; separate event stream not requested for this diagnostic.'
    if label.endswith('-javascript'):
        record['node_counts'] = {key:int(re.search(r'\b'+key+r' (\d+)',log).group(1))
                                 for key in ['tests','pass','fail','skipped','cancelled','todo']}
    record['resources'] = {
        'minimum_available_mib':min((s['available_physical_mib'] for s in record['samples']),default=None),
        'maximum_memory_load_percent':max((s['memory_load_percent'] for s in record['samples']),default=None),
        'maximum_sampled_cpu_percent':max((s['host_cpu_percent_since_previous_sample'] for s in record['samples']
                                         if s['host_cpu_percent_since_previous_sample'] is not None),default=None)}
    runs.append(record)
runs.sort(key=lambda r:r['start_utc'])
by_label = {r['label']:r for r in runs}
required = ['rel03-qualified-gate-a','rel03-qualified-http','rel03-qualified-browser-1','rel03-qualified-browser-2','rel03-qualified-browser-3',
            'rel03-qualified-full-1','rel03-qualified-full-2','rel03-qualified-random','rel03-qualified-javascript','rel03-qualified-build','rel03-qualified-roles']
missing = [name for name in required if name not in by_label]
failed = [name for name in required if name in by_label and by_label[name]['status']!='PASS']
qualified = not missing and not failed
closed = qualified
if qualified:
    expected = {'rel03-qualified-gate-a':77, 'rel03-qualified-http':1,
        'rel03-qualified-browser-1':1, 'rel03-qualified-browser-2':1, 'rel03-qualified-browser-3':1,
        'rel03-qualified-full-1':976, 'rel03-qualified-full-2':976, 'rel03-qualified-random':976,
        'rel03-qualified-roles':1}
    frozen = by_label[required[0]]['source_hashes_before']
    assert all(sha(root/path)==digest for path,digest in frozen.items()), 'Candidate changed after qualification.'
    for label in required:
        r = by_label[label]
        assert r['exit_code']==0 and r['candidate_unchanged_during_execution'] and r['uninterrupted_sampling'], label
        assert r['source_hashes_before']==frozen==r['source_hashes_after'], label
        if label in expected:
            assert r['counts']['tests']==expected[label], (label,r['counts'])
            assert not any(r['counts'][key] for key in ['failures','errors','skipped']), label
    assert by_label['rel03-qualified-javascript']['node_counts']['tests']==112
    assert by_label['rel03-qualified-javascript']['node_counts']['pass']==112
    for previous, following in zip(required,required[1:]):
        assert by_label[previous]['end_utc'] <= by_label[following]['start_utc'], (previous,following)

# Archive allowed HTTP artifacts only; never copy cookies, session bodies, credentials or raw request logs.
http_artifacts = []
latest = out/'rel03-qualified-latest-http.json'
if latest.exists():
    directory = Path(json.loads(latest.read_text())['directory'])
    assert directory.parent.resolve() == (root/'storage/framework/testing').resolve()
    destination = out/'browser-artifacts/rel03-qualified-http'
    destination.mkdir(exist_ok=True)
    allowed = {'session-events.jsonl','probe-results.json','database-proof.json','browser.out','browser.err'}
    for p in directory.iterdir():
        if p.is_file() and (p.name in allowed or p.suffix=='.png'):
            target = destination/p.name
            if target.exists():
                assert sha(p)==sha(target), p
            else:
                shutil.copyfile(p,target)
            http_artifacts.append({'path':target.relative_to(root).as_posix(),'sha256':sha(target)})
    if qualified:
        proof = json.loads((destination/'probe-results.json').read_text())
        assert len(proof['scenarios'])==15 and proof['console']==[]
        assert proof['remember_me']=={'background_status':401,'foreground_status':200,
            'established_poll_status':200,'remember_cookie_retained':True}

role_verification = None
if qualified:
    role_path = out/'browser-artifacts/rel03-qualified-roles/role-pages-results.json'
    role_proof = json.loads(role_path.read_text())
    assert len(role_proof['results'])==60 and role_proof['errors']==[]
    assert len({r['role'] for r in role_proof['results']})==6
    assert all(r['status']==200 and not r['overflow'] for r in role_proof['results'])
    assert {(r['role'],r['status']) for r in role_proof['boundaries']}=={
        ('guest',419),('student',403),('alumni',403),('new_applicant',403)}
    assert not [r for r in role_proof['requests'] if '127.0.0.1:' in r['url'] and not r.get('cancelled')]
    assert len(role_proof['consoleErrors'])==3
    assert all(r['role'] in ['student','alumni','new_applicant']
        and r['url'].endswith('/admin/users') and '403 (Forbidden)' in r['message']
        for r in role_proof['consoleErrors'])
    role_verification = {'checks':60,'roles':6,'boundaries':role_proof['boundaries'],
        'browser_errors':0,'unexpected_local_request_failures':0,
        'console_errors':role_proof['consoleErrors'],
        'console_error_disposition':'Three expected 403 resource errors from the explicit portal-to-staff boundary checks; no unexpected console error.',
        'cancelled_navigation_polls':sum(r.get('cancelled',False) for r in role_proof['requests']),
        'nonlocal_request_failures':[r for r in role_proof['requests'] if '127.0.0.1:' not in r['url']],
        'source':role_path.relative_to(root).as_posix()}

viewport_ids = []
for number in range(1,4):
    p = out/f'browser-artifacts/rel03-qualified-browser-{number}/results.json'
    if p.exists():
        rows = json.loads(p.read_text())
        ids = {(r['surface'],r['theme'],r['width']) for r in rows}
        original = json.loads((out/'browser-artifacts/journey-traced/results.json').read_text())
        assert ids=={(r['surface'],r['theme'],r['width']) for r in original} and len(ids)==140
        viewport_ids.append({'run':number,'original_ids_preserved':140})

allowed = source_changes+['docs/finalization/'+name for name in reports]
existing_differences = []
for item in checkpoint['all_source_files']:
    p = root/item['path']
    assert p.is_file(), item['path']
    if sha(p)!=item['sha256']:
        assert item['path'] in allowed, item['path']
        existing_differences.append(item['path'])
captured_differences = []
for item in checkpoint['files']:
    p = root/item['path']
    assert p.is_file(), item['path']
    if sha(p)!=item['sha256']:
        assert item['path'] in allowed, item['path']
        captured_differences.append(item['path'])
for item in checkpoint['prior_evidence_files']:
    assert sha(root/item['path'])==item['sha256'], item['path']
assert all(sha(root/p)==digest for p,digest in checkpoint['locks'].items())
assert git('branch','--show-current')==checkpoint['branch']
assert git('rev-parse','HEAD')==checkpoint['commit']
current_paths = {p for p in git('ls-files','--cached','--others','--exclude-standard').splitlines()
                 if (root/p).is_file() and not p.startswith('docs/finalization/evidence/')}
assert current_paths == {item['path'] for item in checkpoint['all_source_files']} | set(new_sources)
write('rel03-preservation.json',{
    'pass':True,'branch':checkpoint['branch'],'commit':checkpoint['commit'],
    'captured_files_accounted_for':len(checkpoint['files']),
    'captured_authorized_differences':captured_differences,
    'source_files_checked':len(checkpoint['all_source_files']),
    'all_authorized_existing_differences':existing_differences,'new_source_files':new_sources,
    'prior_evidence_files_byte_verified':len(checkpoint['prior_evidence_files']),
    'locks_manifests_phpunit_configuration_unchanged':True,
    'status_before':checkpoint['status'],'status_after':git('status','--short').splitlines()})

comparison = []
baseline = ET.parse(docs/'evidence/phpunit-clean-full-junit.xml').getroot()
def ids(tree):
    return {(c.get('classname'),c.get('name')) for c in tree.iter('testcase')}
baseline_ids = ids(baseline)
baseline_assertions = {(c.get('classname'),c.get('name')):int(c.get('assertions',0)) for c in baseline.iter('testcase')}
for label in ['rel03-qualified-full-1','rel03-qualified-full-2','rel03-qualified-random']:
    p = out/(label+'-junit.xml')
    if p.exists():
        tree = ET.parse(p).getroot()
        current = ids(tree)
        assert baseline_ids.issubset(current), label
        differences = []
        for case in tree.iter('testcase'):
            key = (case.get('classname'),case.get('name'))
            if key in baseline_assertions:
                delta = int(case.get('assertions',0))-baseline_assertions[key]
                if delta:
                    assert key[1]=='test_recovery_and_refund_confirmation_cannot_both_commit' and abs(delta)==3, (label,key,delta)
                    differences.append({'case':key,'assertion_delta':delta,
                        'reason':'Documented valid recovery/refund winner branch; payment immutability and exactly-one-commit assertions preserved.'})
        comparison.append({'run':label,'baseline_cases_retained':len(baseline_ids),
                           'added_case_ids':sorted(current-baseline_ids),'baseline_case_assertion_differences':differences})
write('rel03-results.json',{
    'date_utc':datetime.now(timezone.utc).isoformat(),'finding':'REL-03','priority_history':'P2',
    'branch':checkpoint['branch'],'commit':checkpoint['commit'],
    'environment_evidence':['rel03-qualified-runtime.json','rel03-runtime.json','rel03-host-runtime.json'],
    'phpunit_configuration_repository_path':'phpunit.xml',
    'application_files':source_changes+new_sources[:1],'new_regression_files':new_sources[1:],
    'updated_reports':['docs/finalization/'+name for name in reports],
    'remaining_open_findings':{'P1':14,'P2':12 if closed else 13,'P3':2},
    'finding_closed':closed,'mandatory_gate_status':'PASS' if qualified else 'INCOMPLETE / FAIL',
    'batch_0_recommendation':'NO-GO: four historical worker failure root causes remain unproven.',
    'production_approval':'WITHHELD','missing_executions':missing,'failed_qualified_executions':failed,
    'runs':runs,'browser_ids':viewport_ids,'baseline_comparison':comparison,
    'original_browser_identity_proof':'rel03-qualified-browser-proof.json',
    'visual_inspection_evidence':'rel03-qualified-visual-inspection.json',
    'http_artifacts':http_artifacts,'role_verification':role_verification,
    'historical_worker_disposition':'Unresolved independently; REL-03 is not their explanation.'})

table = ['| Execution | Status | Tests / assertions; failures, errors, skips | Wall seconds | Min free MiB / max CPU % |',
         '| --- | --- | --- | --- | --- |']
for r in runs:
    c = r.get('counts',{})
    counts = f"{c.get('tests')} / {c.get('assertions')}; F{c.get('failures')} E{c.get('errors')} S{c.get('skipped')}" if c else (
        str(r['node_counts']) if 'node_counts' in r else 'N/A')
    if r['label']=='rel03-remember-red':
        counts += '; INVALID cookie diagnostic'
    table.append(f"| `{r['label']}` | {r['status']} | {counts} | {r.get('duration_seconds')} | {r['resources']['minimum_available_mib']} / {r['resources']['maximum_sampled_cpu_percent']} |")
state = 'CLOSED after automated gates' if closed else 'IMPLEMENTED; qualification incomplete / open'
summary = f'''## Authorized REL-03 prerequisite — review result

**REL-03 (original P2): {state}. Batch 0 recommendation: NO-GO. Production approval withheld.** The user authorized only this prerequisite from Batch 2. No other corrective batch began. Four historical worker failures still have no proven underlying cause; current passing executions cannot explain them retroactively.

Verification recorded UTC {datetime.now(timezone.utc).isoformat()}, branch `{checkpoint['branch']}`, commit `{checkpoint['commit']}`, with the existing dirty working tree preserved. Native runs use PHP 8.4.28 / PHPUnit 12.5.45; refreshed runtime evidence records Laravel 13.44.1, Node 24.21.0 and npm 11.19.0. Real browser checks use Edge 159.0.4402.55. Database fixtures are explicitly guarded to disposable `dtc_testing`; exact environment records are [current runtime](evidence/phase2/closure/rel03-qualified-runtime.json) and [database/framework baseline](evidence/phase2/closure/rel03-runtime.json).

Affected roles: Admin and Registrar examination feedback; Cashier polling and pending feedback; Student, Alumni and New Applicant shared notification/session behavior. Guest requests remain unauthorized. Role checks are representative authenticated journeys, not institutional acceptance of every role workflow.

The root cause was ordinary Laravel session saving on background polling: it ages flash data, and an older poll can overwrite a later form's saved session or recreate a destroyed session. The route-scoped `App\\Http\\Middleware\\StartSession` retains normal session loading, garbage collection, downstream authentication/account/idle/CSRF controls, and optional session-blocking support. Only the two named polling routes omit save, previous-URL updates and session-cookie renewal. Other requests delegate to Laravel unchanged. Handler destruction on expiry/revocation remains active. `Handler::$dontFlash` also excludes `_token` and `token`, alongside the existing password fields, so this correction preserves permitted input without retaining those credentials.

Application inventory: `app/Http/Kernel.php` (one middleware registration), new `app/Http/Middleware/StartSession.php`, `app/Exceptions/Handler.php` (credential exclusions), and `app/Http/Middleware/EnforceAccountSession.php` (legacy-session expiry guard and matching comment). Regression inventory: new `tests/Unit/NotificationPollingSessionTest.php` and `tests/Feature/NotificationFeedbackSessionTest.php`. Original browser and worker assertions remain unchanged. No migration, dependency, deployment setting or operational-record change is required.

The selected architecture and rejected alternatives are in [architecture evidence](evidence/phase2/closure/rel03-architecture.md). Before-fix controlled session tests: 8 cases, 6 expected failures, demonstrating stale overwrite/resurrection and unwanted polling cookies. After-fix coverage includes 13 session cases plus 5 authenticated feature cases: successful examination persistence, rejected input with no records/events, validation/error/old-input retention, all feedback tones, normal one-navigation expiration, both poll names, cross-session privacy, storage expiry, invalidation and existing blocking. The legacy case first reproduced an unsafe successful poll; the final guard rejects stored authenticated polling sessions missing an inactivity marker through the existing expiry path. Ordinary login initializes its marker and foreground legacy initialization is unchanged. A credentialed remember-cookie probe also reproduced background authentication without an established session. Polling now resolves identity with the recaller temporarily absent; an established identity retains its cookie for normal logout cleanup. A request without a live login leaves the client remember cookie intact for foreground restoration. The permanent credentialed regression covers foreground restoration, subsequent normal polling and idle expiry with cookie deletion. The first JSON probe omitted cookie transmission and is explicitly invalid as evidence; the corrected probe returned 200 where 401 was required before this correction. The real HTTP proof exercises separate PHP processes sharing file sessions, held poll reads before form saves, one/three polls before redirect, slowed network, valid/failed/stale/blank examination actions and profile-language feedback. The [before/after comparison](evidence/phase2/closure/rel03-before-after.json) retains the same 15 scenarios with ten corrected feedback fields. Earlier harness construction and fixture errors are retained and separately diagnosed; they are not hidden or classified as application defects.

Earlier candidates passed three original journeys and complete 974-case and 975-case suites respectively. Those runs remain preliminary evidence, not qualification of the later remember-cookie correction. The 974-case candidate's second full suite stopped updating and its processes disappeared; `rel03-interruption.json` explicitly marks it INCOMPLETE without rewriting its raw RUNNING record. Last samples show 98% memory use and roughly 100 MiB available. Read-only Windows events show intervening standby transitions; the exact process-termination cause remains unproven. The later 975-case sequence was deliberately paused before its second full run to address the remember-cookie gap; that planned pause is not a failed or completed suite. Final qualification uses separate `rel03-qualified-*` labels. No incomplete run is counted as uninterrupted success.

{chr(10).join(table)}

Missing required executions: {', '.join(missing) or 'none'}. Failed required executions: {', '.join(failed) or 'none'}. Exact commands, environment, event issue counts, native PHPUnit memory/time, peak sampled resource limits and unchanged-candidate checks are in [results](evidence/phase2/closure/rel03-results.json). Assertion counts may differ by three for the documented valid recovery/refund winner branch; the baseline case IDs and business assertions must remain intact. Three original browser journeys are accepted only with all 140 original check identities in each run, enabled polling and separate artifacts.

Preservation accounts for all 2,529 captured files, all 2,536 starting source files and 430 prior evidence files; permitted differences are explicit in [preservation](evidence/phase2/closure/rel03-preservation.json). Existing entrance-examination UI and unrelated user changes remain intact. No UI markup/style changed, so no new axe conformance claim or unnecessary rescan is made. The retained 12 scans retain their original findings and manual-review limits.

Historical worker investigation: the original lock-wait and completion assertions failed, not a demonstrated seat/payment invariant. The original four failures precede the long standby affecting the filter request. Ready-file IDs, empty worker logs and prior host pressure do not establish a root cause. The worker scripts call academic services directly without notification HTTP/session polling; REL-03 cannot be their explanation. Controlled predecessor and current traced gates provide bounded isolation/locking evidence, not retrospective certainty. No worker deadline was widened, assertion removed or application logic changed outside REL-03.

Dependency order: this authorized prerequisite → Batch 0 closure review → original Batch 1 only after separate review. Batch 2 references REL-03's disposition and must not count or implement it twice. {'28 application findings remain open; REL-03 keeps its original P2 history.' if closed else 'All 29 application findings remain open pending qualified REL-03 acceptance.'}

Limitations: file and array session drivers are exercised; database/Redis/cookie handler bypass was evaluated from framework code but not runtime-qualified. Existing authenticated sessions retain their inactivity deadline; a stored legacy login missing its marker must sign in again if it polls before foreground initialization. No expiry control was weakened. Manual accessibility/assistive technology, institutional cross-browser acceptance, staging, recovery drills and UAT remain unperformed. Recommended next action: review this scoped correction and resolve the historical worker evidence gap; do not automatically start another batch.

'''
for name in reports:
    p = docs/name
    text = p.read_text(encoding='utf-8')
    start = '<!-- REL03-STATUS-START -->'
    end = '<!-- REL03-STATUS-END -->'
    assert start in text and end in text, name
    notes = {
        'implementation-progress.md':'The authorized correction and its 18 new regression cases are implemented. Only final-candidate qualified executions determine closure; preliminary and interrupted runs remain in the evidence ledger.',
        'change-log.md':'Changed four application files and added two regression files: Kernel registration, route-scoped StartSession, credential exclusions in Handler, and the legacy inactivity guard in EnforceAccountSession. No migration or deployment command is required.',
        'remaining-findings.md':('28 findings remain open: 14 P1, 12 P2 and 2 P3. REL-03 retains its P2 history as closed.' if closed else 'All 29 findings remain open: 14 P1, 13 P2 and 2 P3. REL-03 is implemented but qualification is incomplete.'),
        'regression-test-matrix.md':'Gate A covers the original five failures plus notification/authentication/examination and new session tests. Gate B retains all original 140 identities in each of three journeys. Gate C requires two consecutive full runs, one seeded random run, 112 JavaScript cases, a production build and 60 authenticated role/page/theme checks. Gate D compares every captured source and prior evidence hash.',
        'master-audit-report.md':'This is the sole application correction authorized ahead of Batch 0 closure. Its session race is distinct from the four historical academic-worker failures, whose cause remains unproven. No other finding or corrective batch is closed by passing REL-03 tests.',
        'production-readiness-checklist.md':'Production approval remains withheld. Current automated qualification does not replace manual accessibility, staging, recovery drills, cross-browser institutional acceptance or UAT. Batch 0 also retains the historical worker investigation blocker.',
        'implementation-plan.md':'Revised dependency order: authorized REL-03 prerequisite, Batch 0 closure review, then original Batch 1 only after review. Original Batch 2 must reference this correction without counting or implementing it twice. No subsequent batch begins automatically.',
        'ui-ux-audit.md':'Validation errors, permitted old input and success/warning/error feedback survive background polling while ordinary foreground navigation still consumes flash once. Existing examination UI, themes, layouts and original browser sources remain unchanged. This correction does not close existing contrast or other design findings.',
        'security-audit.md':'Polling remains authenticated and scoped to its recipient; it cannot restore remembered authentication or renew inactivity. Foreground remember restoration and expiry/logout cookie cleanup remain covered. Legacy stored logins without an idle marker use the existing expiry path. Validation excludes password fields, _token and token from automatic old input. File/array drivers are exercised; database/Redis/cookie-driver runtime qualification remains outstanding.'}
    replacement = summary if name=='regression-verification-report.md' else f'''## Authorized REL-03 prerequisite: review result

**REL-03 (original P2): {state}. Batch 0 recommendation: NO-GO. Production approval withheld.**

{notes[name]}

Root cause: ordinary session saves age flash and let an older poll overwrite newer form feedback. Only the two named polling routes now load without saving or renewing the session; foreground behavior and downstream security controls remain active. The remember-cookie and legacy idle-marker guards preserve expiration. No operational records, dependency lockfiles or entrance-examination UI files changed.

All 2,529 captured files are accounted for and all 430 prior evidence files remain byte-identical. Detailed commands, counts, failures, memory/time, browser artifacts, before/after proof and modified-file inventory: [regression report](regression-verification-report.md), [results](evidence/phase2/closure/rel03-results.json), [preservation](evidence/phase2/closure/rel03-preservation.json), [architecture](evidence/phase2/closure/rel03-architecture.md).

Four historical worker failure causes remain unproven independently of REL-03. Earlier sections below are historical evidence; this disposition supersedes their REL-03/open-count status. Review this correction and the remaining worker evidence gap before authorizing further work.

'''
    text = text[:text.index(start)+len(start)]+'\n'+replacement+text[text.index(end):]
    p.write_text(text,encoding='utf-8')

inventory = docs/'remaining-findings.md'
text = inventory.read_text(encoding='utf-8')
row = re.search(r'^\| REL-03 \| P2 \|.*$',text,re.M)
assert row
text = text[:row.start()]+('| REL-03 | P2 | Background notification poll consumes redirected success feedback | CLOSED — authorized prerequisite; original Batch 2 history retained |'
    if closed else '| REL-03 | P2 | Background notification poll consumes redirected success feedback | Authorized prerequisite implemented; acceptance open |')+text[row.end():]
inventory.write_text(text,encoding='utf-8')
if closed:
    roadmap = docs/'implementation-plan.md'
    text = roadmap.read_text(encoding='utf-8')
    text = re.sub(r'^(\| 2 — observed feedback and recovery defects \| )REL-03/UX-01/A11Y-01/A11Y-09\..*?(Separate authentication error intent)',
        r'\1UX-01/A11Y-01/A11Y-09 remain. REL-03 (original P2) was completed as the separately authorized prerequisite; retain its regression tests without repeating or counting its correction again. \2',
        text,count=1,flags=re.M)
    roadmap.write_text(text,encoding='utf-8')
findings = dict(re.findall(r'^\| ([A-Z][A-Z0-9]*-\d+) \| (P[0-3]) \|',inventory.read_text(encoding='utf-8'),re.M))
assert len(findings)==29 and Counter(findings.values())=={'P1':14,'P2':13,'P3':2}

broken = []
for p in docs.glob('*.md'):
    for target in re.findall(r'\[[^\]]*\]\(([^)]+)\)',p.read_text(encoding='utf-8')):
        if re.match(r'^[a-zA-Z][\w+.-]*:',target) or target.startswith('#'):
            continue
        target = target.split('#',1)[0].strip('<>')
        if target and not (p.parent/target).exists():
            broken.append((p.name,target))
assert not broken, broken
write('rel03-validation.json',{'pass':True,'broken_report_links':broken,
    'finding_ids_priorities_history_retained':True,'closed_finding': 'REL-03' if closed else None,
    'prior_evidence_files_hash_verified':430})
paths = list(out.glob('rel03-*')) + list(out.glob('Rel03*Test.php'))
for folder in out.glob('rel03-*'):
    if folder.is_dir():
        paths += list(folder.rglob('*'))
for directory in (out/'browser-artifacts').glob('rel03-*'):
    paths += list(directory.glob('*'))
paths += [root/p for p in source_changes+new_sources]+[docs/name for name in reports]
paths += list((out/'rel03-qualified-build').rglob('*'))
write('rel03-manifest.json',{'files':[{'path':p.relative_to(root).as_posix(),'bytes':p.stat().st_size,'sha256':sha(p)}
    for p in sorted(set(paths)) if p.is_file() and p.name!='rel03-manifest.json']})
print(json.dumps({'REL-03':state,'mandatory_gates_pass':qualified,'missing':missing,'failed':failed,
                  'Batch_0':'NO-GO','production':'WITHHELD'},indent=2))
