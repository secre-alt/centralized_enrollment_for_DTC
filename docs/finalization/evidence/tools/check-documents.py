"""Validate audit document structure and links without asserting conformance."""
import collections
import csv
import json
import pathlib
import re

folder = pathlib.Path(__file__).resolve().parents[2]
required = ['master-audit-report', 'ui-ux-audit', 'design-system-audit',
            'accessibility-audit', 'security-audit', 'performance-audit',
            'data-integrity-audit', 'implementation-plan', 'regression-test-matrix',
            'production-readiness-checklist']
assert all((folder / (name + '.md')).is_file() for name in required)
missing = []
for file in folder.glob('*.md'):
    for target in re.findall(r'\]\(([^)]+)\)', file.read_text(encoding='utf-8')):
        target = target.strip('<>').split('#', 1)[0]
        if target and not re.match(r'^[a-z]+://', target) and not (file.parent / target).exists():
            missing.append({'file': file.name, 'target': target})
assert not missing, missing
master = (folder / 'master-audit-report.md').read_text(encoding='utf-8')
ids = re.findall(r'^### ([A-Z][A-Z0-9]+-\d+) ', master, re.M)
priorities = dict(re.findall(r'^\| ([A-Z][A-Z0-9]+-\d+) \| (P[0-3]) \|', master, re.M))
assert len(ids) == len(set(ids)), ids
assert set(ids) == set(priorities), (set(ids) - set(priorities), set(priorities) - set(ids))
counts = {name: len(list(csv.DictReader((folder / 'evidence' / name).open(encoding='utf-8-sig'))))
          for name in ['route-inventory.csv', 'asvs-level-2-matrix.csv', 'wcag-2.2-aa-matrix.csv']}
assert list(counts.values()) == [290, 253, 55], counts
result = {'required_documents': len(required), 'missing_document_links': missing,
          'finding_ids': ids, 'priorities': dict(collections.Counter(priorities.values())),
          'matrix_rows': counts,
          'note': 'Validates structure/local links, not finding status, conformance or release approval.'}
(folder / 'evidence/document-validation.json').write_text(json.dumps(result, indent=2), encoding='utf-8')
print(json.dumps(result, indent=2))
