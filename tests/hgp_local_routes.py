"""Read-only checks against the local PHP server."""
import json
import re
from pathlib import Path
from urllib.request import urlopen, Request
from urllib.error import HTTPError

root = Path(__file__).resolve().parents[1]
base = 'http://127.0.0.1:8182/'
routes = json.loads((root / 'docs/frontend-routes.json').read_text(encoding='utf-8'))
assert len(routes) == 48
for route in routes:
    with urlopen(base + route['url'], timeout=8) as response:
        assert response.geturl().startswith(base)
        html = response.read().decode('utf-8')
        assert html.count('<h1') == 1 and 'noindex' in html and 'PHP Warning' not in html, route['url']
        match = re.search(r'<script id="design21-data"[^>]*>(.*?)</script>',html,re.S)
        original = (root / 'site' / route['file']).read_text(encoding='utf-8')
        baseline = re.search(r'<script id="design21-data"[^>]*>(.*?)</script>', original, re.S)
        assert baseline and match, route['url']
        codes = lambda block: {r['code'] for r in json.loads(block[1])}
        assert codes(baseline) <= codes(match), route['url']
video = next((root/'site').rglob('*.mp4')).relative_to(root/'site').as_posix()
with urlopen(Request(base+video,headers={'Range':'bytes=0-15'}),timeout=8) as response:
    assert response.status==206 and len(response.read())==16
for path in ['admin/', 'admin/style.css', 'admin/admin.js', 'assets/css/frontend.min.css', 'assets/images/hgp-mark.svg']:
    with urlopen(base+path,timeout=8) as response:
        assert response.status==200 and len(response.read())>100
        if path.endswith('.css'):
            assert response.headers.get_content_type()=='text/css', path
try:
    urlopen(Request(base+'api/contact',data=b''),timeout=8)
    raise AssertionError('Missing CSRF accepted')
except HTTPError as exc:
    assert exc.code==403
print('PASS: 48 customer pages, JSON, MP4, admin, CSS, CSRF')
