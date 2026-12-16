"""Build portable static customer pages. No application server or build step on hosting."""
from pathlib import Path
import html, json, re, unicodedata, hashlib, os, tempfile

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
esc = html.escape
def group(kind): return [r for r in records if r['kind'] == kind]
def slug(s):
    s = unicodedata.normalize('NFD', s.lower().replace('đ','d'))
    return re.sub(r'[^a-z0-9]+','-', ''.join(c for c in s if not unicodedata.combining(c))).strip('-')
sections = {'product':'mau-noi-that','service':'dich-vu','project':'du-an','article':'kien-thuc'}
for r in records:
    if r['kind'] in sections: r['url'] = sections[r['kind']]+'/'+slug(r['title'])+'/'
    if r['kind']=='product': r['id'] = {'item0':'living','item4':'kitchen','item2':'bedroom'}.get(r['code'],r['code'])

# Policy text describes the actual frontend, rather than the fullstack reference.
by['privacy']['body'] = 'Dữ liệu trong bản trải nghiệm\nMẫu đã lưu và các lựa chọn về công trình, hạng mục, vật liệu được giữ trên trình duyệt khi được cho phép. Bạn có thể xóa các lựa chọn tại trang nhu cầu.\nHọ tên, điện thoại và nội dung tư vấn chỉ ở trong bộ nhớ của trang. Không gửi lên máy chủ, không lưu vào bộ nhớ trình duyệt, đường dẫn hay nhật ký. Tải lại trang sẽ xóa nội dung này.\nChính sách vận hành, thời gian lưu và kênh yêu cầu xóa dữ liệu đang chờ doanh nghiệp duyệt.'
by['faq2']['body'] = 'Bản trải nghiệm chưa có bảng giá được phê duyệt. Trang dự toán giúp chuẩn bị thông số để trao đổi; chưa đưa ra giá hay báo giá.'

def link(text, url, primary=False): return f'<a class="pill{" primary" if primary else ""}" href="{esc(url)}">{esc(text)}</a>'
def picture(name, alt, eager=False):
    return f'<img src="assets/images/design21/{name}.webp" srcset="assets/images/design21/small/{name}.webp 480w, assets/images/design21/{name}.webp 1200w" sizes="(max-width:700px) 100vw, 50vw" width="1200" height="800" alt="{esc(alt)} — ảnh minh họa" {"fetchpriority=high" if eager else "loading=lazy"}>'
def figure(r, eager=False): return f'<figure>{picture(r["photos"][0],r["title"],eager)}<figcaption>Ảnh minh họa · Đối chiếu với mặt bằng thực tế</figcaption></figure>'
def paragraphs(s):
    lines=[p for p in s.split('\n') if p]
    return ''.join(f'<h2>{esc(p)}</h2>' if len(lines)>1 and len(p)<90 and not re.search(r'[.!?…]$',p) else f'<p>{esc(p)}</p>' for p in lines)
def save(r): return f'<button type="button" class="pill" data-save="{r["id"]}" aria-pressed="false">Lưu mẫu</button>'
def card(r,eager=False):
    terms=' · '.join(by[t]['title'] for t in r['terms'] if t.startswith(('room','wood')))
    controls = f'<button type="button" class="icon-button bookmark" data-save="{r["id"]}" aria-label="Lưu {esc(r["title"])}" aria-pressed="false"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M6 3h12v18l-6-4-6 4z"/></svg></button>' if r['kind']=='product' else ''
    meta=terms or ('DỊCH VỤ / 0'+str(int(r['code'][1:])+1) if r['kind']=='service' else 'GÓC KIẾN THỨC' if r['kind']=='article' else 'Phối cảnh minh họa')
    return f'<article class="editorial-card" data-kind="{r["kind"]}" data-code="{r["code"]}" data-terms="{" ".join(r["terms"])}"><div class="card-image-wrap"><a class="card-image" href="{r["url"]}">{picture(r["photos"][0],r["title"],eager)}</a>{controls}</div><div class="card-meta">{esc(meta)}</div><h2><a href="{r["url"]}">{esc(r["title"])}</a></h2><div class="card-actions"><a class="text-link" href="{r["url"]}">Khám phá ↗</a></div></article>'
