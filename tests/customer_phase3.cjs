const assert=require('node:assert/strict'),{execFileSync}=require('node:child_process');
process.env.PLAYWRIGHT_BROWSERS_PATH=require('node:path').resolve('.browser-check/webkit');
const {chromium,webkit}=require('../.browser-check/qa/node_modules/playwright');
const base='http://127.0.0.1:8182/';
const name='QA HGP '+require('node:crypto').randomBytes(9).toString('hex');
const fixture=mode=>JSON.parse(execFileSync('.browser-check/php/php.exe',['tests/contact_fixture.php',mode],{input:name,encoding:'utf8'}));
async function check(browser,width){
 try {
 const p=await browser.newPage({viewport:{width,height:844},reducedMotion:'reduce'});
 const errors=[];p.on('pageerror',e=>errors.push(e.message));
 p.setDefaultTimeout(12000);
 await p.goto(base+'da-luu/');
 await p.evaluate(()=>{const ids=JSON.parse(document.querySelector('#design21-data').textContent).filter(x=>x.kind==='product').slice(0,4).map(x=>x.id);localStorage.setItem('hgp.savedSamples.v1',JSON.stringify(ids))});
 await p.reload();
 const pick=p.locator('button.pick-sample');
 for(let i=0;i<4;i++)await pick.nth(i).click();
 assert.ok(await p.isDisabled('[data-show-compare]'));
 await pick.nth(3).click();await p.click('[data-show-compare]');
 assert.equal(await p.locator('.sample-comparison article').count(),3);
 assert.ok(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth));
 await p.click('[data-ask-selected]');
 await p.waitForSelector('#contact-name');
 assert.equal(await p.locator('#sample-choice input:checked').count(),3);
 await p.fill('#contact-name',name);await p.fill('#contact-phone','0900000000');
 await p.fill('#contact-message','Kiểm tra tư vấn nội thất consult');
 await p.check('[name=consent]');
 await p.click('#survey summary');await p.fill('#survey-area','QA Area');
 await p.click('[data-contact-next]');await p.waitForSelector('#survey-date[aria-invalid]');
 await p.fill('#survey-date',await p.getAttribute('#survey-date','min'));await p.selectOption('#survey-time','Sáng');
 await p.setInputFiles('#contact-plan',['ban-tra','can-ho','tu-trang-tri'].map(id=>'site/assets/images/design21/'+id+'.webp'));
 assert.ok(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth));
 const resp=await Promise.all([p.waitForResponse(r=>r.request().method()==='POST'&&r.url()===base+'api/contact'),p.click('[data-contact-next]')]);
 assert.equal(resp[0].status(),200);
 await p.waitForSelector('[data-contact-prepared]:visible');
 assert.equal(await p.evaluate(m=>[location.href,JSON.stringify(localStorage),JSON.stringify(sessionStorage)].join('').includes(m),name),false);
 const rows=fixture('read');assert.equal(rows.length,1);assert.ok(rows[0].brief.includes('QA Area'));
 const valid=execFileSync('.browser-check/php/php.exe',['-r','require "backend/bootstrap.php";require "backend/plan-images.php"; $items=unpackPlanImages(query("SELECT image FROM new_contact_files WHERE contact_id=?",[(int)$argv[1]])->fetchColumn());echo count(array_filter($items,"getimagesizefromstring"));',String(rows[0].id)],{encoding:'utf8'});
 assert.equal(valid,'3');
 // Two independent submissions with photos must never share an idempotency key.
 const statuses=await p.evaluate(async name=>{
   const csrf=(await (await fetch('/api/contact')).json()).csrf;
   const img=await (await fetch('/assets/images/design21/ban-tra.webp')).blob();
   const form=new FormData();
   for(const [field,value] of Object.entries({csrf,name,phone:'0900000000',message:'Kiểm tra tư vấn nội thất estimate',
      brief:'{}',key:crypto.randomUUID().replaceAll('-',''),consent:'yes'}))form.append(field,value);
   form.append('plan',img,'plan.webp');
   const send=async()=> (await fetch('/api/contact',{method:'POST',body:form})).status;
   return [await send(),await send()];
 },name);
 assert.deepEqual(statuses,[200,200]);
 assert.equal(fixture('read').length,2);
 await p.goto(base+'tim-kiem/');await p.fill('#query','go soi');
 await p.waitForSelector('#quick-results a');
 assert.deepEqual(errors,[]);
 console.log(width,'saved compare, selection, request survey, 3 private images, search OK');
 }finally{await browser.close();assert.equal(fixture('clean'),0)}
}
(async()=>{await check(await chromium.launch({executablePath:'C:/Program Files/Google/Chrome/Application/chrome.exe'}),390);await check(await webkit.launch(),768)})().catch(e=>{console.error(e);process.exitCode=1});
