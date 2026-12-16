from pathlib import Path
from html.parser import HTMLParser
import re,json
class Audit(HTMLParser):
 def __init__(self):super().__init__();self.ids=[];self.refs=[];self.h1=0;self.img=0
 def handle_starttag(self,t,a):
  d=dict(a)
  if 'id' in d:self.ids.append(d['id'])
  if t=='h1':self.h1+=1
  if t=='img':
   self.img+=1
   assert d.get('alt'),'Missing alt'
  for k in ['src','href']:
   if k in d:self.refs.append(d[k])
a=Audit();a.feed(Path('site/index.html').read_text(encoding='utf-8'))
assert a.h1==1 and len(a.ids)==len(set(a.ids))
for r in a.refs:
 if r.startswith('#'):assert r[1:] in a.ids,r
 elif not r.startswith(('https:', 'http:', 'tel:', 'mailto:')):assert (Path('site')/r).is_file(),r
for f in Path('site/assets/css').glob('hgp.css'):
 for u in re.findall(r'url\([\'"]?([^\)\'\"]+)',f.read_text(encoding='utf-8')):assert (f.parent/u).exists(),u
print(json.dumps({'local_links_and_assets':'pass','one_h1':'pass','unique_ids':'pass','image_alt_text':'pass','images':a.img,'references':len(a.refs)},indent=2))
