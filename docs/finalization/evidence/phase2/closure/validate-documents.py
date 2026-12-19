"""Check local links, unchanged finding identities, helper syntax and evidence manifests."""
import ast
from collections import Counter
import hashlib
import json
from pathlib import Path
import re

out = Path(__file__).resolve().parent
base = out.parents[2]
required = ['master-audit-report.md','ui-ux-audit.md','design-system-audit.md','accessibility-audit.md',
    'security-audit.md','performance-audit.md','data-integrity-audit.md','implementation-plan.md',
    'regression-test-matrix.md','production-readiness-checklist.md','implementation-progress.md',
    'change-log.md','regression-verification-report.md','remaining-findings.md']
links, missing = [], []
for p in [base/name for name in required] + [out/'README.md',out/'accessibility-summary.md']:
    assert p.is_file(), str(p)
    text = p.read_text(encoding='utf-8')
    assert text.startswith('# ')
    for link in re.findall(r'\[[^\]]*\]\(([^)]+)\)',text):
        if re.match(r'^[a-zA-Z][\w+.-]*:',link) or link.startswith('#'): continue
        target = link.split('#',1)[0].strip('<>')
        if target and not (p.parent/target).exists(): missing.append({'document':str(p),'target':target})
        links.append(link)
def findings(path):
    return dict(re.findall(r'^\| ([A-Z][A-Z0-9]*-\d+) \| (P[0-3]) \|',path.read_text(encoding='utf-8'),re.M))
original = findings(out/'prior-reports/remaining-findings.md')
remaining = findings(base/'remaining-findings.md')
assert remaining == original and len(remaining) == 29
assert Counter(remaining.values()) == {'P1':14,'P2':13,'P3':2}
for p in out.glob('*.py'): ast.parse(p.read_text(encoding='utf-8'),filename=str(p))
artifacts = 0
for manifest in (out/'browser-artifacts').glob('*/manifest.json'):
    for item in json.loads(manifest.read_text())['files']:
        p = manifest.parent/item['file']
        assert p.stat().st_size == item['bytes']
        with p.open('rb') as handle: assert hashlib.file_digest(handle,'sha256').hexdigest() == item['sha256'],str(p)
        artifacts += 1
result = {'required_reports':14,'documents_link_checked':16,'local_links_checked':len(links),
    'broken_local_links':missing,'finding_ids_and_priorities_unchanged':True,
    'artifact_files_verified':artifacts,'python_helpers_syntax':'PASS',
    'pass':not missing,'limits':'Local existence, finding identity, manifest hashes and syntax only; not WCAG, external links or institutional acceptance.'}
(out/'document-validation.json').write_text(json.dumps(result,indent=2),encoding='utf-8')
print(json.dumps(result,indent=2))
assert result['pass']
