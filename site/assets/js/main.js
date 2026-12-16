'use strict';
(() => {
  const $ = (selector, root = document) => root.querySelector(selector);
  const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];
  const source = $('#hgp-data');
  if (!source) return;
  let data;
  try { data = JSON.parse(source.textContent); } catch { return; }
  const samples = new Map(data.samples.map(sample => [sample.id, sample]));
  const selectedCategories = new Set();
  const normalize = value => String(value).normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[đĐ]/g, 'd').toLowerCase().trim();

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
    image.src = `assets/images/${item.image}`;
    image.alt = `${item.name || item.title} — ảnh minh họa`;
    image.width = item.width;
    image.height = item.height;
    if (lazy) image.loading = 'lazy';
    return image;
  }
  function announce(text) { const status = $('#site-status'); if (status) status.textContent = text; }
  let feedbackTimer;
  function showFeedback(text) {
    const toast = $('#save-feedback');
    if (!toast) return;
    clearTimeout(feedbackTimer); toast.textContent = text; toast.classList.add('visible');
    feedbackTimer = setTimeout(() => toast.classList.remove('visible'), 2400);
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
      } catch { this.ids = new Set(); }
    },
    toggle(id) {
      if (!samples.has(id)) return;
      this.ids.has(id) ? this.ids.delete(id) : this.ids.add(id);
      try { localStorage.setItem(this.key, JSON.stringify([...this.ids])); this.available = true; }
      catch { this.available = false; }
      this.sync();
      const message = this.ids.has(id) ? 'Đã lưu mẫu nội thất.' : 'Đã bỏ lưu mẫu nội thất.';
      announce(message);
      showFeedback(message);
    },
    sync() {
      $$('[data-save]').forEach(button => {
        const item = samples.get(button.dataset.save);
        const saved = this.ids.has(button.dataset.save);
        button.setAttribute('aria-pressed', String(saved));
        button.setAttribute('aria-label', `${saved ? 'Bỏ lưu' : 'Lưu'} ${item?.name || 'mẫu'}`);
        if (!button.classList.contains('icon-button')) button.textContent = saved ? 'Bỏ lưu mẫu' : 'Lưu mẫu';
      });
      $$('.saved-count').forEach(count => { count.textContent = String(this.ids.size); count.hidden = !this.ids.size; });
      $$('[data-info="saved"]').forEach(button => button.setAttribute('aria-label', `Mẫu đã lưu${this.ids.size ? `, ${this.ids.size} mẫu` : ''}`));
    }
  };
  SavedSamples.read();
  addEventListener('storage', event => {
    if (event.key !== SavedSamples.key && event.key !== null) return;
    SavedSamples.read(); SavedSamples.sync();
    if (DialogController.current()?.type === 'saved') DialogController.render(false);
  });

  // More navigation uses disclosure semantics: links/buttons retain native Tab behavior.
  let pointerMenu = null;
  function closeMoreMenu(menu = null, restoreFocus = false) {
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
    const menu = $('[data-more-menu].is-open');
    if (!menu) return;
    event.preventDefault();
    closeMoreMenu(menu, true);
  }
  document.addEventListener('click', event => {
    const trigger = event.target.closest('.more-trigger');
    if (trigger) toggleMoreMenu(trigger);
    const row = event.target.closest('.more-item');
    if (row) closeMoreMenu(row.closest('[data-more-menu]'));
    handleOutsideClick(event);
    queueMicrotask(() => { pointerMenu = null; });
  });
  document.addEventListener('keydown', event => {
    pointerMenu = null;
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
    pointerMenu = event.target.closest('[data-more-menu]');
    handleOutsideClick(event);
  }, true);
  document.addEventListener('pointercancel', () => { pointerMenu = null; }, true);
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
  matchMedia('(min-width:1101px)').addEventListener('change', () => {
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
        if (this.restore && !$('#info-dialog')?.open) safeFocus(this.trigger);
      });
      this.drawer?.addEventListener('click', event => { if (event.target === this.drawer) {
        const rect = this.drawer.getBoundingClientRect();
        if (event.clientX < rect.left || event.clientX > rect.right) this.close();
      }});
      matchMedia('(min-width:1101px)').addEventListener('change', event => { if (event.matches) this.close(); });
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
      links.forEach(link => { if (link === active?.link) link.setAttribute('aria-current','location'); else link.removeAttribute('aria-current'); });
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
    const slides = [
      ['living-tv-wall.jpg','Phòng khách với hệ tủ TV gỗ'],
      ['living-warm-wood.jpg','Tủ trang trí liền vách bằng gỗ'],
      ['kitchen-island.jpg','Không gian bếp với đảo bếp']
    ];
    let index = 0, version = 0, touch;
    const cache = new Map();
    function preload(i) {
      if (!cache.has(i)) cache.set(i, new Promise((resolve, reject) => {
        const next = new Image(); next.src = `assets/images/${slides[i][0]}`;
        next.decode().then(() => resolve(next.src)).catch(reject);
      }));
      return cache.get(i);
    }
    async function show(delta) {
      index = (index + delta + slides.length) % slides.length;
      const wanted = index, token = ++version;
      root.setAttribute('aria-busy','true'); image.classList.add('loading');
      try {
        const url = await preload(wanted);
        if (token !== version) return;
        image.src = url; image.alt = `${slides[wanted][1]} — ảnh minh họa`;
        count.textContent = `0${wanted + 1} / 03`;
      } catch { if (token === version) { index = slides.findIndex(slide => image.src.endsWith(slide[0])); announce('Chưa tải được ảnh. Vui lòng thử lại.'); } }
      finally { if (token === version) { root.removeAttribute('aria-busy'); image.classList.remove('loading'); } }
    }
    $('[data-prev]')?.addEventListener('click', () => show(-1));
    $('[data-next]')?.addEventListener('click', () => show(1));
    root.addEventListener('keydown', event => { if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') { event.preventDefault(); show(event.key === 'ArrowRight' ? 1 : -1); } });
    image.addEventListener('touchstart', event => { const point = event.changedTouches[0]; touch = {x:point.clientX,y:point.clientY}; }, {passive:true});
    image.addEventListener('touchend', event => {
      if (!touch) return;
      const point = event.changedTouches[0], dx = point.clientX-touch.x, dy = point.clientY-touch.y;
      if (Math.abs(dx)>45 && Math.abs(dx)>Math.abs(dy)*1.5) show(dx<0?1:-1);
      touch = null;
    }, {passive:true});
    image.addEventListener('touchcancel', () => touch = null, {passive:true});
    const warm = () => slides.forEach((_,i) => preload(i).catch(() => {}));
    if (document.readyState === 'complete') warm(); else addEventListener('load', warm, {once:true});
  }
  HeroCarousel();

  // SampleCollection and CMS-ready cards share the same embedded JSON data.
  const SampleCollection = {
    filter: 'all',
    render() {
      const grid = $('#sample-grid'); if (!grid) return;
      const existing = $$('.sample-card', grid);
      const visible = data.samples.filter(sample => this.filter === 'all' || sample.categoryId === this.filter);
      if (existing.length === data.samples.length) {
        existing.forEach(card => { card.hidden = this.filter !== 'all' && card.dataset.category !== this.filter; });
      } else {
        grid.replaceChildren();
        visible.forEach(sample => {
          const card = el('article','sample-card'); card.dataset.category = sample.categoryId;
          const frame = el('div','sample-photo');
          const view = action('', {'data-detail':sample.id,'aria-label':`Xem ${sample.name}`}, 'image-button'); view.append(photo(sample));
          const save = action('', {'data-save':sample.id}, 'icon-button bookmark'); save.append(icon('bookmark'));
          frame.append(view,save);
          const heading = el('h3'); heading.append(action(sample.name, {'data-detail':sample.id}, ''));
          card.append(frame,heading,el('p','',`${sample.category} · ${sample.material}`)); grid.append(card);
        });
      }
      if (!visible.length) grid.append(el('p','empty-state','Chưa có mẫu thuộc nhóm này. Hãy chọn Tất cả để xem lại.'));
      $('#collection-count').textContent = `${visible.length} mẫu nội thất · Hình ảnh minh họa`;
      $$('[data-filter]').forEach(button => button.setAttribute('aria-pressed',String(button.dataset.filter===this.filter)));
      SavedSamples.sync();
    }
  };
  SampleCollection.render();
  function renderEditorial() {
    if ($('#project-grid article') && $('#article-grid article')) return;
    const projectGrid = $('#project-grid'), articleGrid = $('#article-grid');
    data.projects.forEach(project => {
      const card = el('article');
      const view = action('',{'data-project':project.id,'aria-label':`Xem ${project.title}`},'image-button'); view.append(photo(project));
      const title = el('h3'); title.append(action(project.title,{'data-project':project.id},'text-title'));
      card.append(view,title,el('p','meta',`Minh họa / ${project.material}`)); projectGrid?.append(card);
    });
    data.articles.forEach(article => {
      const card = el('article');
      const view = action('',{'data-article':article.id,'aria-label':`Đọc ${article.title}`},'image-button'); view.append(photo(article));
      card.append(view,el('h3','',article.title),el('p','',article.preview),action('Hướng dẫn · Đọc bài viết →',{'data-article':article.id},'article-link')); articleGrid?.append(card);
    });
  }
  renderEditorial();

  // DialogController maintains related routes and one external focus-return target.
  const DialogController = {
    root: $('#info-dialog'), body: $('#dialog-body'), title: $('#dialog-title'), stack: [], trigger: null,
    current() { return this.stack.at(-1); },
    open(type, args = {}, externalTrigger = null) {
      if (!this.root) return;
      if (!this.root.open) {
        this.trigger = MobileNavigation.drawer?.open ? MobileNavigation.trigger : (externalTrigger || document.activeElement);
        this.stack = [];
      }
      MobileNavigation.close(false);
      closeMoreMenu();
      this.stack.push({type,args});
      if (!this.root.open) this.root.showModal();
      lockScroll(); this.render();
    },
    render(focus = true) {
      const route = this.current(); if (!route) return;
      this.body.replaceChildren();
      this.root.classList.toggle('wide',['search','saved','detail','project'].includes(route.type));
      $('.dialog-back').hidden = this.stack.length < 2;
      const renderer = renderers[route.type] || renderers.info;
      renderer(route.args);
      this.root.scrollTop = 0;
      SavedSamples.sync();
      if (focus) {
        const destination = route.type === 'search' ? $('#sample-search',this.body) : this.title;
        destination?.focus({preventScroll:true});
      }
    },
    init() {
      if (!this.root) return;
      $('.dialog-close',this.root)?.addEventListener('click', () => this.root.close());
      $('.dialog-back',this.root)?.addEventListener('click', () => { this.stack.pop(); this.render(); });
      this.root.addEventListener('close', () => { if (this.root.open) return; this.stack = []; this.body.replaceChildren(); lockScroll(); safeFocus(this.trigger); this.trigger = null; });
      this.root.addEventListener('click', event => {
        if (event.target !== this.root) return;
        const rect = this.root.getBoundingClientRect();
        if (event.clientX<rect.left || event.clientX>rect.right || event.clientY<rect.top || event.clientY>rect.bottom) this.root.close();
      });
    }
  };
  DialogController.init();
  function heading(text) { DialogController.title.textContent = text; }
  function paragraph(text, root = DialogController.body) { root.append(el('p','',text)); }
  function resultRow(sample, remove = false) {
    const row = el('div','result-row'); row.append(photo(sample));
    const open = action('', {'data-detail':sample.id}, 'result-open');
    open.append(el('strong','',sample.name),el('span','',`${sample.category} · ${sample.material}`)); row.append(open);
    const save = action('',{'data-save':sample.id},'icon-button'); save.append(icon('bookmark'));
    if (remove) save.dataset.savedRemove = 'true';
    row.append(save); return row;
  }
  function empty(message) { const box = el('div','empty-state'); box.append(el('p','',message),action('Khám phá mẫu nội thất',{'data-info':'search'},'pill primary')); return box; }

  // SearchController normalizes Vietnamese diacritics and đ, never interprets input as markup.
  const SearchController = {
    render(args) {
      heading('Tìm mẫu nội thất'); const root = DialogController.body;
      const label = el('label','','Tên mẫu, phòng hoặc vật liệu'); label.htmlFor = 'sample-search'; root.append(label);
      const field = el('div','search-field'); field.append(icon('search'));
      const input = el('input','form-control'); input.id='sample-search'; input.type='search'; input.autocomplete='off'; input.value=args.query || ''; input.setAttribute('aria-controls','search-results');
      const clear = action('×',{'aria-label':'Xóa từ khóa'},'icon-button'); field.append(input,clear); root.append(field);
      const suggestions = el('div','suggestions'); suggestions.setAttribute('aria-label','Gợi ý tìm kiếm');
      ['Phòng khách','Phòng bếp','Phòng ngủ','Gỗ óc chó'].forEach(text => { const button=action(text,{},''); button.addEventListener('click',()=>{ input.value=text; update(); input.focus(); }); suggestions.append(button); });
      root.append(suggestions);
      const count=el('p','result-count'); count.setAttribute('role','status'); const results=el('div','result-list'); results.id='search-results'; root.append(count,results);
      function update() {
        args.query=input.value;
        const query=normalize(input.value);
        const matches=data.samples.filter(sample => normalize(`${sample.name} ${sample.category} ${sample.material}`).includes(query));
        count.textContent=`${matches.length} kết quả`; results.replaceChildren();
        matches.forEach(sample=>results.append(resultRow(sample)));
        if(!matches.length) results.append(el('p','empty-state','Chưa tìm thấy mẫu phù hợp. Thử tên phòng hoặc vật liệu khác.'));
      }
      clear.addEventListener('click',()=>{input.value='';update();input.focus();});
      input.addEventListener('input',update);
      root.addEventListener('keydown',event=>{
        const buttons=$$('.result-open',results), current=buttons.indexOf(document.activeElement);
        if(event.key==='ArrowDown'){event.preventDefault();buttons[(current+1)%buttons.length]?.focus();}
        if(event.key==='ArrowUp'){event.preventDefault();if(current<=0)input.focus();else buttons[current-1]?.focus();}
        if(event.key==='Enter'&&event.target===input){event.preventDefault();buttons[0]?.click();}
      });
      update();
    }
  };

  // CategorySelection remains in memory and passes its selections into consultation.
  function renderCategories() {
    heading('Chọn hạng mục nội thất'); const root=DialogController.body;
    paragraph('Chọn một hoặc nhiều hạng mục bạn muốn trao đổi.');
    const chips=el('div','selection-chips'); chips.setAttribute('aria-label','Hạng mục đã chọn'); root.append(chips);
    const options=el('div','category-options');
    data.categories.forEach((name,index)=>{
      const label=el('label','category-option'), input=el('input'); input.type='checkbox';input.value=name;input.checked=selectedCategories.has(name);input.id=`category-${index}`;
      label.append(input,el('span','',name));options.append(label);
      input.addEventListener('change',()=>{input.checked?selectedCategories.add(name):selectedCategories.delete(name);update();});
    }); root.append(options);
    const summary=el('p','result-count');summary.setAttribute('role','status');root.append(summary);
    const actions=el('div','dialog-actions');
    const clear=action('Bỏ chọn tất cả'), next=action('Tiếp tục tư vấn',{},'pill primary');
    clear.addEventListener('click',()=>{selectedCategories.clear();$$('input',options).forEach(i=>i.checked=false);update();});
    next.addEventListener('click',()=>{if(selectedCategories.size)DialogController.open('contact',{service:[...selectedCategories].join(', ')});});
    actions.append(clear,next);root.append(actions);
    function update(){
      chips.replaceChildren();
      selectedCategories.forEach(name=>{const remove=action(`${name} ×`,{'aria-label':`Bỏ chọn ${name}`},'');remove.addEventListener('click',()=>{selectedCategories.delete(name);$$('input',options).forEach(i=>i.checked=selectedCategories.has(i.value));update();$('input',options)?.focus();});chips.append(remove);});
      $$('.work-item[data-need]').forEach(item => {
        const selected = selectedCategories.has(item.dataset.need);
        item.classList.toggle('is-selected', selected);
        item.setAttribute('aria-label', `${item.dataset.need}${selected ? ' — đã chọn' : ''}`);
      });
      summary.textContent=`Đã chọn ${selectedCategories.size} hạng mục`;next.disabled=!selectedCategories.size;
    }
    update();
  }

  // ConsultationForm is deliberately local-only. prepare() is the future PHP adapter boundary.
  const ConsultationForm = {
    prepare(form) { return Object.fromEntries(['fullname','phone','service','message'].map(key=>[key,form.elements[key].value.trim()])); },
    render(args) {
      heading('Yêu cầu tư vấn'); const root=DialogController.body;
      paragraph('Chia sẻ nhu cầu để chuẩn bị cho cuộc trao đổi về không gian của bạn.');
      const form=el('form','consult-form');form.id='consult-form';form.noValidate=true;
      const values=args.draft || {service:args.service || [...selectedCategories].join(', '), message:args.message || ''};
      const fields=[['fullname','Họ và tên','text','name'],['phone','Số điện thoại','tel','tel'],['service','Nhu cầu tư vấn','text','off'],['message','Lời nhắn','textarea','off']];
      fields.forEach(([name,text,type,autocomplete])=>{
        const label=el('label','',`${text}${name==='message'?'':' *'}`);label.htmlFor=name;
        const input=el(type==='textarea'?'textarea':'input','form-control');input.id=name;input.name=name;input.autocomplete=autocomplete;input.value=values[name]||'';input.maxLength=name==='message'?2000:name==='service'?300:name==='phone'?24:100;
        if(type!=='textarea')input.type=type;else input.rows=4;
        if(name==='phone')input.inputMode='tel';if(name!=='message')input.required=true;
        input.setAttribute('aria-describedby',`${name}-error`);
        const error=el('p','field-error');error.id=`${name}-error`;error.hidden=true;
        input.addEventListener('input',()=>{input.removeAttribute('aria-invalid');error.hidden=true;args.draft=this.prepare(form);status.hidden=true;});
        form.append(label,input,error);
      });
      const note=el('p','form-note','Bản xem trước: chỉ kiểm tra thông tin trên thiết bị. Chưa kết nối hệ thống gửi; không gửi hoặc lưu thông tin liên hệ.');note.id='form-note';form.setAttribute('aria-describedby','form-note');
      const submit=el('button','pill primary','Kiểm tra thông tin tư vấn');submit.type='submit';
      const status=el('p','form-status');status.id='form-status';status.tabIndex=-1;status.setAttribute('role','status');status.hidden=true;
      form.append(note,submit,status);root.append(form);
      form.addEventListener('submit',event=>{
        event.preventDefault();const values=this.prepare(form),errors={};
        if(values.fullname.length<2)errors.fullname='Vui lòng nhập họ và tên có ít nhất 2 ký tự.';
        const digits=values.phone.replace(/\D/g,'');
        if(!/^[+\d\s().-]+$/.test(values.phone)||!/^\+?[^+]*$/.test(values.phone)||digits.length<9||digits.length>15)errors.phone='Vui lòng nhập số điện thoại hợp lệ gồm 9 đến 15 chữ số.';
        if(values.service.length<2)errors.service='Vui lòng nhập nhu cầu hoặc chọn hạng mục tư vấn.';
        fields.forEach(([name])=>{const error=$(`#${name}-error`,form);error.textContent=errors[name]||'';error.hidden=!errors[name];form.elements[name].setAttribute('aria-invalid',String(!!errors[name]));});
        const first=Object.keys(errors)[0];if(first){status.hidden=true;form.elements[first].focus();return;}
        status.textContent='Thông tin hợp lệ về định dạng. Chưa gửi hoặc lưu dữ liệu. Bạn có thể gọi hotline 0977 931 899 để trao đổi trực tiếp.';status.hidden=false;status.focus();
        // Future backend: send values to a PHP endpoint with server validation and CSRF.
        // No transmission, analytics, or persistent storage of these values occurs here.
      });
    }
  };
  // A useful frontend preparation flow, without fabricated unit prices or totals.
  function renderEstimate(args) {
    heading('Chuẩn bị dự toán nội thất');
    const root = DialogController.body;
    paragraph('Bắt đầu từ không gian và hạng mục cần làm. Chi phí sẽ được trao đổi sau khi thống nhất kích thước, vật liệu và phạm vi thực tế.');
    const form = el('form', 'estimate-form'); form.noValidate = true;
    const kindLabel = el('label', '', 'Loại không gian'); kindLabel.htmlFor = 'estimate-kind';
    const kind = el('select', 'form-control'); kind.id = 'estimate-kind';
    ['Nhà ở', 'Nhà phố', 'Căn hộ'].forEach(value => { const option = el('option', '', value); option.value = value; kind.append(option); });
    kind.value = args.kind || 'Nhà ở';
    const areaLabel = el('label', '', 'Diện tích dự kiến (m², nếu có)'); areaLabel.htmlFor = 'estimate-area';
    const area = el('input', 'form-control'); area.id = 'estimate-area'; area.type = 'number'; area.inputMode = 'decimal'; area.min = '1'; area.max = '100000'; area.step = 'any'; area.value = args.area || '';
    const materialLabel = el('label', '', 'Vật liệu hoặc phong cách mong muốn'); materialLabel.htmlFor = 'estimate-material';
    const material = el('input', 'form-control'); material.id = 'estimate-material'; material.maxLength = 150; material.value = args.material || '';
    const error = el('p', 'field-error'); error.id = 'estimate-error'; error.setAttribute('role', 'alert'); area.setAttribute('aria-describedby', error.id);
    const options = el('fieldset', 'estimate-categories'); options.append(el('legend', '', 'Hạng mục cần trao đổi'));
    const chosen = new Set(args.categories || [...selectedCategories]);
    data.categories.forEach((name, index) => {
      const label = el('label', 'category-option'); const input = el('input'); input.type = 'checkbox'; input.value = name; input.checked = chosen.has(name); input.id = `estimate-category-${index}`;
      input.addEventListener('change', () => { input.checked ? chosen.add(name) : chosen.delete(name); args.categories = [...chosen]; });
      label.append(input, el('span', '', name)); options.append(label);
    });
    [kind, area, material].forEach(input => input.addEventListener('input', () => { args.kind = kind.value; args.area = area.value; args.material = material.value; }));
    const note = el('p', 'form-note', 'Chưa có bảng đơn giá đã xác nhận. Công cụ này chỉ chuẩn bị thông tin, không tạo báo giá và không gửi dữ liệu.');
    const submit = el('button', 'pill primary', 'Xem tóm tắt nhu cầu →'); submit.type = 'submit';
    const summary = el('div', 'estimate-summary'); summary.setAttribute('role', 'status');
    form.append(kindLabel, kind, areaLabel, area, materialLabel, material, options, error, note, submit, summary); root.append(form);
    form.addEventListener('submit', event => {
      event.preventDefault(); error.textContent = ''; area.removeAttribute('aria-invalid');
      if (area.value && (!Number.isFinite(Number(area.value)) || Number(area.value) < 1 || Number(area.value) > 100000)) { error.textContent = 'Vui lòng nhập diện tích từ 1 đến 100.000 m².'; area.setAttribute('aria-invalid', 'true'); area.focus(); return; }
      if (!chosen.size) { error.textContent = 'Vui lòng chọn ít nhất một hạng mục cần trao đổi.'; $('input', options)?.focus(); return; }
      const message = [kind.value, area.value ? `Diện tích dự kiến: ${area.value} m²` : '', material.value.trim() ? `Vật liệu / phong cách: ${material.value.trim()}` : ''].filter(Boolean).join(' · ');
      summary.replaceChildren(el('h3', '', 'Tóm tắt để trao đổi dự toán'), el('p', '', message), el('p', '', [...chosen].join(', ')));
      const next = action('Tiếp tục tư vấn', {}, 'pill primary'); next.addEventListener('click', () => DialogController.open('contact', {service:[...chosen].join(', '), message})); summary.append(next);
      summary.tabIndex = -1; summary.focus({preventScroll:true}); summary.scrollIntoView({behavior:matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth', block:'nearest'});
    });
  }
  const support = {
    process:['Quy trình làm việc',['Tiếp nhận nhu cầu → Tư vấn ý tưởng → Thống nhất thiết kế và báo giá → Thi công, kiểm tra và bàn giao.','Phạm vi và tiến độ được trao đổi theo từng hạng mục.']],
    materials:['Chọn vật liệu',['Chuẩn bị hình ảnh không gian và mẫu màu bạn thích. Đối chiếu mẫu vật liệu, bề mặt hoàn thiện và điều kiện sử dụng thực tế.']],
    estimate:['Dự toán chi phí',['Chi phí phụ thuộc vào kích thước, vật liệu, phụ kiện và phạm vi thi công. Bản xem trước chưa kết nối bảng đơn giá được xác nhận.','Chuẩn bị diện tích và danh sách hạng mục để trao đổi dự toán.']],
    faq:['Câu hỏi thường gặp',['Cần chuẩn bị gì? Mặt bằng, ảnh hiện trạng, kích thước dự kiến và nhu cầu sử dụng.','Có thể đặt riêng một hạng mục? Bạn có thể bắt đầu từ một hạng mục hoặc trao đổi nhu cầu trọn gói.']],
    warranty:['Bảo hành',['Điều kiện, thời hạn và phạm vi bảo hành cần được xác nhận trong báo giá hoặc hợp đồng của từng hạng mục. Bản xem trước chưa có chính sách đã phê duyệt.']],
    privacy:['Bảo mật',['Biểu mẫu tư vấn chỉ kiểm tra trên thiết bị, không gửi hoặc lưu tên, số điện thoại hay lời nhắn. Nội dung đang nhập chỉ được giữ tạm trong chuỗi hộp thoại và xóa khi đóng.','Trình duyệt lưu các mã mẫu nội thất không nhạy cảm bằng khóa hgp.savedSamples.v1 để khôi phục lựa chọn khi tải lại. Bạn có thể bỏ lưu từng mẫu bất kỳ lúc nào. Nếu trình duyệt chặn lưu trữ, mẫu chỉ được giữ tạm trong phiên xem trang.']],
    terms:['Điều khoản sử dụng',['Đây là bản xem trước giao diện. Hình ảnh là minh họa; chi phí, vật liệu và điều kiện dịch vụ cần được xác nhận trước khi triển khai.']]
  };
  const renderers = {
    detail({id}) {
      const sample=samples.get(id);if(!sample)return;
      heading(sample.name);
      const layout = el('div', 'detail-layout'), copy = el('div', 'detail-copy');
      copy.append(el('p', 'eyebrow', 'MẪU THAM KHẢO'), el('p', 'detail-meta', `${sample.category} · ${sample.material}`));
      paragraph(sample.description, copy); paragraph('Ảnh minh họa. Kích thước và vật liệu sẽ được trao đổi theo nhu cầu.', copy);
      const actions=el('div','dialog-actions');actions.append(action('Lưu mẫu',{'data-save':id}),action('Tư vấn mẫu này',{'data-need':sample.name},'pill primary'));copy.append(actions);
      layout.append(photo(sample,'detail-photo',false),copy);DialogController.body.append(layout);
    },
    project({id}) {
      const project=data.projects.find(item=>item.id===id);if(!project)return;
      heading(project.title);DialogController.body.append(photo(project,'detail-photo',false));paragraph(`Minh họa / ${project.material}`);paragraph(project.description);
      DialogController.body.append(action('Trao đổi ý tưởng tương tự',{'data-need':project.title},'pill primary'));
    },
    article({id}) {
      const article=data.articles.find(item=>item.id===id);if(!article)return;
      heading(article.title);DialogController.body.append(photo(article,'detail-photo',false));const copy=el('div','reading-content');article.paragraphs.forEach(text=>paragraph(text,copy));DialogController.body.append(copy);
    },
    search:args=>SearchController.render(args),
    saved() {
      heading('Mẫu nội thất đã lưu');const root=DialogController.body;
      paragraph('Những gợi ý bạn muốn xem lại cho không gian của mình.');
      root.append(el('p', 'result-count', `${SavedSamples.ids.size} mẫu đã lưu`));
      if(!SavedSamples.available)root.append(el('p','storage-note','Trình duyệt chưa cho phép lưu lâu dài. Lựa chọn hiện chỉ giữ trong phiên xem trang.'));
      const list=el('div','result-list');[...SavedSamples.ids].forEach(id=>list.append(resultRow(samples.get(id),true)));
      root.append(SavedSamples.ids.size?list:empty('Bạn chưa lưu mẫu nào. Nhấn biểu tượng đánh dấu trên ảnh để lưu một gợi ý yêu thích.'));
    },
    categories:()=>renderCategories(), contact:args=>ConsultationForm.render(args),
    info(args) {
      const {id}=args;
      if(id==='estimate'){renderEstimate(args);return;}
      const entry=support[id];if(!entry)return;heading(entry[0]);
      const copy=el('div','reading-content');
      if (id === 'faq') {
        entry[1].forEach(text => {
          const boundary = text.indexOf('?'); const item = el('details', 'faq-item');
          item.append(el('summary', '', text.slice(0, boundary + 1)), el('p', '', text.slice(boundary + 1).trim())); copy.append(item);
        });
      } else if (id === 'process') {
        const steps = el('ol', 'process-steps'); entry[1][0].split('→').forEach(text => steps.append(el('li', '', text.trim()))); copy.append(steps); paragraph(entry[1][1], copy);
      } else entry[1].forEach(text=>paragraph(text,copy));
      DialogController.body.append(copy);
      if (id === 'warranty') DialogController.body.append(action('Trao đổi về hạng mục của bạn', {'data-info':'contact'}, 'pill primary'));
    }
  };

  // One delegated action listener; newly rendered controls require no re-binding.
  document.addEventListener('click',event=>{
    const button=event.target.closest('[data-info],[data-detail],[data-project],[data-article],[data-save],[data-filter],[data-need],[data-select-categories]');
    if(!button)return;
    const origin = $('.more-trigger', button.closest('[data-more-menu]') || button) || button;
    const open = (type, args) => DialogController.open(type, args, origin);
    if(button.hasAttribute('data-save')){
      SavedSamples.toggle(button.dataset.save);
      if(DialogController.current()?.type==='saved'){DialogController.render(false);safeFocus($('.result-open',DialogController.body)||$('button',DialogController.body)||DialogController.title);}
    } else if(button.dataset.filter){SampleCollection.filter=button.dataset.filter;SampleCollection.render();}
    else if(button.dataset.detail)open('detail',{id:button.dataset.detail});
    else if(button.dataset.project)open('project',{id:button.dataset.project});
    else if(button.dataset.article)open('article',{id:button.dataset.article});
    else if(button.hasAttribute('data-select-categories'))open('categories');
    else if(button.dataset.need){
      if(data.categories.includes(button.dataset.need)){selectedCategories.add(button.dataset.need);open('categories');}
      else open('contact',{service:button.dataset.need});
    } else if(button.dataset.info){
      const type=button.dataset.info;
      open(['search','saved','contact'].includes(type)?type:'info', {id:type});
    }
  });
  SavedSamples.sync();
  // Explicit cycling also keeps focus inside the page when the browser's native
  // dialog cycle would otherwise move it into browser chrome.
  document.addEventListener('keydown', event => {
    if (event.key !== 'Tab') return;
    const root = $('#info-dialog[open]') || $('#mobile-drawer[open]');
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