def intro(title, text='', eyebrow='HOÀNG GIA PHÁT'):
    return f'<div class="page-intro"><p class="eyebrow">{eyebrow}</p><h1 tabindex="-1">{esc(title)}</h1>{f"<p>{esc(text)}</p>" if text else ""}</div>'
def grid(items,priority=False):
    kinds={r['kind'] for r in items};family=' grid-'+next(iter(kinds)) if len(kinds)==1 else ''
    return '<div class="editorial-grid'+family+'">'+''.join(card(r,priority and i==0) for i,r in enumerate(items))+'</div>'
def note(text,label=''): return '<div class="editorial-note">'+(f'<p class="note-label">{esc(label)}</p>' if label else '')+esc(text)+'</div>'
def steps(current): return '<ol class="journey-steps">'+''.join(f'<li {"aria-current=step" if i==current else ""}>{link(t,u)}</li>' for i,(t,u) in enumerate([('01 · Nhu cầu','nhu-cau/'),('02 · Hạng mục','nhu-cau/hang-muc/'),('03 · Tóm tắt','nhu-cau/tom-tat/')]))+'</ol>'
def choices(name, values, multiple=False):
    return '<div class="choice-grid">'+''.join(f'<label class="choice"><input type="{"checkbox" if multiple else "radio"}" name="{name}" value="{v}"><span>{esc(t)}</span></label>' for v,t in values)+'</div>'
def fieldset(legend, contents): return f'<fieldset><legend>{legend}</legend>{contents}</fieldset>'

css_parts=[(SITE/'assets/css'/name).read_text(encoding='utf-8') for name in ['bootstrap-base.css','fonts.css','hgp.css','pages.css']]
css='\n'.join(css_parts)
css=re.sub(r'/\*(?!\!)[\s\S]*?\*/','',css)
css=re.sub(r'\s+',' ',css)
css=re.sub(r'\s*([{}:;,])\s*',r'\1',css)
write_generated(SITE/'assets/css/frontend.min.css',css)
template=(ROOT/'templates/home.html').read_text(encoding='utf-8')
old_data={'featured':['living','kitchen','bedroom']}
old_data['samples']=[dict(id=r['id'],code=r['code'],url=r['url'],name=r['title'],image='design21/'+r['photos'][0]+'.webp',width=1200,height=800,category=by[next(t for t in r['terms'] if t.startswith('room'))]['title'],categoryId={'room0':'living','room1':'kitchen','room2':'bedroom'}[next(t for t in r['terms'] if t.startswith('room'))],material=by[next(t for t in r['terms'] if t.startswith('wood'))]['title']) for r in group('product')]
featured=[next(r for r in group('product') if r['id']==id) for id in old_data['featured']]
homecards=''
for i,r in enumerate(featured):
    item=next(x for x in old_data['samples'] if x['id']==r['id'])
    homecards+=f'<article class="sample-card" data-category="{item["categoryId"]}"><div class="sample-photo"><a class="image-button" href="{r["url"]}">{picture(r["photos"][0],r["title"])}</a><button class="icon-button bookmark" data-save="{r["id"]}" aria-label="Lưu mẫu" aria-pressed="false"><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M6 3h12v18l-6-4-6 4z"/></svg></button></div><div class="card-caption"><span class="card-index">0{i+1}</span><div><h3><a href="{r["url"]}">{esc(r["title"])}</a></h3><p>{item["category"]} · {item["material"]}</p></div></div></article>'
