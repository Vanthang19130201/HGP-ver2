"""Build portable static customer pages. No application server or build step on hosting."""
from pathlib import Path
import html, json, re, unicodedata, hashlib, os, tempfile
from home_components import render_home, render_navigation, house_gallery
from home_evidence import workshop

ROOT = Path(__file__).resolve().parents[1]
SITE = ROOT / 'site'
def write_generated(path, content):
    """Keep a complete old/new file visible to browsers and concurrent Git snapshots."""
    path.parent.mkdir(parents=True,exist_ok=True)
    data=content.encode('utf-8')
    if path.exists() and path.read_bytes()==data:return
    with tempfile.NamedTemporaryFile(dir=path.parent,prefix='.hgp-build-',delete=False) as temp:
        temp.write(data)
        temporary=Path(temp.name)
    try:os.replace(temporary,path)
    finally:
        if temporary.exists():temporary.unlink()
records = json.loads((SITE/'assets/data/design21.json').read_text(encoding='utf-8'))
by = {r['code']: r for r in records}
home_config=json.loads((SITE/'assets/data/homepage.json').read_text(encoding='utf-8'))
esc = html.escape
def group(kind): return [r for r in records if r['kind'] == kind]
def slug(s):
    s = unicodedata.normalize('NFD', s.lower().replace('đ','d'))
    return re.sub(r'[^a-z0-9]+','-', ''.join(c for c in s if not unicodedata.combining(c))).strip('-')
sections = {'product':'mau-noi-that','service':'dich-vu','project':'du-an','article':'kien-thuc'}
for r in records:
    if r['kind'] in sections: r['url'] = sections[r['kind']]+'/'+slug(r['title'])+'/'
    if r['kind']=='product': r['id'] = {'item0':'living','item4':'kitchen','item2':'bedroom'}.get(r['code'],r['code'])
by['source-house']['url']='du-an/'+slug(by['source-house']['title'])+'/'

# Policy text describes the actual frontend, rather than the fullstack reference.
by['privacy']['body'] = 'Dữ liệu trong bản trải nghiệm\nMẫu đã lưu và các lựa chọn về công trình, hạng mục, vật liệu được giữ trên trình duyệt khi được cho phép. Bạn có thể xóa các lựa chọn tại trang nhu cầu.\nHọ tên, điện thoại và nội dung tư vấn chỉ ở trong bộ nhớ của trang. Không gửi lên máy chủ, không lưu vào bộ nhớ trình duyệt, đường dẫn hay nhật ký. Tải lại trang sẽ xóa nội dung này.\nChính sách vận hành, thời gian lưu và kênh yêu cầu xóa dữ liệu đang chờ doanh nghiệp duyệt.'

def link(text, url, primary=False): return f'<a class="pill{" primary" if primary else ""}" href="{esc(url)}">{esc(text)}</a>'
def image_dimensions(path):
    """Read supplied WebP dimensions without an image dependency or recompression."""
    data=path.read_bytes();offset=12
    assert data[:4]==b'RIFF' and data[8:12]==b'WEBP',path
    while offset+8<=len(data):
        kind=data[offset:offset+4];length=int.from_bytes(data[offset+4:offset+8],'little');chunk=data[offset+8:offset+8+length]
        if kind==b'VP8X':return 1+int.from_bytes(chunk[4:7],'little'),1+int.from_bytes(chunk[7:10],'little')
        if kind==b'VP8 ':return int.from_bytes(chunk[6:8],'little')&16383,int.from_bytes(chunk[8:10],'little')&16383
        if kind==b'VP8L':
            bits=int.from_bytes(chunk[1:5],'little');return (bits&16383)+1,((bits>>14)&16383)+1
        offset+=8+length+(length%2)
    raise ValueError(f'Unknown WebP dimensions: {path}')

image_sizes={p.stem:image_dimensions(p) for p in (SITE/'assets/images/design21').glob('*.webp')}
small_sizes={p.stem:image_dimensions(p) for p in (SITE/'assets/images/design21/small').glob('*.webp')}
medium_sizes={p.stem:image_dimensions(p) for p in (SITE/'assets/images/design21/medium').glob('*.webp')}
for entry in home_config['rooms']+home_config['materials']:
    assert by[entry['sample']]['kind']=='product' and entry['code'] in by[entry['sample']]['terms'],entry
seen_hotspots=set()
assert len(home_config['rooms'])==len(home_config['scenes'])
for room,scene in zip(home_config['rooms'],home_config['scenes']):
    product=by[scene['sample']]
    assert room['code'] in product['terms'] and scene['image'] in product['photos'],scene['id']
    assert scene['image'] in image_sizes,scene['image']
    for hotspot in scene['hotspots']:
        key=scene['id']+'-'+hotspot['id']
        assert re.fullmatch(r'[a-z0-9-]+',key) and key not in seen_hotspots,key
        assert by[hotspot['sample']]['kind']=='product' and all(isinstance(hotspot[k],(int,float)) and 0<=hotspot[k]<=100 for k in ['x','y']),hotspot
        seen_hotspots.add(key)
for slide in home_config['heroSlides']:
    assert all((SITE/'assets/images'/slide[key]).is_file() for key in ['image','mobile']),slide

def picture(name, alt, eager=False, columns=2, photo_note='ảnh minh họa'):
    width,height=image_sizes[name];small_width=small_sizes[name][0]
    sizes='(max-width:700px) calc(100vw - 32px), '+('(max-width:1000px) 46vw, 30vw' if columns==3 else '46vw')
    if columns==1:sizes='(max-width:700px) calc(100vw - 40px), (max-width:1200px) calc(100vw - 80px), 1120px'
    if columns==4:sizes='(max-width:700px) calc((100vw - 61px) / 4), (max-width:1200px) 13vw, 190px'
    candidates=[f'assets/images/design21/small/{name}.webp {small_width}w']
    if name in medium_sizes:candidates.append(f'assets/images/design21/medium/{name}.webp {medium_sizes[name][0]}w')
    candidates.append(f'assets/images/design21/{name}.webp {width}w')
    return f'<img src="assets/images/design21/{name}.webp" srcset="{", ".join(candidates)}" sizes="{sizes}" width="{width}" height="{height}" alt="{esc(alt)} — {esc(photo_note)}" {"fetchpriority=high" if eager else "loading=lazy"}>'
def figure(r, eager=False):
    fields=r.get('fields',{});credit=fields.get('photoCredit','Ảnh minh họa')
    image=picture(r['photos'][0],fields.get('photoDescription',r['title']),eager,photo_note=credit)
    if r['kind'] in ['product','project']:
        image=f'<button class="detail-photo" data-photo="0" data-album="{r["code"]}" aria-label="Xem ảnh {esc(r["title"])}">{image}<span class="photo-hint" aria-hidden="true">Xem ảnh ↗</span></button>'
    caption=f'<a href="{esc(fields["imageSource"])}" target="_blank" rel="noopener noreferrer">{esc(credit)} ↗</a>' if fields.get('imageSource') else 'Ảnh minh họa · Đối chiếu với mặt bằng thực tế'
    if r['kind']=='wood':caption='Ảnh phối màu tham khảo, không thay thế mẫu vật liệu thực tế.'
    return f'<figure>{image}<figcaption>{caption}</figcaption></figure>'
def paragraphs(s):
    lines=[p for p in s.split('\n') if p]
    return ''.join(f'<h2>{esc(p)}</h2>' if len(lines)>1 and len(p)<90 and not re.search(r'[.!?…]$',p) else f'<p>{esc(p)}</p>' for p in lines)
