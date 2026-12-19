const path=require('node:path'),assert=require('node:assert/strict');
process.env.PLAYWRIGHT_BROWSERS_PATH=path.resolve('.browser-check/webkit');
const {chromium,webkit}=require('../.browser-check/qa/node_modules/playwright');
const {execFileSync}=require('node:child_process');
const fixture=mode=>execFileSync('.browser-check/php/php.exe',['tests/crm-check.php',mode],{encoding:'utf8'});
const base='http://127.0.0.1:8182/admin/?page=contacts';
const html={list:fixture('list'),detail:fixture('detail')};
const counts=JSON.parse(fixture('pulse'));
const csv=fixture('csv');
assert.ok(csv.trim().split('\n').length===2 && csv.includes('Khách thử 3') && !csv.includes('Outside'));
for(const output of Object.values(html))assert.ok(output.startsWith('<!doctype html>')&&!output.includes('Outside')&&!output.includes('PHP Warning'));
async function run(engine){
 const browser=await engine.launch(engine===chromium?{executablePath:'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe'}:{});
 try {
  const page=await browser.newPage();
  page.setDefaultTimeout(6000);
  await page.clock.install();
  const errors=[];
  page.on('pageerror',()=>errors.push(true));
  let calls=0;
  await page.route('**/*',r=>{
   const req=r.request(),url=new URL(req.url());
   if(req.method()!=='GET')return r.abort();
   if(url.pathname!=='/admin/')return r.continue();
   if(url.searchParams.get('crm')==='pulse'){
    calls++;
    const data={...counts,fresh:3+calls,upcoming:calls};
    return r.fulfill({json:data});
   }
   return r.fulfill({body:html[url.searchParams.get('id')?'detail':'list'],contentType:'text/html; charset=utf-8'});
  });
  for(const width of [360,768,1440]){
   await page.setViewportSize({width,height:870});
   await page.goto(base);
   await page.waitForSelector('.crm-reminder a');
   assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));
   assert.equal(await page.locator('.crm-date input[type=date]').count(),2);
   await page.click('.contact-filters summary');
   await page.fill('[name=date_from]','2025-03-04');
   await page.fill('[name=date_to]','2025-03-02');
   assert.ok(await page.locator('[name=date_to]').evaluate(el=>!el.validity.valid));
   await page.goto(base+'&id=1');
   await page.waitForSelector('.crm-reminder a');
   assert.equal(await page.locator('.related-contacts a.entry').count(),2);
   assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));
   await page.selectOption('#crm-follow [name=status]','lost');
   await page.selectOption('[name=loss_reason]','other');
   assert.ok(await page.locator('[name=loss_detail]').evaluate(el=>el.required));
   await page.fill('[name=loss_detail]','Lý do khác');
   await page.selectOption('[name=priority]','high');
   await page.fill('[name=appointment_at]','2030-01-02T09:30');
   await page.locator('[name=document]').setInputFiles({name:'test.txt',mimeType:'text/plain',buffer:Buffer.from('fixture')});
   await page.fill('[name=note]','Bản nháp chưa lưu');
   const old=await page.locator('.new-count').innerText();
   const next=page.waitForResponse(r=>r.url().includes('crm=pulse'));
   await page.clock.fastForward(31000);
   await next;
   await page.waitForFunction(before=>document.querySelector('.new-count').innerText!==before,old);
   assert.ok(await page.evaluate(()=>{
    const form=document.querySelector('#crm-follow').elements;
    return document.activeElement===form.note && form.note.value==='Bản nháp chưa lưu' && form.document.files.length===1 &&
      form.priority.value==='high' && form.loss_detail.value==='Lý do khác' && form.appointment_at.value==='2030-01-02T09:30';
   }));
  }
  assert.equal(errors.length,0);
  console.log(engine.name(),'CRM list, dates, profile, badge and reminders without form loss OK');
 }finally{await browser.close();}
}
(async()=>{for(const engine of [chromium,webkit])await run(engine)})().catch(e=>{
 console.error(e.name,e.message.split('\n')[0].slice(0,100),e.stack.split('\n').find(line=>line.includes('crm-browser.cjs:')));
 process.exitCode=1;
});
