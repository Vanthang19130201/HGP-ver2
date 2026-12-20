'use strict';
(() => {
  const $ = (s, root = document) => root.querySelector(s);
  const $$ = (s, root = document) => [...root.querySelectorAll(s)];
  let records;
  try {records=JSON.parse($('#design21-data').textContent);if(!Array.isArray(records))throw Error('Invalid data');}
  catch {const message=document.createElement('p');message.className='editorial-note';message.setAttribute('role','alert');message.textContent='Chưa tải được dữ liệu tương tác. Bạn vẫn có thể đọc nội dung trang hoặc tải lại để thử lại.';$('main').prepend(message);return;}
  const by = new Map(records.map(r => [r.code,r]));
  const products = records.filter(r => r.kind === 'product');
  const root = new URL('.',document.baseURI);
  // Freeze the base before pushState changes the document URL.
  $('base').href=root.href;
  const url = path => new URL(path,root);
  history.scrollRestoration='manual';
  const normalize = s => String(s).normalize('NFD').replace(/[\u0300-\u036f]/g,'').replace(/đ/gi,'d').toLowerCase().trim();
  const text = (tag,value,cls) => { const n=document.createElement(tag); n.textContent=value; if(cls)n.className=cls; return n; };
  const buildings = {house:'Nhà ở',town:'Nhà phố',flat:'Căn hộ',office:'Văn phòng',other:'Công trình khác'};
  const scopes = {each:'Từng hạng mục',all:'Trọn gói'};
  const levels = {basic:'Cơ bản',complete:'Đồng bộ',custom:'Theo yêu cầu riêng'};
  const units = {m2:'m²',m:'m dài',set:'bộ'};
  const briefKey = 'hgp.brief.v2';
  const blank = () => ({building:'',scope:'',service:'',areas:[],pieces:[],estimate:null});
  let brief=blank(), note='', contact={name:'',phone:'',message:''}, contactStep='edit', navigation=0;
  let contextCode='', renderedPath=location.pathname, viewerHistoryPending=null, finishViewerHistory=null;
  let failedNavigation=null;
  let storageAvailable=true;
  // A strict allowlist prevents free text, contact data or unexpected values entering storage.
  function sanitize(v) {
    const list=(values,prefix) => Array.isArray(values) ? [...new Set(values.filter(x=>typeof x==='string'&&by.has(x)&&x.startsWith(prefix)))] : [];
    const result={building:Object.hasOwn(buildings,v?.building)?v.building:'',scope:Object.hasOwn(scopes,v?.scope)?v.scope:'',service:by.get(v?.service)?.kind==='service'?v.service:'',areas:list(v?.areas,'area'),pieces:list(v?.pieces,'piece'),estimate:null};
    if(v?.estimate && by.get(v.estimate.material)?.kind==='wood' && Object.hasOwn(levels,v.estimate.level)) {
      const area=Number.isFinite(v.estimate.area)&&v.estimate.area>=1&&v.estimate.area<=100000?v.estimate.area:null;
      const measures=Array.isArray(v.estimate.measures)?v.estimate.measures.filter(m=>m&&(m.code==='general'||by.has(m.code)&&/^(area|piece)/.test(m.code))&&Object.hasOwn(units,m.unit)&&Number.isFinite(m.quantity)&&m.quantity>0&&m.quantity<=100000).map(m=>({code:m.code,unit:m.unit,quantity:m.quantity})):[];
      if(area||measures.length)result.estimate={area,material:v.estimate.material,level:v.estimate.level,measures};
    }
    return result;
  }
  try { brief=sanitize(JSON.parse(sessionStorage.getItem(briefKey))); } catch(e) { if(e.name==='SecurityError')storageAvailable=false; }
  function persist() { brief=sanitize(brief); try { sessionStorage.setItem(briefKey,JSON.stringify(brief)); storageAvailable=true; } catch {storageAvailable=false;} }
  function saved() { if(window.HGP?.savedIds)return new Set(window.HGP.savedIds());try {const v=JSON.parse(localStorage.getItem('hgp.savedSamples.v1'));return new Set(Array.isArray(v)?v.filter(id=>products.some(p=>p.id===id)):[]);}catch{return new Set();} }
  const names = ids => ids.map(id=>by.get(id)?.title).filter(Boolean).join(', ');
  const compareCodes=new Set();
  let chosenCodes=null;
  function includedSamples(){
    const ids=saved();
    return products.filter(p=>ids.has(p.id)&&(!chosenCodes||chosenCodes.has(p.code)));
  }
  function compareSaved(ids){
    const grid=$('[data-saved-grid]');
    for(const code of compareCodes)if(!ids.has(by.get(code)?.id))compareCodes.delete(code);
    let tools=$('#sample-tools');
    if(!tools){
      tools=text('section','','sample-tools');tools.id='sample-tools';
      tools.innerHTML='<div class="sample-buttons"><span role="status"></span><button class="pill" type="button" data-show-compare>So sánh</button><button class="pill primary" type="button" data-ask-selected>Tư vấn mẫu đã chọn</button></div><div class="sample-comparison" tabindex="-1" hidden></div>';
      grid.before(tools);
      $('[data-show-compare]',tools).onclick=()=>{
        const pane=$('.sample-comparison',tools);
        pane.replaceChildren();
        for(const code of compareCodes){
          const p=by.get(code),article=text('article',''),link=text('a',p.title);
          link.href=url(p.url);
          const img=$('[data-code="'+code+'"] img',grid).cloneNode();
          img.alt='';link.prepend(img);
          article.append(link);
          for(const [key,label] of [['room','Không gian'],['wood','Vật liệu'],['piece','Hạng mục']]){
            const value=names(p.terms.filter(t=>t.startsWith(key)));
            article.append(text('small',label),text('p',value||'Trao đổi khi tư vấn'));
          }
          article.append(text('small','Công năng & bố trí'),text('p',p.body));
          pane.append(article);
        }
        pane.hidden=false;pane.focus();pane.scrollIntoView({block:'center'});
      };
      $('[data-ask-selected]',tools).onclick=()=>{
        chosenCodes=new Set(compareCodes);
        navigate(url('tu-van/'));
      };
    }
    tools.hidden=!ids.size;
    $('.sample-comparison',tools).hidden=true;
    $('[role=status]',tools).textContent='Đã chọn '+compareCodes.size+' · So sánh 2–3 mẫu';
    $('[data-show-compare]',tools).disabled=compareCodes.size<2||compareCodes.size>3;
    $('[data-ask-selected]',tools).disabled=!compareCodes.size;
    for(const card of $$('.editorial-card',grid)){
      if(card.hidden)continue;
      const code=card.dataset.code;
      let b=$('.pick-sample',card);
      if(!b){
        b=text('button','','pick-sample');b.type='button';
        b.onclick=()=>{
          if(compareCodes.has(code))compareCodes.delete(code);else compareCodes.add(code);
          compareSaved(saved());
        };
        card.append(b);
      }
      b.setAttribute('aria-pressed',String(compareCodes.has(code)));
      b.textContent=compareCodes.has(code)?'✓ Đã chọn':'+ Chọn mẫu';
      b.setAttribute('aria-label',b.textContent+' '+by.get(code).title);
    }
  }
  function summaryRows() {
    const rows=[['Loại công trình',buildings[brief.building]||'Chưa chọn'],['Phạm vi',scopes[brief.scope]||'Chưa chọn'],['Dịch vụ',by.get(brief.service)?.title||'Chưa chọn'],['Khu vực',names(brief.areas)||'Chưa chọn'],['Đồ nội thất',names(brief.pieces)||'Chưa chọn'],[chosenCodes?'Mẫu được chọn':'Mẫu đã lưu',includedSamples().map(p=>p.title).join(', ')||'Chưa chọn mẫu']];
    if(brief.estimate){if(brief.estimate.area)rows.push(['Diện tích công trình',brief.estimate.area+' m²']);rows.push(['Vật liệu',by.get(brief.estimate.material).title],['Mức hoàn thiện',levels[brief.estimate.level]]);brief.estimate.measures.forEach(m=>rows.push([by.get(m.code)?.title||'Phạm vi dự kiến',`${m.quantity} ${units[m.unit]}`]));}
    return rows;
  }
  function summaryString() {
    const rows=summaryRows();
    if(note.trim()) rows.push(['Ghi chú',note.trim()]);
    if(by.has(contextCode))rows.push(['Nội dung quan tâm',by.get(contextCode).title]);
    return 'HOÀNG GIA PHÁT — BẢN TÓM TẮT NHU CẦU\n\n'+rows.map(([a,b])=>a+': '+b).join('\n\n')+'\n\nNội dung được chuẩn bị trên thiết bị, chưa gửi tới Hoàng Gia Phát. Chưa phải báo giá hay hợp đồng.';
  }
  function renderSummary() {
    $$('[data-brief-summary]').forEach(box=>{
      const dl=document.createElement('dl');summaryRows().forEach(([a,b])=>dl.append(text('dt',a),text('dd',b)));
      const edit=text('a','Sửa công trình & phạm vi ↗','text-link');edit.href=url('nhu-cau/');
      const items=text('a','Sửa khu vực & đồ nội thất ↗','text-link');items.href=url('nhu-cau/hang-muc/');box.replaceChildren(dl,edit,text('span',' · '),items);
      if(by.has(contextCode))box.append(text('p','Nội dung quan tâm: '+by.get(contextCode).title,'context-note'));
      if(!storageAvailable)box.append(text('p','Trình duyệt không cho phép lưu lựa chọn. Các lựa chọn chỉ được giữ khi trang còn mở.','meta'));
    });
    const preview=$('[data-download-preview]');if(preview)preview.textContent=summaryString();
    const n=$('[data-note-preview]');if(n)n.textContent=note?`Ghi chú: ${note}`:'Ghi chú chỉ giữ trong bộ nhớ khi di chuyển giữa các bước; tải lại trang sẽ xóa ghi chú.';
  }
  function selected(name) {return $$(`[name="${name}"]:checked`).map(x=>x.value);}
  function error(form,message,node) {
    $$('[aria-invalid]',form).forEach(n=>{n.removeAttribute('aria-invalid');n.removeAttribute('aria-describedby');});
    const p=$('[data-error]',form);p.id='form-error';p.textContent=message;
    if(node){(node.closest('.choice-grid')||node.closest('.consent')||node).after(p);node.setAttribute('aria-invalid','true');node.setAttribute('aria-describedby',p.id);node.focus();}
  }
  function remember() {
    if($('#brief-note'))note=$('#brief-note').value;
    if($('#estimate-note'))note=$('#estimate-note').value;
    if($('#contact-form')) contact={name:$('#contact-name').value,phone:$('#contact-phone').value,message:$('#contact-message').value,preferred:$('#contact-time')?.value||'',
      surveyDate:$('#survey-date')?.value||'',surveyTime:$('#survey-time')?.value||'',surveyArea:$('#survey-area')?.value.trim()||''};
  }
  function activeNav() {
    const current=location.pathname.replace(/index\.html$/,'').replace(/\/$/,'');
    $$('#navigation a,#mobile-drawer a').forEach(a=>{const p=new URL(a.href).pathname.replace(/\/$/,'');if(p===current || (p!==root.pathname.replace(/\/$/,'')&&current.startsWith(p+'/')))a.setAttribute('aria-current','page');else a.removeAttribute('aria-current');});
    $$('[data-more-menu]').forEach(menu=>menu.classList.toggle('is-current',!!menu.querySelector('a[aria-current]')));
  }
  async function navigate(destination, push=true) {
    const target=new URL(destination,root);
    if(target.origin!==location.origin || !target.pathname.startsWith(root.pathname))return location.assign(target);
    if(location.protocol==='file:')return location.assign(target);
    if(viewerHistoryPending)await viewerHistoryPending;
    if(target.pathname===location.pathname&&target.search===location.search&&push){navigation++;document.documentElement.removeAttribute('aria-busy');window.HGP?.closeNavigation();scrollTo({top:0,behavior:'instant'});return;}
    const journeyPages=['scope','plan','review','download','estimate','contact'];
    if(target.pathname===url('tu-van/').pathname&&!target.searchParams.has('context')&&!journeyPages.includes(document.body.dataset.page))contextCode='';
    remember();
    if(push)history.replaceState({...history.state,hgpScroll:scrollY},'',location.href);
    const restored=push?0:Number(history.state?.hgpScroll)||0,focusCode=push?'':history.state?.hgpFocusCode;
    const token=++navigation;document.documentElement.setAttribute('aria-busy','true');
    try {
      let response=await fetch(target.href,{credentials:'same-origin'});
      if(response.status===404)response=await fetch(url('404.html'),{credentials:'same-origin'});
      if(!response.ok)throw Error('Page unavailable');
      const parsed=new DOMParser().parseFromString(await response.text(),'text/html');
      const main=$('main',parsed);if(!main)throw Error('Invalid static page');if(token!==navigation)return;
      window.HGP?.closeNavigation();closeViewer(false,false);closeAuxiliaryDialogs();
      $('main').replaceWith(main);document.title=parsed.title;document.body.dataset.page=parsed.body.dataset.page;
      if(push)history.pushState({hgpScroll:0},'',target);
      window.HGP?.mount();mount();
      // Reveal only the new content. Never delay navigation or fade the persistent header.
      if(main.animate && matchMedia('(prefers-reduced-motion: no-preference)').matches){
        main.animate([{opacity:0.45},{opacity:1}],{
          duration:210, easing:'cubic-bezier(.22,.61,.36,1)'
        });
      }
      requestAnimationFrame(()=>{if(token!==navigation)return;scrollTo({top:restored,behavior:'instant'});const focus=focusCode&&by.has(focusCode)?$(`main [data-code="${focusCode}"] .card-image`):$('h1');focus?.focus({preventScroll:true});updateFloatingActions();});
    } catch { if(token===navigation){
      if(!push)return location.assign(target);
      failedNavigation=target.href;
      $('#site-status').textContent='Chưa mở được trang. Kiểm tra kết nối và thử lại.';
      openAuxiliary('#navigation-error',matchMedia('(max-width:1120px)').matches?$('.menu-toggle'):$('.brand'));
    } }
    finally {if(token===navigation)document.documentElement.removeAttribute('aria-busy');}
  }
  function filterCatalog() {
    const room=$('[name="room"]')?.value||'', wood=$('[name="wood"]')?.value||'', query=normalize($('[name="sample-query"]')?.value||'').split(/\s+/).filter(Boolean);let count=0;
    $$('.editorial-card').forEach(card=>{const terms=card.dataset.terms.split(' '),r=by.get(card.dataset.code),hay=normalize([r.title,r.body,...terms.map(t=>by.get(t)?.title||'')].join(' '));card.hidden=!!((room&&!terms.includes(room))||(wood&&!terms.includes(wood))||!query.every(t=>hay.includes(t)));if(!card.hidden)count++;});
    $('[data-result-count]').textContent=count+' mẫu nội thất · Hình ảnh minh họa';$('[data-empty]').hidden=count>0;
    const keyword=$('[name="sample-query"]').value.trim().slice(0,100),u=new URL(location.href);
    for(const [name,value] of [['room',room],['wood',wood],['q',keyword]])value?u.searchParams.set(name,value):u.searchParams.delete(name);
    history.replaceState({...history.state},'',u);
    const chips=$('[data-filter-chips]');chips.replaceChildren();
    for(const [name,value,label] of [['q',keyword,keyword],['room',room,by.get(room)?.title],['wood',wood,by.get(wood)?.title]])if(value){const chip=text('button',label+' ×','filter-chip');chip.type='button';chip.dataset.removeFilter=name;chip.setAttribute('aria-label','Bỏ điều kiện '+label);chips.append(chip);}
    const number=Number(!!room)+Number(!!wood),badge=$('[data-filter-count]');badge.textContent=number;badge.hidden=!number;
    $('[data-reference-reset]').disabled=!room&&!wood&&!keyword;
    $('[data-reference-reset]').textContent=room||wood||keyword?`Đặt lại (${Number(!!room)+Number(!!wood)+Number(!!keyword)})`:'Đặt lại';
    $$('[data-catalog-choice]').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.value===$(`[name="${b.dataset.catalogChoice}"]`).value)));
    $('[data-filter-apply]').textContent=`Xem ${count} mẫu nội thất`;
  }
  function renderSaved() {
    if(document.body.dataset.page!=='saved')return;
    const focused=document.activeElement;
    const ids=saved();$$('[data-saved-grid] .editorial-card').forEach(card=>card.hidden=!ids.has(by.get(card.dataset.code).id));
    $('[data-empty]').hidden=ids.size>0;$('[data-clear-saved]').hidden=!ids.size;renderSummary();
    compareSaved(ids);const warning=$('[data-saved-warning]');if(warning)warning.hidden=window.HGP?.canPersistSaved()!==false;
    if(focused?.closest('.editorial-card[hidden]')||focused?.hasAttribute('data-clear-saved')&&!ids.size){
      const next=$$('[data-saved-grid] [data-save]').find(n=>n.getClientRects().length)||$('[data-empty] a');next?.focus({preventScroll:true});
    }
  }
  function search() {
    const query=$('#query').value.trim().slice(0,100), tokens=normalize(query).split(/\s+/).filter(Boolean);let count=0;const matches=[];
    $$('[data-search-grid] .editorial-card').forEach(card=>{
      const r=by.get(card.dataset.code),hay=normalize([r.title,r.body,...r.terms.map(t=>by.get(t)?.title||'')].join(' '));
      card.hidden=!tokens.length||!tokens.every(t=>hay.includes(t));if(!card.hidden){
        count++;
        const title=normalize(r.title);
        matches.push({r,rank:title.startsWith(normalize(query))?1000:tokens.filter(t=>title.includes(t)).length});
      }
    });
    let hints=$('#quick-results');
    if(!hints){
      hints=text('nav','','quick-results');hints.id='quick-results';
      hints.setAttribute('aria-label','Gợi ý theo từ khóa');
      $('.search-row').after(hints);
    }
    hints.replaceChildren();
    const kinds={product:'Mẫu',service:'Dịch vụ',article:'Kiến thức',project:'Dự án'};
    const sorted=matches.sort((a,b)=>b.rank-a.rank);
    const picks=new Set();
    for(const entry of sorted)if(![...picks].some(x=>x.r.kind===entry.r.kind))picks.add(entry);
    for(const {r} of [...new Set([...picks,...sorted])].slice(0,4)){
      const link=text('a',r.title);link.href=url(r.url);
      link.prepend(text('small',kinds[r.kind]||'Gợi ý'));hints.append(link);
    }
    hints.hidden=!count;
    $('[data-result-count]').textContent=tokens.length?`${count} kết quả cho “${query}”`:'Nhập từ khóa để khám phá mẫu, dịch vụ và kiến thức.';
    $('[data-empty]').hidden=!tokens.length||count>0;
    const u=new URL(location.href);query?u.searchParams.set('q',query):u.searchParams.delete('q');
    history.replaceState({...history.state},'',u);
  }
  function renderEstimate() {
    const box=$('[data-estimate-summary]');if(!box||!brief.estimate)return;
    box.replaceChildren(text('p',`${buildings[brief.building]||'Công trình chưa chọn'}${brief.estimate.area?' · '+brief.estimate.area+' m²':''} · ${by.get(brief.estimate.material).title} · ${levels[brief.estimate.level]}`));
    brief.estimate.measures.forEach(m=>box.append(text('p',`${by.get(m.code)?.title||'Phạm vi dự kiến'}: ${m.quantity} ${units[m.unit]}`)));
    if(note.trim())box.append(text('p','Ghi chú: '+note.trim()));
  }
  function measureFields() {
    const container=$('[data-measurements]');if(!container)return;
    const codes=brief.pieces.length?brief.pieces:brief.areas.length?brief.areas:['general'];
    container.replaceChildren();
    codes.forEach(code=>{
      const field=document.createElement('fieldset');field.className='measure-row';field.dataset.measure=code;
      const unit=document.createElement('select');unit.id='unit-'+code;unit.name='unit-'+code;
      [['','Chọn đơn vị'],...Object.entries(units)].forEach(([value,label])=>{const option=text('option',label);option.value=value;unit.append(option);});
      const amount=document.createElement('input');amount.id='quantity-'+code;amount.name='quantity-'+code;amount.type='number';amount.min='0.1';amount.max='100000';amount.step='0.1';amount.inputMode='decimal';amount.placeholder='Chưa có số đo';
      const unitLabel=text('label','Đơn vị đo');unitLabel.htmlFor=unit.id;
      const amountLabel=text('label','Khối lượng dự kiến');amountLabel.htmlFor=amount.id;
      const saved=brief.estimate?.measures.find(m=>m.code===code);if(saved){unit.value=saved.unit;amount.value=saved.quantity;}
      const left=document.createElement('div'),right=document.createElement('div');left.append(unitLabel,unit);right.append(amountLabel,amount);
      field.append(text('legend',by.get(code)?.title||'Phạm vi dự kiến'),left,right);container.append(field);
    });
  }
  function contactText() { return `Họ tên: ${contact.name.trim()}\nĐiện thoại: ${contact.phone.trim()}\nNội dung: ${contact.message.trim()}\n\n${summaryString()}`; }
  const localContact=document.documentElement.hasAttribute('data-local-contact');
  let sending=false, requestKey='', sentKey='', lastPayload='';
  let lastPlan=null;
  function contactPayload() {
    return new URLSearchParams({...contact,context:contextCode,note,website:$('#contact-form [name=website]')?.value||'',
      brief:JSON.stringify({...sanitize(brief),saved:includedSamples().map(p=>p.code)})}).toString();
  }
  async function sendContact(form) {
    if(sending)return;
    if(contact.surveyDate||contact.surveyTime||contact.surveyArea){
      const date=$('#survey-date'),time=$('#survey-time'),area=$('#survey-area');
      $('#survey').open=true;
      if(!date.value||date.value<date.min)return error(form,'Chọn ngày khảo sát từ ngày mai.',date);
      if(!time.value)return error(form,'Chọn buổi khảo sát.',time);
      if(contact.surveyArea.length<2)return error(form,'Nhập khu vực khảo sát.',area);
    }
    const payload=contactPayload();
    const planInput=$('#contact-plan',form),plans=Array.from(planInput?.files||[]);
    if(plans.length>3||plans.some(plan=>!plan.size||plan.size>4194304||(!['image/jpeg','image/png','image/webp'].includes(plan.type)&&!/\.(?:jpe?g|png|webp)$/i.test(plan.name)))){
      planInput.closest('details').open=true;
      return error(form,'Chọn tối đa 3 ảnh JPG, PNG hoặc WebP, mỗi ảnh tối đa 4 MB.',planInput);
    }
    if(payload!==lastPayload||plans.length!==lastPlan?.length||plans.some((p,i)=>lastPlan[i]!==p)){
      lastPlan=plans;
      requestKey=crypto.randomUUID().replaceAll('-','');
      lastPayload=payload;
    }
    const fields=$('[data-contact-fields]',form),next=$('[data-contact-next]',form);
    sending=true;fields.disabled=true;next.disabled=true;next.textContent='Đang gửi…';
    const endpoint=url('api/contact');
    let warning='Chưa xác nhận được kết quả. Hãy thử gửi lại.';
    try {
      const options={cache:'no-store',redirect:'error',signal:AbortSignal.timeout(15000)};
      const token=await fetch(endpoint,options);
      if(!token.ok)throw Error();
      let body=new URLSearchParams(payload);
      if(plans.length){
        const multi=new FormData();
        body.forEach((v,k)=>multi.set(k,v));
        plans.forEach((p,i)=>multi.set(i?'plan'+(i+1):'plan',p,'plan'));
        body=multi;
      }
      body.set('key',requestKey);body.set('consent','yes');body.set('csrf',(await token.json()).csrf);
      const result=await fetch(endpoint,{...options,method:'POST',body});
      if(result.status===413)warning='Ảnh vượt giới hạn tải lên. Hãy chọn ảnh nhỏ hơn.';
      if(result.status===429)warning='Vui lòng thử lại sau 5 phút.';
      if(result.status===422)warning='Kiểm tra thông tin và các lựa chọn trong bản tóm tắt.';
      if(!result.ok || (await result.json()).saved!==true)throw Error();
      sentKey=requestKey;
      lastPlan=null;
      if(form.isConnected && contactStep==='edit' && payload===contactPayload())renderContact('prepared');
    } catch {
      if(form.isConnected)error(form,warning,$('[name="consent"]',form));
    } finally {
      sending=false;fields.disabled=false;next.disabled=false;
      next.textContent='Gửi yêu cầu tư vấn';
    }
  }
  function renderContact(step,update=true) {
    if(!$('#contact-form'))return;
    if(localContact && step==='confirm')step='edit';
    if(localContact && step==='prepared' && (!sentKey || sentKey!==requestKey || contactPayload()!==lastPayload))step='edit';
    contactStep=step;
    const prepared=step==='prepared',confirm=step==='confirm';
    $('#contact-form').hidden=prepared;$('[data-contact-prepared]').hidden=!prepared;
    $('[data-contact-edit]').hidden=confirm;$('[data-contact-confirm]').hidden=!confirm;$('[data-contact-back]').hidden=!confirm;
    $('[data-contact-next]').textContent=confirm?'Hoàn tất chuẩn bị trên thiết bị':'Kiểm tra nội dung →';
    $('.contact-preview').textContent=`Họ tên: ${contact.name.trim()}\nĐiện thoại: ${contact.phone.trim()}\nNội dung: ${contact.message.trim()}`;
    $('main h1').textContent=prepared?'Nội dung tư vấn đã sẵn sàng':confirm?'Kiểm tra yêu cầu tư vấn':'Cùng trao đổi về không gian của bạn';
    if(localContact){
      $('[name="consent"]').checked=false;
      $('[data-contact-next]').textContent='Gửi yêu cầu tư vấn';
      $('[data-contact-confirm]').hidden=false;
      $('[data-contact-confirm] h2').hidden=true;
      $('.contact-preview').hidden=true;
      if(prepared){
        const panel=$('[data-contact-prepared]');
        $('main h1').textContent='Đã gửi yêu cầu tư vấn';
        const hosted=document.documentElement.hasAttribute('data-hosted-contact');
        $('.eyebrow',panel).textContent=hosted?'ĐÃ TIẾP NHẬN':'BẢN THỬ NGHIỆM';
        $('h2',panel).textContent='Cảm ơn bạn đã chia sẻ nhu cầu.';
        $('h2 + p',panel).textContent=hosted?'Hoàng Gia Phát đã nhận yêu cầu và sẽ liên hệ với bạn.':'Trang quản trị trên máy này đã nhận yêu cầu. Thông tin chưa được gửi đến hệ thống chính thức.';
      }
    }
    if(update){const u=url(prepared?'tu-van/gui/':'tu-van/');if(by.has(contextCode))u.searchParams.set('context',contextCode);if(confirm)u.searchParams.set('step','confirm');history.pushState({},'',u);}
    if(prepared)$('[data-contact-prepared]').focus();else if(confirm)$('[name="consent"]').focus();else if(update)$('#contact-name').focus();
  }

  const dialogOrigins=new WeakMap();
  function openAuxiliary(id,trigger) {
    const dialog=$(id);if(!dialog||dialog.open)return;
    window.HGP?.closeNavigation();dialogOrigins.set(dialog,trigger||document.activeElement);dialog.showModal();document.body.classList.add('scroll-locked');updateFloatingActions();
  }
  function closeAuxiliaryDialogs(){for(const id of ['#catalog-sheet','#saved-confirm','#share-link','#navigation-error','#hotspot-sheet']){const dialog=$(id);if(dialog.open)dialog.close();}}
  for(const id of ['#catalog-sheet','#saved-confirm','#share-link','#navigation-error']) {
    const dialog=$(id);
    dialog.addEventListener('close',()=>{document.body.classList.toggle('scroll-locked',!!$('dialog[open]'));const origin=dialogOrigins.get(dialog);if(origin?.isConnected&&origin.getClientRects().length)origin.focus({preventScroll:true});updateFloatingActions();});
    dialog.addEventListener('click',e=>{if(e.target!==dialog)return;const r=dialog.getBoundingClientRect();if(e.clientX<r.left||e.clientX>r.right||e.clientY<r.top||e.clientY>r.bottom)dialog.close();});
    dialog.addEventListener('keydown',e=>{if(e.key!=='Tab')return;const nodes=$$('button:not([disabled]),input,a[href],select',dialog).filter(n=>n.getClientRects().length);if(e.shiftKey&&document.activeElement===nodes[0]){e.preventDefault();nodes.at(-1)?.focus();}else if(!e.shiftKey&&document.activeElement===nodes.at(-1)){e.preventDefault();nodes[0]?.focus();}});
  }
  function arrangeCatalogFilters(){
    if(document.body.dataset.page!=='catalog'){$('[data-filter-mount]').replaceChildren();return;}
    const fields=$('.catalog-filter-fields'),wasOpen=$('#catalog-sheet').open;
    if(wasOpen)$('#catalog-sheet').close();
    const inline=$('[data-filter-inline]'),mount=$('[data-filter-mount]');
    if(fields.parentNode!==inline)inline.replaceChildren(fields);mount.replaceChildren();
    $('[data-filter-open]').hidden=true;
    if(wasOpen)requestAnimationFrame(()=>$('[data-catalog-choice]')?.focus({preventScroll:true}));
  }
  matchMedia('(max-width:700px)').addEventListener('change',()=>{arrangeCatalogFilters();updateFloatingActions();});

  const recentKey='hgp.recentSamples.v1';let recentIds=[];
  function readRecent(){try{const raw=JSON.parse(localStorage.getItem(recentKey)||'[]');recentIds=Array.isArray(raw)?[...new Set(raw.filter(id=>typeof id==='string'&&products.some(p=>p.id===id)))].slice(0,6):[];if(JSON.stringify(raw)!==JSON.stringify(recentIds))localStorage.setItem(recentKey,JSON.stringify(recentIds));}catch{recentIds=[];try{localStorage.removeItem(recentKey);}catch{}}}
  function writeRecent(){try{localStorage.setItem(recentKey,JSON.stringify(recentIds));}catch{}}
  readRecent();
  function renderRecent(current='') {
    const section=$('[data-recent-section]');if(!section)return;
    const grid=$('[data-recent-grid]'),items=recentIds.filter(id=>id!==current).map(id=>products.find(p=>p.id===id)).filter(Boolean);grid.replaceChildren();section.hidden=!items.length;
    items.forEach(r=>{const card=document.createElement('article');card.className='editorial-card';card.dataset.code=r.code;
      const frame=text('div','','card-image-wrap'),a=text('a','','card-image');a.href=url(r.url);const image=document.createElement('img'),sample=window.HGP?.sample(r.id);image.src=url(r.photos[0].startsWith('/media/')?r.photos[0]:'assets/images/design21/'+r.photos[0]+'.webp');image.alt=r.title+' — ảnh minh họa';image.width=sample?.width||1200;image.height=sample?.height||800;image.loading='lazy';a.append(image);
      if(sample?.smallWidth){image.srcset=`${url('assets/images/design21/small/'+r.photos[0]+'.webp')} ${sample.smallWidth}w, ${image.src} ${sample.width}w`;image.sizes='(max-width:700px) calc(100vw - 32px), (max-width:1000px) 46vw, 30vw';}
      const save=text('button','','icon-button bookmark');save.type='button';save.dataset.save=r.id;save.setAttribute('aria-label','Lưu '+r.title);save.innerHTML='<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M6 3h12v18l-6-4-6 4z"/></svg>';
      frame.append(a,save);const h=text('h3'),link=text('a',r.title);link.href=url(r.url);h.append(link);card.append(frame,text('p',r.terms.filter(t=>/^(room|wood)/.test(t)).map(t=>by.get(t)?.title).filter(Boolean).join(' · '),'card-meta'),h);grid.append(card);
    });window.HGP?.syncSaved();
  }
  async function shareSample(code,trigger){
    const r=by.get(code);if(r?.kind!=='product')return;const link=url(r.url).href;
    if(navigator.share){try{await navigator.share({title:r.title+' — Hoàng Gia Phát',url:link});return;}catch(e){if(e.name==='AbortError')return;}}
    try{await navigator.clipboard.writeText(link);window.HGP?.notify('Đã sao chép đường dẫn mẫu.');}
    catch{$('#share-url').value=link;openAuxiliary('#share-link',trigger);$('#share-url').select();}
  }

  const exploration=new Set(['home','catalog','listing','product','service','project','article','materials','process','search','saved']);
  let floatingFrame=false;
  function updateFloatingActions(){
    floatingFrame=false;const mobile=matchMedia('(max-width:700px)').matches,blocked=!!$('dialog[open]')||!!document.activeElement?.matches('input,textarea,select,[contenteditable="true"]')||(window.visualViewport&&innerHeight-visualViewport.height>120);
    const footer=$('footer').getBoundingClientRect(),cta=$('main .hero-cta,main .product-copy .actions .primary,main .actions a.primary')||$('main .page-intro');
    const past=cta&&cta.getBoundingClientRect().bottom<$('.site-header').getBoundingClientRect().bottom;
    const visible=!!(mobile&&exploration.has(document.body.dataset.page)&&past&&!blocked&&footer.top>innerHeight+16);
    $('#mobile-actions').hidden=!visible;document.body.classList.toggle('mobile-actions-visible',visible);
    const topButton=$('#back-to-top');
    topButton.hidden=!!(scrollY<innerHeight*1.6||blocked||footer.top<innerHeight);
    if(!topButton.hidden){
      // Keep disclosure arrows and other actions reachable beneath the floating button.
      const box=topButton.getBoundingClientRect();
      const covered=$$('main summary,main button,main .consult-choices a,main .work-item').some(control=>{
        const r=control.getBoundingClientRect();
        return r.width&&r.height&&r.right>box.left&&r.left<box.right&&r.bottom>box.top&&r.top<box.bottom;
      });
      topButton.classList.toggle('obscures-action',covered&&document.activeElement!==topButton);
    }
  }
  function scheduleFloating(){if(!floatingFrame){floatingFrame=true;requestAnimationFrame(updateFloatingActions);}}
  addEventListener('scroll',scheduleFloating,{passive:true});addEventListener('resize',scheduleFloating);window.visualViewport?.addEventListener('resize',scheduleFloating);
  document.addEventListener('focusin',scheduleFloating);document.addEventListener('focusout',scheduleFloating);
  new MutationObserver(scheduleFloating).observe(document.body,{subtree:true,childList:true,attributes:true,attributeFilter:['open']});

  function mount() {
    const page=document.body.dataset.page;
    renderedPath=location.pathname;
    const params=new URL(location.href).searchParams,context=params.get('context');
    if(params.has('context'))contextCode=by.has(context)&&['product','project','service','reference','article'].includes(by.get(context).kind)?context:'';
    if(page==='scope'&&!params.has('context')){const sample=params.get('sample'),service=params.get('service');if(by.get(sample)?.kind==='product')contextCode=sample;else if(by.get(service)?.kind==='service')contextCode=service;}
    const pageContext=$('main a[href*="tu-van/?context="]');
    const candidate=pageContext?new URL(pageContext.href).searchParams.get('context'):null;
    const contextual=['product','service','project','article'].includes(by.get(candidate)?.kind)||(page==='project'&&by.get(candidate)?.kind==='reference')?candidate:null;
    if(contextual&&by.has(contextual))contextCode=contextual;else if(!['scope','plan','review','download','estimate','contact'].includes(page))contextCode='';
    const consultation=contextual?'tu-van/?context='+contextual:'tu-van/';$('.header-tools .consult').href=url(consultation);$('[data-mobile-consult]').href=url(consultation);$('.footer-consult')?.setAttribute('href',url(consultation).href);
    activeNav();renderSummary();renderSaved();window.HGP?.syncSaved();arrangeCatalogFilters();
    if(page==='product'){const r=by.get($('.detail-photo').dataset.album);recentIds=[r.id,...recentIds.filter(id=>id!==r.id)].slice(0,6);writeRecent();renderRecent(r.id);$('[data-share]').hidden=false;}
    if(page==='scope'||page==='plan') {
      const query=new URL(location.href),service=query.searchParams.get('service'),sample=query.searchParams.get('sample'),area=query.searchParams.get('area');
      if(by.get(service)?.kind==='service'){brief.service=service;if(service==='s3')brief.scope='all';else if(service==='s4')brief.scope='each';}
      if(by.get(sample)?.kind==='product')brief.pieces=[...new Set([...brief.pieces,...by.get(sample).terms.filter(t=>t.startsWith('piece'))])];
      if(typeof area==='string'&&area.startsWith('area')&&by.has(area))brief.areas=[...new Set([...brief.areas,area])];
      if(['service','sample','area'].some(k=>query.searchParams.has(k))){persist();['service','sample','area'].forEach(k=>query.searchParams.delete(k));if(by.has(contextCode))query.searchParams.set('context',contextCode);history.replaceState({...history.state},'',query);}
      for(const key of ['building','scope','service','areas','pieces']) $$(`[name="${key}"]`).forEach(n=>n.checked=Array.isArray(brief[key])?brief[key].includes(n.value):brief[key]===n.value);
      if($('#brief-note'))$('#brief-note').value=note;
    }
    if(page==='catalog'){const q=new URL(location.href).searchParams;for(const name of ['room','wood'])if(by.get(q.get(name))?.kind===(name==='room'?'category':'wood'))$(`[name="${name}"]`).value=q.get(name);$('[name="sample-query"]').value=(q.get('q')||'').slice(0,100);filterCatalog();}
    if(page==='search'){$('#query').value=new URL(location.href).searchParams.get('q')?.slice(0,100)||'';search();}
    if(page==='estimate'){
      measureFields();
      if(brief.estimate){for(const key of ['area','material','level'])$(`[name="${key}"]`).value=brief.estimate[key]||'';}if($('#estimate-note'))$('#estimate-note').value=note;renderEstimate();
      const result=new URL(location.href).searchParams.has('result')&&!!brief.estimate;$('#estimate-form').hidden=result;$('#estimate-result').hidden=!result;
    }
    if(page==='contact'){
      $('.consult-context').open=matchMedia('(min-width:701px)').matches;
      $('[data-contact-fields]').disabled=false;
      $('#contact-name').value=contact.name;$('#contact-phone').value=contact.phone;$('#contact-message').value=contact.message;
      if($('#contact-time'))$('#contact-time').value=contact.preferred||'';
      if($('#survey')){
        const date=$('#survey-date'),time=$('#survey-time'),area=$('#survey-area');
        date.min=new Date(Date.now()+31*3600000).toISOString().slice(0,10);
        date.value=contact.surveyDate||'';time.value=contact.surveyTime||'';area.value=contact.surveyArea||'';
        $('#survey').open=!!(date.value||time.value||area.value);
        $('#survey-clear').onclick=()=>{
          date.value=time.value=area.value='';
          $('#survey').open=false;$('#survey summary').focus();
        };
      }
      if(saved().size&&!$('#sample-choice')){
        const choices=text('details','','contact-plan');choices.id='sample-choice';
        const heading=text('summary','');choices.append(heading);
        const update=()=>heading.textContent='Mẫu gửi kèm ('+includedSamples().length+')';
        const ids=saved();
        for(const p of products.filter(p=>ids.has(p.id))){
          const label=text('label',p.title,'include-sample'),box=document.createElement('input');
          box.type='checkbox';box.value=p.code;box.checked=!chosenCodes||chosenCodes.has(p.code);
          box.onchange=()=>{chosenCodes=new Set($$('input:checked',choices).map(x=>x.value));update();renderSummary();};
          label.prepend(box);choices.append(label);
        }
        update();$('#contact-plan')?.closest('details').before(choices);
      }
      const hasDraft=contact.name&&contact.phone&&contact.message;
      const requested=location.pathname.replace(/\/$/,'').endsWith('/gui')?'prepared':new URL(location.href).searchParams.get('step')==='confirm'?'confirm':'edit';
      renderContact(hasDraft?requested:'edit',false);
      if(!hasDraft&&requested!=='edit'){$('[data-error]',$('#contact-form')).textContent='Nội dung tư vấn đã được xóa khi tải lại. Hãy nhập lại để chuẩn bị yêu cầu.';}
    }
    const photo=new URL(location.href).searchParams.get('photo');
    if(photo!==null){const code=$('[data-album]')?.dataset.album;if(code)openViewer(code,Number(photo),null,false);}
    updateFloatingActions();
  }

  // Native modal, real-sized image zoom/pan and horizontal swipe album navigation.
  const viewer=$('#photo-viewer'),stage=$('.viewer-stage',viewer),image=$('img',stage);
  let album=null,index=0,origin=null,drag=null,pan={x:0,y:0},zoom=false;
  function viewerPhoto() {
    $('.image-error',stage)?.remove();delete image.dataset.failed;image.classList.remove('image-unavailable');
    const photo=album.photos[index],credit=album.fields?.credit||'Ảnh minh họa';stage.setAttribute('aria-busy','true');image.src=url(photo.startsWith('/media/')?photo:`assets/images/design21/${photo}.webp`);image.alt=album.title+' — '+(album.fields?.photoCaptions?.[index]||credit)+' '+(index+1);
    $('#photo-title').textContent=album.title;$('[data-photo-caption]').textContent=`${index+1} / ${album.photos.length} · ${credit}`;
    $$('[data-photo-prev],[data-photo-next]').forEach(b=>{b.disabled=album.photos.length<2;b.hidden=album.photos.length<2;});
    zoom=false;pan={x:0,y:0};transform();
    const related=products.find(p=>p.photos.includes(photo)),a=$('[data-photo-related]');a.hidden=album.kind!=='project'||!related;if(related)a.href=url(related.url);
  }
  image.addEventListener('load',()=>stage.removeAttribute('aria-busy'));
  image.addEventListener('error',()=>stage.removeAttribute('aria-busy'));
  function transform(){stage.classList.toggle('is-zoomed',zoom);image.style.transform=zoom?`translate(${pan.x}px,${pan.y}px) scale(2)`:'none';$('[data-zoom]').textContent=zoom?'Thu nhỏ':'Phóng to';$('[data-zoom]').setAttribute('aria-pressed',String(zoom));}
  function openViewer(code,i=0,trigger=null,push=true){
    if(viewerHistoryPending)return;
    const alreadyOpen=viewer.open;
    album=by.get(code);if(!album?.photos.length)return;index=Number.isInteger(i)?Math.max(0,Math.min(album.photos.length-1,i)):0;origin=trigger;viewerPhoto();
    if(!viewer.open)viewer.showModal();document.body.classList.add('scroll-locked');
    if(push){const base=new URL(location.href);base.searchParams.delete('photo');const state={...history.state,hgpScroll:scrollY};delete state.hgpPhoto;const u=new URL(base);u.searchParams.set('photo',index);if(alreadyOpen)history.replaceState({...state,hgpPhoto:{code,base:base.href}},'',u);else{history.replaceState(state,'',base);history.pushState({...state,hgpPhoto:{code,base:base.href}},'',u);}}
  }
  function closeViewer(restore=true,updateHistory=true){
    if(!viewer.open)return;
    viewer.close();document.body.classList.toggle('scroll-locked',!!$('dialog[open]'));
    if(restore&&origin?.isConnected)origin.focus({preventScroll:true});
    const u=new URL(location.href);if(!updateHistory||!u.searchParams.has('photo'))return;
    u.searchParams.delete('photo');
    const owned=history.state?.hgpPhoto?.base===u.href;
    if(owned&&history.length>1){viewerHistoryPending=new Promise(resolve=>{finishViewerHistory=resolve;});history.back();}
    else{const state={...history.state};delete state.hgpPhoto;history.replaceState(state,'',u);}
  }
  function nextPhoto(delta){if(!viewer.open)return;index=(index+delta+album.photos.length)%album.photos.length;viewerPhoto();const u=new URL(location.href);u.searchParams.set('photo',index);history.replaceState({...history.state},'',u);}
  viewer.addEventListener('close',()=>{document.body.classList.toggle('scroll-locked',!!$('dialog[open]'));});
  viewer.addEventListener('cancel',e=>{e.preventDefault();closeViewer();});
  viewer.addEventListener('keydown',e=>{if(['ArrowLeft','ArrowRight'].includes(e.key)){e.preventDefault();nextPhoto(e.key==='ArrowRight'?1:-1);}if(e.key==='Tab'){const nodes=$$('button:not(:disabled),a[href]',viewer).filter(n=>n.getClientRects().length);if(e.shiftKey&&document.activeElement===nodes[0]){e.preventDefault();nodes.at(-1).focus();}else if(!e.shiftKey&&document.activeElement===nodes.at(-1)){e.preventDefault();nodes[0].focus();}}});
  viewer.addEventListener('click',e=>{if(e.target===viewer)closeViewer();});
  stage.addEventListener('pointerdown',e=>{drag={x:e.clientX,y:e.clientY,px:pan.x,py:pan.y};stage.setPointerCapture(e.pointerId);});
  stage.addEventListener('pointermove',e=>{if(!drag||!zoom)return;pan={x:Math.max(-stage.clientWidth/2,Math.min(stage.clientWidth/2,drag.px+e.clientX-drag.x)),y:Math.max(-stage.clientHeight/2,Math.min(stage.clientHeight/2,drag.py+e.clientY-drag.y))};transform();});
  stage.addEventListener('pointerup',e=>{if(!drag)return;const dx=e.clientX-drag.x,dy=e.clientY-drag.y;if(!zoom&&Math.abs(dx)>45&&Math.abs(dx)>Math.abs(dy)*1.5)nextPhoto(dx<0?1:-1);drag=null;});
  stage.addEventListener('pointercancel',()=>drag=null);

  document.addEventListener('submit',e=>{
    const form=e.target;if(!['scope-form','plan-form','estimate-form','contact-form','page-search','catalog-filters'].includes(form.id))return;e.preventDefault();
    if(form.id==='scope-form'){
      const values=Object.fromEntries(new FormData(form));
      const missing=['building','scope','service'].find(k=>!values[k]);
      if(missing)return error(form,'Chọn loại công trình, phạm vi và dịch vụ để tiếp tục.',$(`[name="${missing}"]`,form));
      brief={...brief,building:values.building,scope:values.scope,service:values.service};persist();navigate(url('nhu-cau/hang-muc/'));
    } else if(form.id==='plan-form'){
      const areas=selected('areas'),pieces=selected('pieces');
      if(!areas.length&&!pieces.length)return error(form,'Chọn ít nhất một khu vực hoặc món đồ.',$('input',form));
      brief.areas=areas;brief.pieces=pieces;note=$('#brief-note').value;persist();navigate(url('nhu-cau/tom-tat/'));
    } else if(form.id==='estimate-form'){
      const v=Object.fromEntries(new FormData(form)),measures=[];
      const area=$('[name="area"]');if(area.validity.badInput||(area.value&&!area.validity.valid))return error(form,'Nhập diện tích từ 1 đến 100.000 m², tối đa một chữ số thập phân.',area);
      if(!v.material)return error(form,'Chọn vật liệu bạn muốn trao đổi.',$('#material'));
      for(const row of $$('[data-measure]')){
        const unit=$('select',row),quantity=$('input',row);
        if(quantity.validity.badInput||(quantity.value&&!quantity.validity.valid))return error(form,'Nhập khối lượng từ 0,1 đến 100.000, tối đa một chữ số thập phân.',quantity);
        if(quantity.value&&!unit.value)return error(form,'Chọn đơn vị đo cho hạng mục đã nhập khối lượng.',unit);
        if(quantity.value)measures.push({code:row.dataset.measure,unit:unit.value,quantity:Number(quantity.value)});
      }
      if(!v.area&&!measures.length)return error(form,'Nhập diện tích hoặc khối lượng của ít nhất một hạng mục.',area);
      note=$('#estimate-note')?.value||note;
      brief.estimate={area:v.area?Number(v.area):null,material:v.material,level:v.level,measures};persist();
      if(!brief.estimate)return error(form,'Kiểm tra diện tích và vật liệu.',$('[name="area"]'));
      renderEstimate();form.hidden=true;$('#estimate-result').hidden=false;$('#estimate-result').focus();const u=new URL(location.href);u.searchParams.set('result','1');history.pushState({},'',u);
    } else if(form.id==='contact-form'){
      remember();$$('[aria-invalid]',form).forEach(n=>n.removeAttribute('aria-invalid'));$('[data-error]',form).textContent='';
      if(contactStep==='edit'){
        if(contact.name.trim().length<2)return error(form,'Nhập họ tên từ 2 ký tự.',$('#contact-name'));
        if(!/^(?:0[35789]\d{8}|\+84[35789]\d{8})$/.test(contact.phone.replace(/[\s.()-]/g,'')))return error(form,'Nhập số điện thoại di động Việt Nam hợp lệ.',$('#contact-phone'));
        if(contact.message.trim().length<10)return error(form,'Mô tả nhu cầu từ 10 ký tự.',$('#contact-message'));
        if(localContact){
          if(!$('[name="consent"]').checked)return error(form,'Bạn cần đồng ý trước khi gửi.',$('[name="consent"]'));
          return sendContact(form);
        }
        renderContact('confirm');
      }else if(contactStep==='confirm'){
        if(!$('[name="consent"]').checked)return error(form,'Xác nhận bạn hiểu đây là nội dung chuẩn bị trên thiết bị.',$('[name="consent"]'));
        renderContact('prepared');
      }
    } else if(form.id==='page-search'){
      search();
    }
  });
  document.addEventListener('change',e=>{if(['room','wood'].includes(e.target.name)&&(e.target.closest('#catalog-filters')||e.target.getAttribute('form')==='catalog-filters'))filterCatalog();if(['areas','pieces'].includes(e.target.name)){brief[e.target.name]=selected(e.target.name);persist();}if(['building','scope','service'].includes(e.target.name)&&e.target.closest('#scope-form')){brief[e.target.name]=e.target.value;persist();}});
  document.addEventListener('input',e=>{
    if(e.target.id==='query')search();
    if(e.target.name==='sample-query')filterCatalog();
    if(e.target.hasAttribute('aria-invalid')){e.target.removeAttribute('aria-invalid');e.target.removeAttribute('aria-describedby');const form=e.target.closest('form');if(form&&!$('[aria-invalid]',form))$('[data-error]',form).textContent='';}
  });
  document.addEventListener('error',e=>{
    const image=e.target;if(!(image instanceof HTMLImageElement)||image.dataset.failed)return;
    image.dataset.failed='true';image.classList.add('image-unavailable');
    const message=text('span','Chưa tải được ảnh. ','image-error');
    const retry=text('button','Thử tải lại','text-link');retry.type='button';
    retry.addEventListener('click',event=>{event.preventDefault();event.stopPropagation();delete image.dataset.failed;image.classList.remove('image-unavailable');message.remove();const u=new URL(image.currentSrc||image.src,root);u.searchParams.set('retry',Date.now());image.removeAttribute('srcset');image.src=u.href;});
    message.append(retry);(image.closest('.detail-photo,.card-image,.image-button,.source-photo,.source-project-cover,.about-evidence>a')||image).after(message);
  },true);
  document.addEventListener('hgp:saved',()=>{renderSaved();renderSummary();});
  document.addEventListener('click',async e=>{
    const button=e.target.closest('button');
    if(button?.hasAttribute('data-catalog-choice')){$(`[name="${button.dataset.catalogChoice}"]`).value=button.dataset.value;filterCatalog();}
    if(button?.hasAttribute('data-clear-filters')){$('#catalog-filters').reset();for(const name of ['room','wood','sample-query'])$(`[name="${name}"]`).value='';filterCatalog();}
    if(button?.hasAttribute('data-filter-open'))openAuxiliary('#catalog-sheet',button);
    if(button?.matches('[data-filter-close],[data-filter-apply]'))$('#catalog-sheet').close();
    if(button?.hasAttribute('data-remove-filter')){const name=button.dataset.removeFilter;$(`[name="${name==='q'?'sample-query':name}"]`).value='';filterCatalog();($('[data-remove-filter]')||($('[data-reference-reset]')||(matchMedia('(max-width:700px)').matches?$('[data-filter-open]'):$('[name="sample-query"]'))))?.focus({preventScroll:true});}
    if(button?.hasAttribute('data-clear-search')){$('#query').value='';search();$('#query').focus();}
    if(button?.hasAttribute('data-search-suggestion')){$('#query').value=button.dataset.searchSuggestion;search();$('#query').focus();}
    if(button?.hasAttribute('data-clear-saved'))openAuxiliary('#saved-confirm',button);
    if(button?.hasAttribute('data-saved-cancel'))$('#saved-confirm').close();
    if(button?.hasAttribute('data-saved-confirm')){window.HGP?.clearSaved();renderSaved();$('#saved-confirm').close();queueMicrotask(()=>$('[data-empty] a')?.focus({preventScroll:true}));}
    if(button?.hasAttribute('data-share'))shareSample(button.dataset.share,button);
    if(button?.hasAttribute('data-share-close'))$('#share-link').close();
    if(button?.hasAttribute('data-navigation-stay'))$('#navigation-error').close();
    if(button?.hasAttribute('data-navigation-retry')){const target=failedNavigation;$('#navigation-error').close();if(target)navigate(target);}
    if(button?.hasAttribute('data-clear-recent')){recentIds=[];writeRecent();renderRecent();$('main h1')?.focus({preventScroll:true});window.HGP?.notify('Đã xóa lịch sử xem mẫu.');}
    if(button?.hasAttribute('data-top-button')){scrollTo({top:0,behavior:matchMedia('(prefers-reduced-motion:reduce)').matches?'instant':'smooth'});$('main h1')?.focus({preventScroll:true});}
    if(button?.hasAttribute('data-reset-brief')){brief=blank();note='';persist();mount();}
    if(button?.hasAttribute('data-download')){const blob=new Blob(['\ufeff'+summaryString()],{type:'text/plain;charset=utf-8'}),a=document.createElement('a');a.href=URL.createObjectURL(blob);a.download='hoang-gia-phat-nhu-cau.txt';a.click();setTimeout(()=>URL.revokeObjectURL(a.href),1000);const status=$('[data-download-status]');if(status)status.textContent='Tệp tóm tắt đã được tạo. Trình duyệt sẽ xử lý việc tải về thiết bị.';}
    if(button?.hasAttribute('data-edit-estimate')){$('#estimate-form').hidden=false;$('#estimate-result').hidden=true;const u=new URL(location.href);u.searchParams.delete('result');history.pushState({},'',u);$('#area').focus();}
    if(button?.hasAttribute('data-contact-back'))renderContact('edit');
    if(button?.hasAttribute('data-contact-restart')){lastPayload=sentKey=requestKey='';contact={name:'',phone:'',message:''};$('#contact-form').reset();chosenCodes=null;$('#sample-choice')?.remove();mount();renderContact('edit');$('#contact-name').focus();}
    if(button?.hasAttribute('data-copy-contact')){try{await navigator.clipboard.writeText(contactText());$('[data-copy-status]').textContent='Đã sao chép. Bạn có thể dán vào kênh liên hệ đã chọn.';window.HGP?.notify('Đã sao chép nội dung tư vấn.');}catch{$('[data-copy-status]').textContent='Trình duyệt chưa cho phép sao chép. Chọn “Chỉnh sửa” để xem và sao chép nội dung bằng tay.';}}
    if(button?.hasAttribute('data-photo'))openViewer(button.dataset.album,Number(button.dataset.photo),button);
    if(button?.hasAttribute('data-photo-prev'))nextPhoto(-1);
    if(button?.hasAttribute('data-photo-next'))nextPhoto(1);
    if(button?.hasAttribute('data-zoom')){zoom=!zoom;pan={x:0,y:0};transform();}
    if(button?.hasAttribute('data-viewer-close'))closeViewer();
    const a=e.target.closest('a[href]');
    if(!a||e.defaultPrevented||e.button!==0||e.metaKey||e.ctrlKey||e.shiftKey||e.altKey||a.target==='_blank'||a.hasAttribute('download'))return;
    const dest=new URL(a.href,document.baseURI);
    if(a.hasAttribute('data-top')){e.preventDefault();scrollTo({top:0,behavior:matchMedia('(prefers-reduced-motion:reduce)').matches?'instant':'smooth'});return;}
    if(dest.origin!==location.origin||!dest.pathname.startsWith(root.pathname)||!['http:','https:'].includes(dest.protocol))return;
    if(dest.pathname===location.pathname&&dest.hash){let target;try{target=document.getElementById(decodeURIComponent(dest.hash.slice(1)));}catch{}if(target){e.preventDefault();target.scrollIntoView();if(a.classList.contains('skip')||a.closest('.article-toc')){target.tabIndex=-1;target.focus({preventScroll:true});}if(a.closest('.article-toc'))history.replaceState(history.state,'',dest);return;}}
    if(dest.pathname.includes('/assets/'))return;
    const card=a.closest('[data-code]');if(card&&by.has(card.dataset.code))history.replaceState({...history.state,hgpFocusCode:card.dataset.code},'',location.href);
    e.preventDefault();navigate(dest);
  });
  addEventListener('popstate',()=>{
    const page=document.body.dataset.page,path=location.pathname;
    const pending=!!viewerHistoryPending;viewerHistoryPending=null;finishViewerHistory?.();finishViewerHistory=null;
    const photo=new URL(location.href).searchParams.get('photo');
    if(path===renderedPath&&(viewer.open||pending||photo!==null)){
      if(photo!==null){const code=history.state?.hgpPhoto?.code||$('main [data-album]')?.dataset.album;if(by.has(code)){if(Number.isFinite(history.state?.hgpScroll))scrollTo({top:history.state.hgpScroll,behavior:'instant'});openViewer(code,Number(photo),origin?.isConnected?origin:$(`main [data-album="${code}"][data-photo]`),false);}}
      else{closeViewer(true,false);if(pending&&Number.isFinite(history.state?.hgpScroll))scrollTo({top:history.state.hgpScroll,behavior:'instant'});}
      return;
    }
    if(page==='contact'&&/\/tu-van\/(?:gui\/)?$/.test(path)){remember();mount();return;}
    navigate(location.href,false);
  });
  addEventListener('pagehide',()=>{lastPlan=null;lastPayload=sentKey=requestKey='';contact={name:'',phone:'',message:''};note='';$('#contact-form')?.reset();if($('.contact-preview'))$('.contact-preview').textContent='';if($('#brief-note'))$('#brief-note').value='';});
  addEventListener('pageshow',e=>{if(e.persisted)mount();});
  addEventListener('storage',e=>{if(e.key===recentKey||e.key===null){readRecent();renderRecent(by.get($('.detail-photo')?.dataset.album)?.id);}});
  mount();
  if(history.state?.hgpScroll)requestAnimationFrame(()=>scrollTo({top:history.state.hgpScroll,behavior:'instant'}));
  $$('img[src]').filter(i=>i.complete&&!i.naturalWidth).forEach(i=>i.dispatchEvent(new Event('error')));
})();
