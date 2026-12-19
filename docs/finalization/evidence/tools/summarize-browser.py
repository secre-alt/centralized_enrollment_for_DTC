"""Summarize execution evidence without counting repeated axe nodes as new defects."""
import collections
import json
import pathlib

out=pathlib.Path(__file__).resolve().parents[1]
summaries=[]
nodes={}
for directory in sorted(out.glob('browser-*')):
    file=directory/'audit-results.json'
    if not file.is_file():continue
    data=json.loads(file.read_text(encoding='utf-8'))
    records=data['records']
    summary={'directory':directory.name,'engine':data.get('engine','edge'),'browser_version':data.get('browserVersion'),
             'synthetic':data['synthetic'],'cases':len(records),'role_cases':dict(collections.Counter(r['role'] for r in records)),
             'role_paths':len({(r['role'],r['url']) for r in records}),'axe_scans':sum('axe' in r for r in records),
             'axe_rule_occurrences':dict(collections.Counter(v['id'] for r in records for v in r.get('axe',{}).get('violations',[]))),
             'overflow_cases':[{'role':r['role'],'url':r['url'],'theme':r['theme'],'width':r['width'],'documentWidth':r['documentWidth']} for r in records if r['documentWidth']>r['width']+1],
             'page_errors':list({error for r in records for error in r.get('errors',[])}),
             'request_failures':[{'url':url,'error':error} for url,error in {(x['url'],x['error']) for r in records for x in r.get('failedRequests',[])}],
             'non_200':list({(r['role'],r['url'],r['resolvedPath'],r['status']) for r in records if r['status']!=200}),
             'redirected_paths':list({(r['role'],r['url'],r['resolvedPath']) for r in records if r['url']!=r['resolvedPath']}),
             'harness_failures':data.get('failures',[]),'boundaries':data.get('boundaries',[]),
             'interaction_failures':[i for i in data.get('interactions',[]) if i.get('result')=='fail'],
             'network_probes':[i for i in data.get('interactions',[]) if i['type'] in ['offline-navigation','network-recovery']]}
    summaries.append(summary)
    if data['synthetic']:
        for record in records:
            for violation in record.get('axe',{}).get('violations',[]):
                for node in violation['nodes']:
                    key=(violation['id'],record['role'],record['url'],record['theme'],str(node['target']))
                    nodes.setdefault(key,{'rule':violation['id'],'impact':violation['impact'],'role':record['role'],
                                          'url':record['url'],'theme':record['theme'],'width':record['width'],**node})
(out/'browser-summary.json').write_text(json.dumps(summaries,indent=2),encoding='utf-8')
(out/'authenticated-axe-nodes.json').write_text(json.dumps(list(nodes.values()),indent=2),encoding='utf-8')
for summary in summaries:
    print(json.dumps({key:summary[key] for key in ['directory','cases','role_paths','axe_scans','axe_rule_occurrences','non_200','harness_failures']},ensure_ascii=True))
