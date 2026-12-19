"""Preserve the exact shared UI owners before the scoped accessibility corrections."""
import hashlib
import json
from pathlib import Path
from datetime import datetime, timezone

out = Path(__file__).resolve().parent
root = out.parents[3]
paths = [
    'resources/views/vendor/adminlte/partials/sidebar/left-sidebar.blade.php',
    'resources/views/admin/dashboard.blade.php', 'resources/views/registrar/dashboard.blade.php',
    'resources/views/cashier/dashboard.blade.php', 'resources/views/admin/programs/index.blade.php',
    'public/css/dtc-theme.css', 'public/css/utilities.css', 'public/css/profile.css',
    'public/css/dashboard-profile.css', 'public/css/student-dashboard.css',
    'public/css/registrar-workspace.css', 'resources/views/portal/partials/dashboard-avatar.blade.php',
    'tests/Feature/SidebarNavigationTest.php',
]
destination = out/'batch-2b-originals'
assert not destination.exists(), 'Never overwrite before evidence.'
files = {}
for name in paths:
    data = (root/name).read_bytes()
    target = destination/name
    target.parent.mkdir(parents=True, exist_ok=True)
    target.write_bytes(data)
    files[name] = {'sha256': hashlib.sha256(data).hexdigest(), 'bytes': len(data)}
(out/'batch-2b-starting-files.json').write_text(json.dumps({'utc': datetime.now(timezone.utc).isoformat(),
    'scope': 'Preservation only; archived owners may remain unchanged if current evidence does not require edits.',
    'files': files}, indent=2), encoding='utf-8')
print(f'Preserved {len(files)} existing source owners, including all pre-existing user and Batch 2 changes.')
