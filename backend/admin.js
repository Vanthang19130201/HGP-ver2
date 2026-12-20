'use strict';
const menu=document.querySelector('#menu');
if(menu){
  const sidebar=document.querySelector('#sidebar');
  sidebar.classList.add('js-menu');
  const mobile=matchMedia('(max-width: 900px)');
  const close=()=>{
    sidebar.hidden=mobile.matches;
    menu.hidden=!mobile.matches;
    menu.setAttribute('aria-expanded','false');
  };
  close();
  mobile.addEventListener('change',close);
  menu.addEventListener('click',()=>{
    if(!sidebar.hidden)return close();
    sidebar.hidden=false;
    menu.setAttribute('aria-expanded','true');
    sidebar.querySelector('[aria-current],a').focus();
  });
  document.addEventListener('keydown',e=>{
    if(e.key==='Escape' && mobile.matches && !sidebar.hidden){close();menu.focus();}
  });
  for(const type of ['click','focusin'])document.addEventListener(type,e=>{
    if(mobile.matches && !menu.contains(e.target) && !sidebar.contains(e.target))close();
  });
}
document.querySelectorAll('[data-nav]').forEach(select=>select.addEventListener('change',()=>{
  if(select.value)location.assign(select.value);
}));
document.querySelectorAll('[data-reveal]').forEach(button=>{
  button.hidden=false;
  button.addEventListener('click',()=>{
    const input=button.previousElementSibling;
    input.type=input.type==='password'?'text':'password';
    button.textContent=input.type==='password'?'Hiện':'Ẩn';
  });
});
document.addEventListener('submit',e=>{
  const b=e.submitter;
  if(b?.value==='bin_contact'){
    e.preventDefault();
    const form=e.target;
    const modal=document.createElement('dialog');
    modal.className='bin-dialog';
    modal.setAttribute('aria-labelledby','bin-question');
    modal.innerHTML='<form method="dialog"><h2 id="bin-question">Chuyển yêu cầu vào thùng rác?</h2><p></p><div><button class="secondary" value="cancel" autofocus>Hủy</button><button value="confirm">Chuyển vào thùng rác</button></div></form>';
    modal.querySelector('p').textContent='Yêu cầu #'+form.elements.contact_id.value+' sẽ được ẩn khỏi danh sách và lịch chăm sóc. Bạn có thể khôi phục bất cứ lúc nào.';
    document.body.append(modal);
    modal.addEventListener('close',()=>{
      const accepted=modal.returnValue==='confirm';
      modal.remove();
      if(!accepted){b.focus();return;}
      const action=document.createElement('input');
      action.type='hidden';action.name='action';action.value='bin_contact';
      form.append(action);b.disabled=true;form.submit();
    },{once:true});
    modal.showModal();
    return;
  }
  if(b?.value==='trash' && !confirm('Chuyển nội dung vào thùng rác? Bạn có thể khôi phục về bản nháp.'))e.preventDefault();
  if(b?.name==='hidden' && b.value==='1' && !confirm('Ẩn tệp này trên website và trong thư viện chọn ảnh?'))e.preventDefault();
});

