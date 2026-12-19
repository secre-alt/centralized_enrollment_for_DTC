"""Qualify the final REL-03 candidate once, with sequential database gates and no retries."""
import json
import os
from pathlib import Path
import shutil
import subprocess
import sys

out = Path(__file__).resolve().parent
root = out.parents[4]
assert json.loads((out/'rel03-remember-expiry.json').read_text())['status']=='PASS'
base = ['php','vendor/phpunit/phpunit/phpunit','--no-coverage','--do-not-cache-result',
        '--fail-on-warning','--fail-on-risky','--fail-on-skipped','--fail-on-incomplete']

def command(label, args, environment=None):
    result = subprocess.run([sys.executable,str(out/'rel03-qualified-run.py'),label,*args],cwd=root,env=environment)
    if result.returncode:
        raise SystemExit(result.returncode)

def php(label, args, environment=None):
    command(label,base+args+['--log-junit',str(out/(label+'-junit.xml')),
                            '--log-events-text',str(out/(label+'-events.txt'))],environment)

target = ('NotificationPollingSessionTest|NotificationFeedbackSessionTest|NotificationSessionInactivityTest|'
          'NotificationExperienceTest|CashierNotificationPollingTest|AccountSessionSecurityTest|EntranceExamination|'
          'test_simultaneous_submissions_cannot_overbook_the_last_seat|test_manual_section_assignments_compete_for_one_seat|'
          'test_complete_block_assignments_compete_for_one_seat|test_duplicate_approval_commits_once_and_preserves_payment')
php('rel03-qualified-gate-a',['--filter',target])
environment = os.environ.copy()
environment['CLOSURE_MODE'] = 'poll'
php('rel03-qualified-http',['docs/finalization/evidence/phase2/closure/Rel03QualifiedHttpTest.php'],environment)
for number in range(1,4):
    php('rel03-qualified-browser-'+str(number),['tests/browser/EntranceExaminationBrowserTest.php'])
for number in range(1,3):
    php('rel03-qualified-full-'+str(number),[])
php('rel03-qualified-random',['--order-by=random','--random-order-seed=20261216'])
command('rel03-qualified-javascript',['node','--test','tests/js/*.test.cjs','tests/JavaScript/*.test.cjs','tests/js/*.test.js'])
command('rel03-qualified-build',['npm.cmd','run','build','--','--outDir',str(out/'rel03-qualified-build')])
before = set((root/'storage/framework/testing').glob('browser-flow-*'))
try:
    php('rel03-qualified-roles',['tests/browser/AdmissionEnrollmentBrowserTest.php','--filter=roles'])
finally:
    created = set((root/'storage/framework/testing').glob('browser-flow-*'))-before
    assert len(created)==1, 'Cannot identify six-role browser artifacts.'
    directory = created.pop()
    destination = out/'browser-artifacts/rel03-qualified-roles'
    assert not destination.exists()
    destination.mkdir()
    for p in directory.iterdir():
        if p.is_file() and (p.suffix=='.png' or p.name in ['role-pages-results.json','browser.out','browser.err']):
            shutil.copyfile(p,destination/p.name)
    (out/'rel03-qualified-role-artifacts.json').write_text(json.dumps({'directory':str(directory),'archive':str(destination)},indent=2))
