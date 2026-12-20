"""Static, data-linked homepage components; customer HTML only."""
from html import escape as esc
from home_evidence import workshop, comparison, reviews, support

ARROW='<span class="p-arrow" aria-hidden="true">↗</span>'

def render_navigation(by, config, picture):
    def panel(kind):
        catalog=kind=='catalog'
        ident='catalog' if catalog else 'services'
        columns=''
        if catalog:
            material_samples={entry['sample'] for entry in config['materials']}
            menu_rooms=[dict(e,sample=s['sample']) if e['sample'] in material_samples else e
                        for e,s in zip(config['rooms'],config['scenes'])]
            for title,entries,param in [('Theo không gian',menu_rooms,'room'),('Theo chất liệu',config['materials'],'wood')]:
                columns+='<div class="mega-links"><p class="p-label">'+title+'</p>'
                for entry in entries:
                    r=by[entry['code']];sample=by[entry['sample']]
                    columns+=f'<a href="mau-noi-that/?{param}={r["code"]}" data-mega-preview="{sample["code"]}">{esc(r["title"])}{ARROW}</a>'
                columns+='</div>'
            preview=by[menu_rooms[0]['sample']]
        else:
            columns='<div class="mega-links mega-service-links"><p class="p-label">Từ ý tưởng đến hoàn thiện</p>'
            for r in by.values():
                if r['kind']=='service':
                    columns+=f'<a href="{r["url"]}" data-mega-preview="{r["code"]}"><span>{esc(r["title"])}<small>{esc(r["body"].split(".")[0])}.</small></span>{ARROW}</a>'
            columns+='</div>';preview=next(r for r in by.values() if r['kind']=='service')
        columns=columns.replace('<a href=', '<a class="is-preview" href=', 1)
        templates=''
        codes={e['sample'] for e in menu_rooms+config['materials']} if catalog else {r['code'] for r in by.values() if r['kind']=='service'}
        for code in sorted(codes):
            r=by[code]
            templates+=f'<template data-mega-template="{code}">{picture(r["photos"][0],r["title"],columns=3)}<figcaption>{esc(r["title"])}<small>Ảnh minh họa / tham khảo</small></figcaption></template>'
        return f'<div class="mega-panel" id="mega-{ident}" role="region" aria-labelledby="mega-trigger-{ident}" hidden><div class="mega-content">{columns}<figure class="mega-preview" data-mega-image>{picture(preview["photos"][0],preview["title"],columns=3)}<figcaption>{esc(preview["title"])}<small>Ảnh minh họa / tham khảo</small></figcaption></figure></div><a class="mega-all text-link" href="{"mau-noi-that/" if catalog else "dich-vu/"}">{"Xem tất cả mẫu nội thất" if catalog else "Khám phá các dịch vụ"}{ARROW}</a>{templates}</div>'
    desktop={}
    mobile={}
    for kind,title,dest in [('catalog','Mẫu nội thất','mau-noi-that/'),('services','Dịch vụ','dich-vu/')]:
        desktop[dest]=f'<div class="nav-discovery" data-mega><a class="nav-parent" href="{dest}">{title}</a><button class="mega-trigger" id="mega-trigger-{kind}" type="button" aria-label="Mở danh mục {title.lower()}" aria-expanded="false" aria-controls="mega-{kind}" hidden><svg class="icon" viewBox="6 7 12 12" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="m7 10 5 5 5-5"/></svg></button>{panel(kind)}</div>'
        entries=''
        if kind=='catalog':
            for heading,group,param in [('Không gian',config['rooms'],'room'),('Chất liệu',config['materials'],'wood')]:
                entries+='<p class="p-label">'+heading+'</p>'+''.join(f'<a href="mau-noi-that/?{param}={e["code"]}">{esc(by[e["code"]]["title"])}{ARROW}</a>' for e in group)
        else:entries=''.join(f'<a href="{r["url"]}">{esc(r["title"])}{ARROW}</a>' for r in by.values() if r['kind']=='service')
        mobile[dest]=f'<div class="drawer-category"><a href="{dest}">{title}</a><details class="drawer-accordion"><summary aria-label="Danh mục {title.lower()}"><span aria-hidden="true">+</span></summary><div class="drawer-category-links">{entries}<a href="{dest}">Xem tất cả{ARROW}</a></div></details></div>'
    return desktop,mobile

def house_gallery(r,picture,cover=0):
    f=r['fields']
    return f'<div class="project-images"><button class="source-project-cover" type="button" data-album="{r["code"]}" data-photo="{cover}" aria-label="Xem album 4 ảnh nội thất gỗ tự nhiên cho nhà phố">{picture(r["photos"][cover],f["photoCaptions"][cover],photo_note=f["credit"])}<span>Xem album 4 ảnh ↗</span></button><div class="project-thumbnails">'+''.join(f'<button type="button" data-album="{r["code"]}" data-photo="{i}" aria-label="Xem ảnh {i+1}: {esc(caption)}">{picture(photo,caption,columns=4,photo_note=f["credit"])}</button>' for i,(photo,caption) in enumerate(zip(r['photos'],f['photoCaptions'])))+'</div></div>'

