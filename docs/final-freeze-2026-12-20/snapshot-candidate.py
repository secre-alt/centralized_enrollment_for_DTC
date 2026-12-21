import hashlib
import json
from pathlib import Path
import subprocess
import sys

evidence = Path(__file__).resolve().parent
root = evidence.parent.parent
tracked = subprocess.check_output(['git', 'ls-files', '-z'], cwd=root).decode().split('\0')
prefixes = ('app/', 'bootstrap/', 'config/', 'database/', 'public/', 'resources/', 'routes/', 'tests/')
names = {'artisan', 'composer.json', 'composer.lock', 'package.json', 'package-lock.json', 'phpunit.xml', 'vite.config.js'}
paths = sorted(p for p in tracked if p and (p.startswith(prefixes) or p in names))
files = {p: hashlib.sha256((root / p).read_bytes()).hexdigest() for p in paths if (root / p).is_file()}
assert files and 'resources/views/public/application/create.blade.php' in files
mode = sys.argv[1]
if mode == 'before':
    (evidence / 'candidate-source-sha256.json').write_text(json.dumps(files, indent=2) + '\n', encoding='utf-8')
    (evidence / 'candidate.patch').write_bytes(subprocess.check_output(['git', 'diff', '--binary', '--no-ext-diff'], cwd=root))
else:
    expected = json.loads((evidence / 'candidate-source-sha256.json').read_text(encoding='utf-8'))
    changed = sorted(p for p in set(files) | set(expected) if files.get(p) != expected.get(p))
    (evidence / 'candidate-stability.json').write_text(json.dumps({'unchanged': not changed, 'files_checked': len(files), 'changed': changed}, indent=2) + '\n', encoding='utf-8')
    assert not changed, changed
print(f'{mode}: {len(files)} source files hashed')
