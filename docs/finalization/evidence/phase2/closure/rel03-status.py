"""Read execution records without launching database work."""
import json
from pathlib import Path

out = Path(__file__).resolve().parent
for name in ['rel03-remember-expiry','rel03-qualified-gate-a','rel03-qualified-http',
             'rel03-qualified-browser-1','rel03-qualified-browser-2','rel03-qualified-browser-3',
             'rel03-qualified-full-1','rel03-qualified-full-2','rel03-qualified-random',
             'rel03-qualified-javascript','rel03-qualified-build','rel03-qualified-roles']:
    p = out/(name+'.json')
    if p.exists():
        d = json.loads(p.read_text())
        print(json.dumps({'label':name,'status':d['status'],'duration':d.get('duration_seconds'),
                          'last_sample':d.get('samples',[])[-1:],
                          'candidate_unchanged':d.get('candidate_unchanged_during_execution')}))