template=re.sub(r'(?<=<!-- generated:sample-grid:start -->).*?(?=<!-- generated:sample-grid:end -->)',homecards+'</div>',template,flags=re.S)
homeprojects=''.join('<article><a class="image-button" href="'+r['url']+'">'+picture(r['photos'][0],r['title'])+'<span class="image-caption">Phối cảnh minh họa</span></a><h3><a href="'+r['url']+'">'+esc(r['title'])+'</a></h3><p class="meta">Phối cảnh minh họa · Album 3 ảnh</p><a class="article-link" href="'+r['url']+'">Khám phá không gian ↗</a></article>' for r in group('project'))
homearticles=''.join('<article><a class="image-button" href="'+r['url']+'">'+picture(r['photos'][0],r['title'])+'</a><p class="article-category">GÓC KIẾN THỨC</p><h3><a href="'+r['url']+'">'+esc(r['title'])+'</a></h3><p>'+esc(r['body'].split('\n')[1] if '\n' in r['body'] else r['body'])+'</p><a class="article-link" href="'+r['url']+'">Đọc bài viết ↗</a></article>' for r in group('article'))
for gridname,content in [('project-grid',homeprojects),('article-grid',homearticles)]:
    template=re.sub(r'(?<=<!-- generated:'+gridname+r':start -->).*?(?=<!-- generated:'+gridname+r':end -->)',content+'</div>',template,flags=re.S)
template=re.sub(r'<script id="hgp-data" type="application/json">.*?</script>','<script id="hgp-data" type="application/json">'+json.dumps(old_data,ensure_ascii=False,separators=(',',':'))+'</script>',template,flags=re.S)
template=re.sub(r'<link rel="preconnect"[^>]*>\s*','',template)
template=re.sub(r'<link href="https://fonts.googleapis.com/[^>]*>', '<link href="assets/css/fonts.css" rel="stylesheet">',template)
template=template.replace('assets/css/bootstrap.min.css','assets/css/bootstrap-base.css')
template=template.replace('<head>','<head>\n<base href="{{BASE}}">')
template=template.replace('</head>','<link href="assets/css/pages.css" rel="stylesheet">\n<script src="assets/js/pages.js" defer></script>\n<meta name="robots" content="noindex,nofollow">\n</head>')
template=re.sub(r'<dialog id="info-dialog".*?</dialog>', '', template, flags=re.S)
template=template.replace('<h1>', '<h1 tabindex="-1">')
template=template.replace('<body id="top">','<body id="top" data-page="{{PAGE}}">')
runtime_records=[r for r in records if r['kind'] in ['product','project','service','article','category','wood','item']]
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
# Keep top links as local scrolling controls, even on a subpage.
template=template.replace('href="./">Về đầu trang','href="#top" data-top>Về đầu trang')
template=template.replace('<footer>','<footer><div class="wrap footer-essential"><a href="./">Nội thất Hoàng Gia Phát</a><a href="tel:0977931899">0977 931 899</a><a href="tu-van/">Trao đổi nhu cầu ↗</a></div><details class="footer-details"><summary>Thông tin doanh nghiệp & điều hướng</summary>')
template=template.replace('</footer>','</details></footer>')
# Preserve premium home composition, optimize existing image references.
image_names={'living-warm-wood':'tu-trang-tri','kitchen-island':'bep-dao','bedroom-wood':'ngu-oc-cho','living-sunlight':'sanh','kitchen-light-wood':'bep-soi','wardrobe':'tu-kich-tran','living-tv-wall':'can-ho','kitchen-dark-wood':'bep-lien-phong','tv-console':'ban-tra','living-display-shelves':'vach-tivi','kitchen-window':'bep-chu-u','armchairs':'sofa','workshop':'xuong'}
for old,new in image_names.items(): template=template.replace('assets/images/'+old+'.jpg','assets/images/design21/'+new+'.webp')
template=template.replace('id="hero-image" src="assets/images/design21/can-ho.webp"', 'id="hero-image" src="assets/images/design21/hero-can-ho.webp"')
template=re.sub(r'(<img id="hero-image"[^>]*>)',r'<picture><source media="(max-width:520px)" srcset="assets/images/design21/hero-can-ho-mobile.webp">\1</picture>',template)
template=template.replace('</head>', '<link rel="preload" href="assets/fonts/lora-latin-400-normal-DnxXpLNu.woff2" as="font" type="font/woff2" crossorigin>\n<link rel="preload" href="assets/fonts/inter-latin-400-normal-C38fXH4l.woff2" as="font" type="font/woff2" crossorigin>\n</head>')
template=re.sub(r'<link href="assets/css/(?:fonts|hgp|pages|bootstrap-base)\.css[^>]*>','',template)
template=template.replace('</head>','{{HERO_PRELOAD}}<link href="assets/css/frontend.min.css" rel="stylesheet"></head>')