def render_home(by, config, picture, homecards, homeprojects, work, hero):
    label=lambda text:f'<p class="p-label">{text}</p>'
    heading=lambda eyebrow,title,link,href:f'<div class="p-heading"><div>{label(eyebrow)}<h2>{title}</h2></div><a class="text-link" href="{href}">{link}{ARROW}</a></div>'
    rooms='<section class="wrap p-section room-explorer" id="khong-gian">'+heading('01 / KHÔNG GIAN SỐNG','Mỗi không gian,<br>một cách sống.','Khám phá tất cả','mau-noi-that/')+'<div class="room-layout">'
    for entry in config['rooms']:
        r=by[entry['code']];sample=by[entry['sample']]
        rooms+=f'<a class="room-tile" href="mau-noi-that/?room={r["code"]}">{picture(sample["photos"][0],r["title"])}<span class="room-caption"><span>{esc(r["title"])}<small>Khám phá những góc nhìn</small></span>{ARROW}</span></a>'
    rooms+='</div><p class="p-credit">Hình ảnh không gian minh họa.</p></section>'
    featured='<section class="wrap p-section collection" id="mau-noi-that">'+heading('02 / GỢI Ý CHO BẠN','Những mẫu đáng lưu lại.','Xem tất cả mẫu','mau-noi-that/')+'<div class="filters" role="group" aria-label="Lọc mẫu nổi bật">'+''.join(f'<button class="pill" type="button" data-filter="{key}" aria-pressed="false">{title}</button>' for key,title in [('living','Phòng khách'),('kitchen','Phòng bếp'),('bedroom','Phòng ngủ')])+'<a class="text-link" href="nhu-cau/hang-muc/">Chọn hạng mục ↗</a></div><p class="visually-hidden" id="filter-status" role="status"></p><div class="three-grid sample-grid" id="sample-grid">'+homecards+'</div><p id="collection-count" class="result-count" role="status"></p><div class="sample-rail-controls" data-home-rail hidden><span>Ảnh minh họa</span><div><button type="button" class="icon-button" data-rail-step="-1" aria-label="Mẫu trước">←</button><span data-rail-count aria-live="polite">1 / 3</span><button type="button" class="icon-button" data-rail-step="1" aria-label="Mẫu tiếp theo">→</button></div></div></section>'
    picker='<div class="scene-picker" role="group" aria-label="Chọn không gian" hidden>'
    scenes=''
    for index,scene in enumerate(config['scenes']):
        picker+=f'<button type="button" data-room-view="{scene["id"]}" data-url="{by[scene["sample"]]["url"]}" aria-pressed="{"false" if index else "true"}">{esc(scene["title"])}</button>'
        markers='';templates='';fallback=''
        for h in scene['hotspots']:
            r=by[h['sample']];ident=scene['id']+'-'+h['id']
            markers+=f'<button class="hotspot-marker" style="--x:{h["x"]}%;--y:{h["y"]}%" type="button" data-hotspot="{ident}" aria-label="Khám phá {esc(h["label"])}" aria-expanded="false" aria-controls="hotspot-popover-{scene["id"]}" hidden><span aria-hidden="true">+</span><small aria-hidden="true">{esc(h["label"])}</small></button>'
            relation='Mẫu tương tự' if h['similar'] else 'Mẫu trong ảnh minh họa'
            templates+=f'<template id="hotspot-{ident}"><div class="hotspot-card-intro">{picture(r["photos"][0],r["title"],columns=3)}<div>{label(relation)}<h3><span class="desktop-detail">{esc(h["label"])}</span><span class="compact-detail">{esc(r["title"])}</span></h3><p class="meta"><span class="compact-detail">{esc(h["label"])}</span><span class="desktop-detail">{esc(r["title"])} · {esc(h.get("description",r["body"].split(".")[0]+"."))}</span></p></div></div><div class="hotspot-card-actions"><a class="text-link" href="{r["url"]}">Xem chi tiết{ARROW}</a><button type="button" class="pill" data-save="{r["id"]}" aria-pressed="false">Lưu mẫu</button><a class="pill primary" href="tu-van/?context={r["code"]}"><span class="desktop-detail">Nhận tư vấn</span><span class="compact-detail">Tư vấn mẫu này</span></a></div></template>'
            fallback+=f'<li><a href="{r["url"]}">{esc(h["label"])} · {esc(r["title"])}{ARROW}</a><small>{relation}</small></li>'
        view=f'<div class="hotspot-scene" data-scene="{scene["id"]}">{picture(scene["image"],scene["alt"],columns=1)}{markers}<div class="hotspot-popover" id="hotspot-popover-{scene["id"]}" role="region" aria-label="Chi tiết nội thất" hidden></div>{templates}</div>'
        if index:
            scenes+=f'<template data-view="{scene["id"]}">{view}</template>'
        else:
            scenes+=view+f'<ul class="hotspot-fallback">{fallback}</ul>'
    hotspots='<section class="p-section detail-explorer" id="chi-tiet"><div class="wrap">'+heading('03 / MỘT GÓC NHÌN GẦN HƠN','Khám phá từng chi tiết.','Xem không gian này',by[config['scenes'][0]['sample']]['url'])+'<p class="p-intro">Chọn dấu cộng để khám phá món đồ trong không gian và những mẫu có cùng tinh thần.</p>'+picker+'</div>'+scenes+'<p class="p-credit">Ảnh minh họa. Mẫu tương tự được ghi rõ; vật liệu và kích thước cần đối chiếu trước khi đặt làm.</p></div></section>'
    r=by['source-house'];f=r['fields']
    projects='<section class="wrap p-section projects p-projects" id="du-an">'+heading('04 / TƯ LIỆU HOÀNG GIA PHÁT','Không gian, qua từng góc nhìn.','Khám phá công trình','du-an/')+f'<article class="source-project-feature">{house_gallery(r,picture)}<div class="source-project-copy">'+label('TƯ LIỆU TỪ WEBSITE HOÀNG GIA PHÁT')+f'<h3>{esc(r["title"])}</h3><p>{esc(r["body"])}</p><p class="meta"><a href="{esc(f["source"])}" target="_blank" rel="noopener noreferrer">Ảnh từ website Hoàng Gia Phát · Xem nguồn ↗</a></p><div class="actions"><a class="pill primary" href="{r["url"]}">Khám phá công trình{ARROW}</a><a class="text-link" href="tu-van/?context=source-house">Tư vấn hạng mục tương tự{ARROW}</a></div></div></article><div class="inspiration-heading">'+label('THÊM Ý TƯỞNG')+'<h3>Cảm hứng cho không gian của bạn.</h3></div><div class="two-grid" id="project-grid">'+homeprojects+'</div></section>'
    materials='<section class="p-section material-explorer" id="chat-lieu"><div class="wrap material-layout"><div class="material-copy">'+label('05 / CẢM NHẬN CHẤT LIỆU')+'<h2>Sắc gỗ, chất riêng.</h2><p class="p-intro">Bắt đầu từ cảm nhận về màu và vân gỗ. Hoàn thiện lựa chọn bằng mẫu vật liệu thực tế.</p><div class="material-options" role="group" aria-label="Khám phá chất liệu">'
    for i,e in enumerate(config['materials']):
        r=by[e['code']]
        materials+=f'<a class="material-choice" style="--crop:{e["crop"]}" href="mau-noi-that/?wood={r["code"]}" data-material="{r["code"]}" aria-controls="material-{r["code"]}"><span class="p-number">0{i+1}</span><span>{esc(r["title"])}</span>{ARROW}</a>'
    materials+='</div></div><div class="material-panels" aria-live="polite">'
    for i,e in enumerate(config['materials']):
        r=by[e['code']];sample=by[e['sample']]
        materials+=f'<figure class="material-panel" id="material-{r["code"]}" data-material-panel="{r["code"]}">{picture(sample["photos"][0],sample["title"])}<figcaption><h3>{esc(r["title"])}</h3><p>{esc(r["body"])}</p><p class="desktop-detail">Ứng dụng minh họa · {esc(sample["title"])}</p><a class="text-link" href="mau-noi-that/?wood={r["code"]}"><span class="compact-detail">Xem mẫu {esc(r["title"].lower())}</span><span class="desktop-detail">Tìm hiểu vật liệu</span>{ARROW}</a><small><span class="compact-detail">Không gian minh họa, không phải thay vật liệu trên cùng một sản phẩm.</span><span class="desktop-detail">Vân gỗ và không gian chỉ mang tính minh họa.</span></small></figcaption></figure>'
    materials+='</div></div></section>'
    films=workshop(config['workshopVideos'],label('06 / HÀNH TRÌNH THI CÔNG'))
    def chapter(number,title):
        return f'{number+bool(films):02} / {title}'
    services=[r for r in by.values() if r['kind']=='service']
    story='<section class="wrap p-section about" id="gioi-thieu"><figure class="story-image">'+picture('xuong','Người thợ làm việc tại xưởng gỗ')+'<figcaption>Ảnh minh họa</figcaption></figure><div id="dich-vu" class="story-copy">'+label(chapter(6,'VỀ HOÀNG GIA PHÁT'))+'<h2>Từ bản vẽ<br>đến từng món đồ.</h2><p class="about-description">Hoàng Gia Phát tư vấn, thiết kế, sản xuất và thi công nội thất tại TP.HCM và khu vực phía Nam. Phương án được trao đổi theo hiện trạng, công năng và nhu cầu sử dụng.</p><div class="story-links"><a class="text-link" href="gioi-thieu/">Câu chuyện Hoàng Gia Phát'+ARROW+'</a><a class="text-link" href="dich-vu/">Khám phá dịch vụ'+ARROW+'</a></div><details class="story-services"><summary>Các dịch vụ nhận làm <span aria-hidden="true">+</span></summary><div class="service-pills">'+''.join(f'<a class="pill" href="nhu-cau/?service={r["code"]}">{esc(r["title"])}</a>' for r in services)+'</div></details></div></section>'
    lines=[p for p in by['process']['body'].split('\n') if p]
    workflow='<section class="wrap p-section workflow" id="quy-trinh">'+heading(chapter(7,'ĐỒNG HÀNH CÙNG BẠN'),'Từng bước, rõ ràng.','Tìm hiểu quy trình','quy-trinh/')+'<div class="workflow-layout"><div class="workflow-note"><h3>Một phương án bắt đầu<br>từ việc lắng nghe.</h3><p>Từ nhu cầu ban đầu đến bản vẽ, sản xuất và bàn giao. Cùng thống nhất từng phần trước khi triển khai.</p><a class="text-link" href="nhu-cau/">Chuẩn bị nhu cầu'+ARROW+'</a></div><div class="workflow-steps">'
    for i in range(0,len(lines),2):
        workflow+=f'<details class="workflow-step" {"open" if i==0 else ""}><summary><span class="p-number">{lines[i][:2]}</span><h3>{esc(lines[i][5:].strip())}</h3><span class="workflow-plus" aria-hidden="true">+</span></summary><div><p>{esc(lines[i+1])}</p></div></details>'
    workflow+='</div></div></section>'
    journal='<section class="wrap p-section knowledge" id="kien-thuc">'+heading(chapter(8,'GÓC KIẾN THỨC'),'Những điều nên biết,<br>trước khi bắt đầu.','Tất cả bài viết','kien-thuc/')+'<div class="journal-layout" id="article-grid">'
    for r in [by['post0'],by['post1'],by['post4']]:
        journal+=f'<article><a class="image-button" href="{r["url"]}">{picture(r["photos"][0],r["fields"]["photoDescription"],photo_note=r["fields"]["photoCredit"])}</a><div class="journal-copy">{label(esc(r["fields"]["topic"]))}<h3><a href="{r["url"]}">{esc(r["title"])}</a></h3><p>{esc(r["fields"]["summary"])}</p><a class="article-link" href="{r["url"]}">Đọc bài viết{ARROW}</a></div></article>'
    journal+='</div></section>'
    company=by['company']['fields']
    consult='<section class="p-section smart-consult" id="bat-dau"><div class="wrap">'+label(chapter(9,'BẮT ĐẦU CÂU CHUYỆN CỦA BẠN'))+'<div class="consult-heading"><h2>Bạn đang lên kế hoạch<br>cho không gian của mình?</h2><p>Chọn điều bạn quan tâm.<br> Cùng chuẩn bị cho một cuộc trao đổi cụ thể hơn.</p></div><div class="consult-choices">'+''.join(f'<a href="{dest}"><span class="p-number">0{i+1}</span><span>{title}</span>{ARROW}</a>' for i,(title,dest) in enumerate([('Thiết kế nội thất','nhu-cau/?service=s0'),('Nội thất trọn gói','nhu-cau/?service=s3'),('Đặt làm từng hạng mục','nhu-cau/?service=s4'),('Tìm hiểu vật liệu','vat-lieu/')]))+f'</div><div class="consult-actions"><a class="pill primary" href="nhu-cau/">Chuẩn bị nhu cầu{ARROW}</a><a class="text-link" href="tel:{company["phone"]}">Gọi {company["phone"]}{ARROW}</a><a class="text-link" href="{company["zalo"]}" target="_blank" rel="noopener noreferrer">Trao đổi qua Zalo{ARROW}</a><a class="text-link" href="du-toan/">Chuẩn bị dự toán{ARROW}</a></div><details class="consult-work"><summary>Chọn nhanh từng hạng mục <span aria-hidden="true">+</span></summary>'+work+'</details></div></section>'
    return ('<main id="main">'+hero+rooms+featured+hotspots+projects+materials+films+
            comparison(config['beforeAfter'])+story+workflow+reviews(config['testimonials'])+
            journal+support(config['afterSales'],by)+consult+'</main>')
