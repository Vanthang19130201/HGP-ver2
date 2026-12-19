const assert=require('node:assert/strict');
const {execFileSync}=require('node:child_process');
process.env.PLAYWRIGHT_BROWSERS_PATH=require('node:path').resolve('.browser-check/webkit');
const {chromium,webkit}=require('../.browser-check/qa/node_modules/playwright');
const base='http://127.0.0.1:8182/';
(async()=>{
 const pages=['fixture','minimal'].map(type=>execFileSync('.browser-check/php/php.exe',['tests/hgp_home.php',type],{encoding:'utf8'}));
 for(const engine of [chromium,webkit]){
  const b=await engine.launch(engine===chromium?{executablePath:'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe'}:{});
  try{
   const errors=[];
   const p=await b.newPage({reducedMotion:'reduce'});
   p.setDefaultTimeout(5000);
   assert.equal((await p.request.get(base+'?home_preview=1')).status(),403);
   p.on('pageerror',e=>errors.push(e.message));
   p.on('response',r=>{if(r.status()>=400)errors.push(r.status()+' '+r.url())});
   let body;
   await p.route(base,r=>r.fulfill({body,contentType:'text/html; charset=utf-8'}));
   await p.route(base+'media/*.webp',r=>r.fulfill({path:'site/assets/images/design21/hero-can-ho.webp'}));
   for(const width of [1440,390]){
    await p.setViewportSize({width,height:850});
    for(body of pages){
     await p.goto(base);
     await p.waitForFunction(()=>document.querySelector('#hero-image').naturalWidth>0);
     assert.ok((await p.textContent('h1')).includes('Phòng & <b>nhà</b>'));
     assert.equal(await p.locator('#chat-lieu').count(),0);
     assert.equal(await p.evaluate(()=>document.documentElement.scrollWidth>innerWidth),false);
     await p.click('#hero [data-next]');
     await p.waitForFunction(()=>document.querySelector('#slide-count').textContent.includes('02'));
     if(body===pages[0]){
      if(width===1440){
       await p.click('[data-room-view="kitchen"]');
       await p.waitForSelector('[data-scene="kitchen"]');
      }
      await p.locator('[data-album="source-house"]').first().click();
      await p.waitForSelector('dialog[open] img[src*="/media/"]');
      await p.keyboard.press('Escape');
     }
    }
   }
   assert.deepEqual(errors,[]);
   console.log(engine.name(),'OK desktop and mobile, album, slides, only hero, hidden sections, guest denied');
  }finally{await b.close()}
 }
})().catch(e=>{console.error(e);process.exitCode=1});