def save(r): return f'<button type="button" class="pill" data-save="{r["id"]}" aria-pressed="false">Lưu mẫu</button>'
def card(r,eager=False):
    terms=' · '.join(by[t]['title'] for t in r['terms'] if t.startswith(('room','wood')))
    controls = f'<button type="button" class="icon-button bookmark" data-save="{r["id"]}" aria-label="Lưu {esc(r["title"])}" aria-pressed="false"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M6 3h12v18l-6-4-6 4z"/></svg></button>' if r['kind']=='product' else ''
    meta=r['fields'].get('topic','GÓC KIẾN THỨC') if r['kind']=='article' else terms or ('DỊCH VỤ / 0'+str(int(r['code'][1:])+1) if r['kind']=='service' else 'Phối cảnh minh họa')
    description=f'<p class="card-body">{esc(r["fields"].get("summary",r["body"]))}</p>' if r['kind'] in ['service','article'] else ''
    if r['kind']=='article':
        return f'<article class="editorial-card journal-card" data-kind="article" data-code="{r["code"]}" data-terms="{" ".join(r["terms"])}"><a class="card-image" href="{r["url"]}">{picture(r["photos"][0],r["fields"].get("photoDescription",r["title"]),eager,3,photo_note=r["fields"].get("photoCredit","ảnh tham khảo"))}</a><p class="card-meta">{esc(meta)}</p><h2><a href="{r["url"]}">{esc(r["title"])}</a></h2>{description}<a class="text-link" href="{r["url"]}">Đọc bài viết ↗</a></article>'
    return f'<article class="editorial-card" data-kind="{r["kind"]}" data-code="{r["code"]}" data-terms="{" ".join(r["terms"])}"><div class="card-image-wrap"><a class="card-image" href="{r["url"]}">{picture(r["photos"][0],r["fields"].get("photoDescription",r["title"]),eager,3 if r["kind"] in ["product","service"] else 2,photo_note=r["fields"].get("photoCredit","ảnh minh họa"))}</a>{controls}</div><div class="card-meta">{esc(meta)}</div><h2><a href="{r["url"]}">{esc(r["title"])}</a></h2>{description}<div class="card-actions"><a class="text-link" href="{r["url"]}">Khám phá ↗</a></div></article>'
def intro(title, text='', eyebrow='HOÀNG GIA PHÁT'):
    return f'<div class="page-intro"><p class="eyebrow">{eyebrow}</p><h1 tabindex="-1">{esc(title)}</h1>{f"<p>{esc(text)}</p>" if text else ""}</div>'
def grid(items,priority=False):
    kinds={r['kind'] for r in items};family=' grid-'+next(iter(kinds)) if len(kinds)==1 else ''
    return '<div class="editorial-grid'+family+'">'+''.join(card(r,priority and i==0) for i,r in enumerate(items))+'</div>'
def related_products(r):
    def score(item):return sum(5 if t.startswith('room') else 3 if t.startswith('wood') else 1 for t in set(item['terms']) & set(r['terms']))
    return sorted([x for x in group('product') if x!=r],key=score,reverse=True)[:3]
def sample_facts(r):
    rows=[('Không gian',' · '.join(by[t]['title'] for t in r['terms'] if t.startswith('room'))),('Vật liệu gợi ý',' · '.join(by[t]['title'] for t in r['terms'] if t.startswith('wood'))),('Hạng mục',' · '.join(by[t]['title'] for t in r['terms'] if t.startswith('piece')))]
    return '<section class="sample-facts"><h2>Định hướng cho mẫu này</h2><dl>'+''.join('<dt>'+a+'</dt><dd>'+esc(b)+'</dd>' for a,b in rows if b)+'</dl><p>Kích thước, vật liệu, bề mặt và phụ kiện cần được đối chiếu với nhu cầu thực tế trước khi đặt làm.</p></section>'
def service_preparation(r):
    return '<section class="service-preparation"><h2>Trước buổi trao đổi</h2><ul><li>Không gian và hạng mục bạn muốn làm.</li><li>Ảnh hiện trạng, mặt bằng hoặc kích thước đã có.</li><li>Mong muốn về công năng, chất liệu và cách sử dụng.</li></ul></section>'
def service_scope(r):
    return '<section class="service-scope"><h2>Những nội dung cần thống nhất</h2><div class="scope-notes">'+''.join(f'<article><span class="meta">0{i+1}</span><h3>{esc(x["title"])}</h3><p>{esc(x["text"])}</p></article>' for i,x in enumerate(r['fields']['discussion']))+'</div></section>'
def product_guides(r):
    matches=[x for x in group('article') if set(x['terms'])&set(r['terms'])]
    chosen=[*matches,by['post4'],by['post5']];unique=[]
    for x in chosen:
        if x not in unique:unique.append(x)
    return '<nav class="product-guides" aria-label="Hướng dẫn cho mẫu nội thất"><p>Đọc trước khi đặt làm</p>'+''.join(f'<a href="{x["url"]}">{esc(x["title"])} <span aria-hidden="true">↗</span></a>' for x in unique[:2])+'</nav>'
def source_feature():
    r=by['source-house']
    return f'''<article id="nha-pho" class="source-project-feature">
      {house_gallery(r,picture,cover=2)}
      <div class="source-project-copy"><div class="project-title">
      <h2><a href="{r['url']}">Nhà phố gỗ tự nhiên</a></h2><span>04 ảnh</span></div>
      <p>Từ lối vào đến cầu thang, những mảng gỗ sáng màu bao quanh thang máy và mở ra thành từng ô trang trí.</p></div>
      <div class="house-actions">
      <div class="actions">{link('Xem công trình',r['url'],True)}<a class="text-link" href="tu-van/?context=source-house">Nhận tư vấn ↗</a></div>
      <p class="meta"><a href="{esc(r['fields']['source'])}" target="_blank" rel="noopener noreferrer">Nguồn ảnh · Nội thất Hoàng Gia Phát ↗</a></p></div>
    </article>'''

def portfolio():
    films=workshop(home_config['workshopVideos'],'<span>02 video</span>',portfolio=True)
    jump='<a href="du-an/#hanh-trinh-thi-cong">Biệt thự</a>' if films else ''
    heading=f'''<header class="portfolio-head">
      <h1 tabindex="-1">Dự án nội thất</h1>
      <nav aria-label="Danh mục dự án">{jump}<a href="du-an/#nha-pho">Nhà phố</a><a href="du-an/#phoi-canh">Xem phối cảnh ↓</a></nav>
    </header>'''
    albums=''
    for r in group('project'):
        title=esc(r['title'])
        images=''.join(f'<a href="{r["url"]}?photo={i}" aria-label="{title} · Xem ảnh {i+1}">{picture(photo,title,columns=3)}</a>' for i,photo in enumerate(r['photos']))
        albums+=f'''<article class="portfolio-album">
          <div class="portfolio-mosaic">{images}</div>
          <h3><a href="{r['url']}">{title} <span aria-hidden="true">↗</span></a></h3>
          <p class="meta">Phối cảnh minh họa · {len(r['photos'])} ảnh</p>
        </article>'''
    return heading+'<div class="built-projects">'+films+source_feature()+'</div>'+f'''<section class="grid-project" id="phoi-canh">
        <div class="portfolio-caption"><div><p class="p-label">Phối cảnh minh họa</p><h2>Cảm hứng cho không gian sống</h2></div><a class="text-link" href="mau-noi-that/">Xem mẫu nội thất ↗</a></div>
        <div class="portfolio-pair">{albums}</div>
      </section>'''
