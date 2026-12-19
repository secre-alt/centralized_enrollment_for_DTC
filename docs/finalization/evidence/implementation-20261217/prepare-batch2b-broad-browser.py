"""Reuse the existing broad audit fixture without editing historical evidence."""
import hashlib
import json
from pathlib import Path

out = Path(__file__).resolve().parent
root = out.parents[3]
source = root/'docs/finalization/evidence/tools/FinalizationBrowserTest.php'
before = source.read_bytes()
old = b"proc_open([PHP_BINARY, '-S', $address"
new = b"proc_open([PHP_BINARY, '-d', 'max_execution_time=60', '-S', $address"
assert before.count(old) == 1
after = before.replace(old, new)
assert after.replace(new, old) == before
destination = out/'broad-browser/FinalizationBrowserTest.php'
assert not destination.exists()
destination.parent.mkdir()
destination.write_bytes(after)
tool = root/'docs/finalization/evidence/tools/browser-audit.cjs'
record = {'original_fixture_sha256': hashlib.sha256(before).hexdigest(),
    'qualified_fixture_sha256': hashlib.sha256(after).hexdigest(),
    'javascript_tool_sha256': hashlib.sha256(tool.read_bytes()).hexdigest(),
    'correction': 'Only explicit standalone HTTP max_execution_time=60, matching docker/php.ini and the already qualified role/browser fixtures.',
    'preserved': 'All existing assertions, 3600-second whole-flow watchdog, per-page time limits, PDF endpoint, role/page/width/theme inventory and original evidence files.',
    'limit': 'Native success alone does not qualify axe findings; inspect raw results before continuing to full regression.'}
(out/'batch-2b-broad-fixture-review.json').write_text(json.dumps(record, indent=2), encoding='utf-8')
assert source.read_bytes() == before
print('Prepared a separately archived audit fixture; original source remains byte-identical.')