manifest=[]
def emit(url, title, body, page='content'):
    s=template
    if url:
        s=re.sub(r'<main\b[^>]*>.*?</main>',f'<main id="main" class="page-main wrap" data-view="{page}">{body}</main>',s,flags=re.S)
        s=re.sub(r'<title>.*?</title>','<title>'+esc(title)+' — Hoàng Gia Phát</title>',s)
        s=re.sub(r'<meta name="description"[^>]*>','<meta name="description" content="'+esc(title)+' — Bản trải nghiệm nội thất Hoàng Gia Phát.">',s)
    depth=len([p for p in url.split('/') if p]) if not url.endswith('.html') else 0
    s=s.replace('{{BASE}}','../'*depth or './').replace('{{PAGE}}',page if url else 'home')
    s=s.replace('{{HERO_PRELOAD}}','<link rel="preload" href="assets/images/design21/hero-can-ho-mobile.webp" as="image" media="(max-width:520px)" fetchpriority="high"><link rel="preload" href="assets/images/design21/hero-can-ho.webp" as="image" media="(min-width:521px)" fetchpriority="high">' if not url else '')
    if page=='saved':s=s.replace('<div data-saved-grid>','<p data-saved-warning class="editorial-note" hidden>Trình duyệt chưa cho phép lưu mẫu lâu dài. Lựa chọn chỉ được giữ khi trang còn mở.</p><div data-saved-grid>')
    for asset in ['assets/css/frontend.min.css','assets/js/main.js','assets/js/pages.js']:
        if not (SITE/asset).exists(): continue
        version=hashlib.sha256((SITE/asset).read_bytes()).hexdigest()[:12]
        s=re.sub(re.escape(asset)+r'(?:\?v=[^"\s]+)?',asset+'?v='+version,s)
    s=re.sub(r'>\s+<','><',s)
    p=SITE/(url+'index.html' if not url.endswith('.html') else url);write_generated(p,s)
    manifest.append({'url':url,'title':title,'page':page,'file':str(p.relative_to(SITE)).replace('\\','/')})

emit('', 'Trang chủ','', 'home')
for kind in ['service','project','article']:
    title={'service':'Dịch vụ nội thất','project':'Cảm hứng không gian','article':'Kiến thức nội thất'}[kind]
    emit(sections[kind]+'/',title,intro(title,'Những gợi ý để bắt đầu từ nhu cầu thực tế của bạn.')+(note('Các dự án dưới đây là phối cảnh minh họa, chưa phải hồ sơ công trình đã bàn giao.') if kind=='project' else '')+grid(group(kind)),'listing')
    for r in group(kind):
        body='<nav class="breadcrumb" aria-label="Đường dẫn">'+link('← '+title,sections[kind]+'/')+'</nav>'+intro(r['title'],eyebrow={'service':'DỊCH VỤ','project':'DỰ ÁN MINH HỌA','article':'GÓC KIẾN THỨC'}[kind])
        body+='<div class="detail-layout">'+figure(r,True)+'<div class="prose">'+paragraphs(r['body'])
        if kind!='article':body+=note(r['fields'].get('tip','Chuẩn bị kích thước, ảnh hiện trạng và các yêu cầu về vật liệu trước khi trao đổi.'),'Góc nhìn không gian' if kind=='project' else 'Trước khi bắt đầu')
        body+='<div class="actions">'+link('Chọn nhu cầu','nhu-cau/?service='+r['code'] if kind=='service' else 'nhu-cau/?context='+r['code'],True)+link('Trao đổi tư vấn','tu-van/?context='+r['code'])+'</div></div></div>'
        if kind=='project':
            body+='<section class="album"><h2>Từng góc không gian</h2><p class="meta">Album 3 ảnh minh họa · Mở ảnh để vuốt hoặc dùng phím mũi tên</p><div class="editorial-grid">'+''.join(f'<button class="album-image" data-photo="{i}" data-album="{r["code"]}">{picture(photo,r["title"])}<span>0{i+1} / 03 · Xem ảnh ↗</span></button>' for i,photo in enumerate(r['photos']))+'</div></section>'
            related=[x for x in group('product') if set(x['terms']) & set(r['terms'])][:3]
            body+='<section class="related"><h2>Mẫu cho không gian này</h2>'+grid(related)+'</section>'
        emit(r['url'],r['title'],body,kind)

