"""Read-only status of the final qualification chain; never starts a database test."""
import json
from pathlib import Path

out = Path(__file__).resolve().parent
runs = []
for path in out.glob('rel03-qualified-*.json'):
    data = json.loads(path.read_text())
    if isinstance(data, dict) and 'command' in data and 'label' in data:
        runs.append(data)
latest = max(runs, key=lambda data: data['start_utc'])
events = out/(latest['label']+'-events.txt')
lines = events.read_text(errors='replace').splitlines() if events.exists() else []
print(json.dumps({'label': latest['label'], 'status': latest['status'],
    'passed_events': sum(line.startswith('Test Passed (') for line in lines),
    'failed_events': sum(line.startswith(('Test Failed (', 'Test Errored (')) for line in lines),
    'latest_sample': latest['samples'][-1],
    'completed_qualified_executions': sum(run['status']=='PASS' for run in runs)}))
if latest['status']=='FAIL':
    print((out/(latest['label']+'.txt')).read_text(errors='replace')[-5000:])
