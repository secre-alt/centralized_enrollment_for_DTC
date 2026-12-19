"""Require every raw export and retain incomplete checks as manual work."""
import json
from collections import Counter
from pathlib import Path

out = Path(__file__).resolve().parent
artifacts = out / 'browser-artifacts/axe'
scans, issues, incomplete = [], {}, {}
for theme in ['light','dark']:
    for width in [320,375,430,768,1366,1920]:
        filename = f'axe-{theme}-{width}.json'
        export = json.loads((artifacts / filename).read_text(encoding='utf-8'))
        result = export['result']
        assert export['role'] == 'Registrar' and export['theme'] == theme and export['viewport']['width'] == width
        assert all(key in result for key in ['violations','passes','incomplete','inapplicable','testEngine','testEnvironment'])
        scans.append({'file':filename,'route':export['route'],'role':export['role'],'theme':theme,
            'viewport':export['viewport'],'tags':export['tags'],'engine':result['testEngine'],
            'violations':len(result['violations']),'affected_nodes':sum(len(v['nodes']) for v in result['violations']),
            'severity':dict(Counter(v['impact'] for v in result['violations'])),
            'incomplete_rules':len(result['incomplete']),'passes':len(result['passes']),
            'inapplicable':len(result['inapplicable'])})
        for category, values, destination in [('violations',result['violations'],issues),('incomplete',result['incomplete'],incomplete)]:
            for rule in values:
                entry = destination.setdefault(rule['id'],{'impact':rule.get('impact'),'description':rule['description'],'help':rule['help'],'helpUrl':rule['helpUrl'],'occurrences':[]})
                entry['occurrences'].append({'file':filename,'theme':theme,'width':width,
                    'elements':[{'target':n['target'],'html':n['html'],'failureSummary':n.get('failureSummary')} for n in rule['nodes']]})
summary = {'export_gate':'PASS','scan_count':len(scans),'scans':scans,'violations_by_rule':issues,
    'incomplete_by_rule':incomplete,'wcag_22_aa_conformance':'NOT ESTABLISHED',
    'scope':'Live synthetic Registrar examination page with session editor open; six widths, both themes, Edge only. Original 140-check journey is separate. Not every application page or role.'}
assert len(scans) == 12
(out / 'accessibility-summary.json').write_text(json.dumps(summary,indent=2),encoding='utf-8')
rows = ['# Examination accessibility exports','',summary['scope'],'',
    'Export completeness: **PASS — 12/12**. WCAG 2.2 AA conformance is **not established**. Known application findings remain open. Incomplete axe checks require manual review.','',
    '| Theme | Width | Violated rules | Affected nodes | Incomplete rules | Passed rules | Raw export |','| --- | ---: | ---: | ---: | ---: | ---: | --- |']
for s in scans:
    rows.append(f"| {s['theme']} | {s['viewport']['width']} | {s['violations']} | {s['affected_nodes']} | {s['incomplete_rules']} | {s['passes']} | [{s['file']}](browser-artifacts/axe/{s['file']}) |")
rows += ['', 'Repeated elements across widths/themes are occurrences, not distinct defects. Raw JSON retains the rule tags, selectors, affected markup, checks, severity and manual-review results.','', '## Violated rules','']
for name, rule in issues.items(): rows.append(f"- `{name}` ({rule['impact']}): {rule['help']}; {len(rule['occurrences'])} scan occurrences. See [machine-readable summary](accessibility-summary.json) for elements.")
rows += ['', '## Manual review required','']
for name, rule in incomplete.items(): rows.append(f"- `{name}`: {rule['help']}; {len(rule['occurrences'])} scan occurrences.")
rows += ['', 'Keyboard, screen-reader behavior, reading order, reflow at zoom, error recovery and full WCAG applicability still need manual institutional acceptance. No scan or rule was disabled to remove a finding.','']
(out / 'accessibility-summary.md').write_text('\n'.join(rows),encoding='utf-8')
print(json.dumps({'scans':len(scans),'violated_rules':list(issues),'incomplete_rules':list(incomplete)},indent=2))
