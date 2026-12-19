"""Finalize verified status and enumerate this review's files without touching application source."""
import hashlib
import json
from datetime import datetime, timezone
from pathlib import Path

out = Path(__file__).resolve().parent
base = out.parents[2]
root = out.parents[4]
preservation = json.loads((out/'preservation-final.json').read_text())
validation = json.loads((out/'document-validation.json').read_text())
assert preservation['pass'] and validation['pass']
assert (out/'database-final.txt').stat().st_size == 0, 'Final test database connections need inspection.'
for name in ['implementation-progress.md','regression-verification-report.md']:
    p = base/name
    text = p.read_text(encoding='utf-8')
    text = text.replace('PASS, subject to final comparison','PASS')
    text = text.replace('2,529-file closure checkpoint; final `preservation-final.json`; unchanged application source, registered tests and lockfiles required.',
        'Final `preservation-final.json`: all 2,529 files accounted for, no unexpected changes, identical branch/commit/status and manifest/lock hashes.')
    text = text.replace('the final hash/Git comparison must pass before delivery.',
        'the final hash/Git comparison passed with no unexpected changes or missing files.')
    text = text.replace('operational setting or database record is modified.',
        'operational setting or operational database record is modified.')
    p.write_text(text,encoding='utf-8')
p = base/'change-log.md'
text = p.read_text(encoding='utf-8').replace('Final machine evidence required; no application edits authorized/performed.',
    'PASS: 2,529 files, no unexpected/missing application files, identical branch/commit/status/lock hashes; no application edits performed.')
p.write_text(text,encoding='utf-8')
summary = json.loads((out/'review-summary.json').read_text())
summary.update(finalized_utc=datetime.now(timezone.utc).isoformat(),
    preservation='PASS: 2,529 files, unchanged branch/commit/Git status/lockfiles; no unexpected application changes',
    documentation='PASS: 14 reports, 115 local links, 317 artifact hashes; finding IDs/priorities unchanged',
    final_test_database_connections=0,
    environment='Windows events confirm sleep/standby during full run; resource limits recorded, worker failure cause not conclusively established.')
(out/'review-summary.json').write_text(json.dumps(summary,indent=2),encoding='utf-8')
print('Final review status updated; preserve NO-GO.')
