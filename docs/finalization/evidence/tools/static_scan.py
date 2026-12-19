"""Inventory candidates for review; matches are not confirmed vulnerabilities."""
import concurrent.futures
import json
import pathlib
import re
import subprocess

ROOT = pathlib.Path(__file__).resolve().parents[4]
OUT = ROOT / 'docs/finalization/evidence'
groups = ['app', 'config', 'routes', 'database', 'resources/views', 'public/css', 'public/js', 'tests', 'lang', 'docker']
patterns = {
    'unescaped_blade': r'\{!!',
    'legacy_brand': r'DTC EMS|DTC-EMS',
    'inline_style': r'<style|style=',
    'raw_query': r'whereRaw|orderByRaw|selectRaw|DB::raw',
    'external_assets': r'(?:src|href)=[\"\x27]https?://|https://cdn|https://fonts\.',
    'unsafe_execution_candidate': r'\b(?:eval|unserialize|shell_exec|exec)\s*\(',
    'transactions': r'lockForUpdate|DB::transaction',
    'accessibility': r'aria-live|aria-describedby|aria-label|focus-visible|prefers-reduced-motion',
}
records = []
php_files = []
js_files = []
for group in groups:
    for file in sorted((ROOT / group).rglob('*')):
        if not file.is_file() or file.suffix not in ['.php', '.js', '.cjs', '.css', '.json', '.sh']:
            continue
        name = file.relative_to(ROOT).as_posix()
        if name.startswith('public/vendor/'):
            continue
        source = file.read_text(encoding='utf-8-sig', errors='replace')
        matches = {key: [i for i, line in enumerate(source.splitlines(), 1) if re.search(pattern, line)]
                   for key, pattern in patterns.items()}
        records.append({'path': name, 'lines': len(source.splitlines()),
                        'matches': {key: value for key, value in matches.items() if value}})
        if file.suffix == '.php' and not name.endswith('.blade.php'):
            php_files.append(name)
        if file.suffix in ['.js', '.cjs'] and file.stat().st_size < 300000 and '.min.' not in name:
            js_files.append(name)

def check(item):
    executable, flag, name = item
    proc = subprocess.run([executable, flag, name], cwd=ROOT, capture_output=True, text=True, errors='replace')
    return {'file': name, 'exit': proc.returncode, 'output': (proc.stdout + proc.stderr).strip() if proc.returncode else ''}

with concurrent.futures.ThreadPoolExecutor(max_workers=4) as pool:
    checks = list(pool.map(check, [('php', '-l', p) for p in php_files] + [('node', '--check', p) for p in js_files]))
(OUT / 'static-inventory.json').write_text(json.dumps(records, indent=2), encoding='utf-8')
(OUT / 'syntax-checks.json').write_text(json.dumps(checks, indent=2), encoding='utf-8')
print(json.dumps({'inventoried': len(records), 'php_checks': len(php_files), 'js_checks': len(js_files),
                  'failures': [c for c in checks if c['exit']], 'largest': sorted(records, key=lambda r: r['lines'], reverse=True)[:5]}))