def source_project_page():
    r=by['source-house'];f=r['fields'];parts=f['detailSections']
    credit=f'<a href="{esc(f["source"])}" target="_blank" rel="noopener noreferrer">Ảnh từ website Hoàng Gia Phát · Xem bài đăng gốc ↗</a>'
    def photo(i,hero=False):
        part=parts[i]
        return f'<button class="source-photo" data-album="source-house" data-photo="{i}" type="button" aria-label="Xem ảnh {esc(part["title"])}">{picture(part["photo"],part["title"],hero,photo_note="ảnh từ website Hoàng Gia Phát")}<span>Xem ảnh {i+1} / 4 ↗</span></button>'
    body='<nav class="breadcrumb" aria-label="Đường dẫn">'+link('← Dự án và cảm hứng','du-an/')+'</nav>'+intro(r['title'],r['body'],'TƯ LIỆU CÔNG TRÌNH')
    body+='<div class="source-project-intro"><figure>'+photo(0,True)+'<figcaption>'+credit+'</figcaption></figure><div class="prose"><h2>'+esc(parts[0]['title'])+'</h2><p>'+esc(parts[0]['text'])+'</p><dl class="source-facts"><dt>Không gian</dt><dd>Nhà phố</dd><dt>Hạng mục thể hiện</dt><dd>Vách gỗ, ô trang trí, cầu thang và mặt tiền</dd><dt>Bộ ảnh</dt><dd>4 ảnh từ cùng bài đăng</dd></dl><p class="meta">Dùng bộ ảnh để trao đổi ý tưởng. Phương án cụ thể cần được đối chiếu với hiện trạng và mẫu vật liệu thực tế.</p><div class="actions">'+link('Tư vấn hạng mục tương tự','tu-van/?context=source-house',True)+link('Chuẩn bị nhu cầu','nhu-cau/?context=source-house')+'</div></div></div>'
    body+='<section class="source-story-section"><h2>Nhìn gần từng hạng mục</h2><div class="source-story-grid">'+''.join('<article>'+photo(i)+'<h3>'+esc(parts[i]['title'])+'</h3><p>'+esc(parts[i]['text'])+'</p></article>' for i in range(1,len(parts)))+'</div></section>'
    body+='<aside class="source-followup"><h2>Áp dụng cho không gian của bạn</h2><p>Ghi lại hạng mục bạn quan tâm và chuẩn bị ảnh hiện trạng để buổi trao đổi cụ thể hơn.</p><div class="actions">'+link('Trao đổi về bộ ảnh này','tu-van/?context=source-house',True)+link('Chọn vật liệu','vat-lieu/')+'</div></aside>'
    return body
def article_page(r):
    f=r['fields'];sections=f['sections'];photo=r['photos'][0];portrait=image_sizes[photo][1]>image_sizes[photo][0]
    source=f'<a href="{esc(f["imageSource"])}" target="_blank" rel="noopener noreferrer">{esc(f["photoCredit"])} ↗</a>'
    hero=f'<figure class="journal-hero{" is-portrait" if portrait else ""}">{picture(photo,f["photoDescription"],True,photo_note=f["photoCredit"])}<figcaption>{source}</figcaption></figure>'
    toc='<nav class="article-toc" aria-label="Mục lục bài viết"><p>Trong bài viết</p>'+''.join(f'<a href="{r["url"]}#muc-{i+1}"><span>{i+1:02}</span>{esc(s["heading"])}</a>' for i,s in enumerate(sections))+'</nav>'
    copy=''.join(f'<section id="muc-{i+1}" class="article-section" tabindex="-1"><h2>{esc(s["heading"])}</h2><p>{esc(s["text"])}</p></section>' for i,s in enumerate(sections))
    checklist='<aside class="article-checklist"><h2>Ghi lại trước khi trao đổi</h2><ul>'+''.join('<li>'+esc(t)+'</li>' for t in f['checklist'])+'</ul></aside>'
    source_links=' · '.join(f'<a href="{esc(u)}" target="_blank" rel="noopener noreferrer">Website Hoàng Gia Phát ↗</a>' for u in f['sources'])
    consult='<div class="article-consult"><h2>Trao đổi cho không gian của bạn</h2><p>Mỗi mặt bằng có nhu cầu khác nhau. Bạn có thể chuẩn bị ảnh hiện trạng và những điều muốn làm rõ để bắt đầu buổi trao đổi.</p><div class="actions">'+link('Tư vấn về chủ đề này','tu-van/?context='+r['code'],True)+link('Khám phá mẫu nội thất','mau-noi-that/'+('?room='+r['terms'][0] if r['terms'] else ''))+'</div></div>'
    related=sorted([x for x in group('article') if x!=r],key=lambda x:len(set(x['terms'])&set(r['terms'])),reverse=True)[:3]
    return '<nav class="breadcrumb" aria-label="Đường dẫn">'+link('← Kiến thức nội thất','kien-thuc/')+'</nav>'+intro(r['title'],f['summary'],f['topic'])+hero+'<div class="article-reading-layout">'+toc+'<article class="prose article-copy">'+copy+checklist+'<p class="article-source-note">Nội dung hướng dẫn tham khảo, cần đối chiếu với hiện trạng và phương án cụ thể. Tư liệu tham khảo: '+source_links+'</p>'+consult+'</article></div><section class="related"><div class="section-heading"><h2>Đọc tiếp</h2>'+link('Tất cả bài viết ↗','kien-thuc/')+'</div>'+grid(related)+'</section>'
def note(text,label=''): return '<div class="editorial-note">'+(f'<p class="note-label">{esc(label)}</p>' if label else '')+esc(text)+'</div>'
def steps(current): return '<ol class="journey-steps" aria-label="Các bước chuẩn bị nhu cầu">'+''.join(f'<li class="{"is-complete" if i<current else ""}" {"aria-current=step" if i==current else ""}>{link(t,u)}</li>' for i,(t,u) in enumerate([('01 · Nhu cầu','nhu-cau/'),('02 · Hạng mục','nhu-cau/hang-muc/'),('03 · Tóm tắt','nhu-cau/tom-tat/')]))+'</ol>'
def choices(name, values, multiple=False):
    return '<div class="choice-grid">'+''.join(f'<label class="choice"><input type="{"checkbox" if multiple else "radio"}" name="{name}" value="{v}"><span>{esc(t)}'+(f'<small>{esc(by[v]["body"])}</small>' if v in by and by[v]['kind']=='item' and by[v]['body'] else '')+'</span></label>' for v,t in values)+'</div>'
def fieldset(legend, contents): return f'<fieldset><legend>{legend}</legend>{contents}</fieldset>'

css_parts=[(SITE/'assets/css'/name).read_text(encoding='utf-8') for name in ['bootstrap-base.css','fonts.css','hgp.css','pages.css','reference-match.css','header-footer.css','customer-experience.css','footer-studio.css','knowledge.css','content-completion.css','final-refinement.css','premium-home.css','workshop.css','portfolio.css']]
css='\n'.join(css_parts)
for material in home_config['materials']:
    photo=by[material['sample']]['photos'][0]
    css+=f'\n[data-material="{material["code"]}"]{{--grain:url(../images/design21/small/{photo}.webp)}}'