function homepageEditor(form){
  const blocks=form.querySelector('#blocks');
  const status=form.querySelector('#home-status');
  const picker=document.querySelector('#asset-picker');
  const search=picker.querySelector('input');
  let active,dragged,dirty=false;
  const update=()=>{
    [...blocks.children].forEach((block,i)=>{
      block.querySelector('.ordinal').textContent=String(i+1).padStart(2,'0');
      if(!i)return;
      block.querySelector('[data-move="-1"]').disabled=i===1;
      block.querySelector('[data-move="1"]').disabled=i===blocks.children.length-1;
    });
  };
  function change(){
    dirty=true;
    status.textContent='Chưa lưu';
    const preview=form.querySelector('[href="/?home_preview=1"]');
    if(preview)preview.hidden=true;
    update();
  }
  function expand(block,open){
    block.querySelector('.block-fields').hidden=!open;
    block.querySelector('.block-title').setAttribute('aria-expanded',String(open));
  }
  for(const block of blocks.children)expand(block,false);
  update();
  blocks.addEventListener('input',change);
  blocks.addEventListener('invalid',e=>expand(e.target.closest('.block'),true),true);
  blocks.addEventListener('dragstart',e=>{
    if(!e.target.matches('.grip'))return e.preventDefault();
    dragged=e.target.closest('.block');
    dragged.classList.add('moving');
    e.dataTransfer.setData('text/plain',dragged.dataset.block);
    e.dataTransfer.effectAllowed='move';
  });
  blocks.addEventListener('dragover',e=>{
    const target=e.target.closest('.block');
    if(!dragged || !target || target.dataset.block==='hero')return;
    e.preventDefault();
    if(target===dragged)return;
    const rect=target.getBoundingClientRect();
    if(e.clientY<rect.top+rect.height/2)target.before(dragged);
    else target.after(dragged);
    change();
  });
  blocks.addEventListener('drop',e=>e.preventDefault());
  document.addEventListener('dragend',()=>{dragged?.classList.remove('moving');dragged=null;});
  function showFiles(){
    let found=0;
    for(const file of picker.querySelectorAll('[data-asset]')){
      file.hidden=file.dataset.kind!==active.querySelector('input').dataset.type ||
        !(file.textContent+' '+file.dataset.search).toLowerCase().includes(search.value.trim().toLowerCase());
      if(!file.hidden)found++;
    }
    picker.querySelector('[data-no-assets]').hidden=!!found;
  }
  function choose(field,file){
    const media=field.querySelector('img,video');
    const src=file?.dataset.url||field.dataset.original;
    field.querySelector('input').value=file?.dataset.asset||field.dataset.default;
    field.querySelector('[data-picked]').textContent=file?file.querySelector('span').textContent:'Dùng bản gốc';
    if(src)media.src=src;else media.removeAttribute('src');
    media.hidden=!src;
    change();
  }
  search.addEventListener('input',showFiles);
  const refresh=picker.querySelector('[data-refresh]');
  refresh.addEventListener('click',async()=>{
    const note=picker.querySelector('[role=status]');
    refresh.disabled=true;
    try{
      const response=await fetch('/admin/?page=homepage',{cache:'no-store',redirect:'error'});
      const doc=new DOMParser().parseFromString(await response.text(),'text/html');
      const grid=doc.querySelector('#asset-picker .asset-grid');
      if(!response.ok || !grid)throw Error();
      picker.querySelector('.asset-grid').replaceWith(grid);
      showFiles();
      note.textContent='Đã cập nhật danh sách tệp.';
    }catch{note.textContent='Không tải được thư viện. Hãy kiểm tra phiên đăng nhập.';}
    finally{refresh.disabled=false;note.hidden=false;}
  });
  picker.addEventListener('click',e=>{
    const file=e.target.closest('[data-asset]');
    if(file)choose(active,file);
    if(file || e.target.closest('[data-close]'))picker.close();
  });
  blocks.addEventListener('click',e=>{
    const b=e.target.closest('button');
    if(!b)return;
    const block=b.closest('.block'),field=b.closest('.home-field');
    if(b.matches('.block-title'))expand(block,b.getAttribute('aria-expanded')!=='true');
    if(b.dataset.move){
      const up=b.dataset.move==='-1';
      const next=up?block.previousElementSibling:block.nextElementSibling;
      if(!next || next.dataset.block==='hero')return;
      if(up)next.before(block);else next.after(block);
      change();
      (b.disabled?block.querySelector('.block-title'):b).focus();
      block.scrollIntoView({block:'nearest'});
    }
    if(b.matches('[data-pick]')){
      active=field;search.value='';showFiles();picker.showModal();
    }
    if(b.matches('[data-default-field]')){
      if(field.querySelector('[data-pick]'))choose(field,null);
      else {field.querySelector('input,textarea').value=field.dataset.default;change();}
    }
  });
  const prompts={home_publish:'Xuất bản các thay đổi trên trang chủ?',home_reset:'Thay bản nháp bằng nội dung mặc định?',home_restore:'Thay bản nháp bằng phiên bản trước?'};
  form.addEventListener('submit',e=>{
    const action=e.submitter?.value;
    if(!action || (prompts[action] && !confirm(prompts[action])))return e.preventDefault();
    form.querySelector('[name=confirmed]')?.remove();
    if(action==='home_publish'){
      const flag=document.createElement('input');
      flag.type='hidden';flag.name='confirmed';flag.value='yes';form.append(flag);
    }
    dirty=false;
  });
  form.addEventListener('formdata',e=>{
    const data=e.formData;
    const payload={order:data.getAll('order[]'),enabled:data.getAll('enabled[]'),fields:Object.create(null)};
    for(const block of blocks.children){
      const values=Object.create(null);
      for(const field of block.querySelectorAll('[data-key]')){
        const input=field.querySelector('input,textarea');
        values[field.dataset.key]=input.value;
        data.delete(input.name);
      }
      payload.fields[block.dataset.block]=values;
    }
    data.delete('order[]');data.delete('enabled[]');
    data.set('home_payload',JSON.stringify(payload));
  });
  window.addEventListener('beforeunload',e=>{if(dirty){e.preventDefault();e.returnValue='';}});
}
const homepage=document.querySelector('#home-editor');
if(homepage)homepageEditor(homepage);

