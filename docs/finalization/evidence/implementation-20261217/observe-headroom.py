"""Read workstation headroom without changing processes or settings."""
import ctypes
from ctypes import wintypes
from datetime import datetime, timezone
import json
from pathlib import Path
import time

class MemoryStatus(ctypes.Structure):
    _fields_ = [('length', wintypes.DWORD), ('load', wintypes.DWORD)] + [
        (name, ctypes.c_ulonglong) for name in ['total_physical', 'available_physical',
        'total_page', 'available_page', 'total_virtual', 'available_virtual', 'available_extended']]

kernel = ctypes.windll.kernel32
previous = None
path = Path(__file__).with_name('headroom-after-user-response.jsonl')
for index in range(3):
    values = [wintypes.FILETIME() for _ in range(3)]
    assert kernel.GetSystemTimes(*(ctypes.byref(value) for value in values))
    cpu = [(value.dwHighDateTime << 32) + value.dwLowDateTime for value in values]
    percent = None
    if previous:
        idle, system, user = [end - start for start, end in zip(previous, cpu)]
        if system + user:
            percent = round(100 * (system + user - idle) / (system + user), 2)
    previous = cpu
    memory = MemoryStatus()
    memory.length = ctypes.sizeof(memory)
    assert kernel.GlobalMemoryStatusEx(ctypes.byref(memory))
    row = dict(utc=datetime.now(timezone.utc).isoformat(), available_physical_mib=round(
        memory.available_physical / 1024**2, 2), memory_load_percent=memory.load,
        host_cpu_percent_since_previous_sample=percent)
    with path.open('a', encoding='utf-8') as stream:
        stream.write(json.dumps(row) + '\n')
    print(json.dumps(row), flush=True)
    if index < 2:
        time.sleep(10)