css=re.sub(r'/\*(?!\!)[\s\S]*?\*/','',css)
css=re.sub(r'\s+',' ',css)
css=re.sub(r'\s*([{}:;,])\s*',r'\1',css)
write_generated(SITE/'assets/css/frontend.min.css',css)
template=(ROOT/'templates/home.html').read_text(encoding='utf-8')
old_data={'featured':['living','item1','bedroom']}
old_data['heroSlides']=home_config['heroSlides']
old_data['samples']=[dict(id=r['id'],code=r['code'],url=r['url'],name=r['title'],image='design21/'+r['photos'][0]+'.webp',width=image_sizes[r['photos'][0]][0],height=image_sizes[r['photos'][0]][1],smallWidth=small_sizes[r['photos'][0]][0],category=by[next(t for t in r['terms'] if t.startswith('room'))]['title'],categoryId={'room0':'living','room1':'kitchen','room2':'bedroom'}[next(t for t in r['terms'] if t.startswith('room'))],material=by[next(t for t in r['terms'] if t.startswith('wood'))]['title']) for r in group('product')]
featured=[next(r for r in group('product') if r['id']==id) for id in old_data['featured']]
homecards=''
for i,r in enumerate(featured):
    item=next(x for x in old_data['samples'] if x['id']==r['id'])
    homecards+=f'<article class="sample-card" data-category="{item["categoryId"]}"><div class="sample-photo"><a class="image-button" href="{r["url"]}">{picture(r["photos"][0],r["title"],columns=3)}</a><button class="icon-button bookmark" data-save="{r["id"]}" aria-label="Lưu mẫu" aria-pressed="false"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M6 3h12v18l-6-4-6 4z"/></svg></button></div><div class="card-caption"><span class="card-index">0{i+1}</span><div><h3><a href="{r["url"]}">{esc(r["title"])}</a></h3><p>{item["category"]} · {item["material"]}</p></div></div></article>'
homeprojects=''.join('<article><a class="image-button" href="'+r['url']+'">'+picture(r['photos'][0],r['title'])+'<span class="image-caption">Phối cảnh minh họa</span></a><h3><a href="'+r['url']+'">'+esc(r['title'])+'</a></h3><p class="meta">Phối cảnh minh họa · Album 3 ảnh</p><a class="article-link" href="'+r['url']+'">Khám phá không gian ↗</a></article>' for r in group('project'))

template=template.replace('<!-- premium:home -->',render_home(by,home_config,picture,homecards,homeprojects,(ROOT/'templates/partials/home-work.html').read_text(encoding='utf-8'),(ROOT/'templates/partials/home-hero.html').read_text(encoding='utf-8')))
template=re.sub(r'<script id="hgp-data" type="application/json">.*?</script>','<script id="hgp-data" type="application/json">'+json.dumps(old_data,ensure_ascii=False,separators=(',',':'))+'</script>',template,flags=re.S)
template=re.sub(r'<link rel="preconnect"[^>]*>\s*','',template)
template=re.sub(r'<link href="https://fonts.googleapis.com/[^>]*>', '<link href="assets/css/fonts.css" rel="stylesheet">',template)
template=template.replace('assets/css/bootstrap.min.css','assets/css/bootstrap-base.css')
template=template.replace('<head>','<head>\n<base href="{{BASE}}">')
template=template.replace('</head>','<link href="assets/css/pages.css" rel="stylesheet">\n<script src="assets/js/premium.js" defer></script>\n<script src="assets/js/pages.js" defer></script>\n<meta name="robots" content="noindex,nofollow">\n</head>')
template=re.sub(r'<dialog id="info-dialog".*?</dialog>', '', template, flags=re.S)
template=template.replace('<h1>', '<h1 tabindex="-1">')
template=template.replace('<body id="top">','<body id="top" data-page="{{PAGE}}">')
runtime_records=[{**r,'fields':{k:v for k,v in r['fields'].items() if k not in ['sections','checklist']}} if r['kind']=='article' else r for r in records if r['kind'] in ['product','project','service','article','category','wood','item','reference']]
template=template.replace('</body>','<script id="design21-data" type="application/json">'+json.dumps(runtime_records,ensure_ascii=False,separators=(',',':')).replace('</','<\\/')+'</script>\n<dialog id="photo-viewer" aria-labelledby="photo-title"><div class="viewer-bar"><h2 id="photo-title">Ảnh nội thất</h2><button class="pill" data-zoom>Phóng to</button><button class="pill" data-viewer-close>Đóng</button></div><div class="viewer-stage"><img alt="" draggable="false"></div><div class="viewer-bar"><button class="pill" data-photo-prev aria-label="Ảnh trước">←</button><p data-photo-caption aria-live="polite"></p><button class="pill" data-photo-next aria-label="Ảnh sau">→</button></div><a class="pill" data-photo-related hidden>Khám phá mẫu liên quan ↗</a></dialog>\n</body>')
routes={'search':'tim-kiem/','saved':'da-luu/','estimate':'du-toan/','contact':'tu-van/','faq':'cau-hoi/','warranty':'bao-hanh/','privacy':'bao-mat/','terms':'dieu-khoan/','process':'quy-trinh/','materials':'vat-lieu/','about':'gioi-thieu/'}
def convert_button(m):
    attrs,body=m[1],m[2]
    found=re.search(r'data-(info|detail|project|article|need)="([^"]+)"',attrs)
    if not found:
        if 'data-select-categories' not in attrs: return m[0]
        dest='nhu-cau/'
    else:
        kind,key=found.groups()
        if kind=='info': dest=routes.get(key,'nhu-cau/')
        elif kind=='detail': dest=next(r['url'] for r in group('product') if r['id']==key)
        elif kind in ['project','article']:
            legacy={'house':'project0','apartment':'project1','kitchen-guide':'post0','bedroom-guide':'post1'}
            dest=by[legacy[key]]['url']
        else:
            match=next((r for r in records if r['title']==key and r['kind']=='service'),None)
            area=next((r for r in records if r['title']==key and r['code'].startswith('area')),None)
            dest=match['url'] if match else 'nhu-cau/'+('?area='+area['code'] if area else '')
    if found and found[1]=='project': attrs=re.sub(r'aria-label="([^"]*)"',lambda m:'aria-label="'+m[1]+' · Phối cảnh minh họa"',attrs)
    attrs=re.sub(r'\s*(data-(?:info|detail|project|article|need)="[^"]*"|data-select-categories|type="button")','',attrs)
    return f'<a{attrs} href="{dest}">{body}</a>'
template=re.sub(r'<button([^>]*(?:data-(?:info|detail|project|article|need)="[^"]*"|data-select-categories)[^>]*)>(.*?)</button>',convert_button,template,flags=re.S)
anchors={'#top':'./','#mau-noi-that':'mau-noi-that/','#dich-vu':'dich-vu/','#du-an':'du-an/','#gioi-thieu':'gioi-thieu/','#kien-thuc':'kien-thuc/','#lien-he':'tu-van/','#quy-trinh':'quy-trinh/'}
for old,new in anchors.items(): template=template.replace('href="'+old+'"','href="'+new+'"')
desktop_nav,mobile_nav=render_navigation(by,home_config,picture)
for destination in desktop_nav:
    needle='<a href="'+destination+'">'+('Mẫu nội thất' if destination.startswith('mau') else 'Dịch vụ')+'</a>'
    template=template.replace(needle,desktop_nav[destination],1)
    template=template.replace(needle,mobile_nav[destination],1)
