"""Preserve and calibrate only the standalone role HTTP fixture's runtime cap."""
import hashlib
import json
import xml.etree.ElementTree as ET
from datetime import datetime, timezone
from pathlib import Path

out = Path(__file__).resolve().parent
root = out.parents[3]
destination = out / 'role-fixture-correction.json'
assert not destination.exists(), 'Do not overwrite evidence.'
full = json.loads((out / 'batch-1-full-target-4.json').read_text())
failed = json.loads((out / 'batch-1-roles-target.json').read_text())
assert full['status'] == 'PASS' and failed['status'] == 'FAIL'
assert failed['candidate_unchanged_during_execution']
assert full['source_hashes_after'] == failed['source_hashes_after']
relative = 'tests/browser/AdmissionEnrollmentBrowserTest.php'
source = root / relative
before = source.read_bytes()
start = json.loads((out / 'starting-checkpoint.json').read_text())
expected = next(item['sha256'] for item in start['files'] if item['path'] == relative)
assert hashlib.sha256(before).hexdigest() == expected
assert 'max_execution_time = 60' in (root / 'docker/php.ini').read_text()
old = b"[PHP_BINARY, '-S', $address, '-t', public_path(), base_path('tests/Support/browser-testing-router.php')]"
new = b"[PHP_BINARY, '-d', 'max_execution_time=60', '-S', $address, '-t', public_path(), base_path('tests/Support/browser-testing-router.php')]"
assert before.count(old) == 1 and new not in before
after = before.replace(old, new)
assert after.replace(new, old) == before
assert b'$deadline = microtime(true) + 330;' in after
client = (root / 'tests/browser/role-pages.cjs').read_bytes()
assert b'page.setDefaultNavigationTimeout(60000)' in client
directories = [Path(node.text.strip()).resolve() for node in ET.parse(out / 'phpunit-mysql84.xml').findall('.//testsuite/directory')]
assert {path.name for path in directories} == {'Unit', 'Feature'}
assert all(not source.resolve().is_relative_to(path) for path in directories)
archive = out / 'originals' / relative
archive.parent.mkdir(parents=True, exist_ok=True)
if archive.exists():
    assert archive.read_bytes() == before
else:
    with archive.open('xb') as stream:
        stream.write(before)
source.write_bytes(after)
record = {'recorded_utc': datetime.now(timezone.utc).isoformat(), 'file': relative,
          'before_sha256': expected, 'after_sha256': hashlib.sha256(after).hexdigest(),
          'original_archive': str(archive.relative_to(root)).replace('\\', '/'),
          'only_change': 'Explicit 60-second test HTTP server cap matching docker/php.ini; all other source bytes identical.',
          'unchanged_navigation_timeout_ms': 60000, 'unchanged_browser_watchdog_seconds': 330,
          'technical_justification': 'Red run: first /login returned HTTP 500 at inherited 30-second Composer autoload timeout, zero role checks, then browser watchdog failure. Existing examination fixture already uses an explicit HTTP runtime cap. No application or production setting changed; no test assertion/expectation removed or relaxed.',
          'full_suite_scope': 'All full-gate and red-role source hashes matched before this one-file correction. Only an unconfigured standalone browser fixture changes; app/config/database/routes/resources/public and configured Unit/Feature/Support inputs remain unchanged. Full 984-case result is retained for those identical inputs; browser requalification remains mandatory.',
          'remaining_limits': 'Does not correct workstation pressure or establish production startup performance; controlled retry pending.'}
destination.write_text(json.dumps(record, indent=2) + '\n', encoding='utf-8')
inventory_path = out / 'batch-1-change-inventory.json'
inventory = json.loads(inventory_path.read_text())
assert relative not in inventory['existing_source_changes']
inventory['existing_source_changes'].append(relative)
inventory['role_fixture_correction_evidence'] = 'role-fixture-correction.json'
inventory_path.write_text(json.dumps(inventory, indent=2) + '\n', encoding='utf-8')
print('Preserved starting fixture; changed only HTTP server cap to configured 60 seconds. All assertions, client timeout and watchdog retained.')
