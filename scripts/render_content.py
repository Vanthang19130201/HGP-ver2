"""Regenerate committed frontend cards from the canonical hgp-data JSON block."""
from pathlib import Path
import re,json,html
p=Path('site/index.html');s=p.read_text(encoding='utf-8-sig');d=json.loads(re.search(r'<script id="hgp-data" type="application/json">(.*?)</script>',s,re.S)[1]);esc=html.escape

def image(item):
 return f'<img src="assets/images/{item["image"]}" width="{item["width"]}" height="{item["height"]}" alt="{esc(item.get("name",item.get("title")))} — ảnh minh họa" loading="lazy">'
def bookmark(id):
 return f'<button type="button" class="icon-button bookmark" data-save="{id}" aria-label="Lưu mẫu" aria-pressed="false"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M6 3h12v18l-6-4-6 4z"/></svg></button>'
samples=[]
for i,item in enumerate(d['samples']):
 samples.append(f'<article class="sample-card" data-category="{item["categoryId"]}"><div class="sample-photo"><button class="image-button" data-detail="{item["id"]}" aria-label="Xem {esc(item["name"])}">{image(item)}</button>{bookmark(item["id"])}</div><div class="card-caption"><span class="card-index">0{i+1}</span><div><h3><button data-detail="{item["id"]}">{esc(item["name"])}</button></h3><p>{esc(item["category"])} · {esc(item["material"])}</p></div></div></article>')
projects=[]
for item in d['projects']:
 projects.append(f'<article><button class="image-button" data-project="{item["id"]}" aria-label="Xem {esc(item["title"])}">{image(item)}<span class="image-caption">Phối cảnh minh họa</span></button><h3><button class="text-title" data-project="{item["id"]}">{esc(item["title"])}</button></h3><p class="meta">Minh họa / {esc(item["material"])}</p><button class="article-link" data-project="{item["id"]}">Khám phá không gian ↗</button></article>')
articles=[]
for item in d['articles']:
 articles.append(f'<article><button class="image-button" data-article="{item["id"]}" aria-label="Đọc {esc(item["title"])}">{image(item)}</button><p class="article-category">GÓC KIẾN THỨC</p><h3>{esc(item["title"])}</h3><p>{esc(item["preview"])}</p><button class="article-link" data-article="{item["id"]}">Đọc bài viết ↗</button></article>')
for id,content in [('sample-grid',''.join(samples)),('project-grid',''.join(projects)),('article-grid',''.join(articles))]:
 # Grid blocks are generated through markers to avoid parsing nested div elements.
 start=f'<!-- generated:{id}:start -->';end=f'<!-- generated:{id}:end -->'
 if start in s:s=re.sub(re.escape(start)+r'.*?'+re.escape(end),start+content+'</div>'+end,s,flags=re.S)
 else:
  old=re.search(r'<div[^>]*id="'+id+r'"[^>]*>\s*</div>',s)
  assert old,id
  opening=old[0].split('>')[0]+'>'
  s=s[:old.start()]+opening+start+content+'</div>'+end+s[old.end():]
s=s.replace('<noscript>Vui lòng bật JavaScript để xem và lọc các mẫu nội thất.</noscript>','<noscript>Các mẫu vẫn có thể xem bên dưới; bật JavaScript để lọc, lưu mẫu và mở chi tiết.</noscript>')
p.write_text(s.replace('><','>\n<'),encoding='utf-8')