room_links='<details class="footer-room-links"><summary>Không gian nội thất</summary>'+''.join('<a href="mau-noi-that/?room='+e['code']+'">'+esc(by[e['code']]['title'])+'</a>' for e in home_config['rooms'])+'</details>'
template=template.replace('<h3>Khám phá</h3>','<h3>Khám phá</h3>'+room_links)
# Keep top links as local scrolling controls, even on a subpage.
template=template.replace('href="./">Về đầu trang','href="#top" data-top>Về đầu trang')
# The canonical template owns the complete shared footer.
# Preserve customer images while matching the supplied ZIP composition.
image_names={'living-warm-wood':'tu-trang-tri','kitchen-island':'bep-dao','bedroom-wood':'ngu-oc-cho','living-sunlight':'sanh','kitchen-light-wood':'bep-soi','wardrobe':'tu-kich-tran','living-tv-wall':'can-ho','kitchen-dark-wood':'bep-lien-phong','tv-console':'ban-tra','living-display-shelves':'vach-tivi','kitchen-window':'bep-chu-u','armchairs':'sofa','workshop':'xuong'}
for old,new in image_names.items(): template=template.replace('assets/images/'+old+'.jpg','assets/images/design21/'+new+'.webp')
template=template.replace('id="hero-image" src="assets/images/design21/can-ho.webp"', 'id="hero-image" src="assets/images/design21/hero-can-ho.webp"')
template=re.sub(r'(<img id="hero-image"[^>]*>)',r'<picture><source media="(max-width:700px)" srcset="assets/images/design21/hero-can-ho-768.webp">\1</picture>',template)
template=template.replace('</head>', '<link rel="preload" href="assets/fonts/lora-latin-400-normal-DnxXpLNu.woff2" as="font" type="font/woff2" crossorigin>\n<link rel="preload" href="assets/fonts/inter-latin-400-normal-C38fXH4l.woff2" as="font" type="font/woff2" crossorigin>\n</head>')
template=re.sub(r'<link href="assets/css/(?:fonts|hgp|pages|bootstrap-base)\.css[^>]*>','',template)
template=template.replace('</head>','{{HERO_PRELOAD}}<link href="assets/css/frontend.min.css" rel="stylesheet"></head>')

manifest=[]
def emit(url, title, body, page='content'):
    s=template
    if url:
        body=body.replace('data-listing-note></p>','data-listing-note>Ảnh minh họa</p>')
        s=re.sub(r'<main\b[^>]*>.*?</main>',f'<main id="main" class="page-main wrap" data-view="{page}">{body}</main>',s,flags=re.S)
        s=re.sub(r'<title>.*?</title>','<title>'+esc(title)+' — Hoàng Gia Phát</title>',s)
        s=re.sub(r'<meta name="description"[^>]*>','<meta name="description" content="'+esc(title)+' — Bản trải nghiệm nội thất Hoàng Gia Phát.">',s)
    depth=len([p for p in url.split('/') if p]) if not url.endswith('.html') else 0
    s=s.replace('{{BASE}}','../'*depth or './').replace('{{PAGE}}',page if url else 'home')
    s=s.replace('{{HERO_PRELOAD}}','<link rel="preload" href="assets/images/design21/hero-can-ho-768.webp" as="image" media="(max-width:700px)" fetchpriority="high"><link rel="preload" href="assets/images/design21/hero-can-ho.webp" as="image" media="(min-width:701px)" fetchpriority="high">' if not url else '')
    if page=='saved':s=s.replace('<div data-saved-grid>','<p data-saved-warning class="editorial-note" hidden>Trình duyệt chưa cho phép lưu mẫu lâu dài. Lựa chọn chỉ được giữ khi trang còn mở.</p><div data-saved-grid>')
    for asset in ['assets/css/frontend.min.css','assets/js/main.js','assets/js/premium.js','assets/js/pages.js']:
        if not (SITE/asset).exists(): continue
        version=hashlib.sha256((SITE/asset).read_bytes()).hexdigest()[:12]
        s=re.sub(re.escape(asset)+r'(?:\?v=[^"\s]+)?',asset+'?v='+version,s)
    s=re.sub(r'>\s+<','><',s)
    p=SITE/(url+'index.html' if not url.endswith('.html') else url);write_generated(p,s)
    manifest.append({'url':url,'title':title,'page':page,'file':str(p.relative_to(SITE)).replace('\\','/')})

emit('', 'Trang chủ','', 'home')
for kind in ['service','project','article']:
    title={'service':'Dịch vụ nội thất','project':'Cảm hứng không gian','article':'Kiến thức nội thất'}[kind]
    description={'service':'Từ bản vẽ đến lắp đặt. Chọn một dịch vụ hoặc bắt đầu với phương án trọn gói.','project':'Khám phá cách chất liệu và bố cục kết nối từng góc trong ngôi nhà.','article':'Những điều cần quan sát, đo đạc và cân nhắc trước khi đặt làm nội thất.'}[kind]
    listing=intro(title,description)+'<p class="listing-disclaimer meta" data-listing-note></p>'+grid(group(kind))
    if kind=='project':
        title='Dự án nội thất'
        listing=portfolio()
    if kind=='article':listing=intro('Kiến thức cho không gian sống','Từ cách đo đạc đến lựa chọn vật liệu: những hướng dẫn để bạn chuẩn bị rõ ràng hơn trước khi làm nội thất.','GÓC KIẾN THỨC')+f'<p class="journal-intro-note">{len(group(kind))} bài hướng dẫn · Ảnh tham khảo từ website Hoàng Gia Phát</p>'+grid(group(kind),priority=True)+'<aside class="journal-help"><h2>Bắt đầu từ hiện trạng của bạn</h2><p>Lưu vài ảnh yêu thích và ghi lại điều bạn muốn cải thiện. Không cần có sẵn một phương án hoàn chỉnh trước buổi trao đổi.</p>'+link('Chuẩn bị nhu cầu','nhu-cau/',True)+'</aside>'
    emit(sections[kind]+'/',title,listing,'listing')
    for r in group(kind):
        if kind=='article':
            emit(r['url'],r['title'],article_page(r),'article')
            continue
        body='<nav class="breadcrumb" aria-label="Đường dẫn">'+link('← '+title,sections[kind]+'/')+'</nav>'+intro(r['title'],eyebrow={'service':'DỊCH VỤ','project':'DỰ ÁN MINH HỌA','article':'GÓC KIẾN THỨC'}[kind])
        body+='<div class="detail-layout service-'+r['code']+'">'+figure(r,True)+'<div class="prose">'+paragraphs(r['body'])
        if kind=='project' or r['fields'].get('tip'):body+=note(r['fields'].get('tip','Chuẩn bị kích thước, ảnh hiện trạng và các yêu cầu về vật liệu trước khi trao đổi.'),'Góc nhìn không gian' if kind=='project' else 'Trước khi bắt đầu')
        body+='<div class="actions">'+link('Tư vấn dịch vụ này' if kind=='service' else 'Tư vấn không gian này' if kind=='project' else 'Trao đổi tư vấn','tu-van/?context='+r['code'],True)+link('Chuẩn bị nhu cầu','nhu-cau/?service='+r['code'] if kind=='service' else 'nhu-cau/?context='+r['code'])+'</div>'
        if kind=='service':body+=service_preparation(r)
        body+='</div></div>'
        if kind=='service':
            body+=service_scope(r)
            body+='<nav class="service-resources" aria-label="Chuẩn bị cho dịch vụ">'+link('Quy trình làm việc ↗','quy-trinh/')+link('Tìm hiểu vật liệu ↗','vat-lieu/')+'</nav><section class="related"><h2>Các dịch vụ khác</h2>'+grid([x for x in group('service') if x!=r][:2])+'</section>'
        if kind=='article':
            body+='<section class="related"><h2>Đọc tiếp</h2>'+grid([x for x in group('article') if x!=r])+'</section>'
        if kind=='project':
            body+='<section class="album"><h2>Từng góc không gian</h2><p class="meta">Album 3 ảnh minh họa · Mở ảnh để vuốt hoặc dùng phím mũi tên</p><div class="editorial-grid">'+''.join(f'<button class="album-image" data-photo="{i}" data-album="{r["code"]}">{picture(photo,r["title"])}<span>0{i+1} / 03 · Xem ảnh ↗</span></button>' for i,photo in enumerate(r['photos']))+'</div></section>'
            related=related_products(r)
            body+='<section class="related"><h2>Mẫu cho không gian này</h2>'+grid(related)+'</section>'
        emit(r['url'],r['title'],body,kind)

