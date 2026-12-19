"""Make traceable inventories, never infer passing coverage from source matches."""
import csv
import json
import pathlib
import re

root = pathlib.Path(__file__).resolve().parents[4]
out = root / 'docs/finalization/evidence'
def read_json(name):
    content = (out / name).read_bytes()
    return json.loads(content.decode('utf-16' if content.startswith((b'\xff\xfe',b'\xfe\xff')) else 'utf-8-sig'))

tests = {p.relative_to(root).as_posix():p.read_text(encoding='utf-8-sig') for p in (root/'tests').rglob('*Test.php')}
with (out/'route-inventory.csv').open('w',newline='',encoding='utf-8') as stream:
    writer=csv.DictWriter(stream,fieldnames=['method','uri','name','middleware','action','source','source_line','test_source_references','verification'])
    writer.writeheader()
    for route in read_json('routes.json'):
        action=route.get('action',''); source=''; line=''; test_refs=[]
        if action.startswith('App\\') and '@' in action:
            cls,method=action.split('@',1)
            file=root/(cls.replace('App\\','app/',1).replace('\\','/')+'.php')
            source=file.relative_to(root).as_posix()
            if file.exists():
                content=file.read_text(encoding='utf-8-sig')
                match=re.search(r'function\s+'+re.escape(method)+r'\s*\(',content)
                if match: line=content[:match.start()].count('\n')+1
        if route.get('name'):
            test_refs=[name for name,content in tests.items() if "'"+route['name']+"'" in content or '"'+route['name']+'"' in content]
        writer.writerow({'method':route['method'],'uri':route['uri'],'name':route.get('name'),
                         'middleware':'; '.join(route.get('middleware',[])),'action':action,'source':source,'source_line':line,
                         'test_source_references':'; '.join(test_refs),'verification':'Registered route; test references are candidate traceability, not per-route passing evidence.'})

partial={
 'V1.1.2':'Blade escaping, selected raw-output sites and AdminLTE overrides reviewed; no exhaustive context proof.',
 'V1.2.1':'Blade/DOM text patterns and security tests; not all response contexts exercised.',
 'V1.2.4':'ORM/bound raw predicates inspected; dependency advisories still affect framework.',
 'V2.2.1':'Validation tests exist across workflows; see current PHPUnit results.',
 'V2.2.2':'Controller/service validation observed; not every endpoint manually exercised.',
 'V2.3.1':'Workflow state-transition tests; institutional acceptance pending.',
 'V2.3.3':'Transactions observed and rollback tests; deployed engine not tested.',
 'V2.3.4':'Real two-process lock-wait tests exist; see current JUnit outcomes.',
 'V2.4.1':'Login, recovery, application throttles; exhaustive abuse testing pending.',
 'V3.2.2':'DOM text paths and escaping reviewed; not an exhaustive DOM-XSS audit.',
 'V3.3.2':'Configured SameSite=Lax; production proxy/browser verification pending.',
 'V3.3.4':'Configured HttpOnly for sessions; production verification pending.',
 'V3.4.2':'CORS configuration inspected; deployed origin testing pending.',
 'V3.4.5':'Private admission response uses no-referrer; other capability routes need review.',
 'V3.5.1':'CSRF middleware plus security tests; all HTTP paths not tested.',
 'V5.1.1':'File validation/size documentation partly present; complete malicious-file handling specification not verified.',
 'V5.4.1':'Fixed/sanitized download filename patterns inspected; every download/header combination not tested.',
 'V6.2.1':'Shared default minimum 8; all account lifecycle paths not certified.',
 'V6.2.8':'TrimStrings excludes password fields; end-to-end all Unicode cases pending.',
 'V6.2.9':'Shared rule has no maximum; browser/input storage limits need explicit verification.',
 'V6.2.10':'No periodic password expiry observed; full lifecycle review pending.',
 'V6.3.1':'Identity/IP login rate limits observed; production durable cache verification pending.',
 'V6.4.1':'Random broker/activation tokens and expiry guards; lifecycle tests scoped.',
 'V6.4.3':'Password recovery implemented; stronger authentication absent.',
 'V7.2.1':'Session regeneration and account revocation observed; staging pending.',
 'V7.3.1':'Server inactivity deadline configured; exact criteria require staging verification.',
 'V7.4.1':'Logout invalidates session; scoped security regression evidence.',
 'V7.4.2':'Account token/status middleware revokes sessions; distributed topology pending.',
 'V8.2.1':'Role middleware and explicit ownership checks; no universal policy mapping.',
 'V8.3.1':'Server ownership/role checks and regression tests; exhaustive endpoint matrix pending.',
 'V13.4.2':'Local debug=false and production overlay; deployed effective settings unknown.',
 'V13.4.3':'Docker public root/Indexes restrictions and two live path denials; deployed server unknown.',
 'V16.2.5':'Application admission delivery sanitizes failures; Apache capability URLs remain in combined logs (SEC-04).',
 'V16.5.1':'Exception handler/debug=false reviewed; production faults not injected.',
 'V16.5.2':'Outbox retry/failure tests and offline navigation; complete outage recovery pending.',
 'V16.5.3':'Transactional validations and rollback tests; not every failure point injected.',
}
failed={
 'V3.3.3':'SEC-05: session name lacks __Host- prefix in repository configuration.',
 'V3.4.3':'SEC-03: CSP absent on sampled local responses and Docker proxy config.',
 'V3.4.4':'SEC-03: nosniff absent on sampled redirect responses; set on some exports only.',
 'V3.4.6':'SEC-03: frame-ancestors absent on sampled local responses.',
 'V3.5.3':'SEC-06: legacy GET notifications/{notification}/read changes read_at.',
 'V6.2.4':'SEC-02: shared password rule has no common-password blocklist.',
 'V6.2.12':'SEC-02: shared password rule has no breached-password screening.',
 'V6.3.3':'SEC-02: ordinary login uses password only; documented compensating-control rationale not found.',
 'V16.2.5':'SEC-04: Docker combined logs include capability path/query values; deployment incident not demonstrated.',
 'V16.3.1':'SEC-07: no structured successful/failed authentication audit mechanism found in application listeners/controller.',
 'V16.3.2':'SEC-07: role denials abort without an application security audit event; external collector coverage unknown.',
}
source=list(csv.DictReader((out/'asvs-5.0.0-source.csv').open(encoding='utf-8-sig')))
with (out/'asvs-level-2-matrix.csv').open('w',newline='',encoding='utf-8') as stream:
    writer=csv.writer(stream);writer.writerow(['requirement_id','level','chapter','section','status','evidence_or_next_step'])
    for req in source:
        if int(req['L'])>2:continue
        rid=req['req_id']; status='Not tested'; note='Read the pinned official requirement and verify applicability, then collect requirement-specific evidence. No conformance claimed.'
        if rid in partial:status='Partial verification';note=partial[rid]
        if rid in failed:status='Failed requirement (repository/local scope)';note=failed[rid]
        writer.writerow([rid,req['L'],req['chapter_name'],req['section_name'],status,note])

