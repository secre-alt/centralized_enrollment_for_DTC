"""Execute the requested bounded gate sequence once; retain every unsuccessful execution."""
import json
from pathlib import Path
import subprocess
import sys
import time

out = Path(__file__).resolve().parent
root = out.parents[4]
deadline = time.monotonic()+1200
while True:
    predecessor = json.loads((out/'stabilization-predecessors.json').read_text())
    if predecessor['status'] != 'RUNNING': break
    assert time.monotonic() < deadline, 'Predecessor diagnostic did not finish.'
    time.sleep(1)
assert predecessor['status'] == 'PASS', 'Investigate the predecessor failure before another database gate.'
base = ['php','vendor/phpunit/phpunit/phpunit','--no-coverage','--do-not-cache-result',
    '--fail-on-warning','--fail-on-risky','--fail-on-skipped','--fail-on-incomplete']
def run(label, extra):
    command = base+extra+['--log-junit',str(out/(label+'-junit.xml')),
        '--log-events-text',str(out/(label+'-events.txt'))]
    result = subprocess.run([sys.executable,str(out/'stabilize.py'),label,*command],cwd=root)
    if result.returncode: raise SystemExit(result.returncode)
target = 'test_simultaneous_submissions_cannot_overbook_the_last_seat|test_manual_section_assignments_compete_for_one_seat|test_complete_block_assignments_compete_for_one_seat|test_duplicate_approval_commits_once_and_preserves_payment|test_filters_combine_and_result_stages_are_exclusive'
run('stabilization-targeted',['--filter',target])
for n in range(1,4):
    run('stabilization-browser-'+str(n),['tests/browser/EntranceExaminationBrowserTest.php'])
for n in range(1,3): run('stabilization-full-'+str(n),[])
run('stabilization-random',['--order-by=random','--random-order-seed=20261216'])
