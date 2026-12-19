const fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict');
process.env.PLAYWRIGHT_BROWSERS_PATH=path.resolve('.browser-check/webkit');
const {chromium,webkit}=require('../.browser-check/qa/node_modules/playwright');
const {execFileSync}=require('node:child_process');
const base='http://127.0.0.1:8182/admin/';
const cache=new Map();
function fixture(q,post='',role='sales'){
 const input=JSON.stringify([q,post,role]);
 if(!cache.has(input)){
  const html=execFileSync('.browser-check/php/php.exe',['tests/admin_contacts.php'],{input,encoding:'utf8'});
  assert.ok(!/PHP Warning|PHP Fatal|Ngoài quyền/.test(html));
  cache.set(input,html);
 }
 return cache.get(input);
}
const dir='.browser-check/admin-review/contacts';
fs.mkdirSync(dir,{recursive:true});
let stage='roles';
async function run(engine){
 const browser=await engine.launch(engine===chromium?{executablePath:'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe'}:{});
 try{
  const page=await browser.newPage();
  page.setDefaultTimeout(5000);
  const errors=[];
  page.on('pageerror',()=>errors.push(stage));
  await page.route('**/*',route=>{
   const req=route.request();
   if(req.url().startsWith(base+'?')){
    const body=fixture(new URL(req.url()).search.slice(1),req.postData()||'');
    return route.fulfill({contentType:'text/html; charset=utf-8',body});
   }
   if(req.method()!=='GET')return route.abort();
   return route.continue();
  });
  async function go(q){
   stage=q;
   await page.goto(base+'?page='+q);
   await page.evaluate(()=>document.fonts.ready);
   assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),'overflow');
  }
  for(const width of [360,768,1440]){
   await page.setViewportSize({width,height:880});
   await go('home');
   assert.equal(await page.locator('.new-count').innerText(),'1');
   assert.ok((await page.locator('.contact-summary').innerText()).includes('25,0 %'));
   await go('contacts');
   assert.equal(await page.locator('.tabs a').count(),5);
   assert.equal(await page.locator('td.customer').count(),4);
   assert.equal(await page.locator('a.call[href^="tel:"]').count(),4);
   await page.locator('.interest img').first().scrollIntoViewIfNeeded();
   await page.waitForFunction(()=>document.querySelector('.interest img')?.naturalWidth>0);
   if(engine===chromium)await page.screenshot({path:dir+'/list-'+width+'.png'});
   const toggle=page.locator('.contact-filters summary');
   const fields=page.locator('.filter-fields');
   await toggle.click();
   const panel=await fields.boundingBox();
   const search=await page.locator('#search').boundingBox();
   const csv=await page.locator('#search [name=export]').boundingBox();
   assert.ok(panel.width>=search.width-1 && panel.y>=csv.y+csv.height,
     `${engine.name()} ${width}px: filters must span the row below CSV`);
   assert.ok(await fields.evaluate(el=>el.scrollWidth<=el.clientWidth+1),'filter overflow');
   await toggle.click();
   assert.ok(await fields.isHidden());
   await go('contacts&category=consult&id=0&seed=1');
   assert.equal(await page.locator('select[name=status] option').count(),6);
   assert.equal(await page.locator('.related-contacts a').count(),1);
   assert.equal(await page.locator('select[name=assigned_to]').count(),0);
   assert.equal(await page.locator('input[name=appointment_at]').inputValue(),'');
   assert.ok((await page.locator('main').innerText()).includes('Mới nhận → Đã liên hệ'));
  }
  for(const [tab,count] of Object.entries({all:4,consult:3,estimate:1,appointments:3,care:2})){
   await go('contacts&category='+tab);
   assert.equal(await page.locator('td.customer').count(),count);
  }
  await go('contacts');
  await page.click('.contact-filters summary');
   await page.selectOption('[name=group]','phone');
  await Promise.all([page.waitForNavigation({waitUntil:'load'}),page.click('#search .secondary')]);
  assert.equal(await page.locator('td.customer').count(),3);
  assert.ok((await page.locator('tbody').innerText()).includes('2 yêu cầu cùng số'));
  assert.equal(errors.length,0);
  console.log(engine.name(),'5 tabs, 6 stages, dashboard, grouping, calls, photos, notes, widths OK');
 }finally{await browser.close()}
}
(async()=>{
 assert.ok(!fixture('page=contacts','','editor').includes('<table'));
 assert.ok(!fixture('page=contacts&category=estimate&id=4').includes('class="editor"'));
 for(const [category,count] of Object.entries({all:4,consult:3,estimate:1,appointments:3,care:2})){
  const csv=fixture('page=contacts&category='+category,'action=search&export=csv');
  assert.equal(csv.trim().split('\n').length,count+1);
 }
 const late=fixture('page=contacts','action=search&export=csv&schedule=late');
 assert.equal(late.trim().split('\n').length,2);
 console.log('Role, detail and CSV checks OK');
 for(const engine of [chromium,webkit])await run(engine);
})().catch(e=>{console.error('Failed',stage,e.name,e.stack.split('\n').find(s=>s.includes('admin_contacts_browser.cjs:')));process.exitCode=1;});