criteria={
 '1.1.1':'A','1.2.1':'A','1.2.2':'A','1.2.3':'A','1.2.4':'AA','1.2.5':'AA',
 '1.3.1':'A','1.3.2':'A','1.3.3':'A','1.3.4':'AA','1.3.5':'AA',
 '1.4.1':'A','1.4.2':'A','1.4.3':'AA','1.4.4':'AA','1.4.5':'AA','1.4.10':'AA','1.4.11':'AA','1.4.12':'AA','1.4.13':'AA',
 '2.1.1':'A','2.1.2':'A','2.1.4':'A','2.2.1':'A','2.2.2':'A','2.3.1':'A',
 '2.4.1':'A','2.4.2':'A','2.4.3':'A','2.4.4':'A','2.4.5':'AA','2.4.6':'AA','2.4.7':'AA','2.4.11':'AA',
 '2.5.1':'A','2.5.2':'A','2.5.3':'A','2.5.4':'A','2.5.7':'AA','2.5.8':'AA',
 '3.1.1':'A','3.1.2':'AA','3.2.1':'A','3.2.2':'A','3.2.3':'AA','3.2.4':'AA','3.2.6':'A',
 '3.3.1':'A','3.3.2':'A','3.3.3':'AA','3.3.4':'AA','3.3.7':'A','3.3.8':'AA','4.1.2':'A','4.1.3':'AA',
}
assert len(criteria)==55
with (out/'wcag-2.2-aa-matrix.csv').open('w',newline='',encoding='utf-8') as stream:
    writer=csv.writer(stream);writer.writerow(['criterion','level','status','evidence_or_next_step'])
    for sc,level in criteria.items():
        status='Not tested';note='Requires criterion-specific review across complete processes, assistive technology and deployed browsers.'
        if sc in ['1.1.1','1.3.1','1.3.5','1.4.10','2.1.1','2.1.2','2.4.1','2.4.2','2.4.3','2.4.4','2.4.6','2.4.7','2.4.11','2.5.3','2.5.8','3.1.1','3.3.1','3.3.2','4.1.2','4.1.3']:
            status='Partial verification';note='Automated axe/geometry or initial keyboard traversal only; see browser evidence. No whole-criterion pass.'
        if sc=='2.4.3':note='A11Y-09: mobile sign-in focus returns to body in eight width/theme cases; dialog Tab containment passes twelve. Full-process WCAG focus-order review remains incomplete.'
        if sc=='1.4.3':status='Failed requirement';note='A11Y-01/A11Y-05: error text 4.41:1 and authenticated muted text as low as 2.56:1 in observed states.'
        if sc in ['1.3.1','4.1.2']:status='Failed requirement';note='A11Y-03/A11Y-04: authenticated sidebar required-child/list semantics and compact action names fail in observed states.'
        if sc=='2.5.3':status='Failed requirement';note='A11Y-06: account-menu aria-label excludes visible user/name-role label at desktop width; decorative-avatar warning is a separate review candidate.'
        if sc=='2.5.8':status='Failed requirement';note='A11Y-07: shared profile password visibility controls measure 16x16px with insufficient neighboring-target spacing; avatar obstruction warnings require separate review.'
        if sc=='1.4.1':status='Failed requirement';note='A11Y-08: Admin Programs inline Timetables link has no non-color distinction and only 1.58:1 contrast with surrounding text.'
        writer.writerow([sc,level,status,note])
print('Wrote route inventory, 253 ASVS L1/L2 rows, and 55 WCAG A/AA rows.')
