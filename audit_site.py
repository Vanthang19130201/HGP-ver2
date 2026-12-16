"""Validate all portable static customer pages and their local references."""
from pathlib import Path
from html.parser import HTMLParser
from urllib.parse import urlsplit,unquote
import re,json
root=Path('site')
class Audit(HTMLParser):
 def __init__(self):super().__init__();self.ids=[];self.refs=[];self.h1=0;self.noindex=False
 def handle_starttag(self,t,a):
  d=dict(a)
  if 'id' in d:self.ids.append(d['id'])
  if t=='h1':self.h1+=1
  if t=='meta' and d.get('name')=='robots':self.noindex='noindex' in d.get('content','')
  if t=='img':
   assert 'alt' in d,'Missing alt attribute'
   if d.get('src'):assert d['alt'],'Missing image description'
  for k in ([] if t=='base' else ['src','href']):
   if k in d:self.refs.append(d[k])
pages=json.loads(Path('docs/frontend-routes.json').read_text(encoding='utf-8'))
for page in pages:
 p=root/page['file'];s=p.read_text(encoding='utf-8');a=Audit();a.feed(s)
 assert a.h1==1 and len(a.ids)==len(set(a.ids)),p
 assert a.noindex,p
 for ref in a.refs:
  parsed=urlsplit(ref)
  if parsed.scheme or parsed.netloc:continue
  if ref.startswith('#'):assert parsed.fragment in a.ids,(p,ref)
  else:
   target=root/unquote(parsed.path)
   assert target.is_file() or (target/'index.html').is_file(),(p,ref)
 for group in ['hgp-data','design21-data']:
  json.loads(re.search(r'<script id="'+group+r'" type="application/json">(.*?)</script>',s,re.S)[1])
for p in (root/'assets/css').glob('*.css'):
 if p.name not in ['hgp.css','pages.css','fonts.css','frontend.min.css']:continue
 for ref in re.findall(r'url\([\'\"]?([^\)\'\"]+)',p.read_text(encoding='utf-8')):
  if not ref.startswith(('data:','http')):assert (p.parent/ref).is_file(),(p,ref)
data=json.loads(re.search(r'<script id="hgp-data" type="application/json">(.*?)</script>',(root/'index.html').read_text(encoding='utf-8'),re.S)[1])
assert len(data['samples'])==12 and len({r['id'] for r in data['samples']})==12
print(json.dumps({'pages':len(pages),'one_h1_unique_ids':True,'all_local_links_assets':True,'noindex':True,'samples':12},indent=2))
