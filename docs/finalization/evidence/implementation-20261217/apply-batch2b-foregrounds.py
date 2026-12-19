"""Change confirmed text foregrounds while preserving primary action backgrounds and source bytes."""
import hashlib
import json
import re
from pathlib import Path

out = Path(__file__).resolve().parent
root = out.parents[3]
extra = [f'resources/views/portal/{role}/dashboard.blade.php' for role in ['student', 'alumni', 'new-applicant']]
manifest = {}
for name in extra:
    source = root/name
    data = source.read_bytes()
    target = out/'batch-2b-originals'/name
    assert not target.exists()
    target.parent.mkdir(parents=True, exist_ok=True)
    target.write_bytes(data)
    manifest[name] = {'sha256': hashlib.sha256(data).hexdigest(), 'bytes': len(data)}
(out/'batch-2b-additional-originals.json').write_text(json.dumps(manifest, indent=2), encoding='utf-8')
paths = extra + [f'resources/views/{role}/dashboard.blade.php' for role in ['admin', 'registrar', 'cashier']]
paths += ['public/css/student-dashboard.css', 'public/css/dashboard-profile.css']
changes = {}
for name in paths:
    source = root/name
    data = source.read_bytes()
    changed, count = re.subn(rb'(?<![-a-z])color:(\s*)var\(--dtc-primary\)', rb'color:\1var(--dtc-on-primary-soft)', data)
    assert count > 0, name
    source.write_bytes(changed)
    changes[name] = count
print(json.dumps(changes, indent=2))