filters=fieldset('Lọc mẫu', '<div class="filter-row"><label>Không gian<select name="room"><option value="">Tất cả không gian</option>'+''.join(f'<option value="{r["code"]}">{r["title"]}</option>' for r in group('category'))+'</select></label><label>Vật liệu<select name="wood"><option value="">Tất cả vật liệu</option>'+''.join(f'<option value="{r["code"]}">{r["title"]}</option>' for r in group('wood'))+'</select></label><button class="text-link" type="button" data-clear-filters>Xóa bộ lọc</button></div>')
catalog=intro('Mẫu nội thất','Khám phá chất liệu, tỷ lệ và cách bố trí cho không gian của bạn.')+f'<form id="catalog-filters">{filters}</form><p data-result-count role="status"></p>'+grid(group('product'),priority=True)+'<div class="empty-state" data-empty hidden><h2>Chưa có mẫu phù hợp</h2><p>Thử bỏ bớt bộ lọc để khám phá các gợi ý khác.</p><button class="pill" data-clear-filters>Xóa bộ lọc</button></div>'
emit('mau-noi-that/','Mẫu nội thất',catalog,'catalog')
for r in group('product'):
    tags=' / '.join(by[t]['title'] for t in r['terms'] if t.startswith(('room','wood')))
    body='<div class="breadcrumb">'+link('← Mẫu nội thất','mau-noi-that/')+link('Mẫu đã lưu','da-luu/')+'</div><div class="detail-layout"><div>'+figure(r,True)+'<div class="actions">'+f'<button class="pill" data-photo="0" data-album="{r["code"]}">Phóng to ảnh ↗</button>'+save(r)+'</div></div><div class="prose">'+intro(r['title'],eyebrow=tags)+paragraphs(r['body'])+note(r['fields'].get('tip',''),'Trước khi đặt làm')+'<div class="actions">'+link('Chọn hạng mục này','nhu-cau/?sample='+r['code'],True)+link('Yêu cầu tư vấn','tu-van/?context='+r['code'])+'</div></div></div>'
    body+='<section class="related"><h2>Cùng chất liệu, khác góc nhìn</h2>'+grid([x for x in group('product') if x!=r and set(x['terms']) & set(r['terms'])][:3])+'</section>'
    emit(r['url'],r['title'],body,'product')
