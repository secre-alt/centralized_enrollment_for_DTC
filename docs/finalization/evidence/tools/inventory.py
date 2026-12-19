"""Read-only repository inventory; writes audit evidence only."""
import hashlib
import json
import pathlib
import subprocess
from datetime import datetime, timezone

ROOT = pathlib.Path(__file__).resolve().parents[4]
OUT = ROOT / 'docs/finalization/evidence'
assert (ROOT / 'artisan').is_file()
OUT.mkdir(parents=True, exist_ok=True)

def git(*args):
    return subprocess.check_output(['git', *args], cwd=ROOT).decode('utf-8', errors='replace').strip()

paths = sorted(set(git('ls-files', '-z').split('\0') + git('ls-files', '--others', '--exclude-standard', '-z').split('\0')))
files = []
for name in paths:
    path = ROOT / name
    if not name or not path.is_file() or name.startswith('docs/finalization/') or name.startswith('.env'):
        continue
    files.append({'path': name, 'bytes': path.stat().st_size, 'sha256': hashlib.sha256(path.read_bytes()).hexdigest()})
result = {'recorded_utc': datetime.now(timezone.utc).isoformat(), 'branch': git('branch', '--show-current'),
          'commit': git('rev-parse', 'HEAD'), 'status': git('status', '--short'), 'files': files}
(OUT / 'repository-inventory.json').write_text(json.dumps(result, indent=2), encoding='utf-8')
print(json.dumps({'branch': result['branch'], 'commit': result['commit'], 'files': len(files),
                  'working_tree_entries': len(result['status'].splitlines())}))
