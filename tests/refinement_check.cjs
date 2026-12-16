const fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict');
(async()=>{const b=await require('./cdp.cjs')();const checks=[];const record=(name,value)=>{checks.push({name,passed:!!value});console.log(name+': '+value);assert.ok(value,name);};const E=b.evaluate;try{
 for(const w of [320,360,375,390,430,768,820,1024,1280,1440,1920]){
  await b.viewport(w);await b.load();
  const r=await E(`({width:innerWidth,overflow:document.documentElement.scrollWidth>innerWidth,images:[...document.images].filter(i=>!i.naturalWidth).map(i=>i.src),contact:!!document.querySelector('.footer-contact').getClientRects().length,features:[...document.querySelectorAll('.header-tools button:not(.menu-toggle)')].every(e=>e.getClientRects().length>0)})`);
  record('responsive '+w,!r.overflow&&!r.images.length&&r.contact&&r.features);
  await b.shot(w+'.png',w);
 }
 await b.viewport(390);await b.load();await E('localStorage.clear();location.reload()');await b.delay(400);
 record('initial collection',await E("document.querySelectorAll('.sample-card').length===3"));
 record('filter count',await E("document.querySelector('[data-filter=kitchen]').click();[...document.querySelectorAll('.sample-card')].filter(c=>!c.hidden).length===1&&document.querySelector('#collection-count').textContent.includes('1 mẫu')"));
 await E("document.querySelector('[data-filter=all]').click();document.querySelector('[data-save=living]').click()");
 record('saved id only',await E("localStorage.getItem('hgp.savedSamples.v1')==='[\"living\"]'&&document.querySelector('.saved-count').textContent==='1'"));
 await b.load();record('saved survives refresh',await E("document.querySelector('[data-save=living]').getAttribute('aria-pressed')==='true'&&document.querySelector('.saved-count').textContent==='1'"));
 await E("document.querySelector('[data-info=saved]').click();document.querySelector('.result-open').click()");
 record('detail and back',await E("document.querySelector('#dialog-title').textContent==='Tủ trang trí liền vách'&&!document.querySelector('.dialog-back').hidden"));
 await E("document.querySelector('.dialog-back').click();document.querySelector('[data-save=living]').click()");
 record('saved empty state',await E("document.querySelector('#dialog-body').textContent.includes('Bạn chưa lưu mẫu nào')&&localStorage.getItem('hgp.savedSamples.v1')==='[]'"));
 await E("document.querySelector('#info-dialog').close()");await b.delay(50);
 record('external focus restoration',await E("document.activeElement.matches('[data-info=saved]')"));
 await E("document.querySelector('[data-info=search]').click()");
 for(const [term,expected] of [['phong khach',1],['phòng khách',1],['go oc cho',2],['gỗ óc chó',2],['Đ',0],['<img src=x onerror=alert(1)>',0]]){
  const n=await E(`(()=>{const i=document.querySelector('#sample-search');i.value=${JSON.stringify(term)};i.dispatchEvent(new Event('input',{bubbles:true}));return document.querySelectorAll('.result-open').length})()`);
  record('search '+term,n===expected);
 }
 await E("document.querySelector('#sample-search').value='phong bep';document.querySelector('#sample-search').dispatchEvent(new Event('input',{bubbles:true}));document.querySelector('#sample-search').focus()");
 await b.call('Input.dispatchKeyEvent',{type:'keyDown',key:'Enter',code:'Enter',windowsVirtualKeyCode:13});await b.call('Input.dispatchKeyEvent',{type:'keyUp',key:'Enter',code:'Enter',windowsVirtualKeyCode:13});
 record('search Enter',await E("document.querySelector('#dialog-title').textContent==='Tủ bếp gỗ sồi sáng màu'"));
 await E("document.querySelector('#info-dialog').close();document.querySelector('[data-project=apartment]').click()");
 record('correct project',await E("document.querySelector('#dialog-title').textContent==='Căn hộ · Bếp và phòng ngủ'&&document.querySelector('#dialog-body').textContent.includes('chưa phải hồ sơ')"));
 await E("document.querySelector('#info-dialog').close();document.querySelector('[data-select-categories]').click()");
 await E("document.querySelector('#category-0').click();document.querySelector('#category-1').click();[...document.querySelectorAll('#dialog-body button')].find(b=>b.textContent==='Tiếp tục tư vấn').click()");
 record('multiple categories to form',await E("document.querySelector('#service').value==='Phòng ngủ, Phòng bếp'"));
 await E("document.querySelector('#fullname').value='  ';document.querySelector('#phone').value='.........';document.querySelector('#service').value=' ';document.querySelector('#consult-form').requestSubmit()");
 record('inline Vietnamese validation',await E("document.querySelectorAll('[aria-invalid=true]').length===3&&document.activeElement.id==='fullname'"));
 await E("document.querySelector('#fullname').value='QA User';document.querySelector('#phone').value='+84 977 931 899';document.querySelector('#service').value='Phòng ngủ';document.querySelector('#consult-form').requestSubmit()");
 record('truthful local validation',await E("!document.querySelector('#form-status').hidden&&document.querySelector('#form-status').textContent.includes('Chưa gửi')"));
 record('no personal persistence',await E("!JSON.stringify({...localStorage}).includes('QA User')&&!JSON.stringify({...localStorage}).includes('977')"));
 await E("document.querySelector('.dialog-back').click()");record('selection retained on back',await E("document.querySelectorAll('.category-options input:checked').length===2"));
 await E("[...document.querySelectorAll('#dialog-body button')].find(b=>b.textContent==='Bỏ chọn tất cả').click()");record('selection clear',await E("document.querySelectorAll('.category-options input:checked').length===0"));
 await E("document.querySelector('#info-dialog').close();document.querySelector('.menu-toggle').click()");
 record('drawer modal lock',await E("document.querySelector('#mobile-drawer').open&&document.body.classList.contains('scroll-locked')&&document.querySelector('#mobile-drawer').contains(document.activeElement)"));
 await b.call('Input.dispatchKeyEvent',{type:'keyDown',key:'Escape',code:'Escape',windowsVirtualKeyCode:27});await b.delay(50);
 record('drawer Escape',await E("!document.querySelector('#mobile-drawer').open&&!document.body.classList.contains('scroll-locked')&&document.activeElement.matches('.menu-toggle')"));
 await E("document.querySelector('.menu-toggle').click()");await b.viewport(1440);await b.delay(80);record('resize closes drawer',await E("!document.querySelector('#mobile-drawer').open&&!document.body.classList.contains('scroll-locked')"));
 await E("document.querySelector('#more-trigger-desktop').click()");record('dropdown opens',await E("document.querySelector('#more-trigger-desktop').getAttribute('aria-expanded')==='true'"));await E("document.querySelector('h1').click()");record('dropdown outside close',await E("document.querySelector('#more-trigger-desktop').getAttribute('aria-expanded')==='false'"));
 await b.load('http://localhost:8080/#du-an');await b.delay(80);record('direct hash offset',await E("document.querySelector('#du-an').getBoundingClientRect().top>=88&&document.querySelector('#du-an').getBoundingClientRect().top<160"));
 await E("document.querySelector('#navigation a[href=\"#mau-noi-that\"]').click()");await b.delay(650);await E('history.back()');await b.delay(250);record('hash back',await E("location.hash==='#du-an'"));await E('history.forward()');await b.delay(250);record('hash forward',await E("location.hash==='#mau-noi-that'"));
 await E("document.querySelector('[data-next]').click()");await b.delay(150);record('carousel next',await E("document.querySelector('#slide-count').textContent==='02 / 03'"));
 await E("(()=>{const i=document.querySelector('#hero-image');i.dispatchEvent(new TouchEvent('touchstart',{changedTouches:[new Touch({identifier:1,target:i,clientX:220,clientY:100})]}));i.dispatchEvent(new TouchEvent('touchend',{changedTouches:[new Touch({identifier:1,target:i,clientX:50,clientY:105})]}))})()");await b.delay(150);record('horizontal swipe',await E("document.querySelector('#slide-count').textContent==='03 / 03'"));
 for(const [name,w,h,scale] of [['zoom125',1152,720,1.25],['zoom200',720,450,2],['landscape',844,390,1]]){await b.viewport(w,h,scale);await b.load();record(name,await E('document.documentElement.scrollWidth<=innerWidth'));await b.shot(name+'.png',w);}
 await b.viewport(390);await b.load();await E("localStorage.setItem('hgp.savedSamples.v1','corrupt')");await b.load();record('corrupt storage recovery',await E("document.querySelectorAll('.sample-card').length===3&&document.querySelector('.saved-count').hidden"));
 const blocked=await b.call('Page.addScriptToEvaluateOnNewDocument',{source:"Object.defineProperty(window,'localStorage',{get(){throw new Error('Storage blocked for QA')}})"});
 await b.load();await E("document.querySelector('[data-save=living]').click();document.querySelector('[data-info=saved]').click()");record('blocked storage graceful fallback',await E("document.querySelector('.storage-note').textContent.includes('phiên xem')&&document.querySelectorAll('.result-open').length===1"));
 await b.call('Page.removeScriptToEvaluateOnNewDocument',{identifier:blocked.identifier});
 await b.load();await b.call('Emulation.setEmulatedMedia',{features:[{name:'prefers-reduced-motion',value:'reduce'}]});record('reduced motion',await E("getComputedStyle(document.documentElement).scrollBehavior==='auto'"));
 record('no JavaScript errors',!b.errors.length);
 fs.writeFileSync(path.join(b.root,'tests/refinement/results.json'),JSON.stringify({checks,errors:b.errors,zoomNote:'125%/200% equivalent CSS viewport and device scale emulation; browser toolbar zoom not exercised.'},null,2));
 }finally{await b.close();}})().catch(e=>{console.error(e);process.exitCode=1;});