emit(by['source-house']['url'],by['source-house']['title'],source_project_page(),'project')

def catalog_options(name,label,kind):
    options=[('', 'Tất cả')]+[(r['code'],r['title']) for r in group(kind)]
    return f'<fieldset class="catalog-option-group"><legend>{label}</legend><input type="hidden" name="{name}" form="catalog-filters" value=""><div class="catalog-options">'+''.join(f'<button type="button" class="pill" data-catalog-choice="{name}" data-value="{value}" aria-pressed="{"true" if not value else "false"}">{esc(title)}</button>' for value,title in options)+'</div></fieldset>'
filters='<div class="catalog-filter-fields">'+catalog_options('room','Không gian','category')+catalog_options('wood','Loại gỗ','wood')+'</div>'
catalog=intro('Mẫu nội thất','Tìm ý tưởng phù hợp với không gian của bạn.')+'<form id="catalog-filters"><div class="catalog-tools"><div class="catalog-search"><label class="visually-hidden" for="sample-query">Tìm mẫu nội thất</label><input id="sample-query" type="search" name="sample-query" maxlength="100" placeholder="Tìm mẫu, không gian, vật liệu…"><button class="pill filter-toggle" type="button" data-filter-open hidden>Bộ lọc <span data-filter-count hidden>0</span></button></div><div data-filter-inline>'+filters+'</div><div class="catalog-reference-actions"><button class="text-link" type="button" data-clear-filters data-reference-reset>Đặt lại</button><a class="text-link" href="da-luu/" data-reference-saved>Mẫu đã lưu ↗</a></div></div></form><div data-filter-chips class="filter-chips" role="group" aria-label="Điều kiện đang áp dụng"></div><p data-result-count role="status"></p>'+grid(group('product'),priority=True)+'<div class="empty-state" data-empty hidden><h2>Chưa có mẫu phù hợp</h2><p>Thử bỏ bớt điều kiện để khám phá các mẫu khác.</p><button type="button" class="pill" data-clear-filters>Đặt lại bộ lọc</button></div>'
emit('mau-noi-that/','Mẫu nội thất',catalog,'catalog')
for r in group('product'):
    tags=' / '.join(by[t]['title'] for t in r['terms'] if t.startswith(('room','wood')))
    body='<nav class="breadcrumb" aria-label="Đường dẫn">'+link('← Mẫu nội thất','mau-noi-that/')+link('Mẫu đã lưu','da-luu/')+'</nav><div class="detail-layout"><div class="product-media">'+figure(r,True)+'<div class="actions">'+save(r)+f'<button type="button" class="text-link" data-share="{r["code"]}" hidden>Chia sẻ ↗</button>'+'</div></div><div class="prose product-copy">'+intro(r['title'],eyebrow=tags)+paragraphs(r['body'])+'<div class="actions product-journey">'+link('Tư vấn mẫu này','tu-van/?context='+r['code'],True)+link('Thêm vào nhu cầu','nhu-cau/?sample='+r['code'])+'</div>'+sample_facts(r)+note(r['fields'].get('tip',''),'Trước khi đặt làm')+'</div></div>'
    body+=product_guides(r)
    body+='<section class="related"><h2>Cùng chất liệu, khác góc nhìn</h2>'+grid(related_products(r))+'</section>'
    body+='<section class="related recent-section" data-recent-section hidden><div class="section-heading"><h2>Mẫu vừa xem</h2><button type="button" class="text-link" data-clear-recent>Xóa lịch sử</button></div><div class="editorial-grid grid-product" data-recent-grid></div></section>'
    emit(r['url'],r['title'],body,'product')
emit('da-luu/','Mẫu đã lưu',intro('Những mẫu bạn muốn giữ lại','Lưu lại một góc nhìn. Trở lại khi bạn đã sẵn sàng bắt đầu.')+'<div data-saved-grid>'+grid(group('product'))+'</div><div data-empty class="empty-state" hidden><h2>Bộ sưu tập đang chờ ý tưởng đầu tiên</h2><p>Chọn “Lưu mẫu” khi gặp một không gian bạn yêu thích.</p>'+link('Khám phá mẫu nội thất','mau-noi-that/',True)+'</div><div class="actions">'+link('Chọn nhu cầu','nhu-cau/',True)+'<button class="pill" data-clear-saved>Xóa mẫu đã lưu</button></div>','saved')
emit('tim-kiem/','Tìm kiếm',intro('Tìm một ý tưởng phù hợp','Tìm theo tên mẫu, không gian, vật liệu, dịch vụ hoặc bài viết.')+'<form id="page-search" role="search"><label for="query">Bạn đang tìm gì?</label><div class="search-row"><input id="query" name="q" type="search" maxlength="100" placeholder="Ví dụ: tủ bếp gỗ sồi"><button class="pill primary">Tìm kiếm</button></div><div class="search-suggestions"><button type="button" class="text-link" data-clear-search>Xóa tìm kiếm</button><span>Gợi ý:</span><button type="button" class="pill" data-search-suggestion="gỗ sồi">Gỗ sồi</button><button type="button" class="pill" data-search-suggestion="tủ bếp">Tủ bếp</button><button type="button" class="pill" data-search-suggestion="thiết kế">Thiết kế</button></div></form><p data-result-count role="status"></p><div data-search-grid>'+grid([r for r in records if r['kind'] in sections])+'</div><div class="empty-state" data-empty hidden><h2>Chưa tìm thấy kết quả</h2><p>Thử một từ ngắn hơn, như “bếp”, “gỗ sồi” hoặc “thiết kế”.</p>'+link('Xem toàn bộ mẫu','mau-noi-that/')+'</div>','search')

