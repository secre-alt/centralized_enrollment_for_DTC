"""Index exact failed selectors and contrast pairings from a retained real-page run."""
import json
import re
import sys
from collections import Counter
from pathlib import Path

out = Path(__file__).resolve().parent
root = out.parents[3]
label, name = sys.argv[1:]
assert re.fullmatch(r'[a-z0-9-]+', label)
assert re.fullmatch(r'shared-accessibility-[a-f0-9]+', name)
directory = root/'storage/framework/testing'/name
data = json.loads((directory/'results.json').read_text(encoding='utf-8'))
groups = {}
observations = 0
for defect in data['defects']:
    if defect['name'] not in ['axe-no-violations', 'axe-no-unresolved-violations']:
        continue
    for rule in defect['details']:
        for node in rule['nodes']:
            observations += 1
            key = (rule['id'], defect['role'], defect['url'], defect['theme'], tuple(node['target']), node['summary'])
            groups.setdefault(key, []).append(defect['width'])
items = [{'rule': key[0], 'role': key[1], 'url': key[2], 'theme': key[3], 'target': key[4],
          'summary': key[5], 'widths': widths} for key, widths in groups.items()]
assert sum(len(item['widths']) for item in items) == observations
target = out/(label+'-analysis.json')
assert not target.exists(), 'Never overwrite an analysis snapshot.'
summary = {'fixture': name, 'states': len(data['states']), 'complete_240_states': len(data['states']) == 240,
           'defect_counts': dict(Counter(d['name'] for d in data['defects'])),
           'axe_node_observations': observations, 'grouped_observations': items, 'errors': data['errors']}
target.write_text(json.dumps(summary, indent=2), encoding='utf-8')
print(json.dumps({key: value for key, value in summary.items() if key != 'grouped_observations'}, indent=2))
