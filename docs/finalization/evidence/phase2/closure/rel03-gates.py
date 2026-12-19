"""Run authorized gates sequentially, stopping at the first failure without retries."""
import json
import os
from pathlib import Path
import subprocess
import sys
import time

out = Path(__file__).resolve().parent
root = out.parents[4]
deadline = time.monotonic()+1800
while True:
    status = json.loads((out/'rel03-gate-a-verified.json').read_text())['status']
    if status != 'RUNNING':
        break
    assert time.monotonic() < deadline, 'Gate A did not complete.'
    time.sleep(1)
assert status == 'PASS', 'Investigate Gate A before progressing.'
base = ['php','vendor/phpunit/phpunit/phpunit','--no-coverage','--do-not-cache-result',
        '--fail-on-warning','--fail-on-risky','--fail-on-skipped','--fail-on-incomplete']

def run(label, extra, environment=None):
    command = base+extra+['--log-junit',str(out/(label+'-junit.xml')),
                         '--log-events-text',str(out/(label+'-events.txt'))]
    result = subprocess.run([sys.executable,str(out/'rel03-run.py'),label,*command],
                            cwd=root,env=environment)
    if result.returncode:
        raise SystemExit(result.returncode)

environment = os.environ.copy()
environment['CLOSURE_MODE'] = 'poll'
run('rel03-http',['docs/finalization/evidence/phase2/closure/Rel03HttpTest.php'],environment)
for number in range(1,4):
    run('rel03-browser-'+str(number),['tests/browser/EntranceExaminationBrowserTest.php'])
for number in range(1,3):
    run('rel03-full-'+str(number),[])
run('rel03-random',['--order-by=random','--random-order-seed=20261216'])
for label, command in [
    ('rel03-javascript',['node','--test','tests/js/*.test.cjs','tests/JavaScript/*.test.cjs','tests/js/*.test.js']),
    ('rel03-build',['npm.cmd','run','build','--','--outDir',str(out/'rel03-build')]),
]:
    result = subprocess.run([sys.executable,str(out/'rel03-run.py'),label,*command],cwd=root)
    if result.returncode:
        raise SystemExit(result.returncode)
