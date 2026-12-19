const {chromium}=require('../.browser-check/qa/node_modules/playwright');
const {execFileSync}=require('node:child_process');
const assert=require('node:assert/strict');
const base='http://127.0.0.1:8182/admin/';
const query='page=homepage&test=1';
const url=base+'?'+query;
let phase='launch';
(async()=>{
 phase='CSV role scope';
 for(const [role,count] of [['owner',2],['sales',1],['editor',0]]){
  const csv=execFileSync('.browser-check/php/php.exe',['tests/admin_preview.php'],{input:JSON.stringify(['csvtest=1','',role]),encoding:'utf8'});
  assert.equal(csv.split("'=1+1").length-1,count);
  assert.equal(csv.startsWith('\ufeff'),count>0);
 }
 console.log('Filtered CSV, role scope and formula protection OK');
 const browser=await chromium.launch({executablePath:'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe'});
 try{
  const page=await browser.newPage({viewport:{width:1440,height:900}});
  page.setDefaultTimeout(6000);
  const errors=[],posts=[];
  page.on('pageerror',()=>errors.push(phase));
  // Never pass a test POST through to the local server.
  await page.route('**/*',async r=>{
   const req=r.request();
   if(req.url()===url){
    const body=req.postData()||'';
    if(body)posts.push(new URLSearchParams(body));
    const html=execFileSync('.browser-check/php/php.exe',['tests/admin_preview.php'],{input:JSON.stringify([query,body,'editor']),encoding:'utf8'});
    return r.fulfill({contentType:'text/html; charset=utf-8',body:html});
   }
   if(req.method()!=='GET')return r.abort();
   if(req.url().includes('/media/'))return r.fulfill({path:'site/assets/images/design21/hero-can-ho.webp'});
   return r.continue();
  });
  await page.goto(url);
  phase='drag';
  const order=()=>page.locator('.block').evaluateAll(nodes=>nodes.map(n=>n.dataset.block));
  const before=await order();
  const source=page.locator('.grip').first();
  const target=page.locator('.block').nth(2);
  await source.dragTo(target,{targetPosition:{x:90,y:55}});
  const after=await order();
  assert.equal(after[0],'hero');
  assert.equal(after[2],before[1]);
  phase='picker';
  await page.locator('.block-title').first().click();
  const banner=page.locator('.home-field.image').first();
  await banner.locator('[data-pick]').click();
  await page.setViewportSize({width:390,height:844});
  await page.waitForSelector('[data-asset="original-ban-tra"]');
  await page.screenshot({path:'.browser-check/originals-picker.png'});
  await page.locator('[data-asset="original-ban-tra"]').click();
  assert.equal(await banner.locator('input').inputValue(),'original-ban-tra');
  await page.setViewportSize({width:1440,height:900});
  await banner.locator('[data-pick]').click();
  await page.fill('#asset-picker input','QA banner');
  await page.locator('[data-asset]:visible').first().click();
  assert.ok((await banner.locator('input').inputValue()).length);
  await banner.locator('[data-default-field]').click();
  assert.equal(await banner.locator('input').inputValue(),'');
  assert.ok((await banner.locator('img').getAttribute('src')).startsWith('/assets/'));
  phase='edit and draft';
  await page.locator('.home-field.text input').first().fill('Thử nghiệm lưu trên trang chủ');
  const visible=page.locator('.block .check input').first();
  await visible.uncheck();
  await page.click('[value=home_draft]');
  await page.waitForSelector('[href="/?home_preview=1"]');
  assert.equal(posts.length,1);
  assert.equal(posts[0].get('action'),'home_draft');
  assert.deepEqual(await order(),after);
  assert.equal(await visible.isChecked(),false);
  assert.equal(await page.locator('.home-field.text input').first().inputValue(),'Thử nghiệm lưu trên trang chủ');
  assert.equal(await page.locator('[href="/?home_preview=1"]').getAttribute('target'),'_blank');
  phase='publish confirmation';
  // Each CLI page is rolled back, so reload the initial revision.
  await page.goto(url);
  page.once('dialog',d=>d.dismiss());
  await page.click('[value=home_publish]');
  assert.equal(posts.length,1);
  page.once('dialog',d=>d.accept());
  await page.click('[value=home_publish]');
  await page.waitForSelector('[value=home_restore]',{state:'attached'});
  assert.equal(posts[1].get('confirmed'),'yes');
  assert.equal(posts[1].get('action'),'home_publish');
  phase='batch selection';
  const media=base+'?page=media';
  await page.route(media,r=>r.fulfill({contentType:'text/html; charset=utf-8',body:execFileSync('.browser-check/php/php.exe',['tests/admin_preview.php'],{input:JSON.stringify(['page=media','','editor'])})}));
  await page.goto(media);
  await page.setInputFiles('.upload input[type=file]',['site/assets/images/armchairs.jpg','site/assets/images/logo-5191.png','site/assets/images/design21/hero-can-ho.webp']);
  assert.equal(await page.locator('.upload-preview img').count(),3);
  assert.equal(await page.locator('[name=file_count]').inputValue(),'3');
  assert.equal(errors.length,0);
  console.log('Drag, media picker, defaults, visibility, draft POST, preview link and confirmed publish OK');
 }finally{await browser.close();}
})().catch(e=>{console.error('Failed',phase,e.name,e.message.split('\n')[0].slice(0,100));process.exitCode=1;});
