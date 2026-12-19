"""Run a disposable Apache fixture using the repository access-log directive."""
import json, re, socket, subprocess, sys, time, urllib.request, urllib.error
from pathlib import Path

label=sys.argv[1]
assert re.fullmatch(r'[a-z0-9-]+',label)
root=Path.cwd(); out=root/'docs/finalization/evidence/implementation-20261217'
work=root/'tmp'/label
assert not work.exists(); work.mkdir(parents=True)
conf=(root/'docker/apache.conf').read_text(encoding='utf-8')
custom=re.search(r'^\s*CustomLog\s+\S+\s+([^\r\n]+)',conf,re.M)
assert custom
formats=re.findall(r'^\s*LogFormat\s+(.+)$',conf,re.M)
with socket.socket() as sock:
 sock.bind(('127.0.0.1',0)); port=sock.getsockname()[1]
html=work/'www'; html.mkdir(); (html/'index.html').write_text('synthetic fixture',encoding='utf-8')
log=(work/'access.log').as_posix(); err=(work/'error.log').as_posix(); pid=(work/'httpd.pid').as_posix()
config=work/'httpd.conf'
config.write_text('\n'.join(['ServerRoot "C:/xampp/apache"','ServerName 127.0.0.1',f'Listen 127.0.0.1:{port}',
 'LoadModule log_config_module modules/mod_log_config.so','LoadModule authz_core_module modules/mod_authz_core.so',
 f'PidFile "{pid}"',f'ErrorLog "{err}"',f'DocumentRoot "{html.as_posix()}"',
 f'<Directory "{html.as_posix()}">','Require all granted','</Directory>',
 r'LogFormat "%h %l %u %t \\\"%r\\\" %>s %b \\\"%{Referer}i\\\" \\\"%{User-Agent}i\\\"" combined',
 *['LogFormat '+f for f in formats],f'CustomLog "{log}" {custom.group(1).strip()}'])+'\n',encoding='utf-8')
exe='C:/xampp/apache/bin/httpd.exe'
check=subprocess.run([exe,'-t','-f',config.resolve().as_posix()],capture_output=True,text=True,timeout=20)
if check.returncode: print(check.stdout,check.stderr); sys.exit(check.returncode)
proc=subprocess.Popen([exe,'-f',config.resolve().as_posix(),'-DFOREGROUND'],stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL,creationflags=subprocess.CREATE_NO_WINDOW)
canaries=['SYNTHETIC_CAPABILITY_TOKEN_4821','synthetic.applicant4821@example.test','SYNTHETIC_REFERRER_SECRET_4821']
try:
 for i in range(100):
  try:
   with socket.create_connection(('127.0.0.1',port),timeout=.2): break
  except OSError:
   if proc.poll() is not None: raise RuntimeError('fixture server exited')
   time.sleep(.1)
 else: raise RuntimeError('fixture server did not start')
 requests=[('/activation/'+canaries[0]+'?email='+canaries[1],404),('/reset/'+canaries[0],404),('/examination/'+canaries[0],404),('/index.html?email='+canaries[1],200)]
 for path,expected in requests:
  request=urllib.request.Request(f'http://127.0.0.1:{port}'+path,headers={'Referer':'http://example.test/reset/'+canaries[2]})
  try:
   with urllib.request.urlopen(request,timeout=10) as response: assert response.status==expected
  except urllib.error.HTTPError as e: assert e.code==expected
 time.sleep(.5)
finally:
 proc.terminate(); proc.wait(timeout=10)
text=Path(log).read_text(encoding='utf-8'); found=[x for x in canaries if x in text]
lines=text.splitlines(); metadata=all(re.match(r'^127\.0\.0\.1 \[.+\] \"GET HTTP/1\.1\" (200|404) \d+ \d+$',line) for line in lines) and len(lines)==4
record={'status':'PASS' if not found and metadata else 'FAIL','synthetic_canary_count':len(canaries),'leaked_canary_count':len(found),'http_statuses':[404,404,404,200],'diagnostic_fields_verified':metadata,'log_nonempty':bool(text.strip()),'fixture':'separate loopback Apache 2.4 process and disposable workspace files; no production proxy or server tested'}
(out/(label+'-result.json')).write_text(json.dumps(record,indent=2),encoding='utf-8')
print(json.dumps(record)); sys.exit(1 if found or not metadata else 0)