const upload=document.querySelector('.upload input[type=file]');
if(upload){
  const preview=upload.form.querySelector('.upload-preview');
  upload.addEventListener('change',()=>{
    for(const img of preview.querySelectorAll('img'))URL.revokeObjectURL(img.src);
    preview.replaceChildren();
    const files=Array.from(upload.files);
    upload.form.elements.file_count.value=String(files.length);
    const bytes=files.reduce((total,file)=>total+file.size,0);
    const message=files.length>20 || bytes>33554432?'Chọn tối đa 20 tệp, tổng dung lượng không quá 32 MB.':'';
    upload.setCustomValidity(message);
    preview.textContent=message;
    if(message)return;
    for(const file of files){
      const card=document.createElement('span');
      if(['image/jpeg','image/webp','image/png'].includes(file.type)){
        const img=new Image();
        img.src=URL.createObjectURL(file);img.alt='';
        card.append(img);
      }
      card.append(file.name);
      preview.append(card);
    }
  });
}

/* CRM controls never replace the editor or navigate on a timer. */
(()=>{
  const badge=document.querySelector('aside .new-count');
  if(!badge)return;
  const alertLink=document.querySelector('.request-alert a');
  let dashboardCount=badge.textContent;
  async function updateDashboard(count){
    if(!document.querySelector('.workspace[data-section="home"] .metrics') || dashboardCount===count)return;
    const response=await fetch('/admin/?page=home',{cache:'no-store',redirect:'error',signal:AbortSignal.timeout(12000)});
    if(!response.ok)return;
    const doc=new DOMParser().parseFromString(await response.text(),'text/html');
    if(doc.querySelector('aside .new-count')?.textContent!==count)return;
    // Keep search results and keyboard focus intact during background updates.
    const sections=['.metrics','.contact-summary'];
    if(!document.querySelector('input[name="q"]')?.defaultValue)sections.push('.dashboard');
    let deferred=false;
    for(const selector of sections){
      const current=document.querySelector(selector),next=doc.querySelector(selector);
      if(!current||!next)continue;
      if(current.contains(document.activeElement)){deferred=true;continue;}
      current.replaceWith(next);
    }
    if(!deferred)dashboardCount=count;
  }
  const form=document.querySelector('#crm-follow');
  if(form){
    const fields=form.elements;
    function syncLoss(){
      const lost=fields.status.value==='lost';
      form.querySelector('[data-loss]').hidden=!lost;
      fields.loss_reason.required=lost;
      fields.loss_detail.required=lost && fields.loss_reason.value==='other';
    }
    form.addEventListener('change',syncLoss);
    syncLoss();
  }
  const filters=document.querySelector('#search');
  if(filters?.elements.date_from){
    const dates=[];
    for(const name of ['date_from','date_to']){
      const original=filters.elements[name];
      const label=document.createElement('label');
      label.className='crm-date';
      label.textContent=original.getAttribute('aria-label');
      const date=document.createElement('input');
      date.type='date';date.name=name;date.value=original.value;
      label.append(date);
      original.replaceWith(label);
      dates.push(date);
    }
    filters.addEventListener('invalid',()=>{filters.querySelector('.contact-filters').open=true;},true);
    const range=()=>dates[1].setCustomValidity(dates[0].value && dates[1].value && dates[0].value>dates[1].value?'Ngày kết thúc phải từ ngày bắt đầu trở đi.':'');
    filters.addEventListener('input',range);
    range();
  }
  const summary=document.createElement('div');
  summary.className='crm-reminder';
  summary.setAttribute('role','status');
  summary.hidden=true;
  document.querySelector('.workspace header')?.append(summary);
  const cells=new Map();
  for(const link of document.querySelectorAll('td.customer>a:first-child')){
    const id=new URL(link.href).searchParams.get('id');
    if(id)cells.set(id,link.closest('tr').cells[1]);
  }
  const endpoint=new URL('/admin/',location.origin);
  endpoint.searchParams.set('page','contacts');
  endpoint.searchParams.set('crm','pulse');
  if(cells.size)endpoint.searchParams.set('rows',[...cells.keys()].join(','));
  let active=false,stopped=false,lastInput=Date.now(),lastSync=0;
  function remind(late,soon,next){
    const text=[late?late+' quá hạn':'',soon?soon+' hẹn trong 30 phút · '+next:''].filter(Boolean).join(' · ');
    if(summary.textContent===text)return;
    summary.replaceChildren();
    summary.hidden=!text;
    if(!text)return;
    const a=document.createElement('a');
    a.href='/admin/?page=contacts&category=appointments';
    a.target='_blank';a.rel='noopener';a.textContent=text;
    summary.append(a);
  }
  async function refresh(){
    if(stopped || active || document.hidden || Date.now()-lastInput>120000)return;
    active=true;lastSync=Date.now();
    try{
      const response=await fetch(endpoint,{cache:'no-store',headers:{Accept:'application/json'},signal:AbortSignal.timeout(12000)});
      if(!response.ok || !response.headers.get('content-type')?.includes('application/json')){
        if(response.redirected || response.status===403 || response.ok){
          stopped=true;
          summary.textContent='Hãy kiểm tra lại phiên đăng nhập trước khi lưu.';
          summary.hidden=false;
        }
        return;
      }
      const data=await response.json();
      badge.textContent=String(data.fresh);
      badge.setAttribute('aria-label',data.fresh+' yêu cầu mới');
      if(alertLink){
        const label=data.fresh+' mới';
        if(alertLink.textContent!==label)alertLink.textContent=label;
        alertLink.hidden=!Number(data.fresh);
        alertLink.setAttribute('aria-label',data.fresh+' yêu cầu mới, mở trong thẻ mới');
      }
      remind(Number(data.late),Number(data.upcoming),data.next_time);
      for(const [id,cell] of cells){
        const level=data.priority?.[id];
        const label={high:'Ưu tiên cao',urgent:'Khẩn'}[level];
        const el=cell.querySelector('.crm-level')||document.createElement('span');
        if(!label){el.remove();continue;}
        el.className='badge crm-level crm-'+level;
        el.textContent=label;
        if(!el.isConnected)cell.append(el);
      }
      await updateDashboard(String(data.fresh));
    }catch{/* A temporary failure leaves the last counts and all inputs intact. */}
    finally{active=false;}
  }
  function resume(){
    lastInput=Date.now();
    if(lastInput-lastSync>=30000)refresh();
  }
  for(const type of ['pointerdown','keydown','focus'])window.addEventListener(type,resume);
  document.addEventListener('visibilitychange',()=>{if(!document.hidden)resume();});
  setInterval(refresh,30000);
  refresh();
})();

