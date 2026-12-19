"""Run database gates sequentially; stop on the first unsuccessful gate."""
import json
import os
import subprocess
import sys
from datetime import datetime, timezone
from pathlib import Path

out = Path(__file__).resolve().parent
root = out.parents[4]
assert os.environ.get('DB_DATABASE', 'dtc_testing') == 'dtc_testing'
phpunit = ['php','vendor/phpunit/phpunit/phpunit','--no-coverage','--do-not-cache-result']
events = []
state_file = out / ('post-browser-gates.json' if sys.argv[1:] == ['post-browser'] else 'gates.json')
def run(label, arguments, mode=None):
    environment = os.environ.copy()
    if mode: environment['CLOSURE_MODE'] = mode
    event = {'label':label,'start_utc':datetime.now(timezone.utc).isoformat(),'arguments':arguments,'mode':mode,'status':'RUNNING'}
    events.append(event)
    state_file.write_text(json.dumps(events,indent=2))
    print('START '+label,flush=True)
    with (out / (label+'.txt')).open('wb') as log:
        completed = subprocess.run(phpunit+arguments+['--log-junit',str(out/(label+'-junit.xml'))],cwd=root,env=environment,stdout=log,stderr=subprocess.STDOUT)
    event.update(exit_code=completed.returncode,end_utc=datetime.now(timezone.utc).isoformat(),status='PASS' if completed.returncode == 0 else 'FAIL')
    state_file.write_text(json.dumps(events,indent=2))
    if mode:
        subprocess.run([sys.executable,str(out/'archive-run.py'),mode,label],cwd=root,check=True)
    print(event['status']+' '+label,flush=True)
    if completed.returncode: sys.exit(completed.returncode)

fixture = ['docs/finalization/evidence/phase2/closure/ClosureBrowserTest.php']
if sys.argv[1:] != ['post-browser']:
    assert not sys.argv[1:], 'Unknown gate selection.'
    run('poll-4',fixture,'poll')
    run('axe',fixture,'axe')
    run('journey',fixture,'journey')
affected = 'test_waiting_bookings_and_reschedules_see_committed_closures|test_two_students_competing_for_last_group_seat_leave_one_on_prepayment_hold|test_recovery_and_refund_confirmation_cannot_both_commit|AccountSessionSecurityTest|NotificationSessionInactivityTest|TestDatabaseGuardTest'
for repetition in range(1,4):
    run('concurrency-'+str(repetition),['--filter',affected])
run('phpunit-full',[])
