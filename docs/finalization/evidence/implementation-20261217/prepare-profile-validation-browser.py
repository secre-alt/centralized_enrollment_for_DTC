"""Reuse the guarded six-role fixture for real rejected profile-password requests."""
import hashlib
import json
from pathlib import Path

out=Path(__file__).resolve().parent
root=out.parents[3]
source=out/'broad-browser/FinalizationBrowserTest.php'
before=source.read_bytes()
changes=[
    (b'class FinalizationBrowserTest extends TestCase', b'class ProfilePasswordValidationBrowserTest extends TestCase'),
    (b"base_path('docs/finalization/evidence/tools/browser-audit.cjs')", b"base_path('docs/finalization/evidence/implementation-20261217/profile-validation/profile-errors.cjs')"),
    (b'        $directory = base_path(', b"        $passwordsBefore = \\App\\Models\\User::orderBy('id')->pluck('password', 'id')->all();\n        $directory = base_path("),
    (b"            if ($journey === 'confirmations') {", b"            $this->assertSame($passwordsBefore, \\App\\Models\\User::orderBy('id')->pluck('password', 'id')->all());\n            $this->assertDatabaseCount('payments', 0);\n            $profileResults = json_decode(file_get_contents($directory.'/profile-errors-results.json'), true, 512, JSON_THROW_ON_ERROR);\n            $this->assertCount(72, $profileResults['states']);\n            if ($journey === 'confirmations') {"),
]
after=before
for old,new in changes:
    assert after.count(old)==1,old
    after=after.replace(old,new)
inverse=after
for old,new in reversed(changes):
    inverse=inverse.replace(new,old)
assert inverse==before
destination=out/'profile-validation/ProfilePasswordValidationBrowserTest.php'
assert not destination.exists()
destination.parent.mkdir(exist_ok=True)
destination.write_bytes(after)
(out/'batch-2b-profile-validation-fixture-review.json').write_text(json.dumps({
    'source_sha256':hashlib.sha256(before).hexdigest(),'fixture_sha256':hashlib.sha256(after).hexdigest(),
    'changes':'Only class/Node entry point and additional strict password/no-payment/state-count assertions. Existing actual-database guards, synthetic seeding, HTTP/security behavior and deadlines retained.',
    'inverse_diff_restores_source':True,
    'limit':'Axe scope is the actual rejected password form and its error alert; full-page normal-state coverage is separate.'},indent=2),encoding='utf-8')
print('Prepared rejected-password fixture without editing historical or application source.')