;(()=>{
  const form=document.querySelector('[data-quote]');
  if(!form)return;
  const lines=form.querySelector('[data-lines]');
  const add=form.querySelector('[data-add]');
  const money=new Intl.NumberFormat('vi-VN');
  function sync(){
    let sum=0,valid=true;
    Array.from(lines.children).forEach((row,i)=>{
      row.querySelector('legend').textContent='Hạng mục '+(i+1);
      row.querySelector('[data-remove]').hidden=lines.children.length===1;
      for(const input of row.querySelectorAll('[data-col]'))input.name='lines['+i+']['+input.dataset.col+']';
      const q=row.querySelector('[data-col=qty]'),p=row.querySelector('[data-col=price]');
      const amount=q.value.replace(',','.');
      q.setCustomValidity(!q.value||(/^\d{1,4}(?:\.\d{1,3})?$/.test(amount)&&Number(amount)>0)?'':'Nhập khối lượng dương dưới 10.000, tối đa 3 chữ số thập phân.');
      p.setCustomValidity(!p.value||/^[1-9]\d{0,9}$/.test(p.value)?'':'Nhập đơn giá nguyên đồng, không dùng dấu phân cách.');
      if(!q.validity.valid||!p.validity.valid)valid=false;
      else sum+=Number((BigInt(Math.round(Number(amount)*1000))*BigInt(p.value)+500n)/1000n);
    });
    add.disabled=lines.children.length>=20;
    form.querySelector('output').textContent=valid?'Tổng cộng · '+money.format(sum)+' ₫':'Nhập khối lượng và đơn giá để tính tổng.';
  }
  form.addEventListener('input',sync);
  add.addEventListener('click',()=>{
    if(lines.children.length>=20)return;
    const row=lines.firstElementChild.cloneNode(true);
    for(const input of row.querySelectorAll('input'))input.value='';
    lines.append(row);sync();row.querySelector('input').focus();
  });
  lines.addEventListener('click',e=>{
    if(e.target.matches('[data-remove]')&&lines.children.length>1){e.target.closest('fieldset').remove();sync();add.focus()}
  });
  for(const print of document.querySelectorAll('[data-print]'))print.addEventListener('click',()=>{
    document.querySelector('.print-order')?.remove();
    const page=print.closest('.quote-sheet').cloneNode(true);
    page.querySelector('button').remove();
    page.classList.add('print-order');document.body.append(page);window.print();
  });
  window.addEventListener('afterprint',()=>document.querySelector('.print-order')?.remove());
  sync();
})();
