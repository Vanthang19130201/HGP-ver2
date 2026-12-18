const fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict');process.env.PLAYWRIGHT_BROWSERS_PATH=path.resolve('.browser-check/webkit');
const {chromium,webkit,firefox}=require('../.browser-check/qa/node_modules/playwright');const out=process.env.HGP_QA_DIR||'tests/premium-home',checks=[],errors=[];
(async()=>{try{for(const engine of ['Chrome','WebKit','Firefox']){
 const b=await(engine==='Chrome'?chromium.launch({executablePath:'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe'}):engine==='WebKit'?webkit.launch():firefox.launch());try{
  const p=await b.newPage({viewport:{width:1440,height:900},reducedMotion:'no-preference'});p.on('pageerror',e=>errors.push({engine,error:e.message}));const ok=(name,v)=>{assert.ok(v,engine+': '+name);checks.push({engine,name,passed:true});console.log(engine+': '+name)};
  await p.goto('http://localhost:8080/');await p.evaluate(()=>document.fonts.ready);await p.locator('.nav-parent[href="mau-noi-that/"]').hover();await p.locator('#mega-catalog').waitFor({state:'visible'});ok('fine pointer hover opens catalog',true);
  await p.locator('#mega-catalog [data-mega-preview=item5]').hover();ok('hover preview follows category',await p.locator('#mega-catalog [data-mega-image] figcaption').textContent().then(s=>s.includes('Tủ áo kịch trần')));
  await p.locator('#mega-catalog .p-label').first().click();ok('internal panel label preserves disclosure',await p.locator('#mega-catalog').isVisible());await p.keyboard.press('Escape');ok('Escape works after pointer leaves focus on padding',await p.locator('#mega-catalog').isHidden()&&await p.locator('#mega-trigger-catalog').evaluate(n=>n===document.activeElement));
  await p.mouse.click(20,700);await p.locator('.nav-parent[href="dich-vu/"]').hover();await p.locator('#mega-services').waitFor({state:'visible'});await p.mouse.move(20,700);await p.locator('#mega-services').waitFor({state:'hidden'});ok('pointer leave closes service preview after grace period',true);
  const more=p.locator('#more-trigger-desktop'),panel=p.locator('#more-panel-desktop');
  await more.hover();await panel.waitFor({state:'visible',timeout:3000});
  const box=await more.boundingBox();
  await p.mouse.move(box.x+box.width/2,box.y+box.height+6);
  await p.waitForTimeout(350);
  ok('More stays open across the gap',await more.getAttribute('aria-expanded')==='true');
  await panel.locator('.more-item').first().hover();
  if(engine==='Chrome')await p.screenshot({path:out+'/more-hover.png',clip:{x:0,y:0,width:1440,height:520}});
  await p.mouse.move(20,700);await panel.waitFor({state:'hidden',timeout:3000});
  ok('More closes after leaving the panel',true);
  const initial=await p.evaluate(()=>({height:document.querySelector('header').getBoundingClientRect().height,top:document.querySelector('main').offsetTop}));await p.evaluate(()=>scrollTo(0,600));await p.waitForFunction(()=>document.querySelector('header').classList.contains('scrolled'));await p.waitForFunction(h=>document.querySelector('header').getBoundingClientRect().height<=h-10,initial.height);ok('scroll compacts header without moving main',await p.evaluate(t=>document.querySelector('main').offsetTop===t,initial.top));
  await p.locator('footer').scrollIntoViewIfNeeded();await p.locator('.footer-room-links>summary').click();ok('footer room links expand with actual catalog filters',await p.locator('.footer-room-links>a:visible').count()===3);
  await p.locator('#mega-trigger-catalog').focus();await p.keyboard.press('ArrowDown');await p.setViewportSize({width:390,height:844});await p.locator('#mega-catalog').waitFor({state:'hidden'});await p.waitForFunction(()=>document.activeElement===document.querySelector('.menu-toggle'),null,{timeout:5000});ok('resize restores focus to the visible mobile menu',true);
  if(engine==='Chrome'){
   await p.setViewportSize({width:390,height:844});await p.goto('http://localhost:8080/');await p.evaluate(()=>document.fonts.ready);const cdp=await p.context().newCDPSession(p);await cdp.send('Emulation.setTouchEmulationEnabled',{enabled:true});
   const r=await p.locator('#hero-image').boundingBox();const start={x:r.x+r.width*.8,y:r.y+r.height*.5};
   await cdp.send('Input.dispatchTouchEvent',{type:'touchStart',touchPoints:[{...start,id:1}]});for(let i=1;i<=6;i++)await cdp.send('Input.dispatchTouchEvent',{type:'touchMove',touchPoints:[{x:start.x-i*28,y:start.y,id:1}]});await cdp.send('Input.dispatchTouchEvent',{type:'touchEnd',touchPoints:[]});await p.waitForFunction(()=>document.querySelector('#slide-count').textContent==='02 / 03');ok('real emulated touch swipe changes Hero slide',true);
   await p.locator('[data-prev]').click();await p.waitForFunction(()=>document.querySelector('#slide-count').textContent==='01 / 03');for(let i=0;i<3;i++)await p.locator('[data-next]').click();await p.waitForFunction(()=>document.querySelector('#slide-count').textContent==='01 / 03'&&!document.querySelector('#hero').hasAttribute('aria-busy'));ok('rapid navigation keeps latest slide and at most one fade layer',await p.locator('.hero-fade').count()<=1);
   await p.emulateMedia({reducedMotion:'reduce'});await p.locator('[data-next]').click();await p.waitForFunction(()=>document.querySelector('#slide-count').textContent==='02 / 03');ok('reduced motion removes the fade layer',await p.locator('.hero-fade').count()===0);
   await cdp.detach();
  }
 }finally{await b.close()}
}assert.deepEqual(errors,[]);}finally{fs.writeFileSync(out+'/pointer-results.json',JSON.stringify({checks,errors,limits:'Touch drag uses Chrome DevTools emulation; no physical iOS swipe claim.'},null,2))}})().catch(e=>{console.error(e);process.exitCode=1});
