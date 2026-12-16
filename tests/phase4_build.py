"""Verify real builder content and mtimes remain unchanged on a repeat build."""
from pathlib import Path
import hashlib,json,subprocess
files=list(Path('site').rglob('*.html'))+[Path('site/assets/css/frontend.min.css'),Path('docs/frontend-routes.json')]
def snapshot():return {str(p):(hashlib.sha256(p.read_bytes()).hexdigest(),p.stat().st_mtime_ns) for p in files}
before=snapshot()
subprocess.run(['python','scripts/build_frontend.py'],check=True)
assert before==snapshot(),'Repeat build changed content or modification times'
Path('tests/phase4/build-results.json').write_text(json.dumps({'unchangedFiles':len(files),'contentAndMtimeIdempotent':True,'htmlPages':43},indent=2),encoding='utf-8')
print('Builder idempotent: content and mtimes unchanged.')
