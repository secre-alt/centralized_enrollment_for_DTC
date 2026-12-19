"""Check the candidate against the authorization checkpoint before long qualification."""
import hashlib
import json
from pathlib import Path

out = Path(__file__).resolve().parent
root = out.parents[4]
checkpoint = json.loads((out/'rel03-checkpoint.json').read_text())
allowed = {'app/Http/Kernel.php','app/Exceptions/Handler.php','app/Http/Middleware/EnforceAccountSession.php'}
allowed |= {'docs/finalization/'+name+'.md' for name in ['implementation-progress','change-log',
    'regression-verification-report','remaining-findings','regression-test-matrix','master-audit-report',
    'production-readiness-checklist','implementation-plan','ui-ux-audit','security-audit']}
unexpected = []
for item in checkpoint['all_source_files']:
    p = root/item['path']
    if not p.exists() or hashlib.sha256(p.read_bytes()).hexdigest()!=item['sha256']:
        if item['path'] not in allowed:
            unexpected.append(item['path'])
assert not unexpected, unexpected
assert json.loads((out/'rel03-remember-expiry.json').read_text())['status']=='PASS'
print('PASS: starting source inventory preserved outside the explicitly authorized files; remember/expiry regression passed.')
