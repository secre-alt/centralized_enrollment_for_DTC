"""Observe an existing gate with bounded reads and no database connection."""
import json
import sys
import time
from pathlib import Path

out = Path(__file__).resolve().parent
label = sys.argv[1]
assert label.replace('-', '').isalnum()
while True:
    try:
        record = json.loads((out / (label + '.json')).read_text(encoding='utf-8'))
        assert record['status'] in {'RUNNING', 'PASS', 'FAIL'}
        sample = record['samples'][-1]
        progress = ''
        path = out / (label + '-events.txt')
        if path.is_file():
            with path.open('rb') as stream:
                stream.seek(max(0, stream.seek(0, 2) - 2048))
                lines = stream.read().decode('utf-8', errors='replace').splitlines()
            progress = next((line for line in reversed(lines) if line.startswith(
                ('Test Preparation Started (', 'Test Prepared (', 'Test Passed (',
                 'Test Failed (', 'Test Suite Started (', 'Test Suite Finished ('))), '')
        print(record['status'], round(sample['elapsed_seconds'] / 60, 1),
              'minutes; native_running', sample['running'], '; CPU',
              sample['host_cpu_percent_since_previous_sample'], '; free MiB',
              sample['available_physical_mib'], ';', progress, flush=True)
        if record['status'] != 'RUNNING':
            raise SystemExit(0 if record['status'] == 'PASS' else 1)
    except (json.JSONDecodeError, OSError):
        pass
    time.sleep(30)
