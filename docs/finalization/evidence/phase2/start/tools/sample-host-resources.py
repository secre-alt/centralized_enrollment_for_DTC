"""Read host CPU/memory via Windows APIs; do not change runtime settings."""
import ctypes
from ctypes import wintypes
from datetime import datetime, timezone
import json
from pathlib import Path
import time

class MemoryStatus(ctypes.Structure):
    _fields_ = [('length', wintypes.DWORD), ('load', wintypes.DWORD)] + [
        (name, ctypes.c_ulonglong) for name in
        ['total_physical', 'available_physical', 'total_page', 'available_page',
         'total_virtual', 'available_virtual', 'available_extended']]

def cpu_times():
    values = [wintypes.FILETIME() for _ in range(3)]
    if not ctypes.windll.kernel32.GetSystemTimes(*(ctypes.byref(v) for v in values)):
        raise ctypes.WinError()
    return [(v.dwHighDateTime << 32) + v.dwLowDateTime for v in values]

start = cpu_times()
time.sleep(1)
end = cpu_times()
idle, kernel, user = [b - a for a, b in zip(start, end)]
total = kernel + user
assert total > 0
memory = MemoryStatus()
memory.length = ctypes.sizeof(memory)
if not ctypes.windll.kernel32.GlobalMemoryStatusEx(ctypes.byref(memory)):
    raise ctypes.WinError()
assert 0 < memory.available_physical <= memory.total_physical
result = {'date_utc': datetime.now(timezone.utc).isoformat(),
          'cpu_percent_one_second': round(100 * (total - idle) / total, 2),
          'available_physical_mib': round(memory.available_physical / 1024**2, 2),
          'total_physical_mib': round(memory.total_physical / 1024**2, 2),
          'memory_load_percent': memory.load,
          'limits': 'One host sample; no process attribution or proof of failure causation. User reports no other heavy workload.'}
out = Path(__file__).resolve().parents[1]
(out / 'environment-recheck.json').write_text(json.dumps(result, indent=2), encoding='utf-8')
print(json.dumps(result, indent=2))
