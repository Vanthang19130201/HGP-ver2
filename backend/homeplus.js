(() => {
  const form = document.querySelector('#home-editor');
  if (!form) return;
  const field = key => form.querySelector('[data-key="'+key+'"]');
  const changed = input => input.dispatchEvent(new Event('input',{bubbles:true}));
  function element(tag, className, text='') {
    const node=document.createElement(tag);
    node.className=className;
    node.textContent=text;
    return node;
  }
  function button(label, run) {
    const b=element('button','secondary',label);
    b.type='button';
    b.addEventListener('click',run);
    return b;
  }
  function controls(items,index,save,minimum=0) {
    const bar=element('div','hp-toolbar');
    for (const [label,delta] of [['↑',-1],['↓',1],['Xóa',0]]) {
      const b=button(label,()=>{
        const [item]=items.splice(index,1);
        if(delta) items.splice(index+delta,0,item);
        save();
      });
      b.disabled=delta ? index+delta<0 || index+delta>=items.length : items.length<=minimum;
      b.setAttribute('aria-label',(delta===1?'Đưa xuống':delta?'Đưa lên':'Xóa')+' · vị trí '+(index+1));
      bar.append(b);
    }
    return bar;
  }

  const order=form.querySelector('#hp-order');
  const slides=order.value.split(',');
  const deck=element('div','hp-deck');
  const slots=[];
  for(let i=0;field('slide_'+i+'_image');i++){
    const box=element('div','hp-slide');
    const bar=element('div','hp-toolbar');
    box.append(bar);
    for(const key of ['image','mobile','alt']){
      const row=field('slide_'+i+'_'+key);
      row.querySelector('label').textContent=row.querySelector('label').textContent.replace(/^Banner \d+ · /,'');
      box.append(row);
    }
    slots.push(box);
  }
  const add=button('Thêm banner',()=>{
    const id=slots.findIndex((_,i)=>i>=3&&!slides.includes(String(i)));
    if(id<0)return;
    const box=slots[id];
    deck.append(box);
    for(const reset of box.querySelectorAll('[data-default-field]'))reset.click();
    slides.push(String(id));
    renderSlides(true);
    box.querySelector('[data-pick]').focus();
  });
  form.querySelector('#fields-hero').prepend(deck);
  function renderSlides(dirty){
    deck.replaceChildren();
    slides.forEach((id,i)=>{
      const box=slots[id];
      box.firstChild.replaceChildren(element('strong','','Banner '+(i+1)),controls(slides,i,()=>renderSlides(true),1));
      deck.append(box);
    });
    add.disabled=slots.every((_,i)=>i<3||slides.includes(String(i)));
    deck.append(add);
    order.value=slides.join(',');
    if(dirty)changed(order);
  }
  renderSlides(false);

  for(const wrap of form.querySelectorAll('.hp-selection')){
    const input=wrap.querySelector('input'), select=wrap.querySelector('select');
    const list=wrap.querySelector('.hp-items');
    if(!list){
      if(input.value && ![...select.options].some(o=>o.value===input.value))
        select.add(new Option('Không còn xuất bản · '+input.value,input.value));
      select.value=input.value;
      select.onchange=()=>{input.value=select.value;changed(input)};
      continue;
    }
    wrap.parentElement.prepend(wrap);
    const items=input.value.split(',').filter(Boolean);
    function render(dirty=true){
      list.replaceChildren();
      items.forEach((id,i)=>{
        const name=[...select.options].find(o=>o.value===id)?.textContent||'Không còn xuất bản · '+id;
        const row=element('div','hp-toolbar');
        row.append(element('span','',name),controls(items,i,render));
        list.append(row);
      });
      select.value='';
      select.disabled=items.length>=Number(wrap.dataset.limit);
      for(const option of select.options)option.disabled=items.includes(option.value);
      input.value=items.join(',');
      if(dirty)changed(input);
    }
    select.onchange=()=>{if(select.value)items.push(select.value);render()};
    render(false);
  }

  const scenes=new Map();
  for(const row of form.querySelectorAll('.percent[data-key$="_x"]')){
    const key=row.dataset.sceneKey;
    if(!key)continue;
    const imageField=row.closest('[data-block]').querySelector('[data-key="'+key+'"]');
    if(!scenes.has(key)){
      const box=element('div','hp-scene');
      const stage=element('div','hp-stage');
      const source=imageField.querySelector('img'), img=element('img','');
      img.alt=imageField.querySelector('label').textContent;
      img.draggable=false;
      const refresh=()=>{img.src=source.src};
      new MutationObserver(refresh).observe(source,{attributes:true,attributeFilter:['src']});
      refresh();
      stage.append(img);
      imageField.before(box);
      box.append(imageField,element('small','','Kéo điểm trên ảnh hoặc nhập tọa độ theo phần trăm.'),stage);
      scenes.set(key,{box,stage,count:0});
    }
    const scene=scenes.get(key), id=row.dataset.key.slice(0,-2);
    const point=button(String(++scene.count),()=>field(id+'_sample').querySelector('select').focus());
    point.className='hp-pin';
    const link=field(id+'_sample');
    const label=link.querySelector('label');
    point.title=label.textContent;
    point.setAttribute('aria-label',point.title);
    label.prepend(scene.count+'. ');
    const vertical=field(id+'_y');
    const group=element('div','hp-point');
    group.append(link,row,vertical);
    scene.box.append(group);
    scene.stage.append(point);
    const x=row.querySelector('input'), y=vertical.querySelector('input');
    function sync(){
      point.style.left=x.value+'%';
      point.style.top=y.value+'%';
    }
    for(const node of [row,vertical]){
      node.addEventListener('input',sync);
      node.addEventListener('click',()=>queueMicrotask(sync));
    }
    sync();
    let dragged=false;
    point.onpointerdown=e=>{
      dragged=false;
      point.setPointerCapture(e.pointerId);
    };
    point.onpointermove=e=>{
      if(!point.hasPointerCapture(e.pointerId))return;
      dragged=true;
      const r=scene.stage.getBoundingClientRect();
      const percent=v=>Math.min(100,Math.max(0,v*100)).toFixed(2);
      x.value=percent((e.clientX-r.left)/r.width);
      y.value=percent((e.clientY-r.top)/r.height);
      changed(x);
    };
    point.addEventListener('click',e=>{if(dragged&&e.detail)e.stopImmediatePropagation()},true);
  }

  const dialog=document.querySelector('#hp-preview'), frame=dialog.querySelector('iframe');
  let width=1440;
  function resize(){
    const area=frame.parentElement;
    const scale=Math.min(1,area.clientWidth/width);
    frame.style.width=width+'px';
    frame.style.height=Math.floor(area.clientHeight/scale)+'px';
    frame.style.transform='scale('+scale+')';
  }
  for(const b of document.querySelectorAll('[data-preview-width]')) b.onclick=()=>{
    width=Number(b.dataset.previewWidth);
    if(!dialog.open){
      dialog.showModal();
      frame.src='/?home_preview=1';
    }
    resize();
  };
  dialog.querySelector('[data-close-preview]').onclick=()=>dialog.close();
  dialog.onclose=()=>frame.removeAttribute('src');
  window.addEventListener('resize',()=>{if(dialog.open)resize()});
  const versions=form.querySelector('[name=restore_version]');
  if(versions)versions.onchange=()=>{
    form.querySelector('[value=home_restore]').textContent=versions.value?'Khôi phục bản '+versions.value:'Phục hồi bản trước';
  };
})();
