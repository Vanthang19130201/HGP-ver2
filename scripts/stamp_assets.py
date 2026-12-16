"""Compatibility command: rebuild all shared static frontend pages."""
import runpy
from pathlib import Path
runpy.run_path(str(Path(__file__).with_name('build_frontend.py')),run_name='__main__')