info={'about':'gioi-thieu/','materials':'vat-lieu/','process':'quy-trinh/','terms':'dieu-khoan/','privacy':'bao-mat/','warranty':'bao-hanh/'}
for key,url in info.items():
    r=by[key];body=intro(r['title'])
    if key=='materials':
        body=intro(r['title'],'Quan sát vân, màu và bề mặt trong không gian thực tế trước khi chốt phương án.')+'<div class="material-grid">'
        for wood in group('wood'):
            sample=next(x for x in group('product') if wood['code'] in x['terms'])
            body+='<article>'+figure({**sample,'kind':'wood'})+'<h2>'+esc(wood['title'])+'</h2>'+paragraphs(wood['body'])+'<details class="material-check"><summary>Điểm cần đối chiếu</summary><ul>'+''.join('<li>'+esc(t)+'</li>' for t in wood['fields']['checklist'])+'</ul></details>'+link('Xem mẫu cùng vật liệu ↗','mau-noi-that/?wood='+wood['code'])+'</article>'
        body+='</div><aside class="material-guidance"><h2>Chọn từ mẫu vật liệu thực tế</h2><p>Ảnh nội thất gợi ý cách phối màu, chưa đủ để xác định cấu tạo hoặc chủng loại của từng chi tiết. Hãy đối chiếu mẫu bề mặt, vật liệu từng bộ phận và phụ kiện trước khi thống nhất phương án.</p>'+link('Đọc hướng dẫn chọn vật liệu ↗',by['post4']['url'])+'</aside><div class="actions">'+link('Bắt đầu từ nhu cầu','nhu-cau/',True)+'</div>'
        emit(url,r['title'],body,'materials')
        continue
    if key=='process':
        lines=r['body'].split('\n')
        body+='<div class="process-layout">'+figure(r,True)+'<ol class="process-list">'+''.join('<li><h2>'+esc(lines[i][5:].strip())+'</h2><p>'+esc(lines[i+1])+'</p></li>' for i in range(0,len(lines),2))+'</ol></div><div class="actions">'+link('Bắt đầu từ nhu cầu','nhu-cau/',True)+link('Chọn dịch vụ','dich-vu/')+'</div>'
        emit(url,r['title'],body,'process')
        continue
    if r['kind']=='policy':
        body+=note('DỰ THẢO CHỜ DOANH NGHIỆP PHÊ DUYỆT · Áp dụng mô tả cho bản trải nghiệm frontend này, chưa phải chính sách vận hành chính thức.')
        if key=='terms':
            body+='<section class="prose website-credits"><h2>Thông tin website</h2><p>Giao diện được tùy chỉnh từ mẫu iStudio của <a href="https://htmlcodex.com/">HTML Codex</a>, phân phối qua <a href="https://themewagon.com/">ThemeWagon</a>.</p></section>'
        body+='<div class="prose policy-copy">'+paragraphs(r['body'])+'</div><div class="actions">'+link('Câu hỏi thường gặp','cau-hoi/')+link('Trao đổi tư vấn','tu-van/',True)+'</div>'
        emit(url,r['title'],body)
        continue
    body+='<div class="detail-layout">'+(figure(r,True) if r['photos'] else '<aside class="editorial-note">'+link('Câu hỏi thường gặp','cau-hoi/')+link('Trao đổi tư vấn','tu-van/')+'</aside>')+'<div class="prose">'+paragraphs(r['body'])
    if key=='materials': body+=''.join('<h2>'+r['title']+'</h2>'+paragraphs(r['body']) for r in group('wood'))
    body+='<div class="actions">'+link('Bắt đầu từ nhu cầu','nhu-cau/',True)+'</div></div></div>'
    if key=='about':
        project=by['source-house'];body+='<aside class="about-evidence"><a href="'+project['url']+'">'+picture(project['photos'][0],'Vách gỗ trong tư liệu nhà phố',photo_note='ảnh từ website Hoàng Gia Phát')+'</a><div><p class="eyebrow">TƯ LIỆU TỪ HOÀNG GIA PHÁT</p><h2>'+esc(project['title'])+'</h2><p>Khám phá bộ ảnh vách gỗ, ô trang trí, cầu thang và mặt tiền được công bố trên website Hoàng Gia Phát.</p>'+link('Xem bộ ảnh và chi tiết ↗',project['url'])+'</div></aside>'
    emit(url,r['title'],body)
emit('cau-hoi/','Câu hỏi thường gặp',intro('Câu hỏi thường gặp')+'<div class="faq-list">'+''.join(f'<details><summary>{esc(r["title"])}</summary><p>{esc(r["body"])}</p><div class="faq-links">'+''.join(link(x['title'],x['url']) for x in r['fields'].get('links',[]))+'</div></details>' for r in group('faq'))+'</div><div class="actions">'+link('Trao đổi thêm','tu-van/',True)+'</div>','faq')

