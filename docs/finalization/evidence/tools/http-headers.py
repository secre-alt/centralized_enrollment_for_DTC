"""Read public headers and cookie attributes, discarding all cookie values."""
import http.cookies
import json
import pathlib
import urllib.error
import urllib.request

out=pathlib.Path(__file__).resolve().parents[1]
results=[]
names=['Content-Type','Cache-Control','Content-Security-Policy','X-Content-Type-Options','X-Frame-Options','Referrer-Policy','Strict-Transport-Security','Permissions-Policy','Server','X-Powered-By']
for url in ['http://127.0.0.1:8000/','http://127.0.0.1:8000/apply/status','http://127.0.0.1:8000/forgot-password','http://127.0.0.1:8000/nonexistent-audit-page']:
    try: response=urllib.request.urlopen(urllib.request.Request(url,method='HEAD'),timeout=20)
    except urllib.error.HTTPError as error: response=error
    cookies=[]
    for header in response.headers.get_all('Set-Cookie',[]):
        cookie=http.cookies.SimpleCookie();cookie.load(header)
        for name,item in cookie.items():cookies.append({'name':name,**{k:bool(item[k]) if k in ['secure','httponly'] else item[k] for k in ['path','domain','secure','httponly','samesite']}})
    results.append({'url':url,'status':response.status,'headers':{n:response.headers.get(n) for n in names},'cookies':cookies})
(out/'http-headers.json').write_text(json.dumps(results,indent=2),encoding='utf-8')
print('Captured headers and cookie flags for',len(results),'public responses; cookie values omitted.')
