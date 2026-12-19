"""Verify existing six-role authenticated journeys only after the regression chain passes."""
import json
from pathlib import Path
import shutil
import subprocess
import sys
import time

out = Path(__file__).resolve().parent
root = out.parents[4]
required = ['rel03-gate-a-verified','rel03-http','rel03-browser-1','rel03-browser-2','rel03-browser-3',
            'rel03-full-1','rel03-full-2','rel03-random','rel03-javascript','rel03-build']
deadline = time.monotonic()+14400
while True:
    states = {name:json.loads((out/(name+'.json')).read_text())['status']
              for name in required if (out/(name+'.json')).exists()}
    assert not any(state=='FAIL' for state in states.values()), 'Prior gate failed; no role suite started.'
    if len(states)==len(required) and all(state=='PASS' for state in states.values()):
        break
    assert time.monotonic()<deadline, 'Prior gates did not complete; no role suite started.'
    time.sleep(1)
before = set((root/'storage/framework/testing').glob('browser-flow-*'))
command = [sys.executable,str(out/'rel03-run.py'),'rel03-roles','php','vendor/phpunit/phpunit/phpunit',
           'tests/browser/AdmissionEnrollmentBrowserTest.php','--filter=roles','--no-coverage',
           '--do-not-cache-result','--fail-on-warning','--fail-on-risky','--fail-on-skipped','--fail-on-incomplete',
           '--log-junit',str(out/'rel03-roles-junit.xml'),'--log-events-text',str(out/'rel03-roles-events.txt')]
result = subprocess.run(command,cwd=root)
created = set((root/'storage/framework/testing').glob('browser-flow-*'))-before
assert len(created)==1, 'Cannot identify role fixture artifacts.'
directory = created.pop()
destination = out/'browser-artifacts/rel03-roles'
assert not destination.exists()
destination.mkdir()
for p in directory.iterdir():
    if p.is_file() and (p.suffix=='.png' or p.name in ['role-pages-results.json','browser.out','browser.err']):
        shutil.copyfile(p,destination/p.name)
(out/'rel03-role-artifacts.json').write_text(json.dumps({'directory':str(directory),'archive':str(destination)},indent=2))
sys.exit(result.returncode)
