const assert=require('node:assert/strict'),path=require('node:path'),fs=require('node:fs');
process.env.PLAYWRIGHT_BROWSERS_PATH=path.resolve('.browser-check/webkit');
const {chromium,webkit}=require('../.browser-check/qa/node_modules/playwright');
const out='tests/portfolio/';fs.mkdirSync(out,{recursive:true});
(async()=>{for(const engine of ['chrome','webkit']){
 const b=await(engine==='chrome'?chromium.launch({executablePath:'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe'}):webkit.launch());
 try{
 const p=await b.newPage({reducedMotion:'reduce'}),errors=[],el=s=>p.locator(s);
 p.setDefaultTimeout(6000);
 p.on('pageerror',e=>errors.push(e.message));p.on('response',r=>{if(r.status()>=400)errors.push(r.url())});
 await p.goto('http://localhost:8080/');
 await el('.film-copy:visible a[href="du-an/"]').click();await p.waitForURL('**/du-an/');await el('.portfolio-head').waitFor();
 for(const [width,height] of [[1920,1080],[1440,900],[1280,720],[1121,800],[1024,768],[768,1024],[430,932],[390,844],[320,700]]){
  await p.setViewportSize({width,height});
  await p.evaluate(async()=>{scrollTo(0,0);await document.fonts.ready;document.querySelectorAll('main img').forEach(n=>n.loading='eager')});
  await p.waitForFunction(()=>[...document.querySelectorAll('main img')].every(n=>n.complete&&n.naturalWidth));
  await p.waitForTimeout(200);
  assert(await p.evaluate(()=>document.documentElement.scrollWidth<=document.documentElement.clientWidth));
  const stages=await el('.film-stage').evaluateAll(nodes=>nodes.map(n=>n.getBoundingClientRect()));
  assert(stages[0].width>100&&stages[0].right<stages[1].left,JSON.stringify({width,stages}));
  const copy=await el('.film-copy>p:visible').boundingBox();
  assert(copy.y>=stages[0].bottom-1,'Project copy overlaps video at '+width);
  const title=await el('.project-title:visible').first().boundingBox();
  assert(title.y+title.height<=stages[0].top+1);
  const house=await el('.source-project-cover').boundingBox();
  if(width>900)assert(Math.abs(house.height-stages[0].height)<2&&house.x>stages[1].right);
  if(engine==='chrome')await p.screenshot({path:out+'after-'+width+'.jpg'});
  await el('.clip-thumb').last().click();assert.equal(await el('[data-film="villa-q9-kitchen"]').getAttribute('data-selected'),'true');
  if(engine==='chrome'&&[1440,390].includes(width)){
   for(const cover of await el('.film-cover').all()){
    await cover.click();await p.waitForFunction(()=>document.querySelector('.film-dialog video').currentTime>0);
    await p.keyboard.press('Escape');await el('.film-dialog').waitFor({state:'hidden'});
   }
  }
  await el('.clip-thumb').first().click();
  if(width<=900){
   await el('.portfolio-head a').nth(1).click();await p.waitForTimeout(180);
   assert(await el('#nha-pho').evaluate(n=>n.getBoundingClientRect().top<190));
  }else await el('.source-project-copy').evaluate(n=>n.scrollIntoView({block:'center'}));
  if(engine==='chrome')await p.screenshot({path:out+'house-'+width+'.jpg'});
  await (width===390?el('.source-project-cover'):el('.project-thumbnails button').nth(2)).click();
  await p.waitForFunction(()=>document.querySelector('#photo-viewer').open&&document.querySelector('[data-photo-caption]').textContent.includes('3 / 4'));
  await p.keyboard.press('Escape');await p.waitForURL(u=>!u.searchParams.has('photo'));
  assert.equal(await el('.portfolio-mosaic a').count(),6);
  console.log(engine,width,'OK');
 }
 await el('.portfolio-mosaic a').nth(4).click();await p.waitForFunction(()=>document.querySelector('#photo-viewer').open&&document.querySelector('[data-photo-caption]').textContent.includes('2 / 3'));
 await p.keyboard.press('Escape');await p.waitForURL(u=>!u.searchParams.has('photo'));
 await p.goBack();await el('.portfolio-head').waitFor();
 await el('#nha-pho a[href*="context=source-house"]').click();await p.waitForURL('**/tu-van/?context=source-house');
 await p.goBack();await el('.clip-thumb').last().click();assert.equal(await el('.clip-thumb').last().getAttribute('aria-pressed'),'true');
 assert.deepEqual(errors,[]);
 }finally{await b.close()}
}})().catch(e=>{console.error(e);process.exitCode=1})
