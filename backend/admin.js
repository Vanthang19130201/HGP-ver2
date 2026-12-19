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
  const prompts={home_publish:'Xuất bản các thay đổi trên trang chủ cục bộ?',home_reset:'Thay bản nháp bằng nội dung mặc định?',home_restore:'Thay bản nháp bằng phiên bản trước?'};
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
