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