emit('da-luu/','Mẫu đã lưu',intro('Những mẫu bạn muốn giữ lại','Lưu lại một góc nhìn. Trở lại khi bạn đã sẵn sàng bắt đầu.')+'<div data-saved-grid>'+grid(group('product'))+'</div><div data-empty class="empty-state" hidden><h2>Bộ sưu tập đang chờ ý tưởng đầu tiên</h2><p>Chọn “Lưu mẫu” khi gặp một không gian bạn yêu thích.</p>'+link('Khám phá mẫu nội thất','mau-noi-that/',True)+'</div><div class="actions">'+link('Chọn nhu cầu','nhu-cau/',True)+'<button class="pill" data-clear-saved>Xóa mẫu đã lưu</button></div>','saved')
emit('tim-kiem/','Tìm kiếm',intro('Tìm một ý tưởng phù hợp','Tìm theo tên mẫu, không gian, vật liệu, dịch vụ hoặc bài viết.')+'<form id="page-search" role="search"><label for="query">Bạn đang tìm gì?</label><div class="search-row"><input id="query" name="q" type="search" maxlength="100" placeholder="Ví dụ: tủ bếp gỗ sồi"><button class="pill primary">Tìm kiếm</button></div><div class="search-suggestions"><button type="button" class="text-link" data-clear-search>Xóa tìm kiếm</button><span>Gợi ý:</span><button type="button" class="pill" data-search-suggestion="gỗ sồi">Gỗ sồi</button><button type="button" class="pill" data-search-suggestion="tủ bếp">Tủ bếp</button><button type="button" class="pill" data-search-suggestion="thiết kế">Thiết kế</button></div></form><p data-result-count role="status"></p><div data-search-grid>'+grid([r for r in records if r['kind'] in sections])+'</div><div class="empty-state" data-empty hidden><h2>Chưa tìm thấy kết quả</h2><p>Thử một từ ngắn hơn, như “bếp”, “gỗ sồi” hoặc “thiết kế”.</p>'+link('Xem toàn bộ mẫu','mau-noi-that/')+'</div>','search')

info={'about':'gioi-thieu/','materials':'vat-lieu/','process':'quy-trinh/','terms':'dieu-khoan/','privacy':'bao-mat/','warranty':'bao-hanh/'}
for key,url in info.items():
    r=by[key];body=intro(r['title'])
    if r['kind']=='policy':
        body+=note('DỰ THẢO CHỜ DOANH NGHIỆP PHÊ DUYỆT · Áp dụng mô tả cho bản trải nghiệm frontend này, chưa phải chính sách vận hành chính thức.')
        body+='<div class="prose policy-copy">'+paragraphs(r['body'])+'</div><div class="actions">'+link('Câu hỏi thường gặp','cau-hoi/')+link('Trao đổi tư vấn','tu-van/',True)+'</div>'
        emit(url,r['title'],body)
        continue
    body+='<div class="detail-layout">'+(figure(r,True) if r['photos'] else '<aside class="editorial-note">'+link('Câu hỏi thường gặp','cau-hoi/')+link('Trao đổi tư vấn','tu-van/')+'</aside>')+'<div class="prose">'+paragraphs(r['body'])
    if key=='materials': body+=''.join('<h2>'+r['title']+'</h2>'+paragraphs(r['body']) for r in group('wood'))
    body+='<div class="actions">'+link('Bắt đầu từ nhu cầu','nhu-cau/',True)+'</div></div></div>'
    emit(url,r['title'],body)
emit('cau-hoi/','Câu hỏi thường gặp',intro('Câu hỏi thường gặp')+'<div class="faq-list">'+''.join(f'<details><summary>{esc(r["title"])}</summary><p>{esc(r["body"])}</p></details>' for r in group('faq'))+'</div><div class="actions">'+link('Trao đổi thêm','tu-van/',True)+'</div>','faq')

