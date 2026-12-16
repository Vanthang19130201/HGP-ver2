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
 elif not r.startswith(('https:', 'http:', 'tel:', 'mailto:')):assert (Path('site')/r.split('?')[0]).is_file(),r
for f in Path('site/assets/css').glob('hgp.css'):
 for u in re.findall(r'url\([\'"]?([^\)\'\"]+)',f.read_text(encoding='utf-8')):assert (f.parent/u).exists(),u
print(json.dumps({'local_links_and_assets':'pass','one_h1':'pass','unique_ids':'pass','image_alt_text':'pass','images':a.img,'references':len(a.refs)},indent=2))

# Runtime cards are generated from a single embedded dataset.
page=Path('site/index.html').read_text(encoding='utf-8')
payload=json.loads(re.search(r'<script id="hgp-data" type="application/json">(.*?)</script>',page,re.S)[1])
for group in ['samples','projects','articles']:
 ids=[item['id'] for item in payload[group]]
 assert len(ids)==len(set(ids)),group
 for item in payload[group]:
  assert (Path('site/assets/images')/item['image']).is_file(),item['image']
  assert item['width']>0 and item['height']>0
assert len(payload['samples'])==3 and len(payload['projects'])==2
print('Central dataset: IDs, local photos and intrinsic dimensions pass.')

# Generated HTML must stay synchronized with the canonical dataset.
import html
for group,grid,field in [('samples','sample-grid','name'),('projects','project-grid','title'),('articles','article-grid','title')]:
 block=re.search(r'<!-- generated:'+grid+r':start -->(.*?)<!-- generated:'+grid+r':end -->',page,re.S)
 assert block,grid
 for item in payload[group]:
  assert html.escape(item[field]) in block[1],item['id']
  assert item['image'] in block[1],item['image']
print('Static HTML and canonical content are synchronized.')
