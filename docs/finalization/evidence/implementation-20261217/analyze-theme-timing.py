"""Characterize captured frame colors without converting diagnostics into acceptance."""
import json
import re
import sys
from collections import Counter
from pathlib import Path

out = Path(__file__).resolve().parent
root = out.parents[3]
files = list((root/'docs/finalization/evidence').glob('browser-isolated-*/theme-timing-results.json'))
assert len(files) == 1
data = json.loads(files[0].read_text())
assert len(data['cycles']) == 16 and data['errors'] == []

def rgba(value):
    numbers = [float(n) for n in re.findall(r'[\d.]+',value)]
    assert len(numbers) in [3,4], value
    return numbers[:3]+[numbers[3] if len(numbers)==4 else 1]

def luminance(color):
    channels = [n/255 for n in color]
    channels = [n/12.92 if n <= .04045 else ((n+.055)/1.055)**2.4 for n in channels]
    return sum(n*w for n,w in zip(channels,[.2126,.7152,.0722]))

assert abs((luminance([255,255,255])+.05)/(luminance([0,0,0])+.05)-21) < .00001
records = []
for cycle in data['cycles']:
    ratios, failures = [], []
    for frame in cycle['frames']:
        background = [255,255,255]
        for ancestor in reversed(frame['ancestors']):
            color = rgba(ancestor['background'])
            background = [color[i]*color[3]+background[i]*(1-color[3]) for i in range(3)]
        foreground = rgba(frame['ancestors'][0]['color'])
        foreground = [foreground[i]*foreground[3]+background[i]*(1-foreground[3]) for i in range(3)]
        light,dark = sorted([luminance(foreground),luminance(background)],reverse=True)
        ratio = (light+.05)/(dark+.05)
        ratios.append(ratio)
        if ratio < 4.5:
            failures.append({'ms':frame['ms'],'ratio':round(ratio,4),'foreground':foreground,'background':background,'frame':frame})
    records.append({k:v for k,v in cycle.items() if k!='frames'} | {
        'frames':len(ratios),'minimum_ratio':round(min(ratios),4),'below_4_5_frames':failures,
        'node_colors':dict(Counter(f['ancestors'][0]['color'] for f in cycle['frames'])),
        'animated_frames':sum(bool(f['animations']) for f in cycle['frames'])})
record = {'source':str(files[0].relative_to(root)),'cycles':records,
          'limits':'Computed-style frame characterization only; not proof of the intermittent axe cause, screenshot pixel analysis or whole-site contrast acceptance.'}
target = out/'batch-2b-theme-timing-analysis.json'
if '--frames' in sys.argv:
    print(json.dumps({'reduced_motion_first_failure':records[0]['below_4_5_frames'][0],
                      'normal_motion_first_frames':data['cycles'][8]['frames'][:2]},indent=2))
    sys.exit(0)
assert not target.exists()
target.write_text(json.dumps(record,indent=2),encoding='utf-8')
print(json.dumps({'source':record['source'],'cycles':[{k:v for k,v in r.items() if k!='below_4_5_frames'} | {'below_4_5_frames':len(r['below_4_5_frames'])} for r in records]},indent=2))