buildings=[('house','Nhà ở'),('town','Nhà phố'),('flat','Căn hộ'),('office','Văn phòng'),('other','Công trình khác')]
scopes=[('each','Từng hạng mục'),('all','Trọn gói')]
services=[(r['code'],r['title']) for r in group('service')]
areas=[(r['code'],r['title']) for r in records if r['code'].startswith('area')]
pieces=[(r['code'],r['title']) for r in records if r['code'].startswith('piece')]
summary='<div class="brief-summary" data-brief-summary></div>'
scope=steps(0)+intro('Bắt đầu từ không gian của bạn','Chọn loại công trình trước, sau đó mới chọn các khu vực và món đồ cần làm.')+'<form id="scope-form" class="journey-form">'+fieldset('Loại công trình',choices('building',buildings))+fieldset('Phạm vi',choices('scope',scopes))+fieldset('Dịch vụ cần trao đổi',choices('service',services))+'<p class="field-error" role="alert" data-error></p><div class="actions"><button class="pill primary">Tiếp tục · Chọn hạng mục →</button><button type="button" class="text-link" data-reset-brief>Xóa lựa chọn</button></div></form>'
emit('nhu-cau/','Nhu cầu của bạn',scope,'scope')
plan=steps(1)+intro('Chọn những gì bạn cần','Có thể chọn nhiều khu vực và món đồ cho cùng một công trình.')+summary+'<form id="plan-form" class="journey-form">'+fieldset('Khu vực cần thực hiện',choices('areas',areas,True))+fieldset('Đồ nội thất riêng lẻ',choices('pieces',pieces,True))+'<label for="brief-note">Ghi chú cho bản tóm tắt</label><textarea id="brief-note" maxlength="1200" placeholder="Kích thước dự kiến, cách sử dụng, món đồ muốn giữ lại…"></textarea><p class="meta">Ghi chú chỉ nằm trong bộ nhớ trang; tải lại sẽ xóa. Không nhập thông tin liên hệ ở đây.</p><p class="field-error" role="alert" data-error></p><div class="actions"><button class="pill primary">Xem lại nhu cầu →</button>'+link('← Sửa công trình','nhu-cau/')+'</div></form>'
emit('nhu-cau/hang-muc/','Chọn hạng mục',plan,'plan')
review=steps(2)+intro('Một bản tóm tắt, một khởi đầu rõ ràng','Kiểm tra lựa chọn trước khi trao đổi. Bạn có thể tải bản tóm tắt về máy.')+summary+'<div data-note-preview class="prose"></div><div class="actions">'+link('Xem trước & tải bản tóm tắt','nhu-cau/tai/',True)+link('Sửa hạng mục','nhu-cau/hang-muc/')+link('Chuẩn bị dự toán','du-toan/')+link('Yêu cầu tư vấn','tu-van/')+'</div>'
emit('nhu-cau/tom-tat/','Bản tóm tắt nhu cầu',review,'review')
emit('nhu-cau/tai/','Xem trước bản tóm tắt',intro('Bản tóm tắt của bạn','Tệp văn bản UTF-8, tải trực tiếp từ trình duyệt. Không gửi dữ liệu ra ngoài.')+'<pre class="download-preview" data-download-preview></pre><div class="actions"><button class="pill primary" data-download>Tải tệp .txt ↓</button>'+link('Sửa nhu cầu','nhu-cau/hang-muc/')+link('Yêu cầu tư vấn','tu-van/')+'</div><p data-download-status role="status"></p>','download')
estimate=intro('Chuẩn bị cho một dự toán rõ ràng','Kích thước, vật liệu và phụ kiện là cơ sở để trao đổi chi phí. Bản này chưa có bảng giá được phê duyệt.')+summary+'<form id="estimate-form" class="journey-form"><label for="area">Diện tích dự kiến (m²)</label><input id="area" name="area" type="number" min="1" max="100000" step="0.1" inputmode="decimal" required><label for="material">Vật liệu quan tâm</label><select id="material" name="material" required><option value="">Chọn vật liệu</option>'+''.join(f'<option value="{r["code"]}">{r["title"]}</option>' for r in group('wood'))+'</select><label for="level">Mức hoàn thiện</label><select id="level" name="level"><option value="basic">Cơ bản</option><option value="complete">Đồng bộ</option><option value="custom">Theo yêu cầu riêng</option></select><p class="field-error" role="alert" data-error></p><div class="actions"><button class="pill primary">Xem thông số đã chuẩn bị →</button>'+link('Sửa nhu cầu','nhu-cau/')+'</div></form><section id="estimate-result" hidden tabindex="-1"><h2>Thông số để trao đổi dự toán</h2><div data-estimate-summary></div>'+note('Chưa thể tính chi phí: chưa có đơn giá được doanh nghiệp phê duyệt. Cần đối chiếu bản vẽ, kích thước, vật liệu và phụ kiện trước khi báo giá.')+'<div class="actions"><button class="pill" data-edit-estimate>Điều chỉnh thông số</button>'+link('Trao đổi tư vấn','tu-van/',True)+'</div></section>'
estimate=estimate.replace('Diện tích dự kiến (m²)', 'Diện tích công trình (m², nếu có)').replace('inputmode="decimal" required>', 'inputmode="decimal">').replace('<label for="material">', '<div data-measurements></div><label for="material">').replace('<p class="field-error" role="alert" data-error>', '<label for="estimate-note">Ghi chú thông số</label><textarea id="estimate-note" maxlength="1200" placeholder="Kích thước dự kiến, phụ kiện, yêu cầu về hoàn thiện…"></textarea><p class="meta">Ghi chú chỉ ở trong bộ nhớ trang; tải lại sẽ xóa.</p><p class="field-error" role="alert" data-error>')
emit('du-toan/','Dự toán nội thất',estimate,'estimate')
contact=intro('Cùng trao đổi về không gian của bạn','Chuẩn bị nội dung tư vấn trên thiết bị. Website chưa gửi hoặc tiếp nhận yêu cầu.')+summary+'<form id="contact-form" class="journey-form" novalidate><div data-contact-edit><label for="contact-name">Họ và tên</label><input id="contact-name" name="name" autocomplete="name" maxlength="100" required><label for="contact-phone">Số điện thoại</label><input id="contact-phone" name="phone" autocomplete="tel" inputmode="tel" maxlength="20" required><label for="contact-message">Nội dung trao đổi</label><textarea id="contact-message" name="message" maxlength="2000" required></textarea><p class="meta">Thông tin này chỉ ở trong bộ nhớ trang, không được lưu khi tải lại.</p></div><section data-contact-confirm hidden><h2>Kiểm tra yêu cầu</h2><div class="contact-preview prose"></div><label class="consent"><input type="checkbox" name="consent">Tôi hiểu nội dung chỉ được chuẩn bị trên thiết bị, chưa được gửi tới Hoàng Gia Phát.</label><p>'+link('Đọc dự thảo bảo mật','bao-mat/')+'</p></section><p class="field-error" role="alert" data-error></p><div class="actions"><button class="pill primary" data-contact-next>Kiểm tra nội dung →</button><button class="pill" type="button" data-contact-back hidden>← Chỉnh sửa</button></div></form><section data-contact-prepared hidden tabindex="-1"><p class="eyebrow">CHỈ TRÊN THIẾT BỊ</p><h2>Nội dung đã được chuẩn bị</h2><p>Yêu cầu chưa được gửi. Hoàng Gia Phát chưa nhận thông tin này.</p><p>Bạn có thể gọi điện hoặc tự mở ứng dụng email để trao đổi.</p><div class="actions">'+link('Gọi 0977 931 899','tel:0977931899',True)+link('Mở ứng dụng email','mailto:congtytnhhnoithathoanggiaphat@gmail.com')+'<button class="pill" data-copy-contact>Sao chép nội dung</button><button class="pill" data-contact-restart>Soạn lại</button></div><p data-copy-status role="status"></p></section>'
contact=contact.replace('novalidate>', 'novalidate><fieldset data-contact-fields disabled aria-label="Nội dung tư vấn">').replace('</form><section data-contact-prepared', '</fieldset></form><section data-contact-prepared')
contact=contact.replace(summary+'<form', '<div class="consult-layout"><aside>'+summary+'</aside><div><form')+'</div></div>'
emit('tu-van/','Yêu cầu tư vấn',contact,'contact')
emit('tu-van/gui/','Nội dung tư vấn trên thiết bị',contact,'contact')
emit('404.html','Trang này không có sẵn',intro('Trang này không có sẵn','Đường dẫn có thể đã thay đổi. Hãy bắt đầu từ bộ sưu tập hoặc tìm một ý tưởng mới.', '404 / HOÀNG GIA PHÁT')+'<div class="actions">'+link('Về trang chủ','./',True)+link('Khám phá mẫu','mau-noi-that/')+link('Tìm kiếm','tim-kiem/')+'</div>','404')
write_generated(ROOT/'docs/frontend-routes.json',json.dumps(manifest,ensure_ascii=False,indent=2))
print(f'Built {len(manifest)} static pages from shared templates and Design 2.1 data.')
