const fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict');
process.env.PLAYWRIGHT_BROWSERS_PATH=path.resolve('.browser-check/webkit');
const {chromium,webkit,firefox}=require('../.browser-check/qa/node_modules/playwright');
const out=process.env.HGP_QA_DIR||'tests/premium-home',checks=[],errors=[];
(async()=>{fs.mkdirSync(out+'/after',{recursive:true});try{for(const engine of ['Chrome','WebKit','Firefox']){
 const b=await(engine==='Chrome'?chromium.launch({executablePath:'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe'}):engine==='WebKit'?webkit.launch():firefox.launch());
 try{
  const c=await b.newContext({viewport:{width:1440,height:900},reducedMotion:'reduce',hasTouch:true}),p=await c.newPage();p.on('pageerror',e=>errors.push({engine,error:e.message}));p.on('response',r=>{if(r.status()>=400)errors.push({engine,status:r.status(),url:r.url()})});
  const ok=(name,v)=>{assert.ok(v,engine+': '+name);checks.push({engine,name,passed:true});console.log(engine+': '+name)};
  const go=async r=>{await p.goto('http://localhost:8080/'+r);await p.evaluate(()=>document.fonts.ready)};
  const shot=async name=>{await p.screenshot({path:out+'/after/'+engine.toLowerCase()+'-'+name+'.jpg',type:'jpeg',quality:82})};
  await go('');await p.locator('#mega-trigger-catalog').focus();await p.keyboard.press('ArrowDown');
  ok('keyboard opens room/material mega menu',await p.locator('#mega-catalog').isVisible()&&await p.locator('#mega-catalog .mega-links a').count()===6);
  await p.locator('#mega-catalog [data-mega-preview=item4]').focus();
  ok('focused category changes preview from real data',await p.locator('#mega-catalog [data-mega-image] figcaption').textContent().then(t=>t.includes('Tủ bếp gỗ sồi')));
  const menu=await p.locator('#mega-catalog').boundingBox();ok('mega menu fits viewport',menu.x>=0&&menu.x+menu.width<=1440&&menu.y+menu.height<=900);
  await shot('mega-catalog');await p.keyboard.press('Escape');ok('Escape restores mega trigger focus',await p.locator('#mega-trigger-catalog').evaluate(n=>n===document.activeElement&&n.getAttribute('aria-expanded')==='false'));
  await p.locator('#mega-trigger-services').click();await p.locator('#mega-services .mega-links a').last().focus();ok('all five actual services available',await p.locator('#mega-services .mega-links a').count()===5);await p.mouse.click(20,600);ok('outside click closes mega menu',await p.locator('#mega-services').isHidden());
  await p.locator('#hero').focus();await p.keyboard.press('ArrowRight');await p.waitForFunction(()=>document.querySelector('#slide-count').textContent==='02 / 03');ok('carousel keyboard updates count',await p.locator('#slide-count').textContent()==='02 / 03');
  await p.locator('[data-next]').click();await p.waitForFunction(()=>document.querySelector('#slide-count').textContent==='03 / 03');await p.locator('#hero').focus();await p.keyboard.press('ArrowRight');await p.waitForFunction(()=>document.querySelector('#slide-count').textContent==='01 / 03');
  const hs=p.locator('[data-hotspot]').first();await hs.scrollIntoViewIfNeeded();await p.locator('[data-room-view]').last().focus();await p.keyboard.press('Tab');ok('hotspot opens on keyboard focus',await p.locator('.hotspot-popover:visible').count()===1);
  await p.keyboard.press('ArrowDown');ok('hotspot links reachable by keyboard',await p.locator('.hotspot-popover a').first().evaluate(n=>n===document.activeElement));
  await p.keyboard.press('Escape');ok('Escape closes without focus reopening hotspot',await p.locator('.hotspot-popover:visible').count()===0&&await hs.evaluate(n=>n===document.activeElement));
  await hs.hover();ok('mouse hover shows the name only',await hs.locator('small').isVisible()&&await p.locator('.hotspot-popover:visible').count()===0);
  await hs.click();await p.locator('[data-hotspot]').nth(1).click();ok('second hotspot replaces first',await p.locator('[data-hotspot][aria-expanded=true]').count()===1&&(await p.locator('.hotspot-popover:visible').textContent()).includes('Mẫu tương tự'));
  const pop=await p.locator('.hotspot-popover:visible').boundingBox();ok('popover remains inside desktop viewport',pop.x>=0&&pop.y>=0&&pop.x+pop.width<=1440&&pop.y+pop.height<=900);await shot('hotspot');
  await p.locator('.hotspot-popover:visible [data-save]').click();ok('hotspot uses existing bookmark store',await p.locator('.hotspot-popover:visible [data-save]').getAttribute('aria-pressed')==='true');
  await p.keyboard.press('Escape');await p.locator('[data-material=wood1]').click();ok('material switches image description and real catalog CTA',await p.locator('[data-material-panel]:visible').count()===1&&await p.locator('#material-wood1 a').getAttribute('href')==='mau-noi-that/?wood=wood1');
  await p.keyboard.press('ArrowRight');ok('material keyboard moves selection',await p.locator('[data-material=wood2]').getAttribute('aria-pressed')==='true');await shot('materials');
  await p.locator('.workflow-step').nth(2).locator('summary').click();await p.waitForFunction(()=>document.querySelectorAll('.workflow-step[open]').length===1);ok('workflow uses six sourced steps and one open panel',await p.locator('.workflow-step').count()===6&&await p.locator('.workflow-step').nth(2).evaluate(n=>n.open));
  await p.locator('.project-thumbnails [data-photo="2"]').click();await p.waitForFunction(()=>document.querySelector('#photo-viewer').open);ok('project thumbnail opens correct fullscreen photo',(await p.locator('[data-photo-caption]').textContent()).startsWith('3 / 4'));await p.locator('[data-viewer-close]').click();await p.waitForFunction(()=>!new URL(location.href).searchParams.has('photo'));
  await p.locator('.consult-choices a').nth(1).click();await p.waitForFunction(()=>document.body.dataset.page==='scope');ok('smart consultation maps service and scope',await p.locator('[name=service][value=s3]').isChecked()&&await p.locator('[name=scope][value=all]').isChecked());
  await p.goBack();await p.waitForFunction(()=>document.body.dataset.page==='home');await p.locator('[data-material=wood1]').click();ok('home interactions survive Back and remount',await p.locator('#material-wood1').isVisible());
  for(const width of [320,360,390,430,768,1024,1280,1440,1920]){
   await p.setViewportSize({width,height:844});await go('');
   ok('responsive header and home '+width,await p.evaluate(()=>{const brand=document.querySelector('.brand').getBoundingClientRect(),tools=document.querySelector('.header-tools').getBoundingClientRect(),nav=document.querySelector('#navigation').getBoundingClientRect();return document.documentElement.scrollWidth<=innerWidth&&brand.right<tools.left&&(!nav.width||(brand.right<=nav.left&&nav.right<=tools.left))}));
   if(width<=430){
    await p.locator('.menu-toggle').tap();await p.locator('.drawer-category').first().locator('summary').tap();ok('mobile accordion shows six filter links '+width,await p.locator('.drawer-category').first().locator('.drawer-category-links a:visible').count()===7);await p.locator('.drawer-category-links a[href*="room=room1"]').tap();await p.waitForFunction(()=>document.body.dataset.page==='catalog');ok('mobile category routes to matching filter '+width,new URL(p.url()).searchParams.get('room')==='room1');
    await go('');await p.locator('[data-hotspot]').first().scrollIntoViewIfNeeded();await p.locator('[data-hotspot]').first().tap();ok('mobile hotspot opens bottom sheet '+width,await p.locator('#hotspot-sheet').evaluate(n=>n.open)&&await p.locator('.hotspot-popover:visible').count()===1);await shot('hotspot-'+width);
    await p.keyboard.press('Escape');ok('mobile hotspot closes and restores exact trigger '+width,await p.locator('[data-hotspot]').first().evaluate(n=>n===document.activeElement));
    const positions=await p.evaluate(()=>{const scene=document.querySelector('.hotspot-scene').getBoundingClientRect();return [...document.querySelectorAll('[data-hotspot]')].every(n=>{const r=n.getBoundingClientRect();const x=parseFloat(n.style.getPropertyValue('--x'))/100,y=parseFloat(n.style.getPropertyValue('--y'))/100;return Math.abs(r.left+r.width/2-scene.left-scene.width*x)<2&&Math.abs(r.top+r.height/2-scene.top-scene.height*y)<2&&r.width>=44&&r.height>=44})});ok('hotspot coordinates and 44px targets stay accurate '+width,positions);
   }
  }
  for(const [width,height] of [[1366,650],[1280,540],[844,390],[390,700]]){
   await p.setViewportSize({width,height});await go('');
   const layout=await p.evaluate(()=>{
    const rect=s=>document.querySelector(s).getBoundingClientRect();
    const [a,b]=Array.from(document.querySelectorAll('#project-grid img'),img=>img.getBoundingClientRect());
    const controls=rect('.hero-bottom'),copy=rect('.hero-copy');
    return {
     visible:controls.bottom<=innerHeight+1&&copy.bottom<=controls.top+1&&copy.top>=rect('.site-header').bottom,
     aligned:Math.abs(a.top-b.top)<1&&Math.abs(a.width-b.width)<1&&Math.abs(a.height-b.height)<1,
     bold:getComputedStyle(document.querySelector('.brand-wordmark strong')).fontWeight==='700',
     rounded:[...document.querySelectorAll('.consult-choices a')].every(a=>parseFloat(getComputedStyle(a).borderRadius)>0)
    };
   });
   for(const [name,result] of Object.entries(layout))ok('home '+name+' '+width+'x'+height,result);
   await p.locator('#article-grid').scrollIntoViewIfNeeded();
   await p.waitForFunction(()=>[...document.querySelectorAll('#article-grid img')].every(img=>img.complete&&img.naturalWidth>0));
   ok('journal shows full photos '+width,await p.locator('#article-grid img').evaluateAll(imgs=>{
    return imgs.length===3&&imgs.every(img=>Math.abs(img.height-img.width*img.naturalHeight/img.naturalWidth)<2);
   }));
  }
  await p.setViewportSize({width:844,height:390});await go('');await p.locator('.menu-toggle').tap();await p.locator('.drawer-category').nth(1).locator('summary').tap();await p.locator('.drawer-category-links a[href*="noi-that-theo-yeu-cau"]').scrollIntoViewIfNeeded();ok('short-height drawer services remain reachable',await p.locator('.drawer-category-links a[href*="noi-that-theo-yeu-cau"]').isVisible());await p.keyboard.press('Escape');
  const noJS=await b.newPage({javaScriptEnabled:false,viewport:{width:390,height:844}});await noJS.goto('http://localhost:8080/');ok('no-JS hotspot fallback and material links remain real',await noJS.locator('.hotspot-fallback a:visible').count()===3&&await noJS.locator('[data-material-panel]:visible').count()===3);ok('no-JS has no dead hotspot markers',await noJS.locator('[data-hotspot]:visible').count()===0);await noJS.close();
 }finally{await b.close()}
}assert.deepEqual(errors,[]);}finally{fs.writeFileSync(out+'/interaction-results.json',JSON.stringify({checks,errors,limits:'Windows browser engines with touch emulation, not physical mobile/iOS or OS app verification.'},null,2))}})().catch(e=>{console.error(e);process.exitCode=1});
