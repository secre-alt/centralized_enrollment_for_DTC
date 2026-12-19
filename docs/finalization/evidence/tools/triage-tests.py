"""Group observed baseline failures without converting symptoms into root causes."""
import collections
import csv
import json
import pathlib
import re
import xml.etree.ElementTree as ET

out=pathlib.Path(__file__).resolve().parents[1]
tree=ET.parse(out/'phpunit-junit.xml')
rows=[]
for case in tree.findall('.//testcase'):
    for error in case:
        if error.tag not in ['error','failure']:continue
        message=error.text or ''
        state=re.search(r'SQLSTATE\[([^]]+)\]',message)
        table=re.search(r"Table '([^']+)' doesn't exist",message)
        column=re.search(r"Unknown column '([^']+)'",message)
        symptom=('Missing table: '+table.group(1) if table else 'Missing column: '+column.group(1) if column
                 else 'Deadlock/transaction rollback' if state and state.group(1)=='40001'
                 else 'Expected workflow text/state/side effect differs')
        rows.append({'class':case.get('class'),'test':case.get('name'),'kind':error.tag,'sqlstate':state.group(1) if state else '',
                     'symptom':symptom,'assessment':'Baseline symptom; root cause requires controlled rerun/source reproduction.',
                     'message':message})
(out/'phpunit-failures.json').write_text(json.dumps(rows,indent=2),encoding='utf-8')
with (out/'phpunit-failures.csv').open('w',newline='',encoding='utf-8') as stream:
    writer=csv.DictWriter(stream,fieldnames=[k for k in rows[0] if k!='message']);writer.writeheader()
    writer.writerows({k:v for k,v in row.items() if k!='message'} for row in rows)
groups=collections.Counter(row['symptom'] for row in rows)
print(json.dumps({'suite':tree.find('testsuite').attrib,'symptoms':dict(groups)},indent=2))
print('Non-SQL symptoms (tail excerpt):')
for row in rows:
    if not row['sqlstate']:
        print(row['test'],row['message'][-260:].replace('\n',' ')[:260])
