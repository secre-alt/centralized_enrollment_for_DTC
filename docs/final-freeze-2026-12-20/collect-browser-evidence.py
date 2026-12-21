import datetime as dt
import hashlib
import json
from pathlib import Path
import re
import shutil

out = Path(__file__).resolve().parent
root = out.parent.parent
metadata_path = out / 'logs/phpunit-random.run.json'
raw = metadata_path.read_bytes()
metadata = json.loads(raw.decode('utf-16' if raw.startswith(b'\xff\xfe') else 'utf-8-sig'))
cutoff = dt.datetime.fromisoformat(metadata['finished_utc']).timestamp()
prefixes = ('browser-flow-', 'cashier-dashboard-', 'exam-browser-', 'public-feedback-', 'shared-accessibility-')
fixed_directories = {'admission-layout'}
index = []
summary = []


def redact(text):
    text = re.sub(r'(https?://[^\s?"<>]+)\?[^\s"<>]*', r'\1?[query omitted]', text)
    return re.sub(r'(?<![A-Za-z0-9])[A-Za-z0-9_-]{40,}(?![A-Za-z0-9])', '[long access value omitted]', text)


def sanitize(value):
    if isinstance(value, str):
        return redact(value)
    if isinstance(value, dict):
        return {key: sanitize(item) for key, item in value.items()}
    if isinstance(value, list):
        return [sanitize(item) for item in value]
    return value


for directory in sorted((root / 'storage/framework/testing').iterdir()):
    if not directory.is_dir() or not (directory.name.startswith(prefixes) or directory.name in fixed_directories):
        continue
    if directory.stat().st_mtime < cutoff and directory.name not in fixed_directories:
        continue
    destination = out / 'browser' / directory.name
    destination.mkdir(parents=True, exist_ok=True)
    files = []
    for source in sorted(directory.iterdir()):
        if not source.is_file() or source.suffix not in ('.json', '.png'):
            continue
        # Fixed output directories can contain earlier runs; copy only this gate's files.
        if source.stat().st_mtime < cutoff:
            continue
        target = destination / source.name
        if source.suffix == '.json':
            # Browser result/axe artifacts only; no sessions, uploads, trace or HTTP server logs.
            parsed = json.loads(source.read_text(encoding='utf-8-sig'))
            target.write_text(json.dumps(sanitize(parsed), indent=2) + '\n', encoding='utf-8')
            json.loads(target.read_text(encoding='utf-8'))
            summarize = 'results' in source.name or directory.name in fixed_directories
            if summarize and isinstance(parsed, dict):
                summary.append({'file': target.relative_to(out).as_posix(),
                                'array_counts': {key: len(value) for key, value in parsed.items() if isinstance(value, list)}})
            elif summarize and isinstance(parsed, list):
                summary.append({'file': target.relative_to(out).as_posix(), 'array_counts': {'records': len(parsed)}})
        else:
            shutil.copyfile(source, target)
        files.append({'file': target.relative_to(out).as_posix(), 'sha256': hashlib.sha256(target.read_bytes()).hexdigest()})
    for name in ('browser.out', 'browser.err'):
        source = directory / name
        if source.exists():
            target = destination / (name + '.txt')
            target.write_text(redact(source.read_text(encoding='utf-8', errors='replace')), encoding='utf-8')
            files.append({'file': target.relative_to(out).as_posix(), 'sha256': hashlib.sha256(target.read_bytes()).hexdigest()})
    kind = ('live local public admission page, synthetic dtc_testing fixture'
            if directory.name in fixed_directories else
            'real local HTTP workflow pages, synthetic dtc_testing fixtures; authenticated role scope identified in results')
    index.append({'source': directory.relative_to(root).as_posix(), 'evidence_kind': kind, 'files': files})
fixture = root / 'storage/framework/testing/portal-modals/preview.png'
if fixture.exists():
    destination = out / 'browser/modal-fixture-preview.png'
    destination.parent.mkdir(exist_ok=True)
    shutil.copyfile(fixture, destination)
index.append({'source': 'storage/framework/testing/portal-modals/preview.png', 'evidence_kind': 'standalone representative modal fixture; not authenticated acceptance', 'files': [{'file': 'browser/modal-fixture-preview.png'}]})
(out / 'browser-evidence-index.json').write_text(json.dumps(index, indent=2) + '\n', encoding='utf-8')
(out / 'browser-summary.json').write_text(json.dumps(summary, indent=2) + '\n', encoding='utf-8')
assert any(entry['source'].startswith('storage/framework/testing/browser-flow-') for entry in index)
print(f'Collected {len(index)-1} fresh HTTP browser fixture directories; excluded sessions/uploads/server logs.')
