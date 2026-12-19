"""Validate audit inventories, local Markdown links and diagnostic Python syntax."""
import ast
import collections
import csv
import json
from pathlib import Path
import re
from datetime import datetime, timezone

root = Path(__file__).resolve().parents[6]
base = root / 'docs/finalization'
out = base / 'evidence/phase2/start'
required = [
    'master-audit-report.md', 'ui-ux-audit.md', 'design-system-audit.md',
    'accessibility-audit.md', 'security-audit.md', 'performance-audit.md',
    'data-integrity-audit.md', 'implementation-plan.md', 'regression-test-matrix.md',
    'production-readiness-checklist.md', 'implementation-progress.md', 'change-log.md',
    'regression-verification-report.md', 'remaining-findings.md'
]
missing, broken = [], []
for name in required:
    path = base / name
    if not path.is_file():
        missing.append(name)
        continue
    content = path.read_text(encoding='utf-8')
    assert content.startswith('# '), name
    for link in re.findall(r'\[[^\]]*\]\(([^)]+)\)', content):
        if re.match(r'^[a-zA-Z][\w+.-]*:', link) or link.startswith('#'):
            continue
        target = link.split('#', 1)[0].strip('<>')
        if target and not (path.parent / target).exists():
            broken.append({'document': name, 'target': target})

def findings(name):
    return dict(re.findall(r'^\| ([A-Z][A-Z0-9]*-\d+) \| (P[0-3]) \|',
                           (base / name).read_text(encoding='utf-8'), re.M))

original = findings('master-audit-report.md')
remaining = findings('remaining-findings.md')
assert 'A11Y-01' in original and 'A11Y-01' in remaining
expected = {key: value for key, value in original.items() if key != 'QA-01'}
assert remaining == expected, (remaining, expected)
priorities = dict(collections.Counter(remaining.values()))
assert priorities == {'P1': 14, 'P2': 13, 'P3': 2}, priorities
counts = {}
for name, expected_count in [('route-inventory.csv', 290),
                             ('asvs-level-2-matrix.csv', 253),
                             ('wcag-2.2-aa-matrix.csv', 55)]:
    with (base / 'evidence' / name).open(encoding='utf-8-sig', newline='') as handle:
        counts[name] = len(list(csv.DictReader(handle)))
    assert counts[name] == expected_count, counts
syntax = []
for path in (out / 'tools').glob('*.py'):
    ast.parse(path.read_text(encoding='utf-8-sig'), filename=str(path))
    syntax.append(path.name)
result = {'date_utc': datetime.now(timezone.utc).isoformat(),
          'documents_checked': len(required), 'missing_documents': missing,
          'broken_local_markdown_links': broken, 'open_priorities': priorities,
          'inventory_counts': counts, 'python_ast_checked': syntax,
          'pass': not (missing or broken),
          'limits': 'Local link existence/inventory/Python syntax checks only; no external-link or Markdown-rendering acceptance.'}
(out / 'document-validation.json').write_text(json.dumps(result, indent=2), encoding='utf-8')
print(json.dumps(result, indent=2))
assert result['pass'], 'Audit documentation needs correction.'
