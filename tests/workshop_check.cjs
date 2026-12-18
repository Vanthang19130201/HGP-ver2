const assert=require('node:assert/strict'),fs=require('node:fs'),path=require('node:path');
process.env.PLAYWRIGHT_BROWSERS_PATH=path.resolve('.browser-check/webkit');
const {chromium,webkit}=require('../.browser-check/qa/node_modules/playwright');
const out=process.env.HGP_QA_DIR||'tests/workshop',clips=require('../site/assets/data/homepage.json').workshopVideos.items;
const base='http://localhost:8080/';
fs.mkdirSync(out,{recursive:true});
(async()=>{
 for(const engine of ['chrome','webkit']){
  const b=await(engine==='chrome'?chromium.launch({executablePath:'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe'}):webkit.launch());
  try{
   const p=await b.newPage(),errors=[];
   p.setDefaultTimeout(6000);
   p.on('pageerror',e=>errors.push(e.message));
   p.on('console',m=>{if(m.type()==='error')errors.push(m.text())});
   p.on('response',r=>{if(r.status()>=400)errors.push(r.url())});
   const el=s=>p.locator(s),section=el('.workshop');
   for(const [width,height] of [[1121,800],[1280,720],[1366,768],[1440,900],[1536,864],[1920,1080],[390,844],[768,1024]]){
    await p.setViewportSize({width,height});await p.goto(base);await p.evaluate(()=>document.fonts.ready);
    assert.equal(await el('iframe,.comparison,.client-voices,video[src]').count(),0);
    assert.equal(await el('#after-sales>a').count(),4);
    assert(await p.evaluate(()=>document.documentElement.scrollWidth<=document.documentElement.clientWidth));
    await section.evaluate(n=>scrollBy({top:n.getBoundingClientRect().top-80,behavior:'instant'}));
    await p.waitForTimeout(350);
    let initial;
    for(const [index,v] of clips.entries()){
     const tab=el('[data-clip="'+index+'"]');
     if(index)await tab.click();
     const active=el('.workshop-clip[data-selected=true]');
     assert.equal(await active.getAttribute('data-film'),v.id);
     assert.equal(await tab.getAttribute('aria-pressed'),'true');
     assert.equal(await active.locator('.film-facts h3').textContent(),v.title);
     for(const link of await active.locator('[data-watch]').all()){
      assert.equal(await link.getAttribute('href'),v.fullSrc);
      assert.equal(await link.getAttribute('target'),null);
     }
     await active.locator('.film-cover img').first().evaluate(n=>n.decode());
     await p.waitForTimeout(330);
     const r=await active.locator('.film-stage').boundingBox();
     const copy=await active.locator('.film-copy').boundingBox();
     if(width>=1121)assert(r.x+r.width+47<=copy.x);
     else assert(r.y+r.height<copy.y);
     if(engine==='chrome'){
      await active.locator('video').evaluate(async v=>{if(v.paused)await v.play();});
      await p.waitForFunction(()=>document.querySelector('.film-stage video')?.currentTime>0);
      await active.locator('.film-toggle').click();
      assert(await active.locator('video').evaluate(v=>v.paused));
      await active.locator('.film-cover').click();
      await p.waitForFunction(()=>document.querySelector('.film-dialog video').currentTime>0);
      const full=el('.film-dialog video');
      assert(await full.evaluate(v=>!v.muted&&v.videoWidth===720&&v.duration>30));
      assert.equal(await p.evaluate(()=>[...document.querySelectorAll('video')].filter(v=>!v.paused).length),1);
      if(width===1440){
       await p.screenshot({path:out+'/player-'+index+'.jpg'});
       await full.evaluate(v=>v.requestFullscreen());
       await p.evaluate(()=>document.exitFullscreen());
      }
      await p.keyboard.press('Escape');
      await p.waitForFunction(()=>!document.querySelector('.film-dialog').open&&!document.body.classList.contains('scroll-locked'));
      assert(await active.locator('video').evaluate(v=>v.paused));
     }
     const h=(await section.boundingBox()).height;
     if(index)assert(Math.abs(initial-h)<2,'shift '+width+' '+initial+' '+h);else initial=h;
     if(engine==='chrome'){
      await p.screenshot({path:out+'/film-'+width+'-'+index+'.jpg',quality:84});
     }
    }
    assert.equal(await el('.film-copy:visible').count(),1);
    await el('.clip-thumb').last().focus();await p.keyboard.press('ArrowLeft');
    assert.equal(await el('.clip-thumb').first().getAttribute('aria-pressed'),'true');
    assert.deepEqual(errors,[]);console.log(engine,width,'pass');
   }
   await p.setViewportSize({width:1440,height:900});
   await el('.film-copy:visible a[href="du-an/"]').click();await p.waitForURL(/du-an\/$/);
   await p.goBack();await el('[data-clip="1"]').click();
   assert.equal(await el('[data-clip="1"]').getAttribute('aria-pressed'),'true');
   assert.deepEqual(errors,[]);
  }finally{await b.close()}
 }
})().catch(e=>{console.error(e);process.exitCode=1});
