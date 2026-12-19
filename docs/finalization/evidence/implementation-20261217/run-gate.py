"""Run bounded sequential stabilization gates without changing machine power settings."""
import ctypes
from ctypes import wintypes
import hashlib
import json
import os
from pathlib import Path
import subprocess
import shutil
import sys
import time
from datetime import datetime, timezone

out = Path(__file__).resolve().parent
root = out.parents[3]
label = sys.argv[1]
assert label.replace('-','').isalnum()
command = sys.argv[2:]
assert command and not (out/(label+'.json')).exists(), 'Never overwrite an execution.'
environment = os.environ.copy()
environment['DTC_CONCURRENCY_TRACE'] = str(out/(label+'-concurrency.jsonl'))
record = {'label':label,'command':command,'start_utc':datetime.now(timezone.utc).isoformat(),
    'environment':'phpunit.xml forces actual dtc_testing; database suites sequential; original app behavior and deadlines retained.',
    'status':'RUNNING','samples':[]}
source_paths = ['phpunit.xml','composer.lock','package-lock.json','tests/Support/ConcurrencyTrace.php',
    'tests/Support/BrowserSessionTrace.php','tests/Support/browser-testing-router.php',
    'tests/Feature/EnrollmentReplacementConcurrencyTest.php','tests/Feature/EnrollmentTransitionConcurrencyTest.php',
    'tests/Support/enrollment-replacement-worker.php','tests/Support/enrollment-transition-worker.php',
    'tests/browser/EntranceExaminationBrowserTest.php','tests/browser/entrance-examination.cjs']
record['source_hashes_before'] = {p:hashlib.sha256((root/p).read_bytes()).hexdigest() for p in source_paths}
source_paths += ['app/Exceptions/Handler.php','app/Http/Kernel.php','app/Http/Middleware/StartSession.php','tests/Unit/NotificationPollingSessionTest.php','tests/Feature/NotificationFeedbackSessionTest.php']
source_paths = sorted(set(source_paths) | {str(p.relative_to(root)).replace('\\','/') for base in ['app','config','database','routes','resources','public/css','public/js','tests'] for p in (root/base).rglob('*') if p.is_file()})
if '--configuration' in command:
    source_paths.append(command[command.index('--configuration')+1])
record['source_hashes_before'] = {p:hashlib.sha256((root/p).read_bytes()).hexdigest() for p in source_paths}
browser_directories = set((root/'storage/framework/testing').glob('exam-browser-*'))
kernel = ctypes.windll.kernel32
kernel.SetThreadExecutionState.argtypes = [ctypes.c_uint]
kernel.SetThreadExecutionState.restype = ctypes.c_uint
previous = kernel.SetThreadExecutionState(0x80000001)
assert previous, 'Cannot establish process-scoped system-awake request.'
record['process_scoped_system_awake_request'] = True
record['power_settings_changed'] = False
def write():
    (out/(label+'.json')).write_text(json.dumps(record,indent=2),encoding='utf-8')
class MemoryStatus(ctypes.Structure):
    _fields_ = [('length',wintypes.DWORD),('load',wintypes.DWORD)] + [(name,ctypes.c_ulonglong) for name in
        ['total_physical','available_physical','total_page','available_page','total_virtual','available_virtual','available_extended']]
last_cpu = None
def sample(process):
    global last_cpu
    values = [wintypes.FILETIME() for _ in range(3)]
    assert kernel.GetSystemTimes(*(ctypes.byref(v) for v in values))
    cpu = [(v.dwHighDateTime<<32)+v.dwLowDateTime for v in values]
    percent = None
    if last_cpu:
        idle,kern,user = [b-a for a,b in zip(last_cpu,cpu)]
        if kern+user: percent = round(100*(kern+user-idle)/(kern+user),2)
    last_cpu = cpu
    memory = MemoryStatus(); memory.length = ctypes.sizeof(memory)
    assert kernel.GlobalMemoryStatusEx(ctypes.byref(memory))
    record['samples'].append({'utc':datetime.now(timezone.utc).isoformat(),'pid':process.pid,
        'elapsed_seconds':round(time.monotonic()-started,3),'running':process.poll() is None,
        'host_cpu_percent_since_previous_sample':percent,'available_physical_mib':round(memory.available_physical/1024**2,2),
        'memory_load_percent':memory.load})
    write()
try:
    started = time.monotonic()
    with (out/(label+'.txt')).open('wb') as log:
        process = subprocess.Popen(command,cwd=root,env=environment,stdout=log,stderr=subprocess.STDOUT)
        sample(process)
        while process.poll() is None:
            try: process.wait(timeout=30)
            except subprocess.TimeoutExpired: pass
            sample(process)
    record.update(exit_code=process.returncode,status='PASS' if process.returncode == 0 else 'FAIL',
        end_utc=datetime.now(timezone.utc).isoformat(),duration_seconds=round(time.monotonic()-started,3))
    record['source_hashes_after'] = {p:hashlib.sha256((root/p).read_bytes()).hexdigest() for p in source_paths}
    record['candidate_unchanged_during_execution'] = record['source_hashes_before'] == record['source_hashes_after']
    if not record['candidate_unchanged_during_execution']: record.update(status='FAIL',exit_code=1)
    gaps = [b['elapsed_seconds']-a['elapsed_seconds'] for a,b in zip(record['samples'],record['samples'][1:])]
    record['maximum_sampling_gap_seconds'] = round(max(gaps,default=0),3)
    record['uninterrupted_sampling'] = record['maximum_sampling_gap_seconds'] <= 90
    if not record['uninterrupted_sampling']: record.update(status='FAIL',exit_code=1)
    if label.startswith('rel03-browser-'):
        created = set((root/'storage/framework/testing').glob('exam-browser-*'))-browser_directories
        assert len(created) == 1, 'Cannot identify the original browser fixture directory.'
        directory = created.pop()
        destination = out/'browser-artifacts'/label
        assert not destination.exists()
        destination.mkdir()
        allowed = {'results.json','viewport-progress.json','browser-events.jsonl','session-events.jsonl','browser.out','browser.err'}
        archived = []
        for p in directory.iterdir():
            if p.is_file() and (p.suffix == '.png' or p.name in allowed):
                shutil.copyfile(p,destination/p.name)
                archived.append({'file':p.name,'sha256':hashlib.sha256(p.read_bytes()).hexdigest()})
        for p in ['tests/browser/EntranceExaminationBrowserTest.php','tests/browser/entrance-examination.cjs','tests/Support/browser-testing-router.php','tests/Support/BrowserSessionTrace.php']:
            shutil.copyfile(root/p,destination/Path(p).name)
        record['browser_artifacts'] = {'directory':str(directory),'archived_directory':str(destination),'files':archived}
except BaseException as error:
    record.update(status='FAIL',exit_code=1,harness_error=repr(error))
    raise
finally:
    record['awake_request_released'] = bool(kernel.SetThreadExecutionState(0x80000000))
    write()
print(json.dumps({k:v for k,v in record.items() if k!='samples'},indent=2))
sys.exit(record.get('exit_code',1))
