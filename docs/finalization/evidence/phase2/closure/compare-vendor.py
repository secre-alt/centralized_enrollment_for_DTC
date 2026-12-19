"""Compare installed identities and package bytes against a separate lockfile install."""
import hashlib
import json
from datetime import datetime, timezone
from pathlib import Path

out = Path(__file__).resolve().parent
root = out.parents[4]
isolated = root / 'storage/framework/testing/finalization-closure-vendor'
lock = json.loads((root / 'composer.lock').read_text(encoding='utf-8'))
locked = {p['name']:p for p in lock['packages'] + lock['packages-dev']}
def installed(directory):
    return {p['name']:p for p in json.loads((directory / 'vendor/composer/installed.json').read_text(encoding='utf-8'))['packages']}
active, fresh = installed(root), installed(isolated)
assert set(active) == set(fresh) == set(locked)
for name, p in locked.items():
    for actual in [active[name],fresh[name]]:
        assert actual['version'] == p['version'], name
        assert actual.get('source',{}).get('reference') == p.get('source',{}).get('reference'), name
def files(directory):
    result = {}
    for p in directory.rglob('*'):
        if p.is_file() and '.git' not in p.relative_to(directory).parts:
            with p.open('rb') as handle:
                result[p.relative_to(directory).as_posix()] = hashlib.file_digest(handle,'sha256').hexdigest()
    return result
packages, total = [], 0
for name in sorted(locked):
    a = (root / 'vendor/composer' / active[name]['install-path']).resolve()
    b = (isolated / 'vendor/composer' / fresh[name]['install-path']).resolve()
    assert a.is_relative_to(root / 'vendor') and b.is_relative_to(isolated / 'vendor')
    left, right = files(a), files(b)
    total += len(left)
    packages.append({'name':name,'files':len(left),'missing_in_active':sorted(right.keys()-left.keys()),
        'extra_in_active':sorted(left.keys()-right.keys()),
        'different_bytes':sorted(p for p in left.keys() & right.keys() if left[p] != right[p])})
    print(name, 'MATCH' if left == right else 'DIFF', flush=True)
result = {'date_utc':datetime.now(timezone.utc).isoformat(),'locked_packages':len(locked),
    'compared_active_package_files':total,'versions_and_source_refs_match':True,'packages':packages,
    'package_bytes_match':all(not (p['missing_in_active'] or p['extra_in_active'] or p['different_bytes']) for p in packages),
    'scope':'Current package files excluding .git metadata; generated vendor/composer and bin launchers are outside package roots. No historical vendor checksum exists; this does not establish historical byte preservation.'}
(out / 'vendor-comparison.json').write_text(json.dumps(result,indent=2),encoding='utf-8')
assert result['package_bytes_match'], 'Investigate differences; do not overwrite active vendor.'
