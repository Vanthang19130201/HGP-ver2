"""Optional homepage sections backed by approved local media."""
from html import escape as esc
from pathlib import Path
from urllib.parse import urlparse

SITE = Path(__file__).resolve().parents[1] / 'site'


def asset(name, kind='images'):
    root = SITE / 'assets' / kind
    path = (SITE / (name or '')).resolve()
    if path.is_relative_to(root) and path.is_file():
        return esc(path.relative_to(SITE).as_posix())
    return ''


def reel_link(video):
    url = video.get('facebookUrl', '')
    parsed = urlparse(url)
    if parsed.scheme == 'https' and parsed.hostname in ('www.facebook.com','facebook.com') and parsed.path.startswith('/reel/'):
        return esc(url)
    return ''


def workshop(group, label, portfolio=False):
    if not group['enabled']:
        return ''
    clips, thumbs = [], []
    for v in group['items']:
        if not v['enabled']:
            continue
        poster = asset(v['poster'])
        full, preview = (asset(v.get(k), 'videos') for k in ('fullSrc','previewSrc'))
        reel = reel_link(v)
        if not poster or not (full or reel):
            continue
        index = len(clips)
        title, description = esc(v['title']), esc(v['description'])
        heading = 'Mỗi chi tiết,<br>một sự tận tâm.'
        intro = 'Theo chân đội ngũ Hoàng Gia Phát trong quá trình thi công và hoàn thiện từng không gian sống, từ những chi tiết nhỏ đến tổng thể công trình.'
        target, action = 'du-an/', 'Khám phá công trình'
        if portfolio:
            heading, intro = esc(v['project']), esc(v['summary'])
            target, action = 'tu-van/', 'Nhận tư vấn'
        link = f'href="{full}"' if full else f'href="{reel}" target="_blank" rel="noopener noreferrer"'
        thumb = asset(v['poster'].replace('/design21/', '/design21/small/')) or poster
        caption = esc(v.get('chapter',v['category'])) if portfolio else title
        thumbs.append(f'''<a {link} data-clip="{index}" class="clip-thumb">
          <img loading="lazy" width="72" height="54" src="{thumb}" alt="{esc(v['posterAlt'])}" aria-hidden="true">
          <span><small>{index+1:02}</small>{caption}</span></a>''')
        fields = [('Khu vực',v['location']),('Hạng mục',v['category'])]
        if v.get('material'):
            fields.append(('Vật liệu',v['material']))
        facts = ''.join(f'<div><dt>{key}</dt><dd>{esc(value)}</dd></div>' for key,value in fields)
        copy = f'''<div class="film-copy">
            {label}<h2>{heading}</h2>
            <p>{intro}</p>
            <div class="film-facts"><h3>{title}</h3><p>{description}</p><dl>{facts}</dl></div>'''
        actions = f'''<div class="film-actions"><a class="pill primary" {link} data-watch>Xem video thi công</a>
            <a class="text-link" href="{target}">{action} <span aria-hidden="true">↗</span></a></div>
            <small>Nguồn video · {esc(v['sourceCredit'])}</small>'''
        if portfolio:
            copy = f'''<div class="film-copy"><div class="project-title"><h2>{heading}</h2>{label}</div>
              <p>{intro}</p><h3 class="visually-hidden">{title}</h3></div>
              <div class="portfolio-actions">'''
        credit = f'<p class="film-credit">{esc(v["posterCredit"])}</p>' if v.get('posterCredit') else ''
        clips.append(f'''<article class="workshop-clip" data-film="{esc(v['id'])}" data-full="{full}" data-preview="{preview}" data-selected="{'false' if index else 'true'}">
          <div class="film-stage">
            <a class="film-cover" {link} data-watch aria-label="Xem video thi công · {title}">
              <img src="{poster}" alt="{esc(v['posterAlt'])}" width="720" height="1280" loading="lazy">
              <span aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M7 4l13 8-13 8Z"/></svg></span>
            </a>
          </div>
          {credit}
          {copy}{actions}</div>
        </article>''')
    if not clips:
        return ''
    return f'''<section class="wrap p-section workshop" id="hanh-trinh-thi-cong" aria-label="Hành trình thi công">
      {''.join(clips)}
      <div class="clip-list" aria-label="Chọn video" role="group">{''.join(thumbs)}</div>
      <dialog class="film-dialog" aria-label="Video thi công"><div><h3></h3><button type="button">Đóng ×</button></div>
      <video controls playsinline preload="none"></video></dialog>
    </section>'''


def comparison(group):
    if not group['enabled'] or not group.get('verified') or not group.get('sourceCredit'):
        return ''
    before, after = asset(group.get('before')), asset(group.get('after'))
    if not before or not after or before == after:
        return ''
    return f'''<section class="wrap p-section comparison"><h2>Sự thay đổi của một không gian.</h2>
      <div class="compare-stage">
        <img loading="lazy" src="{after}" alt="Sau hoàn thiện">
        <img loading="lazy" src="{before}" alt="Trước thi công">
        <span>Trước thi công</span><span>Sau hoàn thiện</span><i aria-hidden="true">↔</i>
        <input type="range" min="0" max="100" value="50" aria-label="Tỷ lệ ảnh trước thi công">
      </div><p class="p-credit">{esc(group['project'])} · {esc(group['sourceCredit'])}</p></section>'''


def reviews(group):
    if not group['enabled']:
        return ''
    quotes=[]
    for entry in group['items']:
        if not (entry.get('verified') and entry.get('sourceCredit') and entry.get('quote') and entry.get('project')):
            continue
        name = esc(entry['name'])+' · ' if entry.get('publishName') and entry.get('name') else ''
        photo = asset(entry.get('image'))
        image = f'<img loading="lazy" src="{photo}" alt="{esc(entry["project"])}">' if photo else ''
        quotes.append(f'''<figure {'' if not quotes else 'hidden'}>{image}<blockquote>{esc(entry['quote'])}</blockquote>
          <figcaption>{name}{esc(entry['project'])}<small>{esc(entry['sourceCredit'])}</small></figcaption></figure>''')
    if not quotes:
        return ''
    controls = '<button data-quote="-1" aria-label="Chia sẻ trước">←</button><button data-quote="1" aria-label="Chia sẻ tiếp">→</button>' if len(quotes)>1 else ''
    return f'<section class="wrap p-section client-voices"><h2>Những chia sẻ từ khách hàng.</h2><div aria-live="polite">{"".join(quotes)}</div>{controls}</section>'


def support(group,by):
    if not group['enabled']:
        return ''
    paths = {
        'wood':'M3 3h18v18H3z M7 3c-4 7 6 9 0 18 M13 3c-5 8 6 11 0 18 M18 3c-4 6 3 10 0 18',
        'plan':'M3 3h18v18H3z M3 13h8v8 M14 3v6h7 M11 13h3',
        'tools':'M3 21v-6L15 3l6 6L9 21H3z M12 6l6 6 M3 15l6 6',
        'care':'M12 2l8 3v6q0 7-8 11-8-4-8-11V5z M8 12l3 3 5-6'
    }
    items=[]
    for item in group['items']:
        href = item['href']
        url = by[href]['url'] if href in by else href
        items.append(f'''<a href="{esc(url)}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linejoin="round" aria-hidden="true"><path d="{paths[item['icon']]}"/></svg>
          <span><strong>{esc(item['title'])}</strong>{esc(item['description'])}</span></a>''')
    return '<section class="wrap p-section" id="after-sales" aria-label="Dịch vụ và hậu mãi">'+''.join(items)+'</section>' if items else ''

