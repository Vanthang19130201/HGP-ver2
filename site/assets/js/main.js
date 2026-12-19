'use strict';
(() => {
  document.documentElement.classList.add('js');
  const $ = (selector, root = document) => root.querySelector(selector);
  const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];
  const source = $('#hgp-data');
  if (!source) return;
  let data;
  try { data = JSON.parse(source.textContent); } catch { return; }
  const samples = new Map(data.samples.map(sample => [sample.id, sample]));

  function el(tag, className, text) {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined) node.textContent = text;
    return node;
  }
  function action(text, attributes = {}, className = 'pill') {
    const node = el('button', className, text);
    node.type = 'button';
    Object.entries(attributes).forEach(([key, value]) => node.setAttribute(key, value));
    return node;
  }
  function icon(name) {
    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    svg.setAttribute('viewBox', '0 0 24 24');
    svg.setAttribute('class', 'icon');
    svg.setAttribute('fill', 'none');
    svg.setAttribute('stroke', 'currentColor');
    svg.setAttribute('stroke-width', '1.6');
    svg.setAttribute('stroke-linecap', 'round');
    svg.setAttribute('stroke-linejoin', 'round');
    svg.setAttribute('aria-hidden', 'true');
    const path = document.createElementNS(svg.namespaceURI, 'path');
    path.setAttribute('d', name === 'search' ? 'M10.5 4a6.5 6.5 0 1 0 0 13 6.5 6.5 0 0 0 0-13M16 16l4 4' : 'M6 3h12v18l-6-4-6 4z');
    svg.append(path);
    return svg;
  }
  function photo(item, className = '', lazy = true) {
    const image = el('img', className);
    image.src = new URL(item.image.startsWith('/media/') ? item.image : `assets/images/${item.image}`, document.baseURI).href;
    image.alt = `${item.name || item.title} — ảnh minh họa`;
    image.width = item.width;
    image.height = item.height;
    if (lazy) image.loading = 'lazy';
    return image;
  }
  function announce(text) { const status = $('#site-status'); if (status) status.textContent = text; }
  let feedbackTimer;
  function showFeedback(text, undo = null) {
    const toast = $('#save-feedback');
    if (!toast) return;
    clearTimeout(feedbackTimer); toast.replaceChildren(el('span','',text)); toast.classList.add('visible');
    if(undo){const button=action('Hoàn tác',{},'feedback-undo');button.addEventListener('click',()=>{undo();showFeedback('Đã hoàn tác.');announce('Đã hoàn tác.');safeFocus($('.saved-trigger'));},{once:true});toast.append(button);}
    const resume=()=>{clearTimeout(feedbackTimer);feedbackTimer=setTimeout(()=>{if(!toast.contains(document.activeElement))toast.classList.remove('visible');},undo?8000:3200);};
    toast.onpointerenter=toast.onfocusin=()=>clearTimeout(feedbackTimer);toast.onpointerleave=toast.onfocusout=resume;resume();
  }
  function lockScroll() { document.body.classList.toggle('scroll-locked', !!$('dialog[open]')); }
  function safeFocus(node) {
    const target = node?.isConnected && node.getClientRects().length ? node : $('.brand');
    target?.focus({preventScroll:true});
  }

  // SavedSamples: only known, non-sensitive identifiers ever enter storage.
  const SavedSamples = {
    key: 'hgp.savedSamples.v1', ids: new Set(), available: true,
    read() {
      try {
        const raw = localStorage.getItem(this.key);
        const parsed = raw === null ? [] : JSON.parse(raw);
        if (!Array.isArray(parsed)) throw new Error('Invalid saved sample data');
        this.ids = new Set(parsed.filter(id => typeof id === 'string' && samples.has(id)));
      } catch(e) { this.ids = new Set(); if(e.name==='SecurityError')this.available=false; }
    },
    toggle(id) {
      if (!samples.has(id)) return;
      const previous=[...this.ids];
      this.ids.has(id) ? this.ids.delete(id) : this.ids.add(id);
      this.replace([...this.ids]);
      const message = this.ids.has(id) ? 'Đã lưu mẫu nội thất.' : 'Đã bỏ lưu mẫu nội thất.';
      announce(message);
      showFeedback(message,()=>this.replace([...this.ids].filter(x=>x!==id).concat(previous.includes(id)?[id]:[])));
    },
    replace(ids) {
      this.ids=new Set(ids.filter(id=>samples.has(id)));
      try { localStorage.setItem(this.key, JSON.stringify([...this.ids])); this.available = true; }
      catch { this.available = false; }
      this.sync();
      document.dispatchEvent(new Event('hgp:saved'));
    },
    sync() {
      $$('[data-save]').forEach(button => {
        const item = samples.get(button.dataset.save);
        const saved = this.ids.has(button.dataset.save);
        button.setAttribute('aria-pressed', String(saved));
        button.setAttribute('aria-label', `${saved ? 'Bỏ lưu mẫu' : 'Lưu mẫu'} ${item?.name || 'nội thất'}`);
        if (!button.classList.contains('icon-button')) button.textContent = saved ? 'Bỏ lưu mẫu' : 'Lưu mẫu';
      });
      $$('.saved-count').forEach(count => { count.textContent = String(this.ids.size); count.hidden = !this.ids.size; });
      $$('.saved-trigger').forEach(button => button.setAttribute('aria-label', `Mẫu đã lưu${this.ids.size ? `, ${this.ids.size} mẫu` : ''}`));
    }
  };
  SavedSamples.read();
  addEventListener('storage', event => {
    if (event.key !== SavedSamples.key && event.key !== null) return;
    SavedSamples.read(); SavedSamples.sync();
    document.dispatchEvent(new Event('hgp:saved'));
  });

  // More navigation uses disclosure semantics: links/buttons retain native Tab behavior.
  let pointerMenu = null, pointerTarget = null;
  const desktopMore = $('#more-trigger-desktop')?.closest('[data-more-menu]');
  const canHoverMore = matchMedia('(min-width:1121px) and (hover:hover) and (pointer:fine)');
  let moreTimer, openedByHover = false;
  function closeMoreMenu(menu = null, restoreFocus = false) {
    clearTimeout(moreTimer);
    openedByHover = false;
    const menus = menu ? [menu] : $$('[data-more-menu].is-open');
    menus.forEach(item => {
      const trigger = $('.more-trigger', item), panel = $('.more-panel', item);
      if (!trigger || !panel) return;
      item.classList.remove('is-open');
      trigger.setAttribute('aria-expanded', 'false');
      panel.setAttribute('aria-hidden', 'true');
      panel.inert = true;
      if (restoreFocus) safeFocus(trigger);
    });
  }
  function openMoreMenu(trigger) {
    const menu = trigger?.closest('[data-more-menu]');
    const panel = menu && document.getElementById(trigger.getAttribute('aria-controls'));
    if (!menu || !panel) return;
    closeMoreMenu();
    panel.inert = false;
    panel.setAttribute('aria-hidden', 'false');
    trigger.setAttribute('aria-expanded', 'true');
    menu.classList.add('is-open');
  }
  function toggleMoreMenu(trigger) {
    if (trigger.getAttribute('aria-expanded') === 'true') closeMoreMenu(trigger.closest('[data-more-menu]'));
    else openMoreMenu(trigger);
  }
  function handleOutsideClick(event) {
    $$('[data-more-menu].is-open').forEach(menu => {
      if (!menu.contains(event.target)) closeMoreMenu(menu);
    });
  }
  function handleEscClose(event) {
    if (event.key !== 'Escape') return;
    clearTimeout(moreTimer);
    const menu = $('[data-more-menu].is-open');
    if (!menu) return;
    event.preventDefault();
    closeMoreMenu(menu, true);
  }
  desktopMore?.addEventListener('pointerenter', event => {
    if (event.pointerType !== 'mouse' || !canHoverMore.matches) return;
    clearTimeout(moreTimer);
    if (desktopMore.classList.contains('is-open')) return;
    moreTimer = setTimeout(() => {
      window.HGP?.closeNavigation();
      openMoreMenu($('.more-trigger', desktopMore));
      openedByHover = true;
    }, 160);
  });
  desktopMore?.addEventListener('pointerleave', event => {
    if (event.pointerType !== 'mouse') return;
    clearTimeout(moreTimer);
    if (openedByHover) moreTimer = setTimeout(() => {
      if (!desktopMore.querySelector('.more-panel').contains(document.activeElement) && pointerMenu !== desktopMore)
        closeMoreMenu(desktopMore);
    }, 220);
  });
  document.addEventListener('click', event => {
    const trigger = event.target.closest('.more-trigger');
    // WebKit touch adjustment can retarget a tap on non-interactive panel text
    // to the nearby disclosure button. Keep the actual pointer target authoritative.
    const adjustedTouch = trigger && pointerMenu===trigger.closest('[data-more-menu]') && pointerTarget && !trigger.contains(pointerTarget);
    if (trigger && !adjustedTouch) toggleMoreMenu(trigger);
    const row = event.target.closest('.more-item');
    if (row) closeMoreMenu(row.closest('[data-more-menu]'));
    handleOutsideClick(event);
    queueMicrotask(() => { pointerMenu = null; pointerTarget = null; });
  });
  document.addEventListener('keydown', event => {
    pointerMenu = null; pointerTarget = null;
    handleEscClose(event);
    const menu = event.target.closest('[data-more-menu]');
    if (!menu || !['ArrowDown','ArrowUp','Home','End'].includes(event.key)) return;
    const trigger = $('.more-trigger', menu);
    const rows = $$('.more-item', menu);
    if (!rows.length) return;
    if (event.target === trigger && ['ArrowDown','ArrowUp'].includes(event.key)) {
      event.preventDefault(); openMoreMenu(trigger);
      (event.key === 'ArrowDown' ? rows[0] : rows.at(-1)).focus();
    } else if (menu.classList.contains('is-open') && rows.includes(event.target)) {
      event.preventDefault();
      const index = rows.indexOf(event.target);
      const next = event.key === 'Home' ? 0 : event.key === 'End' ? rows.length - 1
        : (index + (event.key === 'ArrowDown' ? 1 : -1) + rows.length) % rows.length;
      rows[next].focus();
    }
  });
  // Pointer interaction on panel labels/padding legitimately moves focus to body.
  // Do not make the panel inert before that pointer's click can finish.
  document.addEventListener('pointerdown', event => {
    clearTimeout(moreTimer);
    pointerTarget = event.target;
    pointerMenu = event.target.closest('[data-more-menu]');
    handleOutsideClick(event);
  }, true);
  document.addEventListener('pointercancel', () => { pointerMenu = null; pointerTarget = null; }, true);
  $$('[data-more-menu]').forEach(menu => menu.addEventListener('focusout', event => {
    if (pointerMenu !== menu && event.relatedTarget && !menu.contains(event.relatedTarget)) closeMoreMenu(menu);
  }));
  document.addEventListener('keydown', event => {
    if (event.key !== 'Tab') return;
    requestAnimationFrame(() => {
      $$('[data-more-menu].is-open').forEach(menu => {
        if (!menu.contains(document.activeElement)) closeMoreMenu(menu);
      });
    });
  });
  matchMedia('(min-width:1121px)').addEventListener('change', () => {
    const activeMenu = $('[data-more-menu].is-open');
    closeMoreMenu(activeMenu, !!activeMenu?.contains(document.activeElement));
  });

  // MobileNavigation uses a native modal drawer for focus containment and inert background.
  const MobileNavigation = {
    drawer: $('#mobile-drawer'), trigger: $('.menu-toggle'), restore: true,
    open() {
      if (!this.drawer || this.drawer.open) return;
      closeMoreMenu();
      this.restore = true;
      this.drawer.showModal(); this.trigger?.setAttribute('aria-expanded', 'true'); lockScroll();
      $('a', this.drawer)?.focus();
    },
    close(restore = true) {
      if (!this.drawer?.open) return;
      this.restore = restore;
      closeMoreMenu();
      this.drawer.close(); this.trigger?.setAttribute('aria-expanded', 'false'); lockScroll();
    },
    init() {
      this.trigger?.addEventListener('click', () => this.open());
      $('[data-drawer-close]')?.addEventListener('click', () => this.close());
      this.drawer?.addEventListener('close', () => {
        if (this.drawer.open) return;
        closeMoreMenu();
        this.trigger?.setAttribute('aria-expanded', 'false'); lockScroll();
        if (this.restore) safeFocus(this.trigger);
      });
      this.drawer?.addEventListener('click', event => { if (event.target === this.drawer) {
        const rect = this.drawer.getBoundingClientRect();
        if (event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom) this.close();
      }});
      matchMedia('(min-width:1121px)').addEventListener('change', event => { if (event.matches) this.close(); });
    }
  };
  MobileNavigation.init();

  // HeaderController: native anchors retain hash history and browser back/forward behavior.
  function HeaderController() {
    const header = $('.site-header');
    const links = $$('#navigation>a');
    const targets = links.map(link => ({link, target:document.getElementById(link.hash.slice(1))})).filter(item => item.target);
    let scheduled = false;
    function update() {
      scheduled = false;
      header?.classList.toggle('scrolled', scrollY > 30);
      let active = targets[0];
      targets.forEach(item => { if (item.target.getBoundingClientRect().top < 180) active = item; });
      if (targets.length) links.forEach(link => { if (link === active?.link) link.setAttribute('aria-current','location'); else link.removeAttribute('aria-current'); });
    }
    addEventListener('scroll', () => { if (!scheduled) { scheduled = true; requestAnimationFrame(update); } }, {passive:true});
    addEventListener('hashchange', update);
    update();
    document.addEventListener('click', event => {
      const link = event.target.closest('a[href^="#"]');
      if (link) {
        closeMoreMenu();
        if (MobileNavigation.drawer?.contains(link)) { MobileNavigation.close(false); const destination = document.getElementById(link.hash.slice(1)); setTimeout(() => { if (destination) { destination.tabIndex = -1; destination.focus({preventScroll:true}); } }, 0); }
      }
    });
  }
  HeaderController();

  // HeroCarousel: manual, decoded before swapping, last requested slide wins.
  function HeroCarousel() {
    const root = $('.hero'), image = $('#hero-image'), count = $('#slide-count');
    if (!root || !image) return;
    if(root.dataset.carouselBound)return;root.dataset.carouselBound='true';
    const slides = data.heroSlides;
    if(!slides?.length)return;
    const slideCount=i=>[i+1,slides.length].map(n=>String(n).padStart(2,'0')).join(' / ');
    count.textContent=slideCount(0);
    if(slides.length===1){const controls=$('.carousel-controls',root);if(controls)controls.hidden=true;return;}
    const slideURL=src=>new URL(src.startsWith('/media/')?src:'assets/images/'+src,document.baseURI).href;
    let index = 0, shown = 0, version = 0, touch;
    const cache = new Map();
    function preload(i) {
      const variant=matchMedia('(max-width:700px)').matches?slides[i].mobile:slides[i].image;
      if (!cache.has(variant)) cache.set(variant, new Promise((resolve, reject) => {
        const next = new Image(); next.src = slideURL(variant);
        next.decode().then(() => resolve(next.src)).catch(error=>{cache.delete(variant);reject(error);});
      }));
      return cache.get(variant);
    }
    async function show(delta) {
      index = (index + delta + slides.length) % slides.length;
      const wanted = index, token = ++version;
      root.setAttribute('aria-busy','true'); image.classList.add('loading');
      try {
        await preload(wanted);
        if (token !== version) return;
        const frame=$('.hero-photo'),previous=$('.hero-fade',frame);previous?.remove();
        if(!matchMedia('(prefers-reduced-motion:reduce)').matches){const fade=new Image();fade.className='hero-fade';fade.alt='';fade.setAttribute('aria-hidden','true');fade.src=image.currentSrc;frame.append(fade);requestAnimationFrame(()=>requestAnimationFrame(()=>fade.classList.add('is-fading')));setTimeout(()=>fade.remove(),360);}
        $('.hero-photo source')?.setAttribute('srcset',slideURL(slides[wanted].mobile));
        image.src = slideURL(slides[wanted].image); image.alt = `${slides[wanted].alt} — ảnh minh họa`;
        shown=wanted;
        root.dataset.slide=String(wanted);
        count.textContent = slideCount(wanted);
        $$('[data-hero-slide]',root).forEach(b=>b.setAttribute('aria-pressed',String(Number(b.dataset.heroSlide)===wanted)));
      } catch { if (token === version) { index = shown; announce('Chưa tải được ảnh. Vui lòng thử lại.'); } }
      finally { if (token === version) { root.removeAttribute('aria-busy'); image.classList.remove('loading'); } }
    }
    $('[data-prev]')?.addEventListener('click', () => show(-1));
    $('[data-next]')?.addEventListener('click', () => show(1));
    $$('[data-hero-slide]',root).forEach(b=>b.addEventListener('click',()=>show(Number(b.dataset.heroSlide)-index)));
    root.addEventListener('keydown', event => { if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') { event.preventDefault(); show(event.key === 'ArrowRight' ? 1 : -1); } });
    image.addEventListener('touchstart', event => { const point = event.changedTouches[0]; touch = {x:point.clientX,y:point.clientY}; }, {passive:true});
    image.addEventListener('touchend', event => {
      if (!touch) return;
      const point = event.changedTouches[0], dx = point.clientX-touch.x, dy = point.clientY-touch.y;
      if (Math.abs(dx)>45 && Math.abs(dx)>Math.abs(dy)*1.5) show(dx<0?1:-1);
      touch = null;
    }, {passive:true});
    image.addEventListener('touchcancel', () => touch = null, {passive:true});
    // Other slides load on demand; the first hero gets network priority.
  }
  HeroCarousel();

  // SampleCollection and CMS-ready cards share the same embedded JSON data.
  function updateHomeRail() {
    const grid=$('#sample-grid'),controls=$('[data-home-rail]');if(!grid||!controls)return;
    const cards=$$('.sample-card:not([hidden])',grid),mobile=matchMedia('(max-width:700px)').matches;
    controls.hidden=!mobile||cards.length<2;
    if(!cards.length)return;
    const index=cards.reduce((best,card,i)=>Math.abs(card.offsetLeft-grid.offsetLeft-grid.scrollLeft)<Math.abs(cards[best].offsetLeft-grid.offsetLeft-grid.scrollLeft)?i:best,0);
    $('[data-rail-count]').textContent=`${index+1} / ${cards.length}`;
    $('[data-rail-step="-1"]').disabled=index===0;$('[data-rail-step="1"]').disabled=index===cards.length-1;
  }
  function mountHomeDiscovery() {
    const grid=$('#sample-grid');if(grid&&!grid.dataset.railBound){grid.dataset.railBound='true';grid.addEventListener('scroll',()=>requestAnimationFrame(updateHomeRail),{passive:true});}
    const button=$('[data-work-toggle]');if(button){const mobile=matchMedia('(max-width:700px)').matches,expanded=button.getAttribute('aria-expanded')==='true';button.hidden=!mobile;$$('#work-grid .work-item').forEach((n,i)=>n.hidden=mobile&&!expanded&&i>3);}
    updateHomeRail();
  }
  addEventListener('resize',mountHomeDiscovery);
  document.addEventListener('click',event=>{
    const step=event.target.closest('[data-rail-step]');
    if(step){const grid=$('#sample-grid'),cards=$$('.sample-card:not([hidden])',grid),current=cards.findIndex(card=>Math.abs(card.offsetLeft-grid.offsetLeft-grid.scrollLeft)<card.clientWidth/2),next=Math.max(0,Math.min(cards.length-1,Math.max(0,current)+Number(step.dataset.railStep)));if(cards[next])grid.scrollTo({left:cards[next].offsetLeft-grid.offsetLeft,behavior:matchMedia('(prefers-reduced-motion:reduce)').matches?'instant':'smooth'});}
    const button=event.target.closest('[data-work-toggle]');if(button){const expanded=button.getAttribute('aria-expanded')!=='true';button.setAttribute('aria-expanded',String(expanded));button.replaceChildren(document.createTextNode(expanded?'Thu gọn hạng mục −':'Xem thêm hạng mục +'));mountHomeDiscovery();}
  });
  const SampleCollection = {
    filter: 'all',
    render() {
      const grid = $('#sample-grid'); if (!grid) return;
      const existing = $$('.sample-card', grid);
      const featured = data.samples.filter(sample => !data.featured || data.featured.includes(sample.id));
      const visible = featured.filter(sample => this.filter === 'all' || sample.categoryId === this.filter);
      if (existing.length === featured.length) {
        existing.forEach(card => { card.hidden = this.filter !== 'all' && card.dataset.category !== this.filter; });
      } else {
        grid.replaceChildren();
        visible.forEach(sample => {
          const card = el('article','sample-card'); card.dataset.category = sample.categoryId;
          const frame = el('div','sample-photo');
          const view = el('a', 'image-button'); view.href=sample.url;view.setAttribute('aria-label',`Xem ${sample.name}`);view.append(photo(sample));
          const save = action('', {'data-save':sample.id}, 'icon-button bookmark'); save.append(icon('bookmark'));
          frame.append(view,save);
          const heading = el('h3'), link = el('a','',sample.name);link.href=sample.url;heading.append(link);
          card.append(frame,heading,el('p','',`${sample.category} · ${sample.material}`)); grid.append(card);
        });
      }
      if (!visible.length) grid.append(el('p','empty-state','Chưa có mẫu thuộc nhóm này. Hãy chọn Tất cả để xem lại.'));
      $('#collection-count').textContent = `${visible.length} mẫu nội thất · Hình ảnh minh họa`;
      $$('[data-filter]').forEach(button => button.setAttribute('aria-pressed',String(button.dataset.filter===this.filter)));
      grid.scrollLeft=0;mountHomeDiscovery();
      SavedSamples.sync();
    }
  };
  SampleCollection.render();
  // Shared cards are static HTML; only filters and saved IDs need hydration.
  document.addEventListener('click', event => {
    const button=event.target.closest('[data-save],[data-filter]');
    if (!button) return;
    if (button.hasAttribute('data-save')) SavedSamples.toggle(button.dataset.save);
    else {SampleCollection.filter=SampleCollection.filter===button.dataset.filter?'all':button.dataset.filter;SampleCollection.render();}
  });
  SavedSamples.sync();
  const footerWide=matchMedia('(min-width:1001px)');
  const mountFooter=()=>{const details=$('.footer-studio .footer-details');if(details)details.open=footerWide.matches;};
  footerWide.addEventListener('change',mountFooter);mountFooter();
  // Shared static-page navigation keeps the header and the disclosure fix intact.
  window.HGP = {
    syncSaved: () => SavedSamples.sync(),
    refreshSaved: () => { SavedSamples.read(); SavedSamples.sync(); },
    savedIds: () => [...SavedSamples.ids],
    canPersistSaved: () => SavedSamples.available,
    clearSaved: () => { const previous=[...SavedSamples.ids];SavedSamples.replace([]);announce('Đã xóa các mẫu đã lưu.');showFeedback('Đã xóa các mẫu đã lưu.',()=>SavedSamples.replace([...new Set([...SavedSamples.ids,...previous])])); },
    notify: (message)=>{announce(message);showFeedback(message);},
    sample: id=>samples.get(id),
    closeNavigation: () => { closeMoreMenu(); MobileNavigation.close(false); },
    mount: () => { HeroCarousel(); SampleCollection.render(); SavedSamples.sync(); document.dispatchEvent(new Event('hgp:mount')); }
  };
  // Explicit cycling also keeps focus inside the page when the browser's native
  // dialog cycle would otherwise move it into browser chrome.
  document.addEventListener('keydown', event => {
    if (event.key !== 'Tab') return;
    const root = $('#mobile-drawer[open]');
    if (!root) return;
    const focusable = $$('a[href],button:not([disabled]),input:not([disabled]),textarea:not([disabled]),select:not([disabled]),summary,[tabindex]:not([tabindex="-1"])', root)
      .filter(node => node.getClientRects().length && getComputedStyle(node).visibility !== 'hidden');
    const first = focusable[0], last = focusable.at(-1), current = document.activeElement;
    if (!first) { event.preventDefault(); root.focus(); return; }
    if (event.shiftKey && (current === first || !focusable.includes(current))) { event.preventDefault(); last.focus(); }
    else if (!event.shiftKey && (current === last || !focusable.includes(current))) { event.preventDefault(); first.focus(); }
  });
  // Account for direct hashes after content has been created, without replacing native history.
  if(location.hash) requestAnimationFrame(()=>{
    let id;
    try { id = decodeURIComponent(location.hash.slice(1)); } catch { return; }
    const target=document.getElementById(id);
    target?.scrollIntoView({behavior:'instant',block:'start'});
  });
})();
