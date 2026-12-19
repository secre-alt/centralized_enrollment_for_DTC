"""Write the blocked result without claiming the unfinished preservation walk passed."""
from pathlib import Path
import runpy
import sys

sys.argv = ['batch0-documentation', '--documents-only']
runpy.run_path(str(Path(__file__).with_name('finalize-batch0.py')), run_name='__main__')
