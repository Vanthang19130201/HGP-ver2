const fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict');
process.env.PLAYWRIGHT_BROWSERS_PATH=path.resolve('.browser-check/webkit');
const {chromium,webkit}=require('../.browser-check/qa/node_modules/playwright');
const {execFileSync}=require('node:child_process');
const base='http://127.0.0.1:8182/admin/';
const out='.browser-check/admin-review/v2';
fs.mkdirSync(out,{recursive:true});
let phase='launch',role='owner';
const cache=new Map();
function fixture(query,filter=''){
 const key=JSON.stringify([query,filter,role]);
 if(cache.has(key))return cache.get(key);
 const body=execFileSync('.browser-check/php/php.exe',['tests/admin_preview.php'],{input:JSON.stringify([query,filter,role]),encoding:'utf8'});
 assert.ok(body.startsWith('<!doctype html>')&&!body.includes('PHP Warning'),'PHP fixture');
 cache.set(key,body);return body;
}
async function run(engine){
 const browser=await engine.launch(engine===chromium?{executablePath:'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe'}:{});
 const errors=[];
 try {
  const page=await browser.newPage();
  page.setDefaultTimeout(5000);
  page.on('pageerror',()=>errors.push(phase));
  const go=async q=>{
   phase=q||'login';
   const res=await page.goto(base+q,{waitUntil:'load'});
   assert.equal(res.status(),200);
   await page.evaluate(()=>document.fonts.ready);
  };
  const size=async width=>{
   await page.setViewportSize({width,height:850});
   await page.waitForFunction(()=>document.querySelector('#menu')===null || document.querySelector('#menu').hidden===(innerWidth>900));
   assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),'overflow '+width);
  };
  await go('');
  for(const w of [360,768,1440]){
   await size(w);
   if(engine===chromium)await page.screenshot({path:out+'/login-'+w+'.png'});
  }
  await page.click('[data-reveal]');
  assert.equal(await page.locator('[name=password]').getAttribute('type'),'text');
  await page.click('[data-reveal]');
  const token=await page.locator('[name=csrf]').inputValue();
  if(!process.argv.includes('--fixtures-only')){
   const invalid=await page.request.post(base,{form:{action:'login',username:'',password:'',csrf:token},headers:{Origin:new URL(base).origin}});
   assert.equal(invalid.status(),401);
  }
  const denied=await page.request.post(base,{form:{csrf:'invalid'},headers:{Origin:new URL(base).origin}});
  assert.equal(denied.status(),403);
  const origin=await page.request.post(base,{form:{csrf:token},headers:{Origin:'null'}});
  assert.equal(origin.status(),403);
  role='owner';
  // Only read-only views use CLI fixtures. Assets and unauthenticated checks use the live server.
  await page.route(url=>url.pathname==='/admin/',r=>{
   const req=r.request();
   const html=fixture(new URL(req.url()).search.slice(1),req.postData()||'');
   return r.fulfill({contentType:'text/html; charset=utf-8',headers:{'Content-Security-Policy':"default-src 'self'; base-uri 'none'; form-action 'self'"},body:html});
  });
  for(const w of [360,768,1440]){
   await size(w);
   for(const q of ['home','homepage','contacts','contacts&category=estimate','contacts&fixture=1','content','content&kind=faq','content&kind=article&code=post0','content&kind=product&code=item0','content&kind=company&code=company','content&new=1','media','settings','accounts','accounts&new=1','password','activity']){
    await go('?page='+q);
    await size(w);
    assert.ok(await page.locator('h1').isVisible());
    if(q==='homepage'){
     const second=await page.locator('.block').nth(1).getAttribute('data-block');
     await page.locator('.block-title').first().click();
     await size(w);
     if(engine===chromium)await page.screenshot({path:out+'/homepage-'+w+'.png'});
     await page.locator('[data-pick]').first().click();
     assert.ok(await page.locator('#asset-picker').isVisible());
     await page.keyboard.press('Escape');
     await page.locator('.block-title').first().click();
     await page.locator('[data-move="1"]').first().click();
     const result=await page.evaluate(()=>{
       const form=document.querySelector('#home-editor');
       const data=new FormData(form);
       const payload=JSON.parse(data.get('home_payload'));
       return [payload.order[0],payload.order[2],Object.keys(payload.fields.hero).length,[...data].length];
     });
     assert.equal(result[0],'hero');
     assert.equal(result[1],second);
     assert.ok(result[2]>0 && result[3]<10);
     await page.evaluate(()=>document.querySelector('#home-editor').dispatchEvent(new SubmitEvent('submit',{submitter:document.querySelector('[value=home_draft]')})));
    }
    if(engine===chromium && ['home','content','content&new=1'].includes(q))await page.screenshot({path:out+'/'+q.split('&').join('-')+'-'+w+'.png'});
    if(q==='home' && w<=768){
     await page.click('#menu');
     assert.ok(await page.locator('#sidebar').isVisible());
     await page.keyboard.press('Escape');
     assert.ok(await page.locator('#sidebar').isHidden());
    }
   }
   console.log(engine.name(),w,'layouts OK');
  }
  for(const kind of ['product','project','service','article','faq','category','wood','item','page','policy','reference','company']){
   await go('?page=content&kind='+kind);
   await page.locator('td a').first().click();
   await page.waitForSelector('textarea[name=body]');
   assert.equal(await page.locator('[name=status]').count(),['product','project','service','article','faq'].includes(kind)?1:0);
  }
  await go('?page=contacts');
  await page.fill('[name=q]','qa-private-marker');
  await page.click('.contact-filters summary');
   await page.selectOption('[name=schedule]','today');
  await Promise.all([
    page.waitForNavigation({waitUntil:'load'}),
    page.click('#search button.secondary')
  ]);
  assert.equal(await page.inputValue('[name=q]'),'qa-private-marker');
  await page.waitForSelector('.empty');
  assert.ok(!page.url().includes('qa-private-marker'));
  for(role of ['editor','sales']){
   await go('?page=home');
   assert.equal(await page.locator('aside a[href*="accounts"]').count(),0);
   assert.equal(await page.locator('aside a[href*="contacts"]').count(),role==='sales'?1:0);
   assert.equal(await page.locator('aside a[href*="homepage"]').count(),role==='editor'?1:0);
   assert.equal(await page.locator('aside a[href*="content"]').count(),role==='editor'?1:0);
  }
  assert.deepEqual(errors,[]);
  console.log(engine.name(),'content, search, role views OK');
 } finally {await browser.close();}
}
(async()=>{
 await run(chromium);
 await run(webkit);
})().catch(e=>{console.error('Failed',phase,e.name,e.message.split('\n')[0].slice(0,120));process.exitCode=1;});
