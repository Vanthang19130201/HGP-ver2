'use strict';
(() => {
  const $=(s,r=document)=>r.querySelector(s), $$=(s,r=document)=>[...r.querySelectorAll(s)];
  const narrow=matchMedia('(max-width:700px)'), desktop=matchMedia('(min-width:1121px)'), hover=matchMedia('(hover:hover) and (pointer:fine)');
  const reduced=matchMedia('(prefers-reduced-motion:reduce)');
  function fadePhoto(previous, current, duration=260){
    if(!previous?.naturalWidth||reduced.matches||previous.src===current.src)return;
    const cover=previous.cloneNode();
    cover.alt='';cover.className='outgoing';cover.loading='eager';
    current.after(cover);
    current.loading='eager';
    current.decode().then(()=>{
      if(!cover.isConnected)return;
      cover.animate([{opacity:1},{opacity:0}],{duration,easing:'ease-out'}).finished.then(()=>cover.remove());
    }).catch(()=>cover.remove());
  }
  let activeMega=null,megaTimer,megaPointer=null;
  function closeMega(restore=false){
    clearTimeout(megaTimer);if(!activeMega)return;
    const trigger=$('.mega-trigger',activeMega);$('.mega-panel',activeMega).hidden=true;trigger.setAttribute('aria-expanded','false');activeMega=null;
    if(restore){const target=trigger.getClientRects().length?trigger:$('.menu-toggle');(target?.getClientRects().length?target:$('.brand'))?.focus({preventScroll:true});}
  }
  function openMega(group){
    if(!desktop.matches||activeMega===group)return;
    closeMega();window.HGP?.closeNavigation();activeMega=group;
    $('.mega-panel',group).hidden=false;$('.mega-trigger',group).setAttribute('aria-expanded','true');
  }
  for(const group of $$('[data-mega]')){
    const trigger=$('.mega-trigger',group);trigger.hidden=false;
    group.addEventListener('pointerenter',e=>{clearTimeout(megaTimer);if(hover.matches&&e.pointerType==='mouse')megaTimer=setTimeout(()=>openMega(group),160)});
    group.addEventListener('pointerleave',()=>{clearTimeout(megaTimer);if(!group.contains(document.activeElement))megaTimer=setTimeout(()=>closeMega(),200)});
    trigger.addEventListener('click',()=>{if(activeMega===group)closeMega();else openMega(group)});
    group.addEventListener('keydown',e=>{
      if(e.key==='Escape'&&activeMega===group){e.preventDefault();e.stopPropagation();closeMega(true);return;}
      if(['ArrowDown','ArrowUp','Home','End'].includes(e.key)){
        e.preventDefault();openMega(group);const links=$$('.mega-links a',group),index=links.indexOf(document.activeElement);
        const next=e.key==='Home'?0:e.key==='End'?links.length-1:e.key==='ArrowDown'?(index+1)%links.length:(index<=0?links.length:index)-1;links[next]?.focus();
      }
    });
    group.addEventListener('focusout',e=>{if(megaPointer!==group&&e.relatedTarget&&!group.contains(e.relatedTarget))closeMega()});
    const figure=$('[data-mega-image]',group);
    const preview=e=>{
      const link=e.target.closest('[data-mega-preview]');if(!link||link.contains(e.relatedTarget)||link.matches('.is-preview'))return;
      const template=$('[data-mega-template="'+link.dataset.megaPreview+'"]',group);if(!template)return;
      $('.is-preview',group)?.classList.remove('is-preview');
      link.classList.add('is-preview');
      const old=$('img.outgoing',figure)||$('img',figure);
      figure.replaceChildren(template.content.cloneNode(true));
      fadePhoto(old,$('img',figure));
    };
    group.addEventListener('pointerover',preview);group.addEventListener('focusin',preview);
  }
  document.addEventListener('pointerdown',e=>{megaPointer=e.target.closest('[data-mega]');if(activeMega&&!activeMega.contains(e.target))closeMega()},true);
  document.addEventListener('pointercancel',()=>megaPointer=null,true);
  document.addEventListener('click',()=>queueMicrotask(()=>megaPointer=null));
  document.addEventListener('keydown',e=>{if(e.key==='Escape'&&activeMega){e.preventDefault();closeMega(true)}if(e.key==='Tab')requestAnimationFrame(()=>{if(activeMega&&!activeMega.contains(document.activeElement))closeMega()})});
  desktop.addEventListener('change',()=>{if(activeMega)closeMega(true)});

  const sheet=$('#hotspot-sheet');let marker=null,popover=null,scene=null,pinned=false,restoringHotspot=false;
  function closeHotspot(restore=false){
    const origin=marker;
    if(popover){popover.hidden=true;if(scene?.isConnected)scene.append(popover);else popover.remove();}
    if(marker)marker.setAttribute('aria-expanded','false');
    marker=null;popover=null;scene=null;pinned=false;
    if(sheet.open)sheet.close();
    document.body.classList.toggle('scroll-locked',!!$('dialog[open]'));
    if(restore&&origin?.isConnected){restoringHotspot=true;origin.focus({preventScroll:true});restoringHotspot=false;}
  }
  function positionHotspot(){
    if(!marker||!popover||narrow.matches)return;
    const bounds=scene.getBoundingClientRect(),point=marker.getBoundingClientRect(),width=popover.offsetWidth,height=popover.offsetHeight;
    const minY=Math.max(12,$('.site-header').getBoundingClientRect().bottom+12-bounds.top),maxY=Math.min(bounds.height-height-12,innerHeight-12-bounds.top-height);
    const obstacles=$$('[data-hotspot]',scene).map(n=>n.getBoundingClientRect());
    const left=point.left-bounds.left,right=point.right-bounds.left,top=point.top-bounds.top,bottom=point.bottom-bounds.top;
    const choices=[[right+12,top-height-12],[left-width-12,top-height-12],[right+12,bottom+12],[left-width-12,bottom+12],[12,12],[bounds.width-width-12,12]].map(([x,y])=>({x:Math.max(12,Math.min(bounds.width-width-12,x)),y:Math.max(minY,Math.min(maxY,y))}));
    const clear=choices.find(({x,y})=>obstacles.every(r=>x+width+8<r.left-bounds.left||x-8>r.right-bounds.left||y+height+8<r.top-bounds.top||y-8>r.bottom-bounds.top))||choices[0];
    popover.style.left=clear.x+'px';popover.style.top=clear.y+'px';
  }
  function openHotspot(next,pin=false,focus=false){
    if(marker===next){pinned=pinned||pin;if(focus)$('a,button',popover)?.focus();return;}
    closeHotspot();marker=next;scene=marker.closest('[data-scene]');popover=$('.hotspot-popover',scene);pinned=pin;
    const template=document.getElementById('hotspot-'+marker.dataset.hotspot);
    popover.replaceChildren(template.content.cloneNode(true));popover.hidden=false;marker.setAttribute('aria-expanded','true');
    window.HGP?.syncSaved();
    if(narrow.matches){$('[data-hotspot-mount]',sheet).append(popover);sheet.showModal();document.body.classList.add('scroll-locked');$('[data-hotspot-close]',sheet).focus();}
    else{positionHotspot();if(focus)$('a,button',popover)?.focus();}
  }
  $('[data-hotspot-close]',sheet).addEventListener('click',()=>closeHotspot(true));
  sheet.addEventListener('cancel',e=>{e.preventDefault();closeHotspot(true)});
  sheet.addEventListener('close',()=>{if(!sheet.open&&marker)closeHotspot(true)});
  sheet.addEventListener('click',e=>{if(e.target===sheet){const r=sheet.getBoundingClientRect();if(e.clientY<r.top||e.clientX<r.left||e.clientX>r.right)closeHotspot(true)}});
  sheet.addEventListener('keydown',e=>{if(e.key!=='Tab')return;const nodes=$$('a[href],button',sheet).filter(n=>n.getClientRects().length);if(e.shiftKey&&document.activeElement===nodes[0]){e.preventDefault();nodes.at(-1)?.focus()}else if(!e.shiftKey&&document.activeElement===nodes.at(-1)){e.preventDefault();nodes[0]?.focus()}});
  document.addEventListener('pointerdown',e=>{if(marker&&!e.target.closest('[data-hotspot],.hotspot-popover,#hotspot-sheet'))closeHotspot()},true);
  document.addEventListener('focusin',e=>{if(marker&&!e.target.closest('[data-hotspot],.hotspot-popover,#hotspot-sheet'))closeHotspot()});
  document.addEventListener('keydown',e=>{if(e.key==='Escape'&&marker){e.preventDefault();closeHotspot(true)}});
  narrow.addEventListener('change',()=>{closeHotspot(true);configureMarkers()});
  addEventListener('resize',positionHotspot);
  function configureMarkers(){$$('[data-hotspot]').forEach(n=>{n.setAttribute('aria-controls',narrow.matches?'hotspot-sheet':'hotspot-popover-'+n.closest('[data-scene]').dataset.scene);if(narrow.matches)n.setAttribute('aria-haspopup','dialog');else n.removeAttribute('aria-haspopup')})}
  function setupViews(main,signal){
    const section=$('#chi-tiet',main),picker=$('.scene-picker',section);
    const buttons=$$('[data-room-view]',picker),title=$('h2',section),original=title.textContent;
    const first=$('[data-scene]',section);
    const views=new Map([[first.dataset.scene,first]]);
    let current=first;
    function viewFor(button){
      const id=button.dataset.roomView;
      if(!views.has(id)){
        const view=$('template[data-view="'+id+'"]',section).content.firstElementChild.cloneNode(true);
        const img=$('img',view);
        // Match the centred 3:2 cover crop without reading rendered dimensions.
        const ratio=Number(img.getAttribute('width'))/Number(img.getAttribute('height'))/1.5;
        for(const point of $$('[data-hotspot]',view)){
          point.hidden=false;
          for(const [key,scale] of [['--x',Math.max(1,ratio)],['--y',Math.max(1,1/ratio)]]){
            const coordinate=parseFloat(point.style.getPropertyValue(key));
            point.style.setProperty(key,50+(coordinate-50)*scale+'%');
          }
        }
        views.set(id,view);
      }
      return views.get(id);
    }
    function choose(button){
      const next=viewFor(button);
      if(next===current)return;
      closeHotspot();
      const previous=$('img.outgoing',current)||$('img',current);
      current.replaceWith(next);
      current=next;
      $('img.outgoing',next)?.remove();
      fadePhoto(previous,$('img',next));
      $('.p-heading a',section).setAttribute('href',button.dataset.url);
      buttons.forEach(b=>b.setAttribute('aria-pressed',String(b===button)));
    }
    function layout(){
      picker.hidden=!desktop.matches;
      if(!title.hasAttribute('data-custom-heading'))title.textContent=desktop.matches?'Khám phá từng không gian.':original;
      if(!desktop.matches)choose(buttons[0]);
      configureMarkers();
    }
    layout();
    desktop.addEventListener('change',layout,{signal});
    picker.addEventListener('click',e=>{
      const button=e.target.closest('[data-room-view]');
      if(button)choose(button);
    },{signal});
    function preload(e){
      const button=e.target.closest('[data-room-view]');
      if(button&&desktop.matches)$('img',viewFor(button)).loading='eager';
    }
    picker.addEventListener('pointerover',preload,{signal});
    picker.addEventListener('focusin',preload,{signal});
  }
  function setupWorkshop(section,signal){
    const clips=$$('[data-film]',section),tabs=$$('[data-clip]',section);
    const dialog=$('dialog',section),player=$('video',dialog);
    const preview=document.createElement('video');
    preview.muted=true;preview.loop=true;preview.playsInline=true;
    preview.preload='none';
    const toggle=document.createElement('button'),progress=document.createElement('progress');
    toggle.type='button';toggle.className='film-toggle';
    progress.max=1;progress.value=0;progress.setAttribute('aria-label','Tiến trình xem trước');
    function reflectPlayback(){
      toggle.textContent=preview.paused?'▶':'Ⅱ';
      toggle.setAttribute('aria-label',preview.paused?'Phát đoạn xem trước':'Tạm dừng đoạn xem trước');
    }
    toggle.addEventListener('click',()=>{
      if(preview.paused)preview.play().catch(()=>{});else preview.pause();
    },{signal});
    preview.addEventListener('timeupdate',()=>{progress.value=preview.currentTime/preview.duration||0},{signal});
    preview.setAttribute('aria-label','Xem trước quá trình thi công');
    const paused=new Set(),inView=new Set();
    let current=clips[0],visible=false,origin=null;
    function unload(video){
      video.pause();
      if(video.hasAttribute('src')){video.removeAttribute('src');video.load()}
    }
    function sync(){
      if(!visible||document.hidden||dialog.open||!current.dataset.preview){
        preview.pause();
        if(document.hidden)player.pause();
        return;
      }
      if(!preview.isConnected){
        preview.poster=$('.film-cover img',current).src;
        preview.src=current.dataset.preview;
        $('.film-stage',current).append(preview,toggle,progress);
        reflectPlayback();
      }
      if(!paused.has(current)&&!reduced.matches)preview.play().catch(()=>{});
    }
    preview.addEventListener('pause',()=>{
      reflectPlayback();
      if(preview.paused&&preview.isConnected&&visible&&!document.hidden&&!dialog.open)paused.add(current);
    },{signal});
    preview.addEventListener('play',()=>{
      reflectPlayback();
      if(!visible||document.hidden||dialog.open)preview.pause();
      else paused.delete(current);
    },{signal});
    function clearPreview(){
      toggle.remove();progress.remove();preview.remove();unload(preview);
    }
    preview.addEventListener('error',()=>{current.dataset.preview='';clearPreview()},{signal});
    function select(index){
      const next=clips[index];
      if(next!==current){
        const old=$('.film-cover img',current);
        clearPreview();
        current.dataset.selected='false';
        current=next;current.dataset.selected='true';
        visible=inView.has(current);
        $('.outgoing',current)?.remove();
        if(!desktop.matches)fadePhoto(old,$('.film-cover img',current),300);
        if(!reduced.matches)$('.film-copy',current).animate([{opacity:.25},{opacity:1}],{duration:300});
      }
      tabs.forEach((tab,i)=>tab.setAttribute('aria-pressed',String(i===index)));
      sync();
    }
    tabs.forEach(tab=>tab.setAttribute('role','button'));
    select(0);
    section.addEventListener('click',event=>{
      const tab=event.target.closest('[data-clip]');
      if(tab){event.preventDefault();select(Number(tab.dataset.clip));tab.focus({preventScroll:true});return}
      const trigger=event.target.closest('[data-watch]');
      if(!trigger)return;
      const clip=trigger.closest('[data-film]');
      if(!clip.dataset.full)return;
      event.preventDefault();origin=trigger;
      if(clip!==current)select(clips.indexOf(clip));
      $('h3',dialog).textContent=$('h3',current).textContent;
      dialog.showModal();document.body.classList.add('scroll-locked');sync();
      player.src=current.dataset.full;player.play().catch(()=>{});
    },{signal});
    section.addEventListener('keydown',e=>{
      const tab=e.target.closest('[data-clip]');
      if(!tab||![' ','ArrowLeft','ArrowRight','Home','End'].includes(e.key))return;
      e.preventDefault();
      const step=e.key==='ArrowLeft'?-1:e.key==='ArrowRight'?1:0;
      const index=e.key==='Home'?0:e.key==='End'?tabs.length-1:(tabs.indexOf(tab)+step+tabs.length)%tabs.length;
      select(index);tabs[index].focus({preventScroll:true});
    },{signal});
    dialog.addEventListener('click',e=>{
      if(e.target===dialog||e.target.closest('button'))dialog.close();
    },{signal});
    dialog.addEventListener('close',()=>{
      unload(player);document.body.classList.toggle('scroll-locked',!!$('dialog[open]'));
      origin?.focus({preventScroll:true});origin=null;sync();
    },{signal});
    document.addEventListener('visibilitychange',sync,{signal});
    reduced.addEventListener('change',()=>reduced.matches?preview.pause():sync(),{signal});
    const observer=new IntersectionObserver(entries=>{
      for(const entry of entries){
        const clip=entry.target.closest('[data-film]');
        if(entry.isIntersecting)inView.add(clip);else inView.delete(clip);
      }
      visible=inView.has(current);
      sync();
    });
    clips.forEach(clip=>observer.observe($('.film-stage',clip)));
    signal.addEventListener('abort',()=>{
      observer.disconnect();unload(preview);unload(player);
      if(dialog.open)dialog.close();
      document.body.classList.toggle('scroll-locked',!!$('dialog[open]'));
    },{once:true});
  }
  function setupEvidence(main,signal){
    const workshop=$('.workshop',main);
    if(workshop)setupWorkshop(workshop,signal);
    const range=$('.compare-stage input',main);
    range?.addEventListener('input',()=>{
      range.parentElement.style.setProperty('--split',range.value+'%');
      range.setAttribute('aria-valuetext',range.value+'% trước thi công');
    },{signal});
    const voices=$('.client-voices',main);
    voices?.addEventListener('click',e=>{
      const arrow=e.target.closest('[data-quote]');if(!arrow)return;
      const entries=$$('figure',voices),i=entries.findIndex(n=>!n.hidden);
      entries[i].hidden=true;
      const next=entries[(i+Number(arrow.dataset.quote)+entries.length)%entries.length];
      next.hidden=false;
      if(!reduced.matches)next.animate([{opacity:0},{opacity:1}],{duration:260});
    },{signal});
  }
  let mounted=null,controller=null,observer=null;
  function mount(){
    const main=$('main');if(main===mounted)return;
    controller?.abort();observer?.disconnect();closeHotspot();closeMega();mounted=main;
    const home=document.body.dataset.page==='home';
    if(!home&&!$('.workshop',main))return;
    controller=new AbortController();const signal=controller.signal;
    setupEvidence(main,signal);
    if(!home)return;
    $$('[data-hotspot]',main).forEach(n=>n.hidden=false);$$('.hotspot-fallback',main).forEach(n=>n.hidden=true);
    if($('#chi-tiet',main))setupViews(main,signal);
    main.addEventListener('click',e=>{
      const next=e.target.closest('[data-hotspot]');if(next){if(marker===next&&pinned)closeHotspot(true);else openHotspot(next,true,e.detail===0);}
      const choice=e.target.closest('[data-material]');if(choice){e.preventDefault();selectMaterial(choice,true);}
    },{signal});
    main.addEventListener('pointerover',e=>{const next=e.target.closest('[data-hotspot]');if(next&&!next.contains(e.relatedTarget)&&!desktop.matches&&!narrow.matches&&e.pointerType==='mouse')openHotspot(next)},{signal});
    main.addEventListener('focusin',e=>{const next=e.target.closest('[data-hotspot]');if(next&&!narrow.matches&&!restoringHotspot&&(!desktop.matches||next.matches(':focus-visible')))openHotspot(next)},{signal});
    main.addEventListener('keydown',e=>{
      const choice=e.target.closest('[data-material]');if(choice&&[' ','ArrowRight','ArrowLeft','Home','End'].includes(e.key)){
        e.preventDefault();const choices=$$('[data-material]',main),i=choices.indexOf(choice),index=e.key==='Home'?0:e.key==='End'?choices.length-1:e.key==='ArrowLeft'?(i+choices.length-1)%choices.length:e.key==='ArrowRight'?(i+1)%choices.length:i;
        selectMaterial(choices[index],true);choices[index].focus();
      }
      if(e.key==='ArrowDown'&&e.target.matches('[data-hotspot]')){e.preventDefault();openHotspot(e.target,true,true)}
    },{signal});
    function selectMaterial(choice,animate=false){
      if(!choice)return;
      const id=choice.dataset.material;
      $$('[data-material]',main).forEach(n=>{n.setAttribute('role','button');n.setAttribute('aria-pressed',String(n===choice))});
      $$('[data-material-panel]',main).forEach(panel=>{panel.hidden=panel.dataset.materialPanel!==id;panel.classList.toggle('is-changing',animate&&!panel.hidden)});
      if(animate)choice.focus({preventScroll:true});
    }
    selectMaterial($('[data-material]',main));
    $$('.workflow-step',main).forEach(step=>step.addEventListener('toggle',()=>{if(step.open)$$('.workflow-step',main).forEach(other=>{if(other!==step)other.open=false})},{signal}));
    if('IntersectionObserver' in window&&!matchMedia('(prefers-reduced-motion:reduce)').matches){
      observer=new IntersectionObserver(entries=>entries.forEach(entry=>{if(entry.isIntersecting){entry.target.classList.add('p-revealed');observer.unobserve(entry.target)}}),{threshold:.12});
      $$('.p-heading,.story-image',main).forEach(n=>observer.observe(n));
    }
  }
  document.addEventListener('hgp:mount',mount);
  const closeNavigation=window.HGP.closeNavigation;
  window.HGP.closeNavigation=()=>{closeMega();closeHotspot();closeNavigation()};
  mount();
})();