buildings=[('house','Nhà ở'),('town','Nhà phố'),('flat','Căn hộ'),('office','Văn phòng'),('other','Công trình khác')]
scopes=[('each','Từng hạng mục'),('all','Trọn gói')]
services=[(r['code'],r['title']) for r in group('service')]
areas=[(r['code'],r['title']) for r in records if r['code'].startswith('area')]
pieces=[(r['code'],r['title']) for r in records if r['code'].startswith('piece')]
summary='<div class="brief-summary" data-brief-summary></div>'
context_summary='<details class="journey-context"><summary><span>Nhu cầu đã chọn</span><span class="disclosure-symbol" aria-hidden="true"></span></summary>'+summary+'</details>'
scope=steps(0)+intro('Bắt đầu từ không gian của bạn','Chọn loại công trình trước, sau đó mới chọn các khu vực và món đồ cần làm.')+'<form id="scope-form" class="journey-form">'+fieldset('Loại công trình',choices('building',buildings))+fieldset('Phạm vi',choices('scope',scopes))+fieldset('Dịch vụ cần trao đổi',choices('service',services))+'<p class="field-error" role="alert" data-error></p><div class="actions"><button class="pill primary">Tiếp tục · Chọn hạng mục →</button><button type="button" class="text-link" data-reset-brief>Xóa lựa chọn</button></div></form>'
emit('nhu-cau/','Nhu cầu của bạn',scope,'scope')
plan=steps(1)+intro('Chọn những gì bạn cần','Có thể chọn nhiều khu vực và món đồ cho cùng một công trình.')+summary+'<form id="plan-form" class="journey-form">'+fieldset('Khu vực cần thực hiện',choices('areas',areas,True))+fieldset('Đồ nội thất riêng lẻ',choices('pieces',pieces,True))+'<label for="brief-note">Ghi chú cho bản tóm tắt</label><textarea id="brief-note" maxlength="1200" placeholder="Kích thước dự kiến, cách sử dụng, món đồ muốn giữ lại…"></textarea><p class="meta">Ghi chú chỉ nằm trong bộ nhớ trang; tải lại sẽ xóa. Không nhập thông tin liên hệ ở đây.</p><p class="field-error" role="alert" data-error></p><div class="actions"><button class="pill primary">Xem lại nhu cầu →</button>'+link('← Sửa công trình','nhu-cau/')+'</div></form>'
emit('nhu-cau/hang-muc/','Chọn hạng mục',plan.replace(summary,context_summary),'plan')
review=steps(2)+intro('Một bản tóm tắt, một khởi đầu rõ ràng','Kiểm tra lựa chọn trước khi trao đổi. Bạn có thể tải bản tóm tắt về máy.')+summary+'<div data-note-preview class="prose"></div><div class="actions">'+link('Xem trước & tải bản tóm tắt','nhu-cau/tai/',True)+link('Sửa hạng mục','nhu-cau/hang-muc/')+link('Chuẩn bị dự toán','du-toan/')+link('Yêu cầu tư vấn','tu-van/')+'</div>'
emit('nhu-cau/tom-tat/','Bản tóm tắt nhu cầu',review,'review')
emit('nhu-cau/tai/','Xem trước bản tóm tắt',intro('Bản tóm tắt của bạn','Tệp văn bản UTF-8, tải trực tiếp từ trình duyệt. Không gửi dữ liệu ra ngoài.')+'<pre class="download-preview" data-download-preview></pre><div class="actions"><button class="pill primary" data-download>Tải tệp .txt ↓</button>'+link('Sửa nhu cầu','nhu-cau/hang-muc/')+link('Yêu cầu tư vấn','tu-van/')+'</div><p data-download-status role="status"></p>','download')
estimate=intro('Chuẩn bị dự toán cho không gian của bạn','Ghi lại kích thước, vật liệu và mức hoàn thiện bạn quan tâm để buổi trao đổi chi phí rõ ràng hơn.')+summary+'<form id="estimate-form" class="journey-form" novalidate><label for="area">Diện tích dự kiến (m²)</label><input id="area" name="area" type="number" min="1" max="100000" step="0.1" inputmode="decimal" required><label for="material">Vật liệu quan tâm</label><select id="material" name="material" required><option value="">Chọn vật liệu</option>'+''.join(f'<option value="{r["code"]}">{r["title"]}</option>' for r in group('wood'))+'</select><label for="level">Mức hoàn thiện</label><select id="level" name="level"><option value="basic">Cơ bản</option><option value="complete">Đồng bộ</option><option value="custom">Theo yêu cầu riêng</option></select><p class="field-error" role="alert" data-error></p><div class="actions"><button class="pill primary">Xem thông số đã chuẩn bị →</button>'+link('Sửa nhu cầu','nhu-cau/')+'</div></form><section id="estimate-result" hidden tabindex="-1"><h2>Thông số để trao đổi dự toán</h2><div data-estimate-summary></div>'+note('Thông số này giúp chuẩn bị trao đổi, chưa phải báo giá. Chi phí cần được xác nhận sau khi đối chiếu hạng mục, kích thước, vật liệu và phụ kiện.')+'<div class="actions"><button class="pill" data-edit-estimate>Điều chỉnh thông số</button>'+link('Trao đổi tư vấn','tu-van/',True)+'</div></section>'
estimate=estimate.replace('Diện tích dự kiến (m²)', 'Diện tích công trình (m², nếu có)').replace('inputmode="decimal" required>', 'inputmode="decimal">').replace('<label for="material">', '<div data-measurements></div><label for="material">').replace('<p class="field-error" role="alert" data-error>', '<label for="estimate-note">Ghi chú thông số</label><textarea id="estimate-note" maxlength="1200" placeholder="Kích thước dự kiến, phụ kiện, yêu cầu về hoàn thiện…"></textarea><p class="meta">Ghi chú chỉ ở trong bộ nhớ trang; tải lại sẽ xóa.</p><p class="field-error" role="alert" data-error>')
estimate_guide='<aside class="estimate-guide"><figure>'+picture('bep-soi','Không gian bếp gỗ sáng màu')+'<figcaption>Ảnh minh họa</figcaption></figure><h2>Từ ý tưởng đến thông số rõ ràng</h2><p>Ghi lại kích thước dự kiến, chọn vật liệu và mức hoàn thiện bạn quan tâm. Bạn có thể quay lại chỉnh sửa trước khi trao đổi với Hoàng Gia Phát.</p><p class="estimate-local-note">Đây là bản chuẩn bị nội dung trên thiết bị, chưa phải báo giá. Thông tin chưa được gửi đến doanh nghiệp.</p></aside>'
estimate=estimate.replace('<form id="estimate-form"','<div class="estimate-layout"><form id="estimate-form"',1).replace('</form><section id="estimate-result"','</form>'+estimate_guide+'<section id="estimate-result"',1)+'</div>'
emit('du-toan/','Dự toán nội thất',estimate.replace(summary,context_summary),'estimate')
contact=intro('Cùng trao đổi về không gian của bạn','Chuẩn bị nội dung tư vấn trên thiết bị. Website chưa gửi hoặc tiếp nhận yêu cầu.')+summary+'<form id="contact-form" class="journey-form" novalidate><div data-contact-edit><label for="contact-name">Họ và tên</label><input id="contact-name" name="name" autocomplete="name" maxlength="100" required><label for="contact-phone">Số điện thoại</label><input id="contact-phone" name="phone" autocomplete="tel" inputmode="tel" maxlength="20" required><label for="contact-message">Nội dung trao đổi</label><textarea id="contact-message" name="message" maxlength="2000" required></textarea><p class="meta">Thông tin này chỉ ở trong bộ nhớ trang, không được lưu khi tải lại.</p></div><section data-contact-confirm hidden><h2>Kiểm tra yêu cầu</h2><div class="contact-preview prose"></div><label class="consent"><input type="checkbox" name="consent">Tôi hiểu nội dung chỉ được chuẩn bị trên thiết bị, chưa được gửi tới Hoàng Gia Phát.</label><p>'+link('Đọc dự thảo bảo mật','bao-mat/')+'</p></section><p class="field-error" role="alert" data-error></p><div class="actions"><button class="pill primary" data-contact-next>Kiểm tra nội dung →</button><button class="pill" type="button" data-contact-back hidden>← Chỉnh sửa</button></div></form><section data-contact-prepared hidden tabindex="-1"><p class="eyebrow">CHỈ TRÊN THIẾT BỊ</p><h2>Nội dung đã được chuẩn bị</h2><p>Yêu cầu chưa được gửi. Hoàng Gia Phát chưa nhận thông tin này.</p><p>Bạn có thể gọi điện hoặc tự mở ứng dụng email để trao đổi.</p><div class="actions">'+link('Gọi 0373837537','tel:0373837537',True)+link('Mở ứng dụng email','mailto:congtytnhhnoithathoanggiaphat@gmail.com')+'<button class="pill" data-copy-contact>Sao chép nội dung</button><button class="pill" data-contact-restart>Soạn lại</button></div><p data-copy-status role="status"></p></section>'
contact=contact.replace('novalidate>', 'novalidate><fieldset data-contact-fields disabled aria-label="Nội dung tư vấn">').replace('</form><section data-contact-prepared', '</fieldset></form><section data-contact-prepared')
contact=contact.replace('>Họ và tên</label>','>Họ và tên <span class="required-label">(bắt buộc)</span></label>').replace('>Số điện thoại</label>','>Số điện thoại <span class="required-label">(bắt buộc)</span></label>').replace('>Nội dung trao đổi</label>','>Nội dung trao đổi <span class="required-label">(bắt buộc)</span></label>')
contact=contact.replace('autocomplete="tel" inputmode','type="tel" autocomplete="tel" inputmode').replace('name="message" maxlength','placeholder="Không gian cần làm, món đồ quan tâm, thời điểm dự kiến…" name="message" maxlength')
contact=contact.replace(summary, '<div class="contact-ways">'+link('Gọi 0373 837 537','tel:0373837537',True)+link('Trao đổi qua Zalo ↗','https://zalo.me/0977931899')+link('Mở email','mailto:congtytnhhnoithathoanggiaphat@gmail.com')+'</div><p class="contact-local-note">Bạn có thể liên hệ trực tiếp qua các kênh trên, hoặc chuẩn bị nội dung bên dưới. Biểu mẫu chỉ hoạt động trên thiết bị và chưa gửi thông tin đến Hoàng Gia Phát.</p>'+summary)
contact=contact.replace(summary+'<form', '<div class="consult-layout"><aside><details class="journey-context consult-context"><summary><span>Nhu cầu để trao đổi</span><span class="disclosure-symbol" aria-hidden="true"></span></summary>'+summary+'</details></aside><div><form')+'</div></div>'
emit('tu-van/','Yêu cầu tư vấn',contact,'contact')
emit('tu-van/gui/','Nội dung tư vấn trên thiết bị',contact,'contact')
emit('404.html','Trang này không có sẵn',intro('Trang này không có sẵn','Đường dẫn có thể đã thay đổi. Hãy bắt đầu từ bộ sưu tập hoặc tìm một ý tưởng mới.', '404 / HOÀNG GIA PHÁT')+'<div class="actions">'+link('Về trang chủ','./',True)+link('Khám phá mẫu','mau-noi-that/')+link('Tìm kiếm','tim-kiem/')+'</div>','404')
write_generated(ROOT/'docs/frontend-routes.json',json.dumps(manifest,ensure_ascii=False,indent=2))
print(f'Built {len(manifest)} static pages from shared templates and Design 2.1 data.')
